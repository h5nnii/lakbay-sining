<?php
session_start();
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/models/Auth.php';
require_once __DIR__ . '/models/Notification.php';

$auth = new Auth();
if (!$auth->verifySession() || !$auth->isCommunityMember()) {
    session_destroy();
    header('Location: ' . BASE_URL . 'index.php');
    exit;
}

$notificationModel = new Notification();

// Handle mark as read
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'mark_read') {
    $notificationId = intval($_POST['notification_id']);
    $notificationModel->markAsRead($notificationId);
}

$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * ITEMS_PER_PAGE;

$notifications = $notificationModel->getByMember($_SESSION['member_id'], ITEMS_PER_PAGE, $offset);
$unreadCount = $notificationModel->getUnreadCount($_SESSION['member_id']);

// Count total
$stmt = getDB()->prepare("SELECT COUNT(*) as total FROM tbl_notifications WHERE member_id = ?");
$stmt->execute([$_SESSION['member_id']]);
$totalNotifications = $stmt->fetch()['total'] ?? 0;
$totalPages = ceil($totalNotifications / ITEMS_PER_PAGE);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - Community Portal</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>public/css/style.css">
</head>
<body>
    <div class="layout">
        <?php include __DIR__ . '/views/sidebar.php'; ?>

        <div class="main-content">
            <!-- Topbar -->
            <div class="topbar">
                <div class="topbar-left">
                    <h2 style="margin: 0;">🔔 Notifications</h2>
                </div>
                <div class="topbar-right">
                    <?php if ($unreadCount > 0): ?>
                        <span style="background: var(--color-danger); color: white; padding: 0.5rem 0.75rem; border-radius: 20px; font-size: 0.85rem;">
                            <?php echo $unreadCount; ?> unread
                        </span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Content -->
            <div class="content-wrapper">
                <div class="page-header">
                    <div class="page-title">
                        <h1>Stay Updated</h1>
                    </div>
                    <p class="page-description">View important updates and notifications about activities in the Cultural Preservation Platform</p>
                </div>

                <!-- Notifications List -->
                <div style="display: grid; gap: 1rem;">
                    <?php if (!empty($notifications)): ?>
                        <?php foreach ($notifications as $notif): ?>
                            <div style="padding: 1rem; border: 2px solid <?php echo $notif['is_read'] ? 'var(--color-border)' : 'var(--color-accent)'; ?>; border-radius: 8px; background: <?php echo $notif['is_read'] ? '#ffffff' : '#faf8f5'; ?>;">
                                <div style="display: flex; justify-content: space-between; align-items: start;">
                                    <div style="flex: 1;">
                                        <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.5rem;">
                                            <h4 style="margin: 0; color: var(--color-primary-dark);">
                                                <?php echo htmlspecialchars($notif['title']); ?>
                                            </h4>
                                            <?php if (!$notif['is_read']): ?>
                                                <span class="badge badge-accent" style="white-space: nowrap;">New</span>
                                            <?php endif; ?>
                                        </div>
                                        <p style="margin: 0.5rem 0 0 0; color: #666;">
                                            <?php echo htmlspecialchars($notif['message']); ?>
                                        </p>
                                        <div style="margin-top: 0.75rem; font-size: 0.85rem; color: #999;">
                                            <?php echo date('F d, Y H:i', strtotime($notif['created_at'])); ?>
                                        </div>
                                    </div>
                                    <?php if (!$notif['is_read']): ?>
                                        <form method="POST" style="margin-left: 1rem;">
                                            <input type="hidden" name="action" value="mark_read">
                                            <input type="hidden" name="notification_id" value="<?php echo $notif['notification_id']; ?>">
                                            <button type="submit" class="btn btn-small btn-secondary">Mark as Read</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div style="text-align: center; padding: 3rem; color: #999;">
                            <div style="font-size: 3rem; margin-bottom: 1rem;">🔕</div>
                            <p style="font-size: 1.1rem;">No notifications at this time.</p>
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
