<?php
/**
 * Event Teaser Artworks — Super Admin
 */
$pageTitle = 'Event Teaser Gallery';
require_once 'header.php';
require_once __DIR__ . '/../models/AuditLog.php';

$db       = getDB();
$auditLog = new AuditLog();

$eventId = (int)($_GET['event_id'] ?? 0);
if (!$eventId) {
    header('Location: events.php');
    exit;
}

$event = $db->prepare("SELECT event_id, event_name FROM tbl_events WHERE event_id = ?");
$event->execute([$eventId]);
$event = $event->fetch();
if (!$event) {
    header('Location: events.php');
    exit;
}

// ── POST handlers ────────────────────────────────────────────────────────────
$message = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $uploadDir = __DIR__ . '/../assets/uploads/teasers/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        $imgUrl = null;
        if (!empty($_FILES['teaser_image']['name']) && $_FILES['teaser_image']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['teaser_image']['name'], PATHINFO_EXTENSION));
            if (in_array($ext,['jpg','jpeg','png','webp','gif']) && $_FILES['teaser_image']['size'] <= 5242880) {
                $f = 'tsr_' . uniqid() . '.' . $ext;
                if (move_uploaded_file($_FILES['teaser_image']['tmp_name'], $uploadDir . $f)) {
                    $imgUrl = 'assets/uploads/teasers/' . $f;
                }
            }
        }
        if ($imgUrl) {
            $db->prepare("INSERT INTO tbl_event_teasers (event_id,image_url,artwork_title,artist_name,teaser_description,sort_order) VALUES (?,?,?,?,?,?)")
               ->execute([$eventId, $imgUrl, trim($_POST['artwork_title']??''), trim($_POST['artist_name']??''), trim($_POST['teaser_description']??''), (int)($_POST['sort_order']??0)]);
            $message = ['type'=>'success','text'=>'Teaser added successfully.'];
            $auditLog->logAction('Added Teaser','Event Teasers','Event ID: '.$eventId);
        } else {
            $message = ['type'=>'danger','text'=>'Please upload a valid image (JPG, PNG, WEBP — max 5MB).'];
        }

    } elseif ($action === 'update') {
        $tid = (int)($_POST['teaser_id'] ?? 0);
        $db->prepare("UPDATE tbl_event_teasers SET artwork_title=?,artist_name=?,teaser_description=?,sort_order=? WHERE teaser_id=? AND event_id=?")
           ->execute([trim($_POST['artwork_title']??''), trim($_POST['artist_name']??''), trim($_POST['teaser_description']??''), (int)($_POST['sort_order']??0), $tid, $eventId]);
        $message = ['type'=>'success','text'=>'Teaser updated.'];

    } elseif ($action === 'delete') {
        $tid = (int)($_POST['teaser_id'] ?? 0);
        $row = $db->prepare("SELECT image_url FROM tbl_event_teasers WHERE teaser_id=? AND event_id=?");
        $row->execute([$tid, $eventId]);
        $row = $row->fetch();
        if ($row) {
            $path = __DIR__ . '/../' . $row['image_url'];
            if (file_exists($path)) @unlink($path);
            $db->prepare("DELETE FROM tbl_event_teasers WHERE teaser_id=? AND event_id=?")->execute([$tid, $eventId]);
            $message = ['type'=>'success','text'=>'Teaser deleted.'];
        }
    }
}

// ── Fetch teasers ─────────────────────────────────────────────────────────────
$teasers = $db->prepare("SELECT * FROM tbl_event_teasers WHERE event_id=? ORDER BY sort_order ASC, teaser_id ASC");
$teasers->execute([$eventId]);
$teasers = $teasers->fetchAll();
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-images"></i> Teaser Gallery</h1>
        <p class="page-subtitle">
            <a href="events.php" style="color:var(--gold-dark);text-decoration:none;"><i class="fas fa-arrow-left fa-xs"></i> Event Calendar</a>
            &nbsp;›&nbsp; <?php echo htmlspecialchars($event['event_name']); ?>
        </p>
    </div>
    <div class="page-actions">
        <button class="btn btn-gold btn-sm" onclick="openModal('addTeaserModal')">
            <i class="fas fa-plus"></i> Add Teaser
        </button>
        <a href="event-registrations.php?event_id=<?php echo $eventId; ?>" class="btn btn-secondary btn-sm">
            <i class="fas fa-users"></i> Registrations
        </a>
    </div>
</div>

<?php if ($message): ?>
<div class="alert alert-<?php echo $message['type']; ?>">
    <div class="alert-icon"><?php echo $message['type']==='success'?'<i class="fas fa-check"></i>':'<i class="fas fa-triangle-exclamation"></i>'; ?></div>
    <div class="alert-body"><?php echo htmlspecialchars($message['text']); ?></div>
</div>
<?php endif; ?>

<!-- Teaser grid -->
<?php if (!empty($teasers)): ?>
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:1.25rem;margin-bottom:2rem;">
    <?php foreach ($teasers as $t): ?>
    <div class="card" style="overflow:hidden;display:flex;flex-direction:column;">
        <div style="aspect-ratio:4/3;overflow:hidden;background:#f0ebe2;">
            <img src="<?php echo BASE_URL.htmlspecialchars($t['image_url']); ?>" alt=""
                 style="width:100%;height:100%;object-fit:cover;">
        </div>
        <div style="padding:1rem;flex:1;display:flex;flex-direction:column;gap:0.25rem;">
            <div style="font-weight:700;color:var(--wood-dark);font-size:0.9rem;">
                <?php echo htmlspecialchars($t['artwork_title'] ?: '(No title)'); ?>
            </div>
            <?php if ($t['artist_name']): ?>
            <div style="font-size:0.78rem;color:var(--gold-dark);"><i class="fas fa-palette fa-xs"></i> <?php echo htmlspecialchars($t['artist_name']); ?></div>
            <?php endif; ?>
            <?php if ($t['teaser_description']): ?>
            <div style="font-size:0.75rem;color:var(--wood-medium);line-height:1.5;margin-top:0.25rem;"><?php echo htmlspecialchars(mb_strimwidth($t['teaser_description'],0,80,'…')); ?></div>
            <?php endif; ?>
            <div style="font-size:0.7rem;color:var(--wood-medium);margin-top:0.25rem;">Order: <?php echo (int)$t['sort_order']; ?></div>
        </div>
        <div style="padding:0.65rem 1rem;border-top:1px solid rgba(200,161,101,0.15);display:flex;gap:0.5rem;">
            <button class="btn btn-sm btn-secondary" style="flex:1;"
                    onclick='openEditTeaser(<?php echo htmlspecialchars(json_encode($t),ENT_QUOTES); ?>)'>
                <i class="fas fa-pen"></i> Edit
            </button>
            <form method="POST" onsubmit="return confirm('Delete this teaser?')">
                <input type="hidden" name="action"    value="delete">
                <input type="hidden" name="teaser_id" value="<?php echo $t['teaser_id']; ?>">
                <button type="submit" class="btn btn-sm btn-danger btn-icon"><i class="fas fa-trash"></i></button>
            </form>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php else: ?>
<div class="ap-empty" style="margin-bottom:2rem;">
    <div class="ap-empty-icon"><i class="fas fa-images"></i></div>
    <div class="ap-empty-title">No teasers yet</div>
    <div class="ap-empty-text">Upload artwork previews to give visitors a glimpse of what to expect at this event.</div>
    <button class="btn btn-gold" onclick="openModal('addTeaserModal')"><i class="fas fa-plus"></i> Add First Teaser</button>
</div>
<?php endif; ?>

<!-- ── Add Teaser Modal ─────────────────────────────────────────────────────── -->
<div class="modal-overlay" id="addTeaserModal">
    <div class="modal">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fas fa-image"></i> Add Teaser Artwork</h3>
            <button class="modal-close" onclick="closeModal('addTeaserModal')">&times;</button>
        </div>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="add">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Artwork Image <span style="color:#dc3545;">*</span></label>
                    <input type="file" name="teaser_image" class="form-control" accept="image/*" required onchange="previewTeaser(this,'addPreview')">
                    <img id="addPreview" src="" alt="" style="display:none;width:100%;max-height:220px;object-fit:cover;border-radius:var(--radius);margin-top:0.5rem;">
                </div>
                <div class="form-group">
                    <label class="form-label">Artwork Title</label>
                    <input type="text" name="artwork_title" class="form-control" placeholder="e.g. Pagbabago ni Maria" maxlength="255">
                </div>
                <div class="form-group">
                    <label class="form-label">Artist Name</label>
                    <input type="text" name="artist_name" class="form-control" placeholder="Artist's name" maxlength="255">
                </div>
                <div class="form-group">
                    <label class="form-label">Short Description</label>
                    <textarea name="teaser_description" class="form-control" rows="3" placeholder="Brief description of this artwork or what visitors can expect..."></textarea>
                </div>
                <div class="form-group mb-0">
                    <label class="form-label">Display Order</label>
                    <input type="number" name="sort_order" class="form-control" value="0" min="0">
                    <div class="form-help">Lower numbers appear first in the gallery.</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('addTeaserModal')">Cancel</button>
                <button type="submit" class="btn btn-gold"><i class="fas fa-plus"></i> Add Teaser</button>
            </div>
        </form>
    </div>
</div>

<!-- ── Edit Teaser Modal ─────────────────────────────────────────────────────── -->
<div class="modal-overlay" id="editTeaserModal">
    <div class="modal">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fas fa-pen"></i> Edit Teaser</h3>
            <button class="modal-close" onclick="closeModal('editTeaserModal')">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action"    value="update">
            <input type="hidden" name="teaser_id" id="editTeaserId">
            <div class="modal-body">
                <div id="editTeaserImgWrap" style="margin-bottom:1rem;border-radius:var(--radius);overflow:hidden;max-height:180px;">
                    <img id="editTeaserImg" src="" alt="" style="width:100%;object-fit:cover;max-height:180px;">
                </div>
                <div class="form-group">
                    <label class="form-label">Artwork Title</label>
                    <input type="text" name="artwork_title" id="editTeaserTitle" class="form-control" maxlength="255">
                </div>
                <div class="form-group">
                    <label class="form-label">Artist Name</label>
                    <input type="text" name="artist_name" id="editTeaserArtist" class="form-control" maxlength="255">
                </div>
                <div class="form-group">
                    <label class="form-label">Short Description</label>
                    <textarea name="teaser_description" id="editTeaserDesc" class="form-control" rows="3"></textarea>
                </div>
                <div class="form-group mb-0">
                    <label class="form-label">Display Order</label>
                    <input type="number" name="sort_order" id="editTeaserOrder" class="form-control" min="0">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('editTeaserModal')">Cancel</button>
                <button type="submit" class="btn btn-gold"><i class="fas fa-save"></i> Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
function previewTeaser(input, previewId) {
    const img = document.getElementById(previewId);
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => { img.src = e.target.result; img.style.display = 'block'; };
        reader.readAsDataURL(input.files[0]);
    }
}
function openEditTeaser(t) {
    document.getElementById('editTeaserId').value    = t.teaser_id;
    document.getElementById('editTeaserImg').src     = '<?php echo BASE_URL; ?>' + t.image_url;
    document.getElementById('editTeaserTitle').value  = t.artwork_title || '';
    document.getElementById('editTeaserArtist').value = t.artist_name   || '';
    document.getElementById('editTeaserDesc').value   = t.teaser_description || '';
    document.getElementById('editTeaserOrder').value  = t.sort_order || 0;
    openModal('editTeaserModal');
}
</script>

<?php require_once 'footer.php'; ?>
