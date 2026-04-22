<?php
/**
 * Reset Password API
 * Validates token and updates password
 */
require_once '../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Invalid request method.'], 405);
}

$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
validateCSRFToken($input['csrf_token'] ?? '');

$token = trim($input['token'] ?? '');
$password = $input['password'] ?? '';
$confirmPassword = $input['confirm_password'] ?? '';

if (empty($token) || empty($password)) {
    jsonResponse(['success' => false, 'message' => 'All fields are required.'], 400);
}

if ($password !== $confirmPassword) {
    jsonResponse(['success' => false, 'message' => 'Passwords do not match.'], 400);
}

if (strlen($password) < 8) {
    jsonResponse(['success' => false, 'message' => 'Password must be at least 8 characters.'], 400);
}

$mysqli = getDBConnection();
$reset = mysqliFetchOne($mysqli, "SELECT email FROM password_resets WHERE token = ? AND expires_at > NOW()", [$token], 's');

if (!$reset) {
    jsonResponse(['success' => false, 'message' => 'Invalid or expired reset token.'], 400);
}

// Update password with hash
$hashed = password_hash($password, PASSWORD_DEFAULT);
$result = mysqlExecute($mysqli, "UPDATE users SET password = ? WHERE email = ?", [$hashed, $reset['email']], 'ss');

if (!$result) {
    jsonResponse(['success' => false, 'message' => 'Failed to reset password.'], 500);
}

// Delete used token
mysqlExecute($mysqli, "DELETE FROM password_resets WHERE token = ?", [$token], 's');

jsonResponse(['success' => true, 'message' => 'Password reset successfully. You can now login.']);
