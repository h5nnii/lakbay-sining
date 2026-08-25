<?php
/**
 * Archive Management Module - Simple Version
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');

session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Auth.php';

$auth = new Auth();
if (!$auth->verifySession() || !$auth->isSuperAdmin()) {
    session_destroy();
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

$db = getDB();
$stmt = $db->prepare("SELECT * FROM tbl_archive LIMIT 50");
$stmt->execute();
$archives = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Archive Management</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial; background: #f5f1e8; }
        .navbar { background: #5C4033; color: white; padding: 1rem 2rem; display: flex; justify-content: space-between; align-items: center; }
        .container { max-width: 1200px; margin: 0 auto; padding: 2rem; }
        .header-section { background: white; padding: 2rem; border-radius: 8px; margin-bottom: 2rem; }
        .header-section h1 { color: #5C4033; }
        .table-section { background: white; padding: 2rem; border-radius: 8px; }
        table { width: 100%; border-collapse: collapse; }
        thead { background: #5C4033; color: white; }
        th, td { padding: 1rem; text-align: left; border-bottom: 1px solid #e0e0e0; }
        tr:hover { background: #f9f9f9; }
        .back-link { display: inline-block; margin-bottom: 1rem; color: #5C4033; text-decoration: none; font-weight: bold; }
        .back-link:hover { text-decoration: underline; }
        a { color: #5C4033; text-decoration: none; }
        a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="navbar">
        <h1>📚 Archive Management</h1>
        <div>
            <span><?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
            &nbsp; | &nbsp;
            <a href="<?php echo BASE_URL; ?>logout.php" style="color: white;">Logout</a>
        </div>
    </div>
    <div class="container">
        <a href="index.php" class="back-link">← Back to Dashboard</a>
        <div class="header-section">
            <h1>📚 Archive Management</h1>
            <p>Manage cultural archive entries</p>
        </div>
        <div class="table-section">
            <h2 style="margin-bottom: 1rem; color: #5C4033;">Archive Entries (<?php echo count($archives); ?>)</h2>
            <?php if (empty($archives)): ?>
                <p>No archive entries found</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Category ID</th>
                            <th>Media Type</th>
                            <th>Published</th>
                            <th>Created By</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($archives as $arc): ?>
                            <tr>
                                <td><?php echo $arc['archive_id']; ?></td>
                                <td><?php echo htmlspecialchars(substr($arc['title'], 0, 40)); ?></td>
                                <td><?php echo $arc['category_id']; ?></td>
                                <td><?php echo $arc['media_type']; ?></td>
                                <td><?php echo $arc['is_published'] ? '✓' : '✗'; ?></td>
                                <td><?php echo $arc['created_by']; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>