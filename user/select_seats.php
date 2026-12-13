<?php include '../includes/user_header.php';
$MAX_SEATS = 6;
$HOLD_MINUTES = 5;
$uid = (int)$_SESSION['user_id'];
$fid = (int)($_GET['flight_id'] ?? 0);

$stmt = $conn->prepare("
  SELECT f.*, o.code AS oc, o.city AS ocity, d.code AS dc, d.city AS dcity, a.model, a.seat_layout
  FROM flights f
  JOIN airports o ON f.origin_airport_id = o.airport_id
  JOIN airports d ON f.destination_airport_id = d.airport_id
  JOIN aircraft a ON f.aircraft_id = a.aircraft_id
  WHERE f.flight_id = ? AND f.status IN ('scheduled','delayed') AND f.departure_time > NOW()");
$stmt->bind_param("i", $fid);
$stmt->execute();
$flight = $stmt->get_result()->fetch_assoc();

if (!$flight) {
    echo '<div class="alert alert-danger rounded-4 border-0 shadow-sm">This flight is not available.</div><a class="btn btn-primary rounded-pill px-4" href="search.php">Back to search</a>';
    include '../includes/user_footer.php';
    exit;
}
$aircraftId = (int)$flight['aircraft_id'];
$msg = ''; $err = '';

/* ---------- Hold / release (same logic as before) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['release'])) {
        $stmt = $conn->prepare("DELETE FROM seat_holds WHERE flight_id = ? AND user_id = ?");
        $stmt->bind_param("ii", $fid, $uid);
        $stmt->execute();
        $msg = 'Your held seats were released.';

    } elseif (isset($_POST['hold'])) {
        $ids = array_values(array_filter(array_unique(array_map('intval', $_POST['seats'] ?? []))));
        if (!$ids) {
            $err = 'Select at least one seat.';
        } elseif (count($ids) > $MAX_SEATS) {
            $err = "You can book at most $MAX_SEATS seats at a time.";
        } else {
            try {
                $conn->begin_transaction();

                $stmt = $conn->prepare("DELETE FROM seat_holds WHERE flight_id = ? AND expires_at <= NOW()");
                $stmt->bind_param("i", $fid);
                $stmt->execute();

                $stmt = $conn->prepare("DELETE FROM seat_holds WHERE flight_id = ? AND user_id = ?");
                $stmt->bind_param("ii", $fid, $uid);
                $stmt->execute();

                $chk = $conn->prepare("SELECT seat_id FROM seats WHERE seat_id = ? AND aircraft_id = ?");
                $bk  = $conn->prepare("SELECT passenger_id FROM passengers WHERE flight_id = ? AND seat_id = ? FOR UPDATE");
                $ins = $conn->prepare("INSERT INTO seat_holds (flight_id, seat_id, user_id, expires_at)
                                       VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL ? MINUTE))");

                foreach ($ids as $sid) {
                    $chk->bind_param("ii", $sid, $aircraftId);
                    $chk->execute();
                    if (!$chk->get_result()->fetch_assoc()) {
                        throw new RuntimeException('Invalid seat selected.');
                    }
                    $bk->bind_param("ii", $fid, $sid);
                    $bk->execute();
                    if ($bk->get_result()->fetch_assoc()) {
                        throw new RuntimeException('One of the seats is already booked. Please choose another.');
                    }
                    $ins->bind_param("iiii", $fid, $sid, $uid, $HOLD_MINUTES);
                    $ins->execute();
                }
                $conn->commit();
                $msg = "Seats held for $HOLD_MINUTES minutes.";
            } catch (mysqli_sql_exception $e) {
                $conn->rollback();
                $err = ($e->getCode() == 1062)
                    ? 'Someone just took one of those seats. Please choose again.'
                    : 'Could not hold the seats. Try again.';
            } catch (RuntimeException $e) {
                $conn->rollback();
                $err = $e->getMessage();
            }
        }
    }
}

/* ---------- Load data for the page ---------- */
$fare = [];
$stmt = $conn->prepare("SELECT class, base_price FROM fares WHERE flight_id = ?");
$stmt->bind_param("i", $fid);
$stmt->execute();
foreach ($stmt->get_result() as $r) { $fare[$r['class']] = (float)$r['base_price']; }

$stmt = $conn->prepare("
  SELECT s.seat_id, s.seat_no, s.class,
         (SELECT COUNT(*) FROM passengers p WHERE p.flight_id = ? AND p.seat_id = s.seat_id) AS booked,
         h.user_id AS held_by
  FROM seats s
  LEFT JOIN seat_holds h ON h.flight_id = ? AND h.seat_id = s.seat_id AND h.expires_at > NOW()
  WHERE s.aircraft_id = ?
  ORDER BY CAST(s.seat_no AS UNSIGNED), s.seat_no");
$stmt->bind_param("iii", $fid, $fid, $aircraftId);
$stmt->execute();
$seatList = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$stmt = $conn->prepare("
  SELECT s.seat_no, s.class, TIMESTAMPDIFF(SECOND, NOW(), h.expires_at) AS secs
  FROM seat_holds h JOIN seats s ON s.seat_id = h.seat_id
  WHERE h.flight_id = ? AND h.user_id = ? AND h.expires_at > NOW()
  ORDER BY s.seat_no");
$stmt->bind_param("ii", $fid, $uid);
$stmt->execute();
$mine = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$myTotal = 0; $mySecs = 0;
foreach ($mine as $m) {
    $myTotal += $fare[$m['class']] ?? 0;
    $mySecs = $mySecs ? min($mySecs, (int)$m['secs']) : (int)$m['secs'];
}

/* ---------- Build the seat grid ---------- */
$groups = array_map('intval', explode('-', $flight['seat_layout']));
$perRow = array_sum($groups);
$letters = str_split(substr('ABCDEFGHIJ', 0, $perRow));
$rows = [];
foreach ($seatList as $s) {
    if (preg_match('/^(\d+)([A-Z])$/', $s['seat_no'], $m)) {
        $rows[(int)$m[1]][$m[2]] = $s;
    }
}
ksort($rows);

/* Exit rows: the first economy row and one row near the middle (over the wings) */
$exitRows = [];
foreach ($rows as $rn => $cells) {
    if (reset($cells)['class'] === 'economy') { $exitRows[] = $rn; break; }
}
if ($rows) $exitRows[] = (int)round(max(array_keys($rows)) * 0.55);

function seatCell($s, $uid, $fare) {
    $id = (int)$s['seat_id'];
    $no = htmlspecialchars($s['seat_no']);
    $cls = $s['class'];
    $price = (int)($fare[$cls] ?? 0);
    $title = "$no · " . ucfirst($cls) . " · ₹" . number_format($price);

    if ($s['booked']) {
        return "<span class='seat seat-booked' title='$no · Booked'>$no</span>";
    }
    if ($s['held_by'] && (int)$s['held_by'] !== $uid) {
        return "<span class='seat seat-held' title='$no · Held by someone else'>$no</span>";
    }
    $checked = $s['held_by'] ? 'checked' : '';
    return "<input type='checkbox' class='seat-cb' id='s$id' name='seats[]' value='$id' data-no='$no' data-price='$price' $checked>"
         . "<label class='seat seat-$cls' for='s$id' title='$title'>$no</label>";
}

function aisleLine($groups, $callback) {
    $html = ''; $i = 0;
    foreach ($groups as $gi => $g) {
        for ($k = 0; $k < $g; $k++) $html .= $callback($i++);
        if ($gi < count($groups) - 1) $html .= '<span class="aisle"></span>';
    }
    return $html;
}
?>

<style>
  /* Seat Legend Bar */
  .legend {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 14px 20px;
    background: rgba(255, 255, 255, 0.95);
    border: 1px solid rgba(255, 255, 255, 0.95);
    border-radius: 18px;
    padding: 14px 20px;
    margin-bottom: 24px;
    box-shadow: 0 10px 26px rgba(13, 38, 76, 0.08);
  }

  .legend-item {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 0.82rem;
    font-weight: 700;
    color: #1E293B;
  }

  .legend-item .seat {
    width: 24px;
    height: 24px;
    border-radius: 7px;
    cursor: default;
    box-shadow: none !important;
    transform: none !important;
  }

  /* Aircraft Fuselage Stage */
  .plane-wrap {
    display: flex;
    justify-content: center;
    overflow-x: auto;
    padding: 10px 16px 36px;
  }

  .plane {
    display: flex;
    flex-direction: column;
    align-items: center;
    min-width: fit-content;
  }

  /* Cockpit Nose Cone */
  .plane-nose {
    width: 100%;
    max-width: 390px;
    height: 118px;
    background: linear-gradient(180deg, #E8F1FC 0%, #FFFFFF 100%);
    border: 2px solid rgba(255, 255, 255, 0.95);
    border-bottom: none;
    border-radius: 50% 50% 0 0 / 100% 100% 0 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: flex-end;
    padding-bottom: 16px;
    font-size: 0.78rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.1em;
    color: #12489B;
    box-shadow: 0 -10px 30px rgba(13, 38, 76, 0.08);
    position: relative;
  }

  .plane-nose::before {
    content: "";
    width: 96px;
    height: 22px;
    background: linear-gradient(180deg, #0B1F3A 0%, #1E3A66 100%);
    border-radius: 50px 50px 8px 8px;
    margin-bottom: 12px;
    opacity: 0.85;
  }

  /* Main Cabin Fuselage */
  .plane-body {
    position: relative;
    background: rgba(255, 255, 255, 0.97);
    border-left: 3px solid #D6E4F5;
    border-right: 3px solid #D6E4F5;
    padding: 18px 26px 28px;
    box-shadow: 0 22px 50px rgba(13, 38, 76, 0.14);
  }

  /* Decorative Aircraft Wings */
  .wing {
    position: absolute;
    top: 46%;
    width: 68px;
    height: 190px;
    background: linear-gradient(180deg, rgba(255, 255, 255, 0.85) 0%, rgba(196, 217, 244, 0.75) 100%);
    border: 1.5px solid rgba(255, 255, 255, 0.9);
    pointer-events: none;
    z-index: 0;
  }

  .wing-left {
    left: -68px;
    clip-path: polygon(100% 0%, 0% 38%, 0% 82%, 100% 100%);
  }

  .wing-right {
    right: -68px;
    clip-path: polygon(0% 0%, 100% 38%, 100% 82%, 0% 100%);
  }

  /* Tail Cone */
  .plane-tail {
    width: 68%;
    height: 64px;
    background: linear-gradient(180deg, #FFFFFF 0%, #DCE8F7 100%);
    border: 2px solid #D6E4F5;
    border-top: none;
    border-radius: 0 0 50% 50% / 0 0 100% 100%;
    box-shadow: 0 16px 32px rgba(13, 38, 76, 0.1);
  }

  /* Cabin Section Divider */
  .cabin-label {
    text-align: center;
    font-size: 0.76rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: #0B1F3A;
    background: #F1F6FC;
    border: 1px solid #DCE6F3;
    border-radius: 999px;
    padding: 5px 14px;
    margin: 16px 0 10px;
  }

  .cabin-label span {
    color: #12489B;
  }

  /* Seat Grid & Aisles */
  .seat-row {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    margin-bottom: 7px;
    position: relative;
  }

  .seat-row.exit {
    padding-top: 10px;
    margin-top: 8px;
    border-top: 1.5px dashed #F59E0B;
  }

  .seat-row.exit::after {
    content: "EXIT";
    position: absolute;
    right: -20px;
    top: -9px;
    font-size: 0.6rem;
    font-weight: 800;
    background: #FEF3C7;
    color: #B45309;
    padding: 1px 5px;
    border-radius: 4px;
  }

  .row-num, .col-letter {
    width: 24px;
    text-align: center;
    font-size: 0.74rem;
    font-weight: 700;
    color: #94A3B8;
    user-select: none;
  }

  .col-letter {
    width: 38px;
    color: #475569;
  }

  .aisle {
    width: 22px;
    display: inline-block;
  }

  .seat-empty {
    width: 38px;
    height: 36px;
    display: inline-block;
  }

  /* Seat Tiles */
  .seat-cb {
    display: none;
  }

  .seat {
    width: 38px;
    height: 36px;
    border-radius: 9px 9px 6px 6px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 0.72rem;
    font-weight: 800;
    cursor: pointer;
    user-select: none;
    transition: all 0.16s ease;
    border: 1.5px solid transparent;
  }

  /* Business Class */
  .seat-business {
    background: #EEF2FF;
    border-color: #818CF8;
    color: #312E81;
  }
  .seat-business:hover {
    background: #E0E7FF;
    transform: translateY(-2px);
  }

  /* Premium Class */
  .seat-premium {
    background: #E0F2FE;
    border-color: #38BDF8;
    color: #0369A1;
  }
  .seat-premium:hover {
    background: #BAE6FD;
    transform: translateY(-2px);
  }

  /* Economy Class */
  .seat-economy {
    background: #F8FAFC;
    border-color: #CBD5E1;
    color: #1E293B;
  }
  .seat-economy:hover {
    background: #EEF5FE;
    border-color: #12489B;
    transform: translateY(-2px);
  }

  /* Selected by User */
  .seat-cb:checked + .seat,
  .seat-picked {
    background: linear-gradient(135deg, #12489B 0%, #1D63CC 100%) !important;
    border-color: #0B1F3A !important;
    color: #FFFFFF !important;
    box-shadow: 0 6px 14px rgba(18, 72, 155, 0.35);
    transform: translateY(-2px);
  }

  /* Held by Another User */
  .seat-held {
    background: #FEF3C7;
    border-color: #F59E0B;
    color: #B45309;
    cursor: not-allowed;
  }

  /* Booked */
  .seat-booked {
    background: #E2E8F0;
    border-color: #CBD5E1;
    color: #94A3B8;
    text-decoration: line-through;
    cursor: not-allowed;
  }

  /* Sticky Glass Summary Card */
  .summary-card {
    position: sticky;
    top: 24px;
    background: rgba(255, 255, 255, 0.96);
    backdrop-filter: blur(18px);
    -webkit-backdrop-filter: blur(18px);
    border: 1px solid rgba(255, 255, 255, 0.95);
    border-radius: 24px;
    padding: 26px;
    box-shadow: 0 18px 42px rgba(13, 38, 76, 0.12);
  }

  .chip {
    display: inline-block;
    background: #0B1F3A;
    color: #FFFFFF;
    font-weight: 800;
    font-size: 0.8rem;
    padding: 4px 10px;
    border-radius: 8px;
    margin: 0 5px 5px 0;
  }

  .hold-timer-box {
    background: #EEF5FE;
    border: 1.5px solid #93C5FD;
    border-radius: 16px;
    padding: 14px 16px;
    color: #0B1F3A;
  }

  @media (max-width: 767px) {
    .wing { display: none; }
  }
</style>

<!-- Aviation Page Header -->
<div class="page-sky-header">
  <div>
    <h3>Choose Your Seats</h3>
    <p>
      <strong><?php echo htmlspecialchars($flight['flight_no']); ?></strong> ·
      <?php echo htmlspecialchars($flight['ocity'] . ' (' . $flight['oc'] . ') ✈ ' . $flight['dcity'] . ' (' . $flight['dc'] . ')'); ?> ·
      <?php echo date('D, d M Y, H:i', strtotime($flight['departure_time'])); ?>
    </p>
  </div>
  <div class="sky-count-pill">
    ✈ <?php echo htmlspecialchars($flight['model']); ?> (<?php echo htmlspecialchars($flight['seat_layout']); ?>)
  </div>
</div>

<?php if ($msg): ?>
  <div class="alert alert-success rounded-4 border-0 shadow-sm fw-semibold mb-4">✓ <?php echo htmlspecialchars($msg); ?></div>
<?php endif; ?>
<?php if ($err): ?>
  <div class="alert alert-danger rounded-4 border-0 shadow-sm fw-semibold mb-4">⚠ <?php echo htmlspecialchars($err); ?></div>
<?php endif; ?>

<!-- Separate form for the Release button (forms can't sit inside each other) -->
<form id="releaseForm" method="POST"><input type="hidden" name="release" value="1"></form>

<form method="POST">
<div class="row g-4">

  <!-- ===== The plane ===== -->
  <div class="col-lg-8">
    <div class="legend">
      <div class="legend-item"><span class="seat seat-business"></span> Business</div>
      <div class="legend-item"><span class="seat seat-premium"></span> Premium</div>
      <div class="legend-item"><span class="seat seat-economy"></span> Economy</div>
      <div class="legend-item"><span class="seat seat-picked"></span> Selected</div>
      <div class="legend-item"><span class="seat seat-held"></span> Held</div>
      <div class="legend-item"><span class="seat seat-booked"></span> Booked</div>
    </div>

    <div class="plane-wrap">
      <div class="plane">
        <div class="plane-nose">✈ Cockpit</div>

        <div class="plane-body">
          <div class="wing wing-left"></div>
          <div class="wing wing-right"></div>

          <div class="seat-row">
            <span class="row-num"></span>
            <?php echo aisleLine($groups, function ($i) use ($letters) {
                return '<span class="col-letter">' . $letters[$i] . '</span>';
            }); ?>
            <span class="row-num"></span>
          </div>

          <?php $lastClass = '';
          foreach ($rows as $rn => $cells):
              $cls = reset($cells)['class'];
              if ($cls !== $lastClass):
                  $lastClass = $cls; ?>
            <div class="cabin-label"><?php echo ucfirst($cls); ?> <span>· ₹<?php echo number_format($fare[$cls] ?? 0); ?></span></div>
          <?php endif; ?>
            <div class="seat-row <?php echo in_array($rn, $exitRows, true) ? 'exit' : ''; ?>">
              <span class="row-num"><?php echo $rn; ?></span>
              <?php echo aisleLine($groups, function ($i) use ($cells, $letters, $uid, $fare) {
                  $l = $letters[$i];
                  return isset($cells[$l]) ? seatCell($cells[$l], $uid, $fare) : '<span class="seat-empty"></span>';
              }); ?>
              <span class="row-num"><?php echo $rn; ?></span>
            </div>
          <?php endforeach; ?>
        </div>

        <div class="plane-tail"></div>
      </div>
    </div>
  </div>

  <!-- ===== Side panel ===== -->
  <div class="col-lg-4">
    <div class="summary-card">
      <h5 class="fw-bold mb-1" style="color:#0B1F3A;">Your selection</h5>
      <div class="text-muted small mb-3">Pick up to <?php echo $MAX_SEATS; ?> seats. Holds last <?php echo $HOLD_MINUTES; ?> minutes.</div>

      <div id="sel-list" class="mb-3 text-muted">No seats selected</div>

      <div class="d-flex justify-content-between align-items-center p-3 rounded-4 mb-3" style="background:#F8FAFD; border:1px solid #E2E8F0;">
        <span class="fw-semibold text-muted">Estimated Total</span>
        <strong id="sel-total" class="fs-4" style="color:#0B1F3A;">₹0</strong>
      </div>

      <button name="hold" class="btn btn-primary w-100 py-2.5 fw-bold rounded-3 mb-3">🔒 Hold selected seats</button>

      <?php if ($mine): ?>
        <div class="hold-timer-box mb-3">
          <div class="d-flex justify-content-between align-items-center mb-1">
            <span class="small fw-bold text-uppercase" style="color:#12489B;">Active Hold</span>
            <span class="badge rounded-pill bg-primary" id="countdown">--:--</span>
          </div>
          <div class="fw-bold mb-1">Seats: <?php echo htmlspecialchars(implode(', ', array_column($mine, 'seat_no'))); ?></div>
          <div class="small text-muted">Hold Total: <strong class="text-dark">₹<?php echo number_format($myTotal); ?></strong></div>
        </div>
        <a class="btn btn-success w-100 py-2.5 fw-bold rounded-3 mb-2" href="book.php?flight_id=<?php echo $fid; ?>">Continue to passenger details →</a>
        <button form="releaseForm" class="btn btn-outline-danger w-100 rounded-3 fw-semibold mb-2">Release seats</button>
      <?php endif; ?>

      <a class="btn btn-outline-secondary w-100 rounded-3 fw-semibold" href="search.php">← Back to search</a>
    </div>
  </div>

</div>
</form>

<script>
var MAX = <?php echo $MAX_SEATS; ?>;
var boxes = document.querySelectorAll('.seat-cb');

function updateSummary() {
  var picked = Array.from(boxes).filter(function (b) { return b.checked; });
  var list = document.getElementById('sel-list');
  var total = 0;
  if (!picked.length) {
    list.innerHTML = 'No seats selected';
    list.className = 'mb-3 text-muted';
  } else {
    list.className = 'mb-3';
    list.innerHTML = picked.map(function (b) {
      total += Number(b.dataset.price);
      return '<span class="chip">' + b.dataset.no + '</span>';
    }).join('');
  }
  document.getElementById('sel-total').textContent = '₹' + total.toLocaleString('en-IN');
}

boxes.forEach(function (b) {
  b.addEventListener('change', function () {
    if (document.querySelectorAll('.seat-cb:checked').length > MAX) {
      b.checked = false;
      alert('You can select at most ' + MAX + ' seats.');
    }
    updateSummary();
  });
});
updateSummary();

<?php if ($mine): ?>
var secs = <?php echo max(0, $mySecs); ?>;
var el = document.getElementById('countdown');
function tick() {
  if (secs <= 0) { location.href = 'select_seats.php?flight_id=<?php echo $fid; ?>'; return; }
  el.textContent = String(Math.floor(secs / 60)).padStart(2, '0') + ':' + String(secs % 60).padStart(2, '0');
  secs--;
}
tick(); setInterval(tick, 1000);
<?php endif; ?>
</script>
<?php include '../includes/user_footer.php'; ?>