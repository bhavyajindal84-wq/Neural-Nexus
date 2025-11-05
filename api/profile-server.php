<?php
/**
 * Neural Nexus - Profile API
 * Handles profile updates, password changes, settings
 */

require_once '../config/config.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please login to access this feature']);
    exit;
}

$action = $_POST['action'] ?? '';
$response = ['success' => false, 'message' => ''];

try {
    $db = getDB();
    $user_id = $_SESSION['user_id'];
    
    switch ($action) {
        case 'update_profile':
            handleProfileUpdate($db, $user_id);
            break;
            
        case 'change_password':
            handlePasswordChange($db, $user_id);
            break;
            
        case 'update_profile_picture':
            handleProfilePictureUpdate($db, $user_id);
            break;
            
        case 'update_settings':
            handleSettingsUpdate($db, $user_id);
            break;
            
        case 'delete_account':
            handleAccountDeletion($db, $user_id);
            break;
            
        default:
            throw new Exception('Invalid action');
    }
    
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    http_response_code(400);
}

echo json_encode($response);
exit;

/**
 * Handle profile information update
 */
function handleProfileUpdate($db, $user_id) {
    global $response;
    
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $bio = sanitize($_POST['bio'] ?? '');
    $location = sanitize($_POST['location'] ?? '');
    $website = sanitize($_POST['website'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $occupation = sanitize($_POST['occupation'] ?? '');
    $education_level = sanitize($_POST['education_level'] ?? '');
    $date_of_birth = sanitize($_POST['date_of_birth'] ?? '');
    
    // Validation
    if (empty($name) || empty($email)) {
        throw new Exception('Name and email are required');
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Invalid email format');
    }
    
    if ($website && !filter_var($website, FILTER_VALIDATE_URL)) {
        throw new Exception('Invalid website URL');
    }
    
    if ($date_of_birth && !DateTime::createFromFormat('Y-m-d', $date_of_birth)) {
        throw new Exception('Invalid date of birth format');
    }
    
    // Check if email is already taken by another user
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
    $stmt->execute([$email, $user_id]);
    if ($stmt->fetch()) {
        throw new Exception('Email is already taken by another user');
    }
    
    // Begin transaction
    $db->beginTransaction();
    
    try {
        // Update user basic info
        $stmt = $db->prepare("
            UPDATE users 
            SET name = ?, email = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$name, $email, $user_id]);
        
        // Update or insert profile data
        $profile_stmt = $db->prepare("
            INSERT INTO user_profiles (user_id, bio, location, website, phone, occupation, education_level, date_of_birth, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE
            bio = VALUES(bio),
            location = VALUES(location),
            website = VALUES(website),
            phone = VALUES(phone),
            occupation = VALUES(occupation),
            education_level = VALUES(education_level),
            date_of_birth = VALUES(date_of_birth),
            updated_at = NOW()
        ");
        
        $profile_stmt->execute([
            $user_id, $bio, $location, $website, $phone, $occupation, 
            $education_level ?: null, $date_of_birth ?: null
        ]);
        
        // Commit transaction
        $db->commit();
        
        // Update session data
        $_SESSION['user_name'] = $name;
        $_SESSION['user_email'] = $email;
        
        $response['success'] = true;
        $response['message'] = 'Profile updated successfully!';
        
    } catch (Exception $e) {
        $db->rollback();
        throw new Exception('Failed to update profile: ' . $e->getMessage());
    }
}

/**
 * Handle password change
 */
function handlePasswordChange($db, $user_id) {
    global $response;
    
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_new_password'] ?? '';
    
    // Validation
    if (empty($current_password) || empty($new_password)) {
        throw new Exception('All password fields are required');
    }
    
    if (strlen($new_password) < 6) {
        throw new Exception('New password must be at least 6 characters long');
    }
    
    if ($new_password !== $confirm_password) {
        throw new Exception('New passwords do not match');
    }
    
    // Get current user
    $stmt = $db->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if (!$user || !password_verify($current_password, $user['password'])) {
        throw new Exception('Current password is incorrect');
    }
    
    // Update password
    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
    $stmt = $db->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?");
    
    if ($stmt->execute([$hashed_password, $user_id])) {
        $response['success'] = true;
        $response['message'] = 'Password changed successfully!';
    } else {
        throw new Exception('Failed to change password');
    }
}

/**
 * Handle profile picture update
 */
function handleProfilePictureUpdate($db, $user_id) {
    global $response;
    
    if (!isset($_FILES['profile_picture']) || $_FILES['profile_picture']['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('No file uploaded or upload error');
    }
    
    $file = $_FILES['profile_picture'];
    
    // Validate file type
    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
    if (!in_array($file['type'], $allowed_types)) {
        throw new Exception('Invalid file type. Only JPEG, PNG, GIF, and WebP are allowed');
    }
    
    // Validate file size (max 5MB)
    if ($file['size'] > 5 * 1024 * 1024) {
        throw new Exception('File size too large. Maximum 5MB allowed');
    }
    
    // Create upload directory if it doesn't exist
    $upload_dir = UPLOADS_PATH . '/profiles';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'profile_' . $user_id . '_' . time() . '.' . $extension;
    $file_path = $upload_dir . '/' . $filename;
    
    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $file_path)) {
        throw new Exception('Failed to save uploaded file');
    }
    
    // Get current profile picture to delete old one
    $stmt = $db->prepare("SELECT profile_picture FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $current_user = $stmt->fetch();
    
    // Update database
    $stmt = $db->prepare("UPDATE users SET profile_picture = ?, updated_at = NOW() WHERE id = ?");
    
    if ($stmt->execute([$filename, $user_id])) {
        // Delete old profile picture if exists
        if ($current_user['profile_picture'] && file_exists($upload_dir . '/' . $current_user['profile_picture'])) {
            unlink($upload_dir . '/' . $current_user['profile_picture']);
        }
        
        $response['success'] = true;
        $response['message'] = 'Profile picture updated successfully!';
        $response['image_url'] = UPLOADS_URL . '/profiles/' . $filename;
    } else {
        // Delete uploaded file if database update failed
        unlink($file_path);
        throw new Exception('Failed to update profile picture');
    }
}

/**
 * Handle settings update
 */
function handleSettingsUpdate($db, $user_id) {
    global $response;
    
    $email_notifications = isset($_POST['email_notifications']) ? 1 : 0;
    $newsletter_subscription = isset($_POST['newsletter_subscription']) ? 1 : 0;
    $profile_public = isset($_POST['profile_public']) ? 1 : 0;
    $dark_mode = isset($_POST['dark_mode']) ? 1 : 0;
    
    // Update or insert user settings
    $stmt = $db->prepare("
        INSERT INTO user_settings (user_id, email_notifications, newsletter_subscription, profile_public, dark_mode, updated_at)
        VALUES (?, ?, ?, ?, ?, NOW())
        ON DUPLICATE KEY UPDATE
        email_notifications = VALUES(email_notifications),
        newsletter_subscription = VALUES(newsletter_subscription),
        profile_public = VALUES(profile_public),
        dark_mode = VALUES(dark_mode),
        updated_at = NOW()
    ");
    
    if ($stmt->execute([$user_id, $email_notifications, $newsletter_subscription, $profile_public, $dark_mode])) {
        $response['success'] = true;
        $response['message'] = 'Settings saved successfully!';
        $response['dark_mode'] = $dark_mode; // Return for theme switching
    } else {
        throw new Exception('Failed to save settings');
    }
}

/**
 * Handle account deletion
 */
function handleAccountDeletion($db, $user_id) {
    global $response;
    
    // Begin transaction
    $db->beginTransaction();
    
    try {
        // Delete user's data in order (respecting foreign key constraints)
        
        // Delete downloads
        $db->prepare("DELETE FROM downloads WHERE user_id = ?")->execute([$user_id]);
        
        // Delete enrollments
        $db->prepare("DELETE FROM enrollments WHERE user_id = ?")->execute([$user_id]);
        
        // Delete orders
        $db->prepare("DELETE FROM orders WHERE user_id = ?")->execute([$user_id]);
        
        // Delete contact messages
        $db->prepare("DELETE FROM contact_messages WHERE email = (SELECT email FROM users WHERE id = ?)")->execute([$user_id]);
        
        // Get profile picture to delete file
        $stmt = $db->prepare("SELECT profile_picture FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        
        // Delete user account
        $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        
        // Commit transaction
        $db->commit();
        
        // Delete profile picture file if exists
        if ($user['profile_picture']) {
            $profile_path = UPLOADS_PATH . '/profiles/' . $user['profile_picture'];
            if (file_exists($profile_path)) {
                unlink($profile_path);
            }
        }
        
        // Destroy session
        session_destroy();
        
        $response['success'] = true;
        $response['message'] = 'Account deleted successfully. We\'re sorry to see you go!';
        
    } catch (Exception $e) {
        $db->rollback();
        throw new Exception('Failed to delete account: ' . $e->getMessage());
    }
}
?>
