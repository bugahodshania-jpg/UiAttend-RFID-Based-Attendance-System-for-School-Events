<?php
include '../server/db.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

if (!isset($_SESSION['auth_user_id'])) {
    header('Location: ./login.php');
    exit();
}

$authUserId = (int)$_SESSION['auth_user_id'];
$sessionRole = $_SESSION['auth_role'] ?? 'User';

// After a provisioned Admin/SuperAdmin finishes account setup, their next sign-in
// still requires a fresh email OTP before reaching the dashboard.
$postSetupOtp = userRequiresPostSetupOtp($connect, $authUserId);
if ($postSetupOtp) {
    $_SESSION['post_setup_otp_user'] = $authUserId;
}

if (!$postSetupOtp) {

if (isSetupLinkFlow()) {
    $needs = getAccountSetupNeeds($connect, $authUserId);
    if (empty($needs['otp'])) {
        $next = accountSetupNextFile($needs);
        header('Location: ./' . ($next !== '' ? $next : 'first_login_change_password.php'));
        exit();
    }
}

if (isset($_GET['restart'])) {
    resetFirstLoginToEmailVerification($connect, $authUserId);
    header('Location: ./first_login_otp.php');
    exit();
}

$needs = getAccountSetupNeeds($connect, $authUserId);

if (empty($needs['any'])) {
    redirectWhenAccountSetupComplete($connect, $authUserId, $sessionRole);
}
if (empty($needs['otp'])) {
    $next = empty($_SESSION['onboarding_prompt_seen'])
        ? 'account_setup_prompt.php'
        : (accountSetupNextFile($needs) ?: 'account_setup_prompt.php');
    header('Location: ./' . $next);
    exit();
}

}

$email = isset($_SESSION['setup_otp_email']) ? (string)$_SESSION['setup_otp_email'] : loadAccountSetupEmail($connect, $authUserId);

if (($_SERVER['REQUEST_METHOD']??'GET')==='POST'&&($_POST['action']??'')==='resend') {
    $sent = issueFirstLoginOtp($connect, $authUserId);
    $email = (string)($sent['email'] ?? $email);
    $resendError = ($sent['reason'] ?? '') === 'rate_limited' ? 'rate_limited' : 'resend_failed';
    header('Location: ./first_login_otp.php?' . (!empty($sent['ok']) ? 'resent=1' : 'error=' . $resendError));
    exit();
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['stage']) && $_POST['stage'] === 'otp') {
    $entered = isset($_POST['otp']) ? trim((string)$_POST['otp']) : '';
    if ($entered === '') {
        logSystem($connect, $authUserId, (string)($_SESSION['auth_username'] ?? ''), $sessionRole, 'OTP', 'First-login email code verification failed: no code entered.', 'Failed');
        header('Location: ./first_login_otp.php?error=empty');
        exit();
    }
    if (!firstLoginOtpIsValidForUser($authUserId)) {
        if (function_exists('logExpiredFirstLoginCode')) {
            logExpiredFirstLoginCode($connect, $authUserId, $sessionRole);
        }
        header('Location: ./first_login_otp.php?error=expired');
        exit();
    }
    $otpValid=false;
    if(orgReady($connect)){require_once __DIR__.'/../server/organization_accounts.php';try{$otpValid=orgVerifyOtp($connect,$authUserId,'activation',$entered);}catch(DomainException $e){$otpValid=false;logSystem($connect,$authUserId,(string)($_SESSION['auth_username'] ?? ''),$sessionRole,'OTP','First-login email code verification was rate limited.','Failed');}}
    else {
        $otpValid=hash_equals((string)$_SESSION['setup_otp'],$entered);
        logSystem($connect,$authUserId,(string)($_SESSION['auth_username'] ?? ''),$sessionRole,'OTP',$otpValid?'First-login email code verified.':'First-login email code verification failed.',$otpValid?'Success':'Failed');
    }
    if (!$otpValid) {
        header('Location: ./first_login_otp.php?error=invalid');
        exit();
    }
    if (!markUserEmailVerified($connect, $authUserId)) {
        header('Location: ./first_login_otp.php?error=save');
        exit();
    }
    if ($postSetupOtp) {
        setPostSetupOtpRequired($connect, $authUserId, false);
        unset($_SESSION['post_setup_otp_user']);
        clearFirstLoginOtpSession();
        $finalRole = (string)($_SESSION['auth_role'] ?? $sessionRole);
        if ($finalRole === 'SuperAdmin' && function_exists('acquireSuperAdminSession')) {
            $claim = acquireSuperAdminSession($connect, $authUserId, (string)($_SESSION['auth_username'] ?? ''));
            if (empty($claim['ok'])) {
                endAuthSessionAndGoToLogin((($claim['error'] ?? '') === 'sa_busy') ? 'sa_busy' : 'sa_in_use');
            }
            $_SESSION['sa_session_token'] = (string)($claim['token'] ?? '');
            if (function_exists('stretchSuperAdminPhpSession')) {
                stretchSuperAdminPhpSession();
            }
        }
        header('Location: ' . accountSetupDashboardUrl($finalRole));
        exit();
    }
    $needs = getAccountSetupNeeds($connect, $authUserId);
    if (empty($needs['any'])) {
        redirectWhenAccountSetupComplete($connect, $authUserId, $sessionRole);
    }
    if (isSetupLinkFlow()) {
        $_SESSION['onboarding_prompt_seen'] = 1;
        $next = accountSetupNextFile($needs);
        header('Location: ./' . ($next !== '' ? $next : 'first_login_change_password.php'));
        exit();
    }
    unset($_SESSION['onboarding_prompt_seen']);
    header('Location: ./account_setup_prompt.php');
    exit();
}

$sendOk = true;
$sendFailCode = 'send_failed';
if (!firstLoginOtpExistsForUser($authUserId)) {
    $sent = issueFirstLoginOtp($connect, $authUserId);
    $sendOk = !empty($sent['ok']);
    $email = (string)($sent['email'] ?? $email);
    if (($sent['reason'] ?? '') === 'rate_limited') $sendFailCode = 'rate_limited';
}

$maskedEmail = $email !== '' ? maskAccountEmail($email) : 'your email';
$errorCode = isset($_GET['error']) ? (string)$_GET['error'] : '';
if (!$sendOk && $errorCode === '') {
    $errorCode = $sendFailCode;
}
if ($errorCode === '' && firstLoginOtpExistsForUser($authUserId) && !firstLoginOtpIsValidForUser($authUserId)) {
    $errorCode = 'expired';
    if (function_exists('logExpiredFirstLoginCode')) {
        logExpiredFirstLoginCode($connect, $authUserId, $sessionRole);
    }
}
$resent = isset($_GET['resent']);
$otpExpiresAt = isset($_SESSION['setup_otp_expires']) ? (int)$_SESSION['setup_otp_expires'] : 0;
$otpRemaining = max(0, $otpExpiresAt - time());
$otpCountdown = sprintf('%02d:%02d', intdiv($otpRemaining, 60), $otpRemaining % 60);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?php echo isSetupLinkFlow() ? 'Verify Your Email' : 'First Sign-In Verification'; ?> | UiAttend</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../css/login.css?v=2.7">
  <link rel="stylesheet" href="../css/SuperAdmin/Add_user.css">
  <link rel="stylesheet" href="../css/SuperAdmin/Add_user_security.css">
</head>
<body<?php echo isSetupLinkFlow() ? ' data-setup-link-flow="1"' : ''; ?>>
    <div class="page-wrapper">
        <div class="bg-wave bg-wave-bottom"></div>
        <div class="bg-blob bg-blob-top"></div>

        <header class="navbar">
            <div class="nav-container">
                <a href="../server/logout.php" class="nav-logo logo-link">
                    <img src="../images/system_logo.png" alt="UiAttend" class="nav-logo-img">
                    <div class="nav-logo-text">
                        <h1>UiAttend</h1>
                        <span>Attendance that works for you.</span>
                    </div>
                </a>
                <nav class="nav-menu"></nav>
                <div class="nav-actions">
                    <a href="../server/logout.php" class="btn-signin">Sign Out</a>
                </div>
            </div>
        </header>

        <main class="auth-main">
            <div class="auth-container" style="grid-template-columns: 1fr; max-width: 1200px;">
                <div class="signin-card" style="max-width: 100%;">
                    <div class="wizard-header">
                        <div class="wizard-title-block">
                            <img src="../images/system_logo.png" alt="UiAttend" class="wizard-logo">
                            <div>
                                <h1 class="wizard-title"><?php echo isSetupLinkFlow() ? 'Verify Your Email' : 'First Sign-In Verification'; ?></h1>
                                <p class="wizard-subtitle"><?php echo isSetupLinkFlow()
                                    ? 'Enter the code we sent to confirm this activation link belongs to you. Then you can create your password.'
                                    : 'Enter the code we sent to confirm this account belongs to you.'; ?></p>
                            </div>
                        </div>
                        <?php if (isSetupLinkFlow()): ?>
                        <?php echo renderAccountSetupStepper(accountSetupStepNumber('otp')); ?>
                        <?php endif; ?>
                    </div>

                    <form action="" method="POST" id="first-login-otp-form" novalidate>
                        <input type="hidden" name="stage" value="otp">
                        <div class="wizard-step active">
                            <div class="section-title">
                                <i class="fa-solid fa-envelope-circle-check"></i>
                                <span>Email Verification</span>
                            </div>

                            <div class="setup-otp-layout">
                                <div class="sq-why-panel">
                                    <div class="sq-why-header">
                                        <div class="sq-why-icon">
                                            <i class="fa-solid fa-shield-halved"></i>
                                        </div>
                                        <div class="sq-why-header-text">
                                            <h3>Why we ask for this</h3>
                                            <p><?php echo isSetupLinkFlow()
                                                ? 'We send a code to the email on this account so only you can continue activation.'
                                                : 'This is your first time signing in. We send a code to the Gmail on this account to make sure it is you.'; ?></p>
                                        </div>
                                    </div>
                                    <ul class="sq-why-list">
                                        <li>
                                            <span class="sq-why-item-icon icon-blue">
                                                <i class="fa-solid fa-envelope"></i>
                                            </span>
                                            <div class="sq-why-item-text">
                                                <h4>Check your inbox</h4>
                                                <p><?php echo $sendOk
                                                    ? 'A 6-digit code was sent to <strong>' . htmlspecialchars($maskedEmail) . '</strong>. Check that account (and Spam), not the sender address.'
                                                    : 'We could not send a code to <strong>' . htmlspecialchars($maskedEmail) . '</strong>. Use Resend to try again.'; ?></p>
                                            </div>
                                        </li>
                                        <li>
                                            <span class="sq-why-item-icon icon-green">
                                                <i class="fa-solid fa-clock"></i>
                                            </span>
                                            <div class="sq-why-item-text">
                                                <h4>Valid for 10 minutes</h4>
                                                <p>If the code expires, use Resend to get a new one.</p>
                                            </div>
                                        </li>
                                    </ul>
                                </div>

                                <div class="setup-otp-form">
                                    <?php if ($resent): ?>
                                    <p class="otp-success-note" id="otp-success-note"><i class="fa-solid fa-circle-check"></i> A new code has been sent. Check your inbox.</p>
                                    <?php endif; ?>

                                    <div class="form-box">
                                        <label for="otp">6-digit verification code <span class="required">*</span></label>
                                        <div class="otp-boxes" id="otp-boxes">
                                            <input type="text" class="otp-box" inputmode="numeric" maxlength="1" autocomplete="one-time-code" aria-label="Digit 1"<?php echo $otpRemaining <= 0 ? ' disabled' : ''; ?> />
                                            <input type="text" class="otp-box" inputmode="numeric" maxlength="1" autocomplete="one-time-code" aria-label="Digit 2"<?php echo $otpRemaining <= 0 ? ' disabled' : ''; ?> />
                                            <input type="text" class="otp-box" inputmode="numeric" maxlength="1" autocomplete="one-time-code" aria-label="Digit 3"<?php echo $otpRemaining <= 0 ? ' disabled' : ''; ?> />
                                            <input type="text" class="otp-box" inputmode="numeric" maxlength="1" autocomplete="one-time-code" aria-label="Digit 4"<?php echo $otpRemaining <= 0 ? ' disabled' : ''; ?> />
                                            <input type="text" class="otp-box" inputmode="numeric" maxlength="1" autocomplete="one-time-code" aria-label="Digit 5"<?php echo $otpRemaining <= 0 ? ' disabled' : ''; ?> />
                                            <input type="text" class="otp-box" inputmode="numeric" maxlength="1" autocomplete="one-time-code" aria-label="Digit 6"<?php echo $otpRemaining <= 0 ? ' disabled' : ''; ?> />
                                        </div>
                                        <input type="hidden" id="otp" name="otp" value="" aria-describedby="otp-error" />
                                        <p class="otp-timer<?php echo $otpRemaining <= 0 ? ' is-expired' : ''; ?>" id="otp-timer" data-expires="<?php echo $otpExpiresAt; ?>">
                                            <i class="fa-solid fa-clock" aria-hidden="true"></i>
                                            <span id="otp-timer-label"><?php echo $otpRemaining <= 0 ? 'Code expired' : 'Code expires in'; ?></span>
                                            <strong id="otp-countdown"><?php echo htmlspecialchars($otpCountdown); ?></strong>
                                        </p>
                                        <div id="otp-error" class="error-inline" role="alert"<?php echo $errorCode !== '' ? '' : ' style="display:none;"'; ?>><?php
                                            $errorMap = [
                                                'empty' => 'Please enter the 6-digit code.',
                                                'invalid' => 'The OTP is incorrect. Please check your email and try again.',
                                                'expired' => 'This code has expired. Use Resend to get a new one.',
                                                'send_failed' => 'We could not send the code to your email right now. Use Resend to try again.',
                                                'resend_failed' => 'We could not resend the code right now. Please try again in a moment.',
                                                'rate_limited' => 'A code was requested less than 2 minutes ago. Please wait 2 minutes, then click Resend.',
                                                'save' => 'Your email could not be verified. Please try again.',
                                            ];
                                            echo htmlspecialchars($errorMap[$errorCode] ?? '');
                                        ?></div>
                                    </div>
                                    <p class="otp-resend-line">
                                        Didn't get the code?
                                        <button type="submit" name="action" value="resend" formnovalidate style="border:0;background:none;color:#064e3b;padding:0;text-decoration:underline;cursor:pointer">Resend</button>
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="wizard-footer">
                            <a href="../server/logout.php" class="btn-back">
                                <i class="fa-solid fa-arrow-right-from-bracket"></i> Sign Out
                            </a>
                            <span class="step-indicator"><?php echo isSetupLinkFlow() ? accountSetupStepIndicator('otp') : 'Required for your first sign in'; ?></span>
                            <div class="wizard-nav">
                                <button type="submit" class="btn-create"<?php echo $otpRemaining <= 0 ? ' disabled' : ''; ?>>
                                    Verify Code <i class="fa-solid fa-arrow-right"></i>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
    <script src="../javascript/shared/otp_timer.js?v=1"></script>
    <?php if (!isSetupLinkFlow()): ?>
    <script src="../javascript/shared/first_login_return_otp.js?v=1"></script>
    <?php endif; ?>
    <script src="../javascript/first_login_otp.js?v=1.2"></script>
</body>
</html>
