<?php
/**
 * Visitor Experience Moderation — Super Admin
 */
$pageTitle = 'Visitor Experiences';
require_once 'header.php';
require_once __DIR__ . '/../models/AuditLog.php';

$db       = getDB();
$auditLog = new AuditLog();

$eventId = (int)($_GET['event_id'] ?? 0);
$event   = null;

if ($eventId) {
    $evStmt = $db->prepare("SELECT event_id, event_name FROM tbl_events WHERE event_id = ?");
    $evStmt->execute([$eventId]);
    $event = $evStmt->fetch();
}

// ── POST handlers ─────────────────────────────────────────────────────────────
$message = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action']        ?? '';
    $expId  = (int)($_POST['experience_id'] ?? 0);

    if ($action === 'approve' && $expId) {
        $db->prepare("UPDATE tbl_visitor_experiences SET status='Approved', reviewed_at=NOW(), reviewed_by=? WHERE experience_id=?")
           ->execute([$_SESSION['user_id'], $expId]);
        $message = ['type'=>'success','text'=>'Experience approved and is now visible to the public.'];
        $auditLog->logAction('Approved Visitor Experience','Visitor Experiences','ID: '.$expId);

    } elseif ($action === 'reject' && $expId) {
        $db->prepare("UPDATE tbl_visitor_experiences SET status='Rejected', reviewed_at=NOW(), reviewed_by=? WHERE experience_id=?")
           ->execute([$_SESSION['user_id'], $expId]);
        $message = ['type'=>'success','text'=>'Experience rejected.'];
        $auditLog->logAction('Rejected Visitor Experience','Visitor Experiences','ID: '.$expId);

    } elseif ($action === 'delete' && $expId) {
        // Delete associated photos from disk
        $photos = $db->prepare("SELECT image_url FROM tbl_visitor_experience_photos WHERE experience_id=?");
        $photos->execute([$expId]);
        foreach ($photos->fetchAll() as $ph) {
            $path = __DIR__ . '/../' . $ph['image_url'];
            if (file_exists($path)) @unlink($path);
        }
        $db->prepare("DELETE FROM tbl_visitor_experiences WHERE experience_id=?")->execute([$expId]);
        $message = ['type'=>'success','text'=>'Experience deleted.'];
        $auditLog->logAction('Deleted Visitor Experience','Visitor Experiences','ID: '.$expId);
    }
}

// ── Fetch experiences ─────────────────────────────────────────────────────────
$statusFilter = $_GET['status'] ?? 'pending';

$where  = $eventId ? 'WHERE ve.event_id = ?' : 'WHERE 1=1';
$params = $eventId ? [$eventId] : [];

if ($statusFilter !== 'all') {
    $where   .= ' AND ve.status = ?';
    $params[] = ucfirst($statusFilter);
}

$expStmt = $db->prepare("
    SELECT ve.*,
           e.event_name, e.event_date,
           GROUP_CONCAT(vep.image_url ORDER BY vep.sort_order ASC SEPARATOR '||') AS photo_urls
    FROM tbl_visitor_experiences ve
    JOIN tbl_events e ON ve.event_id = e.event_id
    LEFT JOIN tbl_visitor_experience_photos vep ON ve.experience_id = vep.experience_id
    $where
    GROUP BY ve.experience_id
    ORDER BY ve.submitted_at DESC
");
$expStmt->execute($params);
$experiences = $expStmt->fetchAll();

// Counts
$cntWhere  = $eventId ? "WHERE event_id = $eventId" : '';
$cntStmt   = $db->query("SELECT status, COUNT(*) AS cnt FROM tbl_visitor_experiences $cntWhere GROUP BY status");
$counts    = ['Pending'=>0,'Approved'=>0,'Rejected'=>0,'all'=>0];
foreach ($cntStmt->fetchAll() as $c) {
    $counts[$c['status']] = (int)$c['cnt'];
    $counts['all'] += (int)$c['cnt'];
}

$badgeClass = ['Pending'=>'badge-pending','Approved'=>'badge-approved','Rejected'=>'badge-rejected'];
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-camera-retro"></i> Visitor Experiences</h1>
        <p class="page-subtitle">
            <a href="events.php" style="color:var(--gold-dark);text-decoration:none;"><i class="fas fa-arrow-left fa-xs"></i> Event Calendar</a>
            <?php if ($event): ?>&nbsp;›&nbsp; <?php echo htmlspecialchars($event['event_name']); ?><?php endif; ?>
        </p>
    </div>
</div>

<?php if ($message): ?>
<div class="alert alert-<?php echo $message['type']; ?>">
    <div class="alert-icon"><?php echo $message['type']==='success'?'<i class="fas fa-check"></i>':'<i class="fas fa-triangle-exclamation"></i>'; ?></div>
    <div class="alert-body"><?php echo htmlspecialchars($message['text']); ?></div>
</div>
<?php endif; ?>

<!-- Filter tabs -->
<div style="display:flex;gap:0.4rem;margin-bottom:1.25rem;flex-wrap:wrap;">
    <?php
    $filterLabels = ['pending'=>'Pending','approved'=>'Approved','rejected'=>'Rejected','all'=>'All'];
    foreach ($filterLabels as $key => $label):
        $href   = '?event_id='.$eventId.'&status='.$key;
        $active = ($statusFilter === $key);
        $cnt    = $counts[ucfirst($key)] ?? ($key==='all'?$counts['all']:0);
    ?>
    <a href="<?php echo $href; ?>"
       class="btn btn-sm <?php echo $active?'btn-gold':'btn-secondary'; ?>">
        <?php echo $label; ?>
        <span style="margin-left:0.3rem;background:rgba(0,0,0,0.12);border-radius:2rem;padding:0 0.5rem;font-size:0.7rem;"><?php echo $cnt; ?></span>
    </a>
    <?php endforeach; ?>
</div>

<?php if (!empty($experiences)): ?>
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:1.25rem;">
    <?php foreach ($experiences as $exp):
        $photos = $exp['photo_urls'] ? array_filter(explode('||', $exp['photo_urls'])) : [];
    ?>
    <div class="card" style="overflow:hidden;display:flex;flex-direction:column;">
        <!-- Photos row -->
        <?php if (!empty($photos)): ?>
        <div style="display:flex;gap:2px;height:140px;overflow:hidden;">
            <?php foreach (array_slice($photos,0,3) as $i => $ph): ?>
            <div style="flex:<?php echo $i===0?2:1; ?>;overflow:hidden;cursor:pointer;"
                 onclick="viewExpPhoto('<?php echo addslashes(BASE_URL.htmlspecialchars($ph)); ?>')">
                <img src="<?php echo BASE_URL.htmlspecialchars($ph); ?>" alt=""
                     style="width:100%;height:100%;object-fit:cover;transition:transform 0.3s;" onmouseover="this.style.transform='scale(1.05)'" onmouseout="this.style.transform=''">
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <div style="padding:1rem;flex:1;display:flex;flex-direction:column;gap:0.4rem;">
            <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:0.5rem;">
                <div>
                    <div style="font-weight:700;color:var(--wood-dark);font-size:0.9rem;"><?php echo htmlspecialchars($exp['display_name']); ?></div>
                    <?php if ($exp['full_name']): ?>
                    <div style="font-size:0.72rem;color:var(--text-muted);"><?php echo htmlspecialchars($exp['full_name']); ?></div>
                    <?php endif; ?>
                </div>
                <span class="badge <?php echo $badgeClass[$exp['status']]; ?>" style="font-size:0.68rem;"><?php echo $exp['status']; ?></span>
            </div>
            <?php if (!$eventId): ?>
            <div style="font-size:0.74rem;color:var(--gold-dark);"><i class="fas fa-calendar fa-xs"></i> <?php echo htmlspecialchars($exp['event_name']); ?></div>
            <?php endif; ?>
            <?php if ($exp['caption']): ?>
            <p style="font-size:0.8rem;color:var(--text-dark);line-height:1.6;margin:0.3rem 0;"><?php echo nl2br(htmlspecialchars(mb_strimwidth($exp['caption'],0,200,'…'))); ?></p>
            <?php endif; ?>
            <div style="font-size:0.7rem;color:var(--text-muted);margin-top:auto;">
                <i class="fas fa-clock fa-xs"></i> <?php echo date('M j, Y · g:i A', strtotime($exp['submitted_at'])); ?>
                &nbsp;·&nbsp; <?php echo count($photos); ?> photo<?php echo count($photos)!=1?'s':''; ?>
            </div>
        </div>

        <!-- Action buttons -->
        <div style="padding:0.65rem 1rem;border-top:1px solid rgba(200,161,101,0.15);display:flex;gap:0.5rem;">
            <?php if ($exp['status'] !== 'Approved'): ?>
            <form method="POST" style="flex:1;">
                <input type="hidden" name="action"        value="approve">
                <input type="hidden" name="experience_id" value="<?php echo $exp['experience_id']; ?>">
                <button type="submit" class="btn btn-sm btn-block" style="background:#16a34a;color:#fff;border:none;width:100%;">
                    <i class="fas fa-check"></i> Approve
                </button>
            </form>
            <?php endif; ?>
            <?php if ($exp['status'] !== 'Rejected'): ?>
            <form method="POST" style="flex:1;">
                <input type="hidden" name="action"        value="reject">
                <input type="hidden" name="experience_id" value="<?php echo $exp['experience_id']; ?>">
                <button type="submit" class="btn btn-sm btn-block" style="background:#dc6f3a;color:#fff;border:none;width:100%;">
                    <i class="fas fa-xmark"></i> Reject
                </button>
            </form>
            <?php endif; ?>
            <form method="POST" onsubmit="return confirm('Permanently delete this submission?')">
                <input type="hidden" name="action"        value="delete">
                <input type="hidden" name="experience_id" value="<?php echo $exp['experience_id']; ?>">
                <button type="submit" class="btn btn-sm btn-danger btn-icon"><i class="fas fa-trash"></i></button>
            </form>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php else: ?>
<div style="text-align:center;padding:4rem 1rem;background:#fff;border-radius:var(--radius-lg);border:1.5px dashed rgba(200,161,101,0.3);">
    <div style="font-size:2.5rem;color:rgba(200,161,101,0.3);margin-bottom:1rem;"><i class="fas fa-camera-retro"></i></div>
    <div style="font-size:0.9rem;color:var(--wood-medium);font-style:italic;">No submissions in this category</div>
</div>
<?php endif; ?>

<!-- Photo lightbox -->
<div id="expPhotoLb" style="display:none;position:fixed;top:0;right:0;bottom:0;left:0;background:rgba(0,0,0,0.9);z-index:9999;align-items:center;justify-content:center;padding:1rem;" onclick="document.getElementById('expPhotoLb').style.display='none';document.body.style.overflow=''">
    <button style="position:absolute;top:1rem;right:1.5rem;background:none;border:none;color:#fff;font-size:1.8rem;cursor:pointer;" onclick="document.getElementById('expPhotoLb').style.display='none';document.body.style.overflow=''"><i class="fas fa-xmark"></i></button>
    <img id="expPhotoLbImg" src="" alt="" style="max-width:100%;max-height:90vh;border-radius:0.5rem;object-fit:contain;" onclick="event.stopPropagation()">
</div>

<script>
function viewExpPhoto(src) {
    document.getElementById('expPhotoLbImg').src = src;
    document.getElementById('expPhotoLb').style.display = 'flex';
    document.body.style.overflow = 'hidden';
}
document.addEventListener('keydown', e => { if (e.key==='Escape') { document.getElementById('expPhotoLb').style.display='none'; document.body.style.overflow=''; } });
</script>

<?php require_once 'footer.php'; ?>
