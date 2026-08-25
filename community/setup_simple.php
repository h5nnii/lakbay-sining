<?php
/**
 * Simple Database Setup Script
 * Direct execution without AJAX
 */

// Database configuration
$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = '';
$dbName = 'cultural_platform';

$setupCompleted = false;
$error = '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    // Connect to MySQL
    $connection = new mysqli($dbHost, $dbUser, $dbPass);
    
    if ($connection->connect_error) {
        $error = "Connection failed: " . $connection->connect_error;
    } else {
        try {
            // Create database
            $connection->query("DROP DATABASE IF EXISTS `$dbName`");
            $sql = "CREATE DATABASE `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
            
            if (!$connection->query($sql)) {
                throw new Exception("Failed to create database: " . $connection->error);
            }
            
            // Select database
            $connection->select_db($dbName);
            
            // Read schema file
            $schemaFile = __DIR__ . '/database/schema.sql';
            if (!file_exists($schemaFile)) {
                throw new Exception("Schema file not found");
            }
            
            $schema = file_get_contents($schemaFile);
            
            // Execute SQL schema with proper delimiter handling
            $connection->multi_query($schema);
            
            // Process all results to avoid "Commands out of sync" error
            while ($connection->more_results()) {
                $connection->next_result();
                if ($result = $connection->store_result()) {
                    $result->free();
                }
            }
            
            // Check for any query errors
            if ($connection->error) {
                throw new Exception("Schema execution error: " . $connection->error);
            }
            
            // Create test user
            $testEmail = 'member@example.com';
            $testPassword = 'TestMember123';
            $testHash = password_hash($testPassword, PASSWORD_BCRYPT, ['cost' => 10]);
            
            $sql = "INSERT INTO tbl_users (full_name, email, password, role, status) VALUES 
                    ('Test Community Member', '$testEmail', '$testHash', 'Community Member', 'Active')";
            
            if ($connection->query($sql)) {
                $userId = $connection->insert_id;
                
                // Create member profile
                $sql = "INSERT INTO tbl_community_members (user_id, contact_number, address, interests, bio) VALUES 
                        ($userId, '+63-9123456789', 'San Juan, Batangas', 'Art, Culture, Heritage', 'I love appreciating local art and cultural heritage')";
                
                $connection->query($sql);
            }
            
            $setupCompleted = true;
            $message = "✅ Database setup completed successfully!";
            
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
    
    $connection->close();
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Setup - Community Portal</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #5C4033 0%, #6B4F3A 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }
        .container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            max-width: 600px;
            width: 100%;
            padding: 2rem;
        }
        h1 {
            color: #5C4033;
            margin-bottom: 0.5rem;
        }
        .subtitle {
            color: #999;
            margin-bottom: 2rem;
        }
        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 2rem;
            border-left: 4px solid;
        }
        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left-color: #28a745;
        }
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border-left-color: #f5444d;
        }
        .alert-info {
            background: #d1ecf1;
            color: #0c5460;
            border-left-color: #17a2b8;
        }
        .credentials {
            background: #f9f7f4;
            padding: 1rem;
            border-radius: 8px;
            margin-top: 1rem;
            font-family: monospace;
        }
        .credentials div {
            margin: 0.5rem 0;
        }
        button {
            background: #5C4033;
            color: white;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            font-size: 1rem;
            margin-top: 1rem;
        }
        button:hover {
            background: #3d2b24;
        }
        a {
            display: inline-block;
            background: #D2B48C;
            color: #333;
            padding: 0.75rem 1.5rem;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            margin-top: 1rem;
        }
        a:hover {
            background: #c4a076;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🎨 Community Member Portal</h1>
        <p class="subtitle">Database Setup</p>

        <?php if ($setupCompleted): ?>
            <div class="alert alert-success">
                <strong><?php echo $message; ?></strong>
                <p style="margin-top: 0.5rem;">The database has been initialized with all tables and test data.</p>
            </div>

            <div class="alert alert-info">
                <strong>Test Account Credentials:</strong>
                <div class="credentials">
                    <div><strong>Email:</strong> member@example.com</div>
                    <div><strong>Password:</strong> TestMember123</div>
                </div>
            </div>

            <p style="margin-top: 1.5rem; color: #666;">You can now login to the portal:</p>
            <a href="<?php echo htmlspecialchars('index.php'); ?>" style="display: block; text-align: center;">Go to Login Page →</a>

        <?php elseif ($error): ?>
            <div class="alert alert-error">
                <strong>Setup Error:</strong>
                <p style="margin-top: 0.5rem;"><?php echo htmlspecialchars($error); ?></p>
            </div>
            
            <p style="margin-top: 1rem; color: #666;">Troubleshooting tips:</p>
            <ul style="margin-left: 1rem; color: #666; line-height: 1.6;">
                <li>Ensure MySQL is running</li>
                <li>Verify database credentials in this script</li>
                <li>Check that the schema.sql file exists in the database folder</li>
                <li>Check file permissions on the database directory</li>
            </ul>

            <form method="POST" style="margin-top: 1.5rem;">
                <input type="hidden" name="action" value="setup">
                <button type="submit">Try Again</button>
            </form>

        <?php else: ?>
            <div class="alert alert-info">
                <strong>Ready to setup the database</strong>
                <p style="margin-top: 0.5rem;">Click the button below to initialize the database with all required tables and test data.</p>
            </div>

            <form method="POST">
                <input type="hidden" name="action" value="setup">
                <button type="submit">Setup Database</button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
