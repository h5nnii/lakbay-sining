<?php

// ============================================
// Audit Logging Class
// ============================================

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/BaseModel.php';

class AuditLog extends BaseModel {

    // ============================================
    // Log Action
    // ============================================
    public function logAction($action, $module, $description = '', $oldValues = null, $newValues = null) {
        try {
            $adminId = $_SESSION['user_id'] ?? null;
            
            if (!$adminId) {
                return false;
            }

            $ipAddress = $this->getClientIP();
            $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';

            $stmt = $this->db->prepare("
                INSERT INTO tbl_audit_logs 
                (administrator_id, action, module, description, ip_address, user_agent, old_values, new_values)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $oldValuesJSON = $oldValues ? json_encode($oldValues) : null;
            $newValuesJSON = $newValues ? json_encode($newValues) : null;

            return $stmt->execute([
                $adminId,
                $action,
                $module,
                $description,
                $ipAddress,
                $userAgent,
                $oldValuesJSON,
                $newValuesJSON
            ]);
        } catch (Exception $e) {
            $this->logError('Audit Log Error: ' . $e->getMessage());
            return false;
        }
    }

    // ============================================
    // Get Audit Logs
    // ============================================
    public function getAuditLogs($page = 1, $limit = 20, $filters = []) {
        try {
            $params = [];
            $where  = 'WHERE 1=1';

            if (!empty($filters['module'])) {
                $where   .= ' AND al.module = ?';
                $params[] = $filters['module'];
            }
            if (!empty($filters['action'])) {
                $where   .= ' AND al.action = ?';
                $params[] = $filters['action'];
            }
            if (!empty($filters['administrator_id'])) {
                $where   .= ' AND al.administrator_id = ?';
                $params[] = (int)$filters['administrator_id'];
            }
            if (!empty($filters['start_date'])) {
                $where   .= ' AND DATE(al.timestamp) >= ?';
                $params[] = $filters['start_date'];
            }
            if (!empty($filters['end_date'])) {
                $where   .= ' AND DATE(al.timestamp) <= ?';
                $params[] = $filters['end_date'];
            }

            $baseQuery = "
                SELECT
                    al.log_id,
                    al.administrator_id,
                    u.full_name AS administrator_name,
                    u.role     AS administrator_role,
                    al.action,
                    al.module,
                    al.description,
                    al.ip_address,
                    al.timestamp
                FROM tbl_audit_logs al
                LEFT JOIN tbl_users u ON al.administrator_id = u.user_id
                {$where}
                ORDER BY al.timestamp DESC
            ";

            $cStmt = $this->db->prepare(
                "SELECT COUNT(*) AS total FROM tbl_audit_logs al {$where}"
            );
            $cStmt->execute($params);
            $total = (int)($cStmt->fetch()['total'] ?? 0);

            $page   = max(1, (int)$page);
            $offset = ($page - 1) * $limit;
            $pages  = $total > 0 ? (int)ceil($total / $limit) : 1;

            $stmt = $this->db->prepare($baseQuery . " LIMIT {$limit} OFFSET {$offset}");
            $stmt->execute($params);

            return [
                'success'    => true,
                'logs'       => $stmt->fetchAll(),
                'pagination' => [
                    'current_page' => $page,
                    'per_page'     => $limit,
                    'total'        => $total,
                    'total_pages'  => $pages,
                ]
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Error fetching audit logs: ' . $e->getMessage()
            ];
        }
    }

    // ============================================
    // Get Recent Activities
    // ============================================
    public function getRecentActivities($limit = 10) {
        try {
            $stmt = $this->db->prepare("
                SELECT 
                    al.log_id,
                    al.timestamp as date,
                    u.full_name as user,
                    al.action as activity,
                    al.module
                FROM tbl_audit_logs al
                LEFT JOIN tbl_users u ON al.administrator_id = u.user_id
                ORDER BY al.timestamp DESC
                LIMIT ?
            ");

            $stmt->execute([$limit]);

            return [
                'success' => true,
                'activities' => $stmt->fetchAll()
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Error fetching activities: ' . $e->getMessage()
            ];
        }
    }

    // ============================================
    // Get Client IP Address
    // ============================================
    private function getClientIP() {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            return $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            return explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
        } else {
            return $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
        }
    }

    // ============================================
    // Export Audit Logs
    // ============================================
    public function exportAuditLogs($format = 'csv', $filters = []) {
        try {
            $logs = $this->getAuditLogs(1, 10000, $filters)['logs'];

            if ($format === 'csv') {
                return $this->exportToCSV($logs);
            } elseif ($format === 'json') {
                return json_encode($logs);
            }
        } catch (Exception $e) {
            return null;
        }
    }

    // ============================================
    // Export to CSV
    // ============================================
    private function exportToCSV($data) {
        $output = "Log ID,Administrator,Action,Module,Description,IP Address,Timestamp\n";

        foreach ($data as $row) {
            $output .= implode(',', [
                $row['log_id'],
                '"' . $row['administrator_name'] . '"',
                '"' . $row['action'] . '"',
                '"' . $row['module'] . '"',
                '"' . ($row['description'] ?? '') . '"',
                $row['ip_address'],
                $row['timestamp']
            ]) . "\n";
        }

        return $output;
    }

    // ============================================
    // Delete Old Logs
    // ============================================
    public function deleteOldLogs($days = 90) {
        try {
            $stmt = $this->db->prepare("
                DELETE FROM tbl_audit_logs 
                WHERE timestamp < DATE_SUB(NOW(), INTERVAL ? DAY)
            ");

            return $stmt->execute([$days]);
        } catch (Exception $e) {
            $this->logError('Error deleting old logs: ' . $e->getMessage());
            return false;
        }
    }

    // ============================================
    // Get Logs Statistics
    // ============================================
    public function getLogsStatistics() {
        try {
            // Total logs
            $totalStmt = $this->db->prepare("SELECT COUNT(*) as total FROM tbl_audit_logs");
            $totalStmt->execute();
            $total = $totalStmt->fetch()['total'];

            // Logs by module
            $moduleStmt = $this->db->prepare("
                SELECT module, COUNT(*) as count
                FROM tbl_audit_logs
                GROUP BY module
                ORDER BY count DESC
            ");
            $moduleStmt->execute();
            $byModule = $moduleStmt->fetchAll();

            // Logs by action
            $actionStmt = $this->db->prepare("
                SELECT action, COUNT(*) as count
                FROM tbl_audit_logs
                GROUP BY action
                ORDER BY count DESC
            ");
            $actionStmt->execute();
            $byAction = $actionStmt->fetchAll();

            return [
                'success' => true,
                'total_logs' => $total,
                'by_module' => $byModule,
                'by_action' => $byAction
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Error fetching statistics: ' . $e->getMessage()
            ];
        }
    }
}
