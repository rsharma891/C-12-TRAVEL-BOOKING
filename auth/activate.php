<?php
/**
 * auth/activate.php — Account Activation
 * Verifies token, sets is_active=1, clears activation_token,
 * then redirects to login with success message.
 */
require_once '../config/helpers.php';

if (isLoggedIn()) {
    header('Location: /travelmate1/frontend/index.php');
    exit;
}

$message = '';
$status  = 'error';   // 'success' | 'info' | 'error'

$token = trim($_GET['token'] ?? '');

if (empty($token)) {
    header('Location: /travelmate1/frontend/index.php');
    exit;
}

$mysqli = getDBConnection();
$user   = mysqliFetchOne(
    $mysqli,
    'SELECT user_id, is_active FROM users WHERE activation_token = ?',
    [$token], 's'
);

if (!$user) {
    $message = 'Invalid or expired activation link. Please register again or contact support.';
    $status  = 'error';
} elseif ((int)$user['is_active'] === 1) {
    $message = 'Your account is already activated. You can log in now.';
    $status  = 'info';
} else {
    // Activate the account
    mysqlExecute(
        $mysqli,
        'UPDATE users SET is_active = 1, activation_token = NULL WHERE user_id = ?',
        [$user['user_id']], 'i'
    );
    // Redirect to login with success flag
    header('Location: /travelmate1/auth/login.php?activated=1');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Activation | TravelMate</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=5">
    <link rel="stylesheet" href="../assets/css/enhancements.css?v=1">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;800&display=swap" rel="stylesheet">
    <style>
        body.auth-page { font-family: 'Inter', sans-serif; }
        .icon-circle {
            width: 90px; height: 90px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 2.6rem; margin: 0 auto 1.5rem;
        }
        .icon-circle.success { background: rgba(46,204,113,.15); color: #2ecc71; }
        .icon-circle.info    { background: rgba(52,152,219,.15); color: #3498db; }
        .icon-circle.error   { background: rgba(231,76,60,.15);  color: #e74c3c; }
    </style>
</head>
<body class="auth-page">
    <div class="auth-container">
        <div class="auth-box text-center">
            <div class="mb-3">
                <a href="../frontend/index.php" class="logo" style="font-size:1.8rem;font-weight:800;color:#fff;">
                    Travel<span style="color:var(--accent)">Mate</span>
                </a>
            </div>

            <?php if ($status === 'info'): ?>
                <div class="icon-circle info"><i class="fas fa-info-circle"></i></div>
                <h2>Already Activated</h2>
                <p class="text-muted mb-4"><?= htmlspecialchars($message) ?></p>
                <a href="login.php" class="btn btn-primary btn-full">
                    <i class="fas fa-sign-in-alt"></i> Login Now
                </a>
            <?php else: ?>
                <div class="icon-circle error"><i class="fas fa-times-circle"></i></div>
                <h2>Activation Failed</h2>
                <p class="text-muted mb-4"><?= htmlspecialchars($message) ?></p>
                <a href="register.php" class="btn btn-outline btn-full mb-2">
                    <i class="fas fa-user-plus"></i> Register Again
                </a>
                <a href="../frontend/index.php" class="btn btn-primary btn-full">
                    <i class="fas fa-home"></i> Back to Home
                </a>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
