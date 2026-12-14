<?php
/**
 * Vercel front controller (vercel-php runtime).
 *
 * Vercel only runs PHP inside api/, so every *.php request (and every
 * directory URL) is rewritten here by vercel.json. This file maps the
 * original path back to the real script and runs it as Apache would.
 * Not used on XAMPP or Hostinger.
 */

$root = realpath(__DIR__ . '/..');

$route = isset($_GET['__route']) ? $_GET['__route'] : '';
unset($_GET['__route']);
if (isset($_SERVER['QUERY_STRING'])) {
    $_SERVER['QUERY_STRING'] = http_build_query($_GET);
}

$route = '/' . ltrim(str_replace('\\', '/', rawurldecode($route)), '/');

// Hostinger serves the admin portal as manage/; locally it is admin/.
if (preg_match('#^/manage(/|$)#', $route)) {
    $route = '/admin' . substr($route, strlen('/manage'));
}

if (substr($route, -1) === '/') {
    $route .= 'index.php';
} elseif (substr($route, -4) !== '.php') {
    $route .= is_dir($root . $route) ? '/index.php' : '.php';
}

// Never execute internal or setup/debug scripts over the web.
$blocked = '#^/(api|config|models|includes|controllers|database|vendor|storage|views)/'
         . '|^/(setup_admin|setup_database|setup-mail|reset-admin-password|debug_dashboard'
         . '|test_login|system_check|email-test|migrate|clear_session|dashboard_simple)\.php$#';

$file = realpath($root . $route);

if ($file === false || strpos($file, $root . DIRECTORY_SEPARATOR) !== 0
    || substr($file, -4) !== '.php' || preg_match($blocked, $route)) {
    http_response_code(404);
    echo '404 Not Found';
    return;
}

// Make the script see the same server variables it would under Apache.
$_SERVER['DOCUMENT_ROOT']   = $root;
$_SERVER['SCRIPT_FILENAME'] = $file;
$_SERVER['SCRIPT_NAME']     = $route;
$_SERVER['PHP_SELF']        = $route;
$_SERVER['HTTPS']           = 'on';

chdir(dirname($file));
require $file;
