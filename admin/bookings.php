<?php include '../includes/admin_header.php';

$q = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';

$sql = "
  SELECT b.booking_id, b.pnr, b.status, b.total_amount, b.booking_time,
         u.name AS uname, u.email,
         f.flight_no, f.departure_time,
         o.code AS oc, d.code AS dc,
         (SELECT GROUP_CONCAT(CONCAT(s.seat_no, ' ', p.name) ORDER BY s.seat_no SEPARATOR ', ')
            FROM passengers p JOIN seats s ON s.seat_id = p.seat_id
           WHERE p.booking_id = b.booking_id) AS pax_list,
         (SELECT COALESCE(SUM(amount), 0) FROM payments
           WHERE booking_id = b.booking_id AND status = 'refunded') AS refunded
  FROM bookings b
  JOIN users u    ON u.user_id = b.user_id
  JOIN flights f  ON f.flight_id = b.flight_id
  JOIN airports o ON f.origin_airport_id = o.airport_id
  JOIN airports d ON f.destination_airport_id = d.airport_id
  WHERE 1 = 1";
$types = '';
$params = [];

if ($q !== '') {
    $sql .= " AND (b.pnr = ? OR u.name LIKE ? OR u.email LIKE ?)";
    $like = '%' . $q . '%';
    $pnr = strtoupper($q);
    $types .= 'sss';
    array_push($params, $pnr, $like, $like);
}
if (in_array($status, ['confirmed', 'cancelled'], true)) {
    $sql .= " AND b.status = ?";
    $types .= 's';
    $params[] = $status;
}
$sql .= " ORDER BY b.booking_time DESC LIMIT 200";

$stmt = $conn->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<style>
  .pnr-badge {
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    background: #0B1F3A;
    color: #FFFFFF;
    font-weight: 800;
    font-size: 0.82rem;
    letter-spacing: 0.06em;
    padding: 5px 10px;
    border-radius: 8px;
    display: inline-block;
  }
</style>

<!-- Aviation Page Header -->
<div class="page-sky-header">
  <div>
    <h3>Passenger Bookings</h3>
    <p>Search reservations by PNR, customer name, email, or booking status.</p>
  </div>
  <div class="sky-count-pill">
    🎫 <?php echo count($rows); ?> Booking<?php echo count($rows) === 1 ? '' : 's'; ?> Found
  </div>
</div>

<!-- Filter Glass Bar -->
<div class="glass-panel p-4 mb-4">
  <form method="GET" class="row g-3 align-items-center">
    <div class="col-md-6">
      <input class="form-control" name="q" placeholder="Search by PNR, customer name, or email..." value="<?php echo htmlspecialchars($q); ?>">
    </div>
    <div class="col-md-3">
      <select class="form-select" name="status">
        <option value="">All statuses</option>
        <option value="confirmed" <?php echo $status === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
        <option value="cancelled" <?php echo $status === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
      </select>
    </div>
    <div class="col-md-3 d-flex gap-2">
      <button class="btn btn-primary w-100 fw-bold">🔎 Search</button>
      <a class="btn btn-outline-secondary rounded-3 px-3" href="bookings.php">Clear</a>
    </div>
  </form>
</div>

<!-- Bookings Table -->
<div class="glass-panel overflow-hidden">
  <div class="table-responsive">
    <table class="table sky-table align-middle small">
      <thead>
        <tr>
          <th>PNR</th>
          <th>Customer</th>
          <th>Flight</th>
          <th>Departure</th>
          <th>Passengers</th>
          <th>Amount</th>
          <th>Status</th>
          <th>Booked on</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><span class="pnr-badge"><?php echo htmlspecialchars($r['pnr']); ?></span></td>
          <td>
            <div class="fw-bold" style="color:#0B1F3A;"><?php echo htmlspecialchars($r['uname']); ?></div>
            <div class="text-muted"><?php echo htmlspecialchars($r['email']); ?></div>
          </td>
          <td>
            <span class="fw-bold" style="color:#12489B;"><?php echo htmlspecialchars($r['flight_no']); ?></span>
            <span class="fw-semibold ms-1"><?php echo htmlspecialchars($r['oc'] . ' ✈ ' . $r['dc']); ?></span>
          </td>
          <td class="fw-medium"><?php echo date('d M Y, H:i', strtotime($r['departure_time'])); ?></td>
          <td style="max-width:220px;"><?php echo htmlspecialchars($r['pax_list'] ?? ''); ?></td>
          <td class="fw-bold" style="color:#0B1F3A;">
            ₹<?php echo number_format($r['total_amount']); ?>
            <?php if ($r['refunded'] > 0): ?>
              <br><span class="text-success fw-semibold">Refunded ₹<?php echo number_format($r['refunded']); ?></span>
            <?php endif; ?>
          </td>
          <td>
            <?php if ($r['status'] === 'cancelled'): ?>
              <span class="badge rounded-pill px-3 py-1" style="background:#FEE2E2; color:#B91C1C;">Cancelled</span>
            <?php else: ?>
              <span class="badge rounded-pill px-3 py-1" style="background:#DCFCE7; color:#15803D;">Confirmed</span>
            <?php endif; ?>
          </td>
          <td class="text-muted"><?php echo date('d M Y, H:i', strtotime($r['booking_time'])); ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?>
        <tr>
          <td colspan="8" class="text-center text-muted py-4">No bookings match your search criteria.</td>
        </tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include '../includes/admin_footer.php'; ?>