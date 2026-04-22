<?php
require 'config/helpers.php';
$m = getDBConnection();
$m->query("ALTER TABLE bookings ADD COLUMN passenger_name VARCHAR(100) DEFAULT NULL AFTER passengers");
$m->query("ALTER TABLE bookings ADD COLUMN passenger_email VARCHAR(100) DEFAULT NULL AFTER passenger_name");
$m->query("ALTER TABLE bookings ADD COLUMN passenger_phone VARCHAR(20) DEFAULT NULL AFTER passenger_email");
$m->query("ALTER TABLE bookings ADD COLUMN passenger_gender VARCHAR(10) DEFAULT NULL AFTER passenger_phone");
$m->query("ALTER TABLE bookings ADD COLUMN passenger_age INT DEFAULT NULL AFTER passenger_gender");
echo "Added passenger details to bookings\n";
