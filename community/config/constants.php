<?php
/**
 * Application Constants - Community Portal
 * Cultural Preservation Platform - San Juan, Batangas
 */

// Application Settings
define('APP_NAME', 'Cultural Preservation Platform');
define('APP_SUBTITLE', 'Community Portal');
define('BASE_URL', 'http://localhost/lakbayy_siningg/community/');
define('ROOT_PATH', __DIR__ . '/../');

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'cultural_platform');
define('DB_CHARSET', 'utf8mb4');

// Session Configuration
define('SESSION_TIMEOUT', 1800); // 30 minutes
define('SESSION_NAME', 'community_portal');

// File Upload Settings
define('UPLOAD_DIR', ROOT_PATH . 'uploads/');
define('UPLOAD_URL', BASE_URL . 'uploads/');
define('MAX_FILE_SIZE', 5242880); // 5MB
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'webp']);

// Pagination
define('ITEMS_PER_PAGE', 12);

// Roles
define('ROLE_COMMUNITY', 'Community Member');
define('ROLE_ARTIST', 'Artist');
define('ROLE_ADMIN', 'Super Administrator');

// Status Constants
define('STATUS_ACTIVE', 'Active');
define('STATUS_INACTIVE', 'Inactive');
define('STATUS_SUSPENDED', 'Suspended');

// Artwork Status
define('ARTWORK_PENDING', 'Pending');
define('ARTWORK_APPROVED', 'Approved');
define('ARTWORK_REJECTED', 'Rejected');
define('ARTWORK_FEATURED', 'Featured');

// Event Status
define('EVENT_UPCOMING', 'Upcoming');
define('EVENT_ONGOING', 'Ongoing');
define('EVENT_COMPLETED', 'Completed');
define('EVENT_CANCELLED', 'Cancelled');

// Notification Types
define('NOTIF_INFO', 'info');
define('NOTIF_SUCCESS', 'success');
define('NOTIF_WARNING', 'warning');
define('NOTIF_ERROR', 'error');

// Artwork Categories
$CULTURAL_CATEGORIES = [
    'Painting',
    'Sculpture',
    'Photography',
    'Traditional Craft',
    'Folk Art',
    'Cultural Heritage Art',
    'Mixed Media'
];

// Archive Categories
$ARCHIVE_CATEGORIES = [
    'Historical Narratives',
    'Local Traditions',
    'Festivals',
    'Cultural Stories',
    'Heritage Documentation',
    'Traditional Practices'
];

// Feedback Categories
$FEEDBACK_CATEGORIES = [
    'General Feedback',
    'Suggestion',
    'Bug Report',
    'Feature Request',
    'Concern'
];

// Color Palette
define('COLOR_PRIMARY_DARK', '#5C4033');    // Dark Wood Brown
define('COLOR_PRIMARY', '#6B4F3A');         // Walnut Brown
define('COLOR_SECONDARY', '#D2B48C');       // Warm Beige
define('COLOR_ACCENT', '#C8A165');          // Gold
define('COLOR_LIGHT', '#F5F1E8');           // Cream
define('COLOR_TEXT_DARK', '#6B5B4D');       // Text Color
define('COLOR_BORDER', '#E8DCC8');          // Border Color

// Success/Error Status
define('HTTP_OK', 200);
define('HTTP_CREATED', 201);
define('HTTP_BAD_REQUEST', 400);
define('HTTP_UNAUTHORIZED', 401);
define('HTTP_FORBIDDEN', 403);
define('HTTP_NOT_FOUND', 404);
define('HTTP_SERVER_ERROR', 500);
