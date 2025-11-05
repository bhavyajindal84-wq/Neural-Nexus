<?php
/**
 * Neural Nexus - User Dashboard
 */

$page_title = "Dashboard";
$page_description = "Your Neural Nexus learning dashboard. Track your progress, access courses, and manage your account.";

// Ensure user is logged in
if (!isLoggedIn()) {
    redirect(SITE_URL . '?page=login&redirect=' . urlencode($_SERVER['REQUEST_URI']));
}

$current_user = getCurrentUser();

try {
    $db = getDB();
    
    // Get user's enrollments
    $enrollments = $db->prepare("
        SELECT e.*, c.title, c.slug, c.featured_image, c.difficulty, 
               cat.name as category_name, cat.color as category_color
        FROM enrollments e
        JOIN courses c ON e.course_id = c.id
        LEFT JOIN categories cat ON c.category_id = cat.id
        WHERE e.user_id = ? AND c.status = 'published'
        ORDER BY e.enrollment_date DESC
        LIMIT 6
    ");
    $enrollments->execute([$current_user['id']]);
    $user_courses = $enrollments->fetchAll();
    
    // Get user's downloads
    $downloads = $db->prepare("
        SELECT d.*, p.title, p.slug, p.featured_image, p.difficulty,
               cat.name as category_name, cat.color as category_color
        FROM downloads d
        JOIN projects p ON d.project_id = p.id
        LEFT JOIN categories cat ON p.category_id = cat.id
        WHERE d.user_id = ? AND p.status = 'published'
        ORDER BY d.download_date DESC
        LIMIT 6
    ");
    $downloads->execute([$current_user['id']]);
    $user_downloads = $downloads->fetchAll();
    
    // Get user statistics
    $stats = [
        'courses_enrolled' => $db->prepare("SELECT COUNT(*) FROM enrollments WHERE user_id = ?"),
        'courses_completed' => $db->prepare("SELECT COUNT(*) FROM enrollments WHERE user_id = ? AND completion_date IS NOT NULL"),
        'projects_downloaded' => $db->prepare("SELECT COUNT(DISTINCT project_id) FROM downloads WHERE user_id = ?"),
        'certificates_earned' => $db->prepare("SELECT COUNT(*) FROM enrollments WHERE user_id = ? AND certificate_issued = 1")
    ];
    
    foreach ($stats as $key => $stmt) {
        $stmt->execute([$current_user['id']]);
        $stats[$key] = $stmt->fetchColumn();
    }
    
    // Get recent activity (last 5 activities)
    $recent_activity = [];
    
    // Recent enrollments
    $recent_enrollments = $db->prepare("
        SELECT 'enrollment' as type, c.title, e.enrollment_date as date
        FROM enrollments e
        JOIN courses c ON e.course_id = c.id
        WHERE e.user_id = ?
        ORDER BY e.enrollment_date DESC
        LIMIT 3
    ");
    $recent_enrollments->execute([$current_user['id']]);
    $recent_activity = array_merge($recent_activity, $recent_enrollments->fetchAll());
    
    // Recent downloads
    $recent_downloads = $db->prepare("
        SELECT 'download' as type, p.title, d.download_date as date
        FROM downloads d
        JOIN projects p ON d.project_id = p.id
        WHERE d.user_id = ?
        ORDER BY d.download_date DESC
        LIMIT 2
    ");
    $recent_downloads->execute([$current_user['id']]);
    $recent_activity = array_merge($recent_activity, $recent_downloads->fetchAll());
    
    // Sort by date
    usort($recent_activity, function($a, $b) {
        return strtotime($b['date']) - strtotime($a['date']);
    });
    $recent_activity = array_slice($recent_activity, 0, 5);
    
} catch (Exception $e) {
    $user_courses = [];
    $user_downloads = [];
    $stats = ['courses_enrolled' => 0, 'courses_completed' => 0, 'projects_downloaded' => 0, 'certificates_earned' => 0];
    $recent_activity = [];
}
?>

<div class="container-fluid py-4">
    <!-- Welcome Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-1">Welcome back, <?php echo sanitize($current_user['name']); ?>! 👋</h1>
                    <p class="text-muted mb-0">Continue your AI and Robotics journey</p>
                </div>
                <div class="d-none d-md-block">
                    <span class="badge bg-primary fs-6">
                        Member since <?php echo date('M Y', strtotime($current_user['created_at'])); ?>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card bg-gradient text-white h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h3 class="mb-0"><?php echo $stats['courses_enrolled']; ?></h3>
                            <p class="mb-0">Courses Enrolled</p>
                        </div>
                        <i class="fas fa-graduation-cap fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card bg-success text-white h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h3 class="mb-0"><?php echo $stats['courses_completed']; ?></h3>
                            <p class="mb-0">Courses Completed</p>
                        </div>
                        <i class="fas fa-check-circle fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card bg-info text-white h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h3 class="mb-0"><?php echo $stats['projects_downloaded']; ?></h3>
                            <p class="mb-0">Projects Downloaded</p>
                        </div>
                        <i class="fas fa-download fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card bg-warning text-white h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h3 class="mb-0"><?php echo $stats['certificates_earned']; ?></h3>
                            <p class="mb-0">Certificates Earned</p>
                        </div>
                        <i class="fas fa-certificate fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Main Content -->
        <div class="col-lg-8">
            <!-- Continue Learning Section -->
            <?php if (!empty($user_courses)): ?>
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="fas fa-play-circle me-2 text-primary"></i>
                        Continue Learning
                    </h5>
                    <a href="<?php echo SITE_URL; ?>?page=courses" class="btn btn-sm btn-outline-primary">
                        Browse More Courses
                    </a>
                </div>
                <div class="card-body">
                    <div class="row">
                        <?php foreach (array_slice($user_courses, 0, 3) as $course): ?>
                        <div class="col-md-4 mb-3">
                            <div class="card h-100 border-0 shadow-sm">
                                <?php if ($course['featured_image']): ?>
                                <img src="<?php echo UPLOADS_URL . '/courses/' . $course['featured_image']; ?>" 
                                     class="card-img-top" style="height: 120px; object-fit: cover;" 
                                     alt="<?php echo sanitize($course['title']); ?>">
                                <?php else: ?>
                                <div class="card-img-top bg-light d-flex align-items-center justify-content-center" style="height: 120px;">
                                    <i class="fas fa-graduation-cap text-muted fa-2x"></i>
                                </div>
                                <?php endif; ?>
                                
                                <div class="card-body p-3">
                                    <h6 class="card-title mb-2"><?php echo sanitize($course['title']); ?></h6>
                                    <div class="mb-2">
                                        <span class="badge badge-primary badge-sm"><?php echo sanitize($course['category_name']); ?></span>
                                        <span class="badge badge-difficulty-<?php echo $course['difficulty']; ?> badge-sm">
                                            <?php echo ucfirst($course['difficulty']); ?>
                                        </span>
                                    </div>
                                    <div class="progress mb-2" style="height: 6px;">
                                        <div class="progress-bar bg-success" style="width: <?php echo $course['progress']; ?>%"></div>
                                    </div>
                                    <small class="text-muted"><?php echo number_format($course['progress'], 1); ?>% complete</small>
                                </div>
                                <div class="card-footer bg-transparent border-0 p-3 pt-0">
                                    <a href="<?php echo SITE_URL; ?>?page=course-detail&slug=<?php echo $course['slug']; ?>" 
                                       class="btn btn-primary btn-sm w-100">
                                        Continue Learning
                                    </a>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Recent Downloads Section -->
            <?php if (!empty($user_downloads)): ?>
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="fas fa-download me-2 text-primary"></i>
                        Recent Downloads
                    </h5>
                    <a href="<?php echo SITE_URL; ?>?page=downloads" class="btn btn-sm btn-outline-primary">
                        View All Downloads
                    </a>
                </div>
                <div class="card-body">
                    <div class="list-group list-group-flush">
                        <?php foreach (array_slice($user_downloads, 0, 5) as $download): ?>
                        <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <div class="d-flex align-items-center">
                                <?php if ($download['featured_image']): ?>
                                <img src="<?php echo UPLOADS_URL . '/projects/' . $download['featured_image']; ?>" 
                                     class="rounded me-3" style="width: 50px; height: 50px; object-fit: cover;" 
                                     alt="<?php echo sanitize($download['title']); ?>">
                                <?php else: ?>
                                <div class="bg-light rounded me-3 d-flex align-items-center justify-content-center" 
                                     style="width: 50px; height: 50px;">
                                    <i class="fas fa-project-diagram text-muted"></i>
                                </div>
                                <?php endif; ?>
                                
                                <div>
                                    <h6 class="mb-1"><?php echo sanitize($download['title']); ?></h6>
                                    <small class="text-muted">
                                        Downloaded <?php echo timeAgo($download['download_date']); ?>
                                    </small>
                                </div>
                            </div>
                            <div>
                                <span class="badge badge-primary"><?php echo sanitize($download['category_name']); ?></span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Quick Actions -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-bolt me-2 text-primary"></i>
                        Quick Actions
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <a href="<?php echo SITE_URL; ?>?page=courses" class="btn btn-outline-primary w-100 py-3">
                                <i class="fas fa-graduation-cap fa-2x mb-2 d-block"></i>
                                Browse Courses
                            </a>
                        </div>
                        <div class="col-md-6 mb-3">
                            <a href="<?php echo SITE_URL; ?>?page=projects" class="btn btn-outline-success w-100 py-3">
                                <i class="fas fa-project-diagram fa-2x mb-2 d-block"></i>
                                Explore Projects
                            </a>
                        </div>
                        <div class="col-md-6 mb-3">
                            <a href="<?php echo SITE_URL; ?>?page=articles" class="btn btn-outline-info w-100 py-3">
                                <i class="fas fa-newspaper fa-2x mb-2 d-block"></i>
                                Read Articles
                            </a>
                        </div>
                        <div class="col-md-6 mb-3">
                            <a href="<?php echo SITE_URL; ?>?page=profile" class="btn btn-outline-warning w-100 py-3">
                                <i class="fas fa-user-cog fa-2x mb-2 d-block"></i>
                                Edit Profile
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="col-lg-4">
            <!-- Profile Card -->
            <div class="card mb-4">
                <div class="card-body text-center">
                    <?php if ($current_user['profile_picture']): ?>
                    <img src="<?php echo UPLOADS_URL . '/profiles/' . $current_user['profile_picture']; ?>" 
                         class="rounded-circle mb-3" style="width: 80px; height: 80px; object-fit: cover;" 
                         alt="Profile Picture">
                    <?php else: ?>
                    <div class="bg-gradient rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center text-white" 
                         style="width: 80px; height: 80px; font-size: 2rem;">
                        <?php echo strtoupper(substr($current_user['name'], 0, 1)); ?>
                    </div>
                    <?php endif; ?>
                    
                    <h5 class="mb-1"><?php echo sanitize($current_user['name']); ?></h5>
                    <p class="text-muted mb-3"><?php echo sanitize($current_user['email']); ?></p>
                    
                    <?php if ($current_user['email_verified']): ?>
                    <span class="badge bg-success mb-3">
                        <i class="fas fa-check-circle me-1"></i>
                        Verified Account
                    </span>
                    <?php else: ?>
                    <span class="badge bg-warning mb-3">
                        <i class="fas fa-exclamation-triangle me-1"></i>
                        Unverified Account
                    </span>
                    <?php endif; ?>
                    
                    <div class="d-grid">
                        <a href="<?php echo SITE_URL; ?>?page=profile" class="btn btn-primary">
                            <i class="fas fa-edit me-2"></i>
                            Edit Profile
                        </a>
                    </div>
                </div>
            </div>

            <!-- Recent Activity -->
            <?php if (!empty($recent_activity)): ?>
            <div class="card mb-4">
                <div class="card-header">
                    <h6 class="mb-0">
                        <i class="fas fa-clock me-2 text-primary"></i>
                        Recent Activity
                    </h6>
                </div>
                <div class="card-body">
                    <div class="timeline">
                        <?php foreach ($recent_activity as $activity): ?>
                        <div class="d-flex mb-3">
                            <div class="flex-shrink-0">
                                <?php if ($activity['type'] === 'enrollment'): ?>
                                <i class="fas fa-graduation-cap text-primary"></i>
                                <?php else: ?>
                                <i class="fas fa-download text-success"></i>
                                <?php endif; ?>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <p class="mb-1 small">
                                    <?php if ($activity['type'] === 'enrollment'): ?>
                                    Enrolled in <strong><?php echo sanitize($activity['title']); ?></strong>
                                    <?php else: ?>
                                    Downloaded <strong><?php echo sanitize($activity['title']); ?></strong>
                                    <?php endif; ?>
                                </p>
                                <small class="text-muted"><?php echo timeAgo($activity['date']); ?></small>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Learning Progress -->
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">
                        <i class="fas fa-chart-line me-2 text-primary"></i>
                        Learning Progress
                    </h6>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <small>Overall Progress</small>
                            <small><?php echo $stats['courses_enrolled'] > 0 ? round(($stats['courses_completed'] / $stats['courses_enrolled']) * 100) : 0; ?>%</small>
                        </div>
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar bg-primary" 
                                 style="width: <?php echo $stats['courses_enrolled'] > 0 ? round(($stats['courses_completed'] / $stats['courses_enrolled']) * 100) : 0; ?>%"></div>
                        </div>
                    </div>
                    
                    <div class="row text-center">
                        <div class="col-6">
                            <div class="border-end">
                                <h4 class="mb-0 text-primary"><?php echo $stats['courses_enrolled']; ?></h4>
                                <small class="text-muted">Enrolled</small>
                            </div>
                        </div>
                        <div class="col-6">
                            <h4 class="mb-0 text-success"><?php echo $stats['courses_completed']; ?></h4>
                            <small class="text-muted">Completed</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
