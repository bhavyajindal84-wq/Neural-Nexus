<?php
/**
 * Admin Projects Management Section
 */

// Get projects with pagination
$page_num = max(1, intval($_GET['page_num'] ?? 1));
$items_per_page = ADMIN_ITEMS_PER_PAGE;
$offset = ($page_num - 1) * $items_per_page;

$search = sanitize($_GET['search'] ?? '');
$category_filter = sanitize($_GET['category'] ?? '');
$status_filter = sanitize($_GET['status'] ?? '');
$difficulty_filter = sanitize($_GET['difficulty'] ?? '');

try {
    $db = getDB();
    
    // Get categories for filter
    $categories = $db->query("
        SELECT id, name FROM categories 
        WHERE status = 'active' 
        ORDER BY name
    ")->fetchAll();
    
    // Build WHERE clause
    $where_conditions = ["1=1"];
    $params = [];
    
    if ($search) {
        $where_conditions[] = "(p.title LIKE ? OR p.description LIKE ? OR p.content LIKE ?)";
        $search_param = "%{$search}%";
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
    }
    
    if ($category_filter) {
        $where_conditions[] = "p.category_id = ?";
        $params[] = $category_filter;
    }
    
    if ($status_filter) {
        $where_conditions[] = "p.status = ?";
        $params[] = $status_filter;
    }
    
    if ($difficulty_filter) {
        $where_conditions[] = "p.difficulty = ?";
        $params[] = $difficulty_filter;
    }
    
    $where_clause = implode(' AND ', $where_conditions);
    
    // Get total count
    $count_sql = "
        SELECT COUNT(*) 
        FROM projects p 
        LEFT JOIN categories cat ON p.category_id = cat.id 
        WHERE {$where_clause}
    ";
    $count_stmt = $db->prepare($count_sql);
    $count_stmt->execute($params);
    $total_projects = $count_stmt->fetchColumn();
    $total_pages = ceil($total_projects / $items_per_page);
    
    // Get projects
    $projects_sql = "
        SELECT p.*, cat.name as category_name, cat.color as category_color
        FROM projects p 
        LEFT JOIN categories cat ON p.category_id = cat.id
        WHERE {$where_clause}
        ORDER BY p.created_at DESC
        LIMIT {$items_per_page} OFFSET {$offset}
    ";
    $projects_stmt = $db->prepare($projects_sql);
    $projects_stmt->execute($params);
    $projects = $projects_stmt->fetchAll();
    
} catch (Exception $e) {
    $projects = [];
    $categories = [];
    $total_projects = 0;
    $total_pages = 0;
}
?>

<!-- Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h3 mb-1">Projects Management</h2>
        <p class="text-muted mb-0">Manage AI & Robotics projects and resources</p>
    </div>
    <div class="d-flex gap-2">
        <button class="btn btn-outline-primary" onclick="toggleQuickAddProject()">
            <i class="fas fa-edit me-2"></i>
            Quick Add
        </button>
        <button class="btn btn-primary" data-mdb-toggle="modal" data-mdb-target="#addProjectModal">
            <i class="fas fa-plus me-2"></i>
            Add Project
        </button>
    </div>
</div>

<!-- Quick Add Form (Initially Hidden) -->
<div class="card mb-4" id="quickAddProjectForm" style="display: none;">
    <div class="card-header">
        <h6 class="mb-0">
            <i class="fas fa-edit me-2"></i>
            Quick Add Project
        </h6>
    </div>
    <div class="card-body">
        <form id="quickProjectForm">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="quickProjectTitle" class="form-label">Title *</label>
                    <input type="text" class="form-control" id="quickProjectTitle" name="title" required 
                           placeholder="Enter project title...">
                </div>
                <div class="col-md-3">
                    <label for="quickProjectCategory" class="form-label">Category</label>
                    <select class="form-select" id="quickProjectCategory" name="category_id">
                        <option value="">Select Category</option>
                        <?php foreach ($categories as $category): ?>
                        <option value="<?php echo $category['id']; ?>"><?php echo sanitize($category['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="quickProjectDifficulty" class="form-label">Difficulty</label>
                    <select class="form-select" id="quickProjectDifficulty" name="difficulty">
                        <option value="beginner">Beginner</option>
                        <option value="intermediate">Intermediate</option>
                        <option value="advanced">Advanced</option>
                    </select>
                </div>
                <div class="col-12">
                    <label for="quickProjectDescription" class="form-label">Description</label>
                    <textarea class="form-control" id="quickProjectDescription" name="description" rows="2" 
                              placeholder="Brief project description..."></textarea>
                </div>
                <div class="col-12">
                    <label for="quickProjectContent" class="form-label">Content *</label>
                    <textarea class="form-control" id="quickProjectContent" name="content" rows="6" 
                              placeholder="Project details, code, and documentation..." required></textarea>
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
                        <button type="button" class="btn btn-secondary" onclick="toggleQuickAddProject()">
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
            <input type="hidden" name="section" value="projects">
            
            <div class="col-md-3">
                <label for="search" class="form-label">Search Projects</label>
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
                <label for="difficulty" class="form-label">Difficulty</label>
                <select class="form-select" id="difficulty" name="difficulty">
                    <option value="">All Levels</option>
                    <option value="beginner" <?php echo $difficulty_filter === 'beginner' ? 'selected' : ''; ?>>Beginner</option>
                    <option value="intermediate" <?php echo $difficulty_filter === 'intermediate' ? 'selected' : ''; ?>>Intermediate</option>
                    <option value="advanced" <?php echo $difficulty_filter === 'advanced' ? 'selected' : ''; ?>>Advanced</option>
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
                <a href="?section=projects" class="btn btn-outline-secondary">
                    <i class="fas fa-times me-1"></i>
                    Clear
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Projects Table -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h6 class="mb-0">
            Projects List (<?php echo number_format($total_projects); ?> total)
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
        <?php if (!empty($projects)): ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Project</th>
                        <th>Category</th>
                        <th>Difficulty</th>
                        <th>Status</th>
                        <th>Downloads</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($projects as $project): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center">
                                <?php if ($project['image']): ?>
                                <img src="<?php echo UPLOADS_URL . '/projects/' . $project['image']; ?>" 
                                     class="rounded me-3" style="width: 50px; height: 50px; object-fit: cover;">
                                <?php else: ?>
                                <div class="bg-gradient rounded me-3 d-flex align-items-center justify-content-center text-white" 
                                     style="width: 50px; height: 50px;">
                                    <i class="fas fa-project-diagram"></i>
                                </div>
                                <?php endif; ?>
                                <div>
                                    <h6 class="mb-0"><?php echo sanitize(substr($project['title'], 0, 40)) . (strlen($project['title']) > 40 ? '...' : ''); ?></h6>
                                    <small class="text-muted">
                                        <?php echo sanitize(substr($project['description'], 0, 60)) . (strlen($project['description']) > 60 ? '...' : ''); ?>
                                    </small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <?php if ($project['category_name']): ?>
                            <span class="badge" style="background-color: <?php echo $project['category_color']; ?>">
                                <?php echo sanitize($project['category_name']); ?>
                            </span>
                            <?php else: ?>
                            <span class="text-muted">No Category</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge bg-<?php echo $project['difficulty'] === 'beginner' ? 'success' : ($project['difficulty'] === 'intermediate' ? 'warning' : 'danger'); ?>">
                                <?php echo ucfirst($project['difficulty']); ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge bg-<?php echo $project['status'] === 'published' ? 'success' : ($project['status'] === 'draft' ? 'warning' : 'secondary'); ?>">
                                <?php echo ucfirst($project['status']); ?>
                            </span>
                        </td>
                        <td>
                            <div class="text-center">
                                <strong><?php echo number_format($project['downloads'] ?? 0); ?></strong>
                                <br><small class="text-muted">downloads</small>
                            </div>
                        </td>
                        <td>
                            <small><?php echo date('M j, Y', strtotime($project['created_at'])); ?></small>
                            <br><small class="text-muted"><?php echo timeAgo($project['created_at']); ?></small>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <a href="<?php echo SITE_URL; ?>?page=project-detail&id=<?php echo $project['id']; ?>" 
                                   target="_blank" class="btn btn-outline-info" title="View Project">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <button class="btn btn-outline-primary" onclick="editProject(<?php echo $project['id']; ?>)" title="Edit Project">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn btn-outline-danger" onclick="deleteProject(<?php echo $project['id']; ?>)" title="Delete Project">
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
            <nav aria-label="Projects pagination">
                <ul class="pagination pagination-sm justify-content-center mb-0">
                    <!-- Previous -->
                    <li class="page-item <?php echo $page_num <= 1 ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?section=projects&page_num=<?php echo $page_num - 1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category_filter; ?>&status=<?php echo $status_filter; ?>&difficulty=<?php echo $difficulty_filter; ?>">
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
                        <a class="page-link" href="?section=projects&page_num=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category_filter; ?>&status=<?php echo $status_filter; ?>&difficulty=<?php echo $difficulty_filter; ?>">
                            <?php echo $i; ?>
                        </a>
                    </li>
                    <?php endfor; ?>
                    
                    <!-- Next -->
                    <li class="page-item <?php echo $page_num >= $total_pages ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?section=projects&page_num=<?php echo $page_num + 1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category_filter; ?>&status=<?php echo $status_filter; ?>&difficulty=<?php echo $difficulty_filter; ?>">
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
            <i class="fas fa-project-diagram fa-4x text-muted mb-3"></i>
            <h5>No Projects Found</h5>
            <p class="text-muted mb-4">
                <?php if ($search || $category_filter || $status_filter || $difficulty_filter): ?>
                    No projects match your current filters. Try adjusting your search criteria.
                <?php else: ?>
                    No projects have been created yet. Click "Add Project" to create your first project.
                <?php endif; ?>
            </p>
            <button class="btn btn-primary" data-mdb-toggle="modal" data-mdb-target="#addProjectModal">
                <i class="fas fa-plus me-2"></i>
                Add First Project
            </button>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add Project Modal -->
<div class="modal fade" id="addProjectModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Project</h5>
                <button type="button" class="btn-close" data-mdb-dismiss="modal"></button>
            </div>
            <form id="addProjectForm" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label for="projectTitle" class="form-label">Title *</label>
                            <input type="text" class="form-control" id="projectTitle" name="title" required 
                                   placeholder="Enter project title...">
                        </div>
                        <div class="col-md-4">
                            <label for="projectStatus" class="form-label">Status</label>
                            <select class="form-select" id="projectStatus" name="status">
                                <option value="draft" selected>Draft</option>
                                <option value="published">Published</option>
                                <option value="archived">Archived</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="projectCategory" class="form-label">Category</label>
                            <select class="form-select" id="projectCategory" name="category_id">
                                <option value="">Select Category (Optional)</option>
                                <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>"><?php echo sanitize($category['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="projectDifficulty" class="form-label">Difficulty</label>
                            <select class="form-select" id="projectDifficulty" name="difficulty">
                                <option value="beginner" selected>Beginner</option>
                                <option value="intermediate">Intermediate</option>
                                <option value="advanced">Advanced</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="projectTech" class="form-label">Technologies</label>
                            <input type="text" class="form-control" id="projectTech" name="technologies" 
                                   placeholder="e.g., Python, TensorFlow, OpenCV">
                            <small class="text-muted">Comma-separated list</small>
                        </div>
                        <div class="col-12">
                            <label for="projectDescription" class="form-label">Description</label>
                            <textarea class="form-control" id="projectDescription" name="description" rows="3" 
                                      placeholder="Brief description of the project..."></textarea>
                        </div>
                        <div class="col-12">
                            <label for="projectContent" class="form-label">Content *</label>
                            <textarea class="form-control" id="projectContent" name="content" rows="10" 
                                      placeholder="Project documentation, code examples, and detailed information..." required></textarea>
                            <small class="text-muted">You can use HTML tags for formatting</small>
                        </div>
                        <div class="col-md-4">
                            <label for="projectImage" class="form-label">Project Image</label>
                            <input type="file" class="form-control" id="projectImage" name="image" accept="image/*">
                            <small class="text-muted">Supported formats: JPG, PNG, GIF, WebP. Max size: 5MB</small>
                        </div>
                        <div class="col-md-4">
                            <label for="projectFile" class="form-label">Project Files (ZIP)</label>
                            <input type="file" class="form-control" id="projectFile" name="file_path" accept=".zip,.rar,.tar.gz">
                            <small class="text-muted">Upload project files as ZIP archive</small>
                        </div>
                        <div class="col-md-4">
                            <label for="projectGithub" class="form-label">GitHub URL</label>
                            <input type="url" class="form-control" id="projectGithub" name="github_url" 
                                   placeholder="https://github.com/username/project">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-mdb-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="saveProjectBtn">
                        <i class="fas fa-save me-2"></i>
                        Save Project
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Toggle quick add form
function toggleQuickAddProject() {
    const quickForm = document.getElementById('quickAddProjectForm');
    if (quickForm.style.display === 'none') {
        quickForm.style.display = 'block';
        document.getElementById('quickProjectTitle').focus();
    } else {
        quickForm.style.display = 'none';
        document.getElementById('quickProjectForm').reset();
    }
}

// Project management functions
function editProject(id) {
    // Fetch project data and populate edit modal
    fetch(`api/projects.php?action=get&id=${id}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const project = data.project;
                // TODO: Populate edit modal with project data
                alert('Edit project modal will be implemented next. Project data loaded successfully.');
            } else {
                throw new Error(data.message);
            }
        })
        .catch(error => {
            NeuralNexus.showNotification('Failed to load project: ' + error.message, 'danger');
        });
}

function deleteProject(id) {
    if (confirm('Are you sure you want to delete this project? This action cannot be undone.')) {
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('project_id', id);
        
        fetch('api/projects.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                NeuralNexus.showNotification(data.message, 'success');
                location.reload();
            } else {
                throw new Error(data.message);
            }
        })
        .catch(error => {
            NeuralNexus.showNotification(error.message || 'Failed to delete project', 'danger');
        });
    }
}

// Quick form submission
document.getElementById('quickProjectForm').addEventListener('submit', function(e) {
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
    
    fetch('api/projects.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            clickedButton.innerHTML = '<i class="fas fa-check me-2"></i>Saved!';
            clickedButton.classList.add('btn-success');
            
            setTimeout(() => {
                NeuralNexus.showNotification(data.message, 'success');
                location.reload();
            }, 1000);
        } else {
            throw new Error(data.message);
        }
    })
    .catch(error => {
        NeuralNexus.showNotification(error.message || 'Failed to create project', 'danger');
        clickedButton.disabled = false;
        clickedButton.innerHTML = originalText;
    });
});

// Full form submission
document.getElementById('addProjectForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const saveBtn = document.getElementById('saveProjectBtn');
    const originalText = saveBtn.innerHTML;
    
    // Show loading state
    saveBtn.disabled = true;
    saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Saving...';
    
    const formData = new FormData(this);
    formData.append('action', 'create');
    
    fetch('api/projects.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            saveBtn.innerHTML = '<i class="fas fa-check me-2"></i>Saved!';
            saveBtn.classList.remove('btn-primary');
            saveBtn.classList.add('btn-success');
            
            setTimeout(() => {
                NeuralNexus.showNotification(data.message, 'success');
                const modal = mdb.Modal.getInstance(document.getElementById('addProjectModal'));
                modal.hide();
                location.reload();
            }, 1000);
        } else {
            throw new Error(data.message);
        }
    })
    .catch(error => {
        NeuralNexus.showNotification(error.message || 'Failed to create project', 'danger');
    })
    .finally(() => {
        saveBtn.disabled = false;
        saveBtn.innerHTML = originalText;
        saveBtn.classList.remove('btn-success');
        saveBtn.classList.add('btn-primary');
    });
});
</script>
