<?php
/**
 * Emergency Admin Recovery Page — Lakbay Sining
 *
 * THREE ways to recover admin access (all on this one page):
 *   1. Latest reset link — click it, set a new password
 *   2. Generate a fresh reset link — without needing email
 *   3. Direct password reset form — bypass tokens entirely
 *
 * Protected by the RECOVERY_KEY constant in config/constants.php.
 * URL: /recover.php?key=YOUR_RECOVERY_KEY
 */
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/constants.php';

/* ── Access gate ── */
$key     = trim($_GET['key'] ?? '');
$granted = defined('RECOVERY_KEY') && hash_equals(RECOVERY_KEY, $key);

if (!$granted) {
    http_response_code(404);
    echo '<!DOCTYPE html><html><head><title>404 Not Found</title></head><body><h1>404 Not Found</h1></body></html>';
    exit;
}

/* ── DB + helpers ── */
$db      = getDB();
$message = null;
$msgType = 'success';

/* Auto-create password_resets table if missing */
try {
    $db->exec("CREATE TABLE IF NOT EXISTS tbl_password_resets (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        token VARCHAR(64) NOT NULL,
        expires_at DATETIME NOT NULL,
        used_at DATETIME NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (token), INDEX (user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
} catch (Exception $e) {}

/* ── Fetch all super admin accounts ── */
$admins = $db->query("SELECT user_id, full_name, email, status FROM tbl_users WHERE role = 'Super Administrator' ORDER BY user_id")->fetchAll();

/* ══ POST handlers ══════════════════════════════════════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    /* ── Generate fresh reset link ── */
    if ($action === 'generate_link') {
        $uid = (int)($_POST['user_id'] ?? 0);
        if ($uid > 0) {
            $db->prepare("DELETE FROM tbl_password_resets WHERE user_id = ? AND used_at IS NULL")->execute([$uid]);
            $token   = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+30 minutes'));
            $db->prepare("INSERT INTO tbl_password_resets (user_id, token, expires_at) VALUES (?,?,?)")
               ->execute([$uid, $token, $expires]);

            $link = BASE_URL . 'reset-password.php?token=' . $token;

            // Also write to storage log
            $storageDir = __DIR__ . '/storage';
            if (!is_dir($storageDir)) mkdir($storageDir, 0755, true);
            $row = $db->prepare("SELECT email FROM tbl_users WHERE user_id=?"); $row->execute([$uid]);
            $em  = $row->fetchColumn();
            @file_put_contents($storageDir . '/reset_pending.log',
                date('Y-m-d H:i:s') . ' | email:' . $em . ' | expires:' . $expires . ' | link:' . $link . "\n",
                FILE_APPEND | LOCK_EX
            );

            $message = 'LINK_GENERATED:' . $link;
        }
    }

    /* ── Direct password reset ── */
    if ($action === 'direct_reset') {
        $uid  = (int)($_POST['user_id']        ?? 0);
        $np   = trim($_POST['new_password']    ?? '');
        $cp   = trim($_POST['confirm_password']?? '');

        if ($uid <= 0) {
            $message = 'Please select an account.'; $msgType = 'error';
        } elseif (strlen($np) < 8) {
            $message = 'Password must be at least 8 characters.'; $msgType = 'error';
        } elseif ($np !== $cp) {
            $message = 'Passwords do not match.'; $msgType = 'error';
        } else {
            $hash = password_hash($np, PASSWORD_BCRYPT, ['cost' => 10]);
            $stmt = $db->prepare("UPDATE tbl_users SET password=?, status='Active' WHERE user_id=? AND role='Super Administrator'");
            if ($stmt->execute([$hash, $uid]) && $stmt->rowCount() > 0) {
                $message = 'PASSWORD_RESET_OK';
            } else {
                $message = 'Reset failed — account not found.'; $msgType = 'error';
            }
        }
    }
}

/* ── Parse latest reset links from log ── */
$logFile     = __DIR__ . '/storage/reset_pending.log';
$recentLinks = [];
if (file_exists($logFile)) {
    $lines = array_filter(array_reverse(file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES)));
    $seen  = [];
    foreach ($lines as $line) {
        if (preg_match('/email:(\S+)\s*\|\s*expires:(\S+\s\S+)\s*\|\s*link:(\S+)/', $line, $m)) {
            if (!isset($seen[$m[1]]) && count($recentLinks) < 5) {
                $seen[$m[1]] = true;
                $expired     = strtotime($m[2]) < time();
                $recentLinks[] = ['email' => $m[1], 'expires' => $m[2], 'link' => $m[3], 'expired' => $expired];
            }
        }
    }
}

/* ── Pending DB tokens ── */
$dbTokens = $db->query("
    SELECT r.token, r.expires_at, r.used_at, u.email, u.full_name
    FROM tbl_password_resets r
    JOIN tbl_users u ON u.user_id = r.user_id
    WHERE u.role = 'Super Administrator' AND r.used_at IS NULL AND r.expires_at > NOW()
    ORDER BY r.expires_at DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin Recovery — Lakbay Sining</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Segoe UI',system-ui,sans-serif;background:#1a0f0a;min-height:100vh;padding:2rem 1rem;color:#3d2b1f;}
.wrap{max-width:700px;margin:0 auto;}
.page-title{color:#C8A165;font-size:1.3rem;font-weight:800;margin-bottom:.25rem;display:flex;align-items:center;gap:.6rem;}
.page-sub{color:rgba(200,161,101,.6);font-size:.8rem;margin-bottom:2rem;}

.card{background:#fff;border-radius:14px;border:1px solid #e0d4c4;box-shadow:0 4px 20px rgba(0,0,0,.2);margin-bottom:1.5rem;overflow:hidden;}
.card-head{background:linear-gradient(135deg,#5C4033,#8B6045);color:#F5F1E8;padding:.85rem 1.3rem;display:flex;align-items:center;gap:.7rem;}
.card-head h3{margin:0;font-size:.88rem;font-weight:800;text-transform:uppercase;letter-spacing:.05em;}
.card-head .step-num{width:28px;height:28px;border-radius:50%;background:rgba(255,255,255,.2);display:flex;align-items:center;justify-content:center;font-weight:900;font-size:.9rem;flex-shrink:0;}
.card-body{padding:1.3rem;}

.msg{padding:.85rem 1rem;border-radius:9px;font-size:.85rem;font-weight:600;margin-bottom:1.2rem;display:flex;align-items:flex-start;gap:.6rem;line-height:1.5;}
.msg.success{background:#e8f8ef;border:1.5px solid #27ae60;color:#1a5c35;}
.msg.error  {background:#fff3f3;border:1.5px solid #e74c3c;color:#922b21;}
.msg.warning{background:#fff8e6;border:1.5px solid #f39c12;color:#7d4e00;}

.lbl{display:block;font-size:.72rem;font-weight:800;text-transform:uppercase;letter-spacing:.06em;color:#5C4033;margin-bottom:.35rem;}
.inp{width:100%;padding:.65rem .95rem;border:2px solid #d4b896;border-radius:8px;font-size:.88rem;color:#3d2b1f;outline:none;transition:border-color .2s;}
.inp:focus{border-color:#C8A165;}
.field{margin-bottom:1rem;}

.btn-gold{padding:.7rem 1.3rem;background:linear-gradient(135deg,#C8A165,#a07030);color:#fff;border:none;border-radius:9px;font-size:.88rem;font-weight:800;cursor:pointer;display:inline-flex;align-items:center;gap:.5rem;transition:opacity .18s;}
.btn-gold:hover{opacity:.9;}
.btn-green{padding:.7rem 1.3rem;background:#27ae60;color:#fff;border:none;border-radius:9px;font-size:.88rem;font-weight:800;cursor:pointer;display:inline-flex;align-items:center;gap:.5rem;transition:background .18s;}
.btn-green:hover{background:#1e8c4c;}
.btn-full{width:100%;justify-content:center;margin-top:.5rem;}

.link-box{background:#f0fff6;border:2px solid #27ae60;border-radius:10px;padding:.9rem 1.1rem;margin:1rem 0;}
.link-box a{color:#1a5c35;font-weight:700;font-size:.82rem;word-break:break-all;text-decoration:none;}
.link-box a:hover{text-decoration:underline;}
.link-meta{font-size:.72rem;color:#4a8a5a;margin-top:.3rem;}

.token-row{display:flex;align-items:center;gap:.75rem;padding:.7rem 0;border-bottom:1px solid #f0e4d0;}
.token-row:last-child{border-bottom:none;}
.token-email{font-weight:700;color:#3d2b1f;font-size:.85rem;}
.token-exp{font-size:.72rem;color:#8B6045;margin-top:.1rem;}

.badge-live{display:inline-flex;align-items:center;gap:.3rem;background:#27ae60;color:#fff;padding:.2rem .6rem;border-radius:12px;font-size:.68rem;font-weight:800;}
.badge-exp{display:inline-flex;align-items:center;gap:.3rem;background:#e74c3c;color:#fff;padding:.2rem .6rem;border-radius:12px;font-size:.68rem;font-weight:800;}

.pw-wrap{position:relative;}
.pw-wrap .inp{padding-right:2.8rem;}
.pw-eye{position:absolute;right:.8rem;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:#a08060;font-size:.88rem;padding:.2rem;}

.divider{height:1px;background:linear-gradient(to right,transparent,#e0c89a,transparent);margin:1.5rem 0;}

.success-screen{text-align:center;padding:2rem 1rem;}
.success-screen .icon{font-size:3.5rem;color:#27ae60;margin-bottom:.75rem;}
.success-screen h2{font-size:1.2rem;color:#3d2b1f;margin-bottom:.5rem;}
.success-screen p{color:#8B6045;font-size:.88rem;margin-bottom:1.5rem;}

.warn-box{background:#fff8e6;border:2px solid #f39c12;border-radius:10px;padding:.85rem 1.1rem;margin-bottom:1.5rem;font-size:.8rem;color:#7d4e00;display:flex;gap:.6rem;align-items:flex-start;line-height:1.5;}
.warn-box i{flex-shrink:0;margin-top:.1rem;}
</style>
</head>
<body>
<div class="wrap">

<div class="page-title"><i class="fas fa-shield-halved"></i> Admin Recovery — Lakbay Sining</div>
<div class="page-sub">Emergency access page · Protected by secret key · <strong style="color:#C8A165;"><?php echo htmlspecialchars(substr($key,0,6)); ?>…</strong></div>

<div class="warn-box">
    <i class="fas fa-triangle-exclamation"></i>
    <div><strong>Security reminder:</strong> This page bypasses normal login. Keep the URL with the secret key private. Once you're back in, you can change the key in <code>config/constants.php</code> → <code>RECOVERY_KEY</code>.</div>
</div>

<?php
/* ── Full-success screens ── */
if ($message === 'PASSWORD_RESET_OK'): ?>
<div class="card">
<div class="card-body">
<div class="success-screen">
    <div class="icon"><i class="fas fa-circle-check"></i></div>
    <h2>Password Reset Successfully!</h2>
    <p>Your new password is active. You can now log in to the admin portal.</p>
    <a href="login.php" class="btn-green btn-full" style="text-decoration:none;display:flex;align-items:center;justify-content:center;gap:.5rem;padding:.8rem 1.5rem;border-radius:9px;">
        <i class="fas fa-right-to-bracket"></i> Go to Login
    </a>
</div>
</div>
</div>
<?php else: ?>

<?php if ($message && str_starts_with($message, 'LINK_GENERATED:')): ?>
<?php $generatedLink = substr($message, 15); ?>
<div class="card">
<div class="card-body">
<div class="msg success"><i class="fas fa-circle-check" style="flex-shrink:0;font-size:1.1rem;margin-top:.05rem;"></i>
<span>Fresh reset link generated — valid for <strong>30 minutes</strong>. Click it to set a new password.</span></div>
<div class="link-box">
    <a href="<?php echo htmlspecialchars($generatedLink); ?>">
        <i class="fas fa-link" style="margin-right:.4rem;"></i><?php echo htmlspecialchars($generatedLink); ?>
    </a>
    <div class="link-meta"><i class="fas fa-clock" style="margin-right:.3rem;"></i>Expires in 30 minutes</div>
</div>
</div>
</div>
<?php elseif ($message && $msgType === 'error'): ?>
<div class="msg error"><i class="fas fa-circle-xmark" style="flex-shrink:0;font-size:1.1rem;"></i><span><?php echo htmlspecialchars($message); ?></span></div>
<?php endif; ?>

<!-- ══ STEP 1: Active Reset Links ══════════════════════════ -->
<div class="card">
<div class="card-head">
    <div class="step-num">1</div>
    <div>
        <h3>Active Reset Links</h3>
        <p style="font-size:.72rem;opacity:.75;margin:.1rem 0 0;">Click a link below to reset your password (valid 30 min)</p>
    </div>
</div>
<div class="card-body" style="padding:0;">

<?php if (!empty($dbTokens)): ?>
<?php foreach ($dbTokens as $tk): ?>
<div class="token-row" style="padding:.85rem 1.3rem;">
    <div style="flex:1;min-width:0;">
        <div class="token-email"><?php echo htmlspecialchars($tk['full_name']); ?> &lt;<?php echo htmlspecialchars($tk['email']); ?>&gt;</div>
        <div class="token-exp"><i class="fas fa-clock" style="margin-right:.3rem;"></i>Expires <?php echo htmlspecialchars($tk['expires_at']); ?></div>
    </div>
    <a href="reset-password.php?token=<?php echo htmlspecialchars($tk['token']); ?>"
       class="btn-green" style="text-decoration:none;padding:.5rem .9rem;font-size:.8rem;">
        <i class="fas fa-key"></i> Use This Link
    </a>
</div>
<?php endforeach; ?>
<?php elseif (!empty($recentLinks)): ?>
<div style="padding:1rem 1.3rem;color:#8B6045;font-size:.82rem;background:#fdf8f2;border-bottom:1px solid #f0e4d0;">
    <i class="fas fa-info-circle" style="margin-right:.4rem;color:#C8A165;"></i>
    No active DB tokens — showing links from server log (may be expired):
</div>
<?php foreach ($recentLinks as $rl): ?>
<div class="token-row" style="padding:.85rem 1.3rem;">
    <div style="flex:1;min-width:0;">
        <div class="token-email"><?php echo htmlspecialchars($rl['email']); ?></div>
        <div class="link-meta" style="margin-top:.2rem;word-break:break-all;">
            <a href="<?php echo htmlspecialchars($rl['link']); ?>" style="color:#1a5c35;font-size:.75rem;">
                <?php echo htmlspecialchars($rl['link']); ?>
            </a>
        </div>
        <div class="token-exp"><i class="fas fa-clock" style="margin-right:.3rem;"></i><?php echo $rl['expired'] ? '<span style="color:#e74c3c;">Expired</span>' : 'Expires ' . htmlspecialchars($rl['expires']); ?></div>
    </div>
    <?php if (!$rl['expired']): ?>
    <a href="<?php echo htmlspecialchars($rl['link']); ?>" class="btn-green" style="text-decoration:none;padding:.5rem .9rem;font-size:.8rem;">
        <i class="fas fa-key"></i> Use
    </a>
    <?php else: ?>
    <span class="badge-exp">Expired</span>
    <?php endif; ?>
</div>
<?php endforeach; ?>
<?php else: ?>
<div style="padding:2rem;text-align:center;color:#a08060;">
    <i class="fas fa-inbox" style="font-size:2rem;opacity:.3;display:block;margin-bottom:.5rem;"></i>
    No active reset links. Use Step 2 to generate one, or Step 3 to reset directly.
</div>
<?php endif; ?>
</div>
</div>

<!-- ══ STEP 2: Generate Fresh Link ═════════════════════════ -->
<div class="card">
<div class="card-head">
    <div class="step-num">2</div>
    <div>
        <h3>Generate a Fresh Reset Link</h3>
        <p style="font-size:.72rem;opacity:.75;margin:.1rem 0 0;">No email needed — generates a reset link instantly</p>
    </div>
</div>
<div class="card-body">
<?php if (empty($admins)): ?>
<p style="color:#e74c3c;font-size:.85rem;">No Super Administrator accounts found in the database.</p>
<?php else: ?>
<form method="POST">
    <input type="hidden" name="action" value="generate_link">
    <div class="field">
        <label class="lbl" for="gen_uid">Select Admin Account</label>
        <select class="inp" name="user_id" id="gen_uid" required>
            <option value="">— choose account —</option>
            <?php foreach ($admins as $a): ?>
            <option value="<?php echo $a['user_id']; ?>"><?php echo htmlspecialchars($a['full_name']); ?> (<?php echo htmlspecialchars($a['email']); ?>)</option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="btn-gold btn-full"><i class="fas fa-rotate"></i> Generate Reset Link</button>
</form>
<?php endif; ?>
</div>
</div>

<!-- ══ STEP 3: Direct Password Reset ════════════════════════ -->
<div class="card">
<div class="card-head">
    <div class="step-num">3</div>
    <div>
        <h3>Direct Password Reset</h3>
        <p style="font-size:.72rem;opacity:.75;margin:.1rem 0 0;">Set a new password immediately — no token, no email</p>
    </div>
</div>
<div class="card-body">
<?php if (empty($admins)): ?>
<p style="color:#e74c3c;font-size:.85rem;">No Super Administrator accounts found in the database.</p>
<?php else: ?>
<form method="POST" id="directForm">
    <input type="hidden" name="action" value="direct_reset">
    <div class="field">
        <label class="lbl" for="dr_uid">Select Admin Account</label>
        <select class="inp" name="user_id" id="dr_uid" required>
            <option value="">— choose account —</option>
            <?php foreach ($admins as $a): ?>
            <option value="<?php echo $a['user_id']; ?>"><?php echo htmlspecialchars($a['full_name']); ?> (<?php echo htmlspecialchars($a['email']); ?>)</option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label class="lbl" for="new_password">New Password <span style="font-weight:400;text-transform:none;letter-spacing:0;">(min. 8 characters)</span></label>
        <div class="pw-wrap">
            <input type="password" class="inp" name="new_password" id="new_password" required minlength="8" placeholder="Enter new password">
            <button type="button" class="pw-eye" onclick="togglePw('new_password')">👁</button>
        </div>
    </div>
    <div class="field">
        <label class="lbl" for="confirm_password">Confirm Password</label>
        <div class="pw-wrap">
            <input type="password" class="inp" name="confirm_password" id="confirm_password" required minlength="8" placeholder="Repeat new password">
            <button type="button" class="pw-eye" onclick="togglePw('confirm_password')">👁</button>
        </div>
    </div>
    <button type="submit" class="btn-green btn-full"><i class="fas fa-lock-open"></i> Reset Password Now</button>
</form>
<?php endif; ?>
</div>
</div>

<div style="text-align:center;margin-top:1rem;">
    <a href="login.php" style="color:rgba(200,161,101,.7);font-size:.78rem;text-decoration:none;">
        <i class="fas fa-arrow-left" style="margin-right:.3rem;"></i>Back to Login
    </a>
</div>

<?php endif; ?>
</div><!-- /wrap -->

<script>
function togglePw(id) {
    var el = document.getElementById(id);
    el.type = el.type === 'password' ? 'text' : 'password';
}
var df = document.getElementById('directForm');
if (df) {
    df.addEventListener('submit', function(e) {
        var np = document.getElementById('new_password').value;
        var cp = document.getElementById('confirm_password').value;
        if (np !== cp) { e.preventDefault(); alert('Passwords do not match!'); }
    });
}
</script>
</body>
</html>
