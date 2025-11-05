<?php
/**
 * Neural Nexus - File Serving Endpoint
 * Securely serves downloaded files using tokens
 */

require_once '../config/config.php';

$token = sanitize($_GET['token'] ?? '');

if (empty($token)) {
    http_response_code(400);
    die('Invalid token');
}

try {
    $db = getDB();
    
    // Get download info from token
    $stmt = $db->prepare("
        SELECT dt.*, pf.filename, pf.original_name, pf.file_path, pf.file_size, pf.file_type
        FROM download_tokens dt
        JOIN project_files pf ON dt.file_id = pf.id
        WHERE dt.token = ? AND dt.expires_at > NOW()
    ");
    $stmt->execute([$token]);
    $download = $stmt->fetch();
    
    if (!$download) {
        http_response_code(404);
        die('Download link expired or invalid');
    }
    
    // Check if user matches (additional security)
    if (isLoggedIn() && $download['user_id'] != $_SESSION['user_id']) {
        http_response_code(403);
        die('Access denied');
    }
    
    $file_path = UPLOADS_PATH . '/projects/files/' . $download['filename'];
    
    if (!file_exists($file_path)) {
        http_response_code(404);
        die('File not found');
    }
    
    // Delete the token after use (one-time download)
    $db->prepare("DELETE FROM download_tokens WHERE token = ?")->execute([$token]);
    
    // Set headers for file download
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $download['original_name'] . '"');
    header('Content-Length: ' . $download['file_size']);
    header('Cache-Control: no-cache, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    // Output file
    readfile($file_path);
    
} catch (Exception $e) {
    http_response_code(500);
    die('Download failed: ' . $e->getMessage());
}
?>
