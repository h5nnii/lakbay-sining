# ✅ Installation Checklist & Verification Guide

## Pre-Installation Requirements

- [ ] XAMPP installed on system
- [ ] PHP 7.4 or higher
- [ ] MySQL 5.7 or higher
- [ ] Web browser available
- [ ] Administrator access to XAMPP

---

## Installation Steps Checklist

### 1. Extract Files
- [ ] Navigate to `C:\xampp\htdocs\`
- [ ] Extract project to `lakbayy_siningg` folder
- [ ] Verify folder structure exists

**Verify**: Check if `C:\xampp\htdocs\lakbayy_siningg\login.php` exists

### 2. Start Services
- [ ] Open XAMPP Control Panel
- [ ] Click "Start" for Apache
- [ ] Click "Start" for MySQL
- [ ] Wait for both to show "Running" status
- [ ] Note: Green indicator = Running

**Verify**: Check XAMPP Control Panel shows both running

### 3. Import Database
- [ ] Open browser → `http://localhost/phpmyadmin`
- [ ] Look for "Import" tab (may be under "Database" menu)
- [ ] Click "Choose File"
- [ ] Select: `database/cultural_platform.sql`
- [ ] Click "Go" button
- [ ] Wait for success message

**Verify**: In phpMyAdmin, database `cultural_platform` should appear in left sidebar

### 4. Test Database Connection
- [ ] In phpMyAdmin, click on `cultural_platform`
- [ ] Click "Tables" tab
- [ ] Verify 11 tables exist:
  - [ ] tbl_users
  - [ ] tbl_artists
  - [ ] tbl_artworks
  - [ ] tbl_categories
  - [ ] tbl_archive
  - [ ] tbl_events
  - [ ] tbl_feedback
  - [ ] tbl_announcements
  - [ ] tbl_reports
  - [ ] tbl_audit_logs
  - [ ] tbl_settings

**Verify**: All 11 tables are visible in phpMyAdmin

### 5. Test Login
- [ ] Open browser
- [ ] Go to: `http://localhost/lakbayy_siningg/login.php`
- [ ] Enter email: `admin@culturalplatform.ph`
- [ ] Enter password: `Admin@2024`
- [ ] Click "Sign In"

**Verify**: You should see the dashboard with welcome message

### 6. Verify Dashboard
- [ ] Check if 8 statistics cards are visible
- [ ] Verify recent activities table shows data
- [ ] Check quick action buttons are clickable

**Verify**: Dashboard loads without errors

### 7. Test Navigation
- [ ] Click on "Users" in sidebar
- [ ] Click on "Artists" in sidebar
- [ ] Click on "Artworks" in sidebar
- [ ] Click on "Archive" in sidebar
- [ ] Click on "Events" in sidebar
- [ ] Click on "Feedback" in sidebar
- [ ] Click on "Announcements" in sidebar
- [ ] Click on "Reports" in sidebar
- [ ] Click on "Audit Logs" in sidebar
- [ ] Click on "Settings" in sidebar

**Verify**: All modules load without errors

### 8. Verify File Structure
- [ ] Check root folder contains:
  - [ ] login.php
  - [ ] index.php
  - [ ] README.md
  - [ ] SETUP.md
  - [ ] PROJECT_SUMMARY.md
  - [ ] DEVELOPER_GUIDE.md

- [ ] Check /admin folder contains:
  - [ ] dashboard.php
  - [ ] users.php
  - [ ] artists.php
  - [ ] artworks.php
  - [ ] archive.php
  - [ ] events.php
  - [ ] feedback.php
  - [ ] announcements.php
  - [ ] reports.php
  - [ ] audit_logs.php
  - [ ] settings.php
  - [ ] header.php
  - [ ] footer.php
  - [ ] logout.php

- [ ] Check /models folder contains:
  - [ ] Auth.php
  - [ ] BaseModel.php
  - [ ] User.php
  - [ ] Artist.php
  - [ ] Artwork.php
  - [ ] Archive.php
  - [ ] Event.php
  - [ ] Dashboard.php
  - [ ] AuditLog.php
  - [ ] Feedback.php
  - [ ] Announcement.php

- [ ] Check /assets folder contains:
  - [ ] css/style.css
  - [ ] js/app.js
  - [ ] images/
  - [ ] icons/

- [ ] Check /config folder contains:
  - [ ] database.php

- [ ] Check /database folder contains:
  - [ ] cultural_platform.sql

---

## Post-Installation Tasks

### Security - Change Default Password
- [ ] Log in with default credentials
- [ ] Go to Settings (⚙️ icon)
- [ ] Find "Change Password" option
- [ ] Current Password: `Admin@2024`
- [ ] New Password: (Create strong password)
- [ ] Confirm Password: (Re-enter)
- [ ] Save changes

**Verify**: You can log out and log in with new password

### Test Users Module
- [ ] Go to Users section
- [ ] Click "Add New User" button
- [ ] Fill in test user details:
  - [ ] Full Name: Test User
  - [ ] Email: test@example.com
  - [ ] Password: Test@123456
  - [ ] Role: Artist
- [ ] Save user

**Verify**: New user appears in list

### Test Artists Module
- [ ] Go to Artists section
- [ ] Verify artists list loads
- [ ] Check artist details display

**Verify**: Artists page displays without errors

### Test Artworks Module
- [ ] Go to Artworks section
- [ ] Verify status filter works
- [ ] Try filtering by "Pending"

**Verify**: Artworks page functions correctly

### Test Audit Logs
- [ ] Go to Audit Logs section
- [ ] Verify log entries show recent actions
- [ ] Try searching for "user" in logs

**Verify**: Audit logs display recent activities

### Test Logout
- [ ] Click on profile icon (top right)
- [ ] Click "Logout"
- [ ] Verify you're redirected to login page

**Verify**: Session is properly cleared

---

## Responsive Design Testing

### Test on Desktop (1920px+)
- [ ] Open on 1920px+ width screen
- [ ] All elements visible
- [ ] Sidebar expanded
- [ ] Tables fully visible

**Verify**: Full desktop experience works

### Test on Laptop (1024-1920px)
- [ ] Resize browser to 1024px width
- [ ] Check if layout adjusts
- [ ] Sidebar still accessible

**Verify**: Tablet/laptop view works

### Test on Tablet (768-1024px)
- [ ] Resize browser to 768px width
- [ ] Check sidebar responsiveness
- [ ] Check table wrapping

**Verify**: Tablet view is functional

### Test on Mobile (320-768px)
- [ ] Resize browser to 320px width
- [ ] Check if hamburger menu appears
- [ ] Click menu to open/close
- [ ] Click menu item to navigate

**Verify**: Mobile view is functional

---

## Performance Testing

### Page Load Speed
- [ ] Dashboard loads in < 2 seconds
- [ ] Tables load in < 3 seconds
- [ ] Forms display immediately

### Browser Console
- [ ] F12 → Console tab
- [ ] No JavaScript errors
- [ ] No network errors

### Database Performance
- [ ] Dashboard statistics load quickly
- [ ] Search functions respond quickly
- [ ] Pagination works smoothly

---

## Security Testing

### SQL Injection Prevention
- [ ] In User module, try search: `' OR '1'='1`
- [ ] Should not bypass security
- [ ] Error message appears (safely)

**Verify**: No SQL injection possible

### XSS Prevention
- [ ] Try entering HTML in any form field
- [ ] `<script>alert('XSS')</script>` in name field
- [ ] HTML should be escaped in display

**Verify**: HTML is safely escaped

### Authentication
- [ ] Try accessing `/admin/users.php` without login
- [ ] Should redirect to login page

**Verify**: Unauthorized access prevented

### Role-Based Access
- [ ] Create a non-admin user
- [ ] Try accessing admin panel with that user
- [ ] Should be denied access

**Verify**: RBAC working correctly

---

## Common Issues & Resolutions

### Issue: "Cannot connect to database"
**Checklist**:
- [ ] MySQL is running in XAMPP
- [ ] Database `cultural_platform` exists in phpMyAdmin
- [ ] Check config/database.php credentials:
  - [ ] DB_HOST = localhost
  - [ ] DB_USER = root
  - [ ] DB_PASS = (empty unless set)
  - [ ] DB_NAME = cultural_platform

**Resolution**: Verify MySQL is running and credentials are correct

### Issue: "Access denied" at login
**Checklist**:
- [ ] Using correct email: `admin@culturalplatform.ph`
- [ ] Using correct password: `Admin@2024`
- [ ] CAPS LOCK is not on
- [ ] No extra spaces in credentials

**Resolution**: Double-check credentials, clear browser cache

### Issue: "Page not found (404)"
**Checklist**:
- [ ] Project is in `C:\xampp\htdocs\lakbayy_siningg\`
- [ ] Apache is running
- [ ] URL is correct: `http://localhost/lakbayy_siningg/login.php`

**Resolution**: Verify file location and Apache service

### Issue: "CSS/JS not loading"
**Checklist**:
- [ ] Hard refresh: Ctrl+F5
- [ ] Check browser console for 404 errors
- [ ] Verify asset files exist in `/assets/`
- [ ] Check file paths in header.php

**Resolution**: Clear cache with Ctrl+F5

### Issue: "Session expired immediately"
**Checklist**:
- [ ] Check if cookies are enabled in browser
- [ ] Check browser privacy settings
- [ ] Try different browser
- [ ] Check php.ini session settings

**Resolution**: Enable cookies, try different browser

---

## Browser Compatibility Testing

### Chrome
- [ ] [ ] Test login page
- [ ] [ ] Test dashboard
- [ ] [ ] Test all modules
- [ ] [ ] Test responsive design

### Firefox
- [ ] [ ] Test login page
- [ ] [ ] Test dashboard
- [ ] [ ] Test all modules

### Edge/Safari
- [ ] [ ] Test login page
- [ ] [ ] Test basic functionality

**Verify**: Works in all modern browsers

---

## Database Backup Verification

### Create Backup
- [ ] In phpMyAdmin, select database `cultural_platform`
- [ ] Go to "Export" tab
- [ ] Select "SQL" format
- [ ] Click "Go"
- [ ] Save file to safe location

**Verify**: Backup file created successfully

### Test Restore (Optional)
- [ ] Create new database `test_restore`
- [ ] Go to "Import" tab
- [ ] Select backup file
- [ ] Verify all tables restored

**Verify**: Restore process works

---

## Final Sign-Off Checklist

### Installation Complete
- [ ] All files extracted to correct location
- [ ] Database imported successfully
- [ ] Default password changed
- [ ] All 10 modules accessible
- [ ] No console errors
- [ ] Responsive design verified

### Security Verified
- [ ] Default password changed
- [ ] SQL injection prevention working
- [ ] XSS protection working
- [ ] Authentication working
- [ ] RBAC working

### Performance Verified
- [ ] Pages load quickly
- [ ] No console errors
- [ ] Database queries responsive
- [ ] Responsive design functional

### Testing Complete
- [ ] All modules tested
- [ ] All browsers tested
- [ ] All screen sizes tested
- [ ] Backup verified

---

## Ready for Production

Once all checkboxes are completed:

✅ **System is ready for use**
✅ **All modules functional**
✅ **Security verified**
✅ **Performance acceptable**

### Recommended Next Steps

1. **Backup Database**
   - Regular daily backups
   - Off-site backup copy

2. **Monitor Audit Logs**
   - Review logs weekly
   - Check for unusual activity

3. **Maintain System**
   - Keep PHP/MySQL updated
   - Regular security patches
   - Database optimization

4. **User Training**
   - Train administrators on modules
   - Document workflows
   - Create user guides

5. **Documentation**
   - Keep README.md updated
   - Document customizations
   - Maintain API documentation

---

## Verification Report

**Date**: _______________
**Tester**: _______________
**Status**: ✅ PASSED / ❌ NEEDS WORK

### Issues Found
1. _________________________________
2. _________________________________
3. _________________________________

### Notes
_________________________________
_________________________________

---

**Installation & Verification Complete!** 🎉

*"Preserving Cultural Heritage, Celebrating Local Artistry"*
