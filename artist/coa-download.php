<?php
/**
 * Artist COA Download — serves COA file only to the artist who owns the artwork.
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Auth.php';

$auth = new Auth();
if (!$auth->verifySession() || !$auth->isArtist()) {
    http_response_code(403);
    exit('Access denied.');
}

$artworkId = (int)($_GET['artwork_id'] ?? 0);
if (!$artworkId) { http_response_code(400); exit('Invalid request.'); }

$db = getDB();

// Verify ownership — artist can only download their own artwork's COA
$stmt = $db->prepare("
    SELECT aa.coa_file_path
    FROM tbl_artwork_authenticity aa
    JOIN tbl_artworks a   ON aa.artwork_id  = a.artwork_id
    JOIN tbl_artists  ar  ON a.artist_id    = ar.artist_id
    WHERE aa.artwork_id = ? AND ar.user_id = ? AND aa.coa_file_path IS NOT NULL
");
$stmt->execute([$artworkId, $_SESSION['user_id']]);
$row = $stmt->fetch();

if (!$row) {
    http_response_code(404);
    exit('COA file not found or access denied.');
}

$file     = basename($row['coa_file_path']);
$filePath = __DIR__ . '/../assets/uploads/coa/' . $file;
if (!file_exists($filePath)) {
    http_response_code(404);
    exit('File not found on server.');
}

$ext     = strtolower(pathinfo($file, PATHINFO_EXTENSION));
$mimeMap = ['pdf'=>'application/pdf','jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png'];
$mime    = $mimeMap[$ext] ?? 'application/octet-stream';

header('Content-Type: ' . $mime);
header('Content-Disposition: inline; filename="COA_' . $artworkId . '.' . $ext . '"');
header('Content-Length: ' . filesize($filePath));
header('X-Content-Type-Options: nosniff');
readfile($filePath);
exit;
