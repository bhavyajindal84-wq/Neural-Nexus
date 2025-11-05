<?php
/**
 * Neural Nexus - Contact Page
 */

$page_title = "Contact Us";
$page_description = "Get in touch with the Neural Nexus team. We're here to help with your AI and Robotics learning journey.";
?>

<div class="container py-5">
    <div class="row">
        <!-- Contact Form -->
        <div class="col-lg-8">
            <div class="card shadow-lg border-0">
                <div class="card-body p-5">
                    <h2 class="h3 mb-4">
                        <i class="fas fa-envelope text-primary me-3"></i>
                        Send us a Message
                    </h2>
                    <p class="text-muted mb-4">
                        Have questions about our courses, projects, or platform? We'd love to hear from you!
                    </p>
                    
                    <form id="contactForm" class="needs-validation" novalidate>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="name" class="form-label">Full Name *</label>
                                <input type="text" class="form-control" id="name" name="name" required>
                                <div class="invalid-feedback">
                                    Please provide your name.
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Email Address *</label>
                                <input type="email" class="form-control" id="email" name="email" required>
                                <div class="invalid-feedback">
                                    Please provide a valid email address.
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="subject" class="form-label">Subject *</label>
                            <select class="form-select" id="subject" name="subject" required>
                                <option value="">Choose a subject...</option>
                                <option value="general">General Inquiry</option>
                                <option value="technical">Technical Support</option>
                                <option value="course">Course Question</option>
                                <option value="project">Project Help</option>
                                <option value="partnership">Partnership</option>
                                <option value="feedback">Feedback</option>
                                <option value="other">Other</option>
                            </select>
                            <div class="invalid-feedback">
                                Please select a subject.
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label for="message" class="form-label">Message *</label>
                            <textarea class="form-control" id="message" name="message" rows="6" 
                                      placeholder="Tell us how we can help you..." required></textarea>
                            <div class="invalid-feedback">
                                Please provide your message.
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
                        
                        <button type="submit" class="btn btn-primary btn-lg" id="submitBtn">
                            <i class="fas fa-paper-plane me-2"></i>
                            Send Message
                        </button>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Contact Info -->
        <div class="col-lg-4">
            <div class="card bg-gradient text-white mb-4">
                <div class="card-body p-4">
                    <h4 class="mb-4">
                        <i class="fas fa-info-circle me-2"></i>
                        Contact Information
                    </h4>
                    
                    <div class="contact-item mb-3">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-envelope fa-lg me-3"></i>
                            <div>
                                <h6 class="mb-0">Email</h6>
                                <small><?php echo SITE_EMAIL; ?></small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="contact-item mb-3">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-globe fa-lg me-3"></i>
                            <div>
                                <h6 class="mb-0">Website</h6>
                                <small>www.neuralnexus.com</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="contact-item mb-3">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-clock fa-lg me-3"></i>
                            <div>
                                <h6 class="mb-0">Support Hours</h6>
                                <small>24/7 Online Support</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="contact-item">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-reply fa-lg me-3"></i>
                            <div>
                                <h6 class="mb-0">Response Time</h6>
                                <small>Within 24 hours</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- FAQ Section -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-question-circle text-primary me-2"></i>
                        Quick Help
                    </h5>
                </div>
                <div class="card-body">
                    <div class="accordion" id="faqAccordion">
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" 
                                        data-mdb-toggle="collapse" data-mdb-target="#faq1">
                                    How do I access courses?
                                </button>
                            </h2>
                            <div id="faq1" class="accordion-collapse collapse" data-mdb-parent="#faqAccordion">
                                <div class="accordion-body">
                                    <small>Create an account and browse our course catalog. Many courses are free to access!</small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" 
                                        data-mdb-toggle="collapse" data-mdb-target="#faq2">
                                    Can I download projects?
                                </button>
                            </h2>
                            <div id="faq2" class="accordion-collapse collapse" data-mdb-parent="#faqAccordion">
                                <div class="accordion-body">
                                    <small>Yes! Registered users can download project files, source code, and resources.</small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" 
                                        data-mdb-toggle="collapse" data-mdb-target="#faq3">
                                    Do you offer certificates?
                                </button>
                            </h2>
                            <div id="faq3" class="accordion-collapse collapse" data-mdb-parent="#faqAccordion">
                                <div class="accordion-body">
                                    <small>Yes, we provide certificates of completion for our courses.</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-3 text-center">
                        <a href="#" class="btn btn-outline-primary btn-sm">
                            <i class="fas fa-question me-1"></i>
                            View All FAQs
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const contactForm = document.getElementById('contactForm');
    const submitBtn = document.getElementById('submitBtn');
    
    // Pre-fill email if user is logged in
    <?php if (isLoggedIn()): ?>
    const currentUser = <?php echo json_encode(getCurrentUser()); ?>;
    if (currentUser) {
        document.getElementById('name').value = currentUser.name || '';
        document.getElementById('email').value = currentUser.email || '';
    }
    <?php endif; ?>
    
    contactForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        if (!NeuralNexus.validateForm(this)) {
            return;
        }
        
        const formData = new FormData(this);
        formData.append('action', 'contact');
        
        NeuralNexus.setLoadingState(submitBtn, true);
        
        fetch('<?php echo SITE_URL; ?>/api/contact.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                NeuralNexus.showNotification(data.message, 'success');
                contactForm.reset();
            } else {
                throw new Error(data.message);
            }
        })
        .catch(error => {
            NeuralNexus.showNotification(error.message || 'Failed to send message. Please try again.', 'danger');
        })
        .finally(() => {
            NeuralNexus.setLoadingState(submitBtn, false);
        });
    });
});
</script>
