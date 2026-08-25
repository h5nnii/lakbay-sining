<?php
/**
 * User Logs — SAN JUAN Cultural Art Hub
 */

$pageTitle = 'User Logs';
require_once 'header.php';

require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/AuditLog.php';

$userModel = new User();
$auditLog  = new AuditLog();

$db     = getDB();
$page   = max(1, (int)($_GET['page'] ?? 1));
$search = $_GET['search'] ?? '';
$role   = $_GET['role'] ?? '';
$action = $_GET['action'] ?? 'list';

$message = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['action'] ?? '';
    $userId     = (int)($_POST['user_id'] ?? 0);

    if ($postAction === 'create') {
        $r = $userModel->createUser($_POST);
        $message = $r['success']
            ? ['type' => 'success', 'text' => 'User created successfully.']
            : ['type' => 'danger',  'text' => $r['message']];
        if ($r['success']) $auditLog->logAction('Created User', 'User Logs', 'Email: ' . ($_POST['email'] ?? ''));
        $action = 'list';

    } elseif ($postAction === 'update' && $userId) {
        $r = $userModel->updateUser($userId, $_POST);
        $message = $r['success']
            ? ['type' => 'success', 'text' => 'User updated successfully.']
            : ['type' => 'danger',  'text' => $r['message']];
        if ($r['success']) $auditLog->logAction('Updated User', 'User Logs', 'User ID: ' . $userId);
        $action = 'list';

    } elseif ($postAction === 'delete' && $userId) {
        $r = $userModel->deleteUser($userId);
        $message = $r['success']
            ? ['type' => 'success', 'text' => 'User deleted.']
            : ['type' => 'danger',  'text' => $r['message']];
        if ($r['success']) $auditLog->logAction('Deleted User', 'User Logs', 'User ID: ' . $userId);

    } elseif ($postAction === 'status' && $userId) {
        $r = $userModel->updateStatus($userId, $_POST['status'] ?? 'Active');
        $message = $r['success']
            ? ['type' => 'success', 'text' => 'User status updated.']
            : ['type' => 'danger',  'text' => 'Failed to update status.'];
    }
}

$filters = [];
if (!empty($search)) $filters['search'] = $search;
if (!empty($role))   $filters['role']   = $role;

$result     = $userModel->getAllUsers($page, 15, $filters);
$users      = $result['data']['users']      ?? [];
$pagination = $result['data']['pagination'] ?? [];

try {
    $logsStmt = $db->prepare("
        SELECT al.*, u.full_name AS admin_name
        FROM tbl_audit_logs al
        LEFT JOIN tbl_users u ON al.administrator_id = u.user_id
        ORDER BY al.timestamp DESC
        LIMIT 8
    ");
    $logsStmt->execute();
    $recentLogs = $logsStmt->fetchAll();
} catch (PDOException $e) {
    $recentLogs = [];
}

$roleCounts = $db->query("SELECT role, COUNT(*) as cnt FROM tbl_users GROUP BY role")->fetchAll();
$roleMap = ['All' => 0];
foreach ($roleCounts as $rc) {
    $roleMap[$rc['role']] = (int)$rc['cnt'];
    $roleMap['All'] += (int)$rc['cnt'];
}

$editUser = null;
if ($action === 'edit' && !empty($_GET['id'])) {
    $editResult = $userModel->getUserById((int)$_GET['id']);
    $editUser   = $editResult['data'] ?? null;
}
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-clipboard-list"></i> User Logs</h1>
        <p class="page-subtitle">Manage all platform users and monitor activity logs</p>
    </div>
    <div class="page-actions">
        <a href="?action=create" class="btn btn-gold btn-sm"><i class="fas fa-plus"></i> Add User</a>
        <a href="audit_logs.php" class="btn btn-secondary btn-sm">Full Audit Logs <i class="fas fa-arrow-right"></i></a>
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

<?php if ($action === 'create' || $action === 'edit'): ?>
<div class="card" style="max-width:640px;margin:0 auto 2rem;">
    <div class="card-header">
        <div class="card-title">
            <?php echo $action === 'create'
                ? '<i class="fas fa-plus"></i> Add New User'
                : '<i class="fas fa-pen"></i> Edit User'; ?>
        </div>
        <a href="users.php" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> Back</a>
    </div>
    <form method="POST" class="card-body">
        <input type="hidden" name="action" value="<?php echo $action === 'create' ? 'create' : 'update'; ?>">
        <?php if ($editUser): ?>
            <input type="hidden" name="user_id" value="<?php echo $editUser['user_id']; ?>">
        <?php endif; ?>

        <div class="form-row cols-2">
            <div class="form-group">
                <label class="form-label">Full Name *</label>
                <input type="text" name="full_name" class="form-control"
                       value="<?php echo htmlspecialchars($editUser['full_name'] ?? ''); ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label">Email Address *</label>
                <input type="email" name="email" class="form-control"
                       value="<?php echo htmlspecialchars($editUser['email'] ?? ''); ?>" required>
            </div>
        </div>

        <?php if ($action === 'create'): ?>
            <div class="form-group">
                <label class="form-label">Password *</label>
                <input type="password" name="password" class="form-control"
                       placeholder="Minimum 8 characters" minlength="8" required>
            </div>
        <?php endif; ?>

        <div class="form-row cols-2">
            <div class="form-group">
                <label class="form-label">Role *</label>
                <select name="role" class="form-control" required>
                    <option value="">Select Role…</option>
                    <option value="Super Administrator" <?php echo ($editUser['role'] ?? '') === 'Super Administrator' ? 'selected' : ''; ?>>Super Administrator</option>
                    <option value="Artist"             <?php echo ($editUser['role'] ?? '') === 'Artist'             ? 'selected' : ''; ?>>Artist</option>
                </select>
            </div>
            <?php if ($action === 'edit'): ?>
                <div class="form-group">
                    <label class="form-label">Status *</label>
                    <select name="status" class="form-control" required>
                        <option value="Active"    <?php echo ($editUser['status'] ?? '') === 'Active'    ? 'selected' : ''; ?>>Active</option>
                        <option value="Inactive"  <?php echo ($editUser['status'] ?? '') === 'Inactive'  ? 'selected' : ''; ?>>Inactive</option>
                        <option value="Suspended" <?php echo ($editUser['status'] ?? '') === 'Suspended' ? 'selected' : ''; ?>>Suspended</option>
                    </select>
                </div>
            <?php endif; ?>
        </div>

        <div class="flex gap-2 mt-3">
            <button type="submit" class="btn btn-gold"><i class="fas fa-floppy-disk"></i> Save User</button>
            <a href="users.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>
<?php endif; ?>

<!-- Summary Row -->
<div class="flex gap-2 flex-wrap mb-3">
    <a href="users.php" class="btn btn-sm <?php echo empty($role) ? 'btn-primary' : 'btn-secondary'; ?>">
        All Users <strong>(<?php echo $roleMap['All']; ?>)</strong>
    </a>
    <a href="?role=Super+Administrator" class="btn btn-sm <?php echo $role === 'Super Administrator' ? 'btn-primary' : 'btn-secondary'; ?>">
        <i class="fas fa-user-shield"></i> Admins <strong>(<?php echo $roleMap['Super Administrator'] ?? 0; ?>)</strong>
    </a>
    <a href="?role=Artist" class="btn btn-sm <?php echo $role === 'Artist' ? 'btn-gold' : 'btn-secondary'; ?>">
        <i class="fas fa-palette"></i> Artists <strong>(<?php echo $roleMap['Artist'] ?? 0; ?>)</strong>
    </a>
    <a href="website-analytics.php" class="btn btn-sm btn-secondary" title="Track anonymous public visitors">
        <i class="fas fa-chart-line"></i> Website Analytics
    </a>
</div>

<div style="display:grid;grid-template-columns:1fr 360px;gap:1.5rem;">

    <!-- Users Table -->
    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-users"></i> Users</div>
            <form method="GET" class="search-bar" style="max-width:280px;">
                <input type="text" name="search" class="search-input"
                       placeholder="Search users…" value="<?php echo htmlspecialchars($search); ?>">
                <?php if (!empty($role)): ?><input type="hidden" name="role" value="<?php echo htmlspecialchars($role); ?>"><?php endif; ?>
            </form>
        </div>
        <div class="card-body" style="padding:0;">
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Last Login</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($users)): ?>
                            <?php foreach ($users as $u): ?>
                                <tr>
                                    <td class="fw-600 text-brown"><?php echo htmlspecialchars($u['full_name']); ?></td>
                                    <td class="text-sm"><?php echo htmlspecialchars($u['email']); ?></td>
                                    <td>
                                        <?php
                                            $r   = $u['role'];
                                            $rcl = $r === 'Super Administrator' ? 'badge-dark' : 'badge-gold';
                                            $vs  = $u['verification_status'] ?? null;
                                        ?>
                                        <span class="badge <?php echo $rcl; ?>" style="font-size:0.68rem;"><?php echo htmlspecialchars($r); ?></span>
                                        <?php if ($r === 'Artist' && $vs !== null): ?>
                                            <?php if ($vs === 'Pending'): ?>
                                                <span class="badge badge-warning" style="font-size:0.63rem;display:block;margin-top:0.2rem;">
                                                    <i class="fas fa-hourglass-half"></i> Pending Approval
                                                </span>
                                            <?php elseif ($vs === 'Verified'): ?>
                                                <span class="badge badge-success" style="font-size:0.63rem;display:block;margin-top:0.2rem;">
                                                    <i class="fas fa-check"></i> Verified
                                                </span>
                                            <?php elseif ($vs === 'Rejected'): ?>
                                                <span class="badge badge-danger" style="font-size:0.63rem;display:block;margin-top:0.2rem;">
                                                    <i class="fas fa-xmark"></i> Rejected
                                                </span>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php
                                            $st  = $u['status'];
                                            $scl = $st === 'Active' ? 'badge-success' : ($st === 'Suspended' ? 'badge-danger' : 'badge-warning');
                                        ?>
                                        <span class="badge <?php echo $scl; ?>" style="font-size:0.68rem;">
                                            <span class="status-dot <?php echo strtolower($st); ?>"></span><?php echo htmlspecialchars($st); ?>
                                        </span>
                                    </td>
                                    <td class="text-xs text-muted">
                                        <?php echo $u['last_login'] ? date('M j, Y', strtotime($u['last_login'])) : 'Never'; ?>
                                    </td>
                                    <td>
                                        <div class="flex gap-1">
                                            <a href="?action=edit&id=<?php echo $u['user_id']; ?>" class="btn btn-sm btn-outline btn-icon" title="Edit"><i class="fas fa-pen"></i></a>
                                            <?php if ($u['user_id'] !== (int)$_SESSION['user_id']): ?>
                                                <button class="btn btn-sm btn-danger btn-icon"
                                                        onclick="deleteUser(<?php echo $u['user_id']; ?>, '<?php echo htmlspecialchars(addslashes($u['full_name']), ENT_QUOTES); ?>')"
                                                        title="Delete"><i class="fas fa-trash"></i></button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center" style="padding:2.5rem;color:var(--wood-medium);font-style:italic;">
                                    No users found<?php echo !empty($search) ? ' for "'.htmlspecialchars($search).'"' : ''; ?>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php if (!empty($pagination) && ($pagination['total_pages'] ?? 1) > 1): ?>
            <div class="card-footer">
                <div class="pagination" style="padding:0;justify-content:flex-start;">
                    <?php
                        $tp = $pagination['total_pages'];
                        $cp = $pagination['current_page'];
                        for ($i = max(1,$cp-2); $i <= min($tp,$cp+2); $i++):
                    ?>
                        <a class="page-btn <?php echo $i === $cp ? 'active' : ''; ?>"
                           href="?page=<?php echo $i; ?><?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?><?php echo !empty($role) ? '&role='.urlencode($role) : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>
                </div>
                <span class="text-sm text-muted">Showing <?php echo count($users); ?> of <?php echo $pagination['total'] ?? 0; ?></span>
            </div>
        <?php endif; ?>
    </div>

    <!-- Recent Activity Logs -->
    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-clock"></i> Recent Activity</div>
            <a href="audit_logs.php" class="btn btn-secondary btn-sm">All <i class="fas fa-arrow-right"></i></a>
        </div>
        <div class="card-body" style="padding:0;">
            <?php if (!empty($recentLogs)): ?>
                <?php foreach ($recentLogs as $log): ?>
                    <div class="notif-item" style="padding:0.75rem 1.25rem;">
                        <div class="notif-icon"><i class="fas fa-gear"></i></div>
                        <div class="notif-body">
                            <div class="notif-text">
                                <strong><?php echo htmlspecialchars($log['action']); ?></strong>
                                &mdash; <?php echo htmlspecialchars($log['module']); ?>
                            </div>
                            <div class="notif-time">
                                <?php echo htmlspecialchars($log['admin_name'] ?? 'System'); ?>
                                &nbsp;&middot;&nbsp;
                                <?php echo date('M j, g:i a', strtotime($log['timestamp'])); ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="text-center" style="padding:2rem;color:var(--wood-medium);font-style:italic;">
                    No activity logs yet
                </div>
            <?php endif; ?>
        </div>
    </div>

</div>

<form id="deleteUserForm" method="POST" style="display:none;">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="user_id" id="deleteUserId">
</form>

<script>
function deleteUser(id, name){
    if(!confirm('Delete user "' + name + '"?\n\nThis action cannot be undone.')) return;
    document.getElementById('deleteUserId').value = id;
    document.getElementById('deleteUserForm').submit();
}
</script>

<?php require_once 'footer.php'; ?>
