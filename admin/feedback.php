<?php
/**
 * Feedback Management — SAN JUAN Cultural Art Hub
 */

$pageTitle = 'Feedback';
require_once 'header.php';
require_once __DIR__ . '/../models/Feedback.php';
require_once __DIR__ . '/../models/AuditLog.php';

$feedbackModel = new Feedback();
$auditLog      = new AuditLog();
$db            = getDB();

$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;

$message = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id     = (int)($_POST['feedback_id'] ?? 0);

    if ($action === 'delete' && $id) {
        $stmt = $db->prepare("DELETE FROM tbl_feedback WHERE feedback_id = ?");
        $stmt->execute([$id]);
        $message = ['type' => 'success', 'text' => 'Feedback entry deleted.'];
        $auditLog->logAction('Deleted Feedback', 'Feedback', 'ID: ' . $id);
    }
}

$result     = $feedbackModel->getAllFeedback($page, $perPage);
$feedbacks  = $result['data']['feedback']   ?? [];
$pagination = $result['data']['pagination'] ?? [];

$avgRating  = $db->query("SELECT AVG(rating) FROM tbl_feedback")->fetchColumn();
$totalFB    = $db->query("SELECT COUNT(*) FROM tbl_feedback")->fetchColumn();
$positiveN  = $db->query("SELECT COUNT(*) FROM tbl_feedback WHERE rating >= 4")->fetchColumn();
$responseN  = $db->query("SELECT COUNT(DISTINCT user_id) FROM tbl_feedback WHERE user_id IS NOT NULL")->fetchColumn();

function starIcons(int $rating): string {
    $filled = min(5, max(0, $rating));
    $out = '';
    for ($i = 0; $i < $filled; $i++) {
        $out .= '<i class="fas fa-star" style="color:var(--gold);font-size:0.9em;"></i>';
    }
    for ($i = $filled; $i < 5; $i++) {
        $out .= '<i class="far fa-star" style="color:var(--gold);font-size:0.9em;opacity:0.35;"></i>';
    }
    return $out;
}
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-comments"></i> Feedback</h1>
        <p class="page-subtitle">Visitor ratings and comments from the public portal</p>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $message['type']; ?>">
        <div class="alert-icon"><i class="fas fa-check"></i></div>
        <div class="alert-body"><?php echo htmlspecialchars($message['text']); ?></div>
    </div>
<?php endif; ?>

<!-- Stat Cards -->
<div class="stats-grid" style="grid-template-columns:repeat(4,1fr);margin-bottom:1.5rem;">
    <div class="stat-card">
        <div class="stat-card-top brown"></div>
        <div class="stat-icon-wrap"><i class="fas fa-comments"></i></div>
        <div class="stat-label">Total Feedback</div>
        <div class="stat-value"><?php echo number_format((int)$totalFB); ?></div>
        <div class="stat-badge gold">Submissions</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-top gold"></div>
        <div class="stat-icon-wrap" style="background:linear-gradient(135deg,var(--gold-dark),var(--gold));"><i class="fas fa-star"></i></div>
        <div class="stat-label">Avg. Rating</div>
        <div class="stat-value"><?php echo $avgRating ? number_format((float)$avgRating, 1) : '—'; ?></div>
        <div class="stat-badge gold">Out of 5.0</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-top green"></div>
        <div class="stat-icon-wrap" style="background:linear-gradient(135deg,#1e8449,var(--success));"><i class="fas fa-check"></i></div>
        <div class="stat-label">Positive Reviews</div>
        <div class="stat-value"><?php echo number_format((int)$positiveN); ?></div>
        <div class="stat-badge" style="background:var(--success-light);color:var(--success);">Rated 4+</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-top blue"></div>
        <div class="stat-icon-wrap" style="background:linear-gradient(135deg,#1a5276,var(--info));"><i class="fas fa-clipboard-list"></i></div>
        <div class="stat-label">Unique Visitors</div>
        <div class="stat-value"><?php echo number_format((int)$responseN); ?></div>
        <div class="stat-badge" style="background:var(--info-light);color:var(--info);">Respondents</div>
    </div>
</div>

<!-- Feedback Table -->
<div class="card">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-comments"></i> All Feedback</div>
        <span class="text-sm text-muted"><?php echo number_format((int)$totalFB); ?> total entries</span>
    </div>
    <div class="card-body" style="padding:0;">
        <?php if (!empty($feedbacks)): ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Visitor</th>
                            <th>Rating</th>
                            <th>Message</th>
                            <th>Related Artwork</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($feedbacks as $fb): ?>
                            <tr>
                                <td class="fw-600 text-brown text-sm">
                                    <?php echo htmlspecialchars($fb['visitor_name'] ?? $fb['full_name'] ?? 'Anonymous'); ?>
                                </td>
                                <td style="white-space:nowrap;">
                                    <?php echo starIcons((int)($fb['rating'] ?? 0)); ?>
                                    <span class="text-xs text-muted" style="margin-left:0.3rem;">(<?php echo (int)($fb['rating'] ?? 0); ?>)</span>
                                </td>
                                <td class="text-sm" style="max-width:280px;">
                                    <?php echo htmlspecialchars(mb_strimwidth($fb['message'] ?? '', 0, 120, '…')); ?>
                                </td>
                                <td class="text-sm text-muted">
                                    <?php echo !empty($fb['artwork_title']) ? htmlspecialchars($fb['artwork_title']) : '—'; ?>
                                </td>
                                <td class="text-xs text-muted">
                                    <?php echo date('M j, Y', strtotime($fb['created_at'])); ?>
                                </td>
                                <td>
                                    <form method="POST" onsubmit="return confirm('Delete this feedback entry?')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="feedback_id" value="<?php echo $fb['feedback_id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-danger btn-icon" title="Delete"><i class="fas fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center" style="padding:3.5rem;color:var(--wood-medium);font-style:italic;">
                <div style="font-size:3rem;opacity:0.2;margin-bottom:0.75rem;"><i class="fas fa-comments"></i></div>
                No feedback received yet
            </div>
        <?php endif; ?>
    </div>

    <?php if (!empty($pagination) && ($pagination['total_pages'] ?? 1) > 1): ?>
        <div class="card-footer">
            <div class="pagination" style="padding:0;">
                <?php
                    $tp = $pagination['total_pages'];
                    $cp = $pagination['current_page'];
                    if ($cp > 1): ?>
                        <a class="page-btn" href="?page=<?php echo $cp-1; ?>"><i class="fas fa-arrow-left"></i></a>
                    <?php endif;
                    for ($i = max(1,$cp-2); $i <= min($tp,$cp+2); $i++): ?>
                        <a class="page-btn <?php echo $i === $cp ? 'active' : ''; ?>" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                    <?php endfor;
                    if ($cp < $tp): ?>
                        <a class="page-btn" href="?page=<?php echo $cp+1; ?>"><i class="fas fa-arrow-right"></i></a>
                    <?php endif; ?>
            </div>
            <span class="text-sm text-muted">Page <?php echo $cp; ?> of <?php echo $tp; ?></span>
        </div>
    <?php endif; ?>
</div>

<?php require_once 'footer.php'; ?>
