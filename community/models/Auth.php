<?php
/**
 * Auth Model - Handle authentication for Community Members
 */

require_once __DIR__ . '/BaseModel.php';

class Auth extends BaseModel {
    protected $table = 'tbl_users';

    /**
     * Register new community member
     * UNIFIED: Creates artist profile instead of community member profile
     */
    public function register($full_name, $email, $password, $confirm_password) {
        // Validate inputs
        if (empty($full_name) || empty($email) || empty($password)) {
            return $this->response(false, 'All fields are required');
        }

        if (!$this->validateEmail($email)) {
            return $this->response(false, 'Invalid email format');
        }

        if (strlen($password) < 8) {
            return $this->response(false, 'Password must be at least 8 characters');
        }

        if ($password !== $confirm_password) {
            return $this->response(false, 'Passwords do not match');
        }

        // Check if email exists
        if ($this->exists('email', $email)) {
            return $this->response(false, 'Email already registered');
        }

        try {
            // Create user
            $hashedPassword = password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);
            $stmt = $this->db->prepare("
                INSERT INTO tbl_users (full_name, email, password, role, status)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$full_name, $email, $hashedPassword, ROLE_COMMUNITY, STATUS_ACTIVE]);
            $userId = $this->db->lastInsertId();

            // Create artist profile (unified system)
            $stmt = $this->db->prepare("
                INSERT INTO tbl_artists (user_id, created_at)
                VALUES (?, NOW())
            ");
            $stmt->execute([$userId]);
            $artistId = $this->db->lastInsertId();

            return $this->response(true, 'Registration successful. Please login.', [
                'user_id' => $userId,
                'artist_id' => $artistId
            ]);
        } catch (Exception $e) {
            return $this->response(false, 'Registration failed: ' . $e->getMessage());
        }
    }

    /**
     * Login community member
     * UNIFIED: Uses artist_id from tbl_artists
     */
    public function login($email, $password) {
        if (empty($email) || empty($password)) {
            return $this->response(false, 'Email and password required');
        }

        try {
            $stmt = $this->db->prepare("
                SELECT u.*, a.artist_id 
                FROM tbl_users u
                LEFT JOIN tbl_artists a ON u.user_id = a.user_id
                WHERE u.email = ? AND u.role = ?
            ");
            $stmt->execute([$email, ROLE_COMMUNITY]);
            $user = $stmt->fetch();

            if (!$user) {
                return $this->response(false, 'Invalid credentials');
            }

            if (!password_verify($password, $user['password'])) {
                return $this->response(false, 'Invalid credentials');
            }

            if ($user['status'] !== STATUS_ACTIVE) {
                return $this->response(false, 'Account is not active');
            }

            // Create session
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['member_id'] = $user['artist_id'];  // Map artist_id to member_id for compatibility
            $_SESSION['artist_id'] = $user['artist_id'];  // Also store artist_id
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['login_time'] = time();

            // Update last login
            $stmt = $this->db->prepare("UPDATE tbl_users SET updated_at = NOW() WHERE user_id = ?");
            $stmt->execute([$user['user_id']]);

            return $this->response(true, 'Login successful', ['user_id' => $user['user_id']]);
        } catch (Exception $e) {
            return $this->response(false, 'Login failed: ' . $e->getMessage());
        }
    }

    /**
     * Verify session
     */
    public function verifySession() {
        if (!isset($_SESSION['user_id'])) {
            return false;
        }

        if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time'] > SESSION_TIMEOUT)) {
            session_destroy();
            return false;
        }

        $_SESSION['login_time'] = time();
        return true;
    }

    /**
     * Check if user is community member
     */
    public function isCommunityMember() {
        return isset($_SESSION['role']) && $_SESSION['role'] === ROLE_COMMUNITY;
    }

    /**
     * Logout
     */
    public function logout() {
        session_destroy();
        return $this->response(true, 'Logout successful');
    }

    /**
     * Change password
     */
    public function changePassword($userId, $currentPassword, $newPassword, $confirmPassword) {
        if (empty($currentPassword) || empty($newPassword)) {
            return $this->response(false, 'Current and new passwords required');
        }

        if (strlen($newPassword) < 8) {
            return $this->response(false, 'New password must be at least 8 characters');
        }

        if ($newPassword !== $confirmPassword) {
            return $this->response(false, 'Passwords do not match');
        }

        try {
            $stmt = $this->db->prepare("SELECT password FROM tbl_users WHERE user_id = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($currentPassword, $user['password'])) {
                return $this->response(false, 'Current password is incorrect');
            }

            $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 10]);
            $stmt = $this->db->prepare("UPDATE tbl_users SET password = ?, updated_at = NOW() WHERE user_id = ?");
            $stmt->execute([$hashedPassword, $userId]);

            return $this->response(true, 'Password changed successfully');
        } catch (Exception $e) {
            return $this->response(false, 'Password change failed: ' . $e->getMessage());
        }
    }
}
