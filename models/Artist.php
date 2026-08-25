<?php

// ============================================
// Artist Model
// ============================================

require_once __DIR__ . '/BaseModel.php';

class Artist extends BaseModel {

    // ============================================
    // Get All Artists
    // ============================================
    public function getAllArtists($page = 1, $limit = 10, $filters = []) {
        try {
            $params = [];
            $where  = 'WHERE 1=1';

            if (!empty($filters['verification_status'])) {
                $where   .= ' AND art.verification_status = ?';
                $params[] = $filters['verification_status'];
            }

            if (!empty($filters['search'])) {
                $where   .= ' AND (u.full_name LIKE ? OR art.biography LIKE ?)';
                $like     = '%' . $filters['search'] . '%';
                $params[] = $like;
                $params[] = $like;
            }

            $baseQuery = "
                SELECT
                    art.artist_id,
                    art.user_id,
                    u.full_name AS name,
                    u.email,
                    u.status AS user_status,
                    art.biography,
                    art.contact_information,
                    art.verification_status,
                    art.profile_image AS profile_photo,
                    art.number_of_artworks,
                    art.registration_date
                FROM tbl_artists art
                LEFT JOIN tbl_users u ON art.user_id = u.user_id
                {$where}
                ORDER BY art.registration_date DESC
            ";

            // Count total
            $countSql = "SELECT COUNT(*) as total FROM tbl_artists art LEFT JOIN tbl_users u ON art.user_id = u.user_id {$where}";
            $cStmt    = $this->db->prepare($countSql);
            $cStmt->execute($params);
            $total = (int)($cStmt->fetch()['total'] ?? 0);

            $page   = max(1, (int)$page);
            $offset = ($page - 1) * $limit;
            $pages  = $total > 0 ? (int)ceil($total / $limit) : 1;

            $stmt = $this->db->prepare($baseQuery . " LIMIT {$limit} OFFSET {$offset}");
            $stmt->execute($params);

            return $this->response(true, 'Artists retrieved', [
                'artists' => $stmt->fetchAll(),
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
    // Approve Artist
    // ============================================
    public function approveArtist($artistId) {
        try {
            $stmt = $this->db->prepare("
                UPDATE tbl_artists SET verification_status = 'Verified' WHERE artist_id = ?
            ");
            $result = $stmt->execute([$artistId]);

            if ($result) {
                return $this->response(true, 'Artist approved successfully');
            }
        } catch (Exception $e) {
            return $this->response(false, 'Error: ' . $e->getMessage());
        }
    }

    // ============================================
    // Get Total Artists
    // ============================================
    public function getTotalArtists() {
        try {
            $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM tbl_artists");
            $stmt->execute();
            return $stmt->fetch()['count'];
        } catch (Exception $e) {
            return 0;
        }
    }

    // ============================================
    // Get Pending Artists
    // ============================================
    public function getPendingArtists() {
        try {
            $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM tbl_artists WHERE verification_status = 'Pending'");
            $stmt->execute();
            return $stmt->fetch()['count'];
        } catch (Exception $e) {
            return 0;
        }
    }
}
