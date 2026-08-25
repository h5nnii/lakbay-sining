<?php
/**
 * ONE-TIME Super Admin Password Reset
 * ⚠️  DELETE THIS FILE immediately after use!
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/constants.php';

$db      = getDB();
$message = null;
$msgType = 'info';
$admins  = [];

// Fetch all Super Administrator accounts
try {
    $admins = $db->query("SELECT user_id, full_name, email, status FROM tbl_users WHERE role = 'Super Administrator' ORDER BY user_id")->fetchAll();
} catch (Exception $e) {
    $message = 'Database error: ' . $e->getMessage();
    $msgType = 'error';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId   = (int)($_POST['user_id']   ?? 0);
    $newPass  = trim($_POST['new_password']  ?? '');
    $confirm  = trim($_POST['confirm_password'] ?? '');

    if (!$userId) {
        $message = 'Please select an account.';
        $msgType = 'error';
    } elseif (strlen($newPass) < 8) {
        $message = 'Password must be at least 8 characters.';
        $msgType = 'error';
    } elseif ($newPass !== $confirm) {
        $message = 'Passwords do not match.';
        $msgType = 'error';
    } else {
        $hash = password_hash($newPass, PASSWORD_BCRYPT, ['cost' => 10]);
        $stmt = $db->prepare("UPDATE tbl_users SET password = ?, status = 'Active' WHERE user_id = ? AND role = 'Super Administrator'");
        if ($stmt->execute([$hash, $userId]) && $stmt->rowCount() > 0) {
            $message = '✅ Password reset successfully! You can now <a href="login.php" style="color:#166534;font-weight:700;text-decoration:underline;">log in</a>. <strong>Delete this file now.</strong>';
            $msgType = 'success';
        } else {
            $message = 'Reset failed — account not found or not a Super Administrator.';
            $msgType = 'error';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin Password Reset — Lakbay Sining</title>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{min-height:100vh;display:flex;align-items:center;justify-content:center;background:#2C1810;font-family:'Segoe UI',sans-serif;padding:1.5rem;}
.card{background:#fff;border-radius:16px;padding:2.2rem 2.4rem;width:min(480px,100%);box-shadow:0 20px 60px rgba(0,0,0,.4);}
.warn-banner{background:#FEF3C7;border:1.5px solid #F59E0B;border-radius:9px;padding:.85rem 1rem;margin-bottom:1.5rem;font-size:.82rem;color:#92400E;display:flex;gap:.6rem;align-items:flex-start;line-height:1.5;}
.warn-banner strong{display:block;margin-bottom:.2rem;font-size:.85rem;}
h1{font-size:1.1rem;font-weight:800;color:#3D2B1F;margin-bottom:.2rem;}
.sub{font-size:.78rem;color:#8B6045;margin-bottom:1.5rem;}
.field{margin-bottom:1rem;}
.field label{display:block;font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#5C4033;margin-bottom:.35rem;}
.field select,.field input[type=password]{width:100%;padding:.65rem .9rem;border:1.5px solid rgba(200,161,101,.45);border-radius:8px;font-size:.88rem;color:#3D2B1F;background:#fff;outline:none;transition:border-color .2s;}
.field select:focus,.field input:focus{border-color:#C8A165;box-shadow:0 0 0 3px rgba(200,161,101,.18);}
.btn{width:100%;padding:.8rem;background:linear-gradient(135deg,#7A5C4A,#A07842);color:#fff;border:none;border-radius:9px;font-size:.9rem;font-weight:700;letter-spacing:.1em;cursor:pointer;transition:opacity .2s;}
.btn:hover{opacity:.9;}
.msg{padding:.8rem 1rem;border-radius:8px;font-size:.83rem;margin-bottom:1.2rem;line-height:1.5;}
.msg-success{background:#DCFCE7;color:#166534;border:1px solid #BBF7D0;}
.msg-error{background:#FEE2E2;color:#991B1B;border:1px solid #FECACA;}
.msg-info{background:#EFF6FF;color:#1D4ED8;border:1px solid #BFDBFE;}
.no-admin{text-align:center;color:#8B6045;font-size:.85rem;padding:1rem 0;}
.pw-wrap{position:relative;}
.pw-wrap input{padding-right:2.8rem;}
.pw-eye{position:absolute;right:.8rem;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:#a08060;font-size:.88rem;padding:.2rem;}
</style>
</head>
<body>
<div class="card">

    <div class="warn-banner">
        ⚠️ <div>
            <strong>Security Warning</strong>
            This file bypasses normal authentication. Delete it from your server immediately after resetting your password.
        </div>
    </div>

    <h1>🔑 Super Admin Password Reset</h1>
    <p class="sub">Lakbay Sining Cultural Art Hub</p>

    <?php if ($message): ?>
    <div class="msg msg-<?php echo $msgType; ?>"><?php echo $message; ?></div>
    <?php endif; ?>

    <?php if (empty($admins)): ?>
    <div class="no-admin">No Super Administrator accounts found in the database.</div>
    <?php else: ?>

    <form method="POST" id="resetForm">
        <div class="field">
            <label for="user_id">Select Account</label>
            <select name="user_id" id="user_id" required>
                <option value="">— Choose admin account —</option>
                <?php foreach ($admins as $a): ?>
                <option value="<?php echo $a['user_id']; ?>" <?php echo (isset($_POST['user_id']) && $_POST['user_id'] == $a['user_id']) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($a['full_name']); ?> (<?php echo htmlspecialchars($a['email']); ?>)
                    <?php echo $a['status'] !== 'Active' ? ' — ' . $a['status'] : ''; ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="field">
            <label for="new_password">New Password <span style="color:#999;font-weight:400;">(min. 8 characters)</span></label>
            <div class="pw-wrap">
                <input type="password" name="new_password" id="new_password" required minlength="8" placeholder="Enter new password">
                <button type="button" class="pw-eye" onclick="togglePw('new_password','eye1')" id="eye1">👁</button>
            </div>
        </div>

        <div class="field">
            <label for="confirm_password">Confirm Password</label>
            <div class="pw-wrap">
                <input type="password" name="confirm_password" id="confirm_password" required minlength="8" placeholder="Repeat new password">
                <button type="button" class="pw-eye" onclick="togglePw('confirm_password','eye2')" id="eye2">👁</button>
            </div>
        </div>

        <button type="submit" class="btn">RESET PASSWORD</button>
    </form>
    <?php endif; ?>

</div>

<script>
function togglePw(id, btnId) {
    var inp = document.getElementById(id);
    inp.type = inp.type === 'password' ? 'text' : 'password';
}
document.getElementById('resetForm') && document.getElementById('resetForm').addEventListener('submit', function(e){
    var np = document.getElementById('new_password').value;
    var cp = document.getElementById('confirm_password').value;
    if (np !== cp) { e.preventDefault(); alert('Passwords do not match!'); }
});
</script>
</body>
</html>
