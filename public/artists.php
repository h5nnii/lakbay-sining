<?php
/**
 * Artists Directory — Visitor Portal
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../models/VisitorPortal.php';

$vp     = new VisitorPortal();
$search = trim($_GET['q'] ?? '');
$page   = max(1, (int)($_GET['page'] ?? 1));
$result = $vp->getAllVerifiedArtists($page, 12, $search);
$artists    = $result['artists'];
$total      = $result['total'];
$totalPages = $result['total_pages'];

$pageTitle = 'Local Artists';
require_once __DIR__ . '/header.php';
?>

<div class="vp-page-hero">
  <div class="container vp-page-hero-content">
    <div class="vp-breadcrumb">
      <a href="<?php echo BASE_URL; ?>">Home</a>
      <i class="fas fa-chevron-right"></i>
      <span>Artists</span>
    </div>
    <h1>Local Artists</h1>
    <p>Meet the <?php echo $total; ?> verified artists of San Juan, Batangas</p>
  </div>
</div>

<section class="vp-section">
  <div class="container">

    <!-- Search -->
    <form method="GET" style="max-width:480px;margin:0 auto 2.5rem;" class="reveal">
      <div style="display:flex;gap:0.75rem;">
        <div style="position:relative;flex:1;">
          <input type="text" name="q" placeholder="Search by name or specialization…"
                 value="<?php echo htmlspecialchars($search); ?>"
                 style="width:100%;padding:0.7rem 1rem 0.7rem 2.6rem;border:1.5px solid var(--border);border-radius:0.5rem;font-size:0.88rem;outline:none;background:var(--warm-white);">
          <i class="fas fa-magnifying-glass" style="position:absolute;left:0.9rem;top:50%;transform:translateY(-50%);color:var(--text-muted);font-size:0.8rem;pointer-events:none;"></i>
        </div>
        <button type="submit" class="btn btn-gold btn-sm"><i class="fas fa-magnifying-glass"></i></button>
        <?php if ($search): ?><a href="artists.php" class="btn btn-outline-brown btn-sm"><i class="fas fa-xmark"></i></a><?php endif; ?>
      </div>
    </form>

    <?php if (!empty($artists)): ?>
    <div class="vp-grid-4">
      <?php foreach ($artists as $ar): ?>
      <?php $profileUrl = 'artist.php?id=' . $ar['artist_id']; ?>
      <div class="vp-artist-card reveal" style="display:flex;flex-direction:column;position:relative;">
        <!-- Stretched link covers the whole card; social icons sit above it via z-index -->
        <a href="<?php echo $profileUrl; ?>" class="vp-artist-card-link" aria-label="View <?php echo htmlspecialchars($ar['name']); ?>'s profile"></a>

        <div class="vp-artist-cover"></div>
        <div class="vp-artist-avatar">
          <?php if ($ar['profile_image']): ?>
            <img src="<?php echo BASE_URL . htmlspecialchars($ar['profile_image']); ?>"
                 alt="<?php echo htmlspecialchars($ar['name']); ?>" loading="lazy"
                 onerror="this.style.display='none';">
          <?php else: ?>
            <?php echo htmlspecialchars(strtoupper(substr($ar['name'],0,1))); ?>
          <?php endif; ?>
        </div>
        <div class="vp-artist-name"><?php echo htmlspecialchars($ar['name']); ?></div>
        <?php if ($ar['specialization']): ?>
          <div class="vp-artist-spec"><?php echo htmlspecialchars($ar['specialization']); ?></div>
        <?php endif; ?>
        <?php if ($ar['biography']): ?>
          <div class="vp-artist-bio"><?php echo htmlspecialchars($ar['biography']); ?></div>
        <?php endif; ?>

        <div class="vp-artist-divider"></div>

        <div style="display:flex;align-items:center;justify-content:space-between;padding:0.6rem 1rem 0;position:relative;z-index:2;">
          <div class="vp-artist-count" style="margin:0;">
            <i class="fas fa-image fa-xs" style="margin-right:0.3rem;color:var(--gold);"></i>
            <?php echo $ar['number_of_artworks'] ?? 0; ?> Artwork<?php echo ($ar['number_of_artworks'] ?? 0) !== 1 ? 's' : ''; ?>
          </div>
          <?php if ($ar['facebook_url'] || $ar['messenger_url'] || $ar['instagram_url'] || $ar['email']): ?>
          <div style="display:flex;gap:0.35rem;">
            <?php if ($ar['facebook_url']): ?>
            <a href="<?php echo htmlspecialchars($ar['facebook_url']); ?>" target="_blank" rel="noopener"
               style="width:26px;height:26px;border-radius:50%;background:var(--cream);display:flex;align-items:center;justify-content:center;color:var(--wood-dark);font-size:0.75rem;transition:background 0.2s,color 0.2s;position:relative;z-index:3;"
               aria-label="Facebook">
              <svg xmlns="http://www.w3.org/2000/svg" width="11" height="11" viewBox="0 0 320 512" fill="currentColor"><path d="M279.14 288l14.22-92.66h-88.91v-60.13c0-25.35 12.42-50.06 52.24-50.06h40.42V6.26S260.43 0 225.36 0c-73.22 0-121.08 44.38-121.08 124.72v70.62H22.89V288h81.39v224h100.17V288z"/></svg>
            </a>
            <?php endif; ?>
            <?php if ($ar['messenger_url']): ?>
            <a href="<?php echo htmlspecialchars($ar['messenger_url']); ?>" target="_blank" rel="noopener"
               style="width:26px;height:26px;border-radius:50%;background:var(--cream);display:flex;align-items:center;justify-content:center;color:var(--wood-dark);font-size:0.75rem;transition:background 0.2s,color 0.2s;position:relative;z-index:3;"
               aria-label="Messenger">
              <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 512 512" fill="currentColor"><path d="M256.55 8C116.52 8 8 110.34 8 248.57c0 72.3 29.71 134.78 78.07 177.94 8.35 7.51 6.63 11.86 8.05 58.23A19.92 19.92 0 0 0 122 502.31c52.91-23.3 53.59-25.14 62.56-22.7C337.85 521.8 504 423.7 504 248.57 504 110.34 396.59 8 256.55 8zm149.24 185.13l-73 115.57a37.37 37.37 0 0 1-53.91 9.93l-58.08-43.47a15 15 0 0 0-18 0l-78.37 59.44c-10.46 7.93-24.16-4.6-17.11-15.67l73-115.57a37.36 37.36 0 0 1 53.91-9.93l58.06 43.46a15 15 0 0 0 18 0l78.37-59.44c10.48-7.93 24.17 4.6 17.13 15.68z"/></svg>
            </a>
            <?php endif; ?>
            <?php if ($ar['instagram_url']): ?>
            <a href="<?php echo htmlspecialchars($ar['instagram_url']); ?>" target="_blank" rel="noopener"
               style="width:26px;height:26px;border-radius:50%;background:var(--cream);display:flex;align-items:center;justify-content:center;color:var(--wood-dark);font-size:0.75rem;transition:background 0.2s,color 0.2s;position:relative;z-index:3;"
               aria-label="Instagram">
              <i class="fab fa-instagram"></i>
            </a>
            <?php endif; ?>
            <?php if ($ar['email']): ?>
            <a href="mailto:<?php echo htmlspecialchars($ar['email']); ?>"
               style="width:26px;height:26px;border-radius:50%;background:var(--cream);display:flex;align-items:center;justify-content:center;color:var(--wood-dark);font-size:0.75rem;transition:background 0.2s,color 0.2s;position:relative;z-index:3;"
               aria-label="Email">
              <i class="fas fa-envelope"></i>
            </a>
            <?php endif; ?>
          </div>
          <?php endif; ?>
        </div>

        <?php if ($ar['awards']): ?>
        <div style="font-size:0.82rem;color:var(--gold-dark);padding:0.35rem 1rem 0;font-family:'Cinzel',serif;letter-spacing:0.3px;display:flex;align-items:center;gap:0.3rem;position:relative;z-index:2;">
          <i class="fas fa-trophy fa-xs"></i>
          <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?php echo htmlspecialchars(mb_strimwidth($ar['awards'],0,55,'…')); ?></span>
        </div>
        <?php endif; ?>

        <div style="text-align:center;margin-top:auto;padding-top:0.85rem;position:relative;z-index:3;">
          <a href="<?php echo $profileUrl; ?>" class="vp-artist-view-btn" style="position:relative;z-index:3;text-decoration:none;">
            <i class="fas fa-user fa-xs"></i> View Profile
          </a>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <?php if ($totalPages > 1): ?>
    <nav class="vp-pagination" aria-label="Artists pages" style="margin-top:2.5rem;">
      <a href="?q=<?php echo urlencode($search); ?>&page=<?php echo max(1,$page-1); ?>" class="vp-page-btn <?php echo $page<=1?'disabled':''; ?>"><i class="fas fa-chevron-left"></i></a>
      <?php for ($p=max(1,$page-2); $p<=min($totalPages,$page+2); $p++): ?>
      <a href="?q=<?php echo urlencode($search); ?>&page=<?php echo $p; ?>" class="vp-page-btn <?php echo $p===$page?'active':''; ?>"><?php echo $p; ?></a>
      <?php endfor; ?>
      <a href="?q=<?php echo urlencode($search); ?>&page=<?php echo min($totalPages,$page+1); ?>" class="vp-page-btn <?php echo $page>=$totalPages?'disabled':''; ?>"><i class="fas fa-chevron-right"></i></a>
    </nav>
    <?php endif; ?>

    <?php else: ?>
    <div class="empty-state">
      <i class="fas fa-users"></i>
      <h3><?php echo $search ? 'No artists found for "'.htmlspecialchars($search).'"' : 'No artists yet'; ?></h3>
      <p><?php echo $search ? 'Try a different search term.' : 'Verified artists will appear here.'; ?></p>
      <?php if ($search): ?><a href="artists.php" class="btn btn-gold mt-2">Clear Search</a><?php endif; ?>
    </div>
    <?php endif; ?>

  </div>
</section>

<!-- CTA -->
<section class="vp-section-sm vp-section-cream">
  <div class="container text-center">
    <div class="vp-section-eyebrow" style="justify-content:center;">Are you an artist?</div>
    <h2 class="vp-section-title" style="margin-bottom:1rem;">Join Our Community</h2>
    <p style="color:var(--text-muted);max-width:420px;margin:0 auto 1.5rem;font-size:0.9rem;">Register to share your artworks with the public and be part of San Juan's cultural legacy.</p>
    <a href="<?php echo BASE_URL; ?>register.php" class="btn btn-gold"><i class="fas fa-user-plus"></i> Register as an Artist</a>
  </div>
</section>

<?php require_once __DIR__ . '/footer.php'; ?>
