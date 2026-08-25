<?php
/**
 * Review Artist Application — Super Admin Portal
 */
$pageTitle = 'Review Application';
require_once 'header.php';
require_once __DIR__ . '/../models/AuditLog.php';
require_once __DIR__ . '/../models/ArtistPortal.php';

$db       = getDB();
$auditLog = new AuditLog();
$artistId = (int)($_GET['id'] ?? 0);

if (!$artistId) { header('Location: artists.php'); exit; }

// Load artist + user info
$stmt = $db->prepare("
    SELECT ar.artist_id, ar.user_id, ar.biography, ar.contact_information,
           ar.verification_status, ar.registration_date, ar.specialization,
           ar.phone, ar.profile_image AS artist_profile_image,
           ar.rejection_notes, ar.years_experience,
           ar.facebook_url, ar.instagram_url, ar.website, ar.messenger_url,
           u.full_name, u.email, u.status AS user_status, u.created_at AS account_created,
           u.profile_image AS user_profile_image
    FROM tbl_artists ar
    JOIN tbl_users u ON ar.user_id = u.user_id
    WHERE ar.artist_id = ?
");
$stmt->execute([$artistId]);
$artist = $stmt->fetch();

if (!$artist) {
    echo '<div class="alert alert-danger"><div class="alert-icon"><i class="fas fa-triangle-exclamation"></i></div><div class="alert-body">Artist not found.</div></div>';
    require_once 'footer.php'; exit;
}

// Load portfolio items
$portfolio = [];
try {
    $pStmt = $db->prepare("SELECT * FROM tbl_artist_portfolios WHERE artist_id = ? ORDER BY sort_order ASC, portfolio_id ASC");
    $pStmt->execute([$artistId]);
    $portfolio = $pStmt->fetchAll();
} catch (Exception $e) {}

$message = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'approve') {
        $db->prepare("UPDATE tbl_artists SET verification_status = 'Verified' WHERE artist_id = ?")
           ->execute([$artistId]);
        try {
            ArtistPortal::createNotification(
                $artist['user_id'],
                'Application Approved!',
                'Congratulations! Your artist application has been approved. You now have full access to the Artist Portal — you can upload artworks, manage your portfolio, and participate in events.',
                'system', $artistId
            );
        } catch (Exception $e) {}
        $auditLog->logAction('Approved Artist', 'Artists Database', 'Approved: ' . $artist['full_name'] . ' (ID:' . $artistId . ')');
        $artist['verification_status'] = 'Verified';
        $message = ['type' => 'success', 'text' => htmlspecialchars($artist['full_name']) . '\'s application has been approved. They now have full access to the Artist Portal.'];

    } elseif ($action === 'reject') {
        $notes = trim($_POST['rejection_notes'] ?? '');
        $db->prepare("UPDATE tbl_artists SET verification_status = 'Rejected', rejection_notes = ? WHERE artist_id = ?")
           ->execute([$notes ?: null, $artistId]);
        try {
            $nm = 'Your artist application was not approved at this time.';
            if ($notes) $nm .= ' Administrator note: ' . $notes;
            $nm .= ' You may contact us for further assistance.';
            ArtistPortal::createNotification($artist['user_id'], 'Application Update', $nm, 'system', $artistId);
        } catch (Exception $e) {}
        $auditLog->logAction('Rejected Artist', 'Artists Database', 'Rejected: ' . $artist['full_name'] . ' (ID:' . $artistId . ')' . ($notes ? ' | Notes: ' . $notes : ''));
        $artist['verification_status'] = 'Rejected';
        $artist['rejection_notes'] = $notes;
        $message = ['type' => 'warning', 'text' => 'Application rejected. The applicant has been notified.'];

    } elseif ($action === 'request_info') {
        $infoMsg = trim($_POST['info_request'] ?? '');
        $reqType = in_array($_POST['request_type'] ?? '', ['text','images','both']) ? $_POST['request_type'] : 'both';
        if (!$infoMsg) $infoMsg = 'The administrator has reviewed your application and requires additional information. Please provide the details requested below.';
        $encoded = '[TYPE:' . $reqType . '] ' . $infoMsg;
        // Ensure the response-tracking column exists, then reset it so artist knows a new request was sent
        try { $db->exec("ALTER TABLE tbl_artists ADD COLUMN IF NOT EXISTS info_response_at DATETIME NULL DEFAULT NULL"); } catch (Exception $e) {}
        try { $db->prepare("UPDATE tbl_artists SET info_response_at=NULL WHERE artist_id=?")->execute([$artistId]); } catch (Exception $e) {}
        try {
            ArtistPortal::createNotification($artist['user_id'], 'Additional Information Required', $encoded, 'system', $artistId);
        } catch (Exception $e) {}
        $auditLog->logAction('Requested Info', 'Artists Database', 'Info requested from ' . $artist['full_name'] . ' (ID:' . $artistId . ') | Type: ' . $reqType);
        $message = ['type' => 'info', 'text' => 'Request sent to ' . htmlspecialchars($artist['full_name']) . '.'];
    }
}

// Derived display values
$vs         = $artist['verification_status'];
$profileImg = $artist['artist_profile_image'] ?: $artist['user_profile_image'];
$hasImg     = $profileImg && file_exists(__DIR__ . '/../' . ltrim($profileImg, '/'));
$initials   = strtoupper(substr($artist['full_name'], 0, 1));
$vsCls      = $vs === 'Verified' ? 'badge-success' : ($vs === 'Pending' ? 'badge-warning' : 'badge-danger');
$vsIco      = $vs === 'Verified' ? 'fa-check-circle' : ($vs === 'Pending' ? 'fa-hourglass-half' : 'fa-xmark-circle');
?>

<style>
.ra-breadcrumb { font-size:0.78rem; color:var(--wood-medium); margin-bottom:1.1rem; display:flex; align-items:center; gap:0.4rem; }
.ra-breadcrumb a { color:var(--gold-dark); text-decoration:none; }
.ra-breadcrumb a:hover { text-decoration:underline; }

.ra-profile-card {
    display:flex; align-items:flex-start; gap:1.5rem; flex-wrap:wrap;
    background:linear-gradient(135deg,#5C4033,#7A5C4A);
    border-radius:1rem; padding:1.75rem 2rem; margin-bottom:1.5rem;
    box-shadow:0 8px 30px rgba(92,64,51,0.2);
}
.ra-avatar {
    width:90px; height:90px; border-radius:50%; flex-shrink:0;
    border:3px solid rgba(200,161,101,0.6); overflow:hidden;
    background:linear-gradient(135deg,#3D2B1F,#C8A165);
    display:flex; align-items:center; justify-content:center;
    font-size:2.2rem; font-weight:700; color:#fff;
}
.ra-avatar img { width:100%; height:100%; object-fit:cover; }
.ra-profile-info { flex:1; min-width:220px; }
.ra-name { font-family:'Cinzel',serif; font-size:1.4rem; font-weight:700; color:#fff; margin-bottom:0.3rem; }
.ra-email { font-size:0.85rem; color:rgba(245,241,232,0.75); margin-bottom:0.6rem; }
.ra-meta { display:flex; gap:0.75rem; flex-wrap:wrap; margin-top:0.5rem; }
.ra-meta-item { font-size:0.78rem; color:rgba(245,241,232,0.7); display:flex; align-items:center; gap:0.35rem; }
.ra-meta-item i { color:#C8A165; font-size:0.72rem; }

.ra-section { margin-bottom:1.5rem; }
.ra-section-title {
    font-family:'Cinzel',serif; font-size:0.77rem; font-weight:700;
    text-transform:uppercase; letter-spacing:0.15em; color:var(--gold-dark);
    padding-bottom:0.5rem; border-bottom:2px solid rgba(200,161,101,0.25);
    margin-bottom:1rem; display:flex; align-items:center; gap:0.5rem;
}

.ra-info-grid { display:grid; grid-template-columns:1fr 1fr; gap:0.75rem; }
.ra-info-item { background:#faf7f2; border:1px solid #EDE8DC; border-radius:0.5rem; padding:0.75rem 1rem; }
.ra-info-label { font-size:0.68rem; font-weight:700; text-transform:uppercase; letter-spacing:0.1em; color:#9A7E6B; margin-bottom:0.25rem; }
.ra-info-value { font-size:0.88rem; color:var(--wood-dark); word-break:break-word; }
.ra-info-empty { color:#B8A090; font-style:italic; }

.ra-bio-box { background:#faf7f2; border:1px solid #EDE8DC; border-radius:0.5rem; padding:1rem 1.1rem; font-size:0.88rem; color:var(--wood-dark); line-height:1.65; }
.ra-bio-empty { color:#B8A090; font-style:italic; }

.port-gallery { display:grid; grid-template-columns:repeat(auto-fill,minmax(200px,1fr)); gap:1.25rem; }
.port-card { background:#fff; border:1.5px solid #EDE8DC; border-radius:0.75rem; overflow:hidden; box-shadow:0 2px 10px rgba(0,0,0,0.06); }
.port-card-thumb { position:relative; display:block; cursor:zoom-in; width:100%; padding:0; border:none; background:none; outline:none; }
.port-card-thumb:hover .port-zoom-hint { opacity:1; }
.port-zoom-hint { position:absolute; top:0; right:0; bottom:0; left:0; background:rgba(0,0,0,0.32); display:flex; align-items:center; justify-content:center; color:#fff; font-size:0.8rem; font-weight:600; letter-spacing:0.03em; gap:0.4rem; opacity:0; transition:opacity 0.18s ease; border-radius:0; pointer-events:none; }
.port-card-img { width:100%; aspect-ratio:4/3; object-fit:cover; background:#f5f1e8; display:block; transition:transform 0.18s ease; }
.port-card-thumb:hover .port-card-img { transform:scale(1.04); }
.port-card-img-placeholder { width:100%; aspect-ratio:4/3; background:linear-gradient(135deg,#EDE8DC,#f5f1e8); display:flex; align-items:center; justify-content:center; color:#C8A165; font-size:2.5rem; }
.port-card-body { padding:0.85rem 1rem; }
.port-card-title { font-weight:700; font-size:0.88rem; color:var(--wood-dark); margin-bottom:0.3rem; }
.port-card-meta { font-size:0.75rem; color:#9A7E6B; margin-bottom:0.3rem; }
.port-card-desc { font-size:0.78rem; color:#7A5C4A; line-height:1.5; }

/* ── Lightbox ──────────────────────────────────────────────── */
#lb-overlay { display:none; position:fixed; top:0; right:0; bottom:0; left:0; z-index:9999; background:rgba(0,0,0,0.88); align-items:center; justify-content:center; flex-direction:column; gap:0.75rem; padding:1.5rem; }
#lb-overlay.open { display:flex; }
#lb-img { max-width:90vw; max-height:82vh; object-fit:contain; border-radius:0.5rem; box-shadow:0 8px 48px rgba(0,0,0,0.6); }
#lb-caption { color:#e8d9c4; font-size:0.88rem; text-align:center; font-style:italic; max-width:80vw; }
#lb-close { position:fixed; top:1rem; right:1.25rem; background:rgba(255,255,255,0.12); border:none; color:#fff; font-size:1.5rem; width:2.5rem; height:2.5rem; border-radius:50%; cursor:pointer; display:flex; align-items:center; justify-content:center; transition:background 0.15s; }
#lb-close:hover { background:rgba(255,255,255,0.25); }
#lb-counter { color:#b8a090; font-size:0.78rem; }
#lb-prev, #lb-next { position:fixed; top:50%; transform:translateY(-50%); background:rgba(255,255,255,0.12); border:none; color:#fff; font-size:1.4rem; width:2.8rem; height:2.8rem; border-radius:50%; cursor:pointer; display:flex; align-items:center; justify-content:center; transition:background 0.15s; }
#lb-prev { left:1rem; } #lb-next { right:1rem; }
#lb-prev:hover, #lb-next:hover { background:rgba(255,255,255,0.28); }
#lb-prev:disabled, #lb-next:disabled { opacity:0.25; cursor:default; }

.ra-action-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(240px,1fr)); gap:1.25rem; margin-top:0.5rem; }
.ra-action-card { border-radius:0.75rem; border:2px solid; padding:1.25rem; }
.ra-action-card.approve { border-color:rgba(34,197,94,0.35); background:rgba(34,197,94,0.04); }
.ra-action-card.reject  { border-color:rgba(192,57,43,0.3);  background:rgba(192,57,43,0.04); }
.ra-action-card.request { border-color:rgba(26,82,118,0.3);  background:rgba(26,82,118,0.04); }
.ra-action-title { font-family:'Cinzel',serif; font-size:0.8rem; font-weight:700; letter-spacing:0.06em; margin-bottom:0.5rem; display:flex; align-items:center; gap:0.5rem; }
.ra-action-card.approve .ra-action-title { color:var(--success); }
.ra-action-card.reject  .ra-action-title { color:var(--danger); }
.ra-action-card.request .ra-action-title { color:#1a5276; }
.ra-action-desc { font-size:0.78rem; color:#9A7E6B; line-height:1.5; margin-bottom:1rem; }
.ra-textarea { width:100%; padding:0.6rem 0.85rem; border:1.5px solid rgba(200,161,101,0.3); border-radius:0.5rem; font-family:'Lato',sans-serif; font-size:0.84rem; resize:vertical; min-height:80px; color:var(--wood-dark); background:#fff; outline:none; transition:border-color 0.2s; }
.ra-textarea:focus { border-color:var(--gold); }
.ra-expand-btn { background:none; border:none; font-size:0.78rem; font-weight:700; cursor:pointer; display:flex; align-items:center; gap:0.3rem; padding:0.3rem 0; transition:opacity 0.2s; }
.ra-action-card.reject  .ra-expand-btn { color:var(--danger); }
.ra-action-card.request .ra-expand-btn { color:#1a5276; }
.ra-expand-panel { overflow:hidden; max-height:0; transition:max-height 0.4s ease; }
.ra-expand-panel.open { max-height:700px; }

.ra-status-resolved { background:#faf7f2; border:1.5px solid #EDE8DC; border-radius:0.75rem; padding:1.5rem; text-align:center; }
.ra-status-resolved i { font-size:2.5rem; margin-bottom:0.75rem; display:block; }

@media(max-width:640px){ .ra-info-grid{grid-template-columns:1fr;} .ra-profile-card{flex-direction:column;} .ra-avatar{width:72px;height:72px;font-size:1.8rem;} }
</style>

<!-- Breadcrumb -->
<div class="ra-breadcrumb">
    <a href="artists.php"><i class="fas fa-palette"></i> Artists Database</a>
    <i class="fas fa-chevron-right" style="font-size:0.6rem;opacity:0.5;"></i>
    <span>Review Application</span>
</div>

<!-- Page title -->
<div class="page-header" style="margin-bottom:1.25rem;">
    <div>
        <h1 class="page-title"><i class="fas fa-folder-open"></i> Review Artist Application</h1>
        <p class="page-subtitle">Evaluate the applicant's profile and portfolio before making a decision</p>
    </div>
    <a href="artists.php?filter=Pending" class="btn btn-secondary btn-sm">
        <i class="fas fa-arrow-left"></i> Back to Artists
    </a>
</div>

<?php if ($message): ?>
<div class="alert alert-<?php echo $message['type']; ?>" style="margin-bottom:1.5rem;">
    <div class="alert-icon">
        <?php if ($message['type'] === 'success') echo '<i class="fas fa-check-circle"></i>';
        elseif ($message['type'] === 'warning')   echo '<i class="fas fa-triangle-exclamation"></i>';
        else                                       echo '<i class="fas fa-circle-info"></i>'; ?>
    </div>
    <div class="alert-body"><?php echo $message['text']; ?></div>
</div>
<?php endif; ?>

<!-- ═══════════════════════════════════════════════════
     APPLICANT PROFILE HEADER
     ═══════════════════════════════════════════════════ -->
<div class="ra-profile-card">
    <div class="ra-avatar">
        <?php if ($hasImg): ?>
            <img src="<?php echo BASE_URL . ltrim(htmlspecialchars($profileImg), '/'); ?>" alt="<?php echo htmlspecialchars($artist['full_name']); ?>">
        <?php else: ?>
            <?php echo $initials; ?>
        <?php endif; ?>
    </div>
    <div class="ra-profile-info">
        <div class="ra-name"><?php echo htmlspecialchars($artist['full_name']); ?></div>
        <div class="ra-email"><i class="fas fa-envelope" style="color:#C8A165;margin-right:0.35rem;"></i><?php echo htmlspecialchars($artist['email']); ?></div>
        <span class="badge <?php echo $vsCls; ?>" style="font-size:0.72rem;">
            <i class="fas <?php echo $vsIco; ?>"></i> <?php echo htmlspecialchars($vs); ?>
        </span>
        <div class="ra-meta">
            <span class="ra-meta-item"><i class="fas fa-calendar-days"></i> Applied <?php echo date('F j, Y', strtotime($artist['registration_date'])); ?></span>
            <?php if (!empty($artist['specialization'])): ?>
                <span class="ra-meta-item"><i class="fas fa-paintbrush"></i> <?php echo htmlspecialchars($artist['specialization']); ?></span>
            <?php endif; ?>
            <?php if (!empty($artist['years_experience'])): ?>
                <span class="ra-meta-item"><i class="fas fa-star"></i> <?php echo (int)$artist['years_experience']; ?> years experience</span>
            <?php endif; ?>
        </div>
    </div>
    <div style="display:flex;flex-direction:column;gap:0.5rem;align-self:flex-start;">
        <span style="font-size:0.72rem;color:rgba(245,241,232,0.55);text-align:right;">Artist ID</span>
        <span style="font-family:'Cinzel',serif;font-size:1.1rem;font-weight:700;color:#C8A165;">#<?php echo $artistId; ?></span>
    </div>
</div>

<div class="card">
<div class="card-body">

    <!-- ═══════════════════════════════════════════════════
         APPLICANT INFORMATION
         ═══════════════════════════════════════════════════ -->
    <div class="ra-section">
        <div class="ra-section-title"><i class="fas fa-user"></i> Applicant Information</div>
        <div class="ra-info-grid">
            <div class="ra-info-item">
                <div class="ra-info-label"><i class="fas fa-envelope" style="margin-right:0.3rem;"></i>Email Address</div>
                <div class="ra-info-value"><?php echo htmlspecialchars($artist['email']); ?></div>
            </div>
            <div class="ra-info-item">
                <div class="ra-info-label"><i class="fas fa-phone" style="margin-right:0.3rem;"></i>Phone / Contact</div>
                <div class="ra-info-value">
                    <?php echo !empty($artist['phone']) ? htmlspecialchars($artist['phone'])
                                : (!empty($artist['contact_information']) ? htmlspecialchars($artist['contact_information'])
                                : '<span class="ra-info-empty">Not provided</span>'); ?>
                </div>
            </div>
            <div class="ra-info-item">
                <div class="ra-info-label"><i class="fas fa-paintbrush" style="margin-right:0.3rem;"></i>Artistic Specialization</div>
                <div class="ra-info-value">
                    <?php echo !empty($artist['specialization']) ? htmlspecialchars($artist['specialization']) : '<span class="ra-info-empty">Not specified</span>'; ?>
                </div>
            </div>
            <div class="ra-info-item">
                <div class="ra-info-label"><i class="fas fa-calendar" style="margin-right:0.3rem;"></i>Date Applied</div>
                <div class="ra-info-value"><?php echo date('F j, Y \a\t g:i a', strtotime($artist['registration_date'])); ?></div>
            </div>
            <?php if (!empty($artist['website'])): ?>
            <div class="ra-info-item">
                <div class="ra-info-label"><i class="fas fa-globe" style="margin-right:0.3rem;"></i>Website</div>
                <div class="ra-info-value"><a href="<?php echo htmlspecialchars($artist['website']); ?>" target="_blank" rel="noopener" style="color:var(--gold-dark);"><?php echo htmlspecialchars($artist['website']); ?></a></div>
            </div>
            <?php endif; ?>
            <?php if (!empty($artist['facebook_url']) || !empty($artist['instagram_url']) || !empty($artist['messenger_url'])): ?>
            <div class="ra-info-item">
                <div class="ra-info-label"><i class="fas fa-share-nodes" style="margin-right:0.3rem;"></i>Social / Messenger</div>
                <div class="ra-info-value" style="display:flex;gap:0.6rem;flex-wrap:wrap;">
                    <?php if (!empty($artist['facebook_url'])): ?>
                        <a href="<?php echo htmlspecialchars($artist['facebook_url']); ?>" target="_blank" rel="noopener" style="color:#1877F2;"><i class="fab fa-facebook-f"></i> Facebook</a>
                    <?php endif; ?>
                    <?php if (!empty($artist['instagram_url'])): ?>
                        <a href="<?php echo htmlspecialchars($artist['instagram_url']); ?>" target="_blank" rel="noopener" style="color:#E1306C;"><i class="fab fa-instagram"></i> Instagram</a>
                    <?php endif; ?>
                    <?php if (!empty($artist['messenger_url'])): ?>
                        <a href="<?php echo htmlspecialchars($artist['messenger_url']); ?>" target="_blank" rel="noopener" style="color:#0099FF;"><i class="fab fa-facebook-messenger"></i> Messenger</a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════
         BIOGRAPHY
         ═══════════════════════════════════════════════════ -->
    <div class="ra-section">
        <div class="ra-section-title"><i class="fas fa-align-left"></i> Biography</div>
        <div class="ra-bio-box">
            <?php if (!empty($artist['biography'])): ?>
                <?php echo nl2br(htmlspecialchars($artist['biography'])); ?>
            <?php else: ?>
                <span class="ra-bio-empty">No biography provided.</span>
            <?php endif; ?>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════
         PORTFOLIO SUBMISSION
         ═══════════════════════════════════════════════════ -->
    <div class="ra-section">
        <div class="ra-section-title">
            <i class="fas fa-images"></i> Portfolio Submission
            <span style="font-family:'Lato',sans-serif;font-size:0.72rem;font-weight:400;letter-spacing:0;text-transform:none;color:#9A7E6B;margin-left:0.25rem;"><?php echo count($portfolio); ?> sample<?php echo count($portfolio) !== 1 ? 's' : ''; ?> submitted &nbsp;&mdash;&nbsp; For evaluation only, not publicly displayed</span>
        </div>

        <?php if (empty($portfolio)): ?>
            <div style="background:#faf7f2;border:1.5px dashed #EDE8DC;border-radius:0.65rem;padding:2.5rem;text-align:center;color:#B8A090;">
                <i class="fas fa-image" style="font-size:2rem;display:block;margin-bottom:0.6rem;opacity:0.4;"></i>
                No portfolio samples were submitted with this application.
            </div>
        <?php else: ?>
            <div class="port-gallery" id="portGallery">
                <?php foreach ($portfolio as $idx => $piece): ?>
                    <div class="port-card">
                        <?php
                            $imgPath = __DIR__ . '/../' . ltrim($piece['image_path'], '/');
                            $imgUrl  = BASE_URL . ltrim(htmlspecialchars($piece['image_path']), '/');
                            $imgTitle = htmlspecialchars($piece['title']);
                        ?>
                        <?php if (file_exists($imgPath)): ?>
                            <button type="button" class="port-card-thumb"
                                    data-lb-src="<?php echo $imgUrl; ?>"
                                    data-lb-title="<?php echo $imgTitle; ?>"
                                    data-lb-idx="<?php echo $idx; ?>"
                                    aria-label="View full image: <?php echo $imgTitle; ?>">
                                <img class="port-card-img" src="<?php echo $imgUrl; ?>"
                                     alt="<?php echo $imgTitle; ?>" loading="lazy">
                                <span class="port-zoom-hint"><i class="fas fa-magnifying-glass-plus"></i> Click to open</span>
                            </button>
                        <?php else: ?>
                            <div class="port-card-img-placeholder"><i class="fas fa-image"></i></div>
                        <?php endif; ?>
                        <div class="port-card-body">
                            <div class="port-card-title"><?php echo $imgTitle; ?></div>
                            <?php if (!empty($piece['medium']) || !empty($piece['year_created'])): ?>
                                <div class="port-card-meta">
                                    <?php echo !empty($piece['medium']) ? htmlspecialchars($piece['medium']) : ''; ?>
                                    <?php if (!empty($piece['medium']) && !empty($piece['year_created'])) echo ' &middot; '; ?>
                                    <?php echo !empty($piece['year_created']) ? htmlspecialchars($piece['year_created']) : ''; ?>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($piece['description'])): ?>
                                <div class="port-card-desc"><?php echo htmlspecialchars(mb_strimwidth($piece['description'], 0, 120, '…')); ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- ── Lightbox ─────────────────────────────────────────────── -->
            <div id="lb-overlay" role="dialog" aria-modal="true" aria-label="Image viewer">
                <button id="lb-close" aria-label="Close">&times;</button>
                <button id="lb-prev" aria-label="Previous image">&#8249;</button>
                <img id="lb-img" src="" alt="">
                <div id="lb-caption"></div>
                <div id="lb-counter"></div>
                <button id="lb-next" aria-label="Next image">&#8250;</button>
            </div>
            <script>
            (function(){
                const thumbs  = Array.from(document.querySelectorAll('#portGallery .port-card-thumb'));
                const overlay = document.getElementById('lb-overlay');
                const lbImg   = document.getElementById('lb-img');
                const lbCap   = document.getElementById('lb-caption');
                const lbCtr   = document.getElementById('lb-counter');
                const btnPrev = document.getElementById('lb-prev');
                const btnNext = document.getElementById('lb-next');
                let current   = 0;

                function open(idx) {
                    current = idx;
                    const t = thumbs[idx];
                    lbImg.src = t.dataset.lbSrc;
                    lbImg.alt = t.dataset.lbTitle;
                    lbCap.textContent = t.dataset.lbTitle;
                    lbCtr.textContent = (idx + 1) + ' / ' + thumbs.length;
                    btnPrev.disabled  = idx === 0;
                    btnNext.disabled  = idx === thumbs.length - 1;
                    overlay.classList.add('open');
                    document.body.style.overflow = 'hidden';
                }
                function close() {
                    overlay.classList.remove('open');
                    lbImg.src = '';
                    document.body.style.overflow = '';
                }

                thumbs.forEach((t, i) => t.addEventListener('click', () => open(i)));
                document.getElementById('lb-close').addEventListener('click', close);
                btnPrev.addEventListener('click', () => { if (current > 0) open(current - 1); });
                btnNext.addEventListener('click', () => { if (current < thumbs.length - 1) open(current + 1); });

                // Click outside image to close
                overlay.addEventListener('click', e => { if (e.target === overlay) close(); });

                // Keyboard: Escape, Arrow keys
                document.addEventListener('keydown', e => {
                    if (!overlay.classList.contains('open')) return;
                    if (e.key === 'Escape')      close();
                    if (e.key === 'ArrowLeft'  && current > 0)              open(current - 1);
                    if (e.key === 'ArrowRight' && current < thumbs.length - 1) open(current + 1);
                });
            })();
            </script>
        <?php endif; ?>
    </div>

    <!-- ═══════════════════════════════════════════════════
         ADMINISTRATIVE ACTIONS
         ═══════════════════════════════════════════════════ -->
    <?php if ($vs === 'Pending'): ?>
    <div class="ra-section">
        <div class="ra-section-title"><i class="fas fa-gavel"></i> Administrative Decision</div>
        <div class="ra-action-grid">

            <!-- Approve -->
            <div class="ra-action-card approve">
                <div class="ra-action-title"><i class="fas fa-check-circle"></i> Approve Application</div>
                <div class="ra-action-desc">Grant this applicant full access to the Artist Portal. They will be able to upload artworks through their portfolio module.</div>
                <form method="POST">
                    <input type="hidden" name="action" value="approve">
                    <button type="submit" class="btn btn-success" style="width:100%;"
                            onclick="return confirm('Approve <?php echo htmlspecialchars(addslashes($artist['full_name'])); ?>\'s application?')">
                        <i class="fas fa-check"></i> Approve &amp; Activate Account
                    </button>
                </form>
            </div>

            <!-- Reject -->
            <div class="ra-action-card reject">
                <div class="ra-action-title"><i class="fas fa-xmark-circle"></i> Reject Application</div>
                <div class="ra-action-desc">Decline this application. The applicant will be notified.</div>
                <button type="button" class="ra-expand-btn" onclick="togglePanel('rejectPanel', this)">
                    <i class="fas fa-chevron-down" id="rejectChevron"></i> Enter Rejection Details
                </button>
                <div class="ra-expand-panel" id="rejectPanel">
                    <form method="POST" style="margin-top:0.75rem;">
                        <input type="hidden" name="action" value="reject">
                        <label style="font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:#9A7E6B;display:block;margin-bottom:0.3rem;">Reason / Note (optional)</label>
                        <textarea name="rejection_notes" class="ra-textarea"
                                  placeholder="e.g. Portfolio does not meet the requirements. Please reapply with more samples…"><?php echo htmlspecialchars($_POST['rejection_notes'] ?? ''); ?></textarea>
                        <button type="submit" class="btn btn-danger" style="width:100%;margin-top:0.75rem;"
                                onclick="return confirm('Reject this application?')">
                            <i class="fas fa-xmark"></i> Reject Application
                        </button>
                    </form>
                </div>
            </div>

            <!-- Request More Info -->
            <div class="ra-action-card request">
                <div class="ra-action-title"><i class="fas fa-circle-question"></i> Request More Information</div>
                <div class="ra-action-desc">Send the applicant a message requesting additional details. Their status remains Pending.</div>
                <button type="button" class="ra-expand-btn" onclick="togglePanel('requestPanel', this)">
                    <i class="fas fa-chevron-down" id="requestChevron"></i> Compose Request
                </button>
                <div class="ra-expand-panel" id="requestPanel">
                    <form method="POST" style="margin-top:0.75rem;">
                        <input type="hidden" name="action" value="request_info">
                        <label style="font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:#9A7E6B;display:block;margin-bottom:0.4rem;">What are you requesting from the applicant?</label>
                        <div style="display:flex;flex-direction:column;gap:0.45rem;margin-bottom:0.9rem;background:#FAFAF7;border:1px solid #EDE8DC;border-radius:0.5rem;padding:0.75rem 0.9rem;">
                            <label style="display:flex;align-items:flex-start;gap:0.5rem;font-size:0.84rem;color:#3D2B1F;cursor:pointer;line-height:1.4;">
                                <input type="radio" name="request_type" value="both" checked style="margin-top:0.15rem;flex-shrink:0;">
                                <span><strong>Both</strong> — written information <em>and</em> portfolio images</span>
                            </label>
                            <label style="display:flex;align-items:flex-start;gap:0.5rem;font-size:0.84rem;color:#3D2B1F;cursor:pointer;line-height:1.4;">
                                <input type="radio" name="request_type" value="text" style="margin-top:0.15rem;flex-shrink:0;">
                                <span><strong>Written info only</strong> — biography, contact details, specialization, etc.</span>
                            </label>
                            <label style="display:flex;align-items:flex-start;gap:0.5rem;font-size:0.84rem;color:#3D2B1F;cursor:pointer;line-height:1.4;">
                                <input type="radio" name="request_type" value="images" style="margin-top:0.15rem;flex-shrink:0;">
                                <span><strong>Portfolio images only</strong> — artwork samples</span>
                            </label>
                        </div>
                        <label style="font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:#9A7E6B;display:block;margin-bottom:0.3rem;">Message to Applicant</label>
                        <textarea name="info_request" class="ra-textarea"
                                  placeholder="e.g. Please share more about your artistic background, and upload at least 2 artwork samples…"></textarea>
                        <button type="submit" class="btn btn-info" style="width:100%;margin-top:0.75rem;">
                            <i class="fas fa-paper-plane"></i> Send Request
                        </button>
                    </form>
                </div>
            </div>

        </div>
    </div>

    <?php elseif ($vs === 'Verified'): ?>
    <div class="ra-section">
        <div class="ra-section-title"><i class="fas fa-circle-check"></i> Application Status</div>
        <div class="ra-status-resolved">
            <i class="fas fa-check-circle" style="color:var(--success);"></i>
            <strong style="font-size:1rem;color:var(--wood-dark);">Application Approved</strong>
            <p style="color:#9A7E6B;font-size:0.85rem;margin-top:0.4rem;">This artist has been verified and has full access to the Artist Portal.</p>
            <a href="artworks.php" class="btn btn-success btn-sm" style="margin-top:1rem;"><i class="fas fa-image"></i> View Their Artworks</a>
        </div>
    </div>

    <?php else: ?>
    <div class="ra-section">
        <div class="ra-section-title"><i class="fas fa-xmark-circle"></i> Application Status</div>
        <div class="ra-status-resolved">
            <i class="fas fa-xmark-circle" style="color:var(--danger);"></i>
            <strong style="font-size:1rem;color:var(--wood-dark);">Application Rejected</strong>
            <?php if (!empty($artist['rejection_notes'])): ?>
                <p style="color:#9A7E6B;font-size:0.85rem;margin-top:0.4rem;max-width:480px;margin-left:auto;margin-right:auto;">
                    <strong>Note:</strong> <?php echo htmlspecialchars($artist['rejection_notes']); ?>
                </p>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

</div>
</div>

<script>
function togglePanel(panelId, btn) {
    var panel   = document.getElementById(panelId);
    var chevron = btn.querySelector('i');
    var isOpen  = panel.classList.contains('open');
    panel.classList.toggle('open', !isOpen);
    if (chevron) {
        chevron.className = isOpen ? 'fas fa-chevron-down' : 'fas fa-chevron-up';
    }
}
</script>

<?php require_once 'footer.php'; ?>
