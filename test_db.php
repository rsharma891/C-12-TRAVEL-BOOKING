<?php
require 'config/helpers.php';
$db = getDBConnection();
$res = mysqli_query($db, 'SELECT * FROM bookings ORDER BY booking_id DESC LIMIT 1');
print_r(mysqli_fetch_assoc($res));
