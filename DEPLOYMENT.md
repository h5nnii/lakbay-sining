# Production Deployment Guide

## Pre-Deployment Checklist

### Server Requirements
- [ ] PHP 8.0+ (check: `php -v`)
- [ ] MySQL 5.7+ (check: `mysql --version`)
- [ ] Apache with mod_rewrite enabled
- [ ] 1 GB RAM minimum
- [ ] 100 MB free disk space
- [ ] SSL certificate (https)
- [ ] Backup system in place

### Code Preparation
- [ ] Remove all debug code
- [ ] Set error reporting to logs only:
  ```php
  error_reporting(E_ALL);
  ini_set('display_errors', 0);
  ini_set('log_errors', 1);
  ```
- [ ] Update APP_URL to production domain
- [ ] Remove test files
- [ ] Minify CSS and JavaScript
- [ ] Compile any SCSS
- [ ] Remove version control files (.git, .env files)

---

## Database Setup

### 1. Create Database
```sql
CREATE DATABASE cultural_platform CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 2. Create Database User
```sql
CREATE USER 'cultural_user'@'localhost' IDENTIFIED BY 'secure_password_here';
GRANT ALL PRIVILEGES ON cultural_platform.* TO 'cultural_user'@'localhost';
FLUSH PRIVILEGES;
```

### 3. Import Schema
```bash
mysql -u cultural_user -p cultural_platform < database/cultural_platform.sql
```

---

## Server Configuration

### PHP Settings (php.ini)
```ini
; Memory and execution
memory_limit = 256M
max_execution_time = 30
max_input_time = 60

; File uploads
upload_max_filesize = 64M
post_max_size = 64M
file_uploads = On
upload_tmp_dir = /tmp

; Session settings
session.gc_maxlifetime = 1800
session.cookie_secure = On
session.cookie_httponly = On
session.cookie_samesite = Strict

; Error reporting
error_reporting = E_ALL
display_errors = Off
log_errors = On
error_log = /var/log/php_errors.log

; Security
disable_functions = exec,passthru,shell_exec,system,proc_open
option_force_long_filename_validation = On
safe_mode = On (if available)
```

### Apache Configuration
```apache
<Directory /var/www/html/lakbayy_siningg>
    Options -Indexes FollowSymLinks
    AllowOverride All
    Require all granted
    
    # Enable mod_rewrite
    <IfModule mod_rewrite.c>
        RewriteEngine On
        RewriteBase /
        RewriteRule ^index\.html$ - [L]
        RewriteCond %{REQUEST_FILENAME} !-f
        RewriteCond %{REQUEST_FILENAME} !-d
        RewriteRule . /index.php [L]
    </IfModule>
    
    # Compression
    <IfModule mod_deflate.c>
        AddOutputFilterByType DEFLATE text/html text/plain text/xml text/css text/javascript application/javascript
    </IfModule>
    
    # Caching
    <IfModule mod_expires.c>
        ExpiresActive On
        ExpiresByType image/jpeg "access plus 1 year"
        ExpiresByType image/gif "access plus 1 year"
        ExpiresByType image/png "access plus 1 year"
        ExpiresByType text/css "access plus 1 month"
        ExpiresByType application/javascript "access plus 1 month"
    </IfModule>
</Directory>
```

### MySQL Configuration
```ini
[mysqld]
max_connections = 100
wait_timeout = 600
character-set-server = utf8mb4
collation-server = utf8mb4_unicode_ci
```

---

## File Permissions

```bash
# Set ownership
chown -R www-data:www-data /var/www/html/lakbayy_siningg

# Set permissions
find /var/www/html/lakbayy_siningg -type d -exec chmod 755 {} \;
find /var/www/html/lakbayy_siningg -type f -exec chmod 644 {} \;

# Writable directories
chmod 775 /var/www/html/lakbayy_siningg/assets/uploads
chmod 775 /var/www/html/lakbayy_siningg/assets/logs

# Secure configuration
chmod 600 /var/www/html/lakbayy_siningg/config/database.php
chmod 600 /var/www/html/lakbayy_siningg/config/constants.php
```

---

## Security Hardening

### 1. Disable Directory Listing
```apache
Options -Indexes
```

### 2. Hide PHP Errors from Visitors
```php
ini_set('display_errors', 0);
error_log("Path to log file");
```

### 3. Set Security Headers
```apache
Header set X-Content-Type-Options "nosniff"
Header set X-Frame-Options "SAMEORIGIN"
Header set X-XSS-Protection "1; mode=block"
Header set Strict-Transport-Security "max-age=31536000; includeSubDomains"
```

### 4. Enable HTTPS
```apache
<VirtualHost *:443>
    SSLEngine on
    SSLCertificateFile /path/to/certificate.crt
    SSLCertificateKeyFile /path/to/private.key
    # ... rest of config
</VirtualHost>

# Redirect HTTP to HTTPS
<VirtualHost *:80>
    Redirect permanent / https://yourdomain.com/
</VirtualHost>
```

### 5. Setup Fail2Ban (Linux)
```bash
sudo apt-get install fail2ban

# Create filter for failed logins
sudo nano /etc/fail2ban/filter.d/cultural-platform.conf
```

### 6. Database Security
```sql
-- Remove anonymous users
DELETE FROM mysql.user WHERE User='';

-- Remove remote root login
DELETE FROM mysql.user WHERE User='root' AND Host NOT IN ('localhost', '127.0.0.1', '::1');

-- Change root password
ALTER USER 'root'@'localhost' IDENTIFIED BY 'strong_password';

-- Flush privileges
FLUSH PRIVILEGES;
```

---

## SSL/TLS Configuration

### Let's Encrypt (Free)
```bash
sudo apt-get install certbot python3-certbot-apache
sudo certbot --apache -d yourdomain.com
```

### Auto-renewal
```bash
sudo systemctl enable certbot.timer
sudo systemctl start certbot.timer
```

---

## Monitoring & Logging

### Application Logging
```php
// In config/helpers.php
error_log("[" . date('Y-m-d H:i:s') . "] " . $message, 3, "/var/log/cultural-platform.log");
```

### Log Rotation
```bash
# /etc/logrotate.d/cultural-platform
/var/log/cultural-platform.log {
    daily
    missingok
    rotate 7
    compress
    delaycompress
    notifempty
    create 0640 www-data www-data
}
```

### Monitor Key Metrics
- [ ] CPU usage
- [ ] Memory usage
- [ ] Disk space
- [ ] Database size
- [ ] Error rates
- [ ] Response times

---

## Backup Strategy

### Automated Daily Backup
```bash
#!/bin/bash
# /usr/local/bin/backup-cultural-platform.sh

BACKUP_DIR="/backups/cultural-platform"
BACKUP_DATE=$(date +%Y%m%d_%H%M%S)

# Backup database
mysqldump -u cultural_user -p'password' cultural_platform | gzip > $BACKUP_DIR/db_$BACKUP_DATE.sql.gz

# Backup files
tar -czf $BACKUP_DIR/files_$BACKUP_DATE.tar.gz /var/www/html/lakbayy_siningg

# Keep last 30 days
find $BACKUP_DIR -type f -mtime +30 -delete
```

### Cron Job
```bash
# Daily backup at 2 AM
0 2 * * * /usr/local/bin/backup-cultural-platform.sh
```

### Backup Verification
```bash
# Test restore process weekly
mysql -u cultural_user -p'password' cultural_platform < /backups/cultural-platform/db_latest.sql.gz
```

---

## Performance Optimization

### Enable Caching
```php
// Session caching
session.cache_limiter = 'private_no_expire'
session.cache_expire = 1800
```

### Database Optimization
```sql
-- Analyze tables
ANALYZE TABLE tbl_users, tbl_artworks, tbl_audit_logs;

-- Optimize tables
OPTIMIZE TABLE tbl_users, tbl_artworks, tbl_audit_logs;
```

### CDN Configuration
```apache
# Serve static assets from CDN
RewriteCond %{REQUEST_FILENAME} \.(jpg|jpeg|png|gif|css|js)$ [NC]
RewriteRule ^(.*)$ https://cdn.yourdomain.com/$1 [R=301,L]
```

---

## Testing

### Pre-Launch Testing
- [ ] Database connectivity
- [ ] User authentication
- [ ] File uploads
- [ ] CRUD operations
- [ ] Email functionality
- [ ] Session management
- [ ] Browser compatibility
- [ ] Mobile responsiveness
- [ ] Load testing
- [ ] Security scanning

### Load Testing
```bash
ab -n 1000 -c 10 https://yourdomain.com/
```

---

## Post-Deployment

### 1. Verify All Modules
- [ ] Dashboard loads
- [ ] Login works
- [ ] All admin pages accessible
- [ ] Database queries execute
- [ ] File uploads work

### 2. Monitor First 48 Hours
- [ ] Check error logs
- [ ] Monitor performance
- [ ] Verify backups running
- [ ] Test notifications

### 3. Communication
- [ ] Notify stakeholders of deployment
- [ ] Provide admin credentials securely
- [ ] Document access procedures

---

## Disaster Recovery

### Data Loss Recovery
```bash
# Stop application
sudo systemctl stop apache2

# Restore database
mysql -u cultural_user -p cultural_platform < /backups/latest_backup.sql

# Restore files
tar -xzf /backups/latest_files.tar.gz -C /

# Restart application
sudo systemctl start apache2
```

### Incident Response
- [ ] Identify issue
- [ ] Isolate affected systems
- [ ] Restore from backup
- [ ] Verify data integrity
- [ ] Document incident
- [ ] Implement preventive measures

---

## Maintenance Schedule

**Daily:**
- Monitor error logs
- Check backup completion
- Verify key services

**Weekly:**
- Test backup restoration
- Review audit logs
- Performance analysis
- Security updates check

**Monthly:**
- Database optimization
- Disk space cleanup
- Access review
- Capacity planning

**Quarterly:**
- Security audit
- Dependency updates
- Disaster recovery drill
- Performance review

---

**Last Updated**: 2024
**Version**: 1.0.0