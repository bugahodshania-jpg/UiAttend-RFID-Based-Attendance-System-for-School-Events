<?php
include '../server/db.php';
if (function_exists('configureAuthSessionCookie')) {
    configureAuthSessionCookie();
}
if (session_status() === PHP_SESSION_NONE) { session_start(); }

$plainToken = trim((string)($_GET['token'] ?? $_POST['token'] ?? ''));
$tokenRow = ($plainToken !== '') ? lookupValidSetupToken($connect, $plainToken) : null;
$notice = '';
$errorText = '';
$tokenQs = $plainToken !== '' ? ('token=' . rawurlencode($plainToken)) : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_setup'])) {
    requestAccountSetupLinkByEmail($connect, (string)($_POST['setup_email'] ?? ''));
    header('Location: ./setup_password.php?setup=sent');
    exit();
}

if ($tokenRow) {
    beginSetupLinkWizardSession(
        (int)$tokenRow['user_id'],
        (string)($tokenRow['username'] ?? ''),
        (string)($tokenRow['role'] ?? 'User'),
        (int)$tokenRow['id']
    );
    $needs = getAccountSetupNeeds($connect, (int)$tokenRow['user_id']);
    if (empty($needs['any'])) {
        finishSetupLinkAndGoToLogin('', $connect);
    }
    $next = accountSetupNextFile($needs);
    header('Location: ./' . ($next !== '' ? $next : 'first_login_otp.php'));
    exit();
}

if (isSetupLinkFlow() && !empty($_SESSION['auth_user_id']) && !isset($_POST['request_setup'])) {
    $needs = getAccountSetupNeeds($connect, (int)$_SESSION['auth_user_id']);
    if (empty($needs['any'])) {
        finishSetupLinkAndGoToLogin('', $connect);
    }
    $next = accountSetupNextFile($needs);
    header('Location: ./' . ($next !== '' ? $next : 'first_login_otp.php'));
    exit();
}

if (isset($_GET['setup']) && $_GET['setup'] === 'sent') {
    $notice = 'If that email has a pending account, a new one-time activation link is on its way. Check your inbox.';
}

$errorMap = [
    'invalid' => 'This activation link is invalid or has expired.',
    'used' => 'This activation link has already been used. Sign in with the password you created.',
];
if (isset($_GET['error'])) {
    $errorText = $errorMap[(string)$_GET['error']] ?? 'This activation link is invalid or has expired.';
} elseif ($plainToken !== '' && !$tokenRow) {
    $prior = findAccountSetupTokenRow($connect, $plainToken);
    if ($prior && accountSetupTokenWasConsumed($prior, $connect)) {
        $errorText = $errorMap['used'];
    } else {
        $errorText = $errorMap['invalid'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Account Activation | UiAttend</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../css/login.css?v=2.7">
  <link rel="stylesheet" href="../css/SuperAdmin/Add_user.css">
  <link rel="stylesheet" href="../css/SuperAdmin/Add_user_security.css">
</head>
<body>
    <div class="page-wrapper">
        <div class="bg-wave bg-wave-bottom"></div>
        <div class="bg-blob bg-blob-top"></div>
        <header class="navbar">
            <div class="nav-container">
                <a href="./login.php" class="nav-logo logo-link">
                    <img src="../images/system_logo.png" alt="UiAttend" class="nav-logo-img">
                    <div class="nav-logo-text">
                        <h1>UiAttend</h1>
                        <span>Attendance that works for you.</span>
                    </div>
                </a>
                <div class="nav-actions">
                    <a href="./login.php" class="btn-signin">Sign In</a>
                </div>
            </div>
        </header>

        <main class="auth-main">
            <div class="auth-container" style="grid-template-columns: 1fr; max-width: 1200px;">
                <div class="signin-card" style="max-width: 100%;">
                    <form action="" method="POST" novalidate>
                        <input type="hidden" name="request_setup" value="1">
                        <div class="wizard-header">
                            <div class="wizard-title-block">
                                <img src="../images/system_logo.png" alt="UiAttend" class="wizard-logo">
                                <div>
                                    <h1 class="wizard-title">Account Activation Link</h1>
                                    <p class="wizard-subtitle">Request a new one-time link if yours expired. After you open it, you will verify OTP, create a password, and finish profile setup. The link becomes invalid when activation is complete.</p>
                                </div>
                            </div>
                        </div>
                        <?php if ($notice !== ''): ?>
                        <p class="field-hint" style="margin: 0 0 16px; color: #047857;"><?php echo htmlspecialchars($notice); ?></p>
                        <?php endif; ?>
                        <?php if ($errorText !== ''): ?>
                        <p class="field-error" style="margin: 0 0 16px;"><?php echo htmlspecialchars($errorText); ?></p>
                        <?php endif; ?>
                        <div class="form-box" style="max-width: 420px;">
                            <label for="setup_email">Email</label>
                            <input type="email" id="setup_email" name="setup_email" placeholder="Enter the email on your account" required maxlength="100" autocomplete="email">
                        </div>
                        <div class="wizard-footer">
                            <a href="./login.php" class="btn-back"><i class="fa-solid fa-arrow-left"></i> Sign In</a>
                            <div class="wizard-nav">
                                <button type="submit" class="btn-create">Send new activation link</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
