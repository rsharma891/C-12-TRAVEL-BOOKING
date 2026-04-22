<?php
/**
 * Create Missing Tables - Run this file once
 */
require_once '../config/database.php';

$pdo = getDBConnection();

try {
    // Create bookings table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `bookings` (
          `booking_id` int NOT NULL AUTO_INCREMENT,
          `booking_ref` varchar(50) DEFAULT NULL,
          `user_id` int NOT NULL,
          `route_id` int DEFAULT NULL,
          `cab_id` int DEFAULT NULL,
          `hotel_id` int DEFAULT NULL,
          `train_id` int DEFAULT NULL,
          `bus_id` int DEFAULT NULL,
          `flight_id` int DEFAULT NULL,
          `passengers` int DEFAULT '1',
          `total_price` decimal(10,2) NOT NULL,
          `booking_date` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
          `booking_status` enum('Pending','Confirmed','Cancelled') DEFAULT 'Pending',
          PRIMARY KEY (`booking_id`),
          UNIQUE KEY `booking_ref` (`booking_ref`),
          KEY `user_id` (`user_id`),
          KEY `route_id` (`route_id`),
          KEY `cab_id` (`cab_id`),
          KEY `hotel_id` (`hotel_id`),
          KEY `train_id` (`train_id`),
          KEY `bus_id` (`bus_id`),
          KEY `flight_id` (`flight_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
    ");
    echo "✓ Bookings table created<br>";

    // Create payments table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `payments` (
          `payment_id` int NOT NULL AUTO_INCREMENT,
          `transaction_ref` varchar(100) DEFAULT NULL,
          `booking_id` int NOT NULL,
          `amount` decimal(10,2) NOT NULL,
          `payment_method` varchar(50) NOT NULL,
          `payment_status` varchar(50) DEFAULT 'Pending',
          `payment_date` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`payment_id`),
          UNIQUE KEY `transaction_ref` (`transaction_ref`),
          KEY `booking_id` (`booking_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
    ");
    echo "✓ Payments table created<br>";

    // Create reviews table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `reviews` (
          `review_id` int NOT NULL AUTO_INCREMENT,
          `user_id` int NOT NULL,
          `route_id` int DEFAULT NULL,
          `cab_id` int DEFAULT NULL,
          `hotel_id` int DEFAULT NULL,
          `booking_id` int NOT NULL,
          `rating` int NOT NULL,
          `comment` text,
          `review_date` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`review_id`),
          KEY `user_id` (`user_id`),
          KEY `route_id` (`route_id`),
          KEY `fk_reviews_cab` (`cab_id`),
          KEY `fk_reviews_hotel` (`hotel_id`),
          KEY `fk_reviews_booking` (`booking_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
    ");
    echo "✓ Reviews table created<br>";

    // Create routes table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `routes` (
          `route_id` int NOT NULL AUTO_INCREMENT,
          `source` varchar(255) NOT NULL,
          `destination` varchar(255) NOT NULL,
          `distance` decimal(10,2) DEFAULT NULL,
          `duration` varchar(50) DEFAULT NULL,
          PRIMARY KEY (`route_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
    ");
    echo "✓ Routes table created<br>";

    // Create password resets table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `password_resets` (
          `id` int NOT NULL AUTO_INCREMENT,
          `user_id` int NOT NULL,
          `token` varchar(255) NOT NULL,
          `expires_at` datetime NOT NULL,
          `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          UNIQUE KEY `user_id` (`user_id`),
          KEY `token` (`token`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
    ");
    echo "✓ Password resets table created<br>";

    // Create offers table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `offer_usage` (
          `id` int NOT NULL AUTO_INCREMENT,
          `user_id` int NOT NULL,
          `offer_id` int NOT NULL,
          `booking_id` int DEFAULT NULL,
          `used_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          UNIQUE KEY `user_offer` (`user_id`, `offer_id`),
          KEY `user_id` (`user_id`),
          KEY `offer_id` (`offer_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
    ");
    echo "✓ Offer usage tracking table created<br>";

    // Drop and recreate offers table to ensure correct structure
    $pdo->exec("DROP TABLE IF EXISTS `offers`");
    
    $pdo->exec("
        CREATE TABLE `offers` (
          `offer_id` int NOT NULL AUTO_INCREMENT,
          `offer_code` varchar(50) NOT NULL,
          `title` varchar(255) NOT NULL,
          `description` text,
          `discount_type` enum('percentage','fixed') DEFAULT 'percentage',
          `discount_value` decimal(10,2) NOT NULL,
          `min_amount` decimal(10,2) DEFAULT '0.00',
          `max_discount` decimal(10,2) DEFAULT NULL,
          `valid_from` date NOT NULL,
          `valid_until` date NOT NULL,
          `usage_limit` int DEFAULT NULL,
          `used_count` int DEFAULT '0',
          `is_active` tinyint(1) DEFAULT '1',
          `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`offer_id`),
          UNIQUE KEY `offer_code` (`offer_code`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
    ");
    echo "✓ Offers table created<br>";

    // Insert sample offers
    $pdo->exec("
        INSERT INTO offers (offer_code, title, description, discount_type, discount_value, min_amount, max_discount, valid_from, valid_until, usage_limit, is_active) VALUES
        ('WELCOME50', 'Welcome Offer', 'Get 50% off on your first booking', 'percentage', 50.00, 500.00, 500.00, '2026-03-01', '2026-12-31', 100, 1),
        ('FLAT200', 'Flat Rs.200 Off', 'Flat Rs.200 discount on bookings above Rs.1000', 'fixed', 200.00, 1000.00, NULL, '2026-03-01', '2026-12-31', NULL, 1),
        ('SUMMER25', 'Summer Special', '25% off on all bookings', 'percentage', 25.00, 0.00, 1000.00, '2026-04-01', '2026-06-30', 500, 1)
    ");
    echo "✓ Sample offers added<br>";

    echo "<br><strong style='color:green;'>All tables created successfully!</strong><br>";
    echo "<a href='../frontend/index.php'>Go to Home Page</a>";

} catch (PDOException $e) {
    echo "<strong style='color:red;'>Error: " . $e->getMessage() . "</strong>";
}
?>
