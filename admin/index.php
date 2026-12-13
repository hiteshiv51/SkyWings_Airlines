<?php include '../includes/admin_header.php';

$counts = [];
foreach (['airports', 'aircraft', 'flights', 'bookings', 'users'] as $t) {
    $counts[$t] = (int)$conn->query("SELECT COUNT(*) c FROM $t")->fetch_assoc()['c'];
}
$icons = [
  'airports' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><path d="M2 22h20"/><path d="M6.36 17.4 4 17l-2-4 1.1-.55a2 2 0 0 1 1.8 0l.17.1a2 2 0 0 0 1.8 0L8 12 5 6l.9-.45a2 2 0 0 1 2.09.2l4.02 3a2 2 0 0 0 2.1.2l4.19-2.06a2.41 2.41 0 0 1 1.73-.17L21 7a1.4 1.4 0 0 1 .87 1.99l-.38.76c-.23.46-.6.84-1.07 1.08L7.58 17.2a2 2 0 0 1-1.22.18Z"/></svg>',
  'aircraft' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><path d="M17.8 19.2 16 11l3.5-3.5C21 6 21.5 4 21 3c-1-.5-3 0-4.5 1.5L13 8 4.8 6.2c-.5-.1-.9.1-1.1.5l-.3.5c-.2.5-.1 1 .3 1.3L9 12l-2 3H4l-1 1 3 2 2 3 1-1v-3l3-2 3.5 5.3c.3.4.8.5 1.3.3l.5-.2c.4-.3.6-.7.5-1.2z"/></svg>',
  'flights'  => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/></svg>',
  'bookings' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z"/><path d="M13 5v2"/><path d="M13 17v2"/><path d="M13 11v2"/></svg>',
  'users'    => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>'
];
$links = ['airports' => 'airports.php', 'aircraft' => 'aircraft.php', 'flights' => 'flights.php', 'bookings' => 'bookings.php', 'users' => ''];

$today = $conn->query("
  SELECT COUNT(*) AS n, COALESCE(SUM(total_amount), 0) AS amt
  FROM bookings WHERE DATE(booking_time) = CURDATE() AND status = 'confirmed'")->fetch_assoc();
$next24 = (int)$conn->query("
  SELECT COUNT(*) c FROM flights
  WHERE departure_time BETWEEN NOW() AND NOW() + INTERVAL 1 DAY AND status <> 'cancelled'")->fetch_assoc()['c'];
$delayed = (int)$conn->query("
  SELECT COUNT(*) c FROM flights WHERE status = 'delayed' AND departure_time > NOW()")->fetch_assoc()['c'];

$next = $conn->query("
  SELECT f.flight_no, f.departure_time, f.status, o.code AS oc, d.code AS dc,
         (SELECT COUNT(*) FROM seats s WHERE s.aircraft_id = f.aircraft_id) AS total,
         (SELECT COUNT(*) FROM passengers p WHERE p.flight_id = f.flight_id) AS booked
  FROM flights f
  JOIN airports o ON f.origin_airport_id = o.airport_id
  JOIN airports d ON f.destination_airport_id = d.airport_id
  WHERE f.departure_time > NOW() AND f.status <> 'cancelled'
  ORDER BY f.departure_time
  LIMIT 6")->fetch_all(MYSQLI_ASSOC);
?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
  /* Atmospheric Sky Canvas & Upgraded Navbar */
  body {
    font-family: "Plus Jakarta Sans", "Segoe UI", system-ui, sans-serif !important;
    background: linear-gradient(180deg, #6E97C7 0%, #4E78AD 34%, #E8F0FA 72%, #F4F8FD 100%) !important;
    min-height: 100vh;
    position: relative;
  }

  .navbar.bg-dark {
    background: rgba(11, 31, 58, 0.82) !important;
    backdrop-filter: blur(14px);
    -webkit-backdrop-filter: blur(14px);
    border-bottom: 1px solid rgba(255, 255, 255, 0.16);
    box-shadow: 0 8px 28px rgba(10, 28, 60, 0.18);
  }

  .navbar .nav-link {
    font-weight: 500;
    border-radius: 8px;
    padding: 6px 12px !important;
    transition: all 0.2s ease;
  }

  .navbar .nav-link:hover {
    background: rgba(255, 255, 255, 0.12);
    color: #FFFFFF !important;
  }

  /* Volumetric Cloud Hero Banner matching Inspiration Aesthetic */
  .dash-hero {
    background: linear-gradient(135deg, #0D2B59 0%, #174B9A 52%, #3D75C2 100%);
    color: #FFFFFF;
    border-radius: 24px;
    padding: 34px 38px;
    margin-bottom: 26px;
    position: relative;
    overflow: hidden;
    border: 1.5px solid rgba(255, 255, 255, 0.55);
    box-shadow: 0 22px 48px rgba(11, 31, 66, 0.24);
  }

  .dash-hero-clouds {
    position: absolute;
    inset: 0;
    pointer-events: none;
    opacity: 0.45;
  }

  .dash-hero-content {
    position: relative;
    z-index: 2;
    max-width: 580px;
  }

  .dash-pill-tag {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 6px 16px;
    background: rgba(255, 255, 255, 0.14);
    border: 1px solid rgba(255, 255, 255, 0.35);
    border-radius: 999px;
    font-size: 0.78rem;
    font-weight: 600;
    letter-spacing: 0.03em;
    margin-bottom: 14px;
    backdrop-filter: blur(8px);
  }

  .dash-pill-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: #4ADE80;
    box-shadow: 0 0 8px #4ADE80;
  }

  .dash-hero h3 {
    color: #FFFFFF;
    font-size: clamp(1.6rem, 2.5vw, 2.15rem);
    font-weight: 800;
    letter-spacing: -0.02em;
    margin-bottom: 6px;
    text-shadow: 0 2px 14px rgba(8, 22, 48, 0.35);
  }

  .dash-hero p {
    color: rgba(255, 255, 255, 0.88);
    font-size: 0.96rem;
    margin: 0;
  }

  /* Detailed Airliner SVG inside Hero */
  .dash-hero-plane {
    position: absolute;
    right: 28px;
    bottom: 14px;
    width: 390px;
    max-width: 44%;
    z-index: 1;
    pointer-events: none;
    filter: drop-shadow(0 16px 24px rgba(8, 22, 48, 0.35));
    animation: heroPlaneFloat 6s ease-in-out infinite;
  }

  @keyframes heroPlaneFloat {
    0%, 100% { transform: translateY(0px); }
    50% { transform: translateY(-6px); }
  }

  /* Frosted White Stat Cards */
  .glass-panel {
    background: rgba(255, 255, 255, 0.94);
    backdrop-filter: blur(16px);
    -webkit-backdrop-filter: blur(16px);
    border: 1px solid rgba(255, 255, 255, 0.95);
    border-radius: 20px;
    box-shadow: 0 12px 32px rgba(13, 38, 76, 0.08);
  }

  .stat-card {
    display: block;
    text-decoration: none;
    color: inherit;
    transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
  }

  .stat-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 18px 36px rgba(18, 72, 155, 0.16) !important;
    border-color: #93C5FD;
    color: inherit;
  }

  .stat-icon {
    width: 46px;
    height: 46px;
    border-radius: 14px;
    background: linear-gradient(135deg, #E8F1FD 0%, #D4E6FC 100%);
    color: #12489B;
    display: flex;
    align-items: center;
    justify-content: center;
  }

  .stat-arrow {
    color: #94A3B8;
    font-size: 0.9rem;
    transition: transform 0.2s ease, color 0.2s ease;
  }

  .stat-card:hover .stat-arrow {
    transform: translateX(3px);
    color: #12489B;
  }

  .stat-num {
    font-size: 1.95rem;
    font-weight: 800;
    color: #0B1F3A;
    line-height: 1.05;
    letter-spacing: -0.02em;
  }

  .mini-label {
    font-size: 0.74rem;
    font-weight: 700;
    color: #64748B;
    text-transform: uppercase;
    letter-spacing: 0.06em;
  }

  /* Today KPI Cards with subtle accent strip */
  .kpi-card {
    position: relative;
    overflow: hidden;
  }

  .kpi-card::before {
    content: "";
    position: absolute;
    left: 0;
    top: 16px;
    bottom: 16px;
    width: 4px;
    border-radius: 0 4px 4px 0;
    background: #12489B;
  }

  .kpi-card.kpi-revenue::before { background: #0EA5E9; }
  .kpi-card.kpi-depart::before  { background: #6366F1; }
  .kpi-card.kpi-delay::before   { background: #F59E0B; }

  /* Next Departures Flight Board */
  .flight-row {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 13px 14px;
    margin-bottom: 8px;
    border-radius: 14px;
    background: #F8FAFD;
    border: 1px solid #E5EDF7;
    transition: background 0.18s ease, transform 0.18s ease;
  }

  .flight-row:last-child {
    margin-bottom: 0;
  }

  .flight-row:hover {
    background: #EEF5FE;
    transform: translateX(2px);
  }

  .flight-badge {
    background: #0B1F3A;
    color: #FFFFFF;
    font-weight: 700;
    font-size: 0.82rem;
    padding: 5px 10px;
    border-radius: 8px;
    min-width: 74px;
    text-align: center;
    letter-spacing: 0.02em;
  }

  .route-pill {
    font-weight: 700;
    color: #0B1F3A;
    font-size: 0.94rem;
    min-width: 118px;
    display: flex;
    align-items: center;
    gap: 6px;
  }

  .route-plane {
    color: #12489B;
    font-size: 0.85rem;
  }

  .flight-time {
    min-width: 115px;
    font-size: 0.84rem;
    font-weight: 500;
    color: #475569;
  }

  .load-bar {
    height: 9px;
    border-radius: 999px;
    background: #DCE6F3;
    overflow: hidden;
  }

  .load-bar .progress-bar {
    background: linear-gradient(90deg, #12489B 0%, #38BDF8 100%);
    border-radius: 999px;
  }

  /* Quick Actions Buttons */
  .action-btn-primary {
    background: linear-gradient(135deg, #12489B 0%, #1D63CC 100%);
    border: none;
    color: #FFFFFF !important;
    font-weight: 700;
    padding: 12px 16px;
    border-radius: 13px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    box-shadow: 0 8px 20px rgba(18, 72, 155, 0.25);
    transition: transform 0.18s ease, box-shadow 0.18s ease;
  }

  .action-btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 24px rgba(18, 72, 155, 0.34);
  }

  .action-btn-soft {
    background: #F4F8FD;
    border: 1.5px solid #D8E4F3;
    color: #0B1F3A !important;
    font-weight: 600;
    padding: 11px 16px;
    border-radius: 13px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    transition: all 0.18s ease;
  }

  .action-btn-soft:hover {
    background: #E6F0FC;
    border-color: #12489B;
    color: #12489B !important;
    transform: translateX(3px);
  }

  .action-left {
    display: inline-flex;
    align-items: center;
    gap: 10px;
  }

  @media (max-width: 767px) {
    .dash-hero-plane { display: none; }
    .flight-row { flex-wrap: wrap; gap: 8px; }
  }
</style>

<!-- Atmospheric Hero Banner -->
<div class="dash-hero">
  <!-- Soft Cloud Texture Overlay -->
  <svg class="dash-hero-clouds" viewBox="0 0 1200 260" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
    <defs>
      <filter id="heroCloud" x="-10%" y="-10%" width="120%" height="120%">
        <feTurbulence type="fractalNoise" baseFrequency="0.015" numOctaves="4" seed="5"/>
        <feDisplacementMap in="SourceGraphic" scale="55"/>
        <feGaussianBlur stdDeviation="10"/>
      </filter>
    </defs>
    <g filter="url(#heroCloud)" fill="#FFFFFF">
      <ellipse cx="880" cy="210" rx="340" ry="90" opacity="0.45"/>
      <ellipse cx="1080" cy="140" rx="260" ry="85" opacity="0.35"/>
      <ellipse cx="640" cy="240" rx="320" ry="70" opacity="0.25"/>
    </g>
  </svg>

  <div class="dash-hero-content">
    <div class="dash-pill-tag">
      <span class="dash-pill-dot"></span>
      <span>SKYWINGS OPERATIONS CENTER</span>
    </div>
    <h3>Good to see you, <?php echo htmlspecialchars(explode(' ', $_SESSION['name'])[0]); ?> 👋</h3>
    <p><?php echo date('l, d F Y'); ?> · Live fleet telemetry, routes, and booking activity across India.</p>
  </div>

  <!-- Sleek Airliner Illustration -->
  <div class="dash-hero-plane" aria-hidden="true">
    <svg viewBox="0 0 760 210" fill="none" xmlns="http://www.w3.org/2000/svg">
      <defs>
        <linearGradient id="dashPlaneBody" x1="380" y1="78" x2="380" y2="142" gradientUnits="userSpaceOnUse">
          <stop offset="0%" stop-color="#FFFFFF"/>
          <stop offset="65%" stop-color="#E6EFFA"/>
          <stop offset="100%" stop-color="#94B1D8"/>
        </linearGradient>
        <linearGradient id="dashPlaneWing" x1="360" y1="115" x2="230" y2="178" gradientUnits="userSpaceOnUse">
          <stop offset="0%" stop-color="#DCE7F5"/>
          <stop offset="100%" stop-color="#7696C2"/>
        </linearGradient>
      </defs>
      <path d="M405 96L335 58H358L445 96H405Z" fill="#B5CAE6"/>
      <path d="M78 96L32 16H74L148 92L78 96Z" fill="#F4F8FF"/>
      <path d="M62 110L18 96H46L95 110H62Z" fill="#A9C1E0"/>
      <path d="M68 102C68 92 95 86 145 86H575C635 86 692 98 728 114C738 118 740 124 732 128C715 136 668 140 595 140H145C92 140 65 128 65 116C65 110 66 106 68 102Z" fill="url(#dashPlaneBody)"/>
      <path d="M105 128H685C662 135 625 138 585 138H145C122 138 112 134 105 128Z" fill="#38BDF8" fill-opacity="0.7"/>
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
      <path d="M368 118L212 174H248L445 122L368 118Z" fill="url(#dashPlaneWing)"/>
      <rect x="358" y="128" width="64" height="30" rx="14" fill="#E8F1FC"/>
      <ellipse cx="420" cy="143" rx="6" ry="14" fill="#0F2342"/>
    </svg>
  </div>
</div>

<!-- Main Counts -->
<div class="row g-3 mb-4">
  <?php foreach ($counts as $name => $n): $tag = $links[$name] ? 'a' : 'div'; ?>
    <div class="col-6 col-md-4 col-lg">
      <<?php echo $tag; ?> class="glass-panel p-3 h-100 stat-card" <?php echo $links[$name] ? 'href="' . $links[$name] . '"' : ''; ?>>
        <div class="d-flex justify-content-between align-items-center mb-3">
          <div class="stat-icon"><?php echo $icons[$name]; ?></div>
          <?php if ($links[$name]): ?><span class="stat-arrow">→</span><?php endif; ?>
        </div>
        <div class="stat-num"><?php echo $n; ?></div>
        <div class="mini-label mt-1"><?php echo ucfirst($name); ?></div>
      </<?php echo $tag; ?>>
    </div>
  <?php endforeach; ?>
</div>

<!-- Today's Live Metrics -->
<div class="row g-3 mb-4">
  <div class="col-md-3 col-6">
    <div class="glass-panel kpi-card p-3 ps-4 h-100">
      <div class="mini-label">Bookings today</div>
      <div class="stat-num mt-2"><?php echo (int)$today['n']; ?></div>
    </div>
  </div>
  <div class="col-md-3 col-6">
    <div class="glass-panel kpi-card kpi-revenue p-3 ps-4 h-100">
      <div class="mini-label">Sales today</div>
      <div class="stat-num mt-2">₹<?php echo number_format($today['amt']); ?></div>
    </div>
  </div>
  <div class="col-md-3 col-6">
    <div class="glass-panel kpi-card kpi-depart p-3 ps-4 h-100">
      <div class="mini-label">Departing in 24h</div>
      <div class="stat-num mt-2"><?php echo $next24; ?></div>
    </div>
  </div>
  <div class="col-md-3 col-6">
    <div class="glass-panel kpi-card kpi-delay p-3 ps-4 h-100">
      <div class="mini-label">Delayed flights</div>
      <div class="stat-num mt-2" style="color: <?php echo $delayed ? '#D97706' : '#16A34A'; ?>"><?php echo $delayed; ?></div>
    </div>
  </div>
</div>

<!-- Next Departures + Quick Actions -->
<div class="row g-4 mb-5">
  <div class="col-lg-8">
    <div class="glass-panel p-4 h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
          <h5 class="mb-0 fw-bold" style="color:#0B1F3A;">Next departures</h5>
          <span class="small text-muted">Seat occupancy &amp; live schedule status</span>
        </div>
        <a href="flights.php" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold">All flights →</a>
      </div>

      <?php if (!$next): ?>
        <div class="p-4 text-center rounded-4" style="background:#F8FAFD; border:1px dashed #CBD5E1;">
          <p class="text-muted mb-0">No upcoming flights scheduled. Add one from Quick actions.</p>
        </div>
      <?php endif; ?>

      <?php foreach ($next as $f):
          $pct = $f['total'] ? round($f['booked'] / $f['total'] * 100) : 0; ?>
        <div class="flight-row">
          <div class="flight-badge"><?php echo htmlspecialchars($f['flight_no']); ?></div>
          <div class="route-pill">
            <span><?php echo htmlspecialchars($f['oc']); ?></span>
            <span class="route-plane">✈</span>
            <span><?php echo htmlspecialchars($f['dc']); ?></span>
          </div>
          <div class="flight-time"><?php echo date('d M, H:i', strtotime($f['departure_time'])); ?></div>
          <div class="flex-grow-1">
            <div class="progress load-bar">
              <div class="progress-bar" style="width:<?php echo $pct; ?>%"></div>
            </div>
          </div>
          <div style="width:48px" class="small fw-bold text-end text-dark"><?php echo $pct; ?>%</div>
          <?php if ($f['status'] === 'delayed'): ?>
            <span class="badge rounded-pill bg-warning text-dark px-2.5">Delayed</span>
          <?php else: ?>
            <span class="badge rounded-pill" style="background:#DCFCE7; color:#15803D;">On time</span>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="glass-panel p-4 h-100">
      <div class="mb-3">
        <h5 class="mb-0 fw-bold" style="color:#0B1F3A;">Quick actions</h5>
        <span class="small text-muted">Manage fleet &amp; reservations</span>
      </div>

      <div class="d-flex flex-column gap-2">
        <a class="action-btn-primary" href="flights.php">
          <span class="action-left">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
            <span>Add a flight</span>
          </span>
          <span>→</span>
        </a>

        <a class="action-btn-soft" href="airports.php">
          <span class="action-left">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#12489B" stroke-width="2.1"><path d="M2 22h20"/><path d="M6.36 17.4 4 17l-2-4 1.1-.55a2 2 0 0 1 1.8 0l.17.1a2 2 0 0 0 1.8 0L8 12 5 6l.9-.45a2 2 0 0 1 2.09.2l4.02 3a2 2 0 0 0 2.1.2l4.19-2.06a2.41 2.41 0 0 1 1.73-.17L21 7a1.4 1.4 0 0 1 .87 1.99l-.38.76c-.23.46-.6.84-1.07 1.08L7.58 17.2a2 2 0 0 1-1.22.18Z"/></svg>
            <span>Add an airport</span>
          </span>
          <span class="text-muted">→</span>
        </a>

        <a class="action-btn-soft" href="aircraft.php">
          <span class="action-left">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#12489B" stroke-width="2.1"><path d="M17.8 19.2 16 11l3.5-3.5C21 6 21.5 4 21 3c-1-.5-3 0-4.5 1.5L13 8 4.8 6.2c-.5-.1-.9.1-1.1.5l-.3.5c-.2.5-.1 1 .3 1.3L9 12l-2 3H4l-1 1 3 2 2 3 1-1v-3l3-2 3.5 5.3c.3.4.8.5 1.3.3l.5-.2c.4-.3.6-.7.5-1.2z"/></svg>
            <span>Add an aircraft</span>
          </span>
          <span class="text-muted">→</span>
        </a>

        <a class="action-btn-soft" href="bookings.php">
          <span class="action-left">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#12489B" stroke-width="2.1"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            <span>Find a booking</span>
          </span>
          <span class="text-muted">→</span>
        </a>

        <a class="action-btn-soft" href="reports.php">
          <span class="action-left">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#12489B" stroke-width="2.1"><path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-3 3"/></svg>
            <span>View reports</span>
          </span>
          <span class="text-muted">→</span>
        </a>
      </div>
    </div>
  </div>
</div>

<?php include '../includes/admin_footer.php'; ?>