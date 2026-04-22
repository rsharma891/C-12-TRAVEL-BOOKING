<?php
/**
 * Login Page
 * TravelMate - User & Admin Authentication
 * 
 * Features:
 * - MySQLi prepared statements
 * - password_verify() for secure auth
 * - Rate limiting (5 attempts / 30 second lockout)
 * - CSRF token validation
 * - Session regeneration after login
 * - Blocked user detection
 */

require_once '../config/helpers.php';

// If already logged in, redirect
if (isLoggedIn()) {
    if ($_SESSION['role'] === 'admin') {
        header('Location: /travelmate1/admin/admin-dashboard.php');
    } else {
        header('Location: /travelmate1/frontend/index.php');
    }
    exit;
}

$error = '';
$success = '';
$email = '';

// Check for messages from other pages
if (isset($_GET['error']) && $_GET['error'] === 'blocked') {
    $error = 'Your account has been blocked. Contact support.';
}
if (isset($_GET['registered'])) {
    $success = 'Registration successful! Please login.';
}
if (isset($_GET['activated']) && $_GET['activated'] === '1') {
    $success = '🎉 Your account has been activated successfully! You can now login.';
}
if (isset($_SESSION['flash_success'])) {
    $success = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}


// Handle POST login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF
    validateCSRFToken();

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Basic validation
    if (empty($email) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        $mysqli = getDBConnection();

        // Check rate limit
        $rateCheck = checkRateLimit($mysqli, $email);
        if (!$rateCheck['allowed']) {
            $wait = $rateCheck['wait'];
            $error = "Too many login attempts. Please wait {$wait} seconds and try again.";
        } else {
            // Find user by email
            $user = mysqliFetchOne($mysqli, "SELECT user_id, name, email, password, role, is_active FROM users WHERE email = ?", [$email], 's');

            if ($user && password_verify($password, $user['password'])) {
                if (isset($user['is_active']) && $user['is_active'] == 0) {
                    $error = 'Please check your email to activate your account before logging in.';
                    incrementLoginAttempts($mysqli, $email);
                } else {
                    // Successful login
                    resetLoginAttempts($mysqli, $email);

                // Regenerate session ID for security
                session_regenerate_id(true);

                // Set session variables
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['username'] = $user['name'];
                $_SESSION['role'] = $user['role'];
                
                // Regenerate CSRF token after session regeneration
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                // Redirect based on role
                if ($user['role'] === 'admin') {
                    header('Location: /travelmate1/admin/admin-dashboard.php');
                } else {
                    header('Location: /travelmate1/frontend/index.php');
                }
                exit;
                }
            } else {
                // Failed login
                incrementLoginAttempts($mysqli, $email);
                $remaining = $rateCheck['remaining'] - 1;
                if ($remaining > 0) {
                    $error = "Invalid email or password. {$remaining} attempt(s) remaining.";
                } else {
                    $error = 'Too many failed attempts. Account locked for 30 seconds.';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | TravelMate</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=5">
    <link rel="stylesheet" href="../assets/css/enhancements.css?v=1">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body class="auth-page">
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
                <li><a href="index.php"><i class="fas fa-home"></i> Home</a></li>
                <li><a href="trains.php"><i class="fas fa-train"></i> Trains</a></li>
                <li><a href="bus.php"><i class="fas fa-bus"></i> Bus</a></li>
                <li><a href="flights.php"><i class="fas fa-plane"></i> Flights</a></li>
                <li><a href="cabs.php"><i class="fas fa-taxi"></i> Cabs</a></li>
                <li><a href="hotels.php"><i class="fas fa-hotel"></i> Hotels</a></li>
                <li><a href="offers.php"><i class="fas fa-tags"></i> Offers</a></li>
            </ul>
        </nav>
        <div class="auth-btns">
            <a href="index.php" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Back to Home</a>
        </div>
    </header>

    <div class="auth-container">
        <div class="auth-box">
            <div class="text-center mb-2">
                <a href="index.php" class="logo" style="font-size: 1.8rem; font-weight: 800; color: #fff;">Travel<span style="color:var(--accent)">Mate</span></a>
            </div>
            <h2>Welcome Back</h2>
            <p class="text-muted text-center mb-3">Login to your TravelMate account</p>

            <?php if ($error): ?>
                <div class="toast toast-error" style="position: static; margin-bottom: 1.5rem; width: 100%;">
                    <i class="fas fa-exclamation-circle"></i> <span><?= sanitize($error) ?></span>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="toast toast-success" style="position: static; margin-bottom: 1.5rem; width: 100%;">
                    <i class="fas fa-check-circle"></i> <span><?= sanitize($success) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <?= csrfField() ?>

                <div class="form-group auth-input-margin">
                    <label>Email Address</label>
                    <input type="email" name="email" placeholder="name@example.com" 
                           value="<?= sanitize($email) ?>" required>
                </div>

                <div class="form-group auth-input-margin">
                    <label>Password</label>
                    <input type="password" name="password" placeholder="••••••••" required>
                    <a href="forgot-password.php" style="display:block; text-align:right; margin-top:0.5rem; font-size:0.85rem; color:var(--accent); text-decoration:none;">
                        Forgot password?
                    </a>
                </div>

                <button type="submit" class="btn btn-accent btn-full mt-1">
                    <i class="fas fa-sign-in-alt"></i> Login
                </button>
            </form>

            <div class="auth-footer mt-3">
                <p>Don't have an account? <a href="register.php">Create one</a></p>
                <p><a href="forgot-password.php">Forgot your password?</a></p>
                <a href="index.php" class="mt-2" style="display:block; opacity:0.7;">
                    <i class="fas fa-arrow-left"></i> Back to Home
                </a>
            </div>
        </div>
    </div>

    <script src="../assets/js/script.js"></script>
    <script>
        function toggleMobileMenu() {
            const nav = document.getElementById('mainNav');
            const overlay = document.getElementById('menuOverlay');
            nav.classList.toggle('active');
            overlay.classList.toggle('active');
            document.body.classList.toggle('menu-open');
        }
    </script>
</body>
</html>
