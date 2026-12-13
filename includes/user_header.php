<?php
ob_start();
session_start();
date_default_timezone_set('Asia/Kolkata');
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}
include __DIR__ . '/../config/db.php';
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>SkyWings · Book Your Flight</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="../assets/css/theme.css" rel="stylesheet">
  <style>
    /* Global SkyWings Cloudscape & Glass Design System for Customer Pages */
    body {
      font-family: "Plus Jakarta Sans", "Segoe UI", system-ui, sans-serif !important;
      background: linear-gradient(180deg, #638EC2 0%, #446EA4 28%, #DCE8F7 64%, #F2F7FD 100%) !important;
      background-attachment: fixed !important;
      min-height: 100vh;
      color: #0F172A;
    }

    /* Frosted Aviation Top Navbar */
    .sky-user-nav {
      background: rgba(11, 31, 58, 0.84) !important;
      backdrop-filter: blur(16px);
      -webkit-backdrop-filter: blur(16px);
      border-bottom: 1px solid rgba(255, 255, 255, 0.18);
      box-shadow: 0 10px 30px rgba(10, 28, 60, 0.22);
      padding: 12px 0;
    }

    .sky-user-brand {
      display: inline-flex;
      align-items: center;
      gap: 9px;
      color: #FFFFFF !important;
      font-weight: 800;
      font-size: 1.25rem;
      letter-spacing: -0.02em;
    }

    .sky-user-nav .nav-link {
      color: rgba(255, 255, 255, 0.84) !important;
      font-weight: 600;
      font-size: 0.92rem;
      padding: 7px 16px !important;
      border-radius: 999px;
      transition: all 0.2s ease;
    }

    .sky-user-nav .nav-link:hover {
      color: #FFFFFF !important;
      background: rgba(255, 255, 255, 0.12);
    }

    .sky-user-nav .nav-link.active {
      color: #0B1F3A !important;
      background: #FFFFFF;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }

    .user-profile-pill {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 5px 13px;
      border-radius: 999px;
      background: rgba(255, 255, 255, 0.12);
      border: 1px solid rgba(255, 255, 255, 0.22);
      color: #FFFFFF;
      font-size: 0.85rem;
      font-weight: 600;
    }

    .user-avatar-dot {
      width: 22px;
      height: 22px;
      border-radius: 50%;
      background: #38BDF8;
      color: #0B1F3A;
      font-size: 0.72rem;
      font-weight: 800;
      display: inline-flex;
      align-items: center;
      justify-content: center;
    }

    /* Shared Glass Panels & Hero Banner for Customer Pages */
    .glass-panel {
      background: rgba(255, 255, 255, 0.95);
      backdrop-filter: blur(18px);
      -webkit-backdrop-filter: blur(18px);
      border: 1px solid rgba(255, 255, 255, 0.95);
      border-radius: 22px;
      box-shadow: 0 14px 36px rgba(13, 38, 76, 0.12);
    }

    .page-sky-header {
      background: linear-gradient(135deg, #0D2B59 0%, #174B9A 58%, #3B73C0 100%);
      color: #FFFFFF;
      border-radius: 24px;
      padding: 28px 34px;
      margin-bottom: 24px;
      border: 1.5px solid rgba(255, 255, 255, 0.45);
      box-shadow: 0 18px 40px rgba(11, 31, 66, 0.22);
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 16px;
      position: relative;
      overflow: hidden;
    }

    .page-sky-header h3 {
      color: #FFFFFF;
      font-weight: 800;
      font-size: 1.65rem;
      margin: 0 0 4px 0;
      letter-spacing: -0.02em;
    }

    .page-sky-header p {
      color: rgba(255, 255, 255, 0.88);
      margin: 0;
      font-size: 0.94rem;
    }

    .sky-count-pill {
      background: rgba(255, 255, 255, 0.16);
      border: 1px solid rgba(255, 255, 255, 0.35);
      backdrop-filter: blur(8px);
      padding: 8px 18px;
      border-radius: 999px;
      font-size: 0.86rem;
      font-weight: 700;
      color: #FFFFFF;
    }
  </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark sky-user-nav mb-4">
  <div class="container">
    <a class="navbar-brand sky-user-brand" href="search.php">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#38BDF8" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M17.8 19.2 16 11l3.5-3.5C21 6 21.5 4 21 3c-1-.5-3 0-4.5 1.5L13 8 4.8 6.2c-.5-.1-.9.1-1.1.5l-.3.5c-.2.5-.1 1 .3 1.3L9 12l-2 3H4l-1 1 3 2 2 3 1-1v-3l3-2 3.5 5.3c.3.4.8.5 1.3.3l.5-.2c.4-.3.6-.7.5-1.2z"/></svg>
      <span>SkyWings</span>
    </a>

    <div class="navbar-nav me-auto ms-lg-3 gap-1 flex-row">
      <a class="nav-link <?php echo $current_page === 'search.php' ? 'active' : ''; ?>" href="search.php">Search flights</a>
      <a class="nav-link <?php echo $current_page === 'my_bookings.php' ? 'active' : ''; ?>" href="my_bookings.php">My bookings</a>
    </div>

    <div class="d-flex align-items-center gap-2 mt-2 mt-lg-0">
      <div class="user-profile-pill">
        <span class="user-avatar-dot"><?php echo strtoupper(substr($_SESSION['name'], 0, 1)); ?></span>
        <span><?php echo htmlspecialchars($_SESSION['name']); ?></span>
      </div>
      <a class="btn btn-outline-light btn-sm rounded-pill px-3 fw-semibold" href="../auth/logout.php">Log out</a>
    </div>
  </div>
</nav>
<div class="container pb-5">