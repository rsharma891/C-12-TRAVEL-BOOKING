<?php
/**
 * auth/login.php — User Login
 * Checks is_active=1 before allowing login.
 */
require_once '../config/helpers.php';

if (isLoggedIn()) {
    header('Location: ' . ($_SESSION['role'] === 'admin'
        ? '/travelmate1/admin/admin-dashboard.php'
        : '/travelmate1/frontend/index.php'));
    exit;
}

$error   = '';
$success = '';
$email   = '';

// Flash messages from redirects
if (isset($_GET['activated']))  $success = '✅ Account activated! You can now log in.';
if (isset($_GET['expired']))    $error   = 'Your session expired. Please log in again.';
if (isset($_GET['error']) && $_GET['error'] === 'blocked') $error = 'Your account has been blocked. Contact support.';
if (isset($_SESSION['flash_success'])) {
    $success = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCSRFToken();

    $email    = trim($_POST['email']    ?? '');
    $password =      $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please fill in all fields.';
    } elseif (!isValidEmail($email)) {
        $error = 'Please enter a valid email address.';
    } else {
        $mysqli = getDBConnection();
        $user   = mysqliFetchOne(
            $mysqli,
            'SELECT user_id, name, email, password, role, is_active FROM users WHERE email = ?',
            [$email], 's'
        );

        if (!$user || !password_verify($password, $user['password'])) {
            $error = 'Invalid email or password.';
        } elseif (isset($user['is_active']) && (int)$user['is_active'] === 0) {
            $error = '⚠️ Your account is not yet activated. Please check your email for the activation link.';
        } else {
            // ── Successful login ──────────────────────────────────
            session_regenerate_id(true);
            $_SESSION['user_id']   = $user['user_id'];
            $_SESSION['username']  = $user['name'];
            $_SESSION['role']      = $user['role'];
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            if ($user['role'] === 'admin') {
                header('Location: /travelmate1/admin/admin-dashboard.php');
            } else {
                header('Location: /travelmate1/frontend/index.php');
            }
            exit;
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
    <meta name="description" content="Login to your TravelMate account and manage your bookings.">
    <link rel="stylesheet" href="../assets/css/style.css?v=5">
    <link rel="stylesheet" href="../assets/css/enhancements.css?v=1">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body.auth-page { font-family: 'Inter', sans-serif; }
        .eye-toggle {
            position: absolute; right: 14px; top: 50%; transform: translateY(-50%);
            background: none; border: none; color: rgba(255,255,255,.45);
            cursor: pointer; font-size: 1rem; padding: 0;
        }
        .pwd-wrap { position: relative; }
        .pwd-wrap input { padding-right: 40px; }
        .divider { display: flex; align-items: center; gap: .75rem; margin: 1rem 0; }
        .divider hr { flex: 1; border: none; border-top: 1px solid rgba(255,255,255,.1); }
        .divider span { color: rgba(255,255,255,.4); font-size: .78rem; white-space: nowrap; }
    </style>
</head>
<body class="auth-page">

    <div class="mobile-header-bar">
        <a href="../frontend/index.php" class="logo">Travel<span>Mate</span></a>
        <button class="menu-toggle" id="menuToggle" onclick="toggleMobileMenu()" aria-label="Open menu">
            <span></span><span></span><span></span>
        </button>
    </div>
    <div id="menuOverlay" class="menu-overlay" onclick="toggleMobileMenu()"></div>

    <header id="mainNav">
        <a href="../frontend/index.php" class="logo">Travel<span>Mate</span></a>
        <nav>
            <ul class="nav-links">
                <li><a href="../frontend/index.php"><i class="fas fa-home"></i> Home</a></li>
                <li><a href="../frontend/trains.php"><i class="fas fa-train"></i> Trains</a></li>
                <li><a href="../frontend/flights.php"><i class="fas fa-plane"></i> Flights</a></li>
                <li><a href="../frontend/hotels.php"><i class="fas fa-hotel"></i> Hotels</a></li>
            </ul>
        </nav>
        <div class="auth-btns">
            <a href="register.php" class="btn btn-accent">Register</a>
        </div>
    </header>

    <div class="auth-container">
        <div class="auth-box">
            <div class="text-center mb-2">
                <a href="../frontend/index.php" class="logo" style="font-size:1.8rem;font-weight:800;color:#fff;">
                    Travel<span style="color:var(--accent)">Mate</span>
                </a>
            </div>
            <h2>Welcome Back</h2>
            <p class="text-muted text-center mb-3">Login to your TravelMate account</p>

            <?php if ($error): ?>
                <div class="toast toast-error" style="position:static;margin-bottom:1.5rem;width:100%;">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?= sanitize($error) ?></span>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="toast toast-success" style="position:static;margin-bottom:1.5rem;width:100%;">
                    <i class="fas fa-check-circle"></i>
                    <span><?= sanitize($success) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="" id="loginForm" novalidate>
                <?= csrfField() ?>

                <div class="form-group auth-input-margin">
                    <label for="email"><i class="fas fa-envelope" style="color:var(--accent);margin-right:6px;"></i>Email Address</label>
                    <input type="email" id="email" name="email"
                           placeholder="name@example.com"
                           value="<?= sanitize($email) ?>"
                           autocomplete="email" required>
                </div>

                <div class="form-group auth-input-margin">
                    <label for="password" style="display:flex;justify-content:space-between;align-items:center;">
                        <span><i class="fas fa-lock" style="color:var(--accent);margin-right:6px;"></i>Password</span>
                        <a href="forgot-password.php" style="font-size:.82rem;color:var(--accent);text-decoration:none;">Forgot password?</a>
                    </label>
                    <div class="pwd-wrap">
                        <input type="password" id="password" name="password"
                               placeholder="••••••••"
                               autocomplete="current-password" required>
                        <button type="button" class="eye-toggle" onclick="toggleEye()" aria-label="Show password">
                            <i class="fas fa-eye" id="eyeIcon"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-accent btn-full mt-1" id="loginBtn">
                    <i class="fas fa-sign-in-alt"></i> Login
                </button>
            </form>

            <div class="divider"><hr><span>or</span><hr></div>

            <div class="auth-footer">
                <p>Don't have an account? <a href="register.php">Create one free</a></p>
                <a href="../frontend/index.php" class="mt-2" style="display:block;opacity:.65;margin-top:.75rem;">
                    <i class="fas fa-arrow-left"></i> Back to Home
                </a>
            </div>
        </div>
    </div>

    <script src="../assets/js/script.js"></script>
    <script>
        function toggleMobileMenu() {
            document.getElementById('mainNav').classList.toggle('active');
            document.getElementById('menuOverlay').classList.toggle('active');
            document.body.classList.toggle('menu-open');
        }
        function toggleEye() {
            const inp  = document.getElementById('password');
            const icon = document.getElementById('eyeIcon');
            if (inp.type === 'password') {
                inp.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                inp.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }
        /* Button loading state */
        document.getElementById('loginForm').addEventListener('submit', function() {
            const btn = document.getElementById('loginBtn');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Logging in…';
        });
    </script>
</body>
</html>
