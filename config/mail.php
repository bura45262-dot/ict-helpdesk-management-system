<?php
/**
 * Mail configuration
 * Update these values to match your mail server / hosting settings.
 *
 * For local dev (XAMPP/WAMP) you can use a tool like MailHog or Mailtrap,
 * or configure php.ini sendmail_path to point to a local mail catcher.
 *
 * For production, set MAIL_FROM to a real address on your domain.
 */
define('MAIL_FROM',      'noreply@bura-helpdesk.com');
define('MAIL_FROM_NAME', 'BURA ICT Helpdesk');
define('SITE_NAME',      'BURA ICT Helpdesk');

if (!empty($_SERVER['HTTP_HOST'])) {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    $basePath = preg_replace('#/pages$#', '', rtrim($scriptDir, '/'));
    define('SITE_URL', $scheme . '://' . $_SERVER['HTTP_HOST'] . $basePath);
} else {
    define('SITE_URL', 'http://localhost/ict-helpdesk-management-system'); // no trailing slash
}
