<?php
/**
 * Neural Nexus - Admin Projects API
 * Handles project management operations for admin panel
 */

require_once '../../config/config.php';

header('Content-Type: application/json');

// Check if user is logged in and is admin
if (!isLoggedIn() || !isAdmin()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$response = ['success' => false, 'message' => ''];

try {
    $db = getDB();
    
    switch ($action) {
        case 'create':
            handleCreateProject($db);
            break;
            
        case 'get':
            handleGetProject($db);
            break;
            
        case 'update':
            handleUpdateProject($db);
            break;
            
        case 'delete':
            handleDeleteProject($db);
            break;
            
        case 'toggle_featured':
            handleToggleFeatured($db);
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
 * Handle project creation
 */
function handleCreateProject($db) {
    global $response;
    
    $title = sanitize($_POST['title'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $content = sanitize($_POST['content'] ?? '');
    $category_id = intval($_POST['category_id'] ?? 0) ?: null;
    $difficulty = sanitize($_POST['difficulty'] ?? 'beginner');
    $technologies = sanitize($_POST['technologies'] ?? '');
    $github_url = sanitize($_POST['github_url'] ?? '');
    $status = sanitize($_POST['status'] ?? 'draft');
    
    // Validation
    if (empty($title) || empty($content)) {
        throw new Exception('Title and content are required');
    }
    
    if (!in_array($difficulty, ['beginner', 'intermediate', 'advanced'])) {
        throw new Exception('Invalid difficulty level');
    }
    
    if (!in_array($status, ['draft', 'published', 'archived'])) {
        throw new Exception('Invalid status');
    }
    
    if ($github_url && !filter_var($github_url, FILTER_VALIDATE_URL)) {
        throw new Exception('Invalid GitHub URL');
    }
    
    // Generate unique slug
    $slug = generateUniqueSlug($db, $title, 'projects');
    
    // Handle image upload
    $image = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $image = handleImageUpload($_FILES['image']);
    }
    
    // Handle project file upload
    $file_path = null;
    if (isset($_FILES['file_path']) && $_FILES['file_path']['error'] === UPLOAD_ERR_OK) {
        $file_path = handleFileUpload($_FILES['file_path']);
    }
    
    // Insert project
    $stmt = $db->prepare("
        INSERT INTO projects (
            title, slug, description, content, image, file_path, category_id, 
            difficulty, technologies, github_url, status, created_by, 
            created_at, updated_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
    ");
    
    $created_by = $_SESSION['user_id'];
    
    if ($stmt->execute([
        $title, $slug, $description, $content, $image, $file_path, $category_id,
        $difficulty, $technologies, $github_url, $status, $created_by
    ])) {
        $project_id = $db->lastInsertId();
        
        $response['success'] = true;
        $response['message'] = 'Project created successfully!';
        $response['project_id'] = $project_id;
    } else {
        throw new Exception('Failed to create project');
    }
}

/**
 * Handle getting project details
 */
function handleGetProject($db) {
    global $response;
    
    $project_id = intval($_GET['id'] ?? 0);
    
    if (!$project_id) {
        throw new Exception('Invalid project ID');
    }
    
    $stmt = $db->prepare("
        SELECT p.*, cat.name as category_name, u.name as author_name
        FROM projects p 
        LEFT JOIN categories cat ON p.category_id = cat.id 
        LEFT JOIN users u ON p.created_by = u.id
        WHERE p.id = ?
    ");
    $stmt->execute([$project_id]);
    $project = $stmt->fetch();
    
    if (!$project) {
        throw new Exception('Project not found');
    }
    
    $response['success'] = true;
    $response['project'] = $project;
}

/**
 * Handle project update
 */
function handleUpdateProject($db) {
    global $response;
    
    $project_id = intval($_POST['project_id'] ?? 0);
    $title = sanitize($_POST['title'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $content = sanitize($_POST['content'] ?? '');
    $category_id = intval($_POST['category_id'] ?? 0) ?: null;
    $difficulty = sanitize($_POST['difficulty'] ?? 'beginner');
    $technologies = sanitize($_POST['technologies'] ?? '');
    $github_url = sanitize($_POST['github_url'] ?? '');
    $status = sanitize($_POST['status'] ?? 'draft');
    
    // Validation
    if (!$project_id) {
        throw new Exception('Invalid project ID');
    }
    
    if (empty($title) || empty($content)) {
        throw new Exception('Title and content are required');
    }
    
    // Get current project data
    $stmt = $db->prepare("SELECT * FROM projects WHERE id = ?");
    $stmt->execute([$project_id]);
    $current_project = $stmt->fetch();
    
    if (!$current_project) {
        throw new Exception('Project not found');
    }
    
    // Generate new slug if title changed
    $slug = $current_project['slug'];
    if ($title !== $current_project['title']) {
        $slug = generateUniqueSlug($db, $title, 'projects', $project_id);
    }
    
    // Handle image upload
    $image = $current_project['image'];
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        // Delete old image
        if ($image && file_exists(UPLOADS_PATH . '/projects/' . $image)) {
            unlink(UPLOADS_PATH . '/projects/' . $image);
        }
        $image = handleImageUpload($_FILES['image']);
    }
    
    // Handle file upload
    $file_path = $current_project['file_path'];
    if (isset($_FILES['file_path']) && $_FILES['file_path']['error'] === UPLOAD_ERR_OK) {
        // Delete old file
        if ($file_path && file_exists(UPLOADS_PATH . '/projects/' . $file_path)) {
            unlink(UPLOADS_PATH . '/projects/' . $file_path);
        }
        $file_path = handleFileUpload($_FILES['file_path']);
    }
    
    // Update project
    $stmt = $db->prepare("
        UPDATE projects SET 
        title = ?, slug = ?, description = ?, content = ?, image = ?, file_path = ?, 
        category_id = ?, difficulty = ?, technologies = ?, github_url = ?, 
        status = ?, updated_at = NOW()
        WHERE id = ?
    ");
    
    if ($stmt->execute([
        $title, $slug, $description, $content, $image, $file_path, $category_id,
        $difficulty, $technologies, $github_url, $status, $project_id
    ])) {
        $response['success'] = true;
        $response['message'] = 'Project updated successfully!';
    } else {
        throw new Exception('Failed to update project');
    }
}

/**
 * Handle project deletion
 */
function handleDeleteProject($db) {
    global $response;
    
    $project_id = intval($_POST['project_id'] ?? 0);
    
    if (!$project_id) {
        throw new Exception('Invalid project ID');
    }
    
    // Get project data for cleanup
    $stmt = $db->prepare("SELECT image, file_path FROM projects WHERE id = ?");
    $stmt->execute([$project_id]);
    $project = $stmt->fetch();
    
    if (!$project) {
        throw new Exception('Project not found');
    }
    
    // Begin transaction
    $db->beginTransaction();
    
    try {
        // Delete related data
        $db->prepare("DELETE FROM downloads WHERE project_id = ?")->execute([$project_id]);
        
        // Delete project
        $stmt = $db->prepare("DELETE FROM projects WHERE id = ?");
        $stmt->execute([$project_id]);
        
        // Commit transaction
        $db->commit();
        
        // Delete files if they exist
        if ($project['image'] && file_exists(UPLOADS_PATH . '/projects/' . $project['image'])) {
            unlink(UPLOADS_PATH . '/projects/' . $project['image']);
        }
        if ($project['file_path'] && file_exists(UPLOADS_PATH . '/projects/' . $project['file_path'])) {
            unlink(UPLOADS_PATH . '/projects/' . $project['file_path']);
        }
        
        $response['success'] = true;
        $response['message'] = 'Project deleted successfully!';
        
    } catch (Exception $e) {
        $db->rollback();
        throw new Exception('Failed to delete project: ' . $e->getMessage());
    }
}

/**
 * Handle toggle featured status
 */
function handleToggleFeatured($db) {
    global $response;
    
    $project_id = intval($_POST['project_id'] ?? 0);
    
    if (!$project_id) {
        throw new Exception('Invalid project ID');
    }
    
    // Toggle featured status
    $stmt = $db->prepare("UPDATE projects SET is_featured = NOT is_featured, updated_at = NOW() WHERE id = ?");
    
    if ($stmt->execute([$project_id])) {
        // Get new status
        $stmt = $db->prepare("SELECT is_featured FROM projects WHERE id = ?");
        $stmt->execute([$project_id]);
        $is_featured = $stmt->fetchColumn();
        
        $response['success'] = true;
        $response['message'] = $is_featured ? 'Project marked as featured!' : 'Project unmarked as featured!';
        $response['is_featured'] = (bool)$is_featured;
    } else {
        throw new Exception('Failed to toggle featured status');
    }
}

/**
 * Generate unique slug for project
 */
function generateUniqueSlug($db, $title, $table, $exclude_id = null) {
    $base_slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title)));
    $base_slug = trim($base_slug, '-');
    
    $slug = $base_slug;
    $counter = 1;
    
    while (true) {
        $sql = "SELECT id FROM {$table} WHERE slug = ?";
        $params = [$slug];
        
        if ($exclude_id) {
            $sql .= " AND id != ?";
            $params[] = $exclude_id;
        }
        
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        
        if (!$stmt->fetch()) {
            break;
        }
        
        $slug = $base_slug . '-' . $counter;
        $counter++;
    }
    
    return $slug;
}

/**
 * Handle image upload
 */
function handleImageUpload($file) {
    // Validate file type
    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
    if (!in_array($file['type'], $allowed_types)) {
        throw new Exception('Invalid file type. Only JPEG, PNG, GIF, and WebP are allowed');
    }
    
    // Validate file size (max 5MB)
    if ($file['size'] > 5 * 1024 * 1024) {
        throw new Exception('File size too large. Maximum 5MB allowed');
    }
    
    // Create upload directory if it doesn't exist
    $upload_dir = UPLOADS_PATH . '/projects';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'project_img_' . uniqid() . '.' . $extension;
    $file_path = $upload_dir . '/' . $filename;
    
    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $file_path)) {
        throw new Exception('Failed to save uploaded file');
    }
    
    return $filename;
}

/**
 * Handle project file upload (ZIP, etc.)
 */
function handleFileUpload($file) {
    // Validate file type
    $allowed_types = ['application/zip', 'application/x-zip-compressed', 'application/x-rar-compressed', 'application/x-tar', 'application/gzip'];
    $allowed_extensions = ['zip', 'rar', 'tar', 'gz'];
    
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if (!in_array($file['type'], $allowed_types) && !in_array($file_extension, $allowed_extensions)) {
        throw new Exception('Invalid file type. Only ZIP, RAR, TAR, and GZ files are allowed');
    }
    
    // Validate file size (max 50MB)
    if ($file['size'] > 50 * 1024 * 1024) {
        throw new Exception('File size too large. Maximum 50MB allowed');
    }
    
    // Create upload directory if it doesn't exist
    $upload_dir = UPLOADS_PATH . '/projects';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'project_file_' . uniqid() . '.' . $extension;
    $file_path = $upload_dir . '/' . $filename;
    
    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $file_path)) {
        throw new Exception('Failed to save uploaded file');
    }
    
    return $filename;
}
?>
