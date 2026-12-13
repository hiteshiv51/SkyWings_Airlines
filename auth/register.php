<?php
session_start();
include '../config/db.php';
include '../config/crypto.php';
$error = ''; $success = '';

$countries = [
    ['Afghanistan', '+93'], ['Albania', '+355'], ['Algeria', '+213'], ['Argentina', '+54'],
    ['Australia', '+61'], ['Austria', '+43'], ['Bahrain', '+973'], ['Bangladesh', '+880'],
    ['Belgium', '+32'], ['Bhutan', '+975'], ['Brazil', '+55'], ['Canada', '+1'],
    ['China', '+86'], ['Colombia', '+57'], ['Denmark', '+45'], ['Egypt', '+20'],
    ['Finland', '+358'], ['France', '+33'], ['Germany', '+49'], ['Greece', '+30'],
    ['Greenland', '+299'], ['Grenada', '+1473'], ['Guadeloupe', '+590'], ['Guam', '+1671'],
    ['Guatemala', '+502'], ['Guinea', '+224'], ['Guinea-Bissau', '+245'], ['Guyana', '+592'],
    ['Haiti', '+509'], ['Honduras', '+504'], ['Hong Kong', '+852'], ['Hungary', '+36'],
    ['Iceland', '+354'], ['India', '+91'], ['Indonesia', '+62'], ['Iran', '+98'],
    ['Iraq', '+964'], ['Ireland', '+353'], ['Israel', '+972'], ['Italy', '+39'],
    ['Japan', '+81'], ['Jordan', '+962'], ['Kenya', '+254'], ['Kuwait', '+965'],
    ['Malaysia', '+60'], ['Maldives', '+960'], ['Mexico', '+52'], ['Nepal', '+977'],
    ['Netherlands', '+31'], ['New Zealand', '+64'], ['Nigeria', '+234'], ['Norway', '+47'],
    ['Oman', '+968'], ['Pakistan', '+92'], ['Philippines', '+63'], ['Poland', '+48'],
    ['Portugal', '+351'], ['Qatar', '+974'], ['Russia', '+7'], ['Saudi Arabia', '+966'],
    ['Singapore', '+65'], ['South Africa', '+27'], ['South Korea', '+82'], ['Spain', '+34'],
    ['Sri Lanka', '+94'], ['Sweden', '+46'], ['Switzerland', '+41'], ['Thailand', '+66'],
    ['Turkey', '+90'], ['United Arab Emirates', '+971'], ['United Kingdom', '+44'],
    ['United States', '+1'], ['Vietnam', '+84']
];

$validCodes = array_column($countries, 1);
$selectedCountry = $_POST['country'] ?? 'India|+91';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $countryParts = explode('|', $selectedCountry);
    $countryCode = $countryParts[1] ?? '+91';
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];

    if ($name === '' || $email === '' || $phone === '' || strlen($password) < 6) {
        $error = 'Fill all fields. Password needs at least 6 characters.';
    } elseif (!preg_match("/^[a-zA-Z\s.'-]+$/", $name)) {
        $error = 'Name can only contain letters and spaces.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email address.';
    } elseif (!in_array($countryCode, $validCodes, true)) {
        $error = 'Select a valid country code.';
    } elseif (!preg_match('/^[0-9]{10}$/', $phone)) {
        $error = 'Phone number must be exactly 10 digits.';
    } else {
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $error = 'This email is already registered.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $fullPhone = $countryCode . ' ' . $phone;
            $encPhone = encryptData($fullPhone);
            $stmt = $conn->prepare("INSERT INTO users (name, email, password_hash, phone) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $name, $email, $hash, $encPhone);
            if ($stmt->execute()) {
                $success = 'Account created! You can log in now.';
                $selectedCountry = 'India|+91';
            } else {
                $error = 'Something went wrong. Try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Create account · SkyWings</title>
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
        <linearGradient id="skyGradientReg" x1="0%" y1="0%" x2="0%" y2="100%">
          <stop offset="0%" stop-color="#5B86BA"/>
          <stop offset="48%" stop-color="#3C659C"/>
          <stop offset="100%" stop-color="#1A3A6E"/>
        </linearGradient>

        <filter id="fluffyCloudReg" x="-20%" y="-20%" width="140%" height="140%">
          <feTurbulence type="fractalNoise" baseFrequency="0.011" numOctaves="5" seed="8" result="noise"/>
          <feDisplacementMap in="SourceGraphic" in2="noise" scale="85" xChannelSelector="R" yChannelSelector="G" result="displaced"/>
          <feGaussianBlur in="displaced" stdDeviation="6"/>
        </filter>

        <filter id="softMistReg" x="-20%" y="-20%" width="140%" height="140%">
          <feTurbulence type="fractalNoise" baseFrequency="0.008" numOctaves="4" seed="21" result="noise2"/>
          <feDisplacementMap in="SourceGraphic" in2="noise2" scale="110" xChannelSelector="R" yChannelSelector="G"/>
          <feGaussianBlur stdDeviation="14"/>
        </filter>

        <linearGradient id="cloudHighlightReg" x1="0%" y1="0%" x2="0%" y2="100%">
          <stop offset="0%" stop-color="#FFFFFF" stop-opacity="0.92"/>
          <stop offset="55%" stop-color="#DCE8F7" stop-opacity="0.72"/>
          <stop offset="100%" stop-color="#5B82B6" stop-opacity="0.15"/>
        </linearGradient>

        <linearGradient id="cloudShadowReg" x1="0%" y1="0%" x2="0%" y2="100%">
          <stop offset="0%" stop-color="#B9D0EC" stop-opacity="0.55"/>
          <stop offset="100%" stop-color="#244880" stop-opacity="0.45"/>
        </linearGradient>
      </defs>

      <rect width="1440" height="900" fill="url(#skyGradientReg)"/>

      <g filter="url(#softMistReg)" opacity="0.75">
        <ellipse cx="260" cy="240" rx="340" ry="110" fill="url(#cloudHighlightReg)"/>
        <ellipse cx="780" cy="210" rx="420" ry="130" fill="url(#cloudHighlightReg)"/>
        <ellipse cx="1240" cy="290" rx="320" ry="115" fill="url(#cloudHighlightReg)"/>
      </g>

      <g filter="url(#fluffyCloudReg)">
        <ellipse cx="320" cy="430" rx="360" ry="140" fill="url(#cloudShadowReg)"/>
        <ellipse cx="950" cy="410" rx="430" ry="155" fill="url(#cloudShadowReg)"/>
        <ellipse cx="640" cy="560" rx="580" ry="180" fill="url(#cloudShadowReg)"/>

        <circle cx="220" cy="340" r="135" fill="url(#cloudHighlightReg)"/>
        <circle cx="360" cy="310" r="165" fill="url(#cloudHighlightReg)"/>
        <circle cx="510" cy="355" r="140" fill="url(#cloudHighlightReg)"/>

        <circle cx="820" cy="320" r="160" fill="url(#cloudHighlightReg)"/>
        <circle cx="990" cy="295" r="185" fill="url(#cloudHighlightReg)"/>
        <circle cx="1160" cy="340" r="145" fill="url(#cloudHighlightReg)"/>

        <ellipse cx="240" cy="640" rx="420" ry="165" fill="url(#cloudHighlightReg)" opacity="0.65"/>
        <ellipse cx="860" cy="670" rx="520" ry="180" fill="url(#cloudHighlightReg)" opacity="0.6"/>
        <ellipse cx="1290" cy="620" rx="360" ry="150" fill="url(#cloudHighlightReg)" opacity="0.65"/>
      </g>
    </svg>
    <div class="sky-contrast-scrim"></div>
  </div>

  <!-- Main Rounded Glass Frame -->
  <div class="sky-frame">
    
    <!-- Top Header Navigation -->
    <header class="sky-navbar">
      <a href="login.php" class="sky-logo">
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
        <a href="login.php" class="sky-pill-btn">Log in</a>
        <a href="login.php" class="sky-icon-circle" title="Log in">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
        </a>
      </div>
    </header>

    <!-- Main Split Content Area -->
    <main class="sky-content">
      
      <!-- Left Hero & Feature Badges -->
      <div class="sky-hero">
        <div class="sky-plane-art" aria-hidden="true">
          <svg viewBox="0 0 760 210" fill="none" xmlns="http://www.w3.org/2000/svg">
            <defs>
              <linearGradient id="fuselageReg" x1="380" y1="78" x2="380" y2="142" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#FFFFFF"/>
                <stop offset="62%" stop-color="#E7EFF9"/>
                <stop offset="100%" stop-color="#8FAAD0"/>
              </linearGradient>
              <linearGradient id="tailFinReg" x1="80" y1="15" x2="140" y2="105" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#F7FAFF"/>
                <stop offset="100%" stop-color="#9BB6DB"/>
              </linearGradient>
              <linearGradient id="wingMainReg" x1="360" y1="115" x2="230" y2="178" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#DCE7F5"/>
                <stop offset="100%" stop-color="#7696C2"/>
              </linearGradient>
              <linearGradient id="engineBodyReg" x1="390" y1="128" x2="390" y2="162" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#FFFFFF"/>
                <stop offset="100%" stop-color="#7594BF"/>
              </linearGradient>
            </defs>

            <path d="M405 96L335 58H358L445 96H405Z" fill="#B5CAE6"/>
            <path d="M78 96L32 16H74L148 92L78 96Z" fill="url(#tailFinReg)"/>
            <path d="M62 110L18 96H46L95 110H62Z" fill="#A9C1E0"/>
            <path d="M68 102C68 92 95 86 145 86H575C635 86 692 98 728 114C738 118 740 124 732 128C715 136 668 140 595 140H145C92 140 65 128 65 116C65 110 66 106 68 102Z" fill="url(#fuselageReg)"/>
            <path d="M105 128H685C662 135 625 138 585 138H145C122 138 112 134 105 128Z" fill="#12489B" fill-opacity="0.75"/>
            <path d="M662 101L684 104L694 112L665 112L662 101Z" fill="#182C4C"/>
            <path d="M687 105L701 109L704 113L696 112L687 105Z" fill="#243F6B"/>

            <g fill="#233B63" opacity="0.82">
              <rect x="195" y="103" width="6" height="8" rx="3"/><rect x="210" y="103" width="6" height="8" rx="3"/>
              <rect x="225" y="103" width="6" height="8" rx="3"/><rect x="240" y="103" width="6" height="8" rx="3"/>
              <rect x="255" y="103" width="6" height="8" rx="3"/><rect x="270" y="103" width="6" height="8" rx="3"/>
              <rect x="285" y="103" width="6" height="8" rx="3"/><rect x="300" y="103" width="6" height="8" rx="3"/>
              <rect x="315" y="103" width="6" height="8" rx="3"/><rect x="330" y="103" width="6" height="8" rx="3"/>
              <rect x="345" y="103" width="6" height="8" rx="3"/><rect x="360" y="103" width="6" height="8" rx="3"/>
              <rect x="375" y="103" width="6" height="8" rx="3"/><rect x="390" y="103" width="6" height="8" rx="3"/>
              <rect x="405" y="103" width="6" height="8" rx="3"/><rect x="420" y="103" width="6" height="8" rx="3"/>
              <rect x="435" y="103" width="6" height="8" rx="3"/><rect x="450" y="103" width="6" height="8" rx="3"/>
              <rect x="465" y="103" width="6" height="8" rx="3"/><rect x="480" y="103" width="6" height="8" rx="3"/>
              <rect x="495" y="103" width="6" height="8" rx="3"/><rect x="510" y="103" width="6" height="8" rx="3"/>
              <rect x="525" y="103" width="6" height="8" rx="3"/><rect x="540" y="103" width="6" height="8" rx="3"/>
              <rect x="555" y="103" width="6" height="8" rx="3"/><rect x="570" y="103" width="6" height="8" rx="3"/>
              <rect x="585" y="103" width="6" height="8" rx="3"/><rect x="600" y="103" width="6" height="8" rx="3"/>
            </g>

            <rect x="172" y="99" width="11" height="22" rx="3" stroke="#7A97C2" stroke-width="1.3" fill="#EEF4FC"/>
            <rect x="622" y="99" width="11" height="22" rx="3" stroke="#7A97C2" stroke-width="1.3" fill="#EEF4FC"/>
            <path d="M368 118L212 174H248L445 122L368 118Z" fill="url(#wingMainReg)"/>
            <rect x="358" y="128" width="64" height="30" rx="14" fill="url(#engineBodyReg)"/>
            <ellipse cx="420" cy="143" rx="6" ry="14" fill="#1E355C"/>
          </svg>
        </div>

        <!-- High-Contrast Feature Pills -->
        <div class="sky-badges">
          <div class="sky-hex-badge">
            <span class="badge-dot"></span>
            Seats held for you for 5 minutes
          </div>
          <div class="sky-hex-badge">
            <span class="badge-dot"></span>
            Secure, no double bookings
          </div>
          <div class="sky-hex-badge">
            <span class="badge-dot"></span>
            Up to 100% refund on cancellation
          </div>
        </div>

        <!-- Hero Headline -->
        <div class="sky-headline-group">
          <h1>Fly smarter,<br>book faster.</h1>
          <p>Create a free account to book flights, manage your trips and cancel with clear refund rules.</p>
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

      <!-- Right Floating High-Contrast Register Card -->
      <div class="sky-login-wrapper">
        <div class="sky-glass-card" style="padding: 32px 34px;">
          <div class="mobile-brand">✈ SkyWings</div>
          
          <div class="card-header-text">
            <h2>Create your account</h2>
            <p style="margin-bottom: 18px;">It takes less than a minute.</p>
          </div>

          <?php if ($error): ?>
            <div class="alert alert-danger sky-alert"><?php echo htmlspecialchars($error); ?></div>
          <?php endif; ?>
          <?php if ($success): ?>
            <div class="alert alert-success sky-alert"><?php echo htmlspecialchars($success); ?> <a href="login.php" class="fw-bold text-decoration-underline">Log in</a></div>
          <?php endif; ?>

          <form method="POST" class="sky-form">
            <div class="sky-input-group" style="margin-bottom: 13px;">
              <label class="form-label">Full name</label>
              <div class="input-with-icon">
                <svg class="field-icon" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                <input class="form-control" type="text" name="name" placeholder="Your name" required
                       pattern="[a-zA-Z\s.'-]+" title="Name can only contain letters and spaces"
                       oninput="this.value = this.value.replace(/[^a-zA-Z\s.'-]/g, '');"
                       value="<?php echo $success ? '' : htmlspecialchars($_POST['name'] ?? ''); ?>">
              </div>
            </div>

            <div class="sky-input-group" style="margin-bottom: 13px;">
              <label class="form-label">Email</label>
              <div class="input-with-icon">
                <svg class="field-icon" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                <input class="form-control" type="email" name="email" placeholder="you@example.com" required
                       value="<?php echo $success ? '' : htmlspecialchars($_POST['email'] ?? ''); ?>">
              </div>
            </div>

            <div class="sky-input-group" style="margin-bottom: 13px;">
              <label class="form-label">Phone</label>
              <div class="phone-pill-group">
                <select name="country" id="countryCodeSelect" class="phone-code-select" aria-label="Country code">
                  <?php foreach ($countries as [$cName, $cCode]):
                    $val = $cName . '|' . $cCode;
                    $isSel = ($selectedCountry === $val);
                  ?>
                    <option value="<?php echo htmlspecialchars($val); ?>"
                            data-code="<?php echo htmlspecialchars($cCode); ?>"
                            data-full="<?php echo htmlspecialchars($cName . ' (' . $cCode . ')'); ?>"
                            <?php echo $isSel ? 'selected' : ''; ?>>
                      <?php echo htmlspecialchars($isSel ? $cCode : $cName . ' (' . $cCode . ')'); ?>
                    </option>
                  <?php endforeach; ?>
                </select>
                <input class="form-control phone-pill-input" type="text" name="phone" placeholder="Enter phone number"
                       inputmode="numeric" pattern="[0-9]{10}" maxlength="10" required
                       title="Enter a valid 10-digit mobile number"
                       oninput="this.value = this.value.replace(/[^0-9]/g, '');"
                       value="<?php echo $success ? '' : htmlspecialchars($_POST['phone'] ?? ''); ?>">
              </div>
            </div>

            <div class="sky-input-group" style="margin-bottom: 16px;">
              <label class="form-label">Password</label>
              <div class="input-with-icon">
                <svg class="field-icon" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                <input class="form-control" type="password" name="password" placeholder="At least 6 characters" required>
              </div>
            </div>

            <button type="submit" class="btn btn-primary sky-submit-btn w-100">
              <span>Create account</span>
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
            </button>
          </form>

          <p class="sky-card-footer" style="margin-top: 18px;">
            Already have an account? <a href="login.php">Log in</a>
          </p>
        </div>
      </div>

    </main>
  </div>

  <script>
    (function () {
      const sel = document.getElementById('countryCodeSelect');
      if (!sel) return;

      function expandAll() {
        Array.from(sel.options).forEach(opt => {
          opt.textContent = opt.dataset.full;
        });
      }

      function collapseSelected() {
        Array.from(sel.options).forEach(opt => {
          opt.textContent = opt.selected ? opt.dataset.code : opt.dataset.full;
        });
      }

      sel.addEventListener('mousedown', expandAll);
      sel.addEventListener('focus', expandAll);
      sel.addEventListener('change', () => {
        collapseSelected();
        sel.blur();
      });
      sel.addEventListener('blur', collapseSelected);
    })();
  </script>

</body>
</html>