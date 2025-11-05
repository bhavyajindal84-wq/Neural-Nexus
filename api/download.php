<?php
/**
 * Neural Nexus - Download API
 * Handles project and file downloads
 */

require_once '../config/config.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please login to download files']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';
$response = ['success' => false, 'message' => ''];

try {
    $db = getDB();
    
    switch ($action) {
        case 'download_file':
            handleFileDownload($db, $input);
            break;
            
        case 'download_project':
            handleProjectDownload($db, $input);
            break;
            
        default:
            throw new Exception('Invalid action');
    }
    
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    http_response_code(400);
}

echo json_encode($response);
exit;

/**
 * Handle individual file download
 */
function handleFileDownload($db, $input) {
    global $response;
    
    $file_id = intval($input['file_id'] ?? 0);
    $project_id = intval($input['project_id'] ?? 0);
    $user_id = $_SESSION['user_id'];
    
    if (!$file_id || !$project_id) {
        throw new Exception('Invalid file or project ID');
    }
    
    // Get file details
    $stmt = $db->prepare("
        SELECT pf.*, p.title as project_title, p.is_premium, p.price
        FROM project_files pf
        JOIN projects p ON pf.project_id = p.id
        WHERE pf.id = ? AND pf.project_id = ? AND p.status = 'published'
    ");
    $stmt->execute([$file_id, $project_id]);
    $file = $stmt->fetch();
    
    if (!$file) {
        throw new Exception('File not found');
    }
    
    // Check if project is premium and user has access
    if ($file['is_premium'] && $file['price'] > 0) {
        $access_check = $db->prepare("
            SELECT id FROM orders o
            JOIN order_items oi ON o.id = oi.order_id
            WHERE o.user_id = ? AND oi.item_type = 'project' 
            AND oi.item_id = ? AND o.payment_status = 'completed'
        ");
        $access_check->execute([$user_id, $project_id]);
        
        if (!$access_check->fetch()) {
            throw new Exception('You need to purchase this project to download files');
        }
    }
    
    // Check if file exists
    $file_path = UPLOADS_PATH . '/projects/files/' . $file['filename'];
    if (!file_exists($file_path)) {
        throw new Exception('File not found on server');
    }
    
    // Log download
    $log_stmt = $db->prepare("
        INSERT INTO downloads (user_id, project_id, file_id, download_date, ip_address)
        VALUES (?, ?, ?, NOW(), ?)
    ");
    $log_stmt->execute([$user_id, $project_id, $file_id, $_SERVER['REMOTE_ADDR']]);
    
    // Update download count
    $db->prepare("UPDATE project_files SET download_count = download_count + 1 WHERE id = ?")->execute([$file_id]);
    $db->prepare("UPDATE projects SET downloads_count = downloads_count + 1 WHERE id = ?")->execute([$project_id]);
    
    // Generate secure download URL (for security, we'll use a token-based system)
    $download_token = bin2hex(random_bytes(32));
    
    // Store download token temporarily (you might want to create a downloads_tokens table)
    $token_stmt = $db->prepare("
        INSERT INTO download_tokens (token, file_id, user_id, expires_at, created_at)
        VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR), NOW())
        ON DUPLICATE KEY UPDATE 
        token = VALUES(token), expires_at = VALUES(expires_at)
    ");
    
    // For now, we'll create the table if it doesn't exist
    $db->exec("
        CREATE TABLE IF NOT EXISTS download_tokens (
            id INT PRIMARY KEY AUTO_INCREMENT,
            token VARCHAR(64) UNIQUE NOT NULL,
            file_id INT NOT NULL,
            user_id INT NOT NULL,
            expires_at DATETIME NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_token (token),
            INDEX idx_expires (expires_at)
        )
    ");
    
    $token_stmt->execute([$download_token, $file_id, $user_id]);
    
    $response['success'] = true;
    $response['message'] = 'Download ready';
    $response['download_url'] = SITE_URL . '/api/serve-file.php?token=' . $download_token;
}

/**
 * Handle project download (all files as ZIP)
 */
function handleProjectDownload($db, $input) {
    global $response;
    
    $project_id = intval($input['project_id'] ?? 0);
    $user_id = $_SESSION['user_id'];
    
    if (!$project_id) {
        throw new Exception('Invalid project ID');
    }
    
    // Get project details
    $stmt = $db->prepare("
        SELECT * FROM projects 
        WHERE id = ? AND status = 'published'
    ");
    $stmt->execute([$project_id]);
    $project = $stmt->fetch();
    
    if (!$project) {
        throw new Exception('Project not found');
    }
    
    // Check if project is premium and user has access
    if ($project['is_premium'] && $project['price'] > 0) {
        $access_check = $db->prepare("
            SELECT id FROM orders o
            JOIN order_items oi ON o.id = oi.order_id
            WHERE o.user_id = ? AND oi.item_type = 'project' 
            AND oi.item_id = ? AND o.payment_status = 'completed'
        ");
        $access_check->execute([$user_id, $project_id]);
        
        if (!$access_check->fetch()) {
            throw new Exception('You need to purchase this project to download');
        }
    }
    
    // Get all project files
    $files_stmt = $db->prepare("
        SELECT * FROM project_files 
        WHERE project_id = ?
        ORDER BY created_at DESC
    ");
    $files_stmt->execute([$project_id]);
    $files = $files_stmt->fetchAll();
    
    if (empty($files)) {
        throw new Exception('No files available for download');
    }
    
    // Create ZIP file
    $zip_filename = 'project_' . $project_id . '_' . time() . '.zip';
    $zip_path = UPLOADS_PATH . '/temp/' . $zip_filename;
    
    // Create temp directory if it doesn't exist
    if (!is_dir(UPLOADS_PATH . '/temp')) {
        mkdir(UPLOADS_PATH . '/temp', 0755, true);
    }
    
    $zip = new ZipArchive();
    if ($zip->open($zip_path, ZipArchive::CREATE) !== TRUE) {
        throw new Exception('Cannot create ZIP file');
    }
    
    // Add files to ZIP
    foreach ($files as $file) {
        $file_path = UPLOADS_PATH . '/projects/files/' . $file['filename'];
        if (file_exists($file_path)) {
            $zip->addFile($file_path, $file['original_name']);
        }
    }
    
    // Add README with project info
    $readme_content = "# " . $project['title'] . "\n\n";
    $readme_content .= $project['description'] . "\n\n";
    $readme_content .= "Downloaded from Neural Nexus\n";
    $readme_content .= "Date: " . date('Y-m-d H:i:s') . "\n";
    
    $zip->addFromString('README.txt', $readme_content);
    $zip->close();
    
    // Log download
    $log_stmt = $db->prepare("
        INSERT INTO downloads (user_id, project_id, download_date, ip_address)
        VALUES (?, ?, NOW(), ?)
    ");
    $log_stmt->execute([$user_id, $project_id, $_SERVER['REMOTE_ADDR']]);
    
    // Update download count
    $db->prepare("UPDATE projects SET downloads_count = downloads_count + 1 WHERE id = ?")->execute([$project_id]);
    
    // Generate download token for ZIP file
    $download_token = bin2hex(random_bytes(32));
    
    // Store ZIP download info
    $db->exec("
        CREATE TABLE IF NOT EXISTS zip_downloads (
            id INT PRIMARY KEY AUTO_INCREMENT,
            token VARCHAR(64) UNIQUE NOT NULL,
            project_id INT NOT NULL,
            user_id INT NOT NULL,
            zip_path VARCHAR(500) NOT NULL,
            expires_at DATETIME NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_token (token),
            INDEX idx_expires (expires_at)
        )
    ");
    
    $zip_stmt = $db->prepare("
        INSERT INTO zip_downloads (token, project_id, user_id, zip_path, expires_at)
        VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))
    ");
    $zip_stmt->execute([$download_token, $project_id, $user_id, $zip_path]);
    
    $response['success'] = true;
    $response['message'] = 'Project ZIP created successfully';
    $response['download_url'] = SITE_URL . '/api/serve-zip.php?token=' . $download_token;
}
?>
