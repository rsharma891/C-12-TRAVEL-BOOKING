<?php
/**
 * Admin Bookings API
 * TravelMate - View and manage bookings
 * 
 * GET — List all bookings (with user + route info)
 * PUT — Change booking status
 */

require_once '../../config/helpers.php';
requireAdmin();

$mysqli = getDBConnection();

// =============================================
// GET — List bookings
// =============================================
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
    $status = isset($_GET['status']) ? trim($_GET['status']) : '';
    $type = isset($_GET['type']) ? trim($_GET['type']) : '';
    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
    $pagination = paginate($page, 20);

    $conditions = [];
    $params = [];

    if (!empty($status) && in_array($status, ['Pending', 'Confirmed', 'Cancelled'])) {
        $conditions[] = "b.booking_status = ?";
        $params[] = $status;
    }
    
    // Filtering by type in the new schema means checking which ID is NOT NULL
    if (!empty($type)) {
        if ($type === 'cab') $conditions[] = "b.cab_id IS NOT NULL";
        elseif ($type === 'hotel') $conditions[] = "b.hotel_id IS NOT NULL";
        elseif ($type === 'route') $conditions[] = "b.route_id IS NOT NULL";
        elseif ($type === 'train') $conditions[] = "b.train_id IS NOT NULL";
        elseif ($type === 'bus') $conditions[] = "b.bus_id IS NOT NULL";
        elseif ($type === 'flight') $conditions[] = "b.flight_id IS NOT NULL";
    }
    
    if (!empty($search)) {
        $conditions[] = "(b.booking_ref LIKE ? OR u.name LIKE ? OR u.email LIKE ?)";
        $params[] = "%{$search}%";
        $params[] = "%{$search}%";
        $params[] = "%{$search}%";
    }

    $whereClause = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

    // Count
    $typeStr = str_repeat('s', count($params));
    $totalResult = mysqliFetchOne($mysqli, "
        SELECT COUNT(*) as total FROM bookings b
        JOIN users u ON b.user_id = u.user_id
        {$whereClause}
    ", $params, $typeStr);
    $total = $totalResult ? $totalResult['total'] : 0;

    // Fetch
    $query = "
        SELECT b.booking_id, b.booking_ref, b.booking_date, b.passengers, b.total_price, b.booking_status,
               u.name as user_name, u.email as user_email,
               COALESCE(r.source, c.cab_name, h.hotel_name, t.train_name, bus.bus_name, f.airline) as route_name,
               CASE 
                   WHEN b.route_id IS NOT NULL THEN 'route'
                   WHEN b.cab_id IS NOT NULL THEN 'cab'
                   WHEN b.hotel_id IS NOT NULL THEN 'hotel'
                   WHEN b.train_id IS NOT NULL THEN 'train'
                   WHEN b.bus_id IS NOT NULL THEN 'bus'
                   WHEN b.flight_id IS NOT NULL THEN 'flight'
               END as route_type,
               p.payment_status, p.transaction_ref, p.payment_method
        FROM bookings b
        JOIN users u ON b.user_id = u.user_id
        LEFT JOIN routes r ON b.route_id = r.route_id
        LEFT JOIN cabs c ON b.cab_id = c.cab_id
        LEFT JOIN hotels h ON b.hotel_id = h.hotel_id
        LEFT JOIN trains t ON b.train_id = t.id
        LEFT JOIN buses bus ON b.bus_id = bus.id
        LEFT JOIN flights f ON b.flight_id = f.id
        LEFT JOIN payments p ON p.booking_id = b.booking_id
        {$whereClause}
        ORDER BY b.booking_date DESC
        LIMIT ? OFFSET ?
    ";
    
    $typeStr = str_repeat('s', count($params)) . 'ii';
    $bookings = mysqliFetchAll($mysqli, $query, array_merge($params, [$pagination['limit'], $pagination['offset']]), $typeStr);

    jsonResponse([
        'success' => true,
        'data' => $bookings ?: [],
        'pagination' => [
            'total' => intval($total),
            'page' => $pagination['page'],
            'pages' => $total > 0 ? ceil($total / $pagination['limit']) : 1
        ]
    ]);
}

// =============================================
// PUT — Update booking status
// =============================================
if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $input = json_decode(file_get_contents('php://input'), true);

    $bookingId = isset($input['booking_id']) ? intval($input['booking_id']) : 0;
    $status = isset($input['status']) ? trim($input['status']) : '';

    if (!$bookingId || !in_array($status, ['Pending', 'Confirmed', 'Cancelled'])) {
        jsonResponse(['success' => false, 'message' => 'Invalid booking ID or status.'], 400);
    }

    $booking = mysqliFetchOne($mysqli, "SELECT booking_id, booking_status as current_status FROM bookings WHERE booking_id = ?", [$bookingId], 'i');

    if (!$booking) {
        jsonResponse(['success' => false, 'message' => 'Booking not found.'], 404);
    }

    mysqlExecute($mysqli, "UPDATE bookings SET booking_status = ? WHERE booking_id = ?", [$status, $bookingId], 'si');
    
    // Update payment status based on booking status
    if ($status === 'Confirmed') {
        mysqlExecute($mysqli, "UPDATE payments SET payment_status = 'Completed' WHERE booking_id = ?", [$bookingId], 'i');
    } elseif ($status === 'Cancelled') {
        mysqlExecute($mysqli, "UPDATE payments SET payment_status = 'Refunded' WHERE booking_id = ?", [$bookingId], 'i');
    }

    jsonResponse(['success' => true, 'message' => "Booking status updated to {$status}."]);
}

jsonResponse(['success' => false, 'message' => 'Method not allowed.'], 405);
