<?php
/**
 * Anonymous action tracking endpoint — receives beacon/fetch POSTs from public pages.
 * Used for contact_click, search_used, etc. Never stores PII.
 */
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/visitor-tracker.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }

$allowed = ['contact_click','search_used','event_view','experience_submit','gallery_visit'];
$actionType  = $_POST['action_type']  ?? 'page_view';
$referenceId = (int)($_POST['reference_id'] ?? 0);
$title       = mb_strimwidth(trim($_POST['title'] ?? ''), 0, 255);

if (!in_array($actionType, $allowed, true)) { http_response_code(400); exit; }

try {
    VisitorTracker::track($title, $actionType, $referenceId);
} catch (Exception $e) {}
// No output needed — beacon requests ignore the response body
