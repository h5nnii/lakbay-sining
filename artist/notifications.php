<?php
/**
 * Notifications — Artist Portal
 */
ob_start();
$pageTitle = 'Notifications';
require_once 'header.php';

// Mark all read
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'mark_all_read') {
        $portal->markAllRead($_SESSION['user_id']);
    } elseif ($action === 'mark_read' && !empty($_POST['notification_id'])) {
        $portal->markRead((int)$_POST['notification_id'], $_SESSION['user_id']);
    }
    ob_end_clean();
    header('Location: notifications.php'); exit;
}

$filter    = $_GET['filter'] ?? 'all';
$onlyUnread = $filter === 'unread';
$notifications = $portal->getNotifications($_SESSION['user_id'], 50, $onlyUnread);
$unread    = $portal->getUnreadCount($_SESSION['user_id']);

$typeInfo = [
    'artwork_approved' => ['icon'=>'fa-check',         'cls'=>'t-approved', 'label'=>'Artwork Approved'],
    'artwork_rejected' => ['icon'=>'fa-xmark',         'cls'=>'t-rejected', 'label'=>'Artwork Rejected'],
    'event'            => ['icon'=>'fa-calendar',      'cls'=>'t-event',    'label'=>'Event'],
    'announcement'     => ['icon'=>'fa-bullhorn',      'cls'=>'t-announce', 'label'=>'Announcement'],
    'system'           => ['icon'=>'fa-bell',          'cls'=>'t-system',   'label'=>'System'],
    'coa'              => ['icon'=>'fa-certificate',   'cls'=>'t-approved', 'label'=>'COA Update'],
];

// Route: decide where clicking a notification goes
function notifDestination(array $n): string {
    $type = $n['type'] ?? 'system';
    $rid  = (int)($n['related_id'] ?? 0);
    if ($rid && in_array($type, ['artwork_approved','artwork_rejected','system','coa'])) {
        return 'artwork-detail.php?id=' . $rid;
    }
    if ($type === 'event') return 'events.php';
    return ''; // no navigation — just mark read
}
?>

<div class="ap-page-header">
    <div>
        <h1 class="ap-page-title">
            <i class="fas fa-bell"></i> Notifications
            <?php if ($unread > 0): ?>
                <span class="badge badge-rejected" style="font-size:0.7rem;margin-left:0.3rem;"><?php echo $unread; ?> unread</span>
            <?php endif; ?>
        </h1>
        <div class="ap-breadcrumb"><a href="dashboard.php">Dashboard</a> <i class="fas fa-chevron-right fa-xs"></i> Notifications</div>
    </div>
    <?php if ($unread > 0): ?>
    <form method="POST">
        <input type="hidden" name="action" value="mark_all_read">
        <button type="submit" class="btn btn-secondary btn-sm"><i class="fas fa-check-double"></i> Mark All Read</button>
    </form>
    <?php endif; ?>
</div>

<!-- Filter Tabs -->
<div style="display:flex;gap:0.4rem;margin-bottom:1.25rem;">
    <a href="?filter=all"    class="ap-tag <?php echo $filter!=='unread'?'active':''; ?>">All</a>
    <a href="?filter=unread" class="ap-tag <?php echo $filter==='unread'?'active':''; ?>">
        Unread <?php if ($unread > 0): ?>(<?php echo $unread; ?>)<?php endif; ?>
    </a>
</div>

<div class="ap-card">
    <?php if (!empty($notifications)): ?>
        <?php foreach ($notifications as $n):
            $ti   = $typeInfo[$n['type'] ?? 'system'] ?? $typeInfo['system'];
            $dest = notifDestination($n);
            $nid  = (int)$n['notification_id'];
            $isRead = (bool)$n['is_read'];
        ?>
        <div class="ap-notif-item <?php echo $isRead ? '' : 'unread'; ?>"
             style="cursor:<?php echo $dest ? 'pointer' : 'default'; ?>;"
             onclick="openNotif(<?php echo $nid; ?>, '<?php echo htmlspecialchars($dest, ENT_QUOTES); ?>', this)">

            <div class="ap-notif-icon <?php echo $ti['cls']; ?>">
                <i class="fas <?php echo $ti['icon']; ?>"></i>
            </div>

            <div style="flex:1;min-width:0;">
                <div class="ap-notif-title"><?php echo htmlspecialchars($n['title']); ?></div>
                <div class="ap-notif-msg" style="white-space:pre-line;"><?php echo htmlspecialchars($n['message']); ?></div>
                <div class="ap-notif-time">
                    <span class="badge badge-draft" style="font-size:0.6rem;margin-right:0.3rem;"><?php echo $ti['label']; ?></span>
                    <?php echo date('M j, Y g:i A', strtotime($n['created_at'])); ?>
                    <?php if ($dest): ?>
                        <span style="font-size:0.68rem;color:var(--gold-dark);margin-left:0.4rem;">
                            <i class="fas fa-arrow-up-right-from-square fa-xs"></i> View
                        </span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Unread dot -->
            <?php if (!$isRead): ?>
            <div style="width:9px;height:9px;border-radius:50%;background:var(--gold-dark);flex-shrink:0;margin-top:6px;"
                 title="Unread"></div>
            <?php else: ?>
            <div style="width:9px;height:9px;flex-shrink:0;"></div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="ap-empty">
            <div class="ap-empty-icon"><i class="fas fa-bell-slash"></i></div>
            <div class="ap-empty-title">No notifications</div>
            <div class="ap-empty-text">
                <?php echo $onlyUnread ? 'You have no unread notifications.' : 'You\'ll be notified when your artworks are reviewed, new events are posted, and more.'; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
function openNotif(notifId, dest, el) {
    // Mark as read immediately in UI
    el.classList.remove('unread');
    var dot = el.querySelector('[title="Unread"]');
    if (dot) dot.style.background = 'transparent';

    // POST mark_read via fetch (fire-and-forget)
    var fd = new FormData();
    fd.append('action', 'mark_read');
    fd.append('notification_id', notifId);

    var req = fetch('notifications.php', { method:'POST', body: fd });

    if (dest) {
        // Navigate after marking read; don't wait long
        req.catch(function(){}).finally(function(){ window.location.href = dest; });
        // Fallback navigation in case fetch hangs
        setTimeout(function(){ window.location.href = dest; }, 800);
    } else {
        req.catch(function(){});
    }
}
</script>

<?php require_once 'footer.php'; ob_end_flush(); ?>
