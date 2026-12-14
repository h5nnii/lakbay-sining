<?php
/**
 * VisitorPortal Model — public-facing queries, no auth required
 */
require_once __DIR__ . '/BaseModel.php';

class VisitorPortal extends BaseModel {

    // Ensure community-contributor columns exist on first use.
    public function __construct() {
        parent::__construct();
        try { $this->db->exec("ALTER TABLE tbl_artworks ADD COLUMN contributor_name  VARCHAR(255) DEFAULT NULL"); } catch(Exception $e){}
        try { $this->db->exec("ALTER TABLE tbl_artworks ADD COLUMN contributor_group VARCHAR(255) DEFAULT NULL"); } catch(Exception $e){}
        try { $this->db->exec("ALTER TABLE tbl_artworks ADD COLUMN added_by_admin    TINYINT(1) NOT NULL DEFAULT 0"); } catch(Exception $e){}
        try { $this->db->exec("ALTER TABLE tbl_artists  ADD COLUMN is_artist_of_month TINYINT(1) NOT NULL DEFAULT 0"); } catch(Exception $e){}
    }

    // ── Artworks ────────────────────────────────────────────────────────────

    public function getFeaturedArtworks($limit = 6) {
        $stmt = $this->db->prepare("
            SELECT a.artwork_id, a.title, a.image_url, a.medium, a.description,
                   a.cultural_significance, a.tags,
                   c.category_name,
                   u.full_name AS artist_name, art.artist_id,
                   art.profile_image AS artist_photo, art.specialization
            FROM tbl_artworks a
            LEFT JOIN tbl_artists art ON a.artist_id = art.artist_id
            LEFT JOIN tbl_users u ON art.user_id = u.user_id
            LEFT JOIN tbl_categories c ON a.category_id = c.category_id
            WHERE a.status IN ('Approved','Featured') AND a.is_featured = 1
            ORDER BY a.approval_date DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }

    public function getLatestArtworks($limit = 12) {
        $stmt = $this->db->prepare("
            SELECT a.artwork_id, a.title, a.image_url, a.medium, a.description, a.is_featured,
                   c.category_name,
                   u.full_name AS artist_name, art.artist_id,
                   art.profile_image AS artist_photo
            FROM tbl_artworks a
            LEFT JOIN tbl_artists art ON a.artist_id = art.artist_id
            LEFT JOIN tbl_users u ON art.user_id = u.user_id
            LEFT JOIN tbl_categories c ON a.category_id = c.category_id
            WHERE a.status IN ('Approved','Featured')
            ORDER BY a.created_at DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }

    public function browseArtworks($filters = [], $page = 1, $perPage = 16) {
        $where  = "WHERE a.status IN ('Approved','Featured')";
        $params = [];

        if (!empty($filters['category_name'])) {
            $where   .= ' AND a.category_id IN (SELECT category_id FROM tbl_categories WHERE category_name = ?)';
            $params[] = $filters['category_name'];
        }
        if (!empty($filters['medium'])) {
            $where   .= ' AND a.medium LIKE ?';
            $params[] = '%' . $filters['medium'] . '%';
        }
        if (!empty($filters['artist_id'])) {
            $where   .= ' AND a.artist_id = ?';
            $params[] = (int)$filters['artist_id'];
        }
        if (!empty($filters['search'])) {
            $like     = '%' . $filters['search'] . '%';
            $where   .= ' AND (a.title LIKE ? OR u.full_name LIKE ? OR a.tags LIKE ? OR a.description LIKE ?)';
            $params[] = $like; $params[] = $like; $params[] = $like; $params[] = $like;
        }
        if (!empty($filters['featured'])) {
            $where .= ' AND a.is_featured = 1';
        }

        $sort = $filters['sort'] ?? 'newest';

        // When sorting by "Featured", only show artworks actually marked as featured
        if ($sort === 'featured') {
            $where .= ' AND a.is_featured = 1';
        }

        $order = match($sort) {
            'featured' => 'a.approval_date DESC',
            'oldest'   => 'a.created_at ASC',
            default    => 'a.created_at DESC',
        };

        $countStmt = $this->db->prepare("
            SELECT COUNT(*) FROM tbl_artworks a
            LEFT JOIN tbl_artists art ON a.artist_id = art.artist_id
            LEFT JOIN tbl_users u ON art.user_id = u.user_id
            $where
        ");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $stmt = $this->db->prepare("
            SELECT a.artwork_id, a.title, a.image_url, a.medium, a.is_featured,
                   a.description, a.tags, a.dimensions, a.date_created, a.location,
                   a.contributor_name, a.contributor_group, a.added_by_admin,
                   c.category_name, c.category_id,
                   COALESCE(u.full_name, a.contributor_name, 'Unknown Artist') AS artist_name,
                   art.artist_id,
                   art.profile_image AS artist_photo, art.specialization
            FROM tbl_artworks a
            LEFT JOIN tbl_artists art ON a.artist_id = art.artist_id
            LEFT JOIN tbl_users u ON art.user_id = u.user_id
            LEFT JOIN tbl_categories c ON a.category_id = c.category_id
            $where
            ORDER BY $order
            LIMIT $perPage OFFSET $offset
        ");
        $stmt->execute($params);

        return [
            'artworks'    => $stmt->fetchAll(),
            'total'       => $total,
            'page'        => $page,
            'total_pages' => max(1, (int)ceil($total / $perPage)),
        ];
    }

    public function getArtworkDetail($artworkId) {
        $stmt = $this->db->prepare("
            SELECT a.*,
                   c.category_name,
                   u.full_name AS artist_name, u.email AS artist_email,
                   art.artist_id, art.biography, art.specialization,
                   art.profile_image AS artist_photo, art.contact_information,
                   art.facebook_url, art.instagram_url, art.messenger_url,
                   art.phone, art.awards, art.exhibitions, art.number_of_artworks,
                   art.years_experience
            FROM tbl_artworks a
            LEFT JOIN tbl_artists art ON a.artist_id = art.artist_id
            LEFT JOIN tbl_users u ON art.user_id = u.user_id
            LEFT JOIN tbl_categories c ON a.category_id = c.category_id
            WHERE a.artwork_id = ? AND a.status IN ('Approved','Featured')
        ");
        $stmt->execute([$artworkId]);
        return $stmt->fetch();
    }

    public function getRelatedArtworks($artworkId, $categoryId, $artistId, $limit = 6) {
        $stmt = $this->db->prepare("
            SELECT a.artwork_id, a.title, a.image_url, a.medium,
                   u.full_name AS artist_name, art.artist_id
            FROM tbl_artworks a
            LEFT JOIN tbl_artists art ON a.artist_id = art.artist_id
            LEFT JOIN tbl_users u ON art.user_id = u.user_id
            WHERE a.status IN ('Approved','Featured')
              AND a.artwork_id != ?
              AND (a.category_id = ? OR a.artist_id = ?)
            ORDER BY RAND()
            LIMIT ?
        ");
        $stmt->execute([$artworkId, $categoryId, $artistId, $limit]);
        return $stmt->fetchAll();
    }

    // ── Artists ──────────────────────────────────────────────────────────────

    public function getFeaturedArtists($limit = 4) {
        $stmt = $this->db->prepare("
            SELECT art.artist_id, u.full_name AS name, art.biography,
                   art.specialization, art.profile_image, art.number_of_artworks,
                   art.facebook_url, art.messenger_url, art.instagram_url,
                   u.email
            FROM tbl_artists art
            LEFT JOIN tbl_users u ON art.user_id = u.user_id
            WHERE art.verification_status = 'Verified'
              AND art.number_of_artworks > 0
            ORDER BY art.number_of_artworks DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }

    public function getAllVerifiedArtists($page = 1, $perPage = 12, $search = '') {
        $where  = "WHERE art.verification_status = 'Verified'";
        $params = [];
        if ($search) {
            $like     = '%' . $search . '%';
            $where   .= ' AND (u.full_name LIKE ? OR art.biography LIKE ? OR art.specialization LIKE ?)';
            $params[] = $like; $params[] = $like; $params[] = $like;
        }

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM tbl_artists art LEFT JOIN tbl_users u ON art.user_id = u.user_id $where");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $stmt = $this->db->prepare("
            SELECT art.artist_id, u.full_name AS name, art.biography,
                   art.specialization, art.profile_image, art.number_of_artworks,
                   art.facebook_url, art.messenger_url, art.instagram_url, art.awards,
                   u.email
            FROM tbl_artists art
            LEFT JOIN tbl_users u ON art.user_id = u.user_id
            $where
            ORDER BY art.number_of_artworks DESC, u.full_name ASC
            LIMIT $perPage OFFSET $offset
        ");
        $stmt->execute($params);

        return [
            'artists'     => $stmt->fetchAll(),
            'total'       => $total,
            'page'        => $page,
            'total_pages' => max(1, (int)ceil($total / $perPage)),
        ];
    }

    public function getArtistProfile($artistId) {
        $stmt = $this->db->prepare("
            SELECT art.*, u.full_name AS name, u.email,
                   (SELECT COUNT(*) FROM tbl_artworks WHERE artist_id = art.artist_id AND status = 'Approved') AS approved_count,
                   (SELECT COUNT(*) FROM tbl_artworks WHERE artist_id = art.artist_id AND is_featured = 1 AND status = 'Approved') AS featured_count
            FROM tbl_artists art
            LEFT JOIN tbl_users u ON art.user_id = u.user_id
            WHERE art.artist_id = ? AND art.verification_status = 'Verified'
        ");
        $stmt->execute([$artistId]);
        return $stmt->fetch();
    }

    public function getArtistOfMonth() {
        $stmt = $this->db->prepare("
            SELECT art.artist_id, u.full_name AS name, art.biography,
                   art.specialization, art.profile_image, art.number_of_artworks,
                   art.facebook_url, art.messenger_url, art.instagram_url,
                   art.awards, art.years_experience, u.email
            FROM tbl_artists art
            LEFT JOIN tbl_users u ON art.user_id = u.user_id
            WHERE art.is_artist_of_month = 1 AND art.verification_status = 'Verified'
            LIMIT 1
        ");
        $stmt->execute();
        return $stmt->fetch();
    }

    public function getArtistArtworks($artistId, $limit = 20) {
        $stmt = $this->db->prepare("
            SELECT a.artwork_id, a.title, a.image_url, a.medium, a.is_featured,
                   c.category_name, a.date_created
            FROM tbl_artworks a
            LEFT JOIN tbl_categories c ON a.category_id = c.category_id
            WHERE a.artist_id = ? AND a.status = 'Approved'
            ORDER BY a.is_featured DESC, a.created_at DESC
            LIMIT ?
        ");
        $stmt->execute([$artistId, $limit]);
        return $stmt->fetchAll();
    }

    // ── Categories & Filters ─────────────────────────────────────────────────

    public function getCategories() {
        $stmt = $this->db->prepare("
            SELECT c.category_name,
                   COUNT(a.artwork_id) AS artwork_count
            FROM tbl_categories c
            LEFT JOIN tbl_artworks a ON c.category_id = a.category_id AND a.status = 'Approved'
            GROUP BY c.category_name
            HAVING artwork_count > 0
            ORDER BY artwork_count DESC
        ");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getDistinctMediums() {
        $stmt = $this->db->prepare("
            SELECT DISTINCT medium FROM tbl_artworks
            WHERE status = 'Approved' AND medium IS NOT NULL AND medium != ''
            ORDER BY medium ASC
        ");
        $stmt->execute();
        return array_column($stmt->fetchAll(), 'medium');
    }

    // ── Events ───────────────────────────────────────────────────────────────

    public function getUpcomingEvents($limit = 6) {
        $stmt = $this->db->prepare("
            SELECT e.event_id, e.event_name, e.description, e.event_date,
                   e.event_end_date, e.venue, e.status,
                   e.current_registrations, e.max_registrations, e.image_url
            FROM tbl_events e
            WHERE e.status IN ('Published','Ongoing')
              AND e.event_date >= CURDATE()
            ORDER BY e.event_date ASC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }

    public function getAllEvents($page = 1, $perPage = 9) {
        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM tbl_events WHERE status IN ('Published','Ongoing','Completed')");
        $countStmt->execute();
        $total = (int)$countStmt->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $stmt = $this->db->prepare("
            SELECT e.event_id, e.event_name, e.description, e.event_date,
                   e.event_end_date, e.venue, e.status,
                   e.current_registrations, e.max_registrations, e.image_url
            FROM tbl_events e
            WHERE e.status IN ('Published','Ongoing','Completed')
            ORDER BY e.event_date DESC
            LIMIT $perPage OFFSET $offset
        ");
        $stmt->execute();

        return [
            'events'      => $stmt->fetchAll(),
            'total'       => $total,
            'page'        => $page,
            'total_pages' => max(1, (int)ceil($total / $perPage)),
        ];
    }

    public function getEventDetail($eventId) {
        $stmt = $this->db->prepare("
            SELECT e.*, u.full_name AS organizer
            FROM tbl_events e
            LEFT JOIN tbl_users u ON e.created_by = u.user_id
            WHERE e.event_id = ? AND e.status IN ('Published','Ongoing','Completed')
        ");
        $stmt->execute([$eventId]);
        return $stmt->fetch();
    }

    // ── Announcements ────────────────────────────────────────────────────────

    public function getAnnouncements($limit = 5) {
        $stmt = $this->db->prepare("
            SELECT an.announcement_id, an.title, an.content,
                   an.created_at, an.expires_at
            FROM tbl_announcements an
            WHERE an.is_published = 1
              AND (an.expires_at IS NULL OR an.expires_at >= CURDATE())
            ORDER BY an.created_at DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }

    public function getAllAnnouncements($page = 1, $perPage = 10) {
        $where = "WHERE is_published = 1 AND (expires_at IS NULL OR expires_at >= CURDATE())";
        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM tbl_announcements $where");
        $countStmt->execute();
        $total = (int)$countStmt->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $stmt = $this->db->prepare("
            SELECT announcement_id, title, content, created_at, expires_at
            FROM tbl_announcements $where
            ORDER BY created_at DESC
            LIMIT $perPage OFFSET $offset
        ");
        $stmt->execute();

        return [
            'announcements' => $stmt->fetchAll(),
            'total'         => $total,
            'page'          => $page,
            'total_pages'   => max(1, (int)ceil($total / $perPage)),
        ];
    }

    // ── Search ───────────────────────────────────────────────────────────────

    public function search($query, $limit = 20) {
        $like = '%' . $query . '%';

        $artStmt = $this->db->prepare("
            SELECT 'artwork' AS result_type, a.artwork_id AS id, a.title AS label,
                   a.image_url, a.medium, u.full_name AS sub_label
            FROM tbl_artworks a
            LEFT JOIN tbl_artists art ON a.artist_id = art.artist_id
            LEFT JOIN tbl_users u ON art.user_id = u.user_id
            WHERE a.status = 'Approved'
              AND (a.title LIKE ? OR a.tags LIKE ? OR a.description LIKE ? OR a.medium LIKE ?)
            LIMIT ?
        ");
        $artStmt->execute([$like, $like, $like, $like, $limit]);

        $arStmt = $this->db->prepare("
            SELECT 'artist' AS result_type, art.artist_id AS id,
                   u.full_name AS label, art.profile_image AS image_url,
                   art.specialization AS sub_label
            FROM tbl_artists art
            LEFT JOIN tbl_users u ON art.user_id = u.user_id
            WHERE art.verification_status = 'Verified'
              AND (u.full_name LIKE ? OR art.biography LIKE ? OR art.specialization LIKE ?)
            LIMIT 5
        ");
        $arStmt->execute([$like, $like, $like]);

        return [
            'artworks' => $artStmt->fetchAll(),
            'artists'  => $arStmt->fetchAll(),
        ];
    }

    public function liveSearch($query, $limit = 8) {
        $like = '%' . $query . '%';
        $stmt = $this->db->prepare("
            (SELECT 'artwork' AS type, artwork_id AS id, title AS label, image_url
             FROM tbl_artworks WHERE status='Approved' AND title LIKE ? LIMIT ?)
            UNION ALL
            (SELECT 'artist' AS type, art.artist_id AS id, u.full_name AS label, art.profile_image AS image_url
             FROM tbl_artists art LEFT JOIN tbl_users u ON art.user_id=u.user_id
             WHERE art.verification_status='Verified' AND u.full_name LIKE ? LIMIT 3)
        ");
        $stmt->execute([$like, $limit, $like]);
        return $stmt->fetchAll();
    }

    // ── Stats ─────────────────────────────────────────────────────────────────

    public function getStats() {
        $row = $this->db->query("
            SELECT
                (SELECT COUNT(*) FROM tbl_artworks WHERE status='Approved') AS total_artworks,
                (SELECT COUNT(*) FROM tbl_artists WHERE verification_status='Verified') AS total_artists,
                (SELECT COUNT(*) FROM tbl_events WHERE status IN ('Published','Ongoing','Completed')) AS total_events,
                (SELECT COUNT(*) FROM tbl_categories) AS total_categories
        ")->fetch();
        return $row;
    }

    // ── Event Teasers ─────────────────────────────────────────────────────────

    public function getEventTeasers($eventId) {
        try {
            $stmt = $this->db->prepare("
                SELECT * FROM tbl_event_teasers
                WHERE event_id = ?
                ORDER BY sort_order ASC, teaser_id ASC
            ");
            $stmt->execute([$eventId]);
            return $stmt->fetchAll();
        } catch (Exception $e) { return []; }
    }

    // ── Visitor Experiences ────────────────────────────────────────────────────

    public function getEventExperiences($eventId, $limit = 20, $offset = 0) {
        try {
            $stmt = $this->db->prepare("
                SELECT ve.*,
                       GROUP_CONCAT(vep.image_url ORDER BY vep.sort_order ASC SEPARATOR '||') AS photo_urls
                FROM tbl_visitor_experiences ve
                LEFT JOIN tbl_visitor_experience_photos vep ON ve.experience_id = vep.experience_id
                WHERE ve.event_id = ? AND ve.status = 'Approved'
                GROUP BY ve.experience_id
                ORDER BY ve.submitted_at DESC
                LIMIT ? OFFSET ?
            ");
            $stmt->execute([$eventId, $limit, $offset]);
            return $stmt->fetchAll();
        } catch (Exception $e) { return []; }
    }

    public function countEventExperiences($eventId) {
        try {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM tbl_visitor_experiences WHERE event_id = ? AND status = 'Approved'");
            $stmt->execute([$eventId]);
            return (int)$stmt->fetchColumn();
        } catch (Exception $e) { return 0; }
    }

    public function submitVisitorExperience($eventId, $displayName, $fullName, $caption) {
        $stmt = $this->db->prepare("
            INSERT INTO tbl_visitor_experiences (event_id, display_name, full_name, caption, status)
            VALUES (?, ?, ?, ?, 'Pending')
        ");
        $stmt->execute([$eventId, $displayName, $fullName ?: null, $caption]);
        return (int)$this->db->lastInsertId();
    }

    public function addExperiencePhoto($experienceId, $imageUrl, $sortOrder = 0) {
        $stmt = $this->db->prepare("INSERT INTO tbl_visitor_experience_photos (experience_id, image_url, sort_order) VALUES (?, ?, ?)");
        $stmt->execute([$experienceId, $imageUrl, $sortOrder]);
    }

    public function getRandomArtwork() {
        $stmt = $this->db->prepare("
            SELECT a.artwork_id, a.title, a.image_url, a.medium, a.description,
                   u.full_name AS artist_name, art.artist_id
            FROM tbl_artworks a
            LEFT JOIN tbl_artists art ON a.artist_id = art.artist_id
            LEFT JOIN tbl_users u ON art.user_id = u.user_id
            WHERE a.status = 'Approved'
            ORDER BY RAND() LIMIT 1
        ");
        $stmt->execute();
        return $stmt->fetch();
    }
}
