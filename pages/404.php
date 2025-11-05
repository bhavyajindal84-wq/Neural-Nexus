<?php
/**
 * Neural Nexus - 404 Page
 */

$page_title = "Page Not Found";
$page_description = "The page you're looking for doesn't exist.";

http_response_code(404);
?>

<div class="container">
    <div class="row justify-content-center min-vh-100 align-items-center">
        <div class="col-md-6 text-center">
            <div class="mb-5">
                <i class="fas fa-robot text-muted" style="font-size: 8rem; opacity: 0.5;"></i>
            </div>
            
            <h1 class="display-1 fw-bold text-primary mb-3">404</h1>
            <h2 class="h4 mb-3">Oops! Page Not Found</h2>
            <p class="lead text-muted mb-4">
                The page you're looking for seems to have wandered off into the digital void. 
                Even our AI couldn't locate it!
            </p>
            
            <div class="d-flex flex-column flex-sm-row gap-3 justify-content-center">
                <a href="<?php echo SITE_URL; ?>" class="btn btn-primary">
                    <i class="fas fa-home me-2"></i>
                    Back to Home
                </a>
                <a href="<?php echo SITE_URL; ?>?page=projects" class="btn btn-outline-primary">
                    <i class="fas fa-project-diagram me-2"></i>
                    Browse Projects
                </a>
                <a href="<?php echo SITE_URL; ?>?page=courses" class="btn btn-outline-secondary">
                    <i class="fas fa-graduation-cap me-2"></i>
                    View Courses
                </a>
            </div>
            
            <div class="mt-5">
                <p class="text-muted">
                    If you believe this is an error, please 
                    <a href="<?php echo SITE_URL; ?>?page=contact" class="text-decoration-none">contact us</a>.
                </p>
            </div>
        </div>
    </div>
</div>

<style>
.display-1 {
    font-size: 6rem;
    font-weight: 900;
    background: var(--gradient-primary);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

@media (max-width: 768px) {
    .display-1 {
        font-size: 4rem;
    }
}
</style>
