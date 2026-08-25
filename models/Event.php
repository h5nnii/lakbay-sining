<?php

// ============================================
// Event Model
// ============================================

require_once __DIR__ . '/BaseModel.php';

class Event extends BaseModel {

    // ============================================
    // Get All Events
    // ============================================
    public function getAllEvents($page = 1, $limit = 10, $filters = []) {
        try {
            $params = [];
            $where  = 'WHERE 1=1';

            if (!empty($filters['status'])) {
                $where   .= ' AND e.status = ?';
                $params[] = $filters['status'];
            }

            $baseQuery = "
                SELECT
                    e.event_id,
                    e.event_name,
                    e.venue,
                    e.event_date,
                    e.event_end_date,
                    e.status,
                    e.current_registrations,
                    e.max_registrations,
                    u.full_name AS created_by_name
                FROM tbl_events e
                LEFT JOIN tbl_users u ON e.created_by = u.user_id
                {$where}
                ORDER BY e.event_date DESC
            ";

            $cStmt = $this->db->prepare(
                "SELECT COUNT(*) AS total FROM tbl_events e {$where}"
            );
            $cStmt->execute($params);
            $total = (int)($cStmt->fetch()['total'] ?? 0);

            $page   = max(1, (int)$page);
            $offset = ($page - 1) * $limit;
            $pages  = $total > 0 ? (int)ceil($total / $limit) : 1;

            $stmt = $this->db->prepare($baseQuery . " LIMIT {$limit} OFFSET {$offset}");
            $stmt->execute($params);

            return $this->response(true, 'Events retrieved', [
                'events' => $stmt->fetchAll(),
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
    // Get Upcoming Events Count
    // ============================================
    public function getUpcomingEvents($limit = 5) {
        try {
            $stmt = $this->db->prepare("
                SELECT COUNT(*) AS count FROM tbl_events
                WHERE event_date > NOW() AND status != 'Cancelled'
            ");
            $stmt->execute();
            return (int)($stmt->fetch()['count'] ?? 0);
        } catch (Exception $e) {
            return 0;
        }
    }
}
