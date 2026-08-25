<?php
/**
 * Favorites Model
 * Manages community member's favorite artists
 */

require_once __DIR__ . '/BaseModel.php';

class Favorites extends BaseModel {
    protected $table = 'tbl_favorite_artists';

    /**
     * Add artist to favorites
     */
    public function addFavorite($userId, $artistId) {
        try {
            // Check if already favorited
            $stmt = $this->db->prepare("
                SELECT favorite_id FROM tbl_favorite_artists 
                WHERE user_id = ? AND artist_id = ?
            ");
            $stmt->execute([$userId, $artistId]);
            
            if ($stmt->fetch()) {
                return $this->response(false, 'Already in favorites');
            }

            // Add to favorites
            $stmt = $this->db->prepare("
                INSERT INTO tbl_favorite_artists (user_id, artist_id, created_at)
                VALUES (?, ?, NOW())
            ");
            $stmt->execute([$userId, $artistId]);

            return $this->response(true, 'Artist added to favorites');
        } catch (Exception $e) {
            return $this->response(false, 'Error: ' . $e->getMessage());
        }
    }

    /**
     * Remove artist from favorites
     */
    public function removeFavorite($userId, $artistId) {
        try {
            $stmt = $this->db->prepare("
                DELETE FROM tbl_favorite_artists 
                WHERE user_id = ? AND artist_id = ?
            ");
            $stmt->execute([$userId, $artistId]);

            return $this->response(true, 'Artist removed from favorites');
        } catch (Exception $e) {
            return $this->response(false, 'Error: ' . $e->getMessage());
        }
    }

    /**
     * Check if artist is favorited by user
     */
    public function isFavorited($userId, $artistId) {
        try {
            $stmt = $this->db->prepare("
                SELECT favorite_id FROM tbl_favorite_artists 
                WHERE user_id = ? AND artist_id = ?
            ");
            $stmt->execute([$userId, $artistId]);
            return $stmt->fetch() ? true : false;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Get user's favorite artists
     */
    public function getUserFavorites($userId, $limit = 12, $offset = 0) {
        try {
            $stmt = $this->db->prepare("
                SELECT 
                    a.artist_id,
                    a.user_id,
                    a.biography,
                    a.artistic_specialization,
                    a.profile_picture,
                    a.verification_status,
                    u.full_name,
                    u.email,
                    fa.created_at as favorited_at,
                    COUNT(DISTINCT aw.artwork_id) as total_artworks
                FROM tbl_favorite_artists fa
                JOIN tbl_artists a ON fa.artist_id = a.artist_id
                JOIN tbl_users u ON a.user_id = u.user_id
                LEFT JOIN tbl_artworks aw ON a.artist_id = aw.artist_id AND aw.status = 'Approved'
                WHERE fa.user_id = ? AND u.status = 'Active'
                GROUP BY a.artist_id
                ORDER BY fa.created_at DESC
                LIMIT ? OFFSET ?
            ");
            $stmt->execute([$userId, $limit, $offset]);
            $favorites = $stmt->fetchAll();

            return $this->response(true, 'Favorites retrieved', $favorites);
        } catch (Exception $e) {
            return $this->response(false, 'Error: ' . $e->getMessage());
        }
    }

    /**
     * Get total favorite count for user
     */
    public function getFavoriteCount($userId) {
        try {
            $stmt = $this->db->prepare("
                SELECT COUNT(*) as total FROM tbl_favorite_artists 
                WHERE user_id = ?
            ");
            $stmt->execute([$userId]);
            $result = $stmt->fetch();
            return $result['total'] ?? 0;
        } catch (Exception $e) {
            return 0;
        }
    }

    /**
     * Get most favorited artists
     */
    public function getMostFavoritedArtists($limit = 10) {
        try {
            $stmt = $this->db->prepare("
                SELECT 
                    a.artist_id,
                    a.user_id,
                    a.biography,
                    a.artistic_specialization,
                    a.profile_picture,
                    u.full_name,
                    COUNT(fa.favorite_id) as favorite_count,
                    COUNT(DISTINCT aw.artwork_id) as total_artworks
                FROM tbl_artists a
                JOIN tbl_users u ON a.user_id = u.user_id
                LEFT JOIN tbl_favorite_artists fa ON a.artist_id = fa.artist_id
                LEFT JOIN tbl_artworks aw ON a.artist_id = aw.artist_id AND aw.status = 'Approved'
                WHERE u.status = 'Active'
                GROUP BY a.artist_id
                HAVING favorite_count > 0
                ORDER BY favorite_count DESC
                LIMIT ?
            ");
            $stmt->execute([$limit]);
            $artists = $stmt->fetchAll();

            return $this->response(true, 'Most favorited artists retrieved', $artists);
        } catch (Exception $e) {
            return $this->response(false, 'Error: ' . $e->getMessage());
        }
    }
}
?>
