<?php
/**
 * Cultural Events — Visitor Portal
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../models/VisitorPortal.php';

$vp = new VisitorPortal();

// ── Handle visitor experience submission ────────────────────────────────────
$submitError   = null;
$submitSuccess = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'submit_experience') {
    $evIdPost    = (int)($_POST['event_id']    ?? 0);
    $displayName = trim($_POST['display_name'] ?? '');
    $fullName    = trim($_POST['full_name']    ?? '');
    $caption     = trim($_POST['caption']      ?? '');

    if (!$evIdPost || !$displayName || !$caption) {
        $submitError = 'Display name and caption are required.';
    } else {
        try {
            $experienceId = $vp->submitVisitorExperience($evIdPost, $displayName, $fullName, $caption);

            if (!empty($_FILES['photos']['name'][0])) {
                $allowedTypes = ['image/jpeg','image/png','image/gif','image/webp'];
                $maxSize      = 5 * 1024 * 1024;
                $uploadDir    = __DIR__ . '/../assets/uploads/experiences/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                $photoCount = min(3, count($_FILES['photos']['name']));
                for ($i = 0; $i < $photoCount; $i++) {
                    if ($_FILES['photos']['error'][$i] !== UPLOAD_ERR_OK) continue;
                    if ($_FILES['photos']['size'][$i]  > $maxSize)        continue;
                    $mime = mime_content_type($_FILES['photos']['tmp_name'][$i]);
                    if (!in_array($mime, $allowedTypes))                  continue;
                    $ext  = strtolower(pathinfo($_FILES['photos']['name'][$i], PATHINFO_EXTENSION));
                    $file = 'exp_' . uniqid() . '.' . $ext;
                    if (move_uploaded_file($_FILES['photos']['tmp_name'][$i], $uploadDir . $file)) {
                        $vp->addExperiencePhoto($experienceId, 'assets/uploads/experiences/' . $file, $i);
                    }
                }
            }

            header('Location: events.php?id=' . $evIdPost . '&submitted=1#vexp-section');
            exit;
        } catch (Exception $e) {
            $submitError = 'Submission failed. Please try again.';
        }
    }
}

// ── Page data ───────────────────────────────────────────────────────────────
$page = max(1, (int)($_GET['page'] ?? 1));

$singleId = (int)($_GET['id'] ?? 0);
$single   = null;
$teasers  = [];
$experiences = [];
$expCount = 0;

if ($singleId) {
    $single = $vp->getEventDetail($singleId);
    if ($single) {
        $teasers     = $vp->getEventTeasers($singleId);
        $experiences = $vp->getEventExperiences($singleId, 12);
        $expCount    = $vp->countEventExperiences($singleId);
    }
}

$result     = $vp->getAllEvents($page, 9);
$events     = $result['events'];
$totalPages = $result['total_pages'];

$pageTitle = $single ? $single['event_name'] : 'Cultural Events';
require_once __DIR__ . '/header.php';

if ($singleId && $single) {
    try {
        if (class_exists('VisitorTracker')) {
            VisitorTracker::track('Event: ' . ($single['event_name'] ?? ''), 'event_view', $singleId);
        }
    } catch (Exception $e) {}
}
?>

<div class="vp-page-hero">
  <div class="container vp-page-hero-content">
    <div class="vp-breadcrumb">
      <a href="<?php echo BASE_URL; ?>">Home</a>
      <i class="fas fa-chevron-right"></i>
      <?php if ($single): ?>
      <a href="events.php">Events</a>
      <i class="fas fa-chevron-right"></i>
      <span><?php echo htmlspecialchars($single['event_name']); ?></span>
      <?php else: ?>
      <span>Events</span>
      <?php endif; ?>
    </div>
    <h1><?php echo $single ? htmlspecialchars($single['event_name']) : 'Cultural Events'; ?></h1>
    <?php if (!$single): ?><p>Discover upcoming cultural events and exhibitions in San Juan, Batangas</p><?php endif; ?>
  </div>
</div>

<section class="vp-section">
  <div class="container">

    <?php if ($single): ?>
    <!-- ── Single Event Detail ───────────────────────────────────────────── -->

    <?php if (isset($_GET['submitted'])): ?>
    <div class="vexp-submit-alert" style="background:rgba(76,175,80,0.1);border:1.5px solid rgba(76,175,80,0.35);border-radius:var(--radius);padding:1rem 1.25rem;margin-bottom:2rem;display:flex;align-items:center;gap:0.75rem;">
      <i class="fas fa-circle-check" style="color:#4CAF50;font-size:1.2rem;"></i>
      <div>
        <strong style="color:#2E7D32;font-family:'Cinzel',serif;font-size:0.85rem;">Thank you for sharing!</strong>
        <p style="font-size:0.82rem;color:var(--text-muted);margin:0.2rem 0 0;">Your experience has been submitted for review and will appear once approved.</p>
      </div>
    </div>
    <?php endif; ?>

    <!-- Banner + Details -->
    <div style="display:grid;grid-template-columns:1fr 340px;gap:2.5rem;align-items:start;" class="reveal evt-detail-grid">
      <div>
        <?php if ($single['image_url']): ?>
        <div style="border-radius:var(--radius-lg);overflow:hidden;margin-bottom:2rem;max-height:440px;">
          <img src="<?php echo BASE_URL.htmlspecialchars($single['image_url']); ?>"
               alt="<?php echo htmlspecialchars($single['event_name']); ?>"
               style="width:100%;object-fit:cover;max-height:440px;">
        </div>
        <?php endif; ?>
        <h2 style="font-family:'Playfair Display',serif;font-size:1.8rem;color:var(--text-dark);margin-bottom:1rem;"><?php echo htmlspecialchars($single['event_name']); ?></h2>
        <?php if ($single['description']): ?>
        <p style="font-size:0.95rem;line-height:1.85;color:var(--text-dark);"><?php echo nl2br(htmlspecialchars($single['description'])); ?></p>
        <?php endif; ?>
      </div>

      <div style="position:sticky;top:1.5rem;">
        <div class="vp-card p-card">
          <h4 style="font-family:'Cinzel',serif;font-size:0.8rem;letter-spacing:1.8px;color:var(--gold-dark);margin-bottom:1.25rem;padding-bottom:0.65rem;border-bottom:2px solid var(--gold-dark);">
            <i class="fas fa-circle-info" style="margin-right:0.4rem;"></i>EVENT DETAILS
          </h4>
          <div style="display:flex;flex-direction:column;gap:0;">
            <!-- Date -->
            <div style="display:flex;align-items:flex-start;gap:0.75rem;padding:0.7rem 0;border-bottom:1px solid var(--border);">
              <i class="fas fa-calendar-day" style="color:var(--gold);font-size:0.85rem;margin-top:0.15rem;width:16px;text-align:center;flex-shrink:0;"></i>
              <div>
                <div style="font-family:'Cinzel',serif;font-size:0.68rem;letter-spacing:0.8px;color:var(--text-muted);margin-bottom:0.2rem;">DATE</div>
                <div style="font-size:0.88rem;font-weight:700;color:var(--text-dark);"><?php echo date('F j, Y', strtotime($single['event_date'])); ?></div>
              </div>
            </div>
            <?php if ($single['event_end_date']): ?>
            <!-- End Date -->
            <div style="display:flex;align-items:flex-start;gap:0.75rem;padding:0.7rem 0;border-bottom:1px solid var(--border);">
              <i class="fas fa-calendar-check" style="color:var(--gold);font-size:0.85rem;margin-top:0.15rem;width:16px;text-align:center;flex-shrink:0;"></i>
              <div>
                <div style="font-family:'Cinzel',serif;font-size:0.68rem;letter-spacing:0.8px;color:var(--text-muted);margin-bottom:0.2rem;">END DATE</div>
                <div style="font-size:0.88rem;font-weight:700;color:var(--text-dark);"><?php echo date('F j, Y', strtotime($single['event_end_date'])); ?></div>
              </div>
            </div>
            <?php endif; ?>
            <?php if ($single['venue']): ?>
            <!-- Venue -->
            <div style="display:flex;align-items:flex-start;gap:0.75rem;padding:0.7rem 0;border-bottom:1px solid var(--border);">
              <i class="fas fa-location-dot" style="color:var(--gold);font-size:0.85rem;margin-top:0.15rem;width:16px;text-align:center;flex-shrink:0;"></i>
              <div>
                <div style="font-family:'Cinzel',serif;font-size:0.68rem;letter-spacing:0.8px;color:var(--text-muted);margin-bottom:0.2rem;">VENUE</div>
                <div style="font-size:0.88rem;font-weight:700;color:var(--text-dark);"><?php echo htmlspecialchars($single['venue']); ?></div>
              </div>
            </div>
            <?php endif; ?>
            <!-- Status -->
            <div style="display:flex;align-items:flex-start;gap:0.75rem;padding:0.7rem 0;border-bottom:1px solid var(--border);">
              <i class="fas fa-circle-dot" style="color:var(--gold);font-size:0.85rem;margin-top:0.15rem;width:16px;text-align:center;flex-shrink:0;"></i>
              <div>
                <div style="font-family:'Cinzel',serif;font-size:0.68rem;letter-spacing:0.8px;color:var(--text-muted);margin-bottom:0.2rem;">STATUS</div>
                <span class="vp-event-status status-<?php echo strtolower($single['status']); ?>"><?php echo htmlspecialchars($single['status']); ?></span>
              </div>
            </div>
            <?php if ($single['max_registrations']): ?>
            <!-- Slots -->
            <div style="display:flex;align-items:flex-start;gap:0.75rem;padding:0.7rem 0;border-bottom:1px solid var(--border);">
              <i class="fas fa-ticket" style="color:var(--gold);font-size:0.85rem;margin-top:0.15rem;width:16px;text-align:center;flex-shrink:0;"></i>
              <div>
                <div style="font-family:'Cinzel',serif;font-size:0.68rem;letter-spacing:0.8px;color:var(--text-muted);margin-bottom:0.2rem;">SLOTS</div>
                <div style="font-size:0.88rem;font-weight:700;color:var(--text-dark);"><?php echo $single['current_registrations']??0; ?> / <?php echo $single['max_registrations']; ?> registered</div>
              </div>
            </div>
            <?php endif; ?>
            <?php if ($single['organizer']): ?>
            <!-- Organizer -->
            <div style="display:flex;align-items:flex-start;gap:0.75rem;padding:0.7rem 0;">
              <i class="fas fa-user-tie" style="color:var(--gold);font-size:0.85rem;margin-top:0.15rem;width:16px;text-align:center;flex-shrink:0;"></i>
              <div>
                <div style="font-family:'Cinzel',serif;font-size:0.68rem;letter-spacing:0.8px;color:var(--text-muted);margin-bottom:0.2rem;">ORGANIZER</div>
                <div style="font-size:0.88rem;font-weight:700;color:var(--text-dark);"><?php echo htmlspecialchars($single['organizer']); ?></div>
              </div>
            </div>
            <?php endif; ?>
          </div>

          <div style="margin-top:1.25rem;display:flex;flex-direction:column;gap:0.6rem;">

            <?php if (in_array($single['status'], ['Published','Ongoing'])): ?>
            <!-- Artist registration call-to-action -->
            <div style="background:linear-gradient(135deg,rgba(200,161,101,0.12),rgba(92,64,51,0.08));border:1.5px solid rgba(200,161,101,0.4);border-radius:var(--radius);padding:0.9rem 1rem;text-align:center;">
              <i class="fas fa-palette" style="color:var(--gold-dark);font-size:1.1rem;display:block;margin-bottom:0.4rem;"></i>
              <p style="font-family:'Cinzel',serif;font-size:0.68rem;letter-spacing:0.8px;color:var(--wood-dark);margin:0 0 0.5rem;font-weight:600;">ARTIST PARTICIPATION</p>
              <p style="font-size:0.75rem;color:var(--text-muted);margin:0 0 0.75rem;line-height:1.5;">Are you an artist? Join our community and be part of this event.</p>
              <a href="<?php echo BASE_URL; ?>register.php" class="btn btn-gold btn-sm btn-block" style="font-size:0.75rem;">
                <i class="fas fa-user-plus"></i> Be Part of the Story!
              </a>
            </div>
            <?php endif; ?>

            <?php if (!empty($single['venue'])): ?>
            <a href="https://www.google.com/maps/search/?api=1&query=<?php echo rawurlencode($single['venue'] . ', San Juan, Batangas'); ?>"
               target="_blank" rel="noopener"
               class="btn btn-block"
               style="background:linear-gradient(135deg,#1a73e8,#0d5bba);color:#fff;border:none;font-weight:700;font-size:0.82rem;display:flex;align-items:center;justify-content:center;gap:0.5rem;padding:0.7rem 1rem;border-radius:var(--radius);text-decoration:none;transition:opacity 0.2s;" onmouseover="this.style.opacity='0.88'" onmouseout="this.style.opacity='1'">
              <i class="fas fa-map-location-dot"></i> View Location on Map
            </a>
            <?php endif; ?>
            <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode('http://'.$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI']); ?>" target="_blank" rel="noopener"
               class="btn btn-outline-brown btn-block btn-sm">
              <i class="fab fa-facebook-f"></i> Share Event
            </a>
            <a href="events.php" class="btn btn-outline-brown btn-sm btn-block"><i class="fas fa-arrow-left"></i> All Events</a>
          </div>
        </div>
      </div>
    </div>

    <?php if (!empty($teasers)): ?>
    <!-- ── Artwork Preview / Teaser Gallery ─────────────────────────────── -->
    <div style="margin-top:4rem;" class="reveal">
      <div class="vp-section-eyebrow">What to Expect</div>
      <h2 class="vp-section-title">Artwork Preview</h2>
      <p style="font-size:0.9rem;color:var(--text-muted);margin-bottom:2rem;">A glimpse of the artworks and creations you'll discover at this event.</p>
      <div class="evt-teaser-grid">
        <?php foreach ($teasers as $t): ?>
        <div class="evt-teaser-card">
          <div class="evt-teaser-img">
            <img src="<?php echo BASE_URL.htmlspecialchars($t['image_url']); ?>"
                 alt="<?php echo htmlspecialchars($t['artwork_title'] ?? 'Teaser artwork'); ?>"
                 onclick="openTeaserLightbox('<?php echo addslashes(BASE_URL.htmlspecialchars($t['image_url'])); ?>','<?php echo addslashes(htmlspecialchars($t['artwork_title']??'')); ?>','<?php echo addslashes(htmlspecialchars($t['artist_name']??'')); ?>')">
          </div>
          <div class="evt-teaser-info">
            <?php if ($t['artwork_title']): ?>
            <div class="evt-teaser-title"><?php echo htmlspecialchars($t['artwork_title']); ?></div>
            <?php endif; ?>
            <?php if ($t['artist_name']): ?>
            <div class="evt-teaser-artist"><i class="fas fa-palette fa-xs"></i> <?php echo htmlspecialchars($t['artist_name']); ?></div>
            <?php endif; ?>
            <?php if ($t['teaser_description']): ?>
            <div class="evt-teaser-desc"><?php echo htmlspecialchars($t['teaser_description']); ?></div>
            <?php endif; ?>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- ── Visitor Experiences ───────────────────────────────────────────── -->
    <div id="vexp-section" style="margin-top:4rem;" class="reveal">
      <div class="vp-section-eyebrow">Community</div>
      <h2 class="vp-section-title">Visitor Experiences</h2>
      <p style="font-size:0.9rem;color:var(--text-muted);margin-bottom:2rem;">Stories and memories shared by those who attended. Be part of the conversation.</p>

      <?php if (!empty($experiences)): ?>
      <div class="vexp-grid">
        <?php foreach ($experiences as $exp):
          $photos = $exp['photo_urls'] ? array_filter(explode('||', $exp['photo_urls'])) : [];
          $pCount = count($photos);
        ?>
        <div class="vexp-card">
          <?php if ($pCount > 0): ?>
          <div class="vexp-photos count-<?php echo min(3,$pCount); ?>">
            <?php foreach (array_slice($photos,0,3) as $idx => $ph): ?>
            <div class="vexp-photo photo-<?php echo $idx; ?>" onclick="openExpLightbox('<?php echo addslashes(BASE_URL.htmlspecialchars($ph)); ?>')">
              <img src="<?php echo BASE_URL.htmlspecialchars($ph); ?>" alt="Experience photo" loading="lazy">
            </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
          <div class="vexp-body">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:0.5rem;">
              <div class="vexp-name"><?php echo htmlspecialchars($exp['display_name']); ?></div>
              <div class="vexp-date"><?php echo date('M j, Y', strtotime($exp['submitted_at'])); ?></div>
            </div>
            <?php if ($exp['caption']): ?>
            <div class="vexp-caption"><?php echo nl2br(htmlspecialchars($exp['caption'])); ?></div>
            <?php endif; ?>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php else: ?>
      <div style="text-align:center;padding:3rem 1rem;background:var(--warm-white);border-radius:var(--radius-lg);border:1.5px dashed var(--border);">
        <i class="fas fa-camera-retro" style="font-size:2.5rem;color:var(--border);display:block;margin-bottom:1rem;"></i>
        <p style="font-family:'Playfair Display',serif;font-size:1.1rem;color:var(--text-muted);margin:0 0 0.5rem;">No experiences shared yet.</p>
        <p style="font-size:0.82rem;color:var(--text-muted);">Be the first to share your story!</p>
      </div>
      <?php endif; ?>
    </div>

    <!-- ── Submit Experience Form ────────────────────────────────────────── -->
    <div style="margin-top:3rem;" class="reveal">
      <div class="vexp-form">
        <div style="display:flex;align-items:center;gap:0.75rem;margin-bottom:1.5rem;">
          <div style="width:42px;height:42px;border-radius:50%;background:linear-gradient(135deg,var(--wood-dark),var(--gold));display:flex;align-items:center;justify-content:center;flex-shrink:0;">
            <i class="fas fa-pen-nib" style="color:#fff;font-size:1rem;"></i>
          </div>
          <div>
            <h3 style="font-family:'Playfair Display',serif;font-size:1.2rem;color:var(--text-dark);margin:0;">Share Your Experience</h3>
            <p style="font-size:0.78rem;color:var(--text-muted);margin:0.2rem 0 0;">No account needed — your story will appear after a brief review.</p>
          </div>
        </div>

        <?php if ($submitError): ?>
        <div style="background:rgba(220,53,69,0.1);border:1.5px solid rgba(220,53,69,0.3);border-radius:var(--radius);padding:0.75rem 1rem;margin-bottom:1rem;font-size:0.82rem;color:#dc3545;">
          <i class="fas fa-circle-exclamation" style="margin-right:0.4rem;"></i><?php echo htmlspecialchars($submitError); ?>
        </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" action="events.php#vexp-section">
          <input type="hidden" name="action"   value="submit_experience">
          <input type="hidden" name="event_id" value="<?php echo $singleId; ?>">

          <div class="vexp-names-row">
            <div class="form-group">
              <label class="vexp-form-label">Display Name <span style="color:#c0392b;">*</span></label>
              <input type="text" name="display_name" class="form-control"
                     placeholder="e.g. Maria G." maxlength="150" required
                     value="<?php echo htmlspecialchars($_POST['display_name'] ?? ''); ?>">
              <div class="form-hint">This name appears publicly</div>
            </div>
            <div class="form-group">
              <label class="vexp-form-label">Full Name <span style="font-weight:400;color:var(--text-muted);">(optional)</span></label>
              <input type="text" name="full_name" class="form-control"
                     placeholder="Your full name" maxlength="255"
                     value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>">
              <div class="form-hint">Kept private, not displayed</div>
            </div>
          </div>

          <div class="form-group">
            <label class="vexp-form-label">Your Experience <span style="color:#c0392b;">*</span></label>
            <textarea name="caption" class="form-control" rows="5" required maxlength="1000"
                      placeholder="Share what you saw, felt, or loved about this event..."><?php echo htmlspecialchars($_POST['caption'] ?? ''); ?></textarea>
          </div>

          <div class="form-group">
            <label class="vexp-form-label">Photos <span style="font-weight:400;color:var(--text-muted);">(up to 3, optional)</span></label>
            <div class="vexp-photo-upload" onclick="document.getElementById('expPhotos').click()">
              <i class="fas fa-cloud-arrow-up" style="font-size:1.6rem;color:var(--gold);display:block;margin-bottom:0.45rem;"></i>
              <p style="font-size:0.84rem;color:var(--text-dark);margin:0;font-weight:600;">Click to upload photos</p>
              <p style="font-size:0.73rem;color:var(--text-muted);margin:0.25rem 0 0;">JPG, PNG, WEBP &mdash; max 5 MB each</p>
            </div>
            <input type="file" id="expPhotos" name="photos[]" multiple accept="image/*" style="display:none" onchange="previewExpPhotos(this)">
            <div id="expPhotoPreview" style="display:flex;gap:0.6rem;margin-top:0.85rem;flex-wrap:wrap;"></div>
          </div>

          <button type="submit" class="btn btn-gold btn-block" style="font-size:0.9rem;padding:0.85rem;">
            <i class="fas fa-paper-plane"></i> Submit Experience
          </button>
          <p style="text-align:center;font-size:0.72rem;color:var(--text-muted);margin:0.8rem 0 0;line-height:1.5;">
            <i class="fas fa-shield-halved fa-xs"></i> Submissions are reviewed before appearing publicly.
          </p>
        </form>
      </div>
    </div>

    <hr style="border:none;border-top:1px solid var(--border);margin:4rem 0;">
    <div class="vp-section-eyebrow" style="margin-bottom:1rem;">More Events</div>
    <?php endif; ?>

    <!-- ── Events Grid ─────────────────────────────────────────────────── -->
    <?php if (!empty($events)): ?>
    <div class="vp-grid-3">
      <?php foreach ($events as $ev): ?>
      <div class="vp-card reveal" style="overflow:hidden;display:flex;flex-direction:column;">
        <a href="events.php?id=<?php echo $ev['event_id']; ?>" style="display:block;text-decoration:none;flex:1;">
          <?php if ($ev['image_url']): ?>
          <div style="height:160px;overflow:hidden;">
            <img src="<?php echo BASE_URL.htmlspecialchars($ev['image_url']); ?>" alt="" style="width:100%;height:160px;object-fit:cover;transition:transform 0.4s;" onmouseover="this.style.transform='scale(1.05)'" onmouseout="this.style.transform=''">
          </div>
          <?php else: ?>
          <div style="height:90px;background:linear-gradient(135deg,var(--wood-dark),var(--wood-medium));display:flex;align-items:center;justify-content:center;">
            <i class="fas fa-clipboard-check" style="font-size:2rem;color:var(--gold-light);opacity:0.6;"></i>
          </div>
          <?php endif; ?>
          <div style="padding:1.25rem 1.25rem 0.75rem;">
            <div style="display:flex;align-items:center;gap:0.75rem;margin-bottom:0.75rem;">
              <div style="background:linear-gradient(135deg,var(--wood-dark),var(--wood-medium));color:#fff;border-radius:0.4rem;padding:0.4rem 0.65rem;text-align:center;flex-shrink:0;">
                <div style="font-family:'Cinzel',serif;font-size:1.2rem;font-weight:700;line-height:1;"><?php echo date('d',strtotime($ev['event_date'])); ?></div>
                <div style="font-size:0.78rem;letter-spacing:1.5px;color:var(--gold-light);"><?php echo strtoupper(date('M',strtotime($ev['event_date']))); ?></div>
              </div>
              <div style="flex:1;min-width:0;">
                <div style="font-family:'Playfair Display',serif;font-size:0.95rem;color:var(--text-dark);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?php echo htmlspecialchars($ev['event_name']); ?></div>
                <?php if ($ev['venue']): ?>
                <div style="font-size:0.75rem;color:var(--text-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                  <i class="fas fa-location-dot fa-xs" style="margin-right:0.2rem;"></i><?php echo htmlspecialchars($ev['venue']); ?>
                </div>
                <?php endif; ?>
              </div>
            </div>
            <?php if ($ev['description']): ?>
            <p style="font-size:0.8rem;color:var(--text-muted);line-height:1.6;"><?php echo htmlspecialchars(mb_strimwidth($ev['description'],0,100,'…')); ?></p>
            <?php endif; ?>
            <div style="margin-top:0.75rem;display:flex;align-items:center;justify-content:space-between;">
              <span class="vp-event-status status-<?php echo strtolower($ev['status']); ?>"><?php echo htmlspecialchars($ev['status']); ?></span>
              <?php if ($ev['max_registrations']): ?>
              <span style="font-size:0.72rem;color:var(--text-muted);">
                <i class="fas fa-users fa-xs" style="margin-right:0.2rem;"></i><?php echo $ev['current_registrations']??0; ?>/<?php echo $ev['max_registrations']; ?>
              </span>
              <?php endif; ?>
            </div>
          </div>
        </a>
        <?php if (!empty($ev['venue'])): ?>
        <div style="padding:0 1.25rem 1.25rem;">
          <a href="https://www.google.com/maps/search/?api=1&query=<?php echo rawurlencode($ev['venue'] . ', San Juan, Batangas'); ?>"
             target="_blank" rel="noopener"
             style="display:flex;align-items:center;justify-content:center;gap:0.45rem;width:100%;padding:0.5rem 0.75rem;border-radius:var(--radius);background:rgba(26,115,232,0.08);color:#1a73e8;border:1.5px solid rgba(26,115,232,0.25);font-size:0.78rem;font-weight:700;text-decoration:none;transition:background 0.15s,border-color 0.15s;" onmouseover="this.style.background='rgba(26,115,232,0.16)';this.style.borderColor='rgba(26,115,232,0.5)'" onmouseout="this.style.background='rgba(26,115,232,0.08)';this.style.borderColor='rgba(26,115,232,0.25)'">
            <i class="fas fa-map-location-dot"></i> View on Map
          </a>
        </div>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>

    <?php if ($totalPages > 1): ?>
    <nav class="vp-pagination" aria-label="Events pages">
      <a href="?page=<?php echo max(1,$page-1); ?>" class="vp-page-btn <?php echo $page<=1?'disabled':''; ?>"><i class="fas fa-chevron-left"></i></a>
      <?php for ($p=max(1,$page-2); $p<=min($totalPages,$page+2); $p++): ?>
      <a href="?page=<?php echo $p; ?>" class="vp-page-btn <?php echo $p===$page?'active':''; ?>"><?php echo $p; ?></a>
      <?php endfor; ?>
      <a href="?page=<?php echo min($totalPages,$page+1); ?>" class="vp-page-btn <?php echo $page>=$totalPages?'disabled':''; ?>"><i class="fas fa-chevron-right"></i></a>
    </nav>
    <?php endif; ?>

    <?php else: ?>
    <div class="empty-state">
      <i class="fas fa-calendar-xmark"></i>
      <h3>No events found</h3>
      <p>Check back soon for upcoming cultural events and exhibitions.</p>
    </div>
    <?php endif; ?>

  </div>
</section>

<!-- ── Teaser Lightbox ─────────────────────────────────────────────────────── -->
<div id="teaserLightbox" style="display:none;position:fixed;top:0;right:0;bottom:0;left:0;background:rgba(0,0,0,0.88);z-index:9999;align-items:center;justify-content:center;padding:1rem;" onclick="closeTeaserLightbox()">
  <div style="position:relative;max-width:880px;width:100%;text-align:center;" onclick="event.stopPropagation()">
    <button onclick="closeTeaserLightbox()" style="position:absolute;top:-2.5rem;right:0;background:none;border:none;color:#fff;font-size:1.5rem;cursor:pointer;"><i class="fas fa-xmark"></i></button>
    <img id="teaserLbImg" src="" alt="" style="max-width:100%;max-height:80vh;border-radius:var(--radius-lg);object-fit:contain;">
    <div id="teaserLbCaption" style="margin-top:0.75rem;color:#fff;font-family:'Playfair Display',serif;font-size:1rem;"></div>
    <div id="teaserLbArtist" style="margin-top:0.25rem;color:rgba(255,255,255,0.65);font-family:'Cinzel',serif;font-size:0.75rem;letter-spacing:0.5px;"></div>
  </div>
</div>

<!-- ── Experience Lightbox ─────────────────────────────────────────────────── -->
<div id="expLightbox" style="display:none;position:fixed;top:0;right:0;bottom:0;left:0;background:rgba(0,0,0,0.88);z-index:9999;align-items:center;justify-content:center;padding:1rem;" onclick="closeExpLightbox()">
  <div style="position:relative;max-width:880px;width:100%;text-align:center;" onclick="event.stopPropagation()">
    <button onclick="closeExpLightbox()" style="position:absolute;top:-2.5rem;right:0;background:none;border:none;color:#fff;font-size:1.5rem;cursor:pointer;"><i class="fas fa-xmark"></i></button>
    <img id="expLbImg" src="" alt="" style="max-width:100%;max-height:85vh;border-radius:var(--radius-lg);object-fit:contain;">
  </div>
</div>

<script>
function openTeaserLightbox(src, title, artist) {
    document.getElementById('teaserLbImg').src    = src;
    document.getElementById('teaserLbCaption').textContent = title;
    document.getElementById('teaserLbArtist').textContent  = artist ? '— ' + artist : '';
    const lb = document.getElementById('teaserLightbox');
    lb.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}
function closeTeaserLightbox() {
    document.getElementById('teaserLightbox').style.display = 'none';
    document.body.style.overflow = '';
}
function openExpLightbox(src) {
    document.getElementById('expLbImg').src = src;
    const lb = document.getElementById('expLightbox');
    lb.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}
function closeExpLightbox() {
    document.getElementById('expLightbox').style.display = 'none';
    document.body.style.overflow = '';
}
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') { closeTeaserLightbox(); closeExpLightbox(); }
});
function previewExpPhotos(input) {
    const preview = document.getElementById('expPhotoPreview');
    preview.innerHTML = '';
    const files = Array.from(input.files).slice(0, 3);
    files.forEach(function(file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const img = document.createElement('img');
            img.src = e.target.result;
            img.style.cssText = 'width:80px;height:80px;object-fit:cover;border-radius:var(--radius);border:2px solid var(--border);';
            preview.appendChild(img);
        };
        reader.readAsDataURL(file);
    });
}
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
