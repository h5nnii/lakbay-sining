<?php

// ============================================
// Archive Model
// ============================================

require_once __DIR__ . '/BaseModel.php';

class Archive extends BaseModel {

    // ============================================
    // Get All Archive Entries
    // ============================================
    public function getAllArchives($page = 1, $limit = 10, $filters = []) {
        try {
            $params = [];
            $where  = 'WHERE 1=1';

            if (isset($filters['is_published'])) {
                $where   .= ' AND ar.is_published = ?';
                $params[] = (int)$filters['is_published'];
            }

            $baseQuery = "
                SELECT
                    ar.archive_id,
                    ar.title,
                    c.category_name,
                    ar.description,
                    ar.media_type,
                    ar.is_published,
                    ar.date_published,
                    u.full_name AS created_by_name,
                    ar.created_at
                FROM tbl_archive ar
                LEFT JOIN tbl_categories c ON ar.category_id = c.category_id
                LEFT JOIN tbl_users u ON ar.created_by = u.user_id
                {$where}
                ORDER BY ar.created_at DESC
            ";

            $cStmt = $this->db->prepare(
                "SELECT COUNT(*) AS total FROM tbl_archive ar {$where}"
            );
            $cStmt->execute($params);
            $total = (int)($cStmt->fetch()['total'] ?? 0);

            $page   = max(1, (int)$page);
            $offset = ($page - 1) * $limit;
            $pages  = $total > 0 ? (int)ceil($total / $limit) : 1;

            $stmt = $this->db->prepare($baseQuery . " LIMIT {$limit} OFFSET {$offset}");
            $stmt->execute($params);

            return $this->response(true, 'Archives retrieved', [
                'archives' => $stmt->fetchAll(),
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
    // Get Total Published Archive Entries
    // ============================================
    public function getTotalArchives() {
        try {
            $stmt = $this->db->prepare(
                "SELECT COUNT(*) AS count FROM tbl_archive WHERE is_published = 1"
            );
            $stmt->execute();
            return (int)($stmt->fetch()['count'] ?? 0);
        } catch (Exception $e) {
            return 0;
        }
    }
}
