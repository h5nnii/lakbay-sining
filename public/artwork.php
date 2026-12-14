<?php
/**
 * Artwork Detail Page — Visitor Portal
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../models/VisitorPortal.php';

$vp = new VisitorPortal();
$id = (int)($_GET['id'] ?? 0);

if (!$id) { header('Location: discover.php'); exit; }

$artwork = $vp->getArtworkDetail($id);
if (!$artwork) { header('Location: discover.php'); exit; }

$related = $vp->getRelatedArtworks($id, $artwork['category_id'] ?? 0, $artwork['artist_id'], 4);

// ── Authenticity record (graceful — table may not exist yet) ──────────────────
$authRecord   = null;
$showWatermark = false;
try {
    $db = getDB();
    $arStmt = $db->prepare("SELECT * FROM tbl_artwork_authenticity WHERE artwork_id = ?");
    $arStmt->execute([$artwork['artwork_id']]);
    $authRecord = $arStmt->fetch() ?: null;
    if ($authRecord) {
        $showWatermark = (bool)($authRecord['watermark_enabled'] ?? false);
    }
} catch (Exception $e) { /* table not yet created — silently skip */ }

function lsIdPublic(int $id): string {
    return 'LS-SJA-' . str_pad($id, 4, '0', STR_PAD_LEFT);
}

// ── Contact helpers ───────────────────────────────────────────────────────────
$phone      = trim($artwork['phone'] ?? '');
$phoneClean = preg_replace('/[^0-9+]/', '', $phone);
$artworkUrl = BASE_URL . 'public/artwork.php?id=' . $artwork['artwork_id'];

$hasFacebook  = !empty($artwork['facebook_url']);
$hasMessenger = !empty($artwork['messenger_url']);
$hasEmail     = !empty($artwork['artist_email']);
$hasPhone     = !empty($phoneClean);
$hasContact   = $hasFacebook || $hasMessenger || $hasEmail || $hasPhone;

// Gmail — web compose URL (opens Gmail in browser, not local mail client)
$gmailSubject = 'Inquiry about your artwork: "' . $artwork['title'] . '"';
$gmailBody    =
    "Hello!\n\n" .
    "I am interested in your artwork.\n\n" .
    "Artwork: {$artwork['title']}\n" .
    "Artist: {$artwork['artist_name']}\n" .
    "Link: {$artworkUrl}\n\n" .
    "I would like to know more information regarding this artwork.\n\n" .
    "Thank you.";
$gmailHref = 'https://mail.google.com/mail/?view=cm&fs=1'
           . '&to='   . rawurlencode($artwork['artist_email'] ?? '')
           . '&su='   . rawurlencode($gmailSubject)
           . '&body=' . rawurlencode($gmailBody);

// SMS — pre-filled body
$smsBody = "Hello! I am interested in your artwork: \"{$artwork['title']}\" by {$artwork['artist_name']}. May I know more details? {$artworkUrl}";
$smsHref = $phoneClean ? 'sms:' . $phoneClean . '?&body=' . rawurlencode($smsBody) : null;
$telHref = $phoneClean ? 'tel:' . $phoneClean : null;

// Messenger / Facebook — clipboard copy message
$copyMsg =
    "Hello! I am interested in your artwork:\n\n" .
    "🎨 {$artwork['title']}\n" .
    "by {$artwork['artist_name']}\n\n" .
    "Could I ask for more information regarding this artwork?\n\n" .
    $artworkUrl;

$pageTitle     = $artwork['title'];
$ogTitle       = $artwork['title'] . ' by ' . $artwork['artist_name'] . ' — Lakbay Sining';
$ogDescription = !empty($artwork['description'])
    ? mb_strimwidth(strip_tags($artwork['description']), 0, 160, '…')
    : 'Discover this artwork by ' . $artwork['artist_name'] . ' on Lakbay Sining Cultural Art Hub — San Juan, Batangas.';
$ogImage       = !empty($artwork['image_url'])
    ? BASE_URL . ltrim($artwork['image_url'], '/')
    : BASE_URL . 'assets/images/logo.png';
$ogUrl         = $artworkUrl;
require_once __DIR__ . '/header.php';

// Track specific artwork view (in addition to generic page_view recorded by header.php)
try {
    if (class_exists('VisitorTracker')) {
        VisitorTracker::track('Artwork: ' . ($artwork['title'] ?? ''), 'artwork_view', (int)$artwork['artwork_id']);

        // Opened by scanning an exhibit QR label (?src=qr) — count once per visitor session
        $fromQr = ($_GET['src'] ?? '') === 'qr';
        if ($fromQr && empty($_SESSION['qr_scanned'][$artwork['artwork_id']])) {
            VisitorTracker::track('QR Scan: ' . ($artwork['title'] ?? ''), 'qr_scan', (int)$artwork['artwork_id']);
            $_SESSION['qr_scanned'][$artwork['artwork_id']] = 1;
        }
    }
} catch (Exception $e) {}
?>
<?php if (($_GET['src'] ?? '') === 'qr'): ?>
<script>
// Remove ?src=qr from the address bar so shared links are not counted as scans
try { var _u = new URL(location.href); _u.searchParams.delete('src'); history.replaceState(null, '', _u.pathname + _u.search + _u.hash); } catch (e) {}
</script>
<?php endif; ?>

<style>
/* ── Artwork image watermark overlay ── */
.vp-detail-img-wrap { position:relative; }
.vp-detail-img-wrap.wm-active::after {
    content: attr(data-watermark);
    position: absolute;
    bottom: 48px;
    left: 0; right: 0;
    text-align: center;
    background: rgba(0,0,0,0.42);
    color: rgba(255,255,255,0.72);
    font-size: 0.67rem;
    padding: 5px 14px;
    pointer-events: none;
    user-select: none;
    font-family: 'Cinzel', serif;
    letter-spacing: 0.06em;
    z-index: 2;
}
/* ── Share bar ── */
.share-bar {
    margin-top: 1rem;
    padding: 0.9rem 1rem;
    background: rgba(200,161,101,0.07);
    border: 1px solid rgba(200,161,101,0.2);
    border-radius: var(--radius, 8px);
}
.share-label {
    font-family: 'Cinzel', serif; font-size: 0.7rem; letter-spacing: 1.5px;
    color: var(--gold-dark, #8B6914); text-transform: uppercase;
    display: flex; align-items: center; gap: 0.4rem; margin-bottom: 0.6rem;
}
.share-btns { display: flex; gap: 0.45rem; flex-wrap: wrap; }
.share-btn {
    display: inline-flex; align-items: center; gap: 0.4rem;
    padding: 0.45rem 0.85rem; border-radius: 6px;
    font-size: 0.79rem; font-weight: 600; text-decoration: none;
    border: none; cursor: pointer;
    transition: opacity 0.15s, transform 0.12s;
}
.share-btn:hover { opacity: 0.88; transform: translateY(-1px); }
.share-fb   { background: #1877F2; color: #fff; }
.share-x    { background: #000; color: #fff; }
.share-wa   { background: #25D366; color: #fff; }
.share-copy { background: rgba(200,161,101,0.15); color: var(--gold-dark,#8B6914); border: 1.5px solid rgba(200,161,101,0.4); }
.share-copy.copied { background: #2d8a4e; color: #fff; border-color: #2d8a4e; }
/* ── Authenticity section ── */
.art-auth-box {
    border: 1px solid rgba(200,161,101,0.4);
    border-radius: var(--radius, 8px);
    overflow: hidden;
    margin-top: 0;
}
.art-auth-box-header {
    background: linear-gradient(135deg, rgba(200,161,101,0.18), rgba(200,161,101,0.06));
    padding: 0.65rem 1rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    border-bottom: 1px solid rgba(200,161,101,0.25);
}
.art-auth-row {
    display: flex;
    align-items: flex-start;
    gap: 0.65rem;
    padding: 0.55rem 1rem;
    border-bottom: 1px solid var(--border, #e5ddd2);
    font-size: 0.8rem;
}
.art-auth-row:last-child { border-bottom: none; }
.art-auth-icon { width: 14px; flex-shrink: 0; color: var(--gold-dark, #8B6914); margin-top: 2px; font-size: 0.75rem; }
.art-auth-label { color: var(--text-muted, #9a8a7a); font-size: 0.7rem; margin-bottom: 1px; }
.art-auth-value { font-weight: 600; color: var(--wood-dark, #4a3728); }
</style>
<div style="margin-top:70px;"></div>

<section class="vp-section">
  <div class="container">

    <!-- Breadcrumb -->
    <nav class="vp-breadcrumb" aria-label="Breadcrumb">
      <a href="<?php echo BASE_URL; ?>">Home</a>
      <i class="fas fa-chevron-right"></i>
      <a href="discover.php">Discover</a>
      <i class="fas fa-chevron-right"></i>
      <span><?php echo htmlspecialchars($artwork['title']); ?></span>
    </nav>

    <!-- Main Layout -->
    <div class="vp-detail-layout">

      <!-- Image Column -->
      <div>
        <div class="vp-detail-img-wrap <?php echo $showWatermark ? 'wm-active' : ''; ?>"
             style="cursor:pointer;"
             data-watermark="© <?php echo htmlspecialchars($artwork['artist_name'] ?? 'Artist', ENT_QUOTES); ?> | Lakbay Sining"
             onclick="openLightbox('<?php echo BASE_URL . htmlspecialchars($artwork['image_url'] ?? '', ENT_QUOTES); ?>','<?php echo htmlspecialchars($artwork['title'], ENT_QUOTES); ?>')"
             title="Click to view fullscreen">
          <?php if ($artwork['image_url']): ?>
            <img src="<?php echo BASE_URL . htmlspecialchars($artwork['image_url']); ?>"
                 alt="<?php echo htmlspecialchars($artwork['title']); ?>"
                 id="mainArtworkImg" style="cursor:zoom-in;">
            <div style="position:absolute;bottom:1rem;right:1rem;background:rgba(0,0,0,0.55);color:#fff;padding:0.35rem 0.75rem;border-radius:0.35rem;font-size:0.75rem;pointer-events:none;">
              <i class="fas fa-expand" style="margin-right:0.35rem;"></i>Fullscreen
            </div>
          <?php else: ?>
            <div style="display:flex;align-items:center;justify-content:center;min-height:360px;background:linear-gradient(135deg,var(--parchment),var(--cream));">
              <i class="fas fa-image" style="font-size:5rem;color:var(--gold);opacity:0.4;"></i>
            </div>
          <?php endif; ?>
        </div>

        <?php if ($artwork['is_featured']): ?>
        <div style="margin-top:1rem;background:linear-gradient(135deg,var(--gold-dark),var(--gold));color:#fff;padding:0.75rem 1.25rem;border-radius:var(--radius);display:flex;align-items:center;gap:0.6rem;">
          <i class="fas fa-star"></i>
          <span style="font-family:'Cinzel',serif;font-size:0.8rem;letter-spacing:1px;">This artwork has been featured by the Cultural Art Hub</span>
        </div>
        <?php endif; ?>
      </div>

      <!-- Info Column -->
      <div class="vp-detail-meta">

        <?php if ($artwork['category_name']): ?>
        <div class="vp-detail-category"><?php echo htmlspecialchars($artwork['category_name']); ?></div>
        <?php endif; ?>

        <h1 class="vp-detail-title"><?php echo htmlspecialchars($artwork['title']); ?></h1>

        <!-- Artist Chip -->
        <a href="artist.php?id=<?php echo $artwork['artist_id']; ?>" class="vp-detail-artist-chip">
          <div>
            <?php if ($artwork['artist_photo']): ?>
              <img src="<?php echo BASE_URL . htmlspecialchars($artwork['artist_photo']); ?>"
                   alt="<?php echo htmlspecialchars($artwork['artist_name']); ?>"
                   style="width:44px;height:44px;border-radius:50%;object-fit:cover;">
            <?php else: ?>
              <div class="avatar-placeholder"><?php echo mb_strtoupper(mb_substr($artwork['artist_name'],0,1)); ?></div>
            <?php endif; ?>
          </div>
          <div>
            <div class="artist-info-name"><?php echo htmlspecialchars($artwork['artist_name']); ?></div>
            <div class="artist-info-spec"><?php echo htmlspecialchars($artwork['specialization'] ?? 'Local Artist'); ?></div>
          </div>
          <i class="fas fa-arrow-right" style="margin-left:auto;color:var(--text-muted);font-size:0.8rem;"></i>
        </a>

        <?php if ($artwork['description']): ?>
        <div>
          <h3 style="font-family:'Cinzel',serif;font-size:0.78rem;letter-spacing:1.5px;color:var(--text-muted);margin-bottom:0.5rem;">ABOUT THIS ARTWORK</h3>
          <p style="font-size:0.9rem;line-height:1.75;color:var(--text-dark);"><?php echo nl2br(htmlspecialchars($artwork['description'])); ?></p>
        </div>
        <?php endif; ?>

        <!-- Details Table -->
        <table class="vp-info-table">
          <?php
          $statusLabel = match($artwork['status'] ?? '') {
              'Featured' => 'Featured',
              default    => 'Display Only',
          };
          $details = [
              'Medium'       => $artwork['medium'],
              'Category'     => $artwork['category_name'],
              'Dimensions'   => $artwork['dimensions'],
              'Year Created' => $artwork['date_created'] ? date('Y', strtotime($artwork['date_created'])) : null,
              'Location'     => $artwork['location'],
              'Availability' => $statusLabel,
          ];
          foreach ($details as $label => $val): if(!$val) continue; ?>
          <tr>
            <td><?php echo $label; ?></td>
            <td><?php echo htmlspecialchars($val); ?></td>
          </tr>
          <?php endforeach; ?>
        </table>

        <?php
        // ── Authenticity Section ──────────────────────────────────────────────
        if ($authRecord && !empty($authRecord['public_visibility'])):
            $authSt = $authRecord['authentication_status'] ?? 'Not Authenticated';
            $verSt  = $authRecord['verification_status']  ?? 'Unverified';
            $authIcon  = match($authSt) {
                'Artist-Authenticated','Third-Party Authenticated' => ['fa-circle-check','#2d8a4e'],
                'Pending Verification' => ['fa-hourglass-half','#b07d0a'],
                default => ['fa-circle-question','#9a8a7a'],
            };
            $verIcon = match($verSt) {
                'Verified' => ['fa-shield-check','#2d8a4e'],
                'Pending'  => ['fa-hourglass-half','#b07d0a'],
                default    => ['fa-shield-halved','#9a8a7a'],
            };
        ?>
        <div class="art-auth-box">
            <div class="art-auth-box-header">
                <i class="fas fa-file-shield" style="color:var(--gold-dark);font-size:0.85rem;"></i>
                <span style="font-family:'Cinzel',serif;font-size:0.68rem;letter-spacing:1.5px;color:var(--wood-dark);font-weight:700;">
                    ARTWORK AUTHENTICITY RECORD
                </span>
            </div>
            <div class="art-auth-row">
                <i class="fas fa-fingerprint art-auth-icon"></i>
                <div style="flex:1;">
                    <div class="art-auth-label">Artwork ID</div>
                    <div class="art-auth-value" style="font-family:'Cinzel',serif;letter-spacing:1px;color:var(--gold-dark);">
                        <?php echo lsIdPublic((int)$artwork['artwork_id']); ?>
                    </div>
                </div>
            </div>
            <div class="art-auth-row">
                <i class="fas <?php echo $authIcon[0]; ?> art-auth-icon" style="color:<?php echo $authIcon[1]; ?>;"></i>
                <div style="flex:1;">
                    <div class="art-auth-label">Authentication Status</div>
                    <div class="art-auth-value" style="color:<?php echo $authIcon[1]; ?>;">
                        <?php echo htmlspecialchars($authSt); ?>
                    </div>
                </div>
            </div>
            <div class="art-auth-row">
                <i class="fas <?php echo $verIcon[0]; ?> art-auth-icon" style="color:<?php echo $verIcon[1]; ?>;"></i>
                <div style="flex:1;">
                    <div class="art-auth-label">Verification Status</div>
                    <div class="art-auth-value" style="color:<?php echo $verIcon[1]; ?>;">
                        <?php echo htmlspecialchars($verSt); ?>
                    </div>
                </div>
            </div>
            <?php if (!empty($authRecord['coa_available'])): ?>
            <div class="art-auth-row">
                <i class="fas fa-certificate art-auth-icon" style="color:var(--gold-dark);"></i>
                <div style="flex:1;">
                    <div class="art-auth-label">Certificate of Authenticity</div>
                    <div class="art-auth-value" style="color:var(--gold-dark);">Available on file</div>
                </div>
            </div>
            <?php if (!empty($authRecord['coa_reference_number'])): ?>
            <div class="art-auth-row">
                <i class="fas fa-hashtag art-auth-icon"></i>
                <div style="flex:1;">
                    <div class="art-auth-label">COA Reference Number</div>
                    <div class="art-auth-value"><?php echo htmlspecialchars($authRecord['coa_reference_number']); ?></div>
                </div>
            </div>
            <?php endif; ?>
            <?php endif; ?>
            <?php if (!empty($authRecord['copyright_registration_number'])): ?>
            <div class="art-auth-row">
                <i class="fas fa-registered art-auth-icon"></i>
                <div style="flex:1;">
                    <div class="art-auth-label">Copyright Registration No.</div>
                    <div class="art-auth-value"><?php echo htmlspecialchars($authRecord['copyright_registration_number']); ?></div>
                </div>
            </div>
            <?php endif; ?>
            <div style="padding:0.6rem 1rem;background:rgba(200,161,101,0.06);font-size:0.68rem;color:var(--text-muted);line-height:1.5;border-top:1px solid rgba(200,161,101,0.2);">
                <i class="fas fa-circle-info" style="margin-right:0.3rem;"></i>
                This record is maintained by the Cultural Art Hub for documentation purposes.
                It does not constitute legal copyright registration or guarantee legal ownership rights.
            </div>
        </div>
        <?php endif; /* end authenticity section */ ?>

        <?php if ($artwork['tags']): ?>
        <div>
          <h3 style="font-family:'Cinzel',serif;font-size:0.72rem;letter-spacing:1.5px;color:var(--text-muted);margin-bottom:0.6rem;">TAGS</h3>
          <div class="vp-tags">
            <?php foreach (explode(',', $artwork['tags']) as $tag): ?>
            <?php $t=trim($tag); if(!$t) continue; ?>
            <a href="discover.php?q=<?php echo urlencode($t); ?>" class="vp-tag">#<?php echo htmlspecialchars($t); ?></a>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>

        <!-- ── Important Information ──────────────────────── -->
        <?php if ($hasContact): ?>
        <div class="vp-contact-section">
          <h4><i class="fas fa-comments" style="margin-right:0.5rem;"></i>Contact the Artist</h4>
          <p style="font-size:0.78rem;color:rgba(255,255,255,0.65);margin-bottom:0;">
            Interested in this artwork? Choose how to reach <?php echo htmlspecialchars($artwork['artist_name']); ?> — your inquiry will include artwork details automatically.
          </p>

          <div class="comm-section">
            <div class="comm-cards">

              <?php if ($hasFacebook): ?>
              <a href="<?php echo htmlspecialchars($artwork['facebook_url']); ?>" target="_blank" rel="noopener"
                 class="comm-card fb" onclick="showCopyPanel()">
                <div class="comm-icon"><i class="fab fa-facebook-f"></i></div>
                <span class="comm-label">Facebook</span>
                <span class="comm-sub">View profile</span>
              </a>
              <?php endif; ?>

              <?php if ($hasMessenger): ?>
              <a href="<?php echo htmlspecialchars($artwork['messenger_url']); ?>" target="_blank" rel="noopener"
                 class="comm-card msg" onclick="showCopyPanel()">
                <div class="comm-icon"><i class="fab fa-facebook-messenger"></i></div>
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
                 onclick="showPhonePanel()">
                <div class="comm-icon"><i class="fas fa-phone"></i></div>
                <span class="comm-label">Call / SMS</span>
                <span class="comm-sub"><?php echo htmlspecialchars($phone); ?></span>
              </a>
              <?php endif; ?>

            </div>

            <?php if ($hasFacebook || $hasMessenger): ?>
            <!-- Pre-filled copy message for Messenger / Facebook -->
            <div class="comm-copy-panel" id="awCopyPanel" hidden>
              <div class="comm-copy-title"><i class="fas fa-copy" style="margin-right:0.4rem;"></i>Copy this message and paste it in Messenger / Facebook:</div>
              <div class="comm-copy-text" id="awCopyText"><?php echo htmlspecialchars($copyMsg); ?></div>
              <div style="display:flex;align-items:center;gap:0.75rem;flex-wrap:wrap;">
                <button class="btn btn-sm btn-gold" onclick="doAwCopy()">
                  <i class="fas fa-clipboard" style="margin-right:0.35rem;"></i>Copy Message
                </button>
                <span class="comm-copy-confirm" id="awCopyConfirm">✓ Copied!</span>
              </div>
            </div>
            <?php endif; ?>

            <?php if ($hasPhone): ?>
            <!-- Phone / SMS panel -->
            <div class="comm-phone-panel" id="awPhonePanel" hidden>
              <div class="comm-copy-title" style="color:rgba(37,211,102,0.9);">
                <i class="fas fa-phone" style="margin-right:0.4rem;"></i>Contact Number
              </div>
              <div class="comm-phone-number"><?php echo htmlspecialchars($phone); ?></div>
              <div class="comm-phone-actions">
                <a href="<?php echo htmlspecialchars($telHref); ?>" class="btn btn-sm" style="background:#25D366;color:#fff;">
                  <i class="fas fa-phone" style="margin-right:0.35rem;"></i>Call
                </a>
                <?php if ($smsHref): ?>
                <a href="<?php echo htmlspecialchars($smsHref); ?>" class="btn btn-sm" style="background:rgba(255,255,255,0.15);color:#fff;border:1px solid rgba(255,255,255,0.25);">
                  <i class="fas fa-comment-sms" style="margin-right:0.35rem;"></i>Send SMS
                </a>
                <?php endif; ?>
              </div>
              <p style="font-size:0.72rem;color:rgba(255,255,255,0.5);margin-top:0.65rem;">
                The SMS will include the artwork title and your interest automatically.
              </p>
            </div>
            <?php endif; ?>
          </div>
        </div>
        <?php endif; ?>

        <!-- Share -->
        <?php
        $shareText = '🎨 "' . $artwork['title'] . '" by ' . $artwork['artist_name'] . ' — Discover local artworks from San Juan, Batangas on Lakbay Sining!';
        $shareFb   = 'https://www.facebook.com/sharer/sharer.php?u=' . urlencode($artworkUrl);
        $shareX    = 'https://twitter.com/intent/tweet?text=' . urlencode($shareText) . '&url=' . urlencode($artworkUrl);
        $shareWa   = 'https://wa.me/?text=' . urlencode($shareText . ' ' . $artworkUrl);
        ?>
        <div class="share-bar">
          <div class="share-label"><i class="fas fa-share-nodes"></i> Share This Artwork</div>
          <div class="share-btns">
            <a href="<?php echo $shareFb; ?>" target="_blank" rel="noopener" class="share-btn share-fb">
              <i class="fab fa-facebook-f"></i> Facebook
            </a>
            <a href="<?php echo $shareX; ?>" target="_blank" rel="noopener" class="share-btn share-x">
              <i class="fab fa-x-twitter"></i> Twitter / X
            </a>
            <a href="<?php echo $shareWa; ?>" target="_blank" rel="noopener" class="share-btn share-wa">
              <i class="fab fa-whatsapp"></i> WhatsApp
            </a>
            <button onclick="copyArtworkLink()" class="share-btn share-copy" id="artShareCopyBtn">
              <i class="fas fa-link"></i> <span id="artShareCopyLabel">Copy Link</span>
            </button>
          </div>
        </div>

        <!-- Copyright Notice -->
        <div style="margin-top:0.85rem;padding:0.65rem 0.9rem;border-radius:var(--radius);background:rgba(107,79,58,0.05);border:1px solid rgba(107,79,58,0.12);font-size:0.69rem;color:var(--text-muted);line-height:1.55;">
            <i class="fas fa-copyright" style="margin-right:0.3rem;opacity:0.7;"></i>
            This artwork is the intellectual property of
            <strong><?php echo htmlspecialchars($artwork['artist_name']); ?></strong>.
            All rights reserved. Reproduction, distribution, or commercial use without prior written consent is prohibited.
            Presented by the Lakbay Sining Cultural Preservation Platform for cultural documentation purposes only.
        </div>
      </div>
    </div>

    <!-- Story Behind / Cultural Significance -->
    <?php if ($artwork['story_behind'] || $artwork['cultural_significance']): ?>
    <div style="margin-top:4rem;display:grid;grid-template-columns:1fr 1fr;gap:2rem;" class="reveal">
      <?php if ($artwork['story_behind']): ?>
      <div class="vp-card p-card" style="background:linear-gradient(135deg,var(--wood-darkest),var(--wood-dark));color:#fff;">
        <h3 style="font-family:'Cinzel',serif;font-size:0.8rem;letter-spacing:1.5px;color:var(--gold-light);margin-bottom:1rem;"><i class="fas fa-book-open" style="margin-right:0.5rem;"></i>STORY BEHIND THE ARTWORK</h3>
        <p style="font-size:0.9rem;line-height:1.75;color:rgba(255,255,255,0.85);"><?php echo nl2br(htmlspecialchars($artwork['story_behind'])); ?></p>
      </div>
      <?php endif; ?>
      <?php if ($artwork['cultural_significance']): ?>
      <div class="vp-card p-card">
        <h3 style="font-family:'Cinzel',serif;font-size:0.8rem;letter-spacing:1.5px;color:var(--gold-dark);margin-bottom:1rem;"><i class="fas fa-landmark" style="margin-right:0.5rem;"></i>CULTURAL SIGNIFICANCE</h3>
        <p style="font-size:0.9rem;line-height:1.75;color:var(--text-dark);"><?php echo nl2br(htmlspecialchars($artwork['cultural_significance'])); ?></p>
      </div>
      <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- Related Artworks -->
    <?php if (!empty($related)): ?>
    <div style="margin-top:5rem;">
      <div class="vp-section-header reveal">
        <div class="vp-section-title-wrap">
          <div class="vp-section-eyebrow">You May Also Like</div>
          <h2 class="vp-section-title">Related Artworks</h2>
        </div>
      </div>
      <div class="vp-grid-4">
        <?php foreach ($related as $r): ?>
        <a href="artwork.php?id=<?php echo $r['artwork_id']; ?>" class="vp-artwork-card reveal">
          <div class="vp-artwork-thumb">
            <?php if ($r['image_url']): ?>
              <img src="<?php echo BASE_URL . htmlspecialchars($r['image_url']); ?>"
                   alt="<?php echo htmlspecialchars($r['title']); ?>" loading="lazy">
            <?php else: ?>
              <div class="vp-artwork-thumb-placeholder"><i class="fas fa-image"></i></div>
            <?php endif; ?>
            <div class="vp-artwork-overlay">
              <span class="vp-artwork-overlay-btn"><i class="fas fa-eye" style="margin-right:0.35rem;"></i>View</span>
            </div>
          </div>
          <div class="vp-artwork-info">
            <div class="vp-artwork-title"><?php echo htmlspecialchars($r['title']); ?></div>
            <div class="vp-artwork-artist"><i class="fas fa-user fa-xs"></i> <?php echo htmlspecialchars($r['artist_name']); ?></div>
          </div>
        </a>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

  </div>
</section>

<?php require_once __DIR__ . '/footer.php'; ?>

<script>
// ── Contact click tracking (anonymous, non-blocking) ───────────────────────
(function() {
    var artworkId = <?php echo (int)$artwork['artwork_id']; ?>;
    var artworkTitle = <?php echo json_encode('Contact: ' . ($artwork['title'] ?? '')); ?>;
    function trackContactClick() {
        try {
            var fd = new FormData();
            fd.append('action_type', 'contact_click');
            fd.append('reference_id', artworkId);
            fd.append('title', artworkTitle);
            if (navigator.sendBeacon) {
                navigator.sendBeacon('track.php', fd);
            } else {
                fetch('track.php', {method:'POST', body:fd, keepalive:true}).catch(function(){});
            }
        } catch(e) {}
    }
    document.querySelectorAll('.comm-card').forEach(function(el) {
        el.addEventListener('click', trackContactClick);
    });
})();

// ── Communication panel helpers ─────────────────────────────────────────────
function showCopyPanel() {
  var p = document.getElementById('awCopyPanel');
  if (p) { p.hidden = false; setTimeout(function(){ p.scrollIntoView({behavior:'smooth',block:'nearest'}); }, 60); }
}
function showPhonePanel() {
  var p = document.getElementById('awPhonePanel');
  if (p) { p.hidden = false; setTimeout(function(){ p.scrollIntoView({behavior:'smooth',block:'nearest'}); }, 60); }
}
function doAwCopy() {
  var text = (document.getElementById('awCopyText') || {}).innerText || '';
  if (navigator.clipboard) {
    navigator.clipboard.writeText(text).then(showAwConfirm).catch(function(){ fallbackCopy(text, showAwConfirm); });
  } else { fallbackCopy(text, showAwConfirm); }
}
function showAwConfirm() {
  var el = document.getElementById('awCopyConfirm');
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
function copyArtworkLink() {
  var url = <?php echo json_encode($artworkUrl); ?>;
  var btn = document.getElementById('artShareCopyBtn');
  var lbl = document.getElementById('artShareCopyLabel');
  function onCopied() {
    if (btn) btn.classList.add('copied');
    if (lbl) lbl.textContent = '✓ Copied!';
    setTimeout(function(){ if(btn) btn.classList.remove('copied'); if(lbl) lbl.textContent='Copy Link'; }, 2200);
  }
  if (navigator.clipboard) {
    navigator.clipboard.writeText(url).then(onCopied).catch(function(){ fallbackCopy(url, onCopied); });
  } else { fallbackCopy(url, onCopied); }
}
</script>
