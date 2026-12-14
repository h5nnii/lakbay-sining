<?php
/**
 * Artwork Authenticity & Digital Protection — Admin Management
 * Lakbay Sining: Web-Based Cultural Preservation Platform
 */

$pageTitle = 'Artwork Authenticity';
require_once 'header.php';
require_once __DIR__ . '/../models/AuditLog.php';
require_once __DIR__ . '/../models/ArtistPortal.php';

$auditLog = new AuditLog();
$db = getDB();

// ── Auto-create authenticity table ────────────────────────────────────────────
$db->exec("CREATE TABLE IF NOT EXISTS tbl_artwork_authenticity (
    authenticity_id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    artwork_id                   INT NOT NULL UNIQUE,
    authentication_status        ENUM('Not Authenticated','Artist-Authenticated','Third-Party Authenticated','Pending Verification') NOT NULL DEFAULT 'Not Authenticated',
    coa_available                TINYINT(1) NOT NULL DEFAULT 0,
    coa_reference_number         VARCHAR(255) DEFAULT NULL,
    coa_date                     DATE DEFAULT NULL,
    coa_file_path                VARCHAR(500) DEFAULT NULL,
    copyright_registration_number VARCHAR(255) DEFAULT NULL,
    authentication_notes         TEXT DEFAULT NULL,
    verification_status          ENUM('Unverified','Pending','Verified') NOT NULL DEFAULT 'Unverified',
    verified_by                  INT NULL DEFAULT NULL,
    verified_at                  DATETIME DEFAULT NULL,
    public_visibility            TINYINT(1) NOT NULL DEFAULT 1,
    watermark_enabled            TINYINT(1) NOT NULL DEFAULT 1,
    created_at                   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at                   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (artwork_id) REFERENCES tbl_artworks(artwork_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$COA_DIR    = __DIR__ . '/../assets/uploads/coa/';
$message    = null;
$postArtId  = 0; // tracks which artwork was just POSTed to (used for $editId)

// ── Feedback from update-coa-status.php redirect ──────────────────────────────
if (isset($_GET['coa_msg'])) {
    $coaMsgMap = [
        'coa_accepted_notified'          => ['success', '✅ COA accepted — artist has been notified.'],
        'coa_accepted_saved'             => ['success', '✅ COA marked as Accepted (artist has no portal account).'],
        'coa_rejected_notified'          => ['success', 'COA rejected — artist has been notified.'],
        'coa_rejected_saved'             => ['success', 'COA marked as Rejected (artist has no portal account).'],
        'coa_revisionrequested_notified' => ['warning', '🔄 Revision requested — your notes have been sent to the artist.'],
        'coa_revisionrequested_saved'    => ['warning', '🔄 Revision requested and saved (artist has no portal account to notify).'],
        'invalid'                        => ['danger',  'Invalid COA decision request.'],
        'notes_required'                 => ['danger',  'Revision notes are required when requesting a revision.'],
    ];
    $mk = $_GET['coa_msg'];
    if (isset($coaMsgMap[$mk])) {
        $message = ['type' => $coaMsgMap[$mk][0], 'text' => $coaMsgMap[$mk][1]];
    }
}

// ── Migrate: add COA review columns if they don't exist ──────────────────────
try { $db->exec("ALTER TABLE tbl_artwork_authenticity ADD COLUMN coa_status ENUM('Pending','Accepted','Rejected','Revision_Requested') NOT NULL DEFAULT 'Pending'"); } catch(Exception $e){}
try { $db->exec("ALTER TABLE tbl_artwork_authenticity ADD COLUMN coa_revision_notes TEXT DEFAULT NULL"); } catch(Exception $e){}

// ── POST: update COA review status ───────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_coa_status'])) {
    $postArtId = (int)$_POST['artwork_id'];
    $newStatus = $_POST['coa_status'] ?? 'Pending';
    $revNotes  = trim($_POST['coa_revision_notes'] ?? '');

    $allowed = ['Pending','Accepted','Rejected','Revision_Requested'];
    if (in_array($newStatus, $allowed)) {
        // Require revision notes when requesting revision
        if ($newStatus === 'Revision_Requested' && $revNotes === '') {
            $message  = ['type'=>'danger','text'=>'Please provide revision notes before saving.'];
            $postArtId = 0;
        } else {
            $db->prepare("UPDATE tbl_artwork_authenticity SET coa_status=?, coa_revision_notes=? WHERE artwork_id=?")
               ->execute([$newStatus, $revNotes ?: null, $postArtId]);

            $auditLog->logAction('COA Status Updated', 'Artwork Authenticity',
                'Artwork ID: ' . $postArtId . ' | COA → ' . $newStatus
                . ($revNotes ? ' | Notes: ' . $revNotes : ''));

            // ── Notify the artist ────────────────────────────────────────────
            // Distinct title + message per decision; revision notes embedded.
            $notifCfg = [
                'Accepted' => [
                    'title'   => 'COA Accepted ✅',
                    'message' => 'Great news! Your Certificate of Authenticity for "%s" has been accepted by the admin and will now be displayed on your artwork\'s public page.',
                ],
                'Rejected' => [
                    'title'   => 'COA Rejected ❌',
                    'message' => 'Your Certificate of Authenticity for "%s" was not accepted by the admin. Please contact the Cultural Art Hub for more information.',
                ],
                'Revision_Requested' => [
                    'title'   => 'COA Revision Requested 🔄',
                    'message' => 'The admin has reviewed your COA for "%s" and is requesting revisions before it can be approved.'
                                 . "\n\nAdmin notes: %s"
                                 . "\n\nPlease make the necessary changes and resubmit your COA file.",
                ],
            ];

            if (isset($notifCfg[$newStatus])) {
                try {
                    // LEFT JOIN so community artworks don't crash; filter user_id NOT NULL
                    $nStmt = $db->prepare("
                        SELECT a.title, ar.user_id
                        FROM   tbl_artworks a
                        LEFT JOIN tbl_artists ar ON a.artist_id = ar.artist_id
                        WHERE  a.artwork_id = ?
                    ");
                    $nStmt->execute([$postArtId]);
                    $aw = $nStmt->fetch();

                    if ($aw && !empty($aw['user_id'])) {
                        $cfg  = $notifCfg[$newStatus];
                        $body = ($newStatus === 'Revision_Requested')
                            ? sprintf($cfg['message'], $aw['title'], $revNotes)
                            : sprintf($cfg['message'], $aw['title']);

                        ArtistPortal::createNotification(
                            $aw['user_id'],
                            $cfg['title'],
                            $body,
                            'system',
                            $postArtId
                        );
                    }
                } catch (\Throwable $e) { /* non-critical */ }
            }

            $label   = str_replace('_', ' ', $newStatus);
            $message = ['type'=>'success','text'=>'COA marked as "' . $label . '" and artist has been notified.'];
        }
    }
}

// ── POST: save authenticity record ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_authenticity'])) {
    $artId       = (int)$_POST['artwork_id'];
    // Block saves for rejected artworks
    $chkStmt = $db->prepare("SELECT status FROM tbl_artworks WHERE artwork_id = ?");
    $chkStmt->execute([$artId]);
    $chkRow = $chkStmt->fetch();
    if (!$chkRow || $chkRow['status'] === 'Rejected') {
        $message = ['type' => 'warning', 'text' => 'Authenticity records cannot be saved for rejected artworks.'];
        goto skip_save;
    }
    $authStatus  = $_POST['authentication_status']  ?? 'Not Authenticated';
    $coaAvail    = isset($_POST['coa_available'])    ? 1 : 0;
    $coaRef      = trim($_POST['coa_reference_number'] ?? '');
    $coaDate     = !empty($_POST['coa_date'])        ? $_POST['coa_date'] : null;
    $copyrightNo = trim($_POST['copyright_registration_number'] ?? '');
    $notes       = trim($_POST['authentication_notes'] ?? '');
    $verStatus   = $_POST['verification_status']    ?? 'Unverified';
    $pubVis      = isset($_POST['public_visibility']) ? 1 : 0;
    $wmEnabled   = isset($_POST['watermark_enabled']) ? 1 : 0;

    $verifiedBy  = null;
    $verifiedAt  = null;
    if ($verStatus === 'Verified') {
        $verifiedBy = $_SESSION['user_id'];
        $verifiedAt = date('Y-m-d H:i:s');
        // Auto-promote: if artist submitted and admin now verifies, upgrade auth status
        if ($authStatus === 'Pending Verification') {
            $authStatus = 'Artist-Authenticated';
        }
    }

    // Handle COA upload
    $coaFilePath    = trim($_POST['existing_coa_file'] ?? '');
    $newCoaUploaded = false;

    if (!empty($_FILES['coa_file']['name']) && $_FILES['coa_file']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['coa_file']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'])) {
            $message = ['type'=>'danger','text'=>'Invalid file type. Allowed: PDF, JPG, PNG.'];
        } elseif ($_FILES['coa_file']['size'] > 5 * 1024 * 1024) {
            $message = ['type'=>'danger','text'=>'File too large. Maximum 5 MB.'];
        } else {
            if (!is_dir($COA_DIR)) mkdir($COA_DIR, 0755, true);
            $safeName = 'coa_' . $artId . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
            if (move_uploaded_file($_FILES['coa_file']['tmp_name'], $COA_DIR . $safeName)) {
                if ($coaFilePath) @unlink($COA_DIR . basename($coaFilePath));
                $coaFilePath    = $safeName;
                $newCoaUploaded = true; // reset review status to Pending
            } else {
                $message = ['type'=>'danger','text'=>'Failed to save uploaded file. Check folder permissions.'];
            }
        }
    }

    if (!$message) { try {
        // Check if a record already exists for this artwork
        $exists = $db->prepare("SELECT authenticity_id, coa_file_path, coa_status, verified_by, verified_at FROM tbl_artwork_authenticity WHERE artwork_id = ?");
        $exists->execute([$artId]);
        $existing = $exists->fetch();

        // Keep old COA file if no new one was uploaded
        $finalCoaPath = $coaFilePath ?: ($existing['coa_file_path'] ?? null);

        // Keep old verified_by/verified_at if not setting to Verified now
        $finalVerifiedBy = $verifiedBy ?? ($existing['verified_by'] ?? null);
        $finalVerifiedAt = $verifiedAt ?? ($existing['verified_at'] ?? null);
        if ($verStatus !== 'Verified') {
            $finalVerifiedBy = null;
            $finalVerifiedAt = null;
        }

        // If a new COA file was just uploaded, reset review status → Pending
        // so admin must re-review the replacement file.
        $finalCoaStatus = $newCoaUploaded ? 'Pending' : ($existing['coa_status'] ?? 'Pending');
        $finalCoaRevNotes = $newCoaUploaded ? null : null; // clear notes on new upload

        if ($existing) {
            $stmt = $db->prepare("
                UPDATE tbl_artwork_authenticity SET
                    authentication_status         = ?,
                    coa_available                 = ?,
                    coa_reference_number          = ?,
                    coa_date                      = ?,
                    coa_file_path                 = ?,
                    coa_status                    = ?,
                    coa_revision_notes            = ?,
                    copyright_registration_number = ?,
                    authentication_notes          = ?,
                    verification_status           = ?,
                    verified_by                   = ?,
                    verified_at                   = ?,
                    public_visibility             = ?,
                    watermark_enabled             = ?
                WHERE artwork_id = ?
            ");
            $stmt->execute([
                $authStatus, $coaAvail, $coaRef ?: null, $coaDate,
                $finalCoaPath, $finalCoaStatus, $finalCoaRevNotes,
                $copyrightNo ?: null, $notes ?: null,
                $verStatus, $finalVerifiedBy, $finalVerifiedAt,
                $pubVis, $wmEnabled,
                $artId
            ]);
        } else {
            $stmt = $db->prepare("
                INSERT INTO tbl_artwork_authenticity
                    (artwork_id, authentication_status, coa_available, coa_reference_number,
                     coa_date, coa_file_path, coa_status, coa_revision_notes,
                     copyright_registration_number, authentication_notes,
                     verification_status, verified_by, verified_at,
                     public_visibility, watermark_enabled)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
            ");
            $stmt->execute([
                $artId, $authStatus, $coaAvail, $coaRef ?: null,
                $coaDate, $finalCoaPath, $finalCoaStatus, $finalCoaRevNotes,
                $copyrightNo ?: null, $notes ?: null,
                $verStatus, $finalVerifiedBy, $finalVerifiedAt, $pubVis, $wmEnabled
            ]);
        }

        $auditLog->logAction('Saved Artwork Authenticity', 'Artwork Authenticity',
            'Artwork ID: ' . $artId . ' | Auth: ' . $authStatus . ' | Verified: ' . $verStatus
            . ($newCoaUploaded ? ' | New COA uploaded' : ''));

        // Notify artist: new COA file reset to pending review
        if ($newCoaUploaded) {
            try {
                $nStmt = $db->prepare("
                    SELECT a.title, ar.user_id FROM tbl_artworks a
                    LEFT JOIN tbl_artists ar ON a.artist_id = ar.artist_id
                    WHERE a.artwork_id = ?
                ");
                $nStmt->execute([$artId]);
                $aw = $nStmt->fetch();
                if ($aw && !empty($aw['user_id'])) {
                    ArtistPortal::createNotification(
                        $aw['user_id'],
                        'COA File Updated — Under Review',
                        'A new Certificate of Authenticity file has been uploaded for your artwork "' . $aw['title'] .
                        '". It is now pending admin review.',
                        'system', $artId
                    );
                }
            } catch (\Throwable $e) {}
        }

        // Notify artist: verification status set to Verified
        if ($verStatus === 'Verified') {
            try {
                $nStmt = $db->prepare("
                    SELECT a.title, ar.user_id FROM tbl_artworks a
                    LEFT JOIN tbl_artists ar ON a.artist_id = ar.artist_id
                    WHERE a.artwork_id = ?
                ");
                $nStmt->execute([$artId]);
                $aw = $nStmt->fetch();
                if ($aw && !empty($aw['user_id'])) {
                    ArtistPortal::createNotification(
                        $aw['user_id'],
                        'Artwork Authentication Verified ✅',
                        'The authenticity record for your artwork "' . $aw['title'] .
                        '" has been officially verified by the Lakbay Sining Cultural Art Hub.',
                        'system', $artId
                    );
                }
            } catch (\Throwable $e) {}
        }

        $message   = ['type'=>'success','text'=>'Authenticity record saved successfully.'
            . ($newCoaUploaded ? ' New COA is now pending review.' : '')];
        $postArtId = $artId;
    } catch (\Throwable $e) {
        $message  = ['type'=>'danger', 'text'=>'Save failed: ' . $e->getMessage()];
        $postArtId = $artId;
    } } // end try + if(!$message)
    skip_save:;
}

// ── Resolve which artwork to edit ─────────────────────────────────────────────
// Priority: GET id → POST artwork_id (after save/delete) → 0 (list view)
$editId      = (int)($_GET['id'] ?? $postArtId);
$editArtwork = null;
$authRecord  = null;

if ($editId) {
    $stmt = $db->prepare("
        SELECT a.*, u.full_name AS artist_name, c.category_name
        FROM tbl_artworks a
        LEFT JOIN tbl_artists  art ON a.artist_id   = art.artist_id
        LEFT JOIN tbl_users    u   ON art.user_id    = u.user_id
        LEFT JOIN tbl_categories c ON a.category_id = c.category_id
        WHERE a.artwork_id = ?
    ");
    $stmt->execute([$editId]);
    $editArtwork = $stmt->fetch();

    if ($editArtwork) {
        if ($editArtwork['status'] === 'Rejected') {
            $message = ['type' => 'warning', 'text' => 'Authenticity records cannot be edited for rejected artworks.'];
            $editArtwork = null;
            $editId = 0;
        } else {
            $arStmt = $db->prepare("SELECT * FROM tbl_artwork_authenticity WHERE artwork_id = ?");
            $arStmt->execute([$editId]);
            $authRecord = $arStmt->fetch() ?: [];
        }
    } else {
        $editId = 0;
    }
}

// ── Stats ─────────────────────────────────────────────────────────────────────
$stats = $db->query("
    SELECT
        (SELECT COUNT(*) FROM tbl_artworks WHERE status IN ('Approved','Featured')) as published,
        (SELECT COUNT(*) FROM tbl_artwork_authenticity)                              as records,
        (SELECT COUNT(*) FROM tbl_artwork_authenticity WHERE verification_status = 'Verified') as verified,
        (SELECT COUNT(*) FROM tbl_artwork_authenticity WHERE coa_available = 1)     as with_coa
")->fetch();

// ── Artwork list (all statuses) ────────────────────────────────────────────────
$listRows = $db->query("
    SELECT a.artwork_id, a.title, a.status, a.upload_date,
           u.full_name AS artist_name,
           aa.authentication_status, aa.verification_status,
           aa.coa_available, aa.watermark_enabled, aa.public_visibility
    FROM tbl_artworks a
    LEFT JOIN tbl_artists  art ON a.artist_id   = art.artist_id
    LEFT JOIN tbl_users    u   ON art.user_id    = u.user_id
    LEFT JOIN tbl_artwork_authenticity aa ON a.artwork_id = aa.artwork_id
    ORDER BY a.upload_date DESC
")->fetchAll();

function lsId(int $id): string {
    return 'LS-SJA-' . str_pad($id, 4, '0', STR_PAD_LEFT);
}
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-shield-halved"></i>
            <?php echo $editArtwork ? 'Edit Authenticity Record' : 'Artwork Authenticity'; ?>
        </h1>
        <p class="page-subtitle">
            <?php echo $editArtwork
                ? 'Manage authentication status and Certificate of Authenticity for this artwork'
                : 'Manage artwork authentication records and digital protection settings'; ?>
        </p>
    </div>
    <div class="page-actions">
        <?php if ($editArtwork): ?>
            <a href="artwork-authenticity.php" class="btn btn-secondary btn-sm">
                <i class="fas fa-arrow-left"></i> All Artworks
            </a>
        <?php endif; ?>
        <a href="artworks.php" class="btn btn-secondary btn-sm">
            <i class="fas fa-image"></i> Manage Artworks
        </a>
    </div>
</div>

<?php if ($message): ?>
<div class="alert alert-<?php echo $message['type']; ?>">
    <div class="alert-icon">
        <?php echo $message['type'] === 'success' ? '<i class="fas fa-check"></i>' : '<i class="fas fa-triangle-exclamation"></i>'; ?>
    </div>
    <div class="alert-body"><?php echo htmlspecialchars($message['text']); ?></div>
</div>
<?php endif; ?>


<!-- Stats -->
<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:1rem;margin-bottom:1.5rem;">
    <?php
    $statCards = [
        ['label'=>'Published Artworks', 'value'=>$stats['published'], 'icon'=>'fa-image',        'color'=>'var(--gold-dark)'],
        ['label'=>'Auth Records',        'value'=>$stats['records'],   'icon'=>'fa-file-shield',   'color'=>'var(--primary)'],
        ['label'=>'Verified',            'value'=>$stats['verified'],  'icon'=>'fa-circle-check',  'color'=>'var(--success)'],
        ['label'=>'With COA',            'value'=>$stats['with_coa'],  'icon'=>'fa-certificate',   'color'=>'var(--gold)'],
    ];
    foreach ($statCards as $sc): ?>
    <div class="card" style="text-align:center;padding:1.25rem 1rem;">
        <i class="fas <?php echo $sc['icon']; ?>" style="font-size:1.5rem;color:<?php echo $sc['color']; ?>;margin-bottom:0.5rem;"></i>
        <div style="font-size:1.75rem;font-weight:700;font-family:'Cinzel',serif;color:var(--wood-dark);"><?php echo $sc['value']; ?></div>
        <div style="font-size:0.72rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:1px;"><?php echo $sc['label']; ?></div>
    </div>
    <?php endforeach; ?>
</div>

<?php if ($editArtwork): ?>
<!-- ══════════════════════════════════════════════════════════════════════════ -->
<!-- EDIT FORM                                                                  -->
<!-- ══════════════════════════════════════════════════════════════════════════ -->
<div style="display:grid;grid-template-columns:280px 1fr;gap:1.5rem;align-items:start;">

    <!-- Artwork Preview -->
    <div>
        <div class="card" style="overflow:hidden;">
            <?php if (!empty($editArtwork['image_url'])): ?>
            <img src="<?php echo BASE_URL . ltrim(htmlspecialchars($editArtwork['image_url']),'/'); ?>"
                 alt="<?php echo htmlspecialchars($editArtwork['title']); ?>"
                 style="width:100%;aspect-ratio:1;object-fit:cover;display:block;">
            <?php else: ?>
            <div style="width:100%;aspect-ratio:1;background:var(--parchment);display:flex;align-items:center;justify-content:center;">
                <i class="fas fa-image" style="font-size:3rem;opacity:0.2;"></i>
            </div>
            <?php endif; ?>
            <div class="card-body" style="padding:1rem;">
                <div style="font-family:'Cinzel',serif;font-size:0.62rem;letter-spacing:1.5px;color:var(--text-muted);margin-bottom:0.2rem;">ARTWORK ID</div>
                <div style="font-size:1rem;font-weight:700;color:var(--gold-dark);letter-spacing:1px;margin-bottom:0.75rem;">
                    <?php echo lsId($editArtwork['artwork_id']); ?>
                </div>
                <div style="font-weight:600;color:var(--wood-dark);margin-bottom:0.2rem;">
                    <?php echo htmlspecialchars($editArtwork['title']); ?>
                </div>
                <div style="font-size:0.78rem;color:var(--text-muted);margin-bottom:0.5rem;">
                    <i class="fas fa-palette" style="margin-right:0.3rem;"></i>
                    <?php echo htmlspecialchars($editArtwork['artist_name'] ?? '—'); ?>
                </div>
                <?php
                $s = $editArtwork['status'];
                $cls = ($s==='Approved'||$s==='Featured') ? 'badge-success' : ($s==='Pending' ? 'badge-warning' : 'badge-danger');
                ?>
                <span class="badge <?php echo $cls; ?>" style="font-size:0.65rem;">
                    <?php echo htmlspecialchars($s); ?>
                </span>
                <?php if ($editArtwork['category_name']): ?>
                <span class="badge badge-secondary" style="font-size:0.65rem;margin-left:0.25rem;">
                    <?php echo htmlspecialchars($editArtwork['category_name']); ?>
                </span>
                <?php endif; ?>
            </div>
        </div>

        <!-- Legal notice -->
        <div class="card" style="margin-top:1rem;border-left:3px solid var(--warning);background:var(--warning-light);">
            <div class="card-body" style="padding:0.85rem 1rem;font-size:0.75rem;color:var(--text-dark);line-height:1.6;">
                <strong><i class="fas fa-circle-info" style="margin-right:0.35rem;color:var(--warning);"></i>Important Note</strong><br>
                This system records and organizes artwork documentation for the Cultural Art Hub.
                It does <em>not</em> constitute legal copyright registration or guarantee legal ownership rights.
            </div>
        </div>
    </div>

    <!-- Form -->
    <div class="card">
        <div class="card-header" style="padding:1rem 1.25rem;border-bottom:1px solid var(--border);">
            <h3 class="card-title" style="margin:0;font-size:0.95rem;">
                <i class="fas fa-file-shield" style="margin-right:0.5rem;color:var(--gold-dark);"></i>
                Authenticity Record — <?php echo lsId($editArtwork['artwork_id']); ?>
            </h3>
        </div>
        <div class="card-body">
            <form method="POST" action="artwork-authenticity.php?id=<?php echo $editArtwork['artwork_id']; ?>" enctype="multipart/form-data">
                <input type="hidden" name="artwork_id" value="<?php echo $editArtwork['artwork_id']; ?>">
                <input type="hidden" name="existing_coa_file" value="<?php echo htmlspecialchars($authRecord['coa_file_path'] ?? ''); ?>">
                <input type="hidden" name="save_authenticity" value="1">

                <!-- Row 1: Authentication Status + Verification Status -->
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:1rem;">
                    <div>
                        <label class="form-label">Authentication Status</label>
                        <select name="authentication_status" class="form-input">
                            <?php foreach (['Not Authenticated','Artist-Authenticated','Third-Party Authenticated','Pending Verification'] as $opt): ?>
                            <option value="<?php echo $opt; ?>"
                                <?php echo ($authRecord['authentication_status'] ?? 'Not Authenticated') === $opt ? 'selected' : ''; ?>>
                                <?php echo $opt; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Verification Status</label>
                        <select name="verification_status" class="form-input">
                            <?php foreach (['Unverified','Pending','Verified'] as $opt): ?>
                            <option value="<?php echo $opt; ?>"
                                <?php echo ($authRecord['verification_status'] ?? 'Unverified') === $opt ? 'selected' : ''; ?>>
                                <?php echo $opt; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (!empty($authRecord['verified_by']) && !empty($authRecord['verified_at'])): ?>
                        <div style="font-size:0.7rem;color:var(--text-muted);margin-top:0.3rem;">
                            <i class="fas fa-user-check" style="margin-right:0.25rem;"></i>
                            Verified on <?php echo date('M j, Y', strtotime($authRecord['verified_at'])); ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- COA Available checkbox -->
                <div style="margin-bottom:1rem;padding:0.85rem 1rem;background:var(--parchment);border-radius:var(--radius);border:1px solid var(--border);">
                    <label style="display:flex;align-items:center;gap:0.65rem;cursor:pointer;margin:0;">
                        <input type="checkbox" name="coa_available" value="1" id="coaCheck"
                               <?php echo !empty($authRecord['coa_available']) ? 'checked' : ''; ?>
                               onchange="toggleCoaFields(this.checked)"
                               style="width:16px;height:16px;cursor:pointer;accent-color:var(--gold-dark);">
                        <span style="font-weight:600;font-size:0.85rem;color:var(--wood-dark);">
                            <i class="fas fa-certificate" style="margin-right:0.35rem;color:var(--gold-dark);"></i>
                            Certificate of Authenticity (COA) is available for this artwork
                        </span>
                    </label>
                </div>

                <!-- COA Fields (shown only when checkbox is checked) -->
                <div id="coaFields" style="<?php echo !empty($authRecord['coa_available']) ? '' : 'display:none;'; ?>">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:1rem;">
                        <div>
                            <label class="form-label">COA Reference Number</label>
                            <input type="text" name="coa_reference_number" class="form-input"
                                   placeholder="e.g. COA-2025-001"
                                   value="<?php echo htmlspecialchars($authRecord['coa_reference_number'] ?? ''); ?>">
                        </div>
                        <div>
                            <label class="form-label">COA Date Issued</label>
                            <input type="date" name="coa_date" class="form-input"
                                   value="<?php echo htmlspecialchars($authRecord['coa_date'] ?? ''); ?>">
                        </div>
                    </div>

                    <!-- COA File Upload -->
                    <div style="margin-bottom:1rem;">
                        <label class="form-label">
                            COA Document File
                            <span style="font-weight:400;color:var(--text-muted);font-size:0.72rem;">(PDF, JPG, PNG — max 5 MB)</span>
                        </label>

                        <?php if (!empty($authRecord['coa_file_path'])):
                            $coaStatus   = $authRecord['coa_status'] ?? 'Pending';
                            $coaRevNotes = $authRecord['coa_revision_notes'] ?? '';
                            $statusMeta  = [
                                'Pending'            => ['label'=>'Pending Review',     'color'=>'#E67E22','bg'=>'rgba(230,126,34,0.1)',  'icon'=>'fa-hourglass-half'],
                                'Accepted'           => ['label'=>'Accepted',           'color'=>'#27AE60','bg'=>'rgba(39,174,96,0.1)',   'icon'=>'fa-circle-check'],
                                'Rejected'           => ['label'=>'Rejected',           'color'=>'#C0392B','bg'=>'rgba(192,57,43,0.1)',   'icon'=>'fa-circle-xmark'],
                                'Revision_Requested' => ['label'=>'Revision Requested', 'color'=>'#2980B9','bg'=>'rgba(41,128,185,0.1)', 'icon'=>'fa-rotate-left'],
                            ];
                            $sm = $statusMeta[$coaStatus] ?? $statusMeta['Pending'];
                        ?>
                        <!-- COA file row (View only — no delete) -->
                        <div style="display:flex;align-items:center;gap:0.75rem;padding:0.65rem 1rem;background:rgba(200,161,101,0.1);border-radius:var(--radius);border:1px solid var(--gold);margin-bottom:0.85rem;">
                            <i class="fas fa-file-pdf" style="color:var(--gold-dark);font-size:1.1rem;flex-shrink:0;"></i>
                            <div style="flex:1;min-width:0;">
                                <div style="font-size:0.8rem;font-weight:600;color:var(--wood-dark);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                                    <?php echo htmlspecialchars(basename($authRecord['coa_file_path'])); ?>
                                </div>
                                <div style="font-size:0.7rem;color:var(--text-muted);">COA file on record</div>
                            </div>
                            <a href="coa-download.php?file=<?php echo urlencode($authRecord['coa_file_path']); ?>&artwork_id=<?php echo $editArtwork['artwork_id']; ?>"
                               class="btn btn-sm btn-gold" target="_blank" style="flex-shrink:0;">
                                <i class="fas fa-download"></i> View
                            </a>
                        </div>

                        <!-- COA Review Workflow -->
                        <div style="border:1px solid var(--border);border-radius:var(--radius);overflow:hidden;margin-bottom:0.75rem;">
                            <!-- Status bar -->
                            <div style="display:flex;align-items:center;gap:0.6rem;padding:0.65rem 1rem;background:<?php echo $sm['bg']; ?>;border-bottom:1px solid var(--border);">
                                <i class="fas <?php echo $sm['icon']; ?>" style="color:<?php echo $sm['color']; ?>;font-size:0.9rem;"></i>
                                <span style="font-size:0.78rem;font-weight:700;color:<?php echo $sm['color']; ?>;">
                                    COA Status: <?php echo $sm['label']; ?>
                                </span>
                                <?php if ($coaRevNotes && $coaStatus === 'Revision_Requested'): ?>
                                    <span style="font-size:0.72rem;color:var(--text-muted);margin-left:0.5rem;font-style:italic;">
                                        "<?php echo htmlspecialchars($coaRevNotes); ?>"
                                    </span>
                                <?php endif; ?>
                            </div>

                            <!-- Admin decision — type="button" + fetch() to avoid nested-form browser bug -->
                            <div style="padding:0.75rem 1rem;background:#fff;">
                                <div style="font-size:0.72rem;color:var(--text-muted);margin-bottom:0.55rem;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">Admin Decision</div>

                                <!-- Hidden inputs: NO name attr so outer form never submits them; JS reads by id -->
                                <input type="hidden" id="coaStatusInput"  value="<?php echo htmlspecialchars($coaStatus); ?>">
                                <input type="hidden" id="coaArtworkId"    value="<?php echo (int)$editArtwork['artwork_id']; ?>">

                                <div style="display:flex;gap:0.6rem;flex-wrap:wrap;margin-bottom:0.6rem;">
                                    <button type="button" id="coaBtn_Accepted"
                                            class="btn btn-sm <?php echo $coaStatus==='Accepted'?'btn-success':'btn-secondary'; ?>"
                                            onclick="setCoaStatus('Accepted')">
                                        <i class="fas fa-check"></i> Accept
                                    </button>
                                    <button type="button" id="coaBtn_Rejected"
                                            class="btn btn-sm <?php echo $coaStatus==='Rejected'?'btn-danger':'btn-secondary'; ?>"
                                            onclick="setCoaStatus('Rejected')">
                                        <i class="fas fa-xmark"></i> Reject
                                    </button>
                                    <button type="button" id="coaBtn_Revision_Requested"
                                            class="btn btn-sm <?php echo $coaStatus==='Revision_Requested'?'btn-info':'btn-secondary'; ?>"
                                            onclick="setCoaStatus('Revision_Requested')">
                                        <i class="fas fa-rotate-left"></i> Request Revision
                                    </button>
                                </div>

                                <!-- Revision notes (shown only for Request Revision) -->
                                <div id="coaRevNotesWrap" style="display:<?php echo $coaStatus==='Revision_Requested'?'block':'none'; ?>;margin-bottom:0.6rem;">
                                    <textarea id="coaRevNotes" class="form-input" rows="3"
                                              placeholder="Describe what needs to be changed or corrected by the artist…"
                                              style="resize:vertical;"><?php echo htmlspecialchars($coaRevNotes); ?></textarea>
                                    <div style="font-size:0.7rem;color:var(--text-muted);margin-top:0.25rem;">
                                        <i class="fas fa-circle-info" style="margin-right:0.2rem;"></i>
                                        These notes will be sent directly to the artist in their notification.
                                    </div>
                                </div>

                                <button type="button" id="coaReviewSubmit"
                                        class="btn btn-primary btn-sm"
                                        style="display:<?php echo $coaStatus==='Pending'?'none':'inline-flex'; ?>;"
                                        data-aid="<?php echo (int)$editArtwork['artwork_id']; ?>"
                                        onclick="submitCoaDecision(this)">
                                    <i class="fas fa-paper-plane"></i> Send Decision &amp; Notify Artist
                                </button>
                            </div>
                        </div>

                        <div style="font-size:0.72rem;color:var(--text-muted);margin-bottom:0.4rem;">
                            To replace the COA file, upload a new one below:
                        </div>
                        <?php endif; ?>

                        <input type="file" name="coa_file" class="form-input" accept=".pdf,.jpg,.jpeg,.png"
                               style="padding:0.45rem;">
                    </div>
                </div>

                <!-- Copyright Registration Number -->
                <div style="margin-bottom:1rem;">
                    <label class="form-label">Copyright Registration Number <span style="font-weight:400;color:var(--text-muted);font-size:0.72rem;">(optional)</span></label>
                    <input type="text" name="copyright_registration_number" class="form-input"
                           placeholder="e.g. REG-2025-00123"
                           value="<?php echo htmlspecialchars($authRecord['copyright_registration_number'] ?? ''); ?>">
                </div>

                <!-- Authentication Notes -->
                <div style="margin-bottom:1rem;">
                    <label class="form-label">Authentication Notes / Remarks <span style="font-weight:400;color:var(--text-muted);font-size:0.72rem;">(internal, not shown to public)</span></label>
                    <textarea name="authentication_notes" class="form-input" rows="3"
                              placeholder="Internal notes about verification process, provenance, or conditions..."
                              style="resize:vertical;"><?php echo htmlspecialchars($authRecord['authentication_notes'] ?? ''); ?></textarea>
                </div>

                <!-- Display Settings -->
                <div style="padding:0.85rem 1rem;background:var(--parchment);border-radius:var(--radius);border:1px solid var(--border);margin-bottom:1.25rem;">
                    <div style="font-size:0.72rem;font-family:'Cinzel',serif;letter-spacing:1px;color:var(--text-muted);margin-bottom:0.75rem;">
                        DISPLAY SETTINGS
                    </div>
                    <div style="display:flex;flex-direction:column;gap:0.6rem;">
                        <label style="display:flex;align-items:center;gap:0.65rem;cursor:pointer;margin:0;">
                            <input type="checkbox" name="public_visibility" value="1"
                                   <?php echo ($authRecord['public_visibility'] ?? 1) ? 'checked' : ''; ?>
                                   style="width:16px;height:16px;cursor:pointer;accent-color:var(--gold-dark);">
                            <span style="font-size:0.84rem;color:var(--text-dark);">
                                <strong>Show authenticity section</strong> on the public artwork page
                            </span>
                        </label>
                        <label style="display:flex;align-items:center;gap:0.65rem;cursor:pointer;margin:0;">
                            <input type="checkbox" name="watermark_enabled" value="1"
                                   <?php echo ($authRecord['watermark_enabled'] ?? 1) ? 'checked' : ''; ?>
                                   style="width:16px;height:16px;cursor:pointer;accent-color:var(--gold-dark);">
                            <span style="font-size:0.84rem;color:var(--text-dark);">
                                <strong>Show watermark overlay</strong> on the public artwork image
                            </span>
                        </label>
                    </div>
                </div>

                <div style="display:flex;gap:0.75rem;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-floppy-disk"></i> Save Authenticity Record
                    </button>
                    <a href="artwork-authenticity.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php else: ?>
<!-- ══════════════════════════════════════════════════════════════════════════ -->
<!-- ARTWORK LIST TABLE                                                         -->
<!-- ══════════════════════════════════════════════════════════════════════════ -->
<div class="card">
    <div class="card-header" style="padding:1rem 1.25rem;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid var(--border);">
        <h3 class="card-title" style="margin:0;font-size:0.9rem;">
            <i class="fas fa-list" style="margin-right:0.5rem;color:var(--gold-dark);"></i>
            All Artworks — Authenticity Status
        </h3>
        <span style="font-size:0.75rem;color:var(--text-muted);"><?php echo count($listRows); ?> artwork(s)</span>
    </div>
    <div style="overflow-x:auto;">
        <?php if (!empty($listRows)): ?>
        <table style="width:100%;border-collapse:collapse;font-size:0.82rem;">
            <thead>
                <tr style="background:var(--parchment);border-bottom:2px solid var(--border);">
                    <th style="padding:0.75rem 1rem;text-align:left;font-family:'Cinzel',serif;font-size:0.65rem;letter-spacing:1px;color:var(--text-muted);">ARTWORK ID</th>
                    <th style="padding:0.75rem 1rem;text-align:left;font-family:'Cinzel',serif;font-size:0.65rem;letter-spacing:1px;color:var(--text-muted);">TITLE / ARTIST</th>
                    <th style="padding:0.75rem 1rem;text-align:left;font-family:'Cinzel',serif;font-size:0.65rem;letter-spacing:1px;color:var(--text-muted);">ARTWORK STATUS</th>
                    <th style="padding:0.75rem 1rem;text-align:left;font-family:'Cinzel',serif;font-size:0.65rem;letter-spacing:1px;color:var(--text-muted);">AUTH STATUS</th>
                    <th style="padding:0.75rem 1rem;text-align:center;font-family:'Cinzel',serif;font-size:0.65rem;letter-spacing:1px;color:var(--text-muted);">VERIFIED</th>
                    <th style="padding:0.75rem 1rem;text-align:center;font-family:'Cinzel',serif;font-size:0.65rem;letter-spacing:1px;color:var(--text-muted);">COA</th>
                    <th style="padding:0.75rem 1rem;text-align:center;font-family:'Cinzel',serif;font-size:0.65rem;letter-spacing:1px;color:var(--text-muted);">WM</th>
                    <th style="padding:0.75rem 1rem;text-align:right;font-family:'Cinzel',serif;font-size:0.65rem;letter-spacing:1px;color:var(--text-muted);">ACTION</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($listRows as $row):
                    $hasRecord = !is_null($row['authentication_status']);
                    $authSt    = $row['authentication_status'] ?? '—';
                    $verSt     = $row['verification_status']   ?? '—';
                    $artSt     = $row['status'];
                    $artBadge  = ($artSt==='Approved'||$artSt==='Featured') ? 'badge-success' : ($artSt==='Pending' ? 'badge-warning' : 'badge-danger');
                ?>
                <tr style="border-bottom:1px solid var(--border);<?php echo !$hasRecord ? 'opacity:0.75;' : ''; ?>"
                    class="tr-hover">
                    <td style="padding:0.7rem 1rem;">
                        <span style="font-weight:700;color:var(--gold-dark);font-family:'Cinzel',serif;font-size:0.75rem;letter-spacing:0.5px;">
                            <?php echo lsId($row['artwork_id']); ?>
                        </span>
                    </td>
                    <td style="padding:0.7rem 1rem;max-width:220px;">
                        <div style="font-weight:600;color:var(--wood-dark);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                            <?php echo htmlspecialchars($row['title']); ?>
                        </div>
                        <div style="font-size:0.72rem;color:var(--text-muted);">
                            <i class="fas fa-palette fa-xs" style="margin-right:0.25rem;"></i>
                            <?php echo htmlspecialchars($row['artist_name'] ?? '—'); ?>
                        </div>
                    </td>
                    <td style="padding:0.7rem 1rem;">
                        <span class="badge <?php echo $artBadge; ?>" style="font-size:0.65rem;">
                            <?php echo $artSt === 'Featured' ? '<i class="fas fa-star"></i> ' : ''; ?><?php echo htmlspecialchars($artSt); ?>
                        </span>
                    </td>
                    <td style="padding:0.7rem 1rem;">
                        <?php if (!$hasRecord): ?>
                            <span style="font-size:0.72rem;color:var(--text-muted);font-style:italic;">No record</span>
                        <?php else:
                            $authColor = match($authSt) {
                                'Artist-Authenticated','Third-Party Authenticated' => 'var(--success)',
                                'Pending Verification' => 'var(--warning)',
                                default => 'var(--text-muted)'
                            };
                        ?>
                            <span style="font-size:0.75rem;color:<?php echo $authColor; ?>;font-weight:600;">
                                <?php echo htmlspecialchars($authSt); ?>
                            </span>
                        <?php endif; ?>
                    </td>
                    <td style="padding:0.7rem 1rem;text-align:center;">
                        <?php if ($hasRecord && $verSt === 'Verified'): ?>
                            <i class="fas fa-circle-check" style="color:var(--success);" title="Verified"></i>
                        <?php elseif ($hasRecord && $verSt === 'Pending'): ?>
                            <i class="fas fa-hourglass-half" style="color:var(--warning);" title="Pending"></i>
                        <?php else: ?>
                            <i class="fas fa-circle-xmark" style="color:var(--border);" title="Unverified"></i>
                        <?php endif; ?>
                    </td>
                    <td style="padding:0.7rem 1rem;text-align:center;">
                        <?php if ($hasRecord && $row['coa_available']):
                            $cs = $row['coa_status'] ?? 'Pending';
                            $csColor = ['Accepted'=>'var(--success)','Rejected'=>'var(--danger)','Revision_Requested'=>'var(--info)','Pending'=>'var(--warning)'][$cs] ?? 'var(--warning)';
                            $csIcon  = ['Accepted'=>'fa-circle-check','Rejected'=>'fa-circle-xmark','Revision_Requested'=>'fa-rotate-left','Pending'=>'fa-hourglass-half'][$cs] ?? 'fa-hourglass-half';
                        ?>
                            <i class="fas <?php echo $csIcon; ?>" style="color:<?php echo $csColor; ?>;"
                               title="COA: <?php echo str_replace('_',' ',$cs); ?>"></i>
                        <?php else: ?>
                            <span style="color:var(--border);font-size:0.7rem;">—</span>
                        <?php endif; ?>
                    </td>
                    <td style="padding:0.7rem 1rem;text-align:center;">
                        <?php if ($hasRecord && $row['watermark_enabled']): ?>
                            <i class="fas fa-droplet" style="color:var(--primary);" title="Watermark On"></i>
                        <?php else: ?>
                            <span style="color:var(--border);font-size:0.7rem;">—</span>
                        <?php endif; ?>
                    </td>
                    <td style="padding:0.7rem 1rem;text-align:right;">
                        <a href="artwork-authenticity.php?id=<?php echo $row['artwork_id']; ?>"
                           class="btn btn-sm <?php echo $hasRecord ? 'btn-secondary' : 'btn-gold'; ?>">
                            <i class="fas fa-<?php echo $hasRecord ? 'pen' : 'plus'; ?>"></i>
                            <?php echo $hasRecord ? 'Edit' : 'Add Record'; ?>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <div style="text-align:center;padding:3rem;color:var(--text-muted);">
            <i class="fas fa-image" style="font-size:3rem;opacity:0.2;margin-bottom:1rem;display:block;"></i>
            No artworks found in the system.
        </div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<style>
.tr-hover:hover { background: var(--parchment); }
.form-label { display:block;font-size:0.78rem;font-weight:600;color:var(--wood-dark);margin-bottom:0.35rem; }
.form-input { width:100%;padding:0.55rem 0.75rem;border:1px solid var(--border);border-radius:var(--radius);font-size:0.85rem;background:var(--bg);color:var(--text-dark);box-sizing:border-box; }
.form-input:focus { outline:none;border-color:var(--gold);box-shadow:0 0 0 2px rgba(200,161,101,0.15); }
</style>

<script>
function toggleCoaFields(checked) {
    document.getElementById('coaFields').style.display = checked ? '' : 'none';
}

var _coaStatusMap = {
    Accepted:           'btn-success',
    Rejected:           'btn-danger',
    Revision_Requested: 'btn-info'
};

function setCoaStatus(status) {
    document.getElementById('coaStatusInput').value = status;

    // Show/hide revision notes
    var notesWrap = document.getElementById('coaRevNotesWrap');
    if (notesWrap) {
        notesWrap.style.display = (status === 'Revision_Requested') ? 'block' : 'none';
        if (status === 'Revision_Requested') {
            var ta = document.getElementById('coaRevNotes');
            if (ta) ta.focus();
        }
    }

    // Re-style all three decision buttons
    ['Accepted','Rejected','Revision_Requested'].forEach(function(s) {
        var btn = document.getElementById('coaBtn_' + s);
        if (!btn) return;
        btn.classList.remove('btn-success','btn-danger','btn-info','btn-secondary');
        btn.classList.add(s === status ? _coaStatusMap[s] : 'btn-secondary');
    });

    // Show Save/Send button
    var save = document.getElementById('coaReviewSubmit');
    if (save) save.style.display = 'inline-flex';
}

function submitCoaDecision(btn) {
    var status  = document.getElementById('coaStatusInput').value;
    var artId   = btn ? btn.getAttribute('data-aid') : '';
    var notesEl = document.getElementById('coaRevNotes');
    var notes   = notesEl ? notesEl.value.trim() : '';

    var allowed = ['Accepted', 'Rejected', 'Revision_Requested'];
    if (!status || allowed.indexOf(status) === -1) {
        alert('Please click Accept, Reject, or Request Revision first.');
        return;
    }
    if (status === 'Revision_Requested' && !notes) {
        if (notesEl) notesEl.focus();
        alert('Please write the revision notes — they will be sent to the artist.');
        return;
    }

    // Build and submit a real form so POST is guaranteed delivered correctly
    var f = document.createElement('form');
    f.method = 'POST';
    f.action = 'update-coa-status.php';
    f.style.display = 'none';

    [['artwork_id', artId], ['coa_status', status], ['coa_revision_notes', notes]].forEach(function(pair) {
        var inp = document.createElement('input');
        inp.type = 'hidden'; inp.name = pair[0]; inp.value = pair[1];
        f.appendChild(inp);
    });

    document.body.appendChild(f);

    var saveBtn = document.getElementById('coaReviewSubmit');
    if (saveBtn) { saveBtn.disabled = true; saveBtn.textContent = 'Sending…'; }

    f.submit();
}

</script>

<?php require_once 'footer.php'; ?>
