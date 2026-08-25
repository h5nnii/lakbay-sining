<?php
/**
 * Account Pending / Rejected — Artist Portal
 * Shows admin messages and lets pending artists upload portfolio samples.
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Auth.php';
require_once __DIR__ . '/../models/ArtistPortal.php';

$auth = new Auth();
if (!$auth->verifySession()) {
    header('Location: ' . BASE_URL . 'artist-login.php'); exit;
}
if (!$auth->isArtist()) {
    header('Location: ' . BASE_URL . 'artist-login.php'); exit;
}

$db     = getDB();
$portal = new ArtistPortal();
$artist = $portal->ensureArtistRecord($_SESSION['user_id']);
$status = $artist['verification_status'] ?? 'Pending';

// If verified, go to full dashboard
if ($status === 'Verified') {
    header('Location: ' . BASE_URL . 'artist/dashboard.php'); exit;
}

$artistId   = (int)($artist['artist_id'] ?? 0);
$artistName = htmlspecialchars($_SESSION['full_name'] ?? 'Artist');
$uploadMsg  = null;
$uploadErr  = null;

// ── Handle portfolio upload from this page ────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload_portfolio') {
    @ini_set('upload_max_filesize', '20M');
    @ini_set('post_max_size', '25M');

    $uploadDir = __DIR__ . '/../assets/uploads/portfolios/';
    if (!is_dir($uploadDir)) { @mkdir($uploadDir, 0775, true); }

    $extAllowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $maxSz      = 20 * 1024 * 1024; // 20 MB
    $saved      = 0;
    $skipReasons = [];

    // Count existing samples
    $existingCount = 0;
    try {
        $ec = $db->prepare("SELECT COUNT(*) FROM tbl_artist_portfolios WHERE artist_id=?");
        $ec->execute([$artistId]);
        $existingCount = (int)$ec->fetchColumn();
    } catch (Exception $e) {
        $uploadErr = 'Database error: ' . $e->getMessage(); goto endUpload;
    }

    if (!$artistId) {
        $uploadErr = 'Artist account not found. Please sign out and sign back in.'; goto endUpload;
    }

    if (!isset($_FILES['portfolio_image']) || !is_array($_FILES['portfolio_image']['name'])) {
        $uploadErr = 'No file received by server. Please try again.'; goto endUpload;
    }

    $imgs   = $_FILES['portfolio_image'];
    $titles = $_POST['portfolio_title'] ?? [];

    foreach ($imgs['name'] as $i => $imgName) {
        if ($existingCount + $saved >= 5) break;

        $errCode = $imgs['error'][$i] ?? UPLOAD_ERR_NO_FILE;
        if ($errCode === UPLOAD_ERR_NO_FILE) { $skipReasons[] = 'No file selected'; continue; }
        if ($errCode === UPLOAD_ERR_INI_SIZE || $errCode === UPLOAD_ERR_FORM_SIZE) {
            $skipReasons[] = htmlspecialchars($imgName) . ' is too large for the server limit'; continue;
        }
        if ($errCode !== UPLOAD_ERR_OK) { $skipReasons[] = 'Upload error code ' . $errCode; continue; }
        if (empty($imgName)) { $skipReasons[] = 'Empty filename'; continue; }
        if (($imgs['size'][$i] ?? 0) > $maxSz) { $skipReasons[] = htmlspecialchars($imgName) . ' exceeds 20 MB'; continue; }

        $ext = strtolower(pathinfo($imgName, PATHINFO_EXTENSION));
        if (!in_array($ext, $extAllowed)) { $skipReasons[] = htmlspecialchars($imgName) . ' is not an allowed type (' . $ext . ')'; continue; }

        $title = trim($titles[$i] ?? '') ?: pathinfo($imgName, PATHINFO_FILENAME);
        $fname = 'port_' . bin2hex(random_bytes(8)) . '.' . $ext;

        if (@move_uploaded_file($imgs['tmp_name'][$i], $uploadDir . $fname)) {
            try {
                $db->prepare("INSERT INTO tbl_artist_portfolios (artist_id, image_path, title, sort_order) VALUES (?,?,?,?)")
                   ->execute([$artistId, 'assets/uploads/portfolios/' . $fname, $title, $existingCount + $saved]);
                $saved++;
            } catch (Exception $e) {
                @unlink($uploadDir . $fname);
                $skipReasons[] = 'DB error saving ' . htmlspecialchars($imgName) . ': ' . $e->getMessage();
            }
        } else {
            $skipReasons[] = 'Could not move ' . htmlspecialchars($imgName) . ' — check folder permissions';
        }
    }

    endUpload:
    if ($saved > 0) {
        $uploadMsg = $saved . ' portfolio sample' . ($saved > 1 ? 's' : '') . ' uploaded successfully!';
        try {
            $db->prepare("INSERT INTO tbl_audit_logs (administrator_id, action, module, details, timestamp) VALUES (?,?,?,?,NOW())")
               ->execute([0, 'Portfolio Updated', 'Artists Database',
                          $artistName . ' added ' . $saved . ' portfolio sample(s) while pending review.']);
        } catch (Exception $e) {}
    } elseif (!$uploadErr) {
        $uploadErr = 'No files were saved.'
            . (count($skipReasons) ? ' Reason(s): ' . implode('; ', $skipReasons) : ' Please select a JPG/PNG/GIF/WebP image and try again.');
    }
}

// ── Ensure info_response_at column exists ─────────────────────────────────────
try { $db->exec("ALTER TABLE tbl_artists ADD COLUMN IF NOT EXISTS info_response_at DATETIME NULL DEFAULT NULL"); } catch (Exception $e) {}

// ── Handle text info response ─────────────────────────────────────────────────
$respondMsg = null;
$respondErr = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'respond_info') {
    $newBio      = trim($_POST['bio']              ?? '');
    $newSpec     = trim($_POST['specialization']   ?? '');
    $newContact  = trim($_POST['contact']          ?? '');
    $genResponse = trim($_POST['general_response'] ?? '');
    if (!$newBio && !$newSpec && !$newContact && !$genResponse) {
        $respondErr = 'Please fill in at least one field before submitting your response.';
    } else {
        try {
            $upParts = []; $upVals = [];
            if ($newBio)     { $upParts[] = 'biography = ?';           $upVals[] = $newBio; }
            if ($newSpec)    { $upParts[] = 'specialization = ?';      $upVals[] = $newSpec; }
            if ($newContact) { $upParts[] = 'contact_information = ?'; $upVals[] = $newContact; }
            $upParts[] = 'info_response_at = NOW()';
            $upVals[]  = $artistId;
            $db->prepare("UPDATE tbl_artists SET " . implode(', ', $upParts) . " WHERE artist_id = ?")
               ->execute($upVals);
            if ($genResponse) {
                try {
                    $db->prepare("INSERT INTO tbl_audit_logs (administrator_id, action, module, details, timestamp) VALUES (0,?,?,?,NOW())")
                       ->execute(['Artist Info Response', 'Artists Database',
                                  $artistName . ' (ID:' . $artistId . ') submitted response: ' . mb_substr($genResponse, 0, 500)]);
                } catch (Exception $e) {}
            }
            $respondMsg = 'Response submitted! The administrator will review it shortly.';
            $artist     = $portal->ensureArtistRecord($_SESSION['user_id']);
        } catch (Exception $e) {
            $respondErr = 'Error saving your response: ' . $e->getMessage();
        }
    }
}

// ── Load admin messages & parse request type ──────────────────────────────────
$adminMessages = [];
$requestType   = null;   // null = admin hasn't sent a typed request yet
$latestNotifAt = null;
try {
    $nm = $db->prepare("SELECT notification_id, title, message, created_at, is_read
                        FROM tbl_notifications
                        WHERE user_id=? AND type='system'
                        ORDER BY created_at DESC LIMIT 10");
    $nm->execute([$_SESSION['user_id']]);
    $rawMsgs = $nm->fetchAll();
    foreach ($rawMsgs as $idx => $msg) {
        if (preg_match('/^\[TYPE:(text|images|both)\]\s*/i', $msg['message'], $m)) {
            if ($idx === 0) { $requestType = strtolower($m[1]); $latestNotifAt = $msg['created_at']; }
            $msg['message'] = preg_replace('/^\[TYPE:(text|images|both)\]\s*/i', '', $msg['message']);
        } elseif ($idx === 0) {
            $latestNotifAt = $msg['created_at'];
        }
        $adminMessages[] = $msg;
    }
    $db->prepare("UPDATE tbl_notifications SET is_read=1 WHERE user_id=? AND type='system'")->execute([$_SESSION['user_id']]);
} catch (Exception $e) {}

// Has the artist already responded to the latest info request?
$hasResponded = false;
if (!empty($adminMessages) && $requestType && !empty($artist['info_response_at'])) {
    $hasResponded = !$latestNotifAt || strtotime($artist['info_response_at']) >= strtotime($latestNotifAt);
}

// ── Load existing portfolio samples ───────────────────────────────────────────
$portfolioSamples = [];
try {
    $ps = $db->prepare("SELECT * FROM tbl_artist_portfolios WHERE artist_id=? ORDER BY sort_order ASC, portfolio_id ASC");
    $ps->execute([$artistId]);
    $portfolioSamples = $ps->fetchAll();
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account <?php echo $status === 'Rejected' ? 'Not Approved' : 'Pending Review'; ?> — Lakbay Sining</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous">
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;600;700&family=Lato:wght@300;400;700&family=Playfair+Display:ital,wght@0,400;0,600;1,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/artist.css">
    <style>
        body { min-height:100vh; background:var(--bg-page); padding:2rem 1rem; }
        .pnd-wrap { max-width:660px; margin:0 auto; }
        .pnd-card { background:#fff; border-radius:1rem; box-shadow:0 8px 40px rgba(92,64,51,0.15); overflow:hidden; margin-bottom:1.25rem; }

        /* Header */
        .pnd-head { background:linear-gradient(135deg,#5C4033,#7A5C4A); padding:2.5rem 2rem 3.2rem; text-align:center; position:relative; }
        .pnd-head::after { content:''; position:absolute; bottom:-1px; left:0; right:0; height:36px; background:#fff; border-radius:50% 50% 0 0; }
        .pnd-icon { width:80px; height:80px; border-radius:50%; border:3px solid; display:flex; align-items:center; justify-content:center; margin:0 auto 1rem; font-size:2rem; position:relative; z-index:1; }
        .pnd-icon.pending  { background:rgba(230,126,34,0.15); color:#E67E22; border-color:#E67E22; }
        .pnd-icon.rejected { background:rgba(192,57,43,0.12); color:#C0392B; border-color:#C0392B; }
        .pnd-head h2 { font-family:'Cinzel',serif; color:#C8A165; font-size:1.2rem; position:relative; z-index:1; margin-bottom:0.2rem; }
        .pnd-head p  { color:rgba(245,241,232,0.75); font-size:0.85rem; position:relative; z-index:1; }

        /* Body */
        .pnd-body { padding:1.75rem 1.5rem; }

        /* Admin message */
        .admin-msg { background:#EFF6FF; border:1.5px solid #BFDBFE; border-radius:0.6rem; padding:1rem 1.1rem; margin-bottom:1rem; }
        .admin-msg-header { display:flex; align-items:center; gap:0.5rem; font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:0.08em; color:#1E40AF; margin-bottom:0.4rem; }
        .admin-msg-text { font-size:0.88rem; color:#1E3A5F; line-height:1.6; }
        .admin-msg-time { font-size:0.7rem; color:#93C5FD; margin-top:0.3rem; }
        .admin-msg.unread { border-color:#3B82F6; background:#DBEAFE; }

        /* Steps */
        .step { display:flex; gap:1rem; margin-bottom:1rem; align-items:flex-start; }
        .step-num { width:30px; height:30px; border-radius:50%; background:#F5F0E8; color:#A07842; border:2px solid #C8A165; display:flex; align-items:center; justify-content:center; font-weight:700; font-size:0.8rem; flex-shrink:0; }
        .step-text { font-size:0.86rem; color:#7A5C4A; padding-top:0.3rem; line-height:1.55; }
        .step-text strong { color:#5C4033; }

        /* Portfolio grid */
        .port-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(140px,1fr)); gap:0.85rem; margin-bottom:1rem; }
        .port-thumb { border-radius:0.5rem; overflow:hidden; border:1.5px solid #EDE8DC; aspect-ratio:1; position:relative; background:#f5f1e8; }
        .port-thumb img { width:100%; height:100%; object-fit:cover; display:block; }
        .port-thumb-label { position:absolute; bottom:0; left:0; right:0; background:rgba(61,43,31,0.75); color:#fff; font-size:0.65rem; padding:0.3rem 0.5rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }

        /* Upload form */
        .upload-form { background:#FAFAF7; border:1.5px dashed #C8A165; border-radius:0.6rem; padding:1.25rem; }
        .upload-form label.file-label { display:block; font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:0.08em; color:#9A7E6B; margin-bottom:0.3rem; }
        .upload-form input[type=file] { width:100%; font-size:0.84rem; margin-bottom:0.75rem; }
        .upload-form input[type=text] { width:100%; padding:0.55rem 0.85rem; border:1.5px solid rgba(200,161,101,0.35); border-radius:0.4rem; font-size:0.84rem; color:#3D2B1F; margin-bottom:0.75rem; font-family:'Lato',sans-serif; }
        .upload-slot { background:#fff; border:1px solid #EDE8DC; border-radius:0.5rem; padding:0.85rem; margin-bottom:0.75rem; }
        .slot-num { font-size:0.7rem; font-weight:700; color:#9A7E6B; text-transform:uppercase; margin-bottom:0.5rem; }

        .btn-logout { display:inline-flex; align-items:center; gap:0.4rem; padding:0.55rem 1.2rem; background:#f5f1e8; color:#7A5C4A; border:1.5px solid #EDE8DC; border-radius:0.5rem; font-size:0.84rem; font-weight:700; cursor:pointer; text-decoration:none; transition:all 0.2s; }
        .btn-logout:hover { background:#EDE8DC; }
        .btn-gold { display:inline-flex; align-items:center; gap:0.4rem; padding:0.65rem 1.4rem; background:linear-gradient(135deg,#A07842,#C8A165); color:#fff; border:none; border-radius:0.5rem; font-size:0.88rem; font-weight:700; cursor:pointer; transition:opacity 0.2s; }
        .btn-gold:hover { opacity:0.88; }
        .alert-ok  { background:#DCFCE7; border:1px solid #BBF7D0; color:#166534; border-radius:0.5rem; padding:0.75rem 1rem; font-size:0.85rem; margin-bottom:1rem; }
        .alert-err { background:#FEE2E2; border:1px solid #FECACA; color:#991B1B; border-radius:0.5rem; padding:0.75rem 1rem; font-size:0.85rem; margin-bottom:1rem; }

        /* Info response form */
        .respond-section { background:#FAFAF7; border:1.5px solid #EDE8DC; border-radius:0.6rem; padding:1.25rem; margin-bottom:1rem; }
        .respond-section h4 { font-family:'Cinzel',serif; font-size:0.78rem; text-transform:uppercase; letter-spacing:0.1em; color:#5C4033; margin-bottom:0.85rem; display:flex; align-items:center; gap:0.4rem; }
        .respond-section .field-label { display:block; font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:0.08em; color:#9A7E6B; margin-bottom:0.3rem; }
        .respond-section input[type=text], .respond-section textarea { width:100%; padding:0.55rem 0.85rem; border:1.5px solid rgba(200,161,101,0.35); border-radius:0.4rem; font-size:0.84rem; color:#3D2B1F; font-family:'Lato',sans-serif; box-sizing:border-box; }
        .respond-section textarea { min-height:90px; resize:vertical; }
        .field-group { margin-bottom:0.75rem; }
        .submitted-status { background:#DCFCE7; border:1.5px solid #86EFAC; border-radius:0.6rem; padding:1.1rem 1.25rem; margin-bottom:1rem; display:flex; align-items:flex-start; gap:0.75rem; }
        .submitted-status i { color:#16A34A; font-size:1.3rem; flex-shrink:0; margin-top:0.1rem; }
        .submitted-status strong { display:block; color:#14532D; font-size:0.95rem; margin-bottom:0.2rem; }
        .submitted-status p { color:#166534; font-size:0.84rem; margin:0; }

        @media(max-width:480px){ .pnd-body{padding:1.25rem 1rem;} .port-grid{grid-template-columns:repeat(2,1fr);} }
    </style>
</head>
<body>
<div class="pnd-wrap">

    <!-- ── Main Card ─────────────────────────────────────────────────── -->
    <div class="pnd-card">
        <div class="pnd-head">
            <div class="pnd-icon <?php echo strtolower($status); ?>">
                <?php echo $status === 'Rejected'
                    ? '<i class="fas fa-xmark"></i>'
                    : '<i class="fas fa-hourglass-half"></i>'; ?>
            </div>
            <h2><?php echo $status === 'Rejected' ? 'Application Not Approved' : 'Account Under Review'; ?></h2>
            <p>Hello, <?php echo $artistName; ?></p>
        </div>

        <div class="pnd-body">

            <?php if ($uploadMsg): ?>
                <div class="alert-ok"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($uploadMsg); ?></div>
            <?php endif; ?>
            <?php if ($uploadErr): ?>
                <div class="alert-err"><i class="fas fa-triangle-exclamation"></i> <?php echo htmlspecialchars($uploadErr); ?></div>
            <?php endif; ?>

            <?php if ($status === 'Rejected'): ?>
                <!-- ── REJECTED ──────────────────────────────────────── -->
                <div class="alert-err" style="margin-bottom:1.25rem;">
                    <i class="fas fa-circle-exclamation"></i>
                    <strong> Your artist application was not approved.</strong><br>
                    You will be signed out and your account removed when you click Sign Out below.
                    You are welcome to apply again anytime.
                </div>

                <?php if (!empty($adminMessages)): ?>
                <p style="font-size:0.78rem;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:#9A7E6B;margin-bottom:0.5rem;">Message from Administrator</p>
                <?php foreach ($adminMessages as $msg): ?>
                    <div class="admin-msg">
                        <div class="admin-msg-header"><i class="fas fa-bullhorn"></i> Admin Note</div>
                        <div class="admin-msg-text"><?php echo nl2br(htmlspecialchars($msg['message'])); ?></div>
                        <div class="admin-msg-time"><?php echo date('F j, Y \a\t g:i a', strtotime($msg['created_at'])); ?></div>
                    </div>
                <?php endforeach; ?>
                <?php endif; ?>

                <div style="margin-top:1.5rem;">
                    <a href="<?php echo BASE_URL; ?>artist/logout.php?purge=1" class="btn-logout"
                       onclick="return confirm('Sign out? Your account will be removed so you can apply again if you wish.')">
                        <i class="fas fa-right-from-bracket"></i> Sign Out &amp; Remove Account
                    </a>
                </div>

            <?php else: ?>
                <!-- ── PENDING ───────────────────────────────────────── -->

                <?php if (!empty($adminMessages)): ?>
                <!-- Admin has sent a message — show it prominently -->
                <p style="font-size:0.78rem;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:#1E40AF;margin-bottom:0.5rem;">
                    <i class="fas fa-bell"></i> Message from Administrator
                </p>
                <?php foreach ($adminMessages as $msg): ?>
                    <div class="admin-msg <?php echo $msg['is_read'] ? '' : 'unread'; ?>">
                        <div class="admin-msg-header"><i class="fas fa-envelope-open-text"></i> <?php echo htmlspecialchars($msg['title']); ?></div>
                        <div class="admin-msg-text"><?php echo nl2br(htmlspecialchars($msg['message'])); ?></div>
                        <div class="admin-msg-time"><?php echo date('F j, Y \a\t g:i a', strtotime($msg['created_at'])); ?></div>
                    </div>
                <?php endforeach; ?>
                <hr style="border:none;border-top:1px solid #EDE8DC;margin:1.25rem 0;">

                <?php if ($respondMsg): ?>
                    <div class="alert-ok"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($respondMsg); ?></div>
                <?php endif; ?>
                <?php if ($respondErr): ?>
                    <div class="alert-err"><i class="fas fa-triangle-exclamation"></i> <?php echo htmlspecialchars($respondErr); ?></div>
                <?php endif; ?>

                <?php if ($hasResponded && !$respondMsg): ?>
                <!-- ── Already responded ─────────────────────────────── -->
                <div class="submitted-status">
                    <i class="fas fa-circle-check"></i>
                    <div>
                        <strong>Response Submitted</strong>
                        <p>Your information has been sent to the administrator. They will review it and get back to you shortly. No further action is needed for now.</p>
                    </div>
                </div>
                <!-- Show existing portfolio samples (read-only) -->
                <?php if (!empty($portfolioSamples)): ?>
                <p style="font-family:'Cinzel',serif;font-size:0.78rem;text-transform:uppercase;letter-spacing:0.1em;color:#5C4033;margin-bottom:0.75rem;">
                    <i class="fas fa-images" style="color:#C8A165;margin-right:0.4rem;"></i>
                    Submitted Portfolio <span style="font-family:'Lato',sans-serif;font-size:0.72rem;font-weight:400;text-transform:none;letter-spacing:0;color:#9A7E6B;">(<?php echo count($portfolioSamples); ?>/5)</span>
                </p>
                <div class="port-grid">
                    <?php foreach ($portfolioSamples as $p): ?>
                    <div class="port-thumb">
                        <?php $imgPath = __DIR__ . '/../' . ltrim($p['image_path'],'/'); ?>
                        <?php if (file_exists($imgPath)): ?>
                            <img src="<?php echo BASE_URL . htmlspecialchars($p['image_path']); ?>" alt="<?php echo htmlspecialchars($p['title']); ?>">
                        <?php else: ?>
                            <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:#C8A165;font-size:1.8rem;"><i class="fas fa-image"></i></div>
                        <?php endif; ?>
                        <div class="port-thumb-label"><?php echo htmlspecialchars($p['title']); ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <?php else: ?>
                <!-- ── Show response form(s) based on what admin requested ── -->

                <?php if ($requestType === 'text' || $requestType === 'both'): ?>
                <!-- Text / written info form -->
                <div class="respond-section">
                    <h4><i class="fas fa-pen-to-square" style="color:#C8A165;"></i> Provide Your Information</h4>
                    <form method="POST">
                        <input type="hidden" name="action" value="respond_info">
                        <div class="field-group">
                            <label class="field-label">Biography / About You</label>
                            <textarea name="bio" placeholder="Tell us about yourself as an artist — your background, experience, artistic style…"><?php echo htmlspecialchars($artist['biography'] ?? ''); ?></textarea>
                        </div>
                        <div class="field-group">
                            <label class="field-label">Specialization / Art Medium</label>
                            <input type="text" name="specialization" value="<?php echo htmlspecialchars($artist['specialization'] ?? ''); ?>" placeholder="e.g. Painting, Sculpture, Weaving…">
                        </div>
                        <div class="field-group">
                            <label class="field-label">Contact Information</label>
                            <input type="text" name="contact" value="<?php echo htmlspecialchars($artist['contact_information'] ?? ''); ?>" placeholder="Phone number or other contact details">
                        </div>
                        <div class="field-group">
                            <label class="field-label">Additional Response <span style="font-weight:400;text-transform:none;color:#B8A090;">(optional — answer any specific question from the admin)</span></label>
                            <textarea name="general_response" placeholder="Type your response here…" style="min-height:70px;"></textarea>
                        </div>
                        <button type="submit" class="btn-gold" style="width:100%;">
                            <i class="fas fa-paper-plane"></i> Submit Information
                        </button>
                    </form>
                </div>
                <?php endif; ?>

                <?php if (($requestType === 'images' || $requestType === 'both') && count($portfolioSamples) < 5): ?>
                <!-- Portfolio upload form -->
                <p style="font-family:'Cinzel',serif;font-size:0.8rem;text-transform:uppercase;letter-spacing:0.1em;color:#5C4033;margin-bottom:0.85rem;">
                    <i class="fas fa-images" style="color:#C8A165;margin-right:0.4rem;"></i>
                    Your Portfolio Samples
                    <span style="font-family:'Lato',sans-serif;font-size:0.72rem;font-weight:400;text-transform:none;letter-spacing:0;color:#9A7E6B;margin-left:0.5rem;"><?php echo count($portfolioSamples); ?>/5 submitted</span>
                </p>
                <?php if (!empty($portfolioSamples)): ?>
                <div class="port-grid" style="margin-bottom:0.85rem;">
                    <?php foreach ($portfolioSamples as $p): ?>
                    <div class="port-thumb">
                        <?php $imgPath = __DIR__ . '/../' . ltrim($p['image_path'],'/'); ?>
                        <?php if (file_exists($imgPath)): ?>
                            <img src="<?php echo BASE_URL . htmlspecialchars($p['image_path']); ?>" alt="<?php echo htmlspecialchars($p['title']); ?>">
                        <?php else: ?>
                            <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:#C8A165;font-size:1.8rem;"><i class="fas fa-image"></i></div>
                        <?php endif; ?>
                        <div class="port-thumb-label"><?php echo htmlspecialchars($p['title']); ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                <form method="POST" enctype="multipart/form-data" id="portForm">
                    <input type="hidden" name="action" value="upload_portfolio">
                    <div class="upload-form">
                        <p style="font-size:0.82rem;color:#7A5C4A;margin-bottom:0.85rem;">
                            <i class="fas fa-cloud-arrow-up" style="color:#C8A165;margin-right:0.3rem;"></i>
                            <?php echo empty($portfolioSamples) ? 'Upload your artwork samples:' : 'Add more samples (up to ' . (5 - count($portfolioSamples)) . ' more):'; ?>
                        </p>
                        <div id="uploadSlots">
                            <div class="upload-slot">
                                <div class="slot-num"><i class="fas fa-image"></i> Sample 1</div>
                                <input type="file" name="portfolio_image[]" accept="image/jpeg,image/png,image/gif,image/webp" style="margin-bottom:0.4rem;">
                                <input type="text" name="portfolio_title[]" placeholder="Artwork title (optional)">
                            </div>
                        </div>
                        <?php if ((5 - count($portfolioSamples)) > 1): ?>
                        <button type="button" onclick="addSlot()" id="btnAddSlot"
                                style="background:none;border:1.5px dashed rgba(200,161,101,0.5);border-radius:0.4rem;width:100%;padding:0.5rem;color:#A07842;font-size:0.8rem;font-weight:700;cursor:pointer;margin-bottom:0.85rem;">
                            <i class="fas fa-plus"></i> Add Another Sample
                        </button>
                        <?php endif; ?>
                        <button type="submit" class="btn-gold" style="width:100%;">
                            <i class="fas fa-cloud-arrow-up"></i> Upload Samples
                        </button>
                        <p style="font-size:0.72rem;color:#B8A090;text-align:center;margin-top:0.5rem;">JPG, PNG, GIF or WebP &middot; Max 20 MB each</p>
                    </div>
                </form>
                <?php elseif (($requestType === 'images' || $requestType === 'both') && count($portfolioSamples) >= 5): ?>
                <!-- Already has 5 samples -->
                <p style="font-family:'Cinzel',serif;font-size:0.8rem;text-transform:uppercase;letter-spacing:0.1em;color:#5C4033;margin-bottom:0.75rem;">
                    <i class="fas fa-images" style="color:#C8A165;margin-right:0.4rem;"></i>
                    Your Portfolio Samples <span style="font-family:'Lato',sans-serif;font-weight:400;text-transform:none;letter-spacing:0;color:#9A7E6B;">(5/5 — full)</span>
                </p>
                <div class="port-grid">
                    <?php foreach ($portfolioSamples as $p): ?>
                    <div class="port-thumb">
                        <?php $imgPath = __DIR__ . '/../' . ltrim($p['image_path'],'/'); ?>
                        <?php if (file_exists($imgPath)): ?>
                            <img src="<?php echo BASE_URL . htmlspecialchars($p['image_path']); ?>" alt="<?php echo htmlspecialchars($p['title']); ?>">
                        <?php else: ?>
                            <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:#C8A165;font-size:1.8rem;"><i class="fas fa-image"></i></div>
                        <?php endif; ?>
                        <div class="port-thumb-label"><?php echo htmlspecialchars($p['title']); ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <?php endif; /* hasResponded */ ?>

                <?php else: ?>
                <!-- No admin message yet — show normal status steps -->
                <div style="background:#FEF9EC;border:1.5px solid #F5D87A;border-radius:0.5rem;padding:0.85rem 1rem;margin-bottom:1.25rem;font-size:0.86rem;color:#7A5C4A;">
                    <i class="fas fa-circle-info" style="color:#C8A165;margin-right:0.4rem;"></i>
                    <strong>Your account has been submitted for review.</strong>
                    Our administrators will verify your information shortly.
                </div>
                <div class="step"><div class="step-num">1</div><div class="step-text"><strong>Admin Review</strong> — Our team checks your registration details and verifies you are a local artist from San Juan, Batangas.</div></div>
                <div class="step"><div class="step-num">2</div><div class="step-text"><strong>Verification</strong> — Once verified, your account will be activated and you'll get full access to the Artist Portal.</div></div>
                <div class="step"><div class="step-num">3</div><div class="step-text"><strong>Start Uploading</strong> — Share your artworks, manage your portfolio, and join cultural events.</div></div>
                <p style="font-size:0.78rem;color:#9A7E6B;margin-top:0.75rem;">This usually takes 1–3 business days.</p>
                <hr style="border:none;border-top:1px solid #EDE8DC;margin:1.25rem 0;">

                <!-- ── Portfolio samples (optional supplement while waiting) ── -->
                <p style="font-family:'Cinzel',serif;font-size:0.8rem;text-transform:uppercase;letter-spacing:0.1em;color:#5C4033;margin-bottom:0.85rem;">
                    <i class="fas fa-images" style="color:#C8A165;margin-right:0.4rem;"></i>
                    Your Portfolio Samples
                    <span style="font-family:'Lato',sans-serif;font-size:0.72rem;font-weight:400;text-transform:none;letter-spacing:0;color:#9A7E6B;margin-left:0.5rem;"><?php echo count($portfolioSamples); ?>/5 submitted</span>
                </p>
                <?php if (!empty($portfolioSamples)): ?>
                <div class="port-grid">
                    <?php foreach ($portfolioSamples as $p): ?>
                    <div class="port-thumb">
                        <?php $imgPath = __DIR__ . '/../' . ltrim($p['image_path'],'/'); ?>
                        <?php if (file_exists($imgPath)): ?>
                            <img src="<?php echo BASE_URL . htmlspecialchars($p['image_path']); ?>" alt="<?php echo htmlspecialchars($p['title']); ?>">
                        <?php else: ?>
                            <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:#C8A165;font-size:1.8rem;"><i class="fas fa-image"></i></div>
                        <?php endif; ?>
                        <div class="port-thumb-label"><?php echo htmlspecialchars($p['title']); ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <p style="font-size:0.84rem;color:#B8A090;font-style:italic;margin-bottom:0.85rem;">No portfolio samples yet.</p>
                <?php endif; ?>
                <?php if (count($portfolioSamples) < 5): ?>
                <form method="POST" enctype="multipart/form-data" id="portForm">
                    <input type="hidden" name="action" value="upload_portfolio">
                    <div class="upload-form">
                        <p style="font-size:0.82rem;color:#7A5C4A;margin-bottom:0.85rem;">
                            <i class="fas fa-cloud-arrow-up" style="color:#C8A165;margin-right:0.3rem;"></i>
                            <?php echo empty($portfolioSamples) ? 'Add your artwork samples to support your application:' : 'Add more samples (up to ' . (5 - count($portfolioSamples)) . ' more):'; ?>
                        </p>
                        <div id="uploadSlots">
                            <div class="upload-slot">
                                <div class="slot-num"><i class="fas fa-image"></i> Sample 1</div>
                                <input type="file" name="portfolio_image[]" accept="image/jpeg,image/png,image/gif,image/webp" style="margin-bottom:0.4rem;">
                                <input type="text" name="portfolio_title[]" placeholder="Artwork title (optional)">
                            </div>
                        </div>
                        <?php if ((5 - count($portfolioSamples)) > 1): ?>
                        <button type="button" onclick="addSlot()" id="btnAddSlot"
                                style="background:none;border:1.5px dashed rgba(200,161,101,0.5);border-radius:0.4rem;width:100%;padding:0.5rem;color:#A07842;font-size:0.8rem;font-weight:700;cursor:pointer;margin-bottom:0.85rem;">
                            <i class="fas fa-plus"></i> Add Another Sample
                        </button>
                        <?php endif; ?>
                        <button type="submit" class="btn-gold" style="width:100%;">
                            <i class="fas fa-cloud-arrow-up"></i> Upload Samples
                        </button>
                        <p style="font-size:0.72rem;color:#B8A090;text-align:center;margin-top:0.5rem;">JPG, PNG, GIF or WebP &middot; Max 20 MB each</p>
                    </div>
                </form>
                <?php endif; ?>
                <?php endif; /* adminMessages */ ?>

                <div style="margin-top:1.5rem;display:flex;gap:0.75rem;flex-wrap:wrap;">
                    <a href="<?php echo BASE_URL; ?>artist/logout.php" class="btn-logout"
                       onclick="return confirm('Sign out?')">
                        <i class="fas fa-right-from-bracket"></i> Sign Out
                    </a>
                    <a href="<?php echo BASE_URL; ?>artist/settings.php" class="btn-logout">
                        <i class="fas fa-gear"></i> Account Settings
                    </a>
                </div>
            <?php endif; ?>

        </div>
    </div>

    <p style="text-align:center;font-size:0.72rem;color:#9A7E6B;">
        <i class="fas fa-palette"></i> Lakbay Sining Cultural Art Hub &mdash; San Juan, Batangas
    </p>
</div>

<script>
var slotCount = 1;
var maxSlots  = <?php echo max(1, 5 - count($portfolioSamples)); ?>;

function addSlot() {
    if (slotCount >= maxSlots) return;
    slotCount++;
    var div = document.createElement('div');
    div.className = 'upload-slot';
    div.innerHTML =
        '<div class="slot-num"><i class="fas fa-image"></i> Sample ' + slotCount + '</div>' +
        '<input type="file" name="portfolio_image[]" accept="image/jpeg,image/png,image/gif,image/webp" style="margin-bottom:0.4rem;">' +
        '<input type="text" name="portfolio_title[]" placeholder="Artwork title (optional)">';
    document.getElementById('uploadSlots').appendChild(div);
    if (slotCount >= maxSlots) {
        document.getElementById('btnAddSlot').style.display = 'none';
    }
}
</script>
</body>
</html>
