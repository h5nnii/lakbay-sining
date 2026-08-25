-- ============================================
-- Cultural Preservation Platform Database
-- San Juan, Batangas
-- ============================================

CREATE DATABASE IF NOT EXISTS cultural_platform;
USE cultural_platform;

-- ============================================
-- TABLE: tbl_users
-- ============================================
CREATE TABLE IF NOT EXISTS tbl_users (
    user_id INT PRIMARY KEY AUTO_INCREMENT,
    full_name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('Super Administrator', 'Artist', 'Visitor') NOT NULL DEFAULT 'Visitor',
    status ENUM('Active', 'Inactive', 'Suspended') NOT NULL DEFAULT 'Active',
    last_login DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX (email),
    INDEX (role),
    INDEX (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: tbl_artists
-- ============================================
CREATE TABLE IF NOT EXISTS tbl_artists (
    artist_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT UNIQUE NOT NULL,
    biography TEXT,
    contact_information VARCHAR(500),
    portfolio_url VARCHAR(255),
    verification_status ENUM('Pending', 'Verified', 'Rejected') NOT NULL DEFAULT 'Pending',
    number_of_artworks INT DEFAULT 0,
    registration_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES tbl_users(user_id) ON DELETE CASCADE,
    INDEX (verification_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: tbl_categories
-- ============================================
CREATE TABLE IF NOT EXISTS tbl_categories (
    category_id INT PRIMARY KEY AUTO_INCREMENT,
    category_name VARCHAR(255) NOT NULL,
    description TEXT,
    category_type ENUM('Artwork', 'Archive') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_category_name_type (category_name, category_type),
    INDEX (category_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: tbl_artworks
-- ============================================
CREATE TABLE IF NOT EXISTS tbl_artworks (
    artwork_id INT PRIMARY KEY AUTO_INCREMENT,
    artist_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    category_id INT NOT NULL,
    image_url VARCHAR(500),
    status ENUM('Pending', 'Approved', 'Rejected', 'Featured') NOT NULL DEFAULT 'Pending',
    is_featured BOOLEAN DEFAULT FALSE,
    upload_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    approval_date DATETIME,
    approved_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (artist_id) REFERENCES tbl_artists(artist_id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES tbl_categories(category_id),
    FOREIGN KEY (approved_by) REFERENCES tbl_users(user_id),
    INDEX (status),
    INDEX (is_featured),
    INDEX (artist_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: tbl_archive
-- ============================================
CREATE TABLE IF NOT EXISTS tbl_archive (
    archive_id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    category_id INT NOT NULL,
    description TEXT,
    media_attachment VARCHAR(500),
    media_type ENUM('Image', 'Document', 'Video', 'Audio') NOT NULL,
    date_published DATETIME,
    is_published BOOLEAN DEFAULT FALSE,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES tbl_categories(category_id),
    FOREIGN KEY (created_by) REFERENCES tbl_users(user_id),
    INDEX (is_published),
    INDEX (date_published)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: tbl_events
-- ============================================
CREATE TABLE IF NOT EXISTS tbl_events (
    event_id INT PRIMARY KEY AUTO_INCREMENT,
    event_name VARCHAR(255) NOT NULL,
    description TEXT,
    venue VARCHAR(255),
    event_date DATETIME NOT NULL,
    event_end_date DATETIME,
    max_registrations INT,
    current_registrations INT DEFAULT 0,
    status ENUM('Draft', 'Published', 'Ongoing', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Draft',
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES tbl_users(user_id),
    INDEX (event_date),
    INDEX (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: tbl_feedback
-- ============================================
CREATE TABLE IF NOT EXISTS tbl_feedback (
    feedback_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    message TEXT NOT NULL,
    feedback_type ENUM('General', 'Bug Report', 'Suggestion', 'Complaint') NOT NULL DEFAULT 'General',
    rating INT CHECK (rating >= 1 AND rating <= 5),
    is_archived BOOLEAN DEFAULT FALSE,
    date_submitted TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    resolved_at DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES tbl_users(user_id),
    INDEX (is_archived),
    INDEX (date_submitted)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: tbl_announcements
-- ============================================
CREATE TABLE IF NOT EXISTS tbl_announcements (
    announcement_id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    is_published BOOLEAN DEFAULT FALSE,
    scheduled_date DATETIME,
    date_posted DATETIME,
    expires_at DATETIME,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES tbl_users(user_id),
    INDEX (is_published),
    INDEX (date_posted)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: tbl_reports
-- ============================================
CREATE TABLE IF NOT EXISTS tbl_reports (
    report_id INT PRIMARY KEY AUTO_INCREMENT,
    report_type ENUM('Artist', 'Artwork', 'Archive', 'Event', 'Visitor', 'Feedback') NOT NULL,
    report_name VARCHAR(255) NOT NULL,
    generated_by INT NOT NULL,
    report_data LONGTEXT,
    generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (generated_by) REFERENCES tbl_users(user_id),
    INDEX (report_type),
    INDEX (generated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: tbl_audit_logs
-- ============================================
CREATE TABLE IF NOT EXISTS tbl_audit_logs (
    log_id INT PRIMARY KEY AUTO_INCREMENT,
    administrator_id INT NOT NULL,
    action VARCHAR(255) NOT NULL,
    module VARCHAR(100) NOT NULL,
    description TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    old_values LONGTEXT,
    new_values LONGTEXT,
    FOREIGN KEY (administrator_id) REFERENCES tbl_users(user_id),
    INDEX (administrator_id),
    INDEX (module),
    INDEX (timestamp)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: tbl_settings
-- ============================================
CREATE TABLE IF NOT EXISTS tbl_settings (
    setting_id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(255) UNIQUE NOT NULL,
    setting_value LONGTEXT,
    setting_type ENUM('Text', 'Number', 'Boolean', 'JSON') NOT NULL DEFAULT 'Text',
    updated_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (updated_by) REFERENCES tbl_users(user_id),
    INDEX (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Insert Default Settings
-- ============================================
INSERT INTO tbl_settings (setting_key, setting_value, setting_type) VALUES
('website_name', 'Cultural Preservation Platform - San Juan, Batangas', 'Text'),
('website_logo', '/assets/images/logo.png', 'Text'),
('website_tagline', 'Preserving Cultural Heritage, Celebrating Local Artistry', 'Text'),
('contact_email', 'info@culturalplatform.ph', 'Text'),
('contact_phone', '+63 (123) 456-7890', 'Text'),
('homepage_banner', '/assets/images/banner.jpg', 'Text'),
('max_upload_size', '52428800', 'Number'),
('session_timeout', '3600', 'Number'),
('enable_user_registration', '1', 'Boolean'),
('maintenance_mode', '0', 'Boolean');

-- ============================================
-- Insert Default Categories
-- ============================================
INSERT INTO tbl_categories (category_name, description, category_type) VALUES
('Paintings', 'Traditional and contemporary paintings', 'Artwork'),
('Sculptures', 'Three-dimensional art forms and sculptures', 'Artwork'),
('Photography', 'Photographic artworks and documentation', 'Artwork'),
('Traditional Crafts', 'Traditional Filipino crafts and handicrafts', 'Artwork'),
('Paintings', 'Paintings and visual art heritage', 'Archive'),
('Sculptures', 'Sculpture heritage and documentation', 'Archive'),
('Photography', 'Historical and cultural photography', 'Archive'),
('Traditional Crafts', 'Traditional crafts documentation', 'Archive'),
('Historical Narratives', 'Historical stories and accounts', 'Archive'),
('Local Traditions', 'Local traditions and customs', 'Archive'),
('Festivals', 'Festival documentation and history', 'Archive'),
('Cultural Stories', 'Cultural folklore and stories', 'Archive');

-- ============================================
-- Create Indexes for Better Performance
-- ============================================
CREATE INDEX idx_artwork_artist_status ON tbl_artworks(artist_id, status);
CREATE INDEX idx_archive_category_published ON tbl_archive(category_id, is_published);
CREATE INDEX idx_events_date_status ON tbl_events(event_date, status);
CREATE INDEX idx_feedback_user_submitted ON tbl_feedback(user_id, date_submitted);
CREATE INDEX idx_announcements_published_date ON tbl_announcements(is_published, date_posted);
CREATE INDEX idx_audit_logs_admin_timestamp ON tbl_audit_logs(administrator_id, timestamp);

-- ============================================
-- TABLE: tbl_email_verifications
-- Used by the artist registration flow to
-- confirm ownership of an email address before
-- the account is created.
-- ============================================
CREATE TABLE IF NOT EXISTS `tbl_email_verifications` (
    `id`          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `email`       VARCHAR(255)    NOT NULL,
    `code`        VARCHAR(64)     NOT NULL,
    `expires_at`  DATETIME        NOT NULL,
    `verified_at` DATETIME        DEFAULT NULL,
    `created_at`  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_ev_email` (`email`),
    KEY `idx_ev_code`  (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: tbl_password_resets
-- Stores one-time tokens for the password-reset
-- email flow.
-- ============================================
CREATE TABLE IF NOT EXISTS `tbl_password_resets` (
    `id`          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `user_id`     INT             NOT NULL,
    `token`       VARCHAR(64)     NOT NULL,
    `expires_at`  DATETIME        NOT NULL,
    `used_at`     DATETIME        DEFAULT NULL,
    `created_at`  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_pr_token`   (`token`),
    KEY `idx_pr_user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: tbl_specializations
-- Artist specialization options shown in the
-- registration form drop-down.
-- ============================================
CREATE TABLE IF NOT EXISTS `tbl_specializations` (
    `spec_id`    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`       VARCHAR(100) NOT NULL,
    `is_active`  TINYINT(1)   NOT NULL DEFAULT 1,
    `sort_order` SMALLINT     NOT NULL DEFAULT 0,
    PRIMARY KEY (`spec_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `tbl_specializations` (`name`, `is_active`, `sort_order`) VALUES
('Painting',      1, 1),
('Sculpture',     1, 2),
('Photography',   1, 3),
('Pottery',       1, 4),
('Weaving',       1, 5),
('Mixed Media',   1, 6),
('Digital Art',   1, 7),
('Others',        1, 99);

-- ============================================
-- TABLE: tbl_artist_portfolios
-- Portfolio/sample images submitted during
-- artist registration (admin review only).
-- ============================================
CREATE TABLE IF NOT EXISTS `tbl_artist_portfolios` (
    `portfolio_id`  INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `artist_id`     INT             NOT NULL,
    `image_path`    VARCHAR(500)    NOT NULL,
    `title`         VARCHAR(255)    NOT NULL,
    `medium`        VARCHAR(100)    DEFAULT NULL,
    `description`   TEXT            DEFAULT NULL,
    `year_created`  SMALLINT        DEFAULT NULL,
    `sort_order`    TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `created_at`    TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`portfolio_id`),
    KEY `idx_ap_artist` (`artist_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: tbl_gallery_music
-- Background music tracks for the gallery page.
-- ============================================
CREATE TABLE IF NOT EXISTS `tbl_gallery_music` (
    `music_id`    INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `title`       VARCHAR(255)    NOT NULL,
    `filename`    VARCHAR(255)    NOT NULL,
    `file_path`   VARCHAR(500)    NOT NULL,
    `file_size`   INT UNSIGNED    DEFAULT NULL,
    `is_active`   TINYINT(1)      NOT NULL DEFAULT 1,
    `uploaded_by` INT             DEFAULT NULL,
    `uploaded_at` TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`music_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Insert Sample Super Administrator
-- Password: Admin@2024 (hashed using password_hash())
-- ============================================
INSERT INTO tbl_users (full_name, email, password, role, status) VALUES
('System Administrator', 'admin@culturalplatform.ph', '$2y$10$YIjlrxAVXy2/9VvJg9i0O.uTqV4zXQHjD3Xy8Qx3w3w3w3w3w3w3w', 'Super Administrator', 'Active');
