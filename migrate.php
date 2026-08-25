<?php
/**
 * Database Migration — SAN JUAN Cultural Art Hub
 * Run this ONCE after importing the SQL schema to add any missing columns.
 * Delete this file after running it.
 */

require_once __DIR__ . '/config/database.php';

$results = [];
$errors  = [];

try {
    $db = getDB();

    $migrations = [
        // tbl_users additions
        "ALTER TABLE tbl_users ADD COLUMN IF NOT EXISTS profile_image VARCHAR(500) DEFAULT NULL AFTER email",
        "ALTER TABLE tbl_users ADD COLUMN IF NOT EXISTS last_login DATETIME DEFAULT NULL AFTER status",
        "ALTER TABLE tbl_users ADD COLUMN IF NOT EXISTS created_at DATETIME DEFAULT CURRENT_TIMESTAMP AFTER last_login",

        // tbl_artworks additions
        "ALTER TABLE tbl_artworks ADD COLUMN IF NOT EXISTS image_url VARCHAR(500) DEFAULT NULL",
        "ALTER TABLE tbl_artworks ADD COLUMN IF NOT EXISTS upload_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP",
        "ALTER TABLE tbl_artworks ADD COLUMN IF NOT EXISTS approval_date DATETIME DEFAULT NULL",
        "ALTER TABLE tbl_artworks ADD COLUMN IF NOT EXISTS approved_by INT DEFAULT NULL",
        "ALTER TABLE tbl_artworks ADD COLUMN IF NOT EXISTS is_featured TINYINT(1) DEFAULT 0",
        "ALTER TABLE tbl_artworks ADD COLUMN IF NOT EXISTS view_count INT DEFAULT 0",
        "ALTER TABLE tbl_artworks ADD COLUMN IF NOT EXISTS medium VARCHAR(100) DEFAULT NULL",
        "ALTER TABLE tbl_artworks ADD COLUMN IF NOT EXISTS dimensions VARCHAR(100) DEFAULT NULL",
        "ALTER TABLE tbl_artworks ADD COLUMN IF NOT EXISTS created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP",
        "ALTER TABLE tbl_artworks ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP",

        // tbl_artists additions
        "ALTER TABLE tbl_artists ADD COLUMN IF NOT EXISTS phone VARCHAR(20) DEFAULT NULL",
        "ALTER TABLE tbl_artists ADD COLUMN IF NOT EXISTS website VARCHAR(255) DEFAULT NULL",
        "ALTER TABLE tbl_artists ADD COLUMN IF NOT EXISTS profile_image VARCHAR(500) DEFAULT NULL",

        // tbl_events additions
        "ALTER TABLE tbl_events ADD COLUMN IF NOT EXISTS venue VARCHAR(255) DEFAULT NULL AFTER description",
        "ALTER TABLE tbl_events ADD COLUMN IF NOT EXISTS max_attendees INT DEFAULT NULL AFTER venue",
        "ALTER TABLE tbl_events ADD COLUMN IF NOT EXISTS image_url VARCHAR(500) DEFAULT NULL AFTER max_attendees",

        // tbl_announcements additions
        "ALTER TABLE tbl_announcements ADD COLUMN IF NOT EXISTS is_published TINYINT(1) DEFAULT 1 AFTER expires_at",
        "ALTER TABLE tbl_announcements ADD COLUMN IF NOT EXISTS created_by INT DEFAULT NULL AFTER is_published",

        // tbl_feedback additions
        "ALTER TABLE tbl_feedback ADD COLUMN IF NOT EXISTS visitor_name VARCHAR(150) DEFAULT NULL AFTER user_id",
        "ALTER TABLE tbl_feedback ADD COLUMN IF NOT EXISTS artwork_id INT DEFAULT NULL AFTER visitor_name",

        // tbl_archive additions
        "ALTER TABLE tbl_archive ADD COLUMN IF NOT EXISTS source VARCHAR(255) DEFAULT NULL AFTER date_published",
        "ALTER TABLE tbl_archive ADD COLUMN IF NOT EXISTS is_published TINYINT(1) DEFAULT 0 AFTER source",
        "ALTER TABLE tbl_archive ADD COLUMN IF NOT EXISTS created_by INT DEFAULT NULL AFTER is_published",

        // tbl_categories
        "ALTER TABLE tbl_categories ADD COLUMN IF NOT EXISTS category_type ENUM('Artwork','Archive') DEFAULT 'Artwork' AFTER description",

        // tbl_settings
        "ALTER TABLE tbl_settings ADD COLUMN IF NOT EXISTS setting_type VARCHAR(50) DEFAULT 'Text' AFTER setting_value",
        "ALTER TABLE tbl_settings ADD COLUMN IF NOT EXISTS updated_by INT DEFAULT NULL AFTER setting_type",
        "ALTER TABLE tbl_settings ADD COLUMN IF NOT EXISTS updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER updated_by",

        // Default settings seed
        "INSERT IGNORE INTO tbl_settings (setting_key, setting_value, setting_type) VALUES
            ('website_name',           'SAN JUAN Cultural Art Hub', 'Text'),
            ('website_tagline',        'Preserving Cultural Heritage of San Juan, Batangas', 'Text'),
            ('contact_email',          'admin@sanjuanculturalart.com', 'Text'),
            ('contact_phone',          '+63 912 345 6789', 'Text'),
            ('session_timeout',        '3600', 'Number'),
            ('max_upload_size',        '52428800', 'Number'),
            ('enable_user_registration','1', 'Boolean'),
            ('maintenance_mode',       '0', 'Boolean')",

        // ---- ARTIST PORTAL ADDITIONS ----
        // tbl_artists extended profile fields
        "ALTER TABLE tbl_artists ADD COLUMN IF NOT EXISTS profile_image VARCHAR(500) DEFAULT NULL",
        "ALTER TABLE tbl_artists ADD COLUMN IF NOT EXISTS cover_photo VARCHAR(500) DEFAULT NULL",
        "ALTER TABLE tbl_artists ADD COLUMN IF NOT EXISTS phone VARCHAR(20) DEFAULT NULL",
        "ALTER TABLE tbl_artists ADD COLUMN IF NOT EXISTS specialization VARCHAR(255) DEFAULT NULL",
        "ALTER TABLE tbl_artists ADD COLUMN IF NOT EXISTS facebook_url VARCHAR(255) DEFAULT NULL",
        "ALTER TABLE tbl_artists ADD COLUMN IF NOT EXISTS instagram_url VARCHAR(255) DEFAULT NULL",
        "ALTER TABLE tbl_artists ADD COLUMN IF NOT EXISTS awards TEXT DEFAULT NULL",
        "ALTER TABLE tbl_artists ADD COLUMN IF NOT EXISTS exhibitions TEXT DEFAULT NULL",

        // tbl_artworks extended fields for artist submissions
        "ALTER TABLE tbl_artworks ADD COLUMN IF NOT EXISTS story_behind TEXT DEFAULT NULL",
        "ALTER TABLE tbl_artworks ADD COLUMN IF NOT EXISTS cultural_significance TEXT DEFAULT NULL",
        "ALTER TABLE tbl_artworks ADD COLUMN IF NOT EXISTS tags VARCHAR(500) DEFAULT NULL",
        "ALTER TABLE tbl_artworks ADD COLUMN IF NOT EXISTS location VARCHAR(255) DEFAULT NULL",
        "ALTER TABLE tbl_artworks ADD COLUMN IF NOT EXISTS date_created DATE DEFAULT NULL",
        "ALTER TABLE tbl_artworks ADD COLUMN IF NOT EXISTS is_draft TINYINT(1) DEFAULT 0",

        // Notifications table
        "CREATE TABLE IF NOT EXISTS tbl_notifications (
            notification_id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT NOT NULL,
            title VARCHAR(255) NOT NULL,
            message TEXT NOT NULL,
            type ENUM('artwork_approved','artwork_rejected','event','announcement','system') DEFAULT 'system',
            is_read TINYINT(1) DEFAULT 0,
            related_id INT DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES tbl_users(user_id) ON DELETE CASCADE,
            INDEX (user_id),
            INDEX (is_read)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        // Event registrations table
        "CREATE TABLE IF NOT EXISTS tbl_event_registrations (
            registration_id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT NOT NULL,
            event_id INT NOT NULL,
            registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_user_event (user_id, event_id),
            FOREIGN KEY (user_id)  REFERENCES tbl_users(user_id)  ON DELETE CASCADE,
            FOREIGN KEY (event_id) REFERENCES tbl_events(event_id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        // Slideshow table
        "CREATE TABLE IF NOT EXISTS tbl_slideshow (
            slide_id INT PRIMARY KEY AUTO_INCREMENT,
            image_url VARCHAR(500) NOT NULL,
            caption VARCHAR(255) DEFAULT NULL,
            sort_order INT DEFAULT 0,
            is_active TINYINT(1) DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX (sort_order)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        // Artistic specializations table
        "CREATE TABLE IF NOT EXISTS tbl_specializations (
            spec_id INT PRIMARY KEY AUTO_INCREMENT,
            name VARCHAR(100) NOT NULL,
            sort_order INT DEFAULT 0,
            is_active TINYINT(1) DEFAULT 1,
            UNIQUE KEY uq_spec_name (name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        // Seed default specializations
        "INSERT IGNORE INTO tbl_specializations (name, sort_order) VALUES
            ('Painting',1),('Sculpture',2),('Paper Mâché',3),('Mixed Media',4),
            ('Photography',5),('Calligraphy',6),('Wood Carving',7),('Pottery',8),
            ('Textile Art',9),('Digital Art',10),('Others',99)",

        // Email verifications table
        "CREATE TABLE IF NOT EXISTS tbl_email_verifications (
            id INT PRIMARY KEY AUTO_INCREMENT,
            email VARCHAR(255) NOT NULL,
            code CHAR(6) NOT NULL,
            expires_at DATETIME NOT NULL,
            verified_at DATETIME DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX (email),
            INDEX (code)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        // Widen token column from CHAR(6) to VARCHAR(64) for link-based verification
        "ALTER TABLE tbl_email_verifications MODIFY COLUMN code VARCHAR(64) NOT NULL",

        // Artist communication & experience fields (visitor portal enhancements)
        "ALTER TABLE tbl_artists ADD COLUMN IF NOT EXISTS messenger_url VARCHAR(255) DEFAULT NULL",
        "ALTER TABLE tbl_artists ADD COLUMN IF NOT EXISTS years_experience INT DEFAULT NULL",

        // ── Event Module Enhancements ────────────────────────────────────
        // Add approval status to artist event registrations
        "ALTER TABLE tbl_event_registrations ADD COLUMN IF NOT EXISTS status ENUM('Pending','Approved','Declined') DEFAULT 'Pending'",
        "ALTER TABLE tbl_event_registrations ADD COLUMN IF NOT EXISTS notes TEXT DEFAULT NULL",

        // Teaser artworks for event "What to Expect" gallery
        "CREATE TABLE IF NOT EXISTS tbl_event_teasers (
            teaser_id    INT AUTO_INCREMENT PRIMARY KEY,
            event_id     INT NOT NULL,
            image_url    VARCHAR(500) NOT NULL,
            artwork_title VARCHAR(255) DEFAULT NULL,
            artist_name  VARCHAR(255) DEFAULT NULL,
            teaser_description TEXT DEFAULT NULL,
            sort_order   INT DEFAULT 0,
            created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (event_id) REFERENCES tbl_events(event_id) ON DELETE CASCADE,
            INDEX (event_id, sort_order)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        // Visitor experience submissions (no login required)
        "CREATE TABLE IF NOT EXISTS tbl_visitor_experiences (
            experience_id INT AUTO_INCREMENT PRIMARY KEY,
            event_id      INT NOT NULL,
            display_name  VARCHAR(150) NOT NULL,
            full_name     VARCHAR(255) DEFAULT NULL,
            caption       TEXT DEFAULT NULL,
            status        ENUM('Pending','Approved','Rejected') DEFAULT 'Pending',
            submitted_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            reviewed_at   DATETIME DEFAULT NULL,
            reviewed_by   INT DEFAULT NULL,
            FOREIGN KEY (event_id) REFERENCES tbl_events(event_id) ON DELETE CASCADE,
            INDEX (event_id),
            INDEX (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        // Photos attached to visitor experience submissions
        "CREATE TABLE IF NOT EXISTS tbl_visitor_experience_photos (
            photo_id      INT AUTO_INCREMENT PRIMARY KEY,
            experience_id INT NOT NULL,
            image_url     VARCHAR(500) NOT NULL,
            sort_order    INT DEFAULT 0,
            FOREIGN KEY (experience_id) REFERENCES tbl_visitor_experiences(experience_id) ON DELETE CASCADE,
            INDEX (experience_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        // ── Artwork structured dimension fields ────────────────────────────────
        "ALTER TABLE tbl_artworks ADD COLUMN IF NOT EXISTS artwork_shape ENUM('Rectangle','Square','Circle') DEFAULT NULL",
        "ALTER TABLE tbl_artworks ADD COLUMN IF NOT EXISTS dim_width DECIMAL(8,2) DEFAULT NULL",
        "ALTER TABLE tbl_artworks ADD COLUMN IF NOT EXISTS dim_height DECIMAL(8,2) DEFAULT NULL",
        "ALTER TABLE tbl_artworks ADD COLUMN IF NOT EXISTS dim_diameter DECIMAL(8,2) DEFAULT NULL",

        // ── Artist application portfolio ────────────────────────────────────
        "ALTER TABLE tbl_artists ADD COLUMN IF NOT EXISTS rejection_notes TEXT DEFAULT NULL",

        "CREATE TABLE IF NOT EXISTS tbl_artist_portfolios (
            portfolio_id INT AUTO_INCREMENT PRIMARY KEY,
            artist_id    INT NOT NULL,
            image_path   VARCHAR(500) NOT NULL,
            title        VARCHAR(255) NOT NULL,
            medium       VARCHAR(150) DEFAULT NULL,
            description  TEXT DEFAULT NULL,
            year_created YEAR DEFAULT NULL,
            sort_order   INT DEFAULT 0,
            created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (artist_id) REFERENCES tbl_artists(artist_id) ON DELETE CASCADE,
            INDEX (artist_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        // Audit logs table — drop first to clear any stale InnoDB dictionary entry
        "DROP TABLE IF EXISTS tbl_audit_logs",
        "CREATE TABLE IF NOT EXISTS tbl_audit_logs (
            log_id INT PRIMARY KEY AUTO_INCREMENT,
            administrator_id INT DEFAULT NULL,
            action VARCHAR(100) NOT NULL,
            module VARCHAR(100) DEFAULT NULL,
            description TEXT DEFAULT NULL,
            ip_address VARCHAR(45) DEFAULT NULL,
            user_agent VARCHAR(500) DEFAULT NULL,
            old_values JSON DEFAULT NULL,
            new_values JSON DEFAULT NULL,
            timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX (administrator_id),
            INDEX (timestamp),
            INDEX (module)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ];

    foreach ($migrations as $sql) {
        try {
            $db->exec($sql);
            $label = mb_strimwidth(trim($sql), 0, 80, '…');
            $results[] = $label;
        } catch (PDOException $e) {
            if (str_contains($e->getMessage(), 'Duplicate column') ||
                str_contains($e->getMessage(), 'already exists')) {
                $results[] = '[skipped — already exists]';
            } else {
                $errors[] = $e->getMessage() . ' | SQL: ' . mb_strimwidth(trim($sql), 0, 60, '…');
            }
        }
    }

} catch (Exception $e) {
    $errors[] = 'Database connection failed: ' . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Migration &mdash; SAN JUAN Cultural Art Hub</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous">
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;600;700&family=Lato:wght@300;400;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Lato', sans-serif;
            background: #EDE8DC;
            color: #3D2B1F;
            padding: 2rem 1rem;
            min-height: 100vh;
        }
        .container { max-width: 760px; margin: 0 auto; }
        .header {
            background: linear-gradient(135deg, #5C4033, #C8A165);
            color: #F5F1E8;
            padding: 1.5rem 2rem;
            border-radius: 0.75rem 0.75rem 0 0;
        }
        .header h1 {
            font-family: 'Cinzel', serif;
            font-size: 1.25rem;
            display: flex;
            align-items: center;
            gap: 0.6rem;
        }
        .body {
            background: #fff;
            padding: 1.75rem 2rem;
            border-radius: 0 0 0.75rem 0.75rem;
            box-shadow: 0 4px 20px rgba(0,0,0,0.12);
        }
        .log-item {
            padding: 0.45rem 0.75rem;
            border-radius: 0.35rem;
            font-size: 0.82rem;
            font-family: monospace;
            margin-bottom: 0.4rem;
            background: #F0EBE3;
            border-left: 3px solid #C8A165;
            word-break: break-all;
        }
        .log-item.error { background: #FEE2E2; border-left-color: #DC2626; color: #991B1B; }
        .summary {
            padding: 1rem 1.25rem;
            border-radius: 0.5rem;
            margin-bottom: 1.5rem;
            font-size: 0.92rem;
        }
        .summary.ok  { background: #DCFCE7; color: #166534; border: 1px solid #BBF7D0; }
        .summary.bad { background: #FEE2E2; color: #991B1B; border: 1px solid #FECACA; }
        .warning-box {
            background: #FEF3C7;
            border: 1px solid #F59E0B;
            color: #78350F;
            border-radius: 0.5rem;
            padding: 0.85rem 1rem;
            font-size: 0.85rem;
            margin-top: 1.5rem;
            display: flex;
            gap: 0.6rem;
            align-items: flex-start;
        }
        .login-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            margin-top: 1.25rem;
            padding: 0.65rem 1.5rem;
            background: linear-gradient(135deg, #A07842, #C8A165);
            color: #fff;
            text-decoration: none;
            border-radius: 0.5rem;
            font-family: 'Cinzel', serif;
            font-size: 0.9rem;
        }
        .login-link:hover { opacity: 0.88; }
        details { margin-top: 1rem; }
        summary {
            cursor: pointer;
            color: #5C4033;
            font-weight: 700;
            font-size: 0.88rem;
            user-select: none;
        }
        .log-wrap { margin-top: 0.75rem; }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <h1><i class="fas fa-floppy-disk"></i> SAN JUAN Cultural Art Hub &mdash; DB Migration</h1>
    </div>
    <div class="body">

        <?php if (empty($errors)): ?>
            <div class="summary ok">
                <strong><i class="fas fa-check"></i> Migration complete</strong> &mdash;
                <?php echo count($results); ?> statement(s) processed with no errors.
            </div>
        <?php else: ?>
            <div class="summary bad">
                <strong><i class="fas fa-triangle-exclamation"></i> Completed with <?php echo count($errors); ?> error(s)</strong> &mdash;
                <?php echo count($results); ?> statement(s) processed.
            </div>
            <div class="log-wrap">
                <?php foreach ($errors as $err): ?>
                    <div class="log-item error"><?php echo htmlspecialchars($err); ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <details>
            <summary>View all migration steps (<?php echo count($results); ?>)</summary>
            <div class="log-wrap">
                <?php foreach ($results as $r): ?>
                    <div class="log-item"><?php echo htmlspecialchars($r); ?></div>
                <?php endforeach; ?>
            </div>
        </details>

        <div class="warning-box">
            <i class="fas fa-triangle-exclamation"></i>
            <div>
                <strong>Important:</strong> Delete <code>migrate.php</code> from the server after running it once.
                Leaving it accessible is a security risk.
            </div>
        </div>

        <a href="login.php" class="login-link"><i class="fas fa-lock"></i> Go to Admin Login</a>
    </div>
</div>
</body>
</html>
