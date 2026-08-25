<?php
session_start();
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/models/Auth.php';
require_once __DIR__ . '/models/Feedback.php';

$auth = new Auth();
if (!$auth->verifySession() || !$auth->isCommunityMember()) {
    session_destroy();
    header('Location: ' . BASE_URL . 'index.php');
    exit;
}

$feedbackModel = new Feedback();
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit') {
    $subject = $_POST['subject'] ?? '';
    $messageText = $_POST['message'] ?? '';
    $category = $_POST['category'] ?? '';

    $result = $feedbackModel->submit($_SESSION['member_id'], $subject, $messageText, $category);
    if ($result['success']) {
        $message = 'Thank you! Your feedback has been submitted.';
        $messageType = 'success';
    } else {
        $message = $result['message'];
        $messageType = 'error';
    }
}

$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * ITEMS_PER_PAGE;

$myFeedback = $feedbackModel->getByMember($_SESSION['member_id'], ITEMS_PER_PAGE, $offset);

$stmt = getDB()->prepare("SELECT COUNT(*) as total FROM tbl_feedback WHERE member_id = ?");
$stmt->execute([$_SESSION['member_id']]);
$totalFeedback = $stmt->fetch()['total'] ?? 0;
$totalPages = ceil($totalFeedback / ITEMS_PER_PAGE);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feedback - Community Portal</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>public/css/style.css">
</head>
<body>
    <div class="layout">
        <?php include __DIR__ . '/views/sidebar.php'; ?>

        <div class="main-content">
            <!-- Topbar -->
            <div class="topbar">
                <div class="topbar-left">
                    <h2 style="margin: 0;">💬 Feedback</h2>
                </div>
            </div>

            <!-- Content -->
            <div class="content-wrapper">
                <div class="page-header">
                    <div class="page-title">
                        <h1>Share Your Feedback</h1>
                    </div>
                    <p class="page-description">Help us improve the Cultural Preservation Platform with your suggestions and feedback</p>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <!-- Feedback Form -->
                <div class="card" style="margin-bottom: 2rem;">
                    <div class="card-header">📝 Submit Feedback</div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="submit">

                            <div class="form-group">
                                <label for="category">Category *</label>
                                <select id="category" name="category" required style="width: 100%; padding: 0.75rem; border: 1px solid var(--color-border); border-radius: 8px;">
                                    <option value="">Select a category</option>
                                    <option value="bug">🐛 Bug Report</option>
                                    <option value="feature">✨ Feature Request</option>
                                    <option value="improvement">🚀 Improvement Suggestion</option>
                                    <option value="other">💡 Other</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="subject">Subject *</label>
                                <input type="text" id="subject" name="subject" placeholder="Brief subject of your feedback" required>
                            </div>

                            <div class="form-group">
                                <label for="message">Message *</label>
                                <textarea id="message" name="message" placeholder="Describe your feedback in detail..." required style="min-height: 150px;"></textarea>
                            </div>

                            <button type="submit" class="btn btn-primary">Submit Feedback</button>
                        </form>
                    </div>
                </div>

                <!-- Feedback History -->
                <div class="card">
                    <div class="card-header">📋 Your Feedback History</div>
                    <div class="card-body">
                        <?php if (!empty($myFeedback)): ?>
                            <div style="display: grid; gap: 1rem;">
                                <?php foreach ($myFeedback as $fb): ?>
                                    <div style="padding: 1rem; border: 1px solid var(--color-border); border-radius: 8px;">
                                        <div style="display: flex; justify-content: space-between; align-items: start;">
                                            <div style="flex: 1;">
                                                <h4 style="margin: 0 0 0.5rem 0; color: var(--color-primary-dark);">
                                                    <?php echo htmlspecialchars($fb['subject']); ?>
                                                </h4>
                                                <div style="display: flex; gap: 1rem; font-size: 0.85rem; color: #999; margin-bottom: 0.75rem;">
                                                    <span>📂 <?php echo ucfirst(htmlspecialchars($fb['category'])); ?></span>
                                                    <span>📅 <?php echo date('M d, Y', strtotime($fb['created_at'])); ?></span>
                                                </div>
                                                <p style="margin: 0; color: #666;">
                                                    <?php echo htmlspecialchars($fb['message']); ?>
                                                </p>
                                                <?php if ($fb['status'] === 'resolved'): ?>
                                                    <div style="margin-top: 1rem; padding: 0.75rem; background: #d4edda; border-left: 4px solid #28a745; border-radius: 4px;">
                                                        <div style="font-weight: 600; color: #155724; margin-bottom: 0.25rem;">✓ Resolved</div>
                                                        <div style="color: #155724; font-size: 0.85rem;">
                                                            <?php echo htmlspecialchars($fb['response']); ?>
                                                        </div>
                                                    </div>
                                                <?php elseif ($fb['status'] === 'in-progress'): ?>
                                                    <div style="margin-top: 0.75rem;">
                                                        <span class="badge badge-info">⏳ In Progress</span>
                                                    </div>
                                                <?php else: ?>
                                                    <div style="margin-top: 0.75rem;">
                                                        <span class="badge badge-secondary">📋 Pending</span>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p style="text-align: center; color: #999;">You haven't submitted any feedback yet.</p>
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
