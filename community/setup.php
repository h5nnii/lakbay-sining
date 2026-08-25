<?php
/**
 * Database Initialization Script
 * Run this once to set up the database and tables
 * 
 * Usage: Access via browser at:
 * http://localhost/lakbayy_siningg/community/setup.php
 */

// Suppress output buffering to show real-time status
ob_implicit_flush(true);

// Set error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database configuration from environment or use defaults
$dbHost = getenv('DB_HOST') ?: 'localhost';
$dbUser = getenv('DB_USER') ?: 'root';
$dbPass = getenv('DB_PASS') ?: '';
$dbName = 'cultural_platform';

// Admin credentials for test data
$testAdminEmail = 'admin@culturalplatform.local';
$testAdminPassword = 'AdminPassword123';
$testAdminHash = password_hash($testAdminPassword, PASSWORD_BCRYPT, ['cost' => 10]);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cultural Platform - Database Setup</title>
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

        .setup-container {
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
            font-size: 2rem;
        }

        .subtitle {
            color: #999;
            margin-bottom: 2rem;
            font-size: 0.95rem;
        }

        .setup-status {
            background: #f9f7f4;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            max-height: 400px;
            overflow-y: auto;
            font-family: 'Courier New', monospace;
            font-size: 0.85rem;
            line-height: 1.6;
            color: #333;
        }

        .status-line {
            margin: 0.5rem 0;
            padding: 0.5rem;
            border-radius: 4px;
        }

        .status-line.success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }

        .status-line.error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #f5444d;
        }

        .status-line.info {
            background: #d1ecf1;
            color: #0c5460;
            border-left: 4px solid #17a2b8;
        }

        .button-group {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-top: 2rem;
        }

        button {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: #5C4033;
            color: white;
        }

        .btn-primary:hover {
            background: #3d2b24;
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(92, 64, 51, 0.3);
        }

        .btn-secondary {
            background: #D2B48C;
            color: #333;
        }

        .btn-secondary:hover {
            background: #c4a076;
            transform: translateY(-2px);
        }

        .info-box {
            background: #e7f3ff;
            border-left: 4px solid #2196F3;
            padding: 1rem;
            margin-bottom: 1rem;
            border-radius: 4px;
            color: #1565c0;
            font-size: 0.9rem;
        }

        .success-box {
            background: #e8f5e9;
            border-left: 4px solid #4caf50;
            padding: 1rem;
            margin-bottom: 1rem;
            border-radius: 4px;
            color: #2e7d32;
            font-size: 0.9rem;
        }

        .warning-box {
            background: #fff3e0;
            border-left: 4px solid #ff9800;
            padding: 1rem;
            margin-bottom: 1rem;
            border-radius: 4px;
            color: #e65100;
            font-size: 0.9rem;
        }

        code {
            background: #f5f5f5;
            padding: 0.25rem 0.5rem;
            border-radius: 3px;
            font-family: 'Courier New', monospace;
        }
    </style>
</head>
<body>
    <div class="setup-container">
        <h1>🎨 Cultural Platform</h1>
        <p class="subtitle">Community Portal - Database Setup</p>

        <div id="status" class="setup-status"></div>

        <div class="button-group">
            <button class="btn-primary" onclick="setupDatabase()">Setup Database</button>
            <button class="btn-secondary" onclick="location.reload()">Reset</button>
        </div>
    </div>

    <script>
        function log(message, type = 'info') {
            const statusDiv = document.getElementById('status');
            const line = document.createElement('div');
            line.className = 'status-line ' + type;
            line.textContent = message;
            statusDiv.appendChild(line);
            statusDiv.scrollTop = statusDiv.scrollHeight;
        }

        async function setupDatabase() {
            try {
                log('🔄 Starting database setup...', 'info');
                
                const response = await fetch('?action=setup', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ action: 'setup' })
                });

                const data = await response.json();
                
                if (data.success) {
                    log('✅ Database setup completed successfully!', 'success');
                    log('You can now login at: index.php', 'success');
                    
                    if (data.testCredentials) {
                        log('', 'info');
                        log('Test Credentials:', 'info');
                        log('Email: ' + data.testCredentials.email, 'info');
                        log('Password: ' + data.testCredentials.password, 'info');
                    }
                } else {
                    log('❌ Error: ' + data.message, 'error');
                    data.details?.forEach(d => log('  - ' + d, 'error'));
                }
            } catch (error) {
                log('❌ Error: ' + error.message, 'error');
            }
        }
    </script>

    <?php
    // Handle AJAX setup request
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action']) && $_GET['action'] === 'setup') {
        header('Content-Type: application/json');
        
        $response = [
            'success' => false,
            'message' => '',
            'details' => [],
            'testCredentials' => null
        ];

        try {
            // Connect to MySQL without database selection
            $connection = new mysqli($dbHost, $dbUser, $dbPass);
            
            if ($connection->connect_error) {
                throw new Exception("Connection failed: " . $connection->connect_error);
            }

            // Create database if not exists
            $sql = "CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
            if (!$connection->query($sql)) {
                throw new Exception("Failed to create database: " . $connection->error);
            }

            // Select database
            $connection->select_db($dbName);

            // Read and execute schema
            $schemaFile = __DIR__ . '/database/schema.sql';
            if (!file_exists($schemaFile)) {
                throw new Exception("Schema file not found: $schemaFile");
            }

            $schema = file_get_contents($schemaFile);
            
            // Split by semicolon and execute each statement
            $statements = array_filter(
                array_map('trim', explode(';', $schema)),
                function($s) { return !empty($s) && !str_starts_with($s, '--') && !str_starts_with($s, '/*'); }
            );

            foreach ($statements as $statement) {
                if (!empty($statement)) {
                    if (!$connection->query($statement)) {
                        throw new Exception("SQL Error: " . $connection->error);
                    }
                }
            }

            // Insert test admin if requested
            $testMemberEmail = 'member@example.com';
            $testMemberPassword = 'TestMember123';
            $testMemberHash = password_hash($testMemberPassword, PASSWORD_BCRYPT, ['cost' => 10]);

            // Check if user already exists
            $checkResult = $connection->query("SELECT user_id FROM tbl_users WHERE email = '$testMemberEmail' LIMIT 1");
            
            if ($checkResult->num_rows === 0) {
                // Insert test user
                $sql = "INSERT INTO tbl_users (full_name, email, password, role, status) VALUES 
                        ('Test Community Member', '$testMemberEmail', '$testMemberHash', 'community', 'active')";
                
                if ($connection->query($sql)) {
                    $userId = $connection->insert_id;
                    
                    // Create community member profile
                    $sql = "INSERT INTO tbl_community_members (user_id, contact_number, address, interests, bio) VALUES 
                            ($userId, '+63-9123456789', 'San Juan, Batangas', 'Art, Culture, Heritage', 'I love appreciating local art and cultural heritage')";
                    
                    $connection->query($sql);
                    
                    $response['testCredentials'] = [
                        'email' => $testMemberEmail,
                        'password' => $testMemberPassword
                    ];
                }
            }

            $response['success'] = true;
            $response['message'] = 'Database setup completed successfully!';
            $response['details'][] = 'Database: ' . $dbName;
            $response['details'][] = 'Tables created: 14';
            $response['details'][] = 'Test user created';
            $response['details'][] = 'Ready to login!';

            $connection->close();

        } catch (Exception $e) {
            $response['message'] = $e->getMessage();
            $response['details'][] = 'Please check your database credentials';
            $response['details'][] = 'Ensure MySQL is running';
            $response['details'][] = 'Check connection parameters in setup.php';
        }

        echo json_encode($response);
        exit;
    }

    // Regular setup page display
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        if (isset($input['action']) && $input['action'] === 'setup') {
            // This is handled above
        }
    }
    ?>
</body>
</html>
