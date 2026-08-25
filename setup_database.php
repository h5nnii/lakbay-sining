<?php
/**
 * Database Setup Script
 * Imports the SQL schema and creates all tables
 */

// Database configuration
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'cultural_platform';

// Read SQL file
$sql_file = __DIR__ . '/database/cultural_platform.sql';

if (!file_exists($sql_file)) {
    die('Error: SQL file not found at ' . $sql_file);
}

// Read the SQL content
$sql_content = file_get_contents($sql_file);

if ($sql_content === false) {
    die('Error: Could not read SQL file');
}

// Connect to MySQL without specifying database
try {
    $conn = new mysqli($db_host, $db_user, $db_pass);
    
    if ($conn->connect_error) {
        die('Connection failed: ' . $conn->connect_error);
    }
    
    // Execute the SQL
    if ($conn->multi_query($sql_content)) {
        // Clear results to prevent "Commands out of sync" error
        do {
            if ($result = $conn->store_result()) {
                $result->free();
            }
        } while ($conn->next_result());
        
        echo '<div style="font-family: Arial; padding: 20px; background: #d4edda; border: 1px solid #c3e6cb; border-radius: 5px; color: #155724;">';
        echo '<h2>✓ Database Setup Successful!</h2>';
        echo '<p>The database <strong>cultural_platform</strong> and all tables have been created successfully.</p>';
        echo '<p><strong>Admin Credentials:</strong></p>';
        echo '<ul>';
        echo '<li><strong>Email:</strong> admin@cultural.local</li>';
        echo '<li><strong>Password:</strong> Admin@123</li>';
        echo '</ul>';
        echo '<p><a href="login.php" style="background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 3px; display: inline-block;">Go to Login</a></p>';
        echo '</div>';
    } else {
        echo '<div style="font-family: Arial; padding: 20px; background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 5px; color: #721c24;">';
        echo '<h2>✗ Error creating database</h2>';
        echo '<p>Error: ' . $conn->error . '</p>';
        echo '</div>';
    }
    
    $conn->close();
    
} catch (Exception $e) {
    echo '<div style="font-family: Arial; padding: 20px; background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 5px; color: #721c24;">';
    echo '<h2>✗ Connection Error</h2>';
    echo '<p>Error: ' . $e->getMessage() . '</p>';
    echo '</div>';
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Database Setup</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
        }
    </style>
</head>
<body>
    <h1>Cultural Preservation Platform - Database Setup</h1>
</body>
</html>
