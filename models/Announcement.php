<?php

// ============================================
// Announcement Model
// ============================================

require_once __DIR__ . '/BaseModel.php';

class Announcement extends BaseModel {

    // ============================================
    // Get All Announcements
    // ============================================
    public function getAllAnnouncements($page = 1, $limit = 10, $filters = []) {
        try {
            $params = [];
            $where  = 'WHERE 1=1';

            if (isset($filters['is_published'])) {
                $where   .= ' AND a.is_published = ?';
                $params[] = (int)$filters['is_published'];
            }

            $baseQuery = "
                SELECT
                    a.announcement_id,
                    a.title,
                    a.content,
                    a.is_published,
                    a.date_posted,
                    a.expires_at,
                    a.created_at,
                    u.full_name AS created_by_name
                FROM tbl_announcements a
                LEFT JOIN tbl_users u ON a.created_by = u.user_id
                {$where}
                ORDER BY a.created_at DESC
            ";

            $cStmt = $this->db->prepare(
                "SELECT COUNT(*) AS total FROM tbl_announcements a {$where}"
            );
            $cStmt->execute($params);
            $total = (int)($cStmt->fetch()['total'] ?? 0);

            $page   = max(1, (int)$page);
            $offset = ($page - 1) * $limit;
            $pages  = $total > 0 ? (int)ceil($total / $limit) : 1;

            $stmt = $this->db->prepare($baseQuery . " LIMIT {$limit} OFFSET {$offset}");
            $stmt->execute($params);

            return $this->response(true, 'Announcements retrieved', [
                'announcements' => $stmt->fetchAll(),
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
    // Create Announcement
    // ============================================
    public function createAnnouncement($data) {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO tbl_announcements
                    (title, content, is_published, expires_at, created_by, date_posted)
                VALUES (?, ?, ?, ?, ?, NOW())
            ");

            $result = $stmt->execute([
                $this->sanitize($data['title']   ?? ''),
                $this->sanitize($data['content'] ?? ''),
                1,
                !empty($data['expires_at']) ? $data['expires_at'] : null,
                $data['created_by'] ?? ($_SESSION['user_id'] ?? null),
            ]);

            if ($result) {
                return $this->response(true, 'Announcement created successfully',
                    ['announcement_id' => $this->getLastInsertId()]);
            }
            return $this->response(false, 'Failed to create announcement');
        } catch (Exception $e) {
            return $this->response(false, 'Error: ' . $e->getMessage());
        }
    }
}
