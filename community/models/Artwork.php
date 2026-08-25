<?php
/**
 * Artwork Model - Handle artwork viewing and interactions
 */

require_once __DIR__ . '/BaseModel.php';

class Artwork extends BaseModel {
    protected $table = 'tbl_artworks';

    /**
     * Get approved artworks
     */
    public function getApproved($limit = ITEMS_PER_PAGE, $offset = 0) {
        $stmt = $this->db->prepare("
            SELECT a.*, at.full_name as artist_name, c.category_name
            FROM tbl_artworks a
            JOIN tbl_artists ar ON a.artist_id = ar.artist_id
            JOIN tbl_users at ON ar.user_id = at.user_id
            LEFT JOIN tbl_categories c ON a.category_id = c.category_id
            WHERE a.status = ?
            ORDER BY a.created_at DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([ARTWORK_APPROVED, $limit, $offset]);
        return $stmt->fetchAll();
    }

    /**
     * Get featured artworks
     */
    public function getFeatured($limit = 6) {
        $stmt = $this->db->prepare("
            SELECT a.*, at.full_name as artist_name, c.category_name
            FROM tbl_artworks a
            JOIN tbl_artists ar ON a.artist_id = ar.artist_id
            JOIN tbl_users at ON ar.user_id = at.user_id
            LEFT JOIN tbl_categories c ON a.category_id = c.category_id
            WHERE a.status = ? AND a.is_featured = ?
            ORDER BY a.created_at DESC
            LIMIT ?
        ");
        $stmt->execute([ARTWORK_APPROVED, true, $limit]);
        return $stmt->fetchAll();
    }

    /**
     * Get artwork details
     */
    public function getDetails($artworkId) {
        $stmt = $this->db->prepare("
            SELECT a.*, at.full_name as artist_name, ar.biography as artist_bio,
                   c.category_name, COUNT(DISTINCT l.like_id) as like_count,
                   COUNT(DISTINCT cmt.comment_id) as comment_count
            FROM tbl_artworks a
            JOIN tbl_artists ar ON a.artist_id = ar.artist_id
            JOIN tbl_users at ON ar.user_id = at.user_id
            LEFT JOIN tbl_categories c ON a.category_id = c.category_id
            LEFT JOIN tbl_likes l ON a.artwork_id = l.artwork_id
            LEFT JOIN tbl_comments cmt ON a.artwork_id = cmt.artwork_id
            WHERE a.artwork_id = ? AND a.status = ?
            GROUP BY a.artwork_id
        ");
        $stmt->execute([$artworkId, ARTWORK_APPROVED]);
        return $stmt->fetch();
    }

    /**
     * Search artworks
     */
    public function search($keyword, $limit = ITEMS_PER_PAGE, $offset = 0) {
        $keyword = '%' . $keyword . '%';
        $stmt = $this->db->prepare("
            SELECT a.*, at.full_name as artist_name, c.category_name
            FROM tbl_artworks a
            JOIN tbl_artists ar ON a.artist_id = ar.artist_id
            JOIN tbl_users at ON ar.user_id = at.user_id
            LEFT JOIN tbl_categories c ON a.category_id = c.category_id
            WHERE a.status = ? AND (a.title LIKE ? OR a.description LIKE ?)
            ORDER BY a.created_at DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([ARTWORK_APPROVED, $keyword, $keyword, $limit, $offset]);
        return $stmt->fetchAll();
    }

    /**
     * Filter by category
     */
    public function filterByCategory($categoryId, $limit = ITEMS_PER_PAGE, $offset = 0) {
        $stmt = $this->db->prepare("
            SELECT a.*, at.full_name as artist_name, c.category_name
            FROM tbl_artworks a
            JOIN tbl_artists ar ON a.artist_id = ar.artist_id
            JOIN tbl_users at ON ar.user_id = at.user_id
            LEFT JOIN tbl_categories c ON a.category_id = c.category_id
            WHERE a.status = ? AND a.category_id = ?
            ORDER BY a.created_at DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([ARTWORK_APPROVED, $categoryId, $limit, $offset]);
        return $stmt->fetchAll();
    }

    /**
     * Get artist's artworks
     */
    public function getByArtist($artistId, $limit = ITEMS_PER_PAGE, $offset = 0) {
        $stmt = $this->db->prepare("
            SELECT a.*, c.category_name
            FROM tbl_artworks a
            LEFT JOIN tbl_categories c ON a.category_id = c.category_id
            WHERE a.artist_id = ? AND a.status = ?
            ORDER BY a.created_at DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$artistId, ARTWORK_APPROVED, $limit, $offset]);
        return $stmt->fetchAll();
    }

    /**
     * Increment view count
     */
    public function incrementViews($artworkId) {
        try {
            $stmt = $this->db->prepare("UPDATE tbl_artworks SET view_count = view_count + 1 WHERE artwork_id = ?");
            $stmt->execute([$artworkId]);
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Get total count of approved artworks
     */
    public function getTotalApproved() {
        $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM tbl_artworks WHERE status = ?");
        $stmt->execute([ARTWORK_APPROVED]);
        $result = $stmt->fetch();
        return $result['total'] ?? 0;
    }
}
