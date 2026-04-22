<?php
/**
 * Offers API
 * GET - List all active offers
 * POST - Apply offer code (validate)
 */
require_once '../config/helpers.php';

$mysqli = getDBConnection();

// GET - List offers
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $offers = mysqliFetchAll($mysqli, "
        SELECT offer_id, offer_code, title, description, discount_type, discount_value, 
               min_amount, max_discount, valid_from, valid_until, is_active
        FROM offers 
        WHERE is_active = 1 AND valid_until >= CURDATE()
        ORDER BY created_at DESC
    ");

    jsonResponse(['success' => true, 'data' => $offers]);
}

// POST - Validate offer code
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireLogin();
    
    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $offerCode = isset($input['offer_code']) ? strtoupper(trim($input['offer_code'])) : '';
    $amount = isset($input['amount']) ? floatval($input['amount']) : 0;
    $applyUsage = isset($input['apply_usage']) ? (bool)$input['apply_usage'] : false;

    if (!$offerCode) {
        jsonResponse(['success' => false, 'message' => 'Offer code is required.'], 400);
    }

    // Check if offer exists and is valid
    $offer = mysqliFetchOne($mysqli, "
        SELECT * FROM offers 
        WHERE offer_code = ? AND is_active = 1
    ", [$offerCode], 's');

    if (!$offer) {
        jsonResponse(['success' => false, 'message' => 'Invalid offer code.'], 404);
    }

    // Check if offer has expired
    $today = date('Y-m-d');
    if ($today < $offer['valid_from'] || $today > $offer['valid_until']) {
        jsonResponse(['success' => false, 'message' => 'This offer has expired or is not yet valid.'], 400);
    }

    // Check if user has already used this offer
    $usedOffer = mysqliFetchOne($mysqli, "SELECT id FROM offer_usage WHERE user_id = ? AND offer_id = ?", [$_SESSION['user_id'], $offer['offer_id']], 'ii');
    if ($usedOffer) {
        jsonResponse(['success' => false, 'message' => 'You have already claimed this offer.'], 400);
    }

    // Check usage limit
    if ($offer['usage_limit'] && $offer['used_count'] >= $offer['usage_limit']) {
        jsonResponse(['success' => false, 'message' => 'Offer usage limit reached.'], 400);
    }

    // Check if it's a first-time user offer (WELCOME50)
    if (stripos($offerCode, 'WELCOME') !== false) {
        // Check if user has any confirmed bookings
        $bookingCount = mysqlFetchValue($mysqli, "SELECT COUNT(*) FROM bookings WHERE user_id = ? AND booking_status = 'Confirmed'", [$_SESSION['user_id']], 'i');
        
        if ($bookingCount > 0) {
            jsonResponse(['success' => false, 'message' => 'This offer is only for first-time users.'], 400);
        }
    }

    // Check minimum amount
    if ($amount < $offer['min_amount']) {
        jsonResponse(['success' => false, 'message' => 'Minimum amount ₹' . $offer['min_amount'] . ' required.'], 400);
    }

    // Calculate discount
    $discount = 0;
    if ($offer['discount_type'] === 'percentage') {
        $discount = ($amount * $offer['discount_value']) / 100;
        if ($offer['max_discount'] && $discount > $offer['max_discount']) {
            $discount = $offer['max_discount'];
        }
    } else {
        $discount = $offer['discount_value'];
    }

    // Increment usage count if requested
    if ($applyUsage) {
        try {
            $mysqli->begin_transaction();
            
            // Increment global usage count
            mysqlExecute($mysqli, "UPDATE offers SET used_count = used_count + 1 WHERE offer_id = ?", [$offer['offer_id']], 'i');
            
            // Record user-specific usage
            mysqlExecute($mysqli, "INSERT INTO offer_usage (user_id, offer_id) VALUES (?, ?)", [$_SESSION['user_id'], $offer['offer_id']], 'ii');
            
            $mysqli->commit();
        } catch (Exception $e) {
            $mysqli->rollback();
            error_log("Offer usage tracking error: " . $e->getMessage());
        }
    }

    jsonResponse([
        'success' => true,
        'message' => 'Offer applied successfully!',
        'data' => [
            'offer_code' => $offer['offer_code'],
            'offer_id' => $offer['offer_id'],
            'discount' => $discount,
            'final_amount' => $amount - $discount
        ]
    ]);
}

jsonResponse(['success' => false, 'message' => 'Method not allowed.'], 405);
