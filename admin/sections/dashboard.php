<?php
/**
 * Admin Dashboard Section
 */

// Get recent activity and detailed stats
try {
    $db = getDB();
    
    // Detailed statistics
    $detailed_stats = [
        'users_today' => $db->query("SELECT COUNT(*) FROM users WHERE DATE(created_at) = CURDATE()")->fetchColumn(),
        'users_this_week' => $db->query("SELECT COUNT(*) FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetchColumn(),
        'projects_published' => $db->query("SELECT COUNT(*) FROM projects WHERE status = 'published'")->fetchColumn(),
        'courses_published' => $db->query("SELECT COUNT(*) FROM courses WHERE status = 'published'")->fetchColumn(),
        'downloads_today' => $db->query("SELECT COUNT(*) FROM downloads WHERE DATE(download_date) = CURDATE()")->fetchColumn(),
        'revenue_this_month' => $db->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE payment_status = 'completed' AND MONTH(created_at) = MONTH(NOW())")->fetchColumn()
    ];
    
    // Recent users
    $recent_users = $db->query("
        SELECT name, email, created_at 
        FROM users 
        ORDER BY created_at DESC 
        LIMIT 5
    ")->fetchAll();
    
    // Recent downloads
    $recent_downloads = $db->query("
        SELECT d.download_date, u.name as user_name, p.title as project_title
        FROM downloads d
        JOIN users u ON d.user_id = u.id
        JOIN projects p ON d.project_id = p.id
        ORDER BY d.download_date DESC
        LIMIT 5
    ")->fetchAll();
    
    // Popular projects
    $popular_projects = $db->query("
        SELECT title, downloads_count, views_count
        FROM projects
        WHERE status = 'published'
        ORDER BY downloads_count DESC
        LIMIT 5
    ")->fetchAll();
    
} catch (Exception $e) {
    $detailed_stats = array_fill_keys(['users_today', 'users_this_week', 'projects_published', 'courses_published', 'downloads_today', 'revenue_this_month'], 0);
    $recent_users = [];
    $recent_downloads = [];
    $popular_projects = [];
}
?>

<!-- Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h3 mb-1">Dashboard</h2>
        <p class="text-muted mb-0">Welcome back! Here's what's happening with Neural Nexus.</p>
    </div>
    <div>
        <span class="badge bg-success px-3 py-2">
            <i class="fas fa-circle me-1" style="font-size: 0.5rem;"></i>
            System Online
        </span>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stat-card">
            <div class="stat-number"><?php echo number_format($stats['total_users']); ?></div>
            <div class="mb-2">Total Users</div>
            <small class="opacity-75">
                <i class="fas fa-plus me-1"></i>
                <?php echo $detailed_stats['users_today']; ?> today
            </small>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stat-card bg-success">
            <div class="stat-number"><?php echo number_format($stats['total_projects']); ?></div>
            <div class="mb-2">Projects</div>
            <small class="opacity-75">
                <i class="fas fa-eye me-1"></i>
                <?php echo number_format($detailed_stats['projects_published']); ?> published
            </small>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stat-card bg-info">
            <div class="stat-number"><?php echo number_format($stats['total_courses']); ?></div>
            <div class="mb-2">Courses</div>
            <small class="opacity-75">
                <i class="fas fa-check me-1"></i>
                <?php echo number_format($detailed_stats['courses_published']); ?> published
            </small>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stat-card bg-warning">
            <div class="stat-number"><?php echo number_format($stats['total_downloads']); ?></div>
            <div class="mb-2">Downloads</div>
            <small class="opacity-75">
                <i class="fas fa-download me-1"></i>
                <?php echo number_format($detailed_stats['downloads_today']); ?> today
            </small>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-bolt me-2 text-primary"></i>
                    Quick Actions
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 mb-2">
                        <a href="?section=projects&action=add" class="btn btn-primary w-100">
                            <i class="fas fa-plus me-2"></i>
                            Add Project
                        </a>
                    </div>
                    <div class="col-md-3 mb-2">
                        <a href="?section=courses&action=add" class="btn btn-success w-100">
                            <i class="fas fa-plus me-2"></i>
                            Add Course
                        </a>
                    </div>
                    <div class="col-md-3 mb-2">
                        <a href="?section=categories&action=add" class="btn btn-info w-100">
                            <i class="fas fa-tag me-2"></i>
                            Add Category
                        </a>
                    </div>
                    <div class="col-md-3 mb-2">
                        <a href="?section=users" class="btn btn-warning w-100">
                            <i class="fas fa-users me-2"></i>
                            Manage Users
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Recent Activity -->
    <div class="col-lg-8">
        <!-- Recent Users -->
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0">
                    <i class="fas fa-user-plus me-2 text-primary"></i>
                    Recent Users
                </h6>
                <a href="?section=users" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body">
                <?php if (!empty($recent_users)): ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($recent_users as $user): ?>
                    <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <div class="d-flex align-items-center">
                            <div class="bg-gradient rounded-circle me-3 d-flex align-items-center justify-content-center text-white" 
                                 style="width: 40px; height: 40px;">
                                <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                            </div>
                            <div>
                                <h6 class="mb-0"><?php echo sanitize($user['name']); ?></h6>
                                <small class="text-muted"><?php echo sanitize($user['email']); ?></small>
                            </div>
                        </div>
                        <small class="text-muted"><?php echo timeAgo($user['created_at']); ?></small>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <p class="text-muted text-center py-3 mb-0">No recent users</p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Recent Downloads -->
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0">
                    <i class="fas fa-download me-2 text-success"></i>
                    Recent Downloads
                </h6>
                <a href="?section=analytics" class="btn btn-sm btn-outline-success">View Analytics</a>
            </div>
            <div class="card-body">
                <?php if (!empty($recent_downloads)): ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($recent_downloads as $download): ?>
                    <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <div>
                            <h6 class="mb-1"><?php echo sanitize($download['project_title']); ?></h6>
                            <small class="text-muted">by <?php echo sanitize($download['user_name']); ?></small>
                        </div>
                        <small class="text-muted"><?php echo timeAgo($download['download_date']); ?></small>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <p class="text-muted text-center py-3 mb-0">No recent downloads</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Sidebar Stats -->
    <div class="col-lg-4">
        <!-- System Status -->
        <div class="card mb-4">
            <div class="card-header">
                <h6 class="mb-0">
                    <i class="fas fa-server me-2 text-info"></i>
                    System Status
                </h6>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span>Database</span>
                    <span class="badge bg-success">Online</span>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span>File Storage</span>
                    <span class="badge bg-success">Online</span>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span>Email Service</span>
                    <span class="badge bg-warning">Pending</span>
                </div>
                <div class="d-flex justify-content-between align-items-center">
                    <span>Payment Gateway</span>
                    <span class="badge bg-warning">Pending</span>
                </div>
            </div>
        </div>
        
        <!-- Popular Projects -->
        <div class="card mb-4">
            <div class="card-header">
                <h6 class="mb-0">
                    <i class="fas fa-fire me-2 text-danger"></i>
                    Popular Projects
                </h6>
            </div>
            <div class="card-body">
                <?php if (!empty($popular_projects)): ?>
                <?php foreach ($popular_projects as $project): ?>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h6 class="mb-1"><?php echo sanitize($project['title']); ?></h6>
                        <small class="text-muted">
                            <?php echo number_format($project['downloads_count']); ?> downloads • 
                            <?php echo number_format($project['views_count']); ?> views
                        </small>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php else: ?>
                <p class="text-muted text-center py-3 mb-0">No projects yet</p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Pending Tasks -->
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0">
                    <i class="fas fa-tasks me-2 text-warning"></i>
                    Pending Tasks
                </h6>
            </div>
            <div class="card-body">
                <div class="list-group list-group-flush">
                    <?php if ($stats['pending_messages'] > 0): ?>
                    <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <span>Review Contact Messages</span>
                        <span class="badge bg-warning"><?php echo $stats['pending_messages']; ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <span>Setup Email Service</span>
                        <span class="badge bg-info">Todo</span>
                    </div>
                    
                    <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <span>Configure Payment Gateway</span>
                        <span class="badge bg-info">Todo</span>
                    </div>
                    
                    <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <span>Add Sample Content</span>
                        <span class="badge bg-info">Todo</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
