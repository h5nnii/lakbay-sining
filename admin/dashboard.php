<?php
/**
 * Super Administrator Dashboard
 * SAN JUAN Cultural Art Hub
 */

// When the admin returns from the public site via the "Admin Panel" link,
// redirect them back to the last admin page they were viewing.
if (isset($_GET['return']) && $_GET['return'] === 'last') {
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    if (!empty($_SESSION['admin_last_page'])) {
        $last = $_SESSION['admin_last_page'];
        unset($_SESSION['admin_last_page']);
        header('Location: ' . $last);
        exit;
    }
}

$pageTitle = 'Dashboard';
require_once 'header.php';

require_once __DIR__ . '/../models/Dashboard.php';
require_once __DIR__ . '/../models/AuditLog.php';
require_once __DIR__ . '/../models/Artwork.php';

$dashboard  = new Dashboard();
$auditLog   = new AuditLog();
$artworkMdl = new Artwork();

$stats      = $dashboard->getDashboardStats();
$activities = $auditLog->getRecentActivities(8);

$db = getDB();
$pendingStmt = $db->prepare("
    SELECT a.artwork_id, a.title, a.created_at AS upload_date, a.status,
           u.full_name AS artist_name, c.category_name
    FROM tbl_artworks a
    JOIN tbl_artists ar ON a.artist_id = ar.artist_id
    JOIN tbl_users u ON ar.user_id = u.user_id
    JOIN tbl_categories c ON a.category_id = c.category_id
    ORDER BY a.created_at DESC
    LIMIT 8
");
$pendingStmt->execute();
$pendingSubmissions = $pendingStmt->fetchAll();

$activityCount    = (int)($stats['total_artworks'] ?? 0) + (int)($stats['total_artists'] ?? 0);
$platformActivity = $activityCount > 500 ? 'High' : ($activityCount > 100 ? 'Medium' : 'Low');
$activityClass    = strtolower($platformActivity);

$pendingTotal = (int)($stats['pending_artworks'] ?? 0) + (int)($stats['pending_artists'] ?? 0);

// Data for pending modal
$pendingArtworksList = [];
$pendingArtistsList  = [];
try {
    $paStmt = $db->prepare("
        SELECT a.artwork_id, a.title, a.created_at AS upload_date,
               u.full_name AS artist_name, c.category_name
        FROM tbl_artworks a
        JOIN tbl_artists ar ON a.artist_id = ar.artist_id
        JOIN tbl_users u ON ar.user_id = u.user_id
        JOIN tbl_categories c ON a.category_id = c.category_id
        WHERE a.status = 'Pending'
        ORDER BY a.created_at ASC
    ");
    $paStmt->execute();
    $pendingArtworksList = $paStmt->fetchAll();

    $paArtStmt = $db->prepare("
        SELECT ar.artist_id, u.full_name, u.email, ar.registration_date,
               ar.specialization, ar.biography
        FROM tbl_artists ar
        JOIN tbl_users u ON ar.user_id = u.user_id
        WHERE ar.verification_status = 'Pending'
          AND u.status = 'Active'
        ORDER BY ar.registration_date ASC
    ");
    $paArtStmt->execute();
    $pendingArtistsList = $paArtStmt->fetchAll();
} catch (Exception $e) {}

$auditLog->logAction('Dashboard Accessed', 'Dashboard', 'Super Administrator accessed dashboard');
?>

<!-- Welcome Banner -->
<div class="welcome-banner animate-fade">
    <h1>Welcome, Super Administrator <?php echo $adminName; ?>!</h1>
    <p>Preserving the Artworks and Culture of San Juan, Batangas.</p>
</div>

<!-- Stat Cards -->
<div class="stats-grid">

    <div class="stat-card animate-fade">
        <div class="stat-card-top brown"></div>
        <div class="stat-icon-wrap"><i class="fas fa-image"></i></div>
        <div class="stat-label">Total Artworks</div>
        <div class="stat-value"><?php echo number_format($stats['total_artworks'] ?? 0); ?></div>
        <div class="stat-badge gold">Platform Collection</div>
    </div>

    <div class="stat-card animate-fade" style="animation-delay:.08s">
        <div class="stat-card-top gold"></div>
        <div class="stat-icon-wrap" style="background:linear-gradient(135deg,var(--gold-dark),var(--gold));"><i class="fas fa-palette"></i></div>
        <div class="stat-label">Total Artists</div>
        <div class="stat-value"><?php echo number_format($stats['total_artists'] ?? 0); ?></div>
        <div class="stat-badge gold">Registered Artists</div>
    </div>

    <div class="stat-card animate-fade" style="animation-delay:.16s;cursor:pointer;" onclick="openPendingModal()" title="View pending validations">
        <div class="stat-card-top" style="background:linear-gradient(90deg,#d35400,var(--warning));"></div>
        <div class="stat-icon-wrap" style="background:linear-gradient(135deg,#d35400,var(--warning));"><i class="fas fa-hourglass-half"></i></div>
        <div class="stat-label">Pending Validations</div>
        <div class="stat-value"><?php echo number_format($pendingTotal); ?></div>
        <?php if ($pendingTotal > 0): ?>
            <div class="stat-badge" style="background:var(--warning-light);color:#d35400;">
                <i class="fas fa-arrow-right" style="font-size:0.65em;"></i> Review Now
            </div>
        <?php else: ?>
            <div class="stat-badge" style="background:var(--success-light);color:var(--success);">All Clear</div>
        <?php endif; ?>
    </div>

    <div class="stat-card animate-fade" style="animation-delay:.24s">
        <div class="stat-card-top blue"></div>
        <div class="stat-icon-wrap" style="background:linear-gradient(135deg,#1a5276,var(--info));"><i class="fas fa-users"></i></div>
        <div class="stat-label">Registered Members</div>
        <div class="stat-value"><?php echo number_format($stats['total_users'] ?? 0); ?></div>
        <div class="stat-badge" style="background:var(--info-light);color:#1a5276;">Platform Members</div>
    </div>

    <div class="stat-card animate-fade" style="animation-delay:.32s">
        <div class="stat-card-top activity"></div>
        <div class="stat-icon-wrap" style="background:linear-gradient(135deg,var(--wood-darkest),var(--wood-dark));"><i class="fas fa-chart-bar"></i></div>
        <div class="stat-label">Platform Activity</div>
        <div class="stat-value text-value"><?php echo $platformActivity; ?></div>
        <div class="stat-badge <?php echo $activityClass; ?>">
            <?php
                if ($platformActivity === 'High')       echo '<i class="fas fa-arrow-up"></i> Very Active';
                elseif ($platformActivity === 'Medium') echo '<i class="fas fa-circle" style="font-size:0.5em;vertical-align:middle;"></i> Moderate';
                else                                    echo '<i class="fas fa-arrow-down"></i> Low';
            ?>
        </div>
    </div>

</div>

<!-- Two-Column Content Area -->
<div class="content-grid">

    <!-- LEFT: Pending Content Submissions -->
    <div class="panel">
        <div class="panel-header">
            <div>
                <div class="panel-title"><i class="fas fa-newspaper"></i> Pending Content Submissions</div>
                <div class="panel-subtitle">List of recent artwork uploads waiting for review</div>
            </div>
            <a href="artworks.php?status=Pending" class="btn btn-sm btn-gold">View All</a>
        </div>
        <div style="padding:0;">
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Artist</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($pendingSubmissions)): ?>
                            <?php foreach ($pendingSubmissions as $sub): ?>
                                <tr>
                                    <td>
                                        <strong style="font-size:0.85rem;color:var(--wood-dark);">
                                            <?php echo htmlspecialchars(mb_strimwidth($sub['title'], 0, 28, '…')); ?>
                                        </strong>
                                    </td>
                                    <td style="font-size:0.82rem;"><?php echo htmlspecialchars($sub['artist_name']); ?></td>
                                    <td style="font-size:0.78rem;color:var(--wood-medium);">
                                        <?php echo date('n/j/y', strtotime($sub['upload_date'])); ?>
                                    </td>
                                    <td>
                                        <?php
                                            $s = $sub['status'];
                                            $cls = $s === 'Approved' || $s === 'Featured' ? 'badge-success'
                                                 : ($s === 'Pending' ? 'badge-warning' : 'badge-danger');
                                        ?>
                                        <span class="badge <?php echo $cls; ?>" style="font-size:0.68rem;">
                                            <?php echo htmlspecialchars($s); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="flex gap-1">
                                            <?php if ($sub['status'] === 'Pending'): ?>
                                                <button class="btn btn-sm btn-success btn-icon"
                                                        onclick="quickApprove(<?php echo $sub['artwork_id']; ?>)"
                                                        title="Approve"><i class="fas fa-check"></i></button>
                                                <button class="btn btn-sm btn-danger btn-icon"
                                                        onclick="quickReject(<?php echo $sub['artwork_id']; ?>)"
                                                        title="Reject"><i class="fas fa-xmark"></i></button>
                                            <?php else: ?>
                                                <a href="artworks.php" class="btn btn-sm btn-outline btn-icon" title="View"><i class="fas fa-eye"></i></a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center" style="padding:2.5rem;color:var(--wood-medium);font-style:italic;">
                                    No submissions found
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- RIGHT: System Notifications & Audit Trail -->
    <div class="panel">
        <div class="panel-header">
            <div>
                <div class="panel-title"><i class="fas fa-bell"></i> System Notifications &amp; Audit Trail</div>
                <div class="panel-subtitle">Recent admin activities and updates, security alerts</div>
            </div>
            <a href="audit_logs.php" class="btn btn-sm btn-secondary">All Logs</a>
        </div>
        <div class="panel-body" style="padding:0 1.25rem;">

            <div style="padding:1rem 0.25rem 0.5rem;">
                <div style="font-size:0.8rem;font-weight:700;color:var(--gold-dark);text-transform:uppercase;letter-spacing:1px;margin-bottom:0.6rem;">
                    <i class="fas fa-user"></i> Admin Notifications
                </div>
                <div style="font-size:0.78rem;color:var(--wood-medium);margin-bottom:0.75rem;font-style:italic;">
                    Recent admin activities updates, security alerts
                </div>
            </div>

            <?php
            $activities_data = ($activities['success'] ?? false) ? ($activities['activities'] ?? []) : [];
            $adminNotifs = array_slice($activities_data, 0, 4);
            $sysNotifs   = array_slice($activities_data, 4, 4);
            ?>

            <?php if (!empty($adminNotifs)): ?>
                <?php foreach ($adminNotifs as $act): ?>
                    <div class="notif-item">
                        <div class="notif-icon"><i class="fas fa-gear"></i></div>
                        <div class="notif-body">
                            <div class="notif-text">
                                <strong><?php echo htmlspecialchars($act['activity'] ?? ''); ?></strong>
                                <?php if (!empty($act['module'])): ?>
                                    &mdash; <?php echo htmlspecialchars($act['module']); ?>
                                <?php endif; ?>
                            </div>
                            <div class="notif-time">
                                <?php echo htmlspecialchars($act['user'] ?? 'System'); ?>
                                &nbsp;&middot;&nbsp;
                                <?php echo date('M j, g:i a', strtotime($act['date'] ?? 'now')); ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="notif-item">
                    <div class="notif-icon"><i class="fas fa-bell"></i></div>
                    <div class="notif-body">
                        <div class="notif-text">No recent admin notifications</div>
                    </div>
                </div>
            <?php endif; ?>

            <div class="divider"></div>

            <div style="padding:0.25rem 0.25rem 0.5rem;">
                <div style="font-size:0.8rem;font-weight:700;color:var(--info);text-transform:uppercase;letter-spacing:1px;margin-bottom:0.6rem;">
                    <i class="fas fa-gear"></i> System Notifications
                </div>
                <div style="font-size:0.78rem;color:var(--wood-medium);margin-bottom:0.75rem;font-style:italic;">
                    Recent admin activities updates, security alerts
                </div>
            </div>

            <?php if (!empty($sysNotifs)): ?>
                <?php foreach ($sysNotifs as $act): ?>
                    <div class="notif-item">
                        <div class="notif-icon" style="background:var(--info-light);"><i class="fas fa-circle-info"></i></div>
                        <div class="notif-body">
                            <div class="notif-text">
                                <strong><?php echo htmlspecialchars($act['activity'] ?? ''); ?></strong>
                                <?php if (!empty($act['module'])): ?>
                                    &mdash; <?php echo htmlspecialchars($act['module']); ?>
                                <?php endif; ?>
                            </div>
                            <div class="notif-time">
                                <?php echo htmlspecialchars($act['user'] ?? 'System'); ?>
                                &nbsp;&middot;&nbsp;
                                <?php echo date('M j, g:i a', strtotime($act['date'] ?? 'now')); ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="notif-item">
                    <div class="notif-icon" style="background:var(--success-light);"><i class="fas fa-check"></i></div>
                    <div class="notif-body">
                        <div class="notif-text" style="color:var(--success);">System is running normally</div>
                        <div class="notif-time">No alerts at this time</div>
                    </div>
                </div>
            <?php endif; ?>

        </div>
    </div>

</div><!-- /.content-grid -->

<!-- Quick Actions -->
<div class="card">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-bolt"></i> Quick Actions</div>
    </div>
    <div class="card-body">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:1rem;">
            <a href="artworks.php?status=Pending" class="btn btn-warning" style="flex-direction:column;padding:1.2rem;gap:0.5rem;">
                <i class="fas fa-hourglass-half" style="font-size:1.6rem;"></i>
                <span>Review Artworks</span>
            </a>
            <a href="artists.php" class="btn btn-primary" style="flex-direction:column;padding:1.2rem;gap:0.5rem;">
                <i class="fas fa-palette" style="font-size:1.6rem;"></i>
                <span>Manage Artists</span>
            </a>
            <a href="events.php" class="btn btn-info" style="flex-direction:column;padding:1.2rem;gap:0.5rem;">
                <i class="fas fa-calendar-days" style="font-size:1.6rem;"></i>
                <span>Create Event</span>
            </a>
            <a href="announcements.php" class="btn btn-gold" style="flex-direction:column;padding:1.2rem;gap:0.5rem;">
                <i class="fas fa-newspaper" style="font-size:1.6rem;"></i>
                <span>Content Management</span>
            </a>
            <a href="reports.php" class="btn btn-success" style="flex-direction:column;padding:1.2rem;gap:0.5rem;">
                <i class="fas fa-chart-bar" style="font-size:1.6rem;"></i>
                <span>View Reports</span>
            </a>
        </div>
    </div>
</div>

<!-- Hidden approval forms -->
<form id="approveForm" method="POST" action="artworks.php" style="display:none;">
    <input type="hidden" name="action" value="approve">
    <input type="hidden" name="artwork_id" id="approveId">
</form>
<form id="rejectForm" method="POST" action="artworks.php" style="display:none;">
    <input type="hidden" name="action" value="reject">
    <input type="hidden" name="artwork_id" id="rejectId">
</form>

<script>
function quickApprove(id){
    if(!confirm('Approve this artwork?')) return;
    document.getElementById('approveId').value = id;
    document.getElementById('approveForm').submit();
}
function quickReject(id){
    if(!confirm('Reject this artwork?')) return;
    document.getElementById('rejectId').value = id;
    document.getElementById('rejectForm').submit();
}
</script>

<!-- Dancing Script for modal subtitle -->
<link href="https://fonts.googleapis.com/css2?family=Dancing+Script:wght@600;700&display=swap" rel="stylesheet">

<!-- ===== PENDING VALIDATIONS MODAL ===== -->
<div id="pendingModal" style="display:none;position:fixed;top:0;right:0;bottom:0;left:0;z-index:9999;background:rgba(30,15,8,0.6);-webkit-backdrop-filter:blur(4px);backdrop-filter:blur(4px);overflow-y:auto;padding:2rem 1rem;" onclick="if(event.target===this)closePendingModal()">
    <div style="max-width:820px;margin:0 auto;background:#faf7f2;border-radius:1.25rem;box-shadow:0 20px 60px rgba(0,0,0,0.35);overflow:hidden;">

        <!-- Modal Header -->
        <div style="background:linear-gradient(135deg,#5C4033,#7A5C4A);padding:1.4rem 1.75rem;display:flex;align-items:center;justify-content:space-between;">
            <div>
                <div style="font-family:'Cinzel',serif;font-size:1.05rem;font-weight:700;color:#C8A165;letter-spacing:0.06em;">
                    <i class="fas fa-hourglass-half" style="margin-right:0.5rem;"></i>Pending Validations
                </div>
                <div style="font-family:'Dancing Script',cursive;font-size:1.05rem;font-weight:600;color:rgba(245,241,232,0.88);margin-top:0.3rem;letter-spacing:0.02em;">
                    Items awaiting your review and approval
                </div>
            </div>
            <button onclick="closePendingModal()" style="background:rgba(255,255,255,0.15);border:none;color:#fff;width:34px;height:34px;border-radius:50%;cursor:pointer;font-size:1rem;display:flex;align-items:center;justify-content:center;transition:background 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.25)'" onmouseout="this.style.background='rgba(255,255,255,0.15)'">
                <i class="fas fa-xmark"></i>
            </button>
        </div>

        <!-- Tabs -->
        <div style="display:flex;border-bottom:2px solid #EDE8DC;background:#fff;">
            <button id="tabBtnArtists" onclick="switchTab('artists')" style="flex:1;padding:0.9rem 1rem;border:none;background:linear-gradient(180deg,#faf7f2,#f5f1e8);font-family:'Cinzel',serif;font-size:0.8rem;font-weight:700;letter-spacing:0.08em;cursor:pointer;border-bottom:3px solid #C8A165;color:#5C4033;transition:all 0.2s;">
                <i class="fas fa-palette" style="margin-right:0.4rem;"></i>
                Artist Applications
                <span style="display:inline-flex;align-items:center;justify-content:center;background:#d35400;color:#fff;border-radius:999px;font-size:0.7rem;width:20px;height:20px;margin-left:0.4rem;font-family:'Lato',sans-serif;">
                    <?php echo count($pendingArtistsList); ?>
                </span>
            </button>
            <a href="artworks.php?status=Pending" id="tabBtnArtworks" style="flex:1;padding:0.9rem 1rem;border:none;background:#fff;font-family:'Cinzel',serif;font-size:0.8rem;font-weight:700;letter-spacing:0.08em;cursor:pointer;border-bottom:3px solid transparent;color:#9A7E6B;transition:all 0.2s;display:flex;align-items:center;justify-content:center;text-decoration:none;" onmouseover="this.style.background='linear-gradient(180deg,#faf7f2,#f5f1e8)';this.style.color='#5C4033';" onmouseout="this.style.background='#fff';this.style.color='#9A7E6B';">
                <i class="fas fa-image" style="margin-right:0.4rem;"></i>
                Artwork Submissions
                <span style="display:inline-flex;align-items:center;justify-content:center;background:#9A7E6B;color:#fff;border-radius:999px;font-size:0.7rem;width:20px;height:20px;margin-left:0.4rem;font-family:'Lato',sans-serif;">
                    <?php echo count($pendingArtworksList); ?>
                </span>
                <i class="fas fa-arrow-up-right-from-square" style="font-size:0.65em;margin-left:0.5rem;opacity:0.6;"></i>
            </a>
        </div>

        <!-- Tab: Pending Artists -->
        <div id="tabArtists" style="padding:1.5rem;">
            <?php if (empty($pendingArtistsList)): ?>
                <div style="text-align:center;padding:3rem;color:#9A7E6B;">
                    <i class="fas fa-check-circle" style="font-size:2.5rem;color:#4ade80;display:block;margin-bottom:0.75rem;"></i>
                    No pending artist applications at this time.
                </div>
            <?php else: ?>
                <div style="display:flex;flex-direction:column;gap:0.85rem;">
                    <?php foreach ($pendingArtistsList as $pa): ?>
                        <div style="background:#fff;border:1.5px solid #EDE8DC;border-radius:0.75rem;padding:1rem 1.25rem;display:flex;align-items:center;gap:1rem;box-shadow:0 2px 8px rgba(0,0,0,0.04);">
                            <div style="width:44px;height:44px;border-radius:50%;background:linear-gradient(135deg,#5C4033,#C8A165);display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:1.1rem;flex-shrink:0;">
                                <?php echo strtoupper(substr($pa['full_name'], 0, 1)); ?>
                            </div>
                            <div style="flex:1;min-width:0;">
                                <div style="font-weight:700;color:#3D2B1F;font-size:0.92rem;"><?php echo htmlspecialchars($pa['full_name']); ?></div>
                                <div style="font-size:0.78rem;color:#9A7E6B;margin-top:0.1rem;">
                                    <?php echo htmlspecialchars($pa['email']); ?>
                                    <?php if (!empty($pa['specialization'])): ?>
                                        &nbsp;&middot;&nbsp;<?php echo htmlspecialchars($pa['specialization']); ?>
                                    <?php endif; ?>
                                </div>
                                <div style="font-size:0.72rem;color:#B8A090;margin-top:0.15rem;">
                                    <i class="fas fa-clock" style="font-size:0.65em;"></i>
                                    Applied <?php echo date('M j, Y', strtotime($pa['registration_date'])); ?>
                                </div>
                            </div>
                            <div style="display:flex;gap:0.5rem;flex-shrink:0;">
                                <a href="artists.php?filter=Pending" class="btn btn-sm btn-gold" style="font-size:0.75rem;white-space:nowrap;">
                                    <i class="fas fa-eye"></i> Review
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div style="text-align:center;margin-top:1.25rem;">
                    <a href="artists.php?filter=Pending" class="btn btn-primary" style="font-size:0.82rem;">
                        <i class="fas fa-arrow-right"></i> Manage All Pending Artists
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <!-- Tab: Pending Artworks -->
        <div id="tabArtworks" style="display:none;padding:1.5rem;">
            <?php if (empty($pendingArtworksList)): ?>
                <div style="text-align:center;padding:3rem;color:#9A7E6B;">
                    <i class="fas fa-check-circle" style="font-size:2.5rem;color:#4ade80;display:block;margin-bottom:0.75rem;"></i>
                    No pending artwork submissions at this time.
                </div>
            <?php else: ?>
                <div style="overflow-x:auto;">
                    <table class="table" style="width:100%;">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Artist</th>
                                <th>Category</th>
                                <th>Submitted</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pendingArtworksList as $pa): ?>
                                <tr>
                                    <td><strong style="font-size:0.85rem;color:var(--wood-dark);"><?php echo htmlspecialchars(mb_strimwidth($pa['title'], 0, 32, '…')); ?></strong></td>
                                    <td style="font-size:0.82rem;"><?php echo htmlspecialchars($pa['artist_name']); ?></td>
                                    <td style="font-size:0.78rem;color:var(--wood-medium);"><?php echo htmlspecialchars($pa['category_name']); ?></td>
                                    <td style="font-size:0.78rem;color:var(--wood-medium);"><?php echo date('M j, Y', strtotime($pa['upload_date'])); ?></td>
                                    <td>
                                        <div class="flex gap-1">
                                            <button class="btn btn-sm btn-success btn-icon" onclick="closePendingModal();quickApprove(<?php echo $pa['artwork_id']; ?>)" title="Approve"><i class="fas fa-check"></i></button>
                                            <button class="btn btn-sm btn-danger btn-icon" onclick="closePendingModal();quickReject(<?php echo $pa['artwork_id']; ?>)" title="Reject"><i class="fas fa-xmark"></i></button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div style="text-align:center;margin-top:1.25rem;">
                    <a href="artworks.php?status=Pending" class="btn btn-primary" style="font-size:0.82rem;">
                        <i class="fas fa-arrow-right"></i> Manage All Pending Artworks
                    </a>
                </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<script>
function openPendingModal(){
    document.getElementById('pendingModal').style.display = 'block';
    document.body.style.overflow = 'hidden';
}
function closePendingModal(){
    document.getElementById('pendingModal').style.display = 'none';
    document.body.style.overflow = '';
}
function switchTab(tab){
    var isArtists = tab === 'artists';
    document.getElementById('tabArtists').style.display  = isArtists ? 'block' : 'none';
    document.getElementById('tabArtworks').style.display = isArtists ? 'none'  : 'block';

    var btnA = document.getElementById('tabBtnArtists');
    var btnB = document.getElementById('tabBtnArtworks');
    if(isArtists){
        btnA.style.background    = 'linear-gradient(180deg,#faf7f2,#f5f1e8)';
        btnA.style.borderBottom  = '3px solid #C8A165';
        btnA.style.color         = '#5C4033';
        btnB.style.background    = '#fff';
        btnB.style.borderBottom  = '3px solid transparent';
        btnB.style.color         = '#9A7E6B';
    } else {
        btnB.style.background    = 'linear-gradient(180deg,#faf7f2,#f5f1e8)';
        btnB.style.borderBottom  = '3px solid #C8A165';
        btnB.style.color         = '#5C4033';
        btnA.style.background    = '#fff';
        btnA.style.borderBottom  = '3px solid transparent';
        btnA.style.color         = '#9A7E6B';
    }
}
document.addEventListener('keydown', function(e){ if(e.key === 'Escape') closePendingModal(); });
</script>

<?php require_once 'footer.php'; ?>
