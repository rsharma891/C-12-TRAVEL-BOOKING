<?php
/**
 * Razorpay Payment Gateway Configuration
 */

// Include the Razorpay PHP SDK
require_once __DIR__ . '/../razorpay-php-master/Razorpay.php';
use Razorpay\Api\Api;

// Define your Razorpay keys here
define('RAZORPAY_KEY_ID', 'rzp_test_SfebMb3yU7jJEU');
define('RAZORPAY_KEY_SECRET', 'XsvusAb3dsT9cu7thGhhemD3');

/**
 * Create a new Razorpay order
 * 
 * @param float $amount
 * @param int $bookingId
 * @param string $userEmail
 * @param string $userPhone
 * @return array ['success' => bool, 'order_id' => string, 'error' => string]
 */
function createRazorpayOrder($amount, $bookingId, $userEmail, $userPhone) {
    try {
        $api = new Api(RAZORPAY_KEY_ID, RAZORPAY_KEY_SECRET);
        $orderInfo = [
            'receipt'         => 'TM-' . date('Y') . '-' . $bookingId,
            'amount'          => (int)round($amount * 100), // convert to paise
            'currency'        => 'INR',
            'notes'           => [
                'booking_id' => $bookingId,
                'user_email' => $userEmail,
                'user_phone' => $userPhone
            ]
        ];
        
        $order = $api->order->create($orderInfo);
        
        return [
            'success'  => true,
            'order_id' => $order['id']
        ];
    } catch (Exception $e) {
        return [
            'success' => false,
            'error'   => $e->getMessage()
        ];
    }
}

/**
 * Verify Razorpay payment signature
 * 
 * @param string $orderId
 * @param string $paymentId
 * @param string $signature
 * @return bool
 */
function verifyRazorpaySignature($orderId, $paymentId, $signature) {
    try {
        $api = new Api(RAZORPAY_KEY_ID, RAZORPAY_KEY_SECRET);
        $attributes = [
            'razorpay_order_id'   => $orderId,
            'razorpay_payment_id' => $paymentId,
            'razorpay_signature'  => $signature
        ];
        
        $api->utility->verifyPaymentSignature($attributes);
        return true;
    } catch (Exception $e) {
        return false;
    }
}
?>