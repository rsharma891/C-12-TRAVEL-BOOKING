<?php
/**
 * User Profile API
 * TravelMate - Get and update user profile information
 * 
 * GET /api/user-profile.php — Get current user profile
 * PUT /api/user-profile.php — Update profile (name, email, phone)
 * POST /api/user-profile.php — Change password
 */

require_once '../config/helpers.php';
require_once '../config/email.php';
require_once '../config/email-templates.php';

// Require login for all profile operations
requireLogin();

$mysqli = getDBConnection();
$userId = $_SESSION['user_id'];

// =============================================
// GET — Fetch user profile
// =============================================
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $user = mysqliFetchOne($mysqli, "SELECT user_id, name, email, phone, created_at, profile_picture FROM users WHERE user_id = ?", [$userId], 'i');

    if (!$user) {
        jsonResponse(['success' => false, 'message' => 'User not found.'], 404);
    }

    $pp = $user['profile_picture'] ? '../assets/uploads/profiles/' . $user['profile_picture'] : 'https://ui-avatars.com/api/?name=' . urlencode($user['name']) . '&background=random';

    jsonResponse([
        'success' => true,
        'data' => [
            'id' => $user['user_id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'phone' => $user['phone'],
            'profile_picture' => $pp,
            'created_at' => $user['created_at'],
            'member_since' => date('F Y', strtotime($user['created_at']))
        ]
    ]);
}

// =============================================
// PUT — Update profile (name, email, phone)
// =============================================
if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    // Read raw input for PUT requests
    $rawInput = file_get_contents('php://input');
    $input = json_decode($rawInput, true);
    
    // Fallback to $_POST if JSON decode fails
    if (!$input) {
        $input = $_POST;
    }

    // Validate CSRF
    $csrfToken = isset($input['csrf_token']) ? $input['csrf_token'] : '';
    validateCSRFToken($csrfToken);

    $name = isset($input['name']) ? trim($input['name']) : '';
    $email = isset($input['email']) ? trim($input['email']) : '';
    $phone = isset($input['phone']) ? trim($input['phone']) : '';

    // Validation
    if (empty($name)) {
        jsonResponse(['success' => false, 'message' => 'Name cannot be empty.'], 400);
    }

    if (strlen($name) < 2 || strlen($name) > 100) {
        jsonResponse(['success' => false, 'message' => 'Name must be between 2 and 100 characters.'], 400);
    }

    if (!empty($email)) {
        if (!isValidEmail($email)) {
            jsonResponse(['success' => false, 'message' => 'Please enter a valid email address.'], 400);
        }

        // Check if email is already taken by someone else
        $existingUser = mysqliFetchOne($mysqli, "SELECT user_id FROM users WHERE email = ? AND user_id != ?", [$email, $userId], 'si');
        if ($existingUser) {
            jsonResponse(['success' => false, 'message' => 'This email address is already in use.'], 400);
        }
    }

    // Update profile
    try {
        // Get current email for comparison
        $currentUser = mysqliFetchOne($mysqli, "SELECT email FROM users WHERE user_id = ?", [$userId], 'i');
        $oldEmail = $currentUser['email'];

        // Update user data
        $finalEmail = !empty($email) ? $email : $oldEmail;
        $result = mysqlExecute($mysqli, "UPDATE users SET name = ?, email = ?, phone = ? WHERE user_id = ?", [$name, $finalEmail, $phone, $userId], 'sssi');

        if (!$result) {
            jsonResponse(['success' => false, 'message' => 'Failed to update profile.'], 500);
        }

        // Update session
        $_SESSION['username'] = $name;

        jsonResponse([
            'success' => true,
            'message' => 'Profile updated successfully.',
            'data' => [
                'name' => $name,
                'email' => $finalEmail,
                'phone' => $phone
            ]
        ]);
    } catch (Exception $e) {
        error_log("Profile Update Error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Failed to update profile. Please try again.'], 500);
    }
}

// =============================================
// POST — Change password
// =============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        $input = $_POST;
    }

    // Validate CSRF
    $csrfToken = isset($input['csrf_token']) ? $input['csrf_token'] : '';
    validateCSRFToken($csrfToken);

    $currentPassword = isset($input['current_password']) ? $input['current_password'] : '';
    $newPassword = isset($input['new_password']) ? $input['new_password'] : '';
    $confirmPassword = isset($input['confirm_password']) ? $input['confirm_password'] : '';

    if (empty($currentPassword) || empty($newPassword)) {
        jsonResponse(['success' => false, 'message' => 'Please fill in all required fields.'], 400);
    }

    // Validate current password
    $user = mysqliFetchOne($mysqli, "SELECT password, email FROM users WHERE user_id = ?", [$userId], 'i');

    if (!$user || !password_verify($currentPassword, $user['password'])) {
        jsonResponse(['success' => false, 'message' => 'Current password is incorrect.'], 401);
    }

    // Validate new password requirements
    if (strlen($newPassword) < 8) {
        jsonResponse(['success' => false, 'message' => 'New password must be at least 8 characters long.'], 400);
    }

    if (!preg_match('/[A-Z]/', $newPassword)) {
        jsonResponse(['success' => false, 'message' => 'New password must contain at least one uppercase letter.'], 400);
    }

    if (!preg_match('/[0-9]/', $newPassword)) {
        jsonResponse(['success' => false, 'message' => 'New password must contain at least one number.'], 400);
    }

    if ($newPassword !== $confirmPassword) {
        jsonResponse(['success' => false, 'message' => 'Passwords do not match.'], 400);
    }

    if ($newPassword === $currentPassword) {
        jsonResponse(['success' => false, 'message' => 'New password must be different from current password.'], 400);
    }

    // Hash and update password
    try {
        $hashedNew = password_hash($newPassword, PASSWORD_DEFAULT);
        $result = mysqlExecute($mysqli, "UPDATE users SET password = ? WHERE user_id = ?", [$hashedNew, $userId], 'si');

        if (!$result) {
            jsonResponse(['success' => false, 'message' => 'Failed to change password.'], 500);
        }

        // Send password change confirmation email
        $userInfo = mysqliFetchOne($mysqli, "SELECT name FROM users WHERE user_id = ?", [$userId], 'i');

        $emailBody = "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <style>
                body { font-family: 'Arial', sans-serif; background: #f5f5f5; color: #333; }
                .container { max-width: 600px; margin: 20px auto; background: #fff; border-radius: 10px; padding: 0; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
                .header { background: linear-gradient(135deg, #2ecc71 0%, #27ae60 100%); color: #fff; padding: 30px 20px; text-align: center; }
                .content { padding: 30px 20px; }
                .footer { background: #f9f9f9; border-top: 1px solid #eee; padding: 20px; text-align: center; font-size: 12px; color: #999; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>🔐 Password Changed</h1>
                </div>
                <div class='content'>
                    <h2>Hi {$userInfo['name']},</h2>
                    <p>Your password has been successfully changed. If you did not make this change, please contact us immediately.</p>
                    <p style='margin-top: 2rem;'>For security questions, contact: support@travelmate.com</p>
                </div>
                <div class='footer'>
                    <p>&copy; 2026 TravelMate. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>";

        $emailSent = sendEmail($user['email'], 'Password Changed - TravelMate', $emailBody);
        if (!$emailSent) {
            error_log("Failed to send password change email to: " . $user['email']);
        }

        jsonResponse([
            'success' => true,
            'message' => 'Password changed successfully. A confirmation email has been sent.'
        ]);
    } catch (Exception $e) {
        error_log("Password Change Error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Failed to change password. Please try again.'], 500);
    }
}
