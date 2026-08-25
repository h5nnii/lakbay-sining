<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', '1');

// Start buffering to catch any output
ob_start();

try {
    // Try to load config
    require_once __DIR__ . '/config/database.php';
    require_once __DIR__ . '/config/constants.php';
    
    // Check database connection
    $db = getDB();
    
    if ($db) {
        echo '<div style="background: #d4edda; border: 1px solid #c3e6cb; padding: 20px; margin: 20px; border-radius: 5px;">';
        echo '<h2>✓ System Check Passed</h2>';
        echo '<p><strong>Database:</strong> Connected successfully</p>';
        echo '<p><strong>Config:</strong> Loaded successfully</p>';
        echo '<p style="margin-top: 20px;"><a href="login.php" style="background: #5C4033; color: white; padding: 10px 20px; text-decoration: none; border-radius: 3px;">Try Login Again</a></p>';
        echo '</div>';
    } else {
        echo '<div style="background: #f8d7da; border: 1px solid #f5c6cb; padding: 20px; margin: 20px; border-radius: 5px;">';
        echo '<h2>✗ Database Connection Failed</h2>';
        echo '<p>Could not connect to the database.</p>';
        echo '</div>';
    }
    
} catch (Exception $e) {
    $error = ob_get_clean();
    
    echo '<div style="background: #f8d7da; border: 1px solid #f5c6cb; padding: 20px; margin: 20px; border-radius: 5px; font-family: monospace;">';
    echo '<h2>✗ Error Occurred</h2>';
    echo '<p><strong>Message:</strong> ' . htmlspecialchars($e->getMessage()) . '</p>';
    echo '<p><strong>File:</strong> ' . htmlspecialchars($e->getFile()) . '</p>';
    echo '<p><strong>Line:</strong> ' . $e->getLine() . '</p>';
    
    if (!empty($error)) {
        echo '<hr><p><strong>Output:</strong></p>';
        echo '<pre>' . htmlspecialchars($error) . '</pre>';
    }
    
    echo '</div>';
}

ob_end_flush();
?>
<!DOCTYPE html>
<html>
<head>
    <title>System Check</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 0 auto;
        }
    </style>
</head>
<body>
</body>
</html>
