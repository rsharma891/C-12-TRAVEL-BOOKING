<?php
/**
 * Profile Picture Upload API
 */
require_once '../config/helpers.php';
requireLogin();

$mysqli = getDBConnection();
$userId = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Basic CSRF validation from POST
    $csrfToken = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    validateCSRFToken($csrfToken);

    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['profile_picture'];
        
        // Validate size (max 5MB)
        if ($file['size'] > 5 * 1024 * 1024) {
            jsonResponse(['success' => false, 'message' => 'File size exceeds 5MB limit.'], 400);
        }
        
        // Validate MIME type
        $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        if (!in_array($mimeType, $allowedTypes)) {
            jsonResponse(['success' => false, 'message' => 'Invalid file type. Only JPG, PNG, and WebP are allowed.'], 400);
        }
        
        // Generate valid filename
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'user_' . $userId . '_' . time() . '.' . $ext;
        $uploadDir = '../assets/uploads/profiles/';
        
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        $destination = $uploadDir . $filename;
        
        if (move_uploaded_file($file['tmp_name'], $destination)) {
            // Update db
            // First fetch old image to delete it if exists
            $old = mysqliFetchOne($mysqli, "SELECT profile_picture FROM users WHERE user_id = ?", [$userId], 'i');
            if ($old && $old['profile_picture']) {
                $oldPath = $uploadDir . $old['profile_picture'];
                if (file_exists($oldPath)) {
                    unlink($oldPath);
                }
            }
            
            mysqlExecute($mysqli, "UPDATE users SET profile_picture = ? WHERE user_id = ?", [$filename, $userId], 'si');
            
            jsonResponse([
                'success' => true, 
                'message' => 'Profile picture updated successfully.',
                'data' => [
                    'profile_picture' => $uploadDir . $filename
                ]
            ]);
        } else {
            jsonResponse(['success' => false, 'message' => 'Failed to save uploaded file.'], 500);
        }
    } else {
        jsonResponse(['success' => false, 'message' => 'No file uploaded or an error occurred during upload.'], 400);
    }
} else {
    jsonResponse(['success' => false, 'message' => 'Invalid request method.'], 405);
}
