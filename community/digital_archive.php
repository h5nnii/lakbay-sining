<?php
session_start();
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/models/Auth.php';
require_once __DIR__ . '/models/CulturalArchive.php';

$auth = new Auth();
if (!$auth->verifySession() || !$auth->isCommunityMember()) {
    session_destroy();
    header('Location: ' . BASE_URL . 'index.php');
    exit;
}

$archiveModel = new CulturalArchive();
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * ITEMS_PER_PAGE;

// Get categories
$stmt = getDB()->prepare("SELECT * FROM tbl_categories WHERE category_type = ? ORDER BY category_name");
$stmt->execute(['Archive']);
$categories = $stmt->fetchAll();

$entries = [];
if (isset($_GET['category']) && !empty($_GET['category'])) {
    $categoryId = intval($_GET['category']);
    $entries = $archiveModel->filterByCategory($categoryId, ITEMS_PER_PAGE, $offset);
    $stmt = getDB()->prepare("SELECT COUNT(*) as total FROM tbl_cultural_archive WHERE category_id = ? AND status = ?");
    $stmt->execute([$categoryId, STATUS_ACTIVE]);
    $totalEntries = $stmt->fetch()['total'] ?? 0;
} elseif (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = $_GET['search'];
    $entries = $archiveModel->search($search, ITEMS_PER_PAGE, $offset);
    $keyword = '%' . $search . '%';
    $stmt = getDB()->prepare("SELECT COUNT(*) as total FROM tbl_cultural_archive WHERE status = ? AND (title LIKE ? OR content LIKE ?)");
    $stmt->execute([STATUS_ACTIVE, $keyword, $keyword]);
    $totalEntries = $stmt->fetch()['total'] ?? 0;
} else {
    $entries = $archiveModel->getApproved(ITEMS_PER_PAGE, $offset);
    $stmt = getDB()->prepare("SELECT COUNT(*) as total FROM tbl_cultural_archive WHERE status = ?");
    $stmt->execute([STATUS_ACTIVE]);
    $totalEntries = $stmt->fetch()['total'] ?? 0;
}

$totalPages = ceil($totalEntries / ITEMS_PER_PAGE);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Digital Archive - Community Portal</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>public/css/style.css">
</head>
<body>
    <div class="layout">
        <?php include __DIR__ . '/views/sidebar.php'; ?>

        <div class="main-content">
            <!-- Topbar -->
            <div class="topbar">
                <div class="topbar-left">
                    <h2 style="margin: 0;">📚 Digital Archive</h2>
                </div>
            </div>

            <!-- Content -->
            <div class="content-wrapper">
                <div class="page-header">
                    <div class="page-title">
                        <h1>Cultural Heritage Records</h1>
                    </div>
                    <p class="page-description">Explore documented historical and cultural information about San Juan, Batangas</p>
                </div>

                <!-- Filter -->
                <div class="card" style="margin-bottom: 2rem;">
                    <div class="card-body">
                        <select onchange="if(this.value) window.location.href='?category=' + this.value; else window.location.href='?';" 
                                style="padding: 0.75rem; border: 1px solid var(--color-border); border-radius: 8px;">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['category_id']; ?>" 
                                        <?php echo isset($_GET['category']) && $_GET['category'] == $cat['category_id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['category_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- Archive Entries -->
                <div style="display: grid; gap: 2rem;">
                    <?php if (!empty($entries)): ?>
                        <?php foreach ($entries as $entry): ?>
                            <div class="card">
                                <div class="card-header">
                                    <h3 style="margin: 0;"><?php echo htmlspecialchars($entry['title']); ?></h3>
                                </div>
                                <div class="card-body">
                                    <?php if ($entry['image_path']): ?>
                                        <img src="<?php echo UPLOAD_URL . htmlspecialchars($entry['image_path']); ?>" 
                                             style="width: 100%; max-height: 300px; object-fit: cover; border-radius: 8px; margin-bottom: 1rem;">
                                    <?php endif; ?>
                                    <p style="color: #666; line-height: 1.6; margin-bottom: 1rem;">
                                        <?php echo htmlspecialchars(substr($entry['content'], 0, 300)) . '...'; ?>
                                    </p>
                                    <div style="display: flex; gap: 1rem; flex-wrap: wrap; align-items: center; color: #999; font-size: 0.9rem;">
                                        <span>📂 <?php echo htmlspecialchars($entry['category_name']); ?></span>
                                        <span>👤 <?php echo htmlspecialchars($entry['author_name']); ?></span>
                                        <span>📅 <?php echo date('M d, Y', strtotime($entry['date_published'])); ?></span>
                                        <span>👁️ <?php echo number_format($entry['view_count']); ?> views</span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div style="text-align: center; color: #999; padding: 2rem;">No archive entries found.</div>
                    <?php endif; ?>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                    <div class="pagination" style="margin-top: 2rem;">
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <a href="?page=<?php echo $i; ?>" class="pagination-btn <?php echo $page === $i ? 'active' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Footer -->
            <footer>
                <p>&copy; 2024 Cultural Preservation Platform - Community Portal. All rights reserved.</p>
            </footer>
        </div>
    </div>
</body>
</html>
