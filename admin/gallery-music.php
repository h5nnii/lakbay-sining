<?php
/**
 * Gallery Music Manager — Super Admin
 */
@ini_set('upload_max_filesize', '20M');
@ini_set('post_max_size',       '25M');
@ini_set('memory_limit',        '128M');
@ini_set('max_execution_time',  '120');

$pageTitle = 'Gallery Music';
require_once 'header.php';
require_once __DIR__ . '/../models/AuditLog.php';

$auditLog = new AuditLog();
$db       = getDB();

/* ── Auto-create table ── */
$db->exec("CREATE TABLE IF NOT EXISTS tbl_gallery_music (
    music_id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title       VARCHAR(255) NOT NULL,
    filename    VARCHAR(255) NOT NULL,
    file_path   VARCHAR(500) NOT NULL,
    file_size   INT UNSIGNED DEFAULT 0,
    is_active   TINYINT(1) NOT NULL DEFAULT 0,
    uploaded_by INT UNSIGNED DEFAULT NULL,
    uploaded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$musicDir = __DIR__ . '/../assets/music/';
$maxSize  = 20 * 1024 * 1024;
$message  = null;
$msgType  = 'success';

/* ══ POST Handlers ══════════════════════════════════════════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'upload') {
        $title = trim($_POST['title'] ?? '');
        if ($title === '') $title = 'Gallery Track';

        if (empty($_FILES['music_file']['name']) || $_FILES['music_file']['error'] !== UPLOAD_ERR_OK) {
            $message = 'Please select an MP3 file to upload.';
            $msgType = 'error';
        } else {
            $origName = $_FILES['music_file']['name'];
            $tmpPath  = $_FILES['music_file']['tmp_name'];
            $fileSize = $_FILES['music_file']['size'];
            $mime     = mime_content_type($tmpPath);
            $ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            $allowedMimes = ['audio/mpeg','audio/mp3','audio/x-mpeg','audio/x-mp3','audio/mpeg3','audio/x-mpeg3','audio/mpg','audio/x-mpg'];

            if ($ext !== 'mp3' && !in_array($mime, $allowedMimes)) {
                $message = 'Only MP3 files are allowed.';
                $msgType = 'error';
            } elseif ($fileSize > $maxSize) {
                $message = 'File is too large. Maximum size is 20 MB.';
                $msgType = 'error';
            } else {
                $safeTitle = preg_replace('/[^a-z0-9_-]/i', '_', $title);
                $filename  = $safeTitle . '_' . uniqid() . '.mp3';
                $destPath  = $musicDir . $filename;
                if (!is_dir($musicDir)) mkdir($musicDir, 0755, true);

                if (move_uploaded_file($tmpPath, $destPath)) {
                    $stmt = $db->prepare("INSERT INTO tbl_gallery_music (title, filename, file_path, file_size, is_active, uploaded_by) VALUES (?, ?, ?, ?, 0, ?)");
                    $stmt->execute([$title, $filename, 'assets/music/' . $filename, $fileSize, $_SESSION['user_id']]);
                    try { $auditLog->logAction('Uploaded gallery music: ' . $title, 'Gallery Music'); } catch(Exception $e) {}
                    $message = '✅ "' . htmlspecialchars($title) . '" uploaded! Now click <strong>Set Active</strong> to make it play in the gallery.';
                    $msgType = 'success';
                } else {
                    $message = 'Upload failed — check folder permissions on assets/music/.';
                    $msgType = 'error';
                }
            }
        }
    }

    if ($action === 'set_active') {
        $id = (int)($_POST['music_id'] ?? 0);
        if ($id > 0) {
            $db->exec("UPDATE tbl_gallery_music SET is_active = 0");
            $db->prepare("UPDATE tbl_gallery_music SET is_active = 1 WHERE music_id = ?")->execute([$id]);
            $row = $db->prepare("SELECT title FROM tbl_gallery_music WHERE music_id = ?");
            $row->execute([$id]);
            $trackTitle = $row->fetchColumn();
            try { $auditLog->logAction('Set active gallery music: ' . $trackTitle, 'Gallery Music'); } catch(Exception $e) {}
            $message = '🎵 "' . htmlspecialchars($trackTitle) . '" is now playing in the Art Walk gallery!';
        }
    }

    if ($action === 'rename') {
        $id    = (int)($_POST['music_id'] ?? 0);
        $title = trim($_POST['new_title'] ?? '');
        if ($id > 0 && $title !== '') {
            $db->prepare("UPDATE tbl_gallery_music SET title = ? WHERE music_id = ?")->execute([$title, $id]);
            $message = 'Track renamed successfully.';
        }
    }

    if ($action === 'delete') {
        $id = (int)($_POST['music_id'] ?? 0);
        if ($id > 0) {
            $row = $db->prepare("SELECT title, filename, is_active FROM tbl_gallery_music WHERE music_id = ?");
            $row->execute([$id]);
            $track = $row->fetch();
            if ($track) {
                $filePath = $musicDir . $track['filename'];
                if (file_exists($filePath)) @unlink($filePath);
                $db->prepare("DELETE FROM tbl_gallery_music WHERE music_id = ?")->execute([$id]);
                try { $auditLog->logAction('Deleted gallery music: ' . $track['title'], 'Gallery Music'); } catch(Exception $e) {}
                $message = '"' . htmlspecialchars($track['title']) . '" has been deleted.';
                if ($track['is_active']) { $msgType = 'warning'; $message .= ' The gallery now has no active music.'; }
            }
        }
    }
}

/* ── Fetch tracks ── */
$tracks      = $db->query("SELECT * FROM tbl_gallery_music ORDER BY is_active DESC, uploaded_at DESC")->fetchAll();
$activeTrack = null;
foreach ($tracks as $t) { if ($t['is_active']) { $activeTrack = $t; break; } }

function fmtSize($bytes) {
    if ($bytes >= 1048576) return round($bytes/1048576,1).' MB';
    if ($bytes >= 1024)    return round($bytes/1024,1).' KB';
    return $bytes.' B';
}
?>

<style>
/* ── Reset & base ── */
.gm-wrap { width:100%; }

/* ── Status banner ── */
.gm-status {
    display:flex; align-items:center; gap:1.2rem;
    padding:1.2rem 1.6rem; border-radius:14px; margin-bottom:2rem;
    border:2px solid; font-size:.95rem;
}
.gm-status.live {
    background:#e8f8ef; border-color:#27ae60; color:#1a5c35;
}
.gm-status.none {
    background:#fff3f3; border-color:#e74c3c; color:#922b21;
}
.gm-status-icon {
    width:52px; height:52px; border-radius:50%;
    display:flex; align-items:center; justify-content:center;
    font-size:1.4rem; flex-shrink:0;
}
.gm-status.live  .gm-status-icon { background:#27ae60; color:#fff; }
.gm-status.none  .gm-status-icon { background:#e74c3c; color:#fff; }
.gm-status-text strong { display:block; font-size:1rem; font-weight:800; margin-bottom:.15rem; }
.gm-status-text span   { font-size:.82rem; opacity:.85; }
.gm-status-badge {
    margin-left:auto; padding:.4rem 1rem; border-radius:20px;
    font-size:.78rem; font-weight:800; letter-spacing:.05em; white-space:nowrap;
}
.gm-status.live  .gm-status-badge { background:#27ae60; color:#fff; }
.gm-status.none  .gm-status-badge { background:#e74c3c; color:#fff; }

/* ── Alert messages ── */
.gm-alert {
    padding:1rem 1.2rem; border-radius:10px; margin-bottom:1.5rem;
    font-size:.88rem; font-weight:600; border:1.5px solid;
    display:flex; align-items:flex-start; gap:.7rem; line-height:1.5;
}
.gm-alert.success { background:#e8f8ef; border-color:#27ae60; color:#1a5c35; }
.gm-alert.error   { background:#fff3f3; border-color:#e74c3c; color:#922b21; }
.gm-alert.warning { background:#fff8e6; border-color:#f39c12; color:#7d4e00; }

/* ── Steps layout ── */
.gm-steps { display:flex; flex-direction:column; gap:1.5rem; }

/* ── Step card ── */
.gm-step {
    background:#fff; border-radius:14px;
    border:2px solid #e0d4c4;
    box-shadow:0 2px 12px rgba(0,0,0,.06);
    overflow:hidden;
}
.gm-step-head {
    display:flex; align-items:center; gap:1rem;
    padding:1rem 1.5rem;
    background:linear-gradient(135deg,rgba(200,161,101,.15),rgba(200,161,101,.07));
    border-bottom:1.5px solid rgba(200,161,101,.25);
    color:#3D2B1F;
}
.gm-step-num {
    width:34px; height:34px; border-radius:50%;
    background:linear-gradient(135deg,#C8A165,#A07842);
    color:#fff;
    display:flex; align-items:center; justify-content:center;
    font-weight:900; font-size:1rem; flex-shrink:0;
    box-shadow:0 2px 6px rgba(160,112,48,.35);
}
.gm-step-head h3 { margin:0; font-size:.95rem; font-weight:800; letter-spacing:.04em; color:#3D2B1F; }
.gm-step-head p  { margin:.15rem 0 0; font-size:.75rem; color:#7A5C4A; }
.gm-step-body { padding:1.5rem; }

/* ── Upload area ── */
.gm-drop {
    border:3px dashed #C8A165; border-radius:12px;
    padding:2.5rem 1.5rem; text-align:center;
    background:#fdf8f0; cursor:pointer;
    transition:all .2s; position:relative; margin-bottom:1.2rem;
}
.gm-drop:hover, .gm-drop.dragover {
    border-color:#a07030; background:#faf0dc;
}
.gm-drop input[type=file] {
    position:absolute; top:0; right:0; bottom:0; left:0; opacity:0; cursor:pointer; width:100%; height:100%;
}
.gm-drop-icon { font-size:3rem; color:#C8A165; margin-bottom:.6rem; }
.gm-drop h4   { color:#5C4033; font-size:1rem; font-weight:700; margin:.3rem 0; }
.gm-drop p    { color:#8B6045; font-size:.8rem; margin:.2rem 0 0; }

/* ── File preview strip ── */
.gm-file-strip {
    display:none; align-items:center; gap:.9rem;
    background:#f0f9f4; border:2px solid #27ae60; border-radius:10px;
    padding:.8rem 1.1rem; margin-bottom:1.1rem;
}
.gm-file-strip .icon { font-size:1.4rem; color:#27ae60; flex-shrink:0; }
.gm-file-strip .name { font-weight:700; color:#1a3d2a; font-size:.88rem; word-break:break-all; }
.gm-file-strip .size { font-size:.75rem; color:#4a8a5a; margin-top:.1rem; }
.gm-file-strip .clear { margin-left:auto; background:none; border:none; color:#888; font-size:1.1rem; cursor:pointer; padding:.2rem; flex-shrink:0; }

/* ── Form inputs ── */
.gm-label { display:block; font-size:.75rem; font-weight:800; color:#5C4033; text-transform:uppercase; letter-spacing:.06em; margin-bottom:.4rem; }
.gm-input {
    width:100%; padding:.7rem 1rem; border:2px solid #d4b896;
    border-radius:9px; font-size:.9rem; color:#3d2b1f;
    background:#fff; outline:none; transition:border-color .2s, box-shadow .2s;
}
.gm-input:focus { border-color:#C8A165; box-shadow:0 0 0 3px rgba(200,161,101,.2); }

/* ── Upload button ── */
.gm-btn-upload {
    width:100%; padding:.85rem; margin-top:1rem;
    background:linear-gradient(135deg,#C8A165,#a07030);
    color:#fff; border:none; border-radius:10px;
    font-size:1rem; font-weight:800; letter-spacing:.05em;
    cursor:pointer; display:flex; align-items:center; justify-content:center; gap:.6rem;
    transition:opacity .2s, transform .15s;
    box-shadow:0 4px 14px rgba(160,112,48,.4);
}
.gm-btn-upload:hover { opacity:.92; transform:translateY(-1px); }

/* ── Tracks table ── */
.gm-table { width:100%; border-collapse:collapse; table-layout:fixed; min-width:0; }
.gm-table col.col-play   { width:44px; }
.gm-table col.col-title  { width:auto; }
.gm-table col.col-size   { width:65px; }
.gm-table col.col-act    { width:105px; }
.gm-table th {
    text-align:left; padding:.65rem .85rem;
    background:#f5ede0; color:#5C4033;
    font-size:.68rem; font-weight:800; text-transform:uppercase; letter-spacing:.06em;
    border-bottom:2px solid #e0c89a; white-space:nowrap;
}
.gm-table td {
    padding:.8rem .85rem; border-bottom:1.5px solid #f0e4d0;
    vertical-align:top; word-break:break-word;
}
.gm-table tr:last-child td { border-bottom:none; }
.gm-table tr.active-row   { background:#f0fff6; }
.gm-table tr:not(.active-row):hover td { background:#fdf8f2; }

/* ── Track title in table ── */
.gm-track-title { font-weight:700; color:#3d2b1f; font-size:.85rem; word-break:break-word; }
.gm-track-file  { font-size:.68rem; color:#a08060; margin-top:.15rem; word-break:break-all; }

/* ── Status badges ── */
.gm-badge-live {
    display:inline-flex; align-items:center; gap:.3rem;
    background:#27ae60; color:#fff;
    padding:.28rem .65rem; border-radius:20px;
    font-size:.68rem; font-weight:800; letter-spacing:.03em; white-space:nowrap;
}
.gm-badge-inactive {
    display:inline-flex; align-items:center;
    background:#e8e0d4; color:#7a6050;
    padding:.28rem .65rem; border-radius:20px;
    font-size:.68rem; font-weight:700; white-space:nowrap;
}

/* ── Action buttons — stacked vertically, full-width inside column ── */
.gm-actions { display:flex; flex-direction:column; gap:.3rem; width:100%; }
.gm-actions form { display:block; width:100%; }

.gm-btn-activate, .gm-btn-playing, .gm-btn-rename, .gm-btn-delete {
    width:100%; box-sizing:border-box;
    padding:.38rem .5rem; border-radius:7px; cursor:pointer;
    font-size:.7rem; font-weight:700;
    display:flex; align-items:center; justify-content:center; gap:.3rem;
    white-space:nowrap; overflow:hidden;
    transition:background .18s;
}
.gm-btn-activate {
    border:none; background:#27ae60; color:#fff;
    box-shadow:0 2px 5px rgba(39,174,96,.28);
}
.gm-btn-activate:hover { background:#1e8c4c; }

.gm-btn-playing {
    background:#e8f8ef; color:#1a7840;
    border:1.5px solid #27ae60; cursor:default;
}

.gm-btn-rename {
    background:#f5ede0; color:#5C4033; border:1.5px solid #d4b896;
}
.gm-btn-rename:hover { background:#e8d9c0; }

.gm-btn-delete {
    background:#fff0f0; color:#c0392b; border:1.5px solid #f0b8b8;
}
.gm-btn-delete:hover { background:#fde0e0; }

.gm-btn-preview {
    width:34px; height:34px; border-radius:50%; border:2px solid #C8A165;
    background:#fdf8f0; color:#8B6045; cursor:pointer; font-size:.8rem;
    display:inline-flex; align-items:center; justify-content:center;
    transition:all .18s; flex-shrink:0;
}
.gm-btn-preview:hover { background:#C8A165; color:#fff; border-color:#C8A165; }
.gm-btn-preview.playing { background:#C8A165; color:#fff; animation:pulse 1.2s infinite; }
@keyframes pulse { 0%,100%{box-shadow:0 0 0 0 rgba(200,161,101,.5)} 50%{box-shadow:0 0 0 6px rgba(200,161,101,0)} }

/* ── Rename inline form ── */
.gm-rename-form { display:none; align-items:center; gap:.4rem; margin-top:.4rem; flex-wrap:wrap; }
.gm-rename-form input { padding:.35rem .6rem; border:1.5px solid #C8A165; border-radius:6px; font-size:.82rem; min-width:0; flex:1; }
.gm-rename-form .save   { padding:.35rem .7rem; background:#C8A165; color:#fff; border:none; border-radius:6px; font-size:.78rem; font-weight:700; cursor:pointer; white-space:nowrap; }
.gm-rename-form .cancel { padding:.35rem .7rem; background:#e8e0d4; color:#5C4033; border:none; border-radius:6px; font-size:.78rem; font-weight:700; cursor:pointer; white-space:nowrap; }

/* ── Empty state ── */
.gm-empty { text-align:center; padding:3rem 1rem; }
.gm-empty i { font-size:3.5rem; color:#d4b896; display:block; margin-bottom:.75rem; }
.gm-empty p { color:#8B6045; font-size:.9rem; }

/* ── Responsive: stack panels on tablets/phones ── */
@media (max-width:900px) {
    .gm-two-col { grid-template-columns:1fr !important; }
    .gm-table col.col-size { width:0; display:none; }
    .gm-table .col-size-cell { display:none; }
}
@media (max-width:600px) {
    .gm-step-head { padding:.75rem 1rem; }
    .gm-step-body { padding:1rem; }
    .gm-table col.col-status { width:80px; }
    .gm-table col.col-act    { width:90px; }
}
</style>

<!-- Page header -->
<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-music"></i> Gallery Music</h1>
        <p class="page-subtitle">Upload and manage the background music that plays in the Art Walk gallery</p>
    </div>
</div>

<div class="gm-wrap">

<!-- ══ Alert ══════════════════════════════════════════════════════ -->
<?php if ($message): ?>
<div class="alert alert-<?php echo ($msgType ?? 'success') === 'success' ? 'success' : 'danger'; ?>" style="margin-bottom:1.25rem;">
    <div class="alert-icon">
        <i class="fas fa-<?php echo ($msgType ?? 'success') === 'success' ? 'check' : 'triangle-exclamation'; ?>"></i>
    </div>
    <div class="alert-body"><?php echo htmlspecialchars($message); ?></div>
</div>
<?php endif; ?>

<!-- ══ Status Banner (full width) ═══════════════════════════════════ -->
<?php if ($activeTrack): ?>
<div class="gm-status live" style="margin-bottom:1.5rem;">
    <div class="gm-status-icon"><i class="fas fa-music"></i></div>
    <div class="gm-status-text">
        <strong><?php echo htmlspecialchars($activeTrack['title']); ?></strong>
        <span>This track is currently playing in the Art Walk gallery for visitors</span>
    </div>
    <div class="gm-status-badge">● NOW PLAYING</div>
</div>
<?php else: ?>
<div class="gm-status none" style="margin-bottom:1.5rem;">
    <div class="gm-status-icon"><i class="fas fa-music-slash"></i></div>
    <div class="gm-status-text">
        <strong>No Music Active</strong>
        <span>Upload a track below, then set it as active</span>
    </div>
    <div class="gm-status-badge">✕ NO MUSIC</div>
</div>
<?php endif; ?>

<!-- ══ Two-column layout ════════════════════════════════════════════ -->
<div class="gm-two-col" style="display:grid;grid-template-columns:360px 1fr;gap:1.5rem;align-items:start;">

    <!-- ════ LEFT: Upload form ════ -->
    <div class="gm-step" style="margin:0;">
        <div class="gm-step-head">
            <div class="gm-step-num">1</div>
            <div>
                <h3>Upload MP3 File</h3>
                <p>Add a new track to your music library</p>
            </div>
        </div>
        <div class="gm-step-body">
            <form method="POST" enctype="multipart/form-data" id="uploadForm">
                <input type="hidden" name="action" value="upload">

                <div class="gm-drop" id="dropZone">
                    <input type="file" name="music_file" id="musicFile" accept=".mp3,audio/mpeg" onchange="handleFileSelect(this)">
                    <div class="gm-drop-icon"><i class="fas fa-file-audio"></i></div>
                    <h4>Click here to choose your MP3</h4>
                    <p>or drag and drop it onto this box</p>
                    <p style="margin-top:.5rem;color:#b08040;font-weight:700;">MP3 only &nbsp;·&nbsp; Max 20 MB</p>
                </div>

                <div class="gm-file-strip" id="filePreview">
                    <div class="icon"><i class="fas fa-file-audio"></i></div>
                    <div>
                        <div class="name" id="fileName"></div>
                        <div class="size" id="fileSize"></div>
                    </div>
                    <button type="button" class="clear" onclick="clearFile()" title="Remove">✕</button>
                </div>

                <div style="margin-bottom:.3rem;">
                    <label class="gm-label" for="trackTitle">Track Title <span style="font-weight:400;text-transform:none;letter-spacing:0;color:#a08060;">(what visitors see)</span></label>
                    <input type="text" class="gm-input" name="title" id="trackTitle" placeholder="e.g. Gallery Ambience" maxlength="200">
                </div>

                <button type="submit" class="gm-btn-upload">
                    <i class="fas fa-cloud-arrow-up"></i> Upload Track
                </button>
            </form>
        </div>
    </div>

    <!-- ════ RIGHT: Track list ════ -->
    <div class="gm-step" style="margin:0;">
        <div class="gm-step-head">
            <div class="gm-step-num">2</div>
            <div>
                <h3>Manage Tracks &nbsp;<span style="font-size:.8rem;font-weight:600;color:#8B6045;">(<?php echo count($tracks); ?> track<?php echo count($tracks) !== 1 ? 's' : ''; ?>)</span></h3>
                <p>Set a track as <strong style="color:#27ae60;">Active</strong> to play it in the Art Walk gallery</p>
            </div>
        </div>
        <div class="gm-step-body" style="padding:0;">

            <?php if (empty($tracks)): ?>
            <div class="gm-empty">
                <i class="fas fa-music"></i>
                <p>No tracks yet — upload one using Step 1 above.</p>
            </div>
            <?php else: ?>

            <audio id="previewAudio" style="display:none;"></audio>

            <table class="gm-table">
                <colgroup>
                    <col class="col-play">
                    <col class="col-title">
                    <col class="col-size">
                    <col class="col-act">
                </colgroup>
                <thead>
                    <tr>
                        <th>▶</th>
                        <th>Track Title</th>
                        <th class="col-size-cell">Size</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($tracks as $tr): ?>
                <tr class="<?php echo $tr['is_active'] ? 'active-row' : ''; ?>" id="row-<?php echo $tr['music_id']; ?>">

                    <!-- Preview -->
                    <td>
                        <button class="gm-btn-preview" id="prev-<?php echo $tr['music_id']; ?>"
                                onclick="togglePreview(<?php echo $tr['music_id']; ?>, '<?php echo htmlspecialchars(BASE_URL . $tr['file_path'], ENT_QUOTES); ?>')"
                                title="Preview this track">
                            <i class="fas fa-play" id="prev-icon-<?php echo $tr['music_id']; ?>"></i>
                        </button>
                    </td>

                    <!-- Title -->
                    <td>
                        <div class="gm-track-title">
                            <?php if ($tr['is_active']): ?>
                            <i class="fas fa-music" style="color:#27ae60;margin-right:.3rem;font-size:.8rem;"></i>
                            <?php endif; ?>
                            <span id="title-<?php echo $tr['music_id']; ?>"><?php echo htmlspecialchars($tr['title']); ?></span>
                        </div>
                        <div class="gm-track-file"><?php echo htmlspecialchars($tr['filename']); ?></div>
                        <!-- Rename inline -->
                        <form class="gm-rename-form" id="rename-form-<?php echo $tr['music_id']; ?>" method="POST">
                            <input type="hidden" name="action" value="rename">
                            <input type="hidden" name="music_id" value="<?php echo $tr['music_id']; ?>">
                            <input type="text" name="new_title" value="<?php echo htmlspecialchars($tr['title']); ?>" required>
                            <button type="submit" class="save">Save</button>
                            <button type="button" class="cancel" onclick="cancelRename(<?php echo $tr['music_id']; ?>)">Cancel</button>
                        </form>
                    </td>

                    <!-- Size (hidden on small screens) -->
                    <td class="col-size-cell" style="color:#8B6045;font-size:.78rem;white-space:nowrap;vertical-align:middle;"><?php echo fmtSize($tr['file_size']); ?></td>

                    <!-- Actions — stacked vertically, no overflow -->
                    <td style="vertical-align:top;padding-top:.7rem;">
                        <div class="gm-actions">
                            <?php if (!$tr['is_active']): ?>
                            <form method="POST">
                                <input type="hidden" name="action" value="set_active">
                                <input type="hidden" name="music_id" value="<?php echo $tr['music_id']; ?>">
                                <button type="submit" class="gm-btn-activate">
                                    <i class="fas fa-circle-check"></i> Set Active
                                </button>
                            </form>
                            <?php else: ?>
                            <span class="gm-btn-playing">
                                <i class="fas fa-volume-high"></i> Playing
                            </span>
                            <?php endif; ?>
                            <button class="gm-btn-rename" onclick="startRename(<?php echo $tr['music_id']; ?>)">
                                <i class="fas fa-pen"></i> Rename
                            </button>
                            <form method="POST" onsubmit="return confirmDelete('<?php echo htmlspecialchars(addslashes($tr['title'])); ?>')">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="music_id" value="<?php echo $tr['music_id']; ?>">
                                <button type="submit" class="gm-btn-delete">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div><!-- /right -->

</div><!-- /two-column -->

</div><!-- /gm-wrap -->

<script>
/* ── File select ── */
function handleFileSelect(input) {
    var file = input.files[0];
    if (!file) return;
    var strip = document.getElementById('filePreview');
    document.getElementById('fileName').textContent = file.name;
    var sz = file.size;
    document.getElementById('fileSize').textContent =
        sz >= 1048576 ? (sz/1048576).toFixed(1)+' MB' :
        sz >= 1024    ? (sz/1024).toFixed(1)+' KB' : sz+' B';
    strip.style.display = 'flex';
    var ti = document.getElementById('trackTitle');
    if (!ti.value.trim()) ti.value = file.name.replace(/\.[^.]+$/,'').replace(/[_-]+/g,' ').trim();
}
function clearFile() {
    document.getElementById('musicFile').value = '';
    document.getElementById('filePreview').style.display = 'none';
    document.getElementById('fileName').textContent = '';
    document.getElementById('fileSize').textContent = '';
}

/* ── Drag & drop ── */
var dz = document.getElementById('dropZone');
if (dz) {
    ['dragover','dragenter'].forEach(function(ev){ dz.addEventListener(ev, function(e){ e.preventDefault(); dz.classList.add('dragover'); }); });
    ['dragleave','dragend'].forEach(function(ev){   dz.addEventListener(ev, function(){ dz.classList.remove('dragover'); }); });
    dz.addEventListener('drop', function(e){
        e.preventDefault(); dz.classList.remove('dragover');
        var fi = document.getElementById('musicFile');
        fi.files = e.dataTransfer.files;
        handleFileSelect(fi);
    });
}

/* ── Audio preview ── */
var previewAudio = document.getElementById('previewAudio');
var currentPrevId = null;
function togglePreview(id, src) {
    if (currentPrevId === id && previewAudio && !previewAudio.paused) { stopPreview(); return; }
    stopPreview();
    currentPrevId = id;
    previewAudio.src = src;
    previewAudio.volume = 0.5;
    previewAudio.play().then(function(){
        var btn = document.getElementById('prev-'+id);
        var ico = document.getElementById('prev-icon-'+id);
        if (btn) btn.classList.add('playing');
        if (ico) ico.className = 'fas fa-pause';
    }).catch(function(err){ console.warn(err); });
}
function stopPreview() {
    if (previewAudio) { previewAudio.pause(); previewAudio.src=''; }
    document.querySelectorAll('.gm-btn-preview').forEach(function(b){ b.classList.remove('playing'); });
    document.querySelectorAll('[id^="prev-icon-"]').forEach(function(i){ i.className='fas fa-play'; });
    currentPrevId = null;
}
if (previewAudio) previewAudio.addEventListener('ended', stopPreview);

/* ── Rename ── */
function startRename(id) {
    var f = document.getElementById('rename-form-'+id);
    if (f) f.style.display='flex';
}
function cancelRename(id) {
    var f = document.getElementById('rename-form-'+id);
    if (f) f.style.display='none';
}

/* ── Delete confirm ── */
function confirmDelete(title) {
    return confirm('Delete "'+title+'"?\n\nThis will permanently remove the file.');
}
</script>

<?php require_once 'footer.php'; ?>
