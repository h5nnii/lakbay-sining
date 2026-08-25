<?php
/**
 * Event Calendar — SAN JUAN Cultural Art Hub
 */

$pageTitle = 'Event Calendar';
require_once 'header.php';
require_once __DIR__ . '/../models/AuditLog.php';

$auditLog = new AuditLog();
$db       = getDB();

$currentMonth = (int)($_GET['month'] ?? date('n'));
$currentYear  = (int)($_GET['year']  ?? date('Y'));
if ($currentMonth < 1)  { $currentMonth = 12; $currentYear--; }
if ($currentMonth > 12) { $currentMonth = 1;  $currentYear++; }

/* ══ Helpers ═════════════════════════════════════════════ */
function mapsUrl(string $v): string {
    return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($v . ', San Juan, Batangas');
}
function uploadEventImage(): ?string {
    if (empty($_FILES['event_image']['name']) || $_FILES['event_image']['error'] !== UPLOAD_ERR_OK) return null;
    $dir = __DIR__ . '/../assets/uploads/events/';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $ext = strtolower(pathinfo($_FILES['event_image']['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg','jpeg','png','gif','webp']) || $_FILES['event_image']['size'] > 5242880) return null;
    $f = 'evt_' . uniqid() . '.' . $ext;
    return move_uploaded_file($_FILES['event_image']['tmp_name'], $dir . $f) ? 'assets/uploads/events/' . $f : null;
}

/* ══ POST handlers ════════════════════════════════════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $img  = uploadEventImage();
        $stmt = $db->prepare("INSERT INTO tbl_events
            (event_name, description, venue, event_date, event_end_date, max_registrations, image_url, status, created_by)
            VALUES (?,?,?,?,?,?,?,'Published',?)");
        $r = $stmt->execute([
            $_POST['event_name']  ?? '',
            $_POST['description'] ?? '',
            $_POST['venue']       ?? '',
            $_POST['event_date']  ?? '',
            !empty($_POST['event_end_date'])    ? $_POST['event_end_date']         : null,
            !empty($_POST['max_registrations']) ? (int)$_POST['max_registrations'] : null,
            $img,
            $_SESSION['user_id']
        ]);
        $message = $r ? ['type'=>'success','text'=>'Event created successfully and artists have been notified.']
                      : ['type'=>'danger', 'text'=>'Failed to create event.'];
        if ($r) {
            $auditLog->logAction('Created Event','Event Calendar','Event: '.($_POST['event_name']??''));
            // Notify all verified artists
            $newEventId   = (int)$db->lastInsertId();
            $newEventName = $_POST['event_name'] ?? 'New Event';
            $artistUsers  = $db->query("SELECT u.user_id FROM tbl_users u JOIN tbl_artists a ON u.user_id=a.user_id WHERE a.verification_status='Verified'")->fetchAll(PDO::FETCH_COLUMN);
            $notifStmt    = $db->prepare("INSERT INTO tbl_notifications (user_id,title,message,type,related_id) VALUES (?,?,?,?,?)");
            foreach ($artistUsers as $uid) {
                $notifStmt->execute([$uid, 'New Event: '.$newEventName, 'A new cultural event has been published: "'.$newEventName.'". Open Events in your portal to register.', 'event', $newEventId]);
            }
        }

    } elseif ($action === 'update') {
        $id  = (int)($_POST['event_id'] ?? 0);
        $img = uploadEventImage() ?? ($_POST['current_image_url'] ?? null);
        if (!empty($_POST['remove_image'])) $img = null;
        $stmt = $db->prepare("UPDATE tbl_events
            SET event_name=?,description=?,venue=?,event_date=?,event_end_date=?,max_registrations=?,image_url=?
            WHERE event_id=?");
        $r = $stmt->execute([
            $_POST['event_name']  ?? '',
            $_POST['description'] ?? '',
            $_POST['venue']       ?? '',
            $_POST['event_date']  ?? '',
            !empty($_POST['event_end_date'])    ? $_POST['event_end_date']         : null,
            !empty($_POST['max_registrations']) ? (int)$_POST['max_registrations'] : null,
            $img, $id
        ]);
        $message = $r ? ['type'=>'success','text'=>'Event updated successfully.']
                      : ['type'=>'danger', 'text'=>'Failed to update event.'];
        if ($r) $auditLog->logAction('Updated Event','Event Calendar','Event ID: '.$id);

    } elseif ($action === 'delete') {
        $id   = (int)($_POST['event_id'] ?? 0);
        $stmt = $db->prepare("DELETE FROM tbl_events WHERE event_id=?");
        $r    = $stmt->execute([$id]);
        $message = $r ? ['type'=>'success','text'=>'Event deleted.']
                      : ['type'=>'danger', 'text'=>'Failed to delete event.'];
        if ($r) $auditLog->logAction('Deleted Event','Event Calendar','Event ID: '.$id);
    }
}

/* ══ Calendar (month view) ════════════════════════════════ */
$monthStmt = $db->prepare("SELECT event_id,event_name,venue,event_date,event_end_date,status,
    current_registrations,max_registrations,image_url,description
    FROM tbl_events WHERE YEAR(event_date)=? AND MONTH(event_date)=? AND status!='Cancelled'
    ORDER BY event_date ASC");
$monthStmt->execute([$currentYear, $currentMonth]);
$monthEvents = $monthStmt->fetchAll();

$eventsByDay = [];
foreach ($monthEvents as $ev) {
    $eventsByDay[(int)date('j', strtotime($ev['event_date']))][] = $ev;
}

/* ══ ALL events for the full list + JS lookup ════════════ */
$allStmt = $db->prepare("SELECT event_id,event_name,venue,event_date,event_end_date,status,
    current_registrations,max_registrations,image_url,description
    FROM tbl_events WHERE status!='Cancelled' ORDER BY event_date DESC");
$allStmt->execute();
$allEvents = $allStmt->fetchAll();

$now      = time();
$ongoing  = [];
$upcoming = [];
$past     = [];
foreach ($allEvents as $ev) {
    $start = strtotime($ev['event_date']);
    $end   = $ev['event_end_date'] ? strtotime($ev['event_end_date']) : ($start + 86400);
    if ($start <= $now && $end >= $now)   $ongoing[]  = $ev;
    elseif ($start > $now)                $upcoming[] = $ev;
    else                                  $past[]     = $ev;
}

// Build JS lookup from ALL events
$eventLookup = [];
foreach ($allEvents as $ev) $eventLookup[$ev['event_id']] = $ev;

/* ══ Calendar nav ═════════════════════════════════════════ */
$firstDayOfMonth = mktime(0,0,0,$currentMonth,1,$currentYear);
$daysInMonth     = (int)date('t',$firstDayOfMonth);
$firstWeekday    = (int)date('w',$firstDayOfMonth);
$monthName       = date('F Y',$firstDayOfMonth);

$prevMonth = $currentMonth-1; $prevYear = $currentYear;
if ($prevMonth<1){ $prevMonth=12; $prevYear--; }
$nextMonth = $currentMonth+1; $nextYear = $currentYear;
if ($nextMonth>12){ $nextMonth=1; $nextYear++; }

$dayNames = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-calendar-days"></i> Event Calendar</h1>
        <p class="page-subtitle">Schedule and manage cultural events for San Juan, Batangas</p>
    </div>
    <div class="page-actions">
        <a href="visitor-experiences.php" class="btn btn-secondary btn-sm">
            <i class="fas fa-camera-retro"></i> Visitor Experiences
            <?php
            try {
                $pendingExp = $db->query("SELECT COUNT(*) FROM tbl_visitor_experiences WHERE status='Pending'")->fetchColumn();
                if ($pendingExp > 0) echo '<span class="badge badge-warning" style="margin-left:0.25rem;">'.(int)$pendingExp.'</span>';
            } catch (Exception $e) {}
            ?>
        </a>
        <button class="btn btn-gold btn-sm" onclick="openModal('createEventModal')">
            <i class="fas fa-plus"></i> Add Event
        </button>
        <a href="?month=<?php echo date('n'); ?>&year=<?php echo date('Y'); ?>" class="btn btn-secondary btn-sm">Today</a>
    </div>
</div>

<?php if (isset($message)): ?>
<div class="alert alert-<?php echo $message['type']; ?>">
    <div class="alert-icon"><?php echo $message['type']==='success'?'<i class="fas fa-check"></i>':'<i class="fas fa-triangle-exclamation"></i>'; ?></div>
    <div class="alert-body"><?php echo htmlspecialchars($message['text']); ?></div>
</div>
<?php endif; ?>

<!-- ══ Stats strip ════════════════════════════════════════ -->
<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:1rem;margin-bottom:1.5rem;">
    <?php
    $totalStmt = $db->query("SELECT COUNT(*) FROM tbl_events WHERE status!='Cancelled'");
    $total = $totalStmt->fetchColumn();
    $strips = [
        ['label'=>'Total Events',  'val'=>$total,          'icon'=>'fa-calendar',        'color'=>'var(--gold-dark)'],
        ['label'=>'Upcoming',      'val'=>count($upcoming), 'icon'=>'fa-clock',           'color'=>'#2563eb'],
        ['label'=>'Ongoing',       'val'=>count($ongoing),  'icon'=>'fa-circle-play',     'color'=>'#16a34a'],
        ['label'=>'Past Events',   'val'=>count($past),     'icon'=>'fa-calendar-check',  'color'=>'var(--wood-medium)'],
    ];
    foreach ($strips as $s): ?>
    <div class="card" style="padding:1rem 1.25rem;display:flex;align-items:center;gap:1rem;">
        <div style="width:42px;height:42px;border-radius:0.6rem;background:rgba(200,161,101,0.12);
                    display:flex;align-items:center;justify-content:center;flex-shrink:0;">
            <i class="fas <?php echo $s['icon']; ?>" style="color:<?php echo $s['color']; ?>;font-size:1.1rem;"></i>
        </div>
        <div>
            <div style="font-size:1.5rem;font-weight:800;color:var(--wood-dark);line-height:1;"><?php echo $s['val']; ?></div>
            <div style="font-size:0.74rem;color:var(--wood-medium);margin-top:0.15rem;"><?php echo $s['label']; ?></div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- ══ Calendar + quick upcoming ════════════════════════ -->
<div style="display:grid;grid-template-columns:1fr 300px;gap:1.5rem;margin-bottom:1.75rem;">

    <div class="card">
        <div class="card-header">
            <div class="cal-nav" style="width:100%;">
                <a href="?month=<?php echo $prevMonth; ?>&year=<?php echo $prevYear; ?>" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> Prev</a>
                <div class="cal-title"><?php echo $monthName; ?></div>
                <a href="?month=<?php echo $nextMonth; ?>&year=<?php echo $nextYear; ?>" class="btn btn-secondary btn-sm">Next <i class="fas fa-arrow-right"></i></a>
            </div>
        </div>
        <div class="card-body" style="padding:1rem;">
            <div class="calendar-grid">
                <?php foreach ($dayNames as $dn): ?>
                    <div class="cal-day-header"><?php echo $dn; ?></div>
                <?php endforeach; ?>
                <?php for ($i=0;$i<$firstWeekday;$i++): ?><div class="cal-day other-month"></div><?php endfor; ?>
                <?php
                $today=$todayM=$todayY=null;
                list($todayY,$todayM,$today) = explode('-', date('Y-n-j'));
                for ($day=1;$day<=$daysInMonth;$day++):
                    $isToday  = ((int)$day===(int)$today && $currentMonth===(int)$todayM && $currentYear===(int)$todayY);
                    $hasEvs   = isset($eventsByDay[$day]);
                    $cls      = 'cal-day'.($isToday?' today':'').($hasEvs?' has-event':'');
                ?>
                <div class="<?php echo $cls; ?>" <?php if ($hasEvs): ?>onclick="showDayEvents(<?php echo $day; ?>)"<?php endif; ?>>
                    <div class="cal-day-num"><?php echo $day; ?></div>
                    <?php if ($hasEvs): ?>
                        <?php foreach (array_slice($eventsByDay[$day],0,2) as $ev): ?>
                            <div class="cal-event-dot" title="<?php echo htmlspecialchars($ev['event_name']); ?>">
                                <?php echo htmlspecialchars(mb_strimwidth($ev['event_name'],0,13,'…')); ?>
                            </div>
                        <?php endforeach; ?>
                        <?php if (count($eventsByDay[$day])>2): ?>
                            <div style="font-size:0.6rem;color:var(--gold-dark);">+<?php echo count($eventsByDay[$day])-2; ?> more</div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
                <?php endfor; ?>
                <?php $rem=($firstWeekday+$daysInMonth)%7; if($rem) for($i=0;$i<(7-$rem);$i++): ?><div class="cal-day other-month"></div><?php endfor; ?>
            </div>
            <div style="display:flex;gap:1rem;margin-top:0.75rem;font-size:0.76rem;color:var(--wood-medium);">
                <span><span style="background:var(--gold);width:10px;height:10px;border-radius:50%;display:inline-block;margin-right:4px;vertical-align:middle;"></span>Has Events</span>
                <span><span style="border:2px solid var(--gold);width:10px;height:10px;border-radius:3px;display:inline-block;margin-right:4px;vertical-align:middle;"></span>Today</span>
            </div>
        </div>
    </div>

    <!-- Quick upcoming -->
    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-bolt"></i> Next Up</div>
        </div>
        <div class="card-body" style="padding:0;">
            <?php $nextUp = array_slice(array_reverse($upcoming), -5, 5); $nextUp = array_slice($upcoming, 0, 5); ?>
            <?php if ($nextUp): foreach ($nextUp as $ev): ?>
            <div style="padding:0.7rem 1rem;border-bottom:1px solid rgba(200,161,101,0.15);display:flex;gap:0.65rem;align-items:center;">
                <?php if (!empty($ev['image_url']) && file_exists(__DIR__.'/../'.$ev['image_url'])): ?>
                <img src="<?php echo BASE_URL.htmlspecialchars($ev['image_url']); ?>" alt=""
                     style="width:44px;height:44px;border-radius:0.4rem;object-fit:cover;flex-shrink:0;">
                <?php else: ?>
                <div style="width:44px;height:44px;border-radius:0.4rem;background:rgba(200,161,101,0.15);
                            display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                    <i class="fas fa-calendar-days" style="color:var(--gold-dark);font-size:1rem;"></i>
                </div>
                <?php endif; ?>
                <div style="min-width:0;flex:1;">
                    <div style="font-size:0.8rem;font-weight:700;color:var(--wood-dark);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                        <?php echo htmlspecialchars($ev['event_name']); ?>
                    </div>
                    <div style="font-size:0.71rem;color:var(--gold-dark);">
                        <?php echo date('M j, Y', strtotime($ev['event_date'])); ?>
                    </div>
                </div>
                <button class="btn btn-sm btn-secondary btn-icon" onclick="openEditModal(<?php echo $ev['event_id']; ?>)" title="Edit"><i class="fas fa-pen"></i></button>
            </div>
            <?php endforeach; else: ?>
            <div style="padding:2rem;text-align:center;color:var(--wood-medium);font-size:0.85rem;font-style:italic;">No upcoming events</div>
            <?php endif; ?>
        </div>
        <div class="card-footer">
            <button class="btn btn-gold btn-sm btn-block" onclick="openModal('createEventModal')">
                <i class="fas fa-plus"></i> Schedule New Event
            </button>
        </div>
    </div>
</div>

<!-- ══ ALL EVENTS — tabbed list ══════════════════════════ -->
<div class="card">
    <div class="card-header" style="flex-wrap:wrap;gap:0.75rem;">
        <div class="card-title"><i class="fas fa-list"></i> All Events</div>
        <div style="display:flex;gap:0.35rem;flex-wrap:wrap;">
            <?php
            $tabs = [
                ['id'=>'tab-upcoming', 'label'=>'Upcoming',   'count'=>count($upcoming), 'color'=>'#2563eb'],
                ['id'=>'tab-ongoing',  'label'=>'Ongoing',    'count'=>count($ongoing),  'color'=>'#16a34a'],
                ['id'=>'tab-past',     'label'=>'Past',       'count'=>count($past),     'color'=>'#6b7280'],
                ['id'=>'tab-all',      'label'=>'All',        'count'=>count($allEvents), 'color'=>'var(--gold-dark)'],
            ];
            foreach ($tabs as $t): ?>
            <button class="ev-tab-btn" data-tab="<?php echo $t['id']; ?>"
                    style="padding:0.3rem 0.75rem;border-radius:2rem;border:1.5px solid rgba(200,161,101,0.3);
                           background:none;font-size:0.78rem;font-weight:600;cursor:pointer;
                           color:var(--wood-medium);transition:all 0.15s;">
                <?php echo $t['label']; ?>
                <span style="margin-left:0.3rem;background:rgba(200,161,101,0.15);border-radius:2rem;
                             padding:0.05rem 0.45rem;font-size:0.7rem;color:<?php echo $t['color']; ?>;">
                    <?php echo $t['count']; ?>
                </span>
            </button>
            <?php endforeach; ?>
        </div>
    </div>

    <?php
    $groups = [
        'tab-upcoming' => $upcoming,
        'tab-ongoing'  => $ongoing,
        'tab-past'     => $past,
        'tab-all'      => $allEvents,
    ];
    foreach ($groups as $tabId => $events): ?>
    <div id="<?php echo $tabId; ?>" class="ev-tab-panel" style="display:none;">
        <?php if (empty($events)): ?>
        <div style="padding:3rem;text-align:center;color:var(--wood-medium);">
            <div style="font-size:2.5rem;opacity:0.3;margin-bottom:0.75rem;"><i class="fas fa-calendar-xmark"></i></div>
            <div style="font-size:0.88rem;font-style:italic;">No events in this category</div>
        </div>
        <?php else: ?>
        <div style="overflow-x:auto;">
        <table style="width:100%;border-collapse:collapse;">
            <thead>
                <tr style="background:var(--parchment);border-bottom:2px solid rgba(200,161,101,0.25);">
                    <th style="padding:0.7rem 1rem;text-align:left;font-size:0.73rem;font-weight:700;letter-spacing:0.05em;color:var(--wood-medium);text-transform:uppercase;width:56px;"></th>
                    <th style="padding:0.7rem 1rem;text-align:left;font-size:0.73rem;font-weight:700;letter-spacing:0.05em;color:var(--wood-medium);text-transform:uppercase;">Event</th>
                    <th style="padding:0.7rem 1rem;text-align:left;font-size:0.73rem;font-weight:700;letter-spacing:0.05em;color:var(--wood-medium);text-transform:uppercase;">Date</th>
                    <th style="padding:0.7rem 1rem;text-align:left;font-size:0.73rem;font-weight:700;letter-spacing:0.05em;color:var(--wood-medium);text-transform:uppercase;">Venue</th>
                    <th style="padding:0.7rem 1rem;text-align:center;font-size:0.73rem;font-weight:700;letter-spacing:0.05em;color:var(--wood-medium);text-transform:uppercase;">Status</th>
                    <th style="padding:0.7rem 1rem;text-align:center;font-size:0.73rem;font-weight:700;letter-spacing:0.05em;color:var(--wood-medium);text-transform:uppercase;">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($events as $ev): ?>
            <tr style="border-bottom:1px solid rgba(200,161,101,0.12);transition:background 0.15s;" onmouseover="this.style.background='rgba(200,161,101,0.05)'" onmouseout="this.style.background=''">

                <!-- Thumbnail -->
                <td style="padding:0.65rem 0.6rem 0.65rem 1rem;">
                    <?php if (!empty($ev['image_url']) && file_exists(__DIR__.'/../'.$ev['image_url'])): ?>
                    <img src="<?php echo BASE_URL.htmlspecialchars($ev['image_url']); ?>" alt=""
                         style="width:48px;height:48px;object-fit:cover;border-radius:0.4rem;display:block;">
                    <?php else: ?>
                    <div style="width:48px;height:48px;border-radius:0.4rem;background:rgba(200,161,101,0.12);
                                display:flex;align-items:center;justify-content:center;">
                        <i class="fas fa-image" style="color:rgba(200,161,101,0.45);font-size:1.1rem;"></i>
                    </div>
                    <?php endif; ?>
                </td>

                <!-- Name + description -->
                <td style="padding:0.65rem 1rem;">
                    <div style="font-weight:700;color:var(--wood-dark);font-size:0.88rem;margin-bottom:0.15rem;">
                        <?php echo htmlspecialchars($ev['event_name']); ?>
                    </div>
                    <?php if (!empty($ev['description'])): ?>
                    <div style="font-size:0.74rem;color:var(--wood-medium);line-height:1.4;">
                        <?php echo htmlspecialchars(mb_strimwidth($ev['description'],0,60,'…')); ?>
                    </div>
                    <?php endif; ?>
                </td>

                <!-- Date -->
                <td style="padding:0.65rem 1rem;white-space:nowrap;">
                    <div style="font-size:0.8rem;font-weight:600;color:var(--gold-dark);">
                        <?php echo date('M j, Y', strtotime($ev['event_date'])); ?>
                    </div>
                    <div style="font-size:0.72rem;color:var(--wood-medium);">
                        <?php echo date('g:i A', strtotime($ev['event_date'])); ?>
                        <?php if (!empty($ev['event_end_date'])): ?>
                        &ndash; <?php echo date('M j · g:i A', strtotime($ev['event_end_date'])); ?>
                        <?php endif; ?>
                    </div>
                </td>

                <!-- Venue + maps link -->
                <td style="padding:0.65rem 1rem;max-width:180px;">
                    <?php if (!empty($ev['venue'])): ?>
                    <a href="<?php echo htmlspecialchars(mapsUrl($ev['venue'])); ?>"
                       target="_blank" rel="noopener"
                       style="display:inline-flex;align-items:center;gap:0.3rem;color:var(--gold-dark);
                              font-size:0.8rem;font-weight:600;text-decoration:none;"
                       title="Open in Google Maps">
                        <i class="fas fa-location-dot" style="flex-shrink:0;"></i>
                        <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:140px;">
                            <?php echo htmlspecialchars($ev['venue']); ?>
                        </span>
                        <i class="fas fa-arrow-up-right-from-square" style="font-size:0.6rem;opacity:0.6;flex-shrink:0;"></i>
                    </a>
                    <?php else: ?>
                    <span style="color:var(--wood-medium);font-size:0.78rem;font-style:italic;">—</span>
                    <?php endif; ?>
                </td>

                <!-- Status -->
                <td style="padding:0.65rem 1rem;text-align:center;">
                    <?php
                    $s   = $ev['status'];
                    $cls = $s==='Published'?'badge-success':($s==='Ongoing'?'badge-warning':'badge-dark');
                    ?>
                    <span class="badge <?php echo $cls; ?>" style="font-size:0.68rem;"><?php echo htmlspecialchars($s); ?></span>
                </td>

                <!-- Actions -->
                <td style="padding:0.65rem 1rem;text-align:center;white-space:nowrap;">
                    <button class="btn btn-sm btn-secondary btn-icon"
                            onclick="openEditModal(<?php echo $ev['event_id']; ?>)"
                            title="Edit event">
                        <i class="fas fa-pen"></i>
                    </button>
                    <a href="event-teasers.php?event_id=<?php echo $ev['event_id']; ?>"
                       class="btn btn-sm btn-icon" title="Manage teaser artworks"
                       style="margin-left:0.3rem;background:rgba(200,161,101,0.15);color:var(--gold-dark);border:1.5px solid rgba(200,161,101,0.35);">
                        <i class="fas fa-images"></i>
                    </a>
                    <a href="event-registrations.php?event_id=<?php echo $ev['event_id']; ?>"
                       class="btn btn-sm btn-icon" title="Manage registrations"
                       style="margin-left:0.3rem;background:rgba(37,99,235,0.1);color:#2563eb;border:1.5px solid rgba(37,99,235,0.3);">
                        <i class="fas fa-users"></i>
                    </a>
                    <button class="btn btn-sm btn-danger btn-icon"
                            onclick="deleteEvent(<?php echo $ev['event_id']; ?>,'<?php echo htmlspecialchars(addslashes($ev['event_name']),ENT_QUOTES); ?>')"
                            title="Delete event" style="margin-left:0.3rem;">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
</div>

<!-- ══ Create Modal ═══════════════════════════════════════ -->
<div class="modal-overlay" id="createEventModal">
    <div class="modal modal-lg">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fas fa-calendar-plus"></i> Create New Event</h3>
            <button class="modal-close" onclick="closeModal('createEventModal')">&times;</button>
        </div>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="create">
            <div class="modal-body">
                <?php echo eventImageField('c','createImageInput','createImagePreview','createUploadPlaceholder','createUploadZone'); ?>
                <?php echo eventFormFields('c'); ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('createEventModal')">Cancel</button>
                <button type="submit" class="btn btn-gold"><i class="fas fa-calendar-days"></i> Create Event</button>
            </div>
        </form>
    </div>
</div>

<!-- ══ Edit Modal ════════════════════════════════════════ -->
<div class="modal-overlay" id="editEventModal">
    <div class="modal modal-lg">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fas fa-pen"></i> Edit Event</h3>
            <button class="modal-close" onclick="closeModal('editEventModal')">&times;</button>
        </div>
        <form method="POST" enctype="multipart/form-data" id="editEventForm">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="event_id" id="editEventId">
            <input type="hidden" name="current_image_url" id="editCurrentImageUrl">
            <div class="modal-body">

                <!-- Current image -->
                <div class="form-group">
                    <label class="form-label">Event Image
                        <span style="font-weight:400;color:var(--wood-medium);font-size:0.78rem;">(JPG, PNG, WEBP · max 5 MB)</span>
                    </label>

                    <div id="editCurrentImgWrap" style="display:none;margin-bottom:0.6rem;">
                        <div style="position:relative;border-radius:0.5rem;overflow:hidden;border:1px solid rgba(200,161,101,0.3);">
                            <img id="editCurrentImgThumb" src="" alt=""
                                 style="width:100%;max-height:200px;object-fit:cover;display:block;">
                            <div style="position:absolute;top:0;right:0;bottom:0;left:0;background:linear-gradient(to top,rgba(61,43,31,0.5),transparent);pointer-events:none;"></div>
                        </div>
                        <label style="display:inline-flex;align-items:center;gap:0.5rem;margin-top:0.5rem;font-size:0.79rem;color:#c0392b;cursor:pointer;font-weight:600;">
                            <input type="checkbox" name="remove_image" id="editRemoveImage" style="accent-color:#c0392b;">
                            Remove current image
                        </label>
                    </div>

                    <div id="editUploadZone" style="border:2px dashed rgba(200,161,101,0.4);border-radius:0.6rem;
                         cursor:pointer;overflow:hidden;background:var(--parchment);transition:border-color 0.2s;"
                         onclick="document.getElementById('editImageInput').click()">
                        <div id="editUploadPlaceholder" style="padding:1.2rem;text-align:center;color:var(--wood-medium);">
                            <div style="font-size:1.8rem;margin-bottom:0.3rem;opacity:0.4;"><i class="fas fa-image"></i></div>
                            <div style="font-size:0.8rem;font-weight:600;">Click to upload a new image</div>
                            <div style="font-size:0.72rem;opacity:0.6;margin-top:0.15rem;">Replaces the current image</div>
                        </div>
                        <img id="editImagePreview" src="" alt="" style="display:none;width:100%;max-height:200px;object-fit:cover;">
                    </div>
                    <input type="file" id="editImageInput" name="event_image" accept="image/*" style="display:none;">
                </div>

                <?php echo eventFormFields('edit'); ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('editEventModal')">Cancel</button>
                <button type="submit" class="btn btn-gold"><i class="fas fa-floppy-disk"></i> Save Changes</button>
            </div>
        </form>
    </div>
</div>

<form id="deleteEventForm" method="POST" style="display:none;">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="event_id" id="deleteEventId">
</form>

<!-- ══ Day popup Modal ═══════════════════════════════════ -->
<div class="modal-overlay" id="dayModal">
    <div class="modal modal-lg">
        <div class="modal-header">
            <h3 class="modal-title" id="dayModalTitle">Events</h3>
            <button class="modal-close" onclick="closeModal('dayModal')">&times;</button>
        </div>
        <div class="modal-body" id="dayModalBody" style="padding:0;"></div>
    </div>
</div>

<?php
// PHP helpers that output HTML for reuse
function eventImageField($prefix, $inputId, $previewId, $placeholderId, $zoneId) {
    return '<div class="form-group">
        <label class="form-label">Event Image
            <span style="font-weight:400;color:var(--wood-medium);font-size:0.78rem;">(optional · JPG, PNG, WEBP · max 5 MB)</span>
        </label>
        <div id="'.$zoneId.'" style="border:2px dashed rgba(200,161,101,0.4);border-radius:0.6rem;cursor:pointer;
             overflow:hidden;background:var(--parchment);transition:border-color 0.2s;"
             onclick="document.getElementById(\''.$inputId.'\').click()">
            <div id="'.$placeholderId.'" style="padding:1.5rem;text-align:center;color:var(--wood-medium);">
                <div style="font-size:2.2rem;margin-bottom:0.4rem;opacity:0.4;"><i class="fas fa-image"></i></div>
                <div style="font-size:0.83rem;font-weight:600;">Click to upload event image</div>
                <div style="font-size:0.73rem;opacity:0.6;margin-top:0.2rem;">Banners, posters, or venue photos work best</div>
            </div>
            <img id="'.$previewId.'" src="" alt="" style="display:none;width:100%;max-height:220px;object-fit:cover;">
        </div>
        <input type="file" id="'.$inputId.'" name="event_image" accept="image/*" style="display:none;">
    </div>';
}
function eventFormFields($p) {
    $isEdit = $p === 'edit';
    $id = fn($f) => $isEdit ? ' id="edit'.ucfirst($f).'"' : '';
    return '
    <div class="form-row cols-2">
        <div class="form-group">
            <label class="form-label">Event Name *</label>
            <input type="text" name="event_name"'.$id('EventName').' class="form-control" placeholder="e.g. Sining at Kultura Festival" required>
        </div>
        <div class="form-group">
            <label class="form-label">Venue
                <a id="'.$p.'MapsLink" href="#" target="_blank" rel="noopener"
                   style="display:none;font-size:0.72rem;font-weight:600;color:var(--gold-dark);margin-left:0.4rem;text-decoration:none;">
                   <i class="fas fa-map-location-dot"></i> Preview on Maps</a>
            </label>
            <input type="text" name="venue" id="'.$p.'VenueInput" class="form-control" placeholder="e.g. San Juan Cultural Center, Batangas">
        </div>
    </div>
    <div class="form-row cols-2">
        <div class="form-group">
            <label class="form-label">Start Date &amp; Time *</label>
            <input type="datetime-local" name="event_date"'.$id('EventDate').' class="form-control" required>
        </div>
        <div class="form-group">
            <label class="form-label">End Date &amp; Time</label>
            <input type="datetime-local" name="event_end_date"'.$id('EventEndDate').' class="form-control">
        </div>
    </div>
    <div class="form-row cols-2">
        <div class="form-group">
            <label class="form-label">Max Registrations</label>
            <input type="number" name="max_registrations"'.$id('MaxReg').' class="form-control" placeholder="Leave blank for unlimited" min="1">
        </div>
    </div>
    <div class="form-group">
        <label class="form-label">Description</label>
        <textarea name="description"'.$id('Description').' class="form-control" rows="4" placeholder="Describe this cultural event…"></textarea>
    </div>';
}
?>

<script>
var calEvents   = <?php echo json_encode($eventsByDay); ?>;
var eventLookup = <?php echo json_encode($eventLookup); ?>;
var monthLabel  = '<?php echo $monthName; ?>';
var BASE_URL    = '<?php echo BASE_URL; ?>';

/* ── Tabs ──────────────────────────────────────────────── */
(function(){
    var btns   = document.querySelectorAll('.ev-tab-btn');
    var panels = document.querySelectorAll('.ev-tab-panel');

    function activate(tabId) {
        btns.forEach(function(b){
            var active = b.dataset.tab === tabId;
            b.style.background   = active ? 'var(--gold-dark)' : 'none';
            b.style.color        = active ? '#fff'             : 'var(--wood-medium)';
            b.style.borderColor  = active ? 'var(--gold-dark)' : 'rgba(200,161,101,0.3)';
        });
        panels.forEach(function(p){ p.style.display = p.id === tabId ? 'block' : 'none'; });
        localStorage.setItem('evTab', tabId);
    }

    btns.forEach(function(b){ b.addEventListener('click', function(){ activate(b.dataset.tab); }); });

    var saved = localStorage.getItem('evTab') || 'tab-upcoming';
    activate(document.getElementById(saved) ? saved : 'tab-upcoming');
})();

/* ── Helpers ───────────────────────────────────────────── */
function escH(s){ return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
function toDT(s){ return s ? s.replace(' ','T').substring(0,16) : ''; }
function mapsH(v){ return 'https://www.google.com/maps/search/?api=1&query='+encodeURIComponent((v||'')+', San Juan, Batangas'); }
function mapsLink(v, linkId){
    var l = document.getElementById(linkId);
    if (!l) return;
    if ((v||'').trim().length > 2){ l.href = mapsH(v); l.style.display='inline'; }
    else l.style.display='none';
}

/* ── Day popup ─────────────────────────────────────────── */
function showDayEvents(day){
    var events = calEvents[day]||[];
    var html = '';
    events.forEach(function(ev){
        html += '<div style="display:grid;grid-template-columns:'+(ev.image_url?'170px 1fr':'1fr')+
                ';border-bottom:1px solid rgba(200,161,101,0.15);">';
        if (ev.image_url)
            html += '<img src="'+BASE_URL+escH(ev.image_url)+'" alt="" style="width:100%;height:100%;object-fit:cover;min-height:130px;">';
        html += '<div style="padding:1rem 1.25rem;">' +
                '<div style="font-weight:700;color:var(--wood-dark);font-size:0.95rem;margin-bottom:0.4rem;">'+escH(ev.event_name)+'</div>' +
                '<div style="font-size:0.78rem;color:var(--gold-dark);margin-bottom:0.25rem;"><i class="fas fa-clock"></i> '+escH(ev.event_date)+'</div>';
        if (ev.venue)
            html += '<div style="font-size:0.78rem;margin-bottom:0.65rem;"><i class="fas fa-location-dot" style="color:var(--gold-dark);margin-right:0.3rem;"></i>' +
                    '<a href="'+mapsH(ev.venue)+'" target="_blank" rel="noopener" style="color:var(--gold-dark);font-weight:600;text-decoration:none;">'+
                    escH(ev.venue)+' <i class="fas fa-arrow-up-right-from-square" style="font-size:0.6rem;opacity:0.7;"></i></a></div>';
        if (ev.description)
            html += '<p style="font-size:0.8rem;color:var(--wood-medium);line-height:1.55;margin:0 0 0.75rem;">'+
                    escH(ev.description.substring(0,200))+(ev.description.length>200?'…':'')+'</p>';
        html += '<div style="display:flex;gap:0.4rem;">'+
                '<button class="btn btn-sm btn-secondary" onclick="closeModal(\'dayModal\');openEditModal('+ev.event_id+')"><i class="fas fa-pen"></i> Edit</button>'+
                '<button class="btn btn-sm btn-danger" onclick="deleteEvent('+ev.event_id+',\''+escH(ev.event_name).replace(/'/g,"\\'")+'\')"><i class="fas fa-trash"></i> Delete</button>'+
                '</div></div></div>';
    });
    document.getElementById('dayModalTitle').textContent = 'Events — '+monthLabel+' '+day;
    document.getElementById('dayModalBody').innerHTML = html||'<div style="padding:1.5rem;color:var(--wood-medium);">No events.</div>';
    openModal('dayModal');
}

/* ── Open edit modal ───────────────────────────────────── */
function openEditModal(id){
    var ev = eventLookup[id];
    if (!ev){ alert('Event not found. Please refresh.'); return; }

    document.getElementById('editEventId').value        = id;
    document.getElementById('editCurrentImageUrl').value = ev.image_url||'';
    document.getElementById('editEventName').value      = ev.event_name||'';
    document.getElementById('editVenueInput').value     = ev.venue||'';
    document.getElementById('editEventDate').value      = toDT(ev.event_date);
    document.getElementById('editEventEndDate').value   = toDT(ev.event_end_date);
    document.getElementById('editMaxReg').value         = ev.max_registrations||'';
    document.getElementById('editDescription').value    = ev.description||'';

    var wrap  = document.getElementById('editCurrentImgWrap');
    var thumb = document.getElementById('editCurrentImgThumb');
    document.getElementById('editRemoveImage').checked  = false;
    if (ev.image_url){ thumb.src = BASE_URL+ev.image_url; wrap.style.display='block'; }
    else wrap.style.display='none';

    // Reset upload zone
    document.getElementById('editImagePreview').style.display    = 'none';
    document.getElementById('editUploadPlaceholder').style.display = 'block';
    document.getElementById('editImageInput').value = '';
    document.getElementById('editUploadZone').style.borderColor  = 'rgba(200,161,101,0.4)';

    mapsLink(ev.venue, 'editMapsLink');
    openModal('editEventModal');
}

/* ── Delete ────────────────────────────────────────────── */
function deleteEvent(id, name){
    if (!confirm('Delete event: "'+name+'"?')) return;
    document.getElementById('deleteEventId').value = id;
    document.getElementById('deleteEventForm').submit();
}

/* ── Image upload preview ──────────────────────────────── */
function wireUpload(inputId, previewId, placeholderId, zoneId){
    var input = document.getElementById(inputId);
    var zone  = document.getElementById(zoneId);
    input.addEventListener('change', function(){
        if (!this.files[0]) return;
        var r = new FileReader();
        r.onload = function(e){
            document.getElementById(previewId).src             = e.target.result;
            document.getElementById(previewId).style.display   = 'block';
            document.getElementById(placeholderId).style.display = 'none';
            zone.style.borderColor = 'var(--gold)';
        };
        r.readAsDataURL(this.files[0]);
    });
    ['dragenter','dragover'].forEach(function(t){ zone.addEventListener(t,function(e){ e.preventDefault(); zone.style.borderColor='var(--gold)'; }); });
    zone.addEventListener('dragleave',function(){ zone.style.borderColor='rgba(200,161,101,0.4)'; });
    zone.addEventListener('drop',function(e){
        e.preventDefault();
        if (e.dataTransfer.files.length){ input.files=e.dataTransfer.files; input.dispatchEvent(new Event('change')); }
    });
}
wireUpload('createImageInput','createImagePreview','createUploadPlaceholder','createUploadZone');
wireUpload('editImageInput',  'editImagePreview',  'editUploadPlaceholder',  'editUploadZone');

/* ── Venue → maps preview link ─────────────────────────── */
document.getElementById('cVenueInput').addEventListener('input', function(){ mapsLink(this.value,'cMapsLink'); });
document.getElementById('editVenueInput').addEventListener('input', function(){ mapsLink(this.value,'editMapsLink'); });
</script>

<?php require_once 'footer.php'; ?>
