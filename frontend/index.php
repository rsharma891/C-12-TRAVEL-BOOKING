<?php
/**
 * Homepage — TravelMate
 */
require_once '../config/helpers.php';

$role     = isset($_SESSION['role'])     ? $_SESSION['role']     : 'guest';
$username = isset($_SESSION['username']) ? $_SESSION['username'] : '';
$userId   = isset($_SESSION['user_id']) ? $_SESSION['user_id']  : '';
$mysqli   = getDBConnection();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TravelMate | Book Your Dream Journey</title>
    <meta name="description" content="TravelMate – Book trains, buses, flights, cabs and hotels at the best prices. Deals on travel across India.">
    <meta name="csrf-token" content="<?= getCSRFToken() ?>">
    <meta name="user-id"    content="<?= sanitize($userId) ?>">
    <meta name="user-role"  content="<?= sanitize($role) ?>">
    <link rel="stylesheet" href="../assets/css/style.css?v=5">
    <link rel="stylesheet" href="../assets/css/custom.css?v=5">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>

<!-- Toast container -->
<div id="toast-container"></div>

<!-- Mobile top bar -->
<div class="mobile-header-bar">
    <a href="index.php" class="logo">Travel<span>Mate</span></a>
    <button class="menu-toggle" id="menuToggle" onclick="toggleMobileMenu()" aria-label="Open menu">
        <span></span><span></span><span></span>
    </button>
</div>

<!-- Mobile overlay -->
<div id="menuOverlay" class="menu-overlay" onclick="toggleMobileMenu()"></div>

<!-- Desktop/Sidebar Nav -->
<header id="mainNav">
    <a href="index.php" class="logo">Travel<span>Mate</span></a>
    <nav>
        <ul class="nav-links">
            <li><a href="index.php" class="active"><i class="fas fa-home"></i> Home</a></li>
            <li><a href="trains.php"><i class="fas fa-train"></i> Trains</a></li>
            <li><a href="bus.php"><i class="fas fa-bus"></i> Bus</a></li>
            <li><a href="flights.php"><i class="fas fa-plane"></i> Flights</a></li>
            <li><a href="cabs.php"><i class="fas fa-taxi"></i> Cabs</a></li>
            <li><a href="hotels.php"><i class="fas fa-hotel"></i> Hotels</a></li>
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

<!-- =========================================================
     HERO SECTION
     ========================================================= -->
<section class="hero">
    <div class="hero-badge"><i class="fas fa-star"></i> <?= getDynamicContent($mysqli, 'index', 'hero_badge', "India's #1 Travel Booking Platform") ?></div>
    <h1><?= getDynamicContent($mysqli, 'index', 'hero_title', 'Discover Your Next<br><span class="accent">Adventure</span>') ?></h1>
    <p><?= getDynamicContent($mysqli, 'index', 'hero_subtitle', 'Book trains, buses, flights, cabs, and hotels — all in one place, at unbeatable prices.') ?></p>

<!-- TRAVELING QUESTS (replaces hero search) -->
    <div class="hero-quests-wrapper">
        <p class="hero-quests-label"><i class="fas fa-compass"></i> Start your quest</p>
        <div class="hero-quests-grid">
            <a href="trains.php" class="hq-card hq-trains">
                <div class="hq-icon"><i class="fas fa-train"></i></div>
                <div class="hq-info">
                    <h3>Trains</h3>
                    <p>Pan-India rail network</p>
                </div>
                <span class="hq-arrow"><i class="fas fa-arrow-right"></i></span>
            </a>
            <a href="bus.php" class="hq-card hq-bus">
                <div class="hq-icon"><i class="fas fa-bus"></i></div>
                <div class="hq-info">
                    <h3>Bus</h3>
                    <p>City to city travels</p>
                </div>
                <span class="hq-arrow"><i class="fas fa-arrow-right"></i></span>
            </a>
            <a href="flights.php" class="hq-card hq-flights">
                <div class="hq-icon"><i class="fas fa-plane"></i></div>
                <div class="hq-info">
                    <h3>Flights</h3>
                    <p>Domestic & international</p>
                </div>
                <span class="hq-arrow"><i class="fas fa-arrow-right"></i></span>
            </a>
            <a href="cabs.php" class="hq-card hq-cabs">
                <div class="hq-icon"><i class="fas fa-taxi"></i></div>
                <div class="hq-info">
                    <h3>Cabs</h3>
                    <p>Door-to-door rides</p>
                </div>
                <span class="hq-arrow"><i class="fas fa-arrow-right"></i></span>
            </a>
            <a href="hotels.php" class="hq-card hq-hotels">
                <div class="hq-icon"><i class="fas fa-hotel"></i></div>
                <div class="hq-info">
                    <h3>Hotels</h3>
                    <p>Budget to luxury stays</p>
                </div>
                <span class="hq-arrow"><i class="fas fa-arrow-right"></i></span>
            </a>
        </div>
    </div>
</section>

<!-- =========================================================
     TOP DESTINATIONS
     ========================================================= -->
<section class="destinations-section">
    <div class="section-header">
        <h2><?= getDynamicContent($mysqli, 'index', 'dest_title', '<span class="accent">Popular</span> Destinations') ?></h2>
        <p><?= getDynamicContent($mysqli, 'index', 'dest_subtitle', 'Handpicked destinations loved by millions of travelers') ?></p>
    </div>
    <div class="destinations-grid">
        <a href="hotels.php" class="destination-card">
            <img src="https://images.unsplash.com/photo-1512343879784-a960bf40e7f2?w=600&q=75" alt="Goa" loading="lazy">
            <div class="dest-overlay"><h3>Goa</h3><p>Beach paradise</p></div>
            <span class="dest-type-chip">Hotel</span>
        </a>
        <a href="trains.php" class="destination-card">
            <img src="https://images.unsplash.com/photo-1477587458883-47145ed6979c?w=600&q=75" alt="Manali" loading="lazy">
            <div class="dest-overlay"><h3>Manali</h3><p>Snow-capped mountains</p></div>
            <span class="dest-type-chip">Train</span>
        </a>
        <a href="flights.php" class="destination-card">
            <img src="https://images.unsplash.com/photo-1524492412937-b28074a5d7da?w=600&q=75" alt="Jaipur" loading="lazy">
            <div class="dest-overlay"><h3>Jaipur</h3><p>The Pink City</p></div>
            <span class="dest-type-chip">Flight</span>
        </a>
        <a href="hotels.php" class="destination-card">
            <img src="https://images.unsplash.com/photo-1566552881560-0be862a7c445?w=600&q=75" alt="Udaipur" loading="lazy">
            <div class="dest-overlay"><h3>Udaipur</h3><p>City of Lakes</p></div>
            <span class="dest-type-chip">Hotel</span>
        </a>
        <a href="hotels.php" class="destination-card">
            <img src="https://images.unsplash.com/photo-1578662996442-48f60103fc96?w=600&q=75" alt="Kerala" loading="lazy">
            <div class="dest-overlay"><h3>Kerala</h3><p>God's Own Country</p></div>
            <span class="dest-type-chip">Hotel</span>
        </a>
        <a href="flights.php" class="destination-card">
            <img src="https://images.unsplash.com/photo-1517760444937-f6397edcbbcd?w=600&q=75" alt="Dubai" loading="lazy">
            <div class="dest-overlay"><h3>Dubai</h3><p>City of the future</p></div>
            <span class="dest-type-chip">Flight</span>
        </a>
    </div>
</section>

<!-- =========================================================
     ADVENTURE QUESTS (Interesting Quests)
     ========================================================= -->
<section class="quests-section">
    <div class="section-header">
        <h2>Epic <span class="accent">Adventure</span> Quests</h2>
        <p>Explore unique experiences designed for the intrepid traveler</p>
    </div>
    <div class="quests-grid">
        <div class="quest-card">
            <div class="quest-tag">Hot Quest</div>
            <img src="https://images.unsplash.com/photo-1512343879784-a960bf40e7f2?w=800&q=80" alt="Ladakh Expedition">
            <div class="quest-content">
                <div class="quest-meta">12 Days • ₹24,999</div>
                <h3>Ladakh Bike Expedition</h3>
                <p>Ride through the world's highest motorable passes and azure lakes.</p>
                <a href="hotels.php?location=Leh" class="quest-link">Join Quest <i class="fas fa-arrow-right"></i></a>
            </div>
        </div>
        <div class="quest-card">
            <div class="quest-tag">New</div>
            <img src="https://images.unsplash.com/photo-1544735749-14eb5d791b53?w=800&q=80" alt="Varanasi Spiritual">
            <div class="quest-content">
                <div class="quest-meta">4 Days • ₹8,499</div>
                <h3>Varanasi Spiritual Walk</h3>
                <p>Experience the ancient rituals and mystic energy of the holy city.</p>
                <a href="trains.php?destination=Varanasi" class="quest-link">Join Quest <i class="fas fa-arrow-right"></i></a>
            </div>
        </div>
        <div class="quest-card">
            <div class="quest-tag">Trending</div>
            <img src="https://images.unsplash.com/photo-1537996194471-e657df975ab4?w=800&q=80" alt="Bali Retreat">
            <div class="quest-content">
                <div class="quest-meta">7 Days • ₹42,000</div>
                <h3>Bali Tropical Retreat</h3>
                <p>Relax in private villas surrounded by lush rice terraces and beaches.</p>
                <a href="flights.php?destination=Bali" class="quest-link">Join Quest <i class="fas fa-arrow-right"></i></a>
            </div>
        </div>
    </div>
</section>

<!-- =========================================================
     FEATURES SECTION
     ========================================================= -->
<section class="features-section">
    <div class="section-header">
        <h2>Why <span class="accent">TravelMate?</span></h2>
        <p>Thousands of travelers trust us every day</p>
    </div>
    <div class="features-grid">
        <div class="feature-item">
            <i class="fas fa-tag"></i>
            <h3>Best Price Guarantee</h3>
            <p>We guarantee the lowest prices across trains, flights, buses, cabs, and hotels.</p>
        </div>
        <div class="feature-item">
            <i class="fas fa-shield-halved"></i>
            <h3>Secure Booking</h3>
            <p>Your payments and data are fully encrypted and protected at all times.</p>
        </div>
        <div class="feature-item">
            <i class="fas fa-headset"></i>
            <h3>24/7 Support</h3>
            <p>Our dedicated travel experts are available round the clock for any assistance.</p>
        </div>
        <div class="feature-item">
            <i class="fas fa-bolt"></i>
            <h3>Instant Confirmation</h3>
            <p>Get your booking confirmed within seconds. No waiting, no stress.</p>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
