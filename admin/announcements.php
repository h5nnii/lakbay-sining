<?php
/**
 * Content Management — SAN JUAN Cultural Art Hub
 */

$pageTitle = 'Content Management';
require_once 'header.php';

require_once __DIR__ . '/../models/Announcement.php';
require_once __DIR__ . '/../models/AuditLog.php';

$announcementModel = new Announcement();
$auditLog          = new AuditLog();

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create_announcement') {
        $r = $announcementModel->createAnnouncement([
            'title'      => $_POST['title'] ?? '',
            'content'    => $_POST['content'] ?? '',
            'expires_at' => !empty($_POST['expires_at']) ? $_POST['expires_at'] : null,
            'created_by' => $_SESSION['user_id'],
        ]);
        $message = $r['success']
            ? ['type' => 'success', 'text' => 'Announcement published successfully.']
            : ['type' => 'danger',  'text' => 'Failed to publish announcement.'];
        if ($r['success']) $auditLog->logAction('Published Announcement', 'Content Management', 'Title: ' . ($_POST['title'] ?? ''));

    } elseif ($action === 'delete_announcement') {
        $id   = (int)($_POST['announcement_id'] ?? 0);
        $stmt = $db->prepare("DELETE FROM tbl_announcements WHERE announcement_id = ?");
        $stmt->execute([$id]);
        $message = ['type' => 'success', 'text' => 'Announcement deleted.'];
        $auditLog->logAction('Deleted Announcement', 'Content Management', 'ID: ' . $id);

    } elseif ($action === 'set_featured') {
        $artworkId = (int)($_POST['artwork_id'] ?? 0);
        $db->exec("UPDATE tbl_artworks SET is_featured = 0, status = CASE WHEN status = 'Featured' THEN 'Approved' ELSE status END");
        $stmt = $db->prepare("UPDATE tbl_artworks SET is_featured = 1, status = 'Featured' WHERE artwork_id = ?");
        $stmt->execute([$artworkId]);
        $message = ['type' => 'success', 'text' => 'Featured artwork updated on the public portal.'];
        $auditLog->logAction('Set Featured Artwork', 'Content Management', 'Artwork ID: ' . $artworkId);

    } elseif ($action === 'set_artist_of_month') {
        $artistId = (int)($_POST['artist_id'] ?? 0);
        $db->exec("UPDATE tbl_artists SET is_artist_of_month = 0");
        $stmt = $db->prepare("UPDATE tbl_artists SET is_artist_of_month = 1 WHERE artist_id = ?");
        $stmt->execute([$artistId]);
        $message = ['type' => 'success', 'text' => 'Artist of the Month updated on the public portal.'];
        $auditLog->logAction('Set Artist of the Month', 'Content Management', 'Artist ID: ' . $artistId);

    } elseif ($action === 'toggle_publish') {
        $id   = (int)($_POST['announcement_id'] ?? 0);
        $stmt = $db->prepare("UPDATE tbl_announcements SET is_published = NOT is_published WHERE announcement_id = ?");
        $stmt->execute([$id]);
        $message = ['type' => 'success', 'text' => 'Announcement status updated.'];
    }
}

$announcements = $db->query("
    SELECT a.*, u.full_name AS created_by_name
    FROM tbl_announcements a
    LEFT JOIN tbl_users u ON a.created_by = u.user_id
    ORDER BY a.created_at DESC
    LIMIT 20
")->fetchAll();

$featuredArtwork = $db->query("
    SELECT a.*, u.full_name AS artist_name
    FROM tbl_artworks a
    JOIN tbl_artists ar ON a.artist_id = ar.artist_id
    JOIN tbl_users u ON ar.user_id = u.user_id
    WHERE a.is_featured = 1
    LIMIT 1
")->fetch();

$publishedArtworks = $db->query("
    SELECT a.artwork_id, a.title, a.image_url, u.full_name AS artist_name
    FROM tbl_artworks a
    JOIN tbl_artists ar ON a.artist_id = ar.artist_id
    JOIN tbl_users u ON ar.user_id = u.user_id
    WHERE a.status IN ('Approved','Featured')
    ORDER BY a.created_at DESC
    LIMIT 30
")->fetchAll();

$artistOfMonth = $db->query("
    SELECT art.artist_id, u.full_name AS name, art.specialization, art.profile_image
    FROM tbl_artists art
    JOIN tbl_users u ON art.user_id = u.user_id
    WHERE art.is_artist_of_month = 1
    LIMIT 1
")->fetch();

$verifiedArtists = $db->query("
    SELECT art.artist_id, u.full_name AS name, art.specialization
    FROM tbl_artists art
    JOIN tbl_users u ON art.user_id = u.user_id
    WHERE art.verification_status = 'Verified'
    ORDER BY u.full_name ASC
")->fetchAll();
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-newspaper"></i> Content Management</h1>
        <p class="page-subtitle">Manage featured content, announcements, and public portal articles</p>
    </div>
    <div class="page-actions">
        <button class="btn btn-gold btn-sm" onclick="openModal('newAnnouncementModal')"><i class="fas fa-plus"></i> New Announcement</button>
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

<!-- Tabs -->
<div data-tabs>
    <div class="tab-nav">
        <button class="tab-btn active" onclick="switchTab('tabArtwork',this)"><i class="fas fa-image"></i> Featured Artwork</button>
        <button class="tab-btn" onclick="switchTab('tabArtistMonth',this)"><i class="fas fa-user-star"></i> Artist of the Month</button>
        <button class="tab-btn" onclick="switchTab('tabAnnouncements',this)"><i class="fas fa-bullhorn"></i> Announcements</button>
        <button class="tab-btn" onclick="switchTab('tabArchive',this)"><i class="fas fa-book"></i> Cultural Archive</button>
    </div>

    <!-- Featured Artwork Tab -->
    <div class="tab-panel active" id="tabArtwork">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;">
            <div class="card">
                <div class="card-header">
                    <div class="card-title"><i class="fas fa-star"></i> Currently Featured</div>
                </div>
                <div class="card-body">
                    <?php if ($featuredArtwork): ?>
                        <div style="width:100%;aspect-ratio:16/9;background:var(--parchment);border-radius:var(--radius-md);overflow:hidden;margin-bottom:1rem;">
                            <?php if (!empty($featuredArtwork['image_url'])): ?>
                                <img src="<?php echo BASE_URL . ltrim(htmlspecialchars($featuredArtwork['image_url']), '/'); ?>"
                                     alt="Featured" style="width:100%;height:100%;object-fit:cover;">
                            <?php else: ?>
                                <div class="flex-center" style="height:100%;font-size:4rem;opacity:0.25;color:var(--wood-medium);">
                                    <i class="fas fa-image"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                        <h4 style="color:var(--wood-dark);"><?php echo htmlspecialchars($featuredArtwork['title']); ?></h4>
                        <p style="font-size:0.85rem;color:var(--gold-dark);"><i class="fas fa-palette"></i> <?php echo htmlspecialchars($featuredArtwork['artist_name']); ?></p>
                        <p class="text-sm text-muted"><?php echo htmlspecialchars(mb_strimwidth($featuredArtwork['description'] ?? '', 0, 130, '…')); ?></p>
                        <span class="badge badge-gold"><i class="fas fa-star"></i> Featured on Public Portal</span>
                    <?php else: ?>
                        <div class="text-center" style="padding:2rem;color:var(--wood-medium);font-style:italic;">
                            <div style="font-size:2.5rem;opacity:0.25;margin-bottom:0.75rem;"><i class="fas fa-star"></i></div>
                            No featured artwork selected
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><div class="card-title"><i class="fas fa-wrench"></i> Change Featured Artwork</div></div>
                <div class="card-body">
                    <p class="text-sm text-muted mb-3">Select any published artwork to feature on the portal homepage.</p>
                    <form method="POST">
                        <input type="hidden" name="action" value="set_featured">
                        <div class="form-group">
                            <label class="form-label">Select Artwork</label>
                            <select name="artwork_id" class="form-control" required>
                                <option value="">— Choose an artwork —</option>
                                <?php foreach ($publishedArtworks as $aw): ?>
                                    <option value="<?php echo $aw['artwork_id']; ?>"
                                        <?php echo ($featuredArtwork && $featuredArtwork['artwork_id'] == $aw['artwork_id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($aw['title']); ?> — <?php echo htmlspecialchars($aw['artist_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-gold"><i class="fas fa-star"></i> Set as Featured</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Artist of the Month Tab -->
    <div class="tab-panel" id="tabArtistMonth">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;">
            <!-- Current -->
            <div class="card">
                <div class="card-header"><div class="card-title"><i class="fas fa-star"></i> Currently Artist of the Month</div></div>
                <div class="card-body">
                    <?php if ($artistOfMonth): ?>
                        <div style="display:flex;align-items:center;gap:1rem;margin-bottom:1rem;">
                            <div style="width:64px;height:64px;border-radius:50%;overflow:hidden;background:var(--wood-medium);display:flex;align-items:center;justify-content:center;font-size:1.5rem;color:#fff;font-family:'Cinzel',serif;flex-shrink:0;">
                                <?php if (!empty($artistOfMonth['profile_image'])): ?>
                                    <img src="<?php echo BASE_URL . htmlspecialchars($artistOfMonth['profile_image']); ?>" style="width:100%;height:100%;object-fit:cover;" onerror="this.style.display='none'">
                                <?php else: ?>
                                    <?php echo strtoupper(substr($artistOfMonth['name'],0,1)); ?>
                                <?php endif; ?>
                            </div>
                            <div>
                                <h4 style="color:var(--wood-dark);margin:0 0 0.2rem;"><?php echo htmlspecialchars($artistOfMonth['name']); ?></h4>
                                <p style="font-size:0.82rem;color:var(--gold-dark);margin:0;"><?php echo htmlspecialchars($artistOfMonth['specialization'] ?? ''); ?></p>
                            </div>
                        </div>
                        <span class="badge badge-gold"><i class="fas fa-star"></i> Artist of the Month</span>
                    <?php else: ?>
                        <div class="text-center" style="padding:2rem;color:var(--wood-medium);font-style:italic;">
                            <div style="font-size:2.5rem;opacity:0.25;margin-bottom:0.75rem;"><i class="fas fa-user-star"></i></div>
                            No Artist of the Month selected
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <!-- Select -->
            <div class="card">
                <div class="card-header"><div class="card-title"><i class="fas fa-wrench"></i> Set Artist of the Month</div></div>
                <div class="card-body">
                    <p class="text-sm text-muted mb-3">Select a verified artist to spotlight on the homepage.</p>
                    <form method="POST">
                        <input type="hidden" name="action" value="set_artist_of_month">
                        <div class="form-group">
                            <label class="form-label">Select Artist</label>
                            <select name="artist_id" class="form-control" required>
                                <option value="">— Choose an artist —</option>
                                <?php foreach ($verifiedArtists as $ar): ?>
                                    <option value="<?php echo $ar['artist_id']; ?>"
                                        <?php echo ($artistOfMonth && $artistOfMonth['artist_id'] == $ar['artist_id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($ar['name']); ?>
                                        <?php echo $ar['specialization'] ? ' — ' . htmlspecialchars($ar['specialization']) : ''; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-gold"><i class="fas fa-star"></i> Set as Artist of the Month</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Announcements Tab -->
    <div class="tab-panel" id="tabAnnouncements">
        <div class="card">
            <div class="card-header">
                <div class="card-title"><i class="fas fa-bullhorn"></i> Published Announcements</div>
                <button class="btn btn-gold btn-sm" onclick="openModal('newAnnouncementModal')"><i class="fas fa-plus"></i> New</button>
            </div>
            <div class="card-body" style="padding:0;">
                <?php if (!empty($announcements)): ?>
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Title</th>
                                    <th>Created By</th>
                                    <th>Created</th>
                                    <th>Expires</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($announcements as $ann): ?>
                                    <tr>
                                        <td><strong class="text-brown"><?php echo htmlspecialchars($ann['title']); ?></strong></td>
                                        <td class="text-sm"><?php echo htmlspecialchars($ann['created_by_name'] ?? ''); ?></td>
                                        <td class="text-xs text-muted"><?php echo date('M j, Y', strtotime($ann['created_at'])); ?></td>
                                        <td class="text-xs text-muted"><?php echo $ann['expires_at'] ? date('M j, Y', strtotime($ann['expires_at'])) : '—'; ?></td>
                                        <td>
                                            <?php if ($ann['is_published']): ?>
                                                <span class="badge badge-success" style="font-size:0.68rem;"><i class="fas fa-circle fa-xs"></i> Live</span>
                                            <?php else: ?>
                                                <span class="badge badge-light" style="font-size:0.68rem;"><i class="fas fa-circle fa-xs" style="opacity:0.4;"></i> Draft</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="flex gap-1">
                                                <form method="POST" style="display:inline;">
                                                    <input type="hidden" name="action" value="toggle_publish">
                                                    <input type="hidden" name="announcement_id" value="<?php echo $ann['announcement_id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline btn-icon"
                                                            title="<?php echo $ann['is_published'] ? 'Unpublish' : 'Publish'; ?>">
                                                        <?php echo $ann['is_published']
                                                            ? '<i class="fas fa-bell-slash"></i>'
                                                            : '<i class="fas fa-lightbulb"></i>'; ?>
                                                    </button>
                                                </form>
                                                <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this announcement?')">
                                                    <input type="hidden" name="action" value="delete_announcement">
                                                    <input type="hidden" name="announcement_id" value="<?php echo $ann['announcement_id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-danger btn-icon" title="Delete"><i class="fas fa-trash"></i></button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center" style="padding:3rem;color:var(--wood-medium);font-style:italic;">
                        <div style="font-size:3rem;opacity:0.25;margin-bottom:0.75rem;"><i class="fas fa-bullhorn"></i></div>
                        No announcements yet. Create one to display on the public portal.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Archive Tab -->
    <div class="tab-panel" id="tabArchive">
        <div class="card">
            <div class="card-header">
                <div class="card-title"><i class="fas fa-book"></i> Cultural Archive</div>
                <a href="archive.php" class="btn btn-gold btn-sm">Full Archive Manager <i class="fas fa-arrow-right"></i></a>
            </div>
            <div class="card-body">
                <?php
                $archiveItems = $db->query("
                    SELECT ar.archive_id, ar.title, ar.media_type, ar.is_published, ar.date_published, c.category_name
                    FROM tbl_archive ar
                    JOIN tbl_categories c ON ar.category_id = c.category_id
                    ORDER BY ar.created_at DESC LIMIT 10
                ")->fetchAll();
                ?>
                <?php if (!empty($archiveItems)): ?>
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr><th>Title</th><th>Category</th><th>Type</th><th>Published</th><th>Date</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($archiveItems as $it): ?>
                                    <tr>
                                        <td class="fw-600 text-brown"><?php echo htmlspecialchars($it['title']); ?></td>
                                        <td class="text-sm"><?php echo htmlspecialchars($it['category_name']); ?></td>
                                        <td><span class="badge badge-dark" style="font-size:0.68rem;"><?php echo htmlspecialchars($it['media_type']); ?></span></td>
                                        <td><?php echo $it['is_published']
                                            ? '<span class="badge badge-success" style="font-size:.68rem;"><i class="fas fa-check"></i> Yes</span>'
                                            : '<span class="badge badge-light" style="font-size:.68rem;">Draft</span>'; ?></td>
                                        <td class="text-xs text-muted"><?php echo $it['date_published'] ? date('M j, Y', strtotime($it['date_published'])) : '—'; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center" style="padding:2rem;color:var(--wood-medium);font-style:italic;">No archive content yet.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- New Announcement Modal -->
<div class="modal-overlay" id="newAnnouncementModal">
    <div class="modal modal-lg">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fas fa-bullhorn"></i> New Announcement</h3>
            <button class="modal-close" onclick="closeModal('newAnnouncementModal')">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="create_announcement">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Title *</label>
                    <input type="text" name="title" class="form-control" placeholder="Announcement title…" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Content *</label>
                    <textarea name="content" class="form-control" rows="5" placeholder="Write your announcement…" required></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Expiry Date (optional)</label>
                    <input type="datetime-local" name="expires_at" class="form-control">
                    <div class="form-help">Leave blank to keep the announcement active indefinitely.</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('newAnnouncementModal')">Cancel</button>
                <button type="submit" class="btn btn-gold"><i class="fas fa-lightbulb"></i> Publish</button>
            </div>
        </form>
    </div>
</div>

<?php require_once 'footer.php'; ?>
