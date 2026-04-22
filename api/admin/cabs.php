<?php
/**
 * Admin Cabs API
 * TravelMate - CRUD for cabs
 */

require_once '../../config/helpers.php';
requireAdmin();

$mysqli = getDBConnection();

// =============================================
// GET — List cabs
// =============================================
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
    $pagination = paginate($page, 20);

    $conditions = [];
    $params = [];

    if (!empty($search)) {
        $conditions[] = "(cab_name LIKE ? OR driver_name LIKE ?)";
        $params[] = "%{$search}%";
        $params[] = "%{$search}%";
    }

    $whereClause = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

    // Count
    $typeStr = str_repeat('s', count($params));
    $totalResult = mysqliFetchOne($mysqli, "SELECT COUNT(*) as total FROM cabs {$whereClause}", $params, $typeStr);
    $total = $totalResult ? $totalResult['total'] : 0;

    // Fetch
    $typeStr = str_repeat('s', count($params)) . 'ii';
    $cabs = mysqliFetchAll($mysqli, "
        SELECT cab_id as id, cab_name, driver_name, price_per_km, available_status, image 
        FROM cabs {$whereClause} 
        ORDER BY cab_id DESC 
        LIMIT ? OFFSET ?
    ", array_merge($params, [$pagination['limit'], $pagination['offset']]), $typeStr);

    jsonResponse([
        'success' => true,
        'data' => $cabs ?: [],
        'pagination' => [
            'total' => intval($total),
            'page' => $pagination['page'],
            'pages' => $total > 0 ? ceil($total / $pagination['limit']) : 1
        ]
    ]);
}

// =============================================
// POST — Add new cab
// =============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

    // Validate CSRF
    $csrfToken = isset($input['csrf_token']) ? $input['csrf_token'] : '';
    validateCSRFToken($csrfToken);

    $cab_name = trim($input['cab_name'] ?? '');
    $driver_name = trim($input['driver_name'] ?? '');
    $price_per_km = floatval($input['price_per_km'] ?? 0);
    $available_status = intval($input['available_status'] ?? 1);
    $image = trim($input['image'] ?? '');

    if (empty($cab_name) || empty($driver_name) || $price_per_km <= 0) {
        jsonResponse(['success' => false, 'message' => 'Cab name, driver name, and price per KM are required.'], 400);
    }

    mysqlExecute($mysqli, "
        INSERT INTO cabs (cab_name, driver_name, price_per_km, available_status, image)
        VALUES (?, ?, ?, ?, ?)
    ", [$cab_name, $driver_name, $price_per_km, $available_status, $image], 'ssdis');

    jsonResponse(['success' => true, 'message' => 'Cab added successfully!', 'id' => intval(mysqlLastInsertId($mysqli))], 201);
}

// =============================================
// PUT — Update cab
// =============================================
if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $input = json_decode(file_get_contents('php://input'), true);

    // Validate CSRF
    $csrfToken = isset($input['csrf_token']) ? $input['csrf_token'] : '';
    validateCSRFToken($csrfToken);

    $id = intval($input['id'] ?? 0);

    if (!$id) jsonResponse(['success' => false, 'message' => 'Cab ID is required.'], 400);

    $fields = [];
    $params = [];
    $allowedFields = ['cab_name', 'driver_name', 'price_per_km', 'available_status', 'image'];

    foreach ($allowedFields as $field) {
        if (isset($input[$field])) {
            $fields[] = "{$field} = ?";
            $params[] = $input[$field];
        }
    }

    if (empty($fields)) jsonResponse(['success' => false, 'message' => 'No fields to update.'], 400);

    $params[] = $id;
    $typeStr = str_repeat('s', count($fields)) . 'i';
    mysqlExecute($mysqli, "UPDATE cabs SET " . implode(', ', $fields) . " WHERE cab_id = ?", $params, $typeStr);

    jsonResponse(['success' => true, 'message' => 'Cab updated successfully.']);
}

// =============================================
// DELETE — Delete cab
// =============================================
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $input = json_decode(file_get_contents('php://input'), true);

    // Validate CSRF
    $csrfToken = isset($input['csrf_token']) ? $input['csrf_token'] : '';
    validateCSRFToken($csrfToken);

    $id = intval($input['id'] ?? $_GET['id'] ?? 0);

    if (!$id) jsonResponse(['success' => false, 'message' => 'Cab ID is required.'], 400);

    mysqlExecute($mysqli, "DELETE FROM cabs WHERE cab_id = ?", [$id], 'i');

    if (mysqlAffectedRows($mysqli) === 0) jsonResponse(['success' => false, 'message' => 'Cab not found.'], 404);

    jsonResponse(['success' => true, 'message' => 'Cab deleted successfully.']);
}

jsonResponse(['success' => false, 'message' => 'Method not allowed.'], 405);
