<?php
/**
 * Neural Nexus - Main Entry Point
 * AI & Robotics Innovation Hub
 */

require_once 'config/config.php';

// Simple routing system
$page = $_GET['page'] ?? 'home';
$allowed_pages = [
    'home', 'projects', 'courses', 'articles', 'about', 'contact',
    'login', 'register', 'profile', 'dashboard', 'project-detail',
    'course-detail', 'article-detail', 'downloads', 'forgot-password'
];

// Sanitize page parameter
$page = sanitize($page);
if (!in_array($page, $allowed_pages)) {
    $page = 'home';
}

// Check if user needs to be logged in for certain pages
$protected_pages = ['dashboard', 'profile', 'downloads'];
if (in_array($page, $protected_pages) && !isLoggedIn()) {
    redirect(SITE_URL . '?page=login');
}

// Include header
include 'includes/header.php';

// Include the requested page
$page_file = "pages/{$page}.php";
if (file_exists($page_file)) {
    include $page_file;
} else {
    include 'pages/404.php';
}

// Include footer
include 'includes/footer.php';
?>
