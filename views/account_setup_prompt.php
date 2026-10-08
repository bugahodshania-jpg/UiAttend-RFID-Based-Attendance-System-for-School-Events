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
if (!empty($needs['otp'])) {
    header('Location: ./first_login_otp.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['continue_setup'])) {
    $_SESSION['onboarding_prompt_seen'] = 1;
    $next = accountSetupNextFile($needs);
    header('Location: ./' . ($next !== '' ? $next : 'complete_account_info.php'));
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Complete Your Account | UiAttend</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../css/login.css?v=2.5">
  <link rel="stylesheet" href="../css/SuperAdmin/Add_user_security.css">
</head>
<body>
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
                <nav class="nav-menu"></nav>
                <div class="nav-actions"></div>
            </div>
        </header>

        <main class="auth-main">
            <div class="auth-container" style="grid-template-columns: 1fr; max-width: 1200px;">
                <div class="signin-card" style="max-width: 100%;">
                    <div class="wizard-header">
                        <div class="wizard-title-block">
                            <img src="../images/system_logo.png" alt="UiAttend" class="wizard-logo">
                            <div>
                                <h1 class="wizard-title">Complete Your Account</h1>
                                <p class="wizard-subtitle">Finish the remaining account details before using UiAttend.</p>
                            </div>
                        </div>
                        <?php
                            $promptStep = !empty($needs['password']) ? 1 : (!empty($needs['profile']) ? 2 : 3);
                            echo renderAccountSetupStepper($promptStep);
                        ?>
                    </div>

                    <div class="wizard-step active" data-step="1">
                        <div class="section-title">
                            <i class="fa-solid fa-user-check"></i>
                            <span>Required Account Setup</span>
                        </div>

                        <div class="step3-layout">
                            <div class="sq-why-panel">
                                <div class="sq-why-header">
                                    <div class="sq-why-icon">
                                        <i class="fa-solid fa-id-card"></i>
                                    </div>
                                    <div class="sq-why-header-text">
                                        <h3>Finish what was left incomplete</h3>
                                        <p>An administrator created this account. Finish the remaining details so you can use UiAttend.</p>
                                    </div>
                                </div>
                                <ul class="sq-why-list">
                                    <?php if (!empty($needs['password'])): ?>
                                    <li>
                                        <span class="sq-why-item-icon icon-green">
                                            <i class="fa-solid fa-key"></i>
                                        </span>
                                        <div class="sq-why-item-text">
                                            <h4>Set Your Password</h4>
                                            <p>Choose a strong password that only you know. UiAttend never emails your password.</p>
                                        </div>
                                    </li>
                                    <?php endif; ?>
                                    <?php if (!empty($needs['profile'])): ?>
                                    <li>
                                        <span class="sq-why-item-icon icon-blue">
                                            <i class="fa-solid fa-user"></i>
                                        </span>
                                        <div class="sq-why-item-text">
                                            <h4>Complete Personal Information</h4>
                                            <p>Add your name, birth date, and address. Your user ID stays assigned and cannot be changed.</p>
                                        </div>
                                    </li>
                                    <?php endif; ?>
                                    <?php if (!empty($needs['security'])): ?>
                                    <li>
                                        <span class="sq-why-item-icon icon-teal">
                                            <i class="fa-solid fa-shield-halved"></i>
                                        </span>
                                        <div class="sq-why-item-text">
                                            <h4>Set Security Questions</h4>
                                            <p>Set recovery questions so you can regain access if you forget your password.</p>
                                        </div>
                                    </li>
                                    <?php endif; ?>
                                </ul>
                                <div class="sq-why-note">
                                    <i class="fa-solid fa-circle-info"></i>
                                    <span>This setup is required. You cannot skip these steps or open the dashboard until they are finished.</span>
                                </div>
                            </div>

                            <div class="sq-why-panel">
                                <div class="sq-why-header">
                                    <div class="sq-why-icon">
                                        <i class="fa-solid fa-list-check"></i>
                                    </div>
                                    <div class="sq-why-header-text">
                                        <h3>What happens next</h3>
                                        <p>Set your password first, complete your personal information, then set security questions.</p>
                                    </div>
                                </div>
                                <div class="sq-why-note">
                                    <i class="fa-solid fa-lock"></i>
                                    <span>Your assigned user ID is permanent and will stay locked during this setup.</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="wizard-footer">
                        <a href="./first_login_otp.php?restart=1" class="btn-back">
                            <i class="fa-solid fa-arrow-left"></i> Back
                        </a>
                        <span class="step-indicator">Password, then personal info, then security</span>
                        <div class="wizard-nav">
                            <form action="" method="POST">
                                <button type="submit" name="continue_setup" value="1" class="btn-create">
                                    Continue <i class="fa-solid fa-arrow-right"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    <script src="../javascript/shared/first_login_return_otp.js?v=1"></script>
</body>
</html>
