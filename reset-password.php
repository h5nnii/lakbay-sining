<?php
/**
 * Reset Password — Super Admin (Lakbay Sining Cultural Art Hub)
 * GET  ?token=xxx  → show new password form
 * POST ?token=xxx  → validate token, update password
 */
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/constants.php';

$token = trim($_GET['token'] ?? '');
$error   = null;
$success = null;
$validToken = false;
$userId  = null;

if (empty($token) || strlen($token) !== 64) {
    $error = 'This reset link is invalid or has expired.';
} else {
    try {
        $db   = getDB();
        $stmt = $db->prepare("
            SELECT r.id, r.user_id, r.expires_at, r.used_at
            FROM tbl_password_resets r
            JOIN tbl_users u ON u.user_id = r.user_id
            WHERE r.token = ?
              AND u.role   = 'Super Administrator'
              AND u.status = 'Active'
            LIMIT 1
        ");
        $stmt->execute([$token]);
        $row = $stmt->fetch();

        if (!$row) {
            $error = 'This reset link is invalid or has already been used.';
        } elseif ($row['used_at'] !== null) {
            $error = 'This reset link has already been used. Please request a new one.';
        } elseif (strtotime($row['expires_at']) < time()) {
            $error = 'This reset link has expired (links are valid for 1 hour). Please <a href="forgot-password.php">request a new one</a>.';
        } else {
            $validToken = true;
            $userId     = $row['user_id'];
            $resetId    = $row['id'];
        }
    } catch (Exception $e) {
        $error = 'Something went wrong. Please try again.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $validToken) {
    $newPassword     = $_POST['new_password']     ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (strlen($newPassword) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } else {
        try {
            $db = getDB();

            // Update password
            $hashed = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 10]);
            $db->prepare("UPDATE tbl_users SET password = ? WHERE user_id = ?")->execute([$hashed, $userId]);

            // Mark token as used
            $db->prepare("UPDATE tbl_password_resets SET used_at = NOW() WHERE id = ?")->execute([$resetId]);

            // Redirect to login with success message
            header('Location: login.php?msg=password_reset');
            exit;
        } catch (Exception $e) {
            $error = 'Failed to update password. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password &mdash; Lakbay Sining Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous">
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;600;700&family=Dancing+Script:wght@600;700&family=Lato:wght@300;400;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body { min-height:100vh; font-family:'Lato',sans-serif; display:flex; flex-direction:column; align-items:center; padding:1.5rem; position:relative; overflow-x:hidden; }
        body::before, body::after { content:''; flex:1 0 0; }
        .bg-image { position:fixed; top:0; right:0; bottom:0; left:0; background:url('assets/images/login-bg.jpg') center/cover no-repeat; z-index:0; }
        .bg-image::after { content:''; position:absolute; top:0; right:0; bottom:0; left:0; background:rgba(30,15,8,0.45); }
        .bg-fallback { position:fixed; top:0; right:0; bottom:0; left:0; z-index:0; background:linear-gradient(160deg,#1a0f0a 0%,#3D2B1F 40%,#5C4033 70%,#7A5C4A 100%); }
        .login-card { position:relative; z-index:10; width:min(440px,100%); background:rgba(255,255,255,0.90); backdrop-filter:blur(24px); -webkit-backdrop-filter:blur(24px); border-radius:1.75rem; padding:2.75rem 2.5rem 2rem; box-shadow:0 25px 80px rgba(0,0,0,0.45),0 0 0 1px rgba(255,255,255,0.3); overflow:hidden; }
        .deco { position:absolute; opacity:0.12; pointer-events:none; }
        .deco-tr { top:-10px; right:-10px; }
        .deco-bl { bottom:-10px; left:-10px; transform:rotate(180deg); }
        .card-logo { display:flex; justify-content:center; margin-bottom:1rem; }
        .logo-placeholder { width:80px; height:80px; border-radius:50%; background:linear-gradient(135deg,#5C4033,#C8A165); display:flex; align-items:center; justify-content:center; font-size:2rem; color:#fff; box-shadow:0 4px 20px rgba(0,0,0,0.2); }
        .card-logo img { width:80px; height:80px; border-radius:50%; object-fit:cover; border:3px solid rgba(160,120,66,0.4); }
        .card-title { font-family:'Dancing Script',cursive; font-size:clamp(1.5rem,4vw,1.9rem); font-weight:700; color:#3D2B1F; text-align:center; line-height:1.2; margin-bottom:0.3rem; }
        .card-subtitle { font-family:'Cinzel',serif; font-size:0.72rem; letter-spacing:0.18em; text-transform:uppercase; color:#9A7E6B; text-align:center; margin-bottom:1.6rem; }
        .alert { display:flex; gap:0.6rem; align-items:flex-start; padding:0.75rem 1rem; border-radius:0.6rem; font-size:0.83rem; margin-bottom:1.25rem; }
        .alert.error   { background:#FEE2E2; color:#991B1B; border:1px solid #FECACA; }
        .alert.success { background:#DCFCE7; color:#166534; border:1px solid #BBF7D0; }
        .field-group { margin-bottom:1rem; }
        .field-label { display:block; font-size:0.7rem; font-weight:700; letter-spacing:0.1em; text-transform:uppercase; color:#7A5C4A; margin-bottom:0.4rem; }
        .input-wrap { position:relative; }
        .input-ico { position:absolute; left:1rem; top:50%; transform:translateY(-50%); color:#A07842; font-size:0.82rem; pointer-events:none; }
        .field-input { width:100%; padding:0.78rem 1rem 0.78rem 2.6rem; border:1.5px solid rgba(160,120,66,0.25); border-radius:0.65rem; background:rgba(255,255,255,0.7); color:#3D2B1F; font-size:0.92rem; font-family:'Lato',sans-serif; outline:none; transition:border-color 0.2s,box-shadow 0.2s,background 0.2s; }
        .field-input:focus { border-color:#C8A165; background:#fff; box-shadow:0 0 0 3px rgba(200,161,101,0.18); }
        .field-input::placeholder { color:#B8A090; }
        .pw-input { padding-right:3rem; }
        .pw-toggle { position:absolute; right:0.9rem; top:50%; transform:translateY(-50%); background:none; border:none; color:#B8A090; cursor:pointer; font-size:0.9rem; padding:0; line-height:1; transition:color 0.2s; }
        .pw-toggle:hover { color:#7A5C4A; }
        .strength-bar { height:4px; border-radius:2px; margin-top:0.5rem; background:#E5E7EB; overflow:hidden; }
        .strength-fill { height:100%; border-radius:2px; transition:width 0.3s,background 0.3s; width:0; }
        .strength-hint { font-size:0.72rem; color:#9A7E6B; margin-top:0.3rem; }
        .btn-submit { width:100%; padding:0.9rem; background:linear-gradient(135deg,#7A5C4A,#A07842); color:#fff; border:none; border-radius:0.65rem; font-family:'Cinzel',serif; font-size:0.9rem; font-weight:700; letter-spacing:0.18em; cursor:pointer; transition:opacity 0.2s,transform 0.15s,box-shadow 0.2s; box-shadow:0 4px 15px rgba(92,64,51,0.35); margin-top:0.5rem; }
        .btn-submit:hover  { opacity:0.92; transform:translateY(-1px); box-shadow:0 6px 20px rgba(92,64,51,0.45); }
        .btn-submit:active { transform:translateY(0); }
        .card-brush { text-align:center; margin-top:1.5rem; color:rgba(160,120,66,0.4); font-size:1.4rem; }
        .card-links { position:relative; z-index:10; display:flex; gap:1.25rem; justify-content:center; margin-top:1.1rem; flex-wrap:wrap; }
        .card-links a { color:rgba(245,241,232,0.75); font-size:0.78rem; text-decoration:none; display:flex; align-items:center; gap:0.3rem; transition:color 0.2s; }
        .card-links a:hover { color:#E8C98A; }
        .page-footer { position:relative; z-index:10; margin-top:1.5rem; color:rgba(245,241,232,0.45); font-size:0.72rem; text-align:center; }
        @media (max-width:480px) { .login-card { padding:2rem 1.5rem 1.5rem; border-radius:1.25rem; } }
    </style>
</head>
<body>

<?php if (file_exists(__DIR__ . '/assets/images/login-bg.jpg')): ?>
    <div class="bg-image"></div>
<?php else: ?>
    <div class="bg-fallback"></div>
<?php endif; ?>

<div class="login-card">
    <svg class="deco deco-tr" width="120" height="120" viewBox="0 0 120 120" fill="none">
        <rect x="20" y="0"  width="8" height="80" rx="4" fill="#5C4033"/>
        <rect x="40" y="0"  width="8" height="60" rx="4" fill="#5C4033"/>
        <rect x="60" y="0"  width="8" height="80" rx="4" fill="#5C4033"/>
        <rect x="80" y="0"  width="8" height="60" rx="4" fill="#5C4033"/>
        <rect x="100" y="0" width="8" height="80" rx="4" fill="#5C4033"/>
        <rect x="0"  y="20" width="80" height="8" rx="4" fill="#C8A165"/>
        <rect x="0"  y="40" width="60" height="8" rx="4" fill="#C8A165"/>
        <rect x="0"  y="60" width="80" height="8" rx="4" fill="#C8A165"/>
        <rect x="0"  y="80" width="60" height="8" rx="4" fill="#C8A165"/>
    </svg>
    <svg class="deco deco-bl" width="120" height="120" viewBox="0 0 120 120" fill="none">
        <rect x="20" y="0"  width="8" height="80" rx="4" fill="#5C4033"/>
        <rect x="40" y="0"  width="8" height="60" rx="4" fill="#5C4033"/>
        <rect x="60" y="0"  width="8" height="80" rx="4" fill="#5C4033"/>
        <rect x="80" y="0"  width="8" height="60" rx="4" fill="#5C4033"/>
        <rect x="100" y="0" width="8" height="80" rx="4" fill="#5C4033"/>
        <rect x="0"  y="20" width="80" height="8" rx="4" fill="#C8A165"/>
        <rect x="0"  y="40" width="60" height="8" rx="4" fill="#C8A165"/>
        <rect x="0"  y="60" width="80" height="8" rx="4" fill="#C8A165"/>
        <rect x="0"  y="80" width="60" height="8" rx="4" fill="#C8A165"/>
    </svg>

    <div class="card-logo">
        <?php if (file_exists(__DIR__ . '/assets/images/logo.png')): ?>
            <img src="assets/images/logo.png" alt="Lakbay Sining Logo">
        <?php else: ?>
            <div class="logo-placeholder"><i class="fas fa-lock-open"></i></div>
        <?php endif; ?>
    </div>

    <h1 class="card-title">Lakbay Sining Cultural Art Hub</h1>
    <p class="card-subtitle">Set New Password</p>

    <?php if ($error): ?>
        <div class="alert error"><i class="fas fa-circle-exclamation"></i> <span><?php echo htmlspecialchars($error); ?></span></div>
        <?php if (!$validToken): ?>
            <div style="text-align:center;margin-top:0.5rem;">
                <a href="forgot-password.php" style="color:#A07842;font-size:0.85rem;text-decoration:none;">
                    <i class="fas fa-redo" style="margin-right:0.3rem;"></i>Request a new reset link
                </a>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ($validToken && !$error): ?>
    <form method="POST" action="reset-password.php?token=<?php echo htmlspecialchars($token); ?>" novalidate>
        <div class="field-group">
            <label class="field-label" for="new_password">New Password</label>
            <div class="input-wrap">
                <i class="fas fa-lock input-ico"></i>
                <input type="password" id="new_password" name="new_password"
                       class="field-input pw-input"
                       placeholder="At least 8 characters"
                       autocomplete="new-password" required>
                <button type="button" class="pw-toggle" id="pwToggle1" aria-label="Show/hide password">
                    <i class="fas fa-eye-slash" id="pwIcon1"></i>
                </button>
            </div>
            <div class="strength-bar"><div class="strength-fill" id="strengthFill"></div></div>
            <div class="strength-hint" id="strengthHint"></div>
        </div>

        <div class="field-group">
            <label class="field-label" for="confirm_password">Confirm Password</label>
            <div class="input-wrap">
                <i class="fas fa-lock input-ico"></i>
                <input type="password" id="confirm_password" name="confirm_password"
                       class="field-input pw-input"
                       placeholder="Repeat new password"
                       autocomplete="new-password" required>
                <button type="button" class="pw-toggle" id="pwToggle2" aria-label="Show/hide password">
                    <i class="fas fa-eye-slash" id="pwIcon2"></i>
                </button>
            </div>
            <div class="strength-hint" id="matchHint"></div>
        </div>

        <button type="submit" class="btn-submit">SAVE NEW PASSWORD</button>
    </form>
    <?php endif; ?>

    <div class="card-brush"><i class="fas fa-paintbrush"></i></div>
</div>

<div class="card-links">
    <a href="login.php"><i class="fas fa-arrow-left"></i> Back to Login</a>
</div>

<div class="page-footer">
    &copy; <?php echo date('Y'); ?> Lakbay Sining Cultural Art Hub &bull; Empowering Local Artists Through Digital Innovation
</div>

<script>
(function(){
    // Eye toggles
    function wire(btnId, inputId, iconId) {
        var btn = document.getElementById(btnId);
        if (!btn) return;
        btn.addEventListener('click', function(){
            var inp  = document.getElementById(inputId);
            var icon = document.getElementById(iconId);
            var hide = inp.type === 'password';
            inp.type = hide ? 'text' : 'password';
            icon.className = hide ? 'fas fa-eye' : 'fas fa-eye-slash';
        });
    }
    wire('pwToggle1','new_password','pwIcon1');
    wire('pwToggle2','confirm_password','pwIcon2');

    // Password strength
    var pwInput   = document.getElementById('new_password');
    var cfmInput  = document.getElementById('confirm_password');
    var fill      = document.getElementById('strengthFill');
    var hint      = document.getElementById('strengthHint');
    var matchHint = document.getElementById('matchHint');
    if (!pwInput) return;

    function checkStrength(pw) {
        var score = 0;
        if (pw.length >= 8)  score++;
        if (pw.length >= 12) score++;
        if (/[A-Z]/.test(pw) && /[a-z]/.test(pw)) score++;
        if (/[0-9]/.test(pw))  score++;
        if (/[^A-Za-z0-9]/.test(pw)) score++;
        return score;
    }

    pwInput.addEventListener('input', function(){
        var pw = this.value;
        var score = checkStrength(pw);
        var pct   = Math.min(100, score * 20) + '%';
        var color = ['#EF4444','#F97316','#EAB308','#22C55E','#16A34A'][Math.min(4, score - 1)] || '#E5E7EB';
        var label = ['','Weak','Fair','Good','Strong','Very Strong'][score] || '';
        fill.style.width     = pw.length ? pct : '0';
        fill.style.background = color;
        hint.textContent     = pw.length ? label : '';
        checkMatch();
    });

    cfmInput.addEventListener('input', checkMatch);

    function checkMatch() {
        if (!cfmInput.value) { matchHint.textContent = ''; return; }
        if (pwInput.value === cfmInput.value) {
            matchHint.style.color = '#22C55E';
            matchHint.textContent = 'Passwords match';
        } else {
            matchHint.style.color = '#EF4444';
            matchHint.textContent = 'Passwords do not match';
        }
    }
})();
</script>
</body>
</html>
