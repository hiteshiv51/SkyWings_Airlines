
<?php

/* Straight line distance between two points on Earth, in km (Haversine formula) */

function haversineKm($lat1, $lng1, $lat2, $lng2) {

    $R = 6371;

    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);

    $a = sin($dLat / 2) ** 2
       + cos(deg2rad($lat1))
       * cos(deg2rad($lat2))
       * sin($dLng / 2) ** 2;

    return $R * 2 * atan2(sqrt($a), sqrt(1 - $a));
}


/* Prints a map card. $from and $to are arrays with code, city, lat, lng */

function routeMap($id, $from, $to, $dep = null, $arr = null) {

    static $loaded = false;

    if (
        !isset($from['lat'], $from['lng'], $to['lat'], $to['lng']) ||
        !is_numeric($from['lat']) ||
        !is_numeric($from['lng']) ||
        !is_numeric($to['lat']) ||
        !is_numeric($to['lng'])
    ) {
        return;
    }

    $km = round(
        haversineKm(
            (float)$from['lat'],
            (float)$from['lng'],
            (float)$to['lat'],
            (float)$to['lng']
        )
    );

    $mins = ($dep && $arr)
        ? (strtotime($arr) - strtotime($dep)) / 60
        : 0;

    $speed = $mins > 0
        ? round($km / ($mins / 60))
        : 0;


    if (!$loaded) {

        $loaded = true;
?>

<link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css"
>

<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>

<style>
    .route-map {
        height: 320px;
        border-radius: 12px;
        border: 1px solid var(--border);
    }

    .plane-icon {
        width: 28px;
        height: 28px;
        transition: transform .1s linear;
    }

    .route-stat .bp-label {
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: .6px;
        color: var(--text-secondary);
    }

    .route-stat .val {
        font-size: 1.3rem;
        font-weight: 700;
        color: var(--secondary);
    }
</style>

<script>

function drawRoute(id, r) {

    var map = L.map(id, {
        scrollWheelZoom: false
    });

    // OpenStreetMap tile layer
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors',
        maxZoom: 19
    }).addTo(map);


    var a = [r.from.lat, r.from.lng];
    var b = [r.to.lat, r.to.lng];


    // Curved route path
    var mid = [
        (a[0] + b[0]) / 2,
        (a[1] + b[1]) / 2
    ];

    var ctrl = [
        mid[0] + (b[1] - a[1]) * 0.2,
        mid[1] - (b[0] - a[0]) * 0.2
    ];

    var pts = [];

    for (var i = 0; i <= 80; i++) {

        var t = i / 80;
        var u = 1 - t;

        pts.push([
            u * u * a[0]
            + 2 * u * t * ctrl[0]
            + t * t * b[0],

            u * u * a[1]
            + 2 * u * t * ctrl[1]
            + t * t * b[1]
        ]);
    }


    // Draw route line
    L.polyline(pts, {
        color: '#1677C8',
        weight: 3,
        dashArray: '8 8'
    }).addTo(map);


    // Airport markers with labels
    [[a, r.from], [b, r.to]].forEach(function (p) {

        L.circleMarker(p[0], {
            radius: 7,
            color: '#0B1F3A',
            weight: 3,
            fillColor: '#61B8E8',
            fillOpacity: 1
        })
        .addTo(map)
        .bindTooltip(
            '<b>' + p[1].code + '</b> ' + p[1].city,
            {
                permanent: true,
                direction: 'top',
                offset: [0, -8]
            }
        );

    });


    // Fit map to route
    map.fitBounds(
        L.latLngBounds(pts),
        {
            padding: [50, 50]
        }
    );


    // Animated airplane SVG
    var svg =
        '<svg class="plane-icon" viewBox="0 0 24 24">' +
        '<path fill="#1677C8" d="' +
        'M12 2 L14 9 L22 13 L22 15 L14 13 ' +
        'L13 19 L16 21 L16 22 L12 21 L8 22 ' +
        'L8 21 L11 19 L10 13 L2 15 L2 13 ' +
        'L10 9 Z"/>' +
        '</svg>';

    var plane = L.marker(a, {
        icon: L.divIcon({
            className: '',
            html: svg,
            iconSize: [28, 28],
            iconAnchor: [14, 14]
        })
    }).addTo(map);


    // Animate airplane along route
    var step = 0;

    setInterval(function () {

        step = (step + 1) % pts.length;

        var j = Math.max(1, step);

        var p1 = map.latLngToLayerPoint(pts[j - 1]);
        var p2 = map.latLngToLayerPoint(pts[j]);

        var angle =
            Math.atan2(
                p2.y - p1.y,
                p2.x - p1.x
            ) * 180 / Math.PI + 90;

        plane.setLatLng(pts[step]);

        var element = plane.getElement();

        if (element) {

            var planeIcon = element.querySelector('.plane-icon');

            if (planeIcon) {
                planeIcon.style.transform =
                    'rotate(' + angle + 'deg)';
            }
        }

    }, 60);

}

</script>

<?php
    }


    // Prepare map data safely
    $data = json_encode([

        'from' => [
            'code' => $from['code'],
            'city' => $from['city'],
            'lat' => (float)$from['lat'],
            'lng' => (float)$from['lng']
        ],

        'to' => [
            'code' => $to['code'],
            'city' => $to['city'],
            'lat' => (float)$to['lat'],
            'lng' => (float)$to['lng']
        ]

    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

?>

<div class="card shadow-sm p-3 mb-3">

    <h5 class="mb-3">Flight Route</h5>

    <div
        id="<?php echo htmlspecialchars($id); ?>"
        class="route-map"
    ></div>

    <div class="row text-center mt-3 route-stat">

        <div class="col-4">

            <div class="bp-label">Distance</div>

            <div class="val">
                <?php echo number_format($km); ?> km
            </div>

        </div>


        <div class="col-4">

            <div class="bp-label">Duration</div>

            <div class="val">

                <?php
                echo $mins
                    ? intdiv((int)$mins, 60) . 'h '
                      . ((int)$mins % 60) . 'm'
                    : '--';
                ?>

            </div>

        </div>


        <div class="col-4">

            <div class="bp-label">Avg speed</div>

            <div class="val">

                <?php
                echo $speed
                    ? number_format($speed) . ' km/h'
                    : '--';
                ?>

            </div>

        </div>

    </div>

</div>

<script>
    drawRoute(
        <?php echo json_encode($id); ?>,
        <?php echo $data; ?>
    );
</script>

<?php
}
