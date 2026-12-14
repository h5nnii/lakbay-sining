<?php
/**
 * Artist Portal Header — SAN JUAN Cultural Art Hub
 */

if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Auth.php';
require_once __DIR__ . '/../models/ArtistPortal.php';

$auth = new Auth();

// Must be logged in with a valid Artist session
if (!$auth->verifySession()) {
    $_SESSION = []; session_destroy();
    header('Location: ' . BASE_URL . 'artist-login.php?msg=session_expired'); exit;
}
if (!$auth->isArtist()) {
    $_SESSION = []; session_destroy();
    header('Location: ' . BASE_URL . 'artist-login.php?msg=access_denied'); exit;
}

$portal    = new ArtistPortal();
$artist    = $portal->ensureArtistRecord($_SESSION['user_id']);
$verified  = ($artist['verification_status'] ?? '') === 'Verified';

$currentPage = basename($_SERVER['PHP_SELF']);
$pendingPages = ['pending.php','settings.php','logout.php'];

// Redirect to pending if not yet verified
if (!$verified && !in_array($currentPage, $pendingPages)) {
    header('Location: ' . BASE_URL . 'artist/pending.php'); exit;
}

// Prevent browser from caching authenticated pages so Back button cannot
// expose protected content after logout.
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');
header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');

$artistId     = (int)($artist['artist_id'] ?? 0);
$artistName   = htmlspecialchars($_SESSION['full_name'] ?? 'Artist');
$artistInit   = strtoupper(substr($artistName, 0, 1));
$unreadCount  = $portal->getUnreadCount($_SESSION['user_id']);
$recentNotifs = $portal->getNotifications($_SESSION['user_id'], 5);

$navItems = [
    ['file'=>'dashboard.php',      'label'=>'Dashboard',       'icon'=>'fa-gauge-high'],
    ['file'=>'portfolio.php',      'label'=>'My Portfolio',    'icon'=>'fa-images'],
    ['file'=>'upload-artwork.php', 'label'=>'Upload Artwork',  'icon'=>'fa-cloud-arrow-up'],
    ['file'=>'events.php',         'label'=>'Events',          'icon'=>'fa-calendar-days'],
    ['file'=>'notifications.php',  'label'=>'Notifications',   'icon'=>'fa-bell', 'badge'=>$unreadCount],
    ['file'=>'profile.php',        'label'=>'My Profile',      'icon'=>'fa-user-circle'],
    ['file'=>'settings.php',       'label'=>'Settings',        'icon'=>'fa-gear'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#3D2B1F">
    <title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) . ' — ' : ''; ?>Artist Portal | Lakbay Sining Cultural Art Hub</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/artist.css?v=<?php echo @filemtime(__DIR__ . '/../assets/css/artist.css'); ?>">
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
    /* ── Notification panel — scoped so always wins regardless of artist.css version ── */
    #apNotifDropdown .notif-drop-header {
      display:flex;align-items:center;justify-content:space-between;
      padding:1rem 1.1rem 0.75rem;
      background:linear-gradient(135deg,#3D2B1F,#5C4033);
      color:#fff;font-size:0.88rem;font-weight:700;
    }
    #apNotifDropdown .notif-drop-header i { color:#C8A165;margin-right:0.45rem; }
    #apNotifDropdown .notif-drop-count {
      font-size:0.72rem;font-weight:700;
      background:#FF3B30;color:#fff;padding:2px 10px;border-radius:10px;
    }
    #apNotifDropdown .notif-drop-list { max-height:300px;overflow-y:auto; }
    #apNotifDropdown .notif-drop-item {
      display:flex;gap:0.75rem;padding:0.75rem 1rem;
      border-bottom:1px solid rgba(200,161,101,0.08);
      text-decoration:none;color:inherit;cursor:pointer;
      position:relative;
    }
    #apNotifDropdown .notif-drop-item:last-child { border-bottom:none; }
    #apNotifDropdown .notif-drop-item.unread { background:#fff8ee; }
    #apNotifDropdown .notif-drop-item.unread::before {
      content:'';position:absolute;left:0;top:0;bottom:0;width:3px;background:#FF3B30;
    }
    #apNotifDropdown .notif-drop-item:hover { background:#faf7f2; }
    #apNotifDropdown .notif-drop-icon {
      width:36px;height:36px;border-radius:50%;flex-shrink:0;
      display:flex;align-items:center;justify-content:center;font-size:0.85rem;
    }
    #apNotifDropdown .ap-notif-icon.t-rejected  { background:rgba(255,59,48,0.15);  color:#FF3B30; }
    #apNotifDropdown .ap-notif-icon.t-approved  { background:rgba(52,199,89,0.15);  color:#28a745; }
    #apNotifDropdown .ap-notif-icon.t-event     { background:rgba(0,122,255,0.15);  color:#007AFF; }
    #apNotifDropdown .ap-notif-icon.t-system    { background:rgba(200,161,101,0.18);color:#C8A165; }
    #apNotifDropdown .ap-notif-icon.t-announce  { background:rgba(255,149,0,0.15);  color:#FF9500; }
    #apNotifDropdown .notif-drop-body { flex:1;min-width:0; }
    #apNotifDropdown .notif-drop-title {
      display:block;font-size:0.82rem;font-weight:700;color:#2d1a10;
      margin-bottom:0.15rem;
    }
    #apNotifDropdown .notif-drop-msg  { display:block;font-size:0.75rem;color:#6b4f3a;line-height:1.35; }
    #apNotifDropdown .notif-drop-time { font-size:0.68rem;color:#9b7653;margin-top:0.25rem;display:block; }
    #apNotifDropdown .notif-drop-empty { padding:2rem 1rem;text-align:center;color:#9b7653; }
    #apNotifDropdown .notif-drop-footer {
      display:flex;align-items:center;justify-content:center;gap:0.4rem;
      padding:0.8rem;background:#faf7f2;
      border-top:1px solid rgba(200,161,101,0.15);
      font-size:0.8rem;font-weight:700;color:#8B6045;text-decoration:none;
    }
    #apNotifDropdown .notif-drop-footer:hover { background:rgba(200,161,101,0.15);color:#5c4033; }
    </style>
</head>
<body>

<!-- ==================== TOP BAR ==================== -->
<header class="ap-topbar">
    <div class="ap-topbar-brand">
        <button class="ap-mobile-btn" id="sidebarToggle"><i class="fas fa-bars"></i></button>
        <div class="ap-brand-logo" title="Click to view logo">
            <?php if (file_exists(__DIR__ . '/../assets/images/logo.png')): ?>
                <img src="<?php echo BASE_URL; ?>assets/images/logo.png" alt="Logo"
                     onclick="openLogoView(event)"
                     style="cursor:zoom-in;">
            <?php else: ?>
                <i class="fas fa-palette"></i>
            <?php endif; ?>
        </div>
        <div class="ap-brand-text">
            <div class="ap-brand-name">Lakbay Sining</div>
            <div class="ap-brand-sub">Artist Portal</div>
        </div>
    </div>

    <div class="ap-topbar-center">
        Web-Based Cultural Preservation Platform &middot; San Juan, Batangas
    </div>

    <div class="ap-topbar-right">
        <div class="ap-notif-wrap" id="apNotifWrap">
            <button class="ap-notif-btn <?php echo $unreadCount > 0 ? 'has-notif' : ''; ?>"
                    id="apNotifBtn" onclick="toggleApNotif()" title="Notifications" aria-label="Notifications">
                <i class="fas fa-bell <?php echo $unreadCount > 0 ? 'bell-ring' : ''; ?>"></i>
                <?php if ($unreadCount > 0): ?>
                    <span class="ap-notif-badge notif-pulse"><?php echo $unreadCount > 9 ? '9+' : $unreadCount; ?></span>
                <?php endif; ?>
            </button>

            <!-- Notification dropdown -->
            <div class="ap-notif-dropdown" id="apNotifDropdown" style="display:none;position:fixed;top:70px;right:1rem;width:340px;background:#fff;border-radius:16px;box-shadow:0 8px 40px rgba(0,0,0,0.22),0 2px 8px rgba(0,0,0,0.1);border:1px solid rgba(200,161,101,0.2);z-index:9999;overflow:hidden;opacity:1;visibility:visible;transform:none;">
                <div class="notif-drop-header">
                    <span><i class="fas fa-bell"></i> Notifications</span>
                    <?php if ($unreadCount > 0): ?>
                        <span class="notif-drop-count"><?php echo $unreadCount; ?> unread</span>
                    <?php endif; ?>
                </div>

                <?php if (empty($recentNotifs)): ?>
                    <div class="notif-drop-empty">
                        <i class="fas fa-bell-slash"></i>
                        <p>No notifications yet</p>
                    </div>
                <?php else: ?>
                    <div class="notif-drop-list">
                    <?php foreach ($recentNotifs as $n):
                        $typeMap = [
                            'approved'  => ['icon'=>'fa-circle-check',  'cls'=>'t-approved', 'href'=> BASE_URL . 'artist/portfolio.php'],
                            'rejected'  => ['icon'=>'fa-circle-xmark',  'cls'=>'t-rejected', 'href'=> BASE_URL . 'artist/portfolio.php'],
                            'event'     => ['icon'=>'fa-clipboard-check', 'cls'=>'t-event',    'href'=> BASE_URL . 'artist/events.php'],
                            'system'    => ['icon'=>'fa-gear',          'cls'=>'t-system',   'href'=> BASE_URL . 'artist/notifications.php'],
                            'announce'  => ['icon'=>'fa-bullhorn',      'cls'=>'t-announce', 'href'=> BASE_URL . 'artist/notifications.php'],
                        ];
                        $t    = $typeMap[$n['type'] ?? 'system'] ?? $typeMap['system'];
                        $ts   = strtotime($n['created_at'] ?? '');
                        $diff = time() - $ts;
                        $ago  = $diff < 60 ? 'just now'
                              : ($diff < 3600 ? floor($diff/60).'m ago'
                              : ($diff < 86400 ? floor($diff/3600).'h ago'
                              : date('M j', $ts)));
                    ?>
                        <a href="<?php echo htmlspecialchars($t['href']); ?>"
                           class="notif-drop-item <?php echo empty($n['is_read']) ? 'unread' : ''; ?>"
                           onclick="document.getElementById('apNotifDropdown').style.display='none'">
                            <div class="notif-drop-icon ap-notif-icon <?php echo $t['cls']; ?>">
                                <i class="fas <?php echo $t['icon']; ?>"></i>
                            </div>
                            <div class="notif-drop-body">
                                <div class="notif-drop-title"><?php echo htmlspecialchars($n['title'] ?? ''); ?></div>
                                <div class="notif-drop-msg"><?php echo htmlspecialchars(mb_strimwidth($n['message'] ?? '', 0, 72, '…')); ?></div>
                                <div class="notif-drop-time"><?php echo $ago; ?></div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <a href="<?php echo BASE_URL; ?>artist/notifications.php" class="notif-drop-footer">
                    View all notifications <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>

        <div class="ap-avatar">
            <?php
            $avImg = $artist['profile_image'] ?? '';
            if ($avImg && file_exists(__DIR__ . '/../' . ltrim($avImg, '/'))): ?>
                <img src="<?php echo BASE_URL . ltrim(htmlspecialchars($avImg), '/'); ?>" alt="<?php echo $artistName; ?>">
            <?php else: ?>
                <?php echo $artistInit; ?>
            <?php endif; ?>
        </div>

        <div class="ap-user-info">
            <div class="ap-user-name"><?php echo $artistName; ?></div>
            <div class="ap-user-role">
                <?php if ($verified): ?>
                    <i class="fas fa-circle-check" style="color:#4ade80;font-size:0.55rem;"></i> Verified Artist
                <?php else: ?>
                    <i class="fas fa-clock" style="color:#fbbf24;font-size:0.55rem;"></i> Pending Approval
                <?php endif; ?>
            </div>
        </div>

        <a href="<?php echo BASE_URL; ?>artist/logout.php" class="ap-btn-logout" onclick="return confirm('Sign out?')">
            <i class="fas fa-right-from-bracket"></i> Logout
        </a>
    </div>
</header>

<!-- ==================== SIDEBAR ==================== -->
<nav class="ap-sidebar" id="artistSidebar">

    <!-- Artist mini-profile -->
    <div style="padding:1.1rem 1.25rem;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:0.75rem;">
        <div style="width:38px;height:38px;border-radius:50%;border:2px solid var(--gold);overflow:hidden;background:var(--parchment);display:flex;align-items:center;justify-content:center;color:var(--gold-dark);font-weight:700;font-size:1rem;flex-shrink:0;">
            <?php if ($avImg && file_exists(__DIR__ . '/../' . ltrim($avImg, '/'))): ?>
                <img src="<?php echo BASE_URL . ltrim(htmlspecialchars($avImg), '/'); ?>" alt="" style="width:100%;height:100%;object-fit:cover;">
            <?php else: ?>
                <?php echo $artistInit; ?>
            <?php endif; ?>
        </div>
        <div style="min-width:0;">
            <div style="font-size:0.82rem;font-weight:700;color:var(--wood-dark);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?php echo $artistName; ?></div>
            <?php if ($verified): ?>
                <span class="badge badge-approved" style="font-size:0.6rem;"><i class="fas fa-check"></i> Verified</span>
            <?php else: ?>
                <span class="badge badge-pending" style="font-size:0.6rem;"><i class="fas fa-clock"></i> Pending</span>
            <?php endif; ?>
        </div>
    </div>

    <div class="ap-nav-section">
        <div class="ap-nav-label">Navigation</div>
        <ul class="ap-nav-list">
            <?php foreach ($navItems as $item):
                $isActive = $currentPage === $item['file'];
                $isLocked = !$verified && !in_array($item['file'], $pendingPages);
            ?>
            <li>
                <a href="<?php echo $isLocked ? '#' : htmlspecialchars($item['file']); ?>"
                   class="ap-nav-link <?php echo $isActive ? 'active' : ''; ?> <?php echo $isLocked ? 'locked' : ''; ?>"
                   <?php echo $isLocked ? 'onclick="return false;" title="Available after verification"' : ''; ?>
                   style="<?php echo $isLocked ? 'opacity:0.45;cursor:not-allowed;' : ''; ?>">
                    <span class="ap-nav-icon"><i class="fas <?php echo htmlspecialchars($item['icon']); ?>"></i></span>
                    <span><?php echo htmlspecialchars($item['label']); ?></span>
                    <?php if (!empty($item['badge']) && $item['badge'] > 0): ?>
                        <span class="ap-nav-badge"><?php echo $item['badge'] > 9 ? '9+' : $item['badge']; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <?php endforeach; ?>
        </ul>
    </div>

    <div class="ap-nav-divider"></div>

    <div class="ap-sidebar-bottom">
        <a href="<?php echo BASE_URL; ?>" style="color:var(--gold-dark);font-size:0.78rem;display:flex;align-items:center;gap:0.5rem;padding:0.5rem 0.75rem;border-radius:0.4rem;transition:background 0.15s;margin-bottom:0.35rem;text-decoration:none;" onmouseover="this.style.background='rgba(200,161,101,0.1)'" onmouseout="this.style.background=''" title="Go to public site">
            <i class="fas fa-arrow-left" style="font-size:0.7rem;"></i> Back to Lakbay Sining
        </a>
        <a href="<?php echo BASE_URL; ?>artist/logout.php" onclick="return confirm('Sign out?')">
            <i class="fas fa-right-from-bracket"></i> Sign Out
        </a>
    </div>
</nav>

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
document.addEventListener('keydown',function(e){ if(e.key==='Escape') closeLogoView(); });
</script>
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

<script>
function toggleApNotif(){
    var d=document.getElementById('apNotifDropdown');
    var opening = d.style.display === 'none';
    d.style.display = opening ? 'block' : 'none';
    if(opening){
        setTimeout(function(){
            document.addEventListener('click',function _c(e){
                var w=document.getElementById('apNotifWrap');
                if(w && !w.contains(e.target)){
                    document.getElementById('apNotifDropdown').style.display='none';
                } else {
                    document.addEventListener('click',_c,{once:true});
                }
            },{once:true});
        },0);
    }
}
</script>

<!-- ==================== MAIN AREA ==================== -->
<main class="ap-main" id="artistMain">
<div class="ap-content">
<?php
