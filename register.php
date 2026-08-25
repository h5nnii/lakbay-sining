<?php
/**
 * Artist Registration — Lakbay Sining Cultural Art Hub
 */
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/models/Auth.php';

if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['role'] ?? '';
    if ($role === 'Super Administrator') { header('Location: manage/dashboard.php');  exit; }
    if ($role === 'Artist')              { header('Location: artist/dashboard.php'); exit; }
}

// Load specializations from DB
try {
    $db    = getDB();
    $specs = $db->query("SELECT spec_id, name FROM tbl_specializations WHERE is_active=1 ORDER BY sort_order ASC, name ASC")->fetchAll();
} catch (Exception $e) {
    $specs = [];
}

$error   = null;
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName  = trim($_POST['last_name']  ?? '');
    $fullName  = trim($firstName . ' ' . $lastName);
    $email    = trim($_POST['email']      ?? '');
    $phone    = trim($_POST['phone']      ?? '');
    $spec     = trim($_POST['specialization'] ?? '');
    $specOther= trim($_POST['specialization_other'] ?? '');
    $bio      = trim($_POST['biography']  ?? '');
    $password = $_POST['password']        ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';
    $agree    = isset($_POST['agree']);

    // Resolve "Others"
    if ($spec === 'Others' && !empty($specOther)) $spec = $specOther;

    // Philippine phone validation (server-side)
    $phoneValid = empty($phone) || preg_match('/^(\+?63|0)9\d{9}$/', preg_replace('/\s+/', '', $phone));

    $errors = [];
    if (empty($firstName))                                            $errors[] = 'First name is required.';
    if (empty($lastName))                                             $errors[] = 'Last name is required.';
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL))  $errors[] = 'A valid email address is required.';
    if (!$phoneValid)                                                 $errors[] = 'Please enter a valid Philippine mobile number (e.g. 09XXXXXXXXX).';
    if (strlen($password) < 8)                                        $errors[] = 'Password must be at least 8 characters.';
    if ($password !== $confirm)                                       $errors[] = 'Passwords do not match.';
    if (!$agree)                                                      $errors[] = 'You must agree to the terms.';

    if (empty($errors)) {
        $auth   = new Auth();
        $result = $auth->register($fullName, $email, $password, 'Artist');

        if ($result['success']) {
            $userId = $result['user_id'];
            $artistId = 0;
            try {
                $stmt = $db->prepare("INSERT INTO tbl_artists (user_id, biography, contact_information, verification_status) VALUES (?,?,?,'Pending')");
                $stmt->execute([$userId, $bio, $phone]);
                $artistId = (int)$db->lastInsertId();
                try {
                    $db->prepare("UPDATE tbl_artists SET specialization=? WHERE user_id=?")->execute([$spec, $userId]);
                } catch (Exception $e) {}
            } catch (Exception $e) {}

            // Process portfolio submissions
            $portfolioSaved = 0;
            if ($artistId && isset($_FILES['portfolio_image']) && is_array($_FILES['portfolio_image']['name'])) {
                $uploadDir = __DIR__ . '/assets/uploads/portfolios/';
                if (!is_dir($uploadDir)) { @mkdir($uploadDir, 0775, true); }

                $extAllowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                $maxSz      = 20 * 1024 * 1024; // 20 MB

                $imgs   = $_FILES['portfolio_image'];
                $titles = $_POST['portfolio_title']       ?? [];
                $meds   = $_POST['portfolio_medium']      ?? [];
                $descs  = $_POST['portfolio_description'] ?? [];
                $years  = $_POST['portfolio_year']        ?? [];

                foreach ($imgs['name'] as $i => $imgName) {
                    // Skip slots with no file or upload errors
                    if (($imgs['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) continue;
                    if (empty($imgName)) continue;
                    if (($imgs['size'][$i] ?? 0) > $maxSz) continue;

                    // Extension check only — more reliable than MIME across platforms
                    $ext = strtolower(pathinfo($imgName, PATHINFO_EXTENSION));
                    if (!in_array($ext, $extAllowed)) continue;

                    // Title is optional — fall back to the original filename (without extension)
                    $title = trim($titles[$i] ?? '');
                    if (empty($title)) {
                        $title = pathinfo($imgName, PATHINFO_FILENAME);
                    }

                    $fname = 'port_' . bin2hex(random_bytes(8)) . '.' . $ext;
                    if (@move_uploaded_file($imgs['tmp_name'][$i], $uploadDir . $fname)) {
                        try {
                            $medium = trim($meds[$i]  ?? '') ?: null;
                            $desc   = trim($descs[$i] ?? '') ?: null;
                            $year   = (!empty($years[$i]) && is_numeric($years[$i])) ? (int)$years[$i] : null;
                            $db->prepare("INSERT INTO tbl_artist_portfolios
                                          (artist_id, image_path, title, medium, description, year_created, sort_order)
                                          VALUES (?,?,?,?,?,?,?)")
                               ->execute([$artistId,
                                          'assets/uploads/portfolios/' . $fname,
                                          $title, $medium, $desc, $year, $i]);
                            $portfolioSaved++;
                        } catch (Exception $e) {
                            // Table might still be missing — clean up the orphaned file
                            @unlink($uploadDir . $fname);
                        }
                    }
                }
            }

            $success = 'Registration successful! Your account is pending approval by the administrator.'
                     . ($portfolioSaved > 0 ? " ({$portfolioSaved} portfolio sample" . ($portfolioSaved > 1 ? 's' : '') . ' submitted)' : '');
        } else {
            $error = $result['message'] ?? 'Registration failed. Please try again.';
        }
    } else {
        $error = implode(' ', $errors);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Artist Registration &mdash; Lakbay Sining Cultural Art Hub</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous">
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;600;700&family=Lato:wght@300;400;700&family=Playfair+Display:ital,wght@0,400;0,600;1,400&display=swap" rel="stylesheet">
    <style>
        :root {
            --wood-dark:#5C4033; --wood-medium:#7A5C4A;
            --gold:#C8A165; --gold-dark:#A07842;
            --cream:#F5F1E8; --parchment:#EDE8DC;
            --success:#16a34a; --danger:#C0392B;
        }
        *, *::before, *::after { box-sizing:border-box; margin:0; padding:0; }
        body {
            min-height:100vh;
            background:linear-gradient(135deg,#3D2B1F 0%,#5C4033 35%,#7A5C4A 65%,#C8A165 100%);
            font-family:'Lato',sans-serif; padding:2rem 1rem;
            display:flex; align-items:flex-start; justify-content:center;
        }
        .reg-wrap { width:min(900px,100%); margin:0 auto; }

        /* Home button */
        .home-btn {
            display:inline-flex; align-items:center; gap:0.45rem;
            color:rgba(245,241,232,0.8); font-size:0.8rem; font-weight:600;
            text-decoration:none; margin-bottom:0.85rem; padding:0.4rem 0.8rem;
            border:1px solid rgba(245,241,232,0.3); border-radius:2rem;
            transition:all 0.2s; -webkit-backdrop-filter:blur(4px); backdrop-filter:blur(4px);
            background:rgba(61,43,31,0.3);
        }
        .home-btn:hover { color:#fff; border-color:rgba(200,161,101,0.7); background:rgba(61,43,31,0.5); }

        .reg-card {
            background:#F5F1E8; border-radius:1.25rem;
            box-shadow:0 30px 80px rgba(0,0,0,0.45); overflow:hidden;
        }
        .reg-header {
            background:linear-gradient(135deg,var(--wood-dark),var(--wood-medium));
            padding:1.75rem 2.5rem; display:flex; align-items:center; gap:1rem;
        }
        .reg-logo {
            width:55px; height:55px; border-radius:50%;
            border:2px solid var(--gold); overflow:hidden;
            background:rgba(200,161,101,0.2);
            display:flex; align-items:center; justify-content:center;
            font-size:1.4rem; color:var(--gold); flex-shrink:0;
        }
        .reg-logo img { width:100%; height:100%; object-fit:cover; }
        .reg-header-text h1 { font-family:'Cinzel',serif; color:var(--gold); font-size:1.2rem; letter-spacing:1px; margin-bottom:0.15rem; }
        .reg-header-text p  { color:rgba(245,241,232,0.72); font-size:0.8rem; }
        .reg-body { padding:2rem 2.5rem; }
        .reg-grid { display:grid; grid-template-columns:1fr 1fr; gap:1.25rem; }
        .form-group { margin-bottom:1rem; }
        .form-label { display:block; font-size:0.74rem; font-weight:700; color:var(--wood-dark); text-transform:uppercase; letter-spacing:0.5px; margin-bottom:0.32rem; }
        .req { color:var(--danger); margin-left:2px; }
        .form-control {
            width:100%; padding:0.65rem 1rem;
            border:1.5px solid rgba(200,161,101,0.3);
            border-radius:0.5rem; background:#fff;
            color:#2C1810; font-size:0.9rem;
            font-family:'Lato',sans-serif; outline:none;
            transition:border-color 0.2s,box-shadow 0.2s;
        }
        .form-control:focus { border-color:var(--gold); box-shadow:0 0 0 3px rgba(200,161,101,0.15); }
        .form-control.is-valid   { border-color:#16a34a; }
        .form-control.is-invalid { border-color:var(--danger); }
        .input-wrap { position:relative; }
        .input-wrap .ico { position:absolute; left:0.85rem; top:50%; transform:translateY(-50%); color:#9A7E6B; font-size:0.82rem; pointer-events:none; }
        .input-wrap .form-control { padding-left:2.4rem; }
        .input-wrap .ico-right { position:absolute; right:0.85rem; top:50%; transform:translateY(-50%); font-size:0.8rem; }
        textarea.form-control { resize:vertical; min-height:80px; }
        .field-msg { font-size:0.74rem; margin-top:0.3rem; display:none; }
        .field-msg.show { display:block; }
        .field-msg.ok   { color:#16a34a; }
        .field-msg.err  { color:var(--danger); }
        .alert-box {
            display:flex; gap:0.7rem; align-items:flex-start;
            padding:0.85rem 1rem; border-radius:0.5rem;
            font-size:0.85rem; margin-bottom:1.25rem;
        }
        .alert-box.error   { background:#FEE2E2; color:#991B1B; border:1px solid #FECACA; }
        .alert-box.success { background:#DCFCE7; color:#166534; border:1px solid #BBF7D0; }
        .btn-submit {
            width:100%; padding:0.85rem;
            background:linear-gradient(135deg,var(--gold-dark),var(--gold));
            color:#fff; border:none; border-radius:0.5rem;
            font-size:1rem; font-weight:700;
            font-family:'Cinzel',serif; letter-spacing:0.06em;
            cursor:pointer; transition:opacity 0.2s,transform 0.15s;
        }
        .btn-submit:disabled { opacity:0.45; cursor:not-allowed; transform:none; }
        .btn-submit:not(:disabled):hover { opacity:0.9; transform:translateY(-1px); }
        .section-title {
            font-family:'Cinzel',serif; font-size:0.78rem;
            text-transform:uppercase; letter-spacing:1.5px;
            color:var(--wood-dark); font-weight:700;
            padding-bottom:0.5rem; border-bottom:2px solid rgba(200,161,101,0.3);
            margin-bottom:1rem; display:flex; align-items:center; gap:0.5rem;
        }
        .section-title i { color:var(--gold); }
        .divider { height:1px; background:rgba(200,161,101,0.2); margin:1.5rem 0; }
        .pw-strength { height:4px; border-radius:2px; margin-top:0.35rem; background:#e5e7eb; transition:all 0.3s; }
        .pw-strength.weak   { background:#EF4444; width:33%; }
        .pw-strength.medium { background:#F59E0B; width:66%; }
        .pw-strength.strong { background:#22C55E; width:100%; }
        .footer-note { text-align:center; padding:1.25rem; border-top:1px solid rgba(200,161,101,0.2); font-size:0.82rem; color:#9A7E6B; }
        .footer-note a { color:var(--gold-dark); font-weight:700; }

        /* Portfolio submission */
        .btn-add-portfolio {
            width:100%; padding:0.7rem;
            border:2px dashed rgba(200,161,101,0.45);
            border-radius:0.5rem; background:transparent;
            color:var(--gold-dark); font-size:0.83rem; font-weight:700;
            cursor:pointer; transition:all 0.2s; margin-bottom:0.25rem;
            display:flex; align-items:center; justify-content:center; gap:0.5rem;
            font-family:'Lato',sans-serif;
        }
        .btn-add-portfolio:hover { border-color:var(--gold); background:rgba(200,161,101,0.07); }
        .btn-add-portfolio:disabled { opacity:0.4; cursor:not-allowed; }
        .port-item {
            background:#fff; border:1.5px solid rgba(200,161,101,0.28);
            border-radius:0.6rem; padding:1rem 1.1rem; margin-bottom:0.85rem;
        }
        .port-item-header {
            display:flex; align-items:center; justify-content:space-between; margin-bottom:0.75rem;
        }
        .port-item-num { font-family:'Cinzel',serif; font-size:0.73rem; font-weight:700; color:var(--wood-dark); letter-spacing:0.08em; }
        .btn-remove-port {
            background:none; border:none; color:var(--danger); cursor:pointer;
            font-size:0.72rem; font-weight:700; display:flex; align-items:center; gap:0.3rem;
            padding:0.22rem 0.5rem; border-radius:0.3rem; transition:background 0.15s;
        }
        .btn-remove-port:hover { background:rgba(192,57,43,0.07); }


        /* ── Responsive ─────────────────────────────────── */
        @media(max-width:640px){
            body { padding:1rem 0.75rem; }
            .reg-grid { grid-template-columns:1fr; }
            .reg-body { padding:1.25rem 1rem; }
            .reg-header { padding:1.25rem 1rem; gap:0.75rem; }
            .reg-logo { width:42px; height:42px; font-size:1rem; flex-shrink:0; }
            .reg-header-text h1 { font-size:0.95rem; }
            .reg-header-text p  { font-size:0.72rem; }
            .form-label { font-size:0.7rem; }
            .form-control { font-size:0.88rem; padding:0.6rem 0.9rem; }
            .input-wrap .form-control { padding-left:2.2rem; }
            .btn-submit { font-size:0.88rem; padding:0.8rem; }
            .footer-note { font-size:0.78rem; padding:1rem; }
            .section-title { font-size:0.72rem; }
            .port-item { padding:0.85rem; }
        }
        @media(max-width:400px){
            .reg-header { flex-direction:column; text-align:center; }
            .reg-header-text h1 { font-size:0.9rem; }
        }
    </style>
</head>
<body>
<div class="reg-wrap">

    <!-- Home button -->
    <a href="<?php echo BASE_URL; ?>" class="home-btn">
        <i class="fas fa-arrow-left"></i> Back to Lakbay Sining
    </a>

    <div class="reg-card">
        <div class="reg-header">
            <div class="reg-logo">
                <?php if (file_exists(__DIR__ . '/assets/images/logo.png')): ?>
                    <img src="assets/images/logo.png" alt="Logo">
                <?php else: ?>
                    <i class="fas fa-palette"></i>
                <?php endif; ?>
            </div>
            <div class="reg-header-text">
                <h1>Artist Registration</h1>
                <p>Join Lakbay Sining Cultural Art Hub &mdash; Preserving Local Artistry</p>
            </div>
        </div>

        <div class="reg-body">
            <?php if ($error): ?>
                <div class="alert-box error"><i class="fas fa-triangle-exclamation"></i> <span><?php echo htmlspecialchars($error); ?></span></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert-box success"><i class="fas fa-check"></i> <span><?php echo htmlspecialchars($success); ?></span></div>
                <div style="text-align:center;margin-bottom:1rem;">
                    <a href="artist-login.php" style="color:var(--gold-dark);font-weight:700;"><i class="fas fa-right-to-bracket"></i> Proceed to Artist Login</a>
                </div>
            <?php endif; ?>

            <?php if (!$success): ?>
            <form method="POST" id="regForm" enctype="multipart/form-data" novalidate autocomplete="off">

                <!-- ── Personal Info ──────────────────────────────── -->
                <div class="section-title"><i class="fas fa-user"></i> Personal Information</div>
                <div class="reg-grid">
                    <div class="form-group">
                        <label class="form-label">First Name <span class="req">*</span></label>
                        <div class="input-wrap">
                            <i class="fas fa-user ico"></i>
                            <input type="text" name="first_name" id="firstName" class="form-control"
                                   placeholder="e.g. Maria" required autocomplete="off">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Last Name <span class="req">*</span></label>
                        <div class="input-wrap">
                            <i class="fas fa-user ico"></i>
                            <input type="text" name="last_name" id="lastName" class="form-control"
                                   placeholder="e.g. Santos" required autocomplete="off">
                        </div>
                    </div>

                    <div class="form-group" style="grid-column:1/-1;">
                        <label class="form-label">Email Address <span class="req">*</span></label>
                        <div class="input-wrap">
                            <i class="fas fa-envelope ico"></i>
                            <input type="email" name="email" id="emailInput" class="form-control"
                                   placeholder="your@email.com" required autocomplete="off">
                        </div>
                        <div id="emailMsg" class="field-msg"></div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Phone Number</label>
                        <div class="input-wrap">
                            <i class="fas fa-phone ico"></i>
                            <input type="tel" name="phone" id="phoneInput" class="form-control"
                                   placeholder="09XXXXXXXXX or +639XXXXXXXXX" autocomplete="off">
                        </div>
                        <div id="phoneMsg" class="field-msg"></div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Artistic Specialization</label>
                        <div class="input-wrap">
                            <i class="fas fa-paintbrush ico"></i>
                            <select name="specialization" id="specSelect" class="form-control" style="padding-left:2.4rem;appearance:none;-webkit-appearance:none;">
                                <option value="">— Select Specialization —</option>
                                <?php foreach ($specs as $sp): ?>
                                <option value="<?php echo htmlspecialchars($sp['name']); ?>">
                                    <?php echo htmlspecialchars($sp['name']); ?>
                                </option>
                                <?php endforeach; ?>
                                <?php if (empty($specs)): ?>
                                <option value="Painting">Painting</option>
                                <option value="Sculpture">Sculpture</option>
                                <option value="Photography">Photography</option>
                                <option value="Mixed Media">Mixed Media</option>
                                <option value="Others">Others</option>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div id="otherSpecWrap" style="display:none;margin-top:0.5rem;">
                            <input type="text" name="specialization_other" id="otherSpecInput" class="form-control"
                                   placeholder="Please specify your specialization" autocomplete="off">
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Short Biography</label>
                    <textarea name="biography" class="form-control"
                              placeholder="Tell us about yourself as an artist from San Juan, Batangas…" autocomplete="off"></textarea>
                </div>

                <div class="divider"></div>

                <!-- ── Portfolio Submission ───────────────────────── -->
                <div class="section-title"><i class="fas fa-images"></i> Portfolio Submission <span style="font-size:0.65rem;font-family:'Lato',sans-serif;font-weight:400;letter-spacing:0;text-transform:none;color:#9A7E6B;margin-left:0.5rem;">(Recommended)</span></div>
                <div style="font-size:0.8rem;color:#7A5C4A;background:rgba(200,161,101,0.09);border:1.5px solid rgba(200,161,101,0.22);border-radius:0.5rem;padding:0.75rem 1rem;margin-bottom:1rem;line-height:1.55;">
                    <i class="fas fa-circle-info" style="color:var(--gold);margin-right:0.4rem;"></i>
                    Upload <strong>1–5 sample artworks</strong> that showcase your artistic style. These are for evaluation by the administrator only and will <strong>not</strong> be publicly displayed.
                </div>

                <div id="portfolioContainer"></div>

                <button type="button" id="btnAddPortfolio" onclick="addPortfolioItem()" class="btn-add-portfolio">
                    <i class="fas fa-plus"></i> Add Artwork Sample
                </button>

                <div class="divider"></div>

                <!-- ── Account Security ───────────────────────────── -->
                <div class="section-title"><i class="fas fa-lock"></i> Account Security</div>
                <div class="reg-grid">
                    <div class="form-group">
                        <label class="form-label">Password <span class="req">*</span></label>
                        <div class="input-wrap">
                            <i class="fas fa-key ico"></i>
                            <input type="password" name="password" id="pwField" class="form-control"
                                   placeholder="At least 8 characters" minlength="8" required autocomplete="new-password">
                        </div>
                        <div class="pw-strength" id="pwStrength"></div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Confirm Password <span class="req">*</span></label>
                        <div class="input-wrap">
                            <i class="fas fa-key ico"></i>
                            <input type="password" name="confirm_password" id="confirmPw" class="form-control"
                                   placeholder="Repeat password" required autocomplete="new-password">
                        </div>
                        <div id="pwMatchMsg" class="field-msg"></div>
                    </div>
                </div>

                <div class="form-group" style="margin-top:0.5rem;">
                    <label style="display:flex;align-items:flex-start;gap:0.6rem;cursor:pointer;font-size:0.85rem;color:#5C4033;line-height:1.55;">
                        <input type="checkbox" name="agree" required style="width:16px;height:16px;flex-shrink:0;margin-top:3px;accent-color:var(--gold);">
                        <span>I am a local artist from San Juan, Batangas and I agree to the platform's <a href="#" style="color:var(--gold-dark);font-weight:700;">Terms of Use</a>. I understand my account requires administrator approval.</span>
                    </label>
                </div>

                <button type="submit" id="btnSubmit" class="btn-submit" style="margin-top:1.25rem;">
                    <i class="fas fa-user-plus"></i> &nbsp; Submit Registration
                </button>
            </form>
            <?php endif; ?>
        </div>

        <div class="footer-note">
            Already have an account? <a href="login.php"><i class="fas fa-right-to-bracket"></i> Sign In</a>
            &nbsp;&mdash;&nbsp;
            <a href="<?php echo BASE_URL; ?>" style="color:#9A7E6B;"><i class="fas fa-home"></i> Homepage</a>
        </div>
    </div>

    <p style="text-align:center;color:rgba(245,241,232,0.45);font-size:0.72rem;margin-top:1rem;">
        &copy; <?php echo date('Y'); ?> Lakbay Sining Cultural Art Hub &mdash; San Juan, Batangas
    </p>
</div>

<script>
/* ── Helpers ──────────────────────────────────────── */
function setMsg(id, text, type) {
    var el = document.getElementById(id);
    el.textContent = text;
    el.className   = 'field-msg show ' + type;
}
function clearMsg(id) {
    var el = document.getElementById(id);
    el.className = 'field-msg';
}

/* ── Email format check ───────────────────────────── */
document.getElementById('emailInput').addEventListener('input', function() {
    var v = this.value.trim();
    var msg = document.getElementById('emailMsg');
    if (!v) { msg.className = 'field-msg'; this.className = 'form-control'; return; }
    if (/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) {
        msg.className = 'field-msg';
        this.className = 'form-control';
    } else {
        msg.textContent = 'Please enter a valid email address.';
        msg.className   = 'field-msg show err';
        this.className  = 'form-control is-invalid';
    }
});

/* ── Phone validation ─────────────────────────────── */
document.getElementById('phoneInput').addEventListener('blur', function() {
    var v = this.value.replace(/\s+/g,'');
    if (!v) { clearMsg('phoneMsg'); this.className='form-control'; return; }
    var valid = /^(\+?63|0)9\d{9}$/.test(v);
    if (valid) {
        setMsg('phoneMsg','Valid Philippine mobile number.','ok');
        this.className = 'form-control is-valid';
    } else {
        setMsg('phoneMsg','Invalid number. Use format: 09XXXXXXXXX or +639XXXXXXXXX','err');
        this.className = 'form-control is-invalid';
    }
});

/* ── Specialization "Others" ────────────────────────── */
document.getElementById('specSelect').addEventListener('change', function() {
    var wrap = document.getElementById('otherSpecWrap');
    var inp  = document.getElementById('otherSpecInput');
    if (this.value === 'Others') {
        wrap.style.display = 'block';
        inp.required = true;
    } else {
        wrap.style.display = 'none';
        inp.required = false;
        inp.value = '';
    }
});

/* ── Password strength ────────────────────────────── */
document.getElementById('pwField').addEventListener('input', function() {
    var v = this.value;
    var el = document.getElementById('pwStrength');
    if (!v) { el.className='pw-strength'; return; }
    var score=0;
    if(v.length>=8) score++;
    if(/[A-Z]/.test(v)) score++;
    if(/[0-9]/.test(v)) score++;
    if(/[^A-Za-z0-9]/.test(v)) score++;
    el.className = 'pw-strength ' + (score<=1?'weak':score<=2?'medium':'strong');
});

/* ── Password match ──────────────────────────────── */
document.getElementById('confirmPw').addEventListener('input', function() {
    var pw = document.getElementById('pwField').value;
    if (!this.value) { clearMsg('pwMatchMsg'); return; }
    if (this.value === pw) {
        setMsg('pwMatchMsg','Passwords match.','ok');
        this.className='form-control is-valid';
    } else {
        setMsg('pwMatchMsg','Passwords do not match.','err');
        this.className='form-control is-invalid';
    }
});

/* ── Portfolio Submission ─────────────────────────── */
var _pCount = 0;
var MAX_PORT = 5;

function addPortfolioItem() {
    var existing = document.querySelectorAll('.port-item');
    if (existing.length >= MAX_PORT) return;
    _pCount++;
    var uid = _pCount;
    var yr  = new Date().getFullYear();

    var div = document.createElement('div');
    div.className = 'port-item';
    div.id = 'portItem_' + uid;
    div.innerHTML =
        '<div class="port-item-header">' +
            '<span class="port-item-num"><i class="fas fa-image" style="color:var(--gold);margin-right:0.35rem;"></i>Artwork Sample #' + (existing.length + 1) + '</span>' +
            '<button type="button" class="btn-remove-port" onclick="removePortfolioItem(' + uid + ')"><i class="fas fa-xmark"></i> Remove</button>' +
        '</div>' +
        '<div class="reg-grid" style="margin-bottom:0.25rem;">' +
            '<div class="form-group" style="grid-column:1/-1;">' +
                '<label class="form-label">Artwork Image <span class="req">*</span></label>' +
                '<input type="file" name="portfolio_image[]" class="form-control" accept="image/jpeg,image/png,image/gif,image/webp" style="padding:0.45rem 0.75rem;cursor:pointer;">' +
                '<div style="font-size:0.7rem;color:#9A7E6B;margin-top:0.18rem;"><i class="fas fa-info-circle"></i> JPG, PNG, GIF or WebP &middot; Max 5 MB</div>' +
            '</div>' +
            '<div class="form-group">' +
                '<label class="form-label">Artwork Title <span class="req">*</span></label>' +
                '<input type="text" name="portfolio_title[]" class="form-control" placeholder="e.g. Sunset Over San Juan Bay">' +
            '</div>' +
            '<div class="form-group">' +
                '<label class="form-label">Medium</label>' +
                '<input type="text" name="portfolio_medium[]" class="form-control" placeholder="e.g. Oil on Canvas">' +
            '</div>' +
            '<div class="form-group" style="grid-column:1/-1;">' +
                '<label class="form-label">Short Description</label>' +
                '<textarea name="portfolio_description[]" class="form-control" rows="2" placeholder="Briefly describe this artwork…" maxlength="300"></textarea>' +
            '</div>' +
            '<div class="form-group">' +
                '<label class="form-label">Year Created</label>' +
                '<input type="number" name="portfolio_year[]" class="form-control" placeholder="' + yr + '" min="1900" max="' + yr + '">' +
            '</div>' +
        '</div>';

    document.getElementById('portfolioContainer').appendChild(div);
    syncPortfolioNumbers();
    updateAddPortfolioBtn();
}

function removePortfolioItem(uid) {
    var el = document.getElementById('portItem_' + uid);
    if (el) el.remove();
    syncPortfolioNumbers();
    updateAddPortfolioBtn();
}

function syncPortfolioNumbers() {
    document.querySelectorAll('.port-item').forEach(function(el, i) {
        var num = el.querySelector('.port-item-num');
        if (num) num.innerHTML = '<i class="fas fa-image" style="color:var(--gold);margin-right:0.35rem;"></i>Artwork Sample #' + (i + 1);
    });
}

function updateAddPortfolioBtn() {
    var btn   = document.getElementById('btnAddPortfolio');
    var count = document.querySelectorAll('.port-item').length;
    if (!btn) return;
    btn.disabled = count >= MAX_PORT;
    btn.innerHTML = count >= MAX_PORT
        ? '<i class="fas fa-lock"></i> Maximum ' + MAX_PORT + ' samples reached'
        : '<i class="fas fa-plus"></i> Add Artwork Sample';
}
</script>
</body>
</html>
