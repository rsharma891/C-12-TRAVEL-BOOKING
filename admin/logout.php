<?php
/**
 * Admin Logout
 */
require_once '../config/session.php';
session_unset();
session_destroy();
header('Location: ../frontend/login.php');
exit;
?>