<?php

// ============================================
// Artwork Model
// ============================================

require_once __DIR__ . '/BaseModel.php';

class Artwork extends BaseModel {

    // Ensure community-contributor columns exist on first use.
    // Each ALTER is separate so a "Duplicate column" error on one
    // doesn't block the others. Works on MySQL 5.7+ and MariaDB.
    public function __construct() {
        parent::__construct();
        try { $this->db->exec("ALTER TABLE tbl_artworks ADD COLUMN contributor_name  VARCHAR(255) DEFAULT NULL"); } catch(Exception $e){}
        try { $this->db->exec("ALTER TABLE tbl_artworks ADD COLUMN contributor_group VARCHAR(255) DEFAULT NULL"); } catch(Exception $e){}
        try { $this->db->exec("ALTER TABLE tbl_artworks ADD COLUMN added_by_admin    TINYINT(1) NOT NULL DEFAULT 0"); } catch(Exception $e){}
        try { $this->db->exec("ALTER TABLE tbl_artworks ADD COLUMN rejection_reason  TEXT DEFAULT NULL"); } catch(Exception $e){}
        try { $this->db->exec("ALTER TABLE tbl_artworks ADD COLUMN resubmitted_at    DATETIME DEFAULT NULL"); } catch(Exception $e){}
    }

    // ============================================
    // Get All Artworks
    // ============================================
    public function getAllArtworks($page = 1, $limit = 10, $filters = []) {
        try {
            $params = [];
            $where  = 'WHERE 1=1';

            if (!empty($filters['status'])) {
                $where   .= ' AND a.status = ?';
                $params[] = $filters['status'];
            }

            if (!empty($filters['artist_id'])) {
                $where   .= ' AND a.artist_id = ?';
                $params[] = (int)$filters['artist_id'];
            }

            if (!empty($filters['category_id'])) {
                $where   .= ' AND a.category_id = ?';
                $params[] = (int)$filters['category_id'];
            }

            if (!empty($filters['search'])) {
                $where   .= ' AND (a.title LIKE ? OR u.full_name LIKE ?)';
                $like     = '%' . $filters['search'] . '%';
                $params[] = $like;
                $params[] = $like;
            }

            $baseQuery = "
                SELECT
                    a.artwork_id,
                    a.title,
                    a.description,
                    COALESCE(u.full_name, a.contributor_name, 'Unknown Artist') AS artist_name,
                    a.artist_id,
                    a.contributor_name,
                    a.contributor_group,
                    a.added_by_admin,
                    c.category_name,
                    a.status,
                    a.created_at AS upload_date,
                    a.is_featured,
                    a.image_url,
                    a.rejection_reason,
                    a.resubmitted_at
                FROM tbl_artworks a
                LEFT JOIN tbl_artists art ON a.artist_id = art.artist_id
                LEFT JOIN tbl_users u ON art.user_id = u.user_id
                LEFT JOIN tbl_categories c ON a.category_id = c.category_id
                {$where}
                ORDER BY (a.status = 'Pending' AND a.resubmitted_at IS NOT NULL) DESC, a.created_at DESC
            ";

            // Count total
            $countSql = "SELECT COUNT(*) as total
                         FROM tbl_artworks a
                         LEFT JOIN tbl_artists art ON a.artist_id = art.artist_id
                         LEFT JOIN tbl_users u ON art.user_id = u.user_id
                         {$where}";
            $cStmt = $this->db->prepare($countSql);
            $cStmt->execute($params);
            $total = (int)($cStmt->fetch()['total'] ?? 0);

            $page   = max(1, (int)$page);
            $offset = ($page - 1) * $limit;
            $pages  = $total > 0 ? (int)ceil($total / $limit) : 1;

            $stmt = $this->db->prepare($baseQuery . " LIMIT {$limit} OFFSET {$offset}");
            $stmt->execute($params);

            return $this->response(true, 'Artworks retrieved', [
                'artworks' => $stmt->fetchAll(),
                'pagination' => [
                    'current_page' => $page,
                    'total_pages'  => $pages,
                    'total'        => $total,
                    'limit'        => $limit,
                ]
            ]);
        } catch (Exception $e) {
            return $this->response(false, 'Error: ' . $e->getMessage());
        }
    }

    // ============================================
    // Get Artwork by ID
    // ============================================
    public function getArtworkById($artworkId) {
        try {
            $stmt = $this->db->prepare("
                SELECT
                    a.artwork_id,
                    a.title,
                    a.description,
                    art.artist_id,
                    ua.full_name AS artist_name,
                    c.category_name,
                    a.category_id,
                    a.status,
                    a.created_at AS upload_date,
                    a.is_featured,
                    a.image_url,
                    u.full_name AS approved_by_name
                FROM tbl_artworks a
                LEFT JOIN tbl_artists art ON a.artist_id = art.artist_id
                LEFT JOIN tbl_users ua ON art.user_id = ua.user_id
                LEFT JOIN tbl_categories c ON a.category_id = c.category_id
                LEFT JOIN tbl_users u ON a.approved_by = u.user_id
                WHERE a.artwork_id = ?
            ");
            $stmt->execute([$artworkId]);

            if ($stmt->rowCount() === 0) {
                return $this->response(false, 'Artwork not found');
            }

            return $this->response(true, 'Artwork found', $stmt->fetch());
        } catch (Exception $e) {
            return $this->response(false, 'Error: ' . $e->getMessage());
        }
    }

    // ============================================
    // Approve Artwork
    // ============================================
    public function approveArtwork($artworkId, $approvedBy) {
        try {
            $stmt = $this->db->prepare("
                UPDATE tbl_artworks
                SET status = 'Approved', approved_by = ?, approval_date = NOW(), resubmitted_at = NULL
                WHERE artwork_id = ?
            ");

            $result = $stmt->execute([$approvedBy, $artworkId]);

            if ($result) {
                return $this->response(true, 'Artwork approved successfully');
            }
        } catch (Exception $e) {
            return $this->response(false, 'Error: ' . $e->getMessage());
        }
    }

    // ============================================
    // Reject Artwork
    // ============================================
    public function rejectArtwork($artworkId, $reason = null) {
        try {
            $stmt = $this->db->prepare("
                UPDATE tbl_artworks
                SET status = 'Rejected', approval_date = NOW(), rejection_reason = ?, resubmitted_at = NULL
                WHERE artwork_id = ?
            ");

            $result = $stmt->execute([$reason, $artworkId]);

            if ($result) {
                return $this->response(true, 'Artwork rejected successfully');
            }
        } catch (Exception $e) {
            return $this->response(false, 'Error: ' . $e->getMessage());
        }
    }

    // ============================================
    // Feature Artwork
    // ============================================
    public function featureArtwork($artworkId) {
        try {
            $stmt = $this->db->prepare("
                UPDATE tbl_artworks
                SET is_featured = TRUE, status = 'Featured'
                WHERE artwork_id = ?
            ");

            $result = $stmt->execute([$artworkId]);

            if ($result) {
                return $this->response(true, 'Artwork featured successfully');
            }
        } catch (Exception $e) {
            return $this->response(false, 'Error: ' . $e->getMessage());
        }
    }

    // ============================================
    // Unfeature Artwork
    // ============================================
    public function unfeatureArtwork($artworkId) {
        try {
            $stmt = $this->db->prepare("
                UPDATE tbl_artworks
                SET is_featured = FALSE, status = 'Approved'
                WHERE artwork_id = ?
            ");

            $result = $stmt->execute([$artworkId]);

            if ($result) {
                return $this->response(true, 'Artwork unfeatured successfully');
            }
        } catch (Exception $e) {
            return $this->response(false, 'Error: ' . $e->getMessage());
        }
    }

    // ============================================
    // Delete Artwork
    // ============================================
    public function deleteArtwork($artworkId) {
        try {
            $stmt = $this->db->prepare("DELETE FROM tbl_artworks WHERE artwork_id = ?");
            $result = $stmt->execute([$artworkId]);

            if ($result) {
                return $this->response(true, 'Artwork deleted successfully');
            }
        } catch (Exception $e) {
            return $this->response(false, 'Error: ' . $e->getMessage());
        }
    }

    // ============================================
    // Get Artworks Count by Status
    // ============================================
    public function getArtworksCountByStatus() {
        try {
            $stmt = $this->db->prepare("
                SELECT status, COUNT(*) as count
                FROM tbl_artworks
                GROUP BY status
            ");
            $stmt->execute();

            return $this->response(true, 'Counts retrieved', $stmt->fetchAll());
        } catch (Exception $e) {
            return $this->response(false, 'Error: ' . $e->getMessage());
        }
    }

    // ============================================
    // Get Pending Artworks
    // ============================================
    public function getPendingArtworks($limit = 10) {
        try {
            $stmt = $this->db->prepare("
                SELECT COUNT(*) as count FROM tbl_artworks WHERE status = 'Pending'
            ");
            $stmt->execute();

            return $stmt->fetch()['count'];
        } catch (Exception $e) {
            return 0;
        }
    }

    // ============================================
    // Get Approved Artworks
    // ============================================
    public function getApprovedArtworks($limit = 10) {
        try {
            $stmt = $this->db->prepare("
                SELECT COUNT(*) as count FROM tbl_artworks WHERE status = 'Approved'
            ");
            $stmt->execute();

            return $stmt->fetch()['count'];
        } catch (Exception $e) {
            return 0;
        }
    }

    // ============================================
    // Get Featured Artworks
    // ============================================
    public function getFeaturedArtworks($limit = 10) {
        try {
            $stmt = $this->db->prepare("
                SELECT COUNT(*) as count FROM tbl_artworks WHERE is_featured = TRUE
            ");
            $stmt->execute();

            return $stmt->fetch()['count'];
        } catch (Exception $e) {
            return 0;
        }
    }
}
