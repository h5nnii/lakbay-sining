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
$_notifTotal = $_pendingArtworks + $_pendingArtists + $_pendingCoa;

$navItems = [
    ['file' => 'dashboard.php',     'label' => 'Dashboard',          'icon' => '<i class="fas fa-gauge-high"></i>'],
    ['file' => 'artworks.php',           'label' => 'Manage Artworks',    'icon' => '<i class="fas fa-image"></i>'],
    ['file' => 'artwork-authenticity.php','label' => 'Authenticity Records','icon' => '<i class="fas fa-file-shield"></i>'],
    ['file' => 'artists.php',       'label' => 'Artists Database',   'icon' => '<i class="fas fa-palette"></i>'],
    ['file' => 'events.php',        'label' => 'Event Calendar',     'icon' => '<i class="fas fa-calendar-days"></i>'],
    ['file' => 'announcements.php', 'label' => 'Content Management', 'icon' => '<i class="fas fa-newspaper"></i>'],
    ['file' => 'gallery-music.php',  'label' => 'Gallery Music',       'icon' => '<i class="fas fa-music"></i>'],
    ['file' => 'companions.php',    'label' => 'Gallery Companions',  'icon' => '<i class="fas fa-person-walking"></i>'],
    ['file' => 'settings.php',      'label' => 'System Settings',    'icon' => '<i class="fas fa-gear"></i>'],
    ['file' => 'users.php',              'label' => 'User Logs',          'icon' => '<i class="fas fa-users"></i>'],
    ['file' => 'website-analytics.php', 'label' => 'Website Analytics',  'icon' => '<i class="fas fa-chart-line"></i>'],
    ['file' => 'reports.php',           'label' => 'Reports',            'icon' => '<i class="fas fa-chart-bar"></i>'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) . ' — ' : ''; ?>Lakbay Sining Cultural Art Hub | Admin Portal</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    <meta name="robots" content="noindex, nofollow">
    <!-- Font-size: apply saved preference before first paint (prevents flash) -->
    <script>!function(){var s=localStorage.getItem('ls_fontSize');if(s&&s!=='normal')document.documentElement.setAttribute('data-fs',s);}();</script>
    <style>
    /* ── Font-size accessibility scaling ── */
    html[data-fs="normal"]  { font-size: 16px; }
    html[data-fs="large"]   { font-size: 19px; }
    html[data-fs="xlarge"]  { font-size: 22px; }
    @media (max-width: 768px) {
      html[data-fs="normal"]  { font-size: 17px; }
      html[data-fs="large"]   { font-size: 20px; }
      html[data-fs="xlarge"]  { font-size: 23px; }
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
    /* Mobile — 44px touch targets (WCAG 2.5.5 AA) */
    @media (max-width: 768px) {
      .fs-widget { bottom: 1.5rem; right: 0.75rem; padding: 0.3rem 0.5rem; }
      .fs-s { font-size: 0.85rem; width: 38px; height: 38px; }
      .fs-m { font-size: 1.1rem;  width: 42px; height: 42px; }
      .fs-l { font-size: 1.4rem;  width: 46px; height: 46px; }
    }
    /* Very small phones — hide "Text" word, keep icon to save space */
    @media (max-width: 380px) {
      .fs-lbl .fs-lbl-text { display: none; }
      .fs-lbl { padding-right: 0.35rem; margin-right: 0.25rem; }
    }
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
            <div class="topbar-notif" id="notifBtn" title="Notifications" onclick="toggleNotifPanel()" style="cursor:pointer;">
                <i class="fas fa-bell"></i>
                <?php if ($_notifTotal > 0): ?>
                <span class="badge-dot" style="background:#e74c3c;width:16px;height:16px;font-size:9px;font-weight:700;color:#fff;display:flex;align-items:center;justify-content:center;border-radius:50%;position:absolute;top:4px;right:4px;">
                    <?php echo $_notifTotal > 9 ? '9+' : $_notifTotal; ?>
                </span>
                <?php else: ?>
                <span class="badge-dot"></span>
                <?php endif; ?>
            </div>

            <!-- Dropdown Panel -->
            <div id="notifPanel" style="display:none;position:absolute;top:calc(100% + 10px);right:-10px;width:320px;background:#fff;border-radius:10px;box-shadow:0 8px 32px rgba(0,0,0,0.18);border:1px solid rgba(200,161,101,0.2);z-index:2000;overflow:hidden;">
                <!-- Header -->
                <div style="background:#5C4033;padding:10px 14px;display:flex;align-items:center;justify-content:space-between;">
                    <span style="color:#F5F1E8;font-weight:700;font-size:0.82rem;letter-spacing:.04em;">
                        <i class="fas fa-bell" style="margin-right:6px;color:#C8A165;"></i>Notifications
                    </span>
                    <?php if ($_notifTotal > 0): ?>
                    <span style="background:#e74c3c;color:#fff;font-size:0.7rem;font-weight:700;padding:2px 7px;border-radius:10px;">
                        <?php echo $_notifTotal; ?> pending
                    </span>
                    <?php endif; ?>
                </div>

                <!-- Pending Actions -->
                <?php if ($_pendingArtworks > 0 || $_pendingArtists > 0 || $_pendingCoa > 0): ?>
                <div style="padding:10px 14px;border-bottom:1px solid rgba(200,161,101,0.15);background:#faf7f2;">
                    <div style="font-size:0.68rem;text-transform:uppercase;letter-spacing:.06em;color:#8B6045;font-weight:700;margin-bottom:6px;">Action Required</div>
                    <?php if ($_pendingArtworks > 0): ?>
                    <a href="artworks.php?status=Pending" style="display:flex;align-items:center;gap:10px;padding:7px 0;text-decoration:none;border-bottom:1px solid rgba(200,161,101,0.1);" onclick="closeNotifPanel()">
                        <span style="width:30px;height:30px;border-radius:50%;background:rgba(200,161,101,0.18);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                            <i class="fas fa-image" style="color:#C8A165;font-size:0.75rem;"></i>
                        </span>
                        <span style="flex:1;">
                            <span style="display:block;font-size:0.78rem;font-weight:700;color:#5C4033;"><?php echo $_pendingArtworks; ?> Artwork<?php echo $_pendingArtworks > 1 ? 's' : ''; ?> Pending Review</span>
                            <span style="font-size:0.68rem;color:#8B6045;">Waiting for approval</span>
                        </span>
                        <i class="fas fa-chevron-right" style="color:#C8A165;font-size:0.65rem;"></i>
                    </a>
                    <?php endif; ?>
                    <?php if ($_pendingArtists > 0): ?>
                    <a href="artists.php?status=Pending" style="display:flex;align-items:center;gap:10px;padding:7px 0;text-decoration:none;<?php echo $_pendingCoa > 0 ? 'border-bottom:1px solid rgba(200,161,101,0.1);' : ''; ?>" onclick="closeNotifPanel()">
                        <span style="width:30px;height:30px;border-radius:50%;background:rgba(92,64,51,0.12);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                            <i class="fas fa-palette" style="color:#5C4033;font-size:0.75rem;"></i>
                        </span>
                        <span style="flex:1;">
                            <span style="display:block;font-size:0.78rem;font-weight:700;color:#5C4033;"><?php echo $_pendingArtists; ?> Artist Application<?php echo $_pendingArtists > 1 ? 's' : ''; ?> Pending</span>
                            <span style="font-size:0.68rem;color:#8B6045;">Waiting for verification</span>
                        </span>
                        <i class="fas fa-chevron-right" style="color:#C8A165;font-size:0.65rem;"></i>
                    </a>
                    <?php endif; ?>
                    <?php if ($_pendingCoa > 0): ?>
                    <a href="artwork-authenticity.php" style="display:flex;align-items:center;gap:10px;padding:7px 0;text-decoration:none;" onclick="closeNotifPanel()">
                        <span style="width:30px;height:30px;border-radius:50%;background:rgba(200,161,101,0.22);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                            <i class="fas fa-file-shield" style="color:#C8A165;font-size:0.75rem;"></i>
                        </span>
                        <span style="flex:1;">
                            <span style="display:block;font-size:0.78rem;font-weight:700;color:#5C4033;"><?php echo $_pendingCoa; ?> COA <?php echo $_pendingCoa > 1 ? 'Submissions' : 'Submission'; ?> to Review</span>
                            <span style="font-size:0.68rem;color:#8B6045;">Artist-submitted COA awaiting verification</span>
                        </span>
                        <i class="fas fa-chevron-right" style="color:#C8A165;font-size:0.65rem;"></i>
                    </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <!-- Recent Activity -->
                <div style="max-height:220px;overflow-y:auto;">
                    <div style="padding:8px 14px 4px;font-size:0.68rem;text-transform:uppercase;letter-spacing:.06em;color:#8B6045;font-weight:700;">Recent Activity</div>
                    <?php if (!empty($_recentActivity)): foreach ($_recentActivity as $_act): ?>
                    <div style="display:flex;align-items:flex-start;gap:9px;padding:7px 14px;border-bottom:1px solid rgba(200,161,101,0.08);">
                        <span style="width:26px;height:26px;border-radius:50%;background:rgba(200,161,101,0.12);display:flex;align-items:center;justify-content:center;flex-shrink:0;margin-top:1px;">
                            <i class="fas fa-gear" style="color:#C8A165;font-size:0.62rem;"></i>
                        </span>
                        <div style="flex:1;min-width:0;">
                            <div style="font-size:0.75rem;color:#5C4033;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                <?php echo htmlspecialchars($_act['action'] ?? ''); ?>
                            </div>
                            <div style="font-size:0.66rem;color:#8B6045;margin-top:1px;">
                                <?php echo htmlspecialchars($_act['full_name'] ?? 'System'); ?>
                                &nbsp;&middot;&nbsp;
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
                    <div style="padding:16px 14px;text-align:center;color:#8B6045;font-size:0.78rem;font-style:italic;">No recent activity</div>
                    <?php endif; ?>
                </div>

                <!-- Footer -->
                <div style="padding:8px 14px;border-top:1px solid rgba(200,161,101,0.15);background:#faf7f2;text-align:center;">
                    <a href="users.php" style="font-size:0.72rem;color:#C8A165;font-weight:700;text-decoration:none;" onclick="closeNotifPanel()">
                        View All Activity Logs <i class="fas fa-arrow-right" style="font-size:0.6rem;"></i>
                    </a>
                </div>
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

    <div class="sidebar-section-title">Navigation</div>

    <ul class="nav-menu">
        <?php foreach ($navItems as $item): ?>
        <li class="nav-item">
            <a href="<?php echo htmlspecialchars($item['file']); ?>"
               class="nav-link <?php echo $currentPage === $item['file'] ? 'active' : ''; ?>"
               title="<?php echo htmlspecialchars($item['label']); ?>">
                <span class="nav-icon"><?php echo $item['icon']; ?></span>
                <span><?php echo htmlspecialchars($item['label']); ?></span>
            </a>
        </li>
        <?php endforeach; ?>
    </ul>

    <div class="nav-divider"></div>

    <a href="<?php echo BASE_URL; ?>" class="nav-logout" style="opacity:0.7;" title="Go to public site">
        <span class="nav-icon"><i class="fas fa-arrow-left"></i></span>
        <span>Back to Lakbay Sining</span>
    </a>

    <a href="<?php echo BASE_URL; ?>manage/logout.php" class="nav-logout" onclick="return confirmLogout(event)">
        <span class="nav-icon"><i class="fas fa-right-from-bracket"></i></span>
        <span>Log Out</span>
    </a>

</nav>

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
<script>
window.openLogoView = function(e){ if(e){e.preventDefault();e.stopPropagation();} var o=document.getElementById('logoViewOverlay'); if(o){o.style.display='flex';document.body.style.overflow='hidden';} };
window.closeLogoView = function(){ var o=document.getElementById('logoViewOverlay'); if(o){o.style.display='none';document.body.style.overflow='';} };

window.toggleNotifPanel = function(){
    var p = document.getElementById('notifPanel');
    if (!p) return;
    var visible = p.style.display !== 'none';
    p.style.display = visible ? 'none' : 'block';
};
window.closeNotifPanel = function(){
    var p = document.getElementById('notifPanel');
    if (p) p.style.display = 'none';
};
document.addEventListener('click', function(e){
    var wrap = document.getElementById('notifWrap');
    if (wrap && !wrap.contains(e.target)) closeNotifPanel();
});
document.addEventListener('keydown',function(e){ if(e.key==='Escape'){ closeLogoView(); closeNotifPanel(); } });
</script>
<?php endif; ?>

<!-- ── Font-size widget ── -->
<div class="fs-widget" id="fsSizeWidget" role="group" aria-label="Adjust text size">
  <span class="fs-lbl"><i class="fas fa-text-height"></i><span class="fs-lbl-text"> Text</span></span>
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
})();
</script>

<!-- ====================================
     MAIN CONTENT AREA
     ==================================== -->
<main class="admin-main" id="adminMain">
<?php
