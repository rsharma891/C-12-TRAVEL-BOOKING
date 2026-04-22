<?php
/**
 * Registration Page — TravelMate
 * Hashes password, generates activation token, shows link on screen (local dev)
 */
require_once '../config/helpers.php';
require_once '../config/email-templates.php';
require_once '../config/send_link.php';

if (isLoggedIn()) {
    header('Location: /travelmate1/frontend/index.php');
    exit;
}

$error        = '';
$success      = '';
$showLink     = '';   // activation link shown on screen when email fails
$oldInput     = ['name' => '', 'email' => '', 'phone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCSRFToken();

    $name            = trim($_POST['name']             ?? '');
    $email           = trim($_POST['email']            ?? '');
    $phone           = trim($_POST['phone']            ?? '');
    $password        = $_POST['password']              ?? '';
    $confirmPassword = $_POST['confirm_password']      ?? '';

    $oldInput = ['name' => $name, 'email' => $email, 'phone' => $phone];

    // ── Validation ────────────────────────────────────────────────────────────
    if (empty($name) || empty($email) || empty($password)) {
        $error = 'Please fill in all required fields.';
    } elseif (strlen($name) < 2 || strlen($name) > 100) {
        $error = 'Name must be between 2 and 100 characters.';
    } elseif (!isValidEmail($email)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } elseif (!preg_match('/[A-Z]/', $password)) {
        $error = 'Password must contain at least one uppercase letter.';
    } elseif (!preg_match('/[0-9]/', $password)) {
        $error = 'Password must contain at least one number.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } else {
        $mysqli = getDBConnection();

        // Unique email check
        $existing = mysqliFetchOne($mysqli, "SELECT user_id FROM users WHERE email = ?", [$email], 's');
        if ($existing) {
            $error = 'An account with this email already exists.';
        } else {
            // ── Hash password & generate token ───────────────────────────────
            $hashedPassword  = password_hash($password, PASSWORD_DEFAULT);
            $activationToken = bin2hex(random_bytes(32));

            $inserted = mysqlExecute(
                $mysqli,
                "INSERT INTO users (name, email, password, phone, role, activation_token, is_active) VALUES (?, ?, ?, ?, 'user', ?, 0)",
                [$name, $email, $hashedPassword, $phone, $activationToken],
                'sssss'
            );

            if (!$inserted) {
                $error = 'Registration failed. Please try again.';
            } else {
                // Build activation link
                $protocol       = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                $host           = $_SERVER['HTTP_HOST'];
                $activationLink = "$protocol://$host/travelmate1/frontend/activate.php?token=" . urlencode($activationToken);

                // Try to send activation email with the real link
                $emailSent = sendActivationEmail($name, $email, $activationLink);

                if ($emailSent) {
                    $success = "✅ Registration successful! An activation email has been sent to <strong>" . sanitize($email) . "</strong>. Please check your inbox.";
                } else {
                    // Local Dev: Show link on screen (Debug Mode)
                    $showLink = $activationLink;
                    $success  = "✅ Account created! Email delivery failed (local dev). <strong>Activation Link:</strong>";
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
    <title>Register | TravelMate</title>
    <meta name="csrf-token" content="<?= getCSRFToken() ?>">
    <link rel="stylesheet" href="../assets/css/style.css?v=5">
    <link rel="stylesheet" href="../assets/css/enhancements.css?v=1">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        .activation-box {
            background: rgba(46,204,113,0.1);
            border: 1px solid #2ecc71;
            border-radius: 10px;
            padding: 1rem 1.2rem;
            margin-top: 1rem;
            word-break: break-all;
        }
        .activation-box a {
            color: #2ecc71;
            font-weight: 600;
        }
        .activation-box p { margin: 0 0 0.5rem; color: rgba(255,255,255,0.8); font-size: 0.88rem; }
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
            <a href="index.php" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Back to Home</a>
        </div>
    </header>

    <div class="auth-container">
        <div class="auth-box">
            <div class="text-center mb-2">
                <a href="index.php" class="logo" style="font-size: 1.8rem; font-weight: 800; color: #fff;">Travel<span style="color:var(--accent)">Mate</span></a>
            </div>
            <h2>Create Account</h2>
            <p class="text-muted text-center mb-3">Join TravelMate and start your journey</p>

            <?php if ($error): ?>
                <div class="toast toast-error" style="position: static; margin-bottom: 1.5rem; width: 100%;">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?= sanitize($error) ?></span>
                </div>
            <?php endif; ?>

            <?php if ($success && !$showLink): ?>
                <div class="toast toast-success" style="position: static; margin-bottom: 1.5rem; width: 100%;">
                    <i class="fas fa-check-circle"></i>
                    <span><?= $success ?></span>
                </div>
                <div class="text-center mt-3">
                    <a href="login.php" class="btn btn-accent btn-full"><i class="fas fa-sign-in-alt"></i> Go to Login</a>
                </div>
            <?php elseif ($showLink): ?>
                <div class="toast toast-success" style="position: static; margin-bottom: 1rem; width: 100%;">
                    <i class="fas fa-check-circle"></i>
                    <span><?= $success ?></span>
                </div>
                <div class="activation-box">
                    <p><i class="fas fa-link"></i> <strong>Your Activation Link (click to activate):</strong></p>
                    <a href="<?= htmlspecialchars($showLink) ?>"><?= htmlspecialchars($showLink) ?></a>
                </div>
                <div class="text-center mt-3">
                    <a href="<?= htmlspecialchars($showLink) ?>" class="btn btn-accent btn-full mt-2">
                        <i class="fas fa-check-circle"></i> Activate My Account Now
                    </a>
                </div>
            <?php else: ?>
                <form method="POST" action="">
                    <?= csrfField() ?>

                    <div class="form-group auth-input-margin">
                        <label>Full Name *</label>
                        <input type="text" name="name" placeholder="John Doe"
                               value="<?= sanitize($oldInput['name']) ?>" required>
                    </div>

                    <div class="form-group auth-input-margin">
                        <label>Email Address *</label>
                        <input type="email" name="email" placeholder="john@example.com"
                               value="<?= sanitize($oldInput['email']) ?>" required>
                    </div>

                    <div class="form-group auth-input-margin">
                        <label>Phone Number</label>
                        <input type="tel" name="phone" placeholder="+91 9876543210"
                               value="<?= sanitize($oldInput['phone']) ?>">
                    </div>

                    <div class="form-group auth-input-margin">
                        <label>Password *</label>
                        <input type="password" name="password" id="pwd" placeholder="Min 8 chars, 1 uppercase, 1 number" required>
                        <small class="text-muted">Min 8 characters, 1 uppercase letter, 1 number</small>
                    </div>

                    <div class="form-group auth-input-margin">
                        <label>Confirm Password *</label>
                        <input type="password" name="confirm_password" placeholder="Repeat your password" required>
                    </div>

                    <button type="submit" class="btn btn-accent btn-full mt-1">
                        <i class="fas fa-user-plus"></i> Create Account
                    </button>
                </form>

                <div class="auth-footer mt-3">
                    <p>Already have an account? <a href="login.php">Login here</a></p>
                    <a href="index.php" class="mt-2" style="display:block; opacity:0.7;">
                        <i class="fas fa-arrow-left"></i> Back to Home
                    </a>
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
