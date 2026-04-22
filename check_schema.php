<?php
require 'config/helpers.php';
$m = getDBConnection();

// Check bookings columns
$res = $m->query("SHOW COLUMNS FROM bookings");
$cols = [];
while ($r = $res->fetch_assoc()) $cols[] = $r['Field'];

$needed = ['passenger_name','passenger_email','passenger_phone','passenger_gender','passenger_age'];
foreach ($needed as $col) {
    if (!in_array($col, $cols)) {
        $m->query("ALTER TABLE bookings ADD COLUMN $col VARCHAR(100) DEFAULT NULL");
        echo "Added: $col<br>";
    } else {
        echo "OK: $col<br>";
    }
}

// Check payments columns
$res2 = $m->query("SHOW COLUMNS FROM payments");
$pcols = [];
while ($r = $res2->fetch_assoc()) $pcols[] = $r['Field'];
echo "<br>Payment cols: " . implode(", ", $pcols);
?>
