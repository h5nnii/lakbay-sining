<?php
/**
 * Super Administrator Logout — Lakbay Sining Cultural Art Hub
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Auth.php';

$auth = new Auth();

// Remove remember-me token from database
if (!empty($_SESSION['user_id'])) {
    try {
        require_once __DIR__ . '/../models/AuditLog.php';
        $auditLog = new AuditLog();
        $auditLog->logAction('Logout', 'Authentication', 'Super Administrator logged out');
    } catch (Exception $e) {}
    $auth->deleteRememberTokens((int)$_SESSION['user_id']);
}

// Clear remember-me cookie
if (isset($_COOKIE['admin_remember'])) {
    $auth->_clearCookie('admin_remember');
}

// Fully destroy session
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();

header('Location: ' . BASE_URL . 'login.php?msg=logged_out');
exit;
