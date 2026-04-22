<?php
/**
 * Admin API: Manage Guest Pages Content
 * Handles CRUD for `guest_pages` table
 */
require_once '../../config/helpers.php';
requireAdmin();

$mysqli = getDBConnection();

$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

if ($method === 'GET') {
    // Read
    $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
    $pageNameFilter = isset($_GET['page_name']) ? trim($_GET['page_name']) : '';
    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
    
    $p = paginate($page, 20);
    $limit = $p['limit'];
    $offset = $p['offset'];
    
    $where = [];
    $params = [];
    $types = '';
    
    if ($pageNameFilter) {
        $where[] = "page_name = ?";
        $params[] = $pageNameFilter;
        $types .= 's';
    }
    
    if ($search) {
        $where[] = "section_name LIKE ?";
        $params[] = "%$search%";
        $types .= 's';
    }
    
    $whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";
    
    // Count total
    $countSql = "SELECT COUNT(*) as total FROM guest_pages $whereClause";
    $countResult = $types ? mysqliFetchOne($mysqli, $countSql, $params, $types) : mysqliFetchOne($mysqli, $countSql);
    $total = $countResult['total'];
    
    // Fetch records
    $dataSql = "SELECT * FROM guest_pages $whereClause ORDER BY updated_at DESC LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    $types .= 'ii';
    
    $dataResult = mysqliFetchAll($mysqli, $dataSql, $params, $types);
    
    jsonResponse([
        'success' => true,
        'data' => $dataResult,
        'pagination' => [
            'total' => $total,
            'pages' => ceil($total / $limit),
            'page' => $p['page'],
            'limit' => $limit
        ]
    ]);
} 
elseif ($method === 'POST') {
    // Create
    validateCSRFToken($input['csrf_token'] ?? '');
    
    $pageName = trim($input['page_name'] ?? '');
    $sectionName = trim($input['section_name'] ?? '');
    $content = trim($input['content'] ?? '');
    
    if (!$pageName || !$sectionName) {
        jsonResponse(['success' => false, 'message' => 'Page name and section name are required.'], 400);
    }
    
    // Check duplicate
    $duplicate = mysqliFetchOne($mysqli, "SELECT id FROM guest_pages WHERE page_name = ? AND section_name = ?", [$pageName, $sectionName], 'ss');
    if ($duplicate) {
        jsonResponse(['success' => false, 'message' => 'This section name already exists for this page.'], 400);
    }
    
    $result = mysqlExecute($mysqli, "INSERT INTO guest_pages (page_name, section_name, content, updated_at) VALUES (?, ?, ?, NOW())", [$pageName, $sectionName, htmlspecialchars($content, ENT_QUOTES, 'UTF-8')], 'sss');
    
    if ($result) {
        jsonResponse(['success' => true, 'message' => 'Content created successfully.']);
    } else {
        jsonResponse(['success' => false, 'message' => 'Database error.'], 500);
    }
} 
elseif ($method === 'PUT') {
    // Update
    validateCSRFToken($input['csrf_token'] ?? '');
    
    $id = intval($input['id'] ?? 0);
    $pageName = trim($input['page_name'] ?? '');
    $sectionName = trim($input['section_name'] ?? '');
    $content = trim($input['content'] ?? '');
    
    if (!$id || !$pageName || !$sectionName) {
        jsonResponse(['success' => false, 'message' => 'ID, page name, and section name are required.'], 400);
    }
    
    // Check duplicate for other records
    $duplicate = mysqliFetchOne($mysqli, "SELECT id FROM guest_pages WHERE page_name = ? AND section_name = ? AND id != ?", [$pageName, $sectionName, $id], 'ssi');
    if ($duplicate) {
        jsonResponse(['success' => false, 'message' => 'Another section already uses this name on this page.'], 400);
    }
    
    $result = mysqlExecute($mysqli, "UPDATE guest_pages SET page_name = ?, section_name = ?, content = ?, updated_at = NOW() WHERE id = ?", [$pageName, $sectionName, htmlspecialchars($content, ENT_QUOTES, 'UTF-8'), $id], 'sssi');
    
    if ($result !== false) {
        jsonResponse(['success' => true, 'message' => 'Content updated successfully.']);
    } else {
        jsonResponse(['success' => false, 'message' => 'Failed to update content.'], 500);
    }
} 
elseif ($method === 'DELETE') {
    // Delete
    validateCSRFToken($input['csrf_token'] ?? '');
    
    $id = intval($input['id'] ?? 0);
    if (!$id) {
        jsonResponse(['success' => false, 'message' => 'Invalid ID.'], 400);
    }
    
    $result = mysqlExecute($mysqli, "DELETE FROM guest_pages WHERE id = ?", [$id], 'i');
    
    if ($result) {
        jsonResponse(['success' => true, 'message' => 'Content deleted successfully.']);
    } else {
        jsonResponse(['success' => false, 'message' => 'Failed to delete content.'], 500);
    }
} 
else {
    jsonResponse(['success' => false, 'message' => 'Method not allowed.'], 405);
}
