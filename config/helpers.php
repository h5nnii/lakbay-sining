<?php
/**
 * Helper Functions - Security & Utilities
 */

require_once __DIR__ . '/constants.php';

/**
 * Sanitize input to prevent XSS
 */
function sanitize_input($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

/**
 * Validate email format
 */
function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Hash password securely
 */
function hash_password($password) {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
}

/**
 * Verify password
 */
function verify_password($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Generate CSRF token
 */
function generate_csrf_token() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(CSRF_TOKEN_LENGTH));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function verify_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Redirect with message
 */
function redirect_with_message($url, $message, $type = 'info') {
    $_SESSION['message'] = $message;
    $_SESSION['message_type'] = $type;
    header('Location: ' . $url);
    exit();
}

/**
 * Get and clear session message
 */
function get_session_message() {
    if (isset($_SESSION['message'])) {
        $message = $_SESSION['message'];
        $type = $_SESSION['message_type'] ?? 'info';
        unset($_SESSION['message']);
        unset($_SESSION['message_type']);
        return ['message' => $message, 'type' => $type];
    }
    return null;
}

/**
 * Check if user is logged in
 */
function is_logged_in() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_role']);
}

/**
 * Check if user is Super Admin
 */
function is_super_admin() {
    return is_logged_in() && $_SESSION['user_role'] === ROLE_SUPER_ADMIN;
}

/**
 * Require Super Admin access
 */
function require_super_admin() {
    if (!is_super_admin()) {
        header('Location: ' . APP_URL . '/index.php');
        exit('Unauthorized access');
    }
}

/**
 * Format date
 */
function format_date($date, $format = 'M d, Y') {
    return date($format, strtotime($date));
}

/**
 * Format datetime
 */
function format_datetime($datetime, $format = 'M d, Y h:i A') {
    return date($format, strtotime($datetime));
}

/**
 * Truncate text
 */
function truncate_text($text, $length = 100) {
    return strlen($text) > $length ? substr($text, 0, $length) . '...' : $text;
}

/**
 * Log activity to audit logs
 */
function log_activity($user_id, $action, $module, $description = null) {
    require_once __DIR__ . '/database.php';
    
    $query = "INSERT INTO tbl_audit_logs (user_id, action, module, description, timestamp) 
              VALUES (?, ?, ?, ?, NOW())";
    
    global $db;
    $db->execute($query, [$user_id, $action, $module, $description]);
}

/**
 * Get user role badge color
 */
function get_role_badge_class($role) {
    switch ($role) {
        case ROLE_SUPER_ADMIN:
            return 'badge-danger';
        case ROLE_ARTIST:
            return 'badge-info';
        case ROLE_VISITOR:
            return 'badge-secondary';
        default:
            return 'badge-secondary';
    }
}

/**
 * Get status badge color
 */
function get_status_badge_class($status) {
    switch ($status) {
        case STATUS_ACTIVE:
            return 'badge-success';
        case STATUS_INACTIVE:
            return 'badge-danger';
        case STATUS_PENDING:
            return 'badge-warning';
        case STATUS_APPROVED:
            return 'badge-success';
        case STATUS_REJECTED:
            return 'badge-danger';
        default:
            return 'badge-secondary';
    }
}

/**
 * Get current user info
 */
function get_current_user() {
    if (!is_logged_in()) {
        return null;
    }
    return [
        'user_id' => $_SESSION['user_id'] ?? null,
        'fullname' => $_SESSION['fullname'] ?? null,
        'email' => $_SESSION['email'] ?? null,
        'role' => $_SESSION['user_role'] ?? null
    ];
}

?>