<?php
session_start();

require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/config/database.php';

// Destroy session completely
$_SESSION = [];

if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

session_destroy();

// Redirect to login after a short delay
header('Location: login.php');
exit();
?>