<?php

// ============================================
// Authentication Handler
// ============================================

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';

class Auth {
    protected $db;

    public function __construct() {
        $this->db = getDB();
    }

    // ============================================
    // Register User
    // ============================================
    public function register($fullName, $email, $password, $role = 'Visitor') {
        try {
            // Validate input
            if (!$this->validateEmail($email)) {
                return ['success' => false, 'message' => 'Invalid email format'];
            }

            if (strlen($password) < PASSWORD_MIN_LENGTH) {
                return ['success' => false, 'message' => 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters'];
            }

            // Check if email exists
            $checkEmail = $this->db->prepare("SELECT user_id FROM tbl_users WHERE email = ?");
            $checkEmail->execute([$email]);

            if ($checkEmail->rowCount() > 0) {
                return ['success' => false, 'message' => 'Email already registered'];
            }

            // Hash password
            $hashedPassword = password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);

            // Insert user
            $stmt = $this->db->prepare("
                INSERT INTO tbl_users (full_name, email, password, role, status)
                VALUES (?, ?, ?, ?, 'Active')
            ");

            $result = $stmt->execute([$fullName, $email, $hashedPassword, $role]);

            if ($result) {
                return ['success' => true, 'message' => 'User registered successfully', 'user_id' => $this->db->lastInsertId()];
            }
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Registration failed: ' . $e->getMessage()];
        }

        return ['success' => false, 'message' => 'Registration failed'];
    }

    // ============================================
    // Role-Strict Login (does NOT set session on role mismatch)
    // ============================================
    public function loginAsRole(string $email, string $password, string $requiredRole): array {
        try {
            $stmt = $this->db->prepare("
                SELECT user_id, full_name, email, password, role, status
                FROM tbl_users
                WHERE email = ?
            ");
            $stmt->execute([$email]);

            if ($stmt->rowCount() === 0) {
                $this->logFailedAttempt($email);
                return ['success' => false, 'message' => 'Invalid email or password.'];
            }

            $user = $stmt->fetch();

            if (!password_verify($password, $user['password'])) {
                $this->logFailedAttempt($email);
                return ['success' => false, 'message' => 'Invalid email or password.'];
            }

            if ($user['status'] === 'Suspended') {
                return ['success' => false, 'message' => 'This account has been suspended. Please contact support.'];
            }
            if ($user['status'] !== 'Active') {
                return ['success' => false, 'message' => 'This account is inactive. Please contact support.'];
            }

            // Role check — do NOT set session if role does not match
            if ($user['role'] !== $requiredRole) {
                if ($requiredRole === 'Artist') {
                    return ['success' => false, 'message' => 'This account is not registered as an Artist. Please use the appropriate login portal.', 'role_mismatch' => true];
                }
                if ($requiredRole === 'Super Administrator') {
                    return ['success' => false, 'message' => 'This account is not authorized to access the Super Admin Portal.', 'role_mismatch' => true];
                }
                return ['success' => false, 'message' => 'Access denied.', 'role_mismatch' => true];
            }

            // All checks passed — create session
            try {
                $this->db->prepare("UPDATE tbl_users SET last_login = NOW() WHERE user_id = ?")->execute([$user['user_id']]);
            } catch (Exception $e) {}

            session_regenerate_id(true);
            $_SESSION['user_id']       = $user['user_id'];
            $_SESSION['full_name']     = $user['full_name'];
            $_SESSION['email']         = $user['email'];
            $_SESSION['role']          = $user['role'];
            $_SESSION['login_time']    = time();
            $_SESSION['last_activity'] = time();

            return ['success' => true, 'message' => 'Login successful', 'user' => $user];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Login failed. Please try again.'];
        }
    }

    // ============================================
    // Remember Me Token Management
    // ============================================

    /**
     * Store a new remember-me token for the user and return the raw token.
     * Safe: never throws — returns empty string on any DB failure so the
     * caller can silently degrade (login still succeeds, just no persistence).
     */
    public function createRememberToken(int $userId): string {
        try {
            $this->ensureRememberTokensTable();
            // Purge old tokens for this user + any globally expired ones
            $this->db->prepare(
                "DELETE FROM tbl_remember_tokens WHERE user_id = ? OR expires_at < NOW()"
            )->execute([$userId]);

            $token = bin2hex(random_bytes(32));          // 64-char hex, URL-safe
            $hash  = hash('sha256', $token);             // stored; never the raw token
            $this->db->prepare(
                "INSERT INTO tbl_remember_tokens (user_id, token_hash, expires_at)
                 VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 30 DAY))"
            )->execute([$userId, $hash]);

            return $token;
        } catch (Exception $e) {
            return '';   // empty → caller must not call setcookie()
        }
    }

    /**
     * Validate a raw remember-me token from a cookie.
     * Returns the user row array on success, null on any failure.
     */
    public function validateRememberToken(string $token): ?array {
        if ($token === '') return null;
        try {
            $this->ensureRememberTokensTable();
            $hash = hash('sha256', $token);
            $stmt = $this->db->prepare("
                SELECT rt.user_id, rt.token_id, u.full_name, u.email, u.role, u.status
                FROM   tbl_remember_tokens rt
                JOIN   tbl_users u ON rt.user_id = u.user_id
                WHERE  rt.token_hash = ? AND rt.expires_at > NOW()
            ");
            $stmt->execute([$hash]);
            $row = $stmt->fetch();
            return ($row && $row['status'] === 'Active') ? $row : null;
        } catch (Exception $e) { return null; }
    }

    /** Delete all remember-me tokens for a user (called on logout). */
    public function deleteRememberTokens(int $userId): void {
        try {
            $this->ensureRememberTokensTable();
            $this->db->prepare(
                "DELETE FROM tbl_remember_tokens WHERE user_id = ?"
            )->execute([$userId]);
        } catch (Exception $e) {}
    }

    /** Create tbl_remember_tokens if it doesn't exist yet (idempotent). */
    private function ensureRememberTokensTable(): void {
        try {
            $this->db->exec("CREATE TABLE IF NOT EXISTS tbl_remember_tokens (
                token_id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id    INT UNSIGNED NOT NULL,
                token_hash VARCHAR(64)  NOT NULL,
                expires_at DATETIME     NOT NULL,
                created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uk_token  (token_hash),
                INDEX      idx_user  (user_id),
                INDEX      idx_expiry(expires_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        } catch (Exception $e) {}
    }

    /**
     * Helper used by admin/header.php and artist/header.php:
     * validates the cookie, silently restores the session, and rotates the token.
     * Returns true if the session was successfully restored.
     *
     * @param string $cookieName  e.g. 'admin_remember' or 'artist_remember'
     * @param string $requiredRole e.g. 'Super Administrator' or 'Artist'
     */
    public function tryRestoreFromCookie(string $cookieName, string $requiredRole): bool {
        if (empty($_COOKIE[$cookieName])) return false;
        try {
            $remembered = $this->validateRememberToken($_COOKIE[$cookieName]);
            if (!$remembered || $remembered['role'] !== $requiredRole) {
                // Invalid/expired — wipe the cookie so the browser stops sending it
                $this->_clearCookie($cookieName);
                return false;
            }
            // Restore the session
            if (session_status() === PHP_SESSION_NONE) session_start();
            session_regenerate_id(true);
            $_SESSION['user_id']       = $remembered['user_id'];
            $_SESSION['full_name']     = $remembered['full_name'];
            $_SESSION['email']         = $remembered['email'];
            $_SESSION['role']          = $remembered['role'];
            $_SESSION['login_time']    = time();
            $_SESSION['last_activity'] = time();

            // Rotate the token (old one is already consumed)
            $this->deleteRememberTokens((int)$remembered['user_id']);
            $newToken = $this->createRememberToken((int)$remembered['user_id']);
            if ($newToken !== '') {
                $isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
                setcookie($cookieName, $newToken, [
                    'expires'  => time() + (30 * 24 * 3600),
                    'path'     => '/',
                    'domain'   => '',
                    'secure'   => $isSecure,
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]);
            }
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    /** Send an expired Set-Cookie header to delete a cookie from the browser. */
    public function _clearCookie(string $cookieName): void {
        $isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        setcookie($cookieName, '', [
            'expires'  => time() - 3600,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $isSecure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    // ============================================
    // Login User
    // ============================================
    public function login($email, $password) {
        try {
            $stmt = $this->db->prepare("
                SELECT user_id, full_name, email, password, role, status 
                FROM tbl_users 
                WHERE email = ? AND status != 'Suspended'
            ");
            $stmt->execute([$email]);

            if ($stmt->rowCount() === 0) {
                $this->logFailedAttempt($email);
                return ['success' => false, 'message' => 'Invalid credentials'];
            }

            $user = $stmt->fetch();

            // Verify password
            if (!password_verify($password, $user['password'])) {
                $this->logFailedAttempt($email);
                return ['success' => false, 'message' => 'Invalid credentials'];
            }

            // Check if account is active
            if ($user['status'] !== 'Active') {
                return ['success' => false, 'message' => 'Account is not active'];
            }

            // Update last login (column may not exist yet)
            try {
                $updateStmt = $this->db->prepare("UPDATE tbl_users SET last_login = NOW() WHERE user_id = ?");
                $updateStmt->execute([$user['user_id']]);
            } catch (Exception $e) { /* column missing — safe to skip */ }

            // Set session
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['login_time'] = time();
            $_SESSION['last_activity'] = time();

            return [
                'success' => true,
                'message' => 'Login successful',
                'user' => [
                    'user_id' => $user['user_id'],
                    'full_name' => $user['full_name'],
                    'role' => $user['role']
                ]
            ];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Login failed: ' . $e->getMessage()];
        }
    }

    // ============================================
    // Logout User
    // ============================================
    public function logout() {
        session_destroy();
        return ['success' => true, 'message' => 'Logged out successfully'];
    }

    // ============================================
    // Verify Session
    // ============================================
    public function verifySession() {
        // Check if session exists
        if (!isset($_SESSION['user_id'])) {
            return false;
        }

        // Check inactivity timeout
        if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > SESSION_TIMEOUT) {
            $this->logout();
            return false;
        }

        // Update last activity
        $_SESSION['last_activity'] = time();

        // Verify user still exists and is active
        $stmt = $this->db->prepare("SELECT status FROM tbl_users WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);

        if ($stmt->rowCount() === 0) {
            return false;
        }

        $user = $stmt->fetch();
        if ($user['status'] !== 'Active') {
            $this->logout();
            return false;
        }

        return true;
    }

    // ============================================
    // Check Role-Based Access Control (RBAC)
    // ============================================
    public function isRole($role) {
        return isset($_SESSION['role']) && $_SESSION['role'] === $role;
    }

    public function isSuperAdmin() {
        return $this->isRole('Super Administrator');
    }

    public function isArtist() {
        return $this->isRole('Artist');
    }

    public function isVisitor() {
        return $this->isRole('Visitor');
    }

    public function requireRole($role) {
        if (!$this->isRole($role)) {
            http_response_code(403);
            die('Access Denied. Required Role: ' . $role);
        }
    }

    public function requireSuperAdmin() {
        if (!$this->isSuperAdmin()) {
            http_response_code(403);
            die('Access Denied. Super Administrator access required.');
        }
    }

    // ============================================
    // Validate Email
    // ============================================
    private function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    // ============================================
    // Log Failed Login Attempts
    // ============================================
    private function logFailedAttempt($email) {
        // This could be extended to implement account lockout after X attempts
        try {
            $stmt = $this->db->prepare("
                SELECT user_id FROM tbl_users WHERE email = ?
            ");
            $stmt->execute([$email]);
            
            if ($stmt->rowCount() > 0) {
                // Log attempt (optional - can create a failed_login_attempts table)
            }
        } catch (Exception $e) {
            // Silently fail
        }
    }

    // ============================================
    // Change Password
    // ============================================
    public function changePassword($userId, $currentPassword, $newPassword) {
        try {
            // Get current password
            $stmt = $this->db->prepare("SELECT password FROM tbl_users WHERE user_id = ?");
            $stmt->execute([$userId]);

            if ($stmt->rowCount() === 0) {
                return ['success' => false, 'message' => 'User not found'];
            }

            $user = $stmt->fetch();

            // Verify current password
            if (!password_verify($currentPassword, $user['password'])) {
                return ['success' => false, 'message' => 'Current password is incorrect'];
            }

            // Validate new password
            if (strlen($newPassword) < PASSWORD_MIN_LENGTH) {
                return ['success' => false, 'message' => 'New password must be at least ' . PASSWORD_MIN_LENGTH . ' characters'];
            }

            // Hash new password
            $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 10]);

            // Update password
            $updateStmt = $this->db->prepare("UPDATE tbl_users SET password = ? WHERE user_id = ?");
            $updateStmt->execute([$hashedPassword, $userId]);

            return ['success' => true, 'message' => 'Password changed successfully'];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Password change failed: ' . $e->getMessage()];
        }
    }

    // ============================================
    // Reset Password
    // ============================================
    public function resetPassword($userId, $newPassword) {
        try {
            if (strlen($newPassword) < PASSWORD_MIN_LENGTH) {
                return ['success' => false, 'message' => 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters'];
            }

            $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 10]);

            $stmt = $this->db->prepare("UPDATE tbl_users SET password = ? WHERE user_id = ?");
            $stmt->execute([$hashedPassword, $userId]);

            return ['success' => true, 'message' => 'Password reset successfully'];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Password reset failed: ' . $e->getMessage()];
        }
    }
}
