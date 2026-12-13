
<?php
include '../includes/admin_header.php';

/* 1. Money summary */

$money = $conn->query("
    SELECT
        COALESCE(SUM(CASE WHEN status = 'success' THEN amount END), 0) AS earned,
        COALESCE(SUM(CASE WHEN status = 'refunded' THEN amount END), 0) AS refunded
    FROM payments
")->fetch_assoc();

$net = $money['earned'] - $money['refunded'];


/* 2. Booking counts */

$counts = $conn->query("
    SELECT
        SUM(status = 'confirmed') AS confirmed,
        SUM(status = 'cancelled') AS cancelled,
        (SELECT COUNT(*) FROM passengers WHERE flight_id IS NOT NULL) AS seats_sold
    FROM bookings
")->fetch_assoc();


/* 3. Revenue and bookings per route */

$routes = $conn->query("
    SELECT
        o.code AS oc,
        d.code AS dc,
        COUNT(DISTINCT b.booking_id) AS bookings,
        COUNT(p.passenger_id) AS passengers,
        COALESCE(SUM(p_rev.amount), 0) AS revenue
    FROM bookings b
    JOIN flights f
        ON f.flight_id = b.flight_id
    JOIN airports o
        ON f.origin_airport_id = o.airport_id
    JOIN airports d
        ON f.destination_airport_id = d.airport_id
    LEFT JOIN passengers p
        ON p.booking_id = b.booking_id
    LEFT JOIN (
        SELECT booking_id, SUM(amount) AS amount
        FROM payments
        WHERE status = 'success'
        GROUP BY booking_id
    ) p_rev
        ON p_rev.booking_id = b.booking_id
        AND p.passenger_id = (
            SELECT MIN(passenger_id)
            FROM passengers
            WHERE booking_id = b.booking_id
        )
    WHERE b.status = 'confirmed'
    GROUP BY o.code, d.code
    ORDER BY revenue DESC
")->fetch_all(MYSQLI_ASSOC);


/* 4. Occupancy of upcoming flights */

$occ = $conn->query("
    SELECT
        f.flight_no,
        f.departure_time,
        o.code AS oc,
        d.code AS dc,
        (
            SELECT COUNT(*)
            FROM seats s
            WHERE s.aircraft_id = f.aircraft_id
        ) AS total,
        (
            SELECT COUNT(*)
            FROM passengers p
            WHERE p.flight_id = f.flight_id
        ) AS booked
    FROM flights f
    JOIN airports o
        ON f.origin_airport_id = o.airport_id
    JOIN airports d
        ON f.destination_airport_id = d.airport_id
    WHERE f.departure_time > NOW()
      AND f.status <> 'cancelled'
    ORDER BY f.departure_time
")->fetch_all(MYSQLI_ASSOC);


/* 5. Seats sold by class */

$classes = $conn->query("
    SELECT
        s.class,
        COUNT(*) AS sold
    FROM passengers p
    JOIN seats s
        ON s.seat_id = p.seat_id
    WHERE p.flight_id IS NOT NULL
    GROUP BY s.class
    ORDER BY FIELD(s.class, 'business', 'premium', 'economy')
")->fetch_all(MYSQLI_ASSOC);


/* 6. Bookings per day, last 14 days */

$daily = $conn->query("
    SELECT
        DATE(booking_time) AS day,
        COUNT(*) AS bookings,
        SUM(total_amount) AS amount
    FROM bookings
    WHERE booking_time >= CURDATE() - INTERVAL 13 DAY
    GROUP BY DATE(booking_time)
    ORDER BY day
")->fetch_all(MYSQLI_ASSOC);

?>

<h3 class="mb-4">Reports</h3>


<!-- SUMMARY CARDS -->

<div class="row g-3 mb-4">

    <?php

    $cards = [
        'Money earned' => '₹' . number_format($money['earned']),
        'Refunded' => '₹' . number_format($money['refunded']),
        'Net revenue' => '₹' . number_format($net),
        'Confirmed' => (int)$counts['confirmed'],
        'Cancelled' => (int)$counts['cancelled'],
        'Seats sold' => (int)$counts['seats_sold']
    ];

    foreach ($cards as $label => $value):
    ?>

        <div class="col-6 col-md-4 col-lg-2">

            <div class="card text-center shadow-sm p-3 h-100">

                <div class="fs-4 fw-bold">
                    <?php echo $value; ?>
                </div>

                <div class="text-muted small">
                    <?php echo $label; ?>
                </div>

            </div>

        </div>

    <?php endforeach; ?>

</div>


<!-- CHART DASHBOARD -->

<div class="row g-3 mb-4">

    <!-- Daily Bookings Chart -->

    <div class="col-lg-8">

        <div class="card shadow-sm p-3 h-100">

            <h6>Bookings in the last 14 days</h6>

            <div style="height:260px">
                <canvas id="chDaily"></canvas>
            </div>

        </div>

    </div>


    <!-- Seats by Class Chart -->

    <div class="col-lg-4">

        <div class="card shadow-sm p-3 h-100">

            <h6>Seats sold by class</h6>

            <div style="height:260px">
                <canvas id="chClass"></canvas>
            </div>

        </div>

    </div>


    <!-- Revenue by Route Chart -->

    <div class="col-lg-6">

        <div class="card shadow-sm p-3 h-100">

            <h6>Revenue by route</h6>

            <div style="height:280px">
                <canvas id="chRoute"></canvas>
            </div>

        </div>

    </div>


    <!-- Flight Occupancy Chart -->

    <div class="col-lg-6">

        <div class="card shadow-sm p-3 h-100">

            <h6>Occupancy of upcoming flights (%)</h6>

            <div style="height:<?php echo max(220, count($occ) * 30); ?>px">
                <canvas id="chOcc"></canvas>
            </div>

        </div>

    </div>

</div>


<!-- REVENUE BY ROUTE TABLE -->

<h5>Revenue by route</h5>

<div class="table-responsive mb-4">

    <table class="table table-bordered bg-white small">

        <thead class="table-dark">

            <tr>
                <th>Route</th>
                <th>Bookings</th>
                <th>Passengers</th>
                <th>Revenue</th>
            </tr>

        </thead>

        <tbody>

            <?php foreach ($routes as $r): ?>

                <tr>

                    <td>
                        <?php echo htmlspecialchars($r['oc'] . ' → ' . $r['dc']); ?>
                    </td>

                    <td>
                        <?php echo (int)$r['bookings']; ?>
                    </td>

                    <td>
                        <?php echo (int)$r['passengers']; ?>
                    </td>

                    <td>
                        ₹<?php echo number_format($r['revenue']); ?>
                    </td>

                </tr>

            <?php endforeach; ?>

            <?php if (!$routes): ?>

                <tr>
                    <td colspan="4" class="text-muted">
                        No confirmed bookings yet.
                    </td>
                </tr>

            <?php endif; ?>

        </tbody>

    </table>

</div>


<!-- OCCUPANCY TABLE -->

<h5>Occupancy of upcoming flights</h5>

<div class="table-responsive mb-4">

    <table class="table table-bordered bg-white small align-middle">

        <thead class="table-dark">

            <tr>
                <th>Flight</th>
                <th>Route</th>
                <th>Departure</th>
                <th>Booked / Total</th>
                <th style="width:30%">Occupancy</th>
            </tr>

        </thead>

        <tbody>

            <?php foreach ($occ as $f):

                $pct = $f['total']
                    ? round($f['booked'] / $f['total'] * 100, 1)
                    : 0;

            ?>

                <tr>

                    <td>
                        <?php echo htmlspecialchars($f['flight_no']); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($f['oc'] . ' → ' . $f['dc']); ?>
                    </td>

                    <td>
                        <?php echo date('d M, H:i', strtotime($f['departure_time'])); ?>
                    </td>

                    <td>
                        <?php echo (int)$f['booked'] . ' / ' . (int)$f['total']; ?>
                    </td>

                    <td>

                        <div class="progress" style="height:18px">

                            <div
                                class="progress-bar"
                                style="width: <?php echo $pct; ?>%"
                            >
                                <?php echo $pct; ?>%
                            </div>

                        </div>

                    </td>

                </tr>

            <?php endforeach; ?>

        </tbody>

    </table>

</div>


<!-- SEATS SOLD AND DAILY BOOKINGS TABLES -->

<div class="row g-4 mb-5">

    <!-- Seats Sold by Class -->

    <div class="col-md-5">

        <h5>Seats sold by class</h5>

        <table class="table table-bordered bg-white small">

            <thead class="table-dark">

                <tr>
                    <th>Class</th>
                    <th>Seats sold</th>
                </tr>

            </thead>

            <tbody>

                <?php foreach ($classes as $c): ?>

                    <tr>

                        <td>
                            <?php echo htmlspecialchars(ucfirst($c['class'])); ?>
                        </td>

                        <td>
                            <?php echo (int)$c['sold']; ?>
                        </td>

                    </tr>

                <?php endforeach; ?>

                <?php if (!$classes): ?>

                    <tr>
                        <td colspan="2" class="text-muted">
                            No seats sold yet.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>


    <!-- Daily Bookings -->

    <div class="col-md-7">

        <h5>Bookings in the last 14 days</h5>

        <table class="table table-bordered bg-white small">

            <thead class="table-dark">

                <tr>
                    <th>Day</th>
                    <th>Bookings</th>
                    <th>Amount</th>
                </tr>

            </thead>

            <tbody>

                <?php foreach ($daily as $d): ?>

                    <tr>

                        <td>
                            <?php echo date('D, d M', strtotime($d['day'])); ?>
                        </td>

                        <td>
                            <?php echo (int)$d['bookings']; ?>
                        </td>

                        <td>
                            ₹<?php echo number_format($d['amount']); ?>
                        </td>

                    </tr>

                <?php endforeach; ?>

                <?php if (!$daily): ?>

                    <tr>
                        <td colspan="3" class="text-muted">
                            No bookings in this period.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>


<!-- PREPARE CHART DATA -->

<?php

/* Fill missing days with zero bookings */

$dayMap = [];

foreach ($daily as $d) {
    $dayMap[$d['day']] = (int)$d['bookings'];
}

$dayLabels = [];
$dayValues = [];

for ($i = 13; $i >= 0; $i--) {

    $day = date('Y-m-d', strtotime("-$i days"));

    $dayLabels[] = date('d M', strtotime($day));

    $dayValues[] = $dayMap[$day] ?? 0;
}


/* Prepare all chart data */

$chart = [

    'days' => [
        'labels' => $dayLabels,
        'values' => $dayValues
    ],

    'classes' => [
        'labels' => array_map(
            'ucfirst',
            array_column($classes, 'class')
        ),

        'values' => array_map(
            'intval',
            array_column($classes, 'sold')
        )
    ],

    'routes' => [
        'labels' => array_map(
            function ($r) {
                return $r['oc'] . ' → ' . $r['dc'];
            },
            $routes
        ),

        'values' => array_map(
            function ($r) {
                return (float)$r['revenue'];
            },
            $routes
        )
    ],

    'occ' => [
        'labels' => array_map(
            function ($f) {
                return $f['flight_no'] . ' · ' .
                    date('d M', strtotime($f['departure_time']));
            },
            $occ
        ),

        'values' => array_map(
            function ($f) {
                return $f['total']
                    ? round($f['booked'] / $f['total'] * 100, 1)
                    : 0;
            },
            $occ
        )
    ]

];

?>


<!-- CHART.JS LIBRARY -->

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>

<script>

var D = <?php echo json_encode($chart, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;

var NAVY = '#0B1F3A';
var BLUE = '#1677C8';
var SKY = '#61B8E8';

Chart.defaults.font.family = '"Segoe UI", system-ui, sans-serif';
Chart.defaults.color = '#64748B';

function rupees(v) {
    return '₹' + Number(v).toLocaleString('en-IN');
}


/* 1. BOOKINGS PER DAY - LINE CHART */

new Chart(document.getElementById('chDaily'), {

    type: 'line',

    data: {

        labels: D.days.labels,

        datasets: [{

            label: 'Bookings',

            data: D.days.values,

            borderColor: BLUE,

            backgroundColor: 'rgba(22,119,200,.12)',

            fill: true,

            tension: .35,

            pointBackgroundColor: BLUE

        }]

    },

    options: {

        maintainAspectRatio: false,

        plugins: {

            legend: {
                display: false
            }

        },

        scales: {

            y: {
                beginAtZero: true,
                ticks: {
                    precision: 0
                }
            }

        }

    }

});


/* 2. SEATS BY CLASS - DOUGHNUT CHART */

var classColour = {

    Business: NAVY,
    Premium: BLUE,
    Economy: SKY

};

new Chart(document.getElementById('chClass'), {

    type: 'doughnut',

    data: {

        labels: D.classes.labels,

        datasets: [{

            data: D.classes.values,

            backgroundColor: D.classes.labels.map(function (l) {
                return classColour[l] || '#CBD5E1';
            }),

            borderWidth: 2,

            borderColor: '#fff'

        }]

    },

    options: {

        maintainAspectRatio: false,

        cutout: '62%',

        plugins: {

            legend: {
                position: 'bottom'
            }

        }

    }

});


/* 3. REVENUE BY ROUTE - BAR CHART */

new Chart(document.getElementById('chRoute'), {

    type: 'bar',

    data: {

        labels: D.routes.labels,

        datasets: [{

            label: 'Revenue',

            data: D.routes.values,

            backgroundColor: BLUE,

            borderRadius: 6,

            maxBarThickness: 48

        }]

    },

    options: {

        maintainAspectRatio: false,

        plugins: {

            legend: {
                display: false
            },

            tooltip: {

                callbacks: {

                    label: function (c) {
                        return rupees(c.raw);
                    }

                }

            }

        },

        scales: {

            y: {

                beginAtZero: true,

                ticks: {

                    callback: rupees

                }

            }

        }

    }

});


/* 4. OCCUPANCY PER FLIGHT - HORIZONTAL BAR CHART */

new Chart(document.getElementById('chOcc'), {

    type: 'bar',

    data: {

        labels: D.occ.labels,

        datasets: [{

            label: 'Occupancy %',

            data: D.occ.values,

            backgroundColor: D.occ.values.map(function (v) {

                return v >= 70
                    ? NAVY
                    : (v >= 30 ? BLUE : SKY);

            }),

            borderRadius: 4,

            maxBarThickness: 18

        }]

    },

    options: {

        indexAxis: 'y',

        maintainAspectRatio: false,

        plugins: {

            legend: {
                display: false
            },

            tooltip: {

                callbacks: {

                    label: function (c) {
                        return c.raw + '% full';
                    }

                }

            }

        },

        scales: {

            x: {

                beginAtZero: true,

                max: 100,

                ticks: {

                    callback: function (v) {
                        return v + '%';
                    }

                }

            }

        }

    }

});

</script>


<?php include '../includes/admin_footer.php'; ?>
