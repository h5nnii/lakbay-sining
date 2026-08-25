<?php
/**
 * CulturalArchive Model - Handle cultural heritage content
 */

require_once __DIR__ . '/BaseModel.php';

class CulturalArchive extends BaseModel {
    protected $table = 'tbl_cultural_archive';

    /**
     * Get approved archive entries
     */
    public function getApproved($limit = ITEMS_PER_PAGE, $offset = 0) {
        $stmt = $this->db->prepare("
            SELECT ca.*, c.category_name
            FROM tbl_cultural_archive ca
            LEFT JOIN tbl_categories c ON ca.category_id = c.category_id
            WHERE ca.status = ?
            ORDER BY ca.created_at DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute(['Approved', $limit, $offset]);
        return $stmt->fetchAll();
    }

    /**
     * Get archive details
     */
    public function getDetails($archiveId) {
        $stmt = $this->db->prepare("
            SELECT ca.*, c.category_name, COUNT(DISTINCT l.like_id) as like_count,
                   COUNT(DISTINCT cmt.comment_id) as comment_count
            FROM tbl_cultural_archive ca
            LEFT JOIN tbl_categories c ON ca.category_id = c.category_id
            LEFT JOIN tbl_likes l ON ca.archive_id = l.archive_id
            LEFT JOIN tbl_comments cmt ON ca.archive_id = cmt.archive_id
            WHERE ca.archive_id = ? AND ca.status = ?
            GROUP BY ca.archive_id
        ");
        $stmt->execute([$archiveId, 'Approved']);
        return $stmt->fetch();
    }

    /**
     * Filter by category
     */
    public function filterByCategory($categoryId, $limit = ITEMS_PER_PAGE, $offset = 0) {
        $stmt = $this->db->prepare("
            SELECT ca.*, c.category_name
            FROM tbl_cultural_archive ca
            LEFT JOIN tbl_categories c ON ca.category_id = c.category_id
            WHERE ca.category_id = ? AND ca.status = ?
            ORDER BY ca.created_at DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$categoryId, 'Approved', $limit, $offset]);
        return $stmt->fetchAll();
    }

    /**
     * Search archive
     */
    public function search($keyword, $limit = ITEMS_PER_PAGE, $offset = 0) {
        $keyword = '%' . $keyword . '%';
        $stmt = $this->db->prepare("
            SELECT ca.*, c.category_name
            FROM tbl_cultural_archive ca
            LEFT JOIN tbl_categories c ON ca.category_id = c.category_id
            WHERE ca.status = ? AND (ca.title LIKE ? OR ca.content LIKE ?)
            ORDER BY ca.created_at DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute(['Approved', $keyword, $keyword, $limit, $offset]);
        return $stmt->fetchAll();
    }

    /**
     * Increment view count
     */
    public function incrementViews($archiveId) {
        try {
            $stmt = $this->db->prepare("UPDATE tbl_cultural_archive SET view_count = view_count + 1 WHERE archive_id = ?");
            $stmt->execute([$archiveId]);
            return true;
        } catch (Exception $e) {
            return false;
        }
    }
}
