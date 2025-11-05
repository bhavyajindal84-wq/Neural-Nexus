<?php
/**
 * Neural Nexus - Contact API
 * Handles contact form submissions
 */

require_once '../config/config.php';

header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    $response['message'] = 'Method not allowed';
    echo json_encode($response);
    exit;
}

try {
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $subject = sanitize($_POST['subject'] ?? '');
    $message = sanitize($_POST['message'] ?? '');
    $newsletter = isset($_POST['newsletter']);
    
    // Validation
    if (empty($name) || empty($email) || empty($subject) || empty($message)) {
        throw new Exception('All required fields must be filled');
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Invalid email format');
    }
    
    if (strlen($message) < 10) {
        throw new Exception('Message must be at least 10 characters long');
    }
    
    $db = getDB();
    
    // Insert contact message
    $stmt = $db->prepare("
        INSERT INTO contact_messages (name, email, subject, message, created_at)
        VALUES (?, ?, ?, ?, NOW())
    ");
    
    if ($stmt->execute([$name, $email, $subject, $message])) {
        $response['success'] = true;
        $response['message'] = 'Thank you for your message! We\'ll get back to you within 24 hours.';
        
        // TODO: Send email notification to admin
        // TODO: Send auto-reply to user
        // TODO: Handle newsletter subscription if checked
        
    } else {
        throw new Exception('Failed to send message. Please try again.');
    }
    
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    http_response_code(400);
}

echo json_encode($response);
?>
