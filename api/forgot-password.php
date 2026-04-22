<?php
/**
 * Forgot Password API
 * Generates reset token and sends email
 */
require_once '../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Invalid request method.'], 405);
}

$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
validateCSRFToken($input['csrf_token'] ?? '');

$email = trim($input['email'] ?? '');

if (empty($email) || !isValidEmail($email)) {
    jsonResponse(['success' => false, 'message' => 'Please enter a valid email address.'], 400);
}

$mysqli = getDBConnection();
$user = mysqliFetchOne($mysqli, "SELECT user_id, name, email FROM users WHERE email = ?", [$email], 's');

if (!$user) {
    // Don't reveal if email exists
    jsonResponse(['success' => true, 'message' => 'If the email exists, a reset link has been sent.']);
}

// Generate reset token
$token = bin2hex(random_bytes(32));
$expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));

// Store token - check if exists first
$existingReset = mysqliFetchOne($mysqli, "SELECT id FROM password_resets WHERE email = ?", [$user['email']], 's');

if ($existingReset) {
    // Update existing
    mysqlExecute($mysqli, "UPDATE password_resets SET token = ?, expires_at = ? WHERE email = ?", [$token, $expiry, $user['email']], 'sss');
} else {
    // Insert new
    mysqlExecute($mysqli, "INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)", [$user['email'], $token, $expiry], 'sss');
}

// Send email
$resetLink = "http://localhost/travelmate1/frontend/reset-password.php?token=" . $token;
$emailBody = "
<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <style>
        body { font-family: Arial, sans-serif; background: #f5f5f5; color: #333; }
        .container { max-width: 600px; margin: 20px auto; background: #fff; border-radius: 10px; padding: 0; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .header { background: linear-gradient(135deg, #e94560 0%, #c23152 100%); color: #fff; padding: 30px 20px; text-align: center; }
        .content { padding: 30px 20px; }
        .btn { display: inline-block; padding: 12px 30px; background: #e94560; color: #fff; text-decoration: none; border-radius: 5px; margin: 20px 0; }
        .footer { background: #f9f9f9; border-top: 1px solid #eee; padding: 20px; text-align: center; font-size: 12px; color: #999; }
    </style>
</head>
<body>
    <div class='container'>
        <div class='header'>
            <h1>🔐 Password Reset</h1>
        </div>
        <div class='content'>
            <h2>Hi {$user['name']},</h2>
            <p>You requested to reset your password. Click the button below to reset it:</p>
            <a href='{$resetLink}' class='btn'>Reset Password</a>
            <p>Or copy this link: <br><small>{$resetLink}</small></p>
            <p><strong>This link expires in 1 hour.</strong></p>
            <p>If you didn't request this, please ignore this email.</p>
        </div>
        <div class='footer'>
            <p>&copy; 2026 TravelMate. All rights reserved.</p>
        </div>
    </div>
</body>
</html>";

require_once '../config/email.php';
sendEmail($email, 'Reset Your Password - TravelMate', $emailBody);

jsonResponse(['success' => true, 'message' => 'If the email exists, a reset link has been sent.']);
