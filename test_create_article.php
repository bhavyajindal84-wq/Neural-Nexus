<?php
/**
 * Test Article Creation - Direct test of article creation functionality
 */

require_once 'config/config.php';

// Check if user is logged in and admin
if (!isLoggedIn() || !isAdmin()) {
    echo "<h2>Article Creation Test</h2>";
    echo "<p style='color: red;'>You must be logged in as an admin to test this functionality.</p>";
    echo "<p><a href='?page=login'>Login as Admin</a></p>";
    exit;
}

$message = '';
$success = false;

// Handle form submission
if ($_POST && isset($_POST['create_test_article'])) {
    try {
        $db = getDB();
        
        $title = "Test Article - " . date('Y-m-d H:i:s');
        $slug = strtolower(str_replace([' ', ':'], ['-', '-'], $title));
        $excerpt = "This is a test article created to verify the article creation functionality.";
        $content = "# Test Article Content\n\nThis is a test article created on " . date('Y-m-d H:i:s') . ".\n\n## Features Tested\n\n- Article creation\n- Database insertion\n- Slug generation\n- Author assignment\n\n## Content\n\nThis article demonstrates that the article creation system is working properly. You can now create, edit, and manage articles through the admin panel.\n\n**Status**: Working ✅";
        $author_id = $_SESSION['user_id'];
        $status = 'published';
        
        $stmt = $db->prepare("
            INSERT INTO articles (title, slug, excerpt, content, author_id, status, published_at, created_at, updated_at) 
            VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW(), NOW())
        ");
        
        if ($stmt->execute([$title, $slug, $excerpt, $content, $author_id, $status])) {
            $article_id = $db->lastInsertId();
            $message = "✅ Test article created successfully! Article ID: {$article_id}";
            $success = true;
        } else {
            $message = "❌ Failed to create test article";
        }
        
    } catch (Exception $e) {
        $message = "❌ Error: " . $e->getMessage();
    }
}

try {
    $db = getDB();
    
    // Get recent articles
    $recent_articles = $db->query("
        SELECT a.id, a.title, a.status, a.created_at, u.name as author_name
        FROM articles a 
        LEFT JOIN users u ON a.author_id = u.id 
        ORDER BY a.created_at DESC 
        LIMIT 5
    ")->fetchAll();
    
} catch (Exception $e) {
    $recent_articles = [];
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Article Creation Test</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; }
        .success { color: green; background: #d4edda; padding: 10px; border-radius: 5px; }
        .error { color: red; background: #f8d7da; padding: 10px; border-radius: 5px; }
        .form-group { margin: 15px 0; }
        .btn { padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer; }
        .btn:hover { background: #0056b3; }
        table { border-collapse: collapse; width: 100%; margin: 20px 0; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background: #f2f2f2; }
    </style>
</head>
<body>
    <h2>Article Creation Test</h2>
    
    <?php if ($message): ?>
    <div class="<?php echo $success ? 'success' : 'error'; ?>">
        <?php echo $message; ?>
    </div>
    <?php endif; ?>
    
    <h3>Test Article Creation</h3>
    <form method="POST">
        <div class="form-group">
            <button type="submit" name="create_test_article" class="btn">
                Create Test Article
            </button>
        </div>
    </form>
    
    <h3>Recent Articles</h3>
    <?php if (!empty($recent_articles)): ?>
    <table>
        <tr>
            <th>ID</th>
            <th>Title</th>
            <th>Status</th>
            <th>Author</th>
            <th>Created</th>
            <th>Actions</th>
        </tr>
        <?php foreach ($recent_articles as $article): ?>
        <tr>
            <td><?php echo $article['id']; ?></td>
            <td><?php echo htmlspecialchars($article['title']); ?></td>
            <td><?php echo $article['status']; ?></td>
            <td><?php echo htmlspecialchars($article['author_name']); ?></td>
            <td><?php echo date('M j, Y H:i', strtotime($article['created_at'])); ?></td>
            <td>
                <a href="?page=article-detail&slug=<?php echo $article['id']; ?>" target="_blank">View</a> |
                <a href="admin/?section=articles" target="_blank">Edit</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
    <?php else: ?>
    <p>No articles found.</p>
    <?php endif; ?>
    
    <h3>Admin Panel Links</h3>
    <ul>
        <li><a href="admin/?section=articles" target="_blank">Articles Management</a></li>
        <li><a href="admin/?section=dashboard" target="_blank">Admin Dashboard</a></li>
        <li><a href="?page=articles" target="_blank">Public Articles Page</a></li>
    </ul>
    
    <h3>API Test</h3>
    <p>You can also test the API directly:</p>
    <pre>
POST admin/api/articles.php
Content-Type: multipart/form-data

action=create
title=My Test Article
content=This is test content
status=draft
author_id=<?php echo $_SESSION['user_id']; ?>
    </pre>
</body>
</html>
