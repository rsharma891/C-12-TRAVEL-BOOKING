<?php
/**
 * Admin Reports API
 * TravelMate - Dashboard stats, revenue, booking distribution
 * 
 * GET /api/admin/reports.php
 * Params: action = stats | revenue | distribution
 * 
 * Revenue is ALWAYS calculated from payments table (status='Success')
 */

require_once '../../config/helpers.php';
requireAdmin();

$mysqli = getDBConnection();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(['success' => false, 'message' => 'Method not allowed.'], 405);
}

$action = isset($_GET['action']) ? trim($_GET['action']) : 'stats';

// =============================================
// Dashboard Stats (overview counts)
// =============================================
if ($action === 'stats') {
    // Total users (non-admin)
    $totalUsers = mysqlFetchValue($mysqli, "SELECT COUNT(*) FROM users WHERE role = 'user'");

    // Total bookings
    $totalBookings = mysqlFetchValue($mysqli, "SELECT COUNT(*) FROM bookings");

    // Total Inventory Items (Trains + Buses + Flights + Cabs + Hotels)
    $totalInventory = mysqlFetchValue($mysqli, "SELECT (SELECT COUNT(*) FROM trains) + (SELECT COUNT(*) FROM buses) + (SELECT COUNT(*) FROM flights) + (SELECT COUNT(*) FROM cabs) + (SELECT COUNT(*) FROM hotels)");

    // Revenue - Simply sum all confirmed bookings
    $totalRevenue = mysqlFetchValue($mysqli, "SELECT COALESCE(SUM(total_price), 0) FROM bookings WHERE booking_status = 'Confirmed'");
    
    error_log("Revenue from confirmed bookings: $totalRevenue");

    // Recent bookings (last 5)
    $recentBookings = mysqliFetchAll($mysqli, "
        SELECT b.booking_id as id, b.booking_ref, b.total_price, b.booking_status as status, b.booking_date as created_at,
               u.name as user_name,
               CASE 
                   WHEN b.route_id IS NOT NULL THEN 'Route'
                   WHEN b.cab_id IS NOT NULL THEN 'Cab'
                   WHEN b.hotel_id IS NOT NULL THEN 'Hotel'
                   ELSE 'Other'
               END as route_type,
               COALESCE(
                   (SELECT name FROM routes WHERE route_id = b.route_id),
                   (SELECT cab_name FROM cabs WHERE cab_id = b.cab_id),
                   (SELECT hotel_name FROM hotels WHERE hotel_id = b.hotel_id),
                   'N/A'
               ) as route_name
        FROM bookings b
        JOIN users u ON b.user_id = u.user_id
        ORDER BY b.booking_date DESC
        LIMIT 5
    ");

    jsonResponse([
        'success' => true,
        'data' => [
            'total_users' => intval($totalUsers),
            'total_bookings' => intval($totalBookings),
            'total_routes' => intval($totalInventory),
            'total_revenue' => floatval($totalRevenue),
            'recent_bookings' => $recentBookings ?: []
        ]
    ]);
}

// =============================================
// Monthly Revenue (for charts)
// =============================================
if ($action === 'revenue') {
    $monthly = mysqliFetchAll($mysqli, "
        SELECT 
            DATE_FORMAT(booking_date, '%Y-%m') as month,
            SUM(total_price) as revenue,
            COUNT(*) as transactions
        FROM bookings 
        WHERE booking_status = 'Confirmed'
        GROUP BY DATE_FORMAT(booking_date, '%Y-%m')
        ORDER BY month DESC
        LIMIT 12
    ");

    jsonResponse([
        'success' => true,
        'data' => array_reverse($monthly ?: [])
    ]);
}

// =============================================
// Booking Distribution (by type)
// =============================================
if ($action === 'distribution') {
    $distribution = mysqliFetchAll($mysqli, "
        SELECT 
            CASE 
                WHEN train_id IS NOT NULL THEN 'Train'
                WHEN bus_id IS NOT NULL THEN 'Bus'
                WHEN flight_id IS NOT NULL THEN 'Flight'
                WHEN cab_id IS NOT NULL THEN 'Cab'
                WHEN hotel_id IS NOT NULL THEN 'Hotel'
                WHEN route_id IS NOT NULL THEN 'Route'
                ELSE 'Other'
            END as type,
            COUNT(*) as count
        FROM bookings 
        WHERE booking_status = 'Confirmed'
        GROUP BY type
        HAVING count > 0
    ");

    jsonResponse([
        'success' => true,
        'data' => $distribution ?: []
    ]);
}

jsonResponse(['success' => false, 'message' => 'Invalid action.'], 400);
