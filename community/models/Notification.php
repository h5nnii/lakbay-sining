<?php
/**
 * Notification Model - Handle notifications
 */

require_once __DIR__ . '/BaseModel.php';

class Notification extends BaseModel {
    protected $table = 'tbl_notifications';

    /**
     * Get unread notifications
     */
    public function getUnread($memberId, $limit = 10) {
        $stmt = $this->db->prepare("
            SELECT * FROM tbl_notifications
            WHERE member_id = ? AND is_read = ?
            ORDER BY created_at DESC
            LIMIT ?
        ");
        $stmt->execute([$memberId, false, $limit]);
        return $stmt->fetchAll();
    }

    /**
     * Get all notifications
     */
    public function getByMember($memberId, $limit = ITEMS_PER_PAGE, $offset = 0) {
        $stmt = $this->db->prepare("
            SELECT * FROM tbl_notifications
            WHERE member_id = ?
            ORDER BY created_at DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$memberId, $limit, $offset]);
        return $stmt->fetchAll();
    }

    /**
     * Mark as read
     */
    public function markAsRead($notificationId) {
        $stmt = $this->db->prepare("UPDATE tbl_notifications SET is_read = ? WHERE notification_id = ?");
        $stmt->execute([true, $notificationId]);
        return true;
    }

    /**
     * Get unread count
     */
    public function getUnreadCount($memberId) {
        $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM tbl_notifications WHERE member_id = ? AND is_read = ?");
        $stmt->execute([$memberId, false]);
        $result = $stmt->fetch();
        return $result['total'] ?? 0;
    }
}
