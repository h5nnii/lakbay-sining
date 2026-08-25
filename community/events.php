<?php
session_start();
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/models/Auth.php';
require_once __DIR__ . '/models/Event.php';
require_once __DIR__ . '/models/Notification.php';

$auth = new Auth();
if (!$auth->verifySession() || !$auth->isCommunityMember()) {
    session_destroy();
    header('Location: ' . BASE_URL . 'index.php');
    exit;
}

$eventModel = new Event();
$notificationModel = new Notification();
$message = '';
$messageType = '';

// Handle registration
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'register') {
    $eventId = intval($_POST['event_id']);
    $result = $eventModel->register($eventId, $_SESSION['member_id']);
    
    if ($result['success']) {
        $message = $result['message'];
        $messageType = 'success';
    } else {
        $message = $result['message'];
        $messageType = 'error';
    }
}

// Handle cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'cancel') {
    $eventId = intval($_POST['event_id']);
    $result = $eventModel->cancelRegistration($eventId, $_SESSION['member_id']);
    
    if ($result['success']) {
        $message = $result['message'];
        $messageType = 'success';
    } else {
        $message = $result['message'];
        $messageType = 'error';
    }
}

$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * ITEMS_PER_PAGE;

$upcomingEvents = $eventModel->getUpcoming(ITEMS_PER_PAGE, $offset);
$registeredEvents = $eventModel->getMemberRegistrations($_SESSION['member_id'], ITEMS_PER_PAGE, 0);

// Count total events
$stmt = getDB()->prepare("SELECT COUNT(*) as total FROM tbl_events WHERE event_date >= NOW() AND is_published = ?");
$stmt->execute([true]);
$totalEvents = $stmt->fetch()['total'] ?? 0;
$totalPages = ceil($totalEvents / ITEMS_PER_PAGE);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cultural Events - Community Portal</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>public/css/style.css">
</head>
<body>
    <div class="layout">
        <?php include __DIR__ . '/views/sidebar.php'; ?>

        <div class="main-content">
            <!-- Topbar -->
            <div class="topbar">
                <div class="topbar-left">
                    <h2 style="margin: 0;">📅 Cultural Events</h2>
                </div>
            </div>

            <!-- Content -->
            <div class="content-wrapper">
                <div class="page-header">
                    <div class="page-title">
                        <h1>Participate in Cultural Events</h1>
                    </div>
                    <p class="page-description">Discover and register for cultural festivals, art exhibitions, and heritage workshops</p>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <!-- Your Registrations -->
                <?php if (!empty($registeredEvents)): ?>
                    <div class="card" style="margin-bottom: 2rem;">
                        <div class="card-header">📌 Your Registrations</div>
                        <div class="card-body">
                            <div style="display: grid; gap: 1rem;">
                                <?php foreach ($registeredEvents as $event): ?>
                                    <div style="padding: 1rem; border: 1px solid var(--color-border); border-radius: 8px; background: #f9f7f4;">
                                        <div style="display: flex; justify-content: space-between; align-items: start; gap: 1rem;">
                                            <div style="flex: 1;">
                                                <h4 style="margin: 0; color: var(--color-primary-dark);"><?php echo htmlspecialchars($event['event_name']); ?></h4>
                                                <p style="margin: 0.5rem 0 0 0; color: var(--color-accent); font-size: 0.9rem;">
                                                    📍 <?php echo htmlspecialchars($event['venue']); ?>
                                                </p>
                                                <p style="margin: 0.5rem 0 0 0; color: #666; font-size: 0.9rem;">
                                                    🕐 <?php echo date('F d, Y - H:i', strtotime($event['event_date'])); ?>
                                                </p>
                                                <div style="margin-top: 0.75rem;">
                                                    <span class="badge badge-success">✓ Registered</span>
                                                </div>
                                            </div>
                                            <form method="POST" style="display: flex; gap: 0.5rem;">
                                                <input type="hidden" name="action" value="cancel">
                                                <input type="hidden" name="event_id" value="<?php echo $event['event_id']; ?>">
                                                <button type="submit" class="btn btn-danger btn-small" onclick="return confirm('Cancel registration?');">Cancel</button>
                                            </form>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Upcoming Events -->
                <div class="card">
                    <div class="card-header">🎪 Upcoming Events</div>
                    <div class="card-body">
                        <?php if (!empty($upcomingEvents)): ?>
                            <div style="display: grid; gap: 1rem;">
                                <?php foreach ($upcomingEvents as $event): ?>
                                    <?php 
                                        $isRegistered = $eventModel->isRegistered($event['event_id'], $_SESSION['member_id']);
                                    ?>
                                    <div style="padding: 1rem; border: 1px solid var(--color-border); border-radius: 8px;">
                                        <div style="display: flex; justify-content: space-between; align-items: start; gap: 1rem;">
                                            <div style="flex: 1;">
                                                <h4 style="margin: 0; color: var(--color-primary-dark);"><?php echo htmlspecialchars($event['event_name']); ?></h4>
                                                <p style="margin: 0.5rem 0 0 0; color: var(--color-accent); font-size: 0.9rem;">
                                                    📍 <?php echo htmlspecialchars($event['venue']); ?>
                                                </p>
                                                <p style="margin: 0.5rem 0 0 0; color: #666; font-size: 0.85rem;">
                                                    <?php echo htmlspecialchars($event['description']); ?>
                                                </p>
                                                <p style="margin: 0.5rem 0 0 0; color: #666; font-size: 0.9rem;">
                                                    🕐 <?php echo date('F d, Y - H:i', strtotime($event['event_date'])); ?>
                                                </p>
                                                <p style="margin: 0.5rem 0 0 0; color: #666; font-size: 0.9rem;">
                                                    👥 <?php echo $event['current_registrations']; ?>/<?php echo $event['max_registrations']; ?> registered
                                                </p>
                                            </div>
                                            <?php if ($isRegistered): ?>
                                                <span class="badge badge-success">✓ Registered</span>
                                            <?php else: ?>
                                                <?php if ($event['current_registrations'] < $event['max_registrations']): ?>
                                                    <form method="POST">
                                                        <input type="hidden" name="action" value="register">
                                                        <input type="hidden" name="event_id" value="<?php echo $event['event_id']; ?>">
                                                        <button type="submit" class="btn btn-primary btn-small">Register</button>
                                                    </form>
                                                <?php else: ?>
                                                    <span class="badge badge-error">Full</span>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p style="text-align: center; color: #999;">No upcoming events at this time.</p>
                        <?php endif; ?>
                    </div>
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
