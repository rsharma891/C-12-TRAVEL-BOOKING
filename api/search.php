<?php
/**
 * Search API — TravelMate
 * GET /api/search.php?type=route&source=abc&destination=xyz
 * GET /api/search.php?type=cab
 * GET /api/search.php?type=hotel&location=xyz
 */

error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json');

require_once '../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(['success' => false, 'message' => 'Method not allowed.'], 405);
}

$mysqli = getDBConnection();

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$type = isset($_GET['type']) ? trim($_GET['type']) : '';
$source = isset($_GET['source']) ? trim($_GET['source']) : '';
$destination = isset($_GET['destination']) ? trim($_GET['destination']) : '';
$location = isset($_GET['location']) ? trim($_GET['location']) : '';
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$pagination = paginate($page, 8);

// Helper to provide fallbacks
$images = [
    'cab' => 'https://images.unsplash.com/photo-1549317661-bd32c8ce0db2?w=800&q=80',
    'hotel' => 'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=800&q=80',
    'route' => 'https://images.unsplash.com/photo-1474487548417-781cb71495f3?w=800&q=80'
];

if (!empty($type) && !in_array($type, ['route', 'cab', 'hotel', 'train', 'bus', 'flight'])) {
    jsonResponse(['success' => false, 'message' => 'Invalid search type.'], 400);
}

// Single item fetch (needs type and id, or we guess)
if ($id > 0) {
    // Try to determine type if not provided
    if (empty($type)) {
        $typeResult = mysqliFetchOne($mysqli, "SELECT 'hotel' as type FROM hotels WHERE hotel_id = ? UNION SELECT 'cab' FROM cabs WHERE cab_id = ? UNION SELECT 'train' FROM trains WHERE id = ? UNION SELECT 'route' FROM routes WHERE route_id = ?", [$id, $id, $id, $id], 'iiii');
        $type = $typeResult ? $typeResult['type'] : 'route';
    }
    
    if ($type === 'cab') {
        $result = mysqliFetchOne($mysqli, "SELECT cab_id as id, cab_name as name, driver_name, '' as source, '' as destination, price_per_km as price, available_status as available_seats, image, (SELECT AVG(rating) FROM reviews WHERE cab_id = c.cab_id) as rating_value, (SELECT COUNT(*) FROM reviews WHERE cab_id = c.cab_id) as review_count FROM cabs c WHERE cab_id = ? LIMIT 1", [$id], 'i');
    } elseif ($type === 'train') {
        $result = mysqliFetchOne($mysqli, "SELECT id, train_name as name, source, destination, departure_time, arrival_time, seat_type, price, seats_available as available_seats, train_number, (SELECT AVG(rating) FROM reviews WHERE train_id = t.id) as rating_value, (SELECT COUNT(*) FROM reviews WHERE train_id = t.id) as review_count FROM trains t WHERE id = ? LIMIT 1", [$id], 'i');
    } elseif ($type === 'bus') {
        $result = mysqliFetchOne($mysqli, "SELECT id, bus_name as name, source, destination, departure_time, arrival_time, seat_type, price, seats_available as available_seats, bus_number, (SELECT AVG(rating) FROM reviews WHERE bus_id = b.id) as rating_value, (SELECT COUNT(*) FROM reviews WHERE bus_id = b.id) as review_count FROM buses b WHERE id = ? LIMIT 1", [$id], 'i');
    } elseif ($type === 'flight') {
        $result = mysqliFetchOne($mysqli, "SELECT id, airline as name, source, destination, departure_time, arrival_time, seat_type, price, seats_available as available_seats, flight_number, (SELECT AVG(rating) FROM reviews WHERE flight_id = f.id) as rating_value, (SELECT COUNT(*) FROM reviews WHERE flight_id = f.id) as review_count FROM flights f WHERE id = ? LIMIT 1", [$id], 'i');
    } elseif ($type === 'hotel') {
        $result = mysqliFetchOne($mysqli, "SELECT hotel_id as id, hotel_name as name, location as source, '' as destination, description, price_per_night as price, available_rooms as available_seats, (SELECT AVG(rating) FROM reviews WHERE hotel_id = h.hotel_id) as rating_value, (SELECT COUNT(*) FROM reviews WHERE hotel_id = h.hotel_id) as review_count, image FROM hotels h WHERE hotel_id = ? LIMIT 1", [$id], 'i');
    } else {
        $result = mysqliFetchOne($mysqli, "SELECT route_id as id, CONCAT(source, ' to ', destination) as name, source, destination, distance, duration, 0 as price, 100 as available_seats, (SELECT AVG(rating) FROM reviews WHERE route_id = r.route_id) as rating_value, (SELECT COUNT(*) FROM reviews WHERE route_id = r.route_id) as review_count FROM routes r WHERE route_id = ? LIMIT 1", [$id], 'i');
    }
    
    if ($result) {
        if (empty($result['image'])) $result['image'] = $images[$type];
        $result['rating_value'] = $result['rating_value'] ? round(floatval($result['rating_value']), 1) : 4.5;
        $result['review_count'] = intval($result['review_count']);
        $result['details'] = [];
        jsonResponse(['success' => true, 'data' => $result]);
    } else {
        jsonResponse(['success' => false, 'message' => 'Item not found.'], 404);
    }
}

// Search
$tables = ['route' => 'routes', 'cab' => 'cabs', 'train' => 'trains', 'bus' => 'buses', 'flight' => 'flights', 'hotel' => 'hotels'];
$table = $tables[$type] ?? 'routes';
$conditions = [];
$params = [];

if (in_array($type, ['route', 'train', 'bus', 'flight'])) {
    if (!empty($source)) { $conditions[] = "source LIKE ?"; $params[] = "%{$source}%"; }
    if (!empty($destination)) { $conditions[] = "destination LIKE ?"; $params[] = "%{$destination}%"; }
    $seatType = isset($_GET['seat_type']) ? trim($_GET['seat_type']) : '';
    if (!empty($seatType)) { $conditions[] = "seat_type = ?"; $params[] = $seatType; }
} elseif ($type === 'hotel') {
    if (!empty($location)) { $conditions[] = "location LIKE ?"; $params[] = "%{$location}%"; }
    if (empty($location) && !empty($source)) { $conditions[] = "location LIKE ?"; $params[] = "%{$source}%"; }
}

$where = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

$totalResult = mysqliFetchOne($mysqli, "SELECT COUNT(*) as total FROM {$table} {$where}", $params, str_repeat('s', count($params)));
$total = $totalResult ? $totalResult['total'] : 0;

if ($type === 'route') {
    $query = "SELECT route_id as id, CONCAT(source, ' to ', destination) as name, source, destination, distance, duration, 0 as price, 100 as available_seats, (SELECT AVG(rating) FROM reviews WHERE route_id = routes.route_id) as rating_value, (SELECT COUNT(*) FROM reviews WHERE route_id = routes.route_id) as review_count FROM routes {$where} LIMIT ? OFFSET ?";
} elseif ($type === 'cab') {
    $query = "SELECT cab_id as id, cab_name as name, driver_name, '' as source, '' as destination, price_per_km as price, available_status as available_seats, image, (SELECT AVG(rating) FROM reviews WHERE cab_id = cabs.cab_id) as rating_value, (SELECT COUNT(*) FROM reviews WHERE cab_id = cabs.cab_id) as review_count FROM cabs {$where} LIMIT ? OFFSET ?";
} elseif ($type === 'train') {
    $query = "SELECT id, train_name as name, source, destination, departure_time, arrival_time, seat_type, price, seats_available as available_seats, train_number, (SELECT AVG(rating) FROM reviews WHERE train_id = trains.id) as rating_value, (SELECT COUNT(*) FROM reviews WHERE train_id = trains.id) as review_count FROM trains {$where} LIMIT ? OFFSET ?";
} elseif ($type === 'bus') {
    $query = "SELECT id, bus_name as name, source, destination, departure_time, arrival_time, seat_type, price, seats_available as available_seats, bus_number, (SELECT AVG(rating) FROM reviews WHERE bus_id = buses.id) as rating_value, (SELECT COUNT(*) FROM reviews WHERE bus_id = buses.id) as review_count FROM buses {$where} LIMIT ? OFFSET ?";
} elseif ($type === 'flight') {
    $query = "SELECT id, airline as name, source, destination, departure_time, arrival_time, seat_type, price, seats_available as available_seats, flight_number, (SELECT AVG(rating) FROM reviews WHERE flight_id = flights.id) as rating_value, (SELECT COUNT(*) FROM reviews WHERE flight_id = flights.id) as review_count FROM flights {$where} LIMIT ? OFFSET ?";
} elseif ($type === 'hotel') {
    $query = "SELECT hotel_id as id, hotel_name as name, location as source, '' as destination, price_per_night as price, (SELECT AVG(rating) FROM reviews WHERE hotel_id = hotels.hotel_id) as rating_value, (SELECT COUNT(*) FROM reviews WHERE hotel_id = hotels.hotel_id) as review_count, image, description, available_rooms as available_seats FROM hotels {$where} LIMIT ? OFFSET ?";
}

$typeStr = str_repeat('s', count($params)) . 'ii';
$results = mysqliFetchAll($mysqli, $query, array_merge($params, [$pagination['limit'], $pagination['offset']]), $typeStr);

if (is_array($results)) {
    foreach ($results as &$row) {
        if (empty($row['image'])) {
            $row['image'] = $images[$type];
        }
        $row['rating_value'] = $row['rating_value'] ? round(floatval($row['rating_value']), 1) : 4.5;
        $row['rating_stars'] = renderRatingStars($row['rating_value']);
        $row['review_count'] = intval($row['review_count']);
    }
} else {
    $results = [];
}

jsonResponse([
    'success' => true,
    'data' => $results ?: [],
    'pagination' => [
        'total' => intval($total),
        'page' => $pagination['page'],
        'limit' => $pagination['limit'],
        'pages' => $total > 0 ? ceil($total / $pagination['limit']) : 1
    ]
]);
