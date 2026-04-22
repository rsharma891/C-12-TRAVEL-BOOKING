<?php
/**
 * Common Header Include — TravelMate
 */
if (!function_exists('isLoggedIn')) {
    require_once __DIR__ . '/../../config/helpers.php';
}

$role     = isset($_SESSION['role'])     ? $_SESSION['role']     : 'guest';
$username = isset($_SESSION['username']) ? $_SESSION['username'] : '';
$userId   = isset($_SESSION['user_id']) ? $_SESSION['user_id']  : '';
$pageTitle = isset($pageTitle) ? $pageTitle : 'TravelMate';

// Determine active page for nav highlighting
$currentPage = basename($_SERVER['PHP_SELF']);
function navClass($page, $current) {
    return ($page === $current) ? ' class="active"' : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= sanitize($pageTitle) ?> | TravelMate</title>
    <meta name="description" content="TravelMate – Book trains, buses, flights, cabs and hotels at the best prices.">
    <meta name="csrf-token" content="<?= getCSRFToken() ?>">
    <meta name="user-id"    content="<?= sanitize($userId) ?>">
    <meta name="user-role"  content="<?= sanitize($role) ?>">
    <link rel="stylesheet" href="/travelmate1/assets/css/style.css?v=6">
    <link rel="stylesheet" href="/travelmate1/assets/css/custom.css?v=6">
    <link rel="stylesheet" href="/travelmate1/assets/css/enhancements.css?v=1">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>var BASE_URL = '/travelmate1'; var ASSET_URL = '/travelmate1/assets';</script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>

<!-- Mobile top bar (shown on ≤1024px via CSS) -->
<div class="mobile-header-bar">
    <a href="index.php" class="logo">Travel<span>Mate</span></a>
    <button class="menu-toggle" id="menuToggle" aria-label="Open navigation menu" onclick="toggleMobileMenu()">
        <span></span><span></span><span></span>
    </button>
</div>

<!-- Overlay behind sidebar on mobile -->
<div id="menuOverlay" class="menu-overlay" onclick="toggleMobileMenu()"></div>

<!-- Toast container -->
<div id="toast-container"></div>

<header id="mainNav">
    <a href="index.php" class="logo">Travel<span>Mate</span></a>
    <nav>
        <ul class="nav-links">
            <li><a href="index.php"<?= navClass('index.php', $currentPage) ?>><i class="fas fa-home"></i> Home</a></li>
            <li><a href="trains.php"<?= navClass('trains.php', $currentPage) ?>><i class="fas fa-train"></i> Trains</a></li>
            <li><a href="bus.php"<?= navClass('bus.php', $currentPage) ?>><i class="fas fa-bus"></i> Bus</a></li>
            <li><a href="flights.php"<?= navClass('flights.php', $currentPage) ?>><i class="fas fa-plane"></i> Flights</a></li>
            <li><a href="cabs.php"<?= navClass('cabs.php', $currentPage) ?>><i class="fas fa-taxi"></i> Cabs</a></li>
            <li><a href="hotels.php"<?= navClass('hotels.php', $currentPage) ?>><i class="fas fa-hotel"></i> Hotels</a></li>
            <li><a href="offers.php"<?= navClass('offers.php', $currentPage) ?>><i class="fas fa-tags"></i> Offers</a></li>
        </ul>
    </nav>
    <div class="auth-btns">
        <?php if (isLoggedIn()): ?>
            <a href="dashboard.php" class="btn btn-primary"><i class="fas fa-user"></i> <?= sanitize($username) ?></a>
            <?php if ($role === 'admin'): ?>
                <a href="/travelmate1/admin/admin-dashboard.php" class="btn btn-primary"><i class="fas fa-cog"></i> Admin</a>
            <?php endif; ?>
            <a href="logout.php" class="btn btn-accent"><i class="fas fa-sign-out-alt"></i> Logout</a>
        <?php else: ?>
            <a href="login.php" class="btn btn-primary">Login</a>
            <a href="register.php" class="btn btn-accent">Register</a>
        <?php endif; ?>
    </div>
</header>
