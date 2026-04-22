<?php
/**
 * Admin Users API
 * TravelMate - User management (list, block/unblock)
 * 
 * GET  /api/admin/users.php         — List all users (paginated)
 * PUT  /api/admin/users.php         — Block/Unblock a user
 */

require_once '../../config/helpers.php';
requireAdmin();

$mysqli = getDBConnection();

// =============================================
// GET — List users
// =============================================
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
    $pagination = paginate($page, 20);

    $conditions = ["role = 'user'"];
    $params = [];

    if (!empty($search)) {
        $conditions[] = "(name LIKE ? OR email LIKE ?)";
        $params[] = "%{$search}%";
        $params[] = "%{$search}%";
    }

    $whereClause = 'WHERE ' . implode(' AND ', $conditions);

    // Count
    $typeStr = str_repeat('s', count($params));
    $totalResult = mysqliFetchOne($mysqli, "SELECT COUNT(*) as total FROM users {$whereClause}", $params, $typeStr);
    $total = $totalResult ? $totalResult['total'] : 0;

    // Fetch
    $typeStr = str_repeat('s', count($params)) . 'ii';
    $users = mysqliFetchAll($mysqli, "
        SELECT user_id as id, name, email, phone, role, 'active' as status, created_at 
        FROM users {$whereClause} 
        ORDER BY created_at DESC 
        LIMIT ? OFFSET ?
    ", array_merge($params, [$pagination['limit'], $pagination['offset']]), $typeStr);

    jsonResponse([
        'success' => true,
        'data' => $users ?: [],
        'pagination' => [
            'total' => intval($total),
            'page' => $pagination['page'],
            'pages' => $total > 0 ? ceil($total / $pagination['limit']) : 1
        ]
    ]);
}

// =============================================
// POST — Create user
// =============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);

    $name = trim($input['name'] ?? '');
    $email = trim($input['email'] ?? '');
    $password = $input['password'] ?? '';
    $phone = trim($input['phone'] ?? '');

    if (empty($name) || empty($email) || empty($password)) {
        jsonResponse(['success' => false, 'message' => 'Name, Email, and Password are required.'], 400);
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonResponse(['success' => false, 'message' => 'Invalid email format.'], 400);
    }

    // Check if email exists
    $existing = mysqliFetchOne($mysqli, "SELECT user_id FROM users WHERE email = ?", [$email], 's');
    if ($existing) {
        jsonResponse(['success' => false, 'message' => 'Email already registered.'], 409);
    }

    mysqlExecute($mysqli, "INSERT INTO users (name, email, password, phone, role) VALUES (?, ?, ?, ?, 'user')", [$name, $email, $password, $phone], 'ssss');

    jsonResponse(['success' => true, 'message' => 'User created successfully.', 'user_id' => mysqlLastInsertId($mysqli)]);
}

// =============================================
// PUT — Update user (status or info)
// =============================================
if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $input = json_decode(file_get_contents('php://input'), true);

    $userId = isset($input['user_id']) ? intval($input['user_id']) : 0;
    
    // Check if it's just a status toggle or a full update
    if (isset($input['status']) && count($input) === 2) {
        $status = trim($input['status']);
        if (!in_array($status, ['active', 'blocked'])) {
            jsonResponse(['success' => false, 'message' => 'Invalid status.'], 400);
        }

        if ($userId === $_SESSION['user_id']) {
            jsonResponse(['success' => false, 'message' => 'You cannot block yourself.'], 400);
        }

        // Status column doesn't exist in travelmate_db, skip status update
        jsonResponse(['success' => false, 'message' => 'Status management not available in current schema.'], 400);
    } else {
        // Full update
        $name = trim($input['name'] ?? '');
        $email = trim($input['email'] ?? '');
        $phone = trim($input['phone'] ?? '');
        $password = trim($input['password'] ?? '');

        if (empty($name) || empty($email)) {
            jsonResponse(['success' => false, 'message' => 'Name and Email are required.'], 400);
        }

        if (!empty($password)) {
            mysqlExecute($mysqli, "UPDATE users SET name = ?, email = ?, phone = ?, password = ? WHERE user_id = ? AND role = 'user'", [$name, $email, $phone, $password, $userId], 'ssssi');
        } else {
            mysqlExecute($mysqli, "UPDATE users SET name = ?, email = ?, phone = ? WHERE user_id = ? AND role = 'user'", [$name, $email, $phone, $userId], 'sssi');
        }
    }

    jsonResponse(['success' => true, 'message' => 'User updated successfully.']);
}

// =============================================
// DELETE — Delete user
// =============================================
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $input = json_decode(file_get_contents('php://input'), true);
    $userId = isset($input['user_id']) ? intval($input['user_id']) : 0;

    if (!$userId) {
        jsonResponse(['success' => false, 'message' => 'User ID required.'], 400);
    }

    if ($userId === $_SESSION['user_id']) {
        jsonResponse(['success' => false, 'message' => 'You cannot delete yourself.'], 400);
    }

    mysqlExecute($mysqli, "DELETE FROM users WHERE user_id = ? AND role = 'user'", [$userId], 'i');

    if (mysqlAffectedRows($mysqli) === 0) {
        jsonResponse(['success' => false, 'message' => 'User not found or is an admin.'], 404);
    }

    jsonResponse(['success' => true, 'message' => 'User deleted successfully.']);
}

jsonResponse(['success' => false, 'message' => 'Method not allowed.'], 405);
