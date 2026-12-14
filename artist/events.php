<?php
/**
 * Events — Artist Portal
 */
$pageTitle = 'Events';
require_once 'header.php';

$db  = getDB();
$tab = $_GET['tab'] ?? 'upcoming';
$message = null;

// Register for event
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'register') {
    $evId = (int)($_POST['event_id'] ?? 0);
    if ($evId) {
        $result  = $portal->registerForEvent($_SESSION['user_id'], $evId);
        $message = $result['success']
            ? ['type'=>'success','text'=>'Your registration has been submitted! Status: Pending review.']
            : ['type'=>'error',  'text'=>$result['message'] ?? 'Could not register. Please try again.'];
    }
}

$upcoming      = $portal->getUpcomingEvents(20);
$past          = $portal->getPastEvents(12);
$announcements = $portal->getAnnouncements(3);

// Get all my registrations with status
$myRegs = [];
try {
    $myRegs = $portal->getMyRegistrationDetails($_SESSION['user_id']);
} catch (Exception $e) {}

// Build lookup: event_id => registration
$myRegMap = [];
foreach ($myRegs as $r) $myRegMap[(int)$r['event_id']] = $r;

$statusBadge = [
    'Pending'  => ['class'=>'badge-pending',  'icon'=>'fa-clock',         'label'=>'Pending Review'],
    'Approved' => ['class'=>'badge-approved', 'icon'=>'fa-circle-check',  'label'=>'Approved'],
    'Declined' => ['class'=>'badge-rejected', 'icon'=>'fa-circle-xmark',  'label'=>'Declined'],
];
?>

<div class="ap-page-header">
    <div>
        <h1 class="ap-page-title"><i class="fas fa-calendar-days"></i> Events</h1>
        <div class="ap-breadcrumb"><a href="dashboard.php">Dashboard</a> <i class="fas fa-chevron-right fa-xs"></i> Events</div>
    </div>
</div>

<?php if ($message): ?>
    <div class="ap-alert <?php echo $message['type']; ?>" data-auto-dismiss>
        <div class="ap-alert-icon"><i class="fas <?php echo $message['type']==='success'?'fa-check':'fa-triangle-exclamation'; ?>"></i></div>
        <div class="ap-alert-body"><?php echo htmlspecialchars($message['text']); ?></div>
    </div>
<?php endif; ?>

<!-- Tabs -->
<div class="ap-tabbar" style="display:flex;gap:0.5rem;margin-bottom:1.5rem;border-bottom:2px solid var(--border);padding-bottom:0.5rem;flex-wrap:wrap;">
    <a href="?tab=upcoming" class="btn <?php echo $tab!=='past'&&$tab!=='mine'?'btn-gold':'btn-secondary'; ?> btn-sm">
        <i class="fas fa-calendar-check"></i> Upcoming Events
        <?php if (!empty($upcoming)): ?><span class="badge badge-gold" style="margin-left:0.3rem;"><?php echo count($upcoming); ?></span><?php endif; ?>
    </a>
    <a href="?tab=past" class="btn <?php echo $tab==='past'?'btn-gold':'btn-secondary'; ?> btn-sm">
        <i class="fas fa-calendar-xmark"></i> Past Events
    </a>
    <a href="?tab=mine" class="btn <?php echo $tab==='mine'?'btn-gold':'btn-secondary'; ?> btn-sm">
        <i class="fas fa-clipboard-check"></i> My Registrations
        <?php if (!empty($myRegs)): ?><span class="badge badge-gold" style="margin-left:0.3rem;"><?php echo count($myRegs); ?></span><?php endif; ?>
    </a>
</div>

<?php if ($tab === 'past'): ?>
    <!-- Past Events -->
    <?php if (!empty($past)): ?>
        <div class="ap-events-grid">
            <?php foreach ($past as $ev): ?>
            <div class="ap-event-card">
                <div class="ap-event-head" style="background:linear-gradient(135deg,#4a4a4a,#6b6b6b);">
                    <div class="ap-event-date-tag">
                        <span class="mo"><?php echo date('M', strtotime($ev['event_date'])); ?></span>
                        <span class="dy"><?php echo date('j', strtotime($ev['event_date'])); ?></span>
                    </div>
                    <h4><?php echo htmlspecialchars($ev['event_name']); ?></h4>
                </div>
                <div class="ap-event-body">
                    <?php if (!empty($ev['venue'])): ?>
                        <div class="ap-event-info"><i class="fas fa-location-dot"></i> <?php echo htmlspecialchars($ev['venue']); ?></div>
                    <?php endif; ?>
                    <div class="ap-event-info"><i class="fas fa-calendar"></i> <?php echo date('F j, Y', strtotime($ev['event_date'])); ?></div>
                    <div style="margin-top:0.5rem;"><span class="badge badge-draft">Completed</span></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="ap-empty"><div class="ap-empty-icon"><i class="fas fa-calendar-xmark"></i></div><div class="ap-empty-title">No past events</div></div>
    <?php endif; ?>

<?php elseif ($tab === 'mine'): ?>
    <!-- My Registrations with Status -->
    <?php if (!empty($myRegs)): ?>
        <div class="ap-events-grid">
            <?php foreach ($myRegs as $reg):
                $isPast = strtotime($reg['event_date']) < time();
                $sb     = $statusBadge[$reg['status']] ?? $statusBadge['Pending'];
            ?>
            <div class="ap-event-card">
                <div class="ap-event-head" style="<?php echo $isPast?'background:linear-gradient(135deg,#4a4a4a,#6b6b6b);':''; ?>">
                    <div class="ap-event-date-tag">
                        <span class="mo"><?php echo date('M', strtotime($reg['event_date'])); ?></span>
                        <span class="dy"><?php echo date('j', strtotime($reg['event_date'])); ?></span>
                    </div>
                    <h4><?php echo htmlspecialchars($reg['event_name']); ?></h4>
                </div>
                <div class="ap-event-body">
                    <?php if (!empty($reg['venue'])): ?>
                        <div class="ap-event-info"><i class="fas fa-location-dot"></i> <?php echo htmlspecialchars($reg['venue']); ?></div>
                    <?php endif; ?>
                    <div class="ap-event-info"><i class="fas fa-clock"></i> <?php echo date('M j, Y', strtotime($reg['event_date'])); ?></div>
                    <div style="margin-top:0.6rem;display:flex;align-items:center;gap:0.4rem;flex-wrap:wrap;">
                        <span class="badge <?php echo $sb['class']; ?>">
                            <i class="fas <?php echo $sb['icon']; ?>"></i> <?php echo $sb['label']; ?>
                        </span>
                        <?php if ($isPast): ?><span class="badge badge-draft">Past</span><?php endif; ?>
                    </div>
                    <?php if ($reg['notes'] && $reg['status'] === 'Declined'): ?>
                    <div style="margin-top:0.6rem;padding:0.5rem 0.65rem;background:rgba(220,53,69,0.08);border-radius:0.4rem;font-size:0.75rem;color:#dc3545;border-left:3px solid #dc3545;">
                        <i class="fas fa-circle-info fa-xs" style="margin-right:0.25rem;"></i><?php echo htmlspecialchars($reg['notes']); ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="ap-empty">
            <div class="ap-empty-icon"><i class="fas fa-calendar-check"></i></div>
            <div class="ap-empty-title">No registrations yet</div>
            <div class="ap-empty-text">Register for upcoming events to see them here.</div>
            <a href="?tab=upcoming" class="btn btn-gold"><i class="fas fa-calendar-days"></i> View Events</a>
        </div>
    <?php endif; ?>

<?php else: ?>
    <!-- Upcoming Events (default) -->
    <?php if (!empty($upcoming)): ?>
        <div class="ap-events-grid">
            <?php foreach ($upcoming as $ev):
                $reg    = $myRegMap[(int)$ev['event_id']] ?? null;
                $isFull = $ev['max_registrations'] > 0 && $ev['current_registrations'] >= $ev['max_registrations'];
            ?>
            <div class="ap-event-card">
                <div class="ap-event-head">
                    <div class="ap-event-date-tag">
                        <span class="mo"><?php echo date('M', strtotime($ev['event_date'])); ?></span>
                        <span class="dy"><?php echo date('j', strtotime($ev['event_date'])); ?></span>
                    </div>
                    <h4><?php echo htmlspecialchars($ev['event_name']); ?></h4>
                </div>
                <div class="ap-event-body">
                    <?php if (!empty($ev['venue'])): ?>
                        <div class="ap-event-info"><i class="fas fa-location-dot"></i> <?php echo htmlspecialchars($ev['venue']); ?></div>
                    <?php endif; ?>
                    <div class="ap-event-info"><i class="fas fa-clock"></i> <?php echo date('g:i A · M j, Y', strtotime($ev['event_date'])); ?></div>
                    <?php if ($ev['max_registrations'] > 0): ?>
                        <div class="ap-event-info">
                            <i class="fas fa-users"></i>
                            <?php echo $ev['current_registrations']; ?> / <?php echo $ev['max_registrations']; ?> registered
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($ev['description'])): ?>
                        <p class="text-xs text-muted" style="margin-top:0.5rem;margin-bottom:0.75rem;"><?php echo htmlspecialchars(mb_strimwidth($ev['description'],0,90,'…')); ?></p>
                    <?php endif; ?>

                    <?php if ($reg): ?>
                        <?php $sb = $statusBadge[$reg['status']] ?? $statusBadge['Pending']; ?>
                        <span class="badge <?php echo $sb['class']; ?>">
                            <i class="fas <?php echo $sb['icon']; ?>"></i> <?php echo $sb['label']; ?>
                        </span>
                    <?php elseif ($isFull): ?>
                        <span class="badge badge-rejected"><i class="fas fa-ban"></i> Full</span>
                    <?php else: ?>
                        <form method="POST" style="margin-top:0.5rem;">
                            <input type="hidden" name="action"   value="register">
                            <input type="hidden" name="event_id" value="<?php echo $ev['event_id']; ?>">
                            <input type="hidden" name="tab"      value="upcoming">
                            <button type="submit" class="btn btn-gold btn-sm"
                                    onclick="return confirm('Submit a registration request for this event?')">
                                <i class="fas fa-calendar-plus"></i> Register
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="ap-empty">
            <div class="ap-empty-icon"><i class="fas fa-calendar-days"></i></div>
            <div class="ap-empty-title">No upcoming events</div>
            <div class="ap-empty-text">Check back later for new events and cultural activities.</div>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php require_once 'footer.php'; ?>
