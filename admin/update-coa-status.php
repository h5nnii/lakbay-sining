<?php
/**
 * COA Review Status Update — Admin-only endpoint
 * POST → validate → DB update → notify artist → redirect back
 */
ob_start();
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Auth.php';
require_once __DIR__ . '/../models/AuditLog.php';
require_once __DIR__ . '/../models/ArtistPortal.php';

$auth = new Auth();
if (!$auth->verifySession() || !$auth->isSuperAdmin()) {
    header('Location: ../login.php?msg=access_denied'); exit;
}

$db       = getDB();
$auditLog = new AuditLog();

// Ensure review columns exist (safe to run every time)
try { $db->exec("ALTER TABLE tbl_artwork_authenticity ADD COLUMN coa_status ENUM('Pending','Accepted','Rejected','Revision_Requested') NOT NULL DEFAULT 'Pending'"); } catch(Exception $e){}
try { $db->exec("ALTER TABLE tbl_artwork_authenticity ADD COLUMN coa_revision_notes TEXT DEFAULT NULL"); } catch(Exception $e){}

// ── Inputs ────────────────────────────────────────────────────────────────────
$artId    = (int)($_POST['artwork_id']        ?? 0);
$status   = trim($_POST['coa_status']         ?? '');
$revNotes = trim($_POST['coa_revision_notes'] ?? '');

$back = 'artwork-authenticity.php?id=' . $artId;

// ── Validate ──────────────────────────────────────────────────────────────────
$allowed = ['Accepted', 'Rejected', 'Revision_Requested'];
if (!$artId || !in_array($status, $allowed)) {
    header('Location: ' . $back . '&coa_msg=invalid'); exit;
}
if ($status === 'Revision_Requested' && $revNotes === '') {
    header('Location: ' . $back . '&coa_msg=notes_required'); exit;
}

// ── What each decision means for the other fields ────────────────────────────
$authMap = [
    'Accepted'           => 'Artist-Authenticated',
    'Rejected'           => 'Not Authenticated',
    'Revision_Requested' => 'Pending Verification',
];
$verMap = [
    'Accepted'           => 'Verified',
    'Rejected'           => 'Unverified',
    'Revision_Requested' => 'Pending',
];

$newAuth    = $authMap[$status];
$newVer     = $verMap[$status];
$verifiedBy = ($status === 'Accepted') ? ($_SESSION['user_id'] ?? null) : null;
$verifiedAt = ($status === 'Accepted') ? date('Y-m-d H:i:s') : null;

// ── Update DB (simple, explicit UPDATE — no COALESCE/CASE tricks) ─────────────
$db->prepare("
    UPDATE tbl_artwork_authenticity
    SET coa_status            = ?,
        coa_revision_notes    = ?,
        authentication_status = ?,
        verification_status   = ?,
        verified_by           = ?,
        verified_at           = ?
    WHERE artwork_id = ?
")->execute([
    $status,
    $revNotes ?: null,
    $newAuth,
    $newVer,
    $verifiedBy,
    $verifiedAt,
    $artId,
]);

$auditLog->logAction(
    'COA Status Updated', 'Artwork Authenticity',
    'Artwork #' . $artId . ' → ' . $status . ($revNotes ? ' | Notes: ' . $revNotes : '')
);

// ── Notify artist ─────────────────────────────────────────────────────────────
$notifCfg = [
    'Accepted' => [
        'title'   => 'COA Accepted ✅',
        'message' => 'Great news! Your Certificate of Authenticity for "%s" has been accepted by the admin and will now appear on your artwork\'s public page.',
    ],
    'Rejected' => [
        'title'   => 'COA Rejected ❌',
        'message' => 'Your Certificate of Authenticity for "%s" was not accepted. Please contact the Cultural Art Hub for more information.',
    ],
    'Revision_Requested' => [
        'title'   => 'COA Revision Requested 🔄',
        'message' => "The admin has reviewed your COA for \"%s\" and is requesting revisions before it can be approved.\n\nAdmin notes: %s\n\nPlease make the necessary changes and resubmit your COA file.",
    ],
];

$notified = false;
try {
    $nStmt = $db->prepare("
        SELECT a.title, ar.user_id
        FROM   tbl_artworks a
        LEFT   JOIN tbl_artists ar ON a.artist_id = ar.artist_id
        WHERE  a.artwork_id = ?
    ");
    $nStmt->execute([$artId]);
    $aw = $nStmt->fetch(PDO::FETCH_ASSOC);

    if ($aw && !empty($aw['user_id'])) {
        $cfg  = $notifCfg[$status];
        $body = ($status === 'Revision_Requested')
            ? sprintf($cfg['message'], $aw['title'], $revNotes)
            : sprintf($cfg['message'], $aw['title']);

        ArtistPortal::createNotification(
            (int)$aw['user_id'],
            $cfg['title'],
            $body,
            'system',
            $artId
        );
        $notified = true;
    }
} catch (\Throwable $e) {
    // Non-critical — don't crash
}

// ── Redirect with result key ──────────────────────────────────────────────────
$msgKey = 'coa_' . strtolower(str_replace('_', '', $status))
        . ($notified ? '_notified' : '_saved');

header('Location: ' . $back . '&coa_msg=' . $msgKey);
exit;
