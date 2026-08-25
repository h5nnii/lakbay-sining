# 🚀 Quick Setup Guide

## 5-Minute Installation

### Prerequisites
- XAMPP (or PHP 7.4+, MySQL 5.7+)
- Web Browser
- Text Editor (optional)

---

## Step 1: Prepare Environment (1 min)
```bash
# Start XAMPP Control Panel
# Click "Start" next to Apache and MySQL
```

---

## Step 2: Extract Project (1 min)
```bash
# Project should be in:
C:\xampp\htdocs\lakbayy_siningg\
```

---

## Step 3: Import Database (1 min)
1. Open browser → `http://localhost/phpmyadmin`
2. Click **"Import"** tab
3. Click **"Choose File"**
4. Select: `database/cultural_platform.sql`
5. Click **"Go"**
6. Wait for success message ✓

---

## Step 4: Login (30 sec)
1. Go to: `http://localhost/lakbayy_siningg/login.php`
2. Enter credentials:
   - **Email**: `admin@culturalplatform.ph`
   - **Password**: `Admin@2024`
3. Click **"Sign In"**

---

## Step 5: Explore Dashboard ✅
You're now logged in! Explore:
- 📊 Dashboard (Overview)
- 👥 Users (User Management)
- 🎭 Artists (Artist Management)
- 🖼️ Artworks (Artwork Management)
- 📚 Archive (Digital Archive)
- 📅 Events (Event Management)
- 💬 Feedback (Feedback Management)
- 📢 Announcements (Announcements)
- 📈 Reports (Analytics)
- 🔐 Audit Logs (Activity Tracking)
- ⚙️ Settings (Configuration)

---

## 🔒 Important: Change Default Password

1. Go to Settings ⚙️
2. Under "Security Settings", click "Change Password"
3. Enter:
   - Current: `Admin@2024`
   - New: Your strong password
   - Confirm: Your strong password
4. Save ✓

---

## 📱 Responsive Features

Test on different screen sizes:
- Desktop ✅ (Full features)
- Tablet ✅ (Optimized layout)
- Mobile ✅ (Collapsible menu)

---

## 🔑 File Structure Overview

```
lakbayy_siningg/
├── login.php ..................... Login page
├── admin/
│   ├── dashboard.php ............. Main dashboard
│   ├── users.php ................. User management
│   ├── artists.php ............... Artist profiles
│   ├── artworks.php .............. Artwork review
│   ├── archive.php ............... Cultural archive
│   ├── events.php ................ Event management
│   ├── feedback.php .............. User feedback
│   ├── announcements.php ......... Announcements
│   ├── reports.php ............... Analytics
│   ├── audit_logs.php ............ Activity logs
│   ├── settings.php .............. Configuration
│   ├── header.php ................ Navigation
│   ├── footer.php ................ Scripts
│   └── logout.php ................ Logout
├── config/
│   └── database.php .............. Database config
├── models/
│   ├── Auth.php .................. Authentication
│   ├── User.php .................. User model
│   ├── Artist.php ................ Artist model
│   ├── Artwork.php ............... Artwork model
│   ├── Archive.php ............... Archive model
│   ├── Event.php ................. Event model
│   ├── Dashboard.php ............. Stats
│   ├── AuditLog.php .............. Logging
│   ├── Feedback.php .............. Feedback
│   └── Announcement.php .......... Announcements
├── assets/
│   ├── css/style.css ............. Main stylesheet (2000+ lines)
│   ├── js/app.js ................. JavaScript utilities
│   └── uploads/ .................. User uploads
├── database/
│   └── cultural_platform.sql ..... Database schema
└── README.md ..................... Full documentation
```

---

## 🛠️ Configuration

### Database Settings
Edit `config/database.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'cultural_platform');
```

### Base URL
Auto-detected from server, but can be set in `config/database.php`:
```php
define('BASE_URL', 'http://localhost/lakbayy_siningg/');
```

---

## ✅ Features Overview

### 🔐 Security
- ✓ Password hashing (bcrypt)
- ✓ SQL injection prevention
- ✓ Session management (1 hour timeout)
- ✓ Role-based access control
- ✓ Audit logging
- ✓ XSS protection

### 📊 Dashboard
- ✓ 8 statistics cards
- ✓ Recent activities feed
- ✓ Quick action buttons
- ✓ Real-time data

### 👥 User Management
- ✓ CRUD operations
- ✓ Role assignment
- ✓ Status management
- ✓ Search functionality

### 🎭 Artist Management
- ✓ Artist profiles
- ✓ Registration approval
- ✓ Portfolio tracking

### 🖼️ Artwork Management
- ✓ Artwork review workflow
- ✓ Approve/reject system
- ✓ Feature artworks
- ✓ Status filtering

### 📚 Archive Management
- ✓ Heritage documentation
- ✓ Multiple categories
- ✓ Media attachments

### 📅 Event Management
- ✓ Event creation
- ✓ Registration tracking
- ✓ Event scheduling

### 📊 Reporting
- ✓ Monthly trends
- ✓ Top artists
- ✓ Category statistics
- ✓ Export options

### 🔐 Audit Logs
- ✓ Complete activity trail
- ✓ IP tracking
- ✓ Timestamp logging
- ✓ Search & filter

---

## 🐛 Troubleshooting

### "Database Connection Failed"
✓ Start MySQL in XAMPP Control Panel

### "Page not found (404)"
✓ Check URL: `http://localhost/lakbayy_siningg/login.php`

### "Session Expired"
✓ Login again - sessions timeout after 1 hour of inactivity

### "Access Denied"
✓ Verify user role is "Super Administrator"

### "CSS/JS Not Loading"
✓ Press Ctrl+F5 to hard refresh browser cache

---

## 📞 Support

**For issues or questions:**
1. Check the full README.md
2. Review the code comments
3. Check browser console (F12 → Console)
4. Check server error logs

---

## 🎯 Next Steps

After setup, consider:
1. Change admin password ✓
2. Add more users
3. Test all modules
4. Review audit logs
5. Configure settings
6. Backup database
7. Plan maintenance schedule

---

## 📋 System Requirements

| Requirement | Min | Recommended |
|-------------|-----|-------------|
| PHP | 7.4 | 8.0+ |
| MySQL | 5.7 | 8.0+ |
| RAM | 512MB | 2GB |
| Storage | 100MB | 500MB |
| Browser | Any modern | Chrome/Firefox |

---

## 🎨 UI Theme Features

- **Colors**: Filipino heritage-inspired palette
- **Layout**: Card-based dashboard
- **Responsive**: Mobile-first design
- **Icons**: Unicode/emoji based
- **Typography**: Professional sans-serif
- **Animations**: Smooth CSS transitions

---

## ✨ Production Deployment Checklist

Before going live:
- [ ] Change all default passwords
- [ ] Configure SSL/HTTPS
- [ ] Set up database backups
- [ ] Configure email (SMTP)
- [ ] Test on multiple browsers
- [ ] Optimize database indexes
- [ ] Set up monitoring
- [ ] Create backup plan
- [ ] Document API/integrations
- [ ] Train administrators

---

## 📚 Additional Resources

- Full Documentation: `README.md`
- Database Schema: `database/cultural_platform.sql`
- CSS Reference: `assets/css/style.css`
- JavaScript Utilities: `assets/js/app.js`

---

**Status**: ✅ Ready to Use | **Version**: 1.0.0 | **Updated**: 2024

🎨 **"Preserving Cultural Heritage, Celebrating Local Artistry"** 🎨
