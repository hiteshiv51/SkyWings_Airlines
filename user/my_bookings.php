<?php
include '../includes/user_header.php';

$uid = (int)$_SESSION['user_id'];
$msg = '';
$err = '';

function refundPercent($minsLeft, $flightStatus) {
    if ($flightStatus === 'cancelled') return 100;

    $hours = $minsLeft / 60;

    if ($hours > 48) return 100;
    if ($hours >= 24) return 50;

    return 0;
}

/* ---------- Cancel a booking ---------- */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel'])) {

    $bid = (int)$_POST['booking_id'];

    try {
        $conn->begin_transaction();

        $stmt = $conn->prepare("
            SELECT
                b.booking_id,
                b.pnr,
                b.total_amount,
                b.status,
                f.status AS fstatus,
                TIMESTAMPDIFF(
                    MINUTE,
                    NOW(),
                    f.departure_time
                ) AS mins_left
            FROM bookings b
            JOIN flights f
                ON f.flight_id = b.flight_id
            WHERE b.booking_id = ?
              AND b.user_id = ?
            FOR UPDATE
        ");

        $stmt->bind_param("ii", $bid, $uid);
        $stmt->execute();

        $b = $stmt->get_result()->fetch_assoc();

        if (!$b) {
            throw new RuntimeException('Booking not found.');
        }

        if ($b['status'] !== 'confirmed') {
            throw new RuntimeException('This booking is already cancelled.');
        }

        if ($b['mins_left'] <= 0 && $b['fstatus'] !== 'cancelled') {
            throw new RuntimeException(
                'This flight has already departed, so it cannot be cancelled.'
            );
        }

        $pct = refundPercent($b['mins_left'], $b['fstatus']);

        $refund = round(
            $b['total_amount'] * $pct / 100,
            2
        );

        // 1. Mark booking as cancelled
        $stmt = $conn->prepare("
            UPDATE bookings
            SET status = 'cancelled'
            WHERE booking_id = ?
        ");

        $stmt->bind_param("i", $bid);
        $stmt->execute();

        // 2. Release passenger seats
        $stmt = $conn->prepare("
            UPDATE passengers
            SET flight_id = NULL
            WHERE booking_id = ?
        ");

        $stmt->bind_param("i", $bid);
        $stmt->execute();

        // 3. Record refund
        if ($refund > 0) {

            $stmt = $conn->prepare("
                INSERT INTO payments
                    (booking_id, method, amount, status)
                VALUES (?, 'Refund', ?, 'refunded')
            ");

            $stmt->bind_param("id", $bid, $refund);
            $stmt->execute();
        }

        $conn->commit();

        $msg = "Booking {$b['pnr']} cancelled. Refund: ₹"
             . number_format($refund)
             . " ($pct%).";

    } catch (RuntimeException $e) {

        $conn->rollback();
        $err = $e->getMessage();

    } catch (mysqli_sql_exception $e) {

        $conn->rollback();

        $err = 'Could not cancel the booking. Please try again.';
    }
}


/* ---------- Load all bookings of this user ---------- */

$stmt = $conn->prepare("
    SELECT
        b.booking_id,
        b.pnr,
        b.status,
        b.total_amount,
        b.booking_time,

        f.flight_no,
        f.departure_time,
        f.arrival_time,
        f.status AS fstatus,

        o.code AS oc,
        o.city AS ocity,

        d.code AS dc,
        d.city AS dcity,

        TIMESTAMPDIFF(
            MINUTE,
            NOW(),
            f.departure_time
        ) AS mins_left,

        (
            SELECT GROUP_CONCAT(
                s.seat_no
                ORDER BY s.seat_no
                SEPARATOR ', '
            )
            FROM passengers p
            JOIN seats s ON s.seat_id = p.seat_id
            WHERE p.booking_id = b.booking_id
        ) AS seat_list,

        (
            SELECT COUNT(*)
            FROM passengers p
            WHERE p.booking_id = b.booking_id
        ) AS pax,

        (
            SELECT COALESCE(SUM(amount), 0)
            FROM payments
            WHERE booking_id = b.booking_id
              AND status = 'refunded'
        ) AS refunded

    FROM bookings b

    JOIN flights f
        ON f.flight_id = b.flight_id

    JOIN airports o
        ON f.origin_airport_id = o.airport_id

    JOIN airports d
        ON f.destination_airport_id = d.airport_id

    WHERE b.user_id = ?

    ORDER BY f.departure_time DESC
");

$stmt->bind_param("i", $uid);
$stmt->execute();

$bookings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<style>
  .trip-card {
    background: rgba(255, 255, 255, 0.96);
    border: 1px solid rgba(255, 255, 255, 0.95);
    border-radius: 22px;
    padding: 24px 28px;
    margin-bottom: 16px;
    box-shadow: 0 12px 32px rgba(13, 38, 76, 0.09);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
  }

  .trip-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 18px 40px rgba(13, 38, 76, 0.14);
  }

  .pnr-chip {
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    background: #0B1F3A;
    color: #FFFFFF;
    font-size: 1.05rem;
    font-weight: 800;
    letter-spacing: 0.08em;
    padding: 6px 13px;
    border-radius: 10px;
    display: inline-block;
    margin-bottom: 8px;
  }

  .seat-tag {
    display: inline-block;
    background: #EEF5FE;
    color: #12489B;
    font-weight: 700;
    font-size: 0.8rem;
    padding: 3px 10px;
    border-radius: 7px;
  }

  .btn-cancel-soft {
    background: #FEF2F2;
    color: #DC2626;
    border: 1px solid #FECACA;
    font-weight: 600;
    border-radius: 9px;
    transition: all 0.18s ease;
  }

  .btn-cancel-soft:hover {
    background: #DC2626;
    color: #FFFFFF;
    border-color: #DC2626;
  }
</style>

<!-- Aviation Page Header -->
<div class="page-sky-header">
  <div>
    <h3>My Trips &amp; Bookings</h3>
    <p>View reservations, download QR boarding passes, or manage cancellations.</p>
  </div>
  <div class="sky-count-pill">
    🎫 <?php echo count($bookings); ?> Reservation<?php echo count($bookings) === 1 ? '' : 's'; ?>
  </div>
</div>

<!-- Success Message -->
<?php if ($msg): ?>
  <div class="alert alert-success rounded-4 border-0 shadow-sm fw-semibold mb-4">
    ✓ <?php echo htmlspecialchars($msg); ?>
  </div>
<?php endif; ?>

<!-- Error Message -->
<?php if ($err): ?>
  <div class="alert alert-danger rounded-4 border-0 shadow-sm fw-semibold mb-4">
    ⚠ <?php echo htmlspecialchars($err); ?>
  </div>
<?php endif; ?>

<!-- No Bookings -->
<?php if (!$bookings): ?>
  <div class="glass-panel text-center p-5">
    <div style="font-size: 3rem;" class="mb-2">✈️</div>
    <h5 class="fw-bold" style="color:#0B1F3A;">No trips booked yet</h5>
    <p class="text-muted mb-3">Ready for takeoff? Search flights across India and pick your seat.</p>
    <a href="search.php" class="btn btn-primary rounded-pill px-4 py-2 fw-bold">🔎 Search flights</a>
  </div>
<?php endif; ?>

<!-- Booking Cards -->
<?php foreach ($bookings as $b):

    $departed = $b['mins_left'] <= 0;

    if ($b['status'] === 'cancelled') {
        $label = 'Cancelled';
        $badgeStyle = 'background:#FEE2E2; color:#B91C1C;';
    } elseif ($b['fstatus'] === 'cancelled') {
        $label = 'Flight cancelled by airline';
        $badgeStyle = 'background:#FEF3C7; color:#B45309;';
    } elseif ($departed) {
        $label = 'Completed';
        $badgeStyle = 'background:#E2E8F0; color:#475569;';
    } else {
        $label = 'Confirmed';
        $badgeStyle = 'background:#DCFCE7; color:#15803D;';
    }

    $canCancel = (
        $b['status'] === 'confirmed' &&
        (!$departed || $b['fstatus'] === 'cancelled')
    );

    $canBoard = (
        $b['status'] === 'confirmed' &&
        $b['fstatus'] !== 'cancelled'
    );

    $pct = refundPercent($b['mins_left'], $b['fstatus']);
    $preview = round($b['total_amount'] * $pct / 100);
?>

<div class="trip-card">
  <div class="row align-items-center g-3">

    <!-- PNR and Status -->
    <div class="col-md-3">
      <div class="small fw-bold text-uppercase text-muted mb-1" style="letter-spacing:0.05em;">PNR Reference</div>
      <div><span class="pnr-chip"><?php echo htmlspecialchars($b['pnr']); ?></span></div>
      <span class="badge rounded-pill px-3 py-1" style="<?php echo $badgeStyle; ?>">
        <?php echo htmlspecialchars($label); ?>
      </span>
    </div>

    <!-- Flight Details -->
    <div class="col-md-4">
      <div class="fw-bold fs-6 mb-1" style="color:#0B1F3A;">
        <span style="color:#12489B;"><?php echo htmlspecialchars($b['flight_no']); ?></span> ·
        <?php
        echo htmlspecialchars(
            $b['ocity'] . ' (' . $b['oc'] . ') ✈ ' .
            $b['dcity'] . ' (' . $b['dc'] . ')'
        );
        ?>
      </div>

      <div class="small text-muted fw-medium mb-2">
        📅 <?php echo date('D, d M Y, H:i', strtotime($b['departure_time'])); ?>
      </div>

      <div class="small">
        <span class="seat-tag">💺 <?php echo htmlspecialchars($b['seat_list'] ?? ''); ?></span>
        <span class="text-muted ms-1 fw-medium">(<?php echo (int)$b['pax']; ?> passenger<?php echo (int)$b['pax'] === 1 ? '' : 's'; ?>)</span>
      </div>
    </div>

    <!-- Payment Details -->
    <div class="col-md-2">
      <div class="small fw-semibold text-muted">Total Paid</div>
      <div class="fs-4 fw-bold" style="color:#0B1F3A;">
        ₹<?php echo number_format($b['total_amount']); ?>
      </div>

      <?php if ($b['refunded'] > 0): ?>
        <div class="small text-success fw-semibold">
          ✓ Refunded ₹<?php echo number_format($b['refunded']); ?>
        </div>
      <?php endif; ?>
    </div>

    <!-- Action Buttons -->
    <div class="col-md-3 text-md-end">
      <div class="d-flex flex-wrap justify-content-md-end gap-2">
        <!-- View Booking -->
        <a
          class="btn btn-outline-primary btn-sm rounded-3 fw-semibold px-3"
          href="confirmation.php?pnr=<?php echo urlencode($b['pnr']); ?>"
        >
          View
        </a>

        <!-- Boarding Pass -->
        <?php if ($canBoard): ?>
          <a
            class="btn btn-success btn-sm rounded-3 fw-semibold px-3"
            href="boarding_pass.php?pnr=<?php echo urlencode($b['pnr']); ?>"
          >
            🎫 Pass
          </a>
        <?php endif; ?>

        <!-- Cancel Booking -->
        <?php if ($canCancel): ?>
          <form
            method="POST"
            class="d-inline"
            onsubmit="return confirm(
              'Cancel this booking? You will get a refund of ₹<?php echo number_format($preview); ?> (<?php echo $pct; ?>%).'
            );"
          >
            <input
              type="hidden"
              name="booking_id"
              value="<?php echo (int)$b['booking_id']; ?>"
            >
            <button
              type="submit"
              name="cancel"
              class="btn btn-cancel-soft btn-sm px-3"
            >
              Cancel
            </button>
          </form>
        <?php endif; ?>
      </div>

      <?php if ($canCancel): ?>
        <div class="small text-muted mt-2">
          Refund if cancelled now: <strong><?php echo $pct; ?>%</strong>
        </div>
      <?php endif; ?>
    </div>

  </div>
</div>

<?php endforeach; ?>

<?php include '../includes/user_footer.php'; ?>