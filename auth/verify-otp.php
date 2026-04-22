<?php
/**
 * auth/verify-otp.php — Step 2: OTP Verification
 *
 * - User enters 6-digit OTP received by email
 * - Verifies: OTP matches + otp_expiry > NOW()
 * - On success: stores verified flag in session → redirect to reset-password.php
 * - Provides "Resend OTP" option
 */
require_once '../config/helpers.php';
require_once '../includes/mail.php';

if (isLoggedIn()) { header('Location: /travelmate1/frontend/index.php'); exit; }

// Must have started the forgot-password flow
if (empty($_SESSION['otp_email'])) {
    header('Location: forgot-password.php');
    exit;
}

$email   = $_SESSION['otp_email'];
$name    = $_SESSION['otp_name'] ?? 'User';
$error   = '';
$success = '';

// ── Resend OTP ─────────────────────────────────────────────────────────────
if (isset($_GET['resend'])) {
    require_once '../config/helpers.php';
    $mysqli = getDBConnection();
    $user   = mysqliFetchOne($mysqli, 'SELECT user_id, name FROM users WHERE email = ?', [$email], 's');
    if ($user) {
        $otp    = str_pad((string)random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
        $expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));
        mysqlExecute($mysqli, 'UPDATE users SET reset_otp = ?, otp_expiry = ? WHERE user_id = ?',
                     [$otp, $expiry, $user['user_id']], 'ssi');

        $emailSent = sendOTPEmail($email, $user['name'], $otp);
        if ($emailSent) {
            $success = '✅ A new OTP has been sent to your email.';
        } else {
            // Dev fallback
            $_SESSION['dev_otp'] = $otp;
            $success = '✅ New OTP generated! (Dev mode — check session or page).';
        }
    }
}

// ── Verify OTP POST ─────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCSRFToken();

    // Collect 6 individual digit inputs (or single field fallback)
    if (isset($_POST['otp'])) {
        $otp = trim($_POST['otp']);
    } else {
        $otp = trim(
            ($_POST['d1'] ?? '') .
            ($_POST['d2'] ?? '') .
            ($_POST['d3'] ?? '') .
            ($_POST['d4'] ?? '') .
            ($_POST['d5'] ?? '') .
            ($_POST['d6'] ?? '')
        );
    }

    if (!preg_match('/^\d{6}$/', $otp)) {
        $error = 'Please enter a valid 6-digit OTP.';
    } else {
        $mysqli = getDBConnection();
        $user   = mysqliFetchOne(
            $mysqli,
            "SELECT user_id FROM users
             WHERE email = ? AND reset_otp = ? AND otp_expiry > NOW()",
            [$email, $otp], 'ss'
        );

        if (!$user) {
            $error = 'Invalid or expired OTP. Please try again or request a new one.';
        } else {
            // Mark OTP as verified — store flag in session, clear OTP
            $_SESSION['otp_verified']    = true;
            $_SESSION['otp_user_id']     = $user['user_id'];
            // We do NOT clear reset_otp here — reset-password.php will clear it after password update
            header('Location: reset-password.php');
            exit;
        }
    }
}

// Dev OTP (set by resend if email failed)
$devOTP = $_SESSION['dev_otp'] ?? null;
unset($_SESSION['dev_otp']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify OTP | TravelMate</title>
    <meta name="description" content="Enter the OTP sent to your email to reset your password.">
    <link rel="stylesheet" href="../assets/css/style.css?v=5">
    <link rel="stylesheet" href="../assets/css/enhancements.css?v=1">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body.auth-page { font-family: 'Inter', sans-serif; }

        /* ── OTP digit boxes ── */
        .otp-inputs {
            display: flex;
            gap: .75rem;
            justify-content: center;
            margin: 1.5rem 0;
        }
        .otp-inputs input {
            width: 52px; height: 60px;
            text-align: center;
            font-size: 1.6rem;
            font-weight: 800;
            font-family: 'Courier New', monospace;
            border: 2px solid rgba(255,255,255,.18);
            border-radius: 12px;
            background: rgba(255,255,255,.06);
            color: #fff;
            outline: none;
            caret-color: var(--accent);
            transition: border-color .25s, background .25s;
        }
        .otp-inputs input:focus {
            border-color: var(--accent);
            background: rgba(233,69,96,.1);
        }
        .otp-inputs input.filled {
            border-color: #2ecc71;
            background: rgba(46,204,113,.08);
        }

        /* ── Countdown timer ── */
        .timer-row { text-align:center; color:rgba(255,255,255,.5); font-size:.85rem; margin-top:.5rem; }
        .timer-num { color: var(--accent); font-weight: 700; font-family: monospace; }

        /* ── Dev OTP box ── */
        .dev-otp-box {
            background: rgba(52,152,219,.08);
            border: 1px dashed rgba(52,152,219,.4);
            border-radius: 12px;
            padding: 1rem;
            text-align: center;
            margin-top: .75rem;
        }
        .dev-otp-box span { font-size:2rem; font-weight:900; letter-spacing:8px; color:#3498db; font-family:monospace; }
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

            <!-- Progress steps -->
            <div style="display:flex;gap:.5rem;margin-bottom:1.5rem;">
                <div style="flex:1;height:4px;border-radius:2px;background:#2ecc71;"></div>
                <div style="flex:1;height:4px;border-radius:2px;background:var(--accent);"></div>
                <div style="flex:1;height:4px;border-radius:2px;background:rgba(255,255,255,.12);"></div>
            </div>

            <h2><i class="fas fa-shield-alt" style="color:var(--accent)"></i> Enter OTP</h2>
            <p class="text-muted text-center mb-1">
                We sent a 6-digit code to<br>
                <strong style="color:#fff;"><?= sanitize($email) ?></strong>
            </p>

            <?php if ($error): ?>
                <div class="toast toast-error" style="position:static;margin:1rem 0;width:100%;">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?= sanitize($error) ?></span>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="toast toast-success" style="position:static;margin:1rem 0;width:100%;">
                    <i class="fas fa-check-circle"></i>
                    <span><?= sanitize($success) ?></span>
                </div>
            <?php endif; ?>

            <?php if ($devOTP): ?>
                <div class="dev-otp-box">
                    <p style="color:rgba(255,255,255,.5);font-size:.75rem;margin:0 0 .4rem;text-transform:uppercase;letter-spacing:1.5px;">
                        <i class="fas fa-bug"></i> Dev OTP
                    </p>
                    <span><?= htmlspecialchars($devOTP) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="" id="otpForm" novalidate>
                <?= csrfField() ?>

                <!-- 6 individual digit boxes -->
                <div class="otp-inputs" id="otpBoxes">
                    <input type="text" maxlength="1" pattern="[0-9]" inputmode="numeric"
                           id="d1" name="d1" class="otp-digit" autocomplete="one-time-code" aria-label="Digit 1">
                    <input type="text" maxlength="1" pattern="[0-9]" inputmode="numeric"
                           id="d2" name="d2" class="otp-digit" aria-label="Digit 2">
                    <input type="text" maxlength="1" pattern="[0-9]" inputmode="numeric"
                           id="d3" name="d3" class="otp-digit" aria-label="Digit 3">
                    <input type="text" maxlength="1" pattern="[0-9]" inputmode="numeric"
                           id="d4" name="d4" class="otp-digit" aria-label="Digit 4">
                    <input type="text" maxlength="1" pattern="[0-9]" inputmode="numeric"
                           id="d5" name="d5" class="otp-digit" aria-label="Digit 5">
                    <input type="text" maxlength="1" pattern="[0-9]" inputmode="numeric"
                           id="d6" name="d6" class="otp-digit" aria-label="Digit 6">
                </div>

                <!-- Countdown -->
                <div class="timer-row">
                    Code expires in: <span class="timer-num" id="countdown">10:00</span>
                </div>

                <button type="submit" class="btn btn-accent btn-full mt-3" id="verifyBtn" disabled>
                    <i class="fas fa-check-circle"></i> Verify OTP
                </button>
            </form>

            <div class="auth-footer mt-3" style="text-align:center;">
                <p style="font-size:.87rem;color:rgba(255,255,255,.5);">
                    Didn't receive it?
                    <a href="?resend=1" style="color:var(--accent);font-weight:600;">Resend OTP</a>
                </p>
                <p><a href="forgot-password.php"><i class="fas fa-arrow-left"></i> Change email</a></p>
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

        // ── OTP digit navigation ────────────────────────────────────────
        const digits  = Array.from(document.querySelectorAll('.otp-digit'));
        const verifyBtn = document.getElementById('verifyBtn');

        digits.forEach(function(input, idx) {
            input.addEventListener('input', function(e) {
                // Allow only digits
                this.value = this.value.replace(/\D/g, '').slice(-1);
                this.classList.toggle('filled', this.value !== '');
                // Auto-advance
                if (this.value && idx < digits.length - 1) digits[idx + 1].focus();
                checkComplete();
            });

            input.addEventListener('keydown', function(e) {
                if (e.key === 'Backspace' && !this.value && idx > 0) {
                    digits[idx - 1].value = '';
                    digits[idx - 1].classList.remove('filled');
                    digits[idx - 1].focus();
                }
                checkComplete();
            });

            // Paste support
            input.addEventListener('paste', function(e) {
                e.preventDefault();
                const pasted = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g,'');
                pasted.split('').slice(0, 6).forEach(function(ch, i) {
                    if (digits[i]) {
                        digits[i].value = ch;
                        digits[i].classList.add('filled');
                    }
                });
                const nextEmpty = digits.find(function(d) { return !d.value; });
                if (nextEmpty) nextEmpty.focus(); else digits[5].focus();
                checkComplete();
            });
        });

        function checkComplete() {
            const allFilled = digits.every(function(d) { return d.value !== ''; });
            verifyBtn.disabled = !allFilled;
        }

        // ── Countdown timer (10 min) ────────────────────────────────────
        let remaining = 10 * 60;
        const countdownEl = document.getElementById('countdown');
        const timer = setInterval(function() {
            remaining--;
            if (remaining <= 0) {
                clearInterval(timer);
                countdownEl.textContent = '00:00';
                countdownEl.style.color = '#e74c3c';
                return;
            }
            const m = Math.floor(remaining / 60).toString().padStart(2, '0');
            const s = (remaining % 60).toString().padStart(2, '0');
            countdownEl.textContent = m + ':' + s;
            if (remaining <= 60) countdownEl.style.color = '#e74c3c';
        }, 1000);

        // ── Loading state on submit ─────────────────────────────────────
        document.getElementById('otpForm').addEventListener('submit', function() {
            verifyBtn.disabled = true;
            verifyBtn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Verifying…';
        });

        // Auto-focus first box
        digits[0].focus();
    </script>
</body>
</html>
