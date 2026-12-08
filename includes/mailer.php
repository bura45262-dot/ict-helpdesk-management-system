<?php
/**
 * Simple mailer helper using PHP's built-in mail().
 * Sends HTML emails with a consistent branded template.
 */
require_once __DIR__ . '/../config/mail.php';

/**
 * Send a branded HTML email.
 *
 * @param string $toEmail   Recipient email address
 * @param string $toName    Recipient display name
 * @param string $subject   Email subject
 * @param string $bodyHtml  Inner HTML content (injected into the template)
 * @return bool             True if mail() accepted the message
 */
function sendMail(string $toEmail, string $toName, string $subject, string $bodyHtml): bool
{
    $fromName  = str_replace(["\r", "\n"], '', MAIL_FROM_NAME);
    $fromEmail = str_replace(["\r", "\n"], '', MAIL_FROM);
    $siteName  = htmlspecialchars(SITE_NAME, ENT_QUOTES, 'UTF-8');
    $safeSubj  = htmlspecialchars($subject, ENT_QUOTES, 'UTF-8');
    $year      = date('Y');

    $html = <<<HTML
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>{$safeSubj}</title>
</head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:'Segoe UI',Arial,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:40px 0;">
  <tr><td align="center">
    <table width="560" cellpadding="0" cellspacing="0" style="background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 4px 24px rgba(0,0,0,.08);">
      <!-- Header -->
      <tr>
        <td style="background:linear-gradient(135deg,#1e3a8a,#2563eb);padding:32px 40px;text-align:center;">
          <div style="font-size:28px;margin-bottom:8px;">🎧</div>
          <h1 style="margin:0;color:#fff;font-size:1.3rem;font-weight:700;letter-spacing:.5px;">{$siteName}</h1>
        </td>
      </tr>
      <!-- Body -->
      <tr>
        <td style="padding:36px 40px;color:#1e293b;font-size:.95rem;line-height:1.7;">
          {$bodyHtml}
        </td>
      </tr>
      <!-- Footer -->
      <tr>
        <td style="background:#f8fafc;padding:20px 40px;text-align:center;border-top:1px solid #e2e8f0;">
          <p style="margin:0;font-size:.78rem;color:#94a3b8;">&copy; {$year} {$siteName}. All rights reserved.</p>
          <p style="margin:4px 0 0;font-size:.78rem;color:#cbd5e1;">This is an automated message — please do not reply.</p>
        </td>
      </tr>
    </table>
  </td></tr>
</table>
</body>
</html>
HTML;

    $headers  = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "From: {$fromName} <{$fromEmail}>\r\n";
    $headers .= "Reply-To: {$fromEmail}\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();

    $cleanName = str_replace(["\r", "\n"], '', $toName);
    $cleanMail = str_replace(["\r", "\n"], '', $toEmail);
    $to = $cleanName !== '' ? "{$cleanName} <{$cleanMail}>" : $cleanMail;

    return @mail($to, str_replace(["\r", "\n"], '', $subject), $html, $headers);
}

/**
 * Send a password-changed confirmation email.
 */
function sendPasswordChangedEmail(string $toEmail, string $toName): bool
{
    $siteName = htmlspecialchars(SITE_NAME, ENT_QUOTES, 'UTF-8');
    $siteUrl  = htmlspecialchars(SITE_URL, ENT_QUOTES, 'UTF-8');
    $safeName = htmlspecialchars($toName, ENT_QUOTES, 'UTF-8');
    $time     = date('F j, Y \a\t H:i T');

    $body = <<<HTML
<p>Hi <strong>{$safeName}</strong>,</p>
<p>This is a confirmation that your <strong>{$siteName}</strong> account password was successfully changed.</p>

<table width="100%" cellpadding="0" cellspacing="0" style="margin:24px 0;">
  <tr>
    <td style="background:#f0fdf4;border-left:4px solid #22c55e;border-radius:8px;padding:16px 20px;">
      <p style="margin:0;font-size:.85rem;color:#166534;">
        <strong>✅ Password changed on:</strong><br>{$time}
      </p>
    </td>
  </tr>
</table>

<p>If you made this change, no further action is needed.</p>
<p style="background:#fef2f2;border-left:4px solid #ef4444;border-radius:8px;padding:16px 20px;font-size:.88rem;color:#991b1b;">
  <strong>⚠️ Didn't make this change?</strong><br>
  Your account may be compromised. Contact your administrator immediately or reset your password.
</p>

<p style="text-align:center;margin-top:28px;">
  <a href="{$siteUrl}/index.php" style="display:inline-block;padding:12px 28px;background:#2563eb;color:#fff;border-radius:10px;text-decoration:none;font-weight:600;font-size:.9rem;">Go to Login</a>
</p>
HTML;

    return sendMail($toEmail, $toName, 'Password Changed — ' . $siteName, $body);
}

/**
 * Send OTP verification code for password reset.
 */
function sendOtpEmail(string $toEmail, string $toName, string $otp): bool
{
    $siteName = htmlspecialchars(SITE_NAME, ENT_QUOTES, 'UTF-8');
    $safeName = htmlspecialchars($toName, ENT_QUOTES, 'UTF-8');
    $safeOtp  = htmlspecialchars($otp, ENT_QUOTES, 'UTF-8');

    $body = <<<HTML
<p>Hi <strong>{$safeName}</strong>,</p>
<p>We received a request to reset your <strong>{$siteName}</strong> account password.</p>
<p>Use the verification code below to continue. It expires in <strong>10 minutes</strong>.</p>

<table width="100%" cellpadding="0" cellspacing="0" style="margin:28px 0;">
  <tr>
    <td align="center">
      <div style="display:inline-block;background:#1e3a8a;border-radius:14px;padding:24px 48px;">
        <p style="margin:0 0 6px;font-size:.78rem;color:#93c5fd;letter-spacing:2px;text-transform:uppercase;font-weight:600;">Verification Code</p>
        <p style="margin:0;font-size:2.8rem;font-weight:800;color:#fff;letter-spacing:10px;font-family:monospace;">{$safeOtp}</p>
      </div>
    </td>
  </tr>
</table>

<p style="font-size:.88rem;color:#64748b;text-align:center;">Enter this code on the password reset page to proceed.</p>

<p style="background:#fef2f2;border-left:4px solid #ef4444;border-radius:8px;padding:14px 18px;font-size:.85rem;color:#991b1b;margin-top:24px;">
  <strong>⚠️ Didn't request this?</strong><br>
  Ignore this email — your password will not change. If you're concerned, contact your administrator.
</p>
HTML;

    return sendMail($toEmail, $toName, 'Your Password Reset Code — ' . $siteName, $body);
}

/**
 * Send a password reset confirmation email (after forgot-password flow).
 */
function sendPasswordResetEmail(string $toEmail, string $toName): bool
{
    $siteName = htmlspecialchars(SITE_NAME, ENT_QUOTES, 'UTF-8');
    $siteUrl  = htmlspecialchars(SITE_URL, ENT_QUOTES, 'UTF-8');
    $safeName = htmlspecialchars($toName, ENT_QUOTES, 'UTF-8');
    $time     = date('F j, Y \a\t H:i T');

    $body = <<<HTML
<p>Hi <strong>{$safeName}</strong>,</p>
<p>Your <strong>{$siteName}</strong> account password has been reset successfully.</p>

<table width="100%" cellpadding="0" cellspacing="0" style="margin:24px 0;">
  <tr>
    <td style="background:#eff6ff;border-left:4px solid #2563eb;border-radius:8px;padding:16px 20px;">
      <p style="margin:0;font-size:.85rem;color:#1d4ed8;">
        <strong>🔑 Password reset on:</strong><br>{$time}
      </p>
    </td>
  </tr>
</table>

<p>You can now log in with your new password.</p>
<p style="background:#fef2f2;border-left:4px solid #ef4444;border-radius:8px;padding:16px 20px;font-size:.88rem;color:#991b1b;">
  <strong>⚠️ Didn't request this reset?</strong><br>
  Contact your administrator immediately — someone may have accessed your account.
</p>

<p style="text-align:center;margin-top:28px;">
  <a href="{$siteUrl}/index.php" style="display:inline-block;padding:12px 28px;background:#2563eb;color:#fff;border-radius:10px;text-decoration:none;font-weight:600;font-size:.9rem;">Login Now</a>
</p>
HTML;

    return sendMail($toEmail, $toName, 'Password Reset Successful — ' . $siteName, $body);
}
