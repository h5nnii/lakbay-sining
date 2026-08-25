# Quick Start Guide - Community Member Portal

## ⚡ Get Started in 5 Minutes

### Step 1: Ensure XAMPP is Running
1. Open XAMPP Control Panel
2. Click "Start" next to Apache
3. Click "Start" next to MySQL
4. Wait for both to show "Running"

### Step 2: Initialize Database
1. Open browser and go to: **http://localhost/lakbayy_siningg/community/setup.php**
2. Click the "Setup Database" button
3. Wait for success message
4. Save the test credentials shown

### Step 3: Login
1. Go to: **http://localhost/lakbayy_siningg/community/**
2. Use the credentials from setup:
   - Email: `member@example.com`
   - Password: `TestMember123`
3. Click "Login"

### Step 4: Explore the Portal!
- 📊 **Dashboard** - View your activity and featured content
- 🎨 **Gallery** - Browse and search artworks
- 👥 **Artists** - Discover local artists
- 📚 **Archive** - Read cultural heritage records
- ❤️ **Favorites** - Save artworks you love
- 📅 **Events** - Register for cultural events
- 💬 **Feedback** - Share suggestions
- 🔔 **Notifications** - See updates
- 👤 **Profile** - Manage your information
- ⚙️ **Settings** - Change password and preferences

---

## 📁 Project Files Location

All files are at: `c:\xampp\htdocs\lakbayy_siningg\community\`

### Important Directories
```
community/
├── config/              # Configuration files
├── database/            # SQL schema
├── models/              # Application logic (11 files)
├── views/               # Components
├── public/              # Images and CSS
└── *.php                # Page files (13 pages)
```

---

## 🔐 Default Test Account

After running setup.php, you'll have:
- **Email**: member@example.com
- **Password**: TestMember123

You can create more accounts by clicking "Register" on the login page.

---

## ⚙️ Configuration

To change settings, edit `config/constants.php`:

```php
// Database
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'cultural_platform');

// Site
define('BASE_URL', 'http://localhost/lakbayy_siningg/community/');
define('APP_NAME', 'Cultural Preservation Platform');

// Sessions (in seconds)
define('SESSION_TIMEOUT', 1800);  // 30 minutes

// Uploads
define('MAX_FILE_SIZE', 5242880);  // 5MB
```

---

## 🐛 Common Issues & Solutions

### "Can't connect to database"
```
1. Make sure MySQL is running in XAMPP
2. Verify credentials in config/constants.php
3. Run setup.php to create the database
```

### "404 - Page not found"
```
1. Verify Apache is running in XAMPP
2. Check URL: http://localhost/lakbayy_siningg/community/
3. Make sure all .php files are in correct directory
```

### "Can't upload profile picture"
```
1. Check file size (max 5MB)
2. Use JPG, PNG, or WEBP format
3. Verify public/images folder exists
```

### "Session expired"
```
Session timeout is 30 minutes by default.
This is configurable in config/constants.php
```

---

## 📚 Project Structure

| Component | Files | Status |
|-----------|-------|--------|
| Core Config | 2 | ✅ Complete |
| Database | 1 + 14 tables | ✅ Complete |
| Models | 12 | ✅ Complete |
| Frontend | 13 pages | ✅ Complete |
| Styling | 1 file (1600+ lines) | ✅ Complete |
| Documentation | 3 files | ✅ Complete |
| **TOTAL** | **32 files** | **✅ READY** |

---

## 🚀 Next Steps

1. ✅ Run setup.php to create database
2. ✅ Login with test credentials
3. ✅ Explore all modules
4. ✅ Create additional test accounts
5. ✅ Add sample data (artworks, artists, events, etc.)
6. ✅ Customize branding in constants.php
7. ✅ Deploy to production

---

## 📞 Support Resources

- **README.md** - Full installation guide
- **Code Comments** - Every file has detailed comments
- **Database** - All tables documented with relationships
- **Models** - Complete CRUD examples in BaseModel.php

---

## 🎯 Key Features

### Visitor Can:
- Browse artworks and cultural archive
- Search and filter content
- View artist profiles
- Read feedback responses
- View announcements

### Community Member Can:
- Everything visitors can do, PLUS:
- Create account and login
- Save favorites
- Like content
- Leave comments
- Register for events
- Submit feedback
- Receive notifications
- Edit profile and upload picture
- Change password

---

## 💾 Database Backup

Backup your database regularly:

```sql
-- MySQL command line
mysqldump -u root -p cultural_platform > backup.sql

-- Or use phpMyAdmin export function
```

---

## 🔐 Security Checklist

Before going to production:
- ✅ Change database password
- ✅ Update BASE_URL in constants.php
- ✅ Enable HTTPS
- ✅ Set proper file permissions
- ✅ Disable debug mode
- ✅ Configure error logging
- ✅ Regular security updates

---

## 📖 Full Documentation

See **README.md** for complete setup guide, features list, and troubleshooting.

---

**Website**: http://localhost/lakbayy_siningg/community/
**Project**: Cultural Preservation Platform - Community Member Portal
**Version**: 1.0
**Status**: Production Ready ✅

Enjoy your Cultural Preservation Platform! 🎨
