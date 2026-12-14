<?php
/**
 * Artist Profile — Visitor Portal
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../models/VisitorPortal.php';

$vp = new VisitorPortal();
$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: artists.php'); exit; }

$artist   = $vp->getArtistProfile($id);
if (!$artist) { header('Location: artists.php'); exit; }

$artworks = $vp->getArtistArtworks($id, 20);

// Determine available contact channels
// Birthday check — compare month+day only (not year)
$isBirthday = false;
$birthdayDisplay = '';
if (!empty($artist['birthday'])) {
    $bd = new DateTime($artist['birthday']);
    $today = new DateTime('today');
    $isBirthday = ($bd->format('m-d') === $today->format('m-d'));
    $birthdayDisplay = $bd->format('F j'); // e.g. "March 15"
}

$hasFacebook  = !empty($artist['facebook_url']);
$hasMessenger = !empty($artist['messenger_url']);
$hasEmail     = !empty($artist['email']);
$phone        = trim($artist['phone'] ?? '');
$hasPhone     = !empty($phone);
$hasContact   = $hasFacebook || $hasMessenger || $hasEmail || $hasPhone;

$phoneClean = preg_replace('/[^0-9+]/', '', $phone);
$telHref    = $phoneClean ? 'tel:' . $phoneClean : null;
$smsBody    = "Hello {$artist['name']}! I would like to get in touch with you regarding your artwork. I found your profile on Lakbay Sining Cultural Art Hub.";
$smsHref    = $phoneClean ? 'sms:' . $phoneClean . '?&body=' . rawurlencode($smsBody) : null;

$copyMsg    = "Hello {$artist['name']}! I found your artist profile on Lakbay Sining Cultural Art Hub and I am interested in your artworks. I would love to learn more about your work!";

// Gmail web compose URL (opens Gmail in browser, not Outlook)
$gmailSubject = 'Hello from Lakbay Sining Cultural Art Hub';
$gmailBody    = "Hello {$artist['name']}!\n\nI found your profile on Lakbay Sining Cultural Art Hub and I am interested in your artworks. I would love to learn more about your work.\n\nThank you!";
$gmailHref    = 'https://mail.google.com/mail/?view=cm&fs=1'
              . '&to='   . rawurlencode($artist['email'] ?? '')
              . '&su='   . rawurlencode($gmailSubject)
              . '&body=' . rawurlencode($gmailBody);

$pageTitle     = $artist['name'] ?? $artist['full_name'] ?? 'Artist';
$ogTitle       = ($artist['name'] ?? 'Artist') . ' — Local Artist on Lakbay Sining';
$ogDescription = !empty($artist['biography'])
    ? mb_strimwidth(strip_tags($artist['biography']), 0, 160, '…')
    : 'Discover ' . ($artist['name'] ?? 'this artist') . ', a verified local artist from San Juan, Batangas on Lakbay Sining Cultural Art Hub.';
$ogImage       = !empty($artist['profile_image'])
    ? BASE_URL . ltrim($artist['profile_image'], '/')
    : (!empty($artworks[0]['image_url'])
        ? BASE_URL . ltrim($artworks[0]['image_url'], '/')
        : BASE_URL . 'assets/images/logo.png');
$ogUrl         = BASE_URL . 'public/artist.php?id=' . $artist['artist_id'];
require_once __DIR__ . '/header.php';

// Track specific artist profile view
try {
    if (class_exists('VisitorTracker')) {
        VisitorTracker::track('Artist: ' . ($artist['name'] ?? $artist['full_name'] ?? ''), 'artist_view', (int)$artist['artist_id']);
    }
} catch (Exception $e) {}
?>

<!-- Profile Header -->
<div style="margin-top:70px;background:linear-gradient(135deg,var(--wood-darkest),var(--wood-dark));padding:3rem 0 0;position:relative;overflow:hidden;">
  <?php if ($artist['cover_photo']): ?>
  <div style="position:absolute;top:0;right:0;bottom:0;left:0;background-image:url('<?php echo BASE_URL.htmlspecialchars($artist['cover_photo']); ?>');background-size:cover;background-position:center;opacity:0.2;"></div>
  <?php endif; ?>
  <div class="container" style="position:relative;z-index:1;">
    <nav class="vp-breadcrumb" style="margin-bottom:1.5rem;">
      <a href="<?php echo BASE_URL; ?>" style="color:rgba(255,255,255,0.6);">Home</a>
      <i class="fas fa-chevron-right" style="color:rgba(255,255,255,0.4);"></i>
      <a href="artists.php" style="color:rgba(255,255,255,0.6);">Artists</a>
      <i class="fas fa-chevron-right" style="color:rgba(255,255,255,0.4);"></i>
      <span style="color:var(--gold-light);"><?php echo htmlspecialchars($artist['name']); ?></span>
    </nav>

    <div style="display:flex;align-items:flex-end;gap:2rem;padding-bottom:0;flex-wrap:wrap;">
      <!-- Avatar -->
      <div style="width:120px;height:120px;border-radius:50%;border:4px solid var(--gold);overflow:hidden;background:var(--wood-medium);flex-shrink:0;display:flex;align-items:center;justify-content:center;font-family:'Cinzel',serif;font-size:2.5rem;color:var(--gold);">
        <?php if ($artist['profile_image']): ?>
          <img src="<?php echo BASE_URL.htmlspecialchars($artist['profile_image']); ?>"
               alt="<?php echo htmlspecialchars($artist['name']); ?>"
               style="width:100%;height:100%;object-fit:cover;"
               onerror="this.style.display='none';">
        <?php else: ?>
          <?php echo htmlspecialchars(strtoupper(substr($artist['name'],0,1))); ?>
        <?php endif; ?>
      </div>
      <!-- Info -->
      <div style="flex:1;min-width:0;padding-bottom:1.5rem;">
        <div style="font-family:'Cinzel',serif;font-size:0.72rem;letter-spacing:3px;color:var(--gold);margin-bottom:0.4rem;">VERIFIED ARTIST</div>
        <h1 style="font-family:'Playfair Display',serif;font-size:clamp(1.6rem,4vw,2.5rem);color:#fff;margin-bottom:0.35rem;"><?php echo htmlspecialchars($artist['name']); ?></h1>
        <?php if ($artist['specialization']): ?>
          <div style="font-size:0.85rem;color:rgba(255,255,255,0.7);"><?php echo htmlspecialchars($artist['specialization']); ?></div>
        <?php endif; ?>
        <!-- Stats -->
        <div style="display:flex;gap:1rem;margin-top:0.75rem;flex-wrap:wrap;">
          <span style="font-size:0.8rem;color:rgba(255,255,255,0.65);"><i class="fas fa-image" style="color:var(--gold);margin-right:0.3rem;"></i><?php echo $artist['approved_count'] ?? 0; ?> Artworks</span>
          <span style="font-size:0.8rem;color:rgba(255,255,255,0.65);"><i class="fas fa-star" style="color:var(--gold);margin-right:0.3rem;"></i><?php echo $artist['featured_count'] ?? 0; ?> Featured</span>
          <?php if ($artist['years_experience']): ?>
          <span style="font-size:0.8rem;color:rgba(255,255,255,0.65);"><i class="fas fa-clock" style="color:var(--gold);margin-right:0.3rem;"></i><?php echo (int)$artist['years_experience']; ?> Yrs Experience</span>
          <?php endif; ?>
        </div>
        <!-- Social + Contact header buttons -->
        <div style="display:flex;gap:0.5rem;margin-top:0.85rem;flex-wrap:wrap;">
          <?php if ($hasFacebook): ?>
          <a href="<?php echo htmlspecialchars($artist['facebook_url']); ?>" target="_blank" rel="noopener" class="btn btn-sm" style="background:rgba(255,255,255,0.1);color:#fff;border:1px solid rgba(255,255,255,0.2);gap:0.4rem;display:inline-flex;align-items:center;">
            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 320 512" fill="currentColor" style="flex-shrink:0;"><path d="M279.14 288l14.22-92.66h-88.91v-60.13c0-25.35 12.42-50.06 52.24-50.06h40.42V6.26S260.43 0 225.36 0c-73.22 0-121.08 44.38-121.08 124.72v70.62H22.89V288h81.39v224h100.17V288z"/></svg>
            Facebook
          </a>
          <?php endif; ?>
          <?php if ($hasMessenger): ?>
          <a href="<?php echo htmlspecialchars($artist['messenger_url']); ?>" target="_blank" rel="noopener" class="btn btn-sm" style="background:rgba(255,255,255,0.1);color:#fff;border:1px solid rgba(255,255,255,0.2);gap:0.4rem;display:inline-flex;align-items:center;">
            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 512 512" fill="currentColor" style="flex-shrink:0;"><path d="M256.55 8C116.52 8 8 110.34 8 248.57c0 72.3 29.71 134.78 78.07 177.94 8.35 7.51 6.63 11.86 8.05 58.23A19.92 19.92 0 0 0 122 502.31c52.91-23.3 53.59-25.14 62.56-22.7C337.85 521.8 504 423.7 504 248.57 504 110.34 396.59 8 256.55 8zm149.24 185.13l-73 115.57a37.37 37.37 0 0 1-53.91 9.93l-58.08-43.47a15 15 0 0 0-18 0l-78.37 59.44c-10.46 7.93-24.16-4.6-17.11-15.67l73-115.57a37.36 37.36 0 0 1 53.91-9.93l58.06 43.46a15 15 0 0 0 18 0l78.37-59.44c10.48-7.93 24.17 4.6 17.13 15.68z"/></svg>
            Messenger
          </a>
          <?php endif; ?>
          <?php if ($artist['instagram_url']): ?>
          <a href="<?php echo htmlspecialchars($artist['instagram_url']); ?>" target="_blank" rel="noopener" class="btn btn-sm" style="background:rgba(255,255,255,0.1);color:#fff;border:1px solid rgba(255,255,255,0.2);gap:0.4rem;"><i class="fab fa-instagram"></i>Instagram</a>
          <?php endif; ?>
          <?php if ($hasContact): ?>
          <button onclick="switchTab('about');setTimeout(function(){document.getElementById('contactSection')?.scrollIntoView({behavior:'smooth',block:'start'})},120);"
                  class="btn btn-sm btn-gold" style="gap:0.4rem;">
            <i class="fas fa-comments"></i> Contact
          </button>
          <?php endif; ?>
          <!-- Share button -->
          <button onclick="toggleArtistShare()" class="btn btn-sm" id="artistShareToggleBtn"
                  style="background:rgba(255,255,255,0.1);color:#fff;border:1px solid rgba(255,255,255,0.2);gap:0.4rem;">
            <i class="fas fa-share-nodes"></i> Share
          </button>
        </div>

        <!-- Share bar (hidden by default) -->
        <?php
        $artistUrl  = BASE_URL . 'public/artist.php?id=' . $artist['artist_id'];
        $artistShareText = '👨‍🎨 Discover ' . $artist['name'] . ', a local artist from San Juan, Batangas on Lakbay Sining — a cultural preservation platform!';
        $artistFb   = 'https://www.facebook.com/sharer/sharer.php?u=' . urlencode($artistUrl);
        $artistX    = 'https://twitter.com/intent/tweet?text=' . urlencode($artistShareText) . '&url=' . urlencode($artistUrl);
        $artistWa   = 'https://wa.me/?text=' . urlencode($artistShareText . ' ' . $artistUrl);
        ?>
        <div id="artistShareBar" style="display:none;margin-top:0.75rem;padding:0.85rem 1rem;background:rgba(0,0,0,0.25);border:1px solid rgba(200,161,101,0.3);border-radius:8px;backdrop-filter:blur(6px);">
          <div style="font-family:'Cinzel',serif;font-size:0.68rem;letter-spacing:1.5px;color:var(--gold-light,#E8C98A);margin-bottom:0.55rem;display:flex;align-items:center;gap:0.4rem;">
            <i class="fas fa-share-nodes"></i> Share This Artist Profile
          </div>
          <div style="display:flex;gap:0.45rem;flex-wrap:wrap;">
            <a href="<?php echo $artistFb; ?>" target="_blank" rel="noopener"
               style="display:inline-flex;align-items:center;gap:0.4rem;padding:0.45rem 0.85rem;border-radius:6px;font-size:0.79rem;font-weight:600;text-decoration:none;background:#1877F2;color:#fff;">
              <i class="fab fa-facebook-f"></i> Facebook
            </a>
            <a href="<?php echo $artistX; ?>" target="_blank" rel="noopener"
               style="display:inline-flex;align-items:center;gap:0.4rem;padding:0.45rem 0.85rem;border-radius:6px;font-size:0.79rem;font-weight:600;text-decoration:none;background:#000;color:#fff;">
              <i class="fab fa-x-twitter"></i> Twitter / X
            </a>
            <a href="<?php echo $artistWa; ?>" target="_blank" rel="noopener"
               style="display:inline-flex;align-items:center;gap:0.4rem;padding:0.45rem 0.85rem;border-radius:6px;font-size:0.79rem;font-weight:600;text-decoration:none;background:#25D366;color:#fff;">
              <i class="fab fa-whatsapp"></i> WhatsApp
            </a>
            <button onclick="copyArtistLink()" id="artistCopyBtn"
               style="display:inline-flex;align-items:center;gap:0.4rem;padding:0.45rem 0.85rem;border-radius:6px;font-size:0.79rem;font-weight:600;background:rgba(200,161,101,0.2);color:var(--gold-light,#E8C98A);border:1.5px solid rgba(200,161,101,0.4);cursor:pointer;">
              <i class="fas fa-link"></i> <span id="artistCopyLabel">Copy Link</span>
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Tabs -->
    <div style="display:flex;gap:0;border-top:1px solid rgba(200,161,101,0.2);margin-top:1rem;">
      <button class="artist-tab active" data-tab="artworks" style="padding:0.85rem 1.5rem;background:none;border:none;color:var(--gold-light);font-family:'Cinzel',serif;font-size:0.78rem;letter-spacing:1px;cursor:pointer;border-bottom:2px solid var(--gold);transition:all 0.2s;">ARTWORKS</button>
      <button class="artist-tab" data-tab="about" style="padding:0.85rem 1.5rem;background:none;border:none;color:rgba(255,255,255,0.5);font-family:'Cinzel',serif;font-size:0.78rem;letter-spacing:1px;cursor:pointer;border-bottom:2px solid transparent;transition:all 0.2s;">ABOUT</button>
    </div>
  </div>
</div>

<!-- Tab Content -->
<section class="vp-section">
  <div class="container">

    <!-- Artworks Tab -->
    <div id="tab-artworks">
      <?php if (!empty($artworks)): ?>
      <div class="vp-grid-4">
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
              <span class="vp-artwork-badge"><i class="fas fa-star" style="margin-right:0.2rem;"></i>Artwork of the Month</span>
            <?php endif; ?>
            <div class="vp-artwork-overlay">
              <span class="vp-artwork-overlay-btn"><i class="fas fa-eye" style="margin-right:0.35rem;"></i>View</span>
            </div>
          </div>
          <div class="vp-artwork-info">
            <div class="vp-artwork-title"><?php echo htmlspecialchars($aw['title']); ?></div>
            <div class="vp-artwork-meta">
              <?php if ($aw['category_name']): ?><span><?php echo htmlspecialchars($aw['category_name']); ?></span><?php endif; ?>
              <?php if ($aw['medium']): ?><span><?php echo htmlspecialchars($aw['medium']); ?></span><?php endif; ?>
            </div>
          </div>
        </a>
        <?php endforeach; ?>
      </div>
      <?php else: ?>
      <div class="empty-state">
        <i class="fas fa-image"></i>
        <h3>No artworks yet</h3>
        <p>This artist's approved artworks will appear here.</p>
      </div>
      <?php endif; ?>
    </div>

    <!-- About Tab -->
    <div id="tab-about" style="display:none;">
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:2rem;" class="reveal">
        <!-- Biography -->
        <div>
          <?php if ($artist['biography']): ?>
          <div class="vp-card p-card" style="margin-bottom:1.5rem;">
            <h3 style="font-family:'Cinzel',serif;font-size:0.8rem;letter-spacing:1.5px;color:var(--gold-dark);margin-bottom:1rem;"><i class="fas fa-user" style="margin-right:0.5rem;"></i>BIOGRAPHY</h3>
            <p style="font-size:0.9rem;line-height:1.8;color:var(--text-dark);"><?php echo nl2br(htmlspecialchars($artist['biography'])); ?></p>
          </div>
          <?php endif; ?>
          <!-- Artist Details -->
          <div class="vp-card p-card">
            <h3 style="font-family:'Cinzel',serif;font-size:0.8rem;letter-spacing:1.5px;color:var(--gold-dark);margin-bottom:1rem;"><i class="fas fa-info-circle" style="margin-right:0.5rem;"></i>ARTIST DETAILS</h3>
            <table class="vp-info-table">
              <?php if ($artist['specialization']): ?>
              <tr><td>Specialization</td><td><?php echo htmlspecialchars($artist['specialization']); ?></td></tr>
              <?php endif; ?>
              <?php if ($artist['years_experience']): ?>
              <tr><td>Experience</td><td><?php echo (int)$artist['years_experience']; ?> years</td></tr>
              <?php endif; ?>
              <?php if ($birthdayDisplay): ?>
              <tr>
                <td>Birthday</td>
                <td>
                  <?php if ($isBirthday): ?>
                    <span style="color:var(--gold);">🎂 <?php echo htmlspecialchars($birthdayDisplay); ?> — Today!</span>
                  <?php else: ?>
                    <?php echo htmlspecialchars($birthdayDisplay); ?>
                  <?php endif; ?>
                </td>
              </tr>
              <?php endif; ?>
              <tr><td>Artworks</td><td><?php echo $artist['approved_count'] ?? 0; ?> approved</td></tr>
              <?php if (($artist['featured_count'] ?? 0) > 0): ?>
              <tr><td>Artwork of the Month</td><td><?php echo $artist['featured_count']; ?> artwork<?php echo $artist['featured_count'] > 1 ? 's' : ''; ?></td></tr>
              <?php endif; ?>
            </table>
          </div>
        </div>
        <!-- Awards & Exhibitions -->
        <div>
          <?php if ($artist['awards']): ?>
          <div class="vp-card p-card" style="margin-bottom:1.5rem;">
            <h3 style="font-family:'Cinzel',serif;font-size:0.8rem;letter-spacing:1.5px;color:var(--gold-dark);margin-bottom:0.75rem;"><i class="fas fa-trophy" style="margin-right:0.5rem;"></i>AWARDS &amp; RECOGNITION</h3>
            <p style="font-size:0.88rem;line-height:1.75;color:var(--text-dark);"><?php echo nl2br(htmlspecialchars($artist['awards'])); ?></p>
          </div>
          <?php endif; ?>
          <?php if ($artist['exhibitions']): ?>
          <div class="vp-card p-card">
            <h3 style="font-family:'Cinzel',serif;font-size:0.8rem;letter-spacing:1.5px;color:var(--gold-dark);margin-bottom:0.75rem;"><i class="fas fa-gallery-thumbnails" style="margin-right:0.5rem;"></i>EXHIBITIONS</h3>
            <p style="font-size:0.88rem;line-height:1.75;color:var(--text-dark);"><?php echo nl2br(htmlspecialchars($artist['exhibitions'])); ?></p>
          </div>
          <?php endif; ?>
        </div>
      </div>

      <?php if ($hasContact): ?>
      <!-- Contact Section -->
      <div id="contactSection" style="scroll-margin-top:100px;" class="mt-3 reveal">
        <div class="vp-contact-section">
          <h4><i class="fas fa-comments" style="margin-right:0.5rem;"></i>Contact <?php echo htmlspecialchars($artist['name']); ?></h4>
          <p style="font-size:0.8rem;color:rgba(255,255,255,0.65);margin-bottom:0;">Choose your preferred way to reach out:</p>

          <div class="comm-section">
            <div class="comm-cards">

              <?php if ($hasFacebook): ?>
              <a href="<?php echo htmlspecialchars($artist['facebook_url']); ?>" target="_blank" rel="noopener"
                 class="comm-card fb" onclick="showArtistCopyPanel()">
                <div class="comm-icon">
                  <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 320 512" fill="currentColor"><path d="M279.14 288l14.22-92.66h-88.91v-60.13c0-25.35 12.42-50.06 52.24-50.06h40.42V6.26S260.43 0 225.36 0c-73.22 0-121.08 44.38-121.08 124.72v70.62H22.89V288h81.39v224h100.17V288z"/></svg>
                </div>
                <span class="comm-label">Facebook</span>
                <span class="comm-sub">View profile</span>
              </a>
              <?php endif; ?>

              <?php if ($hasMessenger): ?>
              <a href="<?php echo htmlspecialchars($artist['messenger_url']); ?>" target="_blank" rel="noopener"
                 class="comm-card msg" onclick="showArtistCopyPanel()">
                <div class="comm-icon">
                  <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 512 512" fill="currentColor"><path d="M256.55 8C116.52 8 8 110.34 8 248.57c0 72.3 29.71 134.78 78.07 177.94 8.35 7.51 6.63 11.86 8.05 58.23A19.92 19.92 0 0 0 122 502.31c52.91-23.3 53.59-25.14 62.56-22.7C337.85 521.8 504 423.7 504 248.57 504 110.34 396.59 8 256.55 8zm149.24 185.13l-73 115.57a37.37 37.37 0 0 1-53.91 9.93l-58.08-43.47a15 15 0 0 0-18 0l-78.37 59.44c-10.46 7.93-24.16-4.6-17.11-15.67l73-115.57a37.36 37.36 0 0 1 53.91-9.93l58.06 43.46a15 15 0 0 0 18 0l78.37-59.44c10.48-7.93 24.17 4.6 17.13 15.68z"/></svg>
                </div>
                <span class="comm-label">Messenger</span>
                <span class="comm-sub">Send a message</span>
              </a>
              <?php endif; ?>

              <?php if ($hasEmail): ?>
              <a href="<?php echo htmlspecialchars($gmailHref); ?>" target="_blank" rel="noopener"
                 class="comm-card gmail">
                <div class="comm-icon"><i class="fas fa-envelope"></i></div>
                <span class="comm-label">Gmail</span>
                <span class="comm-sub">Send email</span>
              </a>
              <?php endif; ?>

              <?php if ($hasPhone): ?>
              <a href="<?php echo htmlspecialchars($telHref); ?>" class="comm-card phone"
                 onclick="showArtistPhonePanel()">
                <div class="comm-icon"><i class="fas fa-phone"></i></div>
                <span class="comm-label">Call / SMS</span>
                <span class="comm-sub"><?php echo htmlspecialchars($phone); ?></span>
              </a>
              <?php endif; ?>

            </div>

            <?php if ($hasFacebook || $hasMessenger): ?>
            <div class="comm-copy-panel" id="artistCopyPanel" hidden>
              <div class="comm-copy-title"><i class="fas fa-copy" style="margin-right:0.4rem;"></i>Copy this message to send:</div>
              <div class="comm-copy-text" id="artistCopyText"><?php echo htmlspecialchars($copyMsg); ?></div>
              <div style="display:flex;align-items:center;gap:0.75rem;">
                <button class="btn btn-sm btn-gold" onclick="doArtistCopy()"><i class="fas fa-clipboard" style="margin-right:0.35rem;"></i>Copy Message</button>
                <span class="comm-copy-confirm" id="artistCopyConfirm">✓ Copied!</span>
              </div>
            </div>
            <?php endif; ?>

            <?php if ($hasPhone): ?>
            <div class="comm-phone-panel" id="artistPhonePanel" hidden>
              <div class="comm-copy-title" style="color:rgba(37,211,102,0.9);"><i class="fas fa-phone" style="margin-right:0.4rem;"></i>Contact Number</div>
              <div class="comm-phone-number"><?php echo htmlspecialchars($phone); ?></div>
              <div class="comm-phone-actions">
                <a href="<?php echo htmlspecialchars($telHref); ?>" class="btn btn-sm" style="background:#25D366;color:#fff;"><i class="fas fa-phone" style="margin-right:0.35rem;"></i>Call</a>
                <?php if ($smsHref): ?>
                <a href="<?php echo htmlspecialchars($smsHref); ?>" class="btn btn-sm" style="background:rgba(255,255,255,0.15);color:#fff;border:1px solid rgba(255,255,255,0.25);"><i class="fas fa-comment-sms" style="margin-right:0.35rem;"></i>Send SMS</a>
                <?php endif; ?>
              </div>
            </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <?php endif; ?>
    </div>

  </div>
</section>

<?php require_once __DIR__ . '/footer.php'; ?>

<script>
// Share toggle + copy link
function toggleArtistShare() {
  var bar = document.getElementById('artistShareBar');
  if (!bar) return;
  var opening = bar.style.display === 'none';
  bar.style.display = opening ? 'block' : 'none';
}
function copyArtistLink() {
  var url = <?php echo json_encode($artistUrl); ?>;
  var btn = document.getElementById('artistCopyBtn');
  var lbl = document.getElementById('artistCopyLabel');
  function onCopied() {
    if (btn) { btn.style.background='#2d8a4e'; btn.style.color='#fff'; btn.style.borderColor='#2d8a4e'; }
    if (lbl) lbl.textContent = '✓ Copied!';
    setTimeout(function(){
      if (btn) { btn.style.background='rgba(200,161,101,0.2)'; btn.style.color='var(--gold-light,#E8C98A)'; btn.style.borderColor='rgba(200,161,101,0.4)'; }
      if (lbl) lbl.textContent = 'Copy Link';
    }, 2200);
  }
  if (navigator.clipboard) {
    navigator.clipboard.writeText(url).then(onCopied).catch(function(){
      var ta=document.createElement('textarea'); ta.value=url; ta.style.cssText='position:fixed;opacity:0;'; document.body.appendChild(ta); ta.select(); document.execCommand('copy'); document.body.removeChild(ta); onCopied();
    });
  } else {
    var ta=document.createElement('textarea'); ta.value=url; ta.style.cssText='position:fixed;opacity:0;'; document.body.appendChild(ta); ta.select(); document.execCommand('copy'); document.body.removeChild(ta); onCopied();
  }
}

// Tab switching
function switchTab(tabName) {
  document.querySelectorAll('.artist-tab').forEach(function(t){
    var active = t.dataset.tab === tabName;
    t.classList.toggle('active', active);
    t.style.color = active ? 'var(--gold-light)' : 'rgba(255,255,255,0.5)';
    t.style.borderBottom = active ? '2px solid var(--gold)' : '2px solid transparent';
  });
  document.querySelectorAll('[id^="tab-"]').forEach(function(p){ p.style.display='none'; });
  var target = document.getElementById('tab-'+tabName);
  if (target) target.style.display = '';
}

document.querySelectorAll('.artist-tab').forEach(function(btn){
  btn.addEventListener('click', function(){ switchTab(this.dataset.tab); });
});

// Communication helpers
function showArtistCopyPanel() {
  var p = document.getElementById('artistCopyPanel');
  if (p) { p.hidden = false; p.scrollIntoView({behavior:'smooth',block:'nearest'}); }
}
function showArtistPhonePanel() {
  var p = document.getElementById('artistPhonePanel');
  if (p) { p.hidden = false; p.scrollIntoView({behavior:'smooth',block:'nearest'}); }
}
function doArtistCopy() {
  var text = (document.getElementById('artistCopyText') || {}).innerText || '';
  if (navigator.clipboard) {
    navigator.clipboard.writeText(text).then(showArtistConfirm).catch(function(){ fallbackCopy(text, showArtistConfirm); });
  } else { fallbackCopy(text, showArtistConfirm); }
}
function showArtistConfirm() {
  var el = document.getElementById('artistCopyConfirm');
  if (!el) return;
  el.classList.add('visible');
  setTimeout(function(){ el.classList.remove('visible'); }, 2500);
}
function fallbackCopy(text, cb) {
  var ta = document.createElement('textarea');
  ta.value = text; ta.style.cssText='position:fixed;opacity:0;top:0;left:0;';
  document.body.appendChild(ta); ta.select(); document.execCommand('copy');
  document.body.removeChild(ta); if (cb) cb();
}
</script>

<?php if ($isBirthday): ?>
<!-- ══ BIRTHDAY CELEBRATION ══ -->
<style>
#bdayBanner {
  position:fixed; bottom:2rem; left:50%; transform:translateX(-50%);
  z-index:9999;
  background:linear-gradient(135deg,#2D0C08 0%,#1a0a05 100%);
  border:2px solid var(--gold,#C8A165);
  border-radius:1.2rem;
  padding:1.1rem 2rem;
  display:flex; align-items:center; gap:1rem;
  box-shadow:0 8px 40px rgba(0,0,0,.55), 0 0 0 1px rgba(200,161,101,.2);
  animation:bdaySlideUp .6s cubic-bezier(.22,1,.36,1) both;
  max-width:min(90vw,480px);
}
@keyframes bdaySlideUp {
  from { opacity:0; transform:translateX(-50%) translateY(40px); }
  to   { opacity:1; transform:translateX(-50%) translateY(0); }
}
#bdayBanner .bday-emoji { font-size:2.2rem; line-height:1; flex-shrink:0; }
#bdayBanner .bday-text  { flex:1; }
#bdayBanner .bday-title {
  font-family:'Cinzel',serif; font-size:1rem; letter-spacing:.08em;
  color:var(--gold,#C8A165); margin:0 0 .15rem;
}
#bdayBanner .bday-sub {
  font-size:.8rem; color:rgba(255,255,255,.7); margin:0;
}
#bdayBanner .bday-close {
  background:none; border:none; color:rgba(255,255,255,.4);
  font-size:1.1rem; cursor:pointer; padding:.2rem; flex-shrink:0;
  transition:color .2s;
}
#bdayBanner .bday-close:hover { color:#fff; }

/* Confetti canvas */
#bdayCanvas {
  position:fixed; top:0; right:0; bottom:0; left:0; pointer-events:none; z-index:9998;
}
</style>

<canvas id="bdayCanvas"></canvas>
<div id="bdayBanner" role="status" aria-live="polite">
  <div class="bday-emoji">🎂</div>
  <div class="bday-text">
    <p class="bday-title">Happy Birthday, <?php echo htmlspecialchars($artist['name']); ?>! 🎉</p>
    <p class="bday-sub">Wishing you a wonderful day full of creativity and joy!</p>
  </div>
  <button class="bday-close" onclick="closeBday()" aria-label="Close">✕</button>
</div>

<script>
/* ── Confetti engine ── */
(function(){
  var C = document.getElementById('bdayCanvas');
  if (!C) return;
  var ctx = C.getContext('2d');
  var W, H, pieces = [];
  var colors = ['#C8A165','#E8C98A','#fff','#f7c948','#ff7eb3','#a78bfa','#34d399','#f97316'];

  function resize(){ W = C.width = window.innerWidth; H = C.height = window.innerHeight; }
  resize();
  window.addEventListener('resize', resize);

  function Piece(){
    this.x   = Math.random() * W;
    this.y   = Math.random() * -H;
    this.w   = Math.random() * 10 + 5;
    this.h   = Math.random() * 5  + 3;
    this.color = colors[Math.floor(Math.random() * colors.length)];
    this.angle = Math.random() * Math.PI * 2;
    this.spin  = (Math.random() - .5) * .18;
    this.vx    = (Math.random() - .5) * 2.5;
    this.vy    = Math.random() * 2.5 + 1.5;
    this.alpha = 1;
  }
  Piece.prototype.update = function(){
    this.x += this.vx; this.y += this.vy;
    this.angle += this.spin;
    if (this.y > H * .7) this.alpha -= .015;
  };
  Piece.prototype.draw = function(){
    ctx.save();
    ctx.globalAlpha = Math.max(0, this.alpha);
    ctx.translate(this.x, this.y);
    ctx.rotate(this.angle);
    ctx.fillStyle = this.color;
    ctx.fillRect(-this.w/2, -this.h/2, this.w, this.h);
    ctx.restore();
  };

  var active = true;
  var spawned = 0;
  var MAX = 200;

  function loop(){
    if (!active) return;
    ctx.clearRect(0,0,W,H);
    if (spawned < MAX) { pieces.push(new Piece()); pieces.push(new Piece()); spawned+=2; }
    pieces = pieces.filter(function(p){ return p.alpha > 0; });
    pieces.forEach(function(p){ p.update(); p.draw(); });
    if (pieces.length === 0 && spawned >= MAX) { active = false; C.style.display='none'; return; }
    requestAnimationFrame(loop);
  }
  loop();

  window._stopBdayConfetti = function(){ active = false; ctx.clearRect(0,0,W,H); };
})();

function closeBday(){
  document.getElementById('bdayBanner').style.display = 'none';
  if (window._stopBdayConfetti) _stopBdayConfetti();
}
// Auto-hide after 12 seconds
setTimeout(function(){
  var b = document.getElementById('bdayBanner');
  if (b) b.style.animation = 'bdaySlideUp .4s reverse forwards';
  setTimeout(function(){ if(b) b.style.display='none'; }, 400);
  if (window._stopBdayConfetti) _stopBdayConfetti();
}, 12000);
</script>
<?php endif; ?>
