    </main>
    
    <!-- Footer -->
    <footer class="bg-dark text-light py-5 mt-5">
        <div class="container">
            <div class="row">
                <!-- About Section -->
                <div class="col-lg-4 col-md-6 mb-4">
                    <h5 class="text-primary mb-3">
                        <i class="fas fa-brain me-2"></i>Neural Nexus
                    </h5>
                    <p class="text-muted">
                        Empowering the future through AI and Robotics education. 
                        Join our community of innovators and explore cutting-edge technology.
                    </p>
                    <div class="social-links">
                        <a href="#" class="text-light me-3" title="Facebook">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="#" class="text-light me-3" title="Twitter">
                            <i class="fab fa-twitter"></i>
                        </a>
                        <a href="#" class="text-light me-3" title="LinkedIn">
                            <i class="fab fa-linkedin-in"></i>
                        </a>
                        <a href="#" class="text-light me-3" title="GitHub">
                            <i class="fab fa-github"></i>
                        </a>
                        <a href="#" class="text-light" title="YouTube">
                            <i class="fab fa-youtube"></i>
                        </a>
                    </div>
                </div>
                
                <!-- Quick Links -->
                <div class="col-lg-2 col-md-6 mb-4">
                    <h6 class="text-uppercase mb-3">Quick Links</h6>
                    <ul class="list-unstyled">
                        <li><a href="<?php echo SITE_URL; ?>" class="text-muted text-decoration-none">Home</a></li>
                        <li><a href="<?php echo SITE_URL; ?>?page=projects" class="text-muted text-decoration-none">Projects</a></li>
                        <li><a href="<?php echo SITE_URL; ?>?page=courses" class="text-muted text-decoration-none">Courses</a></li>
                        <li><a href="<?php echo SITE_URL; ?>?page=articles" class="text-muted text-decoration-none">Articles</a></li>
                        <li><a href="<?php echo SITE_URL; ?>?page=about" class="text-muted text-decoration-none">About</a></li>
                    </ul>
                </div>
                
                <!-- Categories -->
                <div class="col-lg-3 col-md-6 mb-4">
                    <h6 class="text-uppercase mb-3">Categories</h6>
                    <ul class="list-unstyled">
                        <li><a href="#" class="text-muted text-decoration-none">Artificial Intelligence</a></li>
                        <li><a href="#" class="text-muted text-decoration-none">Robotics</a></li>
                        <li><a href="#" class="text-muted text-decoration-none">Machine Learning</a></li>
                        <li><a href="#" class="text-muted text-decoration-none">Automation</a></li>
                        <li><a href="#" class="text-muted text-decoration-none">Computer Vision</a></li>
                    </ul>
                </div>
                
                <!-- Contact Info -->
                <div class="col-lg-3 col-md-6 mb-4">
                    <h6 class="text-uppercase mb-3">Contact</h6>
                    <ul class="list-unstyled text-muted">
                        <li class="mb-2">
                            <i class="fas fa-envelope me-2"></i>
                            <?php echo SITE_EMAIL; ?>
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-globe me-2"></i>
                            www.neuralnexus.com
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-clock me-2"></i>
                            24/7 Online Support
                        </li>
                    </ul>
                    
                    <!-- Newsletter Signup -->
                    <div class="mt-3">
                        <h6 class="text-uppercase mb-2">Newsletter</h6>
                        <form class="d-flex">
                            <input type="email" class="form-control form-control-sm me-2" placeholder="Your email">
                            <button class="btn btn-primary btn-sm" type="submit">
                                <i class="fas fa-paper-plane"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            
            <hr class="my-4">
            
            <!-- Bottom Footer -->
            <div class="row align-items-center">
                <div class="col-md-6">
                    <p class="text-muted mb-0">
                        &copy; <?php echo date('Y'); ?> Neural Nexus. All rights reserved.
                    </p>
                </div>
                <div class="col-md-6 text-md-end">
                    <a href="#" class="text-muted text-decoration-none me-3">Privacy Policy</a>
                    <a href="#" class="text-muted text-decoration-none me-3">Terms of Service</a>
                    <a href="<?php echo SITE_URL; ?>?page=contact" class="text-muted text-decoration-none">Support</a>
                </div>
            </div>
        </div>
    </footer>
    
    <!-- Back to Top Button -->
    <button class="btn btn-primary btn-floating back-to-top" id="backToTop" style="display: none;">
        <i class="fas fa-chevron-up"></i>
    </button>
    
    <!-- MDBootstrap JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/6.4.2/mdb.min.js"></script>
    
    <!-- Custom JavaScript -->
    <script src="<?php echo ASSETS_URL; ?>/js/main.js"></script>
    
    <!-- Page-specific JavaScript -->
    <?php if (isset($page_scripts)): ?>
        <?php foreach ($page_scripts as $script): ?>
            <script src="<?php echo ASSETS_URL; ?>/js/<?php echo $script; ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
