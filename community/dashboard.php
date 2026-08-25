<?php
session_start();
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/models/Auth.php';
require_once __DIR__ . '/models/CommunityMember.php';
require_once __DIR__ . '/models/Artwork.php';
require_once __DIR__ . '/models/Event.php';
require_once __DIR__ . '/models/Notification.php';

$auth = new Auth();
if (!$auth->verifySession() || !$auth->isCommunityMember()) {
    session_destroy();
    header('Location: ' . BASE_URL . 'index.php');
    exit;
}

$memberModel = new CommunityMember();
$artworkModel = new Artwork();
$eventModel = new Event();
$notificationModel = new Notification();

$member = $memberModel->getProfile($_SESSION['member_id']);
$stats = $memberModel->getStatistics($_SESSION['member_id']);
$featuredArtworks = $artworkModel->getFeatured(6);
$upcomingEvents = $eventModel->getUpcoming(4, 0);
$recentNotifications = $notificationModel->getUnread($_SESSION['member_id'], 5);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Community Portal</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>public/css/style.css">
</head>
<body>
    <div class="layout">
        <?php include __DIR__ . '/views/sidebar.php'; ?>

        <div class="main-content">
            <!-- Topbar -->
            <div class="topbar">
                <div class="topbar-left">
                    <h2 style="margin: 0;">Welcome back, <?php echo htmlspecialchars($_SESSION['full_name']); ?> 👋</h2>
                </div>
                <div class="topbar-right">
                    <div class="user-info">
                        <?php if ($member['profile_picture']): ?>
                            <img src="<?php echo UPLOAD_URL . htmlspecialchars($member['profile_picture']); ?>" 
                                 class="user-avatar" style="width: 45px; height: 45px; border-radius: 50%; object-fit: cover; margin: 0;">
                        <?php else: ?>
                            <div class="user-avatar"><?php echo substr($_SESSION['full_name'], 0, 1); ?></div>
                        <?php endif; ?>
                        <div>
                            <div style="font-weight: 600; color: var(--color-primary-dark);"><?php echo htmlspecialchars($_SESSION['full_name']); ?></div>
                            <div style="font-size: 0.8rem; color: #999;">Community Member</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Content -->
            <div class="content-wrapper">
                <!-- Page Header -->
                <div class="page-header">
                    <div class="page-title">
                        <h1>Dashboard</h1>
                    </div>
                    <p class="page-description">Explore our cultural heritage and discover the artworks of San Juan, Batangas</p>
                </div>

                <!-- Statistics -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-card-icon">📸</div>
                        <div class="stat-card-number"><?php echo $artworkModel->getTotalApproved(); ?></div>
                        <div class="stat-card-label">Total Artworks</div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-card-icon">❤️</div>
                        <div class="stat-card-number"><?php echo $stats['favorites']; ?></div>
                        <div class="stat-card-label">My Favorites</div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-card-icon">💬</div>
                        <div class="stat-card-number"><?php echo $stats['comments']; ?></div>
                        <div class="stat-card-label">My Comments</div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-card-icon">📅</div>
                        <div class="stat-card-number"><?php echo $stats['events_registered']; ?></div>
                        <div class="stat-card-label">Events Registered</div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="card" style="margin-bottom: 2rem;">
                    <div class="card-header">⚡ Quick Actions</div>
                    <div class="card-body">
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 1rem;">
                            <a href="<?php echo BASE_URL; ?>gallery.php" class="btn btn-primary btn-block" style="text-align: center; padding: 1rem;">
                                Explore Gallery
                            </a>
                            <a href="<?php echo BASE_URL; ?>artist_directory.php" class="btn btn-secondary btn-block" style="text-align: center; padding: 1rem;">
                                View Artists
                            </a>
                            <a href="<?php echo BASE_URL; ?>digital_archive.php" class="btn btn-accent btn-block" style="text-align: center; padding: 1rem;">
                                Cultural Archive
                            </a>
                            <a href="<?php echo BASE_URL; ?>events.php" class="btn btn-primary btn-block" style="text-align: center; padding: 1rem;">
                                Browse Events
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Featured Artworks -->
                <div class="card" style="margin-bottom: 2rem;">
                    <div class="card-header">Featured Artworks</div>
                    <div class="card-body">
                        <?php if (!empty($featuredArtworks)): ?>
                            <div class="grid grid-3">
                                <?php foreach ($featuredArtworks as $artwork): ?>
                                    <div class="gallery-card">
                                        <img src="<?php echo UPLOAD_URL . htmlspecialchars($artwork['image_path']); ?>" 
                                             alt="<?php echo htmlspecialchars($artwork['title']); ?>" class="gallery-image">
                                        <div class="gallery-info">
                                            <div class="gallery-title"><?php echo htmlspecialchars($artwork['title']); ?></div>
                                            <div class="gallery-artist"><?php echo htmlspecialchars($artwork['artist_name']); ?></div>
                                            <span class="gallery-category"><?php echo htmlspecialchars($artwork['category_name']); ?></span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p style="text-align: center; color: #999;">No featured artworks yet.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Upcoming Events -->
                <div class="card" style="margin-bottom: 2rem;">
                    <div class="card-header">Upcoming Cultural Events</div>
                    <div class="card-body">
                        <?php if (!empty($upcomingEvents)): ?>
                            <div style="display: grid; gap: 1rem;">
                                <?php foreach ($upcomingEvents as $event): ?>
                                    <div style="padding: 1rem; border: 1px solid var(--color-border); border-radius: 8px; background: #f9f7f4;">
                                        <div style="display: flex; justify-content: space-between; align-items: start;">
                                            <div>
                                                <h4 style="margin: 0; color: var(--color-primary-dark);"><?php echo htmlspecialchars($event['event_name']); ?></h4>
                                                <p style="margin: 0.5rem 0 0 0; color: var(--color-accent); font-size: 0.9rem;">
                                                    📍 <?php echo htmlspecialchars($event['venue']); ?>
                                                </p>
                                                <p style="margin: 0.5rem 0 0 0; color: #666; font-size: 0.9rem;">
                                                    🕐 <?php echo date('M d, Y - H:i', strtotime($event['event_date'])); ?>
                                                </p>
                                            </div>
                                            <a href="<?php echo BASE_URL; ?>events.php" class="btn btn-primary btn-small">View</a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p style="text-align: center; color: #999;">No upcoming events at this time.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Recent Notifications -->
                <?php if (!empty($recentNotifications)): ?>
                    <div class="card">
                        <div class="card-header">🔔 Recent Notifications</div>
                        <div class="card-body">
                            <div style="display: grid; gap: 0.75rem;">
                                <?php foreach ($recentNotifications as $notif): ?>
                                    <div style="padding: 0.75rem; background: #f9f7f4; border-left: 4px solid var(--color-accent); border-radius: 4px;">
                                        <div style="font-weight: 600; color: var(--color-primary-dark);">
                                            <?php echo htmlspecialchars($notif['title']); ?>
                                        </div>
                                        <div style="font-size: 0.9rem; color: #666; margin-top: 0.25rem;">
                                            <?php echo htmlspecialchars($notif['message']); ?>
                                        </div>
                                        <div style="font-size: 0.8rem; color: #999; margin-top: 0.5rem;">
                                            <?php echo date('M d, Y H:i', strtotime($notif['created_at'])); ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Footer -->
            <footer>
                <p>&copy; 2026 Cultural Preservation Platform - Community Portal. All rights reserved.</p>
            </footer>
        </div>
    </div>
</body>
</html>
