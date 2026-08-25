<?php
/**
 * Super Administrator Login — Lakbay Sining Cultural Art Hub
 * Role-strict: only Super Administrator accounts authenticate here.
 */
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/models/Auth.php';

$auth = new Auth();

// No-cache: never serve this page from browser cache
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

// ── Already have a valid Super Admin session → go to dashboard ────────────────
$sessionValid = $auth->verifySession();
if ($sessionValid && ($_SESSION['role'] ?? '') === 'Super Administrator') {
    header('Location: manage/dashboard.php'); exit;
}

// ── Message params ────────────────────────────────────────────────────────────
$error      = null;
$success    = null;
$loggedOut  = false;
$msg        = $_GET['msg'] ?? '';

if ($msg === 'session_expired') $error   = 'Your session has expired. Please sign in again.';
if ($msg === 'access_denied')   $error   = 'Access denied. Please sign in with a Super Administrator account.';
if ($msg === 'logged_out')      $loggedOut = true;
if ($msg === 'password_reset')  $success = 'Password updated successfully. You can now sign in with your new password.';

// Show notice if an Artist account is currently in session
$artistNotice = $sessionValid && ($_SESSION['role'] ?? '') === 'Artist';

// ── POST handler ──────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']    ?? '');
    $password = $_POST['password']      ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please enter your email and password.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $result = $auth->loginAsRole($email, $password, 'Super Administrator');

        if ($result['success']) {
            header('Location: manage/dashboard.php'); exit;
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login &mdash; Lakbay Sining Cultural Art Hub</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous">
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;600;700&family=Dancing+Script:wght@600;700&family=Lato:wght@300;400;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            min-height: 100vh; font-family: 'Lato', sans-serif;
            display: flex; flex-direction: column;
            align-items: center;
            padding: 1.5rem; background: #2C1810;
            position: relative; overflow-x: hidden;
        }
        body::before, body::after { content: ''; flex: 1 0 0; }

        .bg-image {
            position: fixed; top: 0; right: 0; bottom: 0; left: 0;
            background: url('assets/images/login-bg.jpg') center/cover no-repeat;
            z-index: 0;
        }
        .bg-image::after { content: ''; position: absolute; top: 0; right: 0; bottom: 0; left: 0; background: rgba(30,15,8,0.45); }
        .bg-fallback {
            position: fixed; top: 0; right: 0; bottom: 0; left: 0; z-index: 0;
            background: linear-gradient(160deg, #1a0f0a 0%, #3D2B1F 40%, #5C4033 70%, #7A5C4A 100%);
        }

        /* ── Card ──────────────────────────────────────── */
        .login-card {
            position: relative; z-index: 10; width: min(440px, 100%);
            background: rgba(255,255,255,0.90); backdrop-filter: blur(24px);
            -webkit-backdrop-filter: blur(24px); border-radius: 1.75rem;
            padding: 2.5rem 2.5rem 2rem;
            box-shadow: 0 25px 80px rgba(0,0,0,0.45), 0 0 0 1px rgba(255,255,255,0.3);
            overflow: hidden;
        }
        .deco { position: absolute; opacity: 0.12; pointer-events: none; }
        .deco-tr { top: -10px; right: -10px; }
        .deco-bl { bottom: -10px; left: -10px; transform: rotate(180deg); }

        /* ── Logo ──────────────────────────────────────── */
        .card-logo { display: flex; justify-content: center; margin-bottom: 0.75rem; }
        .card-logo img {
            width: 68px; height: 68px; border-radius: 50%; object-fit: cover;
            border: 3px solid rgba(160,120,66,0.4); box-shadow: 0 4px 20px rgba(0,0,0,0.15);
        }
        .logo-placeholder {
            width: 68px; height: 68px; border-radius: 50%;
            background: linear-gradient(135deg, #5C4033, #C8A165);
            display: flex; align-items: center; justify-content: center;
            font-size: 1.75rem; color: #fff; box-shadow: 0 4px 20px rgba(0,0,0,0.2);
        }

        /* ── Title ─────────────────────────────────────── */
        .card-title {
            font-family: 'Dancing Script', cursive;
            font-size: clamp(1.35rem, 3.5vw, 1.6rem); font-weight: 700;
            color: #3D2B1F; text-align: center; line-height: 1.25;
            margin-bottom: 0.2rem; white-space: nowrap;
        }
        .card-subtitle {
            font-family: 'Cinzel', serif; font-size: 0.72rem;
            letter-spacing: 0.18em; text-transform: uppercase;
            color: #9A7E6B; text-align: center; margin-bottom: 1.5rem;
        }

        /* ── Alerts ─────────────────────────────────────── */
        .alert {
            display: flex; gap: 0.6rem; align-items: flex-start;
            padding: 0.78rem 1rem; border-radius: 0.65rem;
            font-size: 0.83rem; margin-bottom: 1.25rem; line-height: 1.45;
            animation: fadeSlide 0.3s ease;
        }
        .alert-icon { flex-shrink: 0; margin-top: 0.05rem; }
        .alert.error   { background: #FEE2E2; color: #991B1B; border: 1px solid #FECACA; }
        .alert.success { background: #DCFCE7; color: #166534; border: 1px solid #BBF7D0; }
        .alert.warning { background: #FEF3C7; color: #92400E; border: 1px solid #FDE68A; }
        @keyframes fadeSlide { from { opacity:0; transform:translateY(-6px); } to { opacity:1; transform:none; } }

        /* ── Logged-out panel ───────────────────────────── */
        .signout-panel {
            text-align: center; padding: 0.25rem 0 0.5rem; margin-bottom: 0.25rem;
            animation: fadeSlide 0.4s ease;
        }
        .signout-icon-wrap {
            width: 56px; height: 56px; border-radius: 50%;
            background: rgba(5,150,105,0.1); border: 2px solid rgba(5,150,105,0.28);
            display: flex; align-items: center; justify-content: center; margin: 0 auto 0.8rem;
        }
        .signout-icon { font-size: 1.5rem; color: #059669; }
        .signout-title {
            font-family: 'Dancing Script', cursive; font-size: 1.4rem; font-weight: 700;
            color: #3D2B1F; margin-bottom: 0.35rem;
        }
        .signout-msg { font-size: 0.83rem; color: #5C4033; line-height: 1.6; margin-bottom: 1.25rem; }
        .signout-actions { display: flex; flex-direction: column; gap: 0.6rem; }
        .btn-so {
            display: flex; align-items: center; justify-content: center; gap: 0.5rem;
            padding: 0.75rem 1.25rem; border-radius: 0.65rem;
            font-family: 'Cinzel', serif; font-size: 0.8rem; font-weight: 700;
            letter-spacing: 0.12em; cursor: pointer; text-decoration: none;
            border: none; transition: opacity 0.2s, transform 0.15s;
        }
        .btn-so-primary {
            background: linear-gradient(135deg, #7A5C4A, #A07842); color: #fff;
            box-shadow: 0 4px 14px rgba(92,64,51,0.35);
        }
        .btn-so-primary:hover { opacity: 0.9; transform: translateY(-1px); }
        .btn-so-secondary {
            background: rgba(200,161,101,0.1); color: #7A5C4A;
            border: 1.5px solid rgba(200,161,101,0.4);
        }
        .btn-so-secondary:hover { background: rgba(200,161,101,0.2); }
        .divider-signin {
            display: flex; align-items: center; gap: 0.75rem;
            margin: 1rem 0 1.2rem; color: #C0A080; font-size: 0.72rem;
            text-transform: uppercase; letter-spacing: 0.08em;
        }
        .divider-signin::before, .divider-signin::after {
            content: ''; flex: 1; height: 1px; background: rgba(200,161,101,0.25);
        }

        /* ── Form ───────────────────────────────────────── */
        .field-group { margin-bottom: 1rem; }
        .field-label {
            display: block; font-size: 0.7rem; font-weight: 700;
            letter-spacing: 0.1em; text-transform: uppercase;
            color: #7A5C4A; margin-bottom: 0.4rem;
        }
        .field-err {
            font-size: 0.7rem; color: #B91C1C; margin-top: 0.3rem;
            display: none; align-items: center; gap: 0.3rem;
        }
        .field-err.show { display: flex; }
        .input-wrap { position: relative; }
        .input-ico {
            position: absolute; left: 1rem; top: 50%; transform: translateY(-50%);
            color: #A07842; font-size: 0.82rem; pointer-events: none; transition: color 0.2s;
        }
        .field-input {
            width: 100%; padding: 0.78rem 1rem 0.78rem 2.6rem;
            border: 1.5px solid rgba(160,120,66,0.25); border-radius: 0.65rem;
            background: rgba(255,255,255,0.7); color: #3D2B1F;
            font-size: 0.92rem; font-family: 'Lato', sans-serif; outline: none;
            transition: border-color 0.2s, box-shadow 0.2s, background 0.2s;
        }
        .field-input:hover  { border-color: rgba(160,120,66,0.5); background: rgba(255,255,255,0.88); }
        .field-input:focus  { border-color: #C8A165; background: #fff; box-shadow: 0 0 0 3px rgba(200,161,101,0.18); }
        .field-input.is-invalid { border-color: #EF4444 !important; box-shadow: 0 0 0 3px rgba(239,68,68,0.15) !important; }
        .field-input::placeholder { color: #B8A090; font-style: italic; }
        .pw-input { padding-right: 3rem; }
        .pw-toggle {
            position: absolute; right: 0.9rem; top: 50%; transform: translateY(-50%);
            background: none; border: none; color: #B8A090; cursor: pointer;
            font-size: 0.9rem; padding: 0.2rem; line-height: 1; border-radius: 0.3rem;
            transition: color 0.2s, background 0.2s;
        }
        .pw-toggle:hover { color: #7A5C4A; background: rgba(160,120,66,0.08); }

        /* ── Options row ─────────────────────────────────── */
        .options-row {
            display: flex; align-items: center; justify-content: space-between;
            margin-bottom: 1.5rem; font-size: 0.82rem; flex-wrap: wrap; gap: 0.5rem;
        }
        .remember-label {
            display: flex; align-items: center; gap: 0.5rem;
            color: #7A5C4A; cursor: pointer; user-select: none;
        }
        .remember-cb {
            appearance: none; -webkit-appearance: none;
            width: 16px; height: 16px; border-radius: 4px;
            border: 1.5px solid rgba(160,120,66,0.5);
            background: rgba(255,255,255,0.8); cursor: pointer;
            position: relative; flex-shrink: 0; transition: all 0.18s;
        }
        .remember-cb:checked { background: #A07842; border-color: #A07842; }
        .remember-cb:checked::after {
            content: ''; position: absolute; left: 4px; top: 1px;
            width: 5px; height: 9px; border: 2px solid #fff;
            border-top: none; border-left: none; transform: rotate(42deg);
        }
        .forgot-link {
            color: #A07842; font-weight: 700; text-decoration: none;
            font-family: 'Dancing Script', cursive; font-size: 0.95rem;
            transition: color 0.2s;
        }
        .forgot-link:hover { color: #5C4033; }

        /* ── Submit button ───────────────────────────────── */
        .btn-login {
            width: 100%; padding: 0.9rem;
            background: linear-gradient(135deg, #7A5C4A, #A07842);
            color: #fff; border: none; border-radius: 0.65rem;
            font-family: 'Cinzel', serif; font-size: 0.9rem; font-weight: 700;
            letter-spacing: 0.18em; cursor: pointer;
            transition: opacity 0.2s, transform 0.15s, box-shadow 0.2s;
            box-shadow: 0 4px 15px rgba(92,64,51,0.35);
            display: flex; align-items: center; justify-content: center; gap: 0.6rem;
        }
        .btn-login:hover:not(:disabled) { opacity: 0.92; transform: translateY(-1px); box-shadow: 0 6px 20px rgba(92,64,51,0.45); }
        .btn-login:active:not(:disabled) { transform: translateY(0); }
        .btn-login:disabled { opacity: 0.65; cursor: not-allowed; transform: none; }
        .spinner {
            width: 16px; height: 16px; border: 2px solid rgba(255,255,255,0.4);
            border-top-color: #fff; border-radius: 50%;
            animation: spin 0.7s linear infinite; display: none;
        }
        @keyframes spin { to { transform: rotate(360deg); } }

        /* ── Brush accent ────────────────────────────────── */
        .card-brush { text-align: center; margin-top: 1.5rem; color: rgba(160,120,66,0.4); font-size: 1.4rem; }

        /* ── Below-card links ────────────────────────────── */
        .card-links {
            position: relative; z-index: 10;
            display: flex; gap: 1.25rem; justify-content: center;
            margin-top: 1.1rem; flex-wrap: wrap;
        }
        .card-links a {
            color: rgba(245,241,232,0.75); font-size: 0.78rem; text-decoration: none;
            display: flex; align-items: center; gap: 0.3rem; transition: color 0.2s;
        }
        .card-links a:hover { color: #E8C98A; }

        .page-footer {
            position: relative; z-index: 10; margin-top: 1.5rem;
            color: rgba(245,241,232,0.45); font-size: 0.72rem;
            text-align: center; letter-spacing: 0.02em;
        }

        @media (max-width: 480px) {
            .login-card { padding: 2rem 1.5rem 1.5rem; border-radius: 1.25rem; }
            .card-title { white-space: normal; font-size: 1.35rem; }
        }
    </style>
</head>
<body>

<?php if (file_exists(__DIR__ . '/assets/images/login-bg.jpg')): ?>
    <div class="bg-image"></div>
<?php else: ?>
    <div class="bg-fallback"></div>
<?php endif; ?>

<div class="login-card">

    <!-- Decorative corner SVG patterns -->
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

    <!-- Logo -->
    <div class="card-logo">
        <?php if (file_exists(__DIR__ . '/assets/images/logo.png')): ?>
            <img src="assets/images/logo.png" alt="Lakbay Sining Logo">
        <?php else: ?>
            <div class="logo-placeholder"><i class="fas fa-palette"></i></div>
        <?php endif; ?>
    </div>

    <h1 class="card-title">Lakbay Sining Cultural Art Hub</h1>
    <p class="card-subtitle">Super Administrator Portal</p>

    <!-- Signed-out landing panel -->
    <?php if ($loggedOut): ?>
        <div class="signout-panel">
            <div class="signout-icon-wrap"><i class="fas fa-circle-check signout-icon"></i></div>
            <h2 class="signout-title">Signed Out</h2>
            <p class="signout-msg">You have successfully signed out of the Super Administrator Portal. Your session has been securely ended.</p>
            <div class="signout-actions">
                <button type="button" class="btn-so btn-so-primary" onclick="focusSignIn()">
                    <i class="fas fa-right-to-bracket"></i> Sign In Again
                </button>
                <a href="<?php echo BASE_URL; ?>" class="btn-so btn-so-secondary">
                    <i class="fas fa-house"></i> Return to Lakbay Sining
                </a>
            </div>
        </div>
        <div class="divider-signin"><span>or sign in below</span></div>

    <?php elseif ($artistNotice): ?>
        <div class="alert warning">
            <span class="alert-icon"><i class="fas fa-shield-halved"></i></span>
            <span>You are currently signed in as an <strong>Artist</strong>. This portal is for Super Administrators only. <a href="artist/dashboard.php" style="color:#92400E;font-weight:700;">Go to Artist Portal</a> or <a href="artist/logout.php" style="color:#92400E;font-weight:700;">sign out</a> first.</span>
        </div>
    <?php elseif ($error): ?>
        <div class="alert error">
            <span class="alert-icon"><i class="fas fa-circle-exclamation"></i></span>
            <span><?php echo htmlspecialchars($error); ?></span>
        </div>
    <?php elseif ($success): ?>
        <div class="alert success">
            <span class="alert-icon"><i class="fas fa-circle-check"></i></span>
            <span><?php echo htmlspecialchars($success); ?></span>
        </div>
    <?php endif; ?>

    <!-- Login form -->
    <form method="POST" id="loginForm" novalidate autocomplete="off">
        <div class="field-group">
            <label class="field-label" for="email">Email Address</label>
            <div class="input-wrap">
                <i class="fas fa-envelope input-ico"></i>
                <input type="text" id="email" name="email" class="field-input"
                       placeholder="administrator@example.com"
                       value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                       autocomplete="off" readonly
                       onfocus="this.removeAttribute('readonly')">
            </div>
            <div class="field-err" id="emailErr"><i class="fas fa-circle-exclamation fa-xs"></i><span></span></div>
        </div>

        <div class="field-group">
            <label class="field-label" for="password">Password</label>
            <div class="input-wrap">
                <i class="fas fa-lock input-ico"></i>
                <input type="password" id="password" name="password"
                       class="field-input pw-input"
                       placeholder="Your password"
                       autocomplete="new-password" readonly
                       onfocus="this.removeAttribute('readonly')" required>
                <button type="button" class="pw-toggle" id="pwToggle" aria-label="Show/hide password">
                    <i class="fas fa-eye-slash" id="pwIcon"></i>
                </button>
            </div>
            <div class="field-err" id="passErr"><i class="fas fa-circle-exclamation fa-xs"></i><span></span></div>
        </div>

        <div class="options-row">
            <a href="forgot-password.php" class="forgot-link">Forgot Password?</a>
        </div>

        <button type="submit" class="btn-login" id="loginBtn">
            <div class="spinner" id="loginSpinner"></div>
            <span id="loginBtnText">LOG IN</span>
        </button>
    </form>

    <div class="card-brush"><i class="fas fa-paintbrush"></i></div>
</div>

<div class="card-links">
    <a href="register.php"><i class="fas fa-user-plus"></i> Register as Artist</a>
    <a href="<?php echo BASE_URL; ?>"><i class="fas fa-arrow-left"></i> Back to Home</a>
</div>

<div class="page-footer">
    &copy; <?php echo date('Y'); ?> Lakbay Sining Cultural Art Hub &bull; Empowering Local Artists Through Digital Innovation
</div>

<script>
// Focus the sign-in form when "Sign In Again" is clicked
function focusSignIn() {
    var el = document.getElementById('email');
    if (el) {
        el.scrollIntoView({ behavior: 'smooth', block: 'center' });
        setTimeout(function () { el.focus(); }, 350);
    }
}

// Prevent Back button from reaching cached admin dashboard after logout
(function () {
    if (window.history && window.history.pushState) {
        window.history.pushState({ page: 'admin-login' }, '', window.location.href);
        window.addEventListener('popstate', function () {
            window.location.replace(window.location.href);
        });
    }
})();

(function () {
    // ── Password toggle ───────────────────────────────────────────────────
    var pwBtn  = document.getElementById('pwToggle');
    var pwInp  = document.getElementById('password');
    var pwIcon = document.getElementById('pwIcon');
    pwBtn.addEventListener('click', function () {
        var show = pwInp.type === 'password';
        pwInp.type       = show ? 'text' : 'password';
        pwIcon.className = show ? 'fas fa-eye' : 'fas fa-eye-slash';
    });

    // ── Inline validation helpers ─────────────────────────────────────────
    function showErr(inputId, errId, msg) {
        document.getElementById(inputId).classList.add('is-invalid');
        var err = document.getElementById(errId);
        err.querySelector('span').textContent = msg;
        err.classList.add('show');
    }
    function clearErr(inputId, errId) {
        document.getElementById(inputId).classList.remove('is-invalid');
        document.getElementById(errId).classList.remove('show');
    }

    document.getElementById('email').addEventListener('input', function () { clearErr('email', 'emailErr'); });
    document.getElementById('password').addEventListener('input', function () { clearErr('password', 'passErr'); });

    // ── Form submit ───────────────────────────────────────────────────────
    var form    = document.getElementById('loginForm');
    var btn     = document.getElementById('loginBtn');
    var spinner = document.getElementById('loginSpinner');
    var btnText = document.getElementById('loginBtnText');

    form.addEventListener('submit', function (e) {
        var email = document.getElementById('email').value.trim();
        var pass  = document.getElementById('password').value;
        var valid = true;

        clearErr('email', 'emailErr');
        clearErr('password', 'passErr');

        if (!email) {
            showErr('email', 'emailErr', 'Email address is required.'); valid = false;
        } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            showErr('email', 'emailErr', 'Please enter a valid email address.'); valid = false;
        }
        if (!pass) {
            showErr('password', 'passErr', 'Password is required.'); valid = false;
        }

        if (!valid) { e.preventDefault(); return; }

        // Loading state
        btn.disabled          = true;
        spinner.style.display = 'block';
        btnText.textContent   = 'Signing in…';
    });
})();
</script>
</body>
</html>
