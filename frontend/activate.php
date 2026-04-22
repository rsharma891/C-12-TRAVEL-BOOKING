<?php
/**
 * Account Activation Page
 */
require_once '../config/helpers.php';

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$message = '';
$status = 'error';

if (isset($_GET['token']) && !empty($_GET['token'])) {
    $token = trim($_GET['token']);
    $mysqli = getDBConnection();
    
    // Check if token exists
    $user = mysqliFetchOne($mysqli, "SELECT user_id, is_active FROM users WHERE activation_token = ?", [$token], 's');
    
    if ($user) {
        if ($user['is_active'] == 1) {
            $message = "Your account is already activated. You can login now.";
            $status = 'info';
        } else {
            // Activate account
            mysqlExecute($mysqli, "UPDATE users SET is_active = 1, activation_token = NULL WHERE user_id = ?", [$user['user_id']], 'i');
            
            // Redirect to login with success message
            header('Location: login.php?activated=1');
            exit;
        }
    } else {
        $message = "Invalid or expired activation token. Please check your link.";
    }
} else {
    // If no token provided, just go home
    header('Location: index.php');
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
</head>
<body class="auth-page">
    <div class="auth-container">
        <div class="auth-box text-center">
            <div class="mb-3">
                <a href="index.php" class="logo" style="font-size: 1.8rem; font-weight: 800; color: #fff;">Travel<span style="color:var(--accent)">Mate</span></a>
            </div>
            
            <?php if ($status === 'success'): ?>
                <div style="font-size: 4rem; color: #2ecc71; margin-bottom: 1rem;">
                    <i class="fas fa-check-circle"></i>
                </div>
                <h2>Activation Successful</h2>
                <p class="text-muted mb-4"><?= htmlspecialchars($message) ?></p>
                <a href="login.php" class="btn btn-accent btn-full">Login Now</a>
            <?php elseif ($status === 'info'): ?>
                <div style="font-size: 4rem; color: #3498db; margin-bottom: 1rem;">
                    <i class="fas fa-info-circle"></i>
                </div>
                <h2>Already Activated</h2>
                <p class="text-muted mb-4"><?= htmlspecialchars($message) ?></p>
                <a href="login.php" class="btn btn-primary btn-full">Login Now</a>
            <?php else: ?>
                <div style="font-size: 4rem; color: #e74c3c; margin-bottom: 1rem;">
                    <i class="fas fa-times-circle"></i>
                </div>
                <h2>Activation Failed</h2>
                <p class="text-muted mb-4"><?= htmlspecialchars($message) ?></p>
                <a href="register.php" class="btn btn-outline btn-full mb-2">Back to Register</a>
                <a href="index.php" class="btn btn-primary btn-full">Back to Home</a>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
