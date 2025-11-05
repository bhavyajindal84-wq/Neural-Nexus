<?php
/**
 * Debug Login Script - Neural Nexus
 * This script helps debug login issues
 */

require_once 'config/config.php';

echo "<h2>Neural Nexus - Login Debug</h2>";

// Test database connection
try {
    $db = getDB();
    echo "<p style='color: green;'>✅ Database connection: SUCCESS</p>";
    
    // Check if users table exists
    $tables = $db->query("SHOW TABLES LIKE 'users'")->fetchAll();
    if (empty($tables)) {
        echo "<p style='color: red;'>❌ Users table does not exist!</p>";
        echo "<p><strong>Solution:</strong> Import the database/schema.sql file in phpMyAdmin</p>";
        exit;
    } else {
        echo "<p style='color: green;'>✅ Users table exists</p>";
    }
    
    // Check for admin user
    $stmt = $db->prepare("SELECT * FROM users WHERE email = 'admin@neuralnexus.com'");
    $stmt->execute();
    $admin = $stmt->fetch();
    
    if (!$admin) {
        echo "<p style='color: red;'>❌ Admin user does not exist!</p>";
        echo "<p><strong>Creating admin user now...</strong></p>";
        
        // Create admin user
        $password_hash = password_hash('admin123', PASSWORD_DEFAULT);
        $create_stmt = $db->prepare("
            INSERT INTO users (name, email, password, role, email_verified, status, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");
        
        if ($create_stmt->execute(['Admin User', 'admin@neuralnexus.com', $password_hash, 'admin', 1, 'active'])) {
            echo "<p style='color: green;'>✅ Admin user created successfully!</p>";
        } else {
            echo "<p style='color: red;'>❌ Failed to create admin user</p>";
        }
    } else {
        echo "<p style='color: green;'>✅ Admin user exists</p>";
        echo "<p><strong>User details:</strong></p>";
        echo "<ul>";
        echo "<li>Name: " . htmlspecialchars($admin['name']) . "</li>";
        echo "<li>Email: " . htmlspecialchars($admin['email']) . "</li>";
        echo "<li>Role: " . htmlspecialchars($admin['role']) . "</li>";
        echo "<li>Status: " . htmlspecialchars($admin['status']) . "</li>";
        echo "<li>Email Verified: " . ($admin['email_verified'] ? 'Yes' : 'No') . "</li>";
        echo "</ul>";
        
        // Test password
        echo "<p><strong>Testing password 'admin123':</strong></p>";
        if (password_verify('admin123', $admin['password'])) {
            echo "<p style='color: green;'>✅ Password 'admin123' is correct!</p>";
        } else {
            echo "<p style='color: red;'>❌ Password 'admin123' is incorrect - FIXING NOW...</p>";
            echo "<p><strong>Updating password to 'admin123'...</strong></p>";
            
            $new_hash = password_hash('admin123', PASSWORD_DEFAULT);
            $update_stmt = $db->prepare("UPDATE users SET password = ?, status = 'active' WHERE email = 'admin@neuralnexus.com'");
            
            if ($update_stmt->execute([$new_hash])) {
                echo "<p style='color: green;'>✅ Password updated successfully!</p>";
                echo "<p style='color: blue;'><strong>NOW TRY LOGGING IN WITH:</strong></p>";
                echo "<p style='background: #f0f0f0; padding: 10px; border: 1px solid #ccc;'>";
                echo "<strong>Email:</strong> admin@neuralnexus.com<br>";
                echo "<strong>Password:</strong> admin123";
                echo "</p>";
            } else {
                echo "<p style='color: red;'>❌ Failed to update password</p>";
            }
        }
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database error: " . htmlspecialchars($e->getMessage()) . "</p>";
    
    if (strpos($e->getMessage(), 'Unknown database') !== false) {
        echo "<p><strong>Solution:</strong> The 'neural_nexus' database doesn't exist. Create it in phpMyAdmin and import schema.sql</p>";
    }
}

echo "<hr>";
echo "<h3>Next Steps:</h3>";
echo "<ol>";
echo "<li>If everything shows ✅ above, try logging in with: <strong>admin@neuralnexus.com</strong> / <strong>admin123</strong></li>";
echo "<li>If there are ❌ errors, follow the solutions provided above</li>";
echo "<li>After fixing, <a href='?page=login'>go to login page</a></li>";
echo "<li><a href='debug_login.php'>Refresh this debug page</a> to test again</li>";
echo "</ol>";

echo "<hr>";
echo "<p><em>Delete this file (debug_login.php) after resolving the issue for security.</em></p>";
?>
