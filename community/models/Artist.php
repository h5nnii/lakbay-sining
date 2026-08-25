<?php
/**
 * Artist Model - Display artist information
 */

require_once __DIR__ . '/BaseModel.php';

class Artist extends BaseModel {
    protected $table = 'tbl_artists';

    /**
     * Get verified artists
     */
    public function getVerified($limit = ITEMS_PER_PAGE, $offset = 0) {
        $stmt = $this->db->prepare("
            SELECT a.*, u.full_name, u.email, COUNT(DISTINCT aw.artwork_id) as artwork_count
            FROM tbl_artists a
            JOIN tbl_users u ON a.user_id = u.user_id
            LEFT JOIN tbl_artworks aw ON a.artist_id = aw.artist_id AND aw.status = ?
            WHERE a.verification_status = ?
            GROUP BY a.artist_id
            ORDER BY a.created_at DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([ARTWORK_APPROVED, 'Verified', $limit, $offset]);
        return $stmt->fetchAll();
    }

    /**
     * Get artist details
     */
    public function getDetails($artistId) {
        $stmt = $this->db->prepare("
            SELECT a.*, u.full_name, u.email, u.created_at as joined_date
            FROM tbl_artists a
            JOIN tbl_users u ON a.user_id = u.user_id
            WHERE a.artist_id = ?
        ");
        $stmt->execute([$artistId]);
        return $stmt->fetch();
    }

    /**
     * Get artist's approved artworks
     */
    public function getArtworks($artistId, $limit = ITEMS_PER_PAGE, $offset = 0) {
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
     * Search artists
     */
    public function search($keyword, $limit = ITEMS_PER_PAGE, $offset = 0) {
        $keyword = '%' . $keyword . '%';
        $stmt = $this->db->prepare("
            SELECT a.*, u.full_name, u.email, COUNT(DISTINCT aw.artwork_id) as artwork_count
            FROM tbl_artists a
            JOIN tbl_users u ON a.user_id = u.user_id
            LEFT JOIN tbl_artworks aw ON a.artist_id = aw.artist_id AND aw.status = ?
            WHERE a.verification_status = ? AND (u.full_name LIKE ? OR a.biography LIKE ?)
            GROUP BY a.artist_id
            ORDER BY a.created_at DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([ARTWORK_APPROVED, 'Verified', $keyword, $keyword, $limit, $offset]);
        return $stmt->fetchAll();
    }
}
