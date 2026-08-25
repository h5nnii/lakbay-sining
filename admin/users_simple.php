<?php
/**
 * User Management Module - Simple Version
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');

session_start();

// Authentication check
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'] . "/lakbayy_siningg/login.php");
    exit;
}

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Auth.php';

$auth = new Auth();

if (!$auth->verifySession()) {
    session_destroy();
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

if (!$auth->isSuperAdmin()) {
    session_destroy();
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

// Get database connection
$db = getDB();

// Get users from database
$stmt = $db->prepare("
    SELECT user_id, full_name, email, role, status, last_login, created_at 
    FROM tbl_users 
    ORDER BY created_at DESC
");
$stmt->execute();
$users = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - Cultural Preservation Platform</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f1e8;
            color: #333;
        }

        .navbar {
            background: #5C4033;
            color: #F5F1E8;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .navbar h1 {
            font-size: 1.5rem;
        }

        .navbar a {
            color: #F5F1E8;
            text-decoration: none;
            background: #E74C3C;
            padding: 0.5rem 1rem;
            border-radius: 3px;
            transition: background 0.3s;
        }

        .navbar a:hover {
            background: #C0392B;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }

        .header-section {
            background: white;
            padding: 2rem;
            border-radius: 8px;
            margin-bottom: 2rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .header-section h1 {
            color: #5C4033;
            margin-bottom: 0.5rem;
        }

        .header-section p {
            color: #666;
        }

        .table-section {
            background: white;
            padding: 2rem;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            background: #5C4033;
            color: #F5F1E8;
        }

        th {
            padding: 1rem;
            text-align: left;
            font-weight: 600;
        }

        td {
            padding: 1rem;
            border-bottom: 1px solid #e0e0e0;
        }

        tr:hover {
            background: #f9f9f9;
        }

        .badge {
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .badge-success {
            background: #d4edda;
            color: #155724;
        }

        .badge-warning {
            background: #fff3cd;
            color: #856404;
        }

        .badge-danger {
            background: #f8d7da;
            color: #721c24;
        }

        .badge-info {
            background: #d1ecf1;
            color: #0c5460;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 1.5rem;
            color: #5C4033;
            text-decoration: none;
            font-weight: 600;
        }

        .back-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <div class="navbar">
        <h1>👥 User Management</h1>
        <div>
            <span><?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
            &nbsp; | &nbsp;
            <a href="<?php echo BASE_URL; ?>logout.php">Logout</a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container">
        <a href="index.php" class="back-link">← Back to Dashboard</a>

        <div class="header-section">
            <h1>👥 User Management</h1>
            <p>Manage platform users and access control</p>
        </div>

        <div class="table-section">
            <h2 style="margin-bottom: 1.5rem; color: #5C4033;">Registered Members (<?php echo count($users); ?>)</h2>
            
            <?php if (empty($users)): ?>
                <p style="text-align: center; color: #999; padding: 2rem;">No users found</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Last Login</th>
                            <th>Created</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?php echo $user['user_id']; ?></td>
                                <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td>
                                    <span class="badge badge-info">
                                        <?php echo htmlspecialchars($user['role']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge <?php echo $user['status'] === 'Active' ? 'badge-success' : 'badge-danger'; ?>">
                                        <?php echo htmlspecialchars($user['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php echo $user['last_login'] ? date('M d, Y H:i', strtotime($user['last_login'])) : 'Never'; ?>
                                </td>
                                <td>
                                    <?php echo date('M d, Y', strtotime($user['created_at'])); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
