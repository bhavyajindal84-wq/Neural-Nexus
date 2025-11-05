<?php
/**
 * Neural Nexus - Admin Users API
 * Handles user management operations for admin panel
 */

require_once '../../config/config.php';

header('Content-Type: application/json');

// Check if user is logged in and is admin
if (!isLoggedIn() || !isAdmin()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$response = ['success' => false, 'message' => ''];

try {
    $db = getDB();
    
    switch ($action) {
        case 'get_user':
            handleGetUser($db);
            break;
            
        case 'update_user':
            handleUpdateUser($db);
            break;
            
        case 'update_user_status':
            handleUpdateUserStatus($db);
            break;
            
        case 'delete_user':
            handleDeleteUser($db);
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
 * Get user details with profile and statistics
 */
function handleGetUser($db) {
    global $response;
    
    $user_id = intval($_GET['user_id'] ?? 0);
    
    if (!$user_id) {
        throw new Exception('Invalid user ID');
    }
    
    // Get user basic info
    $stmt = $db->prepare("
        SELECT id, name, email, role, status, email_verified, profile_picture, created_at, updated_at
        FROM users 
        WHERE id = ?
    ");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if (!$user) {
        throw new Exception('User not found');
    }
    
    // Get user profile
    $profile_stmt = $db->prepare("SELECT * FROM user_profiles WHERE user_id = ?");
    $profile_stmt->execute([$user_id]);
    $profile = $profile_stmt->fetch();
    
    // Get user statistics
    $stats = [];
    
    // Course enrollments
    $stats_stmt = $db->prepare("SELECT COUNT(*) FROM enrollments WHERE user_id = ?");
    $stats_stmt->execute([$user_id]);
    $stats['courses_enrolled'] = $stats_stmt->fetchColumn();
    
    // Completed courses
    $stats_stmt = $db->prepare("SELECT COUNT(*) FROM enrollments WHERE user_id = ? AND status = 'completed'");
    $stats_stmt->execute([$user_id]);
    $stats['courses_completed'] = $stats_stmt->fetchColumn();
    
    // Downloads
    $stats_stmt = $db->prepare("SELECT COUNT(*) FROM downloads WHERE user_id = ?");
    $stats_stmt->execute([$user_id]);
    $stats['downloads'] = $stats_stmt->fetchColumn();
    
    // Certificates (placeholder)
    $stats['certificates'] = 0;
    
    $user['profile'] = $profile;
    $user['stats'] = $stats;
    
    $response['success'] = true;
    $response['user'] = $user;
}

/**
 * Update user information
 */
function handleUpdateUser($db) {
    global $response;
    
    $user_id = intval($_POST['user_id'] ?? 0);
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $role = sanitize($_POST['role'] ?? 'user');
    $status = sanitize($_POST['status'] ?? 'active');
    $email_verified = isset($_POST['email_verified']) ? 1 : 0;
    $new_password = $_POST['new_password'] ?? '';
    
    // Validation
    if (!$user_id) {
        throw new Exception('Invalid user ID');
    }
    
    if (empty($name) || empty($email)) {
        throw new Exception('Name and email are required');
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Invalid email format');
    }
    
    if (!in_array($role, ['user', 'instructor', 'admin'])) {
        throw new Exception('Invalid role');
    }
    
    if (!in_array($status, ['active', 'blocked', 'pending'])) {
        throw new Exception('Invalid status');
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
        $update_fields = [
            'name = ?',
            'email = ?',
            'role = ?',
            'status = ?',
            'email_verified = ?',
            'updated_at = NOW()'
        ];
        $update_params = [$name, $email, $role, $status, $email_verified];
        
        // Add password update if provided
        if (!empty($new_password)) {
            if (strlen($new_password) < 6) {
                throw new Exception('Password must be at least 6 characters long');
            }
            $update_fields[] = 'password = ?';
            $update_params[] = password_hash($new_password, PASSWORD_DEFAULT);
        }
        
        $update_params[] = $user_id;
        
        $sql = "UPDATE users SET " . implode(', ', $update_fields) . " WHERE id = ?";
        $stmt = $db->prepare($sql);
        $stmt->execute($update_params);
        
        // Commit transaction
        $db->commit();
        
        $response['success'] = true;
        $response['message'] = 'User updated successfully!';
        
    } catch (Exception $e) {
        $db->rollback();
        throw new Exception('Failed to update user: ' . $e->getMessage());
    }
}

/**
 * Update user status (block/unblock)
 */
function handleUpdateUserStatus($db) {
    global $response;
    
    $user_id = intval($_POST['user_id'] ?? 0);
    $status = sanitize($_POST['status'] ?? '');
    
    if (!$user_id) {
        throw new Exception('Invalid user ID');
    }
    
    if (!in_array($status, ['active', 'blocked', 'pending'])) {
        throw new Exception('Invalid status');
    }
    
    // Don't allow blocking yourself
    if ($user_id == $_SESSION['user_id'] && $status === 'blocked') {
        throw new Exception('You cannot block yourself');
    }
    
    $stmt = $db->prepare("UPDATE users SET status = ?, updated_at = NOW() WHERE id = ?");
    
    if ($stmt->execute([$status, $user_id])) {
        $response['success'] = true;
        $response['message'] = 'User status updated successfully!';
    } else {
        throw new Exception('Failed to update user status');
    }
}

/**
 * Delete user account
 */
function handleDeleteUser($db) {
    global $response;
    
    $user_id = intval($_POST['user_id'] ?? 0);
    
    if (!$user_id) {
        throw new Exception('Invalid user ID');
    }
    
    // Don't allow deleting yourself
    if ($user_id == $_SESSION['user_id']) {
        throw new Exception('You cannot delete your own account');
    }
    
    // Begin transaction
    $db->beginTransaction();
    
    try {
        // Get user info for cleanup
        $stmt = $db->prepare("SELECT profile_picture FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        
        if (!$user) {
            throw new Exception('User not found');
        }
        
        // Delete related data (foreign key constraints should handle most of this)
        $db->prepare("DELETE FROM user_activity WHERE user_id = ?")->execute([$user_id]);
        $db->prepare("DELETE FROM user_settings WHERE user_id = ?")->execute([$user_id]);
        $db->prepare("DELETE FROM user_profiles WHERE user_id = ?")->execute([$user_id]);
        $db->prepare("DELETE FROM downloads WHERE user_id = ?")->execute([$user_id]);
        $db->prepare("DELETE FROM enrollments WHERE user_id = ?")->execute([$user_id]);
        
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
        
        $response['success'] = true;
        $response['message'] = 'User deleted successfully!';
        
    } catch (Exception $e) {
        $db->rollback();
        throw new Exception('Failed to delete user: ' . $e->getMessage());
    }
}
?>
