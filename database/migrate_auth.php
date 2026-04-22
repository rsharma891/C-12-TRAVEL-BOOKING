<?php
/**
 * Database Migration Script
 * Adds required columns for the auth system
 * Run once: http://localhost/travelmate1/database/migrate_auth.php
 */
require_once '../config/database.php';

$mysqli = getDBConnection();
$results = [];

// Helper: add column if it doesn't exist
function addColumnIfNotExists($mysqli, $table, $column, $definition) {
    $check = $mysqli->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
    if ($check->num_rows === 0) {
        $sql = "ALTER TABLE `$table` ADD COLUMN `$column` $definition";
        if ($mysqli->query($sql)) {
            return "✅ Added column `$column`";
        } else {
            return "❌ Failed to add `$column`: " . $mysqli->error;
        }
    }
    return "⚡ Column `$column` already exists — skipped.";
}

$results[] = addColumnIfNotExists($mysqli, 'users', 'is_active',         'TINYINT(1) NOT NULL DEFAULT 0');
$results[] = addColumnIfNotExists($mysqli, 'users', 'activation_token',   'VARCHAR(255) DEFAULT NULL');
$results[] = addColumnIfNotExists($mysqli, 'users', 'reset_otp',          'VARCHAR(6) DEFAULT NULL');
$results[] = addColumnIfNotExists($mysqli, 'users', 'otp_expiry',         'DATETIME DEFAULT NULL');
$results[] = addColumnIfNotExists($mysqli, 'users', 'profile_image',      'VARCHAR(255) DEFAULT NULL');

// Show final columns
$colResult = $mysqli->query("SHOW COLUMNS FROM users");
$columns = [];
while ($row = $colResult->fetch_assoc()) {
    $columns[] = $row['Field'] . ' (' . $row['Type'] . ')';
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>DB Migration — TravelMate</title>
<style>
body { font-family: monospace; background: #0f0f1a; color: #eee; padding: 2rem; }
h1 { color: #e94560; } h2 { color: #aaa; font-size: 1rem; margin-top: 2rem; }
p { line-height: 2; }
a { color: #e94560; }
</style>
</head>
<body>
<h1>🗄️ TravelMate — Auth DB Migration</h1>
<h2>Column Operations:</h2>
<?php foreach ($results as $r): ?>
    <p><?= htmlspecialchars($r) ?></p>
<?php endforeach; ?>
<h2>Current `users` Table Columns:</h2>
<p><?= implode('<br>', array_map('htmlspecialchars', $columns)) ?></p>
<br>
<p><strong style="color:#2ecc71;">✅ Migration complete! You can delete this file.</strong></p>
<p><a href="/travelmate1/auth/register.php">→ Go to /auth/register.php</a></p>
</body>
</html>
