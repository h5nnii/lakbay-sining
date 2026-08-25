# 🎨 Cultural Preservation Platform - Super Administrator Dashboard

## Project Title
**WEB-BASED CULTURAL PRESERVATION PLATFORM FOR HIGHLIGHTING AND UPLIFTING THE ARTWORKS IN SAN JUAN, BATANGAS**

### Capstone Project - Department of Computer Science

---

## 📋 Table of Contents
1. [Project Overview](#project-overview)
2. [Technology Stack](#technology-stack)
3. [Installation Guide](#installation-guide)
4. [Database Setup](#database-setup)
5. [Features](#features)
6. [File Structure](#file-structure)
7. [Security Features](#security-features)
8. [Module Documentation](#module-documentation)
9. [Default Credentials](#default-credentials)
10. [Support & Troubleshooting](#support--troubleshooting)

---

## 🌟 Project Overview

This is a professional, production-ready Super Administrator Dashboard for a cultural preservation platform that celebrates and preserves the artworks and cultural heritage of San Juan, Batangas.

The system features a **Three-Tier Architecture**:
- **Presentation Layer**: HTML5, CSS3, Bootstrap 5 (Responsive UI)
- **Application Layer**: PHP OOP with PDO (Business Logic)
- **Data Layer**: MySQL Database (Persistent Storage)

---

## 💻 Technology Stack

### Frontend
- **HTML5** - Semantic markup
- **CSS3** - Advanced styling with cultural theme
- **JavaScript (ES6+)** - Interactive features and utilities
- **Bootstrap 5** - Responsive framework

### Backend
- **PHP 7.4+** - Object-Oriented Programming
- **PDO (PHP Data Objects)** - Secure database connection
- **MySQL 5.7+** - Relational database

### Architecture
- **MVC-inspired** folder structure
- **Three-Tier Architecture** implementation
- **RBAC** (Role-Based Access Control)
- **Session Management** with timeout
- **Audit Logging** system

---

## 🚀 Installation Guide

### Prerequisites
- **XAMPP** (Apache, MySQL, PHP) or similar
- **PHP 7.4 or higher**
- **MySQL 5.7 or higher**
- **Web Browser** (Chrome, Firefox, Safari)

### Step 1: Extract Project Files
```bash
# Extract to XAMPP htdocs
C:\xampp\htdocs\lakbayy_siningg\
```

### Step 2: Start XAMPP
1. Open XAMPP Control Panel
2. Start **Apache** and **MySQL**
3. Ensure both are running (green indicators)

### Step 3: Import Database
1. Open **phpMyAdmin** (http://localhost/phpmyadmin)
2. Click **"Import"** tab
3. Select `database/cultural_platform.sql`
4. Click **"Go"** to import

### Step 4: Access the Platform
1. Open browser: `http://localhost/lakbayy_siningg/login.php`
2. Login with credentials (see Default Credentials section)

### Step 5: Configure Database (Optional)
Edit `config/database.php` if needed:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');        // Change if different
define('DB_PASS', '');             // Add password if set
define('DB_NAME', 'cultural_platform');
```

---

## 🗄️ Database Setup

### Automatic Setup (Recommended)
Run the SQL script from the database folder:
- File: `database/cultural_platform.sql`
- Method: phpMyAdmin Import or MySQL CLI

### Manual Setup
If automatic import fails, create database and tables manually:
```bash
mysql -u root -p < database/cultural_platform.sql
```

### Database Schema
- **tbl_users** - User accounts with roles
- **tbl_artists** - Artist profiles
- **tbl_artworks** - Artwork submissions
- **tbl_archive** - Cultural heritage archive
- **tbl_categories** - Content categories
- **tbl_events** - Platform events
- **tbl_feedback** - User feedback
- **tbl_announcements** - System announcements
- **tbl_reports** - Generated reports
- **tbl_audit_logs** - Activity tracking
- **tbl_settings** - System configuration

---

## ✨ Features

### 🔐 Authentication & Security
- ✅ Secure login with password hashing (bcrypt)
- ✅ Session management with timeout (1 hour)
- ✅ Role-Based Access Control (RBAC)
- ✅ Prepared statements (SQL Injection prevention)
- ✅ XSS protection
- ✅ CSRF token support
- ✅ Audit logging for all actions

### 📊 Dashboard
- ✅ Real-time statistics cards (8 metrics)
- ✅ Recent activities feed
- ✅ Quick action buttons
- ✅ System information display

### 👥 Module 1: User Management
- ✅ View all users
- ✅ Create new users
- ✅ Edit user information
- ✅ Delete users (with restrictions)
- ✅ Change user status (Active/Inactive/Suspended)
- ✅ Assign user roles
- ✅ Search functionality

### 🎭 Module 2: Artist Management
- ✅ View artist profiles
- ✅ Approve artist registrations
- ✅ View artist portfolio statistics
- ✅ Manage artist information
- ✅ Track artist activity

### 🖼️ Module 3: Artwork Management
- ✅ Review artwork submissions
- ✅ Approve/reject artworks
- ✅ Feature artworks
- ✅ Delete artworks
- ✅ Filter by status (Pending, Approved, Featured)
- ✅ View artwork details

### 📚 Module 4: Digital Archive
- ✅ Create archive entries
- ✅ Manage archive content
- ✅ Categorize heritage items
- ✅ Publish/draft entries
- ✅ Track creation metadata

### 📅 Module 5: Event Management
- ✅ Create events
- ✅ Edit event details
- ✅ Track registrations
- ✅ Manage event status
- ✅ Delete events

### 💬 Module 6: Feedback Management
- ✅ View user feedback
- ✅ Rate feedback quality
- ✅ Archive feedback
- ✅ Generate feedback reports

### 📢 Module 7: Announcements
- ✅ Create announcements
- ✅ Schedule announcements
- ✅ Edit announcements
- ✅ Delete announcements
- ✅ Set expiration dates

### 📈 Module 8: Reports & Analytics
- ✅ Monthly upload trends
- ✅ Most active artists
- ✅ Artwork categories statistics
- ✅ Export reports (CSV, JSON)

### 🔐 Module 9: Audit Logs
- ✅ Track all admin activities
- ✅ Filter by module/action
- ✅ View IP addresses
- ✅ Export audit trails
- ✅ Search functionality

### ⚙️ Module 10: Settings
- ✅ Website configuration
- ✅ Appearance settings
- ✅ Database management
- ✅ Email configuration
- ✅ Backup/restore database

---

## 📁 File Structure

```
lakbayy_siningg/
├── admin/                          # Admin dashboard pages
│   ├── dashboard.php              # Main dashboard
│   ├── users.php                  # User management
│   ├── artists.php                # Artist management
│   ├── artworks.php               # Artwork management
│   ├── archive.php                # Digital archive
│   ├── events.php                 # Event management
│   ├── feedback.php               # Feedback management
│   ├── announcements.php          # Announcements
│   ├── reports.php                # Reports & analytics
│   ├── audit_logs.php             # Audit logging
│   ├── settings.php               # System settings
│   ├── header.php                 # Navigation header
│   ├── footer.php                 # Footer & scripts
│   └── logout.php                 # Logout handler
│
├── config/
│   └── database.php               # Database configuration & PDO
│
├── models/                         # Data models (OOP)
│   ├── Auth.php                   # Authentication
│   ├── BaseModel.php              # Base model class
│   ├── User.php                   # User model
│   ├── Artist.php                 # Artist model
│   ├── Artwork.php                # Artwork model
│   ├── Archive.php                # Archive model
│   ├── Event.php                  # Event model
│   ├── Dashboard.php              # Dashboard model
│   └── AuditLog.php               # Audit logging model
│
├── controllers/                    # Controllers (ready for expansion)
│
├── views/                         # View templates (ready for expansion)
│
├── assets/
│   ├── css/
│   │   └── style.css              # Main CSS (2000+ lines)
│   ├── js/
│   │   └── app.js                 # JavaScript utilities
│   ├── images/                    # Image assets
│   ├── icons/                     # Icon assets
│   └── uploads/                   # User uploads directory
│
├── database/
│   └── cultural_platform.sql      # Database schema & seed data
│
├── login.php                      # Login page
└── README.md                      # This file
```

---

## 🔒 Security Features

### Authentication
- ✅ **Password Hashing**: Uses `password_hash()` with bcrypt algorithm
- ✅ **Password Verification**: Uses `password_verify()`
- ✅ **Session Management**: Regenerated after login
- ✅ **Session Timeout**: Auto-logout after 1 hour inactivity

### Data Protection
- ✅ **Prepared Statements**: All database queries use PDO prepared statements
- ✅ **Input Sanitization**: `htmlspecialchars()` and custom sanitization
- ✅ **Output Escaping**: All user output properly escaped
- ✅ **SQL Injection Prevention**: Parameterized queries throughout

### Access Control
- ✅ **Role-Based Access Control (RBAC)**:
  - Super Administrator (Full access)
  - Artist (Limited access)
  - Visitor (Read-only access)
- ✅ **Function-based restrictions**: `requireSuperAdmin()` method
- ✅ **Page-level verification**: Session verification on each page

### Audit & Logging
- ✅ **Complete audit trail**: All actions logged with timestamp
- ✅ **IP tracking**: Records user IP address
- ✅ **User agent logging**: Browser information captured
- ✅ **Change tracking**: Old and new values stored for updates

---

## 📖 Module Documentation

### Dashboard Module
**File**: `admin/dashboard.php`
- Displays 8 key statistics cards
- Shows recent activities (last 10 actions)
- Provides quick action buttons
- Real-time data from database

**Key Statistics**:
- Total Registered Artists
- Total Artworks
- Pending Artwork Approvals
- Approved Artworks
- Cultural Archive Entries
- Upcoming Events
- Feedback Count
- Total Visitors

### User Management Module
**File**: `admin/users.php`
- CRUD operations for users
- Search functionality
- Role assignment (Super Admin, Artist, Visitor)
- Status management (Active, Inactive, Suspended)
- Validation and error handling

### Artist Management Module
**File**: `admin/artists.php`
- View all artist profiles
- Approve artist registrations
- Track artist statistics
- View artist portfolio
- Edit artist information

### Artwork Management Module
**File**: `admin/artworks.php`
- Review artwork submissions
- Approve/reject workflow
- Feature artworks
- Delete artworks
- Filter by status
- Track approval history

### Digital Archive Module
**File**: `admin/archive.php`
- Create heritage archive entries
- Categorize cultural content
- Publish/draft management
- Media attachment support
- Search and filter

### Event Management Module
**File**: `admin/events.php`
- Create and edit events
- Track registrations
- Manage event status
- Set capacity limits
- Schedule events

### Feedback Management Module
**File**: `admin/feedback.php`
- View user feedback
- Rate and categorize feedback
- Archive old feedback
- Generate feedback reports
- Search functionality

### Announcements Module
**File**: `admin/announcements.php`
- Create announcements
- Schedule publication
- Set expiration dates
- Edit announcements
- Delete announcements

### Reports & Analytics Module
**File**: `admin/reports.php`
- Monthly upload trends chart
- Most active artists ranking
- Artwork categories breakdown
- Visitor statistics
- Export reports (CSV, PDF)

### Audit Logs Module
**File**: `admin/audit_logs.php`
- View complete activity log
- Filter by module/action/date
- Track IP addresses
- Export audit trail
- Search logs

### Settings Module
**File**: `admin/settings.php`
- Configure website name, tagline
- Manage contact information
- Database backup/restore
- Email configuration
- Upload size limits
- Session timeout settings

---

## 🔑 Default Credentials

### Super Administrator Account
```
Email: admin@culturalplatform.ph
Password: Admin@2024
```

**⚠️ IMPORTANT**: Change this password immediately after first login!

To reset password:
1. Login with default credentials
2. Navigate to dashboard
3. Use the password change function
4. Set a strong, unique password

---

## 🐛 Support & Troubleshooting

### Issue: "Database Connection Failed"
**Solution**:
1. Ensure MySQL is running
2. Check `config/database.php` credentials
3. Verify database name: `cultural_platform`
4. Check MySQL port (default: 3306)

### Issue: "Session Expired"
**Solution**:
1. Sessions timeout after 1 hour of inactivity
2. Login again to continue
3. Adjust timeout in `config/database.php`: `SESSION_TIMEOUT`

### Issue: "Access Denied"
**Solution**:
1. Verify user has "Super Administrator" role
2. Check if account is "Active" (not Suspended/Inactive)
3. Clear browser cache and cookies
4. Try different browser

### Issue: "File Upload Fails"
**Solution**:
1. Check max upload size: `config/database.php`
2. Ensure `assets/images/uploads/` folder exists
3. Verify folder permissions (755 recommended)
4. Check file type is allowed

### Issue: "CSS/JS Not Loading"
**Solution**:
1. Clear browser cache (Ctrl+Shift+Delete)
2. Hard refresh page (Ctrl+F5)
3. Check file paths in header.php
4. Verify BASE_URL in config/database.php

### Common Errors & Solutions

| Error | Cause | Solution |
|-------|-------|----------|
| **PDOException** | Database not running | Start MySQL service |
| **503 Service Unavailable** | Apache not running | Start Apache service |
| **Blank page** | PHP error | Check error logs in `tmp/` |
| **Login loop** | Session issue | Clear cookies, try different browser |
| **404 Not Found** | Wrong file path | Verify URL structure |

---

## 📱 Responsive Design

The platform is fully responsive and works on:
- ✅ Desktop (1920px and above)
- ✅ Laptop (1024px - 1920px)
- ✅ Tablet (768px - 1024px)
- ✅ Mobile (320px - 768px)

Mobile features:
- Collapsible sidebar
- Touch-friendly buttons
- Optimized tables
- Full-width forms

---

## 🎨 Design Theme

### Color Palette (Filipino Heritage Inspired)

| Color | Hex | Usage |
|-------|-----|-------|
| Dark Wood Brown | #5C4033 | Primary text, headers |
| Walnut Brown | #6B4F3A | Primary accent |
| Warm Beige | #D2B48C | Secondary accent |
| Light Cream | #F5F1E8 | Background |
| Gold | #C8A165 | Highlights, hover states |

### Typography
- Font Family: Segoe UI, Tahoma, Geneva, Verdana, sans-serif
- Heading Hierarchy: h1 (2.5rem) through h6 (1rem)
- Body Text: 1rem line-height 1.6

### Components
- Card-based layout
- Soft shadows
- Rounded corners (8-16px radius)
- Smooth transitions (0.3s)
- Gradient backgrounds

---

## 📝 Best Practices

### For Administrators
1. ✅ Change default password immediately
2. ✅ Review audit logs regularly
3. ✅ Backup database weekly
4. ✅ Keep software updated
5. ✅ Monitor system performance

### For Developers
1. ✅ Always use prepared statements
2. ✅ Sanitize all inputs
3. ✅ Escape all outputs
4. ✅ Log important actions
5. ✅ Test on multiple browsers
6. ✅ Follow MVC pattern
7. ✅ Document code changes

### For Users
1. ✅ Use strong passwords
2. ✅ Don't share credentials
3. ✅ Logout when done
4. ✅ Report suspicious activity
5. ✅ Follow data policies

---

## 📚 Additional Resources

### Documentation Files
- Database schema: `database/cultural_platform.sql`
- CSS reference: `assets/css/style.css`
- JavaScript utilities: `assets/js/app.js`

### External Links
- [PHP Manual](https://www.php.net/)
- [MySQL Documentation](https://dev.mysql.com/)
- [Bootstrap 5 Docs](https://getbootstrap.com/docs/5.0/)
- [PDO Tutorial](https://www.php.net/manual/en/book.pdo.php)

---

## ✅ Checklist for Production Deployment

- [ ] Change all default passwords
- [ ] Configure MySQL backup schedule
- [ ] Set up SSL certificate
- [ ] Configure SMTP for emails
- [ ] Enable HTTPS redirect
- [ ] Set up database replication
- [ ] Configure firewall rules
- [ ] Set up monitoring alerts
- [ ] Test disaster recovery
- [ ] Document system architecture
- [ ] Train administrators
- [ ] Create user manual
- [ ] Set up support ticketing

---

## 📞 Support & Contact

For technical support, contact:
- **Email**: support@culturalplatform.ph
- **Phone**: +63 (123) 456-7890
- **Hours**: Monday - Friday, 9:00 AM - 5:00 PM

---

## 📄 License & Copyright

This project is developed as a capstone project for:
- **Department of Computer Science**
- **Academic Year**: 2024-2025

---

## 🙏 Acknowledgments

Special thanks to:
- San Juan, Batangas local community
- Cultural heritage advocates
- Faculty advisors
- Development team

---

**Last Updated**: 2024
**Version**: 1.0.0 (Production Ready)
**Status**: ✅ Complete and Functional

---

*"Preserving Cultural Heritage, Celebrating Local Artistry"* 🎨🏛️
