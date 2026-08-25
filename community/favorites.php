<?php
session_start();
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/models/Auth.php';
require_once __DIR__ . '/models/Favorite.php';
require_once __DIR__ . '/models/Artwork.php';
require_once __DIR__ . '/models/CulturalArchive.php';

$auth = new Auth();
if (!$auth->verifySession() || !$auth->isCommunityMember()) {
    session_destroy();
    header('Location: ' . BASE_URL . 'index.php');
    exit;
}

$favoriteModel = new Favorite();
$artworkModel = new Artwork();
$archiveModel = new CulturalArchive();
$message = '';
$messageType = '';

$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * ITEMS_PER_PAGE;

// Handle remove from favorites
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'remove') {
    $contentId = intval($_POST['content_id']);
    $contentType = $_POST['content_type'];
    $result = $favoriteModel->removeFavorite($_SESSION['member_id'], $contentId, $contentType);
    if ($result['success']) {
        $message = 'Removed from favorites!';
        $messageType = 'success';
    }
}

$favoriteArtworks = $favoriteModel->getFavoriteArtworks($_SESSION['member_id'], ITEMS_PER_PAGE, $offset);

// Count total
$stmt = getDB()->prepare("SELECT COUNT(*) as total FROM tbl_favorites WHERE member_id = ? AND favorite_type = ?");
$stmt->execute([$_SESSION['member_id'], 'artwork']);
$totalArtworks = $stmt->fetch()['total'] ?? 0;
$totalPages = ceil($totalArtworks / ITEMS_PER_PAGE);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Favorites - Community Portal</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>public/css/style.css">
</head>
<body>
    <div class="layout">
        <?php include __DIR__ . '/views/sidebar.php'; ?>

        <div class="main-content">
            <!-- Topbar -->
            <div class="topbar">
                <div class="topbar-left">
                    <h2 style="margin: 0;">❤️ My Favorites</h2>
                </div>
            </div>

            <!-- Content -->
            <div class="content-wrapper">
                <div class="page-header">
                    <div class="page-title">
                        <h1>Saved Artworks</h1>
                    </div>
                    <p class="page-description">View and manage your favorite artworks and cultural archive entries</p>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <!-- Favorite Artworks -->
                <div class="grid grid-4">
                    <?php if (!empty($favoriteArtworks)): ?>
                        <?php foreach ($favoriteArtworks as $artwork): ?>
                            <div style="position: relative;">
                                <a href="<?php echo BASE_URL; ?>artwork_detail.php?id=<?php echo $artwork['artwork_id']; ?>" 
                                   style="text-decoration: none; color: inherit;">
                                    <div class="gallery-card">
                                        <img src="<?php echo UPLOAD_URL . htmlspecialchars($artwork['image_path']); ?>" 
                                             alt="<?php echo htmlspecialchars($artwork['title']); ?>" class="gallery-image">
                                        <div class="gallery-info">
                                            <div class="gallery-title"><?php echo htmlspecialchars($artwork['title']); ?></div>
                                            <div class="gallery-artist"><?php echo htmlspecialchars($artwork['artist_name']); ?></div>
                                        </div>
                                    </div>
                                </a>
                                <form method="POST" style="position: absolute; top: 10px; right: 10px;">
                                    <input type="hidden" name="action" value="remove">
                                    <input type="hidden" name="content_id" value="<?php echo $artwork['artwork_id']; ?>">
                                    <input type="hidden" name="content_type" value="artwork">
                                    <button type="submit" class="btn btn-danger btn-small" title="Remove from favorites">❌</button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div style="grid-column: 1/-1; text-align: center; padding: 3rem; color: #999;">
                            <p style="font-size: 1.1rem;">You haven't added any favorites yet.</p>
                            <a href="<?php echo BASE_URL; ?>gallery.php" class="btn btn-primary" style="margin-top: 1rem;">Browse Gallery</a>
                        </div>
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
