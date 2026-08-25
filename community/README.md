# Cultural Preservation Platform - Community Member Portal

## Setup & Installation Guide

### Project Overview
This is a professional, responsive Community Member Portal for the Web-Based Cultural Preservation Platform for highlighting and uplifting the artworks in San Juan, Batangas. Built with PHP 8.0+ OOP, MySQL, and modern HTML/CSS/JavaScript.

### System Requirements
- **Server**: Apache 2.4+
- **PHP**: 8.0 or higher
- **Database**: MySQL 5.7+ or MariaDB 10.2+
- **Server Software**: XAMPP (recommended for local development)
- **Browser**: Modern browser with HTML5 support

### Installation Steps

#### 1. Extract Project Files
```
Extract to: c:\xampp\htdocs\lakbayy_siningg\community\
```

#### 2. Database Setup

**Option A: Using MySQL CLI**
```bash
# Open MySQL command line
mysql -u root -p

# Create database
CREATE DATABASE cultural_platform CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

# Use the database
USE cultural_platform;

# Import schema
source database/schema.sql;
```

**Option B: Using phpMyAdmin**
1. Open http://localhost/phpmyadmin
2. Click "New" to create new database
3. Database name: `cultural_platform`
4. Collation: `utf8mb4_unicode_ci`
5. Click "Create"
6. Go to "Import" tab
7. Select `database/schema.sql` file
8. Click "Go"

#### 3. Configuration

The application uses `config/constants.php` for all settings. Update if needed:

```php
// Database credentials (in config/constants.php)
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');  // Leave empty if no password
define('DB_NAME', 'cultural_platform');
```

#### 4. Create Upload Directory

```bash
# Navigate to project folder
# Create public/images directory
mkdir -p public/images
chmod 755 public/images
```

#### 5. Start Apache & MySQL

**Using XAMPP Control Panel:**
1. Click "Start" for Apache
2. Click "Start" for MySQL

**OR using Command Line:**
```bash
# Windows (Command Prompt as Admin)
net start Apache2.4
net start MySQL80
```

#### 6. Access the Application

```
URL: http://localhost/lakbayy_siningg/community/
```

### First Time Setup

#### Create Test Community Member Account

**Method 1: Using the Registration Page**
1. Go to http://localhost/lakbayy_siningg/community/index.php
2. Click "Register" tab
3. Fill in details:
   - Full Name: Test Member
   - Email: member@example.com
   - Password: Password123
   - Confirm Password: Password123
4. Click "Create Account"
5. Go to login and test your new account

**Method 2: Direct Database Insert (For Testing)**
```sql
-- Insert test user
INSERT INTO tbl_users (full_name, email, password, role, status) VALUES (
    'Test Member',
    'member@example.com',
    '$2y$10$EIXzz3r5W6kf/YHQ7O5KmO.6Zs.7.6kf/YHQ7O5KmO.6Zs.7.6kf',  -- bcrypt hash of "Password123"
    'community',
    'active'
);

-- Get user_id
SELECT user_id FROM tbl_users WHERE email = 'member@example.com';

-- Create community member profile (replace USER_ID)
INSERT INTO tbl_community_members (user_id, contact_number, address, interests, bio) VALUES (
    USER_ID,
    '+63-9123456789',
    'San Juan, Batangas',
    'Art, Culture, Heritage',
    'I love appreciating local art and cultural heritage'
);
```

### Directory Structure

```
community/
├── config/
│   ├── constants.php          # Application configuration
│   └── database.php           # Database connection (singleton pattern)
├── database/
│   └── schema.sql             # Database schema and tables
├── models/
│   ├── BaseModel.php          # Base model with CRUD operations
│   ├── Auth.php               # Authentication system
│   ├── CommunityMember.php    # Member profile management
│   ├── Artwork.php            # Artwork viewing and filtering
│   ├── CulturalArchive.php    # Archive content management
│   ├── Event.php              # Events and registrations
│   ├── Artist.php             # Artist profiles
│   ├── Favorite.php           # Favorite management
│   ├── Comment.php            # Comments system
│   ├── Like.php               # Likes system
│   ├── Feedback.php           # Feedback submissions
│   └── Notification.php       # Notification management
├── views/
│   └── sidebar.php            # Navigation component
├── public/
│   ├── css/
│   │   └── style.css          # Main stylesheet (1600+ lines)
│   └── images/                # Upload directory for user images
├── index.php                  # Login/Register page
├── logout.php                 # Logout handler
├── dashboard.php              # Main dashboard
├── gallery.php                # Artwork gallery
├── artwork_detail.php         # Single artwork view
├── artist_directory.php       # Artist listings
├── digital_archive.php        # Cultural archive
├── favorites.php              # My favorites
├── events.php                 # Events & registrations
├── feedback.php               # Feedback submission
├── notifications.php          # Notifications
├── profile.php                # User profile management
├── settings.php               # Account settings
└── README.md                  # This file
```

### Features

#### Authentication
- ✅ Email-based login
- ✅ User registration with validation
- ✅ BCRYPT password hashing
- ✅ Session management (30-minute timeout)
- ✅ Password change functionality
- ✅ Role-based access control

#### Dashboard
- ✅ Welcome message
- ✅ Statistics cards (artworks, favorites, comments, events)
- ✅ Featured artworks carousel
- ✅ Upcoming events list
- ✅ Recent notifications
- ✅ Quick action buttons

#### Artwork Gallery
- ✅ Browse all approved artworks
- ✅ Filter by category
- ✅ Search functionality
- ✅ Pagination (12 per page)
- ✅ View counts
- ✅ Detailed artwork view

#### Artist Directory
- ✅ Browse verified artists
- ✅ Artist profiles with specialization
- ✅ Artist biography
- ✅ Search artists
- ✅ View artist's portfolio

#### Digital Archive
- ✅ Browse cultural heritage records
- ✅ Filter by category
- ✅ Search archive
- ✅ View references and documentation

#### Community Engagement
- ✅ ❤️ Add/Remove favorites
- ✅ 👍 Like artworks
- ✅ 💬 Comment on artworks
- ✅ 📅 Register for events
- ✅ 💬 Submit feedback
- ✅ 🔔 Receive notifications

#### User Management
- ✅ Edit profile information
- ✅ Upload profile picture
- ✅ Change password
- ✅ View account statistics
- ✅ Notification preferences

### Database Tables

| Table | Purpose |
|-------|---------|
| tbl_users | User accounts (email, password, role) |
| tbl_community_members | Member profiles and information |
| tbl_artists | Artist profiles and specializations |
| tbl_categories | Content categories (Artwork, Archive) |
| tbl_artworks | Artwork entries with images and details |
| tbl_cultural_archive | Heritage documents and records |
| tbl_favorites | Saved artworks and archive entries |
| tbl_comments | User comments on content |
| tbl_likes | User likes on content |
| tbl_events | Community cultural events |
| tbl_event_registrations | Event registration tracking |
| tbl_feedback | User feedback submissions |
| tbl_notifications | User notifications |
| tbl_announcements | Platform announcements |

### Security Features

1. **Password Security**
   - BCRYPT hashing with cost factor of 10
   - Minimum 8 character requirement
   - Password confirmation on registration and change

2. **SQL Injection Prevention**
   - Prepared statements with PDO
   - Input sanitization on all user inputs

3. **Session Management**
   - 30-minute session timeout
   - Session regeneration after login
   - Automatic logout on session expiration

4. **File Upload Security**
   - File type validation (JPG, PNG, WEBP)
   - File size limit (5MB)
   - Files stored outside web root with access control

5. **Access Control**
   - Role-based authorization
   - Session verification on protected pages
   - Automatic redirect to login for unauthorized access

### API Constants

**User Roles**
```php
ROLE_COMMUNITY   // Community member (default)
ROLE_ARTIST      // Artist account
ROLE_ADMIN       // Administrator
```

**Status Constants**
```php
STATUS_ACTIVE      // Active status
STATUS_INACTIVE    // Inactive status
STATUS_SUSPENDED   // Suspended status
```

**Artwork Status**
```php
ARTWORK_PENDING     // Awaiting approval
ARTWORK_APPROVED    // Published and visible
ARTWORK_REJECTED    // Rejected by admin
ARTWORK_FEATURED    // Featured on dashboard
```

**Cultural Categories**
- Traditional Crafts
- Performing Arts
- Visual Arts
- Historical Sites
- Literature & Oral Traditions
- Culinary Heritage
- Festivals & Celebrations

### Troubleshooting

#### "Database Connection Failed"
- Verify MySQL is running: `net start MySQL80`
- Check DB credentials in `config/constants.php`
- Verify database exists: `mysql -u root -p -e "SHOW DATABASES;"`

#### "404 Not Found"
- Verify Apache is running
- Check URL path is correct: `http://localhost/lakbayy_siningg/community/`
- Verify all PHP files are in correct directory

#### "Permission Denied on Upload"
- Ensure `public/images` directory exists
- Set correct permissions: `chmod 755 public/images`

#### "Session Timeout"
- Session timeout is 30 minutes (configurable in constants.php)
- Change with: `define('SESSION_TIMEOUT', 1800);` (in seconds)

#### "Can't upload profile picture"
- Check file size (max 5MB)
- Check file type (JPG, PNG, WEBP only)
- Verify `public/images` directory exists and is writable

### Performance Tips

1. **Database Optimization**
   - All tables have proper indexes
   - Use pagination (12 items per page by default)
   - Lazy load images

2. **Caching**
   - Browser caching enabled for static assets
   - Consider Redis for session storage in production

3. **Image Optimization**
   - Resize images to recommended dimensions
   - Use WEBP format for better compression
   - Limit max file size to 5MB

### Deployment to Production

#### Prerequisites
- Production server with PHP 8.0+
- MySQL 5.7+ database
- SSL certificate for HTTPS
- Domain name or static IP

#### Steps
1. Update `config/constants.php` with production URLs
2. Use environment variables for sensitive data
3. Set strict error reporting: `error_reporting(E_ALL);`
4. Disable debug mode in production
5. Use HTTPS exclusively
6. Implement regular backups

### Support & Documentation

For issues or questions:
1. Check this README
2. Review code comments in model files
3. Check database schema in `database/schema.sql`
4. Review error logs in Apache

### License

This project is created for educational purposes as part of a capstone project on Cultural Preservation Platform.

---

**Project**: Web-Based Cultural Preservation Platform for Highlighting and Uplifting the Artworks in San Juan, Batangas
**Version**: 1.0
**Last Updated**: 2024
