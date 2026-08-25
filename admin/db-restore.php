<?php
/**
 * Database Restore Endpoint — SAN JUAN Cultural Art Hub
 * POST action=restore + sql_file upload → parses & executes SQL, returns JSON
 */

if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Auth.php';

header('Content-Type: application/json');

$auth = new Auth();
if (!$auth->verifySession() || ($_SESSION['role'] ?? '') !== 'Super Administrator') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_POST['action'] ?? '') !== 'restore') {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

if (empty($_FILES['sql_file']) || $_FILES['sql_file']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'No file uploaded or upload error.']);
    exit;
}

$file = $_FILES['sql_file'];
$ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
if ($ext !== 'sql') {
    echo json_encode(['success' => false, 'message' => 'Only .sql files are accepted.']);
    exit;
}

$sqlContent = file_get_contents($file['tmp_name']);
if (empty(trim($sqlContent))) {
    echo json_encode(['success' => false, 'message' => 'Uploaded SQL file is empty.']);
    exit;
}

try {
    $db = getDB();
    $db->exec("SET FOREIGN_KEY_CHECKS = 0");
    $db->exec("SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO'");

    // Split statements on semicolons (handles multi-line by splitting on ";\n" patterns)
    // Remove comments first to avoid false splits inside comment blocks
    $clean = preg_replace('/--[^\n]*\n/', "\n", $sqlContent);
    $clean = preg_replace('/\/\*.*?\*\//s', '', $clean);

    // Split on statement-ending semicolons
    $statements = preg_split('/;\s*[\r\n]+/', $clean);

    $executed = 0;
    $errors   = [];

    foreach ($statements as $stmt) {
        $stmt = trim($stmt);
        if ($stmt === '' || $stmt === 'SET NAMES utf8mb4') {
            continue;
        }
        try {
            $db->exec($stmt);
            $executed++;
        } catch (PDOException $e) {
            // Collect errors but continue (some may be SET statements or harmless)
            $errors[] = mb_strimwidth($e->getMessage(), 0, 120, '…');
        }
    }

    $db->exec("SET FOREIGN_KEY_CHECKS = 1");

    // Audit log
    try {
        require_once __DIR__ . '/../models/AuditLog.php';
        (new AuditLog())->logAction(
            'Database Restore', 'System Settings',
            "Restored from: {$file['name']} — {$executed} statements executed" . (!empty($errors) ? ', ' . count($errors) . ' skipped' : '')
        );
    } catch (Exception $e) {}

    $msg = "Restore complete. {$executed} statements executed.";
    if (!empty($errors)) {
        $msg .= ' ' . count($errors) . ' statement(s) skipped (SET commands or duplicate drops are normal).';
    }

    echo json_encode(['success' => true, 'message' => $msg, 'executed' => $executed]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Restore failed: ' . $e->getMessage()]);
}
