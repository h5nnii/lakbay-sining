-- ================================================================
-- RUN THIS IN phpMyAdmin on BOTH local (cultural_platform) and
-- Hostinger (u324357569_lakbay_sining) databases.
--
-- This creates the tables that the registration / email-verify
-- flow requires but were missing from the original schema.
-- ================================================================

-- ── Email Verification ──────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `tbl_email_verifications` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `email`       VARCHAR(255) NOT NULL,
    `code`        VARCHAR(64)  NOT NULL,
    `expires_at`  DATETIME     NOT NULL,
    `verified_at` DATETIME     DEFAULT NULL,
    `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_ev_email` (`email`),
    KEY `idx_ev_code`  (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Password Resets ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `tbl_password_resets` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`     INT          NOT NULL,
    `token`       VARCHAR(64)  NOT NULL,
    `expires_at`  DATETIME     NOT NULL,
    `used_at`     DATETIME     DEFAULT NULL,
    `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_pr_token`   (`token`),
    KEY `idx_pr_user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Artist Specializations (drop-down options) ──────────────────
CREATE TABLE IF NOT EXISTS `tbl_specializations` (
    `spec_id`    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`       VARCHAR(100) NOT NULL,
    `is_active`  TINYINT(1)   NOT NULL DEFAULT 1,
    `sort_order` SMALLINT     NOT NULL DEFAULT 0,
    PRIMARY KEY (`spec_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `tbl_specializations` (`name`, `is_active`, `sort_order`) VALUES
('Painting',    1, 1),
('Sculpture',   1, 2),
('Photography', 1, 3),
('Pottery',     1, 4),
('Weaving',     1, 5),
('Mixed Media', 1, 6),
('Digital Art', 1, 7),
('Others',      1, 99);

-- ── Artist Portfolio Samples ─────────────────────────────────────
CREATE TABLE IF NOT EXISTS `tbl_artist_portfolios` (
    `portfolio_id`  INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    `artist_id`     INT              NOT NULL,
    `image_path`    VARCHAR(500)     NOT NULL,
    `title`         VARCHAR(255)     NOT NULL,
    `medium`        VARCHAR(100)     DEFAULT NULL,
    `description`   TEXT             DEFAULT NULL,
    `year_created`  SMALLINT         DEFAULT NULL,
    `sort_order`    TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `created_at`    TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`portfolio_id`),
    KEY `idx_ap_artist` (`artist_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Gallery Background Music ─────────────────────────────────────
CREATE TABLE IF NOT EXISTS `tbl_gallery_music` (
    `music_id`    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `title`       VARCHAR(255) NOT NULL,
    `filename`    VARCHAR(255) NOT NULL,
    `file_path`   VARCHAR(500) NOT NULL,
    `file_size`   INT UNSIGNED DEFAULT NULL,
    `is_active`   TINYINT(1)   NOT NULL DEFAULT 1,
    `uploaded_by` INT          DEFAULT NULL,
    `uploaded_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`music_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
