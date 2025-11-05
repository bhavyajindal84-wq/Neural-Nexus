<?php
/**
 * Neural Nexus - ZIP File Serving Endpoint
 * Securely serves project ZIP downloads using tokens
 */

require_once '../config/config.php';

$token = sanitize($_GET['token'] ?? '');

if (empty($token)) {
    http_response_code(400);
    die('Invalid token');
}

try {
    $db = getDB();
    
    // Get ZIP download info from token
    $stmt = $db->prepare("
        SELECT zd.*, p.title as project_title
        FROM zip_downloads zd
        JOIN projects p ON zd.project_id = p.id
        WHERE zd.token = ? AND zd.expires_at > NOW()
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
    
    $zip_path = $download['zip_path'];
    
    if (!file_exists($zip_path)) {
        http_response_code(404);
        die('ZIP file not found');
    }
    
    // Generate filename
    $filename = sanitize($download['project_title']) . '_project.zip';
    $filename = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $filename);
    
    // Delete the token after use (one-time download)
    $db->prepare("DELETE FROM zip_downloads WHERE token = ?")->execute([$token]);
    
    // Set headers for ZIP download
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . filesize($zip_path));
    header('Cache-Control: no-cache, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    // Output ZIP file
    readfile($zip_path);
    
    // Clean up temporary ZIP file
    unlink($zip_path);
    
} catch (Exception $e) {
    http_response_code(500);
    die('Download failed: ' . $e->getMessage());
}
?>
