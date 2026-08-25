<?php
/**
 * Comment Model - Handle comments on artworks and archive
 */

require_once __DIR__ . '/BaseModel.php';

class Comment extends BaseModel {
    protected $table = 'tbl_comments';

    /**
     * Submit comment
     */
    public function submitComment($memberId, $commentText, $artworkId = null, $archiveId = null) {
        if (empty($commentText)) {
            return $this->response(false, 'Comment cannot be empty');
        }

        try {
            $stmt = $this->db->prepare("
                INSERT INTO tbl_comments (member_id, artwork_id, archive_id, comment_text)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$memberId, $artworkId, $archiveId, $commentText]);
            return $this->response(true, 'Comment added successfully');
        } catch (Exception $e) {
            return $this->response(false, 'Failed to add comment');
        }
    }

    /**
     * Get comments for artwork
     */
    public function getArtworkComments($artworkId) {
        $stmt = $this->db->prepare("
            SELECT c.*, cm.profile_picture, u.full_name
            FROM tbl_comments c
            JOIN tbl_community_members cm ON c.member_id = cm.member_id
            JOIN tbl_users u ON cm.user_id = u.user_id
            WHERE c.artwork_id = ? AND c.is_approved = ?
            ORDER BY c.created_at DESC
        ");
        $stmt->execute([$artworkId, true]);
        return $stmt->fetchAll();
    }

    /**
     * Get comments for archive
     */
    public function getArchiveComments($archiveId) {
        $stmt = $this->db->prepare("
            SELECT c.*, cm.profile_picture, u.full_name
            FROM tbl_comments c
            JOIN tbl_community_members cm ON c.member_id = cm.member_id
            JOIN tbl_users u ON cm.user_id = u.user_id
            WHERE c.archive_id = ? AND c.is_approved = ?
            ORDER BY c.created_at DESC
        ");
        $stmt->execute([$archiveId, true]);
        return $stmt->fetchAll();
    }
}
