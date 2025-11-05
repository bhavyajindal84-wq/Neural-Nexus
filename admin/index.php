<?php
/**
 * Neural Nexus - Admin Panel
 */

require_once '../config/config.php';

// Check if user is admin
if (!isLoggedIn() || !isAdmin()) {
    redirect(SITE_URL . '?page=login&redirect=' . urlencode($_SERVER['REQUEST_URI']));
}

$current_user = getCurrentUser();
$page = $_GET['section'] ?? 'dashboard';

// Get basic statistics
try {
    $db = getDB();
    
    $stats = [
        'total_users' => $db->query("SELECT COUNT(*) FROM users")->fetchColumn(),
        'total_projects' => $db->query("SELECT COUNT(*) FROM projects")->fetchColumn(),
        'total_courses' => $db->query("SELECT COUNT(*) FROM courses")->fetchColumn(),
        'total_articles' => $db->query("SELECT COUNT(*) FROM articles")->fetchColumn(),
        'total_downloads' => $db->query("SELECT COUNT(*) FROM downloads")->fetchColumn(),
        'pending_messages' => $db->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'new'")->fetchColumn()
    ];
    
} catch (Exception $e) {
    $stats = ['total_users' => 0, 'total_projects' => 0, 'total_courses' => 0, 'total_articles' => 0, 'total_downloads' => 0, 'pending_messages' => 0];
}
?>

<!DOCTYPE html>
<html lang="en" data-theme="<?php echo $_SESSION['theme'] ?? 'dark'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Neural Nexus</title>
    
    <!-- MDBootstrap CSS -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/6.4.2/mdb.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link href="<?php echo ASSETS_URL; ?>/css/style.css" rel="stylesheet">
    <link href="<?php echo ASSETS_URL; ?>/css/themes.css" rel="stylesheet">
    
    <style>
        .admin-sidebar {
            min-height: 100vh;
            background: var(--bg-secondary);
            border-right: 1px solid var(--border-color);
        }
        
        .admin-nav-link {
            color: var(--text-primary);
            text-decoration: none;
            padding: 0.75rem 1rem;
            display: block;
            border-radius: 0.5rem;
            margin-bottom: 0.25rem;
            transition: all 0.3s ease;
        }
        
        .admin-nav-link:hover,
        .admin-nav-link.active {
            background: var(--gradient-primary);
            color: white;
        }
        
        .stat-card {
            background: var(--gradient-primary);
            color: white;
            border-radius: 1rem;
            padding: 1.5rem;
            text-align: center;
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 admin-sidebar p-0">
                <div class="p-3">
                    <!-- Brand -->
                    <div class="text-center mb-4">
                        <h4 class="brand-text mb-0">Neural Nexus</h4>
                        <small class="text-muted">Admin Panel</small>
                    </div>
                    
                    <!-- Admin Info -->
                    <div class="card mb-4">
                        <div class="card-body text-center p-3">
                            <div class="bg-gradient rounded-circle mx-auto mb-2 d-flex align-items-center justify-content-center text-white" 
                                 style="width: 50px; height: 50px;">
                                <?php echo strtoupper(substr($current_user['name'], 0, 1)); ?>
                            </div>
                            <h6 class="mb-0"><?php echo sanitize($current_user['name']); ?></h6>
                            <small class="text-muted">Administrator</small>
                        </div>
                    </div>
                    
                    <!-- Navigation -->
                    <nav class="nav flex-column">
                        <a href="?section=dashboard" class="admin-nav-link <?php echo $page === 'dashboard' ? 'active' : ''; ?>">
                            <i class="fas fa-tachometer-alt me-2"></i>
                            Dashboard
                        </a>
                        
                        <a href="?section=users" class="admin-nav-link <?php echo $page === 'users' ? 'active' : ''; ?>">
                            <i class="fas fa-users me-2"></i>
                            Users
                            <?php if ($stats['total_users'] > 0): ?>
                            <span class="badge bg-primary ms-auto"><?php echo $stats['total_users']; ?></span>
                            <?php endif; ?>
                        </a>
                        
                        <a href="?section=projects" class="admin-nav-link <?php echo $page === 'projects' ? 'active' : ''; ?>">
                            <i class="fas fa-project-diagram me-2"></i>
                            Projects
                            <?php if ($stats['total_projects'] > 0): ?>
                            <span class="badge bg-info ms-auto"><?php echo $stats['total_projects']; ?></span>
                            <?php endif; ?>
                        </a>
                        
                        <a href="?section=courses" class="admin-nav-link <?php echo $page === 'courses' ? 'active' : ''; ?>">
                            <i class="fas fa-graduation-cap me-2"></i>
                            Courses
                            <?php if ($stats['total_courses'] > 0): ?>
                            <span class="badge bg-success ms-auto"><?php echo $stats['total_courses']; ?></span>
                            <?php endif; ?>
                        </a>
                        
                        <a href="?section=articles" class="admin-nav-link <?php echo $page === 'articles' ? 'active' : ''; ?>">
                            <i class="fas fa-newspaper me-2"></i>
                            Articles
                            <?php if ($stats['total_articles'] > 0): ?>
                            <span class="badge bg-info ms-auto"><?php echo $stats['total_articles']; ?></span>
                            <?php endif; ?>
                        </a>
                        
                        <a href="?section=categories" class="admin-nav-link <?php echo $page === 'categories' ? 'active' : ''; ?>">
                            <i class="fas fa-tags me-2"></i>
                            Categories
                        </a>
                        
                        <a href="?section=messages" class="admin-nav-link <?php echo $page === 'messages' ? 'active' : ''; ?>">
                            <i class="fas fa-envelope me-2"></i>
                            Messages
                            <?php if ($stats['pending_messages'] > 0): ?>
                            <span class="badge bg-warning ms-auto"><?php echo $stats['pending_messages']; ?></span>
                            <?php endif; ?>
                        </a>
                        
                        <a href="?section=analytics" class="admin-nav-link <?php echo $page === 'analytics' ? 'active' : ''; ?>">
                            <i class="fas fa-chart-bar me-2"></i>
                            Analytics
                        </a>
                        
                        <a href="?section=settings" class="admin-nav-link <?php echo $page === 'settings' ? 'active' : ''; ?>">
                            <i class="fas fa-cog me-2"></i>
                            Settings
                        </a>
                        
                        <hr class="my-3">
                        
                        <a href="<?php echo SITE_URL; ?>" class="admin-nav-link">
                            <i class="fas fa-home me-2"></i>
                            Back to Site
                        </a>
                        
                        <a href="<?php echo SITE_URL; ?>/api/auth.php?action=logout" class="admin-nav-link">
                            <i class="fas fa-sign-out-alt me-2"></i>
                            Logout
                        </a>
                    </nav>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-9 col-lg-10">
                <div class="p-4">
                    <?php
                    switch ($page) {
                        case 'dashboard':
                            include 'sections/dashboard.php';
                            break;
                        case 'users':
                            include 'sections/users.php';
                            break;
                        case 'projects':
                            include 'sections/projects.php';
                            break;
                        case 'courses':
                            include 'sections/courses.php';
                            break;
                        case 'articles':
                            include 'sections/articles.php';
                            break;
                        case 'categories':
                            include 'sections/categories.php';
                            break;
                        case 'messages':
                            include 'sections/messages.php';
                            break;
                        case 'analytics':
                            include 'sections/analytics.php';
                            break;
                        case 'settings':
                            include 'sections/settings.php';
                            break;
                        default:
                            include 'sections/dashboard.php';
                    }
                    ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- MDBootstrap JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/6.4.2/mdb.min.js"></script>
    <!-- Custom JavaScript -->
    <script src="<?php echo ASSETS_URL; ?>/js/main.js"></script>
</body>
</html>
