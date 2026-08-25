<?php
/**
 * Like Model - Handle likes on content
 */

require_once __DIR__ . '/BaseModel.php';

class Like extends BaseModel {
    protected $table = 'tbl_likes';

    /**
     * Add like
     */
    public function addLike($memberId, $contentId, $contentType) {
        $field = ($contentType === 'Artwork') ? 'artwork_id' : 'archive_id';
        try {
            $stmt = $this->db->prepare("
                INSERT INTO tbl_likes (member_id, $field, like_type)
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$memberId, $contentId, $contentType]);
            return $this->response(true, 'Liked');
        } catch (Exception $e) {
            return $this->response(false, 'Already liked');
        }
    }

    /**
     * Remove like
     */
    public function removeLike($memberId, $contentId, $contentType) {
        $field = ($contentType === 'Artwork') ? 'artwork_id' : 'archive_id';
        $stmt = $this->db->prepare("
            DELETE FROM tbl_likes 
            WHERE member_id = ? AND $field = ?
        ");
        $stmt->execute([$memberId, $contentId]);
        return $this->response(true, 'Like removed');
    }

    /**
     * Check if liked
     */
    public function isLiked($memberId, $contentId, $contentType) {
        $field = ($contentType === 'Artwork') ? 'artwork_id' : 'archive_id';
        $stmt = $this->db->prepare("
            SELECT 1 FROM tbl_likes 
            WHERE member_id = ? AND $field = ? LIMIT 1
        ");
        $stmt->execute([$memberId, $contentId]);
        return $stmt->fetch() !== false;
    }
}
