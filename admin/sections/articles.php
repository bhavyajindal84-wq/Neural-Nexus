<?php
/**
 * Admin Articles Management Section
 */

// Get articles with pagination
$page_num = max(1, intval($_GET['page_num'] ?? 1));
$items_per_page = ADMIN_ITEMS_PER_PAGE;
$offset = ($page_num - 1) * $items_per_page;

$search = sanitize($_GET['search'] ?? '');
$category_filter = sanitize($_GET['category'] ?? '');
$status_filter = sanitize($_GET['status'] ?? '');
$author_filter = sanitize($_GET['author'] ?? '');

try {
    $db = getDB();
    
    // Get categories for filter
    $categories = $db->query("
        SELECT id, name FROM categories 
        WHERE status = 'active' 
        ORDER BY name
    ")->fetchAll();
    
    // Get authors for filter
    $authors = $db->query("
        SELECT DISTINCT u.id, u.name 
        FROM users u 
        INNER JOIN articles a ON u.id = a.author_id 
        ORDER BY u.name
    ")->fetchAll();
    
    // Build WHERE clause
    $where_conditions = ["1=1"];
    $params = [];
    
    if ($search) {
        $where_conditions[] = "(a.title LIKE ? OR a.excerpt LIKE ? OR a.content LIKE ?)";
        $search_param = "%{$search}%";
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
    }
    
    if ($category_filter) {
        $where_conditions[] = "a.category_id = ?";
        $params[] = $category_filter;
    }
    
    if ($status_filter) {
        $where_conditions[] = "a.status = ?";
        $params[] = $status_filter;
    }
    
    if ($author_filter) {
        $where_conditions[] = "a.author_id = ?";
        $params[] = $author_filter;
    }
    
    $where_clause = implode(' AND ', $where_conditions);
    
    // Get total count
    $count_sql = "
        SELECT COUNT(*) 
        FROM articles a 
        LEFT JOIN categories c ON a.category_id = c.id 
        LEFT JOIN users u ON a.author_id = u.id 
        WHERE {$where_clause}
    ";
    $count_stmt = $db->prepare($count_sql);
    $count_stmt->execute($params);
    $total_articles = $count_stmt->fetchColumn();
    $total_pages = ceil($total_articles / $items_per_page);
    
    // Get articles
    $articles_sql = "
        SELECT a.*, c.name as category_name, c.color as category_color,
               u.name as author_name, u.email as author_email
        FROM articles a 
        LEFT JOIN categories c ON a.category_id = c.id 
        LEFT JOIN users u ON a.author_id = u.id
        WHERE {$where_clause}
        ORDER BY a.created_at DESC
        LIMIT {$items_per_page} OFFSET {$offset}
    ";
    $articles_stmt = $db->prepare($articles_sql);
    $articles_stmt->execute($params);
    $articles = $articles_stmt->fetchAll();
    
} catch (Exception $e) {
    $articles = [];
    $categories = [];
    $authors = [];
    $total_articles = 0;
    $total_pages = 0;
}
?>

<!-- Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h3 mb-1">Articles Management</h2>
        <p class="text-muted mb-0">Manage AI & Robotics articles and blog posts</p>
    </div>
    <div class="d-flex gap-2">
        <button class="btn btn-outline-primary" onclick="toggleQuickAdd()">
            <i class="fas fa-edit me-2"></i>
            Quick Add
        </button>
        <button class="btn btn-primary" data-mdb-toggle="modal" data-mdb-target="#addArticleModal">
            <i class="fas fa-plus me-2"></i>
            Add Article
        </button>
    </div>
</div>

<!-- Quick Add Form (Initially Hidden) -->
<div class="card mb-4" id="quickAddForm" style="display: none;">
    <div class="card-header">
        <h6 class="mb-0">
            <i class="fas fa-edit me-2"></i>
            Quick Add Article
        </h6>
    </div>
    <div class="card-body">
        <form id="quickArticleForm">
            <div class="row g-3">
                <div class="col-md-8">
                    <label for="quickTitle" class="form-label">Title *</label>
                    <input type="text" class="form-control" id="quickTitle" name="title" required 
                           placeholder="Enter article title...">
                </div>
                <div class="col-md-4">
                    <label for="quickCategory" class="form-label">Category</label>
                    <select class="form-select" id="quickCategory" name="category_id">
                        <option value="">Select Category</option>
                        <?php foreach ($categories as $category): ?>
                        <option value="<?php echo $category['id']; ?>"><?php echo sanitize($category['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label for="quickExcerpt" class="form-label">Excerpt</label>
                    <textarea class="form-control" id="quickExcerpt" name="excerpt" rows="2" 
                              placeholder="Brief description..."></textarea>
                </div>
                <div class="col-12">
                    <label for="quickContent" class="form-label">Content *</label>
                    <textarea class="form-control" id="quickContent" name="content" rows="8" 
                              placeholder="Write your article content here..." required></textarea>
                </div>
                <div class="col-12">
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary" name="status" value="draft">
                            <i class="fas fa-save me-2"></i>
                            Save as Draft
                        </button>
                        <button type="submit" class="btn btn-success" name="status" value="published">
                            <i class="fas fa-globe me-2"></i>
                            Publish Now
                        </button>
                        <button type="button" class="btn btn-secondary" onclick="toggleQuickAdd()">
                            <i class="fas fa-times me-2"></i>
                            Cancel
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <input type="hidden" name="section" value="articles">
            
            <div class="col-md-3">
                <label for="search" class="form-label">Search Articles</label>
                <input type="text" class="form-control" id="search" name="search" 
                       placeholder="Search by title or content..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            
            <div class="col-md-2">
                <label for="category" class="form-label">Category</label>
                <select class="form-select" id="category" name="category">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $category): ?>
                    <option value="<?php echo $category['id']; ?>" <?php echo $category_filter == $category['id'] ? 'selected' : ''; ?>>
                        <?php echo sanitize($category['name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="col-md-2">
                <label for="author" class="form-label">Author</label>
                <select class="form-select" id="author" name="author">
                    <option value="">All Authors</option>
                    <?php foreach ($authors as $author): ?>
                    <option value="<?php echo $author['id']; ?>" <?php echo $author_filter == $author['id'] ? 'selected' : ''; ?>>
                        <?php echo sanitize($author['name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="col-md-2">
                <label for="status" class="form-label">Status</label>
                <select class="form-select" id="status" name="status">
                    <option value="">All Status</option>
                    <option value="draft" <?php echo $status_filter === 'draft' ? 'selected' : ''; ?>>Draft</option>
                    <option value="published" <?php echo $status_filter === 'published' ? 'selected' : ''; ?>>Published</option>
                    <option value="archived" <?php echo $status_filter === 'archived' ? 'selected' : ''; ?>>Archived</option>
                </select>
            </div>
            
            <div class="col-md-3 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search me-1"></i>
                    Filter
                </button>
                <a href="?section=articles" class="btn btn-outline-secondary">
                    <i class="fas fa-times me-1"></i>
                    Clear
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Articles Table -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h6 class="mb-0">
            Articles List (<?php echo number_format($total_articles); ?> total)
        </h6>
        <div class="dropdown">
            <button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-mdb-toggle="dropdown">
                <i class="fas fa-download me-1"></i>
                Export
            </button>
            <ul class="dropdown-menu">
                <li><a class="dropdown-item" href="#"><i class="fas fa-file-csv me-2"></i>Export CSV</a></li>
                <li><a class="dropdown-item" href="#"><i class="fas fa-file-pdf me-2"></i>Export PDF</a></li>
            </ul>
        </div>
    </div>
    <div class="card-body p-0">
        <?php if (!empty($articles)): ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Article</th>
                        <th>Category</th>
                        <th>Author</th>
                        <th>Status</th>
                        <th>Views</th>
                        <th>Published</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($articles as $article): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center">
                                <?php if ($article['featured_image']): ?>
                                <img src="<?php echo UPLOADS_URL . '/articles/' . $article['featured_image']; ?>" 
                                     class="rounded me-3" style="width: 50px; height: 50px; object-fit: cover;">
                                <?php else: ?>
                                <div class="bg-gradient rounded me-3 d-flex align-items-center justify-content-center text-white" 
                                     style="width: 50px; height: 50px;">
                                    <i class="fas fa-newspaper"></i>
                                </div>
                                <?php endif; ?>
                                <div>
                                    <h6 class="mb-0"><?php echo sanitize(substr($article['title'], 0, 50)) . (strlen($article['title']) > 50 ? '...' : ''); ?></h6>
                                    <small class="text-muted">
                                        <?php echo sanitize(substr($article['excerpt'], 0, 80)) . (strlen($article['excerpt']) > 80 ? '...' : ''); ?>
                                    </small>
                                    <?php if ($article['is_featured']): ?>
                                    <br><span class="badge bg-warning text-dark"><i class="fas fa-star me-1"></i>Featured</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td>
                            <?php if ($article['category_name']): ?>
                            <span class="badge" style="background-color: <?php echo $article['category_color']; ?>">
                                <?php echo sanitize($article['category_name']); ?>
                            </span>
                            <?php else: ?>
                            <span class="text-muted">No Category</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="bg-primary text-white rounded-circle me-2 d-flex align-items-center justify-content-center" 
                                     style="width: 30px; height: 30px; font-size: 0.8rem;">
                                    <?php echo strtoupper(substr($article['author_name'], 0, 1)); ?>
                                </div>
                                <div>
                                    <small class="fw-bold"><?php echo sanitize($article['author_name']); ?></small>
                                    <br><small class="text-muted"><?php echo sanitize($article['author_email']); ?></small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge bg-<?php echo $article['status'] === 'published' ? 'success' : ($article['status'] === 'draft' ? 'warning' : 'secondary'); ?>">
                                <?php echo ucfirst($article['status']); ?>
                            </span>
                        </td>
                        <td>
                            <div class="text-center">
                                <strong><?php echo number_format($article['views_count']); ?></strong>
                                <br><small class="text-muted">views</small>
                            </div>
                        </td>
                        <td>
                            <small>
                                <?php if ($article['published_at']): ?>
                                    <?php echo date('M j, Y', strtotime($article['published_at'])); ?>
                                <?php else: ?>
                                    <span class="text-muted">Not published</span>
                                <?php endif; ?>
                            </small>
                            <br><small class="text-muted">Created: <?php echo timeAgo($article['created_at']); ?></small>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <a href="<?php echo SITE_URL; ?>?page=article-detail&slug=<?php echo $article['slug']; ?>" 
                                   target="_blank" class="btn btn-outline-info" title="View Article">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <button class="btn btn-outline-primary" onclick="editArticle(<?php echo $article['id']; ?>)" title="Edit Article">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn btn-outline-warning" onclick="toggleFeatured(<?php echo $article['id']; ?>, <?php echo $article['is_featured'] ? 'false' : 'true'; ?>)" 
                                        title="<?php echo $article['is_featured'] ? 'Remove from Featured' : 'Mark as Featured'; ?>">
                                    <i class="fas fa-star"></i>
                                </button>
                                <button class="btn btn-outline-danger" onclick="deleteArticle(<?php echo $article['id']; ?>)" title="Delete Article">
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
            <nav aria-label="Articles pagination">
                <ul class="pagination pagination-sm justify-content-center mb-0">
                    <!-- Previous -->
                    <li class="page-item <?php echo $page_num <= 1 ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?section=articles&page_num=<?php echo $page_num - 1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category_filter; ?>&status=<?php echo $status_filter; ?>&author=<?php echo $author_filter; ?>">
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
                        <a class="page-link" href="?section=articles&page_num=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category_filter; ?>&status=<?php echo $status_filter; ?>&author=<?php echo $author_filter; ?>">
                            <?php echo $i; ?>
                        </a>
                    </li>
                    <?php endfor; ?>
                    
                    <!-- Next -->
                    <li class="page-item <?php echo $page_num >= $total_pages ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?section=articles&page_num=<?php echo $page_num + 1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category_filter; ?>&status=<?php echo $status_filter; ?>&author=<?php echo $author_filter; ?>">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
        <?php endif; ?>
        
        <?php else: ?>
        <!-- No Results -->
        <div class="text-center py-5">
            <i class="fas fa-newspaper fa-4x text-muted mb-3"></i>
            <h5>No Articles Found</h5>
            <p class="text-muted mb-4">
                <?php if ($search || $category_filter || $status_filter || $author_filter): ?>
                    No articles match your current filters. Try adjusting your search criteria.
                <?php else: ?>
                    No articles have been created yet. Click "Add Article" to create your first article.
                <?php endif; ?>
            </p>
            <button class="btn btn-primary" data-mdb-toggle="modal" data-mdb-target="#addArticleModal">
                <i class="fas fa-plus me-2"></i>
                Add First Article
            </button>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add Article Modal -->
<div class="modal fade" id="addArticleModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Article</h5>
                <button type="button" class="btn-close" data-mdb-dismiss="modal"></button>
            </div>
            <form id="addArticleForm" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label for="articleTitle" class="form-label">Title *</label>
                            <input type="text" class="form-control" id="articleTitle" name="title" required 
                                   placeholder="Enter article title...">
                        </div>
                        <div class="col-md-4">
                            <label for="articleStatus" class="form-label">Status</label>
                            <select class="form-select" id="articleStatus" name="status">
                                <option value="draft" selected>Draft</option>
                                <option value="published">Published</option>
                                <option value="archived">Archived</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="articleCategory" class="form-label">Category</label>
                            <select class="form-select" id="articleCategory" name="category_id">
                                <option value="">Select Category (Optional)</option>
                                <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>"><?php echo sanitize($category['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="articleAuthor" class="form-label">Author</label>
                            <select class="form-select" id="articleAuthor" name="author_id">
                                <option value="<?php echo $current_user['id']; ?>" selected><?php echo sanitize($current_user['name']); ?> (You)</option>
                                <?php foreach ($authors as $author): ?>
                                <?php if ($author['id'] != $current_user['id']): ?>
                                <option value="<?php echo $author['id']; ?>"><?php echo sanitize($author['name']); ?></option>
                                <?php endif; ?>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label for="articleExcerpt" class="form-label">Excerpt (Optional)</label>
                            <textarea class="form-control" id="articleExcerpt" name="excerpt" rows="2" 
                                      placeholder="Brief description of the article (will be shown in article listings)..."></textarea>
                            <small class="text-muted">This will be displayed in article previews and search results.</small>
                        </div>
                        <div class="col-12">
                            <label for="articleContent" class="form-label">Content *</label>
                            <textarea class="form-control" id="articleContent" name="content" rows="12" 
                                      placeholder="Write your article content here. You can use basic HTML tags for formatting..." required></textarea>
                            <small class="text-muted">Tip: You can use HTML tags like &lt;h2&gt;, &lt;p&gt;, &lt;strong&gt;, &lt;em&gt;, &lt;ul&gt;, &lt;li&gt; for formatting.</small>
                        </div>
                        <div class="col-md-8">
                            <label for="articleImage" class="form-label">Featured Image (Optional)</label>
                            <input type="file" class="form-control" id="articleImage" name="featured_image" accept="image/*">
                            <small class="text-muted">Supported formats: JPG, PNG, GIF, WebP. Max size: 5MB</small>
                        </div>
                        <div class="col-md-4">
                            <div class="form-check mt-4">
                                <input class="form-check-input" type="checkbox" id="articleFeatured" name="is_featured" value="1">
                                <label class="form-check-label" for="articleFeatured">
                                    <strong>Mark as Featured Article</strong>
                                </label>
                                <small class="d-block text-muted">Featured articles appear prominently on the homepage</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-mdb-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="saveArticleBtn">
                        <i class="fas fa-save me-2"></i>
                        Save Article
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Article Modal -->
<div class="modal fade" id="editArticleModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Article</h5>
                <button type="button" class="btn-close" data-mdb-dismiss="modal"></button>
            </div>
            <form id="editArticleForm">
                <input type="hidden" id="editArticleId" name="id">
                <div class="modal-body">
                    <!-- Same form fields as add modal -->
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label for="editArticleTitle" class="form-label">Title *</label>
                            <input type="text" class="form-control" id="editArticleTitle" name="title" required>
                        </div>
                        <div class="col-md-4">
                            <label for="editArticleStatus" class="form-label">Status</label>
                            <select class="form-select" id="editArticleStatus" name="status">
                                <option value="draft">Draft</option>
                                <option value="published">Published</option>
                                <option value="archived">Archived</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="editArticleCategory" class="form-label">Category</label>
                            <select class="form-select" id="editArticleCategory" name="category_id">
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>"><?php echo sanitize($category['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="editArticleAuthor" class="form-label">Author</label>
                            <select class="form-select" id="editArticleAuthor" name="author_id">
                                <?php foreach ($authors as $author): ?>
                                <option value="<?php echo $author['id']; ?>"><?php echo sanitize($author['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label for="editArticleExcerpt" class="form-label">Excerpt</label>
                            <textarea class="form-control" id="editArticleExcerpt" name="excerpt" rows="3"></textarea>
                        </div>
                        <div class="col-12">
                            <label for="editArticleContent" class="form-label">Content *</label>
                            <textarea class="form-control" id="editArticleContent" name="content" rows="10" required></textarea>
                        </div>
                        <div class="col-md-6">
                            <label for="editArticleImage" class="form-label">Featured Image</label>
                            <input type="file" class="form-control" id="editArticleImage" name="featured_image" accept="image/*">
                            <div id="currentImage" class="mt-2"></div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check mt-4">
                                <input class="form-check-input" type="checkbox" id="editArticleFeatured" name="is_featured">
                                <label class="form-check-label" for="editArticleFeatured">
                                    Mark as Featured Article
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-mdb-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>
                        Update Article
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Toggle quick add form
function toggleQuickAdd() {
    const quickForm = document.getElementById('quickAddForm');
    if (quickForm.style.display === 'none') {
        quickForm.style.display = 'block';
        document.getElementById('quickTitle').focus();
    } else {
        quickForm.style.display = 'none';
        // Clear form
        document.getElementById('quickArticleForm').reset();
    }
}

// Article management functions
function editArticle(id) {
    // Fetch article data and populate edit modal
    fetch(`api/articles.php?action=get&id=${id}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const article = data.article;
                document.getElementById('editArticleId').value = article.id;
                document.getElementById('editArticleTitle').value = article.title;
                document.getElementById('editArticleStatus').value = article.status;
                document.getElementById('editArticleCategory').value = article.category_id || '';
                document.getElementById('editArticleAuthor').value = article.author_id;
                document.getElementById('editArticleExcerpt').value = article.excerpt || '';
                document.getElementById('editArticleContent').value = article.content;
                document.getElementById('editArticleFeatured').checked = article.is_featured == 1;
                
                // Show current image if exists
                const currentImageDiv = document.getElementById('currentImage');
                if (article.featured_image) {
                    currentImageDiv.innerHTML = `
                        <small class="text-muted">Current image:</small><br>
                        <img src="<?php echo UPLOADS_URL; ?>/articles/${article.featured_image}" 
                             class="img-thumbnail" style="max-width: 100px;">
                    `;
                } else {
                    currentImageDiv.innerHTML = '<small class="text-muted">No image uploaded</small>';
                }
                
                // Show modal
                new mdb.Modal(document.getElementById('editArticleModal')).show();
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error loading article data');
        });
}

function deleteArticle(id) {
    if (confirm('Are you sure you want to delete this article? This action cannot be undone.')) {
        fetch('api/articles.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'delete',
                id: id
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error deleting article');
        });
    }
}

function toggleFeatured(id, featured) {
    fetch('api/articles.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            action: 'toggle_featured',
            id: id,
            is_featured: featured
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error updating article');
    });
}

// Form submissions
document.getElementById('addArticleForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const saveBtn = document.getElementById('saveArticleBtn');
    const originalText = saveBtn.innerHTML;
    
    // Show loading state
    saveBtn.disabled = true;
    saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Saving...';
    
    const formData = new FormData(this);
    formData.append('action', 'create');
    
    // Debug: Log form data
    console.log('Submitting article with data:');
    for (let [key, value] of formData.entries()) {
        console.log(key, value);
    }
    
    fetch('api/articles.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        console.log('Response status:', response.status);
        return response.json();
    })
    .then(data => {
        console.log('Response data:', data);
        
        if (data.success) {
            // Show success message
            saveBtn.innerHTML = '<i class="fas fa-check me-2"></i>Saved!';
            saveBtn.classList.remove('btn-primary');
            saveBtn.classList.add('btn-success');
            
            // Close modal and reload after short delay
            setTimeout(() => {
                const modal = mdb.Modal.getInstance(document.getElementById('addArticleModal'));
                modal.hide();
                location.reload();
            }, 1000);
        } else {
            // Show error
            alert('Error creating article: ' + (data.message || 'Unknown error'));
            
            // Reset button
            saveBtn.disabled = false;
            saveBtn.innerHTML = originalText;
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Network error creating article. Please check your connection and try again.');
        
        // Reset button
        saveBtn.disabled = false;
        saveBtn.innerHTML = originalText;
    });
});

document.getElementById('editArticleForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    formData.append('action', 'update');
    
    fetch('api/articles.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error updating article');
    });
});

// Quick form submission
document.getElementById('quickArticleForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const clickedButton = e.submitter;
    const status = clickedButton.getAttribute('value') || 'draft';
    
    // Show loading state
    clickedButton.disabled = true;
    const originalText = clickedButton.innerHTML;
    clickedButton.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Saving...';
    
    const formData = new FormData(this);
    formData.append('action', 'create');
    formData.append('status', status);
    formData.append('author_id', '<?php echo $current_user['id']; ?>');
    
    fetch('api/articles.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Show success message
            clickedButton.innerHTML = '<i class="fas fa-check me-2"></i>Saved!';
            clickedButton.classList.add('btn-success');
            
            // Reload page after short delay
            setTimeout(() => {
                location.reload();
            }, 1000);
        } else {
            alert('Error: ' + (data.message || 'Unknown error'));
            
            // Reset button
            clickedButton.disabled = false;
            clickedButton.innerHTML = originalText;
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error creating article. Please try again.');
        
        // Reset button
        clickedButton.disabled = false;
        clickedButton.innerHTML = originalText;
    });
});
</script>
