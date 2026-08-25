<?php
session_start();
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/models/Auth.php';
require_once __DIR__ . '/models/Artwork.php';
require_once __DIR__ . '/models/Favorite.php';
require_once __DIR__ . '/models/Comment.php';
require_once __DIR__ . '/models/Like.php';

$auth = new Auth();
if (!$auth->verifySession() || !$auth->isCommunityMember()) {
    session_destroy();
    header('Location: ' . BASE_URL . 'index.php');
    exit;
}

$artworkModel = new Artwork();
$favoriteModel = new Favorite();
$commentModel = new Comment();
$likeModel = new Like();

$artworkId = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$artworkId) {
    header('Location: ' . BASE_URL . 'gallery.php');
    exit;
}

$artwork = $artworkModel->getDetails($artworkId);
if (!$artwork || $artwork['status'] !== ARTWORK_APPROVED) {
    header('Location: ' . BASE_URL . 'gallery.php');
    exit;
}

// Increment views
$artworkModel->incrementViews($artworkId);

// Check if favorited and liked
$isFavorited = $favoriteModel->isFavorited($_SESSION['member_id'], $artworkId, 'artwork');
$isLiked = $likeModel->isLiked($_SESSION['member_id'], $artworkId, 'artwork');

// Get comments
$comments = $commentModel->getArtworkComments($artworkId);

$message = '';
$messageType = '';

// Handle favorite toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_favorite') {
    if ($isFavorited) {
        $result = $favoriteModel->removeFavorite($_SESSION['member_id'], $artworkId, 'artwork');
    } else {
        $result = $favoriteModel->addFavorite($_SESSION['member_id'], $artworkId, 'artwork');
    }
    
    if ($result['success']) {
        $isFavorited = !$isFavorited;
        header('Location: ' . BASE_URL . 'artwork_detail.php?id=' . $artworkId);
        exit;
    }
}

// Handle like toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_like') {
    if ($isLiked) {
        $result = $likeModel->removeLike($_SESSION['member_id'], $artworkId, 'artwork');
    } else {
        $result = $likeModel->addLike($_SESSION['member_id'], $artworkId, 'artwork');
    }
    
    if ($result['success']) {
        $isLiked = !$isLiked;
        header('Location: ' . BASE_URL . 'artwork_detail.php?id=' . $artworkId);
        exit;
    }
}

// Handle comment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit_comment') {
    $commentText = $_POST['comment_text'] ?? '';
    $result = $commentModel->submitComment($_SESSION['member_id'], $commentText, $artworkId, null);
    
    if ($result['success']) {
        $message = 'Comment submitted successfully! It will appear after moderation.';
        $messageType = 'success';
        $comments = $commentModel->getArtworkComments($artworkId);
    } else {
        $message = $result['message'];
        $messageType = 'error';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($artwork['title']); ?> - Community Portal</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>public/css/style.css">
</head>
<body>
    <div class="layout">
        <?php include __DIR__ . '/views/sidebar.php'; ?>

        <div class="main-content">
            <!-- Topbar -->
            <div class="topbar">
                <div class="topbar-left">
                    <a href="<?php echo BASE_URL; ?>gallery.php" style="text-decoration: none; color: var(--color-accent);">← Back to Gallery</a>
                </div>
            </div>

            <!-- Content -->
            <div class="content-wrapper">
                <div class="card" style="margin-bottom: 2rem;">
                    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem;">
                        <!-- Image -->
                        <div>
                            <img src="<?php echo UPLOAD_URL . htmlspecialchars($artwork['image_path']); ?>" 
                                 alt="<?php echo htmlspecialchars($artwork['title']); ?>" 
                                 style="width: 100%; border-radius: 12px; object-fit: cover;">
                        </div>

                        <!-- Details -->
                        <div>
                            <h1 style="margin: 0 0 1rem 0; color: var(--color-primary-dark);">
                                <?php echo htmlspecialchars($artwork['title']); ?>
                            </h1>

                            <div style="margin-bottom: 1rem;">
                                <div style="font-size: 0.9rem; color: #999; margin-bottom: 0.25rem;">Artist</div>
                                <div style="font-weight: 600; color: var(--color-primary-dark);">
                                    <?php echo htmlspecialchars($artwork['artist_name']); ?>
                                </div>
                            </div>

                            <div style="margin-bottom: 1rem;">
                                <div style="font-size: 0.9rem; color: #999; margin-bottom: 0.25rem;">Category</div>
                                <div style="font-weight: 600; color: var(--color-primary-dark);">
                                    <?php echo htmlspecialchars($artwork['category_name']); ?>
                                </div>
                            </div>

                            <div style="margin-bottom: 1rem; padding-bottom: 1rem; border-bottom: 1px solid var(--color-border);">
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; text-align: center;">
                                    <div>
                                        <div style="font-size: 1.5rem; color: var(--color-accent);">👁️</div>
                                        <div style="font-size: 0.9rem; color: #999;">Views</div>
                                        <div style="font-weight: 600;"><?php echo number_format($artwork['view_count']); ?></div>
                                    </div>
                                    <div>
                                        <div style="font-size: 1.5rem; color: var(--color-accent);">❤️</div>
                                        <div style="font-size: 0.9rem; color: #999;">Likes</div>
                                        <div style="font-weight: 600;"><?php echo $artwork['likes_count']; ?></div>
                                    </div>
                                </div>
                            </div>

                            <div style="display: grid; gap: 0.5rem; margin-bottom: 1rem;">
                                <form method="POST" style="display: contents;">
                                    <input type="hidden" name="action" value="toggle_favorite">
                                    <button type="submit" class="btn <?php echo $isFavorited ? 'btn-accent' : 'btn-secondary'; ?>" style="width: 100%;">
                                        <?php echo $isFavorited ? '❤️ Favorited' : '🤍 Add to Favorites'; ?>
                                    </button>
                                </form>
                                <form method="POST" style="display: contents;">
                                    <input type="hidden" name="action" value="toggle_like">
                                    <button type="submit" class="btn <?php echo $isLiked ? 'btn-primary' : 'btn-secondary'; ?>" style="width: 100%;">
                                        <?php echo $isLiked ? '👍 Liked' : '👍 Like'; ?>
                                    </button>
                                </form>
                            </div>

                            <div style="padding: 1rem; background: #f9f7f4; border-radius: 8px;">
                                <div style="font-size: 0.9rem; color: #999; margin-bottom: 0.25rem;">Medium</div>
                                <div style="font-weight: 600; color: var(--color-primary-dark); margin-bottom: 1rem;">
                                    <?php echo htmlspecialchars($artwork['medium_used']); ?>
                                </div>

                                <div style="font-size: 0.9rem; color: #999; margin-bottom: 0.25rem;">Dimensions</div>
                                <div style="font-weight: 600; color: var(--color-primary-dark);">
                                    <?php echo htmlspecialchars($artwork['dimensions']); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Description -->
                <div class="card" style="margin-bottom: 2rem;">
                    <div class="card-header">📝 About This Artwork</div>
                    <div class="card-body">
                        <h3 style="color: var(--color-primary-dark); margin: 0 0 1rem 0;">Description</h3>
                        <p style="color: #666; line-height: 1.6; margin-bottom: 2rem;">
                            <?php echo nl2br(htmlspecialchars($artwork['description'])); ?>
                        </p>

                        <h3 style="color: var(--color-primary-dark); margin: 0 0 1rem 0;">Cultural Significance</h3>
                        <p style="color: #666; line-height: 1.6; margin-bottom: 2rem;">
                            <?php echo nl2br(htmlspecialchars($artwork['cultural_significance'])); ?>
                        </p>

                        <h3 style="color: var(--color-primary-dark); margin: 0 0 1rem 0;">Story Behind the Artwork</h3>
                        <p style="color: #666; line-height: 1.6;">
                            <?php echo nl2br(htmlspecialchars($artwork['story_behind'])); ?>
                        </p>
                    </div>
                </div>

                <!-- Comments Section -->
                <div class="card">
                    <div class="card-header">💬 Comments (<?php echo count($comments); ?>)</div>
                    <div class="card-body">
                        <?php if ($message): ?>
                            <div class="alert alert-<?php echo $messageType; ?>" style="margin-bottom: 1rem;">
                                <?php echo htmlspecialchars($message); ?>
                            </div>
                        <?php endif; ?>

                        <!-- Comment Form -->
                        <form method="POST" style="margin-bottom: 2rem;">
                            <input type="hidden" name="action" value="submit_comment">
                            <div class="form-group">
                                <textarea name="comment_text" placeholder="Share your thoughts about this artwork..." style="min-height: 100px;" required></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary">Post Comment</button>
                        </form>

                        <!-- Comments List -->
                        <div style="display: grid; gap: 1rem;">
                            <?php if (!empty($comments)): ?>
                                <?php foreach ($comments as $comment): ?>
                                    <div style="padding: 1rem; border: 1px solid var(--color-border); border-radius: 8px;">
                                        <div style="display: flex; gap: 1rem; margin-bottom: 0.75rem;">
                                            <div style="width: 40px; height: 40px; background: var(--color-secondary); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 600; color: white; flex-shrink: 0;">
                                                <?php echo substr($comment['full_name'], 0, 1); ?>
                                            </div>
                                            <div style="flex: 1;">
                                                <div style="font-weight: 600; color: var(--color-primary-dark);">
                                                    <?php echo htmlspecialchars($comment['full_name']); ?>
                                                </div>
                                                <div style="font-size: 0.85rem; color: #999;">
                                                    <?php echo date('M d, Y H:i', strtotime($comment['created_at'])); ?>
                                                </div>
                                            </div>
                                        </div>
                                        <p style="margin: 0; color: #666;">
                                            <?php echo nl2br(htmlspecialchars($comment['comment_text'])); ?>
                                        </p>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p style="text-align: center; color: #999;">No comments yet. Be the first to comment!</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <footer>
                <p>&copy; 2024 Cultural Preservation Platform - Community Portal. All rights reserved.</p>
            </footer>
        </div>
    </div>
</body>
</html>
