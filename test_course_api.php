<?php
/**
 * Test Course API Directly
 */

require_once 'config/config.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || !isAdmin()) {
    echo json_encode(['success' => false, 'message' => 'Access denied - please login as admin']);
    exit;
}

// Simulate a course creation request
$_POST = [
    'action' => 'create',
    'title' => 'Test Course API',
    'description' => 'Testing the course creation API',
    'content' => 'This is a test course to verify the API is working correctly.',
    'difficulty' => 'beginner',
    'price' => 0,
    'duration' => 5,
    'status' => 'published'
];

// Include the API file to test it
ob_start();
include 'admin/api/courses.php';
$output = ob_get_clean();

echo "<h2>Course API Test Result</h2>";
echo "<pre>" . htmlspecialchars($output) . "</pre>";

// Also test if we can access the API via HTTP
echo "<h3>API Endpoint Test</h3>";
echo "<p>API URL: " . SITE_URL . "/admin/api/courses.php</p>";
echo "<p>File exists: " . (file_exists('admin/api/courses.php') ? 'Yes' : 'No') . "</p>";
echo "<p>File readable: " . (is_readable('admin/api/courses.php') ? 'Yes' : 'No') . "</p>";

// Check database connection
try {
    $db = getDB();
    echo "<p>Database connection: ✅ Working</p>";
    
    // Check if courses table exists
    $stmt = $db->query("SHOW TABLES LIKE 'courses'");
    if ($stmt->fetch()) {
        echo "<p>Courses table: ✅ Exists</p>";
        
        // Check recent courses
        $recent = $db->query("SELECT COUNT(*) FROM courses")->fetchColumn();
        echo "<p>Total courses: {$recent}</p>";
    } else {
        echo "<p>Courses table: ❌ Missing</p>";
    }
    
} catch (Exception $e) {
    echo "<p>Database error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>

<style>
body { font-family: Arial, sans-serif; margin: 40px; }
pre { background: #f5f5f5; padding: 20px; border-radius: 5px; overflow-x: auto; }
</style>
