<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Auth.php';

$auth   = new Auth();
$userId = (int)($_SESSION['user_id'] ?? 0);
$purge  = isset($_GET['purge']) && $_GET['purge'] === '1';

// ── If purge=1 (rejected artist signing out), delete everything ──────────────
if ($purge && $userId > 0) {
    try {
        $db = getDB();

        // Get artist_id first (needed to delete portfolios)
        $aStmt = $db->prepare("SELECT artist_id FROM tbl_artists WHERE user_id = ?");
        $aStmt->execute([$userId]);
        $artistRow = $aStmt->fetch();
        $artistId  = $artistRow ? (int)$artistRow['artist_id'] : 0;

        // Delete portfolio sample files from disk
        if ($artistId) {
            $pStmt = $db->prepare("SELECT image_path FROM tbl_artist_portfolios WHERE artist_id = ?");
            $pStmt->execute([$artistId]);
            foreach ($pStmt->fetchAll() as $p) {
                $fullPath = __DIR__ . '/../../' . ltrim($p['image_path'], '/');
                if (file_exists($fullPath)) @unlink($fullPath);
            }
            $db->prepare("DELETE FROM tbl_artist_portfolios WHERE artist_id = ?")->execute([$artistId]);
        }

        // Delete artist record, password resets, email verifications, remember tokens, user
        $db->prepare("DELETE FROM tbl_artists               WHERE user_id   = ?")->execute([$userId]);
        $db->prepare("DELETE FROM tbl_password_resets       WHERE user_id   = ?")->execute([$userId]);
        $db->prepare("DELETE FROM tbl_email_verifications   WHERE email     = (SELECT email FROM tbl_users WHERE user_id = ?)")->execute([$userId]);
        $auth->deleteRememberTokens($userId);
        $db->prepare("DELETE FROM tbl_users WHERE user_id = ?")->execute([$userId]);

    } catch (Exception $e) {
        // If deletion fails, still log them out safely
    }
}

// ── Normal logout ────────────────────────────────────────────────────────────
if (!$purge && $userId > 0) {
    $auth->deleteRememberTokens($userId);
}

// Clear remember-me cookie
if (isset($_COOKIE['artist_remember'])) {
    $auth->_clearCookie('artist_remember');
}

// Destroy session
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();

header('Location: ' . BASE_URL . 'artist-login.php?msg=logged_out');
exit;
