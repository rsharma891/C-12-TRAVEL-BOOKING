<?php
/**
 * Reviews API
 * TravelMate - Submit and fetch reviews
 * 
 * GET  /api/reviews.php?route_id=X&type=route  — Fetch reviews
 * POST /api/reviews.php             — Submit a review
 */

require_once '../config/helpers.php';

$mysqli = getDBConnection();

// =============================================
// GET — Fetch reviews
// =============================================
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $id   = isset($_GET['route_id']) ? intval($_GET['route_id']) : (isset($_GET['id']) ? intval($_GET['id']) : 0);
    $type = isset($_GET['type'])     ? trim($_GET['type'])       : 'route';
    $page = isset($_GET['page'])     ? intval($_GET['page'])     : 1;
    $pagination = paginate($page, 20);

    if (!$id) {
        jsonResponse(['success' => false, 'message' => 'Item ID is required.'], 400);
    }

    // Map type → correct column in bookings table
    $idCol = 'b.route_id';
    if ($type === 'cab')    $idCol = 'b.cab_id';
    if ($type === 'hotel')  $idCol = 'b.hotel_id';
    if ($type === 'train')  $idCol = 'b.train_id';
    if ($type === 'bus')    $idCol = 'b.bus_id';
    if ($type === 'flight') $idCol = 'b.flight_id';

    // Count
    $total = mysqlFetchValue($mysqli, "
        SELECT COUNT(*) as total
        FROM reviews rv
        JOIN bookings b ON rv.booking_id = b.booking_id
        WHERE $idCol = ?
    ", [$id], 'i');

    // Fetch reviews (use review_id — actual PK column name)
    $reviews = mysqliFetchAll($mysqli, "
        SELECT rv.review_id as id, rv.rating, rv.comment, rv.review_date as created_at,
               u.name as user_name
        FROM reviews rv
        JOIN bookings b ON rv.booking_id = b.booking_id
        JOIN users u    ON rv.user_id    = u.user_id
        WHERE $idCol = ?
        ORDER BY rv.review_date DESC
        LIMIT ? OFFSET ?
    ", [$id, $pagination['limit'], $pagination['offset']], 'iii');

    // Stats
    $stats = mysqliFetchOne($mysqli, "
        SELECT AVG(rv.rating) as avg_rating, COUNT(rv.review_id) as review_count
        FROM reviews rv
        JOIN bookings b ON rv.booking_id = b.booking_id
        WHERE $idCol = ?
    ", [$id], 'i');

    jsonResponse([
        'success' => true,
        'data'    => $reviews ?: [],
        'stats'   => [
            'average_rating' => $stats['avg_rating'] ? round(floatval($stats['avg_rating']), 1) : 0,
            'review_count'   => intval($stats['review_count'])
        ],
        'pagination' => [
            'total' => intval($total),
            'page'  => $pagination['page'],
            'pages' => $total > 0 ? ceil($total / $pagination['limit']) : 1
        ]
    ]);
}

// =============================================
// POST — Submit a review
// =============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireLogin();

    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

    $csrfToken = isset($input['csrf_token']) ? $input['csrf_token'] : '';
    validateCSRFToken($csrfToken);

    $bookingId = isset($input['booking_id']) ? intval($input['booking_id']) : 0;
    $rating    = isset($input['rating'])     ? intval($input['rating'])     : 0;
    $comment   = isset($input['comment'])    ? trim($input['comment'])      : '';

    if (!$bookingId) jsonResponse(['success' => false, 'message' => 'Booking ID is required.'], 400);
    if ($rating < 1 || $rating > 5) jsonResponse(['success' => false, 'message' => 'Rating must be between 1 and 5.'], 400);
    if (empty($comment)) jsonResponse(['success' => false, 'message' => 'Comment is required.'], 400);

    $userId = $_SESSION['user_id'];

    // Booking must belong to this user and be Confirmed
    $booking = mysqliFetchOne($mysqli, "SELECT * FROM bookings WHERE booking_id = ? AND user_id = ?", [$bookingId, $userId], 'ii');
    if (!$booking) jsonResponse(['success' => false, 'message' => 'Booking not found.'], 404);
    if ($booking['booking_status'] !== 'Confirmed') {
        jsonResponse(['success' => false, 'message' => 'You can only review confirmed bookings.'], 400);
    }

    // Allowed multiple reviews per booking

    // Insert
    $result = mysqlExecute($mysqli, "
        INSERT INTO reviews (user_id, booking_id, route_id, cab_id, hotel_id, train_id, bus_id, flight_id, rating, comment)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ", [
        $userId,
        $bookingId,
        $booking['route_id'],
        $booking['cab_id'],
        $booking['hotel_id'],
        $booking['train_id'],
        $booking['bus_id'],
        $booking['flight_id'],
        $rating,
        $comment
    ], 'iiiiiiiiis');

    if (!$result) {
        jsonResponse(['success' => false, 'message' => 'Failed to submit review. Please try again.'], 500);
    }

    jsonResponse(['success' => true, 'message' => 'Review submitted successfully!']);
}

jsonResponse(['success' => false, 'message' => 'Method not allowed.'], 405);
