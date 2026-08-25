<?php
/**
 * Discover Artworks — Visitor Portal
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../models/VisitorPortal.php';

$vp = new VisitorPortal();

$filters = [
    'category_id' => (int)($_GET['category'] ?? 0) ?: null,
    'medium'      => trim($_GET['medium']   ?? ''),
    'search'      => trim($_GET['q']        ?? ''),
    'sort'        => $_GET['sort']          ?? 'newest',
    'featured'    => !empty($_GET['featured']),
];
$page    = max(1, (int)($_GET['page'] ?? 1));
$result  = $vp->browseArtworks(array_filter($filters, fn($v) => $v !== null && $v !== ''), $page, 16);
$artworks    = $result['artworks'];
$totalPages  = $result['total_pages'];
$total       = $result['total'];

$categories  = $vp->getCategories();
$mediums     = $vp->getDistinctMediums();

$pageTitle   = 'Discover Artworks';
require_once __DIR__ . '/header.php';
?>

<div class="vp-page-hero">
  <div class="container vp-page-hero-content">
    <div class="vp-breadcrumb">
      <a href="<?php echo BASE_URL; ?>">Home</a>
      <i class="fas fa-chevron-right"></i>
      <span>Discover</span>
    </div>
    <h1>Discover Artworks</h1>
    <p>Browse <?php echo number_format($total); ?> artwork<?php echo $total !== 1 ? 's' : ''; ?> by local artists of San Juan, Batangas</p>
  </div>
</div>

<section class="vp-section">
  <div class="container">

    <!-- Filter Bar -->
    <form method="GET" class="vp-filter-bar" id="filterForm">
      <span class="vp-filter-label"><i class="fas fa-sliders"></i> Filter</span>

      <select name="category" class="vp-filter-select" onchange="this.form.submit()">
        <option value="">All Categories</option>
        <?php foreach ($categories as $cat): ?>
        <option value="<?php echo $cat['category_id']; ?>" <?php echo ($filters['category_id']==$cat['category_id'])?'selected':''; ?>>
          <?php echo htmlspecialchars($cat['category_name']); ?> (<?php echo $cat['artwork_count']; ?>)
        </option>
        <?php endforeach; ?>
      </select>

      <?php if (!empty($mediums)): ?>
      <select name="medium" class="vp-filter-select" onchange="this.form.submit()">
        <option value="">All Mediums</option>
        <?php foreach ($mediums as $m): ?>
        <option value="<?php echo htmlspecialchars($m); ?>" <?php echo ($filters['medium']===$m)?'selected':''; ?>>
          <?php echo htmlspecialchars($m); ?>
        </option>
        <?php endforeach; ?>
      </select>
      <?php endif; ?>

      <select name="sort" class="vp-filter-select" onchange="this.form.submit()">
        <option value="newest"   <?php echo $filters['sort']==='newest'?'selected':''; ?>>Most Recent</option>
        <option value="oldest"   <?php echo $filters['sort']==='oldest'?'selected':''; ?>>Oldest</option>
        <option value="featured" <?php echo $filters['sort']==='featured'?'selected':''; ?>>Featured</option>
      </select>

      <div class="vp-filter-search">
        <input type="text" name="q" placeholder="Search title, artist, tag…"
               value="<?php echo htmlspecialchars($filters['search']); ?>">
        <i class="fas fa-magnifying-glass"></i>
      </div>

      <?php if ($filters['search'] || $filters['category_id'] || $filters['medium']): ?>
      <a href="discover.php" class="btn btn-outline-brown btn-sm">
        <i class="fas fa-xmark"></i> Clear
      </a>
      <?php endif; ?>
    </form>

    <!-- Results -->
    <?php if (!empty($artworks)): ?>
    <div class="vp-grid-auto" id="artworkGrid">
      <?php foreach ($artworks as $aw): ?>
      <a href="artwork.php?id=<?php echo $aw['artwork_id']; ?>" class="vp-artwork-card reveal">
        <div class="vp-artwork-thumb">
          <?php if ($aw['image_url']): ?>
            <img src="<?php echo BASE_URL . htmlspecialchars($aw['image_url']); ?>"
                 alt="<?php echo htmlspecialchars($aw['title']); ?>" loading="lazy">
          <?php else: ?>
            <div class="vp-artwork-thumb-placeholder"><i class="fas fa-image"></i></div>
          <?php endif; ?>
          <?php if ($aw['is_featured']): ?>
            <span class="vp-artwork-badge"><i class="fas fa-star" style="margin-right:0.2rem;"></i>Featured</span>
          <?php endif; ?>
          <div class="vp-artwork-overlay">
            <span class="vp-artwork-overlay-btn"><i class="fas fa-eye" style="margin-right:0.35rem;"></i>View Artwork</span>
          </div>
        </div>
        <div class="vp-artwork-info">
          <div class="vp-artwork-title"><?php echo htmlspecialchars($aw['title']); ?></div>
          <div class="vp-artwork-artist"><i class="fas fa-user fa-xs"></i> <?php echo htmlspecialchars($aw['artist_name']); ?></div>
          <div class="vp-artwork-meta">
            <?php if ($aw['category_name']): ?><span><?php echo htmlspecialchars($aw['category_name']); ?></span><?php endif; ?>
            <?php if ($aw['medium']): ?><span><?php echo htmlspecialchars($aw['medium']); ?></span><?php endif; ?>
          </div>
        </div>
      </a>
      <?php endforeach; ?>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <nav class="vp-pagination" aria-label="Pagination">
      <?php
      $base = '?'.http_build_query(array_filter(['category'=>$filters['category_id'],'medium'=>$filters['medium'],'q'=>$filters['search'],'sort'=>$filters['sort']]));
      ?>
      <a href="<?php echo $base.'&page='.max(1,$page-1); ?>" class="vp-page-btn <?php echo $page<=1?'disabled':''; ?>" aria-label="Previous">
        <i class="fas fa-chevron-left"></i>
      </a>
      <?php for ($p = max(1,$page-2); $p <= min($totalPages,$page+2); $p++): ?>
      <a href="<?php echo $base.'&page='.$p; ?>" class="vp-page-btn <?php echo $p===$page?'active':''; ?>" aria-current="<?php echo $p===$page?'page':'false'; ?>">
        <?php echo $p; ?>
      </a>
      <?php endfor; ?>
      <a href="<?php echo $base.'&page='.min($totalPages,$page+1); ?>" class="vp-page-btn <?php echo $page>=$totalPages?'disabled':''; ?>" aria-label="Next">
        <i class="fas fa-chevron-right"></i>
      </a>
    </nav>
    <?php endif; ?>

    <?php else: ?>
    <div class="empty-state">
      <i class="fas fa-image"></i>
      <h3>No artworks found</h3>
      <p>Try adjusting your filters or search terms.</p>
      <a href="discover.php" class="btn btn-gold mt-2">Clear Filters</a>
    </div>
    <?php endif; ?>

  </div>
</section>

<?php require_once __DIR__ . '/footer.php'; ?>
