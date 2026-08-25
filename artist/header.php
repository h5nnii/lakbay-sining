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

$artistId    = (int)($artist['artist_id'] ?? 0);
$artistName  = htmlspecialchars($_SESSION['full_name'] ?? 'Artist');
$artistInit  = strtoupper(substr($artistName, 0, 1));
$unreadCount = $portal->getUnreadCount($_SESSION['user_id']);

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
    <title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) . ' — ' : ''; ?>Artist Portal | Lakbay Sining Cultural Art Hub</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/artist.css">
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
        <a href="<?php echo BASE_URL; ?>artist/notifications.php" class="ap-notif-btn" title="Notifications">
            <i class="fas fa-bell"></i>
            <?php if ($unreadCount > 0): ?>
                <span class="ap-notif-badge"><?php echo $unreadCount > 9 ? '9+' : $unreadCount; ?></span>
            <?php endif; ?>
        </a>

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

<!-- ==================== MAIN AREA ==================== -->
<main class="ap-main" id="artistMain">
<div class="ap-content">
<?php
