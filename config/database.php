<?php
/**
 * Database Configuration
 * TravelMate - MySQLi Connection
 * 
 * Returns a MySQLi instance connected to the travelmate MySQL database.
 * Uses exception mode for error handling.
 */

// Database credentials (Laragon defaults)
define('DB_HOST', 'localhost');
define('DB_NAME', 'travelmate_db');
define('DB_USER', 'root');
define('DB_PASS', 'root123');
define('DB_CHARSET', 'utf8mb4');

/**
 * Get MySQLi database connection
 * 
 * @return mysqli
 * @throws Exception on connection failure
 */
function getDBConnection() {
    static $mysqli = null;

    if ($mysqli === null) {
        try {
            $mysqli = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
            
            // Check connection
            if ($mysqli->connect_error) {
                throw new Exception("Connection failed: " . $mysqli->connect_error);
            }
            
            // Set charset
            $mysqli->set_charset(DB_CHARSET);
            
            // Enable exception mode
            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        } catch (Exception $e) {
            // In production, log the error instead of displaying it
            error_log("Database Connection Error: " . $e->getMessage());
            die("Database connection failed. Please try again later.");
        }
    }

    return $mysqli;
}

