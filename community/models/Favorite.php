<?php
/**
 * Favorite Model - Handle favorite artworks and content
 */

require_once __DIR__ . '/BaseModel.php';

class Favorite extends BaseModel {
    protected $table = 'tbl_favorites';

    /**
     * Add to favorites
     */
    public function addFavorite($memberId, $contentId, $contentType) {
        if (!in_array($contentType, ['Artwork', 'Archive'])) {
            return $this->response(false, 'Invalid content type');
        }

        try {
            $field = ($contentType === 'Artwork') ? 'artwork_id' : 'archive_id';
            $stmt = $this->db->prepare("
                INSERT INTO tbl_favorites (member_id, $field, favorite_type)
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$memberId, $contentId, $contentType]);
            return $this->response(true, 'Added to favorites');
        } catch (Exception $e) {
            return $this->response(false, 'Already favorited');
        }
    }

    /**
     * Remove from favorites
     */
    public function removeFavorite($memberId, $contentId, $contentType) {
        $field = ($contentType === 'Artwork') ? 'artwork_id' : 'archive_id';
        $stmt = $this->db->prepare("
            DELETE FROM tbl_favorites 
            WHERE member_id = ? AND $field = ?
        ");
        $stmt->execute([$memberId, $contentId]);
        return $this->response(true, 'Removed from favorites');
    }

    /**
     * Get favorite artworks
     */
    public function getFavoriteArtworks($memberId, $limit = ITEMS_PER_PAGE, $offset = 0) {
        $stmt = $this->db->prepare("
            SELECT a.*, at.full_name as artist_name, c.category_name
            FROM tbl_favorites f
            JOIN tbl_artworks a ON f.artwork_id = a.artwork_id
            JOIN tbl_artists ar ON a.artist_id = ar.artist_id
            JOIN tbl_users at ON ar.user_id = at.user_id
            LEFT JOIN tbl_categories c ON a.category_id = c.category_id
            WHERE f.member_id = ? AND f.favorite_type = ?
            ORDER BY f.created_at DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$memberId, 'Artwork', $limit, $offset]);
        return $stmt->fetchAll();
    }

    /**
     * Check if favorited
     */
    public function isFavorited($memberId, $contentId, $contentType) {
        $field = ($contentType === 'Artwork') ? 'artwork_id' : 'archive_id';
        $stmt = $this->db->prepare("
            SELECT 1 FROM tbl_favorites 
            WHERE member_id = ? AND $field = ? LIMIT 1
        ");
        $stmt->execute([$memberId, $contentId]);
        return $stmt->fetch() !== false;
    }
}
