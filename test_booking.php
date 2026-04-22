<?php
chdir('c:/laragon/www/travelmate1/api');
session_start();
$_SESSION['user_id'] = 1;
$_SESSION['csrf_token'] = 'test';
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = [
    'csrf_token' => 'test',
    'item_type' => 'flight',
    'route_id' => 1,
    'passengers' => 1,
    'booking_date' => '2026-05-01',
    'passenger_name' => 'Test User',
    'passenger_email' => 'test@example.com',
    'passenger_phone' => '1234567890',
    'passenger_gender' => 'Male',
    'passenger_age' => 30,
    'offer_code' => 'FLAT200'
];

ob_start();
try {
    include 'booking.php';
} catch (Exception $e) {
    echo "Exception: " . $e->getMessage();
}
$out = ob_get_clean();
echo "OUTPUT:\n" . $out;
