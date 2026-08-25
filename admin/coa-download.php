<?php
/**
 * COA File Download — Admin Portal
 * Serves Certificate of Authenticity files only to authenticated super-admins.
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Auth.php';

$auth = new Auth();

// Must be logged in as super admin
if (!$auth->verifySession() || !$auth->isSuperAdmin()) {
    http_response_code(403);
    exit('Access denied.');
}

$file      = basename($_GET['file'] ?? '');
$artworkId = (int)($_GET['artwork_id'] ?? 0);

if (!$file || !$artworkId) {
    http_response_code(400);
    exit('Invalid request.');
}

// Verify the file belongs to the requested artwork (prevent path enumeration)
$db   = getDB();
$stmt = $db->prepare("SELECT coa_file_path FROM tbl_artwork_authenticity WHERE artwork_id = ?");
$stmt->execute([$artworkId]);
$row  = $stmt->fetch();

if (!$row || basename($row['coa_file_path']) !== $file) {
    http_response_code(403);
    exit('File not found or access denied.');
}

$filePath = __DIR__ . '/../assets/uploads/coa/' . $file;
if (!file_exists($filePath)) {
    http_response_code(404);
    exit('File not found on server.');
}

$ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
$mimeMap = ['pdf'=>'application/pdf','jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png'];
$mime    = $mimeMap[$ext] ?? 'application/octet-stream';

header('Content-Type: ' . $mime);
header('Content-Disposition: inline; filename="COA_' . $artworkId . '.' . $ext . '"');
header('Content-Length: ' . filesize($filePath));
header('X-Content-Type-Options: nosniff');
readfile($filePath);
exit;
