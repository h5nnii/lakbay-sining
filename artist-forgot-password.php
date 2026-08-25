<?php
/**
 * Artist Forgot Password — Lakbay Sining Cultural Art Hub
 * Generates a 1-hour reset link, emails it, and shows it on screen as fallback.
 */
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/config/mail.php';

$phpmailerPath      = __DIR__ . '/vendor/phpmailer/PHPMailer.php';
$phpmailerAvailable = file_exists($phpmailerPath);
if ($phpmailerAvailable) {
    require_once $phpmailerPath;
    require_once __DIR__ . '/vendor/phpmailer/SMTP.php';
    require_once __DIR__ . '/vendor/phpmailer/Exception.php';
}

try {
    $db = getDB();
    $db->exec("CREATE TABLE IF NOT EXISTS tbl_password_resets (
        id         INT AUTO_INCREMENT PRIMARY KEY,
        user_id    INT NOT NULL,
        token      VARCHAR(64) NOT NULL,
        expires_at DATETIME NOT NULL,
        used_at    DATETIME NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (token),
        INDEX (user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
} catch (Exception $e) {}

// ── Email function ────────────────────────────────────────────────────────────
function sendArtistResetEmail(string $toEmail, string $toName, string $resetLink, bool $phpmailerAvailable): array {
    $safeName = htmlspecialchars($toName);
    $subject  = 'Password Reset Request — Lakbay Sining Artist Portal';
    $htmlBody = '<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"></head>
<body style="margin:0;padding:0;background:#f5f1e8;font-family:Arial,Helvetica,sans-serif;">
<div style="max-width:520px;margin:2rem auto;background:#ffffff;border-radius:12px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,0.08);border:1px solid #e8ddd0;">
  <div style="background:#8B5A2B;padding:2rem;text-align:center;">
    <h1 style="color:#ffffff;font-size:1.3rem;margin:0 0 0.4rem;letter-spacing:1px;font-family:Georgia,serif;">Lakbay Sining Cultural Art Hub</h1>
    <p style="color:rgba(255,245,230,0.85);font-size:0.82rem;margin:0;letter-spacing:0.5px;">ARTIST PORTAL — PASSWORD RESET</p>
  </div>
  <div style="padding:2rem 2rem 1.5rem;">
    <p style="color:#3D2B1F;font-size:1rem;margin:0 0 1rem;">Hello, <strong>' . $safeName . '</strong>!</p>
    <p style="color:#5C4033;line-height:1.7;margin:0 0 1.5rem;font-size:0.92rem;">We received a request to reset your <strong>Lakbay Sining Artist Portal</strong> password. Click the button below to set a new password.</p>
    <div style="text-align:center;margin:1.75rem 0;">
      <a href="' . $resetLink . '" style="display:inline-block;padding:0.85rem 2.25rem;background:#8B5A2B;color:#ffffff;text-decoration:none;border-radius:6px;font-weight:700;font-size:0.95rem;letter-spacing:0.5px;font-family:Arial,sans-serif;">Reset My Password</a>
    </div>
    <p style="color:#9A7E6B;font-size:0.82rem;line-height:1.6;margin:0 0 1rem;">This link expires in <strong>30 minutes</strong>. If you did not request a password reset, you can safely ignore this email — your password will remain unchanged.</p>
    <hr style="border:none;border-top:1px solid #EDE8DC;margin:1.25rem 0;">
    <p style="color:#B0A090;font-size:0.73rem;text-align:center;margin:0;">If the button above does not work, copy and paste this link into your browser:<br>
      <a href="' . $resetLink . '" style="color:#8B5A2B;word-break:break-all;font-size:0.72rem;">' . $resetLink . '</a>
    </p>
  </div>
  <div style="background:#f5f1e8;padding:1rem;text-align:center;border-top:1px solid #e8ddd0;">
    <p style="color:#9A7E6B;font-size:0.72rem;margin:0;">&copy; ' . date('Y') . ' Lakbay Sining Cultural Art Hub &mdash; San Juan, Batangas</p>
    <p style="color:#b0a090;font-size:0.68rem;margin:0.3rem 0 0;">This is an automated message. Please do not reply to this email.</p>
  </div>
</div>
</body></html>';
    $textBody = "Hello {$toName},\r\n\r\nWe received a request to reset your Lakbay Sining Artist Portal password.\r\n\r\nReset your password here:\r\n{$resetLink}\r\n\r\nThis link expires in 30 minutes. If you did not request this, please ignore this email — your password will not change.\r\n\r\n--\r\nLakbay Sining Cultural Art Hub\r\nSan Juan, Batangas\r\nThis is an automated message. Do not reply.";

    if ($phpmailerAvailable) {
        try {
            $mail = new PHPMailer\PHPMailer\PHPMailer(true);
            $mail->isSMTP();
            $mail->Host        = MAIL_HOST;
            $mail->SMTPAuth    = true;
            $mail->Username    = MAIL_USERNAME;
            $mail->Password    = MAIL_PASSWORD;
            $mail->SMTPSecure  = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port        = MAIL_PORT;
            $mail->Timeout     = 15;
            $mail->CharSet     = 'UTF-8';
            $mail->XMailer     = ' ';
            $mail->setFrom(MAIL_FROM_EMAIL, MAIL_FROM_NAME);
            $mail->addReplyTo(MAIL_FROM_EMAIL, MAIL_FROM_NAME);
            $mail->addAddress($toEmail, $toName);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $htmlBody;
            $mail->AltBody = $textBody;
            $mail->send();
            return ['success' => true];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    $headers  = "MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\n";
    $headers .= "From: " . MAIL_FROM_NAME . " <" . MAIL_FROM_EMAIL . ">\r\n";
    $headers .= "Reply-To: " . MAIL_FROM_EMAIL . "\r\n";
    $sent = @mail($toEmail, $subject, $htmlBody, $headers);
    return $sent ? ['success' => true] : ['success' => false, 'error' => 'mail() failed'];
}

// ── POST handler ──────────────────────────────────────────────────────────────
$submitted   = false;   // form was processed
$mailSent    = false;   // SMTP actually succeeded
$mailError   = null;    // SMTP error message if it failed
$resetLink   = null;    // shown on screen if email fails
$error       = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        try {
            $db = getDB();

            // Rate-limit: max 3 requests per hour per email
            $rateStmt = $db->prepare("
                SELECT COUNT(*) FROM tbl_password_resets pr
                JOIN tbl_users u ON u.user_id = pr.user_id
                WHERE u.email = ? AND pr.created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)
            ");
            $rateStmt->execute([$email]);
            $attempts = (int)$rateStmt->fetchColumn();

            if ($attempts < 3) {
                // Allow Active OR Pending artists — pending artists may also forget their password
                $stmt = $db->prepare("
                    SELECT user_id, full_name, email FROM tbl_users
                    WHERE email = ? AND role = 'Artist' AND status IN ('Active','Pending')
                    LIMIT 1
                ");
                $stmt->execute([$email]);
                $user = $stmt->fetch();

                if ($user) {
                    // Invalidate old unused tokens, create a fresh 1-hour one
                    $db->prepare("DELETE FROM tbl_password_resets WHERE user_id = ? AND used_at IS NULL")
                       ->execute([$user['user_id']]);
                    $token     = bin2hex(random_bytes(32));
                    $expiresAt = date('Y-m-d H:i:s', time() + 3600); // 1 hour
                    $db->prepare("INSERT INTO tbl_password_resets (user_id, token, expires_at) VALUES (?, ?, ?)")
                       ->execute([$user['user_id'], $token, $expiresAt]);

                    $resetLink = BASE_URL . 'artist-reset-password.php?token=' . $token;

                    // Try to send email (synchronous — we need the result to decide what to show)
                    $mailResult = sendArtistResetEmail($user['email'], $user['full_name'], $resetLink, $phpmailerAvailable);
                    $mailSent   = $mailResult['success'];
                    if (!$mailSent) {
                        $mailError = $mailResult['error'] ?? 'Unknown error';
                        @file_put_contents(__DIR__ . '/storage/reset_pending.log',
                            date('Y-m-d H:i:s') . ' | artist-reset | to:' . $user['email'] .
                            ' | link:' . $resetLink . ' | err:' . $mailError . "\n",
                            FILE_APPEND | LOCK_EX);
                    }
                }
            }
            // Always mark as submitted — don't reveal whether email exists
            $submitted = true;
        } catch (Exception $e) {
            $error = 'Something went wrong. Please try again shortly.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password &mdash; Artist Portal &mdash; Lakbay Sining</title>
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
            position: relative; z-index: 10; width: min(440px,100%);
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
        .card-subtitle { font-family:'Cinzel',serif; font-size:0.75rem; letter-spacing:0.18em; text-transform:uppercase; color:#8B5A2B; text-align:center; margin-bottom:0.6rem; }
        .card-desc { text-align:center; font-size:0.82rem; color:#9A7E6B; line-height:1.6; margin-bottom:1.6rem; padding:0 0.25rem; }
        .alert { display:flex; gap:0.6rem; align-items:flex-start; padding:0.78rem 1rem; border-radius:0.65rem; font-size:0.83rem; margin-bottom:1.25rem; line-height:1.45; }
        .alert.error   { background:#FEE2E2; color:#991B1B; border:1px solid #FECACA; }
        .alert.success { background:#DCFCE7; color:#166534; border:1px solid #BBF7D0; }
        .alert.warn    { background:#FEF3C7; color:#92400E; border:1px solid #FDE68A; }
        .field-group { margin-bottom:1rem; }
        .field-label { display:block; font-size:0.7rem; font-weight:700; letter-spacing:0.1em; text-transform:uppercase; color:#8B5A2B; margin-bottom:0.4rem; }
        .input-wrap { position:relative; }
        .input-ico { position:absolute; left:1rem; top:50%; transform:translateY(-50%); color:#C4822A; font-size:0.82rem; pointer-events:none; }
        .field-input { width:100%; padding:0.82rem 1rem 0.82rem 2.6rem; border:1.5px solid rgba(180,100,40,0.28); border-radius:0.65rem; background:rgba(255,255,255,0.75); color:#3D2B1F; font-size:0.92rem; font-family:'Lato',sans-serif; outline:none; transition:border-color 0.22s,box-shadow 0.22s,background 0.22s; }
        .field-input:focus { border-color:#C4822A; background:#fff; box-shadow:0 0 0 3px rgba(196,130,42,0.18); }
        .field-input::placeholder { color:#C0A080; font-style:italic; }
        .btn-submit { width:100%; padding:0.9rem; background:linear-gradient(135deg,#8B5A2B,#C4822A); color:#fff; border:none; border-radius:0.65rem; font-family:'Cinzel',serif; font-size:0.9rem; font-weight:700; letter-spacing:0.18em; cursor:pointer; transition:opacity 0.2s,transform 0.15s,box-shadow 0.2s; box-shadow:0 4px 15px rgba(139,90,43,0.4); display:flex; align-items:center; justify-content:center; gap:0.6rem; }
        .btn-submit:hover:not(:disabled) { opacity:0.92; transform:translateY(-1px); }
        .btn-submit:disabled { opacity:0.65; cursor:not-allowed; }
        .spinner { width:16px; height:16px; border:2px solid rgba(255,255,255,0.4); border-top-color:#fff; border-radius:50%; animation:spin 0.7s linear infinite; display:none; }
        @keyframes spin { to { transform:rotate(360deg); } }
        .back-link { text-align:center; margin-top:1.25rem; font-size:0.82rem; }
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

    <h1 class="card-title">Forgot Password?</h1>
    <p class="card-subtitle">Artist Portal</p>

    <?php if ($submitted): ?>

        <?php if ($mailSent): ?>
            <!-- Email sent successfully -->
            <div class="alert success">
                <i class="fas fa-envelope-circle-check" style="flex-shrink:0;margin-top:0.1rem;"></i>
                <span>Reset link sent! Check your inbox (and spam folder) for an email from us. The link expires in <strong>1 hour</strong>.</span>
            </div>

        <?php elseif ($resetLink): ?>
            <!-- Email failed — show the link directly on screen -->
            <div class="alert warn" style="flex-direction:column;gap:0.5rem;">
                <div style="display:flex;gap:0.6rem;align-items:flex-start;">
                    <i class="fas fa-triangle-exclamation" style="flex-shrink:0;margin-top:0.15rem;"></i>
                    <span>We couldn't send the email automatically. No worries — use the link below to reset your password right now. It expires in <strong>1 hour</strong>.</span>
                </div>
                <a href="<?php echo htmlspecialchars($resetLink); ?>"
                   style="display:block;margin-top:0.4rem;padding:0.75rem 1rem;background:#8B5A2B;color:#fff;border-radius:0.55rem;text-align:center;font-weight:700;text-decoration:none;font-size:0.9rem;word-break:break-all;">
                    <i class="fas fa-key"></i> Reset My Password
                </a>
                <p style="font-size:0.72rem;color:#92400E;margin:0;text-align:center;">
                    Or copy this link: <span style="font-family:monospace;font-size:0.68rem;word-break:break-all;"><?php echo htmlspecialchars($resetLink); ?></span>
                </p>
            </div>

        <?php else: ?>
            <!-- Email not found — generic message (don't reveal if email exists) -->
            <div class="alert success">
                <i class="fas fa-envelope-circle-check" style="flex-shrink:0;margin-top:0.1rem;"></i>
                <span>If an account with that email exists, reset instructions have been sent. Check your inbox and spam folder.</span>
            </div>
        <?php endif; ?>

        <div class="back-link"><a href="artist-login.php"><i class="fas fa-arrow-left fa-xs"></i> Back to Artist Login</a></div>

    <?php else: ?>
        <p class="card-desc">Enter your registered email address. We'll send you a reset link — or show it here if email isn't available.</p>

        <?php if ($error): ?>
            <div class="alert error"><i class="fas fa-circle-exclamation" style="flex-shrink:0;"></i> <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" id="fpForm" novalidate>
            <div class="field-group">
                <label class="field-label" for="email">Email Address</label>
                <div class="input-wrap">
                    <i class="fas fa-envelope input-ico"></i>
                    <input type="email" id="email" name="email" class="field-input"
                           placeholder="your@email.com"
                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                           autocomplete="email" required autofocus>
                </div>
            </div>
            <button type="submit" class="btn-submit" id="fpBtn">
                <div class="spinner" id="fpSpinner"></div>
                <span id="fpBtnText"><i class="fas fa-paper-plane"></i> Send Reset Link</span>
            </button>
        </form>

        <div class="back-link" style="margin-top:1.5rem;">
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
    var form = document.getElementById('fpForm');
    if (!form) return;
    form.addEventListener('submit', function (e) {
        var email = document.getElementById('email').value.trim();
        if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            e.preventDefault();
            document.getElementById('email').style.borderColor = '#EF4444';
            document.getElementById('email').style.boxShadow  = '0 0 0 3px rgba(239,68,68,0.15)';
            return;
        }
        var btn = document.getElementById('fpBtn');
        btn.disabled = true;
        document.getElementById('fpSpinner').style.display = 'block';
        document.getElementById('fpBtnText').innerHTML = 'Sending…';
    });
    document.getElementById('email').addEventListener('input', function () {
        this.style.borderColor = ''; this.style.boxShadow = '';
    });
})();
</script>
</body>
</html>
