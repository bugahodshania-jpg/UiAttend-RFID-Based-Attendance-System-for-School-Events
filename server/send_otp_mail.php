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
    $html = '<div style="margin:0;padding:24px;background:#f8fafc;font-family:Inter,Segoe UI,Arial,sans-serif;color:#0f172a;">'
          . '<div style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:2px;overflow:hidden;border:1px solid #e2e8f0;box-shadow:0 4px 6px -1px rgba(0,0,0,0.1);">'
          . '<div style="background:linear-gradient(135deg,#2563eb,#10b981);padding:26px;color:#ffffff;">'
          . '<h1 style="margin:0;font-size:22px;font-weight:800;letter-spacing:-0.025em;">UiAttend</h1>'
          . '<p style="margin:4px 0 0;font-size:13px;opacity:.9;font-weight:500;">Attendance that works for you.</p>'
          . '</div>'
          . '<div style="padding:32px 26px;">'
          . '<p style="margin:0 0 16px;font-size:15px;color:#475569;">Hello,</p>'
          . '<p style="margin:0 0 24px;font-size:15px;line-height:1.6;color:#475569;">Your one-time password (OTP) to complete your account recovery is:</p>'
          . '<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:2px;padding:24px;text-align:center;margin-bottom:24px;">'
          . '<h2 style="margin:0;letter-spacing:8px;color:#2563eb;font-size:32px;font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;">' . $safeOtp . '</h2>'
          . '</div>'
          . '<p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#64748b;">This code is valid for <strong>10 minutes</strong>. Do not share it with anyone.</p>'
          . '<p style="margin:0;font-size:13px;line-height:1.6;color:#94a3b8;font-style:italic;">If you did not request this, you can ignore this email.</p>'
          . '</div>'
          . '<div style="padding:20px 26px;background:#f8fafc;border-top:1px solid #e2e8f0;font-size:12px;color:#64748b;font-weight:500;">&mdash; UiAttend Team</div>'
          . '</div>'
          . '</div>';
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
    $html = '<div style="margin:0;padding:24px;background:#f8fafc;font-family:Inter,Segoe UI,Arial,sans-serif;color:#0f172a;">'
          . '<div style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:2px;overflow:hidden;border:1px solid #e2e8f0;box-shadow:0 4px 6px -1px rgba(0,0,0,0.1);">'
          . '<div style="background:linear-gradient(135deg,#2563eb,#10b981);padding:26px;color:#ffffff;">'
          . '<h1 style="margin:0;font-size:22px;font-weight:800;letter-spacing:-0.025em;">UiAttend</h1>'
          . '<p style="margin:4px 0 0;font-size:13px;opacity:.9;font-weight:500;">Attendance that works for you.</p>'
          . '</div>'
          . '<div style="padding:32px 26px;">'
          . '<p style="margin:0 0 16px;font-size:15px;color:#475569;">Hello,</p>'
          . '<p style="margin:0 0 18px;font-size:15px;line-height:1.6;color:#475569;"><strong>' . $safeName . '</strong> (@' . $safeUser . ') has completed SuperAdmin account details.</p>'
          . '<p style="margin:0 0 18px;font-size:15px;line-height:1.6;color:#475569;">The account can sign in when the Super Admin session is free.</p>'
          . '<div style="background:#fff7ed;border-left:4px solid #f97316;padding:16px;margin:24px 0;">'
          . '<p style="margin:0;font-size:14px;color:#9a3412;line-height:1.6;">Open <strong>Users Management</strong> and choose <strong>Roles and Privileges</strong> on that SuperAdmin account. The current Active Super Admin will become Inactive.</p>'
          . '</div>'
          . '</div>'
          . '<div style="padding:20px 26px;background:#f8fafc;border-top:1px solid #e2e8f0;font-size:12px;color:#64748b;font-weight:500;">&mdash; UiAttend Team</div>'
          . '</div>'
          . '</div>';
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
    $html = '<div style="margin:0;padding:24px;background:#f8fafc;font-family:Inter,Segoe UI,Arial,sans-serif;color:#0f172a;">'
          . '<div style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:2px;overflow:hidden;border:1px solid #e2e8f0;box-shadow:0 4px 6px -1px rgba(0,0,0,0.1);">'
          . '<div style="background:linear-gradient(135deg,#2563eb,#10b981);padding:26px;color:#ffffff;">'
          . '<h1 style="margin:0;font-size:22px;font-weight:800;letter-spacing:-0.025em;">UiAttend</h1>'
          . '<p style="margin:4px 0 0;font-size:13px;opacity:.9;font-weight:500;">Attendance that works for you.</p>'
          . '</div>'
          . '<div style="padding:32px 26px;">'
          . '<p style="margin:0 0 16px;font-size:15px;color:#475569;">Hello' . ($safeUser !== '' ? ' <strong>@' . $safeUser . '</strong>' : '') . ',</p>'
          . '<p style="margin:0 0 24px;font-size:15px;line-height:1.6;color:#475569;">An administrator created a UiAttend account for you. Activate it with the button below:</p>'
          . '<p style="margin:32px 0 24px;text-align:center;">'
          . '<a href="' . $safeUrl . '" style="display:inline-block;background:#2563eb;color:#ffffff;text-decoration:none;font-weight:700;font-size:15px;padding:14px 32px;border-radius:2px;letter-spacing:0.025em;">Set up your account</a>'
          . '</p>'
          . '<div style="margin-top:32px;padding-top:24px;border-top:1px solid #f1f5f9;">'
          . '<p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#64748b;"><strong>Next steps:</strong> Verify a one-time code, create your own password, then complete your profile and security questions.</p>'
          . '<p style="margin:0 0 12px;font-size:13px;line-height:1.6;color:#94a3b8;">This link expires in <strong>' . (int)$minutes . ' minutes</strong> and becomes invalid when activation is complete.</p>'
          . '<p style="margin:0;font-size:13px;line-height:1.6;color:#94a3b8;font-style:italic;">If you did not expect this, ignore this email.</p>'
          . '</div>'
          . '</div>'
          . '<div style="padding:20px 26px;background:#f8fafc;border-top:1px solid #e2e8f0;font-size:12px;color:#64748b;font-weight:500;">&mdash; UiAttend Team</div>'
          . '</div>'
          . '</div>';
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

function send_temporary_credentials_email($toEmail, $publicUserId, $username, $temporaryPassword, $loginUrl) {
    $config = uiattend_smtp_config('MAIL_CONFIG_FIRST_LOGIN');
    $safeId     = htmlspecialchars((string)$publicUserId);
    $safeUser   = htmlspecialchars((string)$username);
    $safePass   = htmlspecialchars((string)$temporaryPassword);
    $safeUrl    = htmlspecialchars((string)$loginUrl);
    $safeRole   = 'account';
    $html = '<div style="margin:0;padding:24px;background:#f8fafc;font-family:Inter,Segoe UI,Arial,sans-serif;color:#0f172a;">'
          . '<div style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:2px;overflow:hidden;border:1px solid #e2e8f0;box-shadow:0 4px 6px -1px rgba(0,0,0,0.1);">'
          . '<div style="background:linear-gradient(135deg,#2563eb,#10b981);padding:26px;color:#ffffff;">'
          . '<h1 style="margin:0;font-size:22px;font-weight:800;letter-spacing:-0.025em;">UiAttend</h1>'
          . '<p style="margin:4px 0 0;font-size:13px;opacity:.9;font-weight:500;">Attendance that works for you.</p>'
          . '</div>'
          . '<div style="padding:32px 26px;">'
          . '<p style="margin:0 0 16px;font-size:15px;color:#475569;">Hello' . ($safeUser !== '' ? ' <strong>@' . $safeUser . '</strong>' : '') . ',</p>'
          . '<p style="margin:0 0 24px;font-size:15px;line-height:1.6;color:#475569;">A UiAttend ' . $safeRole . ' was created for you. Use the credentials below to sign in and secure your account.</p>'
          . '<table role="presentation" style="width:100%;border-collapse:collapse;background:#f8fafc;border:1px solid #e2e8f0;border-radius:2px;">'
          . '<tr><td style="padding:14px 16px;font-size:13px;color:#64748b;font-weight:600;text-transform:uppercase;letter-spacing:0.05em;">User ID</td><td style="padding:14px 16px;font-size:15px;font-weight:700;text-align:right;color:#0f172a;">' . $safeId . '</td></tr>'
          . '<tr><td style="padding:14px 16px;font-size:13px;color:#64748b;font-weight:600;text-transform:uppercase;letter-spacing:0.05em;border-top:1px solid #e2e8f0;">Username</td><td style="padding:14px 16px;font-size:15px;font-weight:700;text-align:right;color:#0f172a;border-top:1px solid #e2e8f0;">' . $safeUser . '</td></tr>'
          . '<tr><td style="padding:14px 16px;font-size:13px;color:#64748b;font-weight:600;text-transform:uppercase;letter-spacing:0.05em;border-top:1px solid #e2e8f0;">Temporary password</td><td style="padding:14px 16px;font-size:15px;font-weight:700;text-align:right;color:#ef4444;border-top:1px solid #e2e8f0;font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;">' . $safePass . '</td></tr>'
          . '</table>'
          . '<p style="margin:32px 0 24px;text-align:center;">'
          . '<a href="' . $safeUrl . '" style="display:inline-block;background:#2563eb;color:#ffffff;text-decoration:none;font-weight:700;font-size:15px;padding:14px 32px;border-radius:2px;letter-spacing:0.025em;">Go to the Login page</a>'
          . '</p>'
          . '<div style="margin-top:32px;padding-top:24px;border-top:1px solid #f1f5f9;">'
          . '<p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#64748b;"><strong>Next steps:</strong> Verify a one-time code, create your own password, complete your profile, then set security questions.</p>'
          . '<p style="margin:0;font-size:13px;line-height:1.6;color:#94a3b8;font-style:italic;">For security, change this password on first sign in. If you did not expect this, ignore this email.</p>'
          . '</div>'
          . '</div>'
          . '<div style="padding:20px 26px;background:#f8fafc;border-top:1px solid #e2e8f0;font-size:12px;color:#64748b;font-weight:500;">&mdash; UiAttend Team</div>'
          . '</div>'
          . '</div>';
    $alt = 'Your UiAttend account is ready. User ID: ' . $publicUserId . ', Username: ' . $username
         . ', Temporary password: ' . $temporaryPassword . '. Sign in at ' . $loginUrl
         . ' then verify the one-time code, create your own password, and complete your profile and security questions.';

    return uiattend_send_smtp_mail(
        $config,
        $toEmail,
        'Your UiAttend account credentials',
        $html,
        $alt,
        'temporary credentials'
    );
}

function send_registration_approved_email($toEmail, $name, $username, $loginUrl) {
    // Uses the same Gmail app password as the add-user credential email.
    $config = uiattend_smtp_config('MAIL_CONFIG_FIRST_LOGIN');
    $safeName = htmlspecialchars((string)$name);
    $safeUser = htmlspecialchars((string)$username);
    $safeUrl  = htmlspecialchars((string)$loginUrl);
    $greeting = $safeName !== '' ? $safeName : ($safeUser !== '' ? '@' . $safeUser : '');
    $html = '<div style="margin:0;padding:24px;background:#f8fafc;font-family:Inter,Segoe UI,Arial,sans-serif;color:#0f172a;">'
          . '<div style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:2px;overflow:hidden;border:1px solid #e2e8f0;box-shadow:0 4px 6px -1px rgba(0,0,0,0.1);">'
          . '<div style="background:linear-gradient(135deg,#2563eb,#10b981);padding:26px;color:#ffffff;">'
          . '<h1 style="margin:0;font-size:22px;font-weight:800;letter-spacing:-0.025em;">UiAttend</h1>'
          . '<p style="margin:4px 0 0;font-size:13px;opacity:.9;font-weight:500;">Attendance that works for you.</p>'
          . '</div>'
          . '<div style="padding:32px 26px;">'
          . '<p style="margin:0 0 16px;font-size:15px;color:#475569;">Hello' . ($greeting !== '' ? ' <strong>' . $greeting . '</strong>' : '') . ',</p>'
          . '<p style="margin:0 0 24px;font-size:15px;line-height:1.6;color:#475569;">Great news &mdash; your UiAttend account has been <strong>approved</strong>. You can now sign in and access your account.</p>'
          . '<p style="margin:32px 0 24px;text-align:center;">'
          . '<a href="' . $safeUrl . '" style="display:inline-block;background:#2563eb;color:#ffffff;text-decoration:none;font-weight:700;font-size:15px;padding:14px 32px;border-radius:2px;letter-spacing:0.025em;">Go to the Login page</a>'
          . '</p>'
          . '<div style="margin-top:32px;padding-top:24px;border-top:1px solid #f1f5f9;">'
          . ($safeUser !== '' ? '<p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#64748b;">Sign in with your username <strong>@' . $safeUser . '</strong> and the password you created during registration.</p>' : '')
          . '<p style="margin:0;font-size:13px;line-height:1.6;color:#94a3b8;font-style:italic;">If you did not expect this, please contact your administrator.</p>'
          . '</div>'
          . '</div>'
          . '<div style="padding:20px 26px;background:#f8fafc;border-top:1px solid #e2e8f0;font-size:12px;color:#64748b;font-weight:500;">&mdash; UiAttend Team</div>'
          . '</div>'
          . '</div>';
    $alt = 'Your UiAttend account has been approved. You can now sign in and access your account at ' . $loginUrl;

    return uiattend_send_smtp_mail(
        $config,
        $toEmail,
        'Your UiAttend account is approved',
        $html,
        $alt,
        'registration approval'
    );
}

function send_first_login_otp_email($toEmail, $otp) {
    $config = uiattend_smtp_config('MAIL_CONFIG_FIRST_LOGIN');
    $safeOtp = htmlspecialchars((string)$otp);
    $html = '<div style="margin:0;padding:24px;background:#f8fafc;font-family:Inter,Segoe UI,Arial,sans-serif;color:#0f172a;">'
          . '<div style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:2px;overflow:hidden;border:1px solid #e2e8f0;box-shadow:0 4px 6px -1px rgba(0,0,0,0.1);">'
          . '<div style="background:linear-gradient(135deg,#2563eb,#10b981);padding:26px;color:#ffffff;">'
          . '<h1 style="margin:0;font-size:22px;font-weight:800;letter-spacing:-0.025em;">UiAttend</h1>'
          . '<p style="margin:4px 0 0;font-size:13px;opacity:.9;font-weight:500;">Attendance that works for you.</p>'
          . '</div>'
          . '<div style="padding:32px 26px;">'
          . '<p style="margin:0 0 16px;font-size:15px;color:#475569;">Hello,</p>'
          . '<p style="margin:0 0 24px;font-size:15px;line-height:1.6;color:#475569;">Your one-time password (OTP) to verify your first sign in to UiAttend is:</p>'
          . '<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:2px;padding:24px;text-align:center;margin-bottom:24px;">'
          . '<h2 style="margin:0;letter-spacing:8px;color:#2563eb;font-size:32px;font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;">' . $safeOtp . '</h2>'
          . '</div>'
          . '<p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#64748b;">This code is valid for <strong>10 minutes</strong>. Do not share it with anyone.</p>'
          . '<p style="margin:0;font-size:13px;line-height:1.6;color:#94a3b8;font-style:italic;">If you did not try to sign in, please ignore this email.</p>'
          . '</div>'
          . '<div style="padding:20px 26px;background:#f8fafc;border-top:1px solid #e2e8f0;font-size:12px;color:#64748b;font-weight:500;">&mdash; UiAttend Team</div>'
          . '</div>'
          . '</div>';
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
