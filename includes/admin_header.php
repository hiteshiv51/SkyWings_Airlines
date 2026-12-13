<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit;
}
include __DIR__ . '/../config/db.php';
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>SkyWings · Admin Console</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="../assets/css/theme.css" rel="stylesheet">
  <style>
    /* Global SkyWings Cloudscape & Glass Design System for All Admin Pages */
    body {
      font-family: "Plus Jakarta Sans", "Segoe UI", system-ui, sans-serif !important;
      background: linear-gradient(180deg, #638EC2 0%, #446EA4 28%, #DCE8F7 64%, #F2F7FD 100%) !important;
      background-attachment: fixed !important;
      min-height: 100vh;
      color: #0F172A;
    }

    /* Frosted Aviation Top Navbar */
    .sky-admin-nav {
      background: rgba(11, 31, 58, 0.84) !important;
      backdrop-filter: blur(16px);
      -webkit-backdrop-filter: blur(16px);
      border-bottom: 1px solid rgba(255, 255, 255, 0.18);
      box-shadow: 0 10px 30px rgba(10, 28, 60, 0.22);
      padding: 12px 0;
    }

    .sky-admin-brand {
      display: inline-flex;
      align-items: center;
      gap: 9px;
      color: #FFFFFF !important;
      font-weight: 800;
      font-size: 1.2rem;
      letter-spacing: -0.02em;
    }

    .sky-admin-nav .nav-link {
      color: rgba(255, 255, 255, 0.82) !important;
      font-weight: 600;
      font-size: 0.9rem;
      padding: 7px 14px !important;
      border-radius: 999px;
      transition: all 0.2s ease;
    }

    .sky-admin-nav .nav-link:hover {
      color: #FFFFFF !important;
      background: rgba(255, 255, 255, 0.12);
    }

    .sky-admin-nav .nav-link.active {
      color: #0B1F3A !important;
      background: #FFFFFF;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }

    .admin-user-pill {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 5px 12px;
      border-radius: 999px;
      background: rgba(255, 255, 255, 0.12);
      border: 1px solid rgba(255, 255, 255, 0.2);
      color: #FFFFFF;
      font-size: 0.85rem;
      font-weight: 600;
    }

    .admin-avatar-dot {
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

    /* Shared Glass Panels & Page Headers */
    .glass-panel {
      background: rgba(255, 255, 255, 0.95);
      backdrop-filter: blur(18px);
      -webkit-backdrop-filter: blur(18px);
      border: 1px solid rgba(255, 255, 255, 0.95);
      border-radius: 22px;
      box-shadow: 0 14px 36px rgba(13, 38, 76, 0.1);
    }

    .page-sky-header {
      background: linear-gradient(135deg, #0D2B59 0%, #174B9A 58%, #3B73C0 100%);
      color: #FFFFFF;
      border-radius: 22px;
      padding: 24px 30px;
      margin-bottom: 24px;
      border: 1.5px solid rgba(255, 255, 255, 0.45);
      box-shadow: 0 18px 40px rgba(11, 31, 66, 0.2);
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
      font-size: 1.55rem;
      margin: 0 0 4px 0;
      letter-spacing: -0.02em;
    }

    .page-sky-header p {
      color: rgba(255, 255, 255, 0.85);
      margin: 0;
      font-size: 0.9rem;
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

    /* Force-Upgrade All Bootstrap Tables Inside Admin Pages */
    .table-responsive {
      background: rgba(255, 255, 255, 0.96) !important;
      border-radius: 20px !important;
      box-shadow: 0 14px 36px rgba(13, 38, 76, 0.1) !important;
      border: 1px solid rgba(255, 255, 255, 0.95) !important;
      overflow: hidden !important;
    }

    .table {
      --bs-table-bg: transparent !important;
      --bs-table-striped-bg: #F8FBFF !important;
      --bs-table-hover-bg: #EEF5FE !important;
      --bs-table-border-color: #E6EEF8 !important;
      margin-bottom: 0 !important;
      background-color: transparent !important;
    }

    .table > thead,
    .table > thead > tr,
    .table > thead > tr > th,
    .table-dark,
    .table-dark > tr > th {
      --bs-table-bg: #0D2B59 !important;
      background: linear-gradient(135deg, #0D2B59 0%, #174B9A 100%) !important;
      color: #FFFFFF !important;
      font-size: 0.76rem !important;
      font-weight: 700 !important;
      text-transform: uppercase !important;
      letter-spacing: 0.06em !important;
      border: none !important;
      padding: 15px 18px !important;
    }

    .table > tbody > tr > td {
      background-color: transparent !important;
      padding: 14px 18px !important;
      border-left: none !important;
      border-right: none !important;
      border-top: none !important;
      border-bottom: 1px solid #E6EEF8 !important;
      color: #1E293B !important;
      vertical-align: middle !important;
    }

    .table > tbody > tr:last-child > td {
      border-bottom: none !important;
    }

    .table > tbody > tr:hover > td {
      background-color: #F0F6FE !important;
    }
  </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark sky-admin-nav mb-4">
  <div class="container">
    <a class="navbar-brand sky-admin-brand" href="index.php">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#38BDF8" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M17.8 19.2 16 11l3.5-3.5C21 6 21.5 4 21 3c-1-.5-3 0-4.5 1.5L13 8 4.8 6.2c-.5-.1-.9.1-1.1.5l-.3.5c-.2.5-.1 1 .3 1.3L9 12l-2 3H4l-1 1 3 2 2 3 1-1v-3l3-2 3.5 5.3c.3.4.8.5 1.3.3l.5-.2c.4-.3.6-.7.5-1.2z"/></svg>
      <span>SkyWings Admin</span>
    </a>

    <div class="navbar-nav me-auto ms-lg-3 gap-1 flex-row flex-wrap">
      <a class="nav-link <?php echo $current_page === 'airports.php' ? 'active' : ''; ?>" href="airports.php">Airports</a>
      <a class="nav-link <?php echo $current_page === 'aircraft.php' ? 'active' : ''; ?>" href="aircraft.php">Aircraft</a>
      <a class="nav-link <?php echo $current_page === 'flights.php' ? 'active' : ''; ?>" href="flights.php">Flights</a>
      <a class="nav-link <?php echo $current_page === 'bookings.php' ? 'active' : ''; ?>" href="bookings.php">Bookings</a>
      <a class="nav-link <?php echo $current_page === 'reports.php' ? 'active' : ''; ?>" href="reports.php">Reports</a>
    </div>

    <div class="d-flex align-items-center gap-2 mt-2 mt-lg-0">
      <div class="admin-user-pill">
        <span class="admin-avatar-dot"><?php echo strtoupper(substr($_SESSION['name'], 0, 1)); ?></span>
        <span><?php echo htmlspecialchars($_SESSION['name']); ?></span>
      </div>
      <a class="btn btn-outline-light btn-sm rounded-pill px-3 fw-semibold" href="../auth/logout.php">Log out</a>
    </div>
  </div>
</nav>
<div class="container pb-5">