<?php
/**
 * user/update-profile.php — Handle Profile Update POST
 *
 * Accepts: name, phone (email is not editable here for security)
 * Validates → updates DB → redirects to profile.php with flash
 */
require_once '../config/helpers.php';
requireLogin();

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: profile.php');
    exit;
}

validateCSRFToken();

$userId = (int) $_SESSION['user_id'];
$name   = trim($_POST['name']  ?? '');
$phone  = trim($_POST['phone'] ?? '');

// ── Validation ────────────────────────────────────────────────────
if (empty($name)) {
    $_SESSION['flash_error'] = 'Name cannot be empty.';
    header('Location: profile.php');
    exit;
}

if (strlen($name) < 2 || strlen($name) > 100) {
    $_SESSION['flash_error'] = 'Name must be between 2 and 100 characters.';
    header('Location: profile.php');
    exit;
}

if (!empty($phone) && !preg_match('/^[+\d\s\-()]{6,20}$/', $phone)) {
    $_SESSION['flash_error'] = 'Please enter a valid phone number.';
    header('Location: profile.php');
    exit;
}

// ── Update DB ─────────────────────────────────────────────────────
$mysqli = getDBConnection();
$ok = mysqlExecute(
    $mysqli,
    'UPDATE users SET name = ?, phone = ? WHERE user_id = ?',
    [$name, $phone, $userId],
    'ssi'
);

if ($ok) {
    $_SESSION['username']     = $name;     // keep session name in sync
    $_SESSION['flash_success'] = 'Profile updated successfully!';
} else {
    $_SESSION['flash_error'] = 'Failed to update profile. Please try again.';
}

header('Location: profile.php');
exit;
