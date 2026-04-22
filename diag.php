<?php
if (function_exists('opcache_reset')) opcache_reset();

require_once 'config/helpers.php';
$mysqli = getDBConnection();
$idCol = 'b.route_id';
$id = 22;
$stmt = $mysqli->prepare("SELECT rv.review_id as id, rv.rating, rv.comment, rv.review_date as created_at, u.name as user_name FROM reviews rv JOIN bookings b ON rv.booking_id = b.booking_id JOIN users u ON rv.user_id = u.user_id WHERE $idCol = ? ORDER BY rv.review_date DESC LIMIT 20 OFFSET 0");
if ($stmt === false) { echo "FAIL: " . $mysqli->error; } else { $stmt->bind_param('i',$id); $stmt->execute(); echo "OK rows: " . $stmt->get_result()->num_rows; }
