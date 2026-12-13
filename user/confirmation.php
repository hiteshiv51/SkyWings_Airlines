
<?php
include '../includes/user_header.php';
include '../includes/route_map.php';

$uid = (int)$_SESSION['user_id'];
$pnr = strtoupper(trim($_GET['pnr'] ?? ''));

$genders = [
    'M' => 'Male',
    'F' => 'Female',
    'O' => 'Other'
];

// Fetch booking details
$stmt = $conn->prepare("
    SELECT
        b.*,
        f.flight_no,
        f.departure_time,
        f.arrival_time,
        o.code AS oc,
        o.city AS ocity,
        o.latitude AS olat,
        o.longitude AS olng,
        d.code AS dc,
        d.city AS dcity,
        d.latitude AS dlat,
        d.longitude AS dlng,
        (
            SELECT method
            FROM payments
            WHERE booking_id = b.booking_id
              AND status = 'success'
            LIMIT 1
        ) AS method
    FROM bookings b
    JOIN flights f
        ON b.flight_id = f.flight_id
    JOIN airports o
        ON f.origin_airport_id = o.airport_id
    JOIN airports d
        ON f.destination_airport_id = d.airport_id
    WHERE b.pnr = ? AND b.user_id = ?
");

$stmt->bind_param("si", $pnr, $uid);
$stmt->execute();

$b = $stmt->get_result()->fetch_assoc();

if (!$b) {
    echo '<div class="alert alert-danger">Booking not found.</div>';
    echo '<a href="search.php">Back to search</a>';

    include '../includes/user_footer.php';
    exit;
}

// Fetch passenger details
$stmt = $conn->prepare("
    SELECT
        p.name,
        p.age,
        p.gender,
        s.seat_no,
        s.class
    FROM passengers p
    JOIN seats s
        ON s.seat_id = p.seat_id
    WHERE p.booking_id = ?
    ORDER BY CAST(s.seat_no AS UNSIGNED), s.seat_no
");

$stmt->bind_param("i", $b['booking_id']);
$stmt->execute();

$pax = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!-- Booking Status -->

<?php if ($b['status'] === 'cancelled'): ?>

    <div class="alert alert-danger">
        This booking (PNR
        <strong><?php echo htmlspecialchars($b['pnr']); ?></strong>)
        was cancelled.
    </div>

<?php else: ?>

    <div class="alert alert-success">
        Booking confirmed! Your PNR is
        <strong><?php echo htmlspecialchars($b['pnr']); ?></strong>.
    </div>

<?php endif; ?>


<!-- Flight Details Card -->

<div class="card shadow-sm p-3 mb-3">

    <div class="d-flex justify-content-between flex-wrap">

        <div>

            <div class="fw-bold fs-5">
                <?php echo htmlspecialchars($b['flight_no']); ?>
            </div>

            <div>
                <?php
                echo htmlspecialchars(
                    $b['ocity'] . ' (' . $b['oc'] . ') → ' .
                    $b['dcity'] . ' (' . $b['dc'] . ')'
                );
                ?>
            </div>

            <small class="text-muted">

                <?php
                echo date(
                    'D, d M Y, H:i',
                    strtotime($b['departure_time'])
                );
                ?>

                to

                <?php
                echo date(
                    'H:i',
                    strtotime($b['arrival_time'])
                );
                ?>

            </small>

        </div>

        <div class="text-end">

            <div class="text-muted small">PNR</div>

            <div class="fs-4 fw-bold">
                <?php echo htmlspecialchars($b['pnr']); ?>
            </div>

            <span class="badge <?php echo $b['status'] === 'confirmed' ? 'bg-success' : 'bg-danger'; ?>">
                <?php echo ucfirst(htmlspecialchars($b['status'])); ?>
            </span>

        </div>

    </div>

</div>


<!-- Flight Route Map -->

<?php
routeMap(
    'route',
    [
        'code' => $b['oc'],
        'city' => $b['ocity'],
        'lat' => $b['olat'],
        'lng' => $b['olng']
    ],
    [
        'code' => $b['dc'],
        'city' => $b['dcity'],
        'lat' => $b['dlat'],
        'lng' => $b['dlng']
    ],
    $b['departure_time'],
    $b['arrival_time']
);
?>


<!-- Passenger Details Table -->

<div class="table-responsive">

    <table class="table table-bordered bg-white">

        <thead class="table-dark">

            <tr>
                <th>Seat</th>
                <th>Class</th>
                <th>Name</th>
                <th>Age</th>
                <th>Gender</th>
            </tr>

        </thead>

        <tbody>

            <?php foreach ($pax as $p): ?>

                <tr>

                    <td>
                        <?php echo htmlspecialchars($p['seat_no']); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars(ucfirst($p['class'])); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($p['name']); ?>
                    </td>

                    <td>
                        <?php echo (int)$p['age']; ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($genders[$p['gender']] ?? ''); ?>
                    </td>

                </tr>

            <?php endforeach; ?>

        </tbody>

    </table>

</div>


<!-- Payment Details -->

<p>

    Paid

    <strong>
        ₹<?php echo number_format((float)$b['total_amount']); ?>
    </strong>

    by

    <?php echo htmlspecialchars($b['method'] ?? ''); ?>

    on

    <?php
    echo date(
        'd M Y, H:i',
        strtotime($b['booking_time'])
    );
    ?>.

</p>


<!-- Action Buttons -->

<?php if ($b['status'] === 'confirmed'): ?>

    <a
        class="btn btn-success"
        href="boarding_pass.php?pnr=<?php echo urlencode($b['pnr']); ?>"
    >
        🎫 Boarding Pass
    </a>

<?php endif; ?>

<a class="btn btn-primary" href="search.php">
    Book Another Flight
</a>


<?php
include '../includes/user_footer.php';
?>
