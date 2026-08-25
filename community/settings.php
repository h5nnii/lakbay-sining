<?php
session_start();
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/models/Auth.php';

$auth = new Auth();
if (!$auth->verifySession() || !$auth->isCommunityMember()) {
    session_destroy();
    header('Location: ' . BASE_URL . 'index.php');
    exit;
}

$message = '';
$messageType = '';

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    $result = $auth->changePassword($_SESSION['user_id'], $currentPassword, $newPassword, $confirmPassword);
    if ($result['success']) {
        $message = 'Password changed successfully!';
        $messageType = 'success';
    } else {
        $message = $result['message'];
        $messageType = 'error';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Settings - Community Portal</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>public/css/style.css">
</head>
<body>
    <div class="layout">
        <?php include __DIR__ . '/views/sidebar.php'; ?>

        <div class="main-content">
            <!-- Topbar -->
            <div class="topbar">
                <div class="topbar-left">
                    <h2 style="margin: 0;">⚙️ Account Settings</h2>
                </div>
            </div>

            <!-- Content -->
            <div class="content-wrapper">
                <div class="page-header">
                    <div class="page-title">
                        <h1>Manage Your Account</h1>
                    </div>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <!-- Change Password -->
                <div class="card" style="margin-bottom: 2rem; max-width: 600px;">
                    <div class="card-header">🔐 Change Password</div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="change_password">

                            <div class="form-group">
                                <label for="current_password">Current Password</label>
                                <input type="password" id="current_password" name="current_password" required>
                            </div>

                            <div class="form-group">
                                <label for="new_password">New Password</label>
                                <input type="password" id="new_password" name="new_password" required>
                                <small style="color: #999; display: block; margin-top: 0.25rem;">Must be at least 8 characters</small>
                            </div>

                            <div class="form-group">
                                <label for="confirm_password">Confirm Password</label>
                                <input type="password" id="confirm_password" name="confirm_password" required>
                            </div>

                            <button type="submit" class="btn btn-primary">Update Password</button>
                        </form>
                    </div>
                </div>

                <!-- Account Information -->
                <div class="card" style="max-width: 600px;">
                    <div class="card-header">ℹ️ Account Information</div>
                    <div class="card-body">
                        <div style="display: grid; gap: 1rem;">
                            <div>
                                <div style="font-size: 0.9rem; color: #999; margin-bottom: 0.25rem;">Email Address</div>
                                <div style="font-weight: 600; color: var(--color-primary-dark);"><?php echo htmlspecialchars($_SESSION['email']); ?></div>
                            </div>

                            <div>
                                <div style="font-size: 0.9rem; color: #999; margin-bottom: 0.25rem;">Full Name</div>
                                <div style="font-weight: 600; color: var(--color-primary-dark);"><?php echo htmlspecialchars($_SESSION['full_name']); ?></div>
                            </div>

                            <div>
                                <div style="font-size: 0.9rem; color: #999; margin-bottom: 0.25rem;">Role</div>
                                <div style="font-weight: 600; color: var(--color-primary-dark);"><?php echo htmlspecialchars($_SESSION['role']); ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div style="margin-top: 2rem; padding: 1.5rem; background: #fff3cd; border-left: 4px solid #ffc107; border-radius: 8px;">
                    <div style="font-weight: 600; color: #856404; margin-bottom: 0.5rem;">⚠️ Important</div>
                    <p style="margin: 0; color: #856404; font-size: 0.9rem;">Keep your password secure. Never share your login credentials with anyone. If you believe your account has been compromised, change your password immediately and contact support.</p>
                </div>
            </div>

            <!-- Footer -->
            <footer>
                <p>&copy; 2024 Cultural Preservation Platform - Community Portal. All rights reserved.</p>
            </footer>
        </div>
    </div>
</body>
</html>
