<?php
/**
 * Neural Nexus - User Profile Page
 */

$page_title = "My Profile";
$page_description = "Manage your Neural Nexus account settings and profile information.";

// Ensure user is logged in
if (!isLoggedIn()) {
    redirect(SITE_URL . '?page=login&redirect=' . urlencode($_SERVER['REQUEST_URI']));
}

$current_user = getCurrentUser();

// Get user profile and settings
try {
    $db = getDB();
    
    // Get user profile data
    $profile_stmt = $db->prepare("SELECT * FROM user_profiles WHERE user_id = ?");
    $profile_stmt->execute([$current_user['id']]);
    $user_profile = $profile_stmt->fetch() ?: [];
    
    // Get user settings
    $settings_stmt = $db->prepare("SELECT * FROM user_settings WHERE user_id = ?");
    $settings_stmt->execute([$current_user['id']]);
    $user_settings = $settings_stmt->fetch() ?: [];
    
    // Get user statistics
    $stats = [
        'courses_enrolled' => $db->prepare("SELECT COUNT(*) FROM enrollments WHERE user_id = ?")->execute([$current_user['id']]) ? $db->query("SELECT ROW_COUNT()")->fetchColumn() : 0,
        'courses_completed' => $db->prepare("SELECT COUNT(*) FROM enrollments WHERE user_id = ? AND status = 'completed'")->execute([$current_user['id']]) ? $db->query("SELECT ROW_COUNT()")->fetchColumn() : 0,
        'downloads_count' => $db->prepare("SELECT COUNT(*) FROM downloads WHERE user_id = ?")->execute([$current_user['id']]) ? $db->query("SELECT ROW_COUNT()")->fetchColumn() : 0,
        'certificates_count' => 0 // TODO: Implement certificates
    ];
    
} catch (Exception $e) {
    $user_profile = [];
    $user_settings = [];
    $stats = ['courses_enrolled' => 0, 'courses_completed' => 0, 'downloads_count' => 0, 'certificates_count' => 0];
}
?>

<div class="container py-5">
    <div class="row">
        <!-- Profile Sidebar -->
        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-body text-center">
                    <div class="profile-picture-container mb-3">
                        <?php if ($current_user['profile_picture']): ?>
                        <img src="<?php echo UPLOADS_URL . '/profiles/' . $current_user['profile_picture']; ?>" 
                             class="rounded-circle" id="profileImage" 
                             style="width: 120px; height: 120px; object-fit: cover;" 
                             alt="Profile Picture">
                        <?php else: ?>
                        <div class="bg-gradient rounded-circle mx-auto d-flex align-items-center justify-content-center text-white" 
                             id="profileImage" style="width: 120px; height: 120px; font-size: 3rem;">
                            <?php echo strtoupper(substr($current_user['name'], 0, 1)); ?>
                        </div>
                        <?php endif; ?>
                        
                        <div class="mt-2">
                            <button class="btn btn-sm btn-outline-primary" id="changePictureBtn">
                                <i class="fas fa-camera me-1"></i>
                                Change Picture
                            </button>
                            <input type="file" id="profilePictureInput" accept="image/*" style="display: none;">
                        </div>
                    </div>
                    
                    <h4 class="mb-1"><?php echo sanitize($current_user['name']); ?></h4>
                    <p class="text-muted mb-2"><?php echo sanitize($current_user['email']); ?></p>
                    
                    <?php if ($current_user['email_verified']): ?>
                    <span class="badge bg-success mb-3">
                        <i class="fas fa-check-circle me-1"></i>
                        Verified Account
                    </span>
                    <?php else: ?>
                    <span class="badge bg-warning mb-3">
                        <i class="fas fa-exclamation-triangle me-1"></i>
                        Unverified Account
                    </span>
                    <div class="mb-3">
                        <button class="btn btn-sm btn-warning" id="verifyEmailBtn">
                            Send Verification Email
                        </button>
                    </div>
                    <?php endif; ?>
                    
                    <p class="small text-muted">
                        Member since <?php echo date('F Y', strtotime($current_user['created_at'])); ?>
                    </p>
                </div>
            </div>
            
            <!-- Quick Stats -->
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">
                        <i class="fas fa-chart-bar me-2 text-primary"></i>
                        Quick Stats
                    </h6>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-6 mb-3">
                            <div class="border-end">
                                <h4 class="mb-0 text-primary"><?php echo number_format($stats['courses_enrolled']); ?></h4>
                                <small class="text-muted">Courses</small>
                            </div>
                        </div>
                        <div class="col-6 mb-3">
                            <h4 class="mb-0 text-success"><?php echo number_format($stats['courses_completed']); ?></h4>
                            <small class="text-muted">Completed</small>
                        </div>
                        <div class="col-6">
                            <div class="border-end">
                                <h4 class="mb-0 text-info"><?php echo number_format($stats['downloads_count']); ?></h4>
                                <small class="text-muted">Downloads</small>
                            </div>
                        </div>
                        <div class="col-6">
                            <h4 class="mb-0 text-warning"><?php echo number_format($stats['certificates_count']); ?></h4>
                            <small class="text-muted">Certificates</small>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Recent Activity -->
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">
                        <i class="fas fa-clock me-2 text-primary"></i>
                        Recent Activity
                    </h6>
                </div>
                <div class="card-body">
                    <?php
                    try {
                        $activity_stmt = $db->prepare("
                            SELECT activity_type, activity_data, created_at 
                            FROM user_activity 
                            WHERE user_id = ? 
                            ORDER BY created_at DESC 
                            LIMIT 5
                        ");
                        $activity_stmt->execute([$current_user['id']]);
                        $activities = $activity_stmt->fetchAll();
                        
                        if (!empty($activities)):
                    ?>
                    <div class="timeline">
                        <?php foreach ($activities as $activity): ?>
                        <div class="timeline-item">
                            <div class="timeline-marker"></div>
                            <div class="timeline-content">
                                <h6 class="timeline-title">
                                    <?php
                                    switch ($activity['activity_type']) {
                                        case 'login': echo '<i class="fas fa-sign-in-alt text-success"></i> Logged in'; break;
                                        case 'profile_update': echo '<i class="fas fa-user-edit text-info"></i> Updated profile'; break;
                                        case 'course_enrollment': echo '<i class="fas fa-graduation-cap text-primary"></i> Enrolled in course'; break;
                                        case 'project_download': echo '<i class="fas fa-download text-warning"></i> Downloaded project'; break;
                                        case 'article_view': echo '<i class="fas fa-eye text-secondary"></i> Viewed article'; break;
                                        default: echo '<i class="fas fa-info-circle"></i> ' . ucfirst(str_replace('_', ' ', $activity['activity_type']));
                                    }
                                    ?>
                                </h6>
                                <small class="text-muted"><?php echo timeAgo($activity['created_at']); ?></small>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <div class="text-center py-3">
                        <i class="fas fa-history fa-2x text-muted mb-2"></i>
                        <p class="text-muted">No recent activity</p>
                    </div>
                    <?php endif; ?>
                    <?php } catch (Exception $e) { ?>
                    <div class="text-center py-3">
                        <i class="fas fa-exclamation-triangle fa-2x text-warning mb-2"></i>
                        <p class="text-muted">Unable to load activity</p>
                    </div>
                    <?php } ?>
                </div>
            </div>
        </div>
        
        <!-- Profile Content -->
        <div class="col-lg-8">
            <!-- Profile Settings -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-user-edit me-2 text-primary"></i>
                        Profile Information
                    </h5>
                </div>
                <div class="card-body">
                    <form id="profileForm" class="needs-validation" novalidate>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="name" class="form-label">Full Name</label>
                                <input type="text" class="form-control" id="name" name="name" 
                                       value="<?php echo sanitize($current_user['name']); ?>" required>
                                <div class="invalid-feedback">
                                    Please provide your name.
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Email Address</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo sanitize($current_user['email']); ?>" required>
                                <div class="invalid-feedback">
                                    Please provide a valid email address.
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="bio" class="form-label">Bio (Optional)</label>
                            <textarea class="form-control" id="bio" name="bio" rows="3" 
                                      placeholder="Tell us about yourself..."><?php echo sanitize($user_profile['bio'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="location" class="form-label">Location (Optional)</label>
                                <input type="text" class="form-control" id="location" name="location" 
                                       placeholder="City, Country" value="<?php echo sanitize($user_profile['location'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="website" class="form-label">Website (Optional)</label>
                                <input type="url" class="form-control" id="website" name="website" 
                                       placeholder="https://yourwebsite.com" value="<?php echo sanitize($user_profile['website'] ?? ''); ?>">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="phone" class="form-label">Phone (Optional)</label>
                                <input type="tel" class="form-control" id="phone" name="phone" 
                                       placeholder="+1 (555) 123-4567" value="<?php echo sanitize($user_profile['phone'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="occupation" class="form-label">Occupation (Optional)</label>
                                <input type="text" class="form-control" id="occupation" name="occupation" 
                                       placeholder="Software Engineer" value="<?php echo sanitize($user_profile['occupation'] ?? ''); ?>">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="education_level" class="form-label">Education Level</label>
                                <select class="form-select" id="education_level" name="education_level">
                                    <option value="">Select Education Level</option>
                                    <option value="high_school" <?php echo ($user_profile['education_level'] ?? '') === 'high_school' ? 'selected' : ''; ?>>High School</option>
                                    <option value="bachelor" <?php echo ($user_profile['education_level'] ?? '') === 'bachelor' ? 'selected' : ''; ?>>Bachelor's Degree</option>
                                    <option value="master" <?php echo ($user_profile['education_level'] ?? '') === 'master' ? 'selected' : ''; ?>>Master's Degree</option>
                                    <option value="phd" <?php echo ($user_profile['education_level'] ?? '') === 'phd' ? 'selected' : ''; ?>>PhD</option>
                                    <option value="other" <?php echo ($user_profile['education_level'] ?? '') === 'other' ? 'selected' : ''; ?>>Other</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="date_of_birth" class="form-label">Date of Birth (Optional)</label>
                                <input type="date" class="form-control" id="date_of_birth" name="date_of_birth" 
                                       value="<?php echo $user_profile['date_of_birth'] ?? ''; ?>">
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary" id="updateProfileBtn">
                            <i class="fas fa-save me-2"></i>
                            Update Profile
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Password Change -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-lock me-2 text-primary"></i>
                        Change Password
                    </h5>
                </div>
                <div class="card-body">
                    <form id="passwordForm" class="needs-validation" novalidate>
                        <div class="mb-3">
                            <label for="current_password" class="form-label">Current Password</label>
                            <input type="password" class="form-control" id="current_password" 
                                   name="current_password" required>
                            <div class="invalid-feedback">
                                Please provide your current password.
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="new_password" class="form-label">New Password</label>
                                <input type="password" class="form-control" id="new_password" 
                                       name="new_password" minlength="6" required>
                                <div class="invalid-feedback">
                                    Password must be at least 6 characters long.
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="confirm_new_password" class="form-label">Confirm New Password</label>
                                <input type="password" class="form-control" id="confirm_new_password" 
                                       name="confirm_new_password" required>
                                <div class="invalid-feedback">
                                    Passwords do not match.
                                </div>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-warning" id="changePasswordBtn">
                            <i class="fas fa-key me-2"></i>
                            Change Password
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Account Settings -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-cog me-2 text-primary"></i>
                        Account Settings
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="emailNotifications" 
                                       <?php echo ($user_settings['email_notifications'] ?? true) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="emailNotifications">
                                    Email Notifications
                                </label>
                            </div>
                            <small class="text-muted">Receive updates about courses and projects</small>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="newsletter" 
                                       <?php echo ($user_settings['newsletter_subscription'] ?? true) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="newsletter">
                                    Newsletter Subscription
                                </label>
                            </div>
                            <small class="text-muted">Weekly newsletter with latest content</small>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="profilePublic" 
                                       <?php echo ($user_settings['profile_public'] ?? false) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="profilePublic">
                                    Public Profile
                                </label>
                            </div>
                            <small class="text-muted">Make your profile visible to other users</small>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="darkMode" 
                                       <?php echo ($user_settings['dark_mode'] ?? false) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="darkMode">
                                    Dark Mode
                                </label>
                            </div>
                            <small class="text-muted">Use dark theme by default</small>
                        </div>
                    </div>
                    
                    <button class="btn btn-success" id="saveSettingsBtn">
                        <i class="fas fa-save me-2"></i>
                        Save Settings
                    </button>
                </div>
            </div>
            
            <!-- Danger Zone -->
            <div class="card border-danger">
                <div class="card-header bg-danger text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Danger Zone
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-8">
                            <h6>Delete Account</h6>
                            <p class="text-muted mb-0">
                                Permanently delete your account and all associated data. 
                                This action cannot be undone.
                            </p>
                        </div>
                        <div class="col-md-4 text-md-end">
                            <button class="btn btn-outline-danger" id="deleteAccountBtn">
                                <i class="fas fa-trash me-2"></i>
                                Delete Account
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Delete Account Modal -->
<div class="modal fade" id="deleteAccountModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-exclamation-triangle text-danger me-2"></i>
                    Delete Account
                </h5>
                <button type="button" class="btn-close" data-mdb-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete your account? This action will:</p>
                <ul>
                    <li>Permanently delete your profile and account data</li>
                    <li>Remove access to all enrolled courses</li>
                    <li>Delete your download history</li>
                    <li>Cancel any active subscriptions</li>
                </ul>
                <p class="text-danger"><strong>This action cannot be undone!</strong></p>
                
                <div class="mb-3">
                    <label for="deleteConfirmation" class="form-label">
                        Type "DELETE" to confirm:
                    </label>
                    <input type="text" class="form-control" id="deleteConfirmation" 
                           placeholder="Type DELETE to confirm">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-mdb-dismiss="modal">
                    Cancel
                </button>
                <button type="button" class="btn btn-danger" id="confirmDeleteBtn" disabled>
                    <i class="fas fa-trash me-2"></i>
                    Delete My Account
                </button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const profileForm = document.getElementById('profileForm');
    const passwordForm = document.getElementById('passwordForm');
    const profilePictureInput = document.getElementById('profilePictureInput');
    const changePictureBtn = document.getElementById('changePictureBtn');
    const deleteAccountBtn = document.getElementById('deleteAccountBtn');
    const deleteAccountModal = new mdb.Modal(document.getElementById('deleteAccountModal'));
    const deleteConfirmation = document.getElementById('deleteConfirmation');
    const confirmDeleteBtn = document.getElementById('confirmDeleteBtn');

    // Profile picture change
    changePictureBtn.addEventListener('click', () => {
        profilePictureInput.click();
    });

    profilePictureInput.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const formData = new FormData();
            formData.append('action', 'update_profile_picture');
            formData.append('profile_picture', file);

            fetch('<?php echo SITE_URL; ?>/api/profile.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    NeuralNexus.showNotification(data.message, 'success');
                    // Update profile image
                    if (data.image_url) {
                        document.getElementById('profileImage').src = data.image_url;
                    }
                } else {
                    throw new Error(data.message);
                }
            })
            .catch(error => {
                NeuralNexus.showNotification(error.message || 'Failed to update profile picture', 'danger');
            });
        }
    });

    // Profile form submission
    profileForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        if (!NeuralNexus.validateForm(this)) {
            return;
        }

        const formData = new FormData(this);
        formData.append('action', 'update_profile');

        const submitBtn = document.getElementById('updateProfileBtn');
        NeuralNexus.setLoadingState(submitBtn, true);

        fetch('<?php echo SITE_URL; ?>/api/profile.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                NeuralNexus.showNotification(data.message, 'success');
            } else {
                throw new Error(data.message);
            }
        })
        .catch(error => {
            NeuralNexus.showNotification(error.message || 'Failed to update profile', 'danger');
        })
        .finally(() => {
            NeuralNexus.setLoadingState(submitBtn, false);
        });
    });

    // Password form submission
    passwordForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const newPassword = document.getElementById('new_password').value;
        const confirmPassword = document.getElementById('confirm_new_password').value;
        
        if (newPassword !== confirmPassword) {
            document.getElementById('confirm_new_password').setCustomValidity('Passwords do not match');
            document.getElementById('confirm_new_password').classList.add('is-invalid');
            return;
        }
        
        if (!NeuralNexus.validateForm(this)) {
            return;
        }

        const formData = new FormData(this);
        formData.append('action', 'change_password');

        const submitBtn = document.getElementById('changePasswordBtn');
        NeuralNexus.setLoadingState(submitBtn, true);

        fetch('<?php echo SITE_URL; ?>/api/profile.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                NeuralNexus.showNotification(data.message, 'success');
                passwordForm.reset();
            } else {
                throw new Error(data.message);
            }
        })
        .catch(error => {
            NeuralNexus.showNotification(error.message || 'Failed to change password', 'danger');
        })
        .finally(() => {
            NeuralNexus.setLoadingState(submitBtn, false);
        });
    });

    // Password confirmation validation
    document.getElementById('confirm_new_password').addEventListener('input', function() {
        const newPassword = document.getElementById('new_password').value;
        if (this.value && newPassword !== this.value) {
            this.setCustomValidity('Passwords do not match');
            this.classList.add('is-invalid');
        } else {
            this.setCustomValidity('');
            this.classList.remove('is-invalid');
        }
    });

    // Delete account modal
    deleteAccountBtn.addEventListener('click', () => {
        deleteAccountModal.show();
    });

    deleteConfirmation.addEventListener('input', function() {
        confirmDeleteBtn.disabled = this.value !== 'DELETE';
    });

    confirmDeleteBtn.addEventListener('click', function() {
        const formData = new FormData();
        formData.append('action', 'delete_account');

        NeuralNexus.setLoadingState(this, true);

        fetch('<?php echo SITE_URL; ?>/api/profile.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                NeuralNexus.showNotification(data.message, 'success');
                setTimeout(() => {
                    window.location.href = '<?php echo SITE_URL; ?>';
                }, 2000);
            } else {
                throw new Error(data.message);
            }
        })
        .catch(error => {
            NeuralNexus.showNotification(error.message || 'Failed to delete account', 'danger');
        })
        .finally(() => {
            NeuralNexus.setLoadingState(this, false);
        });
    });

    // Settings switches
    document.getElementById('saveSettingsBtn').addEventListener('click', function() {
        const settings = {
            email_notifications: document.getElementById('emailNotifications').checked,
            newsletter: document.getElementById('newsletter').checked,
            profile_public: document.getElementById('profilePublic').checked,
            dark_mode: document.getElementById('darkMode').checked
        };

        const formData = new FormData();
        formData.append('action', 'update_settings');
        formData.append('settings', JSON.stringify(settings));

        NeuralNexus.setLoadingState(this, true);

        fetch('<?php echo SITE_URL; ?>/api/profile.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                NeuralNexus.showNotification(data.message, 'success');
            } else {
                throw new Error(data.message);
            }
        })
        .catch(error => {
            NeuralNexus.showNotification(error.message || 'Failed to save settings', 'danger');
        })
        .finally(() => {
            NeuralNexus.setLoadingState(this, false);
        });
    });
    // Settings form submission
    document.getElementById('saveSettingsBtn').addEventListener('click', function() {
        const formData = new FormData();
        formData.append('action', 'update_settings');
        formData.append('email_notifications', document.getElementById('emailNotifications').checked ? '1' : '0');
        formData.append('newsletter_subscription', document.getElementById('newsletter').checked ? '1' : '0');
        formData.append('profile_public', document.getElementById('profilePublic').checked ? '1' : '0');
        formData.append('dark_mode', document.getElementById('darkMode').checked ? '1' : '0');

        const submitBtn = this;
        NeuralNexus.setLoadingState(submitBtn, true);

        fetch('<?php echo SITE_URL; ?>/api/profile.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                NeuralNexus.showNotification(data.message, 'success');
                
                // Apply dark mode if changed
                if (data.dark_mode !== undefined) {
                    document.documentElement.setAttribute('data-theme', data.dark_mode ? 'dark' : 'light');
                }
            } else {
                throw new Error(data.message);
            }
        })
        .catch(error => {
            NeuralNexus.showNotification(error.message || 'Failed to save settings', 'danger');
        })
        .finally(() => {
            NeuralNexus.setLoadingState(submitBtn, false);
        });
    });
});
</script>

<style>
/* Timeline styles */
.timeline {
    position: relative;
    padding-left: 30px;
}

.timeline-item {
    position: relative;
    margin-bottom: 20px;
}

.timeline-item:last-child {
    margin-bottom: 0;
}

.timeline-marker {
    position: absolute;
    left: -35px;
    top: 5px;
    width: 10px;
    height: 10px;
    background: var(--neural-blue);
    border-radius: 50%;
    border: 2px solid var(--bg-primary);
}

.timeline::before {
    content: '';
    position: absolute;
    left: -31px;
    top: 0;
    bottom: 0;
    width: 2px;
    background: var(--border-color);
}

.timeline-title {
    margin-bottom: 5px;
    font-size: 0.9rem;
}

.timeline-content {
    background: var(--bg-secondary);
    padding: 10px 15px;
    border-radius: 8px;
    border-left: 3px solid var(--neural-blue);
}

/* Profile picture container */
.profile-picture-container {
    position: relative;
}

.profile-picture-container:hover #changePictureBtn {
    opacity: 1;
}

/* Enhanced form styling */
.form-label {
    font-weight: 500;
    color: var(--text-primary);
}

.form-control:focus,
.form-select:focus {
    border-color: var(--neural-blue);
    box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
}

/* Settings switches */
.form-check-input:checked {
    background-color: var(--neural-blue);
    border-color: var(--neural-blue);
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .timeline {
        padding-left: 20px;
    }
    
    .timeline-marker {
        left: -25px;
    }
    
    .timeline::before {
        left: -21px;
    }
}
</style>
