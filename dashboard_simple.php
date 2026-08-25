<?php
/**
 * Simple Dashboard Test - No Redirect Loop
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');

session_start();

// Check session
if (!isset($_SESSION['user_id'])) {
    echo '<div style="background: #f8d7da; border: 1px solid #f5c6cb; padding: 20px; margin: 20px; border-radius: 5px;">';
    echo '<h2>✗ Not Logged In</h2>';
    echo '<p>Session user_id not found.</p>';
    echo '<p><a href="login.php">Go to Login</a></p>';
    echo '</div>';
    exit;
}

require_once 'config/constants.php';
require_once 'config/database.php';
require_once 'models/Auth.php';

$auth = new Auth();

// Verify session with detailed error reporting
if (!$auth->verifySession()) {
    echo '<div style="background: #f8d7da; border: 1px solid #f5c6cb; padding: 20px; margin: 20px; border-radius: 5px;">';
    echo '<h2>✗ Session Invalid</h2>';
    echo '<p>Session verification failed.</p>';
    echo '<p><strong>User ID:</strong> ' . ($_SESSION['user_id'] ?? 'NOT SET') . '</p>';
    echo '<p><strong>Role:</strong> ' . ($_SESSION['role'] ?? 'NOT SET') . '</p>';
    echo '<p><a href="login.php">Go to Login</a></p>';
    echo '</div>';
    exit;
}

// Check if super admin
if (!$auth->isSuperAdmin()) {
    echo '<div style="background: #f8d7da; border: 1px solid #f5c6cb; padding: 20px; margin: 20px; border-radius: 5px;">';
    echo '<h2>✗ Access Denied</h2>';
    echo '<p>Super Administrator access required.</p>';
    echo '<p><strong>Your Role:</strong> ' . htmlspecialchars($_SESSION['role']) . '</p>';
    echo '<p><a href="logout.php">Logout</a></p>';
    echo '</div>';
    exit;
}

// Load models
require_once 'models/Dashboard.php';
require_once 'models/AuditLog.php';

$dashboard = new Dashboard();
$auditLog = new AuditLog();

$stats = $dashboard->getDashboardStats();

?>
<!DOCTYPE html>
<html>
<head>
    <title>Dashboard - Cultural Preservation Platform</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
            padding: 20px;
            margin: 0;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        .header {
            background: #5C4033;
            color: white;
            padding: 20px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .stat-card {
            background: white;
            border-left: 4px solid #C8A165;
            padding: 15px;
            margin-bottom: 10px;
            border-radius: 3px;
        }
        .stat-value {
            font-size: 24px;
            font-weight: bold;
            color: #5C4033;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        .logout-btn {
            background: #E74C3C;
            color: white;
            padding: 8px 15px;
            text-decoration: none;
            border-radius: 3px;
            float: right;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🎨 Dashboard</h1>
            <p>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</p>
            <a href="logout.php" class="logout-btn">Logout</a>
            <div style="clear: both;"></div>
        </div>

        <h2>Platform Statistics</h2>
        <div class="stats-grid">
            <div class="stat-card">
                <div>Total Artists</div>
                <div class="stat-value"><?php echo number_format($stats['total_artists'] ?? 0); ?></div>
            </div>
            <div class="stat-card">
                <div>Total Artworks</div>
                <div class="stat-value"><?php echo number_format($stats['total_artworks'] ?? 0); ?></div>
            </div>
            <div class="stat-card">
                <div>Pending Approvals</div>
                <div class="stat-value"><?php echo number_format($stats['pending_artworks'] ?? 0); ?></div>
            </div>
            <div class="stat-card">
                <div>Approved Artworks</div>
                <div class="stat-value"><?php echo number_format($stats['approved_artworks'] ?? 0); ?></div>
            </div>
            <div class="stat-card">
                <div>Archive Entries</div>
                <div class="stat-value"><?php echo number_format($stats['total_archive'] ?? 0); ?></div>
            </div>
            <div class="stat-card">
                <div>Upcoming Events</div>
                <div class="stat-value"><?php echo number_format($stats['upcoming_events'] ?? 0); ?></div>
            </div>
        </div>

        <h2>Module Links</h2>
        <ul style="background: white; padding: 20px; border-radius: 5px;">
            <li><a href="admin/dashboard.php">Full Dashboard</a></li>
            <li><a href="admin/users.php">Users</a></li>
            <li><a href="admin/artists.php">Artists</a></li>
            <li><a href="admin/artworks.php">Artworks</a></li>
            <li><a href="admin/archive.php">Archive</a></li>
            <li><a href="admin/events.php">Events</a></li>
        </ul>
    </div>
</body>
</html>
