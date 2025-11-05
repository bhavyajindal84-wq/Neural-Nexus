<?php
/**
 * Neural Nexus - Login Page
 */

$page_title = "Login";
$page_description = "Sign in to your Neural Nexus account to access courses, projects, and exclusive content.";

// Redirect if already logged in
if (isLoggedIn()) {
    redirect(SITE_URL . '?page=dashboard');
}

$redirect = sanitize($_GET['redirect'] ?? '');
?>

<div class="container-fluid">
    <div class="row min-vh-100">
        <!-- Left Side - Login Form -->
        <div class="col-lg-6 d-flex align-items-center justify-content-center">
            <div class="w-100" style="max-width: 400px;">
                <div class="text-center mb-5">
                    <h1 class="h3 mb-3 font-weight-normal">
                        <i class="fas fa-brain text-primary me-2"></i>
                        Welcome Back
                    </h1>
                    <p class="text-muted">Sign in to continue your AI journey</p>
                </div>

                <!-- Login Form -->
                <form id="loginForm" class="needs-validation" novalidate>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address</label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="fas fa-envelope"></i>
                            </span>
                            <input type="email" class="form-control" id="email" name="email" 
                                   placeholder="Enter your email" required>
                            <div class="invalid-feedback">
                                Please provide a valid email address.
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="fas fa-lock"></i>
                            </span>
                            <input type="password" class="form-control" id="password" name="password" 
                                   placeholder="Enter your password" required>
                            <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                <i class="fas fa-eye"></i>
                            </button>
                            <div class="invalid-feedback">
                                Please provide your password.
                            </div>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-6">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="remember" name="remember">
                                <label class="form-check-label" for="remember">
                                    Remember me
                                </label>
                            </div>
                        </div>
                        <div class="col-6 text-end">
                            <a href="<?php echo SITE_URL; ?>?page=forgot-password" class="text-decoration-none">
                                Forgot Password?
                            </a>
                        </div>
                    </div>

                    <?php if ($redirect): ?>
                    <input type="hidden" name="redirect" value="<?php echo $redirect; ?>">
                    <?php endif; ?>

                    <button type="submit" class="btn btn-primary w-100 mb-3" id="loginBtn">
                        <i class="fas fa-sign-in-alt me-2"></i>
                        Sign In
                    </button>

                    <div class="text-center">
                        <p class="mb-0">Don't have an account? 
                            <a href="<?php echo SITE_URL; ?>?page=register<?php echo $redirect ? '&redirect=' . urlencode($redirect) : ''; ?>" 
                               class="text-decoration-none">
                                Create Account
                            </a>
                        </p>
                    </div>
                </form>

                <!-- Social Login (Optional) -->
                <div class="mt-4">
                    <div class="text-center mb-3">
                        <span class="text-muted">Or continue with</span>
                    </div>
                    <div class="d-grid gap-2">
                        <button class="btn btn-outline-dark" type="button" disabled>
                            <i class="fab fa-google me-2"></i>
                            Google (Coming Soon)
                        </button>
                        <button class="btn btn-outline-dark" type="button" disabled>
                            <i class="fab fa-github me-2"></i>
                            GitHub (Coming Soon)
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Side - Hero Image/Info -->
        <div class="col-lg-6 bg-gradient d-none d-lg-flex align-items-center justify-content-center text-white">
            <div class="text-center">
                <div class="mb-4">
                    <i class="fas fa-robot" style="font-size: 8rem; opacity: 0.8;"></i>
                </div>
                <h2 class="mb-4">Unlock the Future of AI</h2>
                <p class="lead mb-4">
                    Access cutting-edge AI and Robotics courses, projects, and resources. 
                    Join our community of innovators and shape the future of technology.
                </p>
                <div class="row text-center">
                    <div class="col-4">
                        <div class="mb-2">
                            <i class="fas fa-graduation-cap" style="font-size: 2rem;"></i>
                        </div>
                        <small>Expert Courses</small>
                    </div>
                    <div class="col-4">
                        <div class="mb-2">
                            <i class="fas fa-project-diagram" style="font-size: 2rem;"></i>
                        </div>
                        <small>Real Projects</small>
                    </div>
                    <div class="col-4">
                        <div class="mb-2">
                            <i class="fas fa-certificate" style="font-size: 2rem;"></i>
                        </div>
                        <small>Certificates</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const loginForm = document.getElementById('loginForm');
    const loginBtn = document.getElementById('loginBtn');
    const togglePassword = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');

    // Password toggle
    togglePassword.addEventListener('click', function() {
        const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
        passwordInput.setAttribute('type', type);
        
        const icon = this.querySelector('i');
        icon.classList.toggle('fa-eye');
        icon.classList.toggle('fa-eye-slash');
    });

    // Form submission
    loginForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        if (!NeuralNexus.validateForm(this)) {
            return;
        }

        const formData = new FormData(this);
        formData.append('action', 'login');

        NeuralNexus.setLoadingState(loginBtn, true);

        fetch('<?php echo SITE_URL; ?>/api/auth.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                NeuralNexus.showNotification(data.message, 'success');
                
                // Redirect after short delay
                setTimeout(() => {
                    window.location.href = data.redirect || '<?php echo SITE_URL; ?>?page=dashboard';
                }, 1000);
            } else {
                throw new Error(data.message);
            }
        })
        .catch(error => {
            NeuralNexus.showNotification(error.message || 'Login failed. Please try again.', 'danger');
        })
        .finally(() => {
            NeuralNexus.setLoadingState(loginBtn, false);
        });
    });

    // Auto-focus on email field
    document.getElementById('email').focus();
});
</script>
