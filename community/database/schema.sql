-- =====================================================
-- COMMUNITY PORTAL DATABASE SCHEMA
-- Cultural Preservation Platform - Community Member Access
-- =====================================================

-- Users Table (Shared with all portals)
CREATE TABLE IF NOT EXISTS tbl_users (
    user_id INT PRIMARY KEY AUTO_INCREMENT,
    full_name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('Artist', 'Community Member', 'Super Administrator') DEFAULT 'Community Member',
    status ENUM('Active', 'Inactive', 'Suspended') DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_role (role)
);

-- Community Members Extended Information
CREATE TABLE IF NOT EXISTS tbl_community_members (
    member_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL UNIQUE,
    profile_picture VARCHAR(255),
    contact_number VARCHAR(20),
    address TEXT,
    date_joined TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    interests VARCHAR(500),
    bio TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES tbl_users(user_id) ON DELETE CASCADE
);

-- Artists Table (Shared)
CREATE TABLE IF NOT EXISTS tbl_artists (
    artist_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL UNIQUE,
    biography TEXT,
    artistic_specialization VARCHAR(100),
    profile_picture VARCHAR(255),
    contact_number VARCHAR(20),
    address TEXT,
    facebook_link VARCHAR(255),
    instagram_link VARCHAR(255),
    website_link VARCHAR(255),
    verification_status ENUM('Pending', 'Verified', 'Rejected') DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES tbl_users(user_id) ON DELETE CASCADE,
    INDEX idx_verification_status (verification_status)
);

-- Categories for Artworks
CREATE TABLE IF NOT EXISTS tbl_categories (
    category_id INT PRIMARY KEY AUTO_INCREMENT,
    category_name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    category_type ENUM('Artwork', 'Archive') DEFAULT 'Artwork',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_category_type (category_type)
);

-- Artworks Submitted by Artists
CREATE TABLE IF NOT EXISTS tbl_artworks (
    artwork_id INT PRIMARY KEY AUTO_INCREMENT,
    artist_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    category_id INT,
    description TEXT,
    medium_used VARCHAR(100),
    dimensions VARCHAR(50),
    date_created DATE,
    cultural_significance TEXT,
    story_behind TEXT,
    status ENUM('Pending', 'Approved', 'Rejected', 'Featured') DEFAULT 'Pending',
    is_featured BOOLEAN DEFAULT FALSE,
    view_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (artist_id) REFERENCES tbl_artists(artist_id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES tbl_categories(category_id) ON DELETE SET NULL,
    INDEX idx_status (status),
    INDEX idx_category (category_id),
    INDEX idx_artist (artist_id)
);

-- Cultural Archive Content
CREATE TABLE IF NOT EXISTS tbl_cultural_archive (
    archive_id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    category_id INT,
    content TEXT NOT NULL,
    image_path VARCHAR(255),
    `references` TEXT,
    author_name VARCHAR(255),
    date_published DATE,
    status ENUM('Pending', 'Approved', 'Archived') DEFAULT 'Pending',
    view_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES tbl_categories(category_id) ON DELETE SET NULL,
    INDEX idx_status (status),
    INDEX idx_category (category_id)
);

-- Favorites (For saving artworks and archive entries)
CREATE TABLE IF NOT EXISTS tbl_favorites (
    favorite_id INT PRIMARY KEY AUTO_INCREMENT,
    member_id INT NOT NULL,
    artwork_id INT,
    archive_id INT,
    favorite_type ENUM('Artwork', 'Archive', 'Artist') DEFAULT 'Artwork',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (member_id) REFERENCES tbl_community_members(member_id) ON DELETE CASCADE,
    FOREIGN KEY (artwork_id) REFERENCES tbl_artworks(artwork_id) ON DELETE CASCADE,
    FOREIGN KEY (archive_id) REFERENCES tbl_cultural_archive(archive_id) ON DELETE CASCADE,
    UNIQUE KEY unique_favorite (member_id, artwork_id, archive_id)
);

-- Comments on Artworks and Archive
CREATE TABLE IF NOT EXISTS tbl_comments (
    comment_id INT PRIMARY KEY AUTO_INCREMENT,
    member_id INT NOT NULL,
    artwork_id INT,
    archive_id INT,
    comment_text TEXT NOT NULL,
    is_approved BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (member_id) REFERENCES tbl_community_members(member_id) ON DELETE CASCADE,
    FOREIGN KEY (artwork_id) REFERENCES tbl_artworks(artwork_id) ON DELETE CASCADE,
    FOREIGN KEY (archive_id) REFERENCES tbl_cultural_archive(archive_id) ON DELETE CASCADE,
    INDEX idx_artwork (artwork_id),
    INDEX idx_archive (archive_id),
    INDEX idx_member (member_id)
);

-- Likes on Artworks and Archive
CREATE TABLE IF NOT EXISTS tbl_likes (
    like_id INT PRIMARY KEY AUTO_INCREMENT,
    member_id INT NOT NULL,
    artwork_id INT,
    archive_id INT,
    like_type ENUM('Artwork', 'Archive') DEFAULT 'Artwork',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (member_id) REFERENCES tbl_community_members(member_id) ON DELETE CASCADE,
    FOREIGN KEY (artwork_id) REFERENCES tbl_artworks(artwork_id) ON DELETE CASCADE,
    FOREIGN KEY (archive_id) REFERENCES tbl_cultural_archive(archive_id) ON DELETE CASCADE,
    UNIQUE KEY unique_like (member_id, artwork_id, archive_id)
);

-- Events
CREATE TABLE IF NOT EXISTS tbl_events (
    event_id INT PRIMARY KEY AUTO_INCREMENT,
    event_name VARCHAR(255) NOT NULL,
    description TEXT,
    venue VARCHAR(255) NOT NULL,
    event_date DATETIME NOT NULL,
    event_end_date DATETIME,
    organizer VARCHAR(255),
    max_registrations INT,
    current_registrations INT DEFAULT 0,
    status ENUM('Upcoming', 'Ongoing', 'Completed', 'Cancelled') DEFAULT 'Upcoming',
    is_published BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_status (status),
    INDEX idx_date (event_date)
);

-- Event Registrations
CREATE TABLE IF NOT EXISTS tbl_event_registrations (
    registration_id INT PRIMARY KEY AUTO_INCREMENT,
    event_id INT NOT NULL,
    member_id INT NOT NULL,
    registration_status ENUM('Registered', 'Cancelled', 'Attended') DEFAULT 'Registered',
    registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (event_id) REFERENCES tbl_events(event_id) ON DELETE CASCADE,
    FOREIGN KEY (member_id) REFERENCES tbl_community_members(member_id) ON DELETE CASCADE,
    UNIQUE KEY unique_registration (event_id, member_id)
);

-- Feedback from Community Members
CREATE TABLE IF NOT EXISTS tbl_feedback (
    feedback_id INT PRIMARY KEY AUTO_INCREMENT,
    member_id INT NOT NULL,
    subject VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    category VARCHAR(50),
    status ENUM('Pending', 'Reviewed', 'Resolved') DEFAULT 'Pending',
    response TEXT,
    responded_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (member_id) REFERENCES tbl_community_members(member_id) ON DELETE CASCADE
);

-- Notifications for Community Members
CREATE TABLE IF NOT EXISTS tbl_notifications (
    notification_id INT PRIMARY KEY AUTO_INCREMENT,
    member_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT,
    type ENUM('info', 'success', 'warning', 'error') DEFAULT 'info',
    related_artwork_id INT,
    related_event_id INT,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (member_id) REFERENCES tbl_community_members(member_id) ON DELETE CASCADE,
    FOREIGN KEY (related_artwork_id) REFERENCES tbl_artworks(artwork_id) ON DELETE SET NULL,
    FOREIGN KEY (related_event_id) REFERENCES tbl_events(event_id) ON DELETE SET NULL,
    INDEX idx_member (member_id),
    INDEX idx_read (is_read)
);

-- Announcements
CREATE TABLE IF NOT EXISTS tbl_announcements (
    announcement_id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    is_published BOOLEAN DEFAULT TRUE,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_published (is_published)
);

-- Create Indexes for Performance
CREATE INDEX idx_artworks_artist ON tbl_artworks(artist_id);
CREATE INDEX idx_artworks_status ON tbl_artworks(status);
CREATE INDEX idx_archive_category ON tbl_cultural_archive(category_id);
CREATE INDEX idx_archive_status ON tbl_cultural_archive(status);
CREATE INDEX idx_comments_member ON tbl_comments(member_id);
CREATE INDEX idx_feedback_member ON tbl_feedback(member_id);
CREATE INDEX idx_notifications_member ON tbl_notifications(member_id);
CREATE INDEX idx_registrations_member ON tbl_event_registrations(member_id);
CREATE INDEX idx_favorites_member ON tbl_favorites(member_id);
