<?php
/**
 * Artists Database — SAN JUAN Cultural Art Hub
 */

// Handle JSON AJAX actions BEFORE any HTML output
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'change_status') {
    require_once __DIR__ . '/../models/AuditLog.php';
    require_once __DIR__ . '/../config/database.php';
    header('Content-Type: application/json');
    $db     = getDB();
    $userId = (int)($_POST['user_id'] ?? 0);
    $ns     = $_POST['new_status'] ?? '';
    if ($userId && in_array($ns, ['Active', 'Inactive', 'Suspended'], true)) {
        $db->prepare("UPDATE tbl_users SET status = ? WHERE user_id = ?")->execute([$ns, $userId]);
        $auditLog = new AuditLog();
        $auditLog->logAction('Changed Artist Status', 'Artists Database', "User ID: {$userId} → Account: {$ns}");
        echo json_encode(['success' => true, 'status' => $ns]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    }
    exit;
}

$pageTitle = 'Artists Database';
require_once 'header.php';

require_once __DIR__ . '/../models/Artist.php';
require_once __DIR__ . '/../models/AuditLog.php';
require_once __DIR__ . '/../models/ArtistPortal.php';

$artistModel = new Artist();
$auditLog    = new AuditLog();

$page   = max(1, (int)($_GET['page'] ?? 1));
$search = $_GET['search'] ?? '';
$filter = $_GET['filter'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action   = $_POST['action'] ?? '';
    $artistId = (int)($_POST['artist_id'] ?? 0);

    if ($action === 'approve' && $artistId) {
        $r = $artistModel->approveArtist($artistId);
        $message = $r['success']
            ? ['type' => 'success', 'text' => 'Artist has been verified and approved.']
            : ['type' => 'danger',  'text' => 'Failed to approve artist.'];
        if ($r['success']) {
            $auditLog->logAction('Approved Artist', 'Artists Database', 'Artist ID: ' . $artistId);
            try {
                $db = getDB();
                $row = $db->prepare("SELECT user_id FROM tbl_artists WHERE artist_id = ?");
                $row->execute([$artistId]);
                $ar = $row->fetch();
                if ($ar) ArtistPortal::createNotification($ar['user_id'], 'Account Verified!', 'Congratulations! Your artist account has been verified. You can now upload artworks and access all features of the Artist Portal.', 'system', $artistId);
            } catch (Exception $e) {}
        }

    } elseif ($action === 'reject' && $artistId) {
        $db = getDB();
        $stmt = $db->prepare("UPDATE tbl_artists SET verification_status = 'Rejected' WHERE artist_id = ?");
        $stmt->execute([$artistId]);
        $message = ['type' => 'warning', 'text' => 'Artist registration rejected.'];
        $auditLog->logAction('Rejected Artist', 'Artists Database', 'Artist ID: ' . $artistId);
        try {
            $row = $db->prepare("SELECT user_id FROM tbl_artists WHERE artist_id = ?");
            $row->execute([$artistId]);
            $ar = $row->fetch();
            if ($ar) ArtistPortal::createNotification($ar['user_id'], 'Application Not Approved', 'Your artist registration application was not approved at this time. Please contact the administrator for more information.', 'system', $artistId);
        } catch (Exception $e) {}

    }
}

$filters = [];
if (!empty($search)) $filters['search'] = $search;
if (!empty($filter)) $filters['verification_status'] = $filter;

$result     = $artistModel->getAllArtists($page, 10, $filters);
$artists    = $result['data']['artists']    ?? [];
$pagination = $result['data']['pagination'] ?? [];

$db = getDB();
$cntStmt = $db->prepare("SELECT verification_status, COUNT(*) as cnt FROM tbl_artists GROUP BY verification_status");
$cntStmt->execute();
$statusCounts = ['All' => 0];
foreach ($cntStmt->fetchAll() as $row) {
    $statusCounts[$row['verification_status']] = (int)$row['cnt'];
    $statusCounts['All'] += (int)$row['cnt'];
}
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-palette"></i> Artists Database</h1>
        <p class="page-subtitle">Manage registered artists and their profiles</p>
    </div>
    <div class="page-actions">
        <a href="users.php?action=create&role=Artist" class="btn btn-gold btn-sm"><i class="fas fa-plus"></i> Add Artist</a>
    </div>
</div>

<?php if (isset($message)): ?>
    <div class="alert alert-<?php echo $message['type']; ?>">
        <div class="alert-icon">
            <?php echo $message['type'] === 'success' ? '<i class="fas fa-check"></i>' : '<i class="fas fa-triangle-exclamation"></i>'; ?>
        </div>
        <div class="alert-body"><?php echo htmlspecialchars($message['text']); ?></div>
    </div>
<?php endif; ?>

<!-- Search & Filter -->
<div class="card" style="margin-bottom:1.25rem;">
    <div class="card-body" style="padding:1rem 1.25rem;">
        <form method="GET" class="flex flex-wrap gap-2">
            <div class="search-bar" style="flex:1;min-width:240px;">
                <input type="text" name="search" class="search-input"
                       placeholder="Search artists by name or biography…"
                       value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <select name="filter" class="form-control" style="max-width:180px;">
                <option value="">All Statuses</option>
                <option value="Pending"  <?php echo $filter === 'Pending'  ? 'selected' : ''; ?>>Pending</option>
                <option value="Verified" <?php echo $filter === 'Verified' ? 'selected' : ''; ?>>Verified</option>
                <option value="Rejected" <?php echo $filter === 'Rejected' ? 'selected' : ''; ?>>Rejected</option>
            </select>
            <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-magnifying-glass"></i> Search</button>
            <?php if (!empty($search) || !empty($filter)): ?>
                <a href="artists.php" class="btn btn-secondary btn-sm"><i class="fas fa-xmark"></i> Clear</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- Status Summary Badges -->
<div class="flex gap-2 flex-wrap mb-3">
    <a href="artists.php" class="btn btn-sm <?php echo empty($filter) ? 'btn-primary' : 'btn-secondary'; ?>">
        All <strong>(<?php echo $statusCounts['All']; ?>)</strong>
    </a>
    <a href="?filter=Pending" class="btn btn-sm <?php echo $filter === 'Pending' ? 'btn-warning' : 'btn-secondary'; ?>">
        <i class="fas fa-hourglass-half"></i> Pending <strong>(<?php echo $statusCounts['Pending'] ?? 0; ?>)</strong>
    </a>
    <a href="?filter=Verified" class="btn btn-sm <?php echo $filter === 'Verified' ? 'btn-success' : 'btn-secondary'; ?>">
        <i class="fas fa-check"></i> Verified <strong>(<?php echo $statusCounts['Verified'] ?? 0; ?>)</strong>
    </a>
    <a href="?filter=Rejected" class="btn btn-sm <?php echo $filter === 'Rejected' ? 'btn-danger' : 'btn-secondary'; ?>">
        <i class="fas fa-xmark"></i> Rejected <strong>(<?php echo $statusCounts['Rejected'] ?? 0; ?>)</strong>
    </a>
</div>

<!-- Artists List -->
<div class="card">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-users"></i> Artist Profiles</div>
        <span class="badge badge-gold"><?php echo number_format($pagination['total'] ?? count($artists)); ?> Total</span>
    </div>

    <div class="card-body" style="padding:0;">
        <?php if (!empty($artists)): ?>
            <?php foreach ($artists as $artist): ?>
                <div class="artist-card">
                    <div class="artist-avatar">
                        <?php if (!empty($artist['profile_photo']) && file_exists(__DIR__ . '/../' . ltrim($artist['profile_photo'], '/'))): ?>
                            <img src="<?php echo BASE_URL . ltrim(htmlspecialchars($artist['profile_photo']), '/'); ?>"
                                 alt="<?php echo htmlspecialchars($artist['name'] ?? ''); ?>">
                        <?php else: ?>
                            <?php echo strtoupper(substr($artist['name'] ?? 'A', 0, 1)); ?>
                        <?php endif; ?>
                    </div>

                    <div class="artist-info">
                        <div class="artist-name"><?php echo htmlspecialchars($artist['name'] ?? 'Unknown Artist'); ?></div>
                        <div class="artist-bio">
                            <?php echo htmlspecialchars(mb_strimwidth($artist['biography'] ?? 'No biography provided.', 0, 120, '…')); ?>
                        </div>
                        <div class="artist-meta flex gap-2 flex-wrap">
                            <span title="Artworks"><i class="fas fa-image"></i> <?php echo (int)($artist['number_of_artworks'] ?? 0); ?> works</span>
                            <span title="Registered"><i class="fas fa-calendar-days"></i> <?php echo date('M j, Y', strtotime($artist['registration_date'] ?? 'now')); ?></span>
                            <?php if (!empty($artist['contact_information'])): ?>
                                <span title="Contact"><i class="fas fa-phone"></i> <?php echo htmlspecialchars(mb_strimwidth($artist['contact_information'], 0, 30, '…')); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div style="display:flex;flex-direction:column;align-items:flex-end;gap:0.5rem;min-width:160px;">
                        <?php
                            $vs  = $artist['verification_status'];
                            $us  = $artist['user_status'] ?? 'Active';
                            $uid = (int)($artist['user_id'] ?? 0);
                            $cls = $vs === 'Verified' ? 'badge-success' : ($vs === 'Pending' ? 'badge-warning' : 'badge-danger');
                            if ($vs === 'Verified')     $ico = '<i class="fas fa-check"></i>';
                            elseif ($vs === 'Pending')  $ico = '<i class="fas fa-hourglass-half"></i>';
                            else                        $ico = '<i class="fas fa-xmark"></i>';
                            $usCls = $us === 'Active' ? 'badge-success' : ($us === 'Suspended' ? 'badge-danger' : 'badge-secondary');
                        ?>
                        <!-- Verification status -->
                        <span class="badge <?php echo $cls; ?>" style="font-size:0.72rem;">
                            <?php echo $ico; ?> <?php echo htmlspecialchars($vs); ?>
                        </span>

                        <!-- Account status (for non-pending artists) -->
                        <?php if ($vs !== 'Pending'): ?>
                        <div style="display:flex;align-items:center;gap:0.35rem;">
                            <span style="font-size:0.63rem;color:var(--wood-medium);text-transform:uppercase;letter-spacing:0.04em;">Account</span>
                            <span class="badge <?php echo $usCls; ?>" id="usBadge_<?php echo $artist['artist_id']; ?>" style="font-size:0.64rem;">
                                <?php echo htmlspecialchars($us); ?>
                            </span>
                        </div>
                        <?php endif; ?>

                        <div class="flex gap-1 flex-wrap" style="justify-content:flex-end;">
                            <?php if ($vs === 'Pending'): ?>
                                <a href="review-application.php?id=<?php echo $artist['artist_id']; ?>"
                                   class="btn btn-sm btn-gold" style="font-size:0.73rem;white-space:nowrap;"
                                   title="Review Application">
                                    <i class="fas fa-folder-open"></i> Review Application
                                </a>
                                <button class="btn btn-sm btn-success btn-icon"
                                        onclick="artistAction(<?php echo $artist['artist_id']; ?>, 'approve')"
                                        title="Quick Approve"><i class="fas fa-check"></i></button>
                                <button class="btn btn-sm btn-danger btn-icon"
                                        onclick="artistAction(<?php echo $artist['artist_id']; ?>, 'reject')"
                                        title="Quick Reject"><i class="fas fa-xmark"></i></button>
                            <?php else: ?>
                                <button class="btn btn-sm btn-outline btn-icon"
                                        onclick="viewArtist(<?php echo $artist['artist_id']; ?>, '<?php echo htmlspecialchars(addslashes($artist['name'] ?? ''), ENT_QUOTES); ?>')"
                                        title="View Profile"><i class="fas fa-eye"></i></button>
                                <button class="btn btn-sm btn-secondary btn-icon"
                                        onclick="changeStatus(<?php echo $artist['artist_id']; ?>, <?php echo $uid; ?>, '<?php echo htmlspecialchars($us, ENT_QUOTES); ?>')"
                                        title="Change Account Status"><i class="fas fa-user-gear"></i></button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="text-center" style="padding:3rem;color:var(--wood-medium);font-style:italic;">
                <div style="font-size:3rem;margin-bottom:1rem;opacity:0.3;"><i class="fas fa-palette"></i></div>
                No artists found<?php echo !empty($search) ? ' for "'.htmlspecialchars($search).'"' : ''; ?>
            </div>
        <?php endif; ?>
    </div>

    <?php if (!empty($pagination) && ($pagination['total_pages'] ?? 1) > 1): ?>
        <div class="card-footer">
            <div class="pagination" style="padding:0;">
                <?php
                    $tp = $pagination['total_pages'];
                    $cp = $pagination['current_page'];
                    for ($i = max(1,$cp-2); $i <= min($tp,$cp+2); $i++):
                ?>
                    <a class="page-btn <?php echo $i === $cp ? 'active' : ''; ?>"
                       href="?page=<?php echo $i; ?><?php echo !empty($filter) ? '&filter='.urlencode($filter) : ''; ?><?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
            </div>
            <span class="text-sm text-muted">
                Showing <?php echo count($artists); ?> of <?php echo $pagination['total'] ?? 0; ?> artists
            </span>
        </div>
    <?php endif; ?>
</div>

<!-- View Artist Modal -->
<div class="modal-overlay" id="artistModal">
    <div class="modal">
        <div class="modal-header">
            <h3 class="modal-title" id="artistModalTitle">Artist Profile</h3>
            <button class="modal-close" onclick="closeModal('artistModal')">&times;</button>
        </div>
        <div class="modal-body" id="artistModalBody">
            <div class="flex-center" style="padding:2rem;">
                <div class="spinner"></div>
            </div>
        </div>
    </div>
</div>

<form id="artistActionForm" method="POST" style="display:none;">
    <input type="hidden" name="action"    id="aAction">
    <input type="hidden" name="artist_id" id="aId">
</form>

<!-- Account Status Modal -->
<div class="modal-overlay" id="statusModal">
    <div class="modal" style="max-width:420px;">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fas fa-user-gear"></i> Change Account Status</h3>
            <button class="modal-close" onclick="closeModal('statusModal')">&times;</button>
        </div>
        <div class="modal-body">
            <p style="font-size:0.84rem;color:var(--wood-medium);margin-bottom:1rem;">
                This controls whether the artist can log in and use the platform.
            </p>
            <div class="form-group">
                <label class="form-label">Account Status</label>
                <select id="newStatusSelect" class="form-control" onchange="updateStatusWarning(this.value)">
                    <option value="Active">Active — Can log in and upload artworks</option>
                    <option value="Inactive">Inactive — Cannot log in (temporary)</option>
                    <option value="Suspended">Suspended — Account suspended</option>
                </select>
            </div>
            <div id="statusWarning" style="display:none;margin-top:0.6rem;padding:0.65rem 0.85rem;background:rgba(220,38,38,0.08);border:1px solid rgba(220,38,38,0.3);border-radius:0.4rem;font-size:0.8rem;color:#991b1b;">
                <i class="fas fa-triangle-exclamation" style="margin-right:0.3rem;"></i>
                <span id="statusWarningText"></span>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary btn-sm" onclick="closeModal('statusModal')">Cancel</button>
            <button class="btn btn-gold btn-sm" id="btnConfirmStatus" onclick="confirmStatusChange()">
                <i class="fas fa-check"></i> Update Status
            </button>
        </div>
    </div>
</div>

<style>
.artists-toast {
    position:fixed; bottom:1.5rem; right:1.5rem;
    background:#1c2e1c; color:#d1fad1;
    padding:0.7rem 1.15rem; border-radius:0.45rem;
    font-size:0.83rem; font-weight:600;
    box-shadow:0 4px 20px rgba(0,0,0,0.3);
    z-index:10000; opacity:0; transform:translateY(8px);
    transition:all 0.28s ease; pointer-events:none;
}
.artists-toast.show { opacity:1; transform:translateY(0); }
</style>

<script>
function artistAction(id, action){
    const msgs = {
        approve: 'Verify and approve this artist?',
        reject:  'Reject this artist registration?'
    };
    if(!confirm(msgs[action] || 'Proceed?')) return;
    document.getElementById('aAction').value = action;
    document.getElementById('aId').value     = id;
    document.getElementById('artistActionForm').submit();
}

function viewArtist(id, name){
    document.getElementById('artistModalTitle').textContent = name || 'Artist Profile';
    document.getElementById('artistModalBody').innerHTML =
        '<div style="text-align:center;padding:2rem;">' +
        '<div style="font-size:3.5rem;margin-bottom:0.75rem;color:var(--gold);"><i class="fas fa-palette"></i></div>' +
        '<p style="font-size:0.9rem;color:var(--wood-dark);margin-bottom:1.25rem;"><strong>' + name + '</strong></p>' +
        '<div style="display:flex;gap:0.75rem;justify-content:center;flex-wrap:wrap;">' +
        '<a href="review-application.php?id=' + id + '" class="btn btn-gold btn-sm"><i class="fas fa-folder-open"></i> View Full Profile</a>' +
        '<a href="artworks.php?artist_id=' + id + '" class="btn btn-secondary btn-sm"><i class="fas fa-image"></i> View Artworks</a>' +
        '</div></div>';
    openModal('artistModal');
}

/* ── Account Status Change ── */
var _csArtistId = null, _csUserId = null, _csCurrent = null;

function changeStatus(artistId, userId, current) {
    _csArtistId = artistId;
    _csUserId   = userId;
    _csCurrent  = current;
    document.getElementById('newStatusSelect').value = current;
    document.getElementById('statusWarning').style.display = 'none';
    openModal('statusModal');
}

function updateStatusWarning(status) {
    var warn = document.getElementById('statusWarning');
    var txt  = document.getElementById('statusWarningText');
    var msgs = {
        'Inactive':  'The artist will not be able to log in until the account is reactivated. Existing artworks remain visible.',
        'Suspended': 'The artist account will be fully suspended. They cannot log in or submit new artworks.'
    };
    if (status !== _csCurrent && msgs[status]) {
        txt.textContent = msgs[status];
        warn.style.display = 'block';
    } else {
        warn.style.display = 'none';
    }
}

function confirmStatusChange() {
    var ns  = document.getElementById('newStatusSelect').value;
    if (ns === _csCurrent) { closeModal('statusModal'); return; }
    if (!confirm('Change account status to "' + ns + '"? This will affect the artist\'s login access.')) return;

    var btn = document.getElementById('btnConfirmStatus');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating…';

    var fd = new FormData();
    fd.append('action',     'change_status');
    fd.append('user_id',    _csUserId);
    fd.append('artist_id',  _csArtistId);
    fd.append('new_status', ns);

    fetch('artists.php', {method:'POST', body:fd})
    .then(function(r){ return r.json(); })
    .then(function(d) {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-check"></i> Update Status';
        if (d.success) {
            var badge = document.getElementById('usBadge_' + _csArtistId);
            if (badge) {
                badge.textContent = ns;
                badge.className = 'badge ' + (ns === 'Active' ? 'badge-success' : ns === 'Suspended' ? 'badge-danger' : 'badge-secondary');
                badge.style.fontSize = '0.64rem';
            }
            closeModal('statusModal');
            showArtistToast('Account status updated to <strong>' + ns + '</strong>');
        } else {
            alert(d.message || 'Failed to update status.');
        }
    })
    .catch(function(){
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-check"></i> Update Status';
        alert('Network error. Please try again.');
    });
}

function showArtistToast(html) {
    var t = document.createElement('div');
    t.className = 'artists-toast';
    t.innerHTML = '<i class="fas fa-check-circle" style="color:#4ade80;margin-right:0.4rem;"></i>' + html;
    document.body.appendChild(t);
    setTimeout(function(){ t.classList.add('show'); }, 10);
    setTimeout(function(){ t.classList.remove('show'); setTimeout(function(){ t.remove(); }, 300); }, 3500);
}
</script>

<?php require_once 'footer.php'; ?>
