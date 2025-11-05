<?php
/**
 * Test Admin Articles - Quick verification of admin article functionality
 */

require_once 'config/config.php';

// Check if user is logged in and admin
if (!isLoggedIn() || !isAdmin()) {
    echo "<h2>Admin Articles Test</h2>";
    echo "<p style='color: red;'>You must be logged in as an admin to test this functionality.</p>";
    echo "<p><a href='?page=login'>Login as Admin</a></p>";
    echo "<p><em>Default admin credentials: admin@neuralnexus.com / admin123</em></p>";
    exit;
}

try {
    $db = getDB();
    
    echo "<h2>Admin Articles Test</h2>";
    echo "<p style='color: green;'>✅ Admin access verified!</p>";
    
    // Test database connectivity and article statistics
    $stats = [
        'total_articles' => $db->query("SELECT COUNT(*) FROM articles")->fetchColumn(),
        'published_articles' => $db->query("SELECT COUNT(*) FROM articles WHERE status = 'published'")->fetchColumn(),
        'draft_articles' => $db->query("SELECT COUNT(*) FROM articles WHERE status = 'draft'")->fetchColumn(),
        'featured_articles' => $db->query("SELECT COUNT(*) FROM articles WHERE is_featured = 1")->fetchColumn()
    ];
    
    echo "<h3>Article Statistics:</h3>";
    echo "<ul>";
    echo "<li>Total Articles: " . $stats['total_articles'] . "</li>";
    echo "<li>Published Articles: " . $stats['published_articles'] . "</li>";
    echo "<li>Draft Articles: " . $stats['draft_articles'] . "</li>";
    echo "<li>Featured Articles: " . $stats['featured_articles'] . "</li>";
    echo "</ul>";
    
    // Test admin panel access
    echo "<h3>Admin Panel Access:</h3>";
    echo "<p><a href='admin/?section=articles' target='_blank'>🔗 Open Articles Admin Panel</a></p>";
    echo "<p><a href='admin/?section=dashboard' target='_blank'>🔗 Open Admin Dashboard</a></p>";
    
    // Test API endpoints
    echo "<h3>API Endpoints Available:</h3>";
    echo "<ul>";
    echo "<li>GET admin/api/articles.php?action=get&id=1 - Get single article</li>";
    echo "<li>POST admin/api/articles.php - Create/Update/Delete articles</li>";
    echo "</ul>";
    
    // Test uploads directory
    $uploads_dir = UPLOADS_PATH . '/articles/';
    if (!is_dir($uploads_dir)) {
        mkdir($uploads_dir, 0755, true);
        echo "<p style='color: orange;'>⚠️ Created articles upload directory: {$uploads_dir}</p>";
    } else {
        echo "<p style='color: green;'>✅ Articles upload directory exists: {$uploads_dir}</p>";
    }
    
    // Sample articles for testing
    if ($stats['total_articles'] > 0) {
        echo "<h3>Sample Articles:</h3>";
        $sample_articles = $db->query("
            SELECT a.id, a.title, a.status, a.is_featured, c.name as category_name, u.name as author_name
            FROM articles a 
            LEFT JOIN categories c ON a.category_id = c.id 
            LEFT JOIN users u ON a.author_id = u.id 
            ORDER BY a.created_at DESC 
            LIMIT 5
        ")->fetchAll();
        
        echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
        echo "<tr><th>ID</th><th>Title</th><th>Status</th><th>Featured</th><th>Category</th><th>Author</th><th>Actions</th></tr>";
        foreach ($sample_articles as $article) {
            echo "<tr>";
            echo "<td>" . $article['id'] . "</td>";
            echo "<td>" . htmlspecialchars(substr($article['title'], 0, 30)) . "...</td>";
            echo "<td><span style='color: " . ($article['status'] === 'published' ? 'green' : 'orange') . ";'>" . $article['status'] . "</span></td>";
            echo "<td>" . ($article['is_featured'] ? '⭐' : '-') . "</td>";
            echo "<td>" . htmlspecialchars($article['category_name']) . "</td>";
            echo "<td>" . htmlspecialchars($article['author_name']) . "</td>";
            echo "<td>";
            echo "<a href='?page=article-detail&slug=" . $article['id'] . "' target='_blank'>View</a> | ";
            echo "<a href='admin/?section=articles' target='_blank'>Edit</a>";
            echo "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: orange;'>⚠️ No articles found. You may need to run the content setup.</p>";
        echo "<p><a href='setup_content.php'>Run Content Setup</a></p>";
    }
    
    echo "<hr>";
    echo "<h3>Next Steps:</h3>";
    echo "<ol>";
    echo "<li>Access the <a href='admin/?section=articles'>Articles Admin Panel</a></li>";
    echo "<li>Try creating a new article using the 'Add Article' button</li>";
    echo "<li>Test editing existing articles</li>";
    echo "<li>Try the search and filter functionality</li>";
    echo "<li>Test the featured article toggle</li>";
    echo "</ol>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>

<style>
body { font-family: Arial, sans-serif; margin: 40px; }
h2, h3 { color: #333; }
table { margin: 10px 0; }
th { background: #f0f0f0; }
</style>
