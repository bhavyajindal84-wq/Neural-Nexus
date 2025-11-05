<?php
/**
 * Neural Nexus - Courses Page
 */

$page_title = "AI & Robotics Courses";
$page_description = "Learn AI and Robotics with our comprehensive courses. From beginner to advanced levels, master the skills of the future.";

// Get filters from URL
$category_filter = sanitize($_GET['category'] ?? '');
$difficulty_filter = sanitize($_GET['difficulty'] ?? '');
$search_query = sanitize($_GET['search'] ?? '');
$page_num = max(1, intval($_GET['page_num'] ?? 1));
$items_per_page = ITEMS_PER_PAGE;
$offset = ($page_num - 1) * $items_per_page;

try {
    $db = getDB();
    
    // Get categories for filter
    $categories = $db->query("
        SELECT c.*, COUNT(co.id) as course_count 
        FROM categories c 
        LEFT JOIN courses co ON c.id = co.category_id AND co.status = 'published'
        WHERE c.status = 'active'
        GROUP BY c.id 
        ORDER BY c.name
    ")->fetchAll();
    
    // Build WHERE clause for courses
    $where_conditions = ["c.status = 'published'"];
    $params = [];
    
    if ($category_filter) {
        $where_conditions[] = "c.category_id = ?";
        $params[] = $category_filter;
    }
    
    if ($difficulty_filter) {
        $where_conditions[] = "c.difficulty = ?";
        $params[] = $difficulty_filter;
    }
    
    if ($search_query) {
        $where_conditions[] = "(c.title LIKE ? OR c.description LIKE ? OR c.content LIKE ?)";
        $search_param = "%{$search_query}%";
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
    }
    
    $where_clause = implode(' AND ', $where_conditions);
    
    // Get total count for pagination
    $count_sql = "
        SELECT COUNT(*) 
        FROM courses c 
        LEFT JOIN categories cat ON c.category_id = cat.id 
        WHERE {$where_clause}
    ";
    $count_stmt = $db->prepare($count_sql);
    $count_stmt->execute($params);
    $total_courses = $count_stmt->fetchColumn();
    $total_pages = ceil($total_courses / $items_per_page);
    
    // Get courses
    $courses_sql = "
        SELECT c.*, cat.name as category_name, cat.color as category_color,
               u.name as instructor_name
        FROM courses c 
        LEFT JOIN categories cat ON c.category_id = cat.id 
        LEFT JOIN users u ON c.instructor_id = u.id
        WHERE {$where_clause}
        ORDER BY c.is_featured DESC, c.created_at DESC
        LIMIT {$items_per_page} OFFSET {$offset}
    ";
    $courses_stmt = $db->prepare($courses_sql);
    $courses_stmt->execute($params);
    $courses = $courses_stmt->fetchAll();
    
    // Get featured courses for hero section
    $featured_courses = $db->query("
        SELECT c.*, cat.name as category_name, cat.color as category_color,
               u.name as instructor_name
        FROM courses c 
        LEFT JOIN categories cat ON c.category_id = cat.id 
        LEFT JOIN users u ON c.instructor_id = u.id
        WHERE c.is_featured = 1 AND c.status = 'published' 
        ORDER BY c.created_at DESC 
        LIMIT 3
    ")->fetchAll();
    
} catch (Exception $e) {
    $categories = [];
    $courses = [];
    $featured_courses = [];
    $total_courses = 0;
    $total_pages = 0;
}
?>

<!-- Hero Section -->
<section class="bg-gradient text-white py-5">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <h1 class="display-5 fw-bold mb-3">
                    Master AI & Robotics
                </h1>
                <p class="lead mb-4">
                    Transform your career with our comprehensive courses designed by industry experts. 
                    Learn at your own pace and earn recognized certifications.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <span class="badge bg-light text-dark px-3 py-2">
                        <i class="fas fa-graduation-cap me-1"></i>
                        Expert Instructors
                    </span>
                    <span class="badge bg-light text-dark px-3 py-2">
                        <i class="fas fa-certificate me-1"></i>
                        Certificates
                    </span>
                    <span class="badge bg-light text-dark px-3 py-2">
                        <i class="fas fa-laptop-code me-1"></i>
                        Hands-on Projects
                    </span>
                </div>
            </div>
            <div class="col-lg-6 text-center">
                <i class="fas fa-graduation-cap" style="font-size: 8rem; opacity: 0.8;"></i>
            </div>
        </div>
    </div>
</section>

<!-- Search and Filters -->
<section class="py-4 bg-light">
    <div class="container">
        <form method="GET" class="row g-3 align-items-end">
            <input type="hidden" name="page" value="courses">
            
            <!-- Search -->
            <div class="col-lg-4">
                <label for="search" class="form-label">Search Courses</label>
                <div class="input-group">
                    <input type="text" class="form-control" id="search" name="search" 
                           placeholder="Search courses..." value="<?php echo htmlspecialchars($search_query); ?>">
                    <button class="btn btn-primary" type="submit">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
            </div>
            
            <!-- Category Filter -->
            <div class="col-lg-3">
                <label for="category" class="form-label">Category</label>
                <select class="form-select" id="category" name="category">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $category): ?>
                    <option value="<?php echo $category['id']; ?>" 
                            <?php echo $category_filter == $category['id'] ? 'selected' : ''; ?>>
                        <?php echo sanitize($category['name']); ?> (<?php echo $category['course_count']; ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <!-- Difficulty Filter -->
            <div class="col-lg-3">
                <label for="difficulty" class="form-label">Difficulty</label>
                <select class="form-select" id="difficulty" name="difficulty">
                    <option value="">All Levels</option>
                    <option value="beginner" <?php echo $difficulty_filter === 'beginner' ? 'selected' : ''; ?>>
                        Beginner
                    </option>
                    <option value="intermediate" <?php echo $difficulty_filter === 'intermediate' ? 'selected' : ''; ?>>
                        Intermediate
                    </option>
                    <option value="advanced" <?php echo $difficulty_filter === 'advanced' ? 'selected' : ''; ?>>
                        Advanced
                    </option>
                </select>
            </div>
            
            <!-- Clear Filters -->
            <div class="col-lg-2">
                <a href="<?php echo SITE_URL; ?>?page=courses" class="btn btn-outline-secondary w-100">
                    <i class="fas fa-times me-1"></i>
                    Clear
                </a>
            </div>
        </form>
    </div>
</section>

<!-- Featured Courses (if no filters applied) -->
<?php if (empty($category_filter) && empty($difficulty_filter) && empty($search_query) && !empty($featured_courses)): ?>
<section class="py-5">
    <div class="container">
        <h2 class="section-title">Featured Courses</h2>
        <div class="row">
            <?php foreach ($featured_courses as $course): ?>
            <div class="col-lg-4 mb-4">
                <div class="card h-100 border-0 shadow-lg">
                    <div class="position-relative">
                        <?php if ($course['featured_image']): ?>
                        <img src="<?php echo UPLOADS_URL . '/courses/' . $course['featured_image']; ?>" 
                             class="card-img-top" style="height: 250px; object-fit: cover;" 
                             alt="<?php echo sanitize($course['title']); ?>">
                        <?php else: ?>
                        <div class="card-img-top bg-gradient d-flex align-items-center justify-content-center text-white" 
                             style="height: 250px;">
                            <i class="fas fa-graduation-cap fa-4x"></i>
                        </div>
                        <?php endif; ?>
                        
                        <div class="position-absolute top-0 end-0 m-3">
                            <span class="badge bg-warning text-dark">
                                <i class="fas fa-star me-1"></i>
                                Featured
                            </span>
                        </div>
                    </div>
                    
                    <div class="card-body">
                        <div class="mb-2">
                            <span class="badge badge-primary me-2"><?php echo sanitize($course['category_name']); ?></span>
                            <span class="badge badge-difficulty-<?php echo $course['difficulty']; ?>">
                                <?php echo ucfirst($course['difficulty']); ?>
                            </span>
                        </div>
                        
                        <h5 class="card-title"><?php echo sanitize($course['title']); ?></h5>
                        <p class="card-text"><?php echo sanitize(substr($course['description'], 0, 150)) . '...'; ?></p>
                        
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
                        
                        <div class="d-flex justify-content-between align-items-center">
                            <?php if ($course['is_premium'] && $course['price'] > 0): ?>
                            <span class="h6 mb-0 text-primary">
                                <?php echo CURRENCY_SYMBOL . number_format($course['price'], 2); ?>
                            </span>
                            <?php else: ?>
                            <span class="badge bg-success">Free</span>
                            <?php endif; ?>
                            
                            <small class="text-muted">
                                <i class="fas fa-users me-1"></i>
                                <?php echo number_format($course['enrollments_count']); ?> enrolled
                            </small>
                        </div>
                    </div>
                    
                    <div class="card-footer bg-transparent border-0">
                        <a href="<?php echo SITE_URL; ?>?page=course-detail&slug=<?php echo $course['slug']; ?>" 
                           class="btn btn-primary w-100">
                            <i class="fas fa-play me-2"></i>
                            Start Learning
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Courses Grid -->
<section class="py-5">
    <div class="container">
        <!-- Results Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="mb-1">
                    <?php if ($search_query): ?>
                        Search Results for "<?php echo htmlspecialchars($search_query); ?>"
                    <?php elseif ($category_filter): ?>
                        <?php 
                        $selected_category = array_filter($categories, function($cat) use ($category_filter) {
                            return $cat['id'] == $category_filter;
                        });
                        $selected_category = reset($selected_category);
                        echo sanitize($selected_category['name']) . ' Courses';
                        ?>
                    <?php else: ?>
                        All Courses
                    <?php endif; ?>
                </h3>
                <p class="text-muted mb-0">
                    Showing <?php echo min($total_courses, $items_per_page); ?> of <?php echo number_format($total_courses); ?> courses
                </p>
            </div>
            
            <div class="dropdown">
                <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-mdb-toggle="dropdown">
                    <i class="fas fa-sort me-2"></i>
                    Sort By
                </button>
                <ul class="dropdown-menu">
                    <li><a class="dropdown-item" href="#">Most Recent</a></li>
                    <li><a class="dropdown-item" href="#">Most Popular</a></li>
                    <li><a class="dropdown-item" href="#">Highest Rated</a></li>
                    <li><a class="dropdown-item" href="#">Price: Low to High</a></li>
                    <li><a class="dropdown-item" href="#">Price: High to Low</a></li>
                </ul>
            </div>
        </div>

        <!-- Courses Grid -->
        <?php if (!empty($courses)): ?>
        <div class="row">
            <?php foreach ($courses as $course): ?>
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="card h-100 course-card">
                    <div class="position-relative">
                        <?php if ($course['featured_image']): ?>
                        <img src="<?php echo UPLOADS_URL . '/courses/' . $course['featured_image']; ?>" 
                             class="card-img-top" style="height: 200px; object-fit: cover;" 
                             alt="<?php echo sanitize($course['title']); ?>">
                        <?php else: ?>
                        <div class="card-img-top bg-gradient d-flex align-items-center justify-content-center text-white" 
                             style="height: 200px;">
                            <i class="fas fa-graduation-cap fa-3x"></i>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($course['is_featured']): ?>
                        <div class="position-absolute top-0 end-0 m-2">
                            <span class="badge bg-warning text-dark">
                                <i class="fas fa-star me-1"></i>
                                Featured
                            </span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($course['is_premium']): ?>
                        <div class="position-absolute top-0 start-0 m-2">
                            <span class="badge bg-success">
                                <i class="fas fa-crown me-1"></i>
                                Premium
                            </span>
                        </div>
                        <?php endif; ?>
                    </div>
                    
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
                            <div class="row text-center">
                                <div class="col-4">
                                    <small class="text-muted d-block">
                                        <i class="fas fa-users"></i>
                                    </small>
                                    <small class="fw-bold"><?php echo number_format($course['enrollments_count']); ?></small>
                                </div>
                                <div class="col-4">
                                    <small class="text-muted d-block">
                                        <i class="fas fa-clock"></i>
                                    </small>
                                    <small class="fw-bold"><?php echo $course['duration_hours']; ?>h</small>
                                </div>
                                <div class="col-4">
                                    <small class="text-muted d-block">
                                        <i class="fas fa-star"></i>
                                    </small>
                                    <small class="fw-bold"><?php echo $course['rating'] > 0 ? number_format($course['rating'], 1) : 'New'; ?></small>
                                </div>
                            </div>
                        </div>
                        
                        <?php if ($course['instructor_name']): ?>
                        <small class="text-muted mb-2">
                            <i class="fas fa-chalkboard-teacher me-1"></i>
                            By <?php echo sanitize($course['instructor_name']); ?>
                        </small>
                        <?php endif; ?>
                        
                        <div class="d-flex justify-content-between align-items-center mt-auto">
                            <?php if ($course['is_premium'] && $course['price'] > 0): ?>
                            <span class="h6 mb-0 text-primary">
                                <?php echo CURRENCY_SYMBOL . number_format($course['price'], 2); ?>
                            </span>
                            <?php else: ?>
                            <span class="badge bg-success">Free</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="card-footer bg-transparent border-0">
                        <a href="<?php echo SITE_URL; ?>?page=course-detail&slug=<?php echo $course['slug']; ?>" 
                           class="btn btn-primary w-100">
                            <i class="fas fa-play me-2"></i>
                            Start Learning
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <nav aria-label="Courses pagination" class="mt-5">
            <ul class="pagination justify-content-center">
                <!-- Previous -->
                <li class="page-item <?php echo $page_num <= 1 ? 'disabled' : ''; ?>">
                    <a class="page-link" href="<?php echo SITE_URL; ?>?page=courses&page_num=<?php echo $page_num - 1; ?>&category=<?php echo $category_filter; ?>&difficulty=<?php echo $difficulty_filter; ?>&search=<?php echo urlencode($search_query); ?>">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                </li>
                
                <!-- Page Numbers -->
                <?php
                $start_page = max(1, $page_num - 2);
                $end_page = min($total_pages, $page_num + 2);
                
                for ($i = $start_page; $i <= $end_page; $i++):
                ?>
                <li class="page-item <?php echo $i === $page_num ? 'active' : ''; ?>">
                    <a class="page-link" href="<?php echo SITE_URL; ?>?page=courses&page_num=<?php echo $i; ?>&category=<?php echo $category_filter; ?>&difficulty=<?php echo $difficulty_filter; ?>&search=<?php echo urlencode($search_query); ?>">
                        <?php echo $i; ?>
                    </a>
                </li>
                <?php endfor; ?>
                
                <!-- Next -->
                <li class="page-item <?php echo $page_num >= $total_pages ? 'disabled' : ''; ?>">
                    <a class="page-link" href="<?php echo SITE_URL; ?>?page=courses&page_num=<?php echo $page_num + 1; ?>&category=<?php echo $category_filter; ?>&difficulty=<?php echo $difficulty_filter; ?>&search=<?php echo urlencode($search_query); ?>">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                </li>
            </ul>
        </nav>
        <?php endif; ?>
        
        <?php else: ?>
        <!-- No Results -->
        <div class="text-center py-5">
            <i class="fas fa-search fa-4x text-muted mb-3"></i>
            <h4>No Courses Found</h4>
            <p class="text-muted mb-4">
                <?php if ($search_query): ?>
                    No courses match your search criteria. Try different keywords or filters.
                <?php else: ?>
                    No courses available in this category. Check back later for new content.
                <?php endif; ?>
            </p>
            <a href="<?php echo SITE_URL; ?>?page=courses" class="btn btn-primary">
                <i class="fas fa-refresh me-2"></i>
                View All Courses
            </a>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- Call to Action -->
<section class="bg-gradient text-white py-5">
    <div class="container text-center">
        <h3 class="mb-3">Ready to Transform Your Career?</h3>
        <p class="lead mb-4">
            Join thousands of learners who are already mastering AI and Robotics with our expert-designed courses.
        </p>
        
        <?php if (!isLoggedIn()): ?>
        <a href="<?php echo SITE_URL; ?>?page=register" class="btn btn-light btn-lg me-3">
            <i class="fas fa-user-plus me-2"></i>
            Start Learning Today
        </a>
        <?php endif; ?>
        
        <a href="<?php echo SITE_URL; ?>?page=projects" class="btn btn-outline-light btn-lg">
            <i class="fas fa-project-diagram me-2"></i>
            Explore Projects
        </a>
    </div>
</section>

<style>
.course-card {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.course-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(0,0,0,0.15);
}

.course-meta {
    background: rgba(0,0,0,0.02);
    border-radius: 8px;
    padding: 0.75rem;
}
</style>
