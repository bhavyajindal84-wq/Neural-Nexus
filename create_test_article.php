<?php
/**
 * Create Test Article
 */

require_once 'config/config.php';

echo "<h2>Create Test Article</h2>";

try {
    $db = getDB();
    
    // Check if test article already exists
    $existing = $db->query("SELECT id FROM articles WHERE title LIKE 'Test Article%'")->fetch();
    
    if ($existing) {
        echo "<p style='color: orange;'>⚠️ Test article already exists. Updating it...</p>";
        
        $stmt = $db->prepare("
            UPDATE articles 
            SET title = ?, slug = ?, excerpt = ?, content = ?, status = ?, published_at = NOW(), updated_at = NOW()
            WHERE id = ?
        ");
        
        $title = "Test Article - " . date('Y-m-d H:i:s');
        $slug = "test-article-" . date('Y-m-d-h-i-s');
        $excerpt = "This is a test article to verify the article detail functionality.";
        $content = "<h1>Test Article</h1><p>This is a test article created on " . date('Y-m-d H:i:s') . ".</p><h2>Purpose</h2><p>This article is created to test the article detail page functionality.</p><p><strong>Status:</strong> Working ✅</p>";
        
        $stmt->execute([$title, $slug, $excerpt, $content, 'published', $existing['id']]);
        $article_id = $existing['id'];
        
    } else {
        echo "<p style='color: blue;'>ℹ️ Creating new test article...</p>";
        
        $stmt = $db->prepare("
            INSERT INTO articles (title, slug, excerpt, content, author_id, status, published_at, created_at, updated_at) 
            VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW(), NOW())
        ");
        
        $title = "Test Article - " . date('Y-m-d H:i:s');
        $slug = "test-article-" . date('Y-m-d-h-i-s');
        $excerpt = "This is a test article to verify the article detail functionality.";
        $content = "<h1>Test Article</h1><p>This is a test article created on " . date('Y-m-d H:i:s') . ".</p><h2>Purpose</h2><p>This article is created to test the article detail page functionality.</p><p><strong>Status:</strong> Working ✅</p>";
        $author_id = 1; // Default admin user
        
        $stmt->execute([$title, $slug, $excerpt, $content, $author_id, 'published']);
        $article_id = $db->lastInsertId();
    }
    
    echo "<p style='color: green;'>✅ Test article created/updated successfully!</p>";
    
    // Get the article details
    $article = $db->prepare("SELECT * FROM articles WHERE id = ?")->execute([$article_id]);
    $article = $db->prepare("SELECT * FROM articles WHERE id = ?")->fetch();
    
    if ($article) {
        echo "<h3>Article Details:</h3>";
        echo "<ul>";
        echo "<li><strong>ID:</strong> " . $article['id'] . "</li>";
        echo "<li><strong>Title:</strong> " . htmlspecialchars($article['title']) . "</li>";
        echo "<li><strong>Slug:</strong> " . htmlspecialchars($article['slug']) . "</li>";
        echo "<li><strong>Status:</strong> " . $article['status'] . "</li>";
        echo "</ul>";
        
        $article_url = SITE_URL . "?page=article-detail&slug=" . $article['slug'];
        echo "<h3>Test Links:</h3>";
        echo "<ul>";
        echo "<li><a href='{$article_url}' target='_blank'>🔗 View Test Article</a></li>";
        echo "<li><a href='?page=articles' target='_blank'>🔗 View Articles List</a></li>";
        echo "<li><a href='debug_article.php?page=article-detail&slug=" . $article['slug'] . "' target='_blank'>🔗 Debug This Article</a></li>";
        echo "</ul>";
        
        echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
        echo "<h4>✅ Success!</h4>";
        echo "<p>Test article created. Click the link above to test if it works.</p>";
        echo "<p><strong>Direct URL:</strong> <code>{$article_url}</code></p>";
        echo "</div>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>

<style>
body { font-family: Arial, sans-serif; margin: 40px; }
</style>
