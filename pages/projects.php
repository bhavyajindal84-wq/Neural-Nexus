<?php
/**
 * Neural Nexus - Projects Page
 */

$page_title = "AI & Robotics Projects";
$page_description = "Explore our comprehensive collection of AI and Robotics projects. Download code, datasets, and resources to accelerate your learning.";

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
        SELECT c.*, COUNT(p.id) as project_count 
        FROM categories c 
        LEFT JOIN projects p ON c.id = p.category_id AND p.status = 'published'
        WHERE c.status = 'active'
        GROUP BY c.id 
        ORDER BY c.name
    ")->fetchAll();
    
    // Build WHERE clause for projects
    $where_conditions = ["p.status = 'published'"];
    $params = [];
    
    if ($category_filter) {
        $where_conditions[] = "p.category_id = ?";
        $params[] = $category_filter;
    }
    
    if ($difficulty_filter) {
        $where_conditions[] = "p.difficulty = ?";
        $params[] = $difficulty_filter;
    }
    
    if ($search_query) {
        $where_conditions[] = "(p.title LIKE ? OR p.description LIKE ? OR p.content LIKE ?)";
        $search_param = "%{$search_query}%";
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
    }
    
    $where_clause = implode(' AND ', $where_conditions);
    
    // Get total count for pagination
    $count_sql = "
        SELECT COUNT(*) 
        FROM projects p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE {$where_clause}
    ";
    $count_stmt = $db->prepare($count_sql);
    $count_stmt->execute($params);
    $total_projects = $count_stmt->fetchColumn();
    $total_pages = ceil($total_projects / $items_per_page);
    
    // Get projects
    $projects_sql = "
        SELECT p.*, c.name as category_name, c.color as category_color,
               u.name as creator_name
        FROM projects p 
        LEFT JOIN categories c ON p.category_id = c.id 
        LEFT JOIN users u ON p.created_by = u.id
        WHERE {$where_clause}
        ORDER BY p.is_featured DESC, p.created_at DESC
        LIMIT {$items_per_page} OFFSET {$offset}
    ";
    $projects_stmt = $db->prepare($projects_sql);
    $projects_stmt->execute($params);
    $projects = $projects_stmt->fetchAll();
    
    // Get featured projects for hero section
    $featured_projects = $db->query("
        SELECT p.*, c.name as category_name, c.color as category_color
        FROM projects p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE p.is_featured = 1 AND p.status = 'published' 
        ORDER BY p.created_at DESC 
        LIMIT 3
    ")->fetchAll();
    
} catch (Exception $e) {
    $categories = [];
    $projects = [];
    $featured_projects = [];
    $total_projects = 0;
    $total_pages = 0;
}
?>

<!-- Hero Section -->
<section class="bg-gradient text-white py-5">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <h1 class="display-5 fw-bold mb-3">
                    AI & Robotics Projects
                </h1>
                <p class="lead mb-4">
                    Discover cutting-edge projects, download source code, and accelerate your learning 
                    with our comprehensive collection of AI and Robotics resources.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <span class="badge bg-light text-dark px-3 py-2">
                        <i class="fas fa-download me-1"></i>
                        Free Downloads
                    </span>
                    <span class="badge bg-light text-dark px-3 py-2">
                        <i class="fas fa-code me-1"></i>
                        Source Code
                    </span>
                    <span class="badge bg-light text-dark px-3 py-2">
                        <i class="fas fa-database me-1"></i>
                        Datasets
                    </span>
                </div>
            </div>
            <div class="col-lg-6 text-center">
                <i class="fas fa-project-diagram" style="font-size: 8rem; opacity: 0.8;"></i>
            </div>
        </div>
    </div>
</section>

<!-- Search and Filters -->
<section class="py-4 bg-light">
    <div class="container">
        <form method="GET" class="row g-3 align-items-end">
            <input type="hidden" name="page" value="projects">
            
            <!-- Search -->
            <div class="col-lg-4">
                <label for="search" class="form-label">Search Projects</label>
                <div class="input-group">
                    <input type="text" class="form-control" id="search" name="search" 
                           placeholder="Search projects..." value="<?php echo htmlspecialchars($search_query); ?>">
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
                        <?php echo sanitize($category['name']); ?> (<?php echo $category['project_count']; ?>)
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
                <a href="<?php echo SITE_URL; ?>?page=projects" class="btn btn-outline-secondary w-100">
                    <i class="fas fa-times me-1"></i>
                    Clear
                </a>
            </div>
        </form>
    </div>
</section>

<!-- Featured Projects (if no filters applied) -->
<?php if (empty($category_filter) && empty($difficulty_filter) && empty($search_query) && !empty($featured_projects)): ?>
<section class="py-5">
    <div class="container">
        <h2 class="section-title">Featured Projects</h2>
        <div class="row">
            <?php foreach ($featured_projects as $project): ?>
            <div class="col-lg-4 mb-4">
                <div class="card h-100 border-0 shadow-lg">
                    <div class="position-relative">
                        <?php if ($project['featured_image']): ?>
                        <img src="<?php echo UPLOADS_URL . '/projects/' . $project['featured_image']; ?>" 
                             class="card-img-top" style="height: 250px; object-fit: cover;" 
                             alt="<?php echo sanitize($project['title']); ?>">
                        <?php else: ?>
                        <div class="card-img-top bg-gradient d-flex align-items-center justify-content-center text-white" 
                             style="height: 250px;">
                            <i class="fas fa-project-diagram fa-4x"></i>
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
                            <span class="badge badge-primary me-2"><?php echo sanitize($project['category_name']); ?></span>
                            <span class="badge badge-difficulty-<?php echo $project['difficulty']; ?>">
                                <?php echo ucfirst($project['difficulty']); ?>
                            </span>
                        </div>
                        
                        <h5 class="card-title"><?php echo sanitize($project['title']); ?></h5>
                        <p class="card-text"><?php echo sanitize(substr($project['description'], 0, 150)) . '...'; ?></p>
                        
                        <div class="d-flex justify-content-between align-items-center">
                            <small class="text-muted">
                                <i class="fas fa-download me-1"></i>
                                <?php echo number_format($project['downloads_count']); ?> downloads
                            </small>
                            <small class="text-muted">
                                <i class="fas fa-eye me-1"></i>
                                <?php echo number_format($project['views_count']); ?> views
                            </small>
                        </div>
                    </div>
                    
                    <div class="card-footer bg-transparent border-0">
                        <a href="<?php echo SITE_URL; ?>?page=project-detail&slug=<?php echo $project['slug']; ?>" 
                           class="btn btn-primary w-100">
                            <i class="fas fa-eye me-2"></i>
                            View Project
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Projects Grid -->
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
                        echo sanitize($selected_category['name']) . ' Projects';
                        ?>
                    <?php else: ?>
                        All Projects
                    <?php endif; ?>
                </h3>
                <p class="text-muted mb-0">
                    Showing <?php echo min($total_projects, $items_per_page); ?> of <?php echo number_format($total_projects); ?> projects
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
                    <li><a class="dropdown-item" href="#">Most Downloaded</a></li>
                    <li><a class="dropdown-item" href="#">Alphabetical</a></li>
                </ul>
            </div>
        </div>

        <!-- Projects Grid -->
        <?php if (!empty($projects)): ?>
        <div class="row">
            <?php foreach ($projects as $project): ?>
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="card h-100 project-card">
                    <div class="position-relative">
                        <?php if ($project['featured_image']): ?>
                        <img src="<?php echo UPLOADS_URL . '/projects/' . $project['featured_image']; ?>" 
                             class="card-img-top" style="height: 200px; object-fit: cover;" 
                             alt="<?php echo sanitize($project['title']); ?>">
                        <?php else: ?>
                        <div class="card-img-top bg-gradient d-flex align-items-center justify-content-center text-white" 
                             style="height: 200px;">
                            <i class="fas fa-project-diagram fa-3x"></i>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($project['is_featured']): ?>
                        <div class="position-absolute top-0 end-0 m-2">
                            <span class="badge bg-warning text-dark">
                                <i class="fas fa-star me-1"></i>
                                Featured
                            </span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($project['is_premium']): ?>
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
                            <span class="badge badge-primary me-2"><?php echo sanitize($project['category_name']); ?></span>
                            <span class="badge badge-difficulty-<?php echo $project['difficulty']; ?>">
                                <?php echo ucfirst($project['difficulty']); ?>
                            </span>
                        </div>
                        
                        <h5 class="card-title"><?php echo sanitize($project['title']); ?></h5>
                        <p class="card-text flex-grow-1"><?php echo sanitize(substr($project['description'], 0, 120)) . '...'; ?></p>
                        
                        <div class="project-meta mb-3">
                            <div class="row text-center">
                                <div class="col-4">
                                    <small class="text-muted d-block">
                                        <i class="fas fa-download"></i>
                                    </small>
                                    <small class="fw-bold"><?php echo number_format($project['downloads_count']); ?></small>
                                </div>
                                <div class="col-4">
                                    <small class="text-muted d-block">
                                        <i class="fas fa-eye"></i>
                                    </small>
                                    <small class="fw-bold"><?php echo number_format($project['views_count']); ?></small>
                                </div>
                                <div class="col-4">
                                    <small class="text-muted d-block">
                                        <i class="fas fa-calendar"></i>
                                    </small>
                                    <small class="fw-bold"><?php echo date('M Y', strtotime($project['created_at'])); ?></small>
                                </div>
                            </div>
                        </div>
                        
                        <?php if ($project['creator_name']): ?>
                        <small class="text-muted mb-2">
                            <i class="fas fa-user me-1"></i>
                            By <?php echo sanitize($project['creator_name']); ?>
                        </small>
                        <?php endif; ?>
                    </div>
                    
                    <div class="card-footer bg-transparent border-0">
                        <div class="d-grid gap-2">
                            <a href="<?php echo SITE_URL; ?>?page=project-detail&slug=<?php echo $project['slug']; ?>" 
                               class="btn btn-primary">
                                <i class="fas fa-eye me-2"></i>
                                View Details
                            </a>
                            
                            <?php if ($project['is_premium'] && $project['price'] > 0): ?>
                            <div class="text-center">
                                <span class="h6 text-primary mb-0">
                                    <?php echo CURRENCY_SYMBOL . number_format($project['price'], 2); ?>
                                </span>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <nav aria-label="Projects pagination" class="mt-5">
            <ul class="pagination justify-content-center">
                <!-- Previous -->
                <li class="page-item <?php echo $page_num <= 1 ? 'disabled' : ''; ?>">
                    <a class="page-link" href="<?php echo SITE_URL; ?>?page=projects&page_num=<?php echo $page_num - 1; ?>&category=<?php echo $category_filter; ?>&difficulty=<?php echo $difficulty_filter; ?>&search=<?php echo urlencode($search_query); ?>">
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
                    <a class="page-link" href="<?php echo SITE_URL; ?>?page=projects&page_num=<?php echo $i; ?>&category=<?php echo $category_filter; ?>&difficulty=<?php echo $difficulty_filter; ?>&search=<?php echo urlencode($search_query); ?>">
                        <?php echo $i; ?>
                    </a>
                </li>
                <?php endfor; ?>
                
                <!-- Next -->
                <li class="page-item <?php echo $page_num >= $total_pages ? 'disabled' : ''; ?>">
                    <a class="page-link" href="<?php echo SITE_URL; ?>?page=projects&page_num=<?php echo $page_num + 1; ?>&category=<?php echo $category_filter; ?>&difficulty=<?php echo $difficulty_filter; ?>&search=<?php echo urlencode($search_query); ?>">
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
            <h4>No Projects Found</h4>
            <p class="text-muted mb-4">
                <?php if ($search_query): ?>
                    No projects match your search criteria. Try different keywords or filters.
                <?php else: ?>
                    No projects available in this category. Check back later for new content.
                <?php endif; ?>
            </p>
            <a href="<?php echo SITE_URL; ?>?page=projects" class="btn btn-primary">
                <i class="fas fa-refresh me-2"></i>
                View All Projects
            </a>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- Call to Action -->
<section class="bg-gradient text-white py-5">
    <div class="container text-center">
        <h3 class="mb-3">Ready to Start Building?</h3>
        <p class="lead mb-4">
            Join our community and get access to exclusive projects, premium resources, and expert guidance.
        </p>
        
        <?php if (!isLoggedIn()): ?>
        <a href="<?php echo SITE_URL; ?>?page=register" class="btn btn-light btn-lg me-3">
            <i class="fas fa-user-plus me-2"></i>
            Join Now - It's Free
        </a>
        <?php endif; ?>
        
        <a href="<?php echo SITE_URL; ?>?page=courses" class="btn btn-outline-light btn-lg">
            <i class="fas fa-graduation-cap me-2"></i>
            Explore Courses
        </a>
    </div>
</section>

<style>
.project-card {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.project-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(0,0,0,0.15);
}

.project-meta {
    background: rgba(0,0,0,0.02);
    border-radius: 8px;
    padding: 0.75rem;
}
</style>
