<?php
/**
 * Admin Trains API
 * TravelMate - CRUD for trains
 */

require_once '../../config/helpers.php';
requireAdmin();

$mysqli = getDBConnection();

// =============================================
// GET — List trains
// =============================================
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
    $pagination = paginate($page, 20);

    $conditions = [];
    $params = [];

    if (!empty($search)) {
        $conditions[] = "(train_name LIKE ? OR train_number LIKE ? OR source LIKE ? OR destination LIKE ?)";
        $params[] = "%{$search}%";
        $params[] = "%{$search}%";
        $params[] = "%{$search}%";
        $params[] = "%{$search}%";
    }

    $whereClause = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

    // Count
    $typeStr = str_repeat('s', count($params));
    $totalResult = mysqliFetchOne($mysqli, "SELECT COUNT(*) as total FROM trains {$whereClause}", $params, $typeStr);
    $total = $totalResult ? $totalResult['total'] : 0;

    // Fetch
    $typeStr = str_repeat('s', count($params)) . 'ii';
    $trains = mysqliFetchAll($mysqli, "
        SELECT * FROM trains {$whereClause} 
        ORDER BY id DESC 
        LIMIT ? OFFSET ?
    ", array_merge($params, [$pagination['limit'], $pagination['offset']]), $typeStr);

    jsonResponse([
        'success' => true,
        'data' => $trains ?: [],
        'pagination' => [
            'total' => intval($total),
            'page' => $pagination['page'],
            'pages' => $total > 0 ? ceil($total / $pagination['limit']) : 1
        ]
    ]);
}

// =============================================
// POST — Add new train
// =============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

    // Validate CSRF
    $csrfToken = isset($input['csrf_token']) ? $input['csrf_token'] : '';
    validateCSRFToken($csrfToken);

    $train_number = trim($input['train_number'] ?? '');
    $train_name = trim($input['train_name'] ?? '');
    $source = trim($input['source'] ?? '');
    $destination = trim($input['destination'] ?? '');
    $departure_time = $input['departure_time'] ?? null;
    $arrival_time = $input['arrival_time'] ?? null;
    $seat_type = $input['seat_type'] ?? 'Sleeper';
    $price = floatval($input['price'] ?? 0);
    $seats_available = intval($input['seats_available'] ?? 0);

    if (empty($train_name) || empty($source) || empty($destination) || $price <= 0) {
        jsonResponse(['success' => false, 'message' => 'Train name, source, destination, and price are required.'], 400);
    }

    mysqlExecute($mysqli, "
        INSERT INTO trains (train_number, train_name, source, destination, departure_time, arrival_time, seat_type, price, seats_available)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ", [$train_number, $train_name, $source, $destination, $departure_time, $arrival_time, $seat_type, $price, $seats_available], 'sssssssdi');

    jsonResponse(['success' => true, 'message' => 'Train added successfully!', 'id' => intval(mysqlLastInsertId($mysqli))], 201);
}

// =============================================
// PUT — Update train
// =============================================
if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $input = json_decode(file_get_contents('php://input'), true);

    // Validate CSRF
    $csrfToken = isset($input['csrf_token']) ? $input['csrf_token'] : '';
    validateCSRFToken($csrfToken);

    $id = intval($input['id'] ?? 0);

    if (!$id) jsonResponse(['success' => false, 'message' => 'Train ID is required.'], 400);

    $fields = [];
    $params = [];
    $allowedFields = ['train_number', 'train_name', 'source', 'destination', 'departure_time', 'arrival_time', 'seat_type', 'price', 'seats_available'];

    foreach ($allowedFields as $field) {
        if (isset($input[$field])) {
            $fields[] = "{$field} = ?";
            $params[] = $input[$field];
        }
    }

    if (empty($fields)) jsonResponse(['success' => false, 'message' => 'No fields to update.'], 400);

    $params[] = $id;
    $typeStr = str_repeat('s', count($fields)) . 'i';
    mysqlExecute($mysqli, "UPDATE trains SET " . implode(', ', $fields) . " WHERE id = ?", $params, $typeStr);

    jsonResponse(['success' => true, 'message' => 'Train updated successfully.']);
}

// =============================================
// DELETE — Delete train
// =============================================
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $input = json_decode(file_get_contents('php://input'), true);

    // Validate CSRF
    $csrfToken = isset($input['csrf_token']) ? $input['csrf_token'] : '';
    validateCSRFToken($csrfToken);

    $id = intval($input['id'] ?? $_GET['id'] ?? 0);

    if (!$id) jsonResponse(['success' => false, 'message' => 'Train ID is required.'], 400);

    mysqlExecute($mysqli, "DELETE FROM trains WHERE id = ?", [$id], 'i');

    if (mysqlAffectedRows($mysqli) === 0) jsonResponse(['success' => false, 'message' => 'Train not found.'], 404);

    jsonResponse(['success' => true, 'message' => 'Train deleted successfully.']);
}

jsonResponse(['success' => false, 'message' => 'Method not allowed.'], 405);
