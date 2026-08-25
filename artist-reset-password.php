<?php
/**
 * Artist Reset Password — Lakbay Sining Cultural Art Hub
 * Validates reset token (Artist role only), accepts new password, hashes + saves it.
 */
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/constants.php';

try { $db = getDB(); } catch (Exception $e) { die('Database error.'); }

$token    = trim($_GET['token'] ?? '');
$tokenErr = null;
$done     = false;
$errors   = [];
$user     = null;

// ── Validate token ────────────────────────────────────────────────────────────
if (empty($token)) {
    $tokenErr = 'missing';
} else {
    $stmt = $db->prepare("
        SELECT pr.id AS reset_id, pr.user_id, pr.expires_at, pr.used_at,
               u.email, u.full_name, u.role
        FROM tbl_password_resets pr
        JOIN tbl_users u ON u.user_id = pr.user_id
        WHERE pr.token = ?
        LIMIT 1
    ");
    $stmt->execute([$token]);
    $row = $stmt->fetch();

    if (!$row) {
        $tokenErr = 'invalid';
    } elseif ($row['used_at'] !== null) {
        $tokenErr = 'used';
    } elseif (strtotime($row['expires_at']) < time()) {
        $tokenErr = 'expired';
    } elseif ($row['role'] !== 'Artist') {
        // Token belongs to a non-Artist account — silently show as invalid
        $tokenErr = 'invalid';
    } else {
        $user = $row;
    }
}

// ── POST handler: save new password ──────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user) {
    $password  = $_POST['password']  ?? '';
    $password2 = $_POST['password2'] ?? '';

    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    }
    if ($password !== $password2) {
        $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        try {
            $hash = password_hash($password, PASSWORD_BCRYPT);

            // Update password
            $db->prepare("UPDATE tbl_users SET password = ? WHERE user_id = ?")
               ->execute([$hash, $user['user_id']]);

            // Mark token as used
            $db->prepare("UPDATE tbl_password_resets SET used_at = NOW() WHERE id = ?")
               ->execute([$user['reset_id']]);

            // Invalidate all other unused tokens for this user
            $db->prepare("UPDATE tbl_password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL AND id != ?")
               ->execute([$user['user_id'], $user['reset_id']]);

            $done = true;
        } catch (Exception $e) {
            $errors[] = 'Something went wrong. Please try again.';
        }
    }
}

// ── Redirect after success (allow rendering first) ───────────────────────────
if ($done) {
    header('refresh: 3; url=' . BASE_URL . 'artist-login.php?msg=password_reset');
}

// ── Password strength JS score (computed client-side) ────────────────────────
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password &mdash; Artist Portal &mdash; Lakbay Sining</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous">
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;600;700&family=Dancing+Script:wght@600;700&family=Lato:wght@300;400;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            min-height: 100vh; font-family: 'Lato', sans-serif;
            display: flex; flex-direction: column; align-items: center;
            padding: 1.5rem; position: relative; overflow-x: hidden;
        }
        body::before, body::after { content: ''; flex: 1 0 0; }
        .bg-image { position: fixed; top: 0; right: 0; bottom: 0; left: 0; background: url('assets/images/artist-bg.jpg') center/cover no-repeat; z-index: 0; }
        .bg-image::after { content: ''; position: absolute; top: 0; right: 0; bottom: 0; left: 0; background: rgba(40,20,10,0.40); }
        .bg-fallback {
            position: fixed; top: 0; right: 0; bottom: 0; left: 0; z-index: 0;
            background: radial-gradient(ellipse at 20% 50%, rgba(180,100,40,0.35) 0%, transparent 60%),
                        linear-gradient(160deg,#2A1508 0%,#5C3018 30%,#8B5A2B 60%,#C4822A 100%);
        }
        .login-card {
            position: relative; z-index: 10; width: min(460px,100%);
            background: rgba(255,252,248,0.92); backdrop-filter: blur(24px); -webkit-backdrop-filter: blur(24px);
            border-radius: 1.75rem; padding: 2.75rem 2.5rem 2rem;
            box-shadow: 0 25px 80px rgba(0,0,0,0.4), 0 0 0 1px rgba(255,255,255,0.3);
        }
        .deco { position: absolute; opacity: 0.12; pointer-events: none; }
        .deco-tr { top:-10px; right:-10px; }
        .deco-bl { bottom:-10px; left:-10px; transform:rotate(180deg); }
        .card-logo { display:flex; justify-content:center; margin-bottom:1rem; }
        .card-logo img { width:72px; height:72px; border-radius:50%; object-fit:cover; border:3px solid rgba(160,100,50,0.4); }
        .logo-placeholder { width:72px; height:72px; border-radius:50%; background:linear-gradient(135deg,#8B5A2B,#C4822A); display:flex; align-items:center; justify-content:center; font-size:1.8rem; color:#fff; }
        .card-title { font-family:'Dancing Script',cursive; font-size:clamp(1.5rem,4vw,1.9rem); font-weight:700; color:#3D2B1F; text-align:center; margin-bottom:0.25rem; }
        .card-subtitle { font-family:'Cinzel',serif; font-size:0.75rem; letter-spacing:0.18em; text-transform:uppercase; color:#8B5A2B; text-align:center; margin-bottom:1rem; }
        .greet { text-align:center; font-size:0.85rem; color:#5C4033; margin-bottom:1.25rem; }
        .greet strong { color:#3D2B1F; }
        .alert { display:flex; gap:0.6rem; align-items:flex-start; padding:0.78rem 1rem; border-radius:0.65rem; font-size:0.83rem; margin-bottom:1.25rem; line-height:1.45; }
        .alert.error    { background:#FEE2E2; color:#991B1B; border:1px solid #FECACA; }
        .alert.success  { background:#DCFCE7; color:#166534; border:1px solid #BBF7D0; }
        .alert.warn     { background:#FEF3C7; color:#92400E; border:1px solid #FDE68A; }
        .alert ul { margin:0.3rem 0 0 0.8rem; }
        .field-group { margin-bottom:1.1rem; }
        .field-label { display:block; font-size:0.7rem; font-weight:700; letter-spacing:0.1em; text-transform:uppercase; color:#8B5A2B; margin-bottom:0.4rem; }
        .input-wrap { position:relative; }
        .input-ico { position:absolute; left:1rem; top:50%; transform:translateY(-50%); color:#C4822A; font-size:0.82rem; pointer-events:none; }
        .toggle-pw { position:absolute; right:0.9rem; top:50%; transform:translateY(-50%); color:#9A7E6B; background:none; border:none; cursor:pointer; font-size:0.9rem; padding:0.25rem; }
        .toggle-pw:hover { color:#8B5A2B; }
        .field-input { width:100%; padding:0.82rem 2.8rem 0.82rem 2.6rem; border:1.5px solid rgba(180,100,40,0.28); border-radius:0.65rem; background:rgba(255,255,255,0.75); color:#3D2B1F; font-size:0.92rem; font-family:'Lato',sans-serif; outline:none; transition:border-color 0.22s,box-shadow 0.22s,background 0.22s; }
        .field-input:focus { border-color:#C4822A; background:#fff; box-shadow:0 0 0 3px rgba(196,130,42,0.18); }
        .field-input.is-invalid { border-color:#EF4444!important; box-shadow:0 0 0 3px rgba(239,68,68,0.15)!important; }
        .field-input::placeholder { color:#C0A080; font-style:italic; }
        /* Strength bar */
        .pw-strength { margin-top:0.5rem; }
        .pw-strength-bar { height:4px; border-radius:2px; background:#EDE8DC; overflow:hidden; }
        .pw-strength-fill { height:100%; width:0; border-radius:2px; transition:width 0.3s,background 0.3s; }
        .pw-strength-label { font-size:0.7rem; color:#9A7E6B; margin-top:0.3rem; }
        .strength-0 { background:#E5E7EB; width:0; }
        .strength-1 { background:#EF4444; width:25%; }
        .strength-2 { background:#F59E0B; width:50%; }
        .strength-3 { background:#10B981; width:75%; }
        .strength-4 { background:#059669; width:100%; }
        /* Checklist */
        .pw-rules { list-style:none; margin-top:0.6rem; display:flex; flex-direction:column; gap:0.2rem; }
        .pw-rules li { font-size:0.72rem; color:#9A7E6B; display:flex; align-items:center; gap:0.4rem; transition:color 0.2s; }
        .pw-rules li.pass { color:#059669; }
        .pw-rules li i { width:12px; }
        .pw-match-ok { font-size:0.72rem; color:#059669; margin-top:0.3rem; display:none; }
        .pw-match-ok.show { display:block; }
        .btn-submit { width:100%; padding:0.9rem; background:linear-gradient(135deg,#8B5A2B,#C4822A); color:#fff; border:none; border-radius:0.65rem; font-family:'Cinzel',serif; font-size:0.9rem; font-weight:700; letter-spacing:0.18em; cursor:pointer; transition:opacity 0.2s,transform 0.15s,box-shadow 0.2s; box-shadow:0 4px 15px rgba(139,90,43,0.4); display:flex; align-items:center; justify-content:center; gap:0.6rem; }
        .btn-submit:hover:not(:disabled) { opacity:0.92; transform:translateY(-1px); }
        .btn-submit:disabled { opacity:0.65; cursor:not-allowed; }
        .spinner { width:16px; height:16px; border:2px solid rgba(255,255,255,0.4); border-top-color:#fff; border-radius:50%; animation:spin 0.7s linear infinite; display:none; }
        @keyframes spin { to { transform:rotate(360deg); } }
        .back-link { text-align:center; margin-top:1.5rem; font-size:0.82rem; }
        .back-link a { color:#8B5A2B; font-weight:700; text-decoration:none; font-family:'Dancing Script',cursive; font-size:1rem; }
        .back-link a:hover { color:#3D2B1F; }
        .card-brush { text-align:center; margin-top:1.5rem; color:rgba(180,100,40,0.35); font-size:1.4rem; }
        .card-links { position:relative; z-index:10; display:flex; gap:1.25rem; justify-content:center; margin-top:1.1rem; flex-wrap:wrap; }
        .card-links a { color:rgba(245,241,232,0.78); font-size:0.78rem; text-decoration:none; display:flex; align-items:center; gap:0.3rem; transition:color 0.2s; }
        .card-links a:hover { color:#E8C98A; }
        .page-footer { position:relative; z-index:10; margin-top:1.5rem; color:rgba(245,241,232,0.45); font-size:0.72rem; text-align:center; }
        @media (max-width:480px) { .login-card { padding:2rem 1.5rem 1.5rem; border-radius:1.25rem; } }
    </style>
</head>
<body>
<?php if (file_exists(__DIR__ . '/assets/images/artist-bg.jpg')): ?>
    <div class="bg-image"></div>
<?php else: ?>
    <div class="bg-fallback"></div>
<?php endif; ?>

<div class="login-card" style="overflow:hidden;">
    <svg class="deco deco-tr" width="120" height="120" viewBox="0 0 120 120" fill="none">
        <rect x="20" y="0"  width="8" height="80" rx="4" fill="#8B5A2B"/>
        <rect x="40" y="0"  width="8" height="60" rx="4" fill="#8B5A2B"/>
        <rect x="60" y="0"  width="8" height="80" rx="4" fill="#8B5A2B"/>
        <rect x="0"  y="20" width="80" height="8" rx="4" fill="#C4822A"/>
        <rect x="0"  y="40" width="60" height="8" rx="4" fill="#C4822A"/>
    </svg>
    <svg class="deco deco-bl" width="120" height="120" viewBox="0 0 120 120" fill="none">
        <rect x="20" y="0"  width="8" height="80" rx="4" fill="#8B5A2B"/>
        <rect x="40" y="0"  width="8" height="60" rx="4" fill="#8B5A2B"/>
        <rect x="0"  y="20" width="80" height="8" rx="4" fill="#C4822A"/>
        <rect x="0"  y="40" width="60" height="8" rx="4" fill="#C4822A"/>
    </svg>

    <div class="card-logo">
        <?php if (file_exists(__DIR__ . '/assets/images/logo.png')): ?>
            <img src="assets/images/logo.png" alt="Lakbay Sining Logo">
        <?php else: ?>
            <div class="logo-placeholder"><i class="fas fa-palette"></i></div>
        <?php endif; ?>
    </div>

    <h1 class="card-title">Reset Password</h1>
    <p class="card-subtitle">Artist Portal</p>

    <?php if ($tokenErr): ?>
        <?php
        $msgs = [
            'missing'  => ['icon'=>'fa-link-slash',     'msg'=>'No reset token was provided in this link.'],
            'invalid'  => ['icon'=>'fa-triangle-exclamation','msg'=>'This reset link is invalid. It may have been used already or does not exist.'],
            'used'     => ['icon'=>'fa-ban',             'msg'=>'This reset link has already been used. Please request a new one if needed.'],
            'expired'  => ['icon'=>'fa-clock-rotate-left','msg'=>'This reset link has expired (links are valid for 1 hour). Please request a new one.'],
        ];
        $m = $msgs[$tokenErr] ?? $msgs['invalid'];
        ?>
        <div class="alert warn">
            <i class="fas <?php echo $m['icon']; ?>" style="flex-shrink:0;margin-top:0.1rem;"></i>
            <span><?php echo $m['msg']; ?></span>
        </div>
        <div class="back-link">
            <a href="artist-forgot-password.php"><i class="fas fa-rotate-right fa-xs"></i> Request a New Link</a>
        </div>

    <?php elseif ($done): ?>
        <div class="alert success">
            <i class="fas fa-circle-check" style="flex-shrink:0;margin-top:0.1rem;"></i>
            <span>Your password has been updated successfully! You will be redirected to the Artist Login in a moment&hellip;</span>
        </div>
        <div class="back-link" style="margin-top:0.75rem;">
            <a href="artist-login.php"><i class="fas fa-arrow-left fa-xs"></i> Go to Artist Login</a>
        </div>

    <?php else: ?>
        <?php if ($user): ?>
            <p class="greet">Hi, <strong><?php echo htmlspecialchars($user['full_name']); ?></strong>! Choose a strong new password.</p>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="alert error">
                <i class="fas fa-circle-exclamation" style="flex-shrink:0;"></i>
                <div>
                    <?php if (count($errors) === 1): ?>
                        <?php echo htmlspecialchars($errors[0]); ?>
                    <?php else: ?>
                        <ul>
                            <?php foreach ($errors as $e): ?><li><?php echo htmlspecialchars($e); ?></li><?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <form method="POST" id="rpForm" novalidate>
            <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">

            <div class="field-group">
                <label class="field-label" for="password">New Password</label>
                <div class="input-wrap">
                    <i class="fas fa-lock input-ico"></i>
                    <input type="password" id="password" name="password" class="field-input"
                           placeholder="At least 8 characters" autocomplete="new-password" required>
                    <button type="button" class="toggle-pw" id="togglePw" title="Show/hide password" aria-label="Toggle password visibility">
                        <i class="fas fa-eye" id="togglePwIcon"></i>
                    </button>
                </div>
                <!-- Strength indicator -->
                <div class="pw-strength">
                    <div class="pw-strength-bar"><div class="pw-strength-fill" id="strengthFill"></div></div>
                    <div class="pw-strength-label" id="strengthLabel">Enter a password</div>
                </div>
                <ul class="pw-rules" id="pwRules">
                    <li id="rule-len"><i class="fas fa-circle"></i> At least 8 characters</li>
                    <li id="rule-upper"><i class="fas fa-circle"></i> One uppercase letter</li>
                    <li id="rule-number"><i class="fas fa-circle"></i> One number</li>
                    <li id="rule-special"><i class="fas fa-circle"></i> One special character</li>
                </ul>
            </div>

            <div class="field-group">
                <label class="field-label" for="password2">Confirm Password</label>
                <div class="input-wrap">
                    <i class="fas fa-lock-open input-ico" style="color:#A07030;"></i>
                    <input type="password" id="password2" name="password2" class="field-input"
                           placeholder="Repeat your new password" autocomplete="new-password" required>
                    <button type="button" class="toggle-pw" id="togglePw2" title="Show/hide confirm password" aria-label="Toggle confirm password visibility">
                        <i class="fas fa-eye" id="togglePw2Icon"></i>
                    </button>
                </div>
                <div class="pw-match-ok" id="pwMatchOk"><i class="fas fa-check"></i> Passwords match!</div>
            </div>

            <button type="submit" class="btn-submit" id="rpBtn">
                <div class="spinner" id="rpSpinner"></div>
                <span id="rpBtnText"><i class="fas fa-key"></i> Reset Password</span>
            </button>
        </form>

        <div class="back-link">
            <a href="artist-login.php"><i class="fas fa-arrow-left fa-xs"></i> Back to Artist Login</a>
        </div>
    <?php endif; ?>

    <div class="card-brush"><i class="fas fa-paintbrush"></i></div>
</div>

<div class="card-links">
    <a href="<?php echo BASE_URL; ?>"><i class="fas fa-arrow-left"></i> Back to Home</a>
</div>
<div class="page-footer">
    &copy; <?php echo date('Y'); ?> Lakbay Sining Cultural Art Hub &bull; Preserving Culture. Celebrating Creativity.
</div>

<script>
(function () {
    // ── Password toggle ───────────────────────────────────────────────────────
    function makeToggle(btnId, iconId, inputId) {
        var btn = document.getElementById(btnId);
        if (!btn) return;
        btn.addEventListener('click', function () {
            var inp = document.getElementById(inputId);
            var ico = document.getElementById(iconId);
            if (inp.type === 'password') {
                inp.type = 'text'; ico.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                inp.type = 'password'; ico.classList.replace('fa-eye-slash', 'fa-eye');
            }
        });
    }
    makeToggle('togglePw',  'togglePwIcon',  'password');
    makeToggle('togglePw2', 'togglePw2Icon', 'password2');

    // ── Strength meter ────────────────────────────────────────────────────────
    var pwInp      = document.getElementById('password');
    var pw2Inp     = document.getElementById('password2');
    var fill       = document.getElementById('strengthFill');
    var label      = document.getElementById('strengthLabel');
    var matchOk    = document.getElementById('pwMatchOk');

    var ruleLen    = document.getElementById('rule-len');
    var ruleUpper  = document.getElementById('rule-upper');
    var ruleNum    = document.getElementById('rule-number');
    var ruleSpec   = document.getElementById('rule-special');

    var levels = [
        { cls: 'strength-0', text: 'Enter a password',  color: '#9A7E6B' },
        { cls: 'strength-1', text: 'Weak',               color: '#EF4444' },
        { cls: 'strength-2', text: 'Fair',               color: '#F59E0B' },
        { cls: 'strength-3', text: 'Good',               color: '#10B981' },
        { cls: 'strength-4', text: 'Strong',             color: '#059669' },
    ];

    function setRule(el, pass) {
        el.classList.toggle('pass', pass);
        el.querySelector('i').className = pass ? 'fas fa-check-circle' : 'fas fa-circle';
    }

    function checkStrength(val) {
        var len    = val.length >= 8;
        var upper  = /[A-Z]/.test(val);
        var number = /[0-9]/.test(val);
        var special= /[^A-Za-z0-9]/.test(val);
        setRule(ruleLen,   len);
        setRule(ruleUpper, upper);
        setRule(ruleNum,   number);
        setRule(ruleSpec,  special);
        var score = (len ? 1 : 0) + (upper ? 1 : 0) + (number ? 1 : 0) + (special ? 1 : 0);
        if (!val) score = 0;
        var lvl = levels[score];
        fill.className = 'pw-strength-fill ' + lvl.cls;
        label.textContent = lvl.text;
        label.style.color = lvl.color;
        return score;
    }

    if (pwInp) {
        pwInp.addEventListener('input', function () {
            checkStrength(this.value);
            checkMatch();
            this.classList.remove('is-invalid');
        });
    }
    if (pw2Inp) {
        pw2Inp.addEventListener('input', function () {
            checkMatch();
            this.classList.remove('is-invalid');
        });
    }

    function checkMatch() {
        if (!pw2Inp || !pw2Inp.value) { matchOk.classList.remove('show'); return; }
        var match = pwInp.value === pw2Inp.value;
        matchOk.classList.toggle('show', match);
    }

    // ── Form submission ───────────────────────────────────────────────────────
    var form = document.getElementById('rpForm');
    if (form) {
        form.addEventListener('submit', function (e) {
            var pw  = pwInp.value;
            var pw2 = pw2Inp.value;
            var ok  = true;
            if (pw.length < 8) {
                pwInp.classList.add('is-invalid'); ok = false;
            }
            if (!pw2 || pw !== pw2) {
                pw2Inp.classList.add('is-invalid'); ok = false;
            }
            if (!ok) { e.preventDefault(); return; }
            var btn = document.getElementById('rpBtn');
            btn.disabled = true;
            document.getElementById('rpSpinner').style.display = 'block';
            document.getElementById('rpBtnText').innerHTML = 'Saving…';
        });
    }
})();
</script>
</body>
</html>
