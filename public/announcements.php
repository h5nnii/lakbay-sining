<?php
/**
 * Announcements — Visitor Portal
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../models/VisitorPortal.php';

$vp     = new VisitorPortal();
$page   = max(1, (int)($_GET['page'] ?? 1));
$result = $vp->getAllAnnouncements($page, 10);
$announcements = $result['announcements'];
$totalPages    = $result['total_pages'];

$pageTitle = 'News & Announcements';
require_once __DIR__ . '/header.php';
?>

<div class="vp-page-hero">
  <div class="container vp-page-hero-content">
    <div class="vp-breadcrumb">
      <a href="<?php echo BASE_URL; ?>">Home</a>
      <i class="fas fa-chevron-right"></i>
      <span>Announcements</span>
    </div>
    <h1>News &amp; Announcements</h1>
    <p>Stay up to date with the latest news from the Lakbay Sining Cultural Art Hub</p>
  </div>
</div>

<section class="vp-section">
  <div class="container" style="max-width:840px;">

    <?php if (!empty($announcements)): ?>
    <div style="display:flex;flex-direction:column;gap:1.5rem;">
      <?php foreach ($announcements as $i => $ann): ?>
      <div class="vp-card p-card reveal" style="display:flex;gap:1.5rem;align-items:flex-start;">
        <div style="width:54px;height:54px;border-radius:50%;background:linear-gradient(135deg,var(--wood-dark),var(--wood-medium));display:flex;align-items:center;justify-content:center;flex-shrink:0;">
          <i class="fas fa-bullhorn" style="color:var(--gold-light);font-size:1rem;"></i>
        </div>
        <div style="flex:1;min-width:0;">
          <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:1rem;margin-bottom:0.5rem;flex-wrap:wrap;">
            <h3 style="font-family:'Playfair Display',serif;font-size:1.15rem;color:var(--text-dark);"><?php echo htmlspecialchars($ann['title']); ?></h3>
            <span style="font-size:0.72rem;color:var(--text-muted);white-space:nowrap;flex-shrink:0;margin-top:0.15rem;">
              <i class="fas fa-calendar-alt fa-xs" style="margin-right:0.3rem;"></i>
              <?php echo date('F j, Y', strtotime($ann['created_at'])); ?>
            </span>
          </div>
          <p style="font-size:0.9rem;color:var(--text-muted);line-height:1.75;"><?php echo nl2br(htmlspecialchars($ann['content'])); ?></p>
          <?php if ($ann['expires_at']): ?>
          <div style="margin-top:0.75rem;font-size:0.72rem;color:var(--text-muted);">
            <i class="fas fa-clock fa-xs" style="margin-right:0.3rem;color:var(--gold);"></i>
            Valid until <?php echo date('F j, Y', strtotime($ann['expires_at'])); ?>
          </div>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <?php if ($totalPages > 1): ?>
    <nav class="vp-pagination" aria-label="Announcements pages">
      <a href="?page=<?php echo max(1,$page-1); ?>" class="vp-page-btn <?php echo $page<=1?'disabled':''; ?>"><i class="fas fa-chevron-left"></i></a>
      <?php for ($p=max(1,$page-2); $p<=min($totalPages,$page+2); $p++): ?>
      <a href="?page=<?php echo $p; ?>" class="vp-page-btn <?php echo $p===$page?'active':''; ?>"><?php echo $p; ?></a>
      <?php endfor; ?>
      <a href="?page=<?php echo min($totalPages,$page+1); ?>" class="vp-page-btn <?php echo $page>=$totalPages?'disabled':''; ?>"><i class="fas fa-chevron-right"></i></a>
    </nav>
    <?php endif; ?>

    <?php else: ?>
    <div class="empty-state">
      <i class="fas fa-newspaper"></i>
      <h3>No announcements</h3>
      <p>Platform announcements and news will appear here.</p>
    </div>
    <?php endif; ?>

  </div>
</section>

<?php require_once __DIR__ . '/footer.php'; ?>
