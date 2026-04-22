<?php
// Test booking insert to verify it works
require 'config/helpers.php';
$m = getDBConnection();

// Check if a test booking with passenger details can be read
$booking = $m->query("SELECT booking_id, booking_ref, booking_status, passenger_name, total_price FROM bookings ORDER BY booking_id DESC LIMIT 5");
$rows = [];
while ($r = $booking->fetch_assoc()) $rows[] = $r;
header('Content-Type: application/json');
echo json_encode($rows, JSON_PRETTY_PRINT);
