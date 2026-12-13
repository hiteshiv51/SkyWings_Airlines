<?php
session_start();
include '../config/db.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password =$_POST['password'];

    $stmt =$conn->prepare("SELECT user_id, name, password_hash, role FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);$stmt->execute();
    $user =$stmt->get_result()->fetch_assoc();

    if ($user && password_verify($password,$user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] =$user['user_id'];
        $_SESSION['name'] =$user['name'];
        $_SESSION['role'] =$user['role'];
        header('Location: ' . ($user['role'] === 'admin' ? '../admin/index.php' : '../user/index.php'));
        exit;
    } else {
        $error = 'Wrong email or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Log in · SkyWings</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="../assets/css/theme.css" rel="stylesheet">
  <link href="../assets/css/auth.css" rel="stylesheet">
</head>
<body class="sky-auth-body">

  <!-- Realistic Volumetric Cloudscape Backdrop -->
  <div class="sky-backdrop" aria-hidden="true">
    <svg class="clouds-svg" viewBox="0 0 1440 900" preserveAspectRatio="xMidYMid slice" xmlns="http://www.w3.org/2000/svg">
      <defs>
        <linearGradient id="skyGradient" x1="0%" y1="0%" x2="0%" y2="100%">
          <stop offset="0%" stop-color="#5B86BA"/>
          <stop offset="48%" stop-color="#3C659C"/>
          <stop offset="100%" stop-color="#1A3A6E"/>
        </linearGradient>

        <!-- Procedural Fluffy Cloud Filter -->
        <filter id="fluffyCloud" x="-20%" y="-20%" width="140%" height="140%">
          <feTurbulence type="fractalNoise" baseFrequency="0.011" numOctaves="5" seed="8" result="noise"/>
          <feDisplacementMap in="SourceGraphic" in2="noise" scale="85" xChannelSelector="R" yChannelSelector="G" result="displaced"/>
          <feGaussianBlur in="displaced" stdDeviation="6"/>
        </filter>

        <filter id="softMist" x="-20%" y="-20%" width="140%" height="140%">
          <feTurbulence type="fractalNoise" baseFrequency="0.008" numOctaves="4" seed="21" result="noise2"/>
          <feDisplacementMap in="SourceGraphic" in2="noise2" scale="110" xChannelSelector="R" yChannelSelector="G"/>
          <feGaussianBlur stdDeviation="14"/>
        </filter>

        <linearGradient id="cloudHighlight" x1="0%" y1="0%" x2="0%" y2="100%">
          <stop offset="0%" stop-color="#FFFFFF" stop-opacity="0.92"/>
          <stop offset="55%" stop-color="#DCE8F7" stop-opacity="0.72"/>
          <stop offset="100%" stop-color="#5B82B6" stop-opacity="0.15"/>
        </linearGradient>

        <linearGradient id="cloudShadow" x1="0%" y1="0%" x2="0%" y2="100%">
          <stop offset="0%" stop-color="#B9D0EC" stop-opacity="0.55"/>
          <stop offset="100%" stop-color="#244880" stop-opacity="0.45"/>
        </linearGradient>
      </defs>

      <!-- Deep Blue Sky Base -->
      <rect width="1440" height="900" fill="url(#skyGradient)"/>

      <!-- Distant Atmospheric Cloud Bank -->
      <g filter="url(#softMist)" opacity="0.75">
        <ellipse cx="260" cy="240" rx="340" ry="110" fill="url(#cloudHighlight)"/>
        <ellipse cx="780" cy="210" rx="420" ry="130" fill="url(#cloudHighlight)"/>
        <ellipse cx="1240" cy="290" rx="320" ry="115" fill="url(#cloudHighlight)"/>
      </g>

      <!-- Mid-Layer Cumulus Cloud Towers -->
      <g filter="url(#fluffyCloud)">
        <!-- Cloud Under-Shadows -->
        <ellipse cx="320" cy="430" rx="360" ry="140" fill="url(#cloudShadow)"/>
        <ellipse cx="950" cy="410" rx="430" ry="155" fill="url(#cloudShadow)"/>
        <ellipse cx="640" cy="560" rx="580" ry="180" fill="url(#cloudShadow)"/>

        <!-- Sunlit White Cloud Tops -->
        <circle cx="220" cy="340" r="135" fill="url(#cloudHighlight)"/>
        <circle cx="360" cy="310" r="165" fill="url(#cloudHighlight)"/>
        <circle cx="510" cy="355" r="140" fill="url(#cloudHighlight)"/>

        <circle cx="820" cy="320" r="160" fill="url(#cloudHighlight)"/>
        <circle cx="990" cy="295" r="185" fill="url(#cloudHighlight)"/>
        <circle cx="1160" cy="340" r="145" fill="url(#cloudHighlight)"/>

        <!-- Lower Cloud Sea -->
        <ellipse cx="240" cy="640" rx="420" ry="165" fill="url(#cloudHighlight)" opacity="0.65"/>
        <ellipse cx="860" cy="670" rx="520" ry="180" fill="url(#cloudHighlight)" opacity="0.6"/>
        <ellipse cx="1290" cy="620" rx="360" ry="150" fill="url(#cloudHighlight)" opacity="0.65"/>
      </g>
    </svg>
    <!-- Contrast Scrim so Left White Text Pops Clearly -->
    <div class="sky-contrast-scrim"></div>
  </div>

  <!-- Main Rounded Glass Frame -->
  <div class="sky-frame">
    
    <!-- Top Header Navigation -->
    <header class="sky-navbar">
      <a href="../index.php" class="sky-logo">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M17.8 19.2 16 11l3.5-3.5C21 6 21.5 4 21 3c-1-.5-3 0-4.5 1.5L13 8 4.8 6.2c-.5-.1-.9.1-1.1.5l-.3.5c-.2.5-.1 1 .3 1.3L9 12l-2 3H4l-1 1 3 2 2 3 1-1v-3l3-2 3.5 5.3c.3.4.8.5 1.3.3l.5-.2c.4-.3.6-.7.5-1.2z"/></svg>
        <span>SkyWings</span>
      </a>

      <nav class="sky-nav-links d-none d-lg-flex">
        <a href="#">Deals</a>
        <a href="#">Destinations</a>
        <a href="#">Live Seat Map</a>
        <a href="#">Support</a>
      </nav>

      <div class="sky-nav-actions">
        <a href="register.php" class="sky-pill-btn">Create Account</a>
        <a href="register.php" class="sky-icon-circle" title="Create Account">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
        </a>
      </div>
    </header>

    <!-- Main Split Content Area -->
    <main class="sky-content">
      
      <!-- Left Hero & Feature Badges -->
      <div class="sky-hero">
        <!-- Detailed Commercial Airliner Illustration -->
        <div class="sky-plane-art" aria-hidden="true">
          <svg viewBox="0 0 760 210" fill="none" xmlns="http://www.w3.org/2000/svg">
            <defs>
              <linearGradient id="fuselage" x1="380" y1="78" x2="380" y2="142" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#FFFFFF"/>
                <stop offset="62%" stop-color="#E7EFF9"/>
                <stop offset="100%" stop-color="#8FAAD0"/>
              </linearGradient>
              <linearGradient id="tailFin" x1="80" y1="15" x2="140" y2="105" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#F7FAFF"/>
                <stop offset="100%" stop-color="#9BB6DB"/>
              </linearGradient>
              <linearGradient id="wingMain" x1="360" y1="115" x2="230" y2="178" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#DCE7F5"/>
                <stop offset="100%" stop-color="#7696C2"/>
              </linearGradient>
              <linearGradient id="engineBody" x1="390" y1="128" x2="390" y2="162" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#FFFFFF"/>
                <stop offset="100%" stop-color="#7594BF"/>
              </linearGradient>
            </defs>

            <!-- Far Wing -->
            <path d="M405 96L335 58H358L445 96H405Z" fill="#B5CAE6"/>

            <!-- Vertical Tail Stabilizer -->
            <path d="M78 96L32 16H74L148 92L78 96Z" fill="url(#tailFin)"/>
            <!-- Horizontal Rear Stabilizer -->
            <path d="M62 110L18 96H46L95 110H62Z" fill="#A9C1E0"/>

            <!-- Main Fuselage -->
            <path d="M68 102C68 92 95 86 145 86H575C635 86 692 98 728 114C738 118 740 124 732 128C715 136 668 140 595 140H145C92 140 65 128 65 116C65 110 66 106 68 102Z" fill="url(#fuselage)"/>

            <!-- Airline Accent Belly Stripe -->
            <path d="M105 128H685C662 135 625 138 585 138H145C122 138 112 134 105 128Z" fill="#12489B" fill-opacity="0.75"/>

            <!-- Cockpit Windows -->
            <path d="M662 101L684 104L694 112L665 112L662 101Z" fill="#182C4C"/>
            <path d="M687 105L701 109L704 113L696 112L687 105Z" fill="#243F6B"/>

            <!-- Cabin Windows Row -->
            <g fill="#233B63" opacity="0.82">
              <rect x="195" y="103" width="6" height="8" rx="3"/>
              <rect x="210" y="103" width="6" height="8" rx="3"/>
              <rect x="225" y="103" width="6" height="8" rx="3"/>
              <rect x="240" y="103" width="6" height="8" rx="3"/>
              <rect x="255" y="103" width="6" height="8" rx="3"/>
              <rect x="270" y="103" width="6" height="8" rx="3"/>
              <rect x="285" y="103" width="6" height="8" rx="3"/>
              <rect x="300" y="103" width="6" height="8" rx="3"/>
              <rect x="315" y="103" width="6" height="8" rx="3"/>
              <rect x="330" y="103" width="6" height="8" rx="3"/>
              <rect x="345" y="103" width="6" height="8" rx="3"/>
              <rect x="360" y="103" width="6" height="8" rx="3"/>
              <rect x="375" y="103" width="6" height="8" rx="3"/>
              <rect x="390" y="103" width="6" height="8" rx="3"/>
              <rect x="405" y="103" width="6" height="8" rx="3"/>
              <rect x="420" y="103" width="6" height="8" rx="3"/>
              <rect x="435" y="103" width="6" height="8" rx="3"/>
              <rect x="450" y="103" width="6" height="8" rx="3"/>
              <rect x="465" y="103" width="6" height="8" rx="3"/>
              <rect x="480" y="103" width="6" height="8" rx="3"/>
              <rect x="495" y="103" width="6" height="8" rx="3"/>
              <rect x="510" y="103" width="6" height="8" rx="3"/>
              <rect x="525" y="103" width="6" height="8" rx="3"/>
              <rect x="540" y="103" width="6" height="8" rx="3"/>
              <rect x="555" y="103" width="6" height="8" rx="3"/>
              <rect x="570" y="103" width="6" height="8" rx="3"/>
              <rect x="585" y="103" width="6" height="8" rx="3"/>
              <rect x="600" y="103" width="6" height="8" rx="3"/>
            </g>

            <!-- Cabin Doors -->
            <rect x="172" y="99" width="11" height="22" rx="3" stroke="#7A97C2" stroke-width="1.3" fill="#EEF4FC"/>
            <rect x="622" y="99" width="11" height="22" rx="3" stroke="#7A97C2" stroke-width="1.3" fill="#EEF4FC"/>

            <!-- Swept Main Wing -->
            <path d="M368 118L212 174H248L445 122L368 118Z" fill="url(#wingMain)"/>

            <!-- Jet Turbine Engine -->
            <rect x="358" y="128" width="64" height="30" rx="14" fill="url(#engineBody)"/>
            <ellipse cx="420" cy="143" rx="6" ry="14" fill="#1E355C"/>
          </svg>
        </div>

        <!-- High-Contrast Feature Pills -->
        <div class="sky-badges">
          <div class="sky-hex-badge">
            <span class="badge-dot"></span>
            Search by route, date, time &amp; price
          </div>
          <div class="sky-hex-badge">
            <span class="badge-dot"></span>
            Choose seats on a live plane map
          </div>
          <div class="sky-hex-badge">
            <span class="badge-dot"></span>
            Instant boarding pass with QR code
          </div>
        </div>

        <!-- Hero Headline -->
        <div class="sky-headline-group">
          <h1>Your seat in the sky<br>is a few clicks away.</h1>
          <p>Search flights across India, pick your exact seat on the plane, and get your boarding pass instantly.</p>
        </div>

        <!-- Social Proof Footer Strip -->
        <div class="sky-trust-row">
          <div class="sky-avatars">
            <span class="avatar-chip">AK</span>
            <span class="avatar-chip">RS</span>
            <span class="avatar-chip">PM</span>
            <span class="avatar-chip">+</span>
          </div>
          <div class="sky-rating">
            <strong>★ 4.9</strong> <span>(76.3k Flyers across India)</span>
          </div>
        </div>
      </div>

      <!-- Right Floating High-Contrast Login Card -->
      <div class="sky-login-wrapper">
        <div class="sky-glass-card">
          <div class="mobile-brand">✈ SkyWings</div>
          
          <div class="card-header-text">
            <h2>Welcome back</h2>
            <p>Log in to continue to your bookings.</p>
          </div>

          <?php if ($error): ?>
            <div class="alert alert-danger sky-alert"><?php echo htmlspecialchars($error); ?></div>
          <?php endif; ?>

          <form method="POST" class="sky-form">
            <div class="sky-input-group">
              <label class="form-label">Email Address</label>
              <div class="input-with-icon">
                <svg class="field-icon" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                <input class="form-control" type="email" name="email" placeholder="you@example.com" required
                       value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
              </div>
            </div>

            <div class="sky-input-group">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <label class="form-label mb-0">Password</label>
              </div>
              <div class="input-with-icon">
                <svg class="field-icon" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                <input class="form-control" type="password" name="password" placeholder="Your password" required>
              </div>
            </div>

            <button type="submit" class="btn btn-primary sky-submit-btn w-100">
              <span>Log in</span>
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
            </button>
          </form>

          <p class="sky-card-footer">
            New to SkyWings? <a href="register.php">Create an account</a>
          </p>
        </div>
      </div>

    </main>
  </div>

</body>
</html>