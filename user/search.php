<?php include '../includes/user_header.php';

$airports = $conn->query("SELECT airport_id, code, city FROM airports ORDER BY city")->fetch_all(MYSQLI_ASSOC);

$from  = (int)($_GET['from'] ?? 0);
$to    = (int)($_GET['to'] ?? 0);
$date  = $_GET['date'] ?? '';
$maxPrice = $_GET['max_price'] ?? '';
$tod   = $_GET['time_of_day'] ?? '';
$sort  = $_GET['sort'] ?? 'departure';
$searched = isset($_GET['search']);
$results = [];
$err = '';

if ($searched) {
    if (!$from || !$to) {
        $err = 'Choose both From and To.';
    } elseif ($from === $to) {
        $err = 'From and To must be different.';
    } elseif ($date !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        $err = 'Invalid date.';
    } else {
        $sql = "
          SELECT f.flight_id, f.flight_no, f.departure_time, f.arrival_time, f.status,
                 o.code AS oc, o.city AS ocity, d.code AS dc, d.city AS dcity, a.model,
                 TIMESTAMPDIFF(MINUTE, f.departure_time, f.arrival_time) AS duration_min,
                 (SELECT MIN(base_price) FROM fares WHERE flight_id = f.flight_id) AS min_fare,
                 (SELECT COUNT(*) FROM seats s WHERE s.aircraft_id = f.aircraft_id)
                 - (SELECT COUNT(*) FROM passengers p WHERE p.flight_id = f.flight_id)
                 - (SELECT COUNT(*) FROM seat_holds h WHERE h.flight_id = f.flight_id AND h.expires_at > NOW())
                 AS seats_left
          FROM flights f
          JOIN airports o ON f.origin_airport_id = o.airport_id
          JOIN airports d ON f.destination_airport_id = d.airport_id
          JOIN aircraft a ON f.aircraft_id = a.aircraft_id
          WHERE f.origin_airport_id = ? AND f.destination_airport_id = ?
            AND f.departure_time > NOW()
            AND f.status IN ('scheduled','delayed')";
        $types = 'ii';
        $params = [$from, $to];

        if ($date !== '') {
            $sql .= " AND DATE(f.departure_time) = ?";
            $types .= 's'; $params[] = $date;
        }
        if ($tod === 'morning')   $sql .= " AND HOUR(f.departure_time) BETWEEN 5 AND 11";
        if ($tod === 'afternoon') $sql .= " AND HOUR(f.departure_time) BETWEEN 12 AND 16";
        if ($tod === 'evening')   $sql .= " AND HOUR(f.departure_time) BETWEEN 17 AND 20";
        if ($tod === 'night')     $sql .= " AND (HOUR(f.departure_time) >= 21 OR HOUR(f.departure_time) < 5)";

        if ($maxPrice !== '' && is_numeric($maxPrice)) {
            $sql .= " HAVING min_fare <= ?";
            $types .= 'd'; $params[] = (float)$maxPrice;
        }

        $orders = [
            'departure'  => 'f.departure_time ASC',
            'price_asc'  => 'min_fare ASC',
            'price_desc' => 'min_fare DESC',
            'duration'   => 'duration_min ASC',
        ];
        $sql .= " ORDER BY " . ($orders[$sort] ?? $orders['departure']);

        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $results = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}

function opt($v, $cur) { return $v == $cur ? 'selected' : ''; }

$cityName = [];
foreach ($airports as $a) { $cityName[$a['airport_id']] = $a['city']; }
?>

<style>
  /* Inspiration Hero Stage with Airliner & Cloud Texture */
  .search-hero-stage {
    position: relative;
    background: linear-gradient(145deg, #0D2B59 0%, #184E9E 52%, #477EC9 100%);
    border: 1.5px solid rgba(255, 255, 255, 0.55);
    border-radius: 28px;
    padding: 40px 42px 76px;
    color: #FFFFFF;
    overflow: hidden;
    box-shadow: 0 24px 54px rgba(11, 31, 66, 0.25);
  }

  .hero-clouds-layer {
    position: absolute;
    inset: 0;
    pointer-events: none;
    opacity: 0.45;
  }

  .hero-plane-graphic {
    position: absolute;
    right: 34px;
    top: 22px;
    width: 440px;
    max-width: 48%;
    pointer-events: none;
    filter: drop-shadow(0 20px 28px rgba(8, 22, 48, 0.35));
    animation: floatAirliner 6s ease-in-out infinite;
  }

  @keyframes floatAirliner {
    0%, 100% { transform: translateY(0px); }
    50% { transform: translateY(-7px); }
  }

  .hero-badge-pill {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 6px 16px;
    background: rgba(255, 255, 255, 0.14);
    border: 1px solid rgba(255, 255, 255, 0.35);
    border-radius: 999px;
    font-size: 0.78rem;
    font-weight: 700;
    letter-spacing: 0.04em;
    margin-bottom: 14px;
    backdrop-filter: blur(8px);
  }

  .search-hero-stage h1 {
    position: relative;
    z-index: 2;
    color: #FFFFFF;
    font-size: clamp(2rem, 3.2vw, 2.85rem);
    font-weight: 800;
    letter-spacing: -0.025em;
    margin-bottom: 10px;
    max-width: 560px;
    text-shadow: 0 4px 18px rgba(8, 22, 48, 0.35);
  }

  .search-hero-stage p {
    position: relative;
    z-index: 2;
    color: rgba(255, 255, 255, 0.9);
    font-size: 1rem;
    max-width: 500px;
    margin-bottom: 0;
  }

  /* Floating White Search Dock (Matches Inspiration Image 1) */
  .floating-search-dock {
    position: relative;
    z-index: 5;
    margin: -52px auto 28px;
    max-width: 97%;
    background: #FFFFFF;
    border: 1px solid rgba(255, 255, 255, 0.95);
    border-radius: 24px;
    padding: 24px 26px;
    box-shadow:
      0 24px 55px rgba(11, 35, 74, 0.18),
      0 4px 14px rgba(11, 35, 74, 0.06);
  }

  .dock-top-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    padding-bottom: 16px;
    margin-bottom: 16px;
    border-bottom: 1px solid #EDF2F8;
  }

  .dock-mode-pill {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 7px 16px;
    border-radius: 999px;
    background: #EEF5FE;
    border: 1.5px solid #12489B;
    color: #12489B;
    font-size: 0.84rem;
    font-weight: 700;
  }

  .dock-perks {
    font-size: 0.8rem;
    font-weight: 600;
    color: #64748B;
  }

  .dock-field-box {
    background: #F8FAFD;
    border: 1.5px solid #DCE5F2;
    border-radius: 14px;
    padding: 9px 14px;
    transition: all 0.18s ease;
  }

  .dock-field-box:focus-within {
    background: #FFFFFF;
    border-color: #12489B;
    box-shadow: 0 0 0 4px rgba(18, 72, 155, 0.1);
  }

  .dock-field-box label {
    display: block;
    font-size: 0.72rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: #64748B;
    margin-bottom: 2px;
  }

  .dock-field-box .form-select,
  .dock-field-box .form-control {
    border: none !important;
    background: transparent !important;
    padding: 2px 0 !important;
    font-weight: 700;
    color: #0B1F3A;
    font-size: 0.95rem;
    box-shadow: none !important;
  }

  .swap-circle-btn {
    width: 42px;
    height: 42px;
    border-radius: 50%;
    border: 1.5px solid #CBD5E1;
    background: #FFFFFF;
    color: #12489B;
    font-weight: 800;
    font-size: 1.1rem;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 12px rgba(11, 31, 58, 0.08);
    transition: all 0.2s ease;
  }

  .swap-circle-btn:hover {
    background: #12489B;
    border-color: #12489B;
    color: #FFFFFF;
    transform: rotate(180deg);
  }

  .dock-search-btn {
    height: 100%;
    min-height: 54px;
    background: linear-gradient(135deg, #12489B 0%, #1C62C9 100%);
    border: none;
    border-radius: 14px;
    color: #FFFFFF;
    font-weight: 700;
    font-size: 0.98rem;
    box-shadow: 0 10px 24px rgba(18, 72, 155, 0.28);
    transition: transform 0.18s ease, box-shadow 0.18s ease;
  }

  .dock-search-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 14px 28px rgba(18, 72, 155, 0.36);
  }

  /* Flight Result Cards */
  .flight-result-card {
    background: rgba(255, 255, 255, 0.96);
    border: 1px solid rgba(255, 255, 255, 0.95);
    border-radius: 20px;
    padding: 22px 26px;
    margin-bottom: 14px;
    box-shadow: 0 10px 28px rgba(13, 38, 76, 0.08);
    transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
  }

  .flight-result-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 18px 36px rgba(18, 72, 155, 0.14);
    border-color: #93C5FD;
  }

  .flight-no-badge {
    display: inline-block;
    background: #0B1F3A;
    color: #FFFFFF;
    font-weight: 800;
    font-size: 0.82rem;
    padding: 5px 11px;
    border-radius: 8px;
    letter-spacing: 0.04em;
  }

  .flight-time-big {
    font-size: 1.45rem;
    font-weight: 800;
    color: #0B1F3A;
    line-height: 1.1;
  }

  .flight-city-sub {
    font-size: 0.82rem;
    font-weight: 600;
    color: #64748B;
  }

  .flight-path-box {
    flex: 1;
    padding: 0 22px;
    text-align: center;
  }

  .path-duration {
    font-size: 0.78rem;
    font-weight: 700;
    color: #475569;
    margin-bottom: 4px;
  }

  .path-track {
    position: relative;
    height: 2px;
    background: linear-gradient(90deg, #CBD5E1, #12489B, #CBD5E1);
    margin: 6px 0;
  }

  .path-plane-icon {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    background: #FFFFFF;
    color: #12489B;
    padding: 0 6px;
    font-size: 0.9rem;
  }

  .path-stops {
    font-size: 0.74rem;
    font-weight: 600;
    color: #16A34A;
  }

  .fare-price {
    font-size: 1.55rem;
    font-weight: 800;
    color: #0B1F3A;
    line-height: 1.1;
  }

  .seats-pill {
    display: inline-block;
    font-size: 0.75rem;
    font-weight: 700;
    padding: 3px 10px;
    border-radius: 999px;
    margin-top: 4px;
  }
  .seats-ok       { background: #DCFCE7; color: #15803D; }
  .seats-low      { background: #FEF3C7; color: #B45309; }
  .seats-critical { background: #FEE2E2; color: #B91C1C; }

  @media (max-width: 991px) {
    .hero-plane-graphic { display: none; }
    .search-hero-stage { padding: 32px 24px 68px; }
  }
</style>

<!-- ===== Hero Banner ===== -->
<div class="search-hero-stage">
  <svg class="hero-clouds-layer" viewBox="0 0 1200 320" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
    <defs>
      <filter id="searchHeroCloud" x="-10%" y="-10%" width="120%" height="120%">
        <feTurbulence type="fractalNoise" baseFrequency="0.014" numOctaves="4" seed="12"/>
        <feDisplacementMap in="SourceGraphic" scale="60"/>
        <feGaussianBlur stdDeviation="10"/>
      </filter>
    </defs>
    <g filter="url(#searchHeroCloud)" fill="#FFFFFF">
      <ellipse cx="860" cy="240" rx="360" ry="110" opacity="0.5"/>
      <ellipse cx="1080" cy="150" rx="280" ry="95" opacity="0.4"/>
      <ellipse cx="520" cy="270" rx="340" ry="85" opacity="0.28"/>
    </g>
  </svg>

  <!-- Detailed Commercial Airliner -->
  <div class="hero-plane-graphic" aria-hidden="true">
    <svg viewBox="0 0 760 210" fill="none" xmlns="http://www.w3.org/2000/svg">
      <defs>
        <linearGradient id="srchPlaneBody" x1="380" y1="78" x2="380" y2="142" gradientUnits="userSpaceOnUse">
          <stop offset="0%" stop-color="#FFFFFF"/>
          <stop offset="65%" stop-color="#E6EFFA"/>
          <stop offset="100%" stop-color="#94B1D8"/>
        </linearGradient>
        <linearGradient id="srchPlaneWing" x1="360" y1="115" x2="230" y2="178" gradientUnits="userSpaceOnUse">
          <stop offset="0%" stop-color="#DCE7F5"/>
          <stop offset="100%" stop-color="#7696C2"/>
        </linearGradient>
      </defs>
      <path d="M405 96L335 58H358L445 96H405Z" fill="#B5CAE6"/>
      <path d="M78 96L32 16H74L148 92L78 96Z" fill="#F4F8FF"/>
      <path d="M62 110L18 96H46L95 110H62Z" fill="#A9C1E0"/>
      <path d="M68 102C68 92 95 86 145 86H575C635 86 692 98 728 114C738 118 740 124 732 128C715 136 668 140 595 140H145C92 140 65 128 65 116C65 110 66 106 68 102Z" fill="url(#srchPlaneBody)"/>
      <path d="M105 128H685C662 135 625 138 585 138H145C122 138 112 134 105 128Z" fill="#38BDF8" fill-opacity="0.75"/>
      <path d="M662 101L684 104L694 112L665 112L662 101Z" fill="#0F2342"/>
      <g fill="#1E3A66" opacity="0.8">
        <rect x="210" y="103" width="6" height="8" rx="3"/><rect x="226" y="103" width="6" height="8" rx="3"/>
        <rect x="242" y="103" width="6" height="8" rx="3"/><rect x="258" y="103" width="6" height="8" rx="3"/>
        <rect x="274" y="103" width="6" height="8" rx="3"/><rect x="290" y="103" width="6" height="8" rx="3"/>
        <rect x="306" y="103" width="6" height="8" rx="3"/><rect x="322" y="103" width="6" height="8" rx="3"/>
        <rect x="338" y="103" width="6" height="8" rx="3"/><rect x="354" y="103" width="6" height="8" rx="3"/>
        <rect x="370" y="103" width="6" height="8" rx="3"/><rect x="386" y="103" width="6" height="8" rx="3"/>
        <rect x="402" y="103" width="6" height="8" rx="3"/><rect x="418" y="103" width="6" height="8" rx="3"/>
        <rect x="434" y="103" width="6" height="8" rx="3"/><rect x="450" y="103" width="6" height="8" rx="3"/>
        <rect x="466" y="103" width="6" height="8" rx="3"/><rect x="482" y="103" width="6" height="8" rx="3"/>
        <rect x="498" y="103" width="6" height="8" rx="3"/><rect x="514" y="103" width="6" height="8" rx="3"/>
        <rect x="530" y="103" width="6" height="8" rx="3"/><rect x="546" y="103" width="6" height="8" rx="3"/>
        <rect x="562" y="103" width="6" height="8" rx="3"/><rect x="578" y="103" width="6" height="8" rx="3"/>
      </g>
      <path d="M368 118L212 174H248L445 122L368 118Z" fill="url(#srchPlaneWing)"/>
      <rect x="358" y="128" width="64" height="30" rx="14" fill="#E8F1FC"/>
      <ellipse cx="420" cy="143" rx="6" ry="14" fill="#0F2342"/>
    </svg>
  </div>

  <div class="hero-badge-pill">
    <span>✈ SKYWINGS DIRECT BOOKING</span>
  </div>
  <h1>Where to next, <?php echo htmlspecialchars(explode(' ', $_SESSION['name'])[0]); ?>?</h1>
  <p>Search flights across India, pick your exact seat on the plane, and get your QR boarding pass in minutes.</p>
</div>

<!-- ===== Floating White Search Dock ===== -->
<div class="floating-search-dock">
  <div class="dock-top-bar">
    <div class="dock-mode-pill">
      <span>✈</span>
      <span>Flight Search</span>
    </div>
    <div class="dock-perks">
      ★ 4.9 Rated · Instant QR Boarding Pass · 5-Min Seat Hold
    </div>
  </div>

  <form method="GET">
    <div class="row g-2 align-items-center mb-3">
      <div class="col-md">
        <div class="dock-field-box">
          <label for="from">🛫 From</label>
          <select class="form-select" name="from" id="from" required>
            <option value="">Select origin city</option>
            <?php foreach ($airports as $a): ?>
              <option value="<?php echo $a['airport_id']; ?>" <?php echo opt($a['airport_id'], $from); ?>>
                <?php echo htmlspecialchars($a['city'] . ' (' . $a['code'] . ')'); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="col-md-auto text-center">
        <button type="button" class="swap-circle-btn" id="swap" title="Swap cities">⇄</button>
      </div>

      <div class="col-md">
        <div class="dock-field-box">
          <label for="to">🛬 To</label>
          <select class="form-select" name="to" id="to" required>
            <option value="">Select destination city</option>
            <?php foreach ($airports as $a): ?>
              <option value="<?php echo $a['airport_id']; ?>" <?php echo opt($a['airport_id'], $to); ?>>
                <?php echo htmlspecialchars($a['city'] . ' (' . $a['code'] . ')'); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="col-md-3">
        <div class="dock-field-box">
          <label>📅 Departure (optional)</label>
          <input class="form-control" type="date" name="date" min="<?php echo date('Y-m-d'); ?>" value="<?php echo htmlspecialchars($date); ?>">
        </div>
      </div>
    </div>

    <div class="row g-2 align-items-stretch">
      <div class="col-md-3">
        <div class="dock-field-box h-100">
          <label>💰 Max price ₹</label>
          <input class="form-control" type="number" min="0" name="max_price" placeholder="Any budget" value="<?php echo htmlspecialchars($maxPrice); ?>">
        </div>
      </div>

      <div class="col-md-3">
        <div class="dock-field-box h-100">
          <label>🕒 Departure time</label>
          <select class="form-select" name="time_of_day">
            <option value="">Any time of day</option>
            <option value="morning"   <?php echo opt('morning', $tod); ?>>🌅 Morning (5 to 12)</option>
            <option value="afternoon" <?php echo opt('afternoon', $tod); ?>>☀️ Afternoon (12 to 17)</option>
            <option value="evening"   <?php echo opt('evening', $tod); ?>>🌇 Evening (17 to 21)</option>
            <option value="night"     <?php echo opt('night', $tod); ?>>🌙 Night (21 to 5)</option>
          </select>
        </div>
      </div>

      <div class="col-md-3">
        <div class="dock-field-box h-100">
          <label>⇅ Sort results by</label>
          <select class="form-select" name="sort">
            <option value="departure"  <?php echo opt('departure', $sort); ?>>Earliest departure</option>
            <option value="price_asc"  <?php echo opt('price_asc', $sort); ?>>Cheapest first</option>
            <option value="price_desc" <?php echo opt('price_desc', $sort); ?>>Most expensive first</option>
            <option value="duration"   <?php echo opt('duration', $sort); ?>>Shortest flight</option>
          </select>
        </div>
      </div>

      <div class="col-md-3">
        <button name="search" value="1" class="btn btn-primary dock-search-btn w-100">
          🔎 Search Flights
        </button>
      </div>
    </div>
  </form>
</div>

<?php if ($err): ?>
  <div class="alert alert-danger rounded-4 border-0 shadow-sm fw-semibold mb-4">⚠ <?php echo htmlspecialchars($err); ?></div>
<?php endif; ?>

<!-- ===== Results ===== -->
<?php if ($searched && !$err): ?>
  <?php if (!$results): ?>
    <div class="glass-panel text-center p-5 mb-4">
      <div style="font-size: 3rem;" class="mb-2">🛫</div>
      <h5 class="fw-bold" style="color:#0B1F3A;">No flights found</h5>
      <p class="text-muted mb-3">Try another date, or remove the price and time filters.</p>
      <a class="btn btn-outline-primary rounded-pill px-4 fw-semibold" href="search.php?from=<?php echo $from; ?>&to=<?php echo $to; ?>&search=1">Clear filters</a>
    </div>
  <?php else: ?>
    <div class="d-flex justify-content-between align-items-center mb-3 px-1">
      <h5 class="mb-0 fw-bold" style="color:#0B1F3A;">
        <?php echo htmlspecialchars(($cityName[$from] ?? '') . ' ✈ ' . ($cityName[$to] ?? '')); ?>
      </h5>
      <span class="badge rounded-pill px-3 py-2" style="background:#0B1F3A; color:#FFFFFF;">
        <?php echo count($results); ?> flight<?php echo count($results) === 1 ? '' : 's'; ?> available
      </span>
    </div>

    <?php foreach ($results as $r):
        $h = intdiv($r['duration_min'], 60); $m = $r['duration_min'] % 60;
        $left = max(0, (int)$r['seats_left']);
        $seatCls = $left >= 30 ? 'seats-ok' : ($left >= 10 ? 'seats-low' : 'seats-critical');
    ?>
    <div class="flight-result-card">
      <div class="row align-items-center g-3">

        <div class="col-md-2">
          <span class="flight-no-badge"><?php echo htmlspecialchars($r['flight_no']); ?></span>
          <div class="small fw-medium text-muted mt-1"><?php echo htmlspecialchars($r['model']); ?></div>
          <?php if ($r['status'] === 'delayed'): ?>
            <span class="badge rounded-pill bg-warning text-dark mt-1">Delayed</span>
          <?php endif; ?>
        </div>

        <div class="col-md-6">
          <div class="d-flex align-items-center">
            <div>
              <div class="flight-time-big"><?php echo date('H:i', strtotime($r['departure_time'])); ?></div>
              <div class="flight-city-sub"><?php echo htmlspecialchars($r['oc']); ?> · <?php echo htmlspecialchars($r['ocity']); ?></div>
            </div>
            <div class="flight-path-box">
              <div class="path-duration"><?php echo $h . 'h ' . $m . 'm'; ?></div>
              <div class="path-track"><span class="path-plane-icon">✈</span></div>
              <div class="path-stops">Non-stop</div>
            </div>
            <div class="text-end">
              <div class="flight-time-big"><?php echo date('H:i', strtotime($r['arrival_time'])); ?></div>
              <div class="flight-city-sub"><?php echo htmlspecialchars($r['dc']); ?> · <?php echo htmlspecialchars($r['dcity']); ?></div>
            </div>
          </div>
          <div class="small text-muted mt-2 fw-medium">📅 <?php echo date('D, d M Y', strtotime($r['departure_time'])); ?></div>
        </div>

        <div class="col-md-2 text-md-center">
          <div class="small text-muted fw-semibold">Starting from</div>
          <div class="fare-price">₹<?php echo number_format($r['min_fare']); ?></div>
          <span class="seats-pill <?php echo $seatCls; ?>"><?php echo $left; ?> seats left</span>
        </div>

        <div class="col-md-2 text-md-end">
          <?php if ($left > 0): ?>
            <a class="btn btn-primary w-100 py-2 fw-bold rounded-3" href="select_seats.php?flight_id=<?php echo $r['flight_id']; ?>">Select seats →</a>
          <?php else: ?>
            <button class="btn btn-secondary w-100 py-2 rounded-3" disabled>Sold out</button>
          <?php endif; ?>
        </div>

      </div>
    </div>
    <?php endforeach; ?>
  <?php endif; ?>
<?php endif; ?>

<script>
document.getElementById('swap').addEventListener('click', function () {
  var f = document.getElementById('from'), t = document.getElementById('to');
  var tmp = f.value; f.value = t.value; t.value = tmp;
});
</script>
<?php include '../includes/user_footer.php'; ?>