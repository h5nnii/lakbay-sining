<?php
/**
 * Audit Logs — SAN JUAN Cultural Art Hub
 */

/* ── Server-side CSV export (runs before any HTML output) ── */
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    require_once __DIR__ . '/../config/constants.php';
    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/../models/Auth.php';

    $auth = new Auth();
    if (!$auth->verifySession() || !$auth->isSuperAdmin()) { http_response_code(403); exit('Access denied.'); }

    require_once __DIR__ . '/../models/AuditLog.php';
    $al = new AuditLog();

    $exportFilters = [];
    if (!empty($_GET['module']))     $exportFilters['module']     = $_GET['module'];
    if (!empty($_GET['start_date'])) $exportFilters['start_date'] = $_GET['start_date'];
    if (!empty($_GET['end_date']))   $exportFilters['end_date']   = $_GET['end_date'];

    $allLogs  = $al->getAuditLogs(1, 50000, $exportFilters)['logs'] ?? [];
    $filename = 'lakbaysining_audit_logs_' . date('Ymd_His') . '.csv';

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: no-store, no-cache');
    header('Pragma: no-cache');

    $fp = fopen('php://output', 'w');
    fputs($fp, "\xEF\xBB\xBF"); // UTF-8 BOM — required for Excel
    fputcsv($fp, ['Log ID', 'Date', 'Time', 'Administrator', 'Role', 'Action', 'Module', 'Description', 'IP Address']);
    foreach ($allLogs as $l) {
        fputcsv($fp, [
            $l['log_id'],
            date('Y-m-d',  strtotime($l['timestamp'])),
            date('H:i:s',  strtotime($l['timestamp'])),
            $l['administrator_name'] ?? 'System',
            $l['administrator_role'] ?? '—',
            $l['action'],
            $l['module'],
            $l['description'] ?? '',
            $l['ip_address']  ?? '',
        ]);
    }
    fclose($fp);
    exit;
}

/* ── Normal page load ── */
$pageTitle = 'Audit Logs';
require_once 'header.php';
require_once __DIR__ . '/../models/AuditLog.php';

$auditLog = new AuditLog();

$page       = max(1, (int)($_GET['page']       ?? 1));
$module     = $_GET['module']     ?? '';
$startDate  = $_GET['start_date'] ?? '';
$endDate    = $_GET['end_date']   ?? '';

$filters = [];
if (!empty($module))    $filters['module']     = $module;
if (!empty($startDate)) $filters['start_date'] = $startDate;
if (!empty($endDate))   $filters['end_date']   = $endDate;

$logsResult = $auditLog->getAuditLogs($page, 25, $filters);
$logs       = $logsResult['logs']       ?? [];
$pagination = $logsResult['pagination'] ?? [];
$stats      = $auditLog->getLogsStatistics();

// Build export URL preserving active filters
$exportUrl = 'audit_logs.php?export=csv'
    . (!empty($module)    ? '&module='     . urlencode($module)    : '')
    . (!empty($startDate) ? '&start_date=' . urlencode($startDate) : '')
    . (!empty($endDate)   ? '&end_date='   . urlencode($endDate)   : '');
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-lock"></i> Audit Logs</h1>
        <p class="page-subtitle">Full history of all administrative actions on the platform</p>
    </div>
    <div class="page-actions">
        <a href="users.php" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> Back to User Logs</a>
        <a href="<?php echo htmlspecialchars($exportUrl); ?>" class="btn btn-gold btn-sm">
            <i class="fas fa-file-csv"></i> Export CSV
        </a>
    </div>
</div>

<!-- Stats Row -->
<div class="stats-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:1.5rem;">
    <div class="stat-card">
        <div class="stat-card-top brown"></div>
        <div class="stat-icon-wrap"><i class="fas fa-clipboard-list"></i></div>
        <div class="stat-label">Total Log Entries</div>
        <div class="stat-value"><?php echo number_format($stats['total_logs'] ?? 0); ?></div>
        <div class="stat-badge gold">All Time</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-top gold"></div>
        <div class="stat-icon-wrap" style="background:linear-gradient(135deg,var(--gold-dark),var(--gold));"><i class="fas fa-users"></i></div>
        <div class="stat-label">Modules Tracked</div>
        <div class="stat-value"><?php echo count($stats['by_module'] ?? []); ?></div>
        <div class="stat-badge gold">Distinct</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-top green"></div>
        <div class="stat-icon-wrap" style="background:linear-gradient(135deg,#1e8449,var(--success));"><i class="fas fa-gear"></i></div>
        <div class="stat-label">Action Types</div>
        <div class="stat-value"><?php echo count($stats['by_action'] ?? []); ?></div>
        <div class="stat-badge" style="background:var(--success-light);color:var(--success);">Unique</div>
    </div>
</div>

<!-- Filter Bar -->
<div class="card" style="margin-bottom:1.25rem;">
    <div class="card-body" style="padding:1rem 1.25rem;">
        <form method="GET" class="flex flex-wrap gap-2 items-center">
            <select name="module" class="form-control" style="max-width:200px;">
                <option value="">All Modules</option>
                <?php foreach ($stats['by_module'] ?? [] as $mod): ?>
                    <option value="<?php echo htmlspecialchars($mod['module']); ?>"
                        <?php echo $module === $mod['module'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($mod['module']); ?> (<?php echo $mod['count']; ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <div style="display:flex;align-items:center;gap:0.4rem;">
                <label style="font-size:0.78rem;color:var(--wood-medium);white-space:nowrap;">From</label>
                <input type="date" name="start_date" class="form-control" style="max-width:150px;"
                       value="<?php echo htmlspecialchars($startDate); ?>">
            </div>
            <div style="display:flex;align-items:center;gap:0.4rem;">
                <label style="font-size:0.78rem;color:var(--wood-medium);">To</label>
                <input type="date" name="end_date" class="form-control" style="max-width:150px;"
                       value="<?php echo htmlspecialchars($endDate); ?>">
            </div>
            <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-magnifying-glass"></i> Filter</button>
            <?php if (!empty($module) || !empty($startDate) || !empty($endDate)): ?>
                <a href="audit_logs.php" class="btn btn-secondary btn-sm"><i class="fas fa-xmark"></i> Clear</a>
            <?php endif; ?>
            <span class="text-sm text-muted" style="margin-left:auto;">
                Showing page <?php echo $page; ?> &mdash; <?php echo number_format($pagination['total'] ?? 0); ?> total entries
                <?php if (!empty($module) || !empty($startDate) || !empty($endDate)): ?>
                    <span style="color:var(--gold-dark);font-weight:600;">(filtered)</span>
                <?php endif; ?>
            </span>
        </form>
    </div>
</div>

<!-- Logs Table -->
<div class="card">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-clock"></i> Activity Timeline</div>
    </div>
    <div class="card-body" style="padding:0;">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Timestamp</th>
                        <th>Administrator</th>
                        <th>Action</th>
                        <th>Module</th>
                        <th>Description</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($logs)): ?>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td class="text-xs text-muted">#<?php echo $log['log_id']; ?></td>
                                <td class="text-xs text-muted" style="white-space:nowrap;">
                                    <?php echo date('M j, Y', strtotime($log['timestamp'])); ?><br>
                                    <span style="opacity:0.7;"><?php echo date('g:i:s a', strtotime($log['timestamp'])); ?></span>
                                </td>
                                <td class="fw-600 text-brown text-sm">
                                    <?php echo htmlspecialchars($log['administrator_name'] ?? 'System'); ?>
                                </td>
                                <td>
                                    <span class="badge badge-dark" style="font-size:0.67rem;">
                                        <?php echo htmlspecialchars($log['action']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge badge-gold" style="font-size:0.67rem;">
                                        <?php echo htmlspecialchars($log['module']); ?>
                                    </span>
                                </td>
                                <td class="text-xs text-muted" style="max-width:260px;">
                                    <?php echo htmlspecialchars(mb_strimwidth($log['description'] ?? '', 0, 80, '…')); ?>
                                </td>
                                <td class="text-xs text-muted">
                                    <?php echo htmlspecialchars($log['ip_address'] ?? '—'); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center" style="padding:3rem;color:var(--wood-medium);font-style:italic;">
                                <div style="font-size:2.5rem;margin-bottom:0.75rem;opacity:0.25;"><i class="fas fa-lock"></i></div>
                                No audit logs found<?php echo !empty($module) ? ' for module "'.htmlspecialchars($module).'"' : ''; ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if (!empty($pagination) && ($pagination['total_pages'] ?? 1) > 1): ?>
        <div class="card-footer">
            <div class="pagination" style="padding:0;">
                <?php
                    $tp = $pagination['total_pages'];
                    $cp = $pagination['current_page'];
                    if ($cp > 1): ?>
                        <a class="page-btn" href="?page=<?php echo $cp-1; ?><?php echo !empty($module) ? '&module='.urlencode($module) : ''; ?>"><i class="fas fa-arrow-left"></i></a>
                    <?php endif;
                    for ($i = max(1,$cp-2); $i <= min($tp,$cp+2); $i++): ?>
                        <a class="page-btn <?php echo $i === $cp ? 'active' : ''; ?>"
                           href="?page=<?php echo $i; ?><?php echo !empty($module) ? '&module='.urlencode($module) : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor;
                    if ($cp < $tp): ?>
                        <a class="page-btn" href="?page=<?php echo $cp+1; ?><?php echo !empty($module) ? '&module='.urlencode($module) : ''; ?>"><i class="fas fa-arrow-right"></i></a>
                    <?php endif; ?>
            </div>
            <span class="text-sm text-muted">Page <?php echo $cp; ?> of <?php echo $tp; ?></span>
        </div>
    <?php endif; ?>
</div>

<!-- Module Breakdown -->
<?php if (!empty($stats['by_module'])): ?>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;margin-top:1.5rem;">
    <div class="card">
        <div class="card-header"><div class="card-title"><i class="fas fa-chart-bar"></i> Logs by Module</div></div>
        <div class="card-body" style="padding:0;">
            <table class="table">
                <thead><tr><th>Module</th><th>Count</th></tr></thead>
                <tbody>
                    <?php foreach ($stats['by_module'] as $m): ?>
                        <tr>
                            <td>
                                <a href="?module=<?php echo urlencode($m['module']); ?>" class="text-brown fw-600 text-sm"
                                   style="text-decoration:none;">
                                    <?php echo htmlspecialchars($m['module']); ?>
                                </a>
                            </td>
                            <td><strong style="color:var(--gold-dark);"><?php echo $m['count']; ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><div class="card-title"><i class="fas fa-gear"></i> Logs by Action</div></div>
        <div class="card-body" style="padding:0;">
            <table class="table">
                <thead><tr><th>Action</th><th>Count</th></tr></thead>
                <tbody>
                    <?php foreach (array_slice($stats['by_action'], 0, 10) as $a): ?>
                        <tr>
                            <td class="text-sm text-brown fw-600"><?php echo htmlspecialchars($a['action']); ?></td>
                            <td><strong style="color:var(--gold-dark);"><?php echo $a['count']; ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>


<?php require_once 'footer.php'; ?>
