<?php
/**
 * Clear Session and Cookies
 * Use this page if you're stuck in a redirect loop
 */

// Start session
session_start();

// Clear all session variables
$_SESSION = [];

// Delete session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy session
session_destroy();

?>
<!DOCTYPE html>
<html>
<head>
    <title>Session Cleared - Cultural Preservation Platform</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            background: linear-gradient(135deg, #5C4033 0%, #6B4F3A 100%);
            margin: 0;
        }
        .container {
            background: white;
            padding: 40px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            max-width: 500px;
        }
        h1 {
            color: #5C4033;
            margin-top: 0;
        }
        .success-icon {
            font-size: 60px;
            margin-bottom: 20px;
        }
        p {
            color: #666;
            line-height: 1.6;
        }
        .btn {
            display: inline-block;
            background: #5C4033;
            color: white;
            padding: 12px 30px;
            text-decoration: none;
            border-radius: 5px;
            margin-top: 20px;
            transition: background 0.3s;
        }
        .btn:hover {
            background: #6B4F3A;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="success-icon">✓</div>
        <h1>Session Cleared!</h1>
        <p>Your session cookies have been cleared successfully.</p>
        <p>You may have been experiencing a redirect loop. This should now be resolved.</p>
        <p>Please login again with your credentials.</p>
        <a href="login.php" class="btn">Go to Login</a>
    </div>
</body>
</html>
