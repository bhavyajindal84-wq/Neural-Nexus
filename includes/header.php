<!DOCTYPE html>
<html lang="en" data-theme="<?php echo $_SESSION['theme'] ?? DEFAULT_THEME; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - ' : ''; ?><?php echo SITE_NAME; ?></title>
    <meta name="description" content="<?php echo isset($page_description) ? $page_description : 'Explore the future of AI and Robotics with comprehensive courses, projects, and resources.'; ?>">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="<?php echo ASSETS_URL; ?>/images/favicon.ico">
    
    <!-- MDBootstrap CSS -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/6.4.2/mdb.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link href="<?php echo ASSETS_URL; ?>/css/style.css" rel="stylesheet">
    
    <!-- Theme CSS -->
    <link href="<?php echo ASSETS_URL; ?>/css/themes.css" rel="stylesheet">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top">
        <div class="container">
            <!-- Brand -->
            <a class="navbar-brand d-flex align-items-center" href="<?php echo SITE_URL; ?>">
                <i class="fas fa-brain me-2 text-primary"></i>
                <span class="brand-text">Neural Nexus</span>
            </a>
            
            <!-- Mobile toggle -->
            <button class="navbar-toggler" type="button" data-mdb-toggle="collapse" data-mdb-target="#navbarNav">
                <i class="fas fa-bars"></i>
            </button>
            
            <!-- Navigation items -->
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($page === 'home') ? 'active' : ''; ?>" href="<?php echo SITE_URL; ?>">
                            <i class="fas fa-home me-1"></i> Home
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($page === 'projects') ? 'active' : ''; ?>" href="<?php echo SITE_URL; ?>?page=projects">
                            <i class="fas fa-project-diagram me-1"></i> Projects
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($page === 'courses') ? 'active' : ''; ?>" href="<?php echo SITE_URL; ?>?page=courses">
                            <i class="fas fa-graduation-cap me-1"></i> Courses
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($page === 'articles') ? 'active' : ''; ?>" href="<?php echo SITE_URL; ?>?page=articles">
                            <i class="fas fa-newspaper me-1"></i> Articles
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($page === 'contact') ? 'active' : ''; ?>" href="<?php echo SITE_URL; ?>?page=contact">
                            <i class="fas fa-envelope me-1"></i> Contact
                        </a>
                    </li>
                </ul>
                
                <!-- Right side navigation -->
                <ul class="navbar-nav">
                    <!-- Theme toggle -->
                    <?php if (ENABLE_THEME_TOGGLE): ?>
                    <li class="nav-item">
                        <button class="btn btn-link nav-link" id="themeToggle" title="Toggle Theme">
                            <i class="fas fa-moon theme-icon"></i>
                        </button>
                    </li>
                    <?php endif; ?>
                    
                    <!-- Search -->
                    <li class="nav-item dropdown">
                        <button class="btn btn-link nav-link" data-mdb-toggle="dropdown">
                            <i class="fas fa-search"></i>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end p-3" style="width: 300px;">
                            <form action="<?php echo SITE_URL; ?>?page=search" method="GET">
                                <input type="hidden" name="page" value="search">
                                <div class="input-group">
                                    <input type="text" class="form-control" name="q" placeholder="Search projects, courses...">
                                    <button class="btn btn-primary" type="submit">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </li>
                    
                    <?php if (isLoggedIn()): ?>
                        <!-- User menu -->
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" data-mdb-toggle="dropdown">
                                <i class="fas fa-user-circle me-1"></i>
                                <?php echo sanitize($_SESSION['user_name']); ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="<?php echo SITE_URL; ?>?page=dashboard">
                                    <i class="fas fa-tachometer-alt me-2"></i> Dashboard
                                </a></li>
                                <li><a class="dropdown-item" href="<?php echo SITE_URL; ?>?page=profile">
                                    <i class="fas fa-user me-2"></i> Profile
                                </a></li>
                                <li><a class="dropdown-item" href="<?php echo SITE_URL; ?>?page=downloads">
                                    <i class="fas fa-download me-2"></i> Downloads
                                </a></li>
                                <?php if (isAdmin()): ?>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="<?php echo SITE_URL; ?>/admin">
                                    <i class="fas fa-cog me-2"></i> Admin Panel
                                </a></li>
                                <?php endif; ?>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="<?php echo SITE_URL; ?>/api/auth.php?action=logout">
                                    <i class="fas fa-sign-out-alt me-2"></i> Logout
                                </a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <!-- Login/Register -->
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo SITE_URL; ?>?page=login">
                                <i class="fas fa-sign-in-alt me-1"></i> Login
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="btn btn-primary btn-sm ms-2" href="<?php echo SITE_URL; ?>?page=register">
                                <i class="fas fa-user-plus me-1"></i> Sign Up
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
    
    <!-- Main content wrapper -->
    <main class="main-content"><?php // Content will be inserted here ?>
