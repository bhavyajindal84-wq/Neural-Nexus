<?php
/**
 * Neural Nexus - Project Detail Page
 */

$slug = sanitize($_GET['slug'] ?? '');

if (empty($slug)) {
    redirect(SITE_URL . '?page=projects');
}

try {
    $db = getDB();
    
    // Get project details
    $stmt = $db->prepare("
        SELECT p.*, c.name as category_name, c.color as category_color,
               u.name as creator_name, u.email as creator_email
        FROM projects p 
        LEFT JOIN categories c ON p.category_id = c.id 
        LEFT JOIN users u ON p.created_by = u.id
        WHERE p.slug = ? AND p.status = 'published'
    ");
    $stmt->execute([$slug]);
    $project = $stmt->fetch();
    
    if (!$project) {
        redirect(SITE_URL . '?page=404');
    }
    
    // Update view count
    $db->prepare("UPDATE projects SET views_count = views_count + 1 WHERE id = ?")->execute([$project['id']]);
    
    // Get project files
    $files_stmt = $db->prepare("
        SELECT * FROM project_files 
        WHERE project_id = ? 
        ORDER BY created_at DESC
    ");
    $files_stmt->execute([$project['id']]);
    $project_files = $files_stmt->fetchAll();
    
    // Get related projects
    $related_stmt = $db->prepare("
        SELECT p.*, c.name as category_name, c.color as category_color
        FROM projects p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE p.category_id = ? AND p.id != ? AND p.status = 'published'
        ORDER BY p.is_featured DESC, p.created_at DESC
        LIMIT 3
    ");
    $related_stmt->execute([$project['category_id'], $project['id']]);
    $related_projects = $related_stmt->fetchAll();
    
    // Check if user has downloaded this project
    $user_downloaded = false;
    if (isLoggedIn()) {
        $download_check = $db->prepare("
            SELECT id FROM downloads 
            WHERE user_id = ? AND project_id = ?
        ");
        $download_check->execute([$_SESSION['user_id'], $project['id']]);
        $user_downloaded = $download_check->fetch() ? true : false;
    }
    
    // Parse tags if JSON
    $tags = [];
    if ($project['tags']) {
        $tags = json_decode($project['tags'], true) ?: [];
    }
    
} catch (Exception $e) {
    redirect(SITE_URL . '?page=404');
}

$page_title = $project['title'];
$page_description = substr(strip_tags($project['description']), 0, 160);
?>

<!-- Breadcrumb -->
<nav aria-label="breadcrumb" class="bg-light py-3">
    <div class="container">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="<?php echo SITE_URL; ?>">Home</a></li>
            <li class="breadcrumb-item"><a href="<?php echo SITE_URL; ?>?page=projects">Projects</a></li>
            <li class="breadcrumb-item active"><?php echo sanitize($project['title']); ?></li>
        </ol>
    </div>
</nav>

<div class="container py-5">
    <div class="row">
        <!-- Main Content -->
        <div class="col-lg-8">
            <!-- Project Header -->
            <div class="mb-4">
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <span class="badge badge-primary"><?php echo sanitize($project['category_name']); ?></span>
                    <span class="badge badge-difficulty-<?php echo $project['difficulty']; ?>">
                        <?php echo ucfirst($project['difficulty']); ?>
                    </span>
                    <?php if ($project['is_featured']): ?>
                    <span class="badge bg-warning text-dark">
                        <i class="fas fa-star me-1"></i>
                        Featured
                    </span>
                    <?php endif; ?>
                    <?php if ($project['is_premium']): ?>
                    <span class="badge bg-success">
                        <i class="fas fa-crown me-1"></i>
                        Premium
                    </span>
                    <?php endif; ?>
                </div>
                
                <h1 class="display-6 fw-bold mb-3"><?php echo sanitize($project['title']); ?></h1>
                <p class="lead text-muted"><?php echo sanitize($project['description']); ?></p>
                
                <!-- Project Meta -->
                <div class="row text-center bg-light rounded p-3 mb-4">
                    <div class="col-md-3 col-6 mb-2 mb-md-0">
                        <div class="d-flex flex-column">
                            <i class="fas fa-download text-primary mb-1"></i>
                            <strong><?php echo number_format($project['downloads_count']); ?></strong>
                            <small class="text-muted">Downloads</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-6 mb-2 mb-md-0">
                        <div class="d-flex flex-column">
                            <i class="fas fa-eye text-info mb-1"></i>
                            <strong><?php echo number_format($project['views_count']); ?></strong>
                            <small class="text-muted">Views</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="d-flex flex-column">
                            <i class="fas fa-calendar text-success mb-1"></i>
                            <strong><?php echo date('M j, Y', strtotime($project['created_at'])); ?></strong>
                            <small class="text-muted">Published</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="d-flex flex-column">
                            <i class="fas fa-user text-warning mb-1"></i>
                            <strong><?php echo sanitize($project['creator_name']); ?></strong>
                            <small class="text-muted">Creator</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Project Image -->
            <?php if ($project['featured_image']): ?>
            <div class="mb-4">
                <img src="<?php echo UPLOADS_URL . '/projects/' . $project['featured_image']; ?>" 
                     class="img-fluid rounded shadow" 
                     alt="<?php echo sanitize($project['title']); ?>">
            </div>
            <?php endif; ?>

            <!-- Project Content -->
            <div class="card mb-4">
                <div class="card-header">
                    <h3 class="h5 mb-0">
                        <i class="fas fa-info-circle me-2 text-primary"></i>
                        Project Overview
                    </h3>
                </div>
                <div class="card-body">
                    <div class="project-content">
                        <?php echo nl2br(sanitize($project['content'])); ?>
                    </div>
                </div>
            </div>

            <!-- Tags -->
            <?php if (!empty($tags)): ?>
            <div class="mb-4">
                <h4 class="h6 mb-3">Tags</h4>
                <div class="d-flex flex-wrap gap-2">
                    <?php foreach ($tags as $tag): ?>
                    <span class="badge bg-secondary">#<?php echo sanitize($tag); ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Project Files -->
            <?php if (!empty($project_files)): ?>
            <div class="card mb-4">
                <div class="card-header">
                    <h3 class="h5 mb-0">
                        <i class="fas fa-folder-open me-2 text-primary"></i>
                        Project Files
                    </h3>
                </div>
                <div class="card-body">
                    <div class="list-group list-group-flush">
                        <?php foreach ($project_files as $file): ?>
                        <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-file text-muted me-3"></i>
                                <div>
                                    <h6 class="mb-1"><?php echo sanitize($file['original_name']); ?></h6>
                                    <small class="text-muted">
                                        <?php echo formatFileSize($file['file_size']); ?> • 
                                        <?php echo strtoupper($file['file_type']); ?> • 
                                        <?php echo number_format($file['download_count']); ?> downloads
                                    </small>
                                    <?php if ($file['description']): ?>
                                    <p class="mb-0 small text-muted"><?php echo sanitize($file['description']); ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <?php if (isLoggedIn()): ?>
                            <button class="btn btn-primary btn-sm download-file" 
                                    data-file-id="<?php echo $file['id']; ?>"
                                    data-project-id="<?php echo $project['id']; ?>">
                                <i class="fas fa-download me-1"></i>
                                Download
                            </button>
                            <?php else: ?>
                            <a href="<?php echo SITE_URL; ?>?page=login&redirect=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>" 
                               class="btn btn-outline-primary btn-sm">
                                Login to Download
                            </a>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Sidebar -->
        <div class="col-lg-4">
            <!-- Download/Action Card -->
            <div class="card mb-4 sticky-top" style="top: 100px;">
                <div class="card-body text-center">
                    <?php if ($project['is_premium'] && $project['price'] > 0): ?>
                    <div class="mb-3">
                        <h3 class="text-primary mb-0">
                            <?php echo CURRENCY_SYMBOL . number_format($project['price'], 2); ?>
                        </h3>
                        <small class="text-muted">One-time purchase</small>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (isLoggedIn()): ?>
                        <?php if ($project['is_premium'] && $project['price'] > 0 && !$user_downloaded): ?>
                        <button class="btn btn-success btn-lg w-100 mb-3" id="purchaseBtn">
                            <i class="fas fa-shopping-cart me-2"></i>
                            Purchase & Download
                        </button>
                        <?php else: ?>
                        <button class="btn btn-primary btn-lg w-100 mb-3" id="downloadAllBtn"
                                data-project-id="<?php echo $project['id']; ?>">
                            <i class="fas fa-download me-2"></i>
                            <?php echo $user_downloaded ? 'Download Again' : 'Download Project'; ?>
                        </button>
                        <?php endif; ?>
                    <?php else: ?>
                    <a href="<?php echo SITE_URL; ?>?page=login&redirect=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>" 
                       class="btn btn-primary btn-lg w-100 mb-3">
                        <i class="fas fa-sign-in-alt me-2"></i>
                        Login to Download
                    </a>
                    <?php endif; ?>
                    
                    <div class="d-grid gap-2">
                        <button class="btn btn-outline-secondary" id="shareBtn">
                            <i class="fas fa-share-alt me-2"></i>
                            Share Project
                        </button>
                        
                        <?php if (isLoggedIn()): ?>
                        <button class="btn btn-outline-warning" id="favoriteBtn">
                            <i class="fas fa-heart me-2"></i>
                            Add to Favorites
                        </button>
                        <?php endif; ?>
                    </div>
                    
                    <hr>
                    
                    <div class="text-start">
                        <h6 class="mb-3">What's Included:</h6>
                        <ul class="list-unstyled">
                            <li class="mb-2">
                                <i class="fas fa-check text-success me-2"></i>
                                Complete source code
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-check text-success me-2"></i>
                                Documentation & README
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-check text-success me-2"></i>
                                Sample datasets (if applicable)
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-check text-success me-2"></i>
                                Installation instructions
                            </li>
                            <?php if ($project['is_premium']): ?>
                            <li class="mb-2">
                                <i class="fas fa-check text-success me-2"></i>
                                Premium support
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-check text-success me-2"></i>
                                Video tutorials
                            </li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Creator Info -->
            <?php if ($project['creator_name']): ?>
            <div class="card mb-4">
                <div class="card-header">
                    <h6 class="mb-0">
                        <i class="fas fa-user me-2 text-primary"></i>
                        About the Creator
                    </h6>
                </div>
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        <div class="bg-gradient rounded-circle me-3 d-flex align-items-center justify-content-center text-white" 
                             style="width: 50px; height: 50px;">
                            <?php echo strtoupper(substr($project['creator_name'], 0, 1)); ?>
                        </div>
                        <div>
                            <h6 class="mb-0"><?php echo sanitize($project['creator_name']); ?></h6>
                            <small class="text-muted">Project Creator</small>
                        </div>
                    </div>
                    
                    <div class="d-grid">
                        <button class="btn btn-outline-primary btn-sm">
                            <i class="fas fa-envelope me-2"></i>
                            Contact Creator
                        </button>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Related Projects -->
            <?php if (!empty($related_projects)): ?>
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">
                        <i class="fas fa-lightbulb me-2 text-primary"></i>
                        Related Projects
                    </h6>
                </div>
                <div class="card-body">
                    <?php foreach ($related_projects as $related): ?>
                    <div class="d-flex align-items-center mb-3">
                        <?php if ($related['featured_image']): ?>
                        <img src="<?php echo UPLOADS_URL . '/projects/' . $related['featured_image']; ?>" 
                             class="rounded me-3" style="width: 60px; height: 60px; object-fit: cover;" 
                             alt="<?php echo sanitize($related['title']); ?>">
                        <?php else: ?>
                        <div class="bg-light rounded me-3 d-flex align-items-center justify-content-center" 
                             style="width: 60px; height: 60px;">
                            <i class="fas fa-project-diagram text-muted"></i>
                        </div>
                        <?php endif; ?>
                        
                        <div class="flex-grow-1">
                            <h6 class="mb-1">
                                <a href="<?php echo SITE_URL; ?>?page=project-detail&slug=<?php echo $related['slug']; ?>" 
                                   class="text-decoration-none">
                                    <?php echo sanitize($related['title']); ?>
                                </a>
                            </h6>
                            <small class="text-muted">
                                <i class="fas fa-download me-1"></i>
                                <?php echo number_format($related['downloads_count']); ?> downloads
                            </small>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Download individual file
    document.querySelectorAll('.download-file').forEach(btn => {
        btn.addEventListener('click', function() {
            const fileId = this.dataset.fileId;
            const projectId = this.dataset.projectId;
            
            downloadFile(fileId, projectId, this);
        });
    });
    
    // Download all files
    const downloadAllBtn = document.getElementById('downloadAllBtn');
    if (downloadAllBtn) {
        downloadAllBtn.addEventListener('click', function() {
            const projectId = this.dataset.projectId;
            downloadProject(projectId, this);
        });
    }
    
    // Share button
    const shareBtn = document.getElementById('shareBtn');
    if (shareBtn) {
        shareBtn.addEventListener('click', function() {
            if (navigator.share) {
                navigator.share({
                    title: '<?php echo addslashes($project['title']); ?>',
                    text: '<?php echo addslashes($project['description']); ?>',
                    url: window.location.href
                });
            } else {
                NeuralNexus.copyToClipboard(window.location.href);
            }
        });
    }
    
    // Favorite button
    const favoriteBtn = document.getElementById('favoriteBtn');
    if (favoriteBtn) {
        favoriteBtn.addEventListener('click', function() {
            const projectId = this.dataset.projectId;
            const isFavorited = this.classList.contains('favorited');
            
            const formData = new FormData();
            formData.append('action', isFavorited ? 'remove_favorite' : 'add_favorite');
            formData.append('project_id', projectId);
            
            fetch('<?php echo SITE_URL; ?>/api/favorites.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    if (isFavorited) {
                        this.classList.remove('favorited');
                        this.innerHTML = '<i class="far fa-heart me-2"></i>Add to Favorites';
                        NeuralNexus.showNotification('Removed from favorites', 'info');
                    } else {
                        this.classList.add('favorited');
                        this.innerHTML = '<i class="fas fa-heart me-2"></i>Favorited';
                        NeuralNexus.showNotification('Added to favorites!', 'success');
                    }
                } else {
                    throw new Error(data.message);
                }
            })
            .catch(error => {
                NeuralNexus.showNotification(error.message || 'Failed to update favorites', 'danger');
            });
        });
    }
});

function downloadFile(fileId, projectId, button) {
    NeuralNexus.setLoadingState(button, true);
    
    fetch('<?php echo SITE_URL; ?>/api/download.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            action: 'download_file',
            file_id: fileId,
            project_id: projectId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Trigger file download
            window.open(data.download_url, '_blank');
            NeuralNexus.showNotification('Download started!', 'success');
        } else {
            throw new Error(data.message);
        }
    })
    .catch(error => {
        NeuralNexus.showNotification(error.message || 'Download failed. Please try again.', 'danger');
    })
    .finally(() => {
        NeuralNexus.setLoadingState(button, false);
    });
}

function downloadProject(projectId, button) {
    NeuralNexus.setLoadingState(button, true);
    
    fetch('<?php echo SITE_URL; ?>/api/download.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            action: 'download_project',
            project_id: projectId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Trigger file download
            window.open(data.download_url, '_blank');
            NeuralNexus.showNotification('Project download started!', 'success');
        } else {
            throw new Error(data.message);
        }
    })
    .catch(error => {
        NeuralNexus.showNotification(error.message || 'Download failed. Please try again.', 'danger');
    })
    .finally(() => {
        NeuralNexus.setLoadingState(button, false);
    });
}
</script>

<style>
.project-content {
    line-height: 1.8;
}

.project-content h1, .project-content h2, .project-content h3 {
    margin-top: 2rem;
    margin-bottom: 1rem;
}

.project-content p {
    margin-bottom: 1rem;
}

.project-content code {
    background: #f8f9fa;
    padding: 0.2rem 0.4rem;
    border-radius: 0.25rem;
    font-size: 0.875em;
}

.project-content pre {
    background: #f8f9fa;
    padding: 1rem;
    border-radius: 0.5rem;
    overflow-x: auto;
}
</style>
