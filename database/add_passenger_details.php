<?php
/**
 * Add Passenger Details Columns to Bookings Table
 * Run this file once to add passenger information storage
 */
require_once '../config/database.php';

$mysqli = getDBConnection();

try {
    // Check if columns already exist
    $result = $mysqli->query("SHOW COLUMNS FROM bookings LIKE 'passenger_name'");
    
    if ($result->num_rows === 0) {
        // Add passenger details columns
        $mysqli->query("ALTER TABLE bookings ADD COLUMN passenger_name VARCHAR(255) DEFAULT NULL AFTER passengers");
        $mysqli->query("ALTER TABLE bookings ADD COLUMN passenger_email VARCHAR(255) DEFAULT NULL AFTER passenger_name");
        $mysqli->query("ALTER TABLE bookings ADD COLUMN passenger_phone VARCHAR(20) DEFAULT NULL AFTER passenger_email");
        $mysqli->query("ALTER TABLE bookings ADD COLUMN passenger_gender VARCHAR(50) DEFAULT NULL AFTER passenger_phone");
        $mysqli->query("ALTER TABLE bookings ADD COLUMN passenger_age INT DEFAULT NULL AFTER passenger_gender");
        
        echo "<strong style='color:green;'>✓ Passenger details columns added successfully!</strong><br>";
    } else {
        echo "<strong style='color:blue;'>ℹ Passenger details columns already exist.</strong><br>";
    }
    
    echo "<a href='../frontend/index.php'>Go to Home Page</a>";
    
} catch (Exception $e) {
    echo "<strong style='color:red;'>Error: " . $e->getMessage() . "</strong>";
}
?>
