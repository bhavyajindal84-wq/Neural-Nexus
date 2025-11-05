<?php
/**
 * Neural Nexus - Admin Categories API
 * Handles category management operations
 */

require_once '../../config/config.php';

header('Content-Type: application/json');

// Check if user is admin
if (!isLoggedIn() || !isAdmin()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

$action = $_POST['action'] ?? '';
$response = ['success' => false, 'message' => ''];

try {
    $db = getDB();
    
    switch ($action) {
        case 'add_category':
            handleAddCategory($db);
            break;
            
        case 'delete_category':
            handleDeleteCategory($db);
            break;
            
        case 'update_category':
            handleUpdateCategory($db);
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
 * Handle adding a new category
 */
function handleAddCategory($db) {
    global $response;
    
    $name = sanitize($_POST['name'] ?? '');
    $slug = sanitize($_POST['slug'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $icon = sanitize($_POST['icon'] ?? 'fas fa-tag');
    $color = sanitize($_POST['color'] ?? '#007bff');
    $status = sanitize($_POST['status'] ?? 'active');
    
    // Validation
    if (empty($name) || empty($slug)) {
        throw new Exception('Name and slug are required');
    }
    
    // Check if slug already exists
    $stmt = $db->prepare("SELECT id FROM categories WHERE slug = ?");
    $stmt->execute([$slug]);
    if ($stmt->fetch()) {
        throw new Exception('Slug already exists. Please choose a different one.');
    }
    
    // Validate color format
    if (!preg_match('/^#[a-f0-9]{6}$/i', $color)) {
        throw new Exception('Invalid color format. Use hex format like #007bff');
    }
    
    // Insert category
    $stmt = $db->prepare("
        INSERT INTO categories (name, slug, description, icon, color, status, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, NOW())
    ");
    
    if ($stmt->execute([$name, $slug, $description, $icon, $color, $status])) {
        $response['success'] = true;
        $response['message'] = 'Category added successfully!';
        $response['category_id'] = $db->lastInsertId();
    } else {
        throw new Exception('Failed to add category');
    }
}

/**
 * Handle deleting a category
 */
function handleDeleteCategory($db) {
    global $response;
    
    $category_id = intval($_POST['category_id'] ?? 0);
    
    if (!$category_id) {
        throw new Exception('Invalid category ID');
    }
    
    // Check if category exists
    $stmt = $db->prepare("SELECT name FROM categories WHERE id = ?");
    $stmt->execute([$category_id]);
    $category = $stmt->fetch();
    
    if (!$category) {
        throw new Exception('Category not found');
    }
    
    // Check if category is being used by projects or courses
    $usage_check = $db->prepare("
        SELECT 
            (SELECT COUNT(*) FROM projects WHERE category_id = ?) as project_count,
            (SELECT COUNT(*) FROM courses WHERE category_id = ?) as course_count
    ");
    $usage_check->execute([$category_id, $category_id]);
    $usage = $usage_check->fetch();
    
    if ($usage['project_count'] > 0 || $usage['course_count'] > 0) {
        throw new Exception('Cannot delete category. It is being used by ' . 
                          ($usage['project_count'] + $usage['course_count']) . ' items.');
    }
    
    // Delete category
    $stmt = $db->prepare("DELETE FROM categories WHERE id = ?");
    
    if ($stmt->execute([$category_id])) {
        $response['success'] = true;
        $response['message'] = 'Category "' . $category['name'] . '" deleted successfully!';
    } else {
        throw new Exception('Failed to delete category');
    }
}

/**
 * Handle updating a category
 */
function handleUpdateCategory($db) {
    global $response;
    
    $category_id = intval($_POST['category_id'] ?? 0);
    $name = sanitize($_POST['name'] ?? '');
    $slug = sanitize($_POST['slug'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $icon = sanitize($_POST['icon'] ?? 'fas fa-tag');
    $color = sanitize($_POST['color'] ?? '#007bff');
    $status = sanitize($_POST['status'] ?? 'active');
    
    // Validation
    if (!$category_id) {
        throw new Exception('Invalid category ID');
    }
    
    if (empty($name) || empty($slug)) {
        throw new Exception('Name and slug are required');
    }
    
    // Check if category exists
    $stmt = $db->prepare("SELECT id FROM categories WHERE id = ?");
    $stmt->execute([$category_id]);
    if (!$stmt->fetch()) {
        throw new Exception('Category not found');
    }
    
    // Check if slug already exists (excluding current category)
    $stmt = $db->prepare("SELECT id FROM categories WHERE slug = ? AND id != ?");
    $stmt->execute([$slug, $category_id]);
    if ($stmt->fetch()) {
        throw new Exception('Slug already exists. Please choose a different one.');
    }
    
    // Validate color format
    if (!preg_match('/^#[a-f0-9]{6}$/i', $color)) {
        throw new Exception('Invalid color format. Use hex format like #007bff');
    }
    
    // Update category
    $stmt = $db->prepare("
        UPDATE categories 
        SET name = ?, slug = ?, description = ?, icon = ?, color = ?, status = ?, updated_at = NOW()
        WHERE id = ?
    ");
    
    if ($stmt->execute([$name, $slug, $description, $icon, $color, $status, $category_id])) {
        $response['success'] = true;
        $response['message'] = 'Category updated successfully!';
    } else {
        throw new Exception('Failed to update category');
    }
}
?>
