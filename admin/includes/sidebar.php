<?php
$current_page = basename($_SERVER['PHP_SELF']);
function isActive($page, $current) {
    return $page === $current ? 'active' : '';
}
?>

<!-- Mobile hamburger button -->
<button class="admin-hamburger" id="adminHamburger" aria-label="Toggle navigation" onclick="adminToggleSidebar()">
    <span></span><span></span><span></span>
</button>

<!-- Overlay behind sidebar on mobile -->
<div class="admin-sidebar-overlay" id="adminOverlay" onclick="adminToggleSidebar()"></div>

<aside class="admin-sidebar" id="adminSidebar">
    <a href="admin-dashboard.php" class="logo"><i class="fas fa-rocket"></i> TravelMate</a>
    <ul class="admin-nav">
        <li><a href="admin-dashboard.php" class="<?= isActive('admin-dashboard.php', $current_page) ?>"><i class="fas fa-chart-line"></i> Dashboard</a></li>
        <li><a href="manage-routes.php" class="<?= isActive('manage-routes.php', $current_page) ?>"><i class="fas fa-map-marked-alt"></i> Routes</a></li>
        <li><a href="manage-trains.php" class="<?= isActive('manage-trains.php', $current_page) ?>"><i class="fas fa-train"></i> Trains</a></li>
        <li><a href="manage-buses.php" class="<?= isActive('manage-buses.php', $current_page) ?>"><i class="fas fa-bus"></i> Buses</a></li>
        <li><a href="manage-flights.php" class="<?= isActive('manage-flights.php', $current_page) ?>"><i class="fas fa-plane"></i> Flights</a></li>
        <li><a href="manage-cabs.php" class="<?= isActive('manage-cabs.php', $current_page) ?>"><i class="fas fa-taxi"></i> Cabs</a></li>
        <li><a href="manage-hotels.php" class="<?= isActive('manage-hotels.php', $current_page) ?>"><i class="fas fa-hotel"></i> Hotels</a></li>
        <li><a href="manage-offers.php" class="<?= isActive('manage-offers.php', $current_page) ?>"><i class="fas fa-tags"></i> Offers</a></li>
        <li><a href="manage-bookings.php" class="<?= isActive('manage-bookings.php', $current_page) ?>"><i class="fas fa-receipt"></i> Bookings</a></li>
        <li><a href="manage-users.php" class="<?= isActive('manage-users.php', $current_page) ?>"><i class="fas fa-user-gear"></i> Users</a></li>
        <li><a href="manage-reviews.php" class="<?= isActive('manage-reviews.php', $current_page) ?>"><i class="fas fa-star-half-stroke"></i> Reviews</a></li>
        <li><a href="manage-content.php" class="<?= isActive('manage-content.php', $current_page) ?>"><i class="fas fa-file-alt"></i> Content Pages</a></li>
        <li><a href="reports.php" class="<?= isActive('reports.php', $current_page) ?>"><i class="fas fa-file-invoice-dollar"></i> Reports</a></li>
        <li style="margin-top: 2rem; border-top: 1px solid var(--card-border); padding-top: 1rem;">
            <a href="../frontend/index.php" target="_blank"><i class="fas fa-arrow-up-right-from-square"></i> Live Site</a>
        </li>
        <li><a href="logout.php"><i class="fas fa-power-off"></i> Logout</a></li>
    </ul>
</aside>

<script>
function adminToggleSidebar() {
    var sidebar = document.getElementById('adminSidebar');
    var overlay = document.getElementById('adminOverlay');
    var isOpen  = sidebar.classList.toggle('open');
    overlay.classList.toggle('active', isOpen);
}
// Close sidebar on nav link click (mobile)
document.addEventListener('DOMContentLoaded', function() {
    var links = document.querySelectorAll('.admin-nav a');
    links.forEach(function(l) {
        l.addEventListener('click', function() {
            document.getElementById('adminSidebar').classList.remove('open');
            document.getElementById('adminOverlay').classList.remove('active');
        });
    });
});
</script>
