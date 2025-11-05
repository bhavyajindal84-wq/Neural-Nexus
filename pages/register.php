<?php
/**
 * Neural Nexus - Register Page
 */

$page_title = "Create Account";
$page_description = "Join Neural Nexus and start your journey into AI and Robotics. Access exclusive courses, projects, and resources.";

// Redirect if already logged in
if (isLoggedIn()) {
    redirect(SITE_URL . '?page=dashboard');
}

$redirect = sanitize($_GET['redirect'] ?? '');
?>

<div class="container-fluid">
    <div class="row min-vh-100">
        <!-- Left Side - Hero Image/Info -->
        <div class="col-lg-6 bg-gradient d-none d-lg-flex align-items-center justify-content-center text-white">
            <div class="text-center">
                <div class="mb-4">
                    <i class="fas fa-brain" style="font-size: 8rem; opacity: 0.8;"></i>
                </div>
                <h2 class="mb-4">Join the AI Revolution</h2>
                <p class="lead mb-4">
                    Become part of a global community of AI and Robotics enthusiasts. 
                    Learn from experts, build amazing projects, and advance your career.
                </p>
                
                <!-- Benefits -->
                <div class="row text-start">
                    <div class="col-12 mb-3">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-check-circle me-3 text-success" style="font-size: 1.5rem;"></i>
                            <div>
                                <strong>Free Access</strong><br>
                                <small>Start with free courses and projects</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 mb-3">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-check-circle me-3 text-success" style="font-size: 1.5rem;"></i>
                            <div>
                                <strong>Expert Content</strong><br>
                                <small>Learn from industry professionals</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 mb-3">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-check-circle me-3 text-success" style="font-size: 1.5rem;"></i>
                            <div>
                                <strong>Certificates</strong><br>
                                <small>Earn recognized certifications</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-check-circle me-3 text-success" style="font-size: 1.5rem;"></i>
                            <div>
                                <strong>Community</strong><br>
                                <small>Connect with like-minded learners</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Side - Registration Form -->
        <div class="col-lg-6 d-flex align-items-center justify-content-center">
            <div class="w-100" style="max-width: 400px;">
                <div class="text-center mb-5">
                    <h1 class="h3 mb-3 font-weight-normal">
                        <i class="fas fa-user-plus text-primary me-2"></i>
                        Create Account
                    </h1>
                    <p class="text-muted">Start your AI journey today</p>
                </div>

                <!-- Registration Form -->
                <form id="registerForm" class="needs-validation" novalidate>
                    <div class="mb-3">
                        <label for="name" class="form-label">Full Name</label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="fas fa-user"></i>
                            </span>
                            <input type="text" class="form-control" id="name" name="name" 
                                   placeholder="Enter your full name" required>
                            <div class="invalid-feedback">
                                Please provide your full name.
                            </div>
                        </div>
                    </div>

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
                                   placeholder="Create a password" required minlength="6">
                            <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                <i class="fas fa-eye"></i>
                            </button>
                            <div class="invalid-feedback">
                                Password must be at least 6 characters long.
                            </div>
                        </div>
                        <div class="form-text">
                            <small class="text-muted">Minimum 6 characters required</small>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="confirm_password" class="form-label">Confirm Password</label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="fas fa-lock"></i>
                            </span>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                                   placeholder="Confirm your password" required>
                            <button class="btn btn-outline-secondary" type="button" id="toggleConfirmPassword">
                                <i class="fas fa-eye"></i>
                            </button>
                            <div class="invalid-feedback">
                                Passwords do not match.
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="terms" name="terms" required>
                            <label class="form-check-label" for="terms">
                                I agree to the <a href="#" class="text-decoration-none">Terms of Service</a> 
                                and <a href="#" class="text-decoration-none">Privacy Policy</a>
                            </label>
                            <div class="invalid-feedback">
                                You must agree to the terms and conditions.
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="newsletter" name="newsletter">
                            <label class="form-check-label" for="newsletter">
                                Subscribe to our newsletter for updates and exclusive content
                            </label>
                        </div>
                    </div>

                    <?php if ($redirect): ?>
                    <input type="hidden" name="redirect" value="<?php echo $redirect; ?>">
                    <?php endif; ?>

                    <button type="submit" class="btn btn-primary w-100 mb-3" id="registerBtn">
                        <i class="fas fa-user-plus me-2"></i>
                        Create Account
                    </button>

                    <div class="text-center">
                        <p class="mb-0">Already have an account? 
                            <a href="<?php echo SITE_URL; ?>?page=login<?php echo $redirect ? '&redirect=' . urlencode($redirect) : ''; ?>" 
                               class="text-decoration-none">
                                Sign In
                            </a>
                        </p>
                    </div>
                </form>

                <!-- Social Registration (Optional) -->
                <div class="mt-4">
                    <div class="text-center mb-3">
                        <span class="text-muted">Or sign up with</span>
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
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const registerForm = document.getElementById('registerForm');
    const registerBtn = document.getElementById('registerBtn');
    const passwordInput = document.getElementById('password');
    const confirmPasswordInput = document.getElementById('confirm_password');
    const togglePassword = document.getElementById('togglePassword');
    const toggleConfirmPassword = document.getElementById('toggleConfirmPassword');

    // Password toggle functions
    function setupPasswordToggle(toggleBtn, passwordField) {
        toggleBtn.addEventListener('click', function() {
            const type = passwordField.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordField.setAttribute('type', type);
            
            const icon = this.querySelector('i');
            icon.classList.toggle('fa-eye');
            icon.classList.toggle('fa-eye-slash');
        });
    }

    setupPasswordToggle(togglePassword, passwordInput);
    setupPasswordToggle(toggleConfirmPassword, confirmPasswordInput);

    // Password confirmation validation
    function validatePasswordMatch() {
        if (confirmPasswordInput.value && passwordInput.value !== confirmPasswordInput.value) {
            confirmPasswordInput.setCustomValidity('Passwords do not match');
            confirmPasswordInput.classList.add('is-invalid');
        } else {
            confirmPasswordInput.setCustomValidity('');
            confirmPasswordInput.classList.remove('is-invalid');
        }
    }

    passwordInput.addEventListener('input', validatePasswordMatch);
    confirmPasswordInput.addEventListener('input', validatePasswordMatch);

    // Password strength indicator
    passwordInput.addEventListener('input', function() {
        const password = this.value;
        const strengthIndicator = document.getElementById('passwordStrength') || createStrengthIndicator();
        
        let strength = 0;
        let strengthText = '';
        let strengthClass = '';

        if (password.length >= 6) strength++;
        if (password.match(/[a-z]/)) strength++;
        if (password.match(/[A-Z]/)) strength++;
        if (password.match(/[0-9]/)) strength++;
        if (password.match(/[^a-zA-Z0-9]/)) strength++;

        switch (strength) {
            case 0:
            case 1:
                strengthText = 'Weak';
                strengthClass = 'text-danger';
                break;
            case 2:
            case 3:
                strengthText = 'Medium';
                strengthClass = 'text-warning';
                break;
            case 4:
            case 5:
                strengthText = 'Strong';
                strengthClass = 'text-success';
                break;
        }

        if (password.length > 0) {
            strengthIndicator.innerHTML = `<small class="${strengthClass}">Password strength: ${strengthText}</small>`;
            strengthIndicator.style.display = 'block';
        } else {
            strengthIndicator.style.display = 'none';
        }
    });

    function createStrengthIndicator() {
        const indicator = document.createElement('div');
        indicator.id = 'passwordStrength';
        indicator.className = 'mt-1';
        passwordInput.parentNode.parentNode.appendChild(indicator);
        return indicator;
    }

    // Form submission
    registerForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        // Validate password match
        validatePasswordMatch();
        
        if (!NeuralNexus.validateForm(this)) {
            return;
        }

        const formData = new FormData(this);
        formData.append('action', 'register');

        NeuralNexus.setLoadingState(registerBtn, true);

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
            NeuralNexus.showNotification(error.message || 'Registration failed. Please try again.', 'danger');
        })
        .finally(() => {
            NeuralNexus.setLoadingState(registerBtn, false);
        });
    });

    // Auto-focus on name field
    document.getElementById('name').focus();
});
</script>
