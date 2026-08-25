<?php
/**
 * Manage Artworks — SAN JUAN Cultural Art Hub
 */

$pageTitle = 'Manage Artworks';
require_once 'header.php';

require_once __DIR__ . '/../models/Artwork.php';
require_once __DIR__ . '/../models/AuditLog.php';
require_once __DIR__ . '/../models/ArtistPortal.php';

$artworkModel = new Artwork();
$auditLog     = new AuditLog();

$status_filter = $_GET['status'] ?? '';
$search        = $_GET['search'] ?? '';
$page          = max(1, (int)($_GET['page'] ?? 1));
$perPage       = 12;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action    = $_POST['action'] ?? '';
    $artworkId = (int)($_POST['artwork_id'] ?? 0);

    if ($action === 'approve' && $artworkId) {
        $r = $artworkModel->approveArtwork($artworkId, $_SESSION['user_id']);
        $message = $r['success']
            ? ['type' => 'success', 'text' => 'Artwork approved and published successfully.']
            : ['type' => 'danger',  'text' => 'Failed to approve artwork.'];
        if ($r['success']) {
            $auditLog->logAction('Approved Artwork', 'Manage Artworks', 'Artwork ID: ' . $artworkId);
            // Notify artist
            try {
                $db = getDB();
                $row = $db->prepare("SELECT a.title, ar.user_id FROM tbl_artworks a JOIN tbl_artists ar ON a.artist_id=ar.artist_id WHERE a.artwork_id=?");
                $row->execute([$artworkId]);
                $aw = $row->fetch();
                if ($aw) ArtistPortal::createNotification($aw['user_id'], 'Artwork Approved', 'Your artwork "'.htmlspecialchars($aw['title']).'" has been approved and is now visible on the platform.', 'artwork_approved', $artworkId);
            } catch (Exception $e) {}
        }

    } elseif ($action === 'reject' && $artworkId) {
        $r = $artworkModel->rejectArtwork($artworkId);
        $message = $r['success']
            ? ['type' => 'warning', 'text' => 'Artwork has been rejected.']
            : ['type' => 'danger',  'text' => 'Failed to reject artwork.'];
        if ($r['success']) {
            $auditLog->logAction('Rejected Artwork', 'Manage Artworks', 'Artwork ID: ' . $artworkId);
            // Notify artist
            try {
                $db = getDB();
                $row = $db->prepare("SELECT a.title, ar.user_id FROM tbl_artworks a JOIN tbl_artists ar ON a.artist_id=ar.artist_id WHERE a.artwork_id=?");
                $row->execute([$artworkId]);
                $aw = $row->fetch();
                if ($aw) ArtistPortal::createNotification($aw['user_id'], 'Artwork Rejected', 'Your artwork "'.htmlspecialchars($aw['title']).'" was not approved. Please review and resubmit.', 'artwork_rejected', $artworkId);
            } catch (Exception $e) {}
        }

    } elseif ($action === 'feature' && $artworkId) {
        $r = $artworkModel->featureArtwork($artworkId);
        $message = $r['success']
            ? ['type' => 'success', 'text' => 'Artwork has been featured on the public portal.']
            : ['type' => 'danger',  'text' => 'Failed to feature artwork.'];
        if ($r['success']) $auditLog->logAction('Featured Artwork', 'Manage Artworks', 'Artwork ID: ' . $artworkId);

    } elseif ($action === 'delete' && $artworkId) {
        $r = $artworkModel->deleteArtwork($artworkId);
        $message = $r['success']
            ? ['type' => 'success', 'text' => 'Artwork deleted successfully.']
            : ['type' => 'danger',  'text' => 'Failed to delete artwork.'];
        if ($r['success']) $auditLog->logAction('Deleted Artwork', 'Manage Artworks', 'Artwork ID: ' . $artworkId);
    }
}

$db = getDB();
$countStmt = $db->prepare("SELECT status, COUNT(*) as cnt FROM tbl_artworks GROUP BY status");
$countStmt->execute();
$counts = ['All' => 0];
foreach ($countStmt->fetchAll() as $row) {
    $counts[$row['status']] = (int)$row['cnt'];
    $counts['All'] += (int)$row['cnt'];
}

$filters = [];
if (!empty($status_filter)) $filters['status'] = $status_filter;
if (!empty($search))        $filters['search']  = $search;

$result     = $artworkModel->getAllArtworks($page, $perPage, $filters);
$artworks   = $result['data']['artworks']   ?? [];
$pagination = $result['data']['pagination'] ?? [];
$totalPages = $pagination['total_pages'] ?? 1;
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-image"></i> Manage Artworks</h1>
        <p class="page-subtitle">Review, approve, feature and moderate submitted artworks</p>
    </div>
    <div class="page-actions">
        <a href="add-artwork.php" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Add Artwork</a>
        <a href="artworks.php" class="btn btn-secondary btn-sm"><i class="fas fa-rotate-right"></i> Refresh</a>
    </div>
</div>

<?php if (!empty($_GET['added'])): ?>
    <div class="alert alert-success">
        <div class="alert-icon"><i class="fas fa-check"></i></div>
        <div class="alert-body"><?php echo htmlspecialchars($_GET['added']); ?></div>
    </div>
<?php endif; ?>

<?php if (isset($message)): ?>
    <div class="alert alert-<?php echo $message['type']; ?>">
        <div class="alert-icon">
            <?php echo $message['type'] === 'success' ? '<i class="fas fa-check"></i>' : '<i class="fas fa-triangle-exclamation"></i>'; ?>
        </div>
        <div class="alert-body"><?php echo htmlspecialchars($message['text']); ?></div>
    </div>
<?php endif; ?>

<!-- Filter & Search Bar -->
<div class="card" style="margin-bottom:1.25rem;">
    <div class="card-body" style="padding:1rem 1.25rem;">
        <form method="GET" class="flex flex-wrap gap-2 items-start">
            <div class="search-bar" style="flex:1;min-width:220px;">
                <input type="text" name="search" class="search-input" placeholder="Search artworks by title or artist…"
                       value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <?php if (!empty($status_filter)): ?>
                <input type="hidden" name="status" value="<?php echo htmlspecialchars($status_filter); ?>">
            <?php endif; ?>
            <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-magnifying-glass"></i> Search</button>
            <?php if (!empty($search) || !empty($status_filter)): ?>
                <a href="artworks.php" class="btn btn-secondary btn-sm"><i class="fas fa-xmark"></i> Clear</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- Tabs -->
<div class="card">
    <div class="card-body">

        <div class="tab-nav" data-tabs>
            <button class="tab-btn <?php echo empty($status_filter) ? 'active' : ''; ?>"
                    onclick="filterStatus('')">
                All <span class="tab-count"><?php echo $counts['All'] ?? 0; ?></span>
            </button>
            <button class="tab-btn <?php echo $status_filter === 'Approved' ? 'active' : ''; ?>"
                    onclick="filterStatus('Approved')">
                <i class="fas fa-check"></i> Published <span class="tab-count"><?php echo $counts['Approved'] ?? 0; ?></span>
            </button>
            <button class="tab-btn <?php echo $status_filter === 'Pending' ? 'active' : ''; ?>"
                    onclick="filterStatus('Pending')">
                <i class="fas fa-hourglass-half"></i> Pending
                <span class="tab-count" style="background:var(--warning-light);color:var(--warning);"><?php echo $counts['Pending'] ?? 0; ?></span>
            </button>
            <button class="tab-btn <?php echo $status_filter === 'Featured' ? 'active' : ''; ?>"
                    onclick="filterStatus('Featured')">
                <i class="fas fa-star"></i> Featured
                <span class="tab-count" style="background:rgba(200,161,101,0.2);color:var(--gold-dark);"><?php echo $counts['Featured'] ?? 0; ?></span>
            </button>
            <button class="tab-btn <?php echo $status_filter === 'Rejected' ? 'active' : ''; ?>"
                    onclick="filterStatus('Rejected')">
                <i class="fas fa-xmark"></i> Rejected
                <span class="tab-count" style="background:var(--danger-light);color:var(--danger);"><?php echo $counts['Rejected'] ?? 0; ?></span>
            </button>
        </div>

        <?php if (!empty($artworks)): ?>
            <div class="artworks-grid">
                <?php foreach ($artworks as $art): ?>
                    <div class="artwork-card">
                        <?php
                        $isCommunity = !empty($art['added_by_admin']) && empty($art['artist_id']);
                        $artistLabel = $isCommunity
                            ? ($art['contributor_name'] ?? 'Community Contributor')
                            : ($art['artist_name'] ?? 'Unknown Artist');
                        $groupLabel  = $isCommunity && !empty($art['contributor_group'])
                            ? $art['contributor_group'] : '';
                        $artJson = json_encode([
                            'id'             => $art['artwork_id'],
                            'title'          => $art['title'],
                            'artist'         => $artistLabel,
                            'group'          => $groupLabel,
                            'is_community'   => $isCommunity,
                            'category'       => $art['category_name'] ?? '',
                            'status'         => $art['status'],
                            'date'           => date('F j, Y', strtotime($art['upload_date'] ?? 'now')),
                            'description'    => $art['description'] ?? '',
                            'image'          => !empty($art['image_url']) ? BASE_URL . ltrim($art['image_url'], '/') : '',
                        ]);
                        ?>
                        <div class="artwork-image"
                             onclick="openReview(<?php echo htmlspecialchars($artJson, ENT_QUOTES); ?>)"
                             style="cursor:pointer;" title="Click to review">
                            <?php if (!empty($art['image_url']) && file_exists(__DIR__ . '/../' . ltrim($art['image_url'], '/'))): ?>
                                <img src="<?php echo BASE_URL . ltrim(htmlspecialchars($art['image_url']), '/'); ?>"
                                     alt="<?php echo htmlspecialchars($art['title']); ?>"
                                     loading="lazy">
                            <?php else: ?>
                                <i class="fas fa-image" style="font-size:2.5rem;opacity:0.3;"></i>
                            <?php endif; ?>
                            <div class="artwork-image-overlay"><i class="fas fa-eye"></i> View</div>
                        </div>

                        <div style="padding:0.4rem 1rem;background:<?php
                            $s = $art['status'];
                            echo $s === 'Approved' || $s === 'Featured' ? 'var(--success-light)'
                               : ($s === 'Pending' ? 'var(--warning-light)' : 'var(--danger-light)');
                        ?>;">
                            <span class="badge <?php
                                echo $s === 'Approved' || $s === 'Featured' ? 'badge-success'
                                   : ($s === 'Pending' ? 'badge-warning' : 'badge-danger');
                            ?>" style="font-size:0.68rem;">
                                <?php
                                    if ($s === 'Featured')       echo '<i class="fas fa-star"></i> Featured';
                                    elseif ($s === 'Approved')   echo '<i class="fas fa-check"></i> Published';
                                    elseif ($s === 'Pending')    echo '<i class="fas fa-hourglass-half"></i> Pending';
                                    else                         echo '<i class="fas fa-xmark"></i> Rejected';
                                ?>
                            </span>
                        </div>

                        <div class="artwork-info">
                            <div class="artwork-title" title="<?php echo htmlspecialchars($art['title']); ?>">
                                <?php echo htmlspecialchars($art['title']); ?>
                            </div>
                            <div class="artwork-artist">
                                <?php if ($isCommunity): ?>
                                    <i class="fas fa-people-group"></i>
                                    <?php echo htmlspecialchars($artistLabel); ?>
                                    <?php if ($groupLabel): ?>
                                        <span style="font-size:.68rem;background:rgba(200,161,101,.15);border:1px solid rgba(200,161,101,.4);color:#7A5010;padding:.1rem .45rem;border-radius:10px;margin-left:.3rem;"><?php echo htmlspecialchars($groupLabel); ?></span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <i class="fas fa-palette"></i> <?php echo htmlspecialchars($artistLabel); ?>
                                <?php endif; ?>
                            </div>
                            <div class="text-xs text-muted">
                                <?php echo htmlspecialchars($art['category_name'] ?? ''); ?>
                                &nbsp;&middot;&nbsp;
                                <?php echo date('M j, Y', strtotime($art['upload_date'] ?? 'now')); ?>
                            </div>
                        </div>

                        <div class="artwork-actions">
                            <button class="btn btn-sm btn-secondary btn-icon"
                                    onclick="openReview(<?php echo htmlspecialchars($artJson, ENT_QUOTES); ?>)"
                                    title="Review Details"><i class="fas fa-eye"></i></button>
                            <?php if ($art['status'] === 'Pending'): ?>
                                <button class="btn btn-sm btn-success btn-icon"
                                        onclick="artAction(<?php echo $art['artwork_id']; ?>, 'approve')"
                                        title="Approve"><i class="fas fa-check"></i></button>
                                <button class="btn btn-sm btn-danger btn-icon"
                                        onclick="artAction(<?php echo $art['artwork_id']; ?>, 'reject')"
                                        title="Reject"><i class="fas fa-xmark"></i></button>
                            <?php endif; ?>
                            <?php if ($art['status'] !== 'Featured'): ?>
                                <button class="btn btn-sm btn-gold btn-icon"
                                        onclick="artAction(<?php echo $art['artwork_id']; ?>, 'feature')"
                                        title="Feature"><i class="fas fa-star"></i></button>
                            <?php endif; ?>
                            <a href="artwork-authenticity.php?id=<?php echo $art['artwork_id']; ?>"
                               class="btn btn-sm btn-secondary btn-icon"
                               title="Authenticity Record">
                                <i class="fas fa-file-shield"></i>
                            </a>
                            <button class="btn btn-sm btn-danger btn-icon"
                                    onclick="artAction(<?php echo $art['artwork_id']; ?>, 'delete')"
                                    title="Delete"
                                    style="margin-left:auto;"><i class="fas fa-trash"></i></button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

        <?php else: ?>
            <div class="text-center" style="padding:3rem;color:var(--wood-medium);font-style:italic;">
                <div style="font-size:3rem;margin-bottom:1rem;opacity:0.3;"><i class="fas fa-image"></i></div>
                No artworks found<?php echo !empty($search) ? ' for "' . htmlspecialchars($search) . '"' : ''; ?>
            </div>
        <?php endif; ?>

        <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a class="page-btn" href="?page=<?php echo $page-1; ?><?php echo !empty($status_filter) ? '&status='.urlencode($status_filter) : ''; ?><?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?>"><i class="fas fa-arrow-left"></i></a>
                <?php endif; ?>
                <?php for ($i = max(1,$page-2); $i <= min($totalPages,$page+2); $i++): ?>
                    <a class="page-btn <?php echo $i === $page ? 'active' : ''; ?>"
                       href="?page=<?php echo $i; ?><?php echo !empty($status_filter) ? '&status='.urlencode($status_filter) : ''; ?><?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
                <?php if ($page < $totalPages): ?>
                    <a class="page-btn" href="?page=<?php echo $page+1; ?><?php echo !empty($status_filter) ? '&status='.urlencode($status_filter) : ''; ?><?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?>"><i class="fas fa-arrow-right"></i></a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

    </div>
</div>

<!-- ══ Artwork Review Modal ══════════════════════════════════════ -->
<div id="reviewModal" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,.65);overflow-y:auto;padding:1.5rem 1rem;">
  <div style="background:#fff;max-width:860px;margin:0 auto;border-radius:14px;box-shadow:0 8px 40px rgba(0,0,0,.35);overflow:hidden;">

    <!-- Header -->
    <div style="display:flex;align-items:center;justify-content:space-between;padding:1rem 1.4rem;background:#2C3451;color:#fff;">
      <div>
        <div style="font-size:.65rem;text-transform:uppercase;letter-spacing:.12em;color:rgba(255,255,255,.5);margin-bottom:.15rem;">Artwork Review</div>
        <div id="rm-title" style="font-size:1.1rem;font-weight:700;"></div>
      </div>
      <button onclick="closeReview()" style="background:rgba(255,255,255,.15);border:none;color:#fff;width:36px;height:36px;border-radius:50%;font-size:1.1rem;cursor:pointer;display:flex;align-items:center;justify-content:center;">&times;</button>
    </div>

    <!-- Body: two columns -->
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:0;">

      <!-- Left: full image -->
      <div style="background:#111;display:flex;align-items:center;justify-content:center;min-height:320px;max-height:520px;overflow:hidden;">
        <img id="rm-img" src="" alt="" style="width:100%;height:100%;object-fit:contain;max-height:520px;">
        <div id="rm-no-img" style="display:none;text-align:center;color:rgba(255,255,255,.3);padding:2rem;">
          <i class="fas fa-image" style="font-size:3rem;display:block;margin-bottom:.5rem;"></i>No image
        </div>
      </div>

      <!-- Right: details -->
      <div style="padding:1.4rem;display:flex;flex-direction:column;gap:.85rem;overflow-y:auto;max-height:520px;">

        <!-- Status badge -->
        <div id="rm-status-wrap"></div>

        <!-- Artist & meta -->
        <div>
          <div style="font-size:.65rem;text-transform:uppercase;letter-spacing:.1em;color:#8B7B6A;margin-bottom:.2rem;">Artist</div>
          <div id="rm-artist" style="font-weight:600;color:#2C3451;font-size:.95rem;"></div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem;">
          <div>
            <div style="font-size:.65rem;text-transform:uppercase;letter-spacing:.1em;color:#8B7B6A;margin-bottom:.2rem;">Category</div>
            <div id="rm-category" style="font-size:.85rem;color:#333;"></div>
          </div>
          <div>
            <div style="font-size:.65rem;text-transform:uppercase;letter-spacing:.1em;color:#8B7B6A;margin-bottom:.2rem;">Submitted</div>
            <div id="rm-date" style="font-size:.85rem;color:#333;"></div>
          </div>
        </div>

        <!-- Description -->
        <div>
          <div style="font-size:.65rem;text-transform:uppercase;letter-spacing:.1em;color:#8B7B6A;margin-bottom:.35rem;">Description</div>
          <div id="rm-desc" style="font-size:.83rem;color:#444;line-height:1.65;background:#F8F5F1;border-radius:8px;padding:.75rem 1rem;max-height:140px;overflow-y:auto;"></div>
        </div>

        <!-- Action buttons -->
        <div id="rm-actions" style="display:flex;gap:.6rem;margin-top:auto;flex-wrap:wrap;"></div>
      </div>
    </div>
  </div>
</div>

<style>
/* Thumbnail hover overlay */
.artwork-image { position:relative; overflow:hidden; }
.artwork-image-overlay {
  position:absolute;inset:0;background:rgba(44,52,81,.6);
  color:#fff;font-size:.82rem;font-weight:600;
  display:flex;align-items:center;justify-content:center;gap:.4rem;
  opacity:0;transition:opacity .2s;letter-spacing:.03em;
}
.artwork-image:hover .artwork-image-overlay { opacity:1; }
</style>

<form id="artActionForm" method="POST" style="display:none;">
    <input type="hidden" name="action" id="artAction">
    <input type="hidden" name="artwork_id" id="artId">
</form>

<script>
function artAction(id, action){
    const msgs = {
        approve: 'Approve this artwork?',
        reject:  'Reject this artwork?',
        feature: 'Mark this artwork as Featured on the public portal?',
        delete:  'Permanently delete this artwork? This cannot be undone.'
    };
    if(!confirm(msgs[action] || 'Proceed?')) return;
    document.getElementById('artAction').value = action;
    document.getElementById('artId').value     = id;
    document.getElementById('artActionForm').submit();
}

function filterStatus(status){
    const url = new URL(window.location.href);
    if(status) url.searchParams.set('status', status);
    else       url.searchParams.delete('status');
    url.searchParams.delete('page');
    window.location.href = url.toString();
}

/* ── Review Modal ─────────────────────────────────────────── */
function openReview(art){
    // Populate image
    var img = document.getElementById('rm-img');
    var noImg = document.getElementById('rm-no-img');
    if(art.image){
        img.src = art.image; img.style.display='block'; noImg.style.display='none';
    } else {
        img.style.display='none'; noImg.style.display='block';
    }

    // Populate text
    document.getElementById('rm-title').textContent   = art.title;
    // Artist / contributor label
    var artistEl = document.getElementById('rm-artist');
    if(art.is_community){
        var groupStr = art.group ? ' <span style="font-size:.7rem;background:rgba(200,161,101,.15);border:1px solid rgba(200,161,101,.4);color:#7A5010;padding:.1rem .5rem;border-radius:10px;margin-left:.4rem;">'+art.group+'</span>' : '';
        artistEl.innerHTML = '<i class="fas fa-people-group" style="margin-right:.3rem;color:#8B6914;"></i>' + art.artist + groupStr;
    } else {
        artistEl.textContent = art.artist;
    }
    document.getElementById('rm-category').textContent= art.category || '—';
    document.getElementById('rm-date').textContent = art.date;
    document.getElementById('rm-desc').textContent = art.description || '(No description provided)';

    // Status badge
    var statusMap = {
        'Pending':  {bg:'#FFF3CD',color:'#856404',icon:'fa-hourglass-half',label:'Pending Review'},
        'Approved': {bg:'#D1E7DD',color:'#0A3622',icon:'fa-check',label:'Published'},
        'Featured': {bg:'rgba(200,161,101,.2)',color:'#7A5010',icon:'fa-star',label:'Featured'},
        'Rejected': {bg:'#F8D7DA',color:'#58151C',icon:'fa-xmark',label:'Rejected'},
    };
    var s = statusMap[art.status] || {bg:'#eee',color:'#333',icon:'fa-circle',label:art.status};
    document.getElementById('rm-status-wrap').innerHTML =
        '<span style="display:inline-flex;align-items:center;gap:.4rem;background:'+s.bg+';color:'+s.color+
        ';padding:.3rem .9rem;border-radius:20px;font-size:.75rem;font-weight:700;">'+
        '<i class="fas '+s.icon+'"></i>'+s.label+'</span>';

    // Action buttons
    var btns = '';
    if(art.status === 'Pending'){
        btns += '<button onclick="modalAction('+art.id+',\'approve\')" '+
                'style="flex:1;padding:.6rem;background:#198754;color:#fff;border:none;border-radius:8px;'+
                'font-size:.85rem;font-weight:700;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:.4rem;">'+
                '<i class="fas fa-check"></i> Approve</button>';
        btns += '<button onclick="modalAction('+art.id+',\'reject\')" '+
                'style="flex:1;padding:.6rem;background:#dc3545;color:#fff;border:none;border-radius:8px;'+
                'font-size:.85rem;font-weight:700;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:.4rem;">'+
                '<i class="fas fa-xmark"></i> Reject</button>';
    }
    if(art.status !== 'Featured'){
        btns += '<button onclick="modalAction('+art.id+',\'feature\')" '+
                'style="padding:.6rem .9rem;background:#C8A165;color:#fff;border:none;border-radius:8px;'+
                'font-size:.85rem;font-weight:700;cursor:pointer;display:flex;align-items:center;gap:.4rem;">'+
                '<i class="fas fa-star"></i> Feature</button>';
    }
    document.getElementById('rm-actions').innerHTML = btns ||
        '<span style="font-size:.8rem;color:#888;font-style:italic;">No actions available for this status.</span>';

    document.getElementById('reviewModal').style.display = 'block';
    document.body.style.overflow = 'hidden';
}

function closeReview(){
    document.getElementById('reviewModal').style.display = 'none';
    document.body.style.overflow = '';
}

function modalAction(id, action){
    closeReview();
    artAction(id, action);
}

// Close on backdrop click
document.getElementById('reviewModal').addEventListener('click', function(e){
    if(e.target === this) closeReview();
});

// Close on Escape key
document.addEventListener('keydown', function(e){
    if(e.key === 'Escape') closeReview();
});
</script>

<?php require_once 'footer.php'; ?>
