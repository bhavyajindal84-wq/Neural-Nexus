<?php
/**
 * Neural Nexus - Admin Courses API
 * Handles course management operations for admin panel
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
            handleCreateCourse($db);
            break;
            
        case 'get':
            handleGetCourse($db);
            break;
            
        case 'update':
            handleUpdateCourse($db);
            break;
            
        case 'delete':
            handleDeleteCourse($db);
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
 * Handle course creation
 */
function handleCreateCourse($db) {
    global $response;
    
    $title = sanitize($_POST['title'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $content = sanitize($_POST['content'] ?? '');
    $category_id = intval($_POST['category_id'] ?? 0) ?: null;
    $difficulty = sanitize($_POST['difficulty'] ?? 'beginner');
    $price = floatval($_POST['price'] ?? 0);
    $duration = intval($_POST['duration'] ?? 1);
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
    
    if ($price < 0) {
        throw new Exception('Price cannot be negative');
    }
    
    // Generate unique slug
    $slug = generateUniqueSlug($db, $title, 'courses');
    
    // Handle thumbnail upload
    $thumbnail = null;
    if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] === UPLOAD_ERR_OK) {
        $thumbnail = handleThumbnailUpload($_FILES['thumbnail']);
    }
    
    // Insert course
    $stmt = $db->prepare("
        INSERT INTO courses (
            title, slug, description, content, thumbnail, category_id, 
            difficulty, duration_hours, instructor_id, price, status, 
            created_at, updated_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
    ");
    
    $instructor_id = $_SESSION['user_id']; // Current admin/instructor
    
    if ($stmt->execute([
        $title, $slug, $description, $content, $thumbnail, $category_id,
        $difficulty, $duration, $instructor_id, $price, $status
    ])) {
        $course_id = $db->lastInsertId();
        
        $response['success'] = true;
        $response['message'] = 'Course created successfully!';
        $response['course_id'] = $course_id;
    } else {
        throw new Exception('Failed to create course');
    }
}

/**
 * Handle getting course details
 */
function handleGetCourse($db) {
    global $response;
    
    $course_id = intval($_GET['id'] ?? 0);
    
    if (!$course_id) {
        throw new Exception('Invalid course ID');
    }
    
    $stmt = $db->prepare("
        SELECT c.*, cat.name as category_name, u.name as instructor_name
        FROM courses c 
        LEFT JOIN categories cat ON c.category_id = cat.id 
        LEFT JOIN users u ON c.instructor_id = u.id
        WHERE c.id = ?
    ");
    $stmt->execute([$course_id]);
    $course = $stmt->fetch();
    
    if (!$course) {
        throw new Exception('Course not found');
    }
    
    $response['success'] = true;
    $response['course'] = $course;
}

/**
 * Handle course update
 */
function handleUpdateCourse($db) {
    global $response;
    
    $course_id = intval($_POST['course_id'] ?? 0);
    $title = sanitize($_POST['title'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $content = sanitize($_POST['content'] ?? '');
    $category_id = intval($_POST['category_id'] ?? 0) ?: null;
    $difficulty = sanitize($_POST['difficulty'] ?? 'beginner');
    $price = floatval($_POST['price'] ?? 0);
    $duration = intval($_POST['duration'] ?? 1);
    $status = sanitize($_POST['status'] ?? 'draft');
    
    // Validation
    if (!$course_id) {
        throw new Exception('Invalid course ID');
    }
    
    if (empty($title) || empty($content)) {
        throw new Exception('Title and content are required');
    }
    
    // Get current course data
    $stmt = $db->prepare("SELECT * FROM courses WHERE id = ?");
    $stmt->execute([$course_id]);
    $current_course = $stmt->fetch();
    
    if (!$current_course) {
        throw new Exception('Course not found');
    }
    
    // Generate new slug if title changed
    $slug = $current_course['slug'];
    if ($title !== $current_course['title']) {
        $slug = generateUniqueSlug($db, $title, 'courses', $course_id);
    }
    
    // Handle thumbnail upload
    $thumbnail = $current_course['thumbnail'];
    if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] === UPLOAD_ERR_OK) {
        // Delete old thumbnail
        if ($thumbnail && file_exists(UPLOADS_PATH . '/courses/' . $thumbnail)) {
            unlink(UPLOADS_PATH . '/courses/' . $thumbnail);
        }
        $thumbnail = handleThumbnailUpload($_FILES['thumbnail']);
    }
    
    // Update course
    $stmt = $db->prepare("
        UPDATE courses SET 
        title = ?, slug = ?, description = ?, content = ?, thumbnail = ?, 
        category_id = ?, difficulty = ?, duration_hours = ?, price = ?, 
        status = ?, updated_at = NOW()
        WHERE id = ?
    ");
    
    if ($stmt->execute([
        $title, $slug, $description, $content, $thumbnail, $category_id,
        $difficulty, $duration, $price, $status, $course_id
    ])) {
        $response['success'] = true;
        $response['message'] = 'Course updated successfully!';
    } else {
        throw new Exception('Failed to update course');
    }
}

/**
 * Handle course deletion
 */
function handleDeleteCourse($db) {
    global $response;
    
    $course_id = intval($_POST['course_id'] ?? 0);
    
    if (!$course_id) {
        throw new Exception('Invalid course ID');
    }
    
    // Get course data for cleanup
    $stmt = $db->prepare("SELECT thumbnail FROM courses WHERE id = ?");
    $stmt->execute([$course_id]);
    $course = $stmt->fetch();
    
    if (!$course) {
        throw new Exception('Course not found');
    }
    
    // Begin transaction
    $db->beginTransaction();
    
    try {
        // Delete related data
        $db->prepare("DELETE FROM enrollments WHERE course_id = ?")->execute([$course_id]);
        $db->prepare("DELETE FROM course_lessons WHERE course_id = ?")->execute([$course_id]);
        
        // Delete course
        $stmt = $db->prepare("DELETE FROM courses WHERE id = ?");
        $stmt->execute([$course_id]);
        
        // Commit transaction
        $db->commit();
        
        // Delete thumbnail file if exists
        if ($course['thumbnail'] && file_exists(UPLOADS_PATH . '/courses/' . $course['thumbnail'])) {
            unlink(UPLOADS_PATH . '/courses/' . $course['thumbnail']);
        }
        
        $response['success'] = true;
        $response['message'] = 'Course deleted successfully!';
        
    } catch (Exception $e) {
        $db->rollback();
        throw new Exception('Failed to delete course: ' . $e->getMessage());
    }
}

/**
 * Handle toggle featured status
 */
function handleToggleFeatured($db) {
    global $response;
    
    $course_id = intval($_POST['course_id'] ?? 0);
    
    if (!$course_id) {
        throw new Exception('Invalid course ID');
    }
    
    // Toggle featured status
    $stmt = $db->prepare("UPDATE courses SET is_featured = NOT is_featured, updated_at = NOW() WHERE id = ?");
    
    if ($stmt->execute([$course_id])) {
        // Get new status
        $stmt = $db->prepare("SELECT is_featured FROM courses WHERE id = ?");
        $stmt->execute([$course_id]);
        $is_featured = $stmt->fetchColumn();
        
        $response['success'] = true;
        $response['message'] = $is_featured ? 'Course marked as featured!' : 'Course unmarked as featured!';
        $response['is_featured'] = (bool)$is_featured;
    } else {
        throw new Exception('Failed to toggle featured status');
    }
}

/**
 * Generate unique slug for course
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
 * Handle thumbnail upload
 */
function handleThumbnailUpload($file) {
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
    $upload_dir = UPLOADS_PATH . '/courses';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'course_' . uniqid() . '.' . $extension;
    $file_path = $upload_dir . '/' . $filename;
    
    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $file_path)) {
        throw new Exception('Failed to save uploaded file');
    }
    
    return $filename;
}
?>
