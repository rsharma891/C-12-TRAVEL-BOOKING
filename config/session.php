<?php
/**
 * Session Configuration
 * TravelMate - Secure session management + CSRF protection + Timeout
 * 
 * Include this file at the top of every page/API endpoint.
 * It starts the session and provides CSRF helper functions.
 */

// Session timeout in seconds (30 minutes)
define('SESSION_TIMEOUT', 30 * 60);

// =============================================
// DEFINE FUNCTIONS FIRST (before any execution)
// =============================================

/**
 * Check if the current request is an AJAX request
 * 
 * @return bool
 */
function isAjaxRequest() {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

// Include database connection
require_once __DIR__ . '/database.php';

// =============================================
// NOW EXECUTE CODE (after all functions defined)
// =============================================

// Start session with secure settings
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', 1);       // Reject uninitialized session IDs
    ini_set('session.cookie_httponly', 1);        // Prevent JS access to session cookie
    ini_set('session.cookie_samesite', 'Lax');   // CSRF protection at cookie level
    ini_set('session.cookie_path', '/');         // Ensure session is shared across all directories
    ini_set('session.gc_maxlifetime', SESSION_TIMEOUT); // Server-side timeout
    session_start();
}

// Initialize CSRF token immediately (regardless of login status)
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Check for session timeout (only for authenticated users)
if (isset($_SESSION['user_id'])) {
    $now = time();
    $sessionStart = isset($_SESSION['_last_activity']) ? $_SESSION['_last_activity'] : $now;
    
    if ($now - $sessionStart > SESSION_TIMEOUT) {
        // Session expired - destroy it
        session_unset();
        session_destroy();
        session_regenerate_id(true);
        
        // For API requests, return JSON error
        if (isAjaxRequest()) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Your session has expired. Please log in again.']);
            exit;
        }
        
        // For page requests, redirect to login
        if (basename($_SERVER['PHP_SELF']) !== 'login.php' && basename($_SERVER['PHP_SELF']) !== 'register.php') {
            header('Location: /travelmate1/frontend/login.php?expired=1');
            exit;
        }
    } else {
        // Update last activity time
        $_SESSION['_last_activity'] = $now;
    }
}

/**
 * Generate a CSRF token and store it in the session.
 * Returns an HTML hidden input field ready to embed in forms.
 * 
 * @return string HTML hidden input with CSRF token
 */
function csrfField() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return '<input type="hidden" name="csrf_token" value="' . $_SESSION['csrf_token'] . '">';
}

/**
 * Get the current CSRF token value (for AJAX requests)
 * 
 * @return string The CSRF token
 */
function getCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate a CSRF token from POST data or JSON body.
 * Terminates with 403 if invalid.
 * 
 * @param string|null $token Token to validate. If null, reads from $_POST.
 * @return bool True if valid
 */
function validateCSRFToken($token = null) {
    if ($token === null) {
        $token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    }

    // Ensure token exists in session
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    // Validate token - use hash_equals to prevent timing attacks
    if (empty($token) || !hash_equals($_SESSION['csrf_token'], (string)$token)) {
        if (isAjaxRequest()) {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false, 
                'message' => 'Invalid security token. Please refresh the page and try again.',
                'error_type' => 'csrf_mismatch'
            ]);
        } else {
            // If it's a standard form post, redirect back with error if possible, or show message
            http_response_code(403);
            die('Invalid security token. Please refresh the page and try again.');
        }
        exit;
    }

    return true;
}
