<?php
/**
 * Report PDF hand-off — Lakbay Sining Cultural Art Hub
 *
 * In-app browsers (Messenger, Facebook, Instagram) cannot save a PDF that a
 * page builds in JavaScript, and "Open in browser" loses the admin session.
 * So report-print.php builds the PDF, uploads it here, and gets back a
 * private, short-lived link that downloads like any normal file — no login
 * needed for that link, so it also works when opened in Chrome.
 *
 *   POST (Super Admin session) : field "pdf" (+ optional "kind": report|qr) → JSON { url }
 *   GET  ?t=<token>            : streams the PDF as a download
 *
 * Files live in storage/report_tmp (web access denied by storage/.htaccess)
 * and are removed after one hour.
 */

require_once __DIR__ . '/../config/constants.php';

const REPORT_TMP_TTL = 3600;              // link lifetime: 1 hour
const REPORT_MAX_BYTES = 25 * 1024 * 1024; // 25 MB

$dir = __DIR__ . '/../storage/report_tmp';

function reportTmpCleanup($dir) {
    foreach (glob($dir . '/*.pdf') ?: [] as $f) {
        if (filemtime($f) < time() - REPORT_TMP_TTL) @unlink($f);
    }
}

/* ── GET: download by token ─────────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $t = $_GET['t'] ?? '';
    if (!preg_match('/^[a-f0-9]{32}$/', $t)) { http_response_code(404); exit('Link not found.'); }

    // "<token>.pdf" = report, "<token>-qr.pdf" = QR labels
    $isQr = is_file($dir . '/' . $t . '-qr.pdf');
    $file = $dir . '/' . $t . ($isQr ? '-qr' : '') . '.pdf';
    if (!is_file($file) || filemtime($file) < time() - REPORT_TMP_TTL) {
        http_response_code(410);
        header('Content-Type: text/html; charset=UTF-8');
        exit('<!DOCTYPE html><meta name="viewport" content="width=device-width, initial-scale=1">'
           . '<div style="font-family:sans-serif;padding:2rem;color:#5C4033;text-align:center">'
           . '<h2>This download link has expired</h2>'
           . '<p>Report links last one hour. Please generate the report again from Reports &amp; Analytics.</p></div>');
    }

    $name = 'Lakbay-Sining-' . ($isQr ? 'QR-Labels' : 'Report') . '-' . date('Y-m-d', filemtime($file)) . '.pdf';
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $name . '"');
    header('Content-Length: ' . filesize($file));
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    readfile($file);
    exit;
}

/* ── POST: store an uploaded PDF (Super Admin only) ─────────────── */
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json');

if (($_SESSION['role'] ?? '') !== 'Super Administrator' || empty($_SESSION['user_id'])) {
    http_response_code(403);
    exit(json_encode(['error' => 'Your session has ended. Please sign in again.']));
}
// Only accept same-site fetch() calls from report-print.php
if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'XMLHttpRequest') {
    http_response_code(400);
    exit(json_encode(['error' => 'Bad request.']));
}

$up = $_FILES['pdf'] ?? null;
if (!$up || $up['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    exit(json_encode(['error' => 'The PDF did not upload. Please try again.']));
}
if ($up['size'] <= 0 || $up['size'] > REPORT_MAX_BYTES) {
    http_response_code(413);
    exit(json_encode(['error' => 'The PDF is too large.']));
}
// Must really be a PDF
$fh = fopen($up['tmp_name'], 'rb'); $magic = fread($fh, 5); fclose($fh);
if ($magic !== '%PDF-') {
    http_response_code(415);
    exit(json_encode(['error' => 'Invalid file.']));
}

if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
    http_response_code(500);
    exit(json_encode(['error' => 'Could not prepare the download folder.']));
}
reportTmpCleanup($dir);

$token  = bin2hex(random_bytes(16));
$suffix = ($_POST['kind'] ?? '') === 'qr' ? '-qr' : '';
if (!move_uploaded_file($up['tmp_name'], $dir . '/' . $token . $suffix . '.pdf')) {
    http_response_code(500);
    exit(json_encode(['error' => 'Could not save the PDF.']));
}

echo json_encode(['url' => 'report-pdf.php?t=' . $token]);
