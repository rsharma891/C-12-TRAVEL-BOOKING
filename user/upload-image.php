<?php
/**
 * user/upload-image.php — Profile Image Upload Handler
 *
 * Security:
 *   - Requires login
 *   - CSRF validated
 *   - MIME type checked via finfo (not just extension)
 *   - Max 2MB
 *   - Accepts JPG/PNG only
 *   - Renames to {user_id}.{ext} (overwrites previous, no orphan files)
 *   - Saves to /assets/images/users/
 *   - Updates profile_image column in users table
 */
require_once '../config/helpers.php';
requireLogin();

// Only accept POST with a file
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: profile.php');
    exit;
}

validateCSRFToken();

$userId  = (int) $_SESSION['user_id'];
$mysqli  = getDBConnection();

// ── Check a file was uploaded ────────────────────────────────────
if (!isset($_FILES['profile_image']) || $_FILES['profile_image']['error'] !== UPLOAD_ERR_OK) {
    $errCode = $_FILES['profile_image']['error'] ?? -1;
    $errMsg  = match($errCode) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'File exceeds maximum allowed size (2MB).',
        UPLOAD_ERR_NO_FILE                         => 'No file was selected.',
        default                                    => 'File upload failed. Please try again.',
    };
    $_SESSION['flash_error'] = $errMsg;
    header('Location: profile.php');
    exit;
}

$file = $_FILES['profile_image'];

// ── Size check (max 2MB) ─────────────────────────────────────────
if ($file['size'] > 2 * 1024 * 1024) {
    $_SESSION['flash_error'] = 'File size exceeds the 2MB limit. Please upload a smaller image.';
    header('Location: profile.php');
    exit;
}

// ── MIME type check via finfo (secure — ignores the file extension) ─
$finfo    = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

$allowedMimes = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
];

if (!array_key_exists($mimeType, $allowedMimes)) {
    $_SESSION['flash_error'] = 'Invalid file type. Only JPG and PNG images are accepted.';
    header('Location: profile.php');
    exit;
}

// ── Build destination path ────────────────────────────────────────
$ext        = $allowedMimes[$mimeType];
$filename   = $userId . '.' . $ext;           // e.g. "42.jpg"
$uploadDir  = __DIR__ . '/../assets/images/users/';
$destPath   = $uploadDir . $filename;

// Ensure directory exists
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// ── Delete old image files for this user (any extension) ─────────
foreach (glob($uploadDir . $userId . '.*') as $oldFile) {
    if (is_file($oldFile)) {
        unlink($oldFile);
    }
}

// ── Move uploaded file ────────────────────────────────────────────
if (!move_uploaded_file($file['tmp_name'], $destPath)) {
    $_SESSION['flash_error'] = 'Failed to save the uploaded image. Please try again.';
    header('Location: profile.php');
    exit;
}

// ── Update DB ─────────────────────────────────────────────────────
$ok = mysqlExecute(
    $mysqli,
    'UPDATE users SET profile_image = ? WHERE user_id = ?',
    [$filename, $userId],
    'si'
);

if ($ok) {
    $_SESSION['flash_success'] = '✅ Profile picture updated successfully!';
} else {
    // File was saved but DB failed — still show partial success
    $_SESSION['flash_error'] = 'Image saved but database update failed. Please try again.';
}

header('Location: profile.php');
exit;
