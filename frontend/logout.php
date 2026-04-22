<?php
/**
 * Logout
 * TravelMate - Secure session destruction
 */

require_once '../config/session.php';

// Destroy all session data
session_unset();
session_destroy();

// Redirect to login page
header('Location: /travelmate1/frontend/login.php');
exit;
