<?php
/**
 * Admin Categories Management Section
 */

// Get categories from database
try {
    $db = getDB();
    $categories = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();
} catch (Exception $e) {
    $categories = [];
}
?>

<!-- Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h3 mb-1">Categories Management</h2>
        <p class="text-muted mb-0">Manage content categories and organization</p>
    </div>
    <div>
        <button class="btn btn-info" data-mdb-toggle="modal" data-mdb-target="#addCategoryModal">
            <i class="fas fa-plus me-2"></i>
            Add Category
        </button>
    </div>
</div>

<!-- Categories List -->
<div class="card">
    <div class="card-header">
        <h6 class="mb-0">
            <i class="fas fa-tags me-2 text-primary"></i>
            Categories (<?php echo count($categories); ?>)
        </h6>
    </div>
    <div class="card-body p-0">
        <?php if (!empty($categories)): ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Category</th>
                        <th>Slug</th>
                        <th>Description</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $category): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="me-3">
                                    <i class="<?php echo $category['icon']; ?>" 
                                       style="color: <?php echo $category['color']; ?>; font-size: 1.5rem;"></i>
                                </div>
                                <div>
                                    <h6 class="mb-0"><?php echo sanitize($category['name']); ?></h6>
                                    <span class="badge" style="background-color: <?php echo $category['color']; ?>20; color: <?php echo $category['color']; ?>;">
                                        <?php echo sanitize($category['name']); ?>
                                    </span>
                                </div>
                            </div>
                        </td>
                        <td>
                            <code><?php echo sanitize($category['slug']); ?></code>
                        </td>
                        <td>
                            <small><?php echo sanitize(substr($category['description'], 0, 50)) . '...'; ?></small>
                        </td>
                        <td>
                            <span class="badge bg-<?php echo $category['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                <?php echo ucfirst($category['status']); ?>
                            </span>
                        </td>
                        <td>
                            <small><?php echo date('M j, Y', strtotime($category['created_at'])); ?></small>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <button class="btn btn-outline-primary" onclick="editCategory(<?php echo $category['id']; ?>)">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn btn-outline-danger" onclick="deleteCategory(<?php echo $category['id']; ?>)">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="text-center py-5">
            <i class="fas fa-tags fa-3x text-muted mb-3"></i>
            <h5>No Categories Found</h5>
            <p class="text-muted mb-4">Start by creating your first category.</p>
            <button class="btn btn-info" data-mdb-toggle="modal" data-mdb-target="#addCategoryModal">
                <i class="fas fa-plus me-2"></i>
                Add First Category
            </button>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add Category Modal -->
<div class="modal fade" id="addCategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Category</h5>
                <button type="button" class="btn-close" data-mdb-dismiss="modal"></button>
            </div>
            <form id="addCategoryForm">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="categoryName" class="form-label">Category Name</label>
                        <input type="text" class="form-control" id="categoryName" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="categorySlug" class="form-label">Slug</label>
                        <input type="text" class="form-control" id="categorySlug" name="slug" required>
                        <small class="text-muted">URL-friendly version (auto-generated from name)</small>
                    </div>
                    <div class="mb-3">
                        <label for="categoryDescription" class="form-label">Description</label>
                        <textarea class="form-control" id="categoryDescription" name="description" rows="3"></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="categoryIcon" class="form-label">Icon (Font Awesome)</label>
                            <input type="text" class="form-control" id="categoryIcon" name="icon" 
                                   placeholder="fas fa-brain" value="fas fa-tag">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="categoryColor" class="form-label">Color</label>
                            <input type="color" class="form-control" id="categoryColor" name="color" value="#007bff">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="categoryStatus" class="form-label">Status</label>
                        <select class="form-select" id="categoryStatus" name="status">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-mdb-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-info">Add Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Category Modal -->
<div class="modal fade" id="editCategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-edit me-2"></i>
                    Edit Category
                </h5>
                <button type="button" class="btn-close" data-mdb-dismiss="modal"></button>
            </div>
            <form id="editCategoryForm">
                <div class="modal-body">
                    <input type="hidden" id="editCategoryId" name="category_id">
                    
                    <div class="mb-3">
                        <label for="editCategoryName" class="form-label">Name</label>
                        <input type="text" class="form-control" id="editCategoryName" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="editCategorySlug" class="form-label">Slug</label>
                        <input type="text" class="form-control" id="editCategorySlug" name="slug" required>
                    </div>
                    <div class="mb-3">
                        <label for="editCategoryDescription" class="form-label">Description</label>
                        <textarea class="form-control" id="editCategoryDescription" name="description" rows="3"></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="editCategoryIcon" class="form-label">Icon (Font Awesome)</label>
                            <input type="text" class="form-control" id="editCategoryIcon" name="icon" 
                                   placeholder="fas fa-brain" value="fas fa-tag">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="editCategoryColor" class="form-label">Color</label>
                            <input type="color" class="form-control" id="editCategoryColor" name="color" value="#007bff">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="editCategoryStatus" class="form-label">Status</label>
                        <select class="form-select" id="editCategoryStatus" name="status">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-mdb-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Auto-generate slug from name
document.getElementById('categoryName').addEventListener('input', function() {
    const name = this.value;
    const slug = name.toLowerCase()
        .replace(/[^a-z0-9 -]/g, '')
        .replace(/\s+/g, '-')
        .replace(/-+/g, '-')
        .trim('-');
    document.getElementById('categorySlug').value = slug;
});

// Add category form
document.getElementById('addCategoryForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    formData.append('action', 'add_category');
    
    fetch('<?php echo SITE_URL; ?>/admin/api/categories.php', {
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
        NeuralNexus.showNotification(error.message || 'Failed to add category', 'danger');
    });
});

// Edit category form
document.getElementById('editCategoryForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    formData.append('action', 'update_category');
    
    fetch('<?php echo SITE_URL; ?>/admin/api/categories.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            NeuralNexus.showNotification(data.message, 'success');
            const modal = mdb.Modal.getInstance(document.getElementById('editCategoryModal'));
            modal.hide();
            location.reload();
        } else {
            throw new Error(data.message);
        }
    })
    .catch(error => {
        NeuralNexus.showNotification(error.message || 'Failed to update category', 'danger');
    });
});

function editCategory(categoryId) {
    // Fetch category data and populate edit modal
    fetch(`api/categories.php?action=get&id=${categoryId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const category = data.category;
                document.getElementById('editCategoryId').value = category.id;
                document.getElementById('editCategoryName').value = category.name;
                document.getElementById('editCategorySlug').value = category.slug;
                document.getElementById('editCategoryDescription').value = category.description || '';
                document.getElementById('editCategoryIcon').value = category.icon || 'fas fa-tag';
                document.getElementById('editCategoryColor').value = category.color || '#007bff';
                document.getElementById('editCategoryStatus').value = category.status;
                
                // Show edit modal
                const modal = new mdb.Modal(document.getElementById('editCategoryModal'));
                modal.show();
            } else {
                throw new Error(data.message);
            }
        })
        .catch(error => {
            NeuralNexus.showNotification('Failed to load category: ' + error.message, 'danger');
        });
}

function deleteCategory(categoryId) {
    if (confirm('Are you sure you want to delete this category?')) {
        const formData = new FormData();
        formData.append('action', 'delete_category');
        formData.append('category_id', categoryId);
        
        fetch('<?php echo SITE_URL; ?>/admin/api/categories.php', {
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
            NeuralNexus.showNotification(error.message || 'Failed to delete category', 'danger');
        });
    }
}
</script>
