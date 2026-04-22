<?php
/**
 * verify-otp.php — Step 2: Validate the 6-digit OTP
 */
require_once '../config/helpers.php';
require_once '../config/email.php';

if (isLoggedIn()) { header('Location: index.php'); exit; }

$error   = '';
$success = '';
$email   = $_SESSION['reset_email'] ?? '';

// If no email in session, they shouldn't be here
if (empty($email)) {
    header('Location: forgot-password.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCSRFToken();

    $otp = trim($_POST['otp'] ?? '');

    if (strlen($otp) !== 6 || !is_numeric($otp)) {
        $error = 'Please enter a valid 6-digit OTP.';
    } else {
        $mysqli = getDBConnection();
        $user   = mysqliFetchOne(
            $mysqli,
            "SELECT user_id FROM users WHERE email = ? AND reset_otp = ? AND otp_expiry > NOW()",
            [$email, $otp],
            'ss'
        );

        if ($user) {
            // OTP is valid! Mark session as verified and go to reset page
            $_SESSION['otp_verified'] = true;
            header('Location: reset-password.php');
            exit;
        } else {
            $error = 'Invalid or expired OTP. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify OTP | TravelMate</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=5">
    <link rel="stylesheet" href="../assets/css/enhancements.css?v=1">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body.auth-page { font-family: 'Inter', sans-serif; }
        .otp-inputs { display: flex; gap: 0.8rem; justify-content: center; margin: 2rem 0; }
        .otp-field {
            width: 45px; height: 55px; font-size: 1.5rem; text-align: center;
            border-radius: 12px; border: 1px solid rgba(255,255,255,0.1);
            background: rgba(255,255,255,0.05); color: #fff; font-weight: 700;
            transition: all 0.3s;
        }
        .otp-field:focus { border-color: var(--accent); background: rgba(233,69,96,0.1); outline: none; box-shadow: 0 0 15px rgba(233,69,96,0.2); }
    </style>
</head>
<body class="auth-page">
    <div class="auth-container">
        <div class="auth-box">
            <div class="text-center mb-2">
                <a href="index.php" class="logo" style="font-size: 1.8rem; font-weight: 800; color: #fff;">Travel<span style="color:var(--accent)">Mate</span></a>
            </div>
            
            <!-- Progress steps -->
            <div style="display:flex;gap:.5rem;margin-bottom:1.5rem;">
                <div style="flex:1;height:4px;border-radius:2px;background:var(--accent);"></div>
                <div style="flex:1;height:4px;border-radius:2px;background:var(--accent);"></div>
                <div style="flex:1;height:4px;border-radius:2px;background:rgba(255,255,255,.12);"></div>
            </div>

            <h2>Verify OTP</h2>
            <p class="text-muted text-center mb-3">Enter the 6-digit code sent to <?= sanitize($email) ?></p>

            <?php if ($error): ?>
                <div class="toast toast-error" style="position:static;margin-bottom:1.5rem;width:100%;">
                    <i class="fas fa-exclamation-circle"></i> <span><?= sanitize($error) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="" id="otpForm">
                <?= csrfField() ?>
                <div class="otp-inputs">
                    <input type="text" maxlength="1" class="otp-field" required>
                    <input type="text" maxlength="1" class="otp-field" required>
                    <input type="text" maxlength="1" class="otp-field" required>
                    <input type="text" maxlength="1" class="otp-field" required>
                    <input type="text" maxlength="1" class="otp-field" required>
                    <input type="text" maxlength="1" class="otp-field" required>
                </div>
                <!-- Hidden input to hold the combined OTP -->
                <input type="hidden" name="otp" id="combinedOtp">

                <button type="submit" class="btn btn-accent btn-full mt-1" id="verifyBtn">
                    <i class="fas fa-check-circle"></i> Verify OTP
                </button>
            </form>

            <div class="auth-footer mt-3">
                <p>Didn't receive code? <a href="forgot-password.php">Resend</a></p>
                <p class="mt-2"><a href="login.php"><i class="fas fa-arrow-left"></i> Back to Login</a></p>
            </div>
        </div>
    </div>

    <script>
        const inputs = document.querySelectorAll('.otp-field');
        const combined = document.getElementById('combinedOtp');
        const form = document.getElementById('otpForm');

        inputs.forEach((input, index) => {
            input.addEventListener('keyup', (e) => {
                if (e.key >= 0 && e.key <= 9) {
                    if (index < inputs.length - 1) inputs[index + 1].focus();
                } else if (e.key === 'Backspace') {
                    if (index > 0) inputs[index - 1].focus();
                }
                updateCombined();
            });
            input.addEventListener('input', updateCombined);
        });

        function updateCombined() {
            let value = '';
            inputs.forEach(input => value += input.value);
            combined.value = value;
        }

        form.addEventListener('submit', (e) => {
            if (combined.value.length !== 6) {
                e.preventDefault();
                alert('Please enter all 6 digits.');
            }
        });
    </script>
</body>
</html>
