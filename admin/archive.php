<?php
/**
 * Cultural Archive Manager — SAN JUAN Cultural Art Hub
 */

$pageTitle = 'Cultural Archive';
require_once 'header.php';
require_once __DIR__ . '/../models/AuditLog.php';

$auditLog = new AuditLog();
$db       = getDB();

$page      = max(1, (int)($_GET['page']   ?? 1));
$tab       = $_GET['tab']    ?? 'all';
$perPage   = 12;
$offset    = ($page - 1) * $perPage;

$message = null;
$editItem = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if (in_array($action, ['create', 'update'])) {
        $data = [
            'title'          => trim($_POST['title']       ?? ''),
            'description'    => trim($_POST['description'] ?? ''),
            'media_type'     => $_POST['media_type']  ?? 'Document',
            'category_id'    => (int)($_POST['category_id'] ?? 0),
            'date_published' => !empty($_POST['date_published']) ? $_POST['date_published'] : null,
            'source'         => trim($_POST['source']      ?? ''),
            'is_published'   => isset($_POST['is_published']) ? 1 : 0,
        ];

        if ($action === 'create') {
            $stmt = $db->prepare("
                INSERT INTO tbl_archive (title, description, media_type, category_id, date_published, source, is_published, created_by)
                VALUES (?,?,?,?,?,?,?,?)
            ");
            $ok = $stmt->execute([$data['title'],$data['description'],$data['media_type'],$data['category_id'],$data['date_published'],$data['source'],$data['is_published'],$_SESSION['user_id']]);
            $message = $ok
                ? ['type' => 'success', 'text' => 'Archive entry added successfully.']
                : ['type' => 'danger',  'text' => 'Failed to add entry.'];
            if ($ok) $auditLog->logAction('Added Archive Entry', 'Cultural Archive', 'Title: ' . $data['title']);
        } else {
            $id   = (int)($_POST['archive_id'] ?? 0);
            $stmt = $db->prepare("
                UPDATE tbl_archive SET title=?, description=?, media_type=?, category_id=?, date_published=?, source=?, is_published=?
                WHERE archive_id=?
            ");
            $ok = $stmt->execute([$data['title'],$data['description'],$data['media_type'],$data['category_id'],$data['date_published'],$data['source'],$data['is_published'],$id]);
            $message = $ok
                ? ['type' => 'success', 'text' => 'Entry updated.']
                : ['type' => 'danger',  'text' => 'Failed to update entry.'];
            if ($ok) $auditLog->logAction('Updated Archive Entry', 'Cultural Archive', 'ID: ' . $id);
        }

    } elseif ($action === 'toggle') {
        $id   = (int)($_POST['archive_id'] ?? 0);
        $stmt = $db->prepare("UPDATE tbl_archive SET is_published = NOT is_published WHERE archive_id = ?");
        $stmt->execute([$id]);
        $message = ['type' => 'success', 'text' => 'Entry visibility updated.'];

    } elseif ($action === 'delete') {
        $id   = (int)($_POST['archive_id'] ?? 0);
        $stmt = $db->prepare("DELETE FROM tbl_archive WHERE archive_id = ?");
        $stmt->execute([$id]);
        $message = ['type' => 'success', 'text' => 'Entry deleted.'];
        $auditLog->logAction('Deleted Archive Entry', 'Cultural Archive', 'ID: ' . $id);
    }
}

if (!empty($_GET['edit'])) {
    $stmt = $db->prepare("SELECT * FROM tbl_archive WHERE archive_id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editItem = $stmt->fetch();
}

$whereClause = '';
if ($tab === 'published')   $whereClause = 'WHERE ar.is_published = 1';
elseif ($tab === 'draft')   $whereClause = 'WHERE ar.is_published = 0';

$totalStmt = $db->query("SELECT COUNT(*) FROM tbl_archive ar $whereClause");
$total     = (int)$totalStmt->fetchColumn();
$totalPages = max(1, (int)ceil($total / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

$items = $db->query("
    SELECT ar.*, c.category_name, u.full_name AS created_by_name
    FROM tbl_archive ar
    LEFT JOIN tbl_categories c ON ar.category_id = c.category_id
    LEFT JOIN tbl_users u ON ar.created_by = u.user_id
    $whereClause
    ORDER BY ar.created_at DESC
    LIMIT $perPage OFFSET $offset
")->fetchAll();

$archiveCategories = $db->query("SELECT * FROM tbl_categories WHERE category_type = 'Archive' ORDER BY category_name")->fetchAll();
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-book"></i> Cultural Archive</h1>
        <p class="page-subtitle">Manage documents, photos, and historical records of San Juan&rsquo;s cultural heritage</p>
    </div>
    <div class="page-actions">
        <button class="btn btn-gold btn-sm" onclick="openModal('archiveModal')"><i class="fas fa-plus"></i> Add Entry</button>
        <?php if ($editItem): ?>
            <a href="archive.php" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> Cancel Edit</a>
        <?php endif; ?>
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

<!-- Filter Tabs -->
<div class="tab-nav" style="margin-bottom:1.5rem;">
    <a class="tab-btn <?php echo $tab === 'all'       ? 'active' : ''; ?>" href="?tab=all"><i class="fas fa-check"></i> All (<?php echo $total; ?>)</a>
    <a class="tab-btn <?php echo $tab === 'published' ? 'active' : ''; ?>" href="?tab=published">Published</a>
    <a class="tab-btn <?php echo $tab === 'draft'     ? 'active' : ''; ?>" href="?tab=draft"><i class="fas fa-circle fa-xs" style="opacity:0.4;"></i> Drafts</a>
</div>

<div class="card">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-book"></i> Archive Entries</div>
        <span class="text-sm text-muted"><?php echo $total; ?> records</span>
    </div>
    <div class="card-body" style="padding:0;">
        <?php if (!empty($items)): ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Category</th>
                            <th>Type</th>
                            <th>Source</th>
                            <th>Published</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td>
                                    <div class="fw-600 text-brown"><?php echo htmlspecialchars($item['title']); ?></div>
                                    <?php if (!empty($item['description'])): ?>
                                        <div class="text-xs text-muted"><?php echo htmlspecialchars(mb_strimwidth($item['description'], 0, 60, '…')); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-sm"><?php echo htmlspecialchars($item['category_name'] ?? '—'); ?></td>
                                <td><span class="badge badge-dark" style="font-size:0.67rem;"><?php echo htmlspecialchars($item['media_type']); ?></span></td>
                                <td class="text-xs text-muted"><?php echo htmlspecialchars($item['source'] ?? '—'); ?></td>
                                <td class="text-xs text-muted"><?php echo $item['date_published'] ? date('M j, Y', strtotime($item['date_published'])) : '—'; ?></td>
                                <td>
                                    <?php if ($item['is_published']): ?>
                                        <span class="badge badge-success" style="font-size:0.67rem;"><i class="fas fa-circle fa-xs" style="color:var(--success);"></i> Live</span>
                                    <?php else: ?>
                                        <span class="badge badge-light" style="font-size:0.67rem;"><i class="fas fa-circle fa-xs" style="opacity:0.4;"></i> Draft</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="flex gap-1">
                                        <a href="?edit=<?php echo $item['archive_id']; ?>&tab=<?php echo $tab; ?>" class="btn btn-sm btn-outline btn-icon" title="Edit" onclick="openModal('archiveModal')"><i class="fas fa-pen"></i></a>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="action" value="toggle">
                                            <input type="hidden" name="archive_id" value="<?php echo $item['archive_id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline btn-icon"
                                                    title="<?php echo $item['is_published'] ? 'Unpublish' : 'Publish'; ?>">
                                                <?php echo $item['is_published']
                                                    ? '<i class="fas fa-bell-slash"></i>'
                                                    : '<i class="fas fa-lightbulb"></i>'; ?>
                                            </button>
                                        </form>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this archive entry?')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="archive_id" value="<?php echo $item['archive_id']; ?>">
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
            <div class="text-center" style="padding:3.5rem;color:var(--wood-medium);font-style:italic;">
                <div style="font-size:3rem;opacity:0.2;margin-bottom:0.75rem;"><i class="fas fa-book"></i></div>
                No archive entries yet.
                <br><button onclick="openModal('archiveModal')" class="btn btn-gold btn-sm mt-3"><i class="fas fa-plus"></i> Add First Entry</button>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($totalPages > 1): ?>
        <div class="card-footer">
            <div class="pagination" style="padding:0;">
                <?php if ($page > 1): ?>
                    <a class="page-btn" href="?tab=<?php echo $tab; ?>&page=<?php echo $page-1; ?>"><i class="fas fa-arrow-left"></i></a>
                <?php endif; ?>
                <?php for ($i = max(1,$page-2); $i <= min($totalPages,$page+2); $i++): ?>
                    <a class="page-btn <?php echo $i === $page ? 'active' : ''; ?>"
                       href="?tab=<?php echo $tab; ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a>
                <?php endfor; ?>
                <?php if ($page < $totalPages): ?>
                    <a class="page-btn" href="?tab=<?php echo $tab; ?>&page=<?php echo $page+1; ?>"><i class="fas fa-arrow-right"></i></a>
                <?php endif; ?>
            </div>
            <span class="text-sm text-muted">Page <?php echo $page; ?> of <?php echo $totalPages; ?></span>
        </div>
    <?php endif; ?>
</div>

<!-- Archive Entry Modal -->
<div class="modal-overlay" id="archiveModal">
    <div class="modal modal-lg">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fas fa-book"></i> <?php echo $editItem ? 'Edit Archive Entry' : 'Add Archive Entry'; ?></h3>
            <button class="modal-close" onclick="closeModal('archiveModal')">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="<?php echo $editItem ? 'update' : 'create'; ?>">
            <?php if ($editItem): ?>
                <input type="hidden" name="archive_id" value="<?php echo $editItem['archive_id']; ?>">
            <?php endif; ?>
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Title *</label>
                    <input type="text" name="title" class="form-control"
                           value="<?php echo htmlspecialchars($editItem['title'] ?? ''); ?>" required>
                </div>
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label">Category *</label>
                        <select name="category_id" class="form-control" required>
                            <option value="">Select category…</option>
                            <?php foreach ($archiveCategories as $cat): ?>
                                <option value="<?php echo $cat['category_id']; ?>"
                                    <?php echo ($editItem['category_id'] ?? 0) == $cat['category_id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['category_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Media Type *</label>
                        <select name="media_type" class="form-control" required>
                            <?php foreach (['Document','Photo','Video','Audio','Manuscript','Map','Other'] as $mt): ?>
                                <option value="<?php echo $mt; ?>" <?php echo ($editItem['media_type'] ?? '') === $mt ? 'selected' : ''; ?>><?php echo $mt; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="3"><?php echo htmlspecialchars($editItem['description'] ?? ''); ?></textarea>
                </div>
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label">Source / Attribution</label>
                        <input type="text" name="source" class="form-control"
                               value="<?php echo htmlspecialchars($editItem['source'] ?? ''); ?>"
                               placeholder="e.g. San Juan Municipal Archives">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Date Published</label>
                        <input type="date" name="date_published" class="form-control"
                               value="<?php echo $editItem['date_published'] ?? ''; ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" style="display:flex;align-items:center;gap:0.6rem;cursor:pointer;">
                        <input type="checkbox" name="is_published" value="1"
                               <?php echo ($editItem['is_published'] ?? 0) ? 'checked' : ''; ?>>
                        Publish immediately (visible on public portal)
                    </label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('archiveModal')">Cancel</button>
                <button type="submit" class="btn btn-gold"><i class="fas fa-book"></i> <?php echo $editItem ? 'Save Changes' : 'Add Entry'; ?></button>
            </div>
        </form>
    </div>
</div>

<?php if ($editItem): ?>
    <script>document.addEventListener('DOMContentLoaded', function(){ openModal('archiveModal'); });</script>
<?php endif; ?>

<?php require_once 'footer.php'; ?>
