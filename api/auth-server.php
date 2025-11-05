<?php
/**
 * Neural Nexus - Authentication API
 * Handles login, register, logout, password reset
 */

require_once '../config/config.php';

header('Content-Type: application/json');

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$response = ['success' => false, 'message' => ''];

try {
    $db = getDB();
    
    switch ($action) {
        case 'register':
            handleRegister($db);
            break;
            
        case 'login':
            handleLogin($db);
            break;
            
        case 'logout':
            handleLogout();
            break;
            
        case 'forgot-password':
            handleForgotPassword($db);
            break;
            
        case 'reset-password':
            handleResetPassword($db);
            break;
            
        case 'verify-email':
            handleEmailVerification($db);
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
 * Handle user registration
 */
function handleRegister($db) {
    global $response;
    
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation
    if (empty($name) || empty($email) || empty($password)) {
        throw new Exception('All fields are required');
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Invalid email format');
    }
    
    if (strlen($password) < 6) {
        throw new Exception('Password must be at least 6 characters long');
    }
    
    if ($password !== $confirm_password) {
        throw new Exception('Passwords do not match');
    }
    
    // Check if email already exists
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        throw new Exception('Email already registered');
    }
    
    // Hash password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    // Generate verification token
    $verification_token = bin2hex(random_bytes(32));
    
    // Insert user
    $stmt = $db->prepare("
        INSERT INTO users (name, email, password, verification_token, created_at) 
        VALUES (?, ?, ?, ?, NOW())
    ");
    
    if ($stmt->execute([$name, $email, $hashed_password, $verification_token])) {
        $user_id = $db->lastInsertId();
        
        // Auto-login after registration
        $_SESSION['user_id'] = $user_id;
        $_SESSION['user_name'] = $name;
        $_SESSION['user_email'] = $email;
        $_SESSION['user_role'] = 'user';
        
        $response['success'] = true;
        $response['message'] = 'Registration successful! Welcome to Neural Nexus.';
        $response['redirect'] = SITE_URL . '?page=dashboard';
        
        // TODO: Send verification email
        
    } else {
        throw new Exception('Registration failed. Please try again.');
    }
}

/**
 * Handle user login
 */
function handleLogin($db) {
    global $response;
    
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    
    // Validation
    if (empty($email) || empty($password)) {
        throw new Exception('Email and password are required');
    }
    
    // Get user
    $stmt = $db->prepare("SELECT * FROM users WHERE email = ? AND status = 'active'");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if (!$user || !password_verify($password, $user['password'])) {
        throw new Exception('Invalid email or password');
    }
    
    // Set session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role'] = $user['role'];
    
    // Set remember me cookie if requested
    if ($remember) {
        $token = bin2hex(random_bytes(32));
        $expires = time() + (30 * 24 * 60 * 60); // 30 days
        
        setcookie('remember_token', $token, $expires, '/', '', false, true);
        
        // Store token in database (you might want to create a separate table for this)
        $stmt = $db->prepare("UPDATE users SET remember_token = ? WHERE id = ?");
        $stmt->execute([$token, $user['id']]);
    }
    
    $response['success'] = true;
    $response['message'] = 'Login successful! Welcome back.';
    $response['redirect'] = $_POST['redirect'] ?? SITE_URL . '?page=dashboard';
}

/**
 * Handle user logout
 */
function handleLogout() {
    global $response;
    
    // Clear session
    session_destroy();
    
    // Clear remember me cookie
    if (isset($_COOKIE['remember_token'])) {
        setcookie('remember_token', '', time() - 3600, '/', '', false, true);
    }
    
    $response['success'] = true;
    $response['message'] = 'Logged out successfully';
    
    // Redirect to home page
    if (!isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
        redirect(SITE_URL);
    }
}

/**
 * Handle forgot password
 */
function handleForgotPassword($db) {
    global $response;
    
    $email = sanitize($_POST['email'] ?? '');
    
    if (empty($email)) {
        throw new Exception('Email is required');
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Invalid email format');
    }
    
    // Check if email exists
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ? AND status = 'active'");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if ($user) {
        // Generate reset token
        $reset_token = bin2hex(random_bytes(32));
        $reset_expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        // Update user with reset token
        $stmt = $db->prepare("UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?");
        $stmt->execute([$reset_token, $reset_expires, $user['id']]);
        
        // TODO: Send password reset email
        
        $response['success'] = true;
        $response['message'] = 'Password reset instructions have been sent to your email.';
    } else {
        // Don't reveal if email exists or not for security
        $response['success'] = true;
        $response['message'] = 'If the email exists, password reset instructions have been sent.';
    }
}

/**
 * Handle password reset
 */
function handleResetPassword($db) {
    global $response;
    
    $token = sanitize($_POST['token'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation
    if (empty($token) || empty($password)) {
        throw new Exception('Token and password are required');
    }
    
    if (strlen($password) < 6) {
        throw new Exception('Password must be at least 6 characters long');
    }
    
    if ($password !== $confirm_password) {
        throw new Exception('Passwords do not match');
    }
    
    // Verify token
    $stmt = $db->prepare("
        SELECT id FROM users 
        WHERE reset_token = ? AND reset_expires > NOW() AND status = 'active'
    ");
    $stmt->execute([$token]);
    $user = $stmt->fetch();
    
    if (!$user) {
        throw new Exception('Invalid or expired reset token');
    }
    
    // Update password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $db->prepare("
        UPDATE users 
        SET password = ?, reset_token = NULL, reset_expires = NULL 
        WHERE id = ?
    ");
    
    if ($stmt->execute([$hashed_password, $user['id']])) {
        $response['success'] = true;
        $response['message'] = 'Password reset successful! You can now login with your new password.';
        $response['redirect'] = SITE_URL . '?page=login';
    } else {
        throw new Exception('Password reset failed. Please try again.');
    }
}

/**
 * Handle email verification
 */
function handleEmailVerification($db) {
    global $response;
    
    $token = sanitize($_GET['token'] ?? '');
    
    if (empty($token)) {
        throw new Exception('Verification token is required');
    }
    
    // Verify token
    $stmt = $db->prepare("SELECT id FROM users WHERE verification_token = ? AND status = 'active'");
    $stmt->execute([$token]);
    $user = $stmt->fetch();
    
    if (!$user) {
        throw new Exception('Invalid verification token');
    }
    
    // Update user as verified
    $stmt = $db->prepare("
        UPDATE users 
        SET email_verified = 1, verification_token = NULL 
        WHERE id = ?
    ");
    
    if ($stmt->execute([$user['id']])) {
        $response['success'] = true;
        $response['message'] = 'Email verified successfully!';
        $response['redirect'] = SITE_URL . '?page=dashboard';
    } else {
        throw new Exception('Email verification failed. Please try again.');
    }
}
?>
