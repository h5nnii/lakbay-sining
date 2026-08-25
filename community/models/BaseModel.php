<?php
/**
 * Base Model - Foundation class for all models
 * Community Portal
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';

class BaseModel {
    protected $db;
    protected $table;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Sanitize input data
     */
    public function sanitize($data) {
        if (is_array($data)) {
            return array_map([$this, 'sanitize'], $data);
        }
        return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
    }

    /**
     * Validate email
     */
    public function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Validate required fields
     */
    public function validateRequired($data, $required_fields) {
        foreach ($required_fields as $field) {
            if (!isset($data[$field]) || empty(trim($data[$field]))) {
                return false;
            }
        }
        return true;
    }

    /**
     * Format response
     */
    public function response($success, $message, $data = null) {
        $response = [
            'success' => $success,
            'message' => $message
        ];
        if ($data !== null) {
            $response['data'] = $data;
        }
        return $response;
    }

    /**
     * Get all records
     */
    public function getAll($limit = null, $offset = 0) {
        $query = "SELECT * FROM {$this->table}";
        if ($limit) {
            $query .= " LIMIT ? OFFSET ?";
            $stmt = $this->db->prepare($query);
            $stmt->execute([$limit, $offset]);
        } else {
            $stmt = $this->db->prepare($query);
            $stmt->execute();
        }
        return $stmt->fetchAll();
    }

    /**
     * Get single record by ID
     */
    public function getById($id) {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    /**
     * Get record by specific field
     */
    public function getByField($field, $value) {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE $field = ? LIMIT 1");
        $stmt->execute([$value]);
        return $stmt->fetch();
    }

    /**
     * Create new record
     */
    public function create($data) {
        $fields = array_keys($data);
        $placeholders = array_fill(0, count($data), '?');
        $query = "INSERT INTO {$this->table} (" . implode(',', $fields) . ") VALUES (" . implode(',', $placeholders) . ")";
        
        try {
            $stmt = $this->db->prepare($query);
            $stmt->execute(array_values($data));
            return $this->response(true, 'Record created successfully', ['id' => $this->db->lastInsertId()]);
        } catch (Exception $e) {
            return $this->response(false, 'Create failed: ' . $e->getMessage());
        }
    }

    /**
     * Update record
     */
    public function update($id, $data) {
        if (empty($data)) {
            return $this->response(false, 'No data to update');
        }

        $data['updated_at'] = date('Y-m-d H:i:s');
        $fields = array_keys($data);
        $set = array_map(function($field) { return "$field = ?"; }, $fields);
        $values = array_values($data);
        $values[] = $id;

        $query = "UPDATE {$this->table} SET " . implode(',', $set) . " WHERE id = ?";
        
        try {
            $stmt = $this->db->prepare($query);
            $stmt->execute($values);
            return $this->response(true, 'Record updated successfully');
        } catch (Exception $e) {
            return $this->response(false, 'Update failed: ' . $e->getMessage());
        }
    }

    /**
     * Delete record
     */
    public function delete($id) {
        try {
            $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = ?");
            $stmt->execute([$id]);
            return $this->response(true, 'Record deleted successfully');
        } catch (Exception $e) {
            return $this->response(false, 'Delete failed: ' . $e->getMessage());
        }
    }

    /**
     * Check if record exists
     */
    public function exists($field, $value) {
        $stmt = $this->db->prepare("SELECT 1 FROM {$this->table} WHERE $field = ? LIMIT 1");
        $stmt->execute([$value]);
        return $stmt->fetch() !== false;
    }

    /**
     * Count records
     */
    public function count($field = null, $value = null) {
        $query = "SELECT COUNT(*) as total FROM {$this->table}";
        if ($field && $value) {
            $query .= " WHERE $field = ?";
            $stmt = $this->db->prepare($query);
            $stmt->execute([$value]);
        } else {
            $stmt = $this->db->prepare($query);
            $stmt->execute();
        }
        $result = $stmt->fetch();
        return $result['total'] ?? 0;
    }
}
