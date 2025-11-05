<?php
/**
 * Admin Users Management Section
 */

// Get users with pagination
$page_num = max(1, intval($_GET['page_num'] ?? 1));
$items_per_page = ADMIN_ITEMS_PER_PAGE;
$offset = ($page_num - 1) * $items_per_page;

$search = sanitize($_GET['search'] ?? '');
$role_filter = sanitize($_GET['role'] ?? '');
$status_filter = sanitize($_GET['status'] ?? '');

try {
    $db = getDB();
    
    // Build WHERE clause
    $where_conditions = ["1=1"];
    $params = [];
    
    if ($search) {
        $where_conditions[] = "(name LIKE ? OR email LIKE ?)";
        $search_param = "%{$search}%";
        $params[] = $search_param;
        $params[] = $search_param;
    }
    
    if ($role_filter) {
        $where_conditions[] = "role = ?";
        $params[] = $role_filter;
    }
    
    if ($status_filter) {
        $where_conditions[] = "status = ?";
        $params[] = $status_filter;
    }
    
    $where_clause = implode(' AND ', $where_conditions);
    
    // Get total count
    $count_sql = "SELECT COUNT(*) FROM users WHERE {$where_clause}";
    $count_stmt = $db->prepare($count_sql);
    $count_stmt->execute($params);
    $total_users = $count_stmt->fetchColumn();
    $total_pages = ceil($total_users / $items_per_page);
    
    // Get users
    $users_sql = "
        SELECT * FROM users 
        WHERE {$where_clause}
        ORDER BY created_at DESC
        LIMIT {$items_per_page} OFFSET {$offset}
    ";
    $users_stmt = $db->prepare($users_sql);
    $users_stmt->execute($params);
    $users = $users_stmt->fetchAll();
    
} catch (Exception $e) {
    $users = [];
    $total_users = 0;
    $total_pages = 0;
}
?>

<!-- Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h3 mb-1">Users Management</h2>
        <p class="text-muted mb-0">Manage user accounts and permissions</p>
    </div>
    <div>
        <button class="btn btn-primary" data-mdb-toggle="modal" data-mdb-target="#addUserModal">
            <i class="fas fa-plus me-2"></i>
            Add User
        </button>
    </div>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <input type="hidden" name="section" value="users">
            
            <div class="col-md-4">
                <label for="search" class="form-label">Search Users</label>
                <input type="text" class="form-control" id="search" name="search" 
                       placeholder="Search by name or email..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            
            <div class="col-md-3">
                <label for="role" class="form-label">Role</label>
                <select class="form-select" id="role" name="role">
                    <option value="">All Roles</option>
                    <option value="user" <?php echo $role_filter === 'user' ? 'selected' : ''; ?>>User</option>
                    <option value="instructor" <?php echo $role_filter === 'instructor' ? 'selected' : ''; ?>>Instructor</option>
                    <option value="admin" <?php echo $role_filter === 'admin' ? 'selected' : ''; ?>>Admin</option>
                </select>
            </div>
            
            <div class="col-md-3">
                <label for="status" class="form-label">Status</label>
                <select class="form-select" id="status" name="status">
                    <option value="">All Status</option>
                    <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="blocked" <?php echo $status_filter === 'blocked' ? 'selected' : ''; ?>>Blocked</option>
                    <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                </select>
            </div>
            
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-search me-1"></i>
                    Filter
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Users Table -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h6 class="mb-0">
            Users List (<?php echo number_format($total_users); ?> total)
        </h6>
        <div class="dropdown">
            <button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-mdb-toggle="dropdown">
                <i class="fas fa-download me-1"></i>
                Export
            </button>
            <ul class="dropdown-menu">
                <li><a class="dropdown-item" href="#"><i class="fas fa-file-csv me-2"></i>Export CSV</a></li>
                <li><a class="dropdown-item" href="#"><i class="fas fa-file-excel me-2"></i>Export Excel</a></li>
            </ul>
        </div>
    </div>
    <div class="card-body p-0">
        <?php if (!empty($users)): ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>User</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Joined</th>
                        <th>Last Active</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center">
                                <?php if ($user['profile_picture']): ?>
                                <img src="<?php echo UPLOADS_URL . '/profiles/' . $user['profile_picture']; ?>" 
                                     class="rounded-circle me-3" style="width: 40px; height: 40px; object-fit: cover;">
                                <?php else: ?>
                                <div class="bg-gradient rounded-circle me-3 d-flex align-items-center justify-content-center text-white" 
                                     style="width: 40px; height: 40px;">
                                    <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                                </div>
                                <?php endif; ?>
                                <div>
                                    <h6 class="mb-0"><?php echo sanitize($user['name']); ?></h6>
                                    <small class="text-muted"><?php echo sanitize($user['email']); ?></small>
                                    <?php if ($user['email_verified']): ?>
                                    <i class="fas fa-check-circle text-success ms-1" title="Verified"></i>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge bg-<?php echo $user['role'] === 'admin' ? 'danger' : ($user['role'] === 'instructor' ? 'warning' : 'primary'); ?>">
                                <?php echo ucfirst($user['role']); ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge bg-<?php echo $user['status'] === 'active' ? 'success' : ($user['status'] === 'blocked' ? 'danger' : 'warning'); ?>">
                                <?php echo ucfirst($user['status']); ?>
                            </span>
                        </td>
                        <td>
                            <small><?php echo date('M j, Y', strtotime($user['created_at'])); ?></small>
                        </td>
                        <td>
                            <small class="text-muted"><?php echo timeAgo($user['updated_at']); ?></small>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <button class="btn btn-outline-primary" onclick="viewUser(<?php echo $user['id']; ?>)">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button class="btn btn-outline-warning" onclick="editUser(<?php echo $user['id']; ?>)">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <?php if ($user['status'] === 'active'): ?>
                                <button class="btn btn-outline-danger" onclick="blockUser(<?php echo $user['id']; ?>)">
                                    <i class="fas fa-ban"></i>
                                </button>
                                <?php else: ?>
                                <button class="btn btn-outline-success" onclick="unblockUser(<?php echo $user['id']; ?>)">
                                    <i class="fas fa-check"></i>
                                </button>
                                <?php endif; ?>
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
            <nav aria-label="Users pagination">
                <ul class="pagination pagination-sm justify-content-center mb-0">
                    <li class="page-item <?php echo $page_num <= 1 ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?section=users&page_num=<?php echo $page_num - 1; ?>&search=<?php echo urlencode($search); ?>&role=<?php echo $role_filter; ?>&status=<?php echo $status_filter; ?>">
                            Previous
                        </a>
                    </li>
                    
                    <?php for ($i = max(1, $page_num - 2); $i <= min($total_pages, $page_num + 2); $i++): ?>
                    <li class="page-item <?php echo $i === $page_num ? 'active' : ''; ?>">
                        <a class="page-link" href="?section=users&page_num=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&role=<?php echo $role_filter; ?>&status=<?php echo $status_filter; ?>">
                            <?php echo $i; ?>
                        </a>
                    </li>
                    <?php endfor; ?>
                    
                    <li class="page-item <?php echo $page_num >= $total_pages ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?section=users&page_num=<?php echo $page_num + 1; ?>&search=<?php echo urlencode($search); ?>&role=<?php echo $role_filter; ?>&status=<?php echo $status_filter; ?>">
                            Next
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
        <?php endif; ?>
        
        <?php else: ?>
        <div class="text-center py-5">
            <i class="fas fa-users fa-3x text-muted mb-3"></i>
            <h5>No Users Found</h5>
            <p class="text-muted">No users match your search criteria.</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New User</h5>
                <button type="button" class="btn-close" data-mdb-dismiss="modal"></button>
            </div>
            <form id="addUserForm">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="userName" class="form-label">Full Name</label>
                        <input type="text" class="form-control" id="userName" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="userEmail" class="form-label">Email Address</label>
                        <input type="email" class="form-control" id="userEmail" name="email" required>
                    </div>
                    <div class="mb-3">
                        <label for="userPassword" class="form-label">Password</label>
                        <input type="password" class="form-control" id="userPassword" name="password" required>
                    </div>
                    <div class="mb-3">
                        <label for="userRole" class="form-label">Role</label>
                        <select class="form-select" id="userRole" name="role" required>
                            <option value="user">User</option>
                            <option value="instructor">Instructor</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="emailVerified" name="email_verified">
                            <label class="form-check-label" for="emailVerified">
                                Mark email as verified
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-mdb-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View User Modal -->
<div class="modal fade" id="viewUserModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-user me-2"></i>
                    User Details
                </h5>
                <button type="button" class="btn-close" data-mdb-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="userDetailsContent">
                    <div class="text-center py-4">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-mdb-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="editFromViewBtn">
                    <i class="fas fa-edit me-2"></i>
                    Edit User
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Edit User Modal -->
<div class="modal fade" id="editUserModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-user-edit me-2"></i>
                    Edit User
                </h5>
                <button type="button" class="btn-close" data-mdb-dismiss="modal"></button>
            </div>
            <form id="editUserForm">
                <div class="modal-body">
                    <input type="hidden" id="editUserId" name="user_id">
                    
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="editUserName" class="form-label">Name *</label>
                            <input type="text" class="form-control" id="editUserName" name="name" required>
                        </div>
                        <div class="col-md-6">
                            <label for="editUserEmail" class="form-label">Email *</label>
                            <input type="email" class="form-control" id="editUserEmail" name="email" required>
                        </div>
                        <div class="col-md-6">
                            <label for="editUserRole" class="form-label">Role</label>
                            <select class="form-select" id="editUserRole" name="role">
                                <option value="user">User</option>
                                <option value="instructor">Instructor</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="editUserStatus" class="form-label">Status</label>
                            <select class="form-select" id="editUserStatus" name="status">
                                <option value="active">Active</option>
                                <option value="blocked">Blocked</option>
                                <option value="pending">Pending</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="editUserVerified" name="email_verified">
                                <label class="form-check-label" for="editUserVerified">
                                    Email Verified
                                </label>
                            </div>
                        </div>
                        <div class="col-12">
                            <label for="editUserPassword" class="form-label">New Password (Optional)</label>
                            <input type="password" class="form-control" id="editUserPassword" name="new_password" 
                                   placeholder="Leave blank to keep current password">
                            <small class="text-muted">Only fill this if you want to change the user's password</small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-mdb-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="saveUserBtn">
                        <i class="fas fa-save me-2"></i>
                        Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function viewUser(userId) {
    const modal = new mdb.Modal(document.getElementById('viewUserModal'));
    modal.show();
    
    // Load user details
    fetch(`<?php echo SITE_URL; ?>/admin/api/users.php?action=get_user&user_id=${userId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayUserDetails(data.user);
                document.getElementById('editFromViewBtn').onclick = () => {
                    modal.hide();
                    editUser(userId);
                };
            } else {
                throw new Error(data.message);
            }
        })
        .catch(error => {
            document.getElementById('userDetailsContent').innerHTML = `
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    Failed to load user details: ${error.message}
                </div>
            `;
        });
}

function displayUserDetails(user) {
    const content = `
        <div class="row">
            <div class="col-md-4 text-center mb-4">
                ${user.profile_picture ? 
                    `<img src="<?php echo UPLOADS_URL; ?>/profiles/${user.profile_picture}" class="rounded-circle mb-3" style="width: 120px; height: 120px; object-fit: cover;">` :
                    `<div class="bg-gradient rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center text-white" style="width: 120px; height: 120px; font-size: 3rem;">${user.name.charAt(0).toUpperCase()}</div>`
                }
                <h5>${user.name}</h5>
                <p class="text-muted">${user.email}</p>
                <span class="badge bg-${user.status === 'active' ? 'success' : user.status === 'blocked' ? 'danger' : 'warning'} mb-2">
                    ${user.status.charAt(0).toUpperCase() + user.status.slice(1)}
                </span>
                ${user.email_verified ? '<br><span class="badge bg-success"><i class="fas fa-check-circle me-1"></i>Verified</span>' : '<br><span class="badge bg-warning"><i class="fas fa-exclamation-triangle me-1"></i>Unverified</span>'}
            </div>
            <div class="col-md-8">
                <h6>Account Information</h6>
                <table class="table table-sm">
                    <tr><td><strong>User ID:</strong></td><td>${user.id}</td></tr>
                    <tr><td><strong>Role:</strong></td><td><span class="badge bg-primary">${user.role.charAt(0).toUpperCase() + user.role.slice(1)}</span></td></tr>
                    <tr><td><strong>Member Since:</strong></td><td>${new Date(user.created_at).toLocaleDateString()}</td></tr>
                    <tr><td><strong>Last Updated:</strong></td><td>${new Date(user.updated_at).toLocaleDateString()}</td></tr>
                </table>
                
                ${user.profile ? `
                <h6 class="mt-4">Profile Information</h6>
                <table class="table table-sm">
                    ${user.profile.bio ? `<tr><td><strong>Bio:</strong></td><td>${user.profile.bio}</td></tr>` : ''}
                    ${user.profile.location ? `<tr><td><strong>Location:</strong></td><td>${user.profile.location}</td></tr>` : ''}
                    ${user.profile.website ? `<tr><td><strong>Website:</strong></td><td><a href="${user.profile.website}" target="_blank">${user.profile.website}</a></td></tr>` : ''}
                    ${user.profile.occupation ? `<tr><td><strong>Occupation:</strong></td><td>${user.profile.occupation}</td></tr>` : ''}
                </table>
                ` : ''}
                
                <h6 class="mt-4">Statistics</h6>
                <div class="row text-center">
                    <div class="col-3">
                        <div class="border-end">
                            <h5 class="mb-0 text-primary">${user.stats?.courses_enrolled || 0}</h5>
                            <small class="text-muted">Courses</small>
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="border-end">
                            <h5 class="mb-0 text-success">${user.stats?.courses_completed || 0}</h5>
                            <small class="text-muted">Completed</small>
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="border-end">
                            <h5 class="mb-0 text-info">${user.stats?.downloads || 0}</h5>
                            <small class="text-muted">Downloads</small>
                        </div>
                    </div>
                    <div class="col-3">
                        <h5 class="mb-0 text-warning">${user.stats?.certificates || 0}</h5>
                        <small class="text-muted">Certificates</small>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    document.getElementById('userDetailsContent').innerHTML = content;
}

function editUser(userId) {
    const modal = new mdb.Modal(document.getElementById('editUserModal'));
    modal.show();
    
    // Load user data for editing
    fetch(`<?php echo SITE_URL; ?>/admin/api/users.php?action=get_user&user_id=${userId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                populateEditForm(data.user);
            } else {
                throw new Error(data.message);
            }
        })
        .catch(error => {
            NeuralNexus.showNotification('Failed to load user data: ' + error.message, 'danger');
            modal.hide();
        });
}

function populateEditForm(user) {
    document.getElementById('editUserId').value = user.id;
    document.getElementById('editUserName').value = user.name;
    document.getElementById('editUserEmail').value = user.email;
    document.getElementById('editUserRole').value = user.role;
    document.getElementById('editUserStatus').value = user.status;
    document.getElementById('editUserVerified').checked = user.email_verified == 1;
    document.getElementById('editUserPassword').value = '';
}

// Edit user form submission
document.getElementById('editUserForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    formData.append('action', 'update_user');
    
    const saveBtn = document.getElementById('saveUserBtn');
    const originalText = saveBtn.innerHTML;
    saveBtn.disabled = true;
    saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Saving...';
    
    fetch('<?php echo SITE_URL; ?>/admin/api/users.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            NeuralNexus.showNotification(data.message, 'success');
            const modal = mdb.Modal.getInstance(document.getElementById('editUserModal'));
            modal.hide();
            location.reload();
        } else {
            throw new Error(data.message);
        }
    })
    .catch(error => {
        NeuralNexus.showNotification(error.message || 'Failed to update user', 'danger');
    })
    .finally(() => {
        saveBtn.disabled = false;
        saveBtn.innerHTML = originalText;
    });
});

function blockUser(userId) {
    if (confirm('Are you sure you want to block this user?')) {
        updateUserStatus(userId, 'blocked');
    }
}

function unblockUser(userId) {
    if (confirm('Are you sure you want to unblock this user?')) {
        updateUserStatus(userId, 'active');
    }
}

function updateUserStatus(userId, status) {
    const formData = new FormData();
    formData.append('action', 'update_user_status');
    formData.append('user_id', userId);
    formData.append('status', status);
    
    fetch('<?php echo SITE_URL; ?>/admin/api/users.php', {
        method: 'POST',
        body: formData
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
        NeuralNexus.showNotification(error.message || 'Failed to update user status', 'danger');
    });
}

// Add user form
document.getElementById('addUserForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    formData.append('action', 'add_user');
    
    fetch('<?php echo SITE_URL; ?>/admin/api/users.php', {
        method: 'POST',
        body: formData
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
        NeuralNexus.showNotification(error.message || 'Failed to add user', 'danger');
    });
});
</script>
