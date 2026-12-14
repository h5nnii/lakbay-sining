<?php
require_once __DIR__ . '/constants.php';
/**
 * Mail configuration — Gmail SMTP via PHPMailer
 * Fill in your Gmail address and App Password below.
 */

define('MAIL_HOST',       'smtp.gmail.com');
define('MAIL_PORT',       587);
define('MAIL_USERNAME',   app_secret('MAIL_USERNAME'));
define('MAIL_PASSWORD',   app_secret('MAIL_PASSWORD'));
define('MAIL_FROM_EMAIL', app_secret('MAIL_FROM_EMAIL'));
define('MAIL_FROM_NAME',  'Lakbay Sining Cultural Art Hub');
