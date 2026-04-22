<?php
/**
 * auth/register.php — User Registration
 * Feature 1: Stores user with is_active=0, generates activation_token,
 *             sends activation email (shows link on-screen in local dev).
 */
require_once '../config/helpers.php';
require_once '../includes/mail.php';

// Already logged in → go home
if (isLoggedIn()) {
    header('Location: /travelmate1/frontend/index.php');
    exit;
}

$error    = '';
$success  = '';
$showLink = '';   // shown on-screen when email fails (local dev)
$old      = ['name' => '', 'email' => '', 'phone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCSRFToken();

    $name     = trim($_POST['name']             ?? '');
    $email    = trim($_POST['email']            ?? '');
    $phone    = trim($_POST['phone']            ?? '');
    $password = $_POST['password']              ?? '';
    $confirm  = $_POST['confirm_password']      ?? '';
    $old      = ['name' => $name, 'email' => $email, 'phone' => $phone];

    // ── Validation ────────────────────────────────────────────
    if (empty($name) || empty($email) || empty($password)) {
        $error = 'Please fill in all required fields.';
    } elseif (strlen($name) < 2 || strlen($name) > 100) {
        $error = 'Name must be between 2 and 100 characters.';
    } elseif (!isValidEmail($email)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif (!preg_match('/[A-Z]/', $password)) {
        $error = 'Password must contain at least one uppercase letter.';
    } elseif (!preg_match('/[0-9]/', $password)) {
        $error = 'Password must contain at least one number.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $mysqli = getDBConnection();

        // Duplicate email check
        $exists = mysqliFetchOne($mysqli, 'SELECT user_id FROM users WHERE email = ?', [$email], 's');
        if ($exists) {
            $error = 'An account with this email already exists.';
        } else {
            // Hash + token
            $hashed          = password_hash($password, PASSWORD_DEFAULT);
            $activationToken = bin2hex(random_bytes(32));

            $ok = mysqlExecute(
                $mysqli,
                "INSERT INTO users (name, email, password, phone, role, activation_token, is_active)
                 VALUES (?, ?, ?, ?, 'user', ?, 0)",
                [$name, $email, $hashed, $phone, $activationToken],
                'sssss'
            );

            if (!$ok) {
                $error = 'Registration failed. Please try again.';
            } else {
                // Build activation link
                $proto          = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                $host           = $_SERVER['HTTP_HOST'];
                $activationLink = "$proto://$host/travelmate1/auth/activate.php?token=" . urlencode($activationToken);

                // Attempt to send email
                $emailSent = sendActivationEmail($email, $name, $activationLink);

                if ($emailSent) {
                    $success = "✅ Registration successful! Check <strong>" . sanitize($email) . "</strong> for your activation link.";
                } else {
                    // PHPMailer failed (common on localhost) -> Show link on screen (Debug Mode)
                    $showLink = $activationLink;
                    $success  = "✅ Registered! Email delivery failed (Host: " . MAIL_HOST . "). <strong>Debug Mode:</strong> Use the activation link below:";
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
    <title>Create Account | TravelMate</title>
    <meta name="description" content="Join TravelMate and start booking your dream travels.">
    <meta name="csrf-token" content="<?= getCSRFToken() ?>">
    <link rel="stylesheet" href="../assets/css/style.css?v=5">
    <link rel="stylesheet" href="../assets/css/enhancements.css?v=1">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body.auth-page { font-family: 'Inter', sans-serif; }

        /* ── Activation Box ── */
        .act-box {
            background: rgba(46,204,113,0.08);
            border: 1px solid rgba(46,204,113,0.35);
            border-radius: 12px;
            padding: 1rem 1.2rem;
            margin-top: 1rem;
            word-break: break-all;
            animation: fadeIn .4s ease;
        }
        .act-box a   { color: #2ecc71; font-weight: 600; font-size: .9rem; }
        .act-box p   { margin: 0 0 .5rem; color: rgba(255,255,255,.75); font-size: .82rem; }

        /* ── Password strength indicator ── */
        .pwd-strength { height: 4px; border-radius: 2px; margin-top: .4rem;
                        background: rgba(255,255,255,.1); transition: background .3s; }
        .pwd-strength.weak   { background: #e74c3c; }
        .pwd-strength.medium { background: #f39c12; }
        .pwd-strength.strong { background: #2ecc71; }
        .pwd-hint { font-size: .75rem; color: rgba(255,255,255,.5); margin-top: .25rem; }

        /* ── Step indicator ── */
        .step-row { display: flex; gap: .5rem; margin-bottom: 1.5rem; }
        .step {
            flex: 1; height: 4px; border-radius: 2px;
            background: rgba(255,255,255,.12);
            transition: background .35s;
        }
        .step.active { background: var(--accent, #e94560); }

        @keyframes fadeIn { from { opacity:0; transform:translateY(6px); } to { opacity:1; transform:none; } }
    </style>
</head>
<body class="auth-page">

    <!-- Mobile header -->
    <div class="mobile-header-bar">
        <a href="../frontend/index.php" class="logo">Travel<span>Mate</span></a>
        <button class="menu-toggle" id="menuToggle" onclick="toggleMobileMenu()" aria-label="Open menu">
            <span></span><span></span><span></span>
        </button>
    </div>
    <div id="menuOverlay" class="menu-overlay" onclick="toggleMobileMenu()"></div>

    <!-- Desktop nav -->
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
            <a href="login.php" class="btn btn-outline">Login</a>
        </div>
    </header>

    <div class="auth-container">
        <div class="auth-box">
            <div class="text-center mb-2">
                <a href="../frontend/index.php" class="logo" style="font-size:1.8rem;font-weight:800;color:#fff;">
                    Travel<span style="color:var(--accent)">Mate</span>
                </a>
            </div>

            <!-- Step indicator: 3 steps -->
            <div class="step-row">
                <div class="step active" id="s1"></div>
                <div class="step" id="s2"></div>
                <div class="step" id="s3"></div>
            </div>

            <h2>Create Account</h2>
            <p class="text-muted text-center mb-3">Join TravelMate and start your journey</p>

            <?php if ($error): ?>
                <div class="toast toast-error" style="position:static;margin-bottom:1.5rem;width:100%;">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?= sanitize($error) ?></span>
                </div>
            <?php endif; ?>

            <?php if ($success && !$showLink): ?>
                <div class="toast toast-success" style="position:static;margin-bottom:1.5rem;width:100%;">
                    <i class="fas fa-check-circle"></i>
                    <span><?= $success ?></span>
                </div>
                <div class="text-center mt-3">
                    <a href="login.php" class="btn btn-accent btn-full">
                        <i class="fas fa-sign-in-alt"></i> Go to Login
                    </a>
                </div>

            <?php elseif ($showLink): ?>
                <div class="toast toast-success" style="position:static;margin-bottom:1rem;width:100%;">
                    <i class="fas fa-check-circle"></i>
                    <span><?= $success ?></span>
                </div>
                <div class="act-box">
                    <p><i class="fas fa-link"></i> <strong>Click to activate your account:</strong></p>
                    <a href="<?= htmlspecialchars($showLink) ?>"><?= htmlspecialchars($showLink) ?></a>
                </div>
                <a href="<?= htmlspecialchars($showLink) ?>" class="btn btn-accent btn-full mt-3">
                    <i class="fas fa-check-circle"></i> Activate My Account Now
                </a>

            <?php else: ?>
                <form method="POST" action="" id="regForm" novalidate>
                    <?= csrfField() ?>

                    <div class="form-group auth-input-margin">
                        <label for="name"><i class="fas fa-user" style="color:var(--accent);margin-right:6px;"></i>Full Name *</label>
                        <input type="text" id="name" name="name"
                               placeholder="John Doe"
                               value="<?= sanitize($old['name']) ?>"
                               autocomplete="name" required>
                    </div>

                    <div class="form-group auth-input-margin">
                        <label for="email"><i class="fas fa-envelope" style="color:var(--accent);margin-right:6px;"></i>Email Address *</label>
                        <input type="email" id="email" name="email"
                               placeholder="john@example.com"
                               value="<?= sanitize($old['email']) ?>"
                               autocomplete="email" required>
                    </div>

                    <div class="form-group auth-input-margin">
                        <label for="phone"><i class="fas fa-phone" style="color:var(--accent);margin-right:6px;"></i>Phone Number</label>
                        <input type="tel" id="phone" name="phone"
                               placeholder="+91 9876543210"
                               value="<?= sanitize($old['phone']) ?>"
                               autocomplete="tel">
                    </div>

                    <div class="form-group auth-input-margin">
                        <label for="pwd"><i class="fas fa-lock" style="color:var(--accent);margin-right:6px;"></i>Password *</label>
                        <input type="password" id="pwd" name="password"
                               placeholder="Min 8 chars · 1 uppercase · 1 number"
                               autocomplete="new-password" required
                               oninput="checkPwdStrength()">
                        <div class="pwd-strength" id="pwdBar"></div>
                        <div class="pwd-hint" id="pwdHint">At least 8 characters, 1 uppercase, 1 number</div>
                    </div>

                    <div class="form-group auth-input-margin">
                        <label for="cpwd"><i class="fas fa-lock" style="color:var(--accent);margin-right:6px;"></i>Confirm Password *</label>
                        <input type="password" id="cpwd" name="confirm_password"
                               placeholder="Repeat your password"
                               autocomplete="new-password" required
                               oninput="checkMatch()">
                        <div class="pwd-hint" id="matchHint"></div>
                    </div>

                    <button type="submit" class="btn btn-accent btn-full mt-1" id="submitBtn">
                        <i class="fas fa-user-plus"></i> Create Account
                    </button>
                </form>

                <div class="auth-footer mt-3">
                    <p>Already have an account? <a href="login.php">Login here</a></p>
                    <a href="../frontend/index.php" class="mt-2" style="display:block;opacity:.65;">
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

        /* Step indicator — advance as fields are filled */
        const stepFields = [
            ['name','email'],
            ['phone','pwd'],
            ['cpwd']
        ];
        document.addEventListener('input', updateSteps);
        function updateSteps() {
            stepFields.forEach(function(group, idx) {
                const filled = group.every(function(id) {
                    const el = document.getElementById(id);
                    return el && el.value.trim().length > 0;
                });
                document.getElementById('s' + (idx + 1)).classList.toggle('active', filled);
            });
        }

        /* Password strength */
        function checkPwdStrength() {
            const pwd  = document.getElementById('pwd').value;
            const bar  = document.getElementById('pwdBar');
            const hint = document.getElementById('pwdHint');
            let score  = 0;
            if (pwd.length >= 8) score++;
            if (/[A-Z]/.test(pwd)) score++;
            if (/[0-9]/.test(pwd)) score++;
            if (/[^A-Za-z0-9]/.test(pwd)) score++;
            bar.className = 'pwd-strength';
            if (!pwd) { hint.textContent = 'At least 8 characters, 1 uppercase, 1 number'; return; }
            if (score <= 1) { bar.classList.add('weak');   hint.textContent = '🔴 Weak password'; }
            else if (score === 2) { bar.classList.add('medium'); hint.textContent = '🟡 Medium strength'; }
            else { bar.classList.add('strong'); hint.textContent = '🟢 Strong password'; }
        }

        /* Confirm match */
        function checkMatch() {
            const p = document.getElementById('pwd').value;
            const c = document.getElementById('cpwd').value;
            const h = document.getElementById('matchHint');
            if (!c) { h.textContent = ''; return; }
            if (p === c) {
                h.innerHTML = '<span style="color:#2ecc71"><i class="fas fa-check"></i> Passwords match</span>';
            } else {
                h.innerHTML = '<span style="color:#e74c3c"><i class="fas fa-times"></i> Passwords do not match</span>';
            }
        }
    </script>
</body>
</html>
