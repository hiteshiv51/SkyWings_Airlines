<?php include '../includes/user_header.php';
include '../config/crypto.php';
$AIRLINE = 'SkyWings';
$uid = (int)$_SESSION['user_id'];
$pnr = strtoupper(trim($_GET['pnr'] ?? ''));

$stmt = $conn->prepare("
  SELECT b.booking_id, b.pnr, b.status,
         f.flight_id, f.flight_no, f.departure_time, f.arrival_time, f.status AS fstatus,
         o.code AS oc, o.city AS ocity, d.code AS dc, d.city AS dcity
  FROM bookings b
  JOIN flights f  ON f.flight_id = b.flight_id
  JOIN airports o ON f.origin_airport_id = o.airport_id
  JOIN airports d ON f.destination_airport_id = d.airport_id
  WHERE b.pnr = ? AND b.user_id = ?");
$stmt->bind_param("si", $pnr, $uid);
$stmt->execute();
$b = $stmt->get_result()->fetch_assoc();

if (!$b) {
    echo '<div class="alert alert-danger rounded-4 border-0 shadow-sm">Booking not found.</div><a class="btn btn-primary rounded-pill px-4" href="my_bookings.php">Back to my bookings</a>';
    include '../includes/user_footer.php';
    exit;
}
if ($b['status'] !== 'confirmed' || $b['fstatus'] === 'cancelled') {
    echo '<div class="alert alert-warning rounded-4 border-0 shadow-sm">No boarding pass is available, because this booking or flight was cancelled.</div>'
       . '<a class="btn btn-primary rounded-pill px-4" href="my_bookings.php">Back to my bookings</a>';
    include '../includes/user_footer.php';
    exit;
}

$stmt = $conn->prepare("
  SELECT p.passenger_id, p.name, s.seat_no, s.class
  FROM passengers p JOIN seats s ON s.seat_id = p.seat_id
  WHERE p.booking_id = ?
  ORDER BY CAST(s.seat_no AS UNSIGNED), s.seat_no");
$stmt->bind_param("i", $b['booking_id']);
$stmt->execute();
$pax = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$dep = strtotime($b['departure_time']);
$boarding = date('H:i', $dep - 45 * 60);
$gate = chr(65 + $b['flight_id'] % 4) . (($b['flight_id'] * 7) % 20 + 1);
$zone = ['business' => 1, 'premium' => 2, 'economy' => 3];
?>

<style>
  /* Premium Perforated Aviation Boarding Pass */
  .bpass {
    display: flex;
    background: #FFFFFF;
    border-radius: 26px;
    overflow: hidden;
    margin-bottom: 24px;
    box-shadow: 0 20px 50px rgba(11, 35, 74, 0.16);
    border: 1px solid rgba(255, 255, 255, 0.95);
    position: relative;
  }

  .bp-main {
    flex: 1;
    display: flex;
    flex-direction: column;
  }

  .bp-head {
    background: linear-gradient(135deg, #0D2B59 0%, #174B9A 65%, #2D6BC4 100%);
    color: #FFFFFF;
    padding: 18px 30px;
    display: flex;
    align-items: center;
    justify-content: space-between;
  }

  .bp-airline {
    font-weight: 800;
    font-size: 1.15rem;
    letter-spacing: -0.01em;
    display: inline-flex;
    align-items: center;
    gap: 8px;
  }

  .bp-title {
    font-size: 0.76rem;
    font-weight: 800;
    letter-spacing: 0.14em;
    background: rgba(255, 255, 255, 0.16);
    border: 1px solid rgba(255, 255, 255, 0.35);
    padding: 5px 14px;
    border-radius: 999px;
  }

  .bp-body {
    padding: 28px 32px;
    flex: 1;
  }

  .bp-route {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding-bottom: 22px;
    margin-bottom: 22px;
    border-bottom: 1.5px dashed #DCE5F2;
  }

  .bp-code {
    font-size: 2.35rem;
    font-weight: 800;
    color: #0B1F3A;
    line-height: 1;
    letter-spacing: -0.02em;
  }

  .bp-city {
    font-size: 0.88rem;
    font-weight: 600;
    color: #64748B;
    margin-top: 4px;
  }

  .bp-arrow {
    flex: 1;
    margin: 0 28px;
    height: 2px;
    background: linear-gradient(90deg, #CBD5E1, #12489B, #CBD5E1);
    position: relative;
  }

  .bp-arrow span {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    background: #FFFFFF;
    color: #12489B;
    font-size: 1.25rem;
    padding: 0 10px;
  }

  .bp-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px 16px;
  }

  .bp-label {
    font-size: 0.7rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.07em;
    color: #64748B;
    margin-bottom: 3px;
  }

  .bp-value {
    font-size: 0.98rem;
    font-weight: 700;
    color: #0B1F3A;
  }

  .bp-value.big {
    font-size: 1.35rem;
    font-weight: 800;
    color: #12489B;
  }

  /* Tear-Off QR Stub */
  .bp-stub {
    width: 240px;
    background: #F6F9FE;
    border-left: 2px dashed #CBD5E1;
    padding: 26px 22px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
    position: relative;
  }

  .bp-stub::before,
  .bp-stub::after {
    content: "";
    position: absolute;
    left: -13px;
    width: 24px;
    height: 24px;
    border-radius: 50%;
    background: #DCE8F7;
  }

  .bp-stub::before { top: -12px; }
  .bp-stub::after  { bottom: -12px; }

  .qr-box {
    background: #FFFFFF;
    padding: 12px;
    border-radius: 16px;
    border: 1.5px solid #DCE5F2;
    box-shadow: 0 6px 16px rgba(11, 31, 58, 0.06);
    margin-bottom: 14px;
  }

  .bp-pnr {
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    font-size: 1.15rem;
    font-weight: 800;
    color: #0B1F3A;
    letter-spacing: 0.08em;
  }

  @media (max-width: 767px) {
    .bpass { flex-direction: column; }
    .bp-grid { grid-template-columns: repeat(2, 1fr); }
    .bp-stub {
      width: 100%;
      border-left: none;
      border-top: 2px dashed #CBD5E1;
    }
    .bp-stub::before, .bp-stub::after { display: none; }
  }

  @media print {
    body { background: #FFFFFF !important; }
    .no-print, .sky-user-nav { display: none !important; }
    .bpass { box-shadow: none; border: 1.5px solid #CBD5E1; break-inside: avoid; }
    .bp-stub::before, .bp-stub::after { background: #FFFFFF; border: 1px solid #CBD5E1; }
  }
</style>

<!-- Aviation Page Header -->
<div class="page-sky-header no-print">
  <div>
    <h3>Digital Boarding Pass</h3>
    <p>Present this QR pass at security check and boarding gate <?php echo htmlspecialchars($gate); ?>.</p>
  </div>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-light rounded-pill px-3 fw-semibold" href="confirmation.php?pnr=<?php echo urlencode($b['pnr']); ?>">← Back</a>
    <button class="btn btn-light rounded-pill px-4 fw-bold" style="color:#0B1F3A;" onclick="window.print()">🖨 Print / Save PDF</button>
  </div>
</div>

<?php if ($b['fstatus'] === 'delayed'): ?>
  <div class="alert alert-warning rounded-4 border-0 shadow-sm fw-semibold no-print mb-4">
    ⚠ This flight is delayed. Check the airport screens for the updated boarding time.
  </div>
<?php endif; ?>

<?php foreach ($pax as $p):
    $paxName = decryptData($p['name']);
    $qrText = "$AIRLINE | PNR {$b['pnr']} | {$b['flight_no']} | {$b['oc']} to {$b['dc']} | "
            . date('d M Y H:i', $dep) . " | SEAT {$p['seat_no']} | {$paxName}";
?>
<div class="bpass">
  <div class="bp-main">
    <div class="bp-head">
      <span class="bp-airline">✈ <?php echo htmlspecialchars($AIRLINE); ?></span>
      <span class="bp-title">BOARDING PASS</span>
    </div>
    <div class="bp-body">
      <div class="bp-route">
        <div>
          <div class="bp-code"><?php echo htmlspecialchars($b['oc']); ?></div>
          <div class="bp-city"><?php echo htmlspecialchars($b['ocity']); ?></div>
        </div>
        <div class="bp-arrow"><span>✈</span></div>
        <div class="text-end">
          <div class="bp-code"><?php echo htmlspecialchars($b['dc']); ?></div>
          <div class="bp-city"><?php echo htmlspecialchars($b['dcity']); ?></div>
        </div>
      </div>

      <div class="bp-grid">
        <div><div class="bp-label">Passenger</div><div class="bp-value"><?php echo htmlspecialchars($paxName); ?></div></div>
        <div><div class="bp-label">Flight</div><div class="bp-value"><?php echo htmlspecialchars($b['flight_no']); ?></div></div>
        <div><div class="bp-label">Date</div><div class="bp-value"><?php echo date('d M Y', $dep); ?></div></div>
        <div><div class="bp-label">Departs</div><div class="bp-value"><?php echo date('H:i', $dep); ?></div></div>

        <div><div class="bp-label">Boarding</div><div class="bp-value big"><?php echo $boarding; ?></div></div>
        <div><div class="bp-label">Gate</div><div class="bp-value big"><?php echo $gate; ?></div></div>
        <div><div class="bp-label">Seat</div><div class="bp-value big"><?php echo htmlspecialchars($p['seat_no']); ?></div></div>
        <div><div class="bp-label">Class · Zone</div><div class="bp-value"><?php echo ucfirst($p['class']) . ' · ' . $zone[$p['class']]; ?></div></div>
      </div>
    </div>
  </div>

  <div class="bp-stub">
    <div class="qr-box"><div class="qr" data-text="<?php echo htmlspecialchars($qrText); ?>"></div></div>
    <div class="bp-label">PNR Reference</div>
    <div class="bp-pnr"><?php echo htmlspecialchars($b['pnr']); ?></div>
    <div class="small fw-semibold text-muted mt-1">Seat <?php echo htmlspecialchars($p['seat_no']); ?> · Gate <?php echo $gate; ?></div>
  </div>
</div>
<?php endforeach; ?>

<div class="glass-panel p-3 text-center small text-muted fw-medium no-print">
  ℹ Boarding gate closes 20 minutes before departure. Please carry a valid government-issued photo ID.
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
document.querySelectorAll('.qr').forEach(function (el) {
  new QRCode(el, {
    text: el.dataset.text,
    width: 130, height: 130,
    colorDark: '#0B1F3A', colorLight: '#FFFFFF'
  });
});
</script>
<?php include '../includes/user_footer.php'; ?>