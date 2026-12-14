<?php
/**
 * Visitor Portal — Shared Header/Nav
 * Include at the top of every public page.
 * Expects $pageTitle to be set before include.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!defined('BASE_URL')) {
    require_once __DIR__ . '/../config/constants.php';
}
if (!class_exists('VisitorPortal')) {
    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/../models/VisitorPortal.php';
}
$vp            = new VisitorPortal();
$announcements = $vp->getAnnouncements(6);
$currentPage   = basename($_SERVER['PHP_SELF']);

// Current auth state (for nav display)
$_navRole = $_SESSION['role']      ?? null;
$_navName = $_SESSION['full_name'] ?? null;

// Anonymous visitor analytics — no PII collected
if (!isset($_noTrack)) {
    try {
        require_once __DIR__ . '/../includes/visitor-tracker.php';
        VisitorTracker::track($pageTitle ?? '', 'page_view');
    } catch (Exception $e) {}
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#3D2B1F">
<!-- Prevent font-size flash: apply saved preference before first paint -->
<script>!function(){var s=localStorage.getItem('ls_fontSize');document.documentElement.setAttribute('data-fs',s&&['normal','large','xlarge'].indexOf(s)!==-1?s:'normal')}();</script>
<title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle).' — ' : ''; ?>Lakbay Sining Cultural Art Hub</title>
<meta name="description" content="<?php echo isset($ogDescription) ? htmlspecialchars($ogDescription) : 'Discover the artworks and cultural heritage of San Juan, Batangas. A free public platform showcasing local artists.'; ?>">
<?php if (isset($ogImage)): ?>
<meta property="og:type"        content="website" />
<meta property="og:site_name"   content="Lakbay Sining Cultural Art Hub" />
<meta property="og:url"         content="<?php echo htmlspecialchars($ogUrl ?? ''); ?>" />
<meta property="og:title"       content="<?php echo htmlspecialchars($ogTitle ?? ''); ?>" />
<meta property="og:description" content="<?php echo htmlspecialchars($ogDescription ?? ''); ?>" />
<meta property="og:image"       content="<?php echo htmlspecialchars($ogImage); ?>" />
<meta property="og:image:width"  content="1200" />
<meta property="og:image:height" content="630" />
<meta name="twitter:card"        content="summary_large_image" />
<meta name="twitter:title"       content="<?php echo htmlspecialchars($ogTitle ?? ''); ?>" />
<meta name="twitter:description" content="<?php echo htmlspecialchars($ogDescription ?? ''); ?>" />
<meta name="twitter:image"       content="<?php echo htmlspecialchars($ogImage); ?>" />
<?php endif; ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;600;700&family=Dancing+Script:wght@600;700&family=Lato:wght@300;400;700&family=Playfair+Display:ital,wght@0,400;0,600;1,400&display=swap">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous">
<link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/visitor.css?v=<?php echo @filemtime(__DIR__ . '/../assets/css/visitor.css'); ?>">
<style>
  .vp-nav { background: rgba(61,43,31,0.92) !important; }
  .vp-nav.scrolled { background: rgba(61,43,31,0.97) !important; }
  .vp-nav-links a { color: #fff !important; text-shadow: 0 1px 3px rgba(0,0,0,0.5); }
  .vp-nav-links a:hover { color: var(--gold-light, #E8C98A) !important; background: rgba(200,161,101,0.2) !important; }
  .vp-nav-links a.active { color: var(--gold-light, #E8C98A) !important; background: rgba(200,161,101,0.25) !important; box-shadow: inset 0 -2px 0 #C8A165; font-weight: 700; }

  /* ========================================================
     ANDROID / CROSS-BROWSER COMPATIBILITY PATCH
     Fixes: inset:0 (unsupported on Samsung Internet <15 &
     Chrome <87), missing -webkit-backdrop-filter, overflow,
     100svh hero height, touch targets, tablet portrait.
     These rules override the external visitor.css safely.
     ======================================================== */

  /* 1 — Prevent horizontal scroll on ALL devices */
  html { overflow-x: hidden !important; max-width: 100%; }
  body { overflow-x: hidden !important; }

  /* 2 — Hero height: exclude mobile browser chrome */
  .vp-hero {
    height: 100vh;    /* fallback */
    height: 100svh;   /* modern mobile: excludes address bar */
    min-height: 520px;
    max-height: 900px;
  }

  /* 3 — Fix inset:0 → explicit TRBL (Samsung Internet / old Android) */
  .vp-hero-slides,
  .vp-hero-slide,
  .vp-hero-slide-img,
  .vp-hero-slide-overlay {
    position: absolute;
    top: 0; right: 0; bottom: 0; left: 0;
  }
  .vp-artwork-overlay {
    position: absolute;
    top: 0; right: 0; bottom: 0; left: 0;
  }
  .vp-artist-card-link {
    position: absolute;
    top: 0; right: 0; bottom: 0; left: 0;
  }
  .auth-brand--artist::after,
  .auth-brand--admin::after {
    content: '';
    position: absolute;
    top: 0; right: 0; bottom: 0; left: 0;
  }
  .vp-page-hero { position: relative; }
  .vp-page-hero::before {
    content: '';
    position: absolute;
    top: 0; right: 0; bottom: 0; left: 0;
  }
  .auth-overlay {
    position: fixed;
    top: 0; right: 0; bottom: 0; left: 0;
  }

  /* 4 — webkit-backdrop-filter for Android Chrome */
  .vp-nav,
  .vp-nav.scrolled {
    -webkit-backdrop-filter: blur(12px);
    backdrop-filter: blur(12px);
  }
  .auth-overlay .auth-modal {
    -webkit-backdrop-filter: none;
  }
  .fs-widget {
    -webkit-backdrop-filter: blur(10px);
    backdrop-filter: blur(10px);
  }

  /* 5 — Touch: always-visible overlays on touch screens */
  @media (pointer: coarse) {
    .vp-artwork-overlay { opacity: 1 !important; }
    .vp-artist-card:hover .vp-artist-card-overlay,
    .vp-artist-card .vp-artist-card-overlay { opacity: 1 !important; }
    /* 44px minimum tap targets */
    .vp-nav-links a,
    .vp-hamburger,
    .vp-mobile-menu a,
    .vp-login-btn,
    .vp-login-option { min-height: 44px; display: flex; align-items: center; }
    .vp-hamburger { min-width: 44px; justify-content: center; }
    /* Remove Android blue tap flash */
    a, button, [role="button"] { -webkit-tap-highlight-color: transparent; }
  }

  /* 6 — Tablet portrait (600–912px) */
  @media (min-width: 601px) and (max-width: 912px) {
    .vp-grid-3 { grid-template-columns: 1fr 1fr !important; }
    .vp-masonry { columns: 2 !important; }
    .vp-footer-grid { grid-template-columns: 1fr 1fr !important; gap: 2rem; }
    .vp-hero-content { padding: 0 1.5rem; }
    .vp-section { padding: 3.5rem 0; }
    .vp-detail-layout,
    .vp-featured-layout { grid-template-columns: 1fr !important; }
    .vp-stats-grid { grid-template-columns: repeat(2, 1fr) !important; }
    .evt-teaser-grid { grid-template-columns: 1fr 1fr !important; }
  }

  /* 7 — Landscape phone: compact hero */
  @media (max-width: 768px) and (orientation: landscape) {
    .vp-hero { min-height: 360px !important; max-height: 600px !important; }
    .vp-hero-title { font-size: 1.5rem !important; }
    .vp-page-hero { padding: 1.5rem 0 1rem !important; }
  }

  /* 8 — Very small phones (≤360px) */
  @media (max-width: 360px) {
    .vp-hero-title { font-size: 1.6rem !important; }
    .vp-section { padding: 2.5rem 0; }
    .vp-container { padding: 0 0.85rem; }
  }

  /* 9 — Fix nav layout: logo + hamburger both fit on Android */
  @media (max-width: 768px) {
    /* Tighter nav padding so all items have room */
    .vp-nav-inner {
      overflow: visible !important;
      gap: 0.4rem !important;
      padding-left: 0.75rem !important;
      padding-right: 0.75rem !important;
    }
    /* Logo: has a guaranteed minimum width — never squishes below readable */
    .vp-logo {
      flex: 0 1 auto !important;
      min-width: 120px !important;
      overflow: visible !important;
    }
    .vp-logo-img {
      flex-shrink: 0 !important;
      width: 36px !important;
      height: 36px !important;
      min-width: 36px !important;
    }
    /* Hide "Cultural Art Hub" subtitle — keeps "Lakbay Sining" visible */
    .vp-logo-text span { display: none !important; }
    .vp-logo-text strong {
      font-size: 0.88rem !important;
      white-space: nowrap !important;
      display: block !important;
      overflow: visible !important;
    }
    /* Login button: fixed size, never shrinks */
    .vp-nav-auth { flex-shrink: 0 !important; }
    /* Hamburger: always visible, fixed size */
    .vp-hamburger {
      display: flex !important;
      visibility: visible !important;
      flex-shrink: 0 !important;
      align-items: center !important;
      justify-content: center !important;
      width: 40px !important;
      height: 40px !important;
      min-width: 40px !important;
      color: #fff !important;
      background: transparent !important;
      border: none !important;
      font-size: 1.35rem !important;
      cursor: pointer !important;
      -webkit-tap-highlight-color: transparent;
    }
  }

  /* 10 — Fix login dropdown icon styling (matches iOS appearance) */
  .vp-login-option {
    display: flex !important;
    align-items: center !important;
    gap: 0.75rem !important;
    padding: 0.85rem 1rem !important;
    text-decoration: none !important;
    color: inherit !important;
  }
  .vp-login-opt-icon {
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    width: 46px !important;
    height: 46px !important;
    min-width: 46px !important;
    min-height: 46px !important;
    border-radius: 12px !important;
    font-size: 1.2rem !important;
    flex-shrink: 0 !important;
  }
  .vp-login-opt-icon.artist {
    background: linear-gradient(135deg, #C8A165, #A07842) !important;
    color: #fff !important;
  }
  .vp-login-opt-icon.admin {
    background: linear-gradient(135deg, #2C1810, #3D2B1F) !important;
    color: rgba(255,255,255,0.85) !important;
  }

  /* 12 — Phones: logo, portal/login button and hamburger never overlap */
  @media (max-width: 768px) {
    .vp-logo { flex: 1 1 auto !important; min-width: 0 !important; overflow: hidden !important; }
    .vp-logo-text { min-width: 0; overflow: hidden; }
    .vp-logo-text strong { overflow: hidden !important; text-overflow: ellipsis; }
    .vp-portal-badge { padding: 0.4rem 0.75rem; font-size: 0.75rem; white-space: nowrap; }
    .vp-login-btn { white-space: nowrap; }
  }
  @media (max-width: 480px) {
    /* Portal badge becomes a round icon (full link is also in the ☰ menu) */
    .vp-portal-badge { width: 40px; height: 40px; padding: 0; justify-content: center; border-radius: 50%; }
    .vp-portal-badge span { display: none; }
    .vp-login-btn { padding: 0.42rem 0.75rem; }
    .vp-login-caret { display: none; }
  }

  /* 13 — Normal text size on phones (the A A A buttons still enlarge it) */
  @media (max-width: 768px) {
    html[data-fs="normal"] { font-size: 15px; }
    html[data-fs="large"]  { font-size: 17px; }
    html[data-fs="xlarge"] { font-size: 19px; }
  }

  /* 14 — Text-size widget: small round button on phones, tap to open */
  @media (max-width: 768px), (orientation: landscape) and (max-height: 520px) {
    .fs-widget { right: 0.75rem; padding: 0.25rem; opacity: 0.92; }
    .fs-lbl { cursor: pointer; width: 40px; height: 40px; justify-content: center;
              padding: 0; margin: 0; border-right: none; font-size: 0.95rem; color: #E8C98A; }
    .fs-lbl .fs-lbl-text { display: none; }
    .fs-widget .fs-btn { display: none; }
    .fs-widget.open { opacity: 1; }
    .fs-widget.open .fs-lbl { border-right: 1px solid rgba(200,161,101,0.2); margin-right: 0.25rem; }
    .fs-widget.open .fs-btn { display: flex; }
    .fs-s { width: 38px; height: 38px; }
    .fs-m { width: 40px; height: 40px; }
    .fs-l { font-size: 1.35rem; width: 42px; height: 42px; }
  }

  /* 15 — Artist of the Month card stacks on phones */
  @media (max-width: 600px) {
    .aotm-card { flex-direction: column; text-align: center; gap: 1.25rem !important; padding: 1.5rem 1.25rem !important; }
    .aotm-avatar > div { width: 120px !important; height: 120px !important; }
    .aotm-info { width: 100%; }
    .aotm-info h3 { font-size: 1.4rem !important; }
    .aotm-meta { justify-content: center; }
    .aotm-meta .btn { margin-left: 0 !important; width: 100%; justify-content: center; }
  }

  /* 16 — Filter bars (Discover, etc.): tidy 2-column grid on phones */
  @media (max-width: 600px) {
    .vp-filter-bar { display: grid !important; grid-template-columns: 1fr 1fr; gap: 0.6rem !important; padding: 1rem !important; }
    .vp-filter-label { grid-column: 1 / -1; }
    .vp-filter-select { width: 100%; min-width: 0; padding: 0.6rem 0.7rem; text-overflow: ellipsis; }
    .vp-filter-search { grid-column: 1 / -1; min-width: 0; }
    .vp-filter-search input { font-size: 16px; } /* 16px stops phones from zooming in on tap */
    .vp-filter-bar > .btn { grid-column: 1 / -1; justify-content: center; }
    /* an odd select out (e.g. Sort when there are 3) spans the full row */
    .vp-filter-bar .vp-filter-select:nth-of-type(3) { grid-column: 1 / -1; }
  }

  /* 11 — Hero slide overlay: width/height as Android fallback */
  .vp-hero-slides,
  .vp-hero-slide,
  .vp-hero-slide-img,
  .vp-hero-slide-overlay {
    width: 100% !important;
    height: 100% !important;
  }
</style>
</head>
<body>

<!-- ══ Font Size Accessibility Widget ══════════════════════ -->
<div class="fs-widget" id="fsSizeWidget" role="group" aria-label="Adjust text size">
  <span class="fs-lbl" role="button" tabindex="0" aria-label="Text size"><i class="fas fa-text-height"></i><span class="fs-lbl-text"> View Size</span></span>
  <button class="fs-btn fs-s" data-size="normal"  aria-label="Normal text size"      title="Normal">A</button>
  <button class="fs-btn fs-m" data-size="large"   aria-label="Large text size"       title="Large">A</button>
  <button class="fs-btn fs-l" data-size="xlarge"  aria-label="Extra large text size" title="Extra Large">A</button>
</div>

<?php if (!empty($announcements)): ?>
<div class="vp-announce-bar" aria-label="Announcements">
  <div class="vp-announce-track">
    <?php foreach (array_merge($announcements, $announcements) as $ann): ?>
      <span class="vp-announce-item">
        <i class="fas fa-bullhorn"></i>
        <?php echo htmlspecialchars($ann['title']); ?>
      </span>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<nav class="vp-nav" id="vpNav" role="navigation" aria-label="Main navigation">
  <div class="vp-nav-inner">
    <a href="<?php echo BASE_URL; ?>" class="vp-logo" aria-label="Lakbay Sining Cultural Art Hub Home">
      <div class="vp-logo-img">
        <?php if (file_exists(__DIR__.'/../assets/images/logo.png')): ?>
          <img src="<?php echo BASE_URL; ?>assets/images/logo.png" alt="Logo"
               onclick="openLogoView(event)"
               style="width:100%;height:100%;object-fit:cover;border-radius:50%;cursor:zoom-in;">
        <?php else: ?>
          <i class="fas fa-palette"></i>
        <?php endif; ?>
      </div>
      <div class="vp-logo-text">
        <strong>Lakbay Sining</strong>
        <span>Cultural Art Hub</span>
      </div>
    </a>

    <ul class="vp-nav-links" role="list">
      <li><a href="<?php echo BASE_URL; ?>"                              class="<?php echo $currentPage==='index.php'?'active':''; ?>">Home</a></li>
      <li><a href="<?php echo BASE_URL; ?>public/discover.php"           class="<?php echo $currentPage==='discover.php'?'active':''; ?>">Discover</a></li>
      <li><a href="<?php echo BASE_URL; ?>public/gallery.php"            class="<?php echo $currentPage==='gallery.php'?'active':''; ?>">Gallery</a></li>
      <li><a href="<?php echo BASE_URL; ?>public/artists.php"            class="<?php echo $currentPage==='artists.php'?'active':''; ?>">Artists</a></li>
      <li><a href="<?php echo BASE_URL; ?>public/events.php"             class="<?php echo $currentPage==='events.php'?'active':''; ?>">Events</a></li>
      <li><a href="<?php echo BASE_URL; ?>public/announcements.php"      class="<?php echo $currentPage==='announcements.php'?'active':''; ?>">News</a></li>
    </ul>

    <div class="vp-nav-search" role="search">
      <form action="<?php echo BASE_URL; ?>public/search.php" method="GET">
        <input type="text" name="q" placeholder="Search artworks, artists…"
               aria-label="Search artworks and artists"
               value="<?php echo htmlspecialchars($_GET['q'] ?? ''); ?>"
               id="navSearchInput" autocomplete="off">
        <button type="submit" class="vp-nav-search-btn" aria-label="Search">
          <i class="fas fa-magnifying-glass"></i>
        </button>
      </form>
    </div>

    <!-- Auth Button -->
    <div class="vp-nav-auth">
      <?php if ($_navRole === 'Artist'): ?>
        <a href="<?php echo BASE_URL; ?>artist/dashboard.php" class="vp-portal-badge vp-portal-badge--artist">
          <i class="fas fa-palette"></i>
          <span><?php echo htmlspecialchars(explode(' ', $_navName)[0]); ?>'s Portal</span>
        </a>
      <?php elseif ($_navRole === 'Super Administrator'): ?>
        <a href="<?php echo BASE_URL; ?>manage/dashboard.php?return=last" class="vp-portal-badge vp-portal-badge--admin">
          <i class="fas fa-shield-halved"></i>
          <span>Admin Panel</span>
        </a>
      <?php else: ?>
        <div class="vp-login-wrap">
          <button class="vp-login-btn" id="vpLoginBtn" aria-haspopup="true" aria-expanded="false">
            <i class="fas fa-right-to-bracket"></i>
            <span>Login</span>
            <i class="fas fa-chevron-down vp-login-caret"></i>
          </button>
          <div class="vp-login-dropdown" id="vpLoginDropdown" role="menu">
            <a class="vp-login-option" href="<?php echo BASE_URL; ?>artist-login.php" role="menuitem" style="text-decoration:none;">
              <span class="vp-login-opt-icon artist"><i class="fas fa-palette"></i></span>
              <span class="vp-login-opt-text">
                <strong>Artist Login</strong>
                <small>Access your creative portfolio</small>
              </span>
            </a>
            <a class="vp-login-option" href="<?php echo BASE_URL; ?>login.php" role="menuitem" style="text-decoration:none;">
              <span class="vp-login-opt-icon admin"><i class="fas fa-shield-halved"></i></span>
              <span class="vp-login-opt-text">
                <strong>Administrator Login</strong>
                <small>Administrative portal access</small>
              </span>
            </a>
            <div class="vp-login-dropdown-foot">
              <a href="<?php echo BASE_URL; ?>register.php"><i class="fas fa-user-plus"></i> Join as Artist</a>
            </div>
          </div>
        </div>
      <?php endif; ?>
    </div>

    <button class="vp-hamburger" id="vpHamburger" aria-label="Open menu" aria-expanded="false">
      <i class="fas fa-bars"></i>
    </button>
  </div>
</nav>

<!-- Mobile Menu -->
<div class="vp-mobile-menu" id="vpMobileMenu" role="dialog" aria-label="Mobile navigation">
  <button class="vp-mobile-close" id="vpMobileClose" aria-label="Close menu"><i class="fas fa-xmark"></i></button>
  <a href="<?php echo BASE_URL; ?>"                              class="<?php echo $currentPage==='index.php'?'active':''; ?>">Home</a>
  <a href="<?php echo BASE_URL; ?>public/discover.php"           class="<?php echo $currentPage==='discover.php'?'active':''; ?>">Discover</a>
  <a href="<?php echo BASE_URL; ?>public/gallery.php"            class="<?php echo $currentPage==='gallery.php'?'active':''; ?>">Gallery</a>
  <a href="<?php echo BASE_URL; ?>public/artists.php"            class="<?php echo $currentPage==='artists.php'?'active':''; ?>">Artists</a>
  <a href="<?php echo BASE_URL; ?>public/events.php"             class="<?php echo $currentPage==='events.php'?'active':''; ?>">Events</a>
  <a href="<?php echo BASE_URL; ?>public/announcements.php"      class="<?php echo $currentPage==='announcements.php'?'active':''; ?>">News</a>
  <a href="<?php echo BASE_URL; ?>public/search.php"             class="<?php echo $currentPage==='search.php'?'active':''; ?>">Search</a>
  <div style="margin-top:auto;padding-top:1rem;border-top:1px solid rgba(200,161,101,0.2);display:flex;flex-direction:column;gap:0.5rem;">
    <?php if ($_navRole === 'Artist'): ?>
      <a href="<?php echo BASE_URL; ?>artist/dashboard.php" style="color:var(--gold-light);font-size:0.85rem;font-weight:700;">
        <i class="fas fa-palette" style="margin-right:0.4rem;"></i>Go to Artist Portal
      </a>
    <?php elseif ($_navRole === 'Super Administrator'): ?>
      <a href="<?php echo BASE_URL; ?>manage/dashboard.php?return=last" style="color:var(--gold-light);font-size:0.85rem;font-weight:700;">
        <i class="fas fa-shield-halved" style="margin-right:0.4rem;"></i>Go to Admin Panel
      </a>
    <?php else: ?>
      <a href="<?php echo BASE_URL; ?>artist-login.php" style="color:var(--gold-light);font-size:0.85rem;text-decoration:none;">
        <i class="fas fa-palette" style="margin-right:0.4rem;"></i>Artist Login
      </a>
      <a href="<?php echo BASE_URL; ?>login.php" style="color:rgba(255,255,255,0.65);font-size:0.82rem;text-decoration:none;">
        <i class="fas fa-shield-halved" style="margin-right:0.4rem;"></i>Administrator Login
      </a>
    <?php endif; ?>
  </div>
</div>

<!-- ═══════════════════════════════════════════════════════
     ARTIST LOGIN MODAL
════════════════════════════════════════════════════════ -->
<div class="auth-overlay" id="authOverlay-artist" role="dialog" aria-modal="true" aria-labelledby="artistModalTitle">
  <div class="auth-modal auth-modal--artist">

    <!-- Close button -->
    <button class="auth-close-btn" onclick="closeAuthModal('artist')" aria-label="Close login">
      <i class="fas fa-xmark"></i>
    </button>

    <!-- Brand panel -->
    <div class="auth-brand auth-brand--artist">
      <i class="fas fa-palette auth-deco auth-deco-1"></i>
      <i class="fas fa-brush auth-deco auth-deco-2"></i>
      <i class="fas fa-image auth-deco auth-deco-3"></i>
      <div class="auth-brand-icon"><i class="fas fa-palette"></i></div>
      <h2 class="auth-brand-title" id="artistModalTitle">ARTIST<br>PORTAL</h2>
      <p class="auth-brand-sub">Share your creative vision and preserve the cultural heritage of San Juan, Batangas</p>
      <div class="auth-brand-badges">
        <span><i class="fas fa-check-circle"></i> Portfolio Management</span>
        <span><i class="fas fa-check-circle"></i> Artwork Submissions</span>
        <span><i class="fas fa-check-circle"></i> Cultural Events</span>
      </div>
    </div>

    <!-- Form panel -->
    <div class="auth-form-panel">
      <div class="auth-form-header">
        <h3 class="auth-form-title">Welcome back</h3>
        <p class="auth-form-sub">Sign in to your artist account</p>
      </div>

      <div class="auth-error-box" id="artistErrorBox" hidden>
        <i class="fas fa-circle-exclamation"></i>
        <span id="artistErrorMsg"></span>
      </div>

      <form id="artistLoginForm" novalidate>
        <div class="auth-field">
          <label class="auth-label" for="artistEmail">Email Address</label>
          <div class="auth-input-wrap">
            <i class="fas fa-envelope auth-input-icon"></i>
            <input type="email" id="artistEmail" name="email" class="auth-input"
                   placeholder="your@email.com" autocomplete="email" required>
          </div>
        </div>
        <div class="auth-field">
          <label class="auth-label" for="artistPassword">Password</label>
          <div class="auth-input-wrap">
            <i class="fas fa-lock auth-input-icon"></i>
            <input type="password" id="artistPassword" name="password" class="auth-input"
                   placeholder="Your password" autocomplete="current-password" required>
            <button type="button" class="auth-pw-toggle" onclick="toggleAuthPw('artistPassword','artistPwIcon')" aria-label="Toggle password">
              <i class="fas fa-eye" id="artistPwIcon"></i>
            </button>
          </div>
        </div>
        <button type="submit" class="auth-submit auth-submit--artist" id="artistSubmitBtn">
          <i class="fas fa-palette"></i> Sign In as Artist
        </button>
      </form>

      <div class="auth-form-footer">
        <span>New artist? <a href="<?php echo BASE_URL; ?>register.php">Register here</a></span>
      </div>
    </div>

  </div>
</div>

<!-- ═══════════════════════════════════════════════════════
     ADMINISTRATOR LOGIN MODAL
════════════════════════════════════════════════════════ -->
<div class="auth-overlay" id="authOverlay-admin" role="dialog" aria-modal="true" aria-labelledby="adminModalTitle">
  <div class="auth-modal auth-modal--admin">

    <!-- Close button -->
    <button class="auth-close-btn auth-close-btn--dark" onclick="closeAuthModal('admin')" aria-label="Close login">
      <i class="fas fa-xmark"></i>
    </button>

    <!-- Brand panel -->
    <div class="auth-brand auth-brand--admin">
      <i class="fas fa-shield-halved auth-deco auth-deco-1"></i>
      <i class="fas fa-lock auth-deco auth-deco-2"></i>
      <div class="auth-brand-icon auth-brand-icon--admin"><i class="fas fa-shield-halved"></i></div>
      <h2 class="auth-brand-title auth-brand-title--admin" id="adminModalTitle">ADMINISTRATOR<br>PORTAL</h2>
      <p class="auth-brand-sub auth-brand-sub--admin">Secure administrative access to the cultural platform</p>
      <div class="auth-brand-badges auth-brand-badges--admin">
        <span><i class="fas fa-check-circle"></i> Content Management</span>
        <span><i class="fas fa-check-circle"></i> Artist Verification</span>
        <span><i class="fas fa-check-circle"></i> System Administration</span>
      </div>
    </div>

    <!-- Form panel -->
    <div class="auth-form-panel auth-form-panel--admin">
      <div class="auth-form-header">
        <h3 class="auth-form-title auth-form-title--admin">Admin Sign In</h3>
        <p class="auth-form-sub auth-form-sub--admin">Enter your administrator credentials</p>
      </div>

      <div class="auth-error-box" id="adminErrorBox" hidden>
        <i class="fas fa-circle-exclamation"></i>
        <span id="adminErrorMsg"></span>
      </div>

      <form id="adminLoginForm" novalidate>
        <div class="auth-field">
          <label class="auth-label auth-label--admin" for="adminEmail">Email Address</label>
          <div class="auth-input-wrap">
            <i class="fas fa-envelope auth-input-icon auth-input-icon--admin"></i>
            <input type="email" id="adminEmail" name="email" class="auth-input auth-input--admin"
                   placeholder="admin@example.com" autocomplete="email" required>
          </div>
        </div>
        <div class="auth-field">
          <label class="auth-label auth-label--admin" for="adminPassword">Password</label>
          <div class="auth-input-wrap">
            <i class="fas fa-lock auth-input-icon auth-input-icon--admin"></i>
            <input type="password" id="adminPassword" name="password" class="auth-input auth-input--admin"
                   placeholder="Your password" autocomplete="current-password" required>
            <button type="button" class="auth-pw-toggle auth-pw-toggle--admin" onclick="toggleAuthPw('adminPassword','adminPwIcon')" aria-label="Toggle password">
              <i class="fas fa-eye" id="adminPwIcon"></i>
            </button>
          </div>
        </div>
        <button type="submit" class="auth-submit auth-submit--admin" id="adminSubmitBtn">
          <i class="fas fa-shield-halved"></i> Sign In as Administrator
        </button>
      </form>

      <div class="auth-form-footer auth-form-footer--admin">
        <i class="fas fa-lock" style="margin-right:0.3rem;opacity:0.5;"></i>
        Authorized personnel only. Unauthorized access is prohibited.
      </div>
    </div>

  </div>
</div>

<?php if (file_exists(__DIR__.'/../assets/images/logo.png')): ?>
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

<script>
(function(){
  var BASE = '<?php echo BASE_URL; ?>';

  /* ── Login Dropdown ─────────────────────────────────── */
  var loginBtn  = document.getElementById('vpLoginBtn');
  var loginDrop = document.getElementById('vpLoginDropdown');

  if (loginBtn && loginDrop) {
    loginBtn.addEventListener('click', function(e) {
      e.stopPropagation();
      var isOpen = loginDrop.classList.toggle('open');
      loginBtn.classList.toggle('open', isOpen);
      loginBtn.setAttribute('aria-expanded', isOpen);
    });
    document.addEventListener('click', function() {
      loginDrop.classList.remove('open');
      loginBtn.classList.remove('open');
      loginBtn.setAttribute('aria-expanded', 'false');
    });
    loginDrop.addEventListener('click', function(e) { e.stopPropagation(); });
  }

  /* ── Modal Open / Close ─────────────────────────────── */
  window.openAuthModal = function(type) {
    if (loginDrop) loginDrop.classList.remove('open');
    if (loginBtn)  { loginBtn.classList.remove('open'); loginBtn.setAttribute('aria-expanded','false'); }
    var overlay = document.getElementById('authOverlay-' + type);
    if (!overlay) return;
    overlay.classList.add('open');
    document.body.style.overflow = 'hidden';
    localStorage.setItem('lastLoginRole', type);
    setTimeout(function() {
      var first = overlay.querySelector('input[type="email"]');
      if (first) first.focus();
    }, 350);
  };

  window.closeAuthModal = function(type) {
    var overlay = document.getElementById('authOverlay-' + type);
    if (!overlay) return;
    overlay.classList.remove('open');
    document.body.style.overflow = '';
    // Clear form on close
    var form = overlay.querySelector('form');
    if (form) form.reset();
    var errBox = overlay.querySelector('.auth-error-box');
    if (errBox) errBox.hidden = true;
  };

  // Close on backdrop click
  ['artist','admin'].forEach(function(type) {
    var ov = document.getElementById('authOverlay-' + type);
    if (!ov) return;
    ov.addEventListener('click', function(e) { if (e.target === ov) closeAuthModal(type); });
  });

  // Escape key
  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') { closeAuthModal('artist'); closeAuthModal('admin'); closeLogoView(); }
  });

  /* ── Logo Lightbox ──────────────────────────────────── */
  window.openLogoView = function(e) {
    if (e) { e.preventDefault(); e.stopPropagation(); }
    var ov = document.getElementById('logoViewOverlay');
    if (ov) { ov.style.display = 'flex'; document.body.style.overflow = 'hidden'; }
  };
  window.closeLogoView = function() {
    var ov = document.getElementById('logoViewOverlay');
    if (ov) { ov.style.display = 'none'; document.body.style.overflow = ''; }
  };

  /* ── Password Toggle ────────────────────────────────── */
  window.toggleAuthPw = function(inputId, iconId) {
    var inp  = document.getElementById(inputId);
    var icon = document.getElementById(iconId);
    if (!inp || !icon) return;
    var show = inp.type === 'password';
    inp.type = show ? 'text' : 'password';
    icon.className = show ? 'fas fa-eye-slash' : 'fas fa-eye';
  };

  /* ── Form Submission ────────────────────────────────── */
  function wireForm(formId, type, btnId, errBoxId, errMsgId) {
    var form = document.getElementById(formId);
    if (!form) return;
    form.addEventListener('submit', function(e) {
      e.preventDefault();
      var btn     = document.getElementById(btnId);
      var errBox  = document.getElementById(errBoxId);
      var errMsg  = document.getElementById(errMsgId);
      var origBtn = btn.innerHTML;

      // Validate
      var email = form.querySelector('input[type="email"]').value.trim();
      var pass  = form.querySelector('input[type="password"]').value;
      if (!email || !pass) {
        errMsg.textContent = 'Please enter your email and password.';
        errBox.hidden = false;
        return;
      }

      // Loading state
      btn.disabled = true;
      btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Signing in…';
      errBox.hidden = true;

      var data = new FormData(form);
      data.append('role', type);

      fetch(BASE + 'login-handler.php', { method: 'POST', body: data })
        .then(function(res) { return res.json(); })
        .then(function(json) {
          if (json.success) {
            btn.innerHTML = '<i class="fas fa-check"></i> Redirecting…';
            window.location.href = json.redirect;
          } else {
            errMsg.textContent = json.message || 'Login failed. Please try again.';
            errBox.hidden = false;
            btn.disabled = false;
            btn.innerHTML = origBtn;
          }
        })
        .catch(function() {
          errMsg.textContent = 'Network error. Please check your connection and try again.';
          errBox.hidden = false;
          btn.disabled = false;
          btn.innerHTML = origBtn;
        });
    });
  }

  wireForm('artistLoginForm', 'artist', 'artistSubmitBtn', 'artistErrorBox', 'artistErrorMsg');
  wireForm('adminLoginForm',  'admin',  'adminSubmitBtn',  'adminErrorBox',  'adminErrorMsg');

  /* ── Font Size Widget ───────────────────────────────────── */
  (function() {
    var SIZES   = ['normal', 'large', 'xlarge'];
    var root    = document.documentElement;
    var widget  = document.getElementById('fsSizeWidget');
    var buttons = widget ? widget.querySelectorAll('.fs-btn') : [];

    function applySize(size) {
      if (SIZES.indexOf(size) === -1) size = 'normal';
      root.setAttribute('data-fs', size);
      localStorage.setItem('ls_fontSize', size);
      buttons.forEach(function(b) {
        var active = b.getAttribute('data-size') === size;
        b.classList.toggle('active', active);
        b.setAttribute('aria-pressed', active ? 'true' : 'false');
      });
    }

    // Initialise from saved value (already applied in <head> for no-flash)
    var saved = localStorage.getItem('ls_fontSize') || 'normal';
    applySize(saved);

    // Wire buttons
    buttons.forEach(function(b) {
      b.addEventListener('click', function() { applySize(b.getAttribute('data-size')); });
    });

    // Mobile: the icon opens/closes the size choices; tapping elsewhere closes them
    var lbl = widget ? widget.querySelector('.fs-lbl') : null;
    if (lbl) {
      lbl.addEventListener('click', function(e) { e.stopPropagation(); widget.classList.toggle('open'); });
      document.addEventListener('click', function(e) { if (!widget.contains(e.target)) widget.classList.remove('open'); });
    }
  })();

  /* ── Mobile hamburger ───────────────────────────────── */
  var ham   = document.getElementById('vpHamburger');
  var mMenu = document.getElementById('vpMobileMenu');
  var mClose= document.getElementById('vpMobileClose');
  if (ham && mMenu) {
    ham.addEventListener('click', function(){
      mMenu.classList.toggle('open');
      document.body.style.overflow = mMenu.classList.contains('open') ? 'hidden' : '';
    });
  }
  if (mClose && mMenu) {
    mClose.addEventListener('click', function(){
      mMenu.classList.remove('open');
      document.body.style.overflow = '';
    });
  }

  /* ── Mobile menu helper (used by mobile login buttons) ─ */
  window.closeMobileMenu = function() {
    var menu = document.getElementById('vpMobileMenu');
    if (menu) { menu.classList.remove('open'); document.body.style.overflow = ''; }
  };
})();
</script>
