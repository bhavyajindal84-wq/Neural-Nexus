<?php
/**
 * Neural Nexus - Admin Articles API
 * Handles article management operations
 */

require_once '../../config/config.php';

header('Content-Type: application/json');

// Check if user is admin
if (!isLoggedIn() || !isAdmin()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$action = '';

if ($method === 'GET') {
    $action = $_GET['action'] ?? '';
} else {
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? $_POST['action'] ?? '';
}

$response = ['success' => false, 'message' => ''];

try {
    $db = getDB();
    
    switch ($action) {
        case 'get':
            handleGetArticle($db);
            break;
            
        case 'create':
            handleCreateArticle($db);
            break;
            
        case 'update':
            handleUpdateArticle($db);
            break;
            
        case 'delete':
            handleDeleteArticle($db);
            break;
            
        case 'toggle_featured':
            handleToggleFeatured($db);
            break;
            
        case 'bulk_action':
            handleBulkAction($db);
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
 * Handle getting a single article
 */
function handleGetArticle($db) {
    global $response;
    
    $article_id = intval($_GET['id'] ?? 0);
    
    if (!$article_id) {
        throw new Exception('Article ID is required');
    }
    
    $stmt = $db->prepare("
        SELECT a.*, c.name as category_name, u.name as author_name
        FROM articles a 
        LEFT JOIN categories c ON a.category_id = c.id 
        LEFT JOIN users u ON a.author_id = u.id
        WHERE a.id = ?
    ");
    $stmt->execute([$article_id]);
    $article = $stmt->fetch();
    
    if (!$article) {
        throw new Exception('Article not found');
    }
    
    $response['success'] = true;
    $response['article'] = $article;
}

/**
 * Handle creating a new article
 */
function handleCreateArticle($db) {
    global $response;
    
    $title = sanitize($_POST['title'] ?? '');
    $excerpt = sanitize($_POST['excerpt'] ?? '');
    $content = $_POST['content'] ?? ''; // Don't sanitize content as it may contain HTML
    $category_id = intval($_POST['category_id'] ?? 0) ?: null;
    $author_id = intval($_POST['author_id'] ?? $_SESSION['user_id']);
    $status = sanitize($_POST['status'] ?? 'draft');
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    
    // Validation
    if (empty($title) || empty($content)) {
        throw new Exception('Title and content are required');
    }
    
    // Generate slug from title
    $slug = generateSlug($title, $db);
    
    // Handle file upload
    $featured_image = null;
    if (isset($_FILES['featured_image']) && $_FILES['featured_image']['error'] === UPLOAD_ERR_OK) {
        $featured_image = handleImageUpload($_FILES['featured_image']);
    }
    
    // Set published_at if status is published
    $published_at = ($status === 'published') ? 'NOW()' : 'NULL';
    
    // Insert article
    $stmt = $db->prepare("
        INSERT INTO articles (title, slug, excerpt, content, category_id, author_id, 
                            featured_image, is_featured, status, published_at, created_at, updated_at) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, {$published_at}, NOW(), NOW())
    ");
    
    if ($stmt->execute([$title, $slug, $excerpt, $content, $category_id, $author_id, $featured_image, $is_featured, $status])) {
        $response['success'] = true;
        $response['message'] = 'Article created successfully!';
        $response['article_id'] = $db->lastInsertId();
    } else {
        throw new Exception('Failed to create article');
    }
}

/**
 * Handle updating an existing article
 */
function handleUpdateArticle($db) {
    global $response;
    
    $article_id = intval($_POST['id'] ?? 0);
    $title = sanitize($_POST['title'] ?? '');
    $excerpt = sanitize($_POST['excerpt'] ?? '');
    $content = $_POST['content'] ?? '';
    $category_id = intval($_POST['category_id'] ?? 0) ?: null;
    $author_id = intval($_POST['author_id'] ?? 0);
    $status = sanitize($_POST['status'] ?? 'draft');
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    
    // Validation
    if (!$article_id) {
        throw new Exception('Article ID is required');
    }
    
    if (empty($title) || empty($content)) {
        throw new Exception('Title and content are required');
    }
    
    // Get current article
    $stmt = $db->prepare("SELECT * FROM articles WHERE id = ?");
    $stmt->execute([$article_id]);
    $current_article = $stmt->fetch();
    
    if (!$current_article) {
        throw new Exception('Article not found');
    }
    
    // Generate new slug if title changed
    $slug = $current_article['slug'];
    if ($title !== $current_article['title']) {
        $slug = generateSlug($title, $db, $article_id);
    }
    
    // Handle file upload
    $featured_image = $current_article['featured_image'];
    if (isset($_FILES['featured_image']) && $_FILES['featured_image']['error'] === UPLOAD_ERR_OK) {
        // Delete old image if exists
        if ($featured_image && file_exists(UPLOADS_PATH . '/articles/' . $featured_image)) {
            unlink(UPLOADS_PATH . '/articles/' . $featured_image);
        }
        $featured_image = handleImageUpload($_FILES['featured_image']);
    }
    
    // Update published_at if status changed to published
    $published_at_clause = '';
    if ($status === 'published' && $current_article['status'] !== 'published') {
        $published_at_clause = ', published_at = NOW()';
    } elseif ($status !== 'published') {
        $published_at_clause = ', published_at = NULL';
    }
    
    // Update article
    $stmt = $db->prepare("
        UPDATE articles 
        SET title = ?, slug = ?, excerpt = ?, content = ?, category_id = ?, 
            author_id = ?, featured_image = ?, is_featured = ?, status = ?, 
            updated_at = NOW() {$published_at_clause}
        WHERE id = ?
    ");
    
    if ($stmt->execute([$title, $slug, $excerpt, $content, $category_id, $author_id, $featured_image, $is_featured, $status, $article_id])) {
        $response['success'] = true;
        $response['message'] = 'Article updated successfully!';
    } else {
        throw new Exception('Failed to update article');
    }
}

/**
 * Handle deleting an article
 */
function handleDeleteArticle($db) {
    global $response;
    
    $input = json_decode(file_get_contents('php://input'), true);
    $article_id = intval($input['id'] ?? 0);
    
    if (!$article_id) {
        throw new Exception('Article ID is required');
    }
    
    // Get article to delete associated files
    $stmt = $db->prepare("SELECT featured_image FROM articles WHERE id = ?");
    $stmt->execute([$article_id]);
    $article = $stmt->fetch();
    
    if (!$article) {
        throw new Exception('Article not found');
    }
    
    // Delete the article
    $stmt = $db->prepare("DELETE FROM articles WHERE id = ?");
    
    if ($stmt->execute([$article_id])) {
        // Delete associated image file
        if ($article['featured_image'] && file_exists(UPLOADS_PATH . '/articles/' . $article['featured_image'])) {
            unlink(UPLOADS_PATH . '/articles/' . $article['featured_image']);
        }
        
        $response['success'] = true;
        $response['message'] = 'Article deleted successfully!';
    } else {
        throw new Exception('Failed to delete article');
    }
}

/**
 * Handle toggling featured status
 */
function handleToggleFeatured($db) {
    global $response;
    
    $input = json_decode(file_get_contents('php://input'), true);
    $article_id = intval($input['id'] ?? 0);
    $is_featured = $input['is_featured'] === 'true' ? 1 : 0;
    
    if (!$article_id) {
        throw new Exception('Article ID is required');
    }
    
    $stmt = $db->prepare("UPDATE articles SET is_featured = ?, updated_at = NOW() WHERE id = ?");
    
    if ($stmt->execute([$is_featured, $article_id])) {
        $response['success'] = true;
        $response['message'] = $is_featured ? 'Article marked as featured!' : 'Article removed from featured!';
    } else {
        throw new Exception('Failed to update article');
    }
}

/**
 * Handle bulk actions
 */
function handleBulkAction($db) {
    global $response;
    
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['bulk_action'] ?? '';
    $article_ids = $input['article_ids'] ?? [];
    
    if (empty($article_ids) || !is_array($article_ids)) {
        throw new Exception('No articles selected');
    }
    
    $placeholders = str_repeat('?,', count($article_ids) - 1) . '?';
    
    switch ($action) {
        case 'publish':
            $stmt = $db->prepare("UPDATE articles SET status = 'published', published_at = NOW(), updated_at = NOW() WHERE id IN ({$placeholders})");
            $stmt->execute($article_ids);
            $response['message'] = count($article_ids) . ' articles published successfully!';
            break;
            
        case 'draft':
            $stmt = $db->prepare("UPDATE articles SET status = 'draft', published_at = NULL, updated_at = NOW() WHERE id IN ({$placeholders})");
            $stmt->execute($article_ids);
            $response['message'] = count($article_ids) . ' articles moved to draft!';
            break;
            
        case 'archive':
            $stmt = $db->prepare("UPDATE articles SET status = 'archived', updated_at = NOW() WHERE id IN ({$placeholders})");
            $stmt->execute($article_ids);
            $response['message'] = count($article_ids) . ' articles archived!';
            break;
            
        case 'delete':
            // Get images to delete
            $stmt = $db->prepare("SELECT featured_image FROM articles WHERE id IN ({$placeholders})");
            $stmt->execute($article_ids);
            $images = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            // Delete articles
            $stmt = $db->prepare("DELETE FROM articles WHERE id IN ({$placeholders})");
            $stmt->execute($article_ids);
            
            // Delete image files
            foreach ($images as $image) {
                if ($image && file_exists(UPLOADS_PATH . '/articles/' . $image)) {
                    unlink(UPLOADS_PATH . '/articles/' . $image);
                }
            }
            
            $response['message'] = count($article_ids) . ' articles deleted successfully!';
            break;
            
        default:
            throw new Exception('Invalid bulk action');
    }
    
    $response['success'] = true;
}

/**
 * Generate unique slug from title
 */
function generateSlug($title, $db, $exclude_id = null) {
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title)));
    $slug = trim($slug, '-');
    
    $original_slug = $slug;
    $counter = 1;
    
    while (true) {
        $stmt = $db->prepare("SELECT id FROM articles WHERE slug = ?" . ($exclude_id ? " AND id != ?" : ""));
        $params = [$slug];
        if ($exclude_id) {
            $params[] = $exclude_id;
        }
        $stmt->execute($params);
        
        if (!$stmt->fetch()) {
            break;
        }
        
        $slug = $original_slug . '-' . $counter;
        $counter++;
    }
    
    return $slug;
}

/**
 * Handle image upload
 */
function handleImageUpload($file) {
    $upload_dir = UPLOADS_PATH . '/articles/';
    
    // Create directory if it doesn't exist
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // Validate file type
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (!in_array($file['type'], $allowed_types)) {
        throw new Exception('Invalid file type. Only JPEG, PNG, GIF, and WebP images are allowed.');
    }
    
    // Validate file size (5MB max)
    if ($file['size'] > 5 * 1024 * 1024) {
        throw new Exception('File size too large. Maximum 5MB allowed.');
    }
    
    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid('article_') . '.' . $extension;
    $filepath = $upload_dir . $filename;
    
    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $filepath)) {
        throw new Exception('Failed to upload image');
    }
    
    return $filename;
}
?>
