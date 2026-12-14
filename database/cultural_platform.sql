-- ================================================================
-- Lakbay Sining — Cultural Preservation Platform
-- Clean database: full schema + essential seed data
-- Regenerated 2026-12-14. Import into an empty/selected database
-- (local: cultural_platform; Hostinger: select your DB in phpMyAdmin).
-- WARNING: drops and recreates every table.
-- ================================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `tbl_announcements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_announcements` (
  `announcement_id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `is_published` tinyint(1) DEFAULT 0,
  `scheduled_date` datetime DEFAULT NULL,
  `date_posted` datetime DEFAULT NULL,
  `expires_at` datetime DEFAULT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`announcement_id`),
  KEY `created_by` (`created_by`),
  KEY `is_published` (`is_published`),
  KEY `date_posted` (`date_posted`),
  KEY `idx_announcements_published_date` (`is_published`,`date_posted`),
  CONSTRAINT `tbl_announcements_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `tbl_users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tbl_archive`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_archive` (
  `archive_id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `category_id` int(11) NOT NULL,
  `description` text DEFAULT NULL,
  `media_attachment` varchar(500) DEFAULT NULL,
  `media_type` enum('Image','Document','Video','Audio') NOT NULL,
  `date_published` datetime DEFAULT NULL,
  `source` varchar(255) DEFAULT NULL,
  `is_published` tinyint(1) DEFAULT 0,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`archive_id`),
  KEY `created_by` (`created_by`),
  KEY `is_published` (`is_published`),
  KEY `date_published` (`date_published`),
  KEY `idx_archive_category_published` (`category_id`,`is_published`),
  CONSTRAINT `tbl_archive_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `tbl_categories` (`category_id`),
  CONSTRAINT `tbl_archive_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `tbl_users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tbl_artist_portfolios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_artist_portfolios` (
  `portfolio_id` int(11) NOT NULL AUTO_INCREMENT,
  `artist_id` int(11) NOT NULL,
  `image_path` varchar(500) NOT NULL,
  `title` varchar(255) NOT NULL,
  `medium` varchar(150) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `year_created` year(4) DEFAULT NULL,
  `sort_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`portfolio_id`),
  KEY `artist_id` (`artist_id`),
  CONSTRAINT `tbl_artist_portfolios_ibfk_1` FOREIGN KEY (`artist_id`) REFERENCES `tbl_artists` (`artist_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tbl_artists`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_artists` (
  `artist_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `biography` text DEFAULT NULL,
  `contact_information` varchar(500) DEFAULT NULL,
  `portfolio_url` varchar(255) DEFAULT NULL,
  `verification_status` enum('Pending','Verified','Rejected') NOT NULL DEFAULT 'Pending',
  `number_of_artworks` int(11) DEFAULT 0,
  `registration_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `profile_image` varchar(500) DEFAULT NULL,
  `cover_photo` varchar(500) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `specialization` varchar(255) DEFAULT NULL,
  `facebook_url` varchar(255) DEFAULT NULL,
  `instagram_url` varchar(255) DEFAULT NULL,
  `awards` text DEFAULT NULL,
  `exhibitions` text DEFAULT NULL,
  `website` varchar(255) DEFAULT NULL,
  `messenger_url` varchar(255) DEFAULT NULL,
  `years_experience` int(11) DEFAULT NULL,
  `birthday` date DEFAULT NULL,
  `rejection_notes` text DEFAULT NULL,
  `info_response_at` datetime DEFAULT NULL,
  `is_artist_of_month` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`artist_id`),
  UNIQUE KEY `user_id` (`user_id`),
  KEY `verification_status` (`verification_status`),
  CONSTRAINT `tbl_artists_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `tbl_users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tbl_artwork_authenticity`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_artwork_authenticity` (
  `authenticity_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `artwork_id` int(11) NOT NULL,
  `authentication_status` enum('Not Authenticated','Artist-Authenticated','Third-Party Authenticated','Pending Verification') NOT NULL DEFAULT 'Not Authenticated',
  `coa_available` tinyint(1) NOT NULL DEFAULT 0,
  `coa_reference_number` varchar(255) DEFAULT NULL,
  `coa_date` date DEFAULT NULL,
  `coa_file_path` varchar(500) DEFAULT NULL,
  `copyright_registration_number` varchar(255) DEFAULT NULL,
  `authentication_notes` text DEFAULT NULL,
  `verification_status` enum('Unverified','Pending','Verified') NOT NULL DEFAULT 'Unverified',
  `verified_by` int(11) DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `public_visibility` tinyint(1) NOT NULL DEFAULT 1,
  `watermark_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `coa_status` enum('Pending','Accepted','Rejected','Revision_Requested') NOT NULL DEFAULT 'Pending',
  `coa_revision_notes` text DEFAULT NULL,
  PRIMARY KEY (`authenticity_id`),
  UNIQUE KEY `artwork_id` (`artwork_id`),
  CONSTRAINT `tbl_artwork_authenticity_ibfk_1` FOREIGN KEY (`artwork_id`) REFERENCES `tbl_artworks` (`artwork_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tbl_artworks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_artworks` (
  `artwork_id` int(11) NOT NULL AUTO_INCREMENT,
  `artist_id` int(11) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `category_id` int(11) NOT NULL,
  `image_url` varchar(500) DEFAULT NULL,
  `status` enum('Pending','Approved','Rejected','Featured') NOT NULL DEFAULT 'Pending',
  `is_featured` tinyint(1) DEFAULT 0,
  `upload_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `approval_date` datetime DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `view_count` int(11) DEFAULT 0,
  `medium` varchar(100) DEFAULT NULL,
  `dimensions` varchar(100) DEFAULT NULL,
  `story_behind` text DEFAULT NULL,
  `cultural_significance` text DEFAULT NULL,
  `tags` varchar(500) DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `date_created` date DEFAULT NULL,
  `is_draft` tinyint(1) DEFAULT 0,
  `artwork_shape` enum('Rectangle','Square','Circle') DEFAULT NULL,
  `dim_width` decimal(8,2) DEFAULT NULL,
  `dim_height` decimal(8,2) DEFAULT NULL,
  `dim_diameter` decimal(8,2) DEFAULT NULL,
  `contributor_name` varchar(255) DEFAULT NULL,
  `contributor_group` varchar(255) DEFAULT NULL,
  `added_by_admin` tinyint(1) NOT NULL DEFAULT 0,
  `rejection_reason` text DEFAULT NULL,
  `resubmitted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`artwork_id`),
  KEY `category_id` (`category_id`),
  KEY `approved_by` (`approved_by`),
  KEY `status` (`status`),
  KEY `is_featured` (`is_featured`),
  KEY `artist_id` (`artist_id`),
  KEY `idx_artwork_artist_status` (`artist_id`,`status`),
  CONSTRAINT `tbl_artworks_ibfk_1` FOREIGN KEY (`artist_id`) REFERENCES `tbl_artists` (`artist_id`) ON DELETE CASCADE,
  CONSTRAINT `tbl_artworks_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `tbl_categories` (`category_id`),
  CONSTRAINT `tbl_artworks_ibfk_3` FOREIGN KEY (`approved_by`) REFERENCES `tbl_users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tbl_audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_audit_logs` (
  `log_id` int(11) NOT NULL AUTO_INCREMENT,
  `administrator_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `module` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(500) DEFAULT NULL,
  `old_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_values`)),
  `new_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_values`)),
  `timestamp` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`log_id`),
  KEY `administrator_id` (`administrator_id`),
  KEY `timestamp` (`timestamp`),
  KEY `module` (`module`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tbl_backup_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_backup_history` (
  `backup_id` int(11) NOT NULL AUTO_INCREMENT,
  `filename` varchar(255) NOT NULL,
  `file_size` bigint(20) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_by` int(11) DEFAULT NULL,
  PRIMARY KEY (`backup_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tbl_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_categories` (
  `category_id` int(11) NOT NULL AUTO_INCREMENT,
  `category_name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `category_type` enum('Artwork','Archive') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `uq_category_name_type` (`category_name`,`category_type`),
  KEY `category_type` (`category_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tbl_chatbot_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_chatbot_logs` (
  `log_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `session_hash` varchar(64) NOT NULL,
  `question` varchar(300) NOT NULL,
  `intent` varchar(60) DEFAULT NULL,
  `lang` varchar(3) NOT NULL DEFAULT 'en',
  `answered` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`log_id`),
  KEY `idx_created` (`created_at`),
  KEY `idx_answered` (`answered`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tbl_email_verifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_email_verifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(255) NOT NULL,
  `code` varchar(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `verified_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `email` (`email`),
  KEY `code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tbl_event_registrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_event_registrations` (
  `registration_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `event_id` int(11) NOT NULL,
  `registered_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('Pending','Approved','Declined') DEFAULT 'Pending',
  `notes` text DEFAULT NULL,
  PRIMARY KEY (`registration_id`),
  UNIQUE KEY `uq_user_event` (`user_id`,`event_id`),
  KEY `event_id` (`event_id`),
  CONSTRAINT `tbl_event_registrations_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `tbl_users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `tbl_event_registrations_ibfk_2` FOREIGN KEY (`event_id`) REFERENCES `tbl_events` (`event_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tbl_event_teasers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_event_teasers` (
  `teaser_id` int(11) NOT NULL AUTO_INCREMENT,
  `event_id` int(11) NOT NULL,
  `image_url` varchar(500) NOT NULL,
  `artwork_title` varchar(255) DEFAULT NULL,
  `artist_name` varchar(255) DEFAULT NULL,
  `teaser_description` text DEFAULT NULL,
  `sort_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`teaser_id`),
  KEY `event_id` (`event_id`,`sort_order`),
  CONSTRAINT `tbl_event_teasers_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `tbl_events` (`event_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tbl_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_events` (
  `event_id` int(11) NOT NULL AUTO_INCREMENT,
  `event_name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `venue` varchar(255) DEFAULT NULL,
  `max_attendees` int(11) DEFAULT NULL,
  `image_url` varchar(500) DEFAULT NULL,
  `event_date` datetime NOT NULL,
  `event_end_date` datetime DEFAULT NULL,
  `max_registrations` int(11) DEFAULT NULL,
  `current_registrations` int(11) DEFAULT 0,
  `status` enum('Draft','Published','Ongoing','Completed','Cancelled') NOT NULL DEFAULT 'Draft',
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`event_id`),
  KEY `created_by` (`created_by`),
  KEY `event_date` (`event_date`),
  KEY `status` (`status`),
  KEY `idx_events_date_status` (`event_date`,`status`),
  CONSTRAINT `tbl_events_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `tbl_users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tbl_feedback`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_feedback` (
  `feedback_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `visitor_name` varchar(150) DEFAULT NULL,
  `artwork_id` int(11) DEFAULT NULL,
  `message` text NOT NULL,
  `feedback_type` enum('General','Bug Report','Suggestion','Complaint') NOT NULL DEFAULT 'General',
  `rating` int(11) DEFAULT NULL CHECK (`rating` >= 1 and `rating` <= 5),
  `is_archived` tinyint(1) DEFAULT 0,
  `date_submitted` timestamp NOT NULL DEFAULT current_timestamp(),
  `resolved_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`feedback_id`),
  KEY `is_archived` (`is_archived`),
  KEY `date_submitted` (`date_submitted`),
  KEY `idx_feedback_user_submitted` (`user_id`,`date_submitted`),
  CONSTRAINT `tbl_feedback_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `tbl_users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tbl_gallery_companions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_gallery_companions` (
  `companion_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL DEFAULT 'Character',
  `gender` enum('girl','boy','other') NOT NULL DEFAULT 'girl',
  `image_path` varchar(500) NOT NULL,
  `filename` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `uploaded_by` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`companion_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tbl_gallery_music`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_gallery_music` (
  `music_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `filename` varchar(255) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `file_size` int(10) unsigned DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 0,
  `uploaded_by` int(10) unsigned DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`music_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tbl_notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_notifications` (
  `notification_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `type` enum('artwork_approved','artwork_rejected','event','announcement','system') DEFAULT 'system',
  `is_read` tinyint(1) DEFAULT 0,
  `related_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`notification_id`),
  KEY `user_id` (`user_id`),
  KEY `is_read` (`is_read`),
  CONSTRAINT `tbl_notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `tbl_users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tbl_password_resets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_password_resets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `token` varchar(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `token` (`token`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tbl_remember_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_remember_tokens` (
  `token_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `token_hash` varchar(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`token_id`),
  UNIQUE KEY `token_hash` (`token_hash`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tbl_reports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_reports` (
  `report_id` int(11) NOT NULL AUTO_INCREMENT,
  `report_type` enum('Artist','Artwork','Archive','Event','Visitor','Feedback') NOT NULL,
  `report_name` varchar(255) NOT NULL,
  `generated_by` int(11) NOT NULL,
  `report_data` longtext DEFAULT NULL,
  `generated_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`report_id`),
  KEY `generated_by` (`generated_by`),
  KEY `report_type` (`report_type`),
  KEY `generated_at` (`generated_at`),
  CONSTRAINT `tbl_reports_ibfk_1` FOREIGN KEY (`generated_by`) REFERENCES `tbl_users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tbl_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_settings` (
  `setting_id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(255) NOT NULL,
  `setting_value` longtext DEFAULT NULL,
  `setting_type` enum('Text','Number','Boolean','JSON') NOT NULL DEFAULT 'Text',
  `updated_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`setting_id`),
  UNIQUE KEY `setting_key` (`setting_key`),
  KEY `updated_by` (`updated_by`),
  KEY `setting_key_2` (`setting_key`),
  CONSTRAINT `tbl_settings_ibfk_1` FOREIGN KEY (`updated_by`) REFERENCES `tbl_users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tbl_slideshow`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_slideshow` (
  `slide_id` int(11) NOT NULL AUTO_INCREMENT,
  `image_url` varchar(500) NOT NULL,
  `caption` varchar(255) DEFAULT NULL,
  `sort_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`slide_id`),
  KEY `sort_order` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tbl_specializations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_specializations` (
  `spec_id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `sort_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`spec_id`),
  UNIQUE KEY `uq_spec_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tbl_users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_users` (
  `user_id` int(11) NOT NULL AUTO_INCREMENT,
  `full_name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `profile_image` varchar(500) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('Super Administrator','Artist','Visitor') NOT NULL DEFAULT 'Visitor',
  `status` enum('Active','Inactive','Suspended') NOT NULL DEFAULT 'Active',
  `last_login` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `email` (`email`),
  KEY `email_2` (`email`),
  KEY `role` (`role`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tbl_visitor_analytics`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_visitor_analytics` (
  `visit_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `session_id` varchar(64) NOT NULL,
  `visitor_hash` varchar(64) DEFAULT NULL,
  `visit_date` date NOT NULL,
  `visit_time` time NOT NULL,
  `device_type` enum('Desktop','Mobile','Tablet') DEFAULT 'Desktop',
  `browser` varchar(80) DEFAULT NULL,
  `page_url` varchar(500) DEFAULT NULL,
  `page_title` varchar(255) DEFAULT NULL,
  `action_type` varchar(60) DEFAULT 'page_view',
  `reference_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`visit_id`),
  KEY `idx_visit_date` (`visit_date`),
  KEY `idx_session_id` (`session_id`),
  KEY `idx_action_type` (`action_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tbl_visitor_experience_photos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_visitor_experience_photos` (
  `photo_id` int(11) NOT NULL AUTO_INCREMENT,
  `experience_id` int(11) NOT NULL,
  `image_url` varchar(500) NOT NULL,
  `sort_order` int(11) DEFAULT 0,
  PRIMARY KEY (`photo_id`),
  KEY `experience_id` (`experience_id`),
  CONSTRAINT `tbl_visitor_experience_photos_ibfk_1` FOREIGN KEY (`experience_id`) REFERENCES `tbl_visitor_experiences` (`experience_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tbl_visitor_experiences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbl_visitor_experiences` (
  `experience_id` int(11) NOT NULL AUTO_INCREMENT,
  `event_id` int(11) NOT NULL,
  `display_name` varchar(150) NOT NULL,
  `full_name` varchar(255) DEFAULT NULL,
  `caption` text DEFAULT NULL,
  `status` enum('Pending','Approved','Rejected') DEFAULT 'Pending',
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `reviewed_at` datetime DEFAULT NULL,
  `reviewed_by` int(11) DEFAULT NULL,
  PRIMARY KEY (`experience_id`),
  KEY `event_id` (`event_id`),
  KEY `status` (`status`),
  CONSTRAINT `tbl_visitor_experiences_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `tbl_events` (`event_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;


-- ---------------- Seed data ----------------
INSERT INTO `tbl_settings` (`setting_id`, `setting_key`, `setting_value`, `setting_type`, `updated_by`, `created_at`, `updated_at`) VALUES (1,'website_name','Cultural Preservation Platform - San Juan, Batangas','Text',NULL,'2026-06-25 15:31:39','2026-08-04 15:02:18');
INSERT INTO `tbl_settings` (`setting_id`, `setting_key`, `setting_value`, `setting_type`, `updated_by`, `created_at`, `updated_at`) VALUES (2,'website_logo','/assets/images/logo.png','Text',NULL,'2026-06-25 15:31:39','2026-06-25 15:31:39');
INSERT INTO `tbl_settings` (`setting_id`, `setting_key`, `setting_value`, `setting_type`, `updated_by`, `created_at`, `updated_at`) VALUES (3,'website_tagline','Preserving Cultural Heritage, Celebrating Local Artistry','Text',NULL,'2026-06-25 15:31:39','2026-08-04 15:02:19');
INSERT INTO `tbl_settings` (`setting_id`, `setting_key`, `setting_value`, `setting_type`, `updated_by`, `created_at`, `updated_at`) VALUES (4,'contact_email','info@culturalplatform.ph','Text',NULL,'2026-06-25 15:31:39','2026-08-04 15:02:19');
INSERT INTO `tbl_settings` (`setting_id`, `setting_key`, `setting_value`, `setting_type`, `updated_by`, `created_at`, `updated_at`) VALUES (5,'contact_phone','+63 (123) 456-7890','Text',NULL,'2026-06-25 15:31:39','2026-08-04 15:02:19');
INSERT INTO `tbl_settings` (`setting_id`, `setting_key`, `setting_value`, `setting_type`, `updated_by`, `created_at`, `updated_at`) VALUES (6,'homepage_banner','/assets/images/banner.jpg','Text',NULL,'2026-06-25 15:31:39','2026-06-25 15:31:39');
INSERT INTO `tbl_settings` (`setting_id`, `setting_key`, `setting_value`, `setting_type`, `updated_by`, `created_at`, `updated_at`) VALUES (7,'max_upload_size','52428800','Number',NULL,'2026-06-25 15:31:39','2026-06-25 15:31:39');
INSERT INTO `tbl_settings` (`setting_id`, `setting_key`, `setting_value`, `setting_type`, `updated_by`, `created_at`, `updated_at`) VALUES (8,'session_timeout','3600','Number',NULL,'2026-06-25 15:31:39','2026-06-25 15:31:39');
INSERT INTO `tbl_settings` (`setting_id`, `setting_key`, `setting_value`, `setting_type`, `updated_by`, `created_at`, `updated_at`) VALUES (9,'enable_user_registration','1','Boolean',NULL,'2026-06-25 15:31:39','2026-06-25 15:31:39');
INSERT INTO `tbl_settings` (`setting_id`, `setting_key`, `setting_value`, `setting_type`, `updated_by`, `created_at`, `updated_at`) VALUES (10,'maintenance_mode','0','Boolean',NULL,'2026-06-25 15:31:39','2026-06-25 15:31:39');
INSERT INTO `tbl_categories` (`category_id`, `category_name`, `description`, `category_type`, `created_at`, `updated_at`) VALUES (1,'Paintings','Traditional and contemporary paintings','Artwork','2026-06-25 15:31:39','2026-06-25 15:31:39');
INSERT INTO `tbl_categories` (`category_id`, `category_name`, `description`, `category_type`, `created_at`, `updated_at`) VALUES (2,'Sculptures','Three-dimensional art forms and sculptures','Artwork','2026-06-25 15:31:39','2026-06-25 15:31:39');
INSERT INTO `tbl_categories` (`category_id`, `category_name`, `description`, `category_type`, `created_at`, `updated_at`) VALUES (3,'Photography','Photographic artworks and documentation','Artwork','2026-06-25 15:31:39','2026-06-25 15:31:39');
INSERT INTO `tbl_categories` (`category_id`, `category_name`, `description`, `category_type`, `created_at`, `updated_at`) VALUES (4,'Traditional Crafts','Traditional Filipino crafts and handicrafts','Artwork','2026-06-25 15:31:39','2026-06-25 15:31:39');
INSERT INTO `tbl_categories` (`category_id`, `category_name`, `description`, `category_type`, `created_at`, `updated_at`) VALUES (5,'Paintings','Paintings and visual art heritage','Archive','2026-06-25 15:31:39','2026-06-25 15:31:39');
INSERT INTO `tbl_categories` (`category_id`, `category_name`, `description`, `category_type`, `created_at`, `updated_at`) VALUES (6,'Sculptures','Sculpture heritage and documentation','Archive','2026-06-25 15:31:39','2026-06-25 15:31:39');
INSERT INTO `tbl_categories` (`category_id`, `category_name`, `description`, `category_type`, `created_at`, `updated_at`) VALUES (7,'Photography','Historical and cultural photography','Archive','2026-06-25 15:31:39','2026-06-25 15:31:39');
INSERT INTO `tbl_categories` (`category_id`, `category_name`, `description`, `category_type`, `created_at`, `updated_at`) VALUES (8,'Traditional Crafts','Traditional crafts documentation','Archive','2026-06-25 15:31:39','2026-06-25 15:31:39');
INSERT INTO `tbl_categories` (`category_id`, `category_name`, `description`, `category_type`, `created_at`, `updated_at`) VALUES (9,'Historical Narratives','Historical stories and accounts','Archive','2026-06-25 15:31:39','2026-06-25 15:31:39');
INSERT INTO `tbl_categories` (`category_id`, `category_name`, `description`, `category_type`, `created_at`, `updated_at`) VALUES (10,'Local Traditions','Local traditions and customs','Archive','2026-06-25 15:31:39','2026-06-25 15:31:39');
INSERT INTO `tbl_categories` (`category_id`, `category_name`, `description`, `category_type`, `created_at`, `updated_at`) VALUES (11,'Festivals','Festival documentation and history','Archive','2026-06-25 15:31:39','2026-06-25 15:31:39');
INSERT INTO `tbl_categories` (`category_id`, `category_name`, `description`, `category_type`, `created_at`, `updated_at`) VALUES (12,'Cultural Stories','Cultural folklore and stories','Archive','2026-06-25 15:31:39','2026-06-25 15:31:39');
INSERT INTO `tbl_specializations` (`spec_id`, `name`, `sort_order`, `is_active`) VALUES (1,'Painting',1,1);
INSERT INTO `tbl_specializations` (`spec_id`, `name`, `sort_order`, `is_active`) VALUES (2,'Sculpture',2,1);
INSERT INTO `tbl_specializations` (`spec_id`, `name`, `sort_order`, `is_active`) VALUES (3,'Paper Mâché',3,1);
INSERT INTO `tbl_specializations` (`spec_id`, `name`, `sort_order`, `is_active`) VALUES (4,'Mixed Media',4,1);
INSERT INTO `tbl_specializations` (`spec_id`, `name`, `sort_order`, `is_active`) VALUES (5,'Photography',5,1);
INSERT INTO `tbl_specializations` (`spec_id`, `name`, `sort_order`, `is_active`) VALUES (6,'Calligraphy',6,1);
INSERT INTO `tbl_specializations` (`spec_id`, `name`, `sort_order`, `is_active`) VALUES (7,'Wood Carving',7,1);
INSERT INTO `tbl_specializations` (`spec_id`, `name`, `sort_order`, `is_active`) VALUES (8,'Pottery',8,1);
INSERT INTO `tbl_specializations` (`spec_id`, `name`, `sort_order`, `is_active`) VALUES (9,'Textile Art',9,1);
INSERT INTO `tbl_specializations` (`spec_id`, `name`, `sort_order`, `is_active`) VALUES (10,'Digital Art',10,1);
INSERT INTO `tbl_specializations` (`spec_id`, `name`, `sort_order`, `is_active`) VALUES (11,'Others',99,1);
INSERT INTO `tbl_specializations` (`spec_id`, `name`, `sort_order`, `is_active`) VALUES (24,'Weaving',5,1);

-- Default Super Administrator — email: admin@culturalplatform.ph / password: Admin@2024
-- CHANGE THIS PASSWORD right after first login.
INSERT INTO tbl_users (full_name, email, password, role, status) VALUES
('System Administrator', 'admin@culturalplatform.ph', '$2y$10$YIjlrxAVXy2/9VvJg9i0O.uTqV4zXQHjD3Xy8Qx3w3w3w3w3w3w3w', 'Super Administrator', 'Active');

SET FOREIGN_KEY_CHECKS = 1;
