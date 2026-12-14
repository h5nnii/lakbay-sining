<?php
/**
 * Admin Header — SAN JUAN Cultural Art Hub
 * Super Admin Portal
 */

if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Auth.php';

$auth = new Auth();

if (!$auth->verifySession()) {
    $_SESSION = [];
    session_destroy();
    header('Location: ' . BASE_URL . 'login.php?msg=session_expired');
    exit;
}

if (!$auth->isSuperAdmin()) {
    $_SESSION = [];
    session_destroy();
    header('Location: ' . BASE_URL . 'login.php?msg=access_denied');
    exit;
}

// Remember the last admin page so the admin can return to it from the public site.
// Only save GET page loads; skip dashboard so returning from public always goes somewhere meaningful.
if ($_SERVER['REQUEST_METHOD'] === 'GET' && basename($_SERVER['PHP_SELF']) !== 'dashboard.php') {
    $_SESSION['admin_last_page'] = $_SERVER['REQUEST_URI'];
}

// Prevent browser from caching authenticated pages so Back button cannot
// expose protected content after logout.
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');
header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');

$currentPage  = basename($_SERVER['PHP_SELF']);
$adminName    = htmlspecialchars($_SESSION['full_name'] ?? 'Administrator');
$adminInitial = strtoupper(substr($_SESSION['full_name'] ?? 'A', 0, 1));

/* ── Notification data (lightweight — no model needed) ── */
try {
    $_notifDb         = getDB();
    $_pendingArtworks = (int)$_notifDb->query("SELECT COUNT(*) FROM tbl_artworks WHERE status='Pending'")->fetchColumn();
    $_pendingArtists  = (int)$_notifDb->query("SELECT COUNT(*) FROM tbl_artists WHERE verification_status='Pending'")->fetchColumn();
    $_recentActivity  = $_notifDb->query("
        SELECT al.action, al.module, al.timestamp, u.full_name
        FROM tbl_audit_logs al
        LEFT JOIN tbl_users u ON u.user_id = al.administrator_id
        ORDER BY al.timestamp DESC LIMIT 6
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch(Exception $_e) {
    $_pendingArtworks = $_pendingArtists = 0;
    $_recentActivity  = [];
}
// COA reviews pending — separate try so a missing table doesn't kill the other counts
try {
    $_pendingCoa = (int)$_notifDb->query("SELECT COUNT(*) FROM tbl_artwork_authenticity WHERE verification_status='Pending'")->fetchColumn();
} catch(Exception $_e) {
    $_pendingCoa = 0;
}
// Resubmitted artworks (fixed after rejection) — a subset of pending, shown separately
try {
    $_resubmittedArtworks = (int)$_notifDb->query("SELECT COUNT(*) FROM tbl_artworks WHERE status='Pending' AND resubmitted_at IS NOT NULL")->fetchColumn();
} catch(Exception $_e) {
    $_resubmittedArtworks = 0; // column not created yet
}
$_newPendingArtworks = max(0, $_pendingArtworks - $_resubmittedArtworks);
$_notifTotal = $_pendingArtworks + $_pendingArtists + $_pendingCoa;

$navGroups = [
    'Content' => [
        ['file' => 'dashboard.php',          'label' => 'Dashboard',            'icon' => '<i class="fas fa-gauge-high"></i>'],
        ['file' => 'artworks.php',           'label' => 'Manage Artworks',      'icon' => '<i class="fas fa-image"></i>'],
        ['file' => 'artwork-authenticity.php','label' => 'Authenticity Records', 'icon' => '<i class="fas fa-file-shield"></i>'],
        ['file' => 'artists.php',            'label' => 'Artists Database',     'icon' => '<i class="fas fa-palette"></i>'],
    ],
    'Programs' => [
        ['file' => 'events.php',             'label' => 'Event Calendar',       'icon' => '<i class="fas fa-calendar-days"></i>'],
        ['file' => 'announcements.php',      'label' => 'Content Management',   'icon' => '<i class="fas fa-newspaper"></i>'],
        ['file' => 'gallery-music.php',      'label' => 'Gallery Music',        'icon' => '<i class="fas fa-music"></i>'],
        ['file' => 'companions.php',         'label' => 'Gallery Companions',   'icon' => '<i class="fas fa-person-walking"></i>'],
    ],
    'System' => [
        ['file' => 'settings.php',           'label' => 'System Settings',      'icon' => '<i class="fas fa-gear"></i>'],
        ['file' => 'users.php',              'label' => 'User Logs',            'icon' => '<i class="fas fa-users"></i>'],
        ['file' => 'website-analytics.php',  'label' => 'Website Analytics',    'icon' => '<i class="fas fa-chart-line"></i>'],
        ['file' => 'reports.php',            'label' => 'Reports',              'icon' => '<i class="fas fa-chart-bar"></i>'],
    ],
];
$navItems = array_merge(...array_values($navGroups));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#3D2B1F">
    <title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) . ' — ' : ''; ?>Lakbay Sining Cultural Art Hub | Admin Portal</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css?v=<?php echo @filemtime(__DIR__ . '/../assets/css/style.css'); ?>">
    <meta name="robots" content="noindex, nofollow">
    <!-- Font-size: apply saved preference before first paint (prevents flash) -->
    <script>!function(){var s=localStorage.getItem('ls_fontSize');if(s&&s!=='normal')document.documentElement.setAttribute('data-fs',s);}();</script>
    <style>
    /* ── Font-size accessibility scaling ── */
    html[data-fs="normal"]  { font-size: 16px; }
    html[data-fs="large"]   { font-size: 19px; }
    html[data-fs="xlarge"]  { font-size: 22px; }
    @media (max-width: 768px) {
      html[data-fs="normal"]  { font-size: 15px; }
      html[data-fs="large"]   { font-size: 17px; }
      html[data-fs="xlarge"]  { font-size: 19px; }
    }
    /* ── Font-size floating pill widget ── */
    .fs-widget {
      position: fixed; bottom: 1.5rem; right: 1rem; z-index: 9200;
      display: flex; align-items: center; gap: 0;
      background: rgba(61,43,31,0.96);
      border: 1.5px solid rgba(200,161,101,0.45);
      border-radius: 2rem; padding: 0.4rem 0.65rem;
      -webkit-backdrop-filter: blur(10px); backdrop-filter: blur(10px);
      box-shadow: 0 4px 18px rgba(0,0,0,0.35); user-select: none;
      touch-action: manipulation;
    }
    .fs-lbl {
      font-family: 'Cinzel', serif; font-size: 0.58rem; letter-spacing: 0.08em;
      color: rgba(200,161,101,0.7); text-transform: uppercase; white-space: nowrap;
      padding-right: 0.5rem; border-right: 1px solid rgba(200,161,101,0.2);
      margin-right: 0.35rem; display: flex; align-items: center; gap: 0.3rem;
    }
    .fs-lbl .fs-lbl-text { display: inline; }
    .fs-btn {
      background: none; border: none; cursor: pointer; color: rgba(255,255,255,0.5);
      font-family: 'Playfair Display', Georgia, serif; font-weight: 700;
      border-radius: 50%; display: flex; align-items: center; justify-content: center;
      transition: background 0.18s, color 0.18s; line-height: 1; flex-shrink: 0;
      touch-action: manipulation; -webkit-tap-highlight-color: transparent;
    }
    .fs-btn:hover { color: #E8C98A; }
    .fs-btn.active { background: #C8A165; color: #fff !important; }
    /* Desktop button sizes */
    .fs-s { font-size: 0.75rem; width: 24px; height: 24px; }
    .fs-m { font-size: 1rem;    width: 28px; height: 28px; }
    .fs-l { font-size: 1.3rem;  width: 32px; height: 32px; }
    /* Tablet — slightly larger touch area */
    @media (max-width: 1024px) and (min-width: 769px) {
      .fs-s { width: 30px; height: 30px; }
      .fs-m { width: 34px; height: 34px; }
      .fs-l { width: 38px; height: 38px; }
    }
    /* Mobile — collapsed to a small round button; tap it to show the A A A choices */
    @media (max-width: 768px), (orientation: landscape) and (max-height: 520px) {
      .fs-widget { bottom: 1rem; right: 0.75rem; padding: 0.25rem; opacity: 0.92; }
      .fs-lbl { cursor: pointer; width: 40px; height: 40px; justify-content: center;
                padding: 0; margin: 0; border-right: none; font-size: 0.95rem; color: #E8C98A; }
      .fs-lbl .fs-lbl-text { display: none; }
      .fs-widget .fs-btn { display: none; }
      .fs-widget.open { opacity: 1; }
      .fs-widget.open .fs-lbl { border-right: 1px solid rgba(200,161,101,0.2); margin-right: 0.25rem; }
      .fs-widget.open .fs-btn { display: flex; }
      .fs-s { font-size: 0.85rem; width: 38px; height: 38px; }
      .fs-m { font-size: 1.1rem;  width: 40px; height: 40px; }
      .fs-l { font-size: 1.35rem; width: 42px; height: 42px; }
    }
    /* Very small phones — hide "Text" word, keep icon to save space */
    @media (max-width: 380px) {
      .fs-lbl .fs-lbl-text { display: none; }
      .fs-lbl { padding-right: 0.35rem; margin-right: 0.25rem; }
    }
    /* ── Notification panel — scoped so always wins regardless of style.css version ── */
    #notifPanel .notif-drop-header {
      display:flex;align-items:center;justify-content:space-between;
      padding:1rem 1.1rem 0.85rem;
      background:linear-gradient(135deg,#3D2B1F,#5C4033);
      color:#fff;font-size:0.88rem;font-weight:700;
    }
    #notifPanel .notif-drop-header i { color:#C8A165;margin-right:0.45rem; }
    #notifPanel .notif-drop-count {
      font-size:0.72rem;font-weight:700;
      background:#FF3B30;color:#fff;padding:2px 10px;border-radius:10px;
    }
    #notifPanel .admin-notif-actions {
      padding:0.6rem 0.9rem 0.5rem;
      border-bottom:1px solid rgba(200,161,101,0.15);
      background:#faf7f2;
    }
    #notifPanel .admin-notif-section-label {
      font-size:0.62rem;text-transform:uppercase;
      letter-spacing:0.1em;color:#8B6045;font-weight:700;
      padding:0.55rem 0 0.35rem;
    }
    #notifPanel .admin-notif-item {
      display:flex;align-items:center;gap:0.75rem;
      padding:0.6rem 0 0.6rem 0.75rem;text-decoration:none;
      border-bottom:1px solid rgba(200,161,101,0.1);
      border-radius:8px;color:inherit;position:relative;
    }
    #notifPanel .admin-notif-item::before {
      content:'';position:absolute;left:0;top:0;bottom:0;width:3px;
      background:#FF3B30;border-radius:3px 0 0 3px;
    }
    #notifPanel .admin-notif-item:last-child { border-bottom:none; }
    #notifPanel .admin-notif-item:hover { background:rgba(200,161,101,0.1); }
    #notifPanel .admin-notif-activity { padding:0 0.9rem 0.5rem; }
    #notifPanel .notif-drop-list { max-height:210px;overflow-y:auto; }
    #notifPanel .notif-drop-item {
      display:flex;gap:0.75rem;padding:0.7rem 0;
      border-bottom:1px solid rgba(200,161,101,0.08);
    }
    #notifPanel .notif-drop-item:last-child { border-bottom:none; }
    #notifPanel .notif-drop-item:hover { background:#faf7f2; }
    #notifPanel .notif-drop-icon {
      width:34px;height:34px;border-radius:50%;flex-shrink:0;
      display:flex;align-items:center;justify-content:center;font-size:0.8rem;
    }
    #notifPanel .notif-drop-body { flex:1;min-width:0; }
    #notifPanel .notif-drop-title {
      display:block;font-size:0.8rem;font-weight:700;color:#2d1a10;
      margin-bottom:0.1rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;
    }
    #notifPanel .notif-drop-msg  { display:block;font-size:0.73rem;color:#6b4f3a; }
    #notifPanel .notif-drop-time { font-size:0.67rem;color:#9b7653;margin-top:0.15rem;display:block; }
    #notifPanel .notif-drop-empty { padding:2rem 1rem;text-align:center;color:#9b7653; }
    #notifPanel .notif-drop-footer {
      display:flex;align-items:center;justify-content:center;gap:0.4rem;
      padding:0.75rem;background:#faf7f2;
      border-top:1px solid rgba(200,161,101,0.15);
      font-size:0.78rem;font-weight:700;color:#8B6045;text-decoration:none;
    }
    #notifPanel .notif-drop-footer:hover { background:rgba(200,161,101,0.15);color:#5c4033; }
    </style>
</head>
<body>

<!-- ====================================
     TOP HEADER BAR
     ==================================== -->
<header class="admin-topbar">

    <!-- Left: Brand -->
    <div class="topbar-brand">
        <button class="mobile-menu-btn" id="sidebarToggle" aria-label="Toggle Menu">
            <i class="fas fa-bars"></i>
        </button>

        <div class="brand-logo" title="Click to view logo">
            <?php if (file_exists(__DIR__ . '/../assets/images/logo.png')): ?>
                <img src="<?php echo BASE_URL; ?>assets/images/logo.png" alt="San Juan Logo"
                     onclick="openLogoView(event)"
                     style="cursor:zoom-in;">
            <?php else: ?>
                <i class="fas fa-palette"></i>
            <?php endif; ?>
        </div>

        <div class="brand-text">
            <div class="brand-name">Lakbay Sining</div>
            <div class="brand-subtitle">Cultural Art Hub &nbsp;|&nbsp; Super Admin Portal</div>
        </div>
    </div>

    <!-- Center: Tagline -->
    <div class="topbar-tagline">
        <span>&middot;</span>
        Web-based Cultural Preservation Platform for Uplifting and Highlighting the Artworks in San Juan, Batangas
        <span>&middot;</span>
    </div>

    <!-- Right: Actions -->
    <div class="topbar-actions">
        <!-- Notification Bell -->
        <div style="position:relative;" id="notifWrap">
            <div class="topbar-notif <?php echo $_notifTotal > 0 ? 'has-notif' : ''; ?>"
                 id="notifBtn" title="Notifications" onclick="toggleNotifPanel()" style="cursor:pointer;">
                <i class="fas fa-bell <?php echo $_notifTotal > 0 ? 'bell-ring' : ''; ?>"></i>
                <?php if ($_notifTotal > 0): ?>
                <span class="badge-dot notif-pulse">
                    <?php echo $_notifTotal > 9 ? '9+' : $_notifTotal; ?>
                </span>
                <?php else: ?>
                <span class="badge-dot"></span>
                <?php endif; ?>
            </div>

            <!-- Dropdown Panel -->
            <div id="notifPanel" class="admin-notif-panel" style="display:none;background:#fff;border-radius:16px;box-shadow:0 8px 40px rgba(0,0,0,0.22),0 2px 8px rgba(0,0,0,0.1);border:1px solid rgba(200,161,101,0.2);position:fixed;top:78px;right:1rem;width:350px;z-index:9999;overflow:hidden;opacity:1;visibility:visible;transform:none;">

                <div class="notif-drop-header">
                    <span><i class="fas fa-bell"></i> Notifications</span>
                    <?php if ($_notifTotal > 0): ?>
                        <span class="notif-drop-count"><?php echo $_notifTotal; ?> pending</span>
                    <?php endif; ?>
                </div>

                <!-- Pending Actions -->
                <?php if ($_pendingArtworks > 0 || $_pendingArtists > 0 || $_pendingCoa > 0): ?>
                <div class="admin-notif-actions">
                    <div class="admin-notif-section-label">Action Required</div>
                    <?php if ($_resubmittedArtworks > 0): ?>
                    <a href="artworks.php?status=Pending" class="admin-notif-item" onclick="closeNotifPanel()">
                        <span class="notif-drop-icon" style="background:rgba(41,128,185,0.15);color:#2980B9;">
                            <i class="fas fa-rotate"></i>
                        </span>
                        <span class="notif-drop-body">
                            <span class="notif-drop-title"><?php echo $_resubmittedArtworks; ?> Artwork<?php echo $_resubmittedArtworks > 1 ? 's' : ''; ?> Resubmitted</span>
                            <span class="notif-drop-msg">Fixed by the artist after rejection — check the changes</span>
                        </span>
                        <i class="fas fa-chevron-right" style="color:#C8A165;font-size:0.65rem;flex-shrink:0;"></i>
                    </a>
                    <?php endif; ?>
                    <?php if ($_newPendingArtworks > 0): ?>
                    <a href="artworks.php?status=Pending" class="admin-notif-item" onclick="closeNotifPanel()">
                        <span class="notif-drop-icon" style="background:rgba(200,161,101,0.18);color:#C8A165;">
                            <i class="fas fa-image"></i>
                        </span>
                        <span class="notif-drop-body">
                            <span class="notif-drop-title"><?php echo $_newPendingArtworks; ?> New Artwork<?php echo $_newPendingArtworks > 1 ? 's' : ''; ?> Pending Review</span>
                            <span class="notif-drop-msg">Waiting for approval</span>
                        </span>
                        <i class="fas fa-chevron-right" style="color:#C8A165;font-size:0.65rem;flex-shrink:0;"></i>
                    </a>
                    <?php endif; ?>
                    <?php if ($_pendingArtists > 0): ?>
                    <a href="artists.php?status=Pending" class="admin-notif-item" onclick="closeNotifPanel()">
                        <span class="notif-drop-icon" style="background:rgba(92,64,51,0.15);color:#5C4033;">
                            <i class="fas fa-palette"></i>
                        </span>
                        <span class="notif-drop-body">
                            <span class="notif-drop-title"><?php echo $_pendingArtists; ?> Artist Application<?php echo $_pendingArtists > 1 ? 's' : ''; ?> Pending</span>
                            <span class="notif-drop-msg">Waiting for verification</span>
                        </span>
                        <i class="fas fa-chevron-right" style="color:#C8A165;font-size:0.65rem;flex-shrink:0;"></i>
                    </a>
                    <?php endif; ?>
                    <?php if ($_pendingCoa > 0): ?>
                    <a href="artwork-authenticity.php" class="admin-notif-item" onclick="closeNotifPanel()">
                        <span class="notif-drop-icon" style="background:rgba(200,161,101,0.22);color:#C8A165;">
                            <i class="fas fa-file-shield"></i>
                        </span>
                        <span class="notif-drop-body">
                            <span class="notif-drop-title"><?php echo $_pendingCoa; ?> COA <?php echo $_pendingCoa > 1 ? 'Submissions' : 'Submission'; ?> to Review</span>
                            <span class="notif-drop-msg">Artist-submitted COA awaiting verification</span>
                        </span>
                        <i class="fas fa-chevron-right" style="color:#C8A165;font-size:0.65rem;flex-shrink:0;"></i>
                    </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <!-- Recent Activity -->
                <div class="admin-notif-activity">
                    <div class="admin-notif-section-label">Recent Activity</div>
                    <div class="notif-drop-list" style="max-height:210px;">
                    <?php if (!empty($_recentActivity)): foreach ($_recentActivity as $_act): ?>
                        <div class="notif-drop-item">
                            <span class="notif-drop-icon" style="background:rgba(200,161,101,0.12);color:#C8A165;">
                                <i class="fas fa-gear"></i>
                            </span>
                            <div class="notif-drop-body">
                                <div class="notif-drop-title"><?php echo htmlspecialchars($_act['action'] ?? ''); ?></div>
                                <div class="notif-drop-time">
                                    <?php echo htmlspecialchars($_act['full_name'] ?? 'System'); ?> &middot;
                                    <?php
                                        $ts = strtotime($_act['timestamp'] ?? '');
                                        $diff = time() - $ts;
                                        if ($diff < 60) echo 'just now';
                                        elseif ($diff < 3600) echo floor($diff/60).'m ago';
                                        elseif ($diff < 86400) echo floor($diff/3600).'h ago';
                                        else echo date('M j', $ts);
                                    ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; else: ?>
                        <div class="notif-drop-empty"><i class="fas fa-clock"></i><p>No recent activity</p></div>
                    <?php endif; ?>
                    </div>
                </div>

                <a href="audit_logs.php" class="notif-drop-footer" onclick="closeNotifPanel()">
                    View All Activity Logs <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>

        <div class="admin-avatar" title="<?php echo $adminName; ?>">
            <?php if (file_exists(__DIR__ . '/../assets/images/admin-avatar.jpg')): ?>
                <img src="<?php echo BASE_URL; ?>assets/images/admin-avatar.jpg" alt="<?php echo $adminName; ?>">
            <?php else: ?>
                <?php echo $adminInitial; ?>
            <?php endif; ?>
        </div>

        <div class="admin-info">
            <div class="admin-name"><?php echo $adminName; ?></div>
            <div class="admin-role">Super Administrator</div>
        </div>

        <a href="<?php echo BASE_URL; ?>manage/logout.php" class="btn-logout" onclick="return confirmLogout(event)">
            <i class="fas fa-right-from-bracket"></i> Logout
        </a>
    </div>
</header>

<!-- ====================================
     SIDEBAR NAVIGATION
     ==================================== -->
<nav class="admin-sidebar" id="adminSidebar">

    <ul class="nav-menu">
        <?php foreach ($navGroups as $groupTitle => $groupItems): ?>
        <li class="nav-group-label"><?php echo $groupTitle; ?></li>
        <?php foreach ($groupItems as $item): ?>
        <li class="nav-item">
            <a href="<?php echo htmlspecialchars($item['file']); ?>"
               class="nav-link <?php echo $currentPage === $item['file'] ? 'active' : ''; ?>"
               title="<?php echo htmlspecialchars($item['label']); ?>">
                <span class="nav-icon"><?php echo $item['icon']; ?></span>
                <span><?php echo htmlspecialchars($item['label']); ?></span>
            </a>
        </li>
        <?php endforeach; ?>
        <?php endforeach; ?>
    </ul>

    <div class="nav-divider"></div>

    <a href="<?php echo BASE_URL; ?>" class="nav-logout nav-back-site" title="Go to public site">
        <span class="nav-icon"><i class="fas fa-arrow-left"></i></span>
        <span>Back to Lakbay Sining</span>
    </a>

    <a href="<?php echo BASE_URL; ?>manage/logout.php" class="nav-logout" onclick="return confirmLogout(event)">
        <span class="nav-icon"><i class="fas fa-right-from-bracket"></i></span>
        <span>Log Out</span>
    </a>

</nav>

<!-- Notification JS — always rendered, not gated on logo -->
<script>
window.toggleNotifPanel = function(){
    var p = document.getElementById('notifPanel');
    if (!p) return;
    var opening = p.style.display === 'none';
    p.style.display = opening ? 'block' : 'none';
    if (opening) {
        setTimeout(function(){
            document.addEventListener('click', function _close(e){
                var wrap = document.getElementById('notifWrap');
                if (wrap && !wrap.contains(e.target)) {
                    closeNotifPanel();
                } else {
                    document.addEventListener('click', _close, {once:true});
                }
            }, {once:true});
        }, 0);
    }
};
window.closeNotifPanel = function(){
    var p = document.getElementById('notifPanel');
    if (p) p.style.display = 'none';
};
window.openLogoView  = function(e){ if(e){e.preventDefault();e.stopPropagation();} var o=document.getElementById('logoViewOverlay'); if(o){o.style.display='flex';document.body.style.overflow='hidden';} };
window.closeLogoView = function(){ var o=document.getElementById('logoViewOverlay'); if(o){o.style.display='none';document.body.style.overflow='';} };
document.addEventListener('keydown',function(e){ if(e.key==='Escape'){ if(window.closeLogoView) closeLogoView(); closeNotifPanel(); } });
</script>

<!-- Logo Lightbox -->
<?php if (file_exists(__DIR__ . '/../assets/images/logo.png')): ?>
<div id="logoViewOverlay" onclick="closeLogoView()"
     style="display:none;position:fixed;top:0;right:0;bottom:0;left:0;z-index:99999;background:rgba(0,0,0,0.85);
            align-items:center;justify-content:center;cursor:zoom-out;flex-direction:column;gap:1rem;">
    <img src="<?php echo BASE_URL; ?>assets/images/logo.png?v=<?php echo filemtime(__DIR__.'/../assets/images/logo.png'); ?>"
         alt="Website Logo"
         onclick="event.stopPropagation()"
         style="max-width:80vw;max-height:75vh;object-fit:contain;border-radius:14px;
                box-shadow:0 12px 48px rgba(0,0,0,0.7);background:#fff;padding:20px;">
    <span onclick="event.stopPropagation()"
          style="color:rgba(255,255,255,0.55);font-size:0.8rem;letter-spacing:0.05em;">
        Click anywhere outside to close &nbsp;&bull;&nbsp; Press Esc
    </span>
</div>
<?php endif; ?>

<!-- ── Font-size widget ── -->
<div class="fs-widget" id="fsSizeWidget" role="group" aria-label="Adjust text size">
  <span class="fs-lbl" role="button" tabindex="0" aria-label="Text size"><i class="fas fa-text-height"></i><span class="fs-lbl-text"> Text</span></span>
  <button class="fs-btn fs-s" data-size="normal"  aria-label="Normal text size"      title="Normal">A</button>
  <button class="fs-btn fs-m" data-size="large"   aria-label="Large text size"       title="Large">A</button>
  <button class="fs-btn fs-l" data-size="xlarge"  aria-label="Extra large text size" title="Extra Large">A</button>
</div>
<script>
(function(){
  var SIZES=['normal','large','xlarge'], root=document.documentElement;
  var w=document.getElementById('fsSizeWidget');
  var btns=w?w.querySelectorAll('.fs-btn'):[];
  function apply(s){
    if(SIZES.indexOf(s)<0) s='normal';
    root.setAttribute('data-fs',s);
    localStorage.setItem('ls_fontSize',s);
    btns.forEach(function(b){
      var on=b.getAttribute('data-size')===s;
      b.classList.toggle('active',on);
      b.setAttribute('aria-pressed',on?'true':'false');
    });
  }
  apply(localStorage.getItem('ls_fontSize')||'normal');
  btns.forEach(function(b){ b.addEventListener('click',function(){ apply(b.getAttribute('data-size')); }); });
  // Mobile: the "Tt" icon opens/closes the size choices; tapping elsewhere closes them
  var lbl=w?w.querySelector('.fs-lbl'):null;
  if(lbl){
    lbl.addEventListener('click',function(e){ e.stopPropagation(); w.classList.toggle('open'); });
    document.addEventListener('click',function(e){ if(!w.contains(e.target)) w.classList.remove('open'); });
  }
})();
</script>

<!-- ====================================
     MAIN CONTENT AREA
     ==================================== -->
<main class="admin-main" id="adminMain">
<?php
