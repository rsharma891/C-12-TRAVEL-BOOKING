<?php
/**
 * One-Click Database Migration — TravelMate
 * Run this page ONCE in your browser to set up / fix the database.
 * URL: http://localhost/travelmate1/database/setup.php
 */
require_once '../config/database.php';

$mysqli = getDBConnection();
$log    = [];
$errors = [];

function runSQL($mysqli, string $sql, string $label, array &$log, array &$errors): void {
    if ($mysqli->query($sql)) {
        $log[] = "✅ $label";
    } else {
        $errors[] = "❌ $label — " . $mysqli->error;
    }
}

// ── 1. USERS table additions ────────────────────────────────────────────────
foreach ([
    ['activation_token', "ALTER TABLE `users` ADD COLUMN `activation_token` VARCHAR(255) DEFAULT NULL"],
    ['is_active',        "ALTER TABLE `users` ADD COLUMN `is_active` TINYINT(1) NOT NULL DEFAULT 0"],
    ['profile_picture',  "ALTER TABLE `users` ADD COLUMN `profile_picture` VARCHAR(255) DEFAULT NULL"],
] as [$col, $sql]) {
    $r = $mysqli->query("SHOW COLUMNS FROM `users` LIKE '$col'");
    if ($r && $r->num_rows === 0) {
        runSQL($mysqli, $sql, "Added `$col` to users", $log, $errors);
    } else {
        $log[] = "⏭️  Column `$col` already exists — skipped.";
    }
}

// ── 2. ACTIVATE all existing users (they were registered before activation existed) ──
$mysqli->query("UPDATE `users` SET `is_active` = 1 WHERE `is_active` = 0 AND `activation_token` IS NULL");
$log[] = "✅ Pre-existing users (no token) set to active.";

// ── 3. PASSWORD_RESETS table ────────────────────────────────────────────────
$r = $mysqli->query("SHOW TABLES LIKE 'password_resets'");
if ($r && $r->num_rows === 0) {
    runSQL($mysqli,
        "CREATE TABLE `password_resets` (
            `id`         INT AUTO_INCREMENT PRIMARY KEY,
            `email`      VARCHAR(255) NOT NULL,
            `token`      VARCHAR(255) NOT NULL,
            `expires_at` DATETIME NOT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY `uq_email` (`email`),
            KEY `idx_token` (`token`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "Created `password_resets` table",
        $log, $errors
    );
} else {
    // Make sure the key column is `email` not old `user_id`
    $r2 = $mysqli->query("SHOW COLUMNS FROM `password_resets` LIKE 'user_id'");
    if ($r2 && $r2->num_rows > 0) {
        $mysqli->query("ALTER TABLE `password_resets` DROP INDEX IF EXISTS `user_id`");
        runSQL($mysqli,
            "ALTER TABLE `password_resets` CHANGE `user_id` `email` VARCHAR(255) NOT NULL",
            "Migrated password_resets.user_id → email",
            $log, $errors
        );
        runSQL($mysqli,
            "ALTER TABLE `password_resets` ADD UNIQUE INDEX `uq_email` (`email`)",
            "Added unique index on email",
            $log, $errors
        );
    } else {
        $log[] = "⏭️  `password_resets` table already correct — skipped.";
    }
}

// ── 4. GUEST_PAGES table ────────────────────────────────────────────────────
$r = $mysqli->query("SHOW TABLES LIKE 'guest_pages'");
if ($r && $r->num_rows === 0) {
    runSQL($mysqli,
        "CREATE TABLE `guest_pages` (
            `id`           INT AUTO_INCREMENT PRIMARY KEY,
            `page_name`    VARCHAR(100) NOT NULL,
            `section_name` VARCHAR(100) NOT NULL,
            `content`      TEXT,
            `updated_at`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY `uq_page_section` (`page_name`, `section_name`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "Created `guest_pages` table",
        $log, $errors
    );
    // Seed default content
    $mysqli->query("INSERT IGNORE INTO `guest_pages` (`page_name`,`section_name`,`content`) VALUES
        ('index','hero_title','Discover Your Next<br><span class=\"accent\">Adventure</span>'),
        ('index','hero_subtitle','Book trains, buses, flights, cabs, and hotels — all in one place, at unbeatable prices.'),
        ('index','hero_badge','India\\'s #1 Travel Booking Platform'),
        ('index','dest_title','<span class=\"accent\">Popular</span> Destinations'),
        ('index','dest_subtitle','Handpicked destinations loved by millions of travelers')
    ");
    $log[] = "✅ Seeded default guest_pages content.";
} else {
    $log[] = "⏭️  `guest_pages` table already exists — skipped.";
}

// ── 5. Profile uploads directory ───────────────────────────────────────────
$uploadDir = __DIR__ . '/../assets/uploads/profiles/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
    $log[] = "✅ Created uploads/profiles directory.";
} else {
    $log[] = "⏭️  uploads/profiles directory already exists.";
}

$allOk = empty($errors);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>TravelMate — DB Setup</title>
<style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { background: #0f0f1a; color: #eee; font-family: 'Segoe UI', sans-serif; padding: 2rem; }
    .card { max-width: 700px; margin: 2rem auto; background: #1a1a2e; border: 1px solid rgba(233,69,96,0.3); border-radius: 16px; overflow: hidden; }
    .card-header { background: linear-gradient(135deg,#e94560,#c23152); padding: 1.5rem 2rem; }
    .card-header h1 { font-size: 1.5rem; color: #fff; }
    .card-header p  { color: rgba(255,255,255,0.8); font-size: 0.9rem; margin-top: 0.3rem; }
    .card-body { padding: 2rem; }
    .log-item { padding: 0.5rem 0.75rem; border-radius: 6px; margin-bottom: 0.5rem; font-size: 0.9rem; }
    .log-ok   { background: rgba(46,204,113,0.1); border-left: 3px solid #2ecc71; }
    .log-skip { background: rgba(149,165,166,0.1); border-left: 3px solid #95a5a6; }
    .log-err  { background: rgba(231,76,60,0.15);  border-left: 3px solid #e74c3c; }
    .badge { display:inline-block; padding:0.4rem 1rem; border-radius:20px; font-weight:700; margin-bottom:1.5rem; font-size:1rem; }
    .badge-ok  { background:rgba(46,204,113,0.15); color:#2ecc71; border:1px solid #2ecc71; }
    .badge-err { background:rgba(231,76,60,0.15);  color:#e74c3c; border:1px solid #e74c3c; }
    .btn { display:inline-block; padding:0.75rem 1.5rem; border-radius:8px; text-decoration:none; font-weight:600; margin-top:1.5rem; margin-right:0.75rem; }
    .btn-red  { background:#e94560; color:#fff; }
    .btn-grey { background:rgba(255,255,255,0.1); color:#fff; border:1px solid rgba(255,255,255,0.2); }
</style>
</head>
<body>
<div class="card">
    <div class="card-header">
        <h1>🚀 TravelMate — Database Setup</h1>
        <p>Runs once to create/fix all required tables and columns.</p>
    </div>
    <div class="card-body">
        <?php if ($allOk): ?>
            <div class="badge badge-ok">✅ Migration Successful</div>
        <?php else: ?>
            <div class="badge badge-err">⚠️ Migration completed with errors</div>
        <?php endif; ?>

        <?php foreach ($log as $item):
            $cls = str_starts_with($item, '✅') ? 'log-ok' : 'log-skip';
        ?>
            <div class="log-item <?= $cls ?>"><?= htmlspecialchars($item) ?></div>
        <?php endforeach; ?>

        <?php foreach ($errors as $err): ?>
            <div class="log-item log-err"><?= htmlspecialchars($err) ?></div>
        <?php endforeach; ?>

        <a href="/travelmate1/frontend/register.php" class="btn btn-red">👤 Go to Register</a>
        <a href="/travelmate1/frontend/login.php" class="btn btn-grey">🔐 Go to Login</a>
    </div>
</div>
</body>
</html>
