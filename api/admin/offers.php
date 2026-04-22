<?php
/**
 * Admin Offers API
 */
require_once '../../config/helpers.php';
requireAdmin();

$mysqli = getDBConnection();

// GET - List all offers
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $offers = mysqliFetchAll($mysqli, "SELECT * FROM offers ORDER BY created_at DESC");
    jsonResponse(['success' => true, 'data' => $offers ?: []]);
}

// POST - Create offer
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    mysqlExecute($mysqli, "
        INSERT INTO offers (offer_code, title, description, discount_type, discount_value, 
                           min_amount, max_discount, valid_from, valid_until, usage_limit, is_active)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ", [
        strtoupper($input['offer_code']),
        $input['title'],
        $input['description'],
        $input['discount_type'],
        $input['discount_value'],
        $input['min_amount'] ?? 0,
        $input['max_discount'] ?? null,
        $input['valid_from'],
        $input['valid_until'],
        $input['usage_limit'] ?? null,
        $input['is_active'] ?? 1
    ], 'ssssdddssii');

    jsonResponse(['success' => true, 'message' => 'Offer created successfully.']);
}

// PUT - Update offer
if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    mysqlExecute($mysqli, "
        UPDATE offers SET title = ?, description = ?, discount_type = ?, discount_value = ?,
               min_amount = ?, max_discount = ?, valid_from = ?, valid_until = ?, 
               usage_limit = ?, is_active = ?
        WHERE offer_id = ?
    ", [
        $input['title'],
        $input['description'],
        $input['discount_type'],
        $input['discount_value'],
        $input['min_amount'] ?? 0,
        $input['max_discount'] ?? null,
        $input['valid_from'],
        $input['valid_until'],
        $input['usage_limit'] ?? null,
        $input['is_active'] ?? 1,
        $input['offer_id']
    ], 'sssdddsssii');

    jsonResponse(['success' => true, 'message' => 'Offer updated successfully.']);
}

// DELETE - Delete offer
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $input = json_decode(file_get_contents('php://input'), true);
    mysqlExecute($mysqli, "DELETE FROM offers WHERE offer_id = ?", [$input['offer_id']], 'i');
    jsonResponse(['success' => true, 'message' => 'Offer deleted successfully.']);
}

jsonResponse(['success' => false, 'message' => 'Method not allowed.'], 405);
