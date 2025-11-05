<?php
/**
 * Neural Nexus - Article Detail Page
 */

$slug = sanitize($_GET['slug'] ?? '');

// Debug: Log the slug
error_log("Article Detail - Slug: " . $slug);

if (empty($slug)) {
    error_log("Article Detail - No slug provided, redirecting to articles");
    redirect(SITE_URL . '?page=articles');
}

try {
    $db = getDB();
    
    // Get article details
    $stmt = $db->prepare("
        SELECT a.*, c.name as category_name, c.color as category_color,
               u.name as author_name, u.email as author_email
        FROM articles a 
        LEFT JOIN categories c ON a.category_id = c.id 
        LEFT JOIN users u ON a.author_id = u.id
        WHERE a.slug = ? AND a.status = 'published'
    ");
    $stmt->execute([$slug]);
    $article = $stmt->fetch();
    
    if (!$article) {
        error_log("Article Detail - Article not found for slug: " . $slug);
        redirect(SITE_URL . '?page=404');
    }
    
    error_log("Article Detail - Article found: " . $article['title']);
    
    // Update view count
    $db->prepare("UPDATE articles SET views_count = views_count + 1 WHERE id = ?")->execute([$article['id']]);
    
    // Get related articles
    $related_stmt = $db->prepare("
        SELECT a.*, c.name as category_name, c.color as category_color,
               u.name as author_name
        FROM articles a 
        LEFT JOIN categories c ON a.category_id = c.id 
        LEFT JOIN users u ON a.author_id = u.id
        WHERE a.category_id = ? AND a.id != ? AND a.status = 'published'
        ORDER BY a.is_featured DESC, a.published_at DESC, a.created_at DESC
        LIMIT 3
    ");
    $related_stmt->execute([$article['category_id'], $article['id']]);
    $related_articles = $related_stmt->fetchAll();
    
    // Get more articles from the same author
    $author_articles = [];
    if ($article['author_id']) {
        $author_stmt = $db->prepare("
            SELECT a.*, c.name as category_name
            FROM articles a 
            LEFT JOIN categories c ON a.category_id = c.id 
            WHERE a.author_id = ? AND a.id != ? AND a.status = 'published'
            ORDER BY a.published_at DESC, a.created_at DESC
            LIMIT 3
        ");
        $author_stmt->execute([$article['author_id'], $article['id']]);
        $author_articles = $author_stmt->fetchAll();
    }
    
} catch (Exception $e) {
    redirect(SITE_URL . '?page=404');
}

$page_title = $article['title'];
$page_description = substr(strip_tags($article['excerpt']), 0, 160);
?>

<!-- Breadcrumb -->
<nav aria-label="breadcrumb" class="bg-light py-3">
    <div class="container">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="<?php echo SITE_URL; ?>">Home</a></li>
            <li class="breadcrumb-item"><a href="<?php echo SITE_URL; ?>?page=articles">Articles</a></li>
            <li class="breadcrumb-item active"><?php echo sanitize($article['title']); ?></li>
        </ol>
    </div>
</nav>

<div class="container py-5">
    <div class="row">
        <!-- Main Content -->
        <div class="col-lg-8">
            <!-- Article Header -->
            <div class="mb-4">
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <span class="badge badge-primary"><?php echo sanitize($article['category_name']); ?></span>
                    <?php if ($article['is_featured']): ?>
                    <span class="badge bg-warning text-dark">
                        <i class="fas fa-star me-1"></i>
                        Featured
                    </span>
                    <?php endif; ?>
                </div>
                
                <h1 class="display-6 fw-bold mb-3"><?php echo sanitize($article['title']); ?></h1>
                
                <?php if ($article['excerpt']): ?>
                <p class="lead text-muted mb-4"><?php echo sanitize($article['excerpt']); ?></p>
                <?php endif; ?>
                
                <!-- Article Meta -->
                <div class="row text-center bg-light rounded p-3 mb-4">
                    <div class="col-md-3 col-6 mb-2 mb-md-0">
                        <div class="d-flex flex-column">
                            <i class="fas fa-user text-primary mb-1"></i>
                            <strong><?php echo sanitize($article['author_name']); ?></strong>
                            <small class="text-muted">Author</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-6 mb-2 mb-md-0">
                        <div class="d-flex flex-column">
                            <i class="fas fa-eye text-info mb-1"></i>
                            <strong><?php echo number_format($article['views_count']); ?></strong>
                            <small class="text-muted">Views</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="d-flex flex-column">
                            <i class="fas fa-calendar text-success mb-1"></i>
                            <strong><?php echo $article['published_at'] ? date('M j, Y', strtotime($article['published_at'])) : date('M j, Y', strtotime($article['created_at'])); ?></strong>
                            <small class="text-muted">Published</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="d-flex flex-column">
                            <i class="fas fa-clock text-warning mb-1"></i>
                            <strong><?php echo max(1, ceil(str_word_count(strip_tags($article['content'])) / 200)); ?> min</strong>
                            <small class="text-muted">Read Time</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Article Image -->
            <?php if ($article['featured_image']): ?>
            <div class="mb-4">
                <img src="<?php echo UPLOADS_URL . '/articles/' . $article['featured_image']; ?>" 
                     class="img-fluid rounded shadow" 
                     alt="<?php echo sanitize($article['title']); ?>">
            </div>
            <?php endif; ?>

            <!-- Article Content -->
            <div class="card mb-4">
                <div class="card-body">
                    <div class="article-content">
                        <?php echo nl2br(sanitize($article['content'])); ?>
                    </div>
                </div>
            </div>

            <!-- Social Share -->
            <div class="card mb-4">
                <div class="card-body">
                    <h5 class="card-title">
                        <i class="fas fa-share-alt me-2 text-primary"></i>
                        Share this Article
                    </h5>
                    <div class="d-flex gap-2 flex-wrap">
                        <a href="https://twitter.com/intent/tweet?text=<?php echo urlencode($article['title']); ?>&url=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>" 
                           target="_blank" class="btn btn-outline-primary btn-sm">
                            <i class="fab fa-twitter me-1"></i>
                            Twitter
                        </a>
                        <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>" 
                           target="_blank" class="btn btn-outline-primary btn-sm">
                            <i class="fab fa-facebook me-1"></i>
                            Facebook
                        </a>
                        <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>" 
                           target="_blank" class="btn btn-outline-primary btn-sm">
                            <i class="fab fa-linkedin me-1"></i>
                            LinkedIn
                        </a>
                        <button class="btn btn-outline-secondary btn-sm" onclick="copyToClipboard('<?php echo $_SERVER['REQUEST_URI']; ?>')">
                            <i class="fas fa-link me-1"></i>
                            Copy Link
                        </button>
                    </div>
                </div>
            </div>

            <!-- Author Bio -->
            <?php if ($article['author_name']): ?>
            <div class="card mb-4">
                <div class="card-body">
                    <h5 class="card-title">
                        <i class="fas fa-user-circle me-2 text-primary"></i>
                        About the Author
                    </h5>
                    <div class="d-flex align-items-center">
                        <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3" 
                             style="width: 60px; height: 60px; font-size: 1.5rem;">
                            <?php echo strtoupper(substr($article['author_name'], 0, 1)); ?>
                        </div>
                        <div>
                            <h6 class="mb-1"><?php echo sanitize($article['author_name']); ?></h6>
                            <p class="text-muted mb-0">AI & Robotics Expert</p>
                        </div>
                    </div>
                    
                    <?php if (!empty($author_articles)): ?>
                    <hr>
                    <h6 class="mb-3">More articles by <?php echo sanitize($article['author_name']); ?></h6>
                    <div class="row">
                        <?php foreach ($author_articles as $auth_article): ?>
                        <div class="col-md-4 mb-2">
                            <a href="<?php echo SITE_URL; ?>?page=article-detail&slug=<?php echo $auth_article['slug']; ?>" 
                               class="text-decoration-none">
                                <small class="text-primary"><?php echo sanitize($auth_article['title']); ?></small>
                            </a>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Sidebar -->
        <div class="col-lg-4">
            <!-- Quick Actions -->
            <div class="card mb-4 sticky-top" style="top: 100px;">
                <div class="card-body text-center">
                    <h5 class="card-title">Enjoyed this article?</h5>
                    <p class="text-muted small">Explore more content and join our community</p>
                    
                    <div class="d-grid gap-2">
                        <?php if (!isLoggedIn()): ?>
                        <a href="<?php echo SITE_URL; ?>?page=register" class="btn btn-primary">
                            <i class="fas fa-user-plus me-2"></i>
                            Join Neural Nexus
                        </a>
                        <?php endif; ?>
                        
                        <a href="<?php echo SITE_URL; ?>?page=articles" class="btn btn-outline-primary">
                            <i class="fas fa-newspaper me-2"></i>
                            More Articles
                        </a>
                        
                        <a href="<?php echo SITE_URL; ?>?page=courses" class="btn btn-outline-secondary">
                            <i class="fas fa-graduation-cap me-2"></i>
                            Browse Courses
                        </a>
                    </div>
                </div>
            </div>

            <!-- Table of Contents (if content is long) -->
            <?php if (str_word_count(strip_tags($article['content'])) > 500): ?>
            <div class="card mb-4">
                <div class="card-header">
                    <h6 class="mb-0">
                        <i class="fas fa-list me-2"></i>
                        Table of Contents
                    </h6>
                </div>
                <div class="card-body">
                    <div id="toc">
                        <!-- Table of contents will be generated by JavaScript -->
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Related Articles -->
            <?php if (!empty($related_articles)): ?>
            <div class="card mb-4">
                <div class="card-header">
                    <h6 class="mb-0">
                        <i class="fas fa-newspaper me-2"></i>
                        Related Articles
                    </h6>
                </div>
                <div class="card-body">
                    <?php foreach ($related_articles as $related): ?>
                    <div class="d-flex mb-3 <?php echo end($related_articles) === $related ? '' : 'border-bottom pb-3'; ?>">
                        <div class="flex-shrink-0 me-3">
                            <?php if ($related['featured_image']): ?>
                            <img src="<?php echo UPLOADS_URL . '/articles/' . $related['featured_image']; ?>" 
                                 class="rounded" style="width: 60px; height: 60px; object-fit: cover;" 
                                 alt="<?php echo sanitize($related['title']); ?>">
                            <?php else: ?>
                            <div class="bg-gradient text-white rounded d-flex align-items-center justify-content-center" 
                                 style="width: 60px; height: 60px;">
                                <i class="fas fa-newspaper"></i>
                            </div>
                            <?php endif; ?>
                        </div>
                        <div class="flex-grow-1">
                            <h6 class="mb-1">
                                <a href="<?php echo SITE_URL; ?>?page=article-detail&slug=<?php echo $related['slug']; ?>" 
                                   class="text-decoration-none">
                                    <?php echo sanitize($related['title']); ?>
                                </a>
                            </h6>
                            <small class="text-muted">
                                By <?php echo sanitize($related['author_name']); ?> • 
                                <?php echo number_format($related['views_count']); ?> views
                            </small>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Newsletter Signup -->
            <div class="card mb-4">
                <div class="card-body text-center">
                    <i class="fas fa-envelope fa-2x text-primary mb-3"></i>
                    <h6>Stay Updated</h6>
                    <p class="text-muted small">Get the latest articles delivered to your inbox</p>
                    <form>
                        <div class="mb-3">
                            <input type="email" class="form-control" placeholder="Your email address" required>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm w-100">
                            Subscribe
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Navigation to Previous/Next Articles -->
<section class="bg-light py-4">
    <div class="container">
        <div class="row">
            <div class="col-md-6">
                <?php
                // Get previous article
                $prev_stmt = $db->prepare("
                    SELECT title, slug FROM articles 
                    WHERE id < ? AND status = 'published' 
                    ORDER BY id DESC LIMIT 1
                ");
                $prev_stmt->execute([$article['id']]);
                $prev_article = $prev_stmt->fetch();
                
                if ($prev_article):
                ?>
                <a href="<?php echo SITE_URL; ?>?page=article-detail&slug=<?php echo $prev_article['slug']; ?>" 
                   class="btn btn-outline-primary w-100 text-start">
                    <i class="fas fa-chevron-left me-2"></i>
                    <div>
                        <small class="d-block text-muted">Previous Article</small>
                        <?php echo sanitize($prev_article['title']); ?>
                    </div>
                </a>
                <?php endif; ?>
            </div>
            <div class="col-md-6">
                <?php
                // Get next article
                $next_stmt = $db->prepare("
                    SELECT title, slug FROM articles 
                    WHERE id > ? AND status = 'published' 
                    ORDER BY id ASC LIMIT 1
                ");
                $next_stmt->execute([$article['id']]);
                $next_article = $next_stmt->fetch();
                
                if ($next_article):
                ?>
                <a href="<?php echo SITE_URL; ?>?page=article-detail&slug=<?php echo $next_article['slug']; ?>" 
                   class="btn btn-outline-primary w-100 text-end">
                    <div>
                        <small class="d-block text-muted">Next Article</small>
                        <?php echo sanitize($next_article['title']); ?>
                    </div>
                    <i class="fas fa-chevron-right ms-2"></i>
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<style>
.article-content {
    font-size: 1.1rem;
    line-height: 1.8;
}

.article-content h1,
.article-content h2,
.article-content h3,
.article-content h4,
.article-content h5,
.article-content h6 {
    margin-top: 2rem;
    margin-bottom: 1rem;
    color: var(--text-primary);
}

.article-content p {
    margin-bottom: 1.5rem;
}

.article-content img {
    max-width: 100%;
    height: auto;
    border-radius: 8px;
    margin: 1.5rem 0;
}

.article-content blockquote {
    border-left: 4px solid var(--neural-blue);
    padding-left: 1rem;
    margin: 1.5rem 0;
    font-style: italic;
    background: var(--bg-secondary);
    padding: 1rem;
    border-radius: 0 8px 8px 0;
    color: var(--text-secondary);
}

.article-content code {
    background: var(--bg-secondary);
    padding: 0.2rem 0.4rem;
    border-radius: 4px;
    font-family: 'Courier New', monospace;
    color: var(--text-primary);
}

.article-content pre {
    background: var(--bg-secondary);
    padding: 1rem;
    border-radius: 8px;
    overflow-x: auto;
    color: var(--text-primary);
    margin: 1.5rem 0;
}

@media (max-width: 768px) {
    .sticky-top {
        position: relative !important;
        top: auto !important;
    }
}
</style>

<script>
function copyToClipboard(text) {
    navigator.clipboard.writeText(window.location.origin + text).then(function() {
        // Show success message
        const btn = event.target.closest('button');
        const originalText = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-check me-1"></i>Copied!';
        btn.classList.remove('btn-outline-secondary');
        btn.classList.add('btn-success');
        
        setTimeout(() => {
            btn.innerHTML = originalText;
            btn.classList.remove('btn-success');
            btn.classList.add('btn-outline-secondary');
        }, 2000);
    });
}

// Generate table of contents
document.addEventListener('DOMContentLoaded', function() {
    const content = document.querySelector('.article-content');
    const toc = document.getElementById('toc');
    
    if (content && toc) {
        const headings = content.querySelectorAll('h1, h2, h3, h4, h5, h6');
        
        if (headings.length > 0) {
            const tocList = document.createElement('ul');
            tocList.className = 'list-unstyled';
            
            headings.forEach((heading, index) => {
                const id = 'heading-' + index;
                heading.id = id;
                
                const li = document.createElement('li');
                li.className = 'mb-2';
                
                const link = document.createElement('a');
                link.href = '#' + id;
                link.textContent = heading.textContent;
                link.className = 'text-decoration-none text-muted small';
                
                li.appendChild(link);
                tocList.appendChild(li);
            });
            
            toc.appendChild(tocList);
        } else {
            toc.parentElement.parentElement.style.display = 'none';
        }
    }
});
</script>
