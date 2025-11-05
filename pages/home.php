<?php
/**
 * Neural Nexus - Home Page
 * AI & Robotics Innovation Hub
 */

$page_title = "Home";
$page_description = "Discover the future of AI and Robotics with Neural Nexus - Your gateway to innovation, learning, and cutting-edge technology.";

// Fetch featured content
try {
    $db = getDB();
    
    // Featured projects
    $featured_projects = $db->query("
        SELECT p.*, c.name as category_name, c.color as category_color 
        FROM projects p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE p.is_featured = 1 AND p.status = 'published' 
        ORDER BY p.created_at DESC 
        LIMIT 6
    ")->fetchAll();
    
    // Featured courses
    $featured_courses = $db->query("
        SELECT c.*, cat.name as category_name, cat.color as category_color,
               u.name as instructor_name
        FROM courses c 
        LEFT JOIN categories cat ON c.category_id = cat.id 
        LEFT JOIN users u ON c.instructor_id = u.id
        WHERE c.is_featured = 1 AND c.status = 'published' 
        ORDER BY c.created_at DESC 
        LIMIT 6
    ")->fetchAll();
    
    // Latest articles
    $latest_articles = $db->query("
        SELECT a.*, c.name as category_name, c.color as category_color,
               u.name as author_name
        FROM articles a 
        LEFT JOIN categories c ON a.category_id = c.id 
        LEFT JOIN users u ON a.author_id = u.id
        WHERE a.status = 'published' 
        ORDER BY a.created_at DESC 
        LIMIT 3
    ")->fetchAll();
    
    // Statistics
    $stats = [
        'projects' => $db->query("SELECT COUNT(*) FROM projects WHERE status = 'published'")->fetchColumn(),
        'courses' => $db->query("SELECT COUNT(*) FROM courses WHERE status = 'published'")->fetchColumn(),
        'users' => $db->query("SELECT COUNT(*) FROM users WHERE status = 'active'")->fetchColumn(),
        'downloads' => $db->query("SELECT SUM(downloads_count) FROM projects")->fetchColumn() ?: 0
    ];
    
} catch (Exception $e) {
    $featured_projects = [];
    $featured_courses = [];
    $latest_articles = [];
    $stats = ['projects' => 0, 'courses' => 0, 'users' => 0, 'downloads' => 0];
}
?>

<!-- Hero Section -->
<section class="hero-section">
    <div class="container">
        <div class="row align-items-center min-vh-100">
            <div class="col-lg-6">
                <div class="hero-content animate-on-scroll">
                    <h1 class="hero-title">
                        Discover the Future with
                        <span class="text-gradient">AI & Robotics</span>
                    </h1>
                    <p class="hero-subtitle">
                        Unlock the power of artificial intelligence and robotics through our comprehensive 
                        learning platform. Access cutting-edge projects, interactive courses, and innovative resources.
                    </p>
                    <div class="hero-buttons">
                        <a href="<?php echo SITE_URL; ?>?page=projects" class="btn btn-primary btn-lg me-3">
                            <i class="fas fa-rocket me-2"></i>
                            Explore Projects
                        </a>
                        <a href="<?php echo SITE_URL; ?>?page=courses" class="btn btn-outline-primary btn-lg">
                            <i class="fas fa-play me-2"></i>
                            Start Learning
                        </a>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="hero-image text-center animate-on-scroll">
                    <div class="position-relative">
                        <div class="hero-graphic">
                            <!-- Animated AI/Robotics graphic placeholder -->
                            <div class="d-flex justify-content-center align-items-center" style="height: 400px;">
                                <div class="text-center">
                                    <i class="fas fa-robot" style="font-size: 8rem; color: rgba(255,255,255,0.8);"></i>
                                    <div class="mt-3">
                                        <i class="fas fa-brain me-3" style="font-size: 2rem; color: var(--neural-blue);"></i>
                                        <i class="fas fa-microchip me-3" style="font-size: 2rem; color: var(--neural-purple);"></i>
                                        <i class="fas fa-cogs" style="font-size: 2rem; color: var(--neural-green);"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Stats Section -->
<section class="section bg-dark text-white">
    <div class="container">
        <div class="row text-center">
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="stat-item animate-on-scroll">
                    <div class="stat-icon mb-3">
                        <i class="fas fa-project-diagram text-primary" style="font-size: 3rem;"></i>
                    </div>
                    <h3 class="stat-number"><?php echo number_format($stats['projects']); ?>+</h3>
                    <p class="stat-label">AI Projects</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="stat-item animate-on-scroll">
                    <div class="stat-icon mb-3">
                        <i class="fas fa-graduation-cap text-primary" style="font-size: 3rem;"></i>
                    </div>
                    <h3 class="stat-number"><?php echo number_format($stats['courses']); ?>+</h3>
                    <p class="stat-label">Courses</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="stat-item animate-on-scroll">
                    <div class="stat-icon mb-3">
                        <i class="fas fa-users text-primary" style="font-size: 3rem;"></i>
                    </div>
                    <h3 class="stat-number"><?php echo number_format($stats['users']); ?>+</h3>
                    <p class="stat-label">Learners</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="stat-item animate-on-scroll">
                    <div class="stat-icon mb-3">
                        <i class="fas fa-download text-primary" style="font-size: 3rem;"></i>
                    </div>
                    <h3 class="stat-number"><?php echo number_format($stats['downloads']); ?>+</h3>
                    <p class="stat-label">Downloads</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Featured Projects Section -->
<?php if (!empty($featured_projects)): ?>
<section class="section">
    <div class="container">
        <h2 class="section-title animate-on-scroll">Featured Projects</h2>
        <p class="text-center text-muted mb-5 animate-on-scroll">
            Explore our handpicked selection of innovative AI and Robotics projects
        </p>
        
        <div class="row">
            <?php foreach ($featured_projects as $project): ?>
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="card h-100 animate-on-scroll">
                    <?php if ($project['featured_image']): ?>
                    <img src="<?php echo UPLOADS_URL . '/projects/' . $project['featured_image']; ?>" 
                         class="card-img-top" alt="<?php echo sanitize($project['title']); ?>">
                    <?php else: ?>
                    <div class="card-img-top bg-gradient d-flex align-items-center justify-content-center" style="height: 200px;">
                        <i class="fas fa-project-diagram text-white" style="font-size: 3rem;"></i>
                    </div>
                    <?php endif; ?>
                    
                    <div class="card-body d-flex flex-column">
                        <div class="mb-2">
                            <span class="badge badge-primary me-2"><?php echo sanitize($project['category_name']); ?></span>
                            <span class="badge badge-difficulty-<?php echo $project['difficulty']; ?>">
                                <?php echo ucfirst($project['difficulty']); ?>
                            </span>
                        </div>
                        
                        <h5 class="card-title"><?php echo sanitize($project['title']); ?></h5>
                        <p class="card-text flex-grow-1"><?php echo sanitize(substr($project['description'], 0, 120)) . '...'; ?></p>
                        
                        <div class="d-flex justify-content-between align-items-center mt-auto">
                            <small class="text-muted">
                                <i class="fas fa-download me-1"></i>
                                <?php echo number_format($project['downloads_count']); ?> downloads
                            </small>
                            <a href="<?php echo SITE_URL; ?>?page=project-detail&slug=<?php echo $project['slug']; ?>" 
                               class="btn btn-primary btn-sm">
                                View Project
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <div class="text-center mt-4">
            <a href="<?php echo SITE_URL; ?>?page=projects" class="btn btn-outline-primary btn-lg">
                <i class="fas fa-th-large me-2"></i>
                View All Projects
            </a>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Featured Courses Section -->
<?php if (!empty($featured_courses)): ?>
<section class="section section-alt">
    <div class="container">
        <h2 class="section-title animate-on-scroll">Featured Courses</h2>
        <p class="text-center text-muted mb-5 animate-on-scroll">
            Master AI and Robotics with our expert-designed courses
        </p>
        
        <div class="row">
            <?php foreach ($featured_courses as $course): ?>
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="card h-100 animate-on-scroll">
                    <?php if ($course['featured_image']): ?>
                    <img src="<?php echo UPLOADS_URL . '/courses/' . $course['featured_image']; ?>" 
                         class="card-img-top" alt="<?php echo sanitize($course['title']); ?>">
                    <?php else: ?>
                    <div class="card-img-top bg-gradient d-flex align-items-center justify-content-center" style="height: 200px;">
                        <i class="fas fa-graduation-cap text-white" style="font-size: 3rem;"></i>
                    </div>
                    <?php endif; ?>
                    
                    <div class="card-body d-flex flex-column">
                        <div class="mb-2">
                            <span class="badge badge-primary me-2"><?php echo sanitize($course['category_name']); ?></span>
                            <span class="badge badge-difficulty-<?php echo $course['difficulty']; ?>">
                                <?php echo ucfirst($course['difficulty']); ?>
                            </span>
                        </div>
                        
                        <h5 class="card-title"><?php echo sanitize($course['title']); ?></h5>
                        <p class="card-text flex-grow-1"><?php echo sanitize(substr($course['description'], 0, 120)) . '...'; ?></p>
                        
                        <div class="course-meta mb-3">
                            <small class="text-muted d-block">
                                <i class="fas fa-user me-1"></i>
                                <?php echo sanitize($course['instructor_name']); ?>
                            </small>
                            <small class="text-muted d-block">
                                <i class="fas fa-clock me-1"></i>
                                <?php echo $course['duration_hours']; ?> hours
                            </small>
                            <?php if ($course['rating'] > 0): ?>
                            <small class="text-muted d-block">
                                <i class="fas fa-star text-warning me-1"></i>
                                <?php echo number_format($course['rating'], 1); ?> rating
                            </small>
                            <?php endif; ?>
                        </div>
                        
                        <div class="d-flex justify-content-between align-items-center mt-auto">
                            <?php if ($course['is_premium'] && $course['price'] > 0): ?>
                            <span class="h6 mb-0 text-primary">
                                <?php echo CURRENCY_SYMBOL . number_format($course['price'], 2); ?>
                            </span>
                            <?php else: ?>
                            <span class="badge bg-success">Free</span>
                            <?php endif; ?>
                            
                            <a href="<?php echo SITE_URL; ?>?page=course-detail&slug=<?php echo $course['slug']; ?>" 
                               class="btn btn-primary btn-sm">
                                Start Learning
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <div class="text-center mt-4">
            <a href="<?php echo SITE_URL; ?>?page=courses" class="btn btn-outline-primary btn-lg">
                <i class="fas fa-book-open me-2"></i>
                View All Courses
            </a>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Features Section -->
<section class="section">
    <div class="container">
        <h2 class="section-title animate-on-scroll">Why Choose Neural Nexus?</h2>
        
        <div class="row">
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="feature-card text-center animate-on-scroll">
                    <div class="feature-icon">
                        <i class="fas fa-brain"></i>
                    </div>
                    <h4>AI-Powered Learning</h4>
                    <p class="text-muted">
                        Experience personalized learning paths powered by artificial intelligence 
                        that adapts to your progress and learning style.
                    </p>
                </div>
            </div>
            
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="feature-card text-center animate-on-scroll">
                    <div class="feature-icon">
                        <i class="fas fa-hands-helping"></i>
                    </div>
                    <h4>Hands-On Projects</h4>
                    <p class="text-muted">
                        Build real-world applications with our comprehensive project library 
                        featuring code samples, datasets, and step-by-step guides.
                    </p>
                </div>
            </div>
            
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="feature-card text-center animate-on-scroll">
                    <div class="feature-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <h4>Expert Community</h4>
                    <p class="text-muted">
                        Connect with industry experts, researchers, and fellow learners 
                        in our vibrant community of AI and Robotics enthusiasts.
                    </p>
                </div>
            </div>
            
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="feature-card text-center animate-on-scroll">
                    <div class="feature-icon">
                        <i class="fas fa-certificate"></i>
                    </div>
                    <h4>Industry Certificates</h4>
                    <p class="text-muted">
                        Earn recognized certificates upon course completion to showcase 
                        your skills to employers and advance your career.
                    </p>
                </div>
            </div>
            
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="feature-card text-center animate-on-scroll">
                    <div class="feature-icon">
                        <i class="fas fa-mobile-alt"></i>
                    </div>
                    <h4>Mobile Responsive</h4>
                    <p class="text-muted">
                        Learn anywhere, anytime with our fully responsive platform 
                        optimized for desktop, tablet, and mobile devices.
                    </p>
                </div>
            </div>
            
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="feature-card text-center animate-on-scroll">
                    <div class="feature-icon">
                        <i class="fas fa-sync-alt"></i>
                    </div>
                    <h4>Regular Updates</h4>
                    <p class="text-muted">
                        Stay current with the latest developments in AI and Robotics 
                        through our regularly updated content and resources.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Latest Articles Section -->
<?php if (!empty($latest_articles)): ?>
<section class="section section-alt">
    <div class="container">
        <h2 class="section-title animate-on-scroll">Latest Articles</h2>
        <p class="text-center text-muted mb-5 animate-on-scroll">
            Stay updated with the latest trends and insights in AI and Robotics
        </p>
        
        <div class="row">
            <?php foreach ($latest_articles as $article): ?>
            <div class="col-lg-4 mb-4">
                <div class="card h-100 animate-on-scroll">
                    <?php if ($article['featured_image']): ?>
                    <img src="<?php echo UPLOADS_URL . '/articles/' . $article['featured_image']; ?>" 
                         class="card-img-top" alt="<?php echo sanitize($article['title']); ?>">
                    <?php else: ?>
                    <div class="card-img-top bg-gradient d-flex align-items-center justify-content-center" style="height: 200px;">
                        <i class="fas fa-newspaper text-white" style="font-size: 3rem;"></i>
                    </div>
                    <?php endif; ?>
                    
                    <div class="card-body d-flex flex-column">
                        <div class="mb-2">
                            <span class="badge badge-primary"><?php echo sanitize($article['category_name']); ?></span>
                        </div>
                        
                        <h5 class="card-title"><?php echo sanitize($article['title']); ?></h5>
                        <p class="card-text flex-grow-1"><?php echo sanitize($article['excerpt']); ?></p>
                        
                        <div class="d-flex justify-content-between align-items-center mt-auto">
                            <small class="text-muted">
                                By <?php echo sanitize($article['author_name']); ?>
                            </small>
                            <small class="text-muted">
                                <?php echo timeAgo($article['created_at']); ?>
                            </small>
                        </div>
                        
                        <a href="<?php echo SITE_URL; ?>?page=article-detail&slug=<?php echo $article['slug']; ?>" 
                           class="btn btn-outline-primary btn-sm mt-3">
                            Read More
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <div class="text-center mt-4">
            <a href="<?php echo SITE_URL; ?>?page=articles" class="btn btn-outline-primary btn-lg">
                <i class="fas fa-newspaper me-2"></i>
                View All Articles
            </a>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- CTA Section -->
<section class="section bg-gradient text-white">
    <div class="container text-center">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <h2 class="mb-4 animate-on-scroll">Ready to Start Your AI Journey?</h2>
                <p class="lead mb-4 animate-on-scroll">
                    Join thousands of learners who are already exploring the fascinating world 
                    of Artificial Intelligence and Robotics with Neural Nexus.
                </p>
                
                <?php if (!isLoggedIn()): ?>
                <div class="animate-on-scroll">
                    <a href="<?php echo SITE_URL; ?>?page=register" class="btn btn-light btn-lg me-3">
                        <i class="fas fa-user-plus me-2"></i>
                        Get Started Free
                    </a>
                    <a href="<?php echo SITE_URL; ?>?page=courses" class="btn btn-outline-light btn-lg">
                        <i class="fas fa-play me-2"></i>
                        Browse Courses
                    </a>
                </div>
                <?php else: ?>
                <div class="animate-on-scroll">
                    <a href="<?php echo SITE_URL; ?>?page=dashboard" class="btn btn-light btn-lg me-3">
                        <i class="fas fa-tachometer-alt me-2"></i>
                        Go to Dashboard
                    </a>
                    <a href="<?php echo SITE_URL; ?>?page=projects" class="btn btn-outline-light btn-lg">
                        <i class="fas fa-rocket me-2"></i>
                        Explore Projects
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
