<?php
/**
 * Reset Password Page — TravelMate
 * Fixed: uses MySQLi (not PDO), hashes new password properly
 */
require_once '../config/helpers.php';
require_once '../config/email.php';

if (isLoggedIn()) { header('Location: index.php'); exit; }

$email   = $_SESSION['reset_email']   ?? '';
$verified = $_SESSION['otp_verified'] ?? false;
$error    = '';
$success  = '';

// MUST be verified via OTP first
if (!$verified || empty($email)) {
    header('Location: forgot-password.php');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCSRFToken();

    $newPassword     = $_POST['password']         ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (empty($newPassword)) {
        $error = 'All fields are required.';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } elseif (strlen($newPassword) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif (!preg_match('/[A-Z]/', $newPassword)) {
        $error = 'Password must contain at least one uppercase letter.';
    } elseif (!preg_match('/[0-9]/', $newPassword)) {
        $error = 'Password must contain at least one number.';
    } else {
        $mysqli = getDBConnection();

        // Hash and update password, clear OTP fields
        $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
        $ok = mysqlExecute(
            $mysqli,
            "UPDATE users SET password = ?, reset_otp = NULL, otp_expiry = NULL WHERE email = ?",
            [$hashed, $email], 'ss'
        );

        if ($ok) {
            // Success! Clear session and show message
            unset($_SESSION['reset_email']);
            unset($_SESSION['otp_verified']);
            $success = '✅ Password reset successfully! You can now login with your new password.';
        } else {
            $error = 'Failed to update password. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password | TravelMate</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=5">
    <link rel="stylesheet" href="../assets/css/enhancements.css?v=1">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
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
            <h2><i class="fas fa-lock-open" style="color:var(--accent)"></i> Reset Password</h2>
            <p class="text-muted text-center mb-3">Enter your new password below</p>

            <?php if ($success): ?>
                <div class="toast toast-success" style="position:static;margin-bottom:1.5rem;width:100%;">
                    <i class="fas fa-check-circle"></i> <span><?= htmlspecialchars($success) ?></span>
                </div>
                <div class="text-center mt-3">
                    <a href="login.php" class="btn btn-accent btn-full">
                        <i class="fas fa-sign-in-alt"></i> Login Now
                    </a>
                </div>

            <?php elseif ($error): ?>
                <div class="toast toast-error" style="position:static;margin-bottom:1.5rem;width:100%;">
                    <i class="fas fa-exclamation-circle"></i> <span><?= htmlspecialchars($error) ?></span>
                </div>
                <a href="forgot-password.php" class="btn btn-accent btn-full">
                    <i class="fas fa-redo"></i> Request New OTP
                </a>

            <?php else: ?>
                <form method="POST" action="" id="resetForm">
                    <?= csrfField() ?>

                    <div class="form-group auth-input-margin">
                        <label>New Password *</label>
                        <input type="password" name="password" id="pwd" placeholder="Min 8 chars, 1 uppercase, 1 number" required autofocus>
                        <small class="text-muted">Min 8 characters, 1 uppercase, 1 number</small>
                    </div>

                    <div class="form-group auth-input-margin">
                        <label>Confirm Password *</label>
                        <input type="password" name="confirm_password" id="cpwd" placeholder="Repeat your new password" required>
                        <div id="matchMsg" style="font-size:0.82rem;margin-top:0.3rem;"></div>
                    </div>

                    <button type="submit" class="btn btn-accent btn-full mt-1">
                        <i class="fas fa-save"></i> Save New Password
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

        // Live confirm-password match indicator
        const pwd  = document.getElementById('pwd');
        const cpwd = document.getElementById('cpwd');
        const msg  = document.getElementById('matchMsg');
        if (cpwd) {
            cpwd.addEventListener('input', function () {
                if (!cpwd.value) { msg.textContent = ''; return; }
                if (pwd.value === cpwd.value) {
                    msg.innerHTML = '<span style="color:#2ecc71;"><i class="fas fa-check"></i> Passwords match</span>';
                } else {
                    msg.innerHTML = '<span style="color:#e74c3c;"><i class="fas fa-times"></i> Passwords do not match</span>';
                }
            });
        }
    </script>
</body>
</html>
