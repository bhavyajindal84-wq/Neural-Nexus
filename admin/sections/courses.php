<?php
/**
 * Admin Courses Management Section
 */

// Get courses with pagination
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
        $where_conditions[] = "(c.title LIKE ? OR c.description LIKE ? OR c.content LIKE ?)";
        $search_param = "%{$search}%";
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
    }
    
    if ($category_filter) {
        $where_conditions[] = "c.category_id = ?";
        $params[] = $category_filter;
    }
    
    if ($status_filter) {
        $where_conditions[] = "c.status = ?";
        $params[] = $status_filter;
    }
    
    if ($difficulty_filter) {
        $where_conditions[] = "c.difficulty = ?";
        $params[] = $difficulty_filter;
    }
    
    $where_clause = implode(' AND ', $where_conditions);
    
    // Get total count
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
        SELECT c.*, cat.name as category_name, cat.color as category_color
        FROM courses c 
        LEFT JOIN categories cat ON c.category_id = cat.id
        WHERE {$where_clause}
        ORDER BY c.created_at DESC
        LIMIT {$items_per_page} OFFSET {$offset}
    ";
    $courses_stmt = $db->prepare($courses_sql);
    $courses_stmt->execute($params);
    $courses = $courses_stmt->fetchAll();
    
} catch (Exception $e) {
    $courses = [];
    $categories = [];
    $total_courses = 0;
    $total_pages = 0;
}
?>

<!-- Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h3 mb-1">Courses Management</h2>
        <p class="text-muted mb-0">Manage learning courses and educational content</p>
    </div>
    <div class="d-flex gap-2">
        <button class="btn btn-outline-success" onclick="toggleQuickAddCourse()">
            <i class="fas fa-edit me-2"></i>
            Quick Add
        </button>
        <button class="btn btn-success" data-mdb-toggle="modal" data-mdb-target="#addCourseModal">
            <i class="fas fa-plus me-2"></i>
            Add Course
        </button>
    </div>
</div>

<!-- Quick Add Form (Initially Hidden) -->
<div class="card mb-4" id="quickAddCourseForm" style="display: none;">
    <div class="card-header">
        <h6 class="mb-0">
            <i class="fas fa-edit me-2"></i>
            Quick Add Course
        </h6>
    </div>
    <div class="card-body">
        <form id="quickCourseForm">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="quickCourseTitle" class="form-label">Title *</label>
                    <input type="text" class="form-control" id="quickCourseTitle" name="title" required 
                           placeholder="Enter course title...">
                </div>
                <div class="col-md-3">
                    <label for="quickCourseCategory" class="form-label">Category</label>
                    <select class="form-select" id="quickCourseCategory" name="category_id">
                        <option value="">Select Category</option>
                        <?php foreach ($categories as $category): ?>
                        <option value="<?php echo $category['id']; ?>"><?php echo sanitize($category['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="quickCourseDifficulty" class="form-label">Difficulty</label>
                    <select class="form-select" id="quickCourseDifficulty" name="difficulty">
                        <option value="beginner">Beginner</option>
                        <option value="intermediate">Intermediate</option>
                        <option value="advanced">Advanced</option>
                    </select>
                </div>
                <div class="col-12">
                    <label for="quickCourseDescription" class="form-label">Description</label>
                    <textarea class="form-control" id="quickCourseDescription" name="description" rows="2" 
                              placeholder="Brief course description..."></textarea>
                </div>
                <div class="col-12">
                    <label for="quickCourseContent" class="form-label">Content *</label>
                    <textarea class="form-control" id="quickCourseContent" name="content" rows="6" 
                              placeholder="Course content and curriculum..." required></textarea>
                </div>
                <div class="col-12">
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-success" name="status" value="draft">
                            <i class="fas fa-save me-2"></i>
                            Save as Draft
                        </button>
                        <button type="submit" class="btn btn-primary" name="status" value="published">
                            <i class="fas fa-globe me-2"></i>
                            Publish Now
                        </button>
                        <button type="button" class="btn btn-secondary" onclick="toggleQuickAddCourse()">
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
            <input type="hidden" name="section" value="courses">
            
            <div class="col-md-3">
                <label for="search" class="form-label">Search Courses</label>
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
                <a href="?section=courses" class="btn btn-outline-secondary">
                    <i class="fas fa-times me-1"></i>
                    Clear
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Courses Table -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h6 class="mb-0">
            Courses List (<?php echo number_format($total_courses); ?> total)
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
        <?php if (!empty($courses)): ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Course</th>
                        <th>Category</th>
                        <th>Difficulty</th>
                        <th>Status</th>
                        <th>Price</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($courses as $course): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center">
                                <?php if ($course['thumbnail']): ?>
                                <img src="<?php echo UPLOADS_URL . '/courses/' . $course['thumbnail']; ?>" 
                                     class="rounded me-3" style="width: 50px; height: 50px; object-fit: cover;">
                                <?php else: ?>
                                <div class="bg-gradient rounded me-3 d-flex align-items-center justify-content-center text-white" 
                                     style="width: 50px; height: 50px;">
                                    <i class="fas fa-graduation-cap"></i>
                                </div>
                                <?php endif; ?>
                                <div>
                                    <h6 class="mb-0"><?php echo sanitize(substr($course['title'], 0, 40)) . (strlen($course['title']) > 40 ? '...' : ''); ?></h6>
                                    <small class="text-muted">
                                        <?php echo sanitize(substr($course['description'], 0, 60)) . (strlen($course['description']) > 60 ? '...' : ''); ?>
                                    </small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <?php if ($course['category_name']): ?>
                            <span class="badge" style="background-color: <?php echo $course['category_color']; ?>">
                                <?php echo sanitize($course['category_name']); ?>
                            </span>
                            <?php else: ?>
                            <span class="text-muted">No Category</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge bg-<?php echo $course['difficulty'] === 'beginner' ? 'success' : ($course['difficulty'] === 'intermediate' ? 'warning' : 'danger'); ?>">
                                <?php echo ucfirst($course['difficulty']); ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge bg-<?php echo $course['status'] === 'published' ? 'success' : ($course['status'] === 'draft' ? 'warning' : 'secondary'); ?>">
                                <?php echo ucfirst($course['status']); ?>
                            </span>
                        </td>
                        <td>
                            <strong><?php echo $course['price'] > 0 ? CURRENCY_SYMBOL . number_format($course['price'], 2) : 'Free'; ?></strong>
                        </td>
                        <td>
                            <small><?php echo date('M j, Y', strtotime($course['created_at'])); ?></small>
                            <br><small class="text-muted"><?php echo timeAgo($course['created_at']); ?></small>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <a href="<?php echo SITE_URL; ?>?page=course-detail&id=<?php echo $course['id']; ?>" 
                                   target="_blank" class="btn btn-outline-info" title="View Course">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <button class="btn btn-outline-primary" onclick="editCourse(<?php echo $course['id']; ?>)" title="Edit Course">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn btn-outline-danger" onclick="deleteCourse(<?php echo $course['id']; ?>)" title="Delete Course">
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
            <nav aria-label="Courses pagination">
                <ul class="pagination pagination-sm justify-content-center mb-0">
                    <!-- Previous -->
                    <li class="page-item <?php echo $page_num <= 1 ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?section=courses&page_num=<?php echo $page_num - 1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category_filter; ?>&status=<?php echo $status_filter; ?>&difficulty=<?php echo $difficulty_filter; ?>">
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
                        <a class="page-link" href="?section=courses&page_num=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category_filter; ?>&status=<?php echo $status_filter; ?>&difficulty=<?php echo $difficulty_filter; ?>">
                            <?php echo $i; ?>
                        </a>
                    </li>
                    <?php endfor; ?>
                    
                    <!-- Next -->
                    <li class="page-item <?php echo $page_num >= $total_pages ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?section=courses&page_num=<?php echo $page_num + 1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category_filter; ?>&status=<?php echo $status_filter; ?>&difficulty=<?php echo $difficulty_filter; ?>">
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
            <i class="fas fa-graduation-cap fa-4x text-muted mb-3"></i>
            <h5>No Courses Found</h5>
            <p class="text-muted mb-4">
                <?php if ($search || $category_filter || $status_filter || $difficulty_filter): ?>
                    No courses match your current filters. Try adjusting your search criteria.
                <?php else: ?>
                    No courses have been created yet. Click "Add Course" to create your first course.
                <?php endif; ?>
            </p>
            <button class="btn btn-success" data-mdb-toggle="modal" data-mdb-target="#addCourseModal">
                <i class="fas fa-plus me-2"></i>
                Add First Course
            </button>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add Course Modal -->
<div class="modal fade" id="addCourseModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Course</h5>
                <button type="button" class="btn-close" data-mdb-dismiss="modal"></button>
            </div>
            <form id="addCourseForm" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label for="courseTitle" class="form-label">Title *</label>
                            <input type="text" class="form-control" id="courseTitle" name="title" required 
                                   placeholder="Enter course title...">
                        </div>
                        <div class="col-md-4">
                            <label for="courseStatus" class="form-label">Status</label>
                            <select class="form-select" id="courseStatus" name="status">
                                <option value="draft" selected>Draft</option>
                                <option value="published">Published</option>
                                <option value="archived">Archived</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="courseCategory" class="form-label">Category</label>
                            <select class="form-select" id="courseCategory" name="category_id">
                                <option value="">Select Category (Optional)</option>
                                <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>"><?php echo sanitize($category['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="courseDifficulty" class="form-label">Difficulty</label>
                            <select class="form-select" id="courseDifficulty" name="difficulty">
                                <option value="beginner" selected>Beginner</option>
                                <option value="intermediate">Intermediate</option>
                                <option value="advanced">Advanced</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="coursePrice" class="form-label">Price</label>
                            <input type="number" class="form-control" id="coursePrice" name="price" min="0" step="0.01" 
                                   placeholder="0.00" value="0">
                            <small class="text-muted">Set to 0 for free courses</small>
                        </div>
                        <div class="col-12">
                            <label for="courseDescription" class="form-label">Description</label>
                            <textarea class="form-control" id="courseDescription" name="description" rows="3" 
                                      placeholder="Brief description of the course..."></textarea>
                        </div>
                        <div class="col-12">
                            <label for="courseContent" class="form-label">Content *</label>
                            <textarea class="form-control" id="courseContent" name="content" rows="10" 
                                      placeholder="Course curriculum, lessons, and detailed content..." required></textarea>
                            <small class="text-muted">You can use HTML tags for formatting</small>
                        </div>
                        <div class="col-md-6">
                            <label for="courseThumbnail" class="form-label">Thumbnail Image</label>
                            <input type="file" class="form-control" id="courseThumbnail" name="thumbnail" accept="image/*">
                            <small class="text-muted">Supported formats: JPG, PNG, GIF, WebP. Max size: 5MB</small>
                        </div>
                        <div class="col-md-6">
                            <label for="courseDuration" class="form-label">Duration (hours)</label>
                            <input type="number" class="form-control" id="courseDuration" name="duration" min="1" 
                                   placeholder="e.g., 40" value="1">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-mdb-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success" id="saveCourseBtn">
                        <i class="fas fa-save me-2"></i>
                        Save Course
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Toggle quick add form
function toggleQuickAddCourse() {
    const quickForm = document.getElementById('quickAddCourseForm');
    if (quickForm.style.display === 'none') {
        quickForm.style.display = 'block';
        document.getElementById('quickCourseTitle').focus();
    } else {
        quickForm.style.display = 'none';
        document.getElementById('quickCourseForm').reset();
    }
}

// Course management functions
function editCourse(id) {
    // Fetch course data and populate edit modal
    fetch(`<?php echo SITE_URL; ?>/admin/api/courses.php?action=get&id=${id}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const course = data.course;
                // TODO: Populate edit modal with course data
                alert('Edit course modal will be implemented next. Course data loaded successfully.');
            } else {
                throw new Error(data.message);
            }
        })
        .catch(error => {
            NeuralNexus.showNotification('Failed to load course: ' + error.message, 'danger');
        });
}

function deleteCourse(id) {
    if (confirm('Are you sure you want to delete this course? This action cannot be undone.')) {
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('course_id', id);
        
        fetch('<?php echo SITE_URL; ?>/admin/api/courses.php', {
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
            NeuralNexus.showNotification(error.message || 'Failed to delete course', 'danger');
        });
    }
}

// Quick form submission
document.getElementById('quickCourseForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    console.log('Quick course form submitted'); // Debug log
    
    const clickedButton = e.submitter;
    const status = clickedButton.getAttribute('value') || 'draft';
    
    // Show loading state
    clickedButton.disabled = true;
    const originalText = clickedButton.innerHTML;
    clickedButton.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Saving...';
    
    const formData = new FormData(this);
    formData.append('action', 'create');
    formData.append('status', status);
    
    fetch('<?php echo SITE_URL; ?>/admin/api/courses.php', {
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
        NeuralNexus.showNotification(error.message || 'Failed to create course', 'danger');
        clickedButton.disabled = false;
        clickedButton.innerHTML = originalText;
    });
});

// Full form submission
document.getElementById('addCourseForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    console.log('Full course form submitted'); // Debug log
    
    const saveBtn = document.getElementById('saveCourseBtn');
    const originalText = saveBtn.innerHTML;
    
    // Show loading state
    saveBtn.disabled = true;
    saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Saving...';
    
    const formData = new FormData(this);
    formData.append('action', 'create');
    
    fetch('<?php echo SITE_URL; ?>/admin/api/courses.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            saveBtn.innerHTML = '<i class="fas fa-check me-2"></i>Saved!';
            saveBtn.classList.remove('btn-success');
            saveBtn.classList.add('btn-success');
            
            setTimeout(() => {
                NeuralNexus.showNotification(data.message, 'success');
                const modal = mdb.Modal.getInstance(document.getElementById('addCourseModal'));
                modal.hide();
                location.reload();
            }, 1000);
        } else {
            throw new Error(data.message);
        }
    })
    .catch(error => {
        NeuralNexus.showNotification(error.message || 'Failed to create course', 'danger');
    })
    .finally(() => {
        saveBtn.disabled = false;
        saveBtn.innerHTML = originalText;
        saveBtn.classList.remove('btn-success');
        saveBtn.classList.add('btn-success');
    });
});
</script>
