<?php
/**
 * Admin Buses API
 * TravelMate - CRUD for buses
 */

require_once '../../config/helpers.php';
requireAdmin();

$mysqli = getDBConnection();

// =============================================
// GET — List buses
// =============================================
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
    $pagination = paginate($page, 20);

    $conditions = [];
    $params = [];

    if (!empty($search)) {
        $conditions[] = "(bus_name LIKE ? OR bus_number LIKE ? OR source LIKE ? OR destination LIKE ?)";
        $params[] = "%{$search}%";
        $params[] = "%{$search}%";
        $params[] = "%{$search}%";
        $params[] = "%{$search}%";
    }

    $whereClause = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

    // Count
    $typeStr = str_repeat('s', count($params));
    $totalResult = mysqliFetchOne($mysqli, "SELECT COUNT(*) as total FROM buses {$whereClause}", $params, $typeStr);
    $total = $totalResult ? $totalResult['total'] : 0;

    // Fetch
    $typeStr = str_repeat('s', count($params)) . 'ii';
    $buses = mysqliFetchAll($mysqli, "
        SELECT * FROM buses {$whereClause} 
        ORDER BY id DESC 
        LIMIT ? OFFSET ?
    ", array_merge($params, [$pagination['limit'], $pagination['offset']]), $typeStr);

    jsonResponse([
        'success' => true,
        'data' => $buses ?: [],
        'pagination' => [
            'total' => intval($total),
            'page' => $pagination['page'],
            'pages' => $total > 0 ? ceil($total / $pagination['limit']) : 1
        ]
    ]);
}

// =============================================
// POST — Add new bus
// =============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

    // Validate CSRF
    $csrfToken = isset($input['csrf_token']) ? $input['csrf_token'] : '';
    validateCSRFToken($csrfToken);

    $bus_number = trim($input['bus_number'] ?? '');
    $bus_name = trim($input['bus_name'] ?? '');
    $source = trim($input['source'] ?? '');
    $destination = trim($input['destination'] ?? '');
    $departure_time = $input['departure_time'] ?? null;
    $arrival_time = $input['arrival_time'] ?? null;
    $seat_type = $input['seat_type'] ?? 'AC Seater';
    $price = floatval($input['price'] ?? 0);
    $seats_available = intval($input['seats_available'] ?? 0);

    if (empty($bus_name) || empty($source) || empty($destination) || $price <= 0) {
        jsonResponse(['success' => false, 'message' => 'Bus name, source, destination, and price are required.'], 400);
    }

    mysqlExecute($mysqli, "
        INSERT INTO buses (bus_number, bus_name, source, destination, departure_time, arrival_time, seat_type, price, seats_available)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ", [$bus_number, $bus_name, $source, $destination, $departure_time, $arrival_time, $seat_type, $price, $seats_available], 'sssssssdi');

    jsonResponse(['success' => true, 'message' => 'Bus added successfully!', 'id' => intval(mysqlLastInsertId($mysqli))], 201);
}

// =============================================
// PUT — Update bus
// =============================================
if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $input = json_decode(file_get_contents('php://input'), true);

    // Validate CSRF
    $csrfToken = isset($input['csrf_token']) ? $input['csrf_token'] : '';
    validateCSRFToken($csrfToken);

    $id = intval($input['id'] ?? 0);

    if (!$id) jsonResponse(['success' => false, 'message' => 'Bus ID is required.'], 400);

    $fields = [];
    $params = [];
    $allowedFields = ['bus_number', 'bus_name', 'source', 'destination', 'departure_time', 'arrival_time', 'seat_type', 'price', 'seats_available'];

    foreach ($allowedFields as $field) {
        if (isset($input[$field])) {
            $fields[] = "{$field} = ?";
            $params[] = $input[$field];
        }
    }

    if (empty($fields)) jsonResponse(['success' => false, 'message' => 'No fields to update.'], 400);

    $params[] = $id;
    $typeStr = str_repeat('s', count($fields)) . 'i';
    mysqlExecute($mysqli, "UPDATE buses SET " . implode(', ', $fields) . " WHERE id = ?", $params, $typeStr);

    jsonResponse(['success' => true, 'message' => 'Bus updated successfully.']);
}

// =============================================
// DELETE — Delete bus
// =============================================
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $input = json_decode(file_get_contents('php://input'), true);

    // Validate CSRF
    $csrfToken = isset($input['csrf_token']) ? $input['csrf_token'] : '';
    validateCSRFToken($csrfToken);

    $id = intval($input['id'] ?? $_GET['id'] ?? 0);

    if (!$id) jsonResponse(['success' => false, 'message' => 'Bus ID is required.'], 400);

    mysqlExecute($mysqli, "DELETE FROM buses WHERE id = ?", [$id], 'i');

    if (mysqlAffectedRows($mysqli) === 0) jsonResponse(['success' => false, 'message' => 'Bus not found.'], 404);

    jsonResponse(['success' => true, 'message' => 'Bus deleted successfully.']);
}

jsonResponse(['success' => false, 'message' => 'Method not allowed.'], 405);
