<?php
include '../server/db.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!isset($_SESSION['auth_user_id'])) {
    header('Location: ./login.php');
    exit();
}

$authUserId = (int)$_SESSION['auth_user_id'];
$sessionRole = $_SESSION['auth_role'] ?? 'User';
$needs = getAccountSetupNeeds($connect, $authUserId);
if (empty($needs['any'])) {
    redirectWhenAccountSetupComplete($connect, $authUserId, $sessionRole);
}

function passwordRedirectError($code) {
    header('Location: ./first_login_change_password.php?error=' . urlencode($code));
    exit();
}

function isFirstLoginStrongPassword($password) {
    if (strlen($password) < 8 || strlen($password) > 50) return false;
    if (preg_match('/\s/', $password)) return false;
    if (!preg_match('/[A-Z]/', $password)) return false;
    if (!preg_match('/[a-z]/', $password)) return false;
    if (!preg_match('/[0-9]/', $password)) return false;
    if (!preg_match('/[^A-Za-z0-9]/', $password)) return false;
    return true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION['onboarding_prompt_seen'] = 1;
    $pass = (string)($_POST['pass'] ?? '');
    $repass = (string)($_POST['repass'] ?? '');
    if ($pass === '' || $repass === '') {
        passwordRedirectError('empty');
    }
    if ($pass !== $repass) {
        passwordRedirectError('mismatch');
    }
    if (!isFirstLoginStrongPassword($pass)) {
        passwordRedirectError('weak');
    }

    $currentHash = '';
    if ($stmt = mysqli_prepare($connect, "SELECT password_hash FROM users WHERE id = ? LIMIT 1")) {
        mysqli_stmt_bind_param($stmt, 'i', $authUserId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if ($res && $row = mysqli_fetch_assoc($res)) {
            $currentHash = (string)($row['password_hash'] ?? '');
        }
        mysqli_stmt_close($stmt);
    }
    if ($currentHash !== '' && password_verify($pass, $currentHash)) {
        passwordRedirectError('same');
    }

    $newHash = hashPasswordForStorage($pass);
    $ok = false;
    if ($stmtU = mysqli_prepare($connect, "UPDATE users SET password_hash = ?, must_change_password = 0, updated_at = NOW() WHERE id = ?")) {
        mysqli_stmt_bind_param($stmtU, 'si', $newHash, $authUserId);
        $ok = mysqli_stmt_execute($stmtU);
        mysqli_stmt_close($stmtU);
    }
    if (!$ok) {
        passwordRedirectError('save');
    }

    logActivity($connect, $authUserId, $_SESSION['auth_username'] ?? '', $sessionRole, 'Security', 'Changed password during first-login setup', 'Success');
    $needs = getAccountSetupNeeds($connect, $authUserId);
    if (empty($needs['any'])) {
        redirectWhenAccountSetupComplete($connect, $authUserId, $sessionRole);
    }
    $next = accountSetupNextFile($needs);
    header('Location: ./' . ($next !== '' ? $next : 'complete_account_info.php'));
    exit();
}

$errorText = '';
if (isset($_GET['error'])) {
    $map = [
        'empty' => 'Both password fields are required.',
        'mismatch' => 'New password and confirmation do not match.',
        'weak' => 'Use at least 8 characters with uppercase, lowercase, a number, and a special character.',
        'same' => 'Choose a new password that is different from your current password.',
        'save' => 'The password could not be updated. Please try again.',
    ];
    $errorText = $map[$_GET['error']] ?? 'Please review your password and try again.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?php echo isSetupLinkFlow() ? 'Create Your Password' : 'Change Your Password'; ?> | UiAttend</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../css/login.css?v=2.5">
  <link rel="stylesheet" href="../css/SuperAdmin/Add_user.css">
</head>
<body<?php echo !empty($_SESSION['setup_link_flow']) ? ' data-setup-link-flow="1"' : ''; ?>>
    <div class="page-wrapper">
        <div class="bg-wave bg-wave-bottom"></div>
        <div class="bg-blob bg-blob-top"></div>
        <header class="navbar">
            <div class="nav-container">
                <span class="nav-logo logo-link">
                    <img src="../images/system_logo.png" alt="UiAttend" class="nav-logo-img">
                    <div class="nav-logo-text">
                        <h1>UiAttend</h1>
                        <span>Attendance that works for you.</span>
                    </div>
                </span>
                <div class="nav-actions"></div>
            </div>
        </header>

        <main class="auth-main">
            <div class="auth-container" style="grid-template-columns: 1fr; max-width: 1200px;">
                <div class="signin-card" style="max-width: 100%;">
                    <form action="" method="POST" novalidate id="firstLoginPasswordForm">
                        <div class="wizard-header">
                            <div class="wizard-title-block">
                                <img src="../images/system_logo.png" alt="UiAttend" class="wizard-logo">
                                <div>
                                    <h1 class="wizard-title"><?php echo isSetupLinkFlow() ? 'Create Your Password' : 'Change Your Password'; ?></h1>
                                    <p class="wizard-subtitle"><?php echo isSetupLinkFlow()
                                        ? 'Choose a password that only you know. UiAttend never emails your password.'
                                        : 'Replace the temporary password with a strong password that only you know.'; ?></p>
                            </div>
                            </div>
                            <?php echo renderAccountSetupStepper(accountSetupStepNumber('password')); ?>
                        </div>

                        <?php if ($errorText !== ''): ?>
                        <p class="field-error" style="margin: 0 0 16px;"><?php echo htmlspecialchars($errorText); ?></p>
                        <?php endif; ?>

                        <div class="wizard-step active">
                            <div class="step2-layout">
                                <div class="info-panel">
                                    <div class="info-panel-icon">
                                        <i class="fa-solid fa-shield-halved"></i>
                                    </div>
                                    <h3>Keep your account secure</h3>
                                    <p><?php echo isSetupLinkFlow()
                                        ? 'After you save this password, complete your personal information and security questions. Your activation link becomes invalid when setup is finished.'
                                        : 'This step is required. Choose a new password that is different from the temporary password assigned to your account.'; ?></p>
                                </div>
                                <div class="step2-form step2-form-equal">
                                    <div class="section-title">
                                        <i class="fa-solid fa-user-lock"></i>
                                        <span>New Password</span>
                                    </div>
                                    <div class="password-row">
                                        <div class="password-fields">
                                            <div class="form-box">
                                                <label for="pass">Password <span class="required">*</span></label>
                                                <div class="password-wrapper">
                                                    <input type="password" id="pass" name="pass" placeholder="Enter your new password" required autocomplete="new-password">
                                                    <i class="fa-solid fa-eye-slash" id="eyeicon-register"></i>
                                                </div>
                                                <div class="strength-bars" id="strengthBars">
                                                    <span class="bar"></span><span class="bar"></span><span class="bar"></span><span class="bar"></span>
                                                </div>
                                                <span id="pass-strength" class="field-hint"></span>
                                            </div>
                                            <div class="form-box">
                                                <label for="repass">Re-enter Password <span class="required">*</span></label>
                                                <div class="password-wrapper">
                                                    <input type="password" id="repass" name="repass" placeholder="Re-enter your new password" required autocomplete="new-password">
                                                </div>
                                                <span id="repass-match" class="field-hint"></span>
                                            </div>
                                        </div>
                                        <div class="password-requirements">
                                            <p class="req-title">Password must contain:</p>
                                            <ul class="req-list">
                                                <li id="req-length"><i class="fa-solid fa-circle"></i> 8+ characters</li>
                                                <li id="req-upper"><i class="fa-solid fa-circle"></i> Uppercase letter</li>
                                                <li id="req-lower"><i class="fa-solid fa-circle"></i> Lowercase letter</li>
                                                <li id="req-number"><i class="fa-solid fa-circle"></i> A number</li>
                                                <li id="req-special"><i class="fa-solid fa-circle"></i> A special character</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="wizard-footer">
                            <a href="<?php echo isSetupLinkFlow() ? './login.php' : './account_setup_prompt.php'; ?>" class="btn-back">
                                <i class="fa-solid fa-arrow-left"></i> <?php echo isSetupLinkFlow() ? 'Sign In' : 'Back'; ?>
                            </a>
                            <span class="step-indicator"><?php echo accountSetupStepIndicator('password'); ?></span>
                            <div class="wizard-nav">
                                <button type="submit" name="submit" value="1" class="btn-create">
                                    Save and Continue <i class="fa-solid fa-arrow-right"></i>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
    <script src="../javascript/shared/email_domains.js?v=1"></script>
    <script src="../javascript/register.js?v=2.5"></script>
    <?php if (empty($_SESSION['setup_link_flow'])): ?>
    <script src="../javascript/shared/first_login_return_otp.js?v=1"></script>
    <?php endif; ?>
</body>
</html>
