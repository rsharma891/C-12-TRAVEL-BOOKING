<?php
/**
 * Booking API
 * TravelMate - Create and list bookings
 */
ob_start(); // buffer all output so no stray warnings corrupt JSON
error_reporting(0);
ini_set('display_errors', 0);

require_once '../config/helpers.php';
// email.php intentionally NOT included here - it loads PHPMailer globally
// and causes PHP warnings that break JSON responses

requireLogin();
$mysqli = getDBConnection();

// ═══════════════════════════════════════
// GET — List bookings for current user
// ═══════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $userId = $_SESSION['user_id'];
    $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
    $pagination = paginate($page, 20);

    $total = mysqlCount($mysqli, 'bookings', 'user_id = ?', [$userId], 'i');

    $query = "
        SELECT b.*,
               COALESCE(r.source, c.cab_name, h.hotel_name, tr.train_name, bs.bus_name, fl.airline) as route_name,
               CASE
                   WHEN b.route_id  IS NOT NULL THEN 'route'
                   WHEN b.cab_id    IS NOT NULL THEN 'cab'
                   WHEN b.hotel_id  IS NOT NULL THEN 'hotel'
                   WHEN b.train_id  IS NOT NULL THEN 'train'
                   WHEN b.bus_id    IS NOT NULL THEN 'bus'
                   WHEN b.flight_id IS NOT NULL THEN 'flight'
               END as route_type,
               COALESCE(c.image, h.image, 'https://images.unsplash.com/photo-1474487548417-781cb71495f3?w=800&q=80') as route_image,
               p.payment_status as payment_status,
               (SELECT 1 FROM reviews rv WHERE rv.booking_id = b.booking_id LIMIT 1) as has_review
        FROM bookings b
        LEFT JOIN routes  r  ON b.route_id  = r.route_id
        LEFT JOIN cabs    c  ON b.cab_id    = c.cab_id
        LEFT JOIN hotels  h  ON b.hotel_id  = h.hotel_id
        LEFT JOIN trains  tr ON b.train_id  = tr.id
        LEFT JOIN buses   bs ON b.bus_id    = bs.id
        LEFT JOIN flights fl ON b.flight_id = fl.id
        LEFT JOIN payments p ON p.booking_id = b.booking_id
        WHERE b.user_id = ?
        ORDER BY b.booking_date DESC
        LIMIT ? OFFSET ?
    ";

    $bookings = mysqliFetchAll($mysqli, $query, [$userId, $pagination['limit'], $pagination['offset']], 'iii');

    jsonResponse([
        'success' => true,
        'data' => $bookings,
        'pagination' => [
            'total' => intval($total),
            'page'  => $pagination['page'],
            'limit' => $pagination['limit'],
            'pages' => ceil($total / $pagination['limit'])
        ]
    ]);
}

// ═══════════════════════════════════════
// POST — Create a new booking
// ═══════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

    // Validate CSRF
    $csrfToken = isset($input['csrf_token']) ? $input['csrf_token'] : '';
    validateCSRFToken($csrfToken);

    $type       = isset($input['item_type'])    ? trim($input['item_type'])    : 'route';
    $itemId     = isset($input['route_id'])     ? intval($input['route_id'])   : 0;
    $passengers = isset($input['passengers'])   ? intval($input['passengers']) : 1;
    $bookingDate= isset($input['booking_date']) ? trim($input['booking_date']) : '';

    // Support passenger details sent as an array (from newer frontend) or flat fields
    $pDetails = (isset($input['passenger_details']) && is_array($input['passenger_details']) && !empty($input['passenger_details']))
        ? $input['passenger_details'][0]
        : [];

    $passengerName   = !empty($input['passenger_name'])   ? trim($input['passenger_name'])       : (!empty($pDetails['name'])   ? trim($pDetails['name'])        : '');
    $passengerEmail  = !empty($input['passenger_email'])  ? trim($input['passenger_email'])      : (!empty($pDetails['email'])  ? trim($pDetails['email'])       : '');
    $passengerPhone  = !empty($input['passenger_phone'])  ? trim($input['passenger_phone'])      : (!empty($pDetails['phone'])  ? trim($pDetails['phone'])       : '');
    $passengerGender = !empty($input['passenger_gender']) ? trim($input['passenger_gender'])     : (!empty($pDetails['gender']) ? trim($pDetails['gender'])      : '');
    $passengerAge    = !empty($input['passenger_age'])    ? intval($input['passenger_age'])      : (!empty($pDetails['age'])    ? intval($pDetails['age'])        : 0);

    if (!$itemId || $passengers < 1 || empty($bookingDate)) {
        jsonResponse(['success' => false, 'message' => 'Please fill in all required fields.'], 400);
    }

    if (empty($passengerName) || empty($passengerEmail) || empty($passengerPhone) || empty($passengerGender) || $passengerAge < 1) {
        jsonResponse(['success' => false, 'message' => 'Please provide complete passenger details.'], 400);
    }

    // Resolve item and set FK column
    $routeId = null; $cabId = null; $hotelId = null;
    $trainId = null; $busId = null; $flightId = null;

    if ($type === 'cab') {
        $item    = mysqliFetchOne($mysqli, "SELECT price_per_km as price, cab_name as name, available_status as available FROM cabs WHERE cab_id = ?", [$itemId], 'i');
        $cabId   = $itemId;
    } elseif ($type === 'hotel') {
        $item    = mysqliFetchOne($mysqli, "SELECT price_per_night as price, hotel_name as name, available_rooms as available FROM hotels WHERE hotel_id = ?", [$itemId], 'i');
        $hotelId = $itemId;
    } elseif ($type === 'train') {
        $item    = mysqliFetchOne($mysqli, "SELECT price, train_name as name, seats_available as available FROM trains WHERE id = ?", [$itemId], 'i');
        $trainId = $itemId;
    } elseif ($type === 'bus') {
        $item    = mysqliFetchOne($mysqli, "SELECT price, bus_name as name, seats_available as available FROM buses WHERE id = ?", [$itemId], 'i');
        $busId   = $itemId;
    } elseif ($type === 'flight') {
        $item     = mysqliFetchOne($mysqli, "SELECT price, airline as name, seats_available as available FROM flights WHERE id = ?", [$itemId], 'i');
        $flightId = $itemId;
    } else {
        $item    = mysqliFetchOne($mysqli, "SELECT 0 as price, CONCAT(source, ' to ', destination) as name, available_seats as available FROM routes WHERE route_id = ?", [$itemId], 'i');
        $routeId = $itemId;
    }

    if (!$item) {
        jsonResponse(['success' => false, 'message' => 'Service not found.'], 404);
    }

    // Check availability
    if (isset($item['available']) && intval($item['available']) < $passengers) {
        $msg = ($type === 'hotel') ? 'The room is full. Not enough rooms available.' : 'Not enough seats available.';
        jsonResponse(['success' => false, 'message' => $msg], 400);
    }

    $unitPrice  = floatval($item['price']);
    $totalPrice = $unitPrice * $passengers;

    // Apply offer discount if a valid offer code is provided
    $discountAmount = 0;
    if (isset($input['offer_code']) && !empty($input['offer_code'])) {
        $offerCode = strtoupper(trim($input['offer_code']));
        $offer = mysqliFetchOne($mysqli, "SELECT * FROM offers WHERE offer_code = ? AND is_active = 1", [$offerCode], 's');
        if ($offer) {
            if ($offer['discount_type'] === 'percentage') {
                $discountAmount = ($totalPrice * $offer['discount_value']) / 100;
                if ($offer['max_discount'] && $discountAmount > $offer['max_discount']) {
                    $discountAmount = $offer['max_discount'];
                }
            } else {
                $discountAmount = $offer['discount_value'];
            }
        }
    }
    $totalPrice = $totalPrice - $discountAmount;
    if ($totalPrice < 0) $totalPrice = 0;

    $bookingRef = generateBookingRef();

    error_log("Booking attempt — User:{$_SESSION['user_id']} Type:$type Item:$itemId Price:$totalPrice Pax:$passengerName");

    try {
        $mysqli->begin_transaction();

        $result = mysqlExecute($mysqli,
            "INSERT INTO bookings
                (booking_ref, user_id, route_id, cab_id, hotel_id, train_id, bus_id, flight_id,
                 passengers, passenger_name, passenger_email, passenger_phone, passenger_gender, passenger_age,
                 total_price, booking_date, booking_status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending')",
            [
                $bookingRef,
                $_SESSION['user_id'],
                $routeId, $cabId, $hotelId, $trainId, $busId, $flightId,
                $passengers,
                $passengerName, $passengerEmail, $passengerPhone, $passengerGender, $passengerAge,
                $totalPrice,
                $bookingDate
            ],
            'siiiiiiiissssids'
        );

        if (!$result) {
            $mysqli->rollback();
            error_log("Booking insert failed: " . $mysqli->error);
            jsonResponse(['success' => false, 'message' => 'Failed to create booking record.'], 500);
        }

        $bookingId = mysqlLastInsertId($mysqli);

        // Decrement availability
        if ($type === 'cab') {
            mysqlExecute($mysqli, "UPDATE cabs    SET available_status = available_status - ? WHERE cab_id   = ?", [$passengers, $itemId], 'ii');
        } elseif ($type === 'hotel') {
            mysqlExecute($mysqli, "UPDATE hotels  SET available_rooms  = COALESCE(available_rooms, 10) - ? WHERE hotel_id = ?", [$passengers, $itemId], 'ii');
        } elseif ($type === 'train') {
            mysqlExecute($mysqli, "UPDATE trains  SET seats_available  = seats_available - ? WHERE id = ?",       [$passengers, $itemId], 'ii');
        } elseif ($type === 'bus') {
            mysqlExecute($mysqli, "UPDATE buses   SET seats_available  = seats_available - ? WHERE id = ?",       [$passengers, $itemId], 'ii');
        } elseif ($type === 'flight') {
            mysqlExecute($mysqli, "UPDATE flights SET seats_available  = seats_available - ? WHERE id = ?",       [$passengers, $itemId], 'ii');
        } elseif ($type === 'route') {
            mysqlExecute($mysqli, "UPDATE routes  SET available_seats  = available_seats - ? WHERE route_id = ?", [$passengers, $itemId], 'ii');
        }

        $mysqli->commit();
        error_log("Booking created — ID:$bookingId Ref:$bookingRef");

    } catch (Exception $e) {
        $mysqli->rollback();
        error_log("Booking Error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Booking failed: ' . $e->getMessage()], 500);
    }

    // Return booking details so frontend can proceed to payment
    jsonResponse([
        'success' => true,
        'message' => 'Booking created successfully!',
        'data'    => [
            'booking_id'     => intval($bookingId),
            'booking_ref'    => $bookingRef,
            'route_name'     => $item['name'],
            'total_price'    => $totalPrice,
            'status'         => 'Pending',
            'passenger_name' => $passengerName
        ]
    ], 201);
}

// ═══════════════════════════════════════
// PUT — Cancel a booking
// ═══════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

    $csrfToken = isset($input['csrf_token']) ? $input['csrf_token'] : '';
    validateCSRFToken($csrfToken);

    $bookingId = isset($input['booking_id']) ? intval($input['booking_id']) : 0;

    if (!$bookingId) {
        jsonResponse(['success' => false, 'message' => 'Booking ID is required.'], 400);
    }

    $booking = mysqliFetchOne($mysqli, "SELECT * FROM bookings WHERE booking_id = ? AND user_id = ?", [$bookingId, $_SESSION['user_id']], 'ii');

    if (!$booking) {
        jsonResponse(['success' => false, 'message' => 'Booking not found.'], 404);
    }

    if (!in_array($booking['booking_status'], ['Pending', 'Confirmed'])) {
        jsonResponse(['success' => false, 'message' => 'Only Pending or Confirmed bookings can be cancelled.'], 400);
    }

    try {
        $mysqli->begin_transaction();

        mysqlExecute($mysqli, "UPDATE bookings SET booking_status = 'Cancelled' WHERE booking_id = ?", [$bookingId], 'i');
        mysqlExecute($mysqli, "UPDATE payments SET payment_status = 'Refunded'  WHERE booking_id = ?", [$bookingId], 'i');

        // Restore availability
        if ($booking['cab_id']) {
            mysqlExecute($mysqli, "UPDATE cabs    SET available_status = available_status + ? WHERE cab_id   = ?", [$booking['passengers'], $booking['cab_id']],    'ii');
        } elseif ($booking['hotel_id']) {
            mysqlExecute($mysqli, "UPDATE hotels  SET available_rooms  = COALESCE(available_rooms, 10) + ? WHERE hotel_id = ?", [$booking['passengers'], $booking['hotel_id']], 'ii');
        } elseif ($booking['train_id']) {
            mysqlExecute($mysqli, "UPDATE trains  SET seats_available  = seats_available + ? WHERE id = ?",       [$booking['passengers'], $booking['train_id']],   'ii');
        } elseif ($booking['bus_id']) {
            mysqlExecute($mysqli, "UPDATE buses   SET seats_available  = seats_available + ? WHERE id = ?",       [$booking['passengers'], $booking['bus_id']],     'ii');
        } elseif ($booking['flight_id']) {
            mysqlExecute($mysqli, "UPDATE flights SET seats_available  = seats_available + ? WHERE id = ?",       [$booking['passengers'], $booking['flight_id']],  'ii');
        } elseif ($booking['route_id']) {
            mysqlExecute($mysqli, "UPDATE routes  SET available_seats  = available_seats + ? WHERE route_id = ?", [$booking['passengers'], $booking['route_id']],  'ii');
        }

        $mysqli->commit();

        jsonResponse(['success' => true, 'message' => 'Booking cancelled successfully. Refund will be processed.']);

    } catch (Exception $e) {
        $mysqli->rollback();
        jsonResponse(['success' => false, 'message' => 'Error processing cancellation.'], 500);
    }
}

jsonResponse(['success' => false, 'message' => 'Method not allowed.'], 405);
