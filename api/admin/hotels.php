<?php
require_once '../../config/helpers.php';
requireAdmin();

header('Content-Type: application/json');

$mysqli = getDBConnection();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $search = $_GET['search'] ?? '';
    
    $conditions = [];
    $params = [];
    
    if ($search) {
        $conditions[] = "(hotel_name LIKE ? OR location LIKE ?)";
        $params[] = "%{$search}%";
        $params[] = "%{$search}%";
    }
    
    $whereClause = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';
    $typeStr = str_repeat('s', count($params));
    
    $hotels = mysqliFetchAll($mysqli, "SELECT * FROM hotels {$whereClause} ORDER BY hotel_id DESC", $params, $typeStr);
    echo json_encode(['success' => true, 'data' => $hotels ?: []]);
    
} elseif ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    mysqlExecute($mysqli, "
        INSERT INTO hotels (hotel_name, location, description, price_per_night, rating, image) 
        VALUES (?, ?, ?, ?, ?, ?)
    ", [
        $data['hotel_name'],
        $data['location'],
        $data['description'] ?? null,
        $data['price_per_night'],
        $data['rating'] ?? 4.5,
        $data['image'] ?? null
    ], 'sssdds');
    
    echo json_encode(['success' => true, 'message' => 'Hotel added successfully']);
    
} elseif ($method === 'PUT') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    mysqlExecute($mysqli, "
        UPDATE hotels SET hotel_name = ?, location = ?, description = ?, 
        price_per_night = ?, rating = ?, image = ? WHERE hotel_id = ?
    ", [
        $data['hotel_name'],
        $data['location'],
        $data['description'] ?? null,
        $data['price_per_night'],
        $data['rating'] ?? 4.5,
        $data['image'] ?? null,
        $data['hotel_id']
    ], 'ssddsi');
    
    echo json_encode(['success' => true, 'message' => 'Hotel updated successfully']);
    
} elseif ($method === 'DELETE') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    mysqlExecute($mysqli, "DELETE FROM hotels WHERE hotel_id = ?", [$data['hotel_id']], 'i');
    
    echo json_encode(['success' => true, 'message' => 'Hotel deleted successfully']);
}
