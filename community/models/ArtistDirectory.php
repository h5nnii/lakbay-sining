<?php
/**
 * ArtistDirectory Model
 * Handles artist discovery, search, filtering, and browsing
 */

require_once __DIR__ . '/BaseModel.php';

class ArtistDirectory extends BaseModel {
    protected $table = 'tbl_artists';

    /**
     * Get all artists with filters
     */
    public function getAllArtists($limit = 12, $offset = 0, $filters = []) {
        try {
            $query = "
                SELECT 
                    a.artist_id,
                    a.user_id,
                    a.biography,
                    a.artistic_specialization,
                    a.profile_picture,
                    a.contact_number,
                    a.address,
                    a.facebook_link,
                    a.instagram_link,
                    a.website_link,
                    a.verification_status,
                    a.number_of_artworks,
                    u.full_name,
                    u.email,
                    u.created_at as member_since,
                    COUNT(DISTINCT aw.artwork_id) as total_artworks,
                    COUNT(DISTINCT cc.contribution_id) as total_contributions
                FROM tbl_artists a
                JOIN tbl_users u ON a.user_id = u.user_id
                LEFT JOIN tbl_artworks aw ON a.artist_id = aw.artist_id AND aw.status = 'Approved'
                LEFT JOIN tbl_cultural_contributions cc ON a.artist_id = cc.artist_id
                WHERE u.role IN ('Artist', 'Community Member')
                AND u.status = 'Active'
            ";

            // Apply filters
            if (!empty($filters['specialization'])) {
                $query .= " AND a.artistic_specialization LIKE '%" . $this->sanitize($filters['specialization']) . "%'";
            }

            if (!empty($filters['search'])) {
                $search = '%' . $this->sanitize($filters['search']) . '%';
                $query .= " AND (u.full_name LIKE '$search' OR a.biography LIKE '$search' OR a.artistic_specialization LIKE '$search')";
            }

            $query .= "
                GROUP BY a.artist_id
                ORDER BY a.created_at DESC
                LIMIT $limit OFFSET $offset
            ";

            $stmt = $this->db->query($query);
            $artists = $stmt->fetchAll();

            return $this->response(true, 'Artists retrieved', $artists);
        } catch (Exception $e) {
            return $this->response(false, 'Error: ' . $e->getMessage());
        }
    }

    /**
     * Get single artist profile with all details
     */
    public function getArtistProfile($artistId) {
        try {
            $stmt = $this->db->prepare("
                SELECT 
                    a.artist_id,
                    a.user_id,
                    a.biography,
                    a.artistic_specialization,
                    a.profile_picture,
                    a.contact_number,
                    a.address,
                    a.facebook_link,
                    a.instagram_link,
                    a.website_link,
                    a.verification_status,
                    a.interests,
                    a.created_at,
                    u.full_name,
                    u.email,
                    u.role,
                    COUNT(DISTINCT aw.artwork_id) as total_artworks,
                    COUNT(DISTINCT cc.contribution_id) as total_contributions,
                    COUNT(DISTINCT er.event_id) as total_exhibitions
                FROM tbl_artists a
                JOIN tbl_users u ON a.user_id = u.user_id
                LEFT JOIN tbl_artworks aw ON a.artist_id = aw.artist_id AND aw.status = 'Approved'
                LEFT JOIN tbl_cultural_contributions cc ON a.artist_id = cc.artist_id
                LEFT JOIN tbl_event_registrations er ON a.artist_id = er.artist_id
                WHERE a.artist_id = ? AND u.status = 'Active'
                GROUP BY a.artist_id
            ");
            $stmt->execute([$artistId]);
            $artist = $stmt->fetch();

            if (!$artist) {
                return $this->response(false, 'Artist not found');
            }

            return $this->response(true, 'Artist profile retrieved', $artist);
        } catch (Exception $e) {
            return $this->response(false, 'Error: ' . $e->getMessage());
        }
    }

    /**
     * Get artist's featured artworks
     */
    public function getArtistFeaturedWorks($artistId, $limit = 6) {
        try {
            $stmt = $this->db->prepare("
                SELECT 
                    aw.artwork_id,
                    aw.title,
                    aw.description,
                    aw.image_path,
                    aw.category_id,
                    c.category_name,
                    aw.upload_date as created_at,
                    aw.view_count
                FROM tbl_artworks aw
                LEFT JOIN tbl_categories c ON aw.category_id = c.category_id
                WHERE aw.artist_id = ? AND aw.status = 'Approved'
                ORDER BY aw.is_featured DESC, aw.upload_date DESC
                LIMIT ?
            ");
            $stmt->execute([$artistId, $limit]);
            $artworks = $stmt->fetchAll();

            return $this->response(true, 'Featured works retrieved', $artworks);
        } catch (Exception $e) {
            return $this->response(false, 'Error: ' . $e->getMessage());
        }
    }

    /**
     * Get artist's portfolio (all artworks)
     */
    public function getArtistPortfolio($artistId, $limit = 12, $offset = 0, $category = null) {
        try {
            $query = "
                SELECT 
                    aw.artwork_id,
                    aw.title,
                    aw.description,
                    aw.image_path,
                    aw.category_id,
                    c.category_name,
                    aw.upload_date as created_at,
                    aw.view_count
                FROM tbl_artworks aw
                LEFT JOIN tbl_categories c ON aw.category_id = c.category_id
                WHERE aw.artist_id = ? AND aw.status = 'Approved'
            ";

            if ($category) {
                $query .= " AND c.category_name = '" . $this->sanitize($category) . "'";
            }

            $query .= " ORDER BY aw.upload_date DESC LIMIT ? OFFSET ?";

            $stmt = $this->db->prepare($query);
            $stmt->execute([$artistId, $limit, $offset]);
            $artworks = $stmt->fetchAll();

            return $this->response(true, 'Portfolio retrieved', $artworks);
        } catch (Exception $e) {
            return $this->response(false, 'Error: ' . $e->getMessage());
        }
    }

    /**
     * Get artist's cultural contributions
     */
    public function getArtistContributions($artistId, $limit = 10) {
        try {
            $stmt = $this->db->prepare("
                SELECT 
                    cc.contribution_id,
                    cc.title,
                    cc.description,
                    cc.contribution_type,
                    cc.created_at
                FROM tbl_cultural_contributions cc
                WHERE cc.artist_id = ?
                ORDER BY cc.created_at DESC
                LIMIT ?
            ");
            $stmt->execute([$artistId, $limit]);
            $contributions = $stmt->fetchAll();

            return $this->response(true, 'Cultural contributions retrieved', $contributions);
        } catch (Exception $e) {
            return $this->response(false, 'Error: ' . $e->getMessage());
        }
    }

    /**
     * Get artist's event participation
     */
    public function getArtistEvents($artistId, $limit = 10) {
        try {
            $stmt = $this->db->prepare("
                SELECT 
                    e.event_id,
                    e.event_name,
                    e.description,
                    e.event_date,
                    e.location,
                    e.event_image
                FROM tbl_events e
                JOIN tbl_event_registrations er ON e.event_id = er.event_id
                WHERE er.artist_id = ? AND e.status = 'Approved'
                ORDER BY e.event_date DESC
                LIMIT ?
            ");
            $stmt->execute([$artistId, $limit]);
            $events = $stmt->fetchAll();

            return $this->response(true, 'Events retrieved', $events);
        } catch (Exception $e) {
            return $this->response(false, 'Error: ' . $e->getMessage());
        }
    }

    /**
     * Search artists by name, specialization, or biography
     */
    public function searchArtists($keyword, $limit = 12, $offset = 0) {
        try {
            $search = '%' . $this->sanitize($keyword) . '%';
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
                    COUNT(DISTINCT aw.artwork_id) as total_artworks
                FROM tbl_artists a
                JOIN tbl_users u ON a.user_id = u.user_id
                LEFT JOIN tbl_artworks aw ON a.artist_id = aw.artist_id AND aw.status = 'Approved'
                WHERE u.status = 'Active'
                AND (u.full_name LIKE ? OR a.biography LIKE ? OR a.artistic_specialization LIKE ? OR a.interests LIKE ?)
                GROUP BY a.artist_id
                ORDER BY u.full_name ASC
                LIMIT ? OFFSET ?
            ");
            $stmt->execute([$search, $search, $search, $search, $limit, $offset]);
            $artists = $stmt->fetchAll();

            return $this->response(true, 'Search results retrieved', $artists);
        } catch (Exception $e) {
            return $this->response(false, 'Error: ' . $e->getMessage());
        }
    }

    /**
     * Get artist statistics
     */
    public function getArtistStats($artistId) {
        try {
            $stmt = $this->db->prepare("
                SELECT 
                    COUNT(DISTINCT aw.artwork_id) as total_artworks,
                    SUM(CASE WHEN aw.is_featured = 1 THEN 1 ELSE 0 END) as featured_artworks,
                    COUNT(DISTINCT cc.contribution_id) as total_contributions,
                    COUNT(DISTINCT er.event_id) as total_exhibitions,
                    SUM(aw.view_count) as total_views
                FROM tbl_artists a
                LEFT JOIN tbl_artworks aw ON a.artist_id = aw.artist_id AND aw.status = 'Approved'
                LEFT JOIN tbl_cultural_contributions cc ON a.artist_id = cc.artist_id
                LEFT JOIN tbl_event_registrations er ON a.artist_id = er.artist_id
                WHERE a.artist_id = ?
            ");
            $stmt->execute([$artistId]);
            $stats = $stmt->fetch();

            return $this->response(true, 'Statistics retrieved', $stats);
        } catch (Exception $e) {
            return $this->response(false, 'Error: ' . $e->getMessage());
        }
    }

    /**
     * Get featured artists
     */
    public function getFeaturedArtists($limit = 6) {
        try {
            $stmt = $this->db->prepare("
                SELECT 
                    a.artist_id,
                    a.user_id,
                    a.biography,
                    a.artistic_specialization,
                    a.profile_picture,
                    u.full_name,
                    COUNT(DISTINCT aw.artwork_id) as total_artworks
                FROM tbl_artists a
                JOIN tbl_users u ON a.user_id = u.user_id
                LEFT JOIN tbl_artworks aw ON a.artist_id = aw.artist_id AND aw.status = 'Approved'
                WHERE u.status = 'Active' AND a.verification_status = 'Verified'
                GROUP BY a.artist_id
                HAVING total_artworks > 0
                ORDER BY total_artworks DESC, a.created_at DESC
                LIMIT ?
            ");
            $stmt->execute([$limit]);
            $artists = $stmt->fetchAll();

            return $this->response(true, 'Featured artists retrieved', $artists);
        } catch (Exception $e) {
            return $this->response(false, 'Error: ' . $e->getMessage());
        }
    }

    /**
     * Get total artist count
     */
    public function getTotalArtistCount() {
        try {
            $stmt = $this->db->prepare("
                SELECT COUNT(*) as total
                FROM tbl_users u
                JOIN tbl_artists a ON u.user_id = a.user_id
                WHERE u.status = 'Active'
            ");
            $stmt->execute();
            $result = $stmt->fetch();
            return $result['total'] ?? 0;
        } catch (Exception $e) {
            return 0;
        }
    }
}
?>
