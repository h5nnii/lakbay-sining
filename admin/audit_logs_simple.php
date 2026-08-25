<?php
error_reporting(E_ALL);
ini_set('display_errors', '1');
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: ' . BASE_URL . 'login.php'); exit; }
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Auth.php';
$auth = new Auth();
if (!$auth->verifySession() || !$auth->isSuperAdmin()) { session_destroy(); header('Location: ' . BASE_URL . 'login.php'); exit; }
$db = getDB();
$stmt = $db->prepare("SELECT * FROM tbl_audit_logs ORDER BY timestamp DESC LIMIT 100");
$stmt->execute();
$logs = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Audit Logs</title>
<style>*{margin:0;padding:0;box-sizing:border-box}body{font-family:Arial;background:#f5f1e8}.navbar{background:#5C4033;color:white;padding:1rem 2rem;display:flex;justify-content:space-between;align-items:center}.container{max-width:1400px;margin:0 auto;padding:2rem}.header-section{background:white;padding:2rem;border-radius:8px;margin-bottom:2rem}.header-section h1{color:#5C4033}.table-section{background:white;padding:2rem;border-radius:8px}table{width:100%;border-collapse:collapse;font-size:0.9rem}thead{background:#5C4033;color:white}th,td{padding:0.8rem;text-align:left;border-bottom:1px solid #e0e0e0}tr:hover{background:#f9f9f9}.back-link{display:inline-block;margin-bottom:1rem;color:#5C4033;text-decoration:none;font-weight:bold}.back-link:hover{text-decoration:underline}a{color:#5C4033;text-decoration:none}a:hover{text-decoration:underline}</style>
</head>
<body>
<div class="navbar"><h1>🔐 Audit Logs</h1><div><span><?php echo htmlspecialchars($_SESSION['full_name']); ?></span> &nbsp;|&nbsp; <a href="<?php echo BASE_URL; ?>logout.php" style="color:white">Logout</a></div></div>
<div class="container"><a href="index.php" class="back-link">← Back</a>
<div class="header-section"><h1>🔐 Audit Logs</h1><p>Complete activity tracking and logging</p></div>
<div class="table-section"><h2 style="margin-bottom:1rem;color:#5C4033;">Activity Logs (<?php echo count($logs); ?>)</h2><?php if(empty($logs)):?><p>No logs found</p><?php else:?><table><thead><tr><th>ID</th><th>Admin ID</th><th>Action</th><th>Module</th><th>Description</th><th>IP Address</th><th>Timestamp</th></tr></thead><tbody><?php foreach($logs as $l):?><tr><td><?php echo $l['log_id'];?></td><td><?php echo $l['administrator_id'];?></td><td><?php echo $l['action'];?></td><td><?php echo $l['module'];?></td><td><?php echo substr($l['description']??'',0,30);?></td><td><?php echo $l['ip_address']??'N/A';?></td><td><?php echo date('M d H:i',strtotime($l['timestamp']));?></td></tr><?php endforeach;?></tbody></table><?php endif;?></div></div></body></html>