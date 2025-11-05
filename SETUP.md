# Neural Nexus - Setup Guide

## Overview
Neural Nexus is a comprehensive AI & Robotics learning platform built with PHP, MySQL, and modern web technologies. This guide will help you set up and run the platform locally.

## Prerequisites
- XAMPP (or similar PHP development environment)
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web browser (Chrome, Firefox, Safari, Edge)

## Installation Steps

### 1. Database Setup
1. Start XAMPP and ensure Apache and MySQL are running
2. Open phpMyAdmin (http://localhost/phpmyadmin)
3. Import the database schema:
   - Navigate to the `database/` folder
   - Import `schema.sql` to create the database and tables
   - The script will create a database named `neural_nexus`

### 2. Configuration
1. Update database credentials in `config/database.php` if needed:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'neural_nexus');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   ```

2. Review site configuration in `config/config.php`:
   - Update `SITE_URL` if not using default localhost setup
   - Configure email settings for future use
   - Set up file upload limits and allowed types

### 3. Directory Permissions
Ensure the following directories are writable:
- `uploads/` (for user uploads)
- `uploads/profiles/` (for profile pictures)
- `uploads/projects/` (for project files)
- `uploads/courses/` (for course materials)
- `uploads/temp/` (for temporary files)

### 4. Access the Platform
1. Open your web browser
2. Navigate to `http://localhost/Neural Nexus`
3. You should see the Neural Nexus homepage

## Default Admin Account
The database schema includes a default admin account:
- **Email**: admin@neuralnexus.com
- **Password**: admin123
- **Role**: Administrator

**Important**: Change this password immediately after first login!

## Platform Features

### User Features ✅
- **Authentication System**: Complete signup, login, password reset
- **Responsive Design**: Mobile-first design with dark/light themes
- **Project Browser**: Filter, search, and download AI/Robotics projects
- **Course Catalog**: Browse and enroll in courses
- **User Dashboard**: Track progress and manage downloads
- **Profile Management**: Update profile, change password, manage settings
- **Contact System**: Contact form with admin notifications

### Admin Features ✅
- **Admin Dashboard**: Overview of platform statistics
- **User Management**: View, edit, block/unblock users
- **Content Management**: Ready for projects and courses management
- **Analytics**: Basic reporting and statistics
- **System Status**: Monitor platform health

### Technical Features ✅
- **Secure File Downloads**: Token-based download system
- **Database Security**: Prepared statements, input sanitization
- **Modern UI**: MDBootstrap with custom Neural Nexus theme
- **API Architecture**: RESTful APIs for all major functions
- **Responsive Design**: Works on desktop, tablet, and mobile

## File Structure
```
Neural Nexus/
├── admin/                  # Admin panel
│   ├── sections/          # Admin sections
│   └── index.php          # Admin entry point
├── api/                   # API endpoints
│   ├── auth.php          # Authentication API
│   ├── contact.php       # Contact form API
│   ├── download.php      # Download management
│   ├── profile.php       # Profile management
│   ├── serve-file.php    # Secure file serving
│   └── serve-zip.php     # ZIP file serving
├── assets/               # Static assets
│   ├── css/             # Stylesheets
│   └── js/              # JavaScript files
├── config/              # Configuration files
│   ├── config.php       # Main configuration
│   └── database.php     # Database connection
├── database/            # Database files
│   └── schema.sql       # Database schema
├── includes/            # Common includes
│   ├── header.php       # Site header
│   └── footer.php       # Site footer
├── pages/               # Page templates
│   ├── home.php         # Homepage
│   ├── projects.php     # Projects listing
│   ├── courses.php      # Courses listing
│   ├── login.php        # Login page
│   ├── register.php     # Registration page
│   ├── dashboard.php    # User dashboard
│   ├── profile.php      # User profile
│   ├── contact.php      # Contact page
│   └── 404.php          # Error page
├── uploads/             # User uploads (create these directories)
│   ├── profiles/        # Profile pictures
│   ├── projects/        # Project files
│   ├── courses/         # Course materials
│   └── temp/            # Temporary files
├── index.php            # Main entry point
├── README.md            # Project documentation
└── SETUP.md             # This setup guide
```

## Next Steps (Optional)

### 1. Add Sample Content
- Create categories for AI, Robotics, Machine Learning, etc.
- Add sample projects with files
- Create sample courses
- Upload featured images

### 2. Configure Email (Future)
- Set up SMTP credentials in `config/config.php`
- Implement email verification
- Set up password reset emails
- Configure contact form notifications

### 3. Payment Integration (Future)
- Choose payment gateway (Razorpay, Stripe, PayPal)
- Configure API credentials
- Implement premium content access
- Set up subscription management

### 4. Advanced Features (Future)
- Course video streaming
- Interactive coding environments
- Discussion forums
- Certificate generation
- Mobile app API

## Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Check XAMPP MySQL is running
   - Verify database credentials in `config/database.php`
   - Ensure `neural_nexus` database exists

2. **File Upload Issues**
   - Check directory permissions for `uploads/` folder
   - Verify PHP upload limits in `php.ini`
   - Ensure web server has write access

3. **Styling Issues**
   - Clear browser cache
   - Check if CSS files are loading correctly
   - Verify `ASSETS_URL` in configuration

4. **Login Issues**
   - Use default admin credentials: admin@neuralnexus.com / admin123
   - Check if sessions are working
   - Verify user exists in database

### Support
For additional support or questions:
- Check the documentation in `README.md`
- Review the code comments for implementation details
- Ensure all prerequisites are met

## Security Notes
- Change default admin password immediately
- Keep PHP and MySQL updated
- Use HTTPS in production
- Regularly backup your database
- Monitor file upload directories
- Review user permissions regularly

## Performance Tips
- Enable PHP OPcache in production
- Optimize database queries
- Implement caching for static content
- Compress images and assets
- Use CDN for better performance

---

**Congratulations!** Your Neural Nexus platform is now ready to use. Start by logging in with the admin account and exploring the features.
