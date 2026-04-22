<?php
require_once '../config/database.php';

$mysqli = getDBConnection();

try {
    // 1. Alter Users Table
    // Check if activation_token exists
    $result = $mysqli->query("SHOW COLUMNS FROM `users` LIKE 'activation_token'");
    if ($result && $result->num_rows == 0) {
        $mysqli->query("ALTER TABLE `users` ADD COLUMN `activation_token` VARCHAR(255) DEFAULT NULL");
        echo "Added activation_token to users.<br>\n";
    }

    $result = $mysqli->query("SHOW COLUMNS FROM `users` LIKE 'is_active'");
    if ($result && $result->num_rows == 0) {
        $mysqli->query("ALTER TABLE `users` ADD COLUMN `is_active` TINYINT(1) DEFAULT 1"); 
        echo "Added is_active to users.<br>\n";
    }

    $result = $mysqli->query("SHOW COLUMNS FROM `users` LIKE 'profile_picture'");
    if ($result && $result->num_rows == 0) {
        $mysqli->query("ALTER TABLE `users` ADD COLUMN `profile_picture` VARCHAR(255) DEFAULT NULL");
        echo "Added profile_picture to users.<br>\n";
    }

    // 2. Create Guest Pages Table
    $mysqli->query("
        CREATE TABLE IF NOT EXISTS `guest_pages` (
          `id` INT NOT NULL AUTO_INCREMENT,
          `page_name` VARCHAR(100) NOT NULL,
          `section_name` VARCHAR(100) NOT NULL,
          `content` TEXT,
          `updated_at` TIMESTAMP ON UPDATE CURRENT_TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          UNIQUE KEY `page_section` (`page_name`, `section_name`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
    ");
    echo "Created guest_pages table.<br>\n";

    // Insert some default content
    $mysqli->query("
        INSERT IGNORE INTO `guest_pages` (`page_name`, `section_name`, `content`) VALUES
        ('index', 'hero_title', 'Your Journey Begins Here'),
        ('index', 'hero_subtitle', 'Discover the world with TravelMate - Your ultimate travel companion for flights, trains, buses, cabs, and hotels.'),
        ('about', 'about_text', 'TravelMate simplifies the booking process for all your travel needs. We ensure that your journey is as smooth as possible.')
    ");
    echo "Inserted default guest pages content.<br>\n";
    
    // Check password_resets table existence
    $result = $mysqli->query("SHOW TABLES LIKE 'password_resets'");
    if ($result && $result->num_rows == 0) {
        $mysqli->query("
            CREATE TABLE IF NOT EXISTS `password_resets` (
              `id` int NOT NULL AUTO_INCREMENT,
              `email` varchar(255) NOT NULL,
              `token` varchar(255) NOT NULL,
              `expires_at` datetime NOT NULL,
              `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              UNIQUE KEY `email` (`email`),
              KEY `token` (`token`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
        ");
        echo "Created password_resets table (email-based).<br>\n";
    } else {
        $result = $mysqli->query("SHOW COLUMNS FROM `password_resets` LIKE 'user_id'");
        if ($result && $result->num_rows > 0) {
            $mysqli->query("ALTER TABLE `password_resets` DROP INDEX `user_id`");
            $mysqli->query("ALTER TABLE `password_resets` CHANGE `user_id` `email` VARCHAR(255) NOT NULL");
            $mysqli->query("ALTER TABLE `password_resets` ADD UNIQUE INDEX (`email`)");
            echo "Altered password_resets to use email instead of user_id.<br>\n";
        }
    }

    echo "Migration complete!\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
