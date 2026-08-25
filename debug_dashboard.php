<?php
/**
 * Debug Dashboard Access
 * Shows exact error
 */

// Enable all error reporting
error_reporting(E_ALL);
ini_set('display_errors', '1');
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/debug.log');

session_start();

// Simulate login session for testing
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1;
    $_SESSION['full_name'] = 'System Administrator';
    $_SESSION['email'] = 'admin@culturalplatform.ph';
    $_SESSION['role'] = 'Super Administrator';
    $_SESSION['login_time'] = time();
    $_SESSION['last_activity'] = time();
}

try {
    // Include all required files
    require_once 'config/database.php';
    require_once 'config/constants.php';
    require_once 'models/Auth.php';
    require_once 'models/Dashboard.php';
    require_once 'models/AuditLog.php';
    require_once 'models/BaseModel.php';
    
    $dashboard = new Dashboard();
    $auditLog = new AuditLog();
    
    $stats = $dashboard->getDashboardStats();
    $recentActivities = $auditLog->getRecentActivities(10);
    
    echo '<div style="background: #d4edda; border: 1px solid #c3e6cb; padding: 20px; margin: 20px; border-radius: 5px;">';
    echo '<h2>✓ Dashboard Loaded Successfully</h2>';
    echo '<p><strong>Stats:</strong> ' . count($stats) . ' metrics loaded</p>';
    echo '<p><strong>Recent Activities:</strong> ' . count($recentActivities) . ' entries</p>';
    echo '<p><a href="admin/dashboard.php" style="background: #5C4033; color: white; padding: 10px 20px; text-decoration: none; border-radius: 3px;">Go to Dashboard</a></p>';
    echo '</div>';
    
} catch (Throwable $e) {
    echo '<div style="background: #f8d7da; border: 1px solid #f5c6cb; padding: 20px; margin: 20px; border-radius: 5px; font-family: monospace; font-size: 12px;">';
    echo '<h2>✗ Error</h2>';
    echo '<p><strong>Type:</strong> ' . get_class($e) . '</p>';
    echo '<p><strong>Message:</strong><br>' . htmlspecialchars($e->getMessage()) . '</p>';
    echo '<p><strong>File:</strong><br>' . htmlspecialchars($e->getFile()) . ':' . $e->getLine() . '</p>';
    echo '<p><strong>Trace:</strong></p>';
    echo '<pre>' . htmlspecialchars($e->getTraceAsString()) . '</pre>';
    echo '</div>';
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>Debug - Dashboard</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
        }
    </style>
</head>
<body>
</body>
</html>
