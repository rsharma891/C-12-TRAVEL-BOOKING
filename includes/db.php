<?php
/**
 * db.php — Database Access Module
 * /includes/db.php
 *
 * Provides $conn (MySQLi) for all auth/user pages.
 * Wraps the existing /config/database.php infrastructure.
 */

// Load the canonical DB connection factory
require_once __DIR__ . '/../config/database.php';

/**
 * Acquire a shared MySQLi connection.
 * Alias for getDBConnection() — keeps /auth/ and /user/ pages clean.
 *
 * @return mysqli
 */
function db(): mysqli {
    return getDBConnection();
}

// Provide a convenience $conn variable for pages that prefer it
$conn = getDBConnection();
