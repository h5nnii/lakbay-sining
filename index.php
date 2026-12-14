<?php
/**
 * Homepage — SAN JUAN Cultural Art Hub Visitor Portal
 */
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/models/VisitorPortal.php';

$vp            = new VisitorPortal();
$featured      = $vp->getFeaturedArtworks(5);
$latest        = $vp->getLatestArtworks(8);
$artists       = $vp->getFeaturedArtists(4);
$artistOfMonth = $vp->getArtistOfMonth();
$events   = $vp->getUpcomingEvents(4);
$announcements = $vp->getAnnouncements(4);
$categories    = $vp->getCategories();
$stats    = $vp->getStats();

// Hero slideshow: prefer admin-managed DB slides, fall back to featured artworks
try {
    $db = getDB();
    $slideStmt = $db->query("SELECT * FROM tbl_slideshow WHERE is_active=1 ORDER BY sort_order ASC, slide_id ASC");
    $dbSlides = $slideStmt->fetchAll();
} catch (Exception $e) { $dbSlides = []; }

if (!empty($dbSlides)) {
    $heroSlides   = $dbSlides;
    $heroFromDB   = true;
} else {
    $heroSlides   = !empty($featured) ? $featured : [null];
    $heroFromDB   = false;
}

$pageTitle = 'Home';
require_once __DIR__ . '/public/header.php';
?>

<!-- ═══════════════════════════════════════════════════════
     HERO SLIDESHOW
═══════════════════════════════════════════════════════ -->
<section class="vp-hero" aria-label="Homepage slideshow">
  <div class="vp-hero-slides" id="heroSlides">
    <?php foreach ($heroSlides as $i => $slide): ?>
    <div class="vp-hero-slide <?php echo $i===0?'active':''; ?>">
      <?php
        $imgUrl = $heroFromDB ? ($slide['image_url'] ?? null) : ($slide['image_url'] ?? null);
      ?>
      <?php if ($imgUrl): ?>
      <div class="vp-hero-slide-img" style="background-image:url('<?php echo BASE_URL . htmlspecialchars($imgUrl); ?>')"></div>
      <?php else: ?>
      <div class="vp-hero-slide-img" style="background:linear-gradient(135deg,#3D2B1F 0%,#5C4033 50%,#7A5C4A 100%)"></div>
      <?php endif; ?>
      <div class="vp-hero-slide-overlay"></div>
    </div>
    <?php endforeach; ?>
  </div>

  <div class="vp-hero-content">
    <div class="vp-hero-label"><i class="fas fa-palette"></i> San Juan, Batangas</div>
    <h1 class="vp-hero-title" style="font-family:'Dancing Script',cursive;font-weight:700;font-size:clamp(2.8rem,6vw,5rem);letter-spacing:0.02em;line-height:1.1;margin-bottom:0.3rem;">
      Lakbay Sining
    </h1>
    <div style="font-family:'Cinzel',serif;font-size:clamp(0.8rem,1.5vw,1.1rem);letter-spacing:0.25em;color:var(--gold-light,#E8C98A);text-transform:uppercase;margin-bottom:1rem;opacity:0.9;">
      Cultural Art Hub
    </div>
    <p class="vp-hero-subtitle">
      Explore the rich cultural heritage and artworks of local artists from San Juan, Batangas.
    </p>
    <div class="vp-hero-actions">
      <a href="public/discover.php" class="btn btn-gold btn-lg">
        <i class="fas fa-compass"></i> Explore Artworks
      </a>
      <a href="public/artists.php" class="btn btn-outline-white">
        <i class="fas fa-users"></i> Meet the Artists
      </a>
    </div>
  </div>

  <?php if (count($heroSlides) > 1): ?>
  <div class="vp-hero-dots" role="tablist" aria-label="Slideshow navigation">
    <?php foreach ($heroSlides as $i => $s): ?>
    <button class="vp-hero-dot <?php echo $i===0?'active':''; ?>"
            data-slide="<?php echo $i; ?>" role="tab"
            aria-label="Slide <?php echo $i+1; ?>"
            aria-selected="<?php echo $i===0?'true':'false'; ?>"></button>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</section>

<!-- ═══════════════════════════════════════════════════════
     FEATURED ARTWORKS
═══════════════════════════════════════════════════════ -->
<?php if (!empty($featured)): ?>
<section class="vp-section" aria-labelledby="featuredHeading">
  <div class="container">
    <div class="vp-section-header reveal">
      <div class="vp-section-title-wrap">
        <div class="vp-section-eyebrow">Curated Selection</div>
        <h2 class="vp-section-title" id="featuredHeading">Artwork of the Month</h2>
      </div>
      <a href="public/discover.php?sort=featured" class="btn btn-outline-brown btn-sm">View Artwork of the Month</a>
    </div>

    <div class="vp-featured-layout">
      <!-- Main large card -->
      <a href="public/artwork.php?id=<?php echo $featured[0]['artwork_id']; ?>" class="vp-featured-main reveal">
        <?php if ($featured[0]['image_url']): ?>
          <img src="<?php echo BASE_URL . htmlspecialchars($featured[0]['image_url']); ?>"
               alt="<?php echo htmlspecialchars($featured[0]['title']); ?>">
        <?php else: ?>
          <div style="width:100%;height:100%;background:linear-gradient(135deg,var(--wood-dark),var(--wood-medium));display:flex;align-items:center;justify-content:center;font-size:5rem;color:var(--gold);opacity:0.4;"><i class="fas fa-image"></i></div>
        <?php endif; ?>
        <div class="vp-featured-caption">
          <div class="badge">Artwork of the Month</div>
          <h3><?php echo htmlspecialchars($featured[0]['title']); ?></h3>
          <p><i class="fas fa-user" style="margin-right:0.4rem;"></i><?php echo htmlspecialchars($featured[0]['artist_name']); ?>
             <?php if ($featured[0]['medium']): ?>&nbsp;&middot;&nbsp;<?php echo htmlspecialchars($featured[0]['medium']); ?><?php endif; ?>
          </p>
        </div>
      </a>

      <!-- Thumbnail stack -->
      <div class="vp-featured-thumbs">
        <?php foreach (array_slice($featured, 1, 4) as $fa): ?>
        <a href="public/artwork.php?id=<?php echo $fa['artwork_id']; ?>" class="vp-featured-thumb reveal">
          <div class="vp-featured-thumb-img" style="height:90px;">
            <?php if ($fa['image_url']): ?>
              <img src="<?php echo BASE_URL . htmlspecialchars($fa['image_url']); ?>"
                   alt="<?php echo htmlspecialchars($fa['title']); ?>">
            <?php else: ?>
              <div style="width:100%;height:100%;background:var(--parchment);display:flex;align-items:center;justify-content:center;color:var(--gold);font-size:1.5rem;"><i class="fas fa-image"></i></div>
            <?php endif; ?>
          </div>
          <div class="vp-featured-thumb-info">
            <h4><?php echo htmlspecialchars($fa['title']); ?></h4>
            <p><?php echo htmlspecialchars($fa['artist_name']); ?></p>
            <?php if ($fa['category_name']): ?>
              <span style="font-size:0.82rem;color:var(--gold-dark);font-family:'Cinzel',serif;"><?php echo htmlspecialchars($fa['category_name']); ?></span>
            <?php endif; ?>
          </div>
        </a>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ═══════════════════════════════════════════════════════
     EXPLORE BY CATEGORY
═══════════════════════════════════════════════════════ -->
<?php if (!empty($categories)): ?>
<section class="vp-section-sm vp-section-cream" aria-labelledby="catHeading">
  <div class="container">
    <div class="vp-section-header reveal">
      <div class="vp-section-title-wrap">
        <div class="vp-section-eyebrow">Browse</div>
        <h2 class="vp-section-title" id="catHeading">Explore by Category</h2>
      </div>
    </div>
    <div class="vp-categories-scroll reveal">
      <a href="public/discover.php" class="vp-cat-pill active">
        <i class="fas fa-border-all"></i> All Artworks
        <span class="count">(<?php echo $stats['total_artworks'] ?? 0; ?>)</span>
      </a>
      <?php foreach ($categories as $cat): ?>
      <a href="public/discover.php?category=<?php echo urlencode($cat['category_name']); ?>" class="vp-cat-pill">
        <i class="fas fa-tag"></i> <?php echo htmlspecialchars($cat['category_name']); ?>
        <span class="count">(<?php echo $cat['artwork_count']; ?>)</span>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ═══════════════════════════════════════════════════════
     NEWEST ARTWORKS
═══════════════════════════════════════════════════════ -->
<section class="vp-section" aria-labelledby="newestHeading">
  <div class="container">
    <div class="vp-section-header reveal">
      <div class="vp-section-title-wrap">
        <div class="vp-section-eyebrow">Recently Added</div>
        <h2 class="vp-section-title" id="newestHeading">Newest Artworks</h2>
      </div>
      <a href="public/discover.php" class="btn btn-outline-brown btn-sm">View All</a>
    </div>

    <?php if (!empty($latest)): ?>
    <div class="vp-grid-4">
      <?php foreach ($latest as $aw): ?>
      <a href="public/artwork.php?id=<?php echo $aw['artwork_id']; ?>" class="vp-artwork-card reveal">
        <div class="vp-artwork-thumb">
          <?php if ($aw['image_url']): ?>
            <img src="<?php echo BASE_URL . htmlspecialchars($aw['image_url']); ?>"
                 alt="<?php echo htmlspecialchars($aw['title']); ?>" loading="lazy">
          <?php else: ?>
            <div class="vp-artwork-thumb-placeholder"><i class="fas fa-image"></i></div>
          <?php endif; ?>
          <?php if (!empty($aw['is_featured'])): ?>
            <span class="vp-artwork-badge"><i class="fas fa-star" style="margin-right:0.2rem;"></i>Featured</span>
          <?php endif; ?>
          <div class="vp-artwork-overlay">
            <span class="vp-artwork-overlay-btn"><i class="fas fa-eye" style="margin-right:0.35rem;"></i>View</span>
          </div>
        </div>
        <div class="vp-artwork-info">
          <div class="vp-artwork-title"><?php echo htmlspecialchars($aw['title']); ?></div>
          <div class="vp-artwork-artist"><i class="fas fa-user fa-xs"></i> <?php echo htmlspecialchars($aw['artist_name']); ?></div>
          <?php if ($aw['medium'] || $aw['category_name']): ?>
          <div class="vp-artwork-meta">
            <?php if ($aw['category_name']): ?><span><?php echo htmlspecialchars($aw['category_name']); ?></span><?php endif; ?>
            <?php if ($aw['medium']): ?><span><?php echo htmlspecialchars($aw['medium']); ?></span><?php endif; ?>
          </div>
          <?php endif; ?>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="empty-state reveal">
      <i class="fas fa-image"></i>
      <h3>No artworks yet</h3>
      <p>Approved artworks will appear here. Check back soon!</p>
    </div>
    <?php endif; ?>

    <div class="text-center mt-3">
      <a href="public/discover.php" class="btn btn-gold">
        <i class="fas fa-compass"></i> Discover All Artworks
      </a>
    </div>
  </div>
</section>

<!-- ═══════════════════════════════════════════════════════
     ARTIST OF THE MONTH
═══════════════════════════════════════════════════════ -->
<?php if ($artistOfMonth): ?>
<section class="vp-section" aria-labelledby="aotmHeading">
  <div class="container">
    <div class="vp-section-header reveal">
      <div class="vp-section-title-wrap">
        <div class="vp-section-eyebrow">Spotlight</div>
        <h2 class="vp-section-title" id="aotmHeading">Artist of the Month</h2>
      </div>
      <a href="public/artists.php" class="btn btn-outline-brown btn-sm">Meet All Artists</a>
    </div>

    <div class="reveal" style="max-width:820px;margin:0 auto;">
      <div class="aotm-card" style="display:flex;gap:2.5rem;align-items:center;background:var(--warm-white);border:1px solid var(--border);border-radius:1.25rem;padding:2.5rem;box-shadow:0 8px 32px rgba(61,43,31,0.10);">

        <!-- Avatar -->
        <div class="aotm-avatar" style="flex-shrink:0;">
          <?php $aotm = $artistOfMonth; ?>
          <div style="width:140px;height:140px;border-radius:50%;border:4px solid var(--gold);overflow:hidden;background:linear-gradient(135deg,var(--wood-dark),var(--wood-medium));display:flex;align-items:center;justify-content:center;font-family:'Cinzel',serif;font-size:3rem;color:#fff;box-shadow:0 4px 20px rgba(61,43,31,0.22);">
            <?php if ($aotm['profile_image']): ?>
              <img src="<?php echo BASE_URL . htmlspecialchars($aotm['profile_image']); ?>"
                   alt="<?php echo htmlspecialchars($aotm['name']); ?>"
                   onerror="this.style.display='none';"
                   style="width:100%;height:100%;object-fit:cover;">
            <?php else: ?>
              <?php echo strtoupper(substr($aotm['name'],0,1)); ?>
            <?php endif; ?>
          </div>
        </div>

        <!-- Info -->
        <div class="aotm-info" style="flex:1;min-width:0;">
          <div style="display:inline-flex;align-items:center;gap:0.4rem;font-family:'Cinzel',serif;font-size:0.65rem;letter-spacing:2px;color:var(--gold-dark);background:rgba(200,161,101,0.12);border:1px solid rgba(200,161,101,0.35);padding:0.28rem 0.85rem;border-radius:2rem;margin-bottom:0.75rem;">
            <i class="fas fa-star"></i> ARTIST OF THE MONTH
          </div>
          <h3 style="font-family:'Playfair Display',serif;font-size:1.7rem;font-weight:700;color:var(--text-dark);margin:0 0 0.2rem;line-height:1.2;"><?php echo htmlspecialchars($aotm['name']); ?></h3>
          <?php if ($aotm['specialization']): ?>
            <div style="font-family:'Cinzel',serif;font-size:0.72rem;letter-spacing:0.8px;color:var(--gold-dark);margin-bottom:0.75rem;"><?php echo htmlspecialchars($aotm['specialization']); ?></div>
          <?php endif; ?>
          <?php if ($aotm['biography']): ?>
            <p style="font-size:0.88rem;color:var(--text-medium);line-height:1.7;margin-bottom:1rem;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden;"><?php echo htmlspecialchars($aotm['biography']); ?></p>
          <?php endif; ?>
          <div class="aotm-meta" style="display:flex;align-items:center;gap:1.25rem;flex-wrap:wrap;">
            <span style="font-size:0.82rem;color:var(--text-muted);"><i class="fas fa-image fa-xs" style="color:var(--gold);margin-right:0.3rem;"></i><?php echo $aotm['number_of_artworks'] ?? 0; ?> Artwork<?php echo ($aotm['number_of_artworks'] ?? 0) != 1 ? 's' : ''; ?></span>
            <?php if ($aotm['years_experience']): ?>
              <span style="font-size:0.82rem;color:var(--text-muted);"><i class="fas fa-clock fa-xs" style="color:var(--gold);margin-right:0.3rem;"></i><?php echo htmlspecialchars($aotm['years_experience']); ?> yrs experience</span>
            <?php endif; ?>
            <a href="public/artist.php?id=<?php echo $aotm['artist_id']; ?>" class="btn btn-gold btn-sm" style="margin-left:auto;">
              <i class="fas fa-user"></i> View Profile
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ═══════════════════════════════════════════════════════
     QUOTE
═══════════════════════════════════════════════════════ -->
<div class="vp-quote">
  <blockquote>"Art is the window to a culture's soul — every brushstroke, every chisel mark tells the story of who we are."</blockquote>
  <cite>Lakbay Sining Cultural Art Hub &mdash; Batangas, Philippines</cite>
</div>

<!-- ═══════════════════════════════════════════════════════
     UPCOMING EVENTS
═══════════════════════════════════════════════════════ -->
<?php if (!empty($events)): ?>
<section class="vp-section" aria-labelledby="eventsHeading">
  <div class="container">
    <div class="vp-section-header reveal">
      <div class="vp-section-title-wrap">
        <div class="vp-section-eyebrow">Join Us</div>
        <h2 class="vp-section-title" id="eventsHeading">Upcoming Cultural Events</h2>
      </div>
      <a href="public/events.php" class="btn btn-outline-brown btn-sm">View All Events</a>
    </div>
    <div class="vp-grid-2">
      <?php foreach ($events as $ev): ?>
      <a href="public/events.php?id=<?php echo $ev['event_id']; ?>" class="vp-event-card reveal">
        <div class="vp-event-date-box">
          <div class="vp-event-day"><?php echo date('d', strtotime($ev['event_date'])); ?></div>
          <div class="vp-event-month"><?php echo strtoupper(date('M', strtotime($ev['event_date']))); ?></div>
        </div>
        <div class="vp-event-body">
          <div class="vp-event-name"><?php echo htmlspecialchars($ev['event_name']); ?></div>
          <?php if ($ev['venue']): ?><div class="vp-event-venue"><i class="fas fa-location-dot fa-xs" style="margin-right:0.3rem;"></i><?php echo htmlspecialchars($ev['venue']); ?></div><?php endif; ?>
          <span class="vp-event-status status-<?php echo strtolower($ev['status']); ?>">
            <?php echo htmlspecialchars($ev['status']); ?>
          </span>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ═══════════════════════════════════════════════════════
     LATEST ANNOUNCEMENTS
═══════════════════════════════════════════════════════ -->
<?php if (!empty($announcements)): ?>
<section class="vp-section-sm vp-section-cream" aria-labelledby="announceHeading">
  <div class="container">
    <div class="vp-section-header reveal">
      <div class="vp-section-title-wrap">
        <div class="vp-section-eyebrow">Stay Informed</div>
        <h2 class="vp-section-title" id="announceHeading">News &amp; Announcements</h2>
      </div>
      <a href="public/announcements.php" class="btn btn-outline-brown btn-sm">All Announcements</a>
    </div>
    <div class="vp-grid-2 reveal">
      <?php foreach (array_slice($announcements, 0, 4) as $ann): ?>
      <div class="vp-card p-card">
        <div style="display:flex;align-items:flex-start;gap:1rem;">
          <div style="width:42px;height:42px;border-radius:50%;background:linear-gradient(135deg,var(--wood-dark),var(--wood-medium));display:flex;align-items:center;justify-content:center;flex-shrink:0;">
            <i class="fas fa-bullhorn" style="color:var(--gold-light);font-size:0.9rem;"></i>
          </div>
          <div>
            <h4 style="font-family:'Playfair Display',serif;font-size:1rem;color:var(--text-dark);margin-bottom:0.35rem;"><?php echo htmlspecialchars($ann['title']); ?></h4>
            <p style="font-size:0.82rem;color:var(--text-muted);line-height:1.6;"><?php echo htmlspecialchars(mb_strimwidth($ann['content'],0,160,'…')); ?></p>
            <div style="font-size:0.72rem;color:var(--text-muted);margin-top:0.5rem;">
              <i class="fas fa-calendar-alt fa-xs" style="margin-right:0.3rem;"></i>
              <?php echo date('F j, Y', strtotime($ann['created_at'])); ?>
            </div>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ═══════════════════════════════════════════════════════
     CALL TO ACTION — JOIN AS ARTIST
═══════════════════════════════════════════════════════ -->
<section class="vp-section vp-section-dark" aria-labelledby="ctaHeading">
  <div class="container text-center">
    <div class="vp-section-eyebrow" style="justify-content:center;">Are you a local artist?</div>
    <h2 class="vp-section-title" id="ctaHeading" style="color:#fff;margin-bottom:1rem;">Share Your Art with the World</h2>
    <p style="color:rgba(255,255,255,0.7);max-width:500px;margin:0 auto 2rem;font-size:0.95rem;">
      Join the Lakbay Sining Cultural Art Hub and showcase your artworks to visitors from all over. Registration is free, and your work will be preserved for generations to come.
    </p>
    <div style="display:flex;gap:1rem;justify-content:center;flex-wrap:wrap;">
      <a href="register.php" class="btn btn-gold btn-lg"><i class="fas fa-user-plus"></i> Register as an Artist</a>
      <a href="public/artists.php" class="btn btn-outline-white"><i class="fas fa-users"></i> Meet Our Artists</a>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/public/footer.php'; ?>

<script>
// ── Hero Slideshow ────────────────────────────────────────
(function(){
  var slides = document.querySelectorAll('.vp-hero-slide');
  var dots   = document.querySelectorAll('.vp-hero-dot');
  if (slides.length < 2) return;
  var cur = 0;
  function goTo(n) {
    slides[cur].classList.remove('active');
    if (dots[cur]) { dots[cur].classList.remove('active'); dots[cur].setAttribute('aria-selected','false'); }
    cur = (n + slides.length) % slides.length;
    slides[cur].classList.add('active');
    if (dots[cur]) { dots[cur].classList.add('active'); dots[cur].setAttribute('aria-selected','true'); }
  }
  dots.forEach(function(d,i){ d.addEventListener('click',function(){ goTo(i); clearInterval(timer); }); });
  var timer = setInterval(function(){ goTo(cur+1); }, 5000);
})();
</script>
