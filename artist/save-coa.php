<?php
/**
 * Artist COA Submission Handler
 * Processes the COA upload form from artwork-detail.php.
 * Runs BEFORE any HTML output so redirects work correctly.
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Auth.php';

$auth = new Auth();
if (!$auth->verifySession() || !$auth->isArtist()) {
    header('Location: ' . BASE_URL . 'artist-login.php');
    exit;
}

$artworkId = (int)($_POST['artwork_id'] ?? 0);
if (!$artworkId) {
    header('Location: portfolio.php');
    exit;
}

$db = getDB();

// ── Verify ownership and that artwork is Approved / Featured ──────────────────
$chk = $db->prepare("
    SELECT a.artwork_id FROM tbl_artworks a
    JOIN tbl_artists ar ON a.artist_id = ar.artist_id
    WHERE a.artwork_id = ? AND ar.user_id = ? AND a.status IN ('Approved','Featured')
");
$chk->execute([$artworkId, $_SESSION['user_id']]);
if (!$chk->fetch()) {
    header('Location: artwork-detail.php?id=' . $artworkId . '&coa_err=access');
    exit;
}

// ── Auto-create table (same DDL as admin page) ────────────────────────────────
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

// Ensure COA review columns exist
try { $db->exec("ALTER TABLE tbl_artwork_authenticity ADD COLUMN coa_status ENUM('Pending','Accepted','Rejected','Revision_Requested') NOT NULL DEFAULT 'Pending'"); } catch(Exception $e){}
try { $db->exec("ALTER TABLE tbl_artwork_authenticity ADD COLUMN coa_revision_notes TEXT DEFAULT NULL"); } catch(Exception $e){}

// ── Get existing record ───────────────────────────────────────────────────────
$ex = $db->prepare("SELECT * FROM tbl_artwork_authenticity WHERE artwork_id = ?");
$ex->execute([$artworkId]);
$existing = $ex->fetch() ?: [];

$COA_DIR     = __DIR__ . '/../assets/uploads/coa/';
$coaRef      = trim($_POST['coa_reference_number'] ?? '');
$coaDate     = !empty($_POST['coa_date']) ? $_POST['coa_date'] : null;
$coaFilePath = $existing['coa_file_path'] ?? null;

// ── Handle file upload ────────────────────────────────────────────────────────
if (!empty($_FILES['coa_file']['name'])) {
    $ext = strtolower(pathinfo($_FILES['coa_file']['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'])) {
        header('Location: artwork-detail.php?id=' . $artworkId . '&coa_err=type');
        exit;
    }
    if ($_FILES['coa_file']['size'] > 5 * 1024 * 1024) {
        header('Location: artwork-detail.php?id=' . $artworkId . '&coa_err=size');
        exit;
    }
    $safeName = 'coa_' . $artworkId . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
    if (move_uploaded_file($_FILES['coa_file']['tmp_name'], $COA_DIR . $safeName)) {
        // Remove old file if replacing
        if ($coaFilePath) @unlink($COA_DIR . basename($coaFilePath));
        $coaFilePath = $safeName;
    } else {
        header('Location: artwork-detail.php?id=' . $artworkId . '&coa_err=upload');
        exit;
    }
}

// Must have at least a file or a reference number to save
if (!$coaFilePath && !$coaRef) {
    header('Location: artwork-detail.php?id=' . $artworkId . '&coa_err=empty');
    exit;
}

// ── Upsert authenticity record ────────────────────────────────────────────────
// Artist submission → always sets:
//   authentication_status = 'Artist-Authenticated'
//   verification_status   = 'Pending'   (admin must re-verify)
//   coa_status            = 'Pending'   (admin must re-review COA)
//   coa_revision_notes    = NULL        (clear previous revision notes)
$stmt = $db->prepare("
    INSERT INTO tbl_artwork_authenticity
        (artwork_id, authentication_status, coa_available,
         coa_reference_number, coa_date, coa_file_path,
         coa_status, coa_revision_notes,
         verification_status, public_visibility, watermark_enabled)
    VALUES (?, 'Pending Verification', 1, ?, ?, ?, 'Pending', NULL, 'Pending', 1, 1)
    ON DUPLICATE KEY UPDATE
        authentication_status = 'Pending Verification',
        coa_available         = 1,
        coa_reference_number  = VALUES(coa_reference_number),
        coa_date              = VALUES(coa_date),
        coa_file_path         = COALESCE(VALUES(coa_file_path), coa_file_path),
        coa_status            = 'Pending',
        coa_revision_notes    = NULL,
        verification_status   = 'Pending',
        verified_by           = NULL,
        verified_at           = NULL
");
$stmt->execute([$artworkId, $coaRef ?: null, $coaDate, $coaFilePath]);

header('Location: artwork-detail.php?id=' . $artworkId . '&msg=coa_submitted');
exit;
