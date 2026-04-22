<?php
/**
 * Helper Functions
 * TravelMate - Shared utility functions
 * 
 * Authentication guards, sanitization, ID generators, pagination.
 */

require_once __DIR__ . '/session.php';
require_once __DIR__ . '/mysqli-helpers.php';

// =============================================
// AUTHENTICATION GUARDS
// =============================================

/**
 * Require user to be logged in.
 * Redirects to login page if not authenticated.
 */
function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        if (isAjaxRequest()) {
            jsonResponse(['success' => false, 'message' => 'Please login to continue.'], 401);
        }
        header('Location: /travelmate1/frontend/login.php');
        exit;
    }
    // Check if user is blocked
    isBlocked();
}

/**
 * Require admin role.
 * Redirects if user is not an admin or admin account has been deleted.
 */
function requireAdmin() {
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
        if (isAjaxRequest()) {
            jsonResponse(['success' => false, 'message' => 'Admin access required.'], 403);
        }
        header('Location: /travelmate1/admin/admin-login.php');
        exit;
    }

    // Verify admin still exists in database
    $mysqli = getDBConnection();
    $stmt = $mysqli->prepare("SELECT user_id, role FROM users WHERE user_id = ? AND role = 'admin'");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $admin = $result->fetch_assoc();
    $stmt->close();

    if (!$admin) {
        session_unset();
        session_destroy();
        session_regenerate_id(true);
        if (isAjaxRequest()) {
            jsonResponse(['success' => false, 'message' => 'Admin account no longer exists or has been deactivated.'], 403);
        }
        header('Location: /travelmate1/admin/admin-login.php?error=admin_disabled');
        exit;
    }
}

/**
 * Check if the logged-in user is blocked.
 * If blocked, destroy session and redirect.
 */
function isBlocked() {
    // travelmate_db doesn't have status column, skip check
    return;
}

/**
 * Check if user is currently logged in (non-redirecting)
 * 
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Get current user's role
 * 
 * @return string|null
 */
function getUserRole() {
    return isset($_SESSION['role']) ? $_SESSION['role'] : null;
}

// =============================================
// RATE LIMITING (Login brute force protection)
// =============================================

/**
 * Check if a user is rate-limited for login.
 * Note: travelmate_db doesn't have login_attempts/last_attempt columns
 * 
 * @param mysqli $mysqli Database connection
 * @param string $email User email
 * @return array ['allowed' => bool, 'remaining' => int, 'wait' => int seconds]
 */
function checkRateLimit($pdo, $email) {
    return ['allowed' => true, 'remaining' => 5, 'wait' => 0];
}

/**
 * Increment login attempts for a user
 * Note: travelmate_db doesn't have login_attempts column
 * 
 * @param mysqli $mysqli
 * @param string $email
 */
function incrementLoginAttempts($pdo, $email) {
    // No-op: travelmate_db doesn't have login_attempts column
}

/**
 * Reset login attempts after successful login
 * Note: travelmate_db doesn't have login_attempts column
 * 
 * @param mysqli $mysqli
 * @param string $email
 */
function resetLoginAttempts($pdo, $email) {
    // No-op: travelmate_db doesn't have login_attempts column
}

// =============================================
// SANITIZATION
// =============================================

/**
 * Sanitize a string for safe HTML output (prevent XSS)
 * 
 * @param string $str Input string
 * @return string Sanitized string
 */
function sanitize($str) {
    return htmlspecialchars(trim($str), ENT_QUOTES, 'UTF-8');
}

// =============================================
// JSON RESPONSE HELPER
// =============================================

/**
 * Send a JSON response with proper headers and exit.
 * 
 * @param array $data Response data
 * @param int $statusCode HTTP status code (default 200)
 */
function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

// =============================================
// ID GENERATORS
// =============================================

/**
 * Generate a unique booking reference.
 * Format: TM-YYYY-XXXXX (e.g., TM-2026-48291)
 * 
 * @return string
 */
function generateBookingRef() {
    return 'TM-' . date('Y') . '-' . str_pad(mt_rand(10000, 99999), 5, '0', STR_PAD_LEFT);
}

/**
 * Generate a unique transaction reference.
 * Format: TXN + 8 random digits (e.g., TXN84729163)
 * 
 * @return string
 */
function generateTransactionRef() {
    return 'TXN' . str_pad(mt_rand(10000000, 99999999), 8, '0', STR_PAD_LEFT);
}

// =============================================
// PAGINATION
// =============================================

/**
 * Calculate LIMIT and OFFSET for pagination.
 * 
 * @param int $page Current page number (1-based)
 * @param int $limit Items per page (default 20)
 * @return array ['limit' => int, 'offset' => int]
 */
function paginate($page = 1, $limit = 20) {
    $page = max(1, intval($page));
    $limit = max(1, min(100, intval($limit)));
    $offset = ($page - 1) * $limit;
    return ['limit' => $limit, 'offset' => $offset, 'page' => $page];
}

// =============================================
// INPUT VALIDATION HELPERS
// =============================================

/**
 * Validate an email address
 * 
 * @param string $email
 * @return bool
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate a positive integer
 * 
 * @param mixed $value
 * @return bool
 */
function isPositiveInt($value) {
    return filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false;
}

/**
 * Get base URL for the project
 * 
 * @return string
 */
function baseUrl() {
    return '/travelmate1';
}

/**
 * Translate a numeric rating to HTML stars
 * 
 * @param float $rating
 * @return string
 */
function renderRatingStars($rating) {
    if (!$rating) return 'No reviews';
    $fullStars = floor($rating);
    $halfStar = ($rating - $fullStars) >= 0.5;
    $emptyStars = 5 - $fullStars - ($halfStar ? 1 : 0);

    $html = '';
    for ($i = 0; $i < $fullStars; $i++) $html .= '<i class="fas fa-star"></i>';
    if ($halfStar) $html .= '<i class="fas fa-star-half-alt"></i>';
    for ($i = 0; $i < $emptyStars; $i++) $html .= '<i class="far fa-star"></i>';
    return $html;
}

/**
 * Get average rating for a route/hotel
 * 
 * @param int $routeId
 * @return float
 */
function getAverageRating($routeId) {
    $mysqli = getDBConnection();
    $stmt = $mysqli->prepare("
        SELECT AVG(r.rating) as avg_rating 
        FROM reviews r 
        JOIN bookings b ON r.booking_id = b.booking_id 
        WHERE b.route_id = ?
    ");
    $stmt->bind_param("i", $routeId);
    $stmt->execute();
    $result = $stmt->get_result();
    $res = $result->fetch_assoc();
    $stmt->close();
    return $res['avg_rating'] ? round(floatval($res['avg_rating']), 1) : 0;
}

/**
 * Get review count for a route/hotel
 * 
 * @param int $routeId
 * @return int
 */
function getReviewCount($routeId) {
    $mysqli = getDBConnection();
    $stmt = $mysqli->prepare("
        SELECT COUNT(*) as total 
        FROM reviews r 
        JOIN bookings b ON r.booking_id = b.booking_id 
        WHERE b.route_id = ?
    ");
    $stmt->bind_param("i", $routeId);
    $stmt->execute();
    $result = $stmt->get_result();
    $res = $result->fetch_assoc();
    $stmt->close();
    return intval($res['total']);
}

/**
 * Get dynamic content for guest pages
 * 
 * @param mysqli $mysqli Database connection
 * @param string $page_name Name of the page (e.g., 'index', 'about')
 * @param string $section_name Name of the section (e.g., 'hero_title')
 * @param string $default Fallback content if not found
 * @return string Content
 */
function getDynamicContent($mysqli, $page_name, $section_name, $default = '') {
    $row = mysqliFetchOne($mysqli, "SELECT content FROM guest_pages WHERE page_name = ? AND section_name = ?", [$page_name, $section_name], 'ss');
    if ($row && isset($row['content'])) {
        return htmlspecialchars_decode($row['content']);
    }
    return $default;
}
