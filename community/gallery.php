<?php
session_start();
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/models/Auth.php';
require_once __DIR__ . '/models/Artwork.php';
require_once __DIR__ . '/models/Favorite.php';
require_once __DIR__ . '/models/Comment.php';

$auth = new Auth();
if (!$auth->verifySession() || !$auth->isCommunityMember()) {
    session_destroy();
    header('Location: ' . BASE_URL . 'index.php');
    exit;
}

$artworkModel = new Artwork();
$favoriteModel = new Favorite();
$commentModel = new Comment();

$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * ITEMS_PER_PAGE;

// Get artworks - filter by category if specified
$artworks = [];
$totalArtworks = 0;

if (isset($_GET['category']) && !empty($_GET['category'])) {
    $categoryId = intval($_GET['category']);
    $artworks = $artworkModel->filterByCategory($categoryId, ITEMS_PER_PAGE, $offset);
    // Count total
    $stmt = getDB()->prepare("SELECT COUNT(*) as total FROM tbl_artworks WHERE category_id = ? AND status = ?");
    $stmt->execute([$categoryId, ARTWORK_APPROVED]);
    $totalArtworks = $stmt->fetch()['total'] ?? 0;
} elseif (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = $_GET['search'];
    $artworks = $artworkModel->search($search, ITEMS_PER_PAGE, $offset);
    // Count total
    $keyword = '%' . $search . '%';
    $stmt = getDB()->prepare("SELECT COUNT(*) as total FROM tbl_artworks WHERE status = ? AND (title LIKE ? OR description LIKE ?)");
    $stmt->execute([ARTWORK_APPROVED, $keyword, $keyword]);
    $totalArtworks = $stmt->fetch()['total'] ?? 0;
} else {
    $artworks = $artworkModel->getApproved(ITEMS_PER_PAGE, $offset);
    $totalArtworks = $artworkModel->getTotalApproved();
}

// Get categories for filter
$stmt = getDB()->prepare("SELECT * FROM tbl_categories WHERE category_type = ? ORDER BY category_name");
$stmt->execute(['Artwork']);
$categories = $stmt->fetchAll();

$totalPages = ceil($totalArtworks / ITEMS_PER_PAGE);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Artwork Gallery - Community Portal</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>public/css/style.css">
</head>
<body>
    <div class="layout">
        <?php include __DIR__ . '/views/sidebar.php'; ?>

        <div class="main-content">
            <!-- Topbar -->
            <div class="topbar">
                <div class="topbar-left">
                    <h2 style="margin: 0;">🎨 Artwork Gallery</h2>
                </div>
                <div class="topbar-right">
                    <input type="text" id="searchInput" placeholder="Search artworks..." 
                           style="padding: 0.75rem; border: 1px solid var(--color-border); border-radius: 8px; width: 250px;">
                </div>
            </div>

            <!-- Content -->
            <div class="content-wrapper">
                <div class="page-header">
                    <div class="page-title">
                        <h1>Explore Cultural Artworks</h1>
                    </div>
                    <p class="page-description">Discover and appreciate the finest artworks from local artists in San Juan, Batangas</p>
                </div>

                <!-- Filters -->
                <div class="card" style="margin-bottom: 2rem;">
                    <div class="card-header">🔍 Filter & Search</div>
                    <div class="card-body">
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                            <div>
                                <label style="font-weight: 600; color: var(--color-primary-dark); margin-bottom: 0.5rem; display: block;">Category</label>
                                <select id="categoryFilter" onchange="filterByCategory()" style="width: 100%; padding: 0.75rem; border: 1px solid var(--color-border); border-radius: 8px;">
                                    <option value="">All Categories</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo $cat['category_id']; ?>" 
                                                <?php echo isset($_GET['category']) && $_GET['category'] == $cat['category_id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($cat['category_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div style="display: flex; align-items: flex-end;">
                                <button onclick="resetFilters()" class="btn btn-secondary" style="width: 100%;">Reset Filters</button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Artworks Grid -->
                <div class="grid grid-4">
                    <?php if (!empty($artworks)): ?>
                        <?php foreach ($artworks as $artwork): ?>
                            <a href="<?php echo BASE_URL; ?>artwork_detail.php?id=<?php echo $artwork['artwork_id']; ?>" 
                               style="text-decoration: none; color: inherit;">
                                <div class="gallery-card">
                                    <img src="<?php echo UPLOAD_URL . htmlspecialchars($artwork['image_path']); ?>" 
                                         alt="<?php echo htmlspecialchars($artwork['title']); ?>" class="gallery-image">
                                    <div class="gallery-info">
                                        <div class="gallery-title"><?php echo htmlspecialchars($artwork['title']); ?></div>
                                        <div class="gallery-artist"><?php echo htmlspecialchars($artwork['artist_name']); ?></div>
                                        <span class="gallery-category"><?php echo htmlspecialchars($artwork['category_name']); ?></span>
                                        <div class="gallery-meta">
                                            <span>👁️ <?php echo number_format($artwork['view_count']); ?></span>
                                            <span>📅 <?php echo date('M d, Y', strtotime($artwork['created_at'])); ?></span>
                                        </div>
                                    </div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div style="grid-column: 1/-1; text-align: center; padding: 3rem; color: #999;">
                            <p style="font-size: 1.1rem;">No artworks found.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                    <div class="pagination" style="margin-top: 3rem;">
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <a href="?page=<?php echo $i; ?><?php echo isset($_GET['category']) ? '&category=' . htmlspecialchars($_GET['category']) : ''; ?><?php echo isset($_GET['search']) ? '&search=' . htmlspecialchars($_GET['search']) : ''; ?>" 
                               class="pagination-btn <?php echo $page === $i ? 'active' : ''; ?>">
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

    <script>
        function filterByCategory() {
            const categoryId = document.getElementById('categoryFilter').value;
            if (categoryId) {
                window.location.href = '?category=' + categoryId;
            } else {
                window.location.href = '?page=1';
            }
        }

        function resetFilters() {
            window.location.href = '?page=1';
        }

        document.getElementById('searchInput').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                const search = this.value.trim();
                if (search) {
                    window.location.href = '?search=' + encodeURIComponent(search);
                }
            }
        });
    </script>
</body>
</html>
