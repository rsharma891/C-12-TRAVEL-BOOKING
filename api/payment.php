<?php
/**
 * Payment API — Razorpay Integration
 * TravelMate
 *
 * Actions:
 *   create_order   – create a Razorpay order (or simulated order)
 *   verify_payment – verify Razorpay signature and confirm booking
 *   simulate_pay   – confirm booking in demo mode (no real keys needed)
 */

// ── Output buffering: capture everything so stray output never corrupts JSON
ob_start();
error_reporting(0);
ini_set('display_errors', 0);

// ── Top-level error handler: any uncaught exception → JSON 500
function sendJsonError($msg, $code = 500) {
    ob_end_clean();          // discard any buffered stray output
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => $msg]);
    exit;
}

// ── Register shutdown so fatal errors also return JSON ──────────────────────
register_shutdown_function(function () {
    $err = error_get_last();
    if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        ob_end_clean();
        http_response_code(500);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Server error. Please try again.']);
        exit;
    }
});

try {
    require_once __DIR__ . '/../config/helpers.php';
    require_once __DIR__ . '/../config/razorpay.php';
} catch (Throwable $e) {
    sendJsonError('Configuration error: ' . $e->getMessage());
}

// ── Auth check ───────────────────────────────────────────────────────────────
if (!isset($_SESSION['user_id'])) {
    sendJsonError('Please login to continue.', 401);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJsonError('Method not allowed.', 405);
}

// ── Parse body ───────────────────────────────────────────────────────────────
$input = @json_decode(file_get_contents('php://input'), true);
if (!$input) {
    $input = $_POST;
}

// ── CSRF check ───────────────────────────────────────────────────────────────
$csrfToken = $input['csrf_token'] ?? '';
if (empty($csrfToken) || !hash_equals($_SESSION['csrf_token'] ?? '', $csrfToken)) {
    sendJsonError('Invalid security token. Please refresh and try again.', 403);
}

// ── Main logic (wrapped so any DB exception → JSON) ──────────────────────────
try {

    $mysqli    = getDBConnection();
    $action    = trim($input['action']       ?? '');
    $bookingId = intval($input['booking_id'] ?? 0);

    if (!$bookingId) {
        sendJsonError('Booking ID is required.', 400);
    }

    // ── Fetch booking ────────────────────────────────────────────────────────
    $booking = mysqliFetchOne($mysqli, "
        SELECT b.*,
               COALESCE(
                   r.source,
                   c.cab_name,
                   h.hotel_name,
                   tr.train_name,
                   bs.bus_name,
                   fl.airline,
                   'Travel Service'
               ) AS route_name
        FROM bookings b
        LEFT JOIN routes  r  ON b.route_id  = r.route_id
        LEFT JOIN cabs    c  ON b.cab_id    = c.cab_id
        LEFT JOIN hotels  h  ON b.hotel_id  = h.hotel_id
        LEFT JOIN trains  tr ON b.train_id  = tr.id
        LEFT JOIN buses   bs ON b.bus_id    = bs.id
        LEFT JOIN flights fl ON b.flight_id = fl.id
        WHERE b.booking_id = ? AND b.user_id = ?
    ", [$bookingId, $_SESSION['user_id']], 'ii');

    if (!$booking) {
        sendJsonError('Booking not found or does not belong to you.', 404);
    }

    if ($booking['booking_status'] !== 'Pending') {
        sendJsonError('This booking has already been processed.', 400);
    }

    // ── Fetch user ───────────────────────────────────────────────────────────
    $user = mysqliFetchOne($mysqli,
        "SELECT email, name, phone FROM users WHERE user_id = ?",
        [$_SESSION['user_id']], 'i'
    );
    if (!$user) {
        sendJsonError('User not found.', 404);
    }

    // ── Helper: are real Razorpay keys configured? ───────────────────────────
    function razorpayKeysConfigured() {
        if (!defined('RAZORPAY_KEY_ID')) return false;
        $key = RAZORPAY_KEY_ID;
        return !empty($key)
            && strpos($key, 'rzp_test_xxx') === false
            && strpos($key, 'rzp_live_xxx') === false
            && strlen($key) > 15;
    }

    // ── Helper: write payment + confirm booking ──────────────────────────────
    function confirmBookingInDb($mysqli, $bookingId, $booking, $user, $transactionRef, $paymentMethod) {
        $mysqli->begin_transaction();

        mysqlExecute($mysqli, "
            INSERT INTO payments (booking_id, amount, payment_method, transaction_ref, payment_status)
            VALUES (?, ?, ?, ?, 'Completed')
        ", [$bookingId, $booking['total_price'], $paymentMethod, $transactionRef], 'idss');

        mysqlExecute($mysqli,
            "UPDATE bookings SET booking_status = 'Confirmed' WHERE booking_id = ?",
            [$bookingId], 'i'
        );

        $mysqli->commit();
    }

    // ── Helper: clean JSON response ──────────────────────────────────────────
    function payJson($data, $code = 200) {
        ob_end_clean();
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    // ════════════════════════════════════════════════════════════════════════
    // ACTION: create_order
    // ════════════════════════════════════════════════════════════════════════
    if ($action === 'create_order') {

        $amount    = (float) $booking['total_price'];
        $userPhone = !empty($user['phone']) ? $user['phone'] : '9999999999';

        if (razorpayKeysConfigured()) {
            // ── Real Razorpay flow ─────────────────────────────────────────
            $rzpOrder = createRazorpayOrder($amount, $bookingId, $user['email'], $userPhone);

            if (!$rzpOrder['success']) {
                error_log("Razorpay Order Error booking=$bookingId: " . json_encode($rzpOrder));
                // Fall back to simulated rather than failing hard
                $fakeOrderId = 'order_rzpfallback_' . strtoupper(bin2hex(random_bytes(5)));
                payJson([
                    'success' => true,
                    'mode'    => 'simulated',
                    'data'    => [
                        'order_id'   => $fakeOrderId,
                        'amount'     => $amount,
                        'key_id'     => 'sim_key',
                        'user_name'  => $user['name'],
                        'user_email' => $user['email'],
                        'user_phone' => $userPhone,
                        'note'       => 'Razorpay API unavailable — demo mode',
                    ],
                ]);
            }

            payJson([
                'success' => true,
                'mode'    => 'razorpay',
                'data'    => [
                    'order_id'   => $rzpOrder['order_id'],
                    'amount'     => $amount,
                    'key_id'     => defined('RAZORPAY_KEY_ID') ? RAZORPAY_KEY_ID : '',
                    'user_name'  => $user['name'],
                    'user_email' => $user['email'],
                    'user_phone' => $userPhone,
                ],
            ]);

        } else {
            // ── Simulated fallback (no real keys) ─────────────────────────
            $fakeOrderId = 'order_sim_' . strtoupper(bin2hex(random_bytes(6)));
            payJson([
                'success' => true,
                'mode'    => 'simulated',
                'data'    => [
                    'order_id'   => $fakeOrderId,
                    'amount'     => $amount,
                    'key_id'     => 'sim_key',
                    'user_name'  => $user['name'],
                    'user_email' => $user['email'],
                    'user_phone' => $userPhone,
                ],
            ]);
        }
    }

    // ════════════════════════════════════════════════════════════════════════
    // ACTION: verify_payment  (real Razorpay callback)
    // ════════════════════════════════════════════════════════════════════════
    elseif ($action === 'verify_payment') {

        $razorpay_payment_id = trim($input['razorpay_payment_id'] ?? '');
        $razorpay_order_id   = trim($input['razorpay_order_id']   ?? '');
        $razorpay_signature  = trim($input['razorpay_signature']  ?? '');

        if (!$razorpay_payment_id || !$razorpay_order_id || !$razorpay_signature) {
            sendJsonError('Missing payment details from gateway.', 400);
        }

        if (!verifyRazorpaySignature($razorpay_order_id, $razorpay_payment_id, $razorpay_signature)) {
            error_log("Razorpay Signature mismatch – Booking $bookingId");
            sendJsonError('Payment verification failed. Contact support.', 400);
        }

        confirmBookingInDb($mysqli, $bookingId, $booking, $user, $razorpay_payment_id, 'Razorpay');

        payJson([
            'success' => true,
            'message' => 'Payment successful! Your booking is confirmed.',
            'data'    => [
                'transaction_ref' => $razorpay_payment_id,
                'booking_ref'     => $booking['booking_ref'],
                'amount'          => $booking['total_price'],
            ],
        ]);
    }

    // ════════════════════════════════════════════════════════════════════════
    // ACTION: simulate_pay  (demo mode)
    // ════════════════════════════════════════════════════════════════════════
    elseif ($action === 'simulate_pay') {

        $transactionRef = 'SIM_' . strtoupper(bin2hex(random_bytes(6)));
        confirmBookingInDb($mysqli, $bookingId, $booking, $user, $transactionRef, 'Simulated');

        payJson([
            'success' => true,
            'message' => 'Payment successful! Your booking is confirmed.',
            'data'    => [
                'transaction_ref' => $transactionRef,
                'booking_ref'     => $booking['booking_ref'],
                'amount'          => $booking['total_price'],
            ],
        ]);
    }

    else {
        sendJsonError('Invalid payment action.', 400);
    }

} catch (Throwable $e) {
    error_log('payment.php exception: ' . $e->getMessage() . ' | ' . $e->getFile() . ':' . $e->getLine());
    sendJsonError('Server error: ' . $e->getMessage(), 500);
}
