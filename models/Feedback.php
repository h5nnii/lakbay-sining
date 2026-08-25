<?php

// ============================================
// Feedback Model
// ============================================

require_once __DIR__ . '/BaseModel.php';

class Feedback extends BaseModel {

    public function getAllFeedback($page = 1, $limit = 10, $filters = []) {
        try {
            $params = [];
            $where  = 'WHERE 1=1';

            if (isset($filters['is_archived'])) {
                $where   .= ' AND f.is_archived = ?';
                $params[] = (int)$filters['is_archived'];
            }

            $baseQuery = "
                SELECT
                    f.feedback_id,
                    f.message,
                    f.feedback_type,
                    f.rating,
                    f.is_archived,
                    f.date_submitted,
                    f.created_at,
                    u.full_name AS user_name
                FROM tbl_feedback f
                LEFT JOIN tbl_users u ON f.user_id = u.user_id
                {$where}
                ORDER BY f.date_submitted DESC
            ";

            $cStmt = $this->db->prepare(
                "SELECT COUNT(*) AS total FROM tbl_feedback f {$where}"
            );
            $cStmt->execute($params);
            $total = (int)($cStmt->fetch()['total'] ?? 0);

            $page   = max(1, (int)$page);
            $offset = ($page - 1) * $limit;
            $pages  = $total > 0 ? (int)ceil($total / $limit) : 1;

            $stmt = $this->db->prepare($baseQuery . " LIMIT {$limit} OFFSET {$offset}");
            $stmt->execute($params);

            return $this->response(true, 'Feedback retrieved', [
                'feedback' => $stmt->fetchAll(),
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

    public function getTotalFeedback() {
        try {
            $stmt = $this->db->prepare("SELECT COUNT(*) AS count FROM tbl_feedback");
            $stmt->execute();
            return (int)($stmt->fetch()['count'] ?? 0);
        } catch (Exception $e) {
            return 0;
        }
    }
}
