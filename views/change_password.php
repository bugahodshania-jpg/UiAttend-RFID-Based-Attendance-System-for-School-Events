<?php
include '../server/db.php';
require_once __DIR__ . '/../server/recovery_access.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Prevent cache so back/forward doesn't restore a stale editable form.
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

// Mask an email, keeping the first 2 characters of the local part and the full domain
function mask_email($email) {
    $pos = strpos($email, '@');
    if ($pos === false) return $email;
    $local = substr($email, 0, $pos);
    $domain = substr($email, $pos);
    if (strlen($local) <= 2) {
        return str_repeat('*', strlen($local)) . $domain;
    }
    return substr($local, 0, 2) . str_repeat('*', strlen($local) - 2) . $domain;
}

// Require reset session set by recover.php
if (!isset($_SESSION['pw_reset_user_id'])) {
    header('Location: ./recover.php');
    exit();
}

$user_id = (int)$_SESSION['pw_reset_user_id'];

// Recovery may have started before the account was blocked or lost approval.
$accessError = passwordRecoveryAccessErrorForUser($connect, $user_id);
if ($accessError !== '') {
    unset($_SESSION['pw_reset_user_id'], $_SESSION['recover_email'], $_SESSION['recover_username'],
        $_SESSION['recover_idnum'], $_SESSION['recover_user_id'], $_SESSION['recover_otp'],
        $_SESSION['recover_otp_expires'], $_SESSION['recover_otp_user_id']);
    header('Location: ./recover.php?error=' . $accessError);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pass = isset($_POST['pass']) ? (string)$_POST['pass'] : '';
    $repass = isset($_POST['repass']) ? (string)$_POST['repass'] : '';

    if ($pass === '' || $repass === '') {
        header('Location: ./change_password.php?error=empty');
        exit();
    }
    if ($pass !== $repass) {
        header('Location: ./change_password.php?error=mismatch');
        exit();
    }

    // Strength check: min 8 chars (simple server-side)
    if (strlen($pass) < 8) {
        header('Location: ./change_password.php?error=weak');
        exit();
    }

    $hash = password_hash($pass, PASSWORD_DEFAULT);
    $sql = "UPDATE users SET password_hash = ? WHERE id = ? AND IFNULL(is_blocked, 0) = 0 AND COALESCE(NULLIF(approval_status, ''), 'Approved') = 'Approved'";
    $stmt = mysqli_prepare($connect, $sql);
    mysqli_stmt_bind_param($stmt, 'si', $hash, $user_id);
    $ok = mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) > 0;
    mysqli_stmt_close($stmt);

    if (!$ok) {
        $accessError = passwordRecoveryAccessErrorForUser($connect, $user_id);
        if ($accessError !== '') {
            unset($_SESSION['pw_reset_user_id'], $_SESSION['recover_email'], $_SESSION['recover_username'],
                $_SESSION['recover_idnum'], $_SESSION['recover_user_id'], $_SESSION['recover_otp'],
                $_SESSION['recover_otp_expires'], $_SESSION['recover_otp_user_id']);
            header('Location: ./recover.php?error=' . $accessError);
            exit();
        }
    }

    if ($ok) {
        $rUser = null;
        $stmtU = mysqli_prepare($connect, "SELECT username, role FROM users WHERE id = ? LIMIT 1");
        if ($stmtU) {
            mysqli_stmt_bind_param($stmtU, 'i', $user_id);
            mysqli_stmt_execute($stmtU);
            $resU = mysqli_stmt_get_result($stmtU);
            if ($resU) $rUser = mysqli_fetch_assoc($resU);
            mysqli_stmt_close($stmtU);
        }
        logActivity($connect, $user_id, $rUser['username'] ?? null, $rUser['role'] ?? 'User', 'Security', 'User reset their password', 'Success');
        unset(
            $_SESSION['pw_reset_user_id'],
            $_SESSION['recover_email'],
            $_SESSION['recover_username'],
            $_SESSION['recover_idnum'],
            $_SESSION['recover_user_id'],
            $_SESSION['recover_otp'],
            $_SESSION['recover_otp_expires'],
            $_SESSION['recover_otp_user_id']
        );
        header('Location: ./login.php?reset=success');
        exit();
    }

    logActivity($connect, $user_id, null, null, 'Security', 'Password reset attempt failed', 'Failed');
    header('Location: ./change_password.php?error=save');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Change Password | UiAttend</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../css/recovery.css?v=4.9" />
</head>
<body>
  <div class="page-wrapper">
    <div class="bg-wave bg-wave-bottom"></div>
    <div class="bg-blob bg-blob-top"></div>

    <header class="navbar">
        <div class="nav-container">
            <a onclick="getHome()" href="#" class="nav-logo logo-link">
                <img src="../images/system_logo.png" alt="UiAttend" class="nav-logo-img">
                <div class="nav-logo-text">
                    <h1>UiAttend</h1>
                    <span>Attendance that works for you.</span>
                </div>
            </a>
            <nav class="nav-menu">
                
            </nav>
            <div class="nav-actions">
                <a onclick="getLogin()" href="#" class="btn-signin">Sign In</a>
                <a onclick="getRegister()" href="#" class="btn-getstarted">Get Started</a>
            </div>
            <button class="menu-toggle" aria-label="Toggle menu">
                <span></span><span></span><span></span>
            </button>
        </div>
    </header>

    <main class="auth-main">
        <div class="auth-container">
            <div class="auth-left">
                <div class="hero-badge">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                    </svg>
                    Secure Password Reset
                </div>
                <h1 class="hero-heading">
                    Create a new<br><span class="gradient-text">password.</span>
                </h1>
                <p class="hero-desc">
                    Choose a strong, unique password that you haven't used before. It must be at least 8 characters long with a mix of letters, numbers, and special characters.
                </p>
                <div class="hero-features">
                    <div class="hero-feature">
                        <div class="hero-feature-icon icon-green">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                            </svg>
                        </div>
                        <div>
                            <h4>Secure</h4>
                            <p>Encrypted storage</p>
                        </div>
                    </div>
                    <div class="hero-feature-divider"></div>
                    <div class="hero-feature">
                        <div class="hero-feature-icon icon-blue">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                            </svg>
                        </div>
                        <div>
                            <h4>Private</h4>
                            <p>Only you know it</p>
                        </div>
                    </div>
                    <div class="hero-feature-divider"></div>
                    <div class="hero-feature">
                        <div class="hero-feature-icon icon-teal">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="20 6 9 17 4 12"></polyline>
                            </svg>
                        </div>
                        <div>
                            <h4>Simple</h4>
                            <p>One step away</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="auth-right">
                <div class="recover-card">
                    <form action="" method="POST" id="change-password-form" novalidate>
                        <div class="card-header">
                            <h2>Change Password</h2>
                            <p>Enter a new password to regain access to your account.</p>
                            <?php if (isset($_SESSION['recover_email'])): ?>
                                <div class="verified-line">
                                    <span class="info-tag">
                                        <i class="fa-solid fa-circle-user"></i>
                                        <?php echo htmlspecialchars(mask_email($_SESSION['recover_email'])); ?>
                                    </span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <div class="form-box">
                                <label for="newpass">Enter Password <span class="required">*</span></label>
                                <div class="input-wrapper password-wrapper">
                                    <input type="password" id="newpass" name="pass" placeholder="New Password" autocomplete="new-password" />
                                    <i class="fa-solid fa-eye-slash" id="eyeicon-change"></i>
                                </div>
                                <small id="strength" style="display:block;margin-top:6px;color:var(--text-light);font-size:0.78rem;">Strength: -</small>
                            </div>
                        </div>

                        <div class="form-group">
                            <div class="form-box">
                                <label for="repass">Re-enter Password <span class="required">*</span></label>
                                <div class="input-wrapper password-wrapper">
                                    <input type="password" id="repass" name="repass" placeholder="Re-enter New Password" autocomplete="new-password" />
                                </div>
                                <small id="matchmsg" style="display:block;margin-top:6px;color:var(--text-light);font-size:0.78rem;">Must match.</small>
                            </div>
                        </div>

                        <div class="form-actions">
                            <button class="btn btn-primary" type="submit" id="save-password-btn">Save Password</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <footer class="footer">
        <p>&copy; <?php echo date('Y'); ?> UiAttend | All Rights Reserved</p>
    </footer>
  </div>

  <script>
    (function() {
      sessionStorage.setItem('uiattend_password_reset_ready', '1');
      window.addEventListener('pageshow', function(event) {
        if (event.persisted && sessionStorage.getItem('uiattend_password_reset_ready') !== '1') {
          window.location.replace('./recover.php?step=otp&error=expired');
        }
      });
    })();
  </script>
  <script src="../javascript/change_password.js?v=6"></script>
  <script src="../javascript/routing.js"></script>
</body>
</html>
