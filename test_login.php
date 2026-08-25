<?php
/**
 * Test Login - Diagnose Session Issues
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');

session_start();

echo '<h1>Session Test</h1>';

// Check if session is set
echo '<h2>Current Session:</h2>';
echo '<pre>';
print_r($_SESSION);
echo '</pre>';

// Test manual login
if ($_POST['test_login'] ?? false) {
    require_once 'config/constants.php';
    require_once 'config/database.php';
    require_once 'models/Auth.php';
    
    $auth = new Auth();
    $result = $auth->login('admin@culturalplatform.ph', 'Admin@2024');
    
    echo '<h2>Login Result:</h2>';
    echo '<pre>';
    print_r($result);
    echo '</pre>';
    
    echo '<h2>Session After Login:</h2>';
    echo '<pre>';
    print_r($_SESSION);
    echo '</pre>';
    
    if ($result['success']) {
        echo '<p style="color: green;">✓ Login successful</p>';
        echo '<p><a href="admin/dashboard.php">Go to Dashboard</a></p>';
    } else {
        echo '<p style="color: red;">✗ Login failed: ' . htmlspecialchars($result['message']) . '</p>';
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Test Login</title>
    <style>
        body { font-family: Arial; padding: 20px; }
        form { background: #f5f5f5; padding: 20px; border-radius: 5px; max-width: 400px; }
        button { background: #5C4033; color: white; padding: 10px 20px; border: none; border-radius: 3px; cursor: pointer; }
        pre { background: #f0f0f0; padding: 10px; border-radius: 3px; overflow-x: auto; }
    </style>
</head>
<body>
    <form method="POST">
        <button type="submit" name="test_login" value="1">Test Login</button>
    </form>
</body>
</html>
