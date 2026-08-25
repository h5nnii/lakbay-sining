<?php
/**
 * Search — Visitor Portal
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../models/VisitorPortal.php';

$vp    = new VisitorPortal();
$query = trim($_GET['q'] ?? '');
$results = $query ? $vp->search($query, 24) : ['artworks'=>[],'artists'=>[]];

// Live search AJAX endpoint
if (isset($_GET['ajax']) && $query) {
    header('Content-Type: application/json');
    echo json_encode($vp->liveSearch($query, 8));
    exit;
}

$artworks = $results['artworks'];
$artists  = $results['artists'];
$total    = count($artworks) + count($artists);

$pageTitle = $query ? 'Search: '.$query : 'Search';
require_once __DIR__ . '/header.php';

if ($query) {
    try {
        if (class_exists('VisitorTracker')) {
            VisitorTracker::track('Search: ' . mb_strimwidth($query, 0, 100), 'search_used');
        }
    } catch (Exception $e) {}
}
?>

<div class="vp-page-hero" style="padding-bottom:4rem;">
  <div class="container vp-page-hero-content" style="text-align:center;">
    <div class="vp-breadcrumb" style="justify-content:center;">
      <a href="<?php echo BASE_URL; ?>">Home</a>
      <i class="fas fa-chevron-right"></i>
      <span>Search</span>
    </div>
    <h1 style="margin-bottom:1.5rem;">Search the Collection</h1>
    <div class="vp-search-hero">
      <form method="GET" id="searchForm">
        <input type="text" name="q" id="searchInput"
               placeholder="Search artworks, artists, mediums, tags…"
               value="<?php echo htmlspecialchars($query); ?>"
               autocomplete="off">
        <button type="submit" aria-label="Search"><i class="fas fa-magnifying-glass"></i></button>
      </form>
      <div class="vp-live-results" id="liveResults"></div>
    </div>
  </div>
</div>

<section class="vp-section">
  <div class="container">

    <?php if ($query): ?>
    <div style="margin-bottom:2rem;color:var(--text-muted);font-size:0.88rem;">
      <?php echo $total > 0
        ? 'Found <strong style="color:var(--text-dark);">'.$total.'</strong> result'.($total!==1?'s':'').' for "<strong style="color:var(--text-dark);">'.htmlspecialchars($query).'</strong>"'
        : 'No results found for "<strong>'.htmlspecialchars($query).'</strong>"'; ?>
    </div>
    <?php endif; ?>

    <?php if (!empty($artworks)): ?>
    <div class="vp-section-header reveal">
      <div class="vp-section-title-wrap">
        <div class="vp-section-eyebrow">Artworks</div>
        <h2 class="vp-section-title"><?php echo count($artworks); ?> Artwork Result<?php echo count($artworks)!==1?'s':''; ?></h2>
      </div>
    </div>
    <div class="vp-grid-auto" style="margin-bottom:4rem;">
      <?php foreach ($artworks as $aw): ?>
      <a href="artwork.php?id=<?php echo $aw['id']; ?>" class="vp-artwork-card reveal">
        <div class="vp-artwork-thumb">
          <?php if ($aw['image_url']): ?>
            <img src="<?php echo BASE_URL . htmlspecialchars($aw['image_url']); ?>"
                 alt="<?php echo htmlspecialchars($aw['label']); ?>" loading="lazy">
          <?php else: ?>
            <div class="vp-artwork-thumb-placeholder"><i class="fas fa-image"></i></div>
          <?php endif; ?>
          <div class="vp-artwork-overlay">
            <span class="vp-artwork-overlay-btn"><i class="fas fa-eye" style="margin-right:0.3rem;"></i>View</span>
          </div>
        </div>
        <div class="vp-artwork-info">
          <div class="vp-artwork-title"><?php echo htmlspecialchars($aw['label']); ?></div>
          <div class="vp-artwork-artist"><i class="fas fa-user fa-xs"></i> <?php echo htmlspecialchars($aw['sub_label']); ?></div>
          <?php if ($aw['medium']): ?><div class="vp-artwork-meta"><span><?php echo htmlspecialchars($aw['medium']); ?></span></div><?php endif; ?>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if (!empty($artists)): ?>
    <div class="vp-section-header reveal">
      <div class="vp-section-title-wrap">
        <div class="vp-section-eyebrow">Artists</div>
        <h2 class="vp-section-title"><?php echo count($artists); ?> Artist Result<?php echo count($artists)!==1?'s':''; ?></h2>
      </div>
    </div>
    <div class="vp-grid-4">
      <?php foreach ($artists as $ar): ?>
      <a href="artist.php?id=<?php echo $ar['id']; ?>" class="vp-artist-card reveal">
        <div class="vp-artist-cover"></div>
        <div class="vp-artist-avatar">
          <?php if ($ar['image_url']): ?>
            <img src="<?php echo BASE_URL.htmlspecialchars($ar['image_url']); ?>" alt="<?php echo htmlspecialchars($ar['label']); ?>">
          <?php else: ?>
            <?php echo mb_strtoupper(mb_substr($ar['label'],0,1)); ?>
          <?php endif; ?>
        </div>
        <div class="vp-artist-name"><?php echo htmlspecialchars($ar['label']); ?></div>
        <?php if ($ar['sub_label']): ?>
        <div class="vp-artist-spec"><?php echo htmlspecialchars($ar['sub_label']); ?></div>
        <?php endif; ?>
      </a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if ($query && $total === 0): ?>
    <div class="empty-state">
      <i class="fas fa-magnifying-glass"></i>
      <h3>No results found</h3>
      <p>Try different keywords. You can search by artwork title, artist name, medium, or tags.</p>
      <div style="display:flex;gap:0.75rem;justify-content:center;margin-top:1.5rem;flex-wrap:wrap;">
        <a href="discover.php" class="btn btn-gold"><i class="fas fa-compass"></i> Browse All Artworks</a>
        <a href="artists.php" class="btn btn-outline-brown"><i class="fas fa-users"></i> Browse Artists</a>
      </div>
    </div>
    <?php elseif (!$query): ?>
    <div class="empty-state">
      <i class="fas fa-search"></i>
      <h3>Search the Collection</h3>
      <p>Enter a keyword above to search artworks, artists, mediums, and tags.</p>
    </div>
    <?php endif; ?>

  </div>
</section>

<?php require_once __DIR__ . '/footer.php'; ?>

<script>
// Live search
(function(){
  var input   = document.getElementById('searchInput');
  var results = document.getElementById('liveResults');
  if (!input || !results) return;

  var timer;
  input.addEventListener('input', function(){
    clearTimeout(timer);
    var q = input.value.trim();
    if (q.length < 2) { results.classList.remove('show'); return; }
    timer = setTimeout(function(){
      fetch('search.php?ajax=1&q=' + encodeURIComponent(q))
        .then(function(r){ return r.json(); })
        .then(function(data){
          if (!data.length) { results.classList.remove('show'); return; }
          results.innerHTML = data.map(function(item){
            var img = item.image_url
              ? '<img src="<?php echo BASE_URL; ?>' + item.image_url + '" alt="">'
              : '<div style="width:36px;height:36px;border-radius:0.35rem;background:var(--parchment);display:flex;align-items:center;justify-content:center;"><i class="fas fa-image" style="color:var(--gold);font-size:0.8rem;"></i></div>';
            var href = item.type === 'artwork'
              ? 'artwork.php?id=' + item.id
              : 'artist.php?id='  + item.id;
            return '<a href="' + href + '" class="vp-live-result-item">'
              + img
              + '<div><div class="vp-live-result-label">' + item.label + '</div>'
              + '<div class="vp-live-result-type">' + (item.type === 'artwork' ? 'Artwork' : 'Artist') + '</div></div>'
              + '</a>';
          }).join('');
          results.classList.add('show');
        });
    }, 280);
  });

  document.addEventListener('click', function(e){
    if (!results.contains(e.target) && e.target !== input) {
      results.classList.remove('show');
    }
  });
})();
</script>
