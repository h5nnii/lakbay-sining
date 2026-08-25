<?php
/**
 * AJAX Login Handler — Strict role-based authentication
 * Returns JSON. Called by the visitor portal login modals.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json');

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/models/Auth.php';

// Only POST allowed
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

$email    = trim($_POST['email']    ?? '');
$password = $_POST['password']      ?? '';
$role     = $_POST['role']          ?? ''; // 'artist' | 'admin'

// Basic validation
if (empty($email) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Email and password are required.']);
    exit;
}
if (!in_array($role, ['artist', 'admin'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid login type.']);
    exit;
}

$auth = new Auth();

// If already authenticated with the same role, just redirect — no re-login needed
if ($auth->verifySession()) {
    $currentRole = $_SESSION['role'] ?? '';
    if ($role === 'artist' && $currentRole === 'Artist') {
        echo json_encode(['success' => true, 'redirect' => artistRedirect()]);
        exit;
    }
    if ($role === 'admin' && $currentRole === 'Super Administrator') {
        echo json_encode(['success' => true, 'redirect' => BASE_URL . 'manage/dashboard.php']);
        exit;
    }
    // Different role — destroy existing session before new login
    $auth->logout();
    if (session_status() === PHP_SESSION_NONE) session_start();
}

// Attempt authentication
$result = $auth->login($email, $password);

if (!$result['success']) {
    echo json_encode(['success' => false, 'message' => 'Invalid email or password.']);
    exit;
}

$sessionRole = $_SESSION['role'] ?? '';

// Strict role gate — credentials matched but wrong portal
if ($role === 'artist') {
    if ($sessionRole !== 'Artist') {
        $auth->logout();
        echo json_encode(['success' => false, 'message' => 'This account does not have Artist access. Please use the Administrator login.']);
        exit;
    }
    echo json_encode(['success' => true, 'redirect' => artistRedirect()]);
    exit;
}

if ($role === 'admin') {
    if ($sessionRole !== 'Super Administrator') {
        $auth->logout();
        echo json_encode(['success' => false, 'message' => 'This account does not have Administrator access. Please use the Artist login.']);
        exit;
    }
    echo json_encode(['success' => true, 'redirect' => BASE_URL . 'manage/dashboard.php']);
    exit;
}

// Fallback (should not reach here)
echo json_encode(['success' => false, 'message' => 'Unexpected error. Please try again.']);

// ─── Helpers ────────────────────────────────────────────────────────────────
function artistRedirect(): string {
    try {
        $db   = getDB();
        $stmt = $db->prepare("SELECT verification_status FROM tbl_artists WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $rec  = $stmt->fetch();
        return BASE_URL . (($rec && $rec['verification_status'] === 'Verified')
            ? 'artist/dashboard.php'
            : 'artist/pending.php');
    } catch (Exception $e) {
        return BASE_URL . 'artist/pending.php';
    }
}
