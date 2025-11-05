<?php
/**
 * Test Articles - Quick check if articles exist in database
 */

require_once 'config/config.php';

try {
    $db = getDB();
    
    echo "<h2>Articles Test</h2>";
    
    // Check if articles table exists and has data
    $articles = $db->query("SELECT COUNT(*) as count FROM articles")->fetch();
    echo "<p>Total articles in database: " . $articles['count'] . "</p>";
    
    if ($articles['count'] > 0) {
        // Get sample articles
        $sample_articles = $db->query("
            SELECT a.title, a.slug, a.status, c.name as category_name
            FROM articles a 
            LEFT JOIN categories c ON a.category_id = c.id 
            LIMIT 5
        ")->fetchAll();
        
        echo "<h3>Sample Articles:</h3>";
        echo "<ul>";
        foreach ($sample_articles as $article) {
            echo "<li>";
            echo "<strong>" . htmlspecialchars($article['title']) . "</strong> ";
            echo "(" . htmlspecialchars($article['status']) . ") ";
            echo "- Category: " . htmlspecialchars($article['category_name']);
            echo " - <a href='?page=article-detail&slug=" . $article['slug'] . "'>View Article</a>";
            echo "</li>";
        }
        echo "</ul>";
        
        echo "<p><a href='?page=articles'>View All Articles Page</a></p>";
    } else {
        echo "<p style='color: red;'>No articles found. You may need to run the setup_content.php script.</p>";
        echo "<p><a href='setup_content.php'>Run Content Setup</a></p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>

<style>
body { font-family: Arial, sans-serif; margin: 40px; }
h2, h3 { color: #333; }
</style>
