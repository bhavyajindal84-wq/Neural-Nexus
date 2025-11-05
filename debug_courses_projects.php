<?php
/**
 * Debug Courses and Projects
 */

require_once 'config/config.php';

echo "<h2>Courses and Projects Debug</h2>";

try {
    $db = getDB();
    
    // Check courses table
    echo "<h3>📚 Courses Analysis:</h3>";
    
    $courses_count = $db->query("SELECT COUNT(*) FROM courses")->fetchColumn();
    echo "<p><strong>Total Courses:</strong> {$courses_count}</p>";
    
    if ($courses_count > 0) {
        $courses_by_status = $db->query("
            SELECT status, COUNT(*) as count 
            FROM courses 
            GROUP BY status
        ")->fetchAll();
        
        echo "<p><strong>Courses by Status:</strong></p>";
        echo "<ul>";
        foreach ($courses_by_status as $row) {
            echo "<li>{$row['status']}: {$row['count']}</li>";
        }
        echo "</ul>";
        
        // Sample courses
        $sample_courses = $db->query("
            SELECT c.id, c.title, c.status, c.difficulty, cat.name as category_name
            FROM courses c 
            LEFT JOIN categories cat ON c.category_id = cat.id 
            ORDER BY c.created_at DESC 
            LIMIT 5
        ")->fetchAll();
        
        echo "<p><strong>Sample Courses:</strong></p>";
        echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
        echo "<tr><th>ID</th><th>Title</th><th>Status</th><th>Difficulty</th><th>Category</th><th>Link</th></tr>";
        foreach ($sample_courses as $course) {
            echo "<tr>";
            echo "<td>" . $course['id'] . "</td>";
            echo "<td>" . htmlspecialchars(substr($course['title'], 0, 30)) . "...</td>";
            echo "<td>" . $course['status'] . "</td>";
            echo "<td>" . $course['difficulty'] . "</td>";
            echo "<td>" . htmlspecialchars($course['category_name']) . "</td>";
            echo "<td><a href='?page=course-detail&id=" . $course['id'] . "' target='_blank'>View</a></td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: red;'>❌ No courses found in database!</p>";
    }
    
    // Check projects table
    echo "<h3>🚀 Projects Analysis:</h3>";
    
    $projects_count = $db->query("SELECT COUNT(*) FROM projects")->fetchColumn();
    echo "<p><strong>Total Projects:</strong> {$projects_count}</p>";
    
    if ($projects_count > 0) {
        $projects_by_status = $db->query("
            SELECT status, COUNT(*) as count 
            FROM projects 
            GROUP BY status
        ")->fetchAll();
        
        echo "<p><strong>Projects by Status:</strong></p>";
        echo "<ul>";
        foreach ($projects_by_status as $row) {
            echo "<li>{$row['status']}: {$row['count']}</li>";
        }
        echo "</ul>";
        
        // Sample projects
        $sample_projects = $db->query("
            SELECT p.id, p.title, p.status, p.difficulty, cat.name as category_name
            FROM projects p 
            LEFT JOIN categories cat ON p.category_id = cat.id 
            ORDER BY p.created_at DESC 
            LIMIT 5
        ")->fetchAll();
        
        echo "<p><strong>Sample Projects:</strong></p>";
        echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
        echo "<tr><th>ID</th><th>Title</th><th>Status</th><th>Difficulty</th><th>Category</th><th>Link</th></tr>";
        foreach ($sample_projects as $project) {
            echo "<tr>";
            echo "<td>" . $project['id'] . "</td>";
            echo "<td>" . htmlspecialchars(substr($project['title'], 0, 30)) . "...</td>";
            echo "<td>" . $project['status'] . "</td>";
            echo "<td>" . $project['difficulty'] . "</td>";
            echo "<td>" . htmlspecialchars($project['category_name']) . "</td>";
            echo "<td><a href='?page=project-detail&id=" . $project['id'] . "' target='_blank'>View</a></td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: red;'>❌ No projects found in database!</p>";
    }
    
    // Check categories
    echo "<h3>🏷️ Categories Analysis:</h3>";
    
    $categories = $db->query("
        SELECT c.*, 
               COUNT(DISTINCT p.id) as project_count,
               COUNT(DISTINCT co.id) as course_count
        FROM categories c 
        LEFT JOIN projects p ON c.id = p.category_id AND p.status = 'published'
        LEFT JOIN courses co ON c.id = co.category_id AND co.status = 'published'
        WHERE c.status = 'active'
        GROUP BY c.id 
        ORDER BY c.name
    ")->fetchAll();
    
    if (!empty($categories)) {
        echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
        echo "<tr><th>Name</th><th>Projects</th><th>Courses</th><th>Status</th></tr>";
        foreach ($categories as $category) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($category['name']) . "</td>";
            echo "<td>" . $category['project_count'] . "</td>";
            echo "<td>" . $category['course_count'] . "</td>";
            echo "<td>" . $category['status'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: red;'>❌ No active categories found!</p>";
    }
    
    // Test page access
    echo "<h3>🔗 Test Page Access:</h3>";
    echo "<ul>";
    echo "<li><a href='?page=courses' target='_blank'>Courses Page</a></li>";
    echo "<li><a href='?page=projects' target='_blank'>Projects Page</a></li>";
    echo "<li><a href='setup_content.php' target='_blank'>Setup Content</a></li>";
    echo "</ul>";
    
    // Check if sample content needs to be loaded
    if ($courses_count == 0 && $projects_count == 0) {
        echo "<div style='background: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
        echo "<h4>⚠️ No Content Found</h4>";
        echo "<p>It looks like the sample content hasn't been loaded yet.</p>";
        echo "<p><strong>Solution:</strong> <a href='setup_content.php'>Run the Content Setup Script</a></p>";
        echo "</div>";
    } elseif ($courses_count > 0 || $projects_count > 0) {
        // Check if they're published
        $published_courses = $db->query("SELECT COUNT(*) FROM courses WHERE status = 'published'")->fetchColumn();
        $published_projects = $db->query("SELECT COUNT(*) FROM projects WHERE status = 'published'")->fetchColumn();
        
        if ($published_courses == 0 && $published_projects == 0) {
            echo "<div style='background: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
            echo "<h4>⚠️ Content Not Published</h4>";
            echo "<p>Content exists but is not published. Let me fix this...</p>";
            echo "</div>";
            
            // Auto-fix: publish all courses and projects
            $db->exec("UPDATE courses SET status = 'published' WHERE status != 'published'");
            $db->exec("UPDATE projects SET status = 'published' WHERE status != 'published'");
            
            echo "<p style='color: green;'>✅ Fixed! All courses and projects are now published.</p>";
        }
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>

<style>
body { font-family: Arial, sans-serif; margin: 40px; }
table { margin: 10px 0; }
th { background: #f0f0f0; }
</style>
