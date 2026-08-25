<?php
/**
 * One-time admin password setup utility.
 * DELETE THIS FILE after use.
 */

if (file_exists(__DIR__ . '/.setup_done')) {
    die('Setup has already been completed. Delete this file for security.');
}

require_once __DIR__ . '/config/database.php';

$message = null;
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']    ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm']  ?? '';
    $name     = trim($_POST['name'] ?? 'Super Administrator');

    if (empty($email) || empty($password)) {
        $message = ['type' => 'danger', 'text' => 'Email and password are required.'];
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = ['type' => 'danger', 'text' => 'Please enter a valid email address.'];
    } elseif (strlen($password) < 8) {
        $message = ['type' => 'danger', 'text' => 'Password must be at least 8 characters.'];
    } elseif ($password !== $confirm) {
        $message = ['type' => 'danger', 'text' => 'Passwords do not match.'];
    } else {
        try {
            $db   = getDB();
            $hash = password_hash($password, PASSWORD_BCRYPT);

            $check = $db->prepare("SELECT user_id FROM tbl_users WHERE email = ?");
            $check->execute([$email]);
            $existing = $check->fetch();

            if ($existing) {
                $stmt = $db->prepare("UPDATE tbl_users SET password = ?, full_name = ?, role = 'Super Administrator', status = 'Active' WHERE email = ?");
                $stmt->execute([$hash, $name, $email]);
                $message = ['type' => 'success', 'text' => 'Admin password updated successfully.'];
            } else {
                $stmt = $db->prepare("INSERT INTO tbl_users (full_name, email, password, role, status) VALUES (?, ?, ?, 'Super Administrator', 'Active')");
                $stmt->execute([$name, $email, $hash]);
                $message = ['type' => 'success', 'text' => 'Admin account created successfully.'];
            }
            file_put_contents(__DIR__ . '/.setup_done', date('Y-m-d H:i:s'));
            $success = true;
        } catch (Exception $e) {
            $message = ['type' => 'danger', 'text' => 'Database error: ' . $e->getMessage()];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Setup &mdash; SAN JUAN Cultural Art Hub</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous">
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;600;700&family=Lato:wght@300;400;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #3D2B1F, #7A5C4A);
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Lato', sans-serif;
            padding: 2rem 1rem;
        }
        .setup-card {
            background: #F5F1E8;
            border-radius: 1.25rem;
            box-shadow: 0 20px 60px rgba(0,0,0,0.4);
            width: 100%;
            max-width: 480px;
            overflow: hidden;
        }
        .setup-header {
            background: linear-gradient(135deg, #5C4033, #A07842);
            padding: 1.75rem 2rem;
            text-align: center;
            color: #F5F1E8;
        }
        .setup-header h1 {
            font-family: 'Cinzel', serif;
            font-size: 1.15rem;
            letter-spacing: 0.06em;
            margin-bottom: 0.25rem;
        }
        .setup-header p {
            font-size: 0.8rem;
            opacity: 0.8;
        }
        .setup-body { padding: 2rem; }
        .warning-box {
            background: #FEF3C7;
            border: 1px solid #F59E0B;
            color: #78350F;
            border-radius: 0.5rem;
            padding: 0.85rem 1rem;
            font-size: 0.82rem;
            margin-bottom: 1.5rem;
            display: flex;
            gap: 0.6rem;
            align-items: flex-start;
        }
        .form-group { margin-bottom: 1.1rem; }
        .form-label {
            display: block;
            font-size: 0.78rem;
            font-weight: 700;
            color: #5C4033;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            margin-bottom: 0.4rem;
        }
        .form-control {
            width: 100%;
            padding: 0.72rem 1rem;
            border: 1.5px solid #D8CEB8;
            border-radius: 0.5rem;
            font-size: 0.92rem;
            font-family: 'Lato', sans-serif;
            color: #3D2B1F;
            background: #fff;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .form-control:focus {
            border-color: #C8A165;
            box-shadow: 0 0 0 3px rgba(200,161,101,0.18);
        }
        .btn-setup {
            width: 100%;
            padding: 0.85rem;
            background: linear-gradient(135deg, #A07842, #C8A165);
            color: #fff;
            border: none;
            border-radius: 0.5rem;
            font-size: 0.95rem;
            font-weight: 700;
            font-family: 'Cinzel', serif;
            letter-spacing: 0.05em;
            cursor: pointer;
            margin-top: 0.75rem;
        }
        .btn-setup:hover { opacity: 0.9; }
        .alert-box {
            display: flex;
            gap: 0.6rem;
            align-items: flex-start;
            padding: 0.85rem 1rem;
            border-radius: 0.5rem;
            font-size: 0.85rem;
            margin-bottom: 1.25rem;
        }
        .alert-box.error   { background: #FEE2E2; color: #991B1B; border: 1px solid #FECACA; }
        .alert-box.success { background: #DCFCE7; color: #166534; border: 1px solid #BBF7D0; }
        .login-link {
            display: inline-block;
            margin-top: 1rem;
            padding: 0.65rem 1.5rem;
            background: #5C4033;
            color: #F5F1E8;
            text-decoration: none;
            border-radius: 0.5rem;
            font-size: 0.9rem;
            font-family: 'Cinzel', serif;
        }
        .login-link:hover { opacity: 0.85; }
    </style>
</head>
<body>
<div class="setup-card">
    <div class="setup-header">
        <div style="font-size:2.5rem;margin-bottom:0.5rem;"><i class="fas fa-palette"></i></div>
        <h1>SAN JUAN Cultural Art Hub</h1>
        <p>One-Time Admin Setup</p>
    </div>
    <div class="setup-body">

        <div class="warning-box">
            <i class="fas fa-triangle-exclamation"></i>
            <div>
                <strong>Security Notice:</strong> Delete this file (<code>setup_admin.php</code>) immediately after creating your admin account.
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert-box <?php echo $message['type'] === 'success' ? 'success' : 'error'; ?>">
                <i class="fas <?php echo $message['type'] === 'success' ? 'fa-check' : 'fa-triangle-exclamation'; ?>"></i>
                <span><?php echo htmlspecialchars($message['text']); ?></span>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div style="text-align:center;">
                <p style="font-size:0.9rem;color:#5C4033;margin-bottom:0.75rem;">
                    Your admin account is ready. You can now log in to the management portal.
                </p>
                <a href="login.php" class="login-link"><i class="fas fa-lock" style="margin-right:0.4rem;"></i>Go to Login</a>
            </div>
        <?php else: ?>
            <form method="POST">
                <div class="form-group">
                    <label class="form-label" for="name">Full Name</label>
                    <input type="text" id="name" name="name" class="form-control"
                           value="<?php echo htmlspecialchars($_POST['name'] ?? 'Super Administrator'); ?>">
                </div>
                <div class="form-group">
                    <label class="form-label" for="email">Email Address *</label>
                    <input type="email" id="email" name="email" class="form-control"
                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="password">Password * (min. 8 chars)</label>
                    <input type="password" id="password" name="password" class="form-control"
                           minlength="8" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="confirm">Confirm Password *</label>
                    <input type="password" id="confirm" name="confirm" class="form-control"
                           minlength="8" required>
                </div>

                <div class="warning-box" style="margin-top:1rem;margin-bottom:0;">
                    <i class="fas fa-triangle-exclamation"></i>
                    <div>This will create or overwrite the Super Administrator account with the email above.</div>
                </div>

                <button type="submit" class="btn-setup"><i class="fas fa-floppy-disk" style="margin-right:0.4rem;"></i>Create Admin Account</button>
            </form>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
