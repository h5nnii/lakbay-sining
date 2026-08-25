<?php
/**
 * Application Constants and Configuration
 */

// Application Settings
define('APP_NAME', 'Cultural Preservation Platform');
define('APP_VERSION', '1.0.0');

$_detected_host   = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
$_detected_scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';

// Auto-detect the correct base path — works with ANY folder name,
// both on XAMPP locally AND on Hostinger live server.
$_doc_root  = isset($_SERVER['DOCUMENT_ROOT'])
    ? rtrim(str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'])), '/')
    : '';
$_proj_root = rtrim(str_replace('\\', '/', realpath(__DIR__ . '/..')), '/');
$_rel_path  = ($_doc_root !== '' && strpos($_proj_root, $_doc_root) === 0)
    ? substr($_proj_root, strlen($_doc_root))
    : '';
$_rel_path  = '/' . trim($_rel_path, '/') . '/';
if ($_rel_path === '//') $_rel_path = '/';   // project is directly in web root

$_detected_base_url = $_detected_scheme . '://' . $_detected_host . $_rel_path;

define('APP_URL',   rtrim($_detected_base_url, '/'));
define('BASE_URL',  $_detected_base_url);
define('ADMIN_URL', $_detected_base_url . 'manage/');  

// Database
if ($_detected_host === 'localhost' || strpos($_detected_host, '127.0.0.1') !== false) {
    // Local XAMPP
    define('DB_HOST', 'localhost');
    define('DB_USER', 'root');
    define('DB_PASS', '');
    define('DB_NAME', 'cultural_platform');
} else {
    // Hostinger
    define('DB_HOST', 'localhost');
    define('DB_USER', 'u324357569_lakbay_sining');
    define('DB_PASS', 'Lakb5ySin1ngDB_2026!');
    define('DB_NAME', 'u324357569_lakbay_sining');
}

define('DB_CHARSET', 'utf8mb4');

// Session
define('SESSION_TIMEOUT', 1800); // 30 minutes
define('SESSION_SECURE', false);
define('SESSION_HTTP_ONLY', true);

// Security
define('CSRF_TOKEN_LENGTH', 32);
define('HASH_ALGO', 'sha256');

// Pagination
define('RECORDS_PER_PAGE', 10);

// File Upload
define('MAX_FILE_SIZE', 5242880); // 5MB
define('UPLOAD_PATH', realpath(__DIR__ . '/../assets/uploads/'));
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx']);

// Password
define('PASSWORD_MIN_LENGTH', 8);

// Recovery — secret key for the emergency /recover.php page
// Change this to something only YOU know before deploying!
define('RECOVERY_KEY', 'LakbaySining@2026#RecoverAdmin');

// User Roles
define('ROLE_SUPER_ADMIN', 'Super Administrator');
define('ROLE_ARTIST', 'Artist');
define('ROLE_VISITOR', 'Visitor');

// Status Values
define('STATUS_ACTIVE', 'Active');
define('STATUS_INACTIVE', 'Inactive');
define('STATUS_PENDING', 'Pending');
define('STATUS_APPROVED', 'Approved');
define('STATUS_REJECTED', 'Rejected');

// Archive Categories
$archive_categories = [
    'Paintings',
    'Sculptures',
    'Photography',
    'Traditional Crafts',
    'Historical Narratives',
    'Local Traditions',
    'Festivals',
    'Cultural Stories'
];

// Artwork Categories
$artwork_categories = [
    'Paintings',
    'Sculpture',
    'Photography',
    'Digital Art',
    'Mixed Media',
    'Crafts'
];
?>