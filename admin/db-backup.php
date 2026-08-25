<?php
/**
 * Database Backup Endpoint — SAN JUAN Cultural Art Hub
 * POST action=generate  → generates SQL dump, saves to server, returns JSON
 * GET  ?download=file   → streams existing backup file for download
 */

if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Auth.php';

$auth = new Auth();
if (!$auth->verifySession() || ($_SESSION['role'] ?? '') !== 'Super Administrator') {
    if (isset($_GET['download'])) {
        http_response_code(403); exit('Access denied.');
    }
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

$backupDir = __DIR__ . '/../assets/uploads/backups/';
if (!is_dir($backupDir)) { mkdir($backupDir, 0755, true); }

/* ── Download existing backup ── */
if (isset($_GET['download'])) {
    $filename = basename($_GET['download']);
    if (!preg_match('/^backup_\d{8}_\d{6}\.sql$/', $filename)) {
        http_response_code(400); exit('Invalid filename.');
    }
    $filepath = $backupDir . $filename;
    if (!file_exists($filepath)) {
        http_response_code(404); exit('File not found.');
    }
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . filesize($filepath));
    header('Cache-Control: no-store, no-cache');
    readfile($filepath);
    exit;
}

/* ── Generate new backup ── */
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_POST['action'] ?? '') !== 'generate') {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

try {
    $db  = getDB();
    $sql = buildSQLDump($db, DB_NAME);

    $filename = 'backup_' . date('Ymd_His') . '.sql';
    $filepath = $backupDir . $filename;

    if (file_put_contents($filepath, $sql) === false) {
        throw new RuntimeException('Could not write backup file. Check directory permissions.');
    }

    $fileSize = filesize($filepath);

    // Record in history
    $db->prepare(
        "INSERT INTO tbl_backup_history (filename, file_size, created_by) VALUES (?, ?, ?)"
    )->execute([$filename, $fileSize, $_SESSION['user_id'] ?? null]);

    // Audit log
    try {
        require_once __DIR__ . '/../models/AuditLog.php';
        (new AuditLog())->logAction('Database Backup', 'System Settings', "Backup generated: {$filename}");
    } catch (Exception $e) {}

    echo json_encode([
        'success'  => true,
        'filename' => $filename,
        'size'     => $fileSize,
        'size_fmt' => formatBytes($fileSize),
        'message'  => 'Backup created successfully.',
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Backup failed: ' . $e->getMessage()]);
}

/* ── Helpers ── */

function formatBytes(int $bytes): string {
    if ($bytes < 1024)    return $bytes . ' B';
    if ($bytes < 1048576) return round($bytes / 1024, 1) . ' KB';
    return round($bytes / 1048576, 2) . ' MB';
}

function buildSQLDump(PDO $db, string $dbName): string {
    $out  = "-- ==================================================\n";
    $out .= "-- Lakbay Sining Cultural Art Hub\n";
    $out .= "-- Database: {$dbName}\n";
    $out .= "-- Generated: " . date('Y-m-d H:i:s') . "\n";
    $out .= "-- ==================================================\n\n";
    $out .= "SET NAMES utf8mb4;\n";
    $out .= "SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0;\n";
    $out .= "SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n\n";

    $tables = $db->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);

    foreach ($tables as $table) {
        $out .= "-- --------------------------------------------------\n";
        $out .= "-- Structure for table `{$table}`\n";
        $out .= "-- --------------------------------------------------\n";

        $create = $db->query("SHOW CREATE TABLE `{$table}`")->fetch(PDO::FETCH_NUM);
        $out .= "DROP TABLE IF EXISTS `{$table}`;\n";
        $out .= $create[1] . ";\n\n";

        $rows = $db->query("SELECT * FROM `{$table}`")->fetchAll(PDO::FETCH_ASSOC);
        if (!empty($rows)) {
            $cols = '`' . implode('`, `', array_keys($rows[0])) . '`';
            $out .= "-- Data for table `{$table}`\n";
            $out .= "INSERT INTO `{$table}` ({$cols}) VALUES\n";
            $parts = [];
            foreach ($rows as $row) {
                $vals = array_map(function($v) use ($db) {
                    return $v === null ? 'NULL' : $db->quote((string)$v);
                }, array_values($row));
                $parts[] = '(' . implode(', ', $vals) . ')';
            }
            $out .= implode(",\n", $parts) . ";\n\n";
        }
    }

    $out .= "SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS;\n";
    $out .= "SET SQL_MODE=@OLD_SQL_MODE;\n";

    return $out;
}
