<?php

// ============================================
// User Model
// ============================================

require_once __DIR__ . '/BaseModel.php';

class User extends BaseModel {

    // ============================================
    // Get User by ID
    // ============================================
    public function getUserById($userId) {
        try {
            $stmt = $this->db->prepare("
                SELECT user_id, full_name, email, role, status, last_login, created_at, updated_at
                FROM tbl_users
                WHERE user_id = ?
            ");
            $stmt->execute([$userId]);

            if ($stmt->rowCount() === 0) {
                return $this->response(false, 'User not found');
            }

            return $this->response(true, 'User found', $stmt->fetch());
        } catch (Exception $e) {
            return $this->response(false, 'Error: ' . $e->getMessage());
        }
    }

    // ============================================
    // Get All Users
    // ============================================
    public function getAllUsers($page = 1, $limit = 10, $filters = []) {
        try {
            $params = [];
            $where  = 'WHERE 1=1';

            if (!empty($filters['role'])) {
                $where   .= ' AND u.role = ?';
                $params[] = $filters['role'];
            }

            if (!empty($filters['status'])) {
                $where   .= ' AND u.status = ?';
                $params[] = $filters['status'];
            }

            if (!empty($filters['search'])) {
                $where   .= ' AND (u.full_name LIKE ? OR u.email LIKE ?)';
                $like     = '%' . $filters['search'] . '%';
                $params[] = $like;
                $params[] = $like;
            }

            $baseQuery = "
                SELECT u.user_id, u.full_name, u.email, u.role, u.status,
                       u.last_login, u.created_at,
                       ar.verification_status
                FROM tbl_users u
                LEFT JOIN tbl_artists ar ON ar.user_id = u.user_id AND u.role = 'Artist'
                {$where}
                ORDER BY u.created_at DESC";

            // Count total
            $cStmt = $this->db->prepare("
                SELECT COUNT(*) as total
                FROM tbl_users u
                LEFT JOIN tbl_artists ar ON ar.user_id = u.user_id AND u.role = 'Artist'
                {$where}");
            $cStmt->execute($params);
            $total = (int)($cStmt->fetch()['total'] ?? 0);

            $page   = max(1, (int)$page);
            $offset = ($page - 1) * $limit;
            $pages  = $total > 0 ? (int)ceil($total / $limit) : 1;

            $stmt = $this->db->prepare($baseQuery . " LIMIT {$limit} OFFSET {$offset}");
            $stmt->execute($params);

            return $this->response(true, 'Users retrieved', [
                'users' => $stmt->fetchAll(),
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
    // Create User
    // ============================================
    public function createUser($data) {
        try {
            $rules = [
                'full_name' => ['required' => true, 'min' => 3],
                'email' => ['required' => true, 'email' => true, 'unique' => ['table' => 'tbl_users', 'column' => 'email']],
                'password' => ['required' => true, 'min' => PASSWORD_MIN_LENGTH],
                'role' => ['required' => true]
            ];

            $errors = $this->validate($data, $rules);
            if (!empty($errors)) {
                return $this->response(false, 'Validation failed', $errors);
            }

            $hashedPassword = password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 10]);

            $stmt = $this->db->prepare("
                INSERT INTO tbl_users (full_name, email, password, role, status)
                VALUES (?, ?, ?, ?, 'Active')
            ");

            $result = $stmt->execute([
                $this->sanitize($data['full_name']),
                $this->sanitize($data['email']),
                $hashedPassword,
                $this->sanitize($data['role'])
            ]);

            if ($result) {
                $userId = $this->getLastInsertId();
                return $this->response(true, 'User created successfully', ['user_id' => $userId]);
            }
        } catch (Exception $e) {
            return $this->response(false, 'Error: ' . $e->getMessage());
        }
    }

    // ============================================
    // Update User
    // ============================================
    public function updateUser($userId, $data) {
        try {
            $stmt = $this->db->prepare("
                UPDATE tbl_users
                SET full_name = ?, email = ?, role = ?, status = ?
                WHERE user_id = ?
            ");

            $result = $stmt->execute([
                $this->sanitize($data['full_name']),
                $this->sanitize($data['email']),
                $this->sanitize($data['role']),
                $this->sanitize($data['status']),
                $userId
            ]);

            if ($result) {
                return $this->response(true, 'User updated successfully');
            }
        } catch (Exception $e) {
            return $this->response(false, 'Error: ' . $e->getMessage());
        }
    }

    // ============================================
    // Delete User
    // ============================================
    public function deleteUser($userId) {
        try {
            // Don't allow deleting the last super admin
            if ($this->getLastSuperAdminCheck($userId)) {
                return $this->response(false, 'Cannot delete the last Super Administrator');
            }

            $stmt = $this->db->prepare("DELETE FROM tbl_users WHERE user_id = ?");
            $result = $stmt->execute([$userId]);

            if ($result) {
                return $this->response(true, 'User deleted successfully');
            }
        } catch (Exception $e) {
            return $this->response(false, 'Error: ' . $e->getMessage());
        }
    }

    // ============================================
    // Update User Status
    // ============================================
    public function updateStatus($userId, $status) {
        try {
            $stmt = $this->db->prepare("UPDATE tbl_users SET status = ? WHERE user_id = ?");
            $result = $stmt->execute([$status, $userId]);

            if ($result) {
                return $this->response(true, 'Status updated successfully');
            }
        } catch (Exception $e) {
            return $this->response(false, 'Error: ' . $e->getMessage());
        }
    }

    // ============================================
    // Check Last Super Admin
    // ============================================
    private function getLastSuperAdminCheck($userId) {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) as count FROM tbl_users WHERE role = 'Super Administrator'
        ");
        $stmt->execute();
        $count = $stmt->fetch()['count'];

        if ($count <= 1) {
            $userStmt = $this->db->prepare("SELECT role FROM tbl_users WHERE user_id = ?");
            $userStmt->execute([$userId]);
            $user = $userStmt->fetch();
            return $user['role'] === 'Super Administrator';
        }

        return false;
    }

    // ============================================
    // Login
    // ============================================
    public function login($email, $password) {
        try {
            $stmt = $this->db->prepare("
                SELECT user_id, full_name, email, password, role, status
                FROM tbl_users
                WHERE email = ?
                LIMIT 1
            ");
            $stmt->execute([trim($email)]);
            $user = $stmt->fetch();

            if (!$user) {
                return $this->response(false, 'Invalid email or password.');
            }
            if ($user['status'] !== 'Active') {
                return $this->response(false, 'Your account is inactive or suspended.');
            }
            if (!password_verify($password, $user['password'])) {
                return $this->response(false, 'Invalid email or password.');
            }

            try {
                $this->db->prepare("UPDATE tbl_users SET last_login = NOW() WHERE user_id = ?")
                         ->execute([$user['user_id']]);
            } catch (Exception $e) { /* column may not exist yet */ }

            unset($user['password']);
            return $this->response(true, 'Login successful', $user);
        } catch (Exception $e) {
            return $this->response(false, 'Error: ' . $e->getMessage());
        }
    }

    // ============================================
    // Get User Count by Role
    // ============================================
    public function getUserCountByRole() {
        try {
            $stmt = $this->db->prepare("
                SELECT role, COUNT(*) as count
                FROM tbl_users
                GROUP BY role
            ");
            $stmt->execute();

            return $this->response(true, 'Counts retrieved', $stmt->fetchAll());
        } catch (Exception $e) {
            return $this->response(false, 'Error: ' . $e->getMessage());
        }
    }
}
