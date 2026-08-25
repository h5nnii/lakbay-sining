<?php
/**
 * One-time PHPMailer auto-installer for Lakbay Sining
 * Visit this page once, then delete it.
 */
$dir   = __DIR__ . '/vendor/phpmailer/';
$files = [
    'PHPMailer.php' => 'https://raw.githubusercontent.com/PHPMailer/PHPMailer/master/src/PHPMailer.php',
    'SMTP.php'      => 'https://raw.githubusercontent.com/PHPMailer/PHPMailer/master/src/SMTP.php',
    'Exception.php' => 'https://raw.githubusercontent.com/PHPMailer/PHPMailer/master/src/Exception.php',
];

$results = [];
$allOk   = true;

if (!is_dir($dir)) mkdir($dir, 0755, true);

foreach ($files as $name => $url) {
    $dest = $dir . $name;
    if (file_exists($dest)) {
        $results[$name] = ['ok' => true, 'msg' => 'Already exists — skipped.'];
        continue;
    }
    $content = @file_get_contents($url);
    if ($content && strlen($content) > 500) {
        file_put_contents($dest, $content);
        $results[$name] = ['ok' => true, 'msg' => 'Downloaded successfully.'];
    } else {
        $results[$name] = ['ok' => false, 'msg' => 'Download failed.'];
        $allOk = false;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Mail Setup — Lakbay Sining</title>
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@400;700&family=Cinzel:wght@600&display=swap" rel="stylesheet">
    <style>
        body { margin:0; min-height:100vh; background:linear-gradient(135deg,#3D2B1F,#5C4033,#C8A165);
               font-family:'Lato',sans-serif; display:flex; align-items:center; justify-content:center; padding:1rem; }
        .box { background:#F5F1E8; border-radius:1rem; padding:2.5rem; max-width:560px; width:100%; box-shadow:0 20px 60px rgba(0,0,0,0.4); }
        h1 { font-family:'Cinzel',serif; color:#5C4033; font-size:1.3rem; margin:0 0 1.5rem; }
        .row { display:flex; align-items:center; gap:0.75rem; padding:0.65rem 0.9rem; border-radius:0.5rem; margin-bottom:0.5rem; font-size:0.9rem; }
        .row.ok  { background:#DCFCE7; color:#166534; }
        .row.err { background:#FEE2E2; color:#991B1B; }
        .row strong { flex-shrink:0; font-family:monospace; }
        .next { margin-top:1.5rem; background:#EDE8DC; border-radius:0.6rem; padding:1.25rem 1.5rem; }
        .next h2 { font-family:'Cinzel',serif; font-size:0.95rem; color:#5C4033; margin:0 0 0.75rem; }
        .next ol { margin:0; padding-left:1.25rem; color:#3D2B1F; font-size:0.88rem; line-height:2; }
        .next code { background:#fff; padding:0.1rem 0.4rem; border-radius:0.25rem; font-size:0.82rem; color:#C0392B; }
        .btn { display:inline-block; margin-top:1.25rem; padding:0.65rem 1.5rem; background:#C8A165; color:#fff; border-radius:0.5rem; text-decoration:none; font-weight:700; }
        .success-banner { background:#DCFCE7; color:#166534; border-radius:0.5rem; padding:0.85rem 1rem; margin-bottom:1.25rem; font-weight:700; }
        .error-banner  { background:#FEE2E2; color:#991B1B; border-radius:0.5rem; padding:0.85rem 1rem; margin-bottom:1.25rem; font-weight:700; }
    </style>
</head>
<body>
<div class="box">
    <h1>📬 PHPMailer Setup</h1>

    <?php if ($allOk): ?>
        <div class="success-banner">✅ PHPMailer is ready!</div>
    <?php else: ?>
        <div class="error-banner">⚠️ Some files failed to download. Check your internet connection and refresh.</div>
    <?php endif; ?>

    <?php foreach ($results as $name => $r): ?>
        <div class="row <?php echo $r['ok'] ? 'ok' : 'err'; ?>">
            <strong><?php echo $name; ?></strong>
            <span><?php echo $r['ok'] ? '✓' : '✗'; ?> <?php echo $r['msg']; ?></span>
        </div>
    <?php endforeach; ?>

    <?php if ($allOk): ?>
    <div class="next">
        <h2>One last thing — fill in your Gmail:</h2>
        <ol>
            <li>Open <code>config/mail.php</code> in your project</li>
            <li>Replace <code>your_email@gmail.com</code> with your Gmail address</li>
            <li>Go to <a href="https://myaccount.google.com/apppasswords" target="_blank" style="color:#A07842;">myaccount.google.com/apppasswords</a><br>
                (needs 2-Step Verification ON first — <a href="https://myaccount.google.com/signinoptions/two-step-verification" target="_blank" style="color:#A07842;">enable it here</a>)</li>
            <li>Create an App Password → name it <strong>Lakbay Sining</strong></li>
            <li>Copy the 16-character password into <code>config/mail.php</code></li>
        </ol>
    </div>
    <a class="btn" href="register.php">Go to Registration</a>
    <?php endif; ?>
</div>
</body>
</html>
