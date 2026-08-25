# Database Schema Documentation

## Overview
The Cultural Preservation Platform uses a relational database with 11 core tables, organized in a three-tier architecture.

---

## Table Definitions

### 1. tbl_users
Stores system user accounts

```sql
CREATE TABLE tbl_users (
    user_id INT PRIMARY KEY AUTO_INCREMENT,
    fullname VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('Super Administrator', 'Artist', 'Visitor') DEFAULT 'Visitor',
    status ENUM('Active', 'Inactive') DEFAULT 'Active',
    phone_number VARCHAR(20),
    profile_image VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

**Key Relationships:**
- One-to-Many with tbl_artists (user_id)
- One-to-Many with tbl_audit_logs (user_id)
- One-to-Many with tbl_feedback (user_id, responded_by)

---

### 2. tbl_artists
Artist profile information

```sql
CREATE TABLE tbl_artists (
    artist_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    biography TEXT,
    contact_information VARCHAR(255),
    specialization VARCHAR(100),
    profile_image VARCHAR(255),
    website_url VARCHAR(255),
    social_media_links JSON,
    status ENUM('Active', 'Inactive', 'Pending') DEFAULT 'Pending',
    approval_date TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES tbl_users(user_id) ON DELETE CASCADE
);
```

**Status Flow:** Pending → Active → Inactive

---

### 3. tbl_categories
Content categorization

```sql
CREATE TABLE tbl_categories (
    category_id INT PRIMARY KEY AUTO_INCREMENT,
    category_name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    icon VARCHAR(100),
    color_code VARCHAR(7),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

**Default Categories:**
- Paintings
- Sculptures
- Photography
- Traditional Crafts
- Historical Narratives
- Local Traditions
- Festivals
- Cultural Stories

---

### 4. tbl_artworks
Artwork submissions and management

```sql
CREATE TABLE tbl_artworks (
    artwork_id INT PRIMARY KEY AUTO_INCREMENT,
    artist_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    category_id INT NOT NULL,
    image_path VARCHAR(255),
    medium VARCHAR(100),
    dimensions VARCHAR(100),
    price DECIMAL(10, 2),
    status ENUM('Pending', 'Approved', 'Rejected', 'Featured') DEFAULT 'Pending',
    is_featured BOOLEAN DEFAULT FALSE,
    upload_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    approval_date TIMESTAMP NULL,
    rejection_reason TEXT,
    view_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (artist_id) REFERENCES tbl_artists(artist_id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES tbl_categories(category_id)
);
```

**Status Values:**
- Pending: Under review
- Approved: Published to gallery
- Rejected: Not approved
- Featured: Highlighted in gallery

---

### 5. tbl_archive
Digital cultural archive

```sql
CREATE TABLE tbl_archive (
    archive_id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    category_id INT NOT NULL,
    description TEXT NOT NULL,
    media_path VARCHAR(255),
    media_type ENUM('Image', 'Video', 'Document', 'Audio') NOT NULL,
    tags VARCHAR(255),
    is_published BOOLEAN DEFAULT FALSE,
    is_archived BOOLEAN DEFAULT FALSE,
    published_date TIMESTAMP NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES tbl_categories(category_id),
    FOREIGN KEY (created_by) REFERENCES tbl_users(user_id)
);
```

---

### 6. tbl_events
Event management

```sql
CREATE TABLE tbl_events (
    event_id INT PRIMARY KEY AUTO_INCREMENT,
    event_name VARCHAR(255) NOT NULL,
    description TEXT,
    venue VARCHAR(255) NOT NULL,
    event_date DATETIME NOT NULL,
    event_end_date DATETIME,
    organizer VARCHAR(255),
    contact_person VARCHAR(255),
    contact_email VARCHAR(255),
    contact_phone VARCHAR(20),
    capacity INT,
    current_registrations INT DEFAULT 0,
    is_published BOOLEAN DEFAULT FALSE,
    image_path VARCHAR(255),
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES tbl_users(user_id)
);
```

---

### 7. tbl_feedback
User feedback and ratings

```sql
CREATE TABLE tbl_feedback (
    feedback_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    subject VARCHAR(255),
    message TEXT NOT NULL,
    rating INT,
    category VARCHAR(100),
    status ENUM('New', 'Read', 'Archived', 'Resolved') DEFAULT 'New',
    is_archived BOOLEAN DEFAULT FALSE,
    admin_response TEXT,
    admin_response_date TIMESTAMP NULL,
    responded_by INT,
    submitted_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES tbl_users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (responded_by) REFERENCES tbl_users(user_id)
);
```

**Rating Scale:** 1-5 stars

---

### 8. tbl_announcements
System announcements

```sql
CREATE TABLE tbl_announcements (
    announcement_id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    image_path VARCHAR(255),
    is_published BOOLEAN DEFAULT FALSE,
    is_urgent BOOLEAN DEFAULT FALSE,
    scheduled_date TIMESTAMP NULL,
    published_date TIMESTAMP NULL,
    created_by INT NOT NULL,
    view_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES tbl_users(user_id)
);
```

---

### 9. tbl_reports
Generated reports

```sql
CREATE TABLE tbl_reports (
    report_id INT PRIMARY KEY AUTO_INCREMENT,
    report_type ENUM('Artist', 'Artwork', 'Archive', 'Event', 'Visitor', 'Feedback') NOT NULL,
    report_title VARCHAR(255) NOT NULL,
    report_data JSON,
    date_from DATE,
    date_to DATE,
    generated_by INT NOT NULL,
    export_format ENUM('PDF', 'Excel', 'JSON') DEFAULT 'PDF',
    file_path VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (generated_by) REFERENCES tbl_users(user_id)
);
```

---

### 10. tbl_audit_logs
Administrative activity tracking

```sql
CREATE TABLE tbl_audit_logs (
    log_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    action VARCHAR(255) NOT NULL,
    module VARCHAR(100) NOT NULL,
    description TEXT,
    old_values JSON,
    new_values JSON,
    ip_address VARCHAR(45),
    user_agent TEXT,
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES tbl_users(user_id) ON DELETE CASCADE,
    INDEX idx_timestamp (timestamp),
    INDEX idx_user_id (user_id),
    INDEX idx_module (module)
);
```

**Tracked Actions:**
- Create
- Update
- Delete
- Approve
- Reject
- Publish
- Archive
- Login
- Logout

---

### 11. tbl_settings
System configuration

```sql
CREATE TABLE tbl_settings (
    setting_id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT,
    setting_type ENUM('String', 'Number', 'Boolean', 'JSON') DEFAULT 'String',
    updated_by INT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (updated_by) REFERENCES tbl_users(user_id)
);
```

**Default Settings:**
- site_name
- site_url
- organization_name
- organization_email
- organization_phone
- organization_address
- max_file_size
- items_per_page
- enable_user_registration
- enable_artist_registration

---

## Relationships Diagram

```
tbl_users
  ├── 1-to-Many → tbl_artists
  ├── 1-to-Many → tbl_artworks (through artist)
  ├── 1-to-Many → tbl_events
  ├── 1-to-Many → tbl_announcements
  ├── 1-to-Many → tbl_feedback
  ├── 1-to-Many → tbl_audit_logs
  └── 1-to-Many → tbl_archive

tbl_categories
  ├── 1-to-Many → tbl_artworks
  └── 1-to-Many → tbl_archive

tbl_artists
  ├── Many-to-1 ← tbl_users
  └── 1-to-Many → tbl_artworks

tbl_artworks
  ├── Many-to-1 ← tbl_artists
  └── Many-to-1 ← tbl_categories
```

---

## Indexes

Optimized indexes for performance:

```sql
CREATE INDEX idx_email ON tbl_users(email);
CREATE INDEX idx_role ON tbl_users(role);
CREATE INDEX idx_status ON tbl_artworks(status);
CREATE INDEX idx_artist_id ON tbl_artworks(artist_id);
CREATE INDEX idx_category_id ON tbl_artworks(category_id);
CREATE INDEX idx_is_published ON tbl_announcements(is_published);
CREATE INDEX idx_timestamp ON tbl_audit_logs(timestamp);
CREATE INDEX idx_user_id ON tbl_audit_logs(user_id);
CREATE INDEX idx_module ON tbl_audit_logs(module);
```

---

## Data Integrity

**Constraints Applied:**
- PRIMARY KEY: Unique identification
- FOREIGN KEY: Referential integrity
- NOT NULL: Required fields
- UNIQUE: Prevent duplicates (email)
- ENUM: Value restrictions
- CHECK: Additional validation

---

## Backup Strategy

**Daily Backups:**
```bash
mysqldump -u root -p cultural_platform > backup_$(date +%Y%m%d_%H%M%S).sql
```

**Retention:** 30 days minimum
**Storage:** Separate location from production
**Verification:** Weekly restore test

---

## Queries Reference

**Get pending artworks:**
```sql
SELECT * FROM tbl_artworks WHERE status = 'Pending' ORDER BY upload_date DESC;
```

**Get active artists with artwork count:**
```sql
SELECT a.artist_id, u.fullname, COUNT(ar.artwork_id) as artwork_count
FROM tbl_artists a
JOIN tbl_users u ON a.user_id = u.user_id
LEFT JOIN tbl_artworks ar ON a.artist_id = ar.artist_id
WHERE a.status = 'Active'
GROUP BY a.artist_id;
```

**Get audit log activity:**
```sql
SELECT l.*, u.fullname FROM tbl_audit_logs l
JOIN tbl_users u ON l.user_id = u.user_id
ORDER BY l.timestamp DESC
LIMIT 100;
```

---

**Last Updated**: 2024
**Version**: 1.0.0