<?php
// Copy to config/secrets.php (gitignored) and fill in real values.
// On Hostinger: upload secrets.php with FileZilla.
// On Vercel: set these same keys under Project Settings -> Environment Variables.
return [
    'DB_HOST'         => 'localhost',   // Vercel: your Hostinger remote MySQL host (e.g. srvXXXX.hstgr.io)
    'DB_PORT'         => '3306',
    'DB_USER'         => '',
    'DB_PASS'         => '',
    'DB_NAME'         => '',
    'RECOVERY_KEY'    => '',            // secret for /recover.php
    'MAIL_USERNAME'   => '',            // Gmail address
    'MAIL_PASSWORD'   => '',            // 16-char Gmail App Password
    'MAIL_FROM_EMAIL' => '',
];
