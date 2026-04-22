<?php
/**
 * Admin Reviews API
 * TravelMate - View and delete reviews
 * 
 * GET    — List all reviews
 * DELETE — Delete a review
 */

require_once '../../config/helpers.php';
requireAdmin();

$mysqli = getDBConnection();

// =============================================
// GET — List reviews
// =============================================
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
    $pagination = paginate($page, 20);

    $totalResult = mysqliFetchOne($mysqli, "SELECT COUNT(*) as total FROM reviews");
    $total = $totalResult ? $totalResult['total'] : 0;

    $reviews = mysqliFetchAll($mysqli, "
        SELECT rv.review_id as id, rv.rating, rv.comment, rv.review_date as created_at, 
               u.name as user_name, u.email as user_email,
               b.booking_ref, 
               COALESCE(r.source, c.cab_name, h.hotel_name, t.train_name, bus.bus_name, f.airline) as route_name,
               CASE 
                   WHEN b.route_id IS NOT NULL THEN 'route'
                   WHEN b.cab_id IS NOT NULL THEN 'cab'
                   WHEN b.hotel_id IS NOT NULL THEN 'hotel'
                   WHEN b.train_id IS NOT NULL THEN 'train'
                   WHEN b.bus_id IS NOT NULL THEN 'bus'
                   WHEN b.flight_id IS NOT NULL THEN 'flight'
               END as route_type
        FROM reviews rv
        JOIN users u ON rv.user_id = u.user_id
        JOIN bookings b ON rv.booking_id = b.booking_id
        LEFT JOIN routes r ON b.route_id = r.route_id
        LEFT JOIN cabs c ON b.cab_id = c.cab_id
        LEFT JOIN hotels h ON b.hotel_id = h.hotel_id
        LEFT JOIN trains t ON b.train_id = t.id
        LEFT JOIN buses bus ON b.bus_id = bus.id
        LEFT JOIN flights f ON b.flight_id = f.id
        ORDER BY rv.review_date DESC
        LIMIT ? OFFSET ?
    ", [$pagination['limit'], $pagination['offset']], 'ii');

    jsonResponse([
        'success' => true,
        'data' => $reviews ?: [],
        'pagination' => [
            'total' => intval($total),
            'page' => $pagination['page'],
            'pages' => $total > 0 ? ceil($total / $pagination['limit']) : 1
        ]
    ]);
}

// =============================================
// DELETE — Delete a review
// =============================================
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Validate CSRF
    $csrfToken = isset($input['csrf_token']) ? $input['csrf_token'] : '';
    validateCSRFToken($csrfToken);

    $id = isset($input['id']) ? intval($input['id']) : 0;

    if (!$id) {
        jsonResponse(['success' => false, 'message' => 'Review ID is required.'], 400);
    }

    mysqlExecute($mysqli, "DELETE FROM reviews WHERE review_id = ?", [$id], 'i');

    if (mysqlAffectedRows($mysqli) === 0) {
        jsonResponse(['success' => false, 'message' => 'Review not found.'], 404);
    }

    jsonResponse(['success' => true, 'message' => 'Review deleted successfully.']);
}

jsonResponse(['success' => false, 'message' => 'Method not allowed.'], 405);
