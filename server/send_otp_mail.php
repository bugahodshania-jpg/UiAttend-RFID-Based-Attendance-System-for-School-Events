<?php
// Helper to send an OTP email via PHPMailer (Gmail SMTP).
require_once __DIR__ . '/../vendor/autoload.php';
// mail_config.php holds the Gmail app password and is not in git.
// Copy mail_config.example.php to mail_config.php and fill it in.
if (is_file(__DIR__ . '/mail_config.php')) {
    require_once __DIR__ . '/mail_config.php';
} else {
    error_log('UiAttend mail: server/mail_config.php is missing; copy mail_config.example.php and add the Gmail app password.');
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function uiattend_smtp_config($key) {
    if (is_file(__DIR__ . '/mail_config.php')) {
        require_once __DIR__ . '/mail_config.php';
    }
    $config = $GLOBALS[$key] ?? [];
    return is_array($config) ? $config : [];
}

function uiattend_send_smtp_mail(array $config, $toEmail, $subject, $htmlBody, $altBody, $logName) {
    $mail = new PHPMailer(true);
    try {
        $fromEmail = trim((string)($config['from_email'] ?? ''));
        $toEmail = trim((string)$toEmail);
        if ($fromEmail === '' || !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
            error_log('UiAttend ' . $logName . ' mail failed: missing From address');
            return false;
        }
        if ($toEmail === '' || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            error_log('UiAttend ' . $logName . ' mail failed: invalid To address');
            return false;
        }

        $mail->isSMTP();
        $mail->Host       = $config['host'] ?? 'smtp.gmail.com';
        $mail->SMTPAuth   = $config['smtp_auth'] ?? true;
        $mail->Username   = $config['username'] ?? '';
        $mail->Password   = $config['password'] ?? '';
        $mail->SMTPSecure = $config['smtp_secure'] ?? 'tls';
        $mail->Port       = $config['port'] ?? 587;
        $mail->Timeout    = 20;

        // The local XAMPP CA bundle does not trust Gmail's current certificate,
        // so peer verification is disabled for this deployment.
        $mail->SMTPOptions = [
            'ssl' => [
                'verify_peer'       => false,
                'verify_peer_name'  => false,
                'allow_self_signed' => true,
            ],
        ];

        $mail->setFrom($fromEmail, $config['from_name'] ?? 'UiAttend');
        $mail->addAddress($toEmail);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $htmlBody;
        $mail->AltBody = $altBody;

        $mail->send();
        return true;
    } catch (\Throwable $e) {
        $detail = trim((string)$mail->ErrorInfo);
        if ($detail === '') {
            $detail = $e->getMessage();
        }
        error_log('UiAttend ' . $logName . ' mail failed: ' . $detail);
        return false;
    }
}

function send_otp_email($toEmail, $otp) {
    $config = uiattend_smtp_config('MAIL_CONFIG');
    $safeOtp = htmlspecialchars((string)$otp);
    $html = '<p>Hello,</p>'
          . '<p>Your one-time password (OTP) to complete your account recovery is:</p>'
          . '<h2 style="letter-spacing:6px;color:#2563eb;">' . $safeOtp . '</h2>'
          . '<p>This code is valid for <strong>10 minutes</strong>. Do not share it with anyone.</p>'
          . '<p>If you did not request this, please ignore this email.</p>'
          . '<p>&mdash; UiAttend Team</p>';
    $alt = 'Your UiAttend account recovery OTP is: ' . $otp . '. Valid for 10 minutes.';

    return uiattend_send_smtp_mail(
        $config,
        $toEmail,
        'Your UiAttend Account Recovery OTP',
        $html,
        $alt,
        'recovery OTP'
    );
}

function send_superadmin_awaiting_privileges_email($toEmail, $actorName, $actorUsername) {
    $config = uiattend_smtp_config('MAIL_CONFIG');
    $safeName = htmlspecialchars((string)$actorName);
    $safeUser = htmlspecialchars((string)$actorUsername);
    $html = '<p>Hello,</p>'
          . '<p><strong>' . $safeName . '</strong> (@' . $safeUser . ') has completed SuperAdmin account details.</p>'
          . '<p>The account stays <strong>Inactive</strong> until you transfer Active Super Admin privileges.</p>'
          . '<p>Open <strong>Users Management</strong> and choose <strong>Roles and Privileges</strong> on that SuperAdmin account. The current Active Super Admin will become Inactive.</p>'
          . '<p>&mdash; UiAttend Team</p>';
    $alt = $actorName . ' (@' . $actorUsername . ') completed SuperAdmin account details and is waiting for you to set privileges in Users Management.';

    return uiattend_send_smtp_mail(
        $config,
        $toEmail,
        'SuperAdmin waiting for privilege transfer',
        $html,
        $alt,
        'awaiting privileges'
    );
}

function send_account_setup_email($toEmail, $username, $setupUrl) {
    $config = uiattend_smtp_config('MAIL_CONFIG_FIRST_LOGIN');
    $safeUser = htmlspecialchars((string)$username);
    $safeUrl = htmlspecialchars((string)$setupUrl);
    $minutes = defined('ACCOUNT_SETUP_TOKEN_TTL') ? (int)(ACCOUNT_SETUP_TOKEN_TTL / 60) : 15;
    $html = '<p>Hello' . ($safeUser !== '' ? ' @' . $safeUser : '') . ',</p>'
          . '<p>An administrator created a UiAttend account for you. Activate it with this one-time link:</p>'
          . '<p><a href="' . $safeUrl . '">Set up your account</a></p>'
          . '<p>After you open the link you will: verify a one-time code, create your own password, then complete your profile and security questions.</p>'
          . '<p>This link expires in <strong>' . (int)$minutes . ' minutes</strong> and becomes invalid when activation is complete. UiAttend will never send your password by email.</p>'
          . '<p>If the link expired, open the activation page and request a new one.</p>'
          . '<p>If you did not expect this account, you can ignore this email.</p>'
          . '<p>&mdash; UiAttend Team</p>';
    $alt = 'Set up your UiAttend account: ' . $setupUrl
         . ' After you open the link you will verify OTP, create a password, then finish profile and security setup. This one-time link expires in ' . (int)$minutes . ' minutes and becomes invalid when activation is complete.';

    return uiattend_send_smtp_mail(
        $config,
        $toEmail,
        'Set up your account',
        $html,
        $alt,
        'account setup'
    );
}

function send_first_login_otp_email($toEmail, $otp) {
    $config = uiattend_smtp_config('MAIL_CONFIG_FIRST_LOGIN');
    $safeOtp = htmlspecialchars((string)$otp);
    $html = '<p>Hello,</p>'
          . '<p>Your one-time password (OTP) to verify your first sign in to UiAttend is:</p>'
          . '<h2 style="letter-spacing:6px;color:#2563eb;">' . $safeOtp . '</h2>'
          . '<p>This code is valid for <strong>10 minutes</strong>. Do not share it with anyone.</p>'
          . '<p>If you did not try to sign in, please ignore this email.</p>'
          . '<p>&mdash; UiAttend Team</p>';
    $alt = 'Your UiAttend email verification OTP is: ' . $otp . '. Valid for 10 minutes.';

    return uiattend_send_smtp_mail(
        $config,
        $toEmail,
        'Your UiAttend Email Verification Code',
        $html,
        $alt,
        'first-login OTP'
    );
}
