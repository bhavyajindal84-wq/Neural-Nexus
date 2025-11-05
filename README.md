# Neural Nexus - AI & Robotics Innovation Hub

A modern digital platform for exploring, learning, and accessing AI & Robotics content, projects, and digital resources.

## Features

### User Features
- **Authentication**: Signup/Login with profile management
- **Learning Platform**: Interactive courses and tutorials
- **Project Resources**: Downloadable AI/Robotics projects
- **Community**: Discussion forums and support
- **Responsive Design**: Mobile-first, dark/light themes

### Admin Features
- **Content Management**: Projects, courses, articles
- **User Management**: Registration, progress tracking
- **Analytics**: User engagement and revenue reports
- **Payment Integration**: Razorpay/Stripe support

## Tech Stack
- **Frontend**: PHP + MDBootstrap (Material Design)
- **Backend**: PHP
- **Database**: MySQL
- **Payment**: Razorpay/Stripe APIs
- **Future**: AI APIs (OpenAI, Hugging Face)

## Installation

1. Clone to your XAMPP htdocs directory
2. Import the database schema from `database/schema.sql`
3. Configure database connection in `config/database.php`
4. Set up payment gateway credentials in `config/payment.php`
5. Access via `http://localhost/Neural Nexus`

## Project Structure

```
Neural Nexus/
├── admin/              # Admin dashboard
├── api/                # API endpoints
├── assets/             # CSS, JS, images
├── config/             # Configuration files
├── database/           # Database schema and migrations
├── includes/           # Common PHP includes
├── pages/              # User-facing pages
├── uploads/            # User uploaded files
└── vendor/             # Third-party libraries
```

## License
MIT License - See LICENSE file for details
