<?php
/**
 * My Portfolio — Artist Portal
 */
$pageTitle = 'My Portfolio';
require_once 'header.php';

$search     = trim($_GET['search']   ?? '');
$filterStatus = $_GET['status']      ?? 'All';
$filterCat  = (int)($_GET['cat']     ?? 0);
$page       = max(1, (int)($_GET['page'] ?? 1));

// Handle delete
$message = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $delId = (int)($_POST['artwork_id'] ?? 0);
    $result = $portal->deleteArtwork($delId, $artistId);
    $message = $result['success']
        ? ['type'=>'success','text'=>'Artwork deleted successfully.']
        : ['type'=>'error','text'=>'Could not delete artwork. It may already be approved or featured.'];
}

$data       = $portal->getArtistArtworks($artistId, $filterStatus, $search, $filterCat, $page, 12, $filterStatus !== 'Rejected');
$artworks   = $data['artworks'];
$totalPages = $data['pages'];
$totalCount = $data['total'];
$categories = $portal->getArtworkCategories();

$statuses = ['All','Pending','Approved','Featured','Rejected'];
?>

<div class="ap-page-header">
    <div>
        <h1 class="ap-page-title"><i class="fas fa-images"></i> My Portfolio</h1>
        <div class="ap-breadcrumb"><a href="dashboard.php">Dashboard</a> <i class="fas fa-chevron-right fa-xs"></i> My Portfolio</div>
    </div>
    <a href="upload-artwork.php" class="btn btn-gold"><i class="fas fa-plus"></i> Upload Artwork</a>
</div>

<?php if ($message): ?>
    <div class="ap-alert <?php echo $message['type']; ?>" data-auto-dismiss>
        <div class="ap-alert-icon"><i class="fas <?php echo $message['type']==='success' ? 'fa-check' : 'fa-triangle-exclamation'; ?>"></i></div>
        <div class="ap-alert-body"><?php echo htmlspecialchars($message['text']); ?></div>
    </div>
<?php endif; ?>

<!-- Status Tabs -->
<div style="display:flex;gap:0.4rem;flex-wrap:wrap;margin-bottom:1.25rem;">
    <?php foreach ($statuses as $s): ?>
        <a href="?status=<?php echo urlencode($s); ?>&cat=<?php echo $filterCat; ?>&search=<?php echo urlencode($search); ?>"
           class="ap-tag <?php echo $filterStatus === $s ? 'active' : ''; ?>">
            <?php echo htmlspecialchars($s); ?>
        </a>
    <?php endforeach; ?>
</div>

<!-- Filter Bar -->
<div class="ap-filter-bar">
    <div class="ap-search-wrap">
        <i class="fas fa-search s-icon"></i>
        <form method="GET" style="margin:0;">
            <input type="hidden" name="status" value="<?php echo htmlspecialchars($filterStatus); ?>">
            <input type="hidden" name="cat" value="<?php echo $filterCat; ?>">
            <input type="text" name="search" class="form-control" placeholder="Search artworks…"
                   value="<?php echo htmlspecialchars($search); ?>" style="padding-left:2.4rem;">
        </form>
    </div>
    <select class="form-control" style="width:auto;min-width:150px;"
            onchange="window.location='?status=<?php echo urlencode($filterStatus); ?>&cat='+this.value+'&search=<?php echo urlencode($search); ?>'">
        <option value="0">All Categories</option>
        <?php foreach ($categories as $c): ?>
            <option value="<?php echo $c['category_id']; ?>" <?php echo $filterCat==$c['category_id']?'selected':''; ?>>
                <?php echo htmlspecialchars($c['category_name']); ?>
            </option>
        <?php endforeach; ?>
    </select>
    <span class="text-sm text-muted"><?php echo $totalCount; ?> artwork<?php echo $totalCount!=1?'s':''; ?></span>
</div>

<!-- Portfolio Grid -->
<?php if (!empty($artworks)): ?>
    <div class="ap-portfolio-grid">
        <?php foreach ($artworks as $aw):
            $s = $aw['status'];
            $badgeCls = ($s === 'Approved' || $s === 'Featured') ? 'badge-approved' : ($s === 'Pending' ? 'badge-pending' : 'badge-rejected');
        ?>
        <div class="ap-artwork-card">
            <div class="ap-artwork-img">
                <?php if (!empty($aw['image_url'])): ?>
                    <img src="<?php echo BASE_URL . ltrim(htmlspecialchars($aw['image_url']),'/'); ?>" alt="<?php echo htmlspecialchars($aw['title']); ?>" loading="lazy">
                <?php else: ?>
                    <div class="ap-artwork-img-ph"><i class="fas fa-image"></i></div>
                <?php endif; ?>
                <div class="ap-artwork-status"><span class="badge <?php echo $badgeCls; ?>"><?php echo htmlspecialchars($s); ?></span></div>
                <div class="ap-artwork-overlay">
                    <a href="artwork-detail.php?id=<?php echo $aw['artwork_id']; ?>" class="btn btn-white btn-sm"><i class="fas fa-eye"></i></a>
                    <?php if ($s === 'Pending' || $s === 'Rejected'): ?>
                        <a href="upload-artwork.php?edit=<?php echo $aw['artwork_id']; ?>" class="btn btn-gold btn-sm"><i class="fas fa-pen"></i></a>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this artwork? This cannot be undone.')">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="artwork_id" value="<?php echo $aw['artwork_id']; ?>">
                            <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
            <div class="ap-artwork-body">
                <div class="ap-artwork-title"><?php echo htmlspecialchars($aw['title']); ?></div>
                <div class="ap-artwork-meta">
                    <span><?php echo htmlspecialchars($aw['category_name'] ?? '—'); ?></span>
                    <span><?php echo date('M j, Y', strtotime($aw['created_at'])); ?></span>
                </div>
                <?php if ($s === 'Rejected' && !empty($aw['rejection_reason'])): ?>
                    <div style="margin-top:0.45rem;font-size:0.72rem;color:#A82316;line-height:1.4;"
                         title="<?php echo htmlspecialchars($aw['rejection_reason']); ?>">
                        <i class="fas fa-circle-info"></i>
                        <?php echo htmlspecialchars(mb_strimwidth(str_replace("\n", '; ', $aw['rejection_reason']), 0, 80, '…')); ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <div class="ap-pagination">
        <?php if ($page > 1): ?>
            <a href="?status=<?php echo urlencode($filterStatus); ?>&cat=<?php echo $filterCat; ?>&search=<?php echo urlencode($search); ?>&page=<?php echo $page-1; ?>" class="ap-page-btn"><i class="fas fa-chevron-left"></i></a>
        <?php endif; ?>
        <?php for ($i = max(1,$page-2); $i <= min($totalPages,$page+2); $i++): ?>
            <a href="?status=<?php echo urlencode($filterStatus); ?>&cat=<?php echo $filterCat; ?>&search=<?php echo urlencode($search); ?>&page=<?php echo $i; ?>"
               class="ap-page-btn <?php echo $i===$page?'active':''; ?>"><?php echo $i; ?></a>
        <?php endfor; ?>
        <?php if ($page < $totalPages): ?>
            <a href="?status=<?php echo urlencode($filterStatus); ?>&cat=<?php echo $filterCat; ?>&search=<?php echo urlencode($search); ?>&page=<?php echo $page+1; ?>" class="ap-page-btn"><i class="fas fa-chevron-right"></i></a>
        <?php endif; ?>
    </div>
    <?php endif; ?>

<?php else: ?>
    <div class="ap-empty" style="padding:4rem 2rem;">
        <div class="ap-empty-icon"><i class="fas fa-images"></i></div>
        <div class="ap-empty-title">No artworks found</div>
        <div class="ap-empty-text">
            <?php echo ($search || $filterStatus !== 'All' || $filterCat)
                ? 'Try adjusting your search or filters.'
                : 'You have not uploaded any artworks yet. Share your creations with the world!'; ?>
        </div>
        <a href="upload-artwork.php" class="btn btn-gold"><i class="fas fa-cloud-arrow-up"></i> Upload Artwork</a>
    </div>
<?php endif; ?>

<?php require_once 'footer.php'; ?>
