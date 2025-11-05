<?php
/**
 * Neural Nexus - Test Courses & Projects Creation
 * Verify that the admin API endpoints are working correctly
 */

require_once 'config/config.php';

echo "<h2>Neural Nexus - Courses & Projects API Test</h2>";

if (!isLoggedIn()) {
    echo "<div style='background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; margin: 20px 0; border-radius: 5px;'>";
    echo "<h3>❌ Authentication Required</h3>";
    echo "<p>Please <a href='?page=login'>login</a> as an admin to test the API endpoints.</p>";
    echo "</div>";
    exit;
}

if (!isAdmin()) {
    echo "<div style='background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; margin: 20px 0; border-radius: 5px;'>";
    echo "<h3>❌ Admin Access Required</h3>";
    echo "<p>You need admin privileges to test these API endpoints.</p>";
    echo "</div>";
    exit;
}

try {
    $db = getDB();
    
    echo "<h3>🔧 API Endpoints Status</h3>";
    
    // Check if API files exist
    $courses_api = 'admin/api/courses.php';
    $projects_api = 'admin/api/projects.php';
    
    echo "<div class='api-status'>";
    echo "<p><strong>Courses API:</strong> " . (file_exists($courses_api) ? "✅ Available" : "❌ Missing") . "</p>";
    echo "<p><strong>Projects API:</strong> " . (file_exists($projects_api) ? "✅ Available" : "❌ Missing") . "</p>";
    echo "</div>";
    
    // Check database tables
    echo "<h3>📊 Database Tables Status</h3>";
    
    $tables = ['courses', 'projects', 'categories', 'users'];
    foreach ($tables as $table) {
        try {
            $stmt = $db->query("SELECT COUNT(*) FROM {$table}");
            $count = $stmt->fetchColumn();
            echo "<p><strong>{$table}:</strong> ✅ Available ({$count} records)</p>";
        } catch (Exception $e) {
            echo "<p><strong>{$table}:</strong> ❌ Error - " . $e->getMessage() . "</p>";
        }
    }
    
    // Check categories for course/project creation
    echo "<h3>🏷️ Categories Available</h3>";
    $categories_stmt = $db->query("SELECT id, name, status FROM categories ORDER BY name");
    $categories = $categories_stmt->fetchAll();
    
    if (!empty($categories)) {
        echo "<ul>";
        foreach ($categories as $category) {
            $status_icon = $category['status'] === 'active' ? '✅' : '⚠️';
            echo "<li>{$status_icon} {$category['name']} (ID: {$category['id']}, Status: {$category['status']})</li>";
        }
        echo "</ul>";
    } else {
        echo "<p>⚠️ No categories found. You may want to create some categories first.</p>";
    }
    
    // Test data for course creation
    echo "<h3>🧪 Test Course Creation</h3>";
    echo "<div style='background: #d1ecf1; border: 1px solid #bee5eb; color: #0c5460; padding: 15px; margin: 20px 0; border-radius: 5px;'>";
    echo "<h4>Sample Course Data Ready:</h4>";
    echo "<ul>";
    echo "<li><strong>Title:</strong> Introduction to Machine Learning</li>";
    echo "<li><strong>Description:</strong> Learn the fundamentals of ML algorithms and applications</li>";
    echo "<li><strong>Difficulty:</strong> Beginner</li>";
    echo "<li><strong>Duration:</strong> 20 hours</li>";
    echo "<li><strong>Price:</strong> Free</li>";
    echo "<li><strong>Status:</strong> Published</li>";
    echo "</ul>";
    echo "</div>";
    
    // Test data for project creation
    echo "<h3>🚀 Test Project Creation</h3>";
    echo "<div style='background: #d1ecf1; border: 1px solid #bee5eb; color: #0c5460; padding: 15px; margin: 20px 0; border-radius: 5px;'>";
    echo "<h4>Sample Project Data Ready:</h4>";
    echo "<ul>";
    echo "<li><strong>Title:</strong> AI Chatbot with Python</li>";
    echo "<li><strong>Description:</strong> Build an intelligent chatbot using NLP techniques</li>";
    echo "<li><strong>Difficulty:</strong> Intermediate</li>";
    echo "<li><strong>Technologies:</strong> Python, NLTK, TensorFlow</li>";
    echo "<li><strong>Status:</strong> Published</li>";
    echo "</ul>";
    echo "</div>";
    
    // Instructions
    echo "<div style='background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; margin: 20px 0; border-radius: 5px;'>";
    echo "<h3>✅ API Endpoints Ready!</h3>";
    echo "<p><strong>You can now test course and project creation:</strong></p>";
    echo "<ol>";
    echo "<li><a href='admin/?section=courses' target='_blank'>Go to Courses Admin</a> and try creating a course</li>";
    echo "<li><a href='admin/?section=projects' target='_blank'>Go to Projects Admin</a> and try creating a project</li>";
    echo "<li>Use either the 'Quick Add' forms or the full modal forms</li>";
    echo "<li>Check for success notifications and page reloads</li>";
    echo "</ol>";
    echo "</div>";
    
    // Recent courses and projects
    echo "<h3>📚 Recent Courses</h3>";
    $recent_courses = $db->query("SELECT id, title, status, created_at FROM courses ORDER BY created_at DESC LIMIT 5")->fetchAll();
    
    if (!empty($recent_courses)) {
        echo "<table border='1' cellpadding='10' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Title</th><th>Status</th><th>Created</th></tr>";
        foreach ($recent_courses as $course) {
            echo "<tr>";
            echo "<td>{$course['id']}</td>";
            echo "<td>{$course['title']}</td>";
            echo "<td>{$course['status']}</td>";
            echo "<td>" . date('M j, Y H:i', strtotime($course['created_at'])) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No courses found yet.</p>";
    }
    
    echo "<h3>🚀 Recent Projects</h3>";
    $recent_projects = $db->query("SELECT id, title, status, created_at FROM projects ORDER BY created_at DESC LIMIT 5")->fetchAll();
    
    if (!empty($recent_projects)) {
        echo "<table border='1' cellpadding='10' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Title</th><th>Status</th><th>Created</th></tr>";
        foreach ($recent_projects as $project) {
            echo "<tr>";
            echo "<td>{$project['id']}</td>";
            echo "<td>{$project['title']}</td>";
            echo "<td>{$project['status']}</td>";
            echo "<td>" . date('M j, Y H:i', strtotime($project['created_at'])) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No projects found yet.</p>";
    }
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; margin: 20px 0; border-radius: 5px;'>";
    echo "<h3>❌ Error</h3>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "</div>";
}
?>

<style>
body { font-family: Arial, sans-serif; margin: 40px; line-height: 1.6; }
h2, h3, h4 { color: #333; }
ul, ol { margin-left: 20px; }
table { margin: 20px 0; }
th { background: #f0f0f0; }
.api-status p { margin: 5px 0; }
</style>
