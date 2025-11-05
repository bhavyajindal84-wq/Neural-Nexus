<?php
/**
 * Neural Nexus - Forgot Password Page
 */

$page_title = "Forgot Password";
$page_description = "Reset your Neural Nexus account password. Enter your email to receive reset instructions.";

// Redirect if already logged in
if (isLoggedIn()) {
    redirect(SITE_URL . '?page=dashboard');
}
?>

<div class="container">
    <div class="row justify-content-center min-vh-100 align-items-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow-lg border-0">
                <div class="card-body p-5">
                    <div class="text-center mb-4">
                        <i class="fas fa-key text-primary mb-3" style="font-size: 3rem;"></i>
                        <h2 class="h4 mb-2">Forgot Password?</h2>
                        <p class="text-muted">
                            No worries! Enter your email address and we'll send you reset instructions.
                        </p>
                    </div>

                    <!-- Forgot Password Form -->
                    <form id="forgotPasswordForm" class="needs-validation" novalidate>
                        <div class="mb-4">
                            <label for="email" class="form-label">Email Address</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="fas fa-envelope"></i>
                                </span>
                                <input type="email" class="form-control" id="email" name="email" 
                                       placeholder="Enter your registered email" required>
                                <div class="invalid-feedback">
                                    Please provide a valid email address.
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 mb-3" id="resetBtn">
                            <i class="fas fa-paper-plane me-2"></i>
                            Send Reset Instructions
                        </button>
                    </form>

                    <div class="text-center">
                        <p class="mb-2">
                            <a href="<?php echo SITE_URL; ?>?page=login" class="text-decoration-none">
                                <i class="fas fa-arrow-left me-1"></i>
                                Back to Login
                            </a>
                        </p>
                        <p class="mb-0">
                            Don't have an account? 
                            <a href="<?php echo SITE_URL; ?>?page=register" class="text-decoration-none">
                                Create Account
                            </a>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Success Message Card (Hidden by default) -->
            <div class="card shadow-lg border-0 mt-4" id="successCard" style="display: none;">
                <div class="card-body p-5 text-center">
                    <i class="fas fa-check-circle text-success mb-3" style="font-size: 3rem;"></i>
                    <h3 class="h5 mb-3">Check Your Email</h3>
                    <p class="text-muted mb-4">
                        We've sent password reset instructions to your email address. 
                        Please check your inbox and follow the link to reset your password.
                    </p>
                    <p class="text-muted small">
                        Didn't receive the email? Check your spam folder or 
                        <a href="#" id="resendLink" class="text-decoration-none">try again</a>.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const forgotPasswordForm = document.getElementById('forgotPasswordForm');
    const resetBtn = document.getElementById('resetBtn');
    const successCard = document.getElementById('successCard');
    const resendLink = document.getElementById('resendLink');
    let userEmail = '';

    // Form submission
    forgotPasswordForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        if (!NeuralNexus.validateForm(this)) {
            return;
        }

        const formData = new FormData(this);
        formData.append('action', 'forgot-password');
        userEmail = formData.get('email');

        NeuralNexus.setLoadingState(resetBtn, true);

        fetch('<?php echo SITE_URL; ?>/api/auth.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Hide form and show success message
                forgotPasswordForm.parentElement.style.display = 'none';
                successCard.style.display = 'block';
                
                NeuralNexus.showNotification(data.message, 'success');
            } else {
                throw new Error(data.message);
            }
        })
        .catch(error => {
            NeuralNexus.showNotification(error.message || 'Failed to send reset instructions. Please try again.', 'danger');
        })
        .finally(() => {
            NeuralNexus.setLoadingState(resetBtn, false);
        });
    });

    // Resend link
    resendLink.addEventListener('click', function(e) {
        e.preventDefault();
        
        if (!userEmail) {
            // Show form again if no email stored
            forgotPasswordForm.parentElement.style.display = 'block';
            successCard.style.display = 'none';
            return;
        }

        const formData = new FormData();
        formData.append('action', 'forgot-password');
        formData.append('email', userEmail);

        fetch('<?php echo SITE_URL; ?>/api/auth.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                NeuralNexus.showNotification('Reset instructions sent again!', 'success');
            } else {
                throw new Error(data.message);
            }
        })
        .catch(error => {
            NeuralNexus.showNotification(error.message || 'Failed to resend instructions.', 'danger');
        });
    });

    // Auto-focus on email field
    document.getElementById('email').focus();
});
</script>
