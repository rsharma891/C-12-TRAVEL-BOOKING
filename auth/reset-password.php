<?php
/**
 * auth/reset-password.php — Step 3: Set New Password
 *
 * - Only accessible after OTP verified (session flag: otp_verified = true)
 * - Hashes new password with password_hash()
 * - Clears reset_otp + otp_expiry from users table
 * - Destroys OTP session data
 * - Redirects to login with success flash
 */
require_once '../config/helpers.php';

if (isLoggedIn()) { header('Location: /travelmate1/frontend/index.php'); exit; }

// Must have completed OTP verification step
if (empty($_SESSION['otp_verified']) || empty($_SESSION['otp_user_id'])) {
    header('Location: forgot-password.php');
    exit;
}

$userId = (int) $_SESSION['otp_user_id'];
$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCSRFToken();

    $password = $_POST['password']         ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    // ── Validation ────────────────────────────────────────────
    if (empty($password) || empty($confirm)) {
        $error = 'Please fill in all fields.';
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

        // Verify user still exists
        $user = mysqliFetchOne($mysqli, 'SELECT user_id FROM users WHERE user_id = ?', [$userId], 'i');
        if (!$user) {
            $error = 'User not found. Please start the reset process again.';
        } else {
            // Hash and update password + clear OTP fields
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            mysqlExecute(
                $mysqli,
                'UPDATE users SET password = ?, reset_otp = NULL, otp_expiry = NULL WHERE user_id = ?',
                [$hashed, $userId], 'si'
            );

            // Destroy OTP session data
            unset(
                $_SESSION['otp_verified'],
                $_SESSION['otp_user_id'],
                $_SESSION['otp_email'],
                $_SESSION['otp_name']
            );

            // Flash and redirect
            $_SESSION['flash_success'] = '🎉 Password reset successfully! You can now log in with your new password.';
            header('Location: login.php');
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
    <title>Reset Password | TravelMate</title>
    <meta name="description" content="Set your new TravelMate password.">
    <link rel="stylesheet" href="../assets/css/style.css?v=5">
    <link rel="stylesheet" href="../assets/css/enhancements.css?v=1">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body.auth-page { font-family: 'Inter', sans-serif; }
        .eye-toggle {
            position: absolute; right: 14px; top: 50%; transform: translateY(-50%);
            background: none; border: none; color: rgba(255,255,255,.4);
            cursor: pointer; font-size: 1rem; padding: 0;
        }
        .pwd-wrap { position: relative; }
        .pwd-wrap input { padding-right: 40px; }
        .pwd-strength { height: 4px; border-radius: 2px; margin-top: .4rem;
                        background: rgba(255,255,255,.1); transition: background .3s; }
        .pwd-strength.weak   { background: #e74c3c; }
        .pwd-strength.medium { background: #f39c12; }
        .pwd-strength.strong { background: #2ecc71; }
        .pwd-hint { font-size: .75rem; color: rgba(255,255,255,.5); margin-top: .3rem; }
        .req-list { list-style: none; padding: 0; margin: .5rem 0 0; }
        .req-list li { font-size: .78rem; color: rgba(255,255,255,.4); display: flex; align-items: center; gap: .4rem; margin-bottom: .25rem; transition: color .25s; }
        .req-list li.ok { color: #2ecc71; }
        .req-list li i { width: 14px; }
    </style>
</head>
<body class="auth-page">

    <div class="mobile-header-bar">
        <a href="../frontend/index.php" class="logo">Travel<span>Mate</span></a>
    </div>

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

            <!-- Progress steps — all 3 complete -->
            <div style="display:flex;gap:.5rem;margin-bottom:1.5rem;">
                <div style="flex:1;height:4px;border-radius:2px;background:#2ecc71;"></div>
                <div style="flex:1;height:4px;border-radius:2px;background:#2ecc71;"></div>
                <div style="flex:1;height:4px;border-radius:2px;background:var(--accent);"></div>
            </div>

            <h2><i class="fas fa-lock-open" style="color:var(--accent)"></i> New Password</h2>
            <p class="text-muted text-center mb-3">Choose a strong new password</p>

            <?php if ($error): ?>
                <div class="toast toast-error" style="position:static;margin-bottom:1.5rem;width:100%;">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?= sanitize($error) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="" id="resetForm" novalidate>
                <?= csrfField() ?>

                <div class="form-group auth-input-margin">
                    <label for="pwd">
                        <i class="fas fa-lock" style="color:var(--accent);margin-right:6px;"></i>New Password *
                    </label>
                    <div class="pwd-wrap">
                        <input type="password" id="pwd" name="password"
                               placeholder="Min 8 chars · 1 uppercase · 1 number"
                               autocomplete="new-password" required
                               oninput="checkStrength()">
                        <button type="button" class="eye-toggle" onclick="toggleEye('pwd','eye1')" aria-label="Show password">
                            <i class="fas fa-eye" id="eye1"></i>
                        </button>
                    </div>
                    <div class="pwd-strength" id="strengthBar"></div>
                    <ul class="req-list" id="reqList">
                        <li id="req-len"><i class="fas fa-circle"></i> At least 8 characters</li>
                        <li id="req-upper"><i class="fas fa-circle"></i> One uppercase letter</li>
                        <li id="req-num"><i class="fas fa-circle"></i> One number</li>
                    </ul>
                </div>

                <div class="form-group auth-input-margin">
                    <label for="cpwd">
                        <i class="fas fa-lock" style="color:var(--accent);margin-right:6px;"></i>Confirm Password *
                    </label>
                    <div class="pwd-wrap">
                        <input type="password" id="cpwd" name="confirm_password"
                               placeholder="Repeat your new password"
                               autocomplete="new-password" required
                               oninput="checkMatch()">
                        <button type="button" class="eye-toggle" onclick="toggleEye('cpwd','eye2')" aria-label="Show password">
                            <i class="fas fa-eye" id="eye2"></i>
                        </button>
                    </div>
                    <div class="pwd-hint" id="matchHint"></div>
                </div>

                <button type="submit" class="btn btn-accent btn-full mt-1" id="saveBtn">
                    <i class="fas fa-save"></i> Save New Password
                </button>
            </form>

            <div class="auth-footer mt-3">
                <p><a href="login.php"><i class="fas fa-arrow-left"></i> Back to Login</a></p>
            </div>
        </div>
    </div>

    <script src="../assets/js/script.js"></script>
    <script>
        function toggleEye(inputId, iconId) {
            const inp  = document.getElementById(inputId);
            const icon = document.getElementById(iconId);
            if (inp.type === 'password') {
                inp.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                inp.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }

        function checkStrength() {
            const pwd = document.getElementById('pwd').value;
            const bar = document.getElementById('strengthBar');

            const okLen   = pwd.length >= 8;
            const okUpper = /[A-Z]/.test(pwd);
            const okNum   = /[0-9]/.test(pwd);
            const okSpec  = /[^A-Za-z0-9]/.test(pwd);

            // Update checklist
            document.getElementById('req-len').classList.toggle('ok', okLen);
            document.getElementById('req-upper').classList.toggle('ok', okUpper);
            document.getElementById('req-num').classList.toggle('ok', okNum);
            document.querySelectorAll('#req-len.ok i, #req-upper.ok i, #req-num.ok i').forEach(function(el) {
                el.className = 'fas fa-check-circle';
            });

            let score = [okLen, okUpper, okNum, okSpec].filter(Boolean).length;
            bar.className = 'pwd-strength';
            if (!pwd) return;
            if (score <= 1) bar.classList.add('weak');
            else if (score <= 2) bar.classList.add('medium');
            else bar.classList.add('strong');

            checkMatch();
        }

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

        document.getElementById('resetForm').addEventListener('submit', function() {
            const btn = document.getElementById('saveBtn');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Saving…';
        });
    </script>
</body>
</html>
