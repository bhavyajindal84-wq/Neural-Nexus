<?php
/**
 * Admin Messages Management Section
 */

// Get messages from database
$status_filter = sanitize($_GET['status'] ?? '');
$page_num = max(1, intval($_GET['page_num'] ?? 1));
$items_per_page = 20;
$offset = ($page_num - 1) * $items_per_page;

try {
    $db = getDB();
    
    // Build WHERE clause
    $where_conditions = ["1=1"];
    $params = [];
    
    if ($status_filter) {
        $where_conditions[] = "status = ?";
        $params[] = $status_filter;
    }
    
    $where_clause = implode(' AND ', $where_conditions);
    
    // Get total count
    $count_sql = "SELECT COUNT(*) FROM contact_messages WHERE {$where_clause}";
    $count_stmt = $db->prepare($count_sql);
    $count_stmt->execute($params);
    $total_messages = $count_stmt->fetchColumn();
    $total_pages = ceil($total_messages / $items_per_page);
    
    // Get messages
    $messages_sql = "
        SELECT * FROM contact_messages 
        WHERE {$where_clause}
        ORDER BY created_at DESC
        LIMIT {$items_per_page} OFFSET {$offset}
    ";
    $messages_stmt = $db->prepare($messages_sql);
    $messages_stmt->execute($params);
    $messages = $messages_stmt->fetchAll();
    
    // Get message counts by status
    $stats = [
        'new' => $db->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'new'")->fetchColumn(),
        'read' => $db->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'read'")->fetchColumn(),
        'replied' => $db->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'replied'")->fetchColumn()
    ];
    
} catch (Exception $e) {
    $messages = [];
    $total_messages = 0;
    $total_pages = 0;
    $stats = ['new' => 0, 'read' => 0, 'replied' => 0];
}
?>

<!-- Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h3 mb-1">Contact Messages</h2>
        <p class="text-muted mb-0">Manage user inquiries and support requests</p>
    </div>
    <div>
        <span class="badge bg-warning me-2">
            <?php echo $stats['new']; ?> New
        </span>
        <span class="badge bg-info me-2">
            <?php echo $stats['read']; ?> Read
        </span>
        <span class="badge bg-success">
            <?php echo $stats['replied']; ?> Replied
        </span>
    </div>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <input type="hidden" name="section" value="messages">
            
            <div class="col-md-4">
                <label for="status" class="form-label">Filter by Status</label>
                <select class="form-select" id="status" name="status">
                    <option value="">All Messages</option>
                    <option value="new" <?php echo $status_filter === 'new' ? 'selected' : ''; ?>>New</option>
                    <option value="read" <?php echo $status_filter === 'read' ? 'selected' : ''; ?>>Read</option>
                    <option value="replied" <?php echo $status_filter === 'replied' ? 'selected' : ''; ?>>Replied</option>
                </select>
            </div>
            
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-filter me-1"></i>
                    Filter
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Messages List -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h6 class="mb-0">
            Messages (<?php echo number_format($total_messages); ?> total)
        </h6>
    </div>
    <div class="card-body p-0">
        <?php if (!empty($messages)): ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>From</th>
                        <th>Subject</th>
                        <th>Message</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($messages as $message): ?>
                    <tr class="<?php echo $message['status'] === 'new' ? 'table-warning' : ''; ?>">
                        <td>
                            <div>
                                <h6 class="mb-0"><?php echo sanitize($message['name']); ?></h6>
                                <small class="text-muted"><?php echo sanitize($message['email']); ?></small>
                            </div>
                        </td>
                        <td>
                            <strong><?php echo sanitize($message['subject']); ?></strong>
                            <?php if ($message['status'] === 'new'): ?>
                            <span class="badge bg-warning text-dark ms-1">New</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <small><?php echo sanitize(substr($message['message'], 0, 100)) . '...'; ?></small>
                        </td>
                        <td>
                            <span class="badge bg-<?php 
                                echo $message['status'] === 'new' ? 'warning' : 
                                    ($message['status'] === 'read' ? 'info' : 'success'); 
                            ?>">
                                <?php echo ucfirst($message['status']); ?>
                            </span>
                        </td>
                        <td>
                            <small><?php echo date('M j, Y H:i', strtotime($message['created_at'])); ?></small>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <button class="btn btn-outline-primary" onclick="viewMessage(<?php echo $message['id']; ?>)">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button class="btn btn-outline-success" onclick="replyMessage(<?php echo $message['id']; ?>)">
                                    <i class="fas fa-reply"></i>
                                </button>
                                <button class="btn btn-outline-danger" onclick="deleteMessage(<?php echo $message['id']; ?>)">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <div class="card-footer">
            <nav aria-label="Messages pagination">
                <ul class="pagination pagination-sm justify-content-center mb-0">
                    <li class="page-item <?php echo $page_num <= 1 ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?section=messages&page_num=<?php echo $page_num - 1; ?>&status=<?php echo $status_filter; ?>">
                            Previous
                        </a>
                    </li>
                    
                    <?php for ($i = max(1, $page_num - 2); $i <= min($total_pages, $page_num + 2); $i++): ?>
                    <li class="page-item <?php echo $i === $page_num ? 'active' : ''; ?>">
                        <a class="page-link" href="?section=messages&page_num=<?php echo $i; ?>&status=<?php echo $status_filter; ?>">
                            <?php echo $i; ?>
                        </a>
                    </li>
                    <?php endfor; ?>
                    
                    <li class="page-item <?php echo $page_num >= $total_pages ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?section=messages&page_num=<?php echo $page_num + 1; ?>&status=<?php echo $status_filter; ?>">
                            Next
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
        <?php endif; ?>
        
        <?php else: ?>
        <div class="text-center py-5">
            <i class="fas fa-envelope fa-3x text-muted mb-3"></i>
            <h5>No Messages Found</h5>
            <p class="text-muted">No contact messages match your criteria.</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
function viewMessage(messageId) {
    // Mark as read and show details
    fetch('<?php echo SITE_URL; ?>/admin/api/messages.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'action=mark_read&message_id=' + messageId
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // TODO: Show message details in modal
            NeuralNexus.showNotification('Message marked as read', 'success');
            location.reload();
        }
    });
}

function replyMessage(messageId) {
    NeuralNexus.showNotification('Reply feature coming soon!', 'info');
}

function deleteMessage(messageId) {
    if (confirm('Are you sure you want to delete this message?')) {
        fetch('<?php echo SITE_URL; ?>/admin/api/messages.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=delete_message&message_id=' + messageId
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                NeuralNexus.showNotification(data.message, 'success');
                location.reload();
            } else {
                throw new Error(data.message);
            }
        })
        .catch(error => {
            NeuralNexus.showNotification(error.message || 'Failed to delete message', 'danger');
        });
    }
}
</script>
