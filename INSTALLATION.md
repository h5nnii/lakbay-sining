# Installation Guide - Cultural Preservation Platform

## Quick Start (5 Minutes)

### 1. Extract Project Files
```
Extract to: C:\xampp\htdocs\lakbayy_siningg
```

### 2. Create Database

**Method A: Using phpMyAdmin**
1. Go to `http://localhost/phpmyadmin`
2. Click "New" on the left sidebar
3. Create database: `cultural_platform`
4. Click "Import" tab
5. Select `database/cultural_platform.sql`
6. Click "Go"

**Method B: Using MySQL Command Line**
```bash
mysql -u root -p < C:\xampp\htdocs\lakbayy_siningg\database\cultural_platform.sql
```

### 3. Configure Database Connection

Edit `config/database.php`:
```php
private $host = 'localhost';              // MySQL Host
private $db_name = 'cultural_platform';   // Database name
private $db_user = 'root';               // MySQL username (default: root)
private $db_pass = '';                   // MySQL password (default: empty)
private $db_charset = 'utf8mb4';
```

### 4. Access the Application

**Admin Panel:**
```
URL: http://localhost/lakbayy_siningg/login.php
Email: admin@cultural.local
Password: Admin@123
```

---

## Detailed Setup Steps

### Step 1: System Requirements Verification

Ensure you have:
- [ ] PHP 8.0 or higher (`php -v`)
- [ ] MySQL 5.7 or higher (`mysql --version`)
- [ ] Apache web server (via XAMPP)
- [ ] 50 MB disk space minimum

### Step 2: File Permissions

Set proper permissions for upload directories:

**Windows (XAMPP):**
```
C:\xampp\htdocs\lakbayy_siningg\assets\uploads
C:\xampp\htdocs\lakbayy_siningg\assets\uploads\artworks
C:\xampp\htdocs\lakbayy_siningg\assets\uploads\profiles
```

Right-click each folder → Properties → Security → Edit → Grant full permissions

**Linux/Mac:**
```bash
chmod -R 755 /var/www/html/lakbayy_siningg/assets/uploads
chown -R www-data:www-data /var/www/html/lakbayy_siningg/assets
```

### Step 3: Database Setup

**Option 1: phpMyAdmin (GUI)**
```
1. Open: http://localhost/phpmyadmin
2. Login with root credentials
3. Click "New"
4. Database name: cultural_platform
5. Click "Create"
6. Go to "Import" tab
7. Browse and select: database/cultural_platform.sql
8. Click "Go"
```

**Option 2: MySQL CLI**
```bash
# Connect to MySQL
mysql -u root -p

# Enter password (press Enter if no password)

# Execute SQL file
source C:/xampp/htdocs/lakbayy_siningg/database/cultural_platform.sql;

# Or use one command
mysql -u root < C:/xampp/htdocs/lakbayy_siningg/database/cultural_platform.sql;
```

**Option 3: Navicat**
```
1. Open Navicat
2. Connect to local MySQL
3. New Database → cultural_platform
4. Right-click → Run SQL File
5. Select: database/cultural_platform.sql
```

### Step 4: Configuration

**Edit config/database.php:**
```php
<?php
class Database {
    private $host = 'localhost';           // Change if needed
    private $db_name = 'cultural_platform'; // Must match database name
    private $db_user = 'root';            // Your MySQL username
    private $db_pass = '';                // Your MySQL password
    // ... rest of file
}
```

**Edit config/constants.php (optional):**
```php
define('APP_URL', 'http://localhost/lakbayy_siningg');
define('RECORDS_PER_PAGE', 10);
define('SESSION_TIMEOUT', 1800); // 30 minutes
define('MAX_FILE_SIZE', 5242880); // 5MB
```

### Step 5: Verification

**Test database connection:**
1. Create file: `test_connection.php`
```php
<?php
require_once 'config/database.php';
$db = new Database();
$conn = $db->getConnection();
echo "Database connection successful!";
?>
```

2. Access: `http://localhost/lakbayy_siningg/test_connection.php`
3. Should display: "Database connection successful!"
4. Delete the test file after verification

### Step 6: Create Admin Account (If Needed)

**Via phpMyAdmin:**
```sql
INSERT INTO tbl_users (fullname, email, password, role, status) VALUES (
    'Administrator',
    'admin@cultural.local',
    '$2y$12$KIXVNn4MhvR5sD6Y8z9X9e.EQlJ5Y5L5m5Z5K5D5L5M5Z5m5Z5Q5m',
    'Super Administrator',
    'Active'
);
```

**Via phpMyAdmin UI:**
1. Select `cultural_platform` database
2. Click `tbl_users` table
3. Click "Insert" tab
4. Fill in the fields
5. Click "Go"

---

## Post-Installation Setup

### 1. Change Default Credentials

**After first login:**
1. Go to Admin Dashboard
2. Click Profile → Settings
3. Change admin password
4. Update organization details

### 2. Configure Email (Optional)

Go to Settings → Email Settings:
```
SMTP Server: smtp.gmail.com
SMTP Port: 587
Email: your-email@gmail.com
Password: your-app-password
```

### 3. Upload Organization Logo

Settings → General:
- Upload logo image
- Set website name
- Configure contact information

### 4. Create Categories

Settings → Categories:
- Add default categories
- Set category descriptions
- Assign icons/colors

### 5. Create Test Data (Optional)

```sql
-- Add test artist
INSERT INTO tbl_artists (user_id, biography, status) VALUES (1, 'Test Artist Bio', 'Active');

-- Add test artwork
INSERT INTO tbl_artworks (artist_id, title, description, category_id, status) 
VALUES (1, 'Test Artwork', 'Description', 1, 'Approved');
```

---

## Troubleshooting

### Issue: "Database connection failed"
**Solution:**
- [ ] Verify MySQL is running
- [ ] Check database credentials in config/database.php
- [ ] Ensure database `cultural_platform` exists
- [ ] Check user permissions
- [ ] Review PHP error logs

### Issue: "Headers already sent"
**Solution:**
- [ ] Check for whitespace before `<?php`
- [ ] Ensure no BOM in PHP files
- [ ] Check for output before header calls

### Issue: "Cannot upload files"
**Solution:**
- [ ] Check directory permissions (755+)
- [ ] Verify php.ini settings:
  ```
  upload_max_filesize = 64M
  post_max_size = 64M
  ```
- [ ] Check disk space availability

### Issue: "Session expires too quickly"
**Solution:**
- [ ] Increase `SESSION_TIMEOUT` in config/constants.php
- [ ] Check php.ini `session.gc_maxlifetime`

### Issue: "CSRF token mismatch"
**Solution:**
- [ ] Ensure cookies are enabled
- [ ] Check session configuration
- [ ] Clear browser cache

### Issue: "404 errors"
**Solution:**
- [ ] Verify `.htaccess` is in root directory
- [ ] Check Apache mod_rewrite is enabled
- [ ] Verify URL structure

---

## Security Hardening Checklist

**Production Deployment:**
- [ ] Change all default passwords
- [ ] Set strong permissions (755 for folders, 644 for files)
- [ ] Enable HTTPS/SSL
- [ ] Configure firewall rules
- [ ] Disable directory listing
- [ ] Set up daily backups
- [ ] Configure fail2ban (Linux)
- [ ] Set up logging and monitoring
- [ ] Create non-root database user
- [ ] Move sensitive files outside webroot

---

## Performance Optimization

**Apache Configuration:**
```apache
<IfModule mod_deflate.c>
    AddOutputFilterByType DEFLATE text/html text/plain text/xml text/css text/javascript
</IfModule>
```

**PHP Settings (php.ini):**
```ini
memory_limit = 256M
max_execution_time = 30
upload_max_filesize = 64M
post_max_size = 64M
```

**MySQL Optimization:**
```sql
-- Optimize tables
OPTIMIZE TABLE tbl_users, tbl_artworks, tbl_audit_logs;

-- Add indexes
CREATE INDEX idx_status ON tbl_artworks(status);
CREATE INDEX idx_user_id ON tbl_audit_logs(user_id);
```

---

## Backup & Recovery

**Backup Database:**
```bash
mysqldump -u root -p cultural_platform > backup_$(date +%Y%m%d).sql
```

**Restore Database:**
```bash
mysql -u root -p cultural_platform < backup_20240624.sql
```

**Backup Application Files:**
```bash
tar -czf lakbayy_siningg_backup.tar.gz lakbayy_siningg/
```

---

## Support & Documentation

- Documentation: README.md
- API Docs: (Future)
- Video Tutorials: (Future)
- Email Support: support@cultural.local

---

**Installation Guide Version**: 1.0
**Last Updated**: 2024