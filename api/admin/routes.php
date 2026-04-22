<?php
/**
 * Admin Routes API
 * TravelMate - Full CRUD for routes (trains, buses, flights, cabs, hotels)
 * 
 * GET    — List routes (filterable by type)
 * POST   — Add new route
 * PUT    — Update route
 * DELETE — Delete route
 */

require_once '../../config/helpers.php';
requireAdmin();

$mysqli = getDBConnection();

// =============================================
// GET — List routes
// =============================================
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $type = isset($_GET['type']) ? trim($_GET['type']) : '';
    $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
    $pagination = paginate($page, 20);

    $conditions = [];
    $params = [];

    $validTypes = ['train', 'bus', 'flight', 'cab', 'hotel'];
    if (!empty($type) && in_array($type, $validTypes)) {
        $conditions[] = "type = ?";
        $params[] = $type;
    }

    if (!empty($search)) {
        $conditions[] = "(name LIKE ? OR source LIKE ? OR destination LIKE ?)";
        $params[] = "%{$search}%";
        $params[] = "%{$search}%";
        $params[] = "%{$search}%";
    }

    $whereClause = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

    // Count
    $typeStr = str_repeat('s', count($params));
    $totalResult = mysqliFetchOne($mysqli, "SELECT COUNT(*) as total FROM routes {$whereClause}", $params, $typeStr);
    $total = $totalResult ? $totalResult['total'] : 0;

    // Fetch
    $typeStr = str_repeat('s', count($params)) . 'ii';
    $routes = mysqliFetchAll($mysqli, "
        SELECT * FROM routes {$whereClause} 
        ORDER BY type, created_at DESC 
        LIMIT ? OFFSET ?
    ", array_merge($params, [$pagination['limit'], $pagination['offset']]), $typeStr);

    // Parse JSON details
    if (is_array($routes)) {
        foreach ($routes as &$route) {
            if (isset($route['details']) && is_string($route['details'])) {
                $route['details'] = json_decode($route['details'], true);
            }
        }
    }

    jsonResponse([
        'success' => true,
        'data' => $routes ?: [],
        'pagination' => [
            'total' => intval($total),
            'page' => $pagination['page'],
            'pages' => $total > 0 ? ceil($total / $pagination['limit']) : 1
        ]
    ]);
}

// =============================================
// POST — Add new route
// =============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

    // Validate CSRF
    $csrfToken = isset($input['csrf_token']) ? $input['csrf_token'] : '';
    validateCSRFToken($csrfToken);

    $type = isset($input['type']) ? trim($input['type']) : '';
    $name = isset($input['name']) ? trim($input['name']) : '';
    $source = isset($input['source']) ? trim($input['source']) : '';
    $destination = isset($input['destination']) ? trim($input['destination']) : null;
    $departureTime = isset($input['departure_time']) ? trim($input['departure_time']) : null;
    $arrivalTime = isset($input['arrival_time']) ? trim($input['arrival_time']) : null;
    $price = isset($input['price']) ? floatval($input['price']) : 0;
    $availableSeats = isset($input['available_seats']) ? intval($input['available_seats']) : 10;
    $image = isset($input['image']) ? trim($input['image']) : '';
    $description = isset($input['description']) ? trim($input['description']) : '';
    $details = isset($input['details']) ? $input['details'] : null;

    // Validate
    $validTypes = ['train', 'bus', 'flight', 'cab', 'hotel'];
    if (!in_array($type, $validTypes)) {
        jsonResponse(['success' => false, 'message' => 'Invalid route type.'], 400);
    }
    if (empty($name) || empty($source) || $price <= 0) {
        jsonResponse(['success' => false, 'message' => 'Name, source, and price are required.'], 400);
    }

    // Hotels don't need destination
    if ($type === 'hotel') {
        $destination = null;
        $departureTime = null;
        $arrivalTime = null;
    }

    $detailsJson = $details ? json_encode($details) : null;

    mysqlExecute($mysqli, "
        INSERT INTO routes (type, name, source, destination, departure_time, arrival_time, price, available_seats, image, description, details)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ", [$type, $name, $source, $destination, $departureTime, $arrivalTime, $price, $availableSeats, $image, $description, $detailsJson], 'ssssssdisss');

    jsonResponse(['success' => true, 'message' => 'Route added successfully!', 'id' => intval(mysqlLastInsertId($mysqli))], 201);
}

// =============================================
// PUT — Update route
// =============================================
if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $input = json_decode(file_get_contents('php://input'), true);

    // Validate CSRF
    $csrfToken = isset($input['csrf_token']) ? $input['csrf_token'] : '';
    validateCSRFToken($csrfToken);

    $id = isset($input['id']) ? intval($input['id']) : 0;
    if (!$id) {
        jsonResponse(['success' => false, 'message' => 'Route ID is required.'], 400);
    }

    // Build dynamic SET clause
    $fields = [];
    $params = [];
    $allowedFields = ['name', 'source', 'destination', 'departure_time', 'arrival_time', 'price', 'available_seats', 'image', 'description'];

    foreach ($allowedFields as $field) {
        if (isset($input[$field])) {
            $fields[] = "{$field} = ?";
            $params[] = $input[$field];
        }
    }

    if (isset($input['details'])) {
        $fields[] = "details = ?";
        $params[] = json_encode($input['details']);
    }

    if (empty($fields)) {
        jsonResponse(['success' => false, 'message' => 'No fields to update.'], 400);
    }

    $params[] = $id;
    $typeStr = str_repeat('s', count($fields)) . 'i';
    mysqlExecute($mysqli, "UPDATE routes SET " . implode(', ', $fields) . " WHERE id = ?", $params, $typeStr);

    jsonResponse(['success' => true, 'message' => 'Route updated successfully.']);
}

// =============================================
// DELETE — Delete route
// =============================================
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Validate CSRF
    $csrfToken = $input['csrf_token'] ?? $_GET['csrf_token'] ?? '';
    validateCSRFToken($csrfToken);

    $id = isset($input['id']) ? intval($input['id']) : 0;

    if (!$id) {
        jsonResponse(['success' => false, 'message' => 'Route ID is required.'], 400);
    }

    mysqlExecute($mysqli, "DELETE FROM routes WHERE id = ?", [$id], 'i');

    if (mysqlAffectedRows($mysqli) === 0) {
        jsonResponse(['success' => false, 'message' => 'Route not found.'], 404);
    }

    jsonResponse(['success' => true, 'message' => 'Route deleted successfully.']);
}

jsonResponse(['success' => false, 'message' => 'Method not allowed.'], 405);
