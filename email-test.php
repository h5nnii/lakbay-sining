<?php
/**
 * SMTP diagnostic — DELETE this file before deploying.
 * Open it in browser: http://localhost/lakbayy_siningg/email-test.php
 */
if (!isset($_GET['run'])) {
    echo '<form method="GET">
        <input type="hidden" name="run" value="1">
        <label>Send test to: <input type="email" name="to" value="" size="40" placeholder="your@email.com"></label><br><br>
        <button type="submit">Run SMTP Test</button>
    </form>';
    exit;
}

require_once __DIR__ . '/config/mail.php';
require_once __DIR__ . '/vendor/phpmailer/PHPMailer.php';
require_once __DIR__ . '/vendor/phpmailer/SMTP.php';
require_once __DIR__ . '/vendor/phpmailer/Exception.php';

$to = trim($_GET['to'] ?? '');
if (!$to || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
    die('Please enter a valid "to" email address in the form.');
}

echo '<pre>';
echo "Testing SMTP connection to: " . MAIL_HOST . ":" . MAIL_PORT . "\n";
echo "Auth username: " . MAIL_USERNAME . "\n";
echo "From email:    " . MAIL_FROM_EMAIL . "\n";
echo "Sending to:    $to\n\n";

try {
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    $mail->SMTPDebug  = 2; // full SMTP conversation
    $mail->Debugoutput = function($str, $level) {
        echo htmlspecialchars($str) . "\n";
    };
    $mail->isSMTP();
    $mail->Host       = MAIL_HOST;
    $mail->SMTPAuth   = true;
    $mail->Username   = MAIL_USERNAME;
    $mail->Password   = MAIL_PASSWORD;
    $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = MAIL_PORT;
    $mail->Timeout    = 20;
    $mail->CharSet    = 'UTF-8';
    $mail->setFrom(MAIL_FROM_EMAIL, 'Lakbay Sining Test');
    $mail->addAddress($to);
    $mail->isHTML(false);
    $mail->Subject = 'SMTP Test — Lakbay Sining';
    $mail->Body    = 'This is a test email from Lakbay Sining SMTP diagnostic.';
    $mail->send();
    echo "\n\n✅ SUCCESS — email sent to $to\n";
} catch (\Exception $e) {
    echo "\n\n❌ FAILED — " . htmlspecialchars($e->getMessage()) . "\n";
    echo "Error info: " . htmlspecialchars($mail->ErrorInfo) . "\n";
}

echo '</pre>';
echo '<br><a href="email-test.php">Run another test</a>';
