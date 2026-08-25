<?php
/**
 * Email Verification Handler — Lakbay Sining
 * GET  ?token=xxx&email=xxx  → confirm token, show success/fail page
 * POST action=send            → generate token, send link email
 * POST action=check           → poll: has the email been verified yet?
 */
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/config/mail.php';

// PHPMailer autoload (manual install — 3 files in vendor/phpmailer/)
$phpmailerPath = __DIR__ . '/vendor/phpmailer/PHPMailer.php';
$phpmailerAvailable = file_exists($phpmailerPath);
if ($phpmailerAvailable) {
    require_once $phpmailerPath;
    require_once __DIR__ . '/vendor/phpmailer/SMTP.php';
    require_once __DIR__ . '/vendor/phpmailer/Exception.php';
}

/**
 * Send a verification email using PHPMailer (Gmail SMTP).
 * Falls back to PHP mail() if PHPMailer is not installed yet.
 * Returns ['sent' => bool, 'error' => string|null]
 */
function sendVerificationEmail(string $toEmail, string $verifyLink): array {
    global $phpmailerAvailable;

    if ($phpmailerAvailable) {
        try {
            $mail = new PHPMailer\PHPMailer\PHPMailer(true);
            $mail->isSMTP();
            $mail->Host       = MAIL_HOST;
            $mail->SMTPAuth   = true;
            $mail->Username   = MAIL_USERNAME;
            $mail->Password   = MAIL_PASSWORD;
            $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = MAIL_PORT;

            $mail->setFrom(MAIL_FROM_EMAIL, MAIL_FROM_NAME);
            $mail->addAddress($toEmail);
            $mail->isHTML(true);
            $mail->Subject = 'Lakbay Sining — Verify Your Email Address';
            $mail->Body    = '
<!DOCTYPE html>
<html><body style="margin:0;padding:0;background:#f5f1e8;font-family:Arial,sans-serif;">
<div style="max-width:520px;margin:2rem auto;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,0.1);">
  <div style="background:linear-gradient(135deg,#5C4033,#7A5C4A);padding:2rem;text-align:center;">
    <h1 style="color:#C8A165;font-size:1.4rem;margin:0;letter-spacing:1px;">Lakbay Sining Cultural Art Hub</h1>
    <p style="color:rgba(245,241,232,0.75);font-size:0.85rem;margin:0.5rem 0 0;">Email Verification</p>
  </div>
  <div style="padding:2rem;">
    <p style="color:#3D2B1F;font-size:1rem;">Hello,</p>
    <p style="color:#5C4033;line-height:1.6;">Thank you for registering with <strong>Lakbay Sining Cultural Art Hub</strong>! Please verify your email address by clicking the button below.</p>
    <div style="text-align:center;margin:2rem 0;">
      <a href="' . $verifyLink . '" style="display:inline-block;padding:0.85rem 2.5rem;background:linear-gradient(135deg,#A07842,#C8A165);color:#fff;text-decoration:none;border-radius:8px;font-weight:700;font-size:1rem;letter-spacing:0.5px;">
        ✓ Verify My Email
      </a>
    </div>
    <p style="color:#9A7E6B;font-size:0.82rem;">This link expires in <strong>30 minutes</strong>. If you did not register, you can safely ignore this email.</p>
    <hr style="border:none;border-top:1px solid #EDE8DC;margin:1.5rem 0;">
    <p style="color:#C8A0A0;font-size:0.75rem;text-align:center;">If the button does not work, copy and paste this link:<br>
      <a href="' . $verifyLink . '" style="color:#A07842;word-break:break-all;">' . $verifyLink . '</a>
    </p>
  </div>
  <div style="background:#EDE8DC;padding:1rem;text-align:center;">
    <p style="color:#9A7E6B;font-size:0.75rem;margin:0;">&copy; ' . date('Y') . ' Lakbay Sining Cultural Art Hub &mdash; San Juan, Batangas</p>
  </div>
</div>
</body></html>';
            $mail->AltBody = "Hello,\n\nVerify your email for Lakbay Sining:\n\n{$verifyLink}\n\nThis link expires in 30 minutes.\n\n— Lakbay Sining Cultural Art Hub";

            $mail->send();
            return ['sent' => true, 'error' => null];
        } catch (\Exception $e) {
            return ['sent' => false, 'error' => $e->getMessage()];
        }
    }

    // Fallback: PHP mail() (won't work on localhost without a mail server)
    $subject = 'Lakbay Sining — Verify Your Email Address';
    $body    = "Hello,\n\nVerify your email by clicking:\n\n{$verifyLink}\n\nExpires in 30 minutes.\n\n— Lakbay Sining Cultural Art Hub";
    $headers = "From: noreply@lakbaysining.com\r\nContent-Type: text/plain; charset=UTF-8";
    $sent    = @mail($toEmail, $subject, $body, $headers);
    return ['sent' => $sent, 'error' => $sent ? null : 'mail() failed — PHPMailer not installed.'];
}

$db = getDB();

/* ══ GET: Token confirmation (user clicked link in email) ══════════════════ */
if ($_SERVER['REQUEST_METHOD'] === 'GET' && !empty($_GET['token'])) {
    $token = trim($_GET['token']);
    $email = trim($_GET['email'] ?? '');

    $ok     = false;
    $errMsg = '';

    if ($email && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        try {
            $row = $db->prepare("SELECT id FROM tbl_email_verifications
                                 WHERE email=? AND code=? AND expires_at > NOW() AND verified_at IS NULL
                                 ORDER BY id DESC LIMIT 1");
            $row->execute([$email, $token]);
            $record = $row->fetch();

            if ($record) {
                $db->prepare("UPDATE tbl_email_verifications SET verified_at=NOW() WHERE id=?")
                   ->execute([$record['id']]);
                $_SESSION['verified_email'] = $email;
                $ok = true;
            } else {
                $errMsg = 'This verification link has expired or has already been used. Please go back and request a new one.';
            }
        } catch (Exception $e) {
            $errMsg = 'A database error occurred. Please contact the site administrator. (' . $e->getMessage() . ')';
        }
    } else {
        $errMsg = 'Invalid verification link.';
    }
    ?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $ok ? 'Email Verified' : 'Verification Failed'; ?> — Lakbay Sining</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous">
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600&family=Lato:wght@400;700&display=swap" rel="stylesheet">
    <style>
        body { margin:0; min-height:100vh; display:flex; align-items:center; justify-content:center;
               background:linear-gradient(135deg,#3D2B1F,#5C4033,#C8A165); font-family:'Lato',sans-serif; padding:1rem; }
        .box { background:#F5F1E8; border-radius:1.2rem; padding:3rem 2.5rem; max-width:440px;
               width:100%; text-align:center; box-shadow:0 20px 60px rgba(0,0,0,0.4); }
        .ico  { font-size:4rem; margin-bottom:1rem; }
        .ok   { color:#16a34a; }
        .err  { color:#C0392B; }
        h1    { font-family:'Cinzel',serif; font-size:1.4rem; color:#3D2B1F; margin:0 0 0.75rem; }
        p     { color:#5C4033; line-height:1.6; margin:0 0 1.25rem; }
        .note { border-radius:0.5rem; padding:0.85rem 1rem; font-size:0.85rem; line-height:1.5; }
        .note.success { background:#DCFCE7; color:#166534; }
        .note.danger  { background:#FEE2E2; color:#991B1B; }
        .btn  { display:inline-block; margin-top:1.25rem; padding:0.65rem 1.75rem;
                background:#C8A165; color:#fff; border-radius:0.5rem;
                text-decoration:none; font-weight:700; font-size:0.95rem; }
    </style>
</head>
<body>
<div class="box">
    <?php if ($ok): ?>
        <div class="ico ok"><i class="fas fa-circle-check"></i></div>
        <h1>Email Verified!</h1>
        <p>Your email address has been successfully confirmed.</p>
        <div class="note success">
            <i class="fas fa-arrow-left"></i>
            You can <strong>close this tab</strong> and return to your registration form — it will detect this automatically within a few seconds.
        </div>
        <a class="btn" href="<?php echo BASE_URL; ?>register.php">Back to Registration</a>
    <?php else: ?>
        <div class="ico err"><i class="fas fa-circle-xmark"></i></div>
        <h1>Verification Failed</h1>
        <p><?php echo htmlspecialchars($errMsg); ?></p>
        <div class="note danger">
            <i class="fas fa-rotate-right"></i>
            Please return to the registration page and click <strong>"Send Verification Link"</strong> again.
        </div>
        <a class="btn" href="<?php echo BASE_URL; ?>register.php">Back to Registration</a>
    <?php endif; ?>
</div>
</body>
</html>
    <?php
    exit;
}

/* ══ POST: AJAX actions ════════════════════════════════════════════════════ */
header('Content-Type: application/json');

$action = $_POST['action'] ?? '';
$email  = trim($_POST['email'] ?? '');

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email address.']);
    exit;
}

/* ── SEND ─────────────────────────────────────────────────────────────────── */
if ($action === 'send') {
    $token      = null;
    $verifyLink = null;

    try {
        // Rate limit: max 3 per 10 minutes
        $recent = $db->prepare("SELECT COUNT(*) FROM tbl_email_verifications
                                WHERE email=? AND created_at > DATE_SUB(NOW(), INTERVAL 10 MINUTE)");
        $recent->execute([$email]);
        if ((int)$recent->fetchColumn() >= 3) {
            echo json_encode(['success' => false, 'message' => 'Too many attempts. Please wait 10 minutes before trying again.']);
            exit;
        }

        // Check not already registered
        $exists = $db->prepare("SELECT COUNT(*) FROM tbl_users WHERE email=?");
        $exists->execute([$email]);
        if ((int)$exists->fetchColumn() > 0) {
            echo json_encode(['success' => false, 'message' => 'This email is already registered. Please log in instead.']);
            exit;
        }

        $token   = bin2hex(random_bytes(32)); // 64-char hex token
        $expires = date('Y-m-d H:i:s', strtotime('+30 minutes'));

        $db->prepare("DELETE FROM tbl_email_verifications WHERE email=? AND verified_at IS NULL")->execute([$email]);
        $db->prepare("INSERT INTO tbl_email_verifications (email, code, expires_at) VALUES (?,?,?)")
           ->execute([$email, $token, $expires]);

    } catch (Exception $e) {
        // Database error (e.g. table not found). Return JSON so the JS can display it.
        echo json_encode([
            'success' => false,
            'message' => 'Database error — ' . $e->getMessage()
                       . '. Please contact the site administrator.',
        ]);
        exit;
    }

    $verifyLink = BASE_URL . 'verify-email.php?token=' . $token . '&email=' . urlencode($email);

    $result   = sendVerificationEmail($email, $verifyLink);
    $mailSent = $result['sent'];

    // Show the verification link as a fallback whenever mail fails,
    // so the user can still complete registration even if SMTP is down.
    $devMode = !$phpmailerAvailable || !$mailSent;
    echo json_encode([
        'success'   => true,
        'message'   => $mailSent
            ? "A verification link was sent to {$email}. Check your inbox (and spam folder) then click the button below."
            : "⚠️ Could not send email automatically. " . ($result['error'] ? "({$result['error']}) " : "") . "Use the link below to verify manually.",
        'dev_link'  => $devMode ? $verifyLink : null,
        'mail_sent' => $mailSent,
    ]);
    exit;
}

/* ── CHECK ────────────────────────────────────────────────────────────────── */
if ($action === 'check') {
    try {
        $chk = $db->prepare("SELECT id FROM tbl_email_verifications
                             WHERE email=? AND verified_at IS NOT NULL
                             ORDER BY id DESC LIMIT 1");
        $chk->execute([$email]);
        if ($chk->fetch()) {
            $_SESSION['verified_email'] = $email;
            echo json_encode(['success' => true, 'verified' => true, 'message' => 'Email verified!']);
        } else {
            echo json_encode(['success' => true, 'verified' => false]);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'verified' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Unknown action.']);
