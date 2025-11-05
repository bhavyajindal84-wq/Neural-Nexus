<?php
/**
 * Neural Nexus - Articles Page
 */

$page_title = "AI & Robotics Articles";
$page_description = "Stay updated with the latest insights, tutorials, and trends in AI and Robotics. Read expert articles and research papers.";

// Get filters from URL
$category_filter = sanitize($_GET['category'] ?? '');
$search_query = sanitize($_GET['search'] ?? '');
$page_num = max(1, intval($_GET['page_num'] ?? 1));
$items_per_page = ITEMS_PER_PAGE;
$offset = ($page_num - 1) * $items_per_page;

try {
    $db = getDB();
    
    // Get categories for filter
    $categories = $db->query("
        SELECT c.*, COUNT(a.id) as article_count 
        FROM categories c 
        LEFT JOIN articles a ON c.id = a.category_id AND a.status = 'published'
        WHERE c.status = 'active'
        GROUP BY c.id 
        ORDER BY c.name
    ")->fetchAll();
    
    // Build WHERE clause for articles
    $where_conditions = ["a.status = 'published'"];
    $params = [];
    
    if ($category_filter) {
        $where_conditions[] = "a.category_id = ?";
        $params[] = $category_filter;
    }
    
    if ($search_query) {
        $where_conditions[] = "(a.title LIKE ? OR a.excerpt LIKE ? OR a.content LIKE ?)";
        $search_param = "%{$search_query}%";
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
    }
    
    $where_clause = implode(' AND ', $where_conditions);
    
    // Get total count for pagination
    $count_sql = "
        SELECT COUNT(*) 
        FROM articles a 
        LEFT JOIN categories c ON a.category_id = c.id 
        WHERE {$where_clause}
    ";
    $count_stmt = $db->prepare($count_sql);
    $count_stmt->execute($params);
    $total_articles = $count_stmt->fetchColumn();
    $total_pages = ceil($total_articles / $items_per_page);
    
    // Get articles
    $articles_sql = "
        SELECT a.*, c.name as category_name, c.color as category_color,
               u.name as author_name
        FROM articles a 
        LEFT JOIN categories c ON a.category_id = c.id 
        LEFT JOIN users u ON a.author_id = u.id
        WHERE {$where_clause}
        ORDER BY a.is_featured DESC, a.published_at DESC, a.created_at DESC
        LIMIT {$items_per_page} OFFSET {$offset}
    ";
    $articles_stmt = $db->prepare($articles_sql);
    $articles_stmt->execute($params);
    $articles = $articles_stmt->fetchAll();
    
    // Get featured articles for hero section
    $featured_articles = $db->query("
        SELECT a.*, c.name as category_name, c.color as category_color,
               u.name as author_name
        FROM articles a 
        LEFT JOIN categories c ON a.category_id = c.id 
        LEFT JOIN users u ON a.author_id = u.id
        WHERE a.is_featured = 1 AND a.status = 'published' 
        ORDER BY a.published_at DESC, a.created_at DESC 
        LIMIT 3
    ")->fetchAll();
    
} catch (Exception $e) {
    $categories = [];
    $articles = [];
    $featured_articles = [];
    $total_articles = 0;
    $total_pages = 0;
}
?>

<!-- Hero Section -->
<section class="bg-gradient text-white py-5">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <h1 class="display-5 fw-bold mb-3">
                    AI & Robotics Articles
                </h1>
                <p class="lead mb-4">
                    Discover the latest insights, tutorials, and research in AI and Robotics. 
                    Stay ahead with expert articles and in-depth analysis.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <span class="badge bg-light text-dark px-3 py-2">
                        <i class="fas fa-newspaper me-1"></i>
                        Expert Insights
                    </span>
                    <span class="badge bg-light text-dark px-3 py-2">
                        <i class="fas fa-lightbulb me-1"></i>
                        Tutorials
                    </span>
                    <span class="badge bg-light text-dark px-3 py-2">
                        <i class="fas fa-chart-line me-1"></i>
                        Industry Trends
                    </span>
                </div>
            </div>
            <div class="col-lg-6 text-center">
                <i class="fas fa-newspaper" style="font-size: 8rem; opacity: 0.8;"></i>
            </div>
        </div>
    </div>
</section>

<!-- Search and Filters -->
<section class="py-4 bg-light">
    <div class="container">
        <form method="GET" class="row g-3 align-items-end">
            <input type="hidden" name="page" value="articles">
            
            <!-- Search -->
            <div class="col-lg-5">
                <label for="search" class="form-label">Search Articles</label>
                <div class="input-group">
                    <input type="text" class="form-control" id="search" name="search" 
                           placeholder="Search articles..." value="<?php echo htmlspecialchars($search_query); ?>">
                    <button class="btn btn-primary" type="submit">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
            </div>
            
            <!-- Category Filter -->
            <div class="col-lg-4">
                <label for="category" class="form-label">Category</label>
                <select class="form-select" id="category" name="category">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $category): ?>
                    <option value="<?php echo $category['id']; ?>" 
                            <?php echo $category_filter == $category['id'] ? 'selected' : ''; ?>>
                        <?php echo sanitize($category['name']); ?> (<?php echo $category['article_count']; ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <!-- Clear Filters -->
            <div class="col-lg-3">
                <a href="<?php echo SITE_URL; ?>?page=articles" class="btn btn-outline-secondary w-100">
                    <i class="fas fa-times me-1"></i>
                    Clear Filters
                </a>
            </div>
        </form>
    </div>
</section>

<!-- Featured Articles (if no filters applied) -->
<?php if (empty($category_filter) && empty($search_query) && !empty($featured_articles)): ?>
<section class="py-5">
    <div class="container">
        <h2 class="section-title">Featured Articles</h2>
        <div class="row">
            <?php foreach ($featured_articles as $article): ?>
            <div class="col-lg-4 mb-4">
                <div class="card h-100 border-0 shadow-lg">
                    <div class="position-relative">
                        <?php if ($article['featured_image']): ?>
                        <img src="<?php echo UPLOADS_URL . '/articles/' . $article['featured_image']; ?>" 
                             class="card-img-top" style="height: 250px; object-fit: cover;" 
                             alt="<?php echo sanitize($article['title']); ?>">
                        <?php else: ?>
                        <div class="card-img-top bg-gradient d-flex align-items-center justify-content-center text-white" 
                             style="height: 250px;">
                            <i class="fas fa-newspaper fa-4x"></i>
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
                            <span class="badge badge-primary"><?php echo sanitize($article['category_name']); ?></span>
                        </div>
                        
                        <h5 class="card-title"><?php echo sanitize($article['title']); ?></h5>
                        <p class="card-text"><?php echo sanitize(substr($article['excerpt'], 0, 150)) . '...'; ?></p>
                        
                        <div class="d-flex justify-content-between align-items-center">
                            <small class="text-muted">
                                <i class="fas fa-user me-1"></i>
                                <?php echo sanitize($article['author_name']); ?>
                            </small>
                            <small class="text-muted">
                                <i class="fas fa-eye me-1"></i>
                                <?php echo number_format($article['views_count']); ?> views
                            </small>
                        </div>
                    </div>
                    
                    <div class="card-footer bg-transparent border-0">
                        <a href="<?php echo SITE_URL; ?>?page=article-detail&slug=<?php echo $article['slug']; ?>" 
                           class="btn btn-primary w-100">
                            <i class="fas fa-book-open me-2"></i>
                            Read Article
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Articles Grid -->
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
                        echo sanitize($selected_category['name']) . ' Articles';
                        ?>
                    <?php else: ?>
                        All Articles
                    <?php endif; ?>
                </h3>
                <p class="text-muted mb-0">
                    Showing <?php echo min($total_articles, $items_per_page); ?> of <?php echo number_format($total_articles); ?> articles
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
                    <li><a class="dropdown-item" href="#">Most Viewed</a></li>
                    <li><a class="dropdown-item" href="#">Alphabetical</a></li>
                </ul>
            </div>
        </div>

        <!-- Articles Grid -->
        <?php if (!empty($articles)): ?>
        <div class="row">
            <?php foreach ($articles as $article): ?>
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="card h-100 article-card">
                    <div class="position-relative">
                        <?php if ($article['featured_image']): ?>
                        <img src="<?php echo UPLOADS_URL . '/articles/' . $article['featured_image']; ?>" 
                             class="card-img-top" style="height: 200px; object-fit: cover;" 
                             alt="<?php echo sanitize($article['title']); ?>">
                        <?php else: ?>
                        <div class="card-img-top bg-gradient d-flex align-items-center justify-content-center text-white" 
                             style="height: 200px;">
                            <i class="fas fa-newspaper fa-3x"></i>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($article['is_featured']): ?>
                        <div class="position-absolute top-0 end-0 m-2">
                            <span class="badge bg-warning text-dark">
                                <i class="fas fa-star me-1"></i>
                                Featured
                            </span>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="card-body d-flex flex-column">
                        <div class="mb-2">
                            <span class="badge badge-primary"><?php echo sanitize($article['category_name']); ?></span>
                        </div>
                        
                        <h5 class="card-title"><?php echo sanitize($article['title']); ?></h5>
                        <p class="card-text flex-grow-1"><?php echo sanitize(substr($article['excerpt'], 0, 120)) . '...'; ?></p>
                        
                        <div class="article-meta mb-3">
                            <div class="row text-center">
                                <div class="col-6">
                                    <small class="text-muted d-block">
                                        <i class="fas fa-user"></i>
                                    </small>
                                    <small class="fw-bold"><?php echo sanitize($article['author_name']); ?></small>
                                </div>
                                <div class="col-6">
                                    <small class="text-muted d-block">
                                        <i class="fas fa-eye"></i>
                                    </small>
                                    <small class="fw-bold"><?php echo number_format($article['views_count']); ?></small>
                                </div>
                            </div>
                        </div>
                        
                        <small class="text-muted mb-2">
                            <i class="fas fa-calendar me-1"></i>
                            <?php echo $article['published_at'] ? date('M j, Y', strtotime($article['published_at'])) : date('M j, Y', strtotime($article['created_at'])); ?>
                        </small>
                    </div>
                    
                    <div class="card-footer bg-transparent border-0">
                        <div class="d-grid">
                            <a href="<?php echo SITE_URL; ?>?page=article-detail&slug=<?php echo $article['slug']; ?>" 
                               class="btn btn-primary">
                                <i class="fas fa-book-open me-2"></i>
                                Read Article
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <nav aria-label="Articles pagination" class="mt-5">
            <ul class="pagination justify-content-center">
                <!-- Previous -->
                <li class="page-item <?php echo $page_num <= 1 ? 'disabled' : ''; ?>">
                    <a class="page-link" href="<?php echo SITE_URL; ?>?page=articles&page_num=<?php echo $page_num - 1; ?>&category=<?php echo $category_filter; ?>&search=<?php echo urlencode($search_query); ?>">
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
                    <a class="page-link" href="<?php echo SITE_URL; ?>?page=articles&page_num=<?php echo $i; ?>&category=<?php echo $category_filter; ?>&search=<?php echo urlencode($search_query); ?>">
                        <?php echo $i; ?>
                    </a>
                </li>
                <?php endfor; ?>
                
                <!-- Next -->
                <li class="page-item <?php echo $page_num >= $total_pages ? 'disabled' : ''; ?>">
                    <a class="page-link" href="<?php echo SITE_URL; ?>?page=articles&page_num=<?php echo $page_num + 1; ?>&category=<?php echo $category_filter; ?>&search=<?php echo urlencode($search_query); ?>">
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
            <h4>No Articles Found</h4>
            <p class="text-muted mb-4">
                <?php if ($search_query): ?>
                    No articles match your search criteria. Try different keywords or filters.
                <?php else: ?>
                    No articles available in this category. Check back later for new content.
                <?php endif; ?>
            </p>
            <a href="<?php echo SITE_URL; ?>?page=articles" class="btn btn-primary">
                <i class="fas fa-refresh me-2"></i>
                View All Articles
            </a>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- Newsletter Subscription -->
<section class="bg-light py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8 text-center">
                <h3 class="mb-3">Stay Updated</h3>
                <p class="text-muted mb-4">
                    Subscribe to our newsletter and never miss the latest articles, tutorials, and insights in AI & Robotics.
                </p>
                <form class="row g-2 justify-content-center">
                    <div class="col-md-6">
                        <input type="email" class="form-control" placeholder="Enter your email address" required>
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-envelope me-2"></i>
                            Subscribe
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

<!-- Call to Action -->
<section class="bg-gradient text-white py-5">
    <div class="container text-center">
        <h3 class="mb-3">Ready to Dive Deeper?</h3>
        <p class="lead mb-4">
            Explore our comprehensive courses and hands-on projects to master AI and Robotics.
        </p>
        
        <a href="<?php echo SITE_URL; ?>?page=courses" class="btn btn-light btn-lg me-3">
            <i class="fas fa-graduation-cap me-2"></i>
            Browse Courses
        </a>
        
        <a href="<?php echo SITE_URL; ?>?page=projects" class="btn btn-outline-light btn-lg">
            <i class="fas fa-project-diagram me-2"></i>
            View Projects
        </a>
    </div>
</section>

<style>
.article-card {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.article-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(0,0,0,0.15);
}

.article-meta {
    background: rgba(0,0,0,0.02);
    border-radius: 8px;
    padding: 0.75rem;
}

.section-title {
    text-align: center;
    margin-bottom: 3rem;
    position: relative;
}

.section-title::after {
    content: '';
    position: absolute;
    bottom: -10px;
    left: 50%;
    transform: translateX(-50%);
    width: 60px;
    height: 3px;
    background: var(--gradient-primary);
    border-radius: 2px;
}
</style>
