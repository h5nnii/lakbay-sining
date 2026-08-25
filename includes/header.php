<?php
/**
 * Header Template - Authentication Check
 */

session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/helpers.php';

// Check session timeout
if (is_logged_in()) {
    if (isset($_SESSION['last_activity'])) {
        $inactive_time = time() - $_SESSION['last_activity'];
        if ($inactive_time > SESSION_TIMEOUT) {
            session_destroy();
            header('Location: ' . APP_URL . '/login.php?timeout=1');
            exit();
        }
    }
    $_SESSION['last_activity'] = time();
}

?>