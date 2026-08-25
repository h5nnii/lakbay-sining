<?php
/**
 * Feedback Model - Handle feedback submissions
 */

require_once __DIR__ . '/BaseModel.php';

class Feedback extends BaseModel {
    protected $table = 'tbl_feedback';

    /**
     * Submit feedback
     */
    public function submit($memberId, $subject, $message, $category) {
        if (empty($subject) || empty($message)) {
            return $this->response(false, 'Subject and message required');
        }

        try {
            $stmt = $this->db->prepare("
                INSERT INTO tbl_feedback (member_id, subject, message, category, status, created_at)
                VALUES (?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$memberId, $subject, $message, $category, 'Pending']);
            return $this->response(true, 'Feedback submitted successfully');
        } catch (Exception $e) {
            return $this->response(false, 'Failed to submit feedback');
        }
    }

    /**
     * Get member feedback
     */
    public function getByMember($memberId, $limit = ITEMS_PER_PAGE, $offset = 0) {
        $stmt = $this->db->prepare("
            SELECT * FROM tbl_feedback
            WHERE member_id = ?
            ORDER BY created_at DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$memberId, $limit, $offset]);
        return $stmt->fetchAll();
    }
}
