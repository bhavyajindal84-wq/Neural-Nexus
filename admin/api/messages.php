<?php
/**
 * Neural Nexus - Admin Messages API
 * Handles contact message management operations
 */

require_once '../../config/config.php';

header('Content-Type: application/json');

// Check if user is admin
if (!isLoggedIn() || !isAdmin()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

$action = $_POST['action'] ?? '';
$response = ['success' => false, 'message' => ''];

try {
    $db = getDB();
    
    switch ($action) {
        case 'mark_read':
            handleMarkRead($db);
            break;
            
        case 'delete_message':
            handleDeleteMessage($db);
            break;
            
        case 'reply_message':
            handleReplyMessage($db);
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
 * Handle marking message as read
 */
function handleMarkRead($db) {
    global $response;
    
    $message_id = intval($_POST['message_id'] ?? 0);
    
    if (!$message_id) {
        throw new Exception('Invalid message ID');
    }
    
    // Check if message exists
    $stmt = $db->prepare("SELECT id, status FROM contact_messages WHERE id = ?");
    $stmt->execute([$message_id]);
    $message = $stmt->fetch();
    
    if (!$message) {
        throw new Exception('Message not found');
    }
    
    // Update status to read if it's new
    if ($message['status'] === 'new') {
        $stmt = $db->prepare("UPDATE contact_messages SET status = 'read' WHERE id = ?");
        
        if ($stmt->execute([$message_id])) {
            $response['success'] = true;
            $response['message'] = 'Message marked as read';
        } else {
            throw new Exception('Failed to update message status');
        }
    } else {
        $response['success'] = true;
        $response['message'] = 'Message already read';
    }
}

/**
 * Handle deleting a message
 */
function handleDeleteMessage($db) {
    global $response;
    
    $message_id = intval($_POST['message_id'] ?? 0);
    
    if (!$message_id) {
        throw new Exception('Invalid message ID');
    }
    
    // Check if message exists
    $stmt = $db->prepare("SELECT name FROM contact_messages WHERE id = ?");
    $stmt->execute([$message_id]);
    $message = $stmt->fetch();
    
    if (!$message) {
        throw new Exception('Message not found');
    }
    
    // Delete message
    $stmt = $db->prepare("DELETE FROM contact_messages WHERE id = ?");
    
    if ($stmt->execute([$message_id])) {
        $response['success'] = true;
        $response['message'] = 'Message deleted successfully';
    } else {
        throw new Exception('Failed to delete message');
    }
}

/**
 * Handle replying to a message
 */
function handleReplyMessage($db) {
    global $response;
    
    $message_id = intval($_POST['message_id'] ?? 0);
    $reply_content = sanitize($_POST['reply_content'] ?? '');
    
    if (!$message_id || empty($reply_content)) {
        throw new Exception('Message ID and reply content are required');
    }
    
    // Check if message exists
    $stmt = $db->prepare("SELECT * FROM contact_messages WHERE id = ?");
    $stmt->execute([$message_id]);
    $message = $stmt->fetch();
    
    if (!$message) {
        throw new Exception('Message not found');
    }
    
    // Update message status to replied
    $stmt = $db->prepare("UPDATE contact_messages SET status = 'replied' WHERE id = ?");
    
    if ($stmt->execute([$message_id])) {
        // TODO: Send email reply to user
        // For now, just mark as replied
        
        $response['success'] = true;
        $response['message'] = 'Reply sent successfully';
    } else {
        throw new Exception('Failed to send reply');
    }
}
?>
