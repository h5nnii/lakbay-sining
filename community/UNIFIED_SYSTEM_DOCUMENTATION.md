# Unified User Portal System - Documentation

## Overview

The **Unified User Portal System** synchronizes the Community Portal and Artist Portal by consolidating user profile data in a single `tbl_artists` table. This ensures data consistency, eliminates duplication, and allows seamless interaction between both systems.

## Architecture

### Database Schema

Both portals now share the same unified user profile structure in the `tbl_artists` table:

```
tbl_artists
├── artist_id (PRIMARY KEY)
├── user_id (FOREIGN KEY → tbl_users.user_id)
├── biography (TEXT) - Artist statement
├── artistic_specialization (VARCHAR) - Art discipline (e.g., Watercolor, Sculpture)
├── profile_picture (VARCHAR) - Image filename
├── contact_number (VARCHAR) - Phone number
├── address (TEXT) - Mailing address
├── facebook_link (VARCHAR) - Social media URL
├── instagram_link (VARCHAR) - Social media URL
├── website_link (VARCHAR) - Portfolio/website URL
├── interests (TEXT) - Personal interests & specializations
├── bio (TEXT) - Personal biography
├── verification_status (ENUM) - Pending, Verified, Rejected
├── number_of_artworks (INT) - Artwork count
├── created_at (TIMESTAMP)
└── updated_at (TIMESTAMP)
```

### Relationships

```
tbl_users (user_id, full_name, email, role, status)
    ↓ ONE-TO-ONE
tbl_artists (artist_id, user_id, biography, social_links, ...)
```

## Key Features

### 1. Unified Profile Fields

All user profiles now contain:

| Category | Fields |
|----------|--------|
| **Basic Info** | biography, bio |
| **Professional** | artistic_specialization, interests |
| **Contact** | contact_number, address |
| **Social Media** | facebook_link, instagram_link, website_link |
| **System** | profile_picture, verification_status |

### 2. Data Synchronization

- **Automatic:** When a user registers, both `tbl_users` and `tbl_artists` records are created
- **Manual:** Migration scripts ensure all existing users have artist profiles
- **Bidirectional:** Changes in one portal immediately reflect in the other

### 3. Access Control

- **Community Members:** Can view and edit their complete profile including social media links
- **Artists:** Can access community features and update their profile
- **Super Admins:** Can manage all user data across both systems

## Implementation Changes

### 1. Models Updated

#### CommunityMember.php
- Now uses `tbl_artists` instead of `tbl_community_members`
- Supports all unified profile fields
- Methods: `getProfile()`, `updateProfile()`, `uploadProfilePicture()`

#### Auth.php
- Registration creates profiles in `tbl_artists`
- Login retrieves `artist_id` and stores in session
- Session maintains compatibility with existing code

#### UnifiedUserProfile.php (NEW)
- Comprehensive profile management model
- Methods for getting, updating, and syncing all user data
- Contact links retrieval for public display

### 2. Pages Updated

#### community/profile.php
- Enhanced form with all unified fields
- Organized sections:
  - Basic Information
  - Contact & Location
  - Artistic Profile
  - Social Media & Web Links
- Real-time validation and error handling

### 3. Setup & Migration

Three key scripts:

1. **migrate_unify_users.php**
   - Adds missing columns to `tbl_artists`
   - Safe: Only adds columns that don't exist
   - Shows detailed progress report

2. **sync_user_profiles.php**
   - Creates artist profiles for orphaned users
   - Ensures 1-to-1 user-artist relationship
   - Transaction-safe operations

3. **verify_setup.php**
   - Validates schema integrity
   - Checks user-artist relationships
   - Reports data consistency status

## Setup Instructions

### Step 1: Run Database Migration

Navigate to: `http://localhost/lakbayy_siningg/community/setup_unified_system.html`

Click "Run Database Migration" to add all required columns to `tbl_artists`.

**Expected Output:**
```
✓ ALTER TABLE tbl_artists ADD COLUMN artistic_specialization...
✓ ALTER TABLE tbl_artists ADD COLUMN profile_picture...
✓ ALTER TABLE tbl_artists ADD COLUMN contact_number...
... (more columns)
Migration completed successfully!
```

### Step 2: Synchronize User Data

Click "Synchronize User Data" to create profiles for any users without them.

**Expected Output:**
```
Found X users without artist profiles.
✓ Created profile for: John Doe (ID: 1)
✓ Created profile for: Jane Smith (ID: 2)
...
Synchronization complete! All users now have artist profiles.
```

### Step 3: Verify Setup

Click "Verify Setup" to ensure everything is working correctly.

**Expected Output:**
```
✓ All required fields exist in tbl_artists
✓ All users have artist profiles
✓ Sample data retrieved successfully
✓ Social media links are properly stored

All checks passed! Your system is properly synchronized.
```

## Usage Examples

### User Profile Update (Community Portal)

```php
$memberModel = new CommunityMember();
$updateData = [
    'biography' => 'Contemporary artist...',
    'artistic_specialization' => 'Watercolor Painting',
    'facebook_link' => 'https://facebook.com/artist',
    'instagram_link' => 'https://instagram.com/artist',
    'website_link' => 'https://artistportfolio.com',
    'contact_number' => '+1-555-0000',
    'interests' => 'Cultural Heritage, Traditional Arts'
];

$result = $memberModel->updateProfile($_SESSION['artist_id'], $updateData);
```

### Get Complete Profile (Unified)

```php
require_once 'models/UnifiedUserProfile.php';
$profileModel = new UnifiedUserProfile();

$profile = $profileModel->getFullProfile($userId);
// Returns all user data including social links, biography, etc.
```

### Display Public Artist Information

```php
$contactLinks = $profileModel->getContactLinks($artistId);
// Returns: facebook_link, instagram_link, website_link, contact_number
```

## Data Flow Diagram

```
User Registration/Login
        ↓
    tbl_users (created/verified)
        ↓
    tbl_artists (auto-created)
        ↓
Community Portal Profile Page ← → Artist Portal Profile
        ↓
Unified Data Display
```

## Session Management

After login, session contains:

```php
$_SESSION['user_id']    // Primary user ID
$_SESSION['artist_id']  // Profile ID (artist_id)
$_SESSION['member_id']  // Alias for artist_id (backward compatibility)
$_SESSION['full_name']  // From tbl_users
$_SESSION['email']      // From tbl_users
$_SESSION['role']       // From tbl_users
$_SESSION['login_time'] // Timestamp
```

## Backward Compatibility

- **Old member_id references:** Mapped to `artist_id` for compatibility
- **Existing data:** Automatically migrated without loss
- **Old tables:** `tbl_community_members` can be deprecated after full migration
- **Queries:** Can use existing community member queries with updated table name

## Migration Checklist

- [ ] Backup database before running migration
- [ ] Run `setup_unified_system.html` → Step 1 (Migration)
- [ ] Run `setup_unified_system.html` → Step 2 (Sync)
- [ ] Run `setup_unified_system.html` → Step 3 (Verify)
- [ ] Test user login in Community Portal
- [ ] Update profile with all new fields
- [ ] Verify changes sync to Artist Portal
- [ ] Test with admin user
- [ ] Verify public gallery shows updated artist info

## Troubleshooting

### Issue: "Column already exists"
**Cause:** Migration already run
**Solution:** Normal - continue to sync step

### Issue: Users without profiles after sync
**Cause:** Role mismatch or database connection error
**Solution:** Run verify_setup.php and check database logs

### Issue: Profile picture not uploading
**Cause:** Directory permissions or max file size
**Solution:** Check UPLOAD_DIR permissions and MAX_FILE_SIZE constant

### Issue: Social links not saving
**Cause:** Invalid URL format or database constraint
**Solution:** Verify URLs are valid HTTP/HTTPS links

## Performance Optimization

### Database Indexes

Created indexes for faster queries:
```sql
CREATE INDEX idx_user_id ON tbl_artists(user_id);
```

### Query Optimization

Queries use JOINs instead of separate lookups:
```sql
SELECT a.*, u.full_name, u.email
FROM tbl_artists a
JOIN tbl_users u ON a.user_id = u.user_id
WHERE a.artist_id = ?
```

## Security Considerations

1. **Input Validation:** All user input validated before database storage
2. **SQL Injection Prevention:** Prepared statements with parameterized queries
3. **Social Links:** URL validation before saving
4. **Session Management:** 30-minute timeout with session regeneration
5. **File Upload:** Extension and size validation for profile pictures

## Future Enhancements

1. **Profile Visibility Control:** Public/Private profile settings
2. **Social Media Integration:** Auto-import from social platforms
3. **Verification Workflow:** Automated artist verification process
4. **Profile Analytics:** View profile visit statistics
5. **Cross-Portal Notifications:** Unified notification system

## Support & Maintenance

### Regular Maintenance
- Monthly: Verify data consistency with verify_setup.php
- Quarterly: Backup database and test restore
- As needed: Run sync script for new users

### Monitoring
- Check `tbl_artists` for NULL values in critical fields
- Monitor orphaned users (users without artist profiles)
- Track profile update frequency

### Contact
For technical support, contact the system administrator or development team.

---

**Version:** 1.0  
**Last Updated:** 2024  
**Status:** Production Ready
