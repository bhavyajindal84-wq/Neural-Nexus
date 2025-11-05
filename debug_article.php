<?php
/**
 * Debug Article Routing
 */

require_once 'config/config.php';

echo "<h2>Article Routing Debug</h2>";

// Check URL parameters
echo "<h3>URL Parameters:</h3>";
echo "<pre>";
print_r($_GET);
echo "</pre>";

// Check if we have a slug
$slug = sanitize($_GET['slug'] ?? '');
echo "<p><strong>Slug:</strong> '" . htmlspecialchars($slug) . "'</p>";

if (empty($slug)) {
    echo "<p style='color: red;'>❌ No slug provided!</p>";
    echo "<p>Try accessing: <a href='?page=article-detail&slug=test-slug'>?page=article-detail&slug=test-slug</a></p>";
} else {
    echo "<p style='color: green;'>✅ Slug found: " . htmlspecialchars($slug) . "</p>";
    
    try {
        $db = getDB();
        
        // Check if article exists
        $stmt = $db->prepare("
            SELECT a.*, c.name as category_name, u.name as author_name
            FROM articles a 
            LEFT JOIN categories c ON a.category_id = c.id 
            LEFT JOIN users u ON a.author_id = u.id
            WHERE a.slug = ?
        ");
        $stmt->execute([$slug]);
        $article = $stmt->fetch();
        
        if ($article) {
            echo "<p style='color: green;'>✅ Article found!</p>";
            echo "<h3>Article Details:</h3>";
            echo "<ul>";
            echo "<li><strong>ID:</strong> " . $article['id'] . "</li>";
            echo "<li><strong>Title:</strong> " . htmlspecialchars($article['title']) . "</li>";
            echo "<li><strong>Slug:</strong> " . htmlspecialchars($article['slug']) . "</li>";
            echo "<li><strong>Status:</strong> " . $article['status'] . "</li>";
            echo "<li><strong>Author:</strong> " . htmlspecialchars($article['author_name']) . "</li>";
            echo "<li><strong>Category:</strong> " . htmlspecialchars($article['category_name']) . "</li>";
            echo "</ul>";
            
            if ($article['status'] !== 'published') {
                echo "<p style='color: orange;'>⚠️ Article status is '" . $article['status'] . "' (not published)</p>";
            }
        } else {
            echo "<p style='color: red;'>❌ Article not found with slug: " . htmlspecialchars($slug) . "</p>";
        }
        
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ Database error: " . htmlspecialchars($e->getMessage()) . "</p>";
    }
}

// Show all available articles
try {
    $db = getDB();
    $articles = $db->query("
        SELECT id, title, slug, status 
        FROM articles 
        ORDER BY created_at DESC 
        LIMIT 10
    ")->fetchAll();
    
    echo "<h3>Available Articles:</h3>";
    if (!empty($articles)) {
        echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
        echo "<tr><th>ID</th><th>Title</th><th>Slug</th><th>Status</th><th>Link</th></tr>";
        foreach ($articles as $article) {
            echo "<tr>";
            echo "<td>" . $article['id'] . "</td>";
            echo "<td>" . htmlspecialchars($article['title']) . "</td>";
            echo "<td>" . htmlspecialchars($article['slug']) . "</td>";
            echo "<td>" . $article['status'] . "</td>";
            echo "<td><a href='?page=article-detail&slug=" . $article['slug'] . "'>View</a></td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No articles found in database.</p>";
        echo "<p><a href='setup_content.php'>Run Content Setup</a></p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error getting articles: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<hr>";
echo "<h3>Test Links:</h3>";
echo "<ul>";
echo "<li><a href='?page=articles'>Articles List</a></li>";
echo "<li><a href='?page=home'>Home</a></li>";
echo "<li><a href='admin/?section=articles'>Admin Articles</a></li>";
echo "</ul>";
?>

<style>
body { font-family: Arial, sans-serif; margin: 40px; }
table { margin: 10px 0; }
th { background: #f0f0f0; }
</style>
