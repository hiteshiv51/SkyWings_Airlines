<?php include '../includes/user_header.php';
include '../config/crypto.php';
$uid = (int)$_SESSION['user_id'];
$fid = (int)($_GET['flight_id'] ?? 0);
$methods = ['card' => 'Card', 'upi' => 'UPI', 'netbanking' => 'Net banking'];
$genders = ['M' => 'Male', 'F' => 'Female', 'O' => 'Other'];

/* The flight must still be bookable */
$stmt = $conn->prepare("
  SELECT f.*, o.code AS oc, o.city AS ocity, d.code AS dc, d.city AS dcity
  FROM flights f
  JOIN airports o ON f.origin_airport_id = o.airport_id
  JOIN airports d ON f.destination_airport_id = d.airport_id
  WHERE f.flight_id = ? AND f.status IN ('scheduled','delayed') AND f.departure_time > NOW()");
$stmt->bind_param("i", $fid);
$stmt->execute();
$flight = $stmt->get_result()->fetch_assoc();

if (!$flight) {
    echo '<div class="alert alert-danger">This flight is not available.</div><a href="search.php">Back to search</a>';
    include '../includes/user_footer.php';
    exit;
}

/* Seats this user is holding right now, with the price of each seat */
$holdSql = "
  SELECT h.seat_id, s.seat_no, s.class, fa.base_price,
         TIMESTAMPDIFF(SECOND, NOW(), h.expires_at) AS secs
  FROM seat_holds h
  JOIN seats s  ON s.seat_id = h.seat_id
  JOIN fares fa ON fa.flight_id = h.flight_id AND fa.class = s.class
  WHERE h.flight_id = ? AND h.user_id = ? AND h.expires_at > NOW()
  ORDER BY CAST(s.seat_no AS UNSIGNED), s.seat_no";

function makePnr() {
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // no 0, O, 1, I to avoid confusion
    $pnr = '';
    for ($i = 0; $i < 6; $i++) {
        $pnr .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $pnr;
}

$err = '';
$old = $_POST['p'] ?? [];
$oldMethod = $_POST['method'] ?? 'card';

/* ---------- Confirm and pay ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm'])) {
    try {
        if (!isset($methods[$oldMethod])) {
            throw new RuntimeException('Choose a payment method.');
        }
        if ($oldMethod === 'card' && !preg_match('/^\d{16}$/', preg_replace('/\s+/', '', $_POST['card_no'] ?? ''))) {
            throw new RuntimeException('Card number must be 16 digits.');
        }
        if ($oldMethod === 'upi' && !preg_match('/^[A-Za-z0-9._]+@[A-Za-z]+$/', trim($_POST['upi_id'] ?? ''))) {
            throw new RuntimeException('Enter a valid UPI ID, like name@okbank.');
        }

        $conn->begin_transaction();

        // 1. Lock this user's holds so nothing can change them while we book
        $stmt = $conn->prepare($holdSql . " FOR UPDATE");
        $stmt->bind_param("ii", $fid, $uid);
        $stmt->execute();
        $held = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        if (!$held) {
            throw new RuntimeException('Your seat hold expired. Please select your seats again.');
        }

        // 2. Check every passenger, and add up the price on the server
        $total = 0;
        $people = [];
        foreach ($held as $h) {
            $p = $old[$h['seat_id']] ?? [];
            $name = trim($p['name'] ?? '');
            $age = (int)($p['age'] ?? 0);
            $gender = $p['gender'] ?? '';
            $seat = $h['seat_no'];
            if ($name === '' || strlen($name) > 100)            throw new RuntimeException("Enter a name for seat $seat.");
            if (!preg_match("/^[a-zA-Z\s.'-]+$/", $name))      throw new RuntimeException("Enter a valid name (letters only) for seat $seat.");
            if ($age < 1 || $age > 120)                         throw new RuntimeException("Enter a valid age for seat $seat.");
            if (!isset($genders[$gender]))                      throw new RuntimeException("Choose a gender for seat $seat.");
            $people[] = [(int)$h['seat_id'], $name, $age, $gender];
            $total += (float)$h['base_price'];
        }

        // 3. Make a PNR that nobody else has
        $chk = $conn->prepare("SELECT 1 FROM bookings WHERE pnr = ?");
        do {
            $pnr = makePnr();
            $chk->bind_param("s", $pnr);
            $chk->execute();
            $taken = (bool)$chk->get_result()->fetch_row();
        } while ($taken);

        // 4. Save the booking
        $stmt = $conn->prepare("INSERT INTO bookings (pnr, user_id, flight_id, total_amount) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("siid", $pnr, $uid, $fid, $total);
        $stmt->execute();
        $bid = $conn->insert_id;

        // 5. Save each passenger with encrypted name (UNIQUE flight_id + seat_id blocks any double booking)
        $ins = $conn->prepare("INSERT INTO passengers (booking_id, flight_id, seat_id, name, age, gender) VALUES (?, ?, ?, ?, ?, ?)");
        foreach ($people as [$sid, $name, $age, $gender]) {
            $encName = encryptData($name);
            $ins->bind_param("iiisis", $bid, $fid, $sid, $encName, $age, $gender);
            $ins->execute();
        }

        // 6. Save the payment (demo only, card details are never stored)
        $methodName = $methods[$oldMethod];
        $stmt = $conn->prepare("INSERT INTO payments (booking_id, method, amount, status) VALUES (?, ?, ?, 'success')");
        $stmt->bind_param("isd", $bid, $methodName, $total);
        $stmt->execute();

        // 7. The seats are booked now, so the holds can go
        $stmt = $conn->prepare("DELETE FROM seat_holds WHERE flight_id = ? AND user_id = ?");
        $stmt->bind_param("ii", $fid, $uid);
        $stmt->execute();

        $conn->commit();
        header('Location: confirmation.php?pnr=' . $pnr);
        exit;

    } catch (RuntimeException $e) {
        $conn->rollback();
        $err = $e->getMessage();
    } catch (mysqli_sql_exception $e) {
        $conn->rollback();
        $err = ($e->getCode() == 1062)
            ? 'One of these seats was just booked by someone else. Please choose again.'
            : 'Booking failed and nothing was charged. Please try again.';
    }
}

/* ---------- Load the held seats for the page ---------- */
$stmt = $conn->prepare($holdSql);
$stmt->bind_param("ii", $fid, $uid);
$stmt->execute();
$held = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$total = array_sum(array_column($held, 'base_price'));
$secs = $held ? max(0, min(array_column($held, 'secs'))) : 0;
?>
<h3 class="mb-1">Passenger details</h3>
<p class="text-muted">
  <?php echo htmlspecialchars($flight['flight_no'] . ' · ' . $flight['ocity'] . ' (' . $flight['oc'] . ') → ' . $flight['dcity'] . ' (' . $flight['dc'] . ')'); ?>
  · <?php echo date('D, d M Y, H:i', strtotime($flight['departure_time'])); ?>
</p>

<?php if ($err) echo "<div class='alert alert-danger'>" . htmlspecialchars($err) . "</div>"; ?>

<?php if (!$held): ?>
  <div class="alert alert-warning">You have no seats held on this flight, or your 5 minutes ran out.</div>
  <a class="btn btn-primary" href="select_seats.php?flight_id=<?php echo $fid; ?>">Select seats again</a>
<?php else: ?>

<div class="alert alert-info">
  Your seats are held for <strong id="countdown">--:--</strong>. Finish before the timer ends.
</div>

<form method="POST" onsubmit="this.querySelector('.pay-btn').disabled = true;">
  <input type="hidden" name="confirm" value="1">

  <?php foreach ($held as $h): $sid = (int)$h['seat_id']; $o = $old[$sid] ?? []; ?>
  <div class="card shadow-sm p-3 mb-3">
    <div class="fw-bold mb-2">
      Seat <?php echo htmlspecialchars($h['seat_no']); ?>
      <span class="text-muted fw-normal">· <?php echo ucfirst($h['class']); ?> · ₹<?php echo number_format($h['base_price']); ?></span>
    </div>
    <div class="row g-2">
      <div class="col-md-6">
        <input class="form-control" name="p[<?php echo $sid; ?>][name]" placeholder="Full name" maxlength="100" required
               pattern="[a-zA-Z\s.'-]+" title="Name can only contain letters and spaces"
               oninput="this.value = this.value.replace(/[^a-zA-Z\s.'-]/g, '');"
               value="<?php echo htmlspecialchars($o['name'] ?? ''); ?>">
      </div>
      <div class="col-md-3">
        <input class="form-control" type="number" name="p[<?php echo $sid; ?>][age]" placeholder="Age" min="1" max="120" required
               value="<?php echo htmlspecialchars($o['age'] ?? ''); ?>">
      </div>
      <div class="col-md-3">
        <select class="form-select" name="p[<?php echo $sid; ?>][gender]" required>
          <option value="">Gender</option>
          <?php foreach ($genders as $k => $label): ?>
            <option value="<?php echo $k; ?>" <?php echo ($o['gender'] ?? '') === $k ? 'selected' : ''; ?>><?php echo $label; ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
  </div>
  <?php endforeach; ?>

  <div class="card shadow-sm p-3 mb-3">
    <div class="fw-bold mb-2">Payment (demo, no real money)</div>
    <div class="mb-2">
      <?php foreach ($methods as $k => $label): ?>
        <div class="form-check form-check-inline">
          <input class="form-check-input pay-method" type="radio" name="method" id="m_<?php echo $k; ?>" value="<?php echo $k; ?>"
                 <?php echo $oldMethod === $k ? 'checked' : ''; ?>>
          <label class="form-check-label" for="m_<?php echo $k; ?>"><?php echo $label; ?></label>
        </div>
      <?php endforeach; ?>
    </div>

    <div id="pay-card" class="row g-2">
      <div class="col-md-6"><input class="form-control" name="card_no" placeholder="Card number (any 16 digits)" maxlength="19"></div>
      <div class="col-md-3"><input class="form-control" placeholder="MM/YY" maxlength="5"></div>
      <div class="col-md-3"><input class="form-control" placeholder="CVV" maxlength="3"></div>
    </div>
    <div id="pay-upi" class="row g-2">
      <div class="col-md-6"><input class="form-control" name="upi_id" placeholder="UPI ID (name@okbank)"></div>
    </div>
    <div id="pay-netbanking" class="row g-2">
      <div class="col-md-6">
        <select class="form-select">
          <option>State Bank of India</option><option>HDFC Bank</option><option>ICICI Bank</option><option>Axis Bank</option>
        </select>
      </div>
    </div>
  </div>

  <div class="d-flex justify-content-between align-items-center mb-5">
    <div class="fs-5">Total: <strong>₹<?php echo number_format($total); ?></strong></div>
    <div class="d-flex gap-2">
      <a class="btn btn-outline-secondary" href="select_seats.php?flight_id=<?php echo $fid; ?>">Change seats</a>
      <button class="btn btn-primary pay-btn">Pay ₹<?php echo number_format($total); ?> and confirm</button>
    </div>
  </div>
</form>

<script>
function showPay() {
  var m = document.querySelector('.pay-method:checked').value;
  ['card', 'upi', 'netbanking'].forEach(function (k) {
    document.getElementById('pay-' + k).style.display = (k === m) ? '' : 'none';
  });
}
document.querySelectorAll('.pay-method').forEach(function (r) { r.addEventListener('change', showPay); });
showPay();

var secs = <?php echo $secs; ?>;
var el = document.getElementById('countdown');
function tick() {
  if (secs <= 0) { location.href = 'select_seats.php?flight_id=<?php echo $fid; ?>'; return; }
  el.textContent = String(Math.floor(secs / 60)).padStart(2, '0') + ':' + String(secs % 60).padStart(2, '0');
  secs--;
}
tick(); setInterval(tick, 1000);
</script>
<?php endif; ?>
<?php include '../includes/user_footer.php'; ?>