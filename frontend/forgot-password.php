<?php
/**
 * Forgot Password Page — TravelMate
 * Pure PHP (no AJAX). Shows reset link on screen for local dev.
 */
require_once '../config/helpers.php';
require_once '../config/email.php';
include_once "../config/send-mail.php";

date_default_timezone_set('Asia/Kolkata');

if (isLoggedIn()) { header('Location: index.php'); exit; }

$error    = '';
$success  = '';
$showLink = '';  // shown on screen in local/dev mode

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCSRFToken();

    $email = trim($_POST['email'] ?? '');

    if (empty($email) || !isValidEmail($email)) {
        $error = 'Please enter a valid email address.';
    } else {
        $mysqli = getDBConnection();

        // Always show a generic success (don't reveal if email exists)
        $user = mysqliFetchOne($mysqli, "SELECT user_id, name, email FROM users WHERE email = ?", [$email], 's');

        if ($user) {
            // Generate 6-digit OTP
            $otp    = str_pad((string)random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
            $expiry = date('Y-m-d H:i:s', strtotime('+15 minutes'));

            // Store OTP in users table
            mysqlExecute(
                $mysqli,
                "UPDATE users SET reset_otp = ?, otp_expiry = ? WHERE user_id = ?",
                [$otp, $expiry, $user['user_id']],
                'ssi'
            );

            // Send OTP email
            sendOtpMail($email, $otp);

            $_SESSION['reset_email'] = $email;
                $_SESSION['reset_user_id'] = $userId;
                $_SESSION['reset_name'] = $name;

            header("Location: verify-otp.php");

        } else {
            // Generic message for security
            $success = "✅ If that email exists, an OTP has been sent. Please check your inbox.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password | TravelMate</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=5">
    <link rel="stylesheet" href="../assets/css/enhancements.css?v=1">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        .link-box {
            background: rgba(233,69,96,0.08);
            border: 1px solid rgba(233,69,96,0.4);
            border-radius: 10px;
            padding: 1rem 1.2rem;
            margin-top: 1rem;
            word-break: break-all;
        }
        .link-box a { color: #e94560; font-weight: 600; }
        .link-box p { margin: 0 0 0.5rem; color: rgba(255,255,255,0.8); font-size: 0.88rem; }
    </style>
</head>
<body class="auth-page">
    <div class="mobile-header-bar">
        <a href="index.php" class="logo">Travel<span>Mate</span></a>
        <button class="menu-toggle" id="menuToggle" onclick="toggleMobileMenu()" aria-label="Open menu">
            <span></span><span></span><span></span>
        </button>
    </div>
    <div id="menuOverlay" class="menu-overlay" onclick="toggleMobileMenu()"></div>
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
            <a href="login.php" class="btn btn-primary">Login</a>
            <a href="register.php" class="btn btn-accent">Register</a>
        </div>
    </header>

    <div class="auth-container">
        <div class="auth-box">
            <div class="text-center mb-2">
                <a href="index.php" class="logo" style="font-size: 1.8rem; font-weight: 800; color: #fff;">Travel<span style="color:var(--accent)">Mate</span></a>
            </div>
            <h2><i class="fas fa-key" style="color:var(--accent)"></i> Forgot Password?</h2>
            <p class="text-muted text-center mb-3">Enter your email to receive a reset link</p>

            <?php if ($error): ?>
                <div class="toast toast-error" style="position:static;margin-bottom:1.5rem;width:100%;">
                    <i class="fas fa-exclamation-circle"></i> <span><?= sanitize($error) ?></span>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="toast toast-success" style="position:static;margin-bottom:1rem;width:100%;">
                    <i class="fas fa-check-circle"></i> <span><?= $success ?></span>
                </div>

                <?php if (isset($showOTP) && $showOTP): ?>
                    <div style="background:rgba(233,69,96,0.08);border:2px dashed rgba(233,69,96,0.4);border-radius:14px;padding:1.4rem 1.6rem;margin-top:1rem;text-align:center;">
                        <div style="font-size:0.75rem;color:rgba(255,255,255,0.5);text-transform:uppercase;letter-spacing:2px;margin-bottom:0.5rem;"><i class="fas fa-bug"></i> Dev Mode — Your OTP</div>
                        <div style="font-size:2.8rem;font-weight:900;letter-spacing:10px;color:#e94560;font-family:'Courier New',monospace;"><?= htmlspecialchars($showOTP) ?></div>
                        <div style="font-size:0.8rem;color:rgba(255,255,255,0.4);margin-top:0.6rem;">⏱ Expires in 15 minutes</div>
                    </div>
                    <a href="verify-otp.php" class="btn btn-accent btn-full mt-3">
                        <i class="fas fa-unlock-alt"></i> Enter OTP Now
                    </a>
                <?php endif; ?>

                <div class="auth-footer mt-3">
                    <p><a href="login.php"><i class="fas fa-arrow-left"></i> Back to Login</a></p>
                </div>
            <?php else: ?>
                <form method="POST" action="">
                    <?= csrfField() ?>
                    <div class="form-group auth-input-margin">
                        <label>Email Address</label>
                        <input type="email" name="email" id="email" placeholder="name@example.com" required>
                    </div>
                    <button type="submit" class="btn btn-accent btn-full mt-1">
                        <i class="fas fa-paper-plane"></i> Send OTP
                    </button>
                </form>
                <div class="auth-footer mt-3">
                    <p><a href="login.php"><i class="fas fa-arrow-left"></i> Back to Login</a></p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="../assets/js/script.js"></script>
    <script>
        function toggleMobileMenu() {
            document.getElementById('mainNav').classList.toggle('active');
            document.getElementById('menuOverlay').classList.toggle('active');
            document.body.classList.toggle('menu-open');
        }
    </script>
</body>
</html>
