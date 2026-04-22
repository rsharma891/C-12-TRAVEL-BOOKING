<?php
/**
 * auth/forgot-password.php — Complete Password Reset Flow
 * 
 * Single-page flow:
 * 1. Enter email → Generate + Send OTP
 * 2. Enter OTP → Verify code
 * 3. Enter new password → Reset password
 * 
 * AJX-powered for smooth transitions
 */
require_once '../config/helpers.php';
require_once '../includes/mail.php';

if (isLoggedIn()) { 
    header('Location: /travelmate1/frontend/index.php'); 
    exit; 
}

$step = 'email'; // email → otp → password
$error = '';
$success = '';
$email = '';
$name = '';
$userId = '';
$showDevOTP = '';

// Step 1: Email input & OTP generation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['step'])) {
    validateCSRFToken();
    
    if ($_POST['step'] === 'email') {
        // User entered email
        $email = trim($_POST['email'] ?? '');
        
        if (empty($email) || !isValidEmail($email)) {
            $error = 'Please enter a valid email address.';
            $step = 'email';
        } else {
            $mysqli = getDBConnection();
            $user = mysqliFetchOne(
                $mysqli,
                'SELECT user_id, name, email FROM users WHERE email = ? AND is_active = 1',
                [$email], 's'
            );
            
            if ($user) {
                // Generate random 6-digit OTP
                $otp = str_pad((string)random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
                $expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));
                
                // Save OTP to database
                mysqlExecute(
                    $mysqli,
                    'UPDATE users SET reset_otp = ?, otp_expiry = ? WHERE user_id = ?',
                    [$otp, $expiry, $user['user_id']],
                    'ssi'
                );
                
                // Send OTP email
                $emailSent = sendOTPEmail($user['email'], $user['name'], $otp);
                
                if ($emailSent) {
                    $success = "✅ OTP sent to " . substr($email, 0, 3) . "***@" . substr(strrchr($email, '@'), 1);
                } else {
                    // Dev mode: show OTP on screen
                    $showDevOTP = $otp;
                    $success = "✅ OTP generated! (Dev mode - shown below)";
                }
                
                // Move to OTP step
                $step = 'otp';
                $userId = $user['user_id'];
                $name = $user['name'];
                
                // Store in session for reference
                $_SESSION['reset_email'] = $email;
                $_SESSION['reset_user_id'] = $userId;
                $_SESSION['reset_name'] = $name;
            } else {
                // Generic message to prevent user enumeration
                $success = "✅ If that email exists, you'll receive an OTP shortly.";
                $step = 'email';
            }
        }
    }
    
    else if ($_POST['step'] === 'otp') {
        // User entered OTP
        $otp = trim($_POST['otp'] ?? '');
        $email = $_SESSION['reset_email'] ?? '';
        $userId = $_SESSION['reset_user_id'] ?? '';
        
        if (empty($otp) || !preg_match('/^\d{6}$/', $otp)) {
            $error = '❌ Please enter a valid 6-digit OTP.';
            $step = 'otp';
        } else {
            $mysqli = getDBConnection();
            $user = mysqliFetchOne(
                $mysqli,
                'SELECT user_id FROM users WHERE user_id = ? AND reset_otp = ? AND otp_expiry > NOW()',
                [$userId, $otp], 'is'
            );
            
            if (!$user) {
                $error = '❌ Invalid or expired OTP. Please try again.';
                $step = 'otp';
            } else {
                $success = '✅ OTP verified! Now set your new password.';
                $step = 'password';
            }
        }
    }
    
    else if ($_POST['step'] === 'password') {
        // User resetting password
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        $userId = $_SESSION['reset_user_id'] ?? '';
        $email = $_SESSION['reset_email'] ?? '';
        
        // Validation
        if (empty($password) || empty($confirm)) {
            $error = '❌ Please fill in all password fields.';
            $step = 'password';
        } elseif (strlen($password) < 8) {
            $error = '❌ Password must be at least 8 characters.';
            $step = 'password';
        } elseif (!preg_match('/[A-Z]/', $password)) {
            $error = '❌ Password must contain at least one uppercase letter (A-Z).';
            $step = 'password';
        } elseif (!preg_match('/[0-9]/', $password)) {
            $error = '❌ Password must contain at least one number (0-9).';
            $step = 'password';
        } elseif ($password !== $confirm) {
            $error = '❌ Passwords do not match.';
            $step = 'password';
        } else {
            // Hash and update password
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $mysqli = getDBConnection();
            
            $ok = mysqlExecute(
                $mysqli,
                'UPDATE users SET password = ?, reset_otp = NULL, otp_expiry = NULL WHERE user_id = ?',
                [$hashed, $userId],
                'si'
            );
            
            if ($ok) {
                // Clear session
                unset($_SESSION['reset_email']);
                unset($_SESSION['reset_user_id']);
                unset($_SESSION['reset_name']);
                
                // Redirect to login with success message
                $_SESSION['flash_success'] = '🎉 Password reset successfully! Please log in with your new password.';
                header('Location: login.php');
                exit;
            } else {
                $error = '❌ Failed to reset password. Please try again.';
                $step = 'password';
            }
        }
    }
}

// Restore session values if they exist
if (empty($email)) {
    $email = $_SESSION['reset_email'] ?? '';
    $userId = $_SESSION['reset_user_id'] ?? '';
    $name = $_SESSION['reset_name'] ?? '';
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password | TravelMate</title>
    <meta name="description" content="Reset your TravelMate password.">
    <link rel="stylesheet" href="../assets/css/style.css?v=5">
    <link rel="stylesheet" href="../assets/css/enhancements.css?v=1">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body.auth-page { font-family: 'Inter', sans-serif; }
        
        /* Progress bar */
        .progress-bar { 
            display: flex; gap: 0.5rem; margin-bottom: 1.5rem;
        }
        .progress-bar .step {
            flex: 1; height: 4px; border-radius: 2px; background: rgba(255,255,255,0.12);
            transition: background 0.3s;
        }
        .progress-bar .step.active { background: var(--accent); }
        .progress-bar .step.completed { background: #2ecc71; }
        
        /* OTP Input */
        .otp-container { display: flex; gap: 0.5rem; justify-content: center; margin: 1.5rem 0; }
        .otp-digit {
            width: 50px; height: 55px; text-align: center;
            font-size: 1.4rem; font-weight: 800; font-family: 'Courier New', monospace;
            border: 2px solid rgba(255,255,255,0.18);
            border-radius: 10px;
            background: rgba(255,255,255,0.06);
            color: #ffffff;
            outline: none;
            transition: all 0.25s;
        }
        .otp-digit:focus { border-color: var(--accent); background: rgba(233,69,96,0.1); }
        .otp-digit.filled { border-color: #2ecc71; }
        
        /* Dev OTP Box */
        .dev-otp-box {
            background: rgba(52,152,219,0.08);
            border: 1px dashed rgba(52,152,219,0.4);
            border-radius: 10px;
            padding: 1rem;
            text-align: center;
            margin-top: 1rem;
        }
        .dev-otp-label { font-size: 0.75rem; color: rgba(255,255,255,0.5); text-transform: uppercase; letter-spacing: 2px; margin-bottom: 0.5rem; }
        .dev-otp-code { font-size: 2.2rem; font-weight: 900; letter-spacing: 8px; color: #3498db; font-family: 'Courier New', monospace; }
        
        /* Timer */
        .timer-display { text-align: center; color: rgba(255,255,255,0.5); font-size: 0.9rem; margin-top: 0.75rem; }
        .timer-display .time { color: var(--accent); font-weight: 700; font-family: monospace; }
        
        /* Password strength */
        .pwd-requirements { 
            background: rgba(255,255,255,0.05); padding: 1rem; border-radius: 8px; margin-top: 1rem;
        }
        .pwd-requirements h4 { 
            color: rgba(255,255,255,0.7); font-size: 0.85rem; margin-bottom: 0.75rem;
        }
        .pwd-req { 
            display: flex; align-items: center; gap: 0.5rem; font-size: 0.8rem; 
            color: rgba(255,255,255,0.4); margin-bottom: 0.35rem; transition: color 0.25s;
        }
        .pwd-req.ok { color: #2ecc71; }
        .pwd-req i { width: 16px; text-align: center; }
        
        /* Step content */
        .step-content { opacity: 0; pointer-events: none; position: absolute; width: 100%; transition: opacity 0.3s; }
        .step-content.active { opacity: 1; pointer-events: auto; position: static; }
        
        /* Hidden field that stores current step */
        .hidden-step { display: none; }
    </style>
</head>
<body class="auth-page">

    <div class="mobile-header-bar">
        <a href="../frontend/index.php" class="logo">Travel<span>Mate</span></a>
        <button class="menu-toggle" id="menuToggle" aria-label="Menu">
            <span></span><span></span><span></span>
        </button>
    </div>

    <header id="mainNav">
        <a href="../frontend/index.php" class="logo">Travel<span>Mate</span></a>
        <nav>
            <ul class="nav-links">
                <li><a href="../frontend/index.php">🏠 Home</a></li>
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
                <a href="../frontend/index.php" class="logo" style="font-size:1.8rem;font-weight:800;color:#fff;">
                    Travel<span style="color:var(--accent)">Mate</span>
                </a>
            </div>

            <!-- Progress Steps -->
            <div class="progress-bar">
                <div class="step <?= $step === 'email' || $step === 'otp' || $step === 'password' ? 'active' : '' ?> <?= $step !== 'email' ? 'completed' : '' ?>"></div>
                <div class="step <?= $step === 'otp' || $step === 'password' ? 'active' : '' ?> <?= $step === 'password' ? 'completed' : '' ?>"></div>
                <div class="step <?= $step === 'password' ? 'active' : '' ?>"></div>
            </div>

            <!-- Title & Description -->
            <?php if ($step === 'email'): ?>
                <h2><i class="fas fa-key" style="color:var(--accent)"></i> Forgot Password?</h2>
                <p class="text-muted text-center mb-3">Enter your email to receive a 6-digit OTP code</p>
            <?php elseif ($step === 'otp'): ?>
                <h2><i class="fas fa-shield-alt" style="color:var(--accent)"></i> Verify OTP</h2>
                <p class="text-muted text-center mb-3">Enter the 6-digit code sent to your email</p>
            <?php else: ?>
                <h2><i class="fas fa-lock-open" style="color:var(--accent)"></i> New Password</h2>
                <p class="text-muted text-center mb-3">Set a strong new password for your account</p>
            <?php endif; ?>

            <!-- Error Message -->
            <?php if ($error): ?>
                <div class="toast toast-error" style="position:static;margin-bottom:1.5rem;width:100%;">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?= sanitize($error) ?></span>
                </div>
            <?php endif; ?>

            <!-- Success Message -->
            <?php if ($success): ?>
                <div class="toast toast-success" style="position:static;margin-bottom:1rem;width:100%;">
                    <i class="fas fa-check-circle"></i>
                    <span><?= $success ?></span>
                </div>
            <?php endif; ?>

            <!-- Form -->
            <form method="POST" action="" id="resetForm" novalidate>
                <?= csrfField() ?>

                <!-- STEP 1: EMAIL INPUT -->
                <div class="step-content <?= $step === 'email' ? 'active' : '' ?>">
                    <input type="hidden" name="step" value="email">
                    
                    <div class="form-group auth-input-margin">
                        <label for="email">
                            <i class="fas fa-envelope" style="color:var(--accent);margin-right:6px;"></i>Email Address *
                        </label>
                        <input 
                            type="email" 
                            id="email" 
                            name="email" 
                            placeholder="you@example.com"
                            value="<?= sanitize($email) ?>"
                            required
                        >
                    </div>

                    <button type="submit" class="btn btn-accent" style="width:100%;margin-top:1rem;">
                        <i class="fas fa-paper-plane"></i> Send OTP
                    </button>

                    <p class="text-center text-muted mt-2" style="font-size:0.9rem;">
                        Remember your password? <a href="login.php" style="color:var(--accent);">Back to Login</a>
                    </p>
                </div>

                <!-- STEP 2: OTP INPUT -->
                <div class="step-content <?= $step === 'otp' ? 'active' : '' ?>">
                    <input type="hidden" name="step" value="otp">
                    
                    <p class="text-center mb-2" style="color:rgba(255,255,255,0.6);font-size:0.9rem;">
                        Sent to: <strong><?= sanitize(substr($email, 0, 3)) ?>***@<?= sanitize(substr(strrchr($email, '@'), 1)) ?></strong>
                    </p>

                    <div class="form-group">
                        <label style="display:block;text-align:center;margin-bottom:1.2rem;">
                            <i class="fas fa-hashtag" style="color:var(--accent);"></i> Enter 6-Digit OTP
                        </label>
                        
                        <div class="otp-container">
                            <input type="text" class="otp-digit" id="d1" maxlength="1" inputmode="numeric" placeholder="0">
                            <input type="text" class="otp-digit" id="d2" maxlength="1" inputmode="numeric" placeholder="0">
                            <input type="text" class="otp-digit" id="d3" maxlength="1" inputmode="numeric" placeholder="0">
                            <input type="text" class="otp-digit" id="d4" maxlength="1" inputmode="numeric" placeholder="0">
                            <input type="text" class="otp-digit" id="d5" maxlength="1" inputmode="numeric" placeholder="0">
                            <input type="text" class="otp-digit" id="d6" maxlength="1" inputmode="numeric" placeholder="0">
                        </div>
                        <input type="hidden" id="otpInput" name="otp" value="">
                    </div>

                    <!-- Dev OTP Display -->
                    <?php if ($showDevOTP): ?>
                        <div class="dev-otp-box">
                            <div class="dev-otp-label">📋 Dev Mode - Your OTP</div>
                            <div class="dev-otp-code"><?= $showDevOTP ?></div>
                        </div>
                    <?php endif; ?>

                    <!-- Timer -->
                    <div class="timer-display">
                        ⏱️ Expires in: <span class="time" id="timer">10:00</span>
                    </div>

                    <!-- Buttons -->
                    <div style="display:flex;gap:0.75rem;margin-top:1.5rem;">
                        <button type="submit" class="btn btn-accent" style="flex:1;">
                            <i class="fas fa-check"></i> Verify OTP
                        </button>
                        <a href="forgot-password.php" class="btn btn-outline" style="flex:1;text-align:center;">
                            <i class="fas fa-redo"></i> Change Email
                        </a>
                    </div>

                    <p class="text-center text-muted mt-2" style="font-size:0.85rem;">
                        Didn't receive OTP? <a href="<?= htmlspecialchars($_SERVER['REQUEST_URI']) ?>?resend=1" style="color:var(--accent);">Resend OTP</a>
                    </p>
                </div>

                <!-- STEP 3: PASSWORD INPUT -->
                <div class="step-content <?= $step === 'password' ? 'active' : '' ?>">
                    <input type="hidden" name="step" value="password">

                    <div class="form-group auth-input-margin">
                        <label for="password">
                            <i class="fas fa-lock" style="color:var(--accent);margin-right:6px;"></i>New Password *
                        </label>
                        <div style="position:relative;">
                            <input 
                                type="password" 
                                id="password" 
                                name="password" 
                                placeholder="Enter new password"
                                autocomplete="new-password"
                                required
                            >
                            <button type="button" class="eye-toggle" onclick="togglePassword('password')" style="position:absolute;right:14px;top:50%;transform:translateY(-50%);background:none;border:none;color:rgba(255,255,255,0.4);cursor:pointer;">
                                <i class="fas fa-eye" id="pwdIcon"></i>
                            </button>
                        </div>
                    </div>

                    <div class="form-group auth-input-margin">
                        <label for="confirm">
                            <i class="fas fa-lock" style="color:var(--accent);margin-right:6px;"></i>Confirm Password *
                        </label>
                        <input 
                            type="password" 
                            id="confirm" 
                            name="confirm_password" 
                            placeholder="Re-enter password"
                            autocomplete="new-password"
                            required
                        >
                    </div>

                    <!-- Password Requirements -->
                    <div class="pwd-requirements">
                        <h4>Password Requirements:</h4>
                        <div class="pwd-req" id="req-length">
                            <i class="fas fa-circle-notch"></i> At least 8 characters
                        </div>
                        <div class="pwd-req" id="req-upper">
                            <i class="fas fa-circle-notch"></i> At least one uppercase letter (A-Z)
                        </div>
                        <div class="pwd-req" id="req-number">
                            <i class="fas fa-circle-notch"></i> At least one number (0-9)
                        </div>
                    </div>

                    <button type="submit" class="btn btn-accent" style="width:100%;margin-top:1.5rem;">
                        <i class="fas fa-shield-alt"></i> Reset Password
                    </button>

                    <p class="text-center text-muted mt-2" style="font-size:0.9rem;">
                        <a href="login.php" style="color:var(--accent);">Back to Login</a>
                    </p>
                </div>
            </form>
        </div>
    </div>

    <script>
        // OTP Input Auto-advance
        document.querySelectorAll('.otp-digit').forEach((input, idx) => {
            input.addEventListener('keyup', (e) => {
                if (!/^\d$/.test(e.target.value)) e.target.value = '';
                
                const allFilled = Array.from(document.querySelectorAll('.otp-digit'))
                    .every(i => i.value.length === 1);
                
                if (allFilled) {
                    const otp = Array.from(document.querySelectorAll('.otp-digit'))
                        .map(i => i.value).join('');
                    document.getElementById('otpInput').value = otp;
                }
                
                // Mark as filled
                if (e.target.value) {
                    e.target.classList.add('filled');
                    if (idx < 5) document.querySelectorAll('.otp-digit')[idx + 1].focus();
                } else {
                    e.target.classList.remove('filled');
                }
            });
        });

        // Password strength check
        document.getElementById('password')?.addEventListener('input', (e) => {
            const pwd = e.target.value;
            
            const checks = {
                'req-length': pwd.length >= 8,
                'req-upper': /[A-Z]/.test(pwd),
                'req-number': /[0-9]/.test(pwd),
            };
            
            Object.entries(checks).forEach(([id, passes]) => {
                const el = document.getElementById(id);
                if (passes) {
                    el.classList.add('ok');
                    el.querySelector('i').className = 'fas fa-check-circle';
                } else {
                    el.classList.remove('ok');
                    el.querySelector('i').className = 'fas fa-circle-notch';
                }
            });
        });

        // Toggle password visibility
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const icon = document.getElementById('pwdIcon');
            if (field.type === 'password') {
                field.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                field.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }

        // Timer countdown (10 minutes)
        let timeLeft = 10 * 60;
        const timerEl = document.getElementById('timer');
        if (timerEl) {
            setInterval(() => {
                if (timeLeft > 0) {
                    timeLeft--;
                    const mins = Math.floor(timeLeft / 60);
                    const secs = timeLeft % 60;
                    timerEl.textContent = `${mins}:${secs.toString().padStart(2, '0')}`;
                }
            }, 1000);
        }
    </script>

</body>
</html>
