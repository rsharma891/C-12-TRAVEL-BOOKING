<?php
/**
 * auth-check.php — Authentication Guard
 * /includes/auth-check.php
 *
 * Include at the top of any page that requires a logged-in user.
 * Redirects to /auth/login.php if session is missing.
 */

// Ensure session is started (session.php handles this via helpers.php)
if (!isset($_SESSION)) {
    session_start();
}

if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    $redirect = urlencode($_SERVER['REQUEST_URI'] ?? '');
    header('Location: /travelmate1/auth/login.php?redirect=' . $redirect);
    exit;
}
