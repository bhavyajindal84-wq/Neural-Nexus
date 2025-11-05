<?php
/**
 * Neural Nexus - User Tables Setup Script
 * Creates additional user profile and settings tables
 */

require_once 'config/config.php';

echo "<h2>Neural Nexus User Tables Setup</h2>";

try {
    $db = getDB();
    
    echo "<p>Creating additional user tables...</p>";
    
    // Create user_profiles table
    $db->exec("
        CREATE TABLE IF NOT EXISTS user_profiles (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT NOT NULL UNIQUE,
            bio TEXT,
            location VARCHAR(100),
            website VARCHAR(255),
            phone VARCHAR(20),
            date_of_birth DATE,
            gender ENUM('male', 'female', 'other', 'prefer_not_to_say'),
            occupation VARCHAR(100),
            education_level ENUM('high_school', 'bachelor', 'master', 'phd', 'other'),
            interests TEXT,
            social_links JSON,
            is_public BOOLEAN DEFAULT FALSE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )
    ");
    echo "<p style='color: green;'>✅ user_profiles table created successfully</p>";
    
    // Create user_settings table
    $db->exec("
        CREATE TABLE IF NOT EXISTS user_settings (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT NOT NULL UNIQUE,
            email_notifications BOOLEAN DEFAULT TRUE,
            newsletter_subscription BOOLEAN DEFAULT TRUE,
            profile_public BOOLEAN DEFAULT FALSE,
            dark_mode BOOLEAN DEFAULT FALSE,
            language VARCHAR(10) DEFAULT 'en',
            timezone VARCHAR(50) DEFAULT 'UTC',
            notification_preferences JSON,
            privacy_settings JSON,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )
    ");
    echo "<p style='color: green;'>✅ user_settings table created successfully</p>";
    
    // Create user_activity table
    $db->exec("
        CREATE TABLE IF NOT EXISTS user_activity (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT NOT NULL,
            activity_type ENUM('login', 'logout', 'profile_update', 'course_enrollment', 'project_download', 'article_view', 'password_change') NOT NULL,
            activity_data JSON,
            ip_address VARCHAR(45),
            user_agent TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_user_activity (user_id, created_at),
            INDEX idx_activity_type (activity_type)
        )
    ");
    echo "<p style='color: green;'>✅ user_activity table created successfully</p>";
    
    // Create enrollments table if it doesn't exist
    $db->exec("
        CREATE TABLE IF NOT EXISTS enrollments (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT NOT NULL,
            course_id INT NOT NULL,
            status ENUM('enrolled', 'in_progress', 'completed', 'dropped') DEFAULT 'enrolled',
            progress_percentage DECIMAL(5,2) DEFAULT 0.00,
            enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            completed_at TIMESTAMP NULL,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
            UNIQUE KEY unique_enrollment (user_id, course_id)
        )
    ");
    echo "<p style='color: green;'>✅ enrollments table created successfully</p>";
    
    // Create downloads table if it doesn't exist
    $db->exec("
        CREATE TABLE IF NOT EXISTS downloads (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT NOT NULL,
            project_id INT NOT NULL,
            download_count INT DEFAULT 1,
            first_downloaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            last_downloaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
            UNIQUE KEY unique_download (user_id, project_id)
        )
    ");
    echo "<p style='color: green;'>✅ downloads table created successfully</p>";
    
    echo "<div style='background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; margin: 20px 0; border-radius: 5px;'>";
    echo "<h3>✅ User Tables Setup Complete!</h3>";
    echo "<p><strong>All user-related tables have been created successfully.</strong></p>";
    echo "<ul>";
    echo "<li>✅ user_profiles - Extended profile information</li>";
    echo "<li>✅ user_settings - User preferences and settings</li>";
    echo "<li>✅ user_activity - Activity tracking and logging</li>";
    echo "<li>✅ enrollments - Course enrollment tracking</li>";
    echo "<li>✅ downloads - Project download tracking</li>";
    echo "</ul>";
    echo "</div>";
    
    echo "<h3>Next Steps:</h3>";
    echo "<ul>";
    echo "<li><a href='?page=profile'>Visit Your Profile Page</a> to test the new functionality</li>";
    echo "<li><a href='?page=login'>Login</a> if you haven't already</li>";
    echo "<li><a href='admin/'>Visit Admin Panel</a> to manage users</li>";
    echo "</ul>";
    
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
</style>
