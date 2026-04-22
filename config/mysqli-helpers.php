<?php
/**
 * MySQLi Helper Functions
 * TravelMate - Common MySQLi database operations
 */

/**
 * Execute a SELECT query and return all results as associative array
 * 
 * @param mysqli $mysqli Database connection
 * @param string $query SQL query with ? placeholders
 * @param array $params Parameters to bind
 * @param string $types Type string (e.g., "iss" for int, string, string)
 * @return array Results array
 */
function mysqliFetchAll($mysqli, $query, $params = [], $types = '') {
    $stmt = $mysqli->prepare($query);
    if (!$stmt) {
        error_log("Prepare failed: " . $mysqli->error);
        return [];
    }
    
    if (!empty($params) && !empty($types)) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    $data = [];
    
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
    
    $stmt->close();
    return $data;
}

/**
 * Execute a SELECT query and return single row
 * 
 * @param mysqli $mysqli Database connection
 * @param string $query SQL query with ? placeholders
 * @param array $params Parameters to bind
 * @param string $types Type string
 * @return array|null Single row or null
 */
function mysqliFetchOne($mysqli, $query, $params = [], $types = '') {
    $stmt = $mysqli->prepare($query);
    if (!$stmt) {
        error_log("Prepare failed: " . $mysqli->error);
        return null;
    }
    
    if (!empty($params) && !empty($types)) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    
    return $row;
}

/**
 * Execute an INSERT/UPDATE/DELETE query
 * 
 * @param mysqli $mysqli Database connection
 * @param string $query SQL query with ? placeholders
 * @param array $params Parameters to bind
 * @param string $types Type string
 * @return bool Success status
 */
function mysqlExecute($mysqli, $query, $params = [], $types = '') {
    $stmt = $mysqli->prepare($query);
    if (!$stmt) {
        error_log("Prepare failed: " . $mysqli->error);
        return false;
    }
    
    if (!empty($params) && !empty($types)) {
        $stmt->bind_param($types, ...$params);
    }
    
    $result = $stmt->execute();
    $stmt->close();
    
    return $result;
}

/**
 * Get last inserted ID
 * 
 * @param mysqli $mysqli Database connection
 * @return int Last insert ID
 */
function mysqlLastInsertId($mysqli) {
    return $mysqli->insert_id;
}

/**
 * Get affected rows count
 * 
 * @param mysqli $mysqli Database connection
 * @return int Affected rows
 */
function mysqlAffectedRows($mysqli) {
    return $mysqli->affected_rows;
}

/**
 * Get single value from query
 * 
 * @param mysqli $mysqli Database connection
 * @param string $query SQL query
 * @param array $params Parameters to bind
 * @param string $types Type string
 * @return mixed Single value or null
 */
function mysqlFetchValue($mysqli, $query, $params = [], $types = '') {
    $row = mysqliFetchOne($mysqli, $query, $params, $types);
    if ($row) {
        return array_values($row)[0];
    }
    return null;
}

/**
 * Count rows in a table
 * 
 * @param mysqli $mysqli Database connection
 * @param string $table Table name
 * @param string $where WHERE clause (without WHERE keyword)
 * @param array $params Parameters to bind
 * @param string $types Type string
 * @return int Row count
 */
function mysqlCount($mysqli, $table, $where = '', $params = [], $types = '') {
    $query = "SELECT COUNT(*) as total FROM $table";
    if (!empty($where)) {
        $query .= " WHERE $where";
    }
    
    $count = mysqlFetchValue($mysqli, $query, $params, $types);
    return intval($count);
}
