<?php
/**
 * Event Registrations — Super Admin
 */
$pageTitle = 'Event Registrations';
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
    $action  = $_POST['action']  ?? '';
    $userId  = (int)($_POST['user_id']  ?? 0);
    $evId    = (int)($_POST['event_id_field'] ?? 0);
    $notes   = trim($_POST['notes'] ?? '');

    if ($action === 'approve') {
        $db->prepare("UPDATE tbl_event_registrations SET status='Approved', notes=? WHERE user_id=? AND event_id=?")
           ->execute([$notes, $userId, $evId]);
        // Notify artist
        $db->prepare("INSERT INTO tbl_notifications (user_id,title,message,type,related_id) VALUES (?,?,?,?,?)")
           ->execute([$userId, 'Registration Approved', 'Your registration for an event has been approved! Check Events in your portal for details.', 'event', $evId]);
        $message = ['type'=>'success','text'=>'Registration approved and artist notified.'];
        $auditLog->logAction('Approved Registration','Event Registrations','User ID: '.$userId.', Event ID: '.$evId);

    } elseif ($action === 'decline') {
        $db->prepare("UPDATE tbl_event_registrations SET status='Declined', notes=? WHERE user_id=? AND event_id=?")
           ->execute([$notes, $userId, $evId]);
        // Notify artist
        $db->prepare("INSERT INTO tbl_notifications (user_id,title,message,type,related_id) VALUES (?,?,?,?,?)")
           ->execute([$userId, 'Registration Update', 'Your registration request has been reviewed. Please check your Events in the Artist Portal for details.', 'event', $evId]);
        $message = ['type'=>'success','text'=>'Registration declined and artist notified.'];
        $auditLog->logAction('Declined Registration','Event Registrations','User ID: '.$userId.', Event ID: '.$evId);
    }
}

// ── Fetch registrations ───────────────────────────────────────────────────────
$statusFilter = $_GET['status'] ?? 'all';

$where  = $eventId ? 'WHERE er.event_id = ?' : 'WHERE 1=1';
$params = $eventId ? [$eventId] : [];

if ($statusFilter !== 'all') {
    $where   .= ' AND er.status = ?';
    $params[] = ucfirst($statusFilter);
}

$regs = $db->prepare("
    SELECT er.user_id, er.event_id, er.status, er.notes,
           er.registered_at,
           u.full_name, u.email,
           e.event_name, e.event_date
    FROM tbl_event_registrations er
    JOIN tbl_users u ON er.user_id = u.user_id
    JOIN tbl_events e ON er.event_id = e.event_id
    $where
    ORDER BY er.registered_at DESC
");
$regs->execute($params);
$registrations = $regs->fetchAll();

// Count by status for current filter context
$countStmt = $db->prepare("SELECT status, COUNT(*) AS cnt FROM tbl_event_registrations er " . ($eventId?"WHERE er.event_id = $eventId":'') . " GROUP BY status");
$countStmt->execute();
$counts = ['Pending'=>0,'Approved'=>0,'Declined'=>0,'all'=>0];
foreach ($countStmt->fetchAll() as $c) {
    $counts[$c['status']] = (int)$c['cnt'];
    $counts['all'] += (int)$c['cnt'];
}

$badgeClass = ['Pending'=>'badge-pending','Approved'=>'badge-approved','Declined'=>'badge-rejected'];
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-users"></i> Event Registrations</h1>
        <p class="page-subtitle">
            <a href="events.php" style="color:var(--gold-dark);text-decoration:none;"><i class="fas fa-arrow-left fa-xs"></i> Event Calendar</a>
            <?php if ($event): ?>&nbsp;›&nbsp; <?php echo htmlspecialchars($event['event_name']); ?><?php endif; ?>
        </p>
    </div>
    <?php if ($eventId): ?>
    <div class="page-actions">
        <a href="event-teasers.php?event_id=<?php echo $eventId; ?>" class="btn btn-secondary btn-sm">
            <i class="fas fa-images"></i> Manage Teasers
        </a>
    </div>
    <?php endif; ?>
</div>

<?php if ($message): ?>
<div class="alert alert-<?php echo $message['type']; ?>">
    <div class="alert-icon"><?php echo $message['type']==='success'?'<i class="fas fa-check"></i>':'<i class="fas fa-triangle-exclamation"></i>'; ?></div>
    <div class="alert-body"><?php echo htmlspecialchars($message['text']); ?></div>
</div>
<?php endif; ?>

<!-- Status filter tabs -->
<div style="display:flex;gap:0.4rem;margin-bottom:1.25rem;flex-wrap:wrap;">
    <?php
    $filters = ['all'=>'All','Pending'=>'Pending','Approved'=>'Approved','Declined'=>'Declined'];
    foreach ($filters as $key => $label):
        $href = '?event_id='.$eventId.'&status='.strtolower($key);
        $active = ($statusFilter === strtolower($key));
    ?>
    <a href="<?php echo $href; ?>"
       class="btn btn-sm <?php echo $active?'btn-gold':'btn-secondary'; ?>">
        <?php echo $label; ?>
        <span style="margin-left:0.3rem;background:rgba(0,0,0,0.12);border-radius:2rem;padding:0 0.5rem;font-size:0.7rem;">
            <?php echo $counts[ucfirst($key)] ?? $counts[$key] ?? 0; ?>
        </span>
    </a>
    <?php endforeach; ?>
</div>

<!-- Registrations table -->
<div class="card">
    <div style="overflow-x:auto;">
    <?php if (!empty($registrations)): ?>
    <table style="width:100%;border-collapse:collapse;">
        <thead>
            <tr style="background:var(--parchment);border-bottom:2px solid rgba(200,161,101,0.25);">
                <th style="padding:0.7rem 1rem;text-align:left;font-size:0.73rem;font-weight:700;letter-spacing:0.05em;color:var(--wood-medium);text-transform:uppercase;">Artist</th>
                <?php if (!$eventId): ?>
                <th style="padding:0.7rem 1rem;text-align:left;font-size:0.73rem;font-weight:700;letter-spacing:0.05em;color:var(--wood-medium);text-transform:uppercase;">Event</th>
                <?php endif; ?>
                <th style="padding:0.7rem 1rem;text-align:left;font-size:0.73rem;font-weight:700;letter-spacing:0.05em;color:var(--wood-medium);text-transform:uppercase;">Registered</th>
                <th style="padding:0.7rem 1rem;text-align:center;font-size:0.73rem;font-weight:700;letter-spacing:0.05em;color:var(--wood-medium);text-transform:uppercase;">Status</th>
                <th style="padding:0.7rem 1rem;text-align:center;font-size:0.73rem;font-weight:700;letter-spacing:0.05em;color:var(--wood-medium);text-transform:uppercase;">Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($registrations as $r): ?>
        <tr style="border-bottom:1px solid rgba(200,161,101,0.12);" onmouseover="this.style.background='rgba(200,161,101,0.05)'" onmouseout="this.style.background=''">
            <td style="padding:0.75rem 1rem;">
                <div style="font-weight:700;color:var(--wood-dark);font-size:0.88rem;"><?php echo htmlspecialchars($r['full_name']); ?></div>
                <div style="font-size:0.74rem;color:var(--wood-medium);"><?php echo htmlspecialchars($r['email']); ?></div>
                <?php if ($r['notes'] && $r['status'] !== 'Pending'): ?>
                <div style="margin-top:0.3rem;font-size:0.73rem;color:var(--text-muted);font-style:italic;">Note: <?php echo htmlspecialchars($r['notes']); ?></div>
                <?php endif; ?>
            </td>
            <?php if (!$eventId): ?>
            <td style="padding:0.75rem 1rem;">
                <div style="font-size:0.85rem;color:var(--wood-dark);font-weight:600;"><?php echo htmlspecialchars($r['event_name']); ?></div>
                <div style="font-size:0.72rem;color:var(--gold-dark);"><?php echo date('M j, Y', strtotime($r['event_date'])); ?></div>
            </td>
            <?php endif; ?>
            <td style="padding:0.75rem 1rem;white-space:nowrap;">
                <div style="font-size:0.8rem;color:var(--wood-dark);"><?php echo $r['registered_at'] ? date('M j, Y', strtotime($r['registered_at'])) : '—'; ?></div>
                <div style="font-size:0.72rem;color:var(--wood-medium);"><?php echo $r['registered_at'] ? date('g:i A', strtotime($r['registered_at'])) : ''; ?></div>
            </td>
            <td style="padding:0.75rem 1rem;text-align:center;">
                <span class="badge <?php echo $badgeClass[$r['status']] ?? 'badge-draft'; ?>" style="font-size:0.7rem;">
                    <?php echo htmlspecialchars($r['status']); ?>
                </span>
            </td>
            <td style="padding:0.75rem 1rem;text-align:center;white-space:nowrap;">
                <?php if ($r['status'] !== 'Approved'): ?>
                <button class="btn btn-sm" style="background:#16a34a;color:#fff;border:none;"
                        onclick="reviewReg('approve',<?php echo $r['user_id']; ?>,<?php echo $r['event_id']; ?>,'<?php echo addslashes(htmlspecialchars($r['full_name'])); ?>')">
                    <i class="fas fa-check"></i> Approve
                </button>
                <?php endif; ?>
                <?php if ($r['status'] !== 'Declined'): ?>
                <button class="btn btn-sm btn-danger" style="margin-left:0.3rem;"
                        onclick="reviewReg('decline',<?php echo $r['user_id']; ?>,<?php echo $r['event_id']; ?>,'<?php echo addslashes(htmlspecialchars($r['full_name'])); ?>')">
                    <i class="fas fa-xmark"></i> Decline
                </button>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
    <div style="padding:3rem;text-align:center;color:var(--wood-medium);">
        <div style="font-size:2.5rem;opacity:0.3;margin-bottom:0.75rem;"><i class="fas fa-users"></i></div>
        <div style="font-size:0.9rem;font-style:italic;">No registrations found</div>
    </div>
    <?php endif; ?>
    </div>
</div>

<!-- ── Review Modal ─────────────────────────────────────────────────────────── -->
<div class="modal-overlay" id="reviewModal">
    <div class="modal">
        <div class="modal-header">
            <h3 class="modal-title" id="reviewModalTitle"><i class="fas fa-user-check"></i> Review Registration</h3>
            <button class="modal-close" onclick="closeModal('reviewModal')">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action"       id="reviewAction">
            <input type="hidden" name="user_id"      id="reviewUserId">
            <input type="hidden" name="event_id_field" id="reviewEventId">
            <div class="modal-body">
                <p id="reviewDesc" style="font-size:0.88rem;color:var(--text-dark);margin-bottom:1rem;"></p>
                <div class="form-group mb-0">
                    <label class="form-label">Optional Note to Artist</label>
                    <textarea name="notes" id="reviewNotes" class="form-control" rows="3"
                              placeholder="e.g. reason for declining, or a welcome message..."></textarea>
                    <div class="form-help">This note will be visible to the artist in their registration status.</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('reviewModal')">Cancel</button>
                <button type="submit" class="btn btn-gold" id="reviewSubmitBtn">Confirm</button>
            </div>
        </form>
    </div>
</div>

<script>
function reviewReg(action, userId, eventId, name) {
    document.getElementById('reviewAction').value   = action;
    document.getElementById('reviewUserId').value   = userId;
    document.getElementById('reviewEventId').value  = eventId;
    document.getElementById('reviewNotes').value    = '';
    const isApprove = action === 'approve';
    document.getElementById('reviewModalTitle').innerHTML = isApprove
        ? '<i class="fas fa-circle-check"></i> Approve Registration'
        : '<i class="fas fa-circle-xmark"></i> Decline Registration';
    document.getElementById('reviewDesc').textContent = isApprove
        ? 'Approve "' + name + '" for this event? They will be notified.'
        : 'Decline the registration from "' + name + '"? They will be notified.';
    document.getElementById('reviewSubmitBtn').textContent = isApprove ? '✓ Approve' : '✗ Decline';
    document.getElementById('reviewSubmitBtn').className = isApprove ? 'btn btn-gold' : 'btn btn-danger';
    openModal('reviewModal');
}
</script>

<?php require_once 'footer.php'; ?>
