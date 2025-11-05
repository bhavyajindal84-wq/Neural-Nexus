<?php
/**
 * Fix Article Slugs and Status
 */

require_once 'config/config.php';

echo "<h2>Fix Article Slugs and Status</h2>";

try {
    $db = getDB();
    
    // Check current articles
    $articles = $db->query("SELECT id, title, slug, status FROM articles ORDER BY id")->fetchAll();
    
    echo "<h3>Current Articles:</h3>";
    if (empty($articles)) {
        echo "<p style='color: red;'>❌ No articles found! You need to run the content setup.</p>";
        echo "<p><a href='setup_content.php'>Run Content Setup</a></p>";
    } else {
        echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
        echo "<tr><th>ID</th><th>Title</th><th>Slug</th><th>Status</th><th>Action</th></tr>";
        
        $fixed_count = 0;
        foreach ($articles as $article) {
            echo "<tr>";
            echo "<td>" . $article['id'] . "</td>";
            echo "<td>" . htmlspecialchars($article['title']) . "</td>";
            echo "<td>" . htmlspecialchars($article['slug']) . "</td>";
            echo "<td>" . $article['status'] . "</td>";
            
            // Check if slug is empty or status is not published
            $needs_fix = false;
            $new_slug = $article['slug'];
            $new_status = $article['status'];
            
            if (empty($article['slug'])) {
                $new_slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $article['title'])));
                $new_slug = trim($new_slug, '-');
                $needs_fix = true;
            }
            
            if ($article['status'] !== 'published') {
                $new_status = 'published';
                $needs_fix = true;
            }
            
            if ($needs_fix) {
                // Fix the article
                $stmt = $db->prepare("UPDATE articles SET slug = ?, status = ?, published_at = NOW() WHERE id = ?");
                if ($stmt->execute([$new_slug, $new_status, $article['id']])) {
                    echo "<td style='color: green;'>✅ Fixed</td>";
                    $fixed_count++;
                } else {
                    echo "<td style='color: red;'>❌ Error</td>";
                }
            } else {
                echo "<td>✅ OK</td>";
            }
            
            echo "</tr>";
        }
        echo "</table>";
        
        if ($fixed_count > 0) {
            echo "<p style='color: green;'>✅ Fixed {$fixed_count} articles!</p>";
        } else {
            echo "<p style='color: blue;'>ℹ️ All articles are already properly configured.</p>";
        }
    }
    
    // Show updated articles with links
    $updated_articles = $db->query("
        SELECT id, title, slug, status 
        FROM articles 
        WHERE status = 'published' 
        ORDER BY id
    ")->fetchAll();
    
    echo "<h3>Published Articles (Ready to View):</h3>";
    if (!empty($updated_articles)) {
        echo "<ul>";
        foreach ($updated_articles as $article) {
            $url = SITE_URL . "?page=article-detail&slug=" . $article['slug'];
            echo "<li>";
            echo "<strong>" . htmlspecialchars($article['title']) . "</strong> ";
            echo "(<code>" . $article['slug'] . "</code>) ";
            echo "- <a href='{$url}' target='_blank'>View Article</a>";
            echo "</li>";
        }
        echo "</ul>";
    } else {
        echo "<p style='color: orange;'>⚠️ No published articles found.</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<hr>";
echo "<h3>Quick Links:</h3>";
echo "<ul>";
echo "<li><a href='?page=articles'>Articles List</a></li>";
echo "<li><a href='debug_article.php'>Debug Article Routing</a></li>";
echo "<li><a href='admin/?section=articles'>Admin Articles</a></li>";
echo "</ul>";
?>

<style>
body { font-family: Arial, sans-serif; margin: 40px; }
table { margin: 10px 0; }
th { background: #f0f0f0; }
</style>
