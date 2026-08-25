<?php

// ============================================
// Base Model Class
// ============================================

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';

class BaseModel {
    protected $db;

    public function __construct() {
        $this->db = getDB();
    }

    // ============================================
    // Sanitize Input
    // ============================================
    public function sanitize($input) {
        return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
    }

    public function sanitizeArray($data) {
        $sanitized = [];
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $sanitized[$key] = $this->sanitizeArray($value);
            } else {
                $sanitized[$key] = $this->sanitize($value);
            }
        }
        return $sanitized;
    }

    // ============================================
    // Validate Input
    // ============================================
    public function validate($data, $rules) {
        $errors = [];

        foreach ($rules as $field => $conditions) {
            $value = $data[$field] ?? null;

            foreach ($conditions as $rule => $params) {
                switch ($rule) {
                    case 'required':
                        if (empty($value)) {
                            $errors[$field] = ucfirst($field) . ' is required';
                        }
                        break;

                    case 'email':
                        if (!empty($value) && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                            $errors[$field] = 'Invalid email format';
                        }
                        break;

                    case 'min':
                        if (!empty($value) && strlen($value) < $params) {
                            $errors[$field] = ucfirst($field) . ' must be at least ' . $params . ' characters';
                        }
                        break;

                    case 'max':
                        if (!empty($value) && strlen($value) > $params) {
                            $errors[$field] = ucfirst($field) . ' must not exceed ' . $params . ' characters';
                        }
                        break;

                    case 'unique':
                        if (!empty($value)) {
                            $stmt = $this->db->prepare("SELECT 1 FROM {$params['table']} WHERE {$params['column']} = ?");
                            $stmt->execute([$value]);
                            if ($stmt->rowCount() > 0) {
                                $errors[$field] = ucfirst($field) . ' already exists';
                            }
                        }
                        break;
                }
            }
        }

        return $errors;
    }

    // ============================================
    // Get Last Insert ID
    // ============================================
    public function getLastInsertId() {
        return $this->db->lastInsertId();
    }

    // ============================================
    // Response Format
    // ============================================
    public function response($success = true, $message = '', $data = null) {
        return [
            'success' => $success,
            'message' => $message,
            'data' => $data
        ];
    }

    // ============================================
    // Log Error
    // ============================================
    public function logError($error) {
        error_log('[' . date('Y-m-d H:i:s') . '] ' . $error);
    }

    // ============================================
    // Pagination
    // ============================================
    public function paginate($query, $page = 1, $limit = 10, $params = []) {
        $page   = max(1, (int)$page);
        $offset = ($page - 1) * $limit;

        // Subquery count works with any SELECT column list
        $countStmt = $this->db->prepare("SELECT COUNT(*) AS total FROM ({$query}) AS _cnt_tbl");
        $countStmt->execute($params);
        $total = (int)($countStmt->fetch()['total'] ?? 0);

        return [
            'page'   => $page,
            'limit'  => $limit,
            'total'  => $total,
            'pages'  => $total > 0 ? (int)ceil($total / $limit) : 1,
            'query'  => $query . " LIMIT {$limit} OFFSET {$offset}",
            'params' => $params,
        ];
    }
}
