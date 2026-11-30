<?php
// Simple login: prepared statements + password_verify + basic lockout
include '../server/db.php';
if (function_exists('configureAuthSessionCookie')) {
    configureAuthSessionCookie();
}
if (session_status() === PHP_SESSION_NONE) { session_start(); }

function clearPasswordRecoverySession() {
    unset(
        $_SESSION['recover_user_id'],
        $_SESSION['recover_email'],
        $_SESSION['recover_username'],
        $_SESSION['recover_idnum'],
        $_SESSION['recover_otp'],
        $_SESSION['recover_otp_expires'],
        $_SESSION['recover_otp_user_id'],
        $_SESSION['pw_reset_user_id']
    );
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    clearPasswordRecoverySession();
}

/* ---- Login logging helpers ---- */
function uaDevice($ua) {
    $ua = $ua !== null ? $ua : '';
    if (stripos($ua, 'android') !== false) return 'Mobile (Android)';
    if (stripos($ua, 'iphone') !== false || stripos($ua, 'ipad') !== false) return 'iOS Device';
    if (stripos($ua, 'windows') !== false) return 'Desktop (Windows)';
    if (stripos($ua, 'macintosh') !== false || stripos($ua, 'mac os') !== false) return 'Desktop (Mac)';
    if (stripos($ua, 'linux') !== false) return 'Desktop (Linux)';
    return 'Unknown Device';
}

function uaBrowser($ua) {
    $ua = $ua !== null ? $ua : '';
    if (stripos($ua, 'edg') !== false) return 'Edge';
    if (stripos($ua, 'chrome') !== false) return 'Chrome';
    if (stripos($ua, 'firefox') !== false) return 'Firefox';
    if (stripos($ua, 'safari') !== false) return 'Safari';
    if (stripos($ua, 'opera') !== false || stripos($ua, 'opr') !== false) return 'Opera';
    return 'Unknown';
}

function uaOs($ua) {
    $ua = $ua !== null ? $ua : '';
    if (stripos($ua, 'windows nt 10') !== false) return 'Windows 10/11';
    if (stripos($ua, 'windows') !== false) return 'Windows';
    if (stripos($ua, 'android') !== false) return 'Android';
    if (stripos($ua, 'iphone') !== false) return 'iOS (iPhone)';
    if (stripos($ua, 'ipad') !== false) return 'iPadOS';
    if (stripos($ua, 'mac os') !== false) return 'macOS';
    if (stripos($ua, 'linux') !== false) return 'Linux';
    return 'Unknown';
}

function logLoginAttempt($connect, $userId, $username, $status, $reason = '') {
    // Keep unsuccessful sign-ins out of Login Logs and Activity Logs.
    // The separate user_sessions counters still enforce temporary lockouts.
    if (!$connect || $status !== 'Success') return;
    $userAgent = isset($_SERVER['HTTP_USER_AGENT']) ? (string)$_SERVER['HTTP_USER_AGENT'] : '';
    $ip        = isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : '';
    if ($ip === '::1') { $ip = '127.0.0.1'; }
    $device    = uaDevice($userAgent);
    $browser   = uaBrowser($userAgent);
    $os        = uaOs($userAgent);
    $sql = "INSERT INTO login_logs (user_id, username, login_status, ip_address, device, browser, os, user_agent)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    if ($stmt = @mysqli_prepare($connect, $sql)) {
        @mysqli_stmt_bind_param($stmt, 'isssssss', $userId, $username, $status, $ip, $device, $browser, $os, $userAgent);
        @mysqli_stmt_execute($stmt);
        @mysqli_stmt_close($stmt);
    }

    $actStatus = ($status === 'Success') ? 'Success' : 'Failed';
    $reasonText = ($reason !== '') ? ' — ' . $reason : '';
    logActivity($connect, $userId, $username, null, 'Login', 'Login attempt (' . $status . ')' . $reasonText . ' for @' . $username, $actStatus);
}
/* ---- End login logging helpers ---- */

$existingSuperAdminSession = false;
// Keep the sign-in page visible when a Super Admin is already signed in here,
// so an attempt to switch accounts explains why it cannot proceed.
if (isset($_SESSION['auth_user_id'])) {
    if (!empty($_SESSION['setup_link_flow'])) {
        $setupUserId = (int)$_SESSION['auth_user_id'];
        $setupNeeds = $connect ? getAccountSetupNeeds($connect, $setupUserId) : ['any' => false];
        if (empty($setupNeeds['any'])) {
            finishSetupLinkAndGoToLogin('', $connect);
        }
        $next = accountSetupNextFile($setupNeeds);
        header('Location: ./' . ($next !== '' ? $next : 'complete_account_info.php'));
        exit();
    }
    $setupNeeds = $connect ? getAccountSetupNeeds($connect, (int)$_SESSION['auth_user_id']) : ['any' => false];
    if (!empty($setupNeeds['any'])) {
        if (!empty($setupNeeds['otp'])) {
            header('Location: ./first_login_otp.php');
        } else {
            $next = accountSetupNextFile($setupNeeds);
            header('Location: ./' . ($next !== '' ? $next : 'account_setup_prompt.php'));
        }
        exit();
    }
    if ($connect && userRequiresPostSetupOtp($connect, (int)$_SESSION['auth_user_id'])) {
        $_SESSION['post_setup_otp_user'] = (int)$_SESSION['auth_user_id'];
        header('Location: ./first_login_otp.php');
        exit();
    }
    $sessionRole = $_SESSION['auth_role'] ?? 'User';
    if ($sessionRole === 'SuperAdmin') {
        $saUserId = (int)$_SESSION['auth_user_id'];
        $held = $connect && function_exists('superAdminSessionIsHeldBy')
            && superAdminSessionIsHeldBy(
                $connect,
                $saUserId,
                (string)($_SESSION['sa_session_token'] ?? '')
            );
        if ($held) {
            $existingSuperAdminSession = true;
        } else {
            if (function_exists('clearPhpAuthSession')) {
                clearPhpAuthSession();
            } else {
                unset($_SESSION['auth_user_id'], $_SESSION['auth_username'], $_SESSION['auth_role'], $_SESSION['sa_session_token']);
            }
        }
        // Stale browser login is not a 1-hour timeout. Show the sign-in form.
    } elseif ($sessionRole === 'Admin') {
        header('Location: ./Admin/AdminDashboard.php');
        exit();
    } else {
        header('Location: ./User/UserDashboard.php');
        exit();
    }
}

// Lockout configuration (escalating per account)
// After 3 consecutive failures: 15s, then 30s, then 60s for subsequent groups
$LOCK_SEQUENCE = [15, 30, 60]; // seconds; stage indexes 0,1,2 (2+ repeats 60s)

// If this is a GET request, check if a previously locked account exists in session and still locked
// Avoid redirect loop: if we're already on error=locked, let the page render and JS handle the countdown
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_SESSION['lock_user_id']) && (!isset($_GET['error']) || $_GET['error'] !== 'locked')) {
    $lockUserId = (int)$_SESSION['lock_user_id'];
    // Look up locked_until and username
    $sqlLu = "SELECT u.username, s.locked_until FROM users u
              LEFT JOIN user_sessions s ON s.user_id = u.id
              WHERE u.id = ? ORDER BY s.id DESC LIMIT 1";
    if ($stmtLu = mysqli_prepare($connect, $sqlLu)) {
        mysqli_stmt_bind_param($stmtLu, 'i', $lockUserId);
        mysqli_stmt_execute($stmtLu);
        $resLu = mysqli_stmt_get_result($stmtLu);
        $rowLu = $resLu ? mysqli_fetch_assoc($resLu) : null;
        mysqli_stmt_close($stmtLu);
        if ($rowLu && !empty($rowLu['locked_until'])) {
            $nowRes = mysqli_query($connect, "SELECT NOW() AS now_ts");
            $nowRow = $nowRes ? mysqli_fetch_assoc($nowRes) : null;
            $nowTs = $nowRow ? strtotime($nowRow['now_ts']) : time();
            $luTs = strtotime($rowLu['locked_until']);
            if ($luTs && $nowTs < $luTs) {
                $remain = $luTs - $nowTs;
                $u = urlencode($rowLu['username']);
                header("Location: ./login.php?error=locked&u=$u&remain=$remain");
                exit();
            }
        }
    }
    // If here, not locked anymore; clear lock session marker
    unset($_SESSION['lock_user_id'], $_SESSION['lock_username']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$existingSuperAdminSession && isset($_POST['request_setup'])) {
    requestAccountSetupLinkByEmail($connect, (string)($_POST['setup_email'] ?? ''));
    header('Location: ./login.php?setup=sent');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$existingSuperAdminSession) {
    $login = isset($_POST['login']) ? trim($_POST['login']) : (isset($_POST['username']) ? trim($_POST['username']) : '');
    $password = isset($_POST['password']) ? (string)$_POST['password'] : '';
    if ($login === '' || $password === '') {
        header('Location: ./login.php?error=empty');
        exit();
    }

    // 1) Find user by username or email
    $sqlUser = "SELECT id, username, email, password_hash, role, approval_status, is_active, is_blocked, is_superadmin_active, first_name, last_name FROM users WHERE (username = ? OR email = ?) LIMIT 1";
    $stmtUser = mysqli_prepare($connect, $sqlUser);
    mysqli_stmt_bind_param($stmtUser, 'ss', $login, $login);
    mysqli_stmt_execute($stmtUser);
    $resUser = mysqli_stmt_get_result($stmtUser);
    $user = $resUser ? mysqli_fetch_assoc($resUser) : null;
    mysqli_stmt_close($stmtUser);

    if (!$user) {
        header('Location: ./login.php?error=user');
        exit();
    }
    if (!$user['is_active']) {
        header('Location: ./login.php?error=inactive');
        exit();
    }

    // Registration approval gate (checked before is_blocked so pending/rejected
    // accounts get the correct message instead of "blocked")
    $approvalStatus = ($user['approval_status'] ?? 'Approved') ?: 'Approved';
    if ($approvalStatus === 'Pending') {
        header('Location: ./login.php?error=pending');
        exit();
    }
    if ($approvalStatus === 'Rejected') {
        header('Location: ./login.php?error=rejected');
        exit();
    }

    $isBlockedAccount = isset($user['is_blocked']) && (int)$user['is_blocked'] === 1;

    if ($isBlockedAccount) {
        if (($user['role'] ?? '') === 'SuperAdmin') {
            notifyBlockedSuperAdminLogin(
                $connect,
                (int)$user['id'],
                (string)($user['username'] ?? ''),
                (string)($user['first_name'] ?? ''),
                (string)($user['last_name'] ?? '')
            );
        }
        header('Location: ./login.php?error=blocked');
        exit();
    }

    $userId = (int)$user['id'];

    if (userNeedsSetupLinkToLogin($connect, $userId)) {
        header('Location: ./login.php?error=setup_pending&u=' . urlencode($user['username']));
        exit();
    }

    // Ensure user_sessions has lock_stage column (idempotent check)
    $colRes = mysqli_query($connect, "SHOW COLUMNS FROM user_sessions LIKE 'lock_stage'");
    if ($colRes && mysqli_num_rows($colRes) === 0) {
        @mysqli_query($connect, "ALTER TABLE user_sessions ADD COLUMN lock_stage INT NOT NULL DEFAULT 0");
    }

    // 2) Fetch or create session control row for this user
    $sqlSessSel = "SELECT failed_attempts, locked_until, is_active, expires_at, IFNULL(lock_stage,0) AS lock_stage FROM user_sessions WHERE user_id = ? ORDER BY id DESC LIMIT 1";
    $stmtSel = mysqli_prepare($connect, $sqlSessSel);
    mysqli_stmt_bind_param($stmtSel, 'i', $userId);
    mysqli_stmt_execute($stmtSel);
    $resSess = mysqli_stmt_get_result($stmtSel);
    $sess = $resSess ? mysqli_fetch_assoc($resSess) : null;
    mysqli_stmt_close($stmtSel);

    if (!$sess) {
        // Create initial throttle/control row with NULL session_token (no authenticated session yet)
        $sqlSessIns = "INSERT INTO user_sessions (user_id, session_token, created_at, expires_at, is_active, failed_attempts, locked_until, lock_stage)
                       VALUES (?, NULL, NOW(), DATE_ADD(NOW(), INTERVAL 1 DAY), 0, 0, NULL, 0)";
        $stmtIns = mysqli_prepare($connect, $sqlSessIns);
        mysqli_stmt_bind_param($stmtIns, 'i', $userId);
        mysqli_stmt_execute($stmtIns);
        mysqli_stmt_close($stmtIns);
        $sess = ['failed_attempts' => 0, 'locked_until' => null, 'lock_stage' => 0];
    }

    // 3) If locked, deny immediately with countdown
    $nowRes = mysqli_query($connect, "SELECT NOW() AS now_ts");
    $nowRow = $nowRes ? mysqli_fetch_assoc($nowRes) : null;
    $nowTs = $nowRow ? strtotime($nowRow['now_ts']) : time();
    $lockedUntilTs = isset($sess['locked_until']) && $sess['locked_until'] ? strtotime($sess['locked_until']) : 0;
    if ($lockedUntilTs && $nowTs < $lockedUntilTs) {
        if (function_exists('logSystem')) {
            logSystem($connect, $userId, (string)$user['username'], (string)($user['role'] ?? ''), 'Session', 'Sign-in denied while the account lock was active.', 'Failed');
        }
        $remain = $lockedUntilTs - $nowTs;
        $u = urlencode($login);
        // Remember which account is locked to keep countdown across navigation
        $_SESSION['lock_user_id'] = $userId;
        $_SESSION['lock_username'] = $user['username'];
        header("Location: ./login.php?error=locked&u=$u&remain=$remain");
        exit();
    }

    // 4) Verify password
    if (!password_verify($password, $user['password_hash'])) {
        $failed = (int)$sess['failed_attempts'] + 1;
        $stage = isset($sess['lock_stage']) ? (int)$sess['lock_stage'] : 0;

        if ($failed >= 3) {
            // Determine lock duration based on stage
            $idx = $stage < 2 ? $stage : 2;
            $seconds = $LOCK_SEQUENCE[$idx];
            // Prepare update: lock and escalate stage (cap at 2)
            $newStage = $stage < 2 ? $stage + 1 : 2;
            $sqlUpd = "UPDATE user_sessions
                       SET failed_attempts = 0,
                           locked_until = DATE_ADD(NOW(), INTERVAL ? SECOND),
                           lock_stage = ?
                       WHERE user_id = ?";
            $stmtUpd = mysqli_prepare($connect, $sqlUpd);
            mysqli_stmt_bind_param($stmtUpd, 'iii', $seconds, $newStage, $userId);
            mysqli_stmt_execute($stmtUpd);
            mysqli_stmt_close($stmtUpd);
            if (function_exists('logSystem')) {
                logSystem($connect, $userId, (string)$user['username'], (string)($user['role'] ?? ''), 'Session', 'Lock timer started for ' . (int)$seconds . ' seconds after repeated failed sign-ins.', 'Success');
            }

            $u = urlencode($login);
            // Remember which account is locked
            $_SESSION['lock_user_id'] = $userId;
            $_SESSION['lock_username'] = $user['username'];
            header("Location: ./login.php?error=locked&u=$u&remain=$seconds");
            exit();
        } else {
            // Just increment failure count
            $sqlInc = "UPDATE user_sessions SET failed_attempts = ? WHERE user_id = ?";
            $stmtInc = mysqli_prepare($connect, $sqlInc);
            mysqli_stmt_bind_param($stmtInc, 'ii', $failed, $userId);
            mysqli_stmt_execute($stmtInc);
            mysqli_stmt_close($stmtInc);

            $u = urlencode($login);
            header("Location: ./login.php?error=pass&u=$u");
            exit();
        }
    }

    // Temporary-password setup can proceed without claiming the active Super Admin portal slot.
    $sessionRole = $user['role'] ?? 'User';
    $setupNeeds = getAccountSetupNeeds($connect, $userId);
    $credentialSetupFlow = in_array($sessionRole, ['Admin', 'SuperAdmin'], true)
        && !empty($setupNeeds['any']) && !userNeedsSetupLinkToLogin($connect, $userId);
    $postSetupOtp = in_array($sessionRole, ['Admin', 'SuperAdmin'], true) && userRequiresPostSetupOtp($connect, $userId);
    $deferSuperAdminClaim = $credentialSetupFlow || $postSetupOtp;
    $saToken = '';
    if ($sessionRole === 'SuperAdmin' && !$deferSuperAdminClaim) {
        $claim = acquireSuperAdminSession($connect, $userId, (string)$user['username']);
        if (empty($claim['ok'])) {
            $denyError = (($claim['error'] ?? '') === 'sa_busy') ? 'sa_busy' : 'sa_in_use';
            header('Location: ./login.php?error=' . $denyError);
            exit();
        }
        $saToken = (string)($claim['token'] ?? '');
    }

    // Reset counters, clear locks, reset stage, and start session
    session_regenerate_id(true);
    $newToken = bin2hex(random_bytes(24));
    $_SESSION['auth_session_token'] = $newToken;
    $idleSeconds = (!empty($setupNeeds['any']) || $postSetupOtp) ? 86400 : portalSessionIdleSeconds($sessionRole);
    $sqlReset = "UPDATE user_sessions
                 SET failed_attempts = 0, locked_until = NULL, lock_stage = 0, is_active = 1, created_at = NOW(),
                     expires_at = DATE_ADD(NOW(), INTERVAL ? SECOND), session_token = ?
                 WHERE user_id = ?";
    $stmtReset = mysqli_prepare($connect, $sqlReset);
    mysqli_stmt_bind_param($stmtReset, 'isi', $idleSeconds, $newToken, $userId);
    mysqli_stmt_execute($stmtReset);
    mysqli_stmt_close($stmtReset);

    // Clear any lock marker on success
    unset($_SESSION['lock_user_id'], $_SESSION['lock_username']);
    logLoginAttempt($connect, $userId, $user['username'], 'Success');
    $_SESSION['auth_user_id'] = $userId;
    $_SESSION['auth_username'] = $user['username'];
    $_SESSION['auth_role'] = $sessionRole;
    $_SESSION['auth_started_at'] = time();
    // Every sign-in starts outside admin mode: students land on their student dashboard and
    // switch into an organization from the profile menu (server/switch_role.php).
    unset($_SESSION['org_admin_mode'], $_SESSION['attendance_active_org_id'], $_SESSION['attendance_org_admin'], $_SESSION['attendance_org_name']);
    if ($sessionRole === 'SuperAdmin') {
        $_SESSION['sa_session_token'] = $saToken;
        if (function_exists('stretchSuperAdminPhpSession')) {
            stretchSuperAdminPhpSession();
        }
    } else {
        unset($_SESSION['sa_session_token']);
    }

    if ($postSetupOtp) {
        $_SESSION['post_setup_otp_user'] = $userId;
        unset($_SESSION['setup_link_flow'], $_SESSION['onboarding_prompt_seen']);
        header('Location: ./first_login_otp.php');
        exit();
    }

    if (!empty($setupNeeds['any'])) {
        if ($credentialSetupFlow) {
            $_SESSION['setup_link_flow'] = 1;
            $_SESSION['onboarding_prompt_seen'] = 1;
        } else {
            unset($_SESSION['onboarding_prompt_seen']);
        }
        $next = accountSetupNextFile($setupNeeds);
        header('Location: ./' . ($next !== '' ? $next : 'account_setup_prompt.php'));
        exit();
    }

    // Role-based dashboard routing
    $sessionRole = $_SESSION['auth_role'];
    if ($sessionRole === 'SuperAdmin') {
        header('Location: ./SuperAdmin/SuperAdminDashboard.php');
    } elseif ($sessionRole === 'Admin') {
        header('Location: ./Admin/AdminDashboard.php');
    } else {
        header('Location: ./User/UserDashboard.php');
    }
    exit();
}
?>

<?php $vs = isset($_GET['viewsource']) ? '?viewsource=1' : ''; ?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In | UiAttend</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/login.css?v=3.9">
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
                    <a onclick="getHome()" href="#" class="btn-signin">Home</a>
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
                            <path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"></path>
                        </svg>
                        Smart Attendance, Smarter You
                    </div>
                    <h1 class="hero-heading">
                        Smart attendance<br>made <span class="gradient-text">simple.</span>
                    </h1>
                    <p class="hero-desc">
                        UiAttend is a smart attendance system that helps you record, track, and analyze attendance effortlessly and accurately.
                    </p>
                    <div class="hero-features">
                        <div class="hero-feature">
                            <div class="hero-feature-icon icon-green">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="9" cy="7" r="4"></circle>
                                </svg>
                            </div>
                            <div>
                                <h4>Easy &amp; Fast</h4>
                                <p>Take attendance in seconds</p>
                            </div>
                        </div>
                        <div class="hero-feature-divider"></div>
                        <div class="hero-feature">
                            <div class="hero-feature-icon icon-blue">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="18" y1="20" x2="18" y2="10"></line>
                                    <line x1="12" y1="20" x2="12" y2="4"></line>
                                    <line x1="6" y1="20" x2="6" y2="14"></line>
                                </svg>
                            </div>
                            <div>
                                <h4>Real-time </h4>
                                <p>Monitor attendance in real-time</p>
                            </div>
                        </div>
                        <div class="hero-feature-divider"></div>
                        <div class="hero-feature">
                            <div class="hero-feature-icon icon-teal">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                                </svg>
                            </div>
                            <div>
                                <h4>Secure &amp; Reliable</h4>
                                <p>Your data is protected and always safe</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="auth-right">
                    <div class="signin-card">
                        <div class="card-header">
                            <h2>Login</h2>
                            <p>Sign in to your account to continue.</p>
                        </div>

                        <?php if ($existingSuperAdminSession): ?>
                        <div class="login-access-notice" role="alert">
                            You are already signed in as @<?php echo htmlspecialchars((string)($_SESSION['auth_username'] ?? 'Super Admin'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?> in this browser.
                            <a href="../server/logout.php">Sign out</a> before signing in with another account.
                        </div>
                        <?php elseif (in_array((string)($_GET['error'] ?? ''), ['sa_in_use', 'sa_busy'], true)): ?>
                        <div class="login-access-notice" role="alert">
                            Another Super Admin is signed in. Only one Super Admin can use the portal at a time. Try again after that session ends.
                        </div>
                        <?php endif; ?>

                        <?php $sessionExpiredNotice = in_array((string)($_GET['error'] ?? ''), ['session_expired', 'sa_session_expired'], true); ?>
                        <form action="" method="POST" novalidate>
                            <div class="form-group">
                                <label for="username">Username</label>
                                <div class="input-wrapper">
                                    <i class="fa-regular fa-envelope input-icon"></i>
                                    <input type="text" id="username" name="username" placeholder="Enter your username" required value="<?php echo isset($_GET['u']) ? htmlspecialchars($_GET['u']) : '';?>"<?php if ($sessionExpiredNotice): ?> aria-describedby="username-error"<?php endif; ?>>
                                </div>
                                <?php if ($sessionExpiredNotice): ?>
                                <div id="username-error" class="login-inline-error" role="alert">Your session expired. Please sign in again.</div>
                                <?php endif; ?>
                            </div>
                            <div class="form-group">
                                <label for="password">Password</label>
                                <div class="input-wrapper password-wrapper">
                                    <i class="fa-solid fa-lock input-icon"></i>
                                    <input type="password" id="password" name="password" placeholder="Enter your password" required>
                                    <i class="fa-solid fa-eye-slash" id="eyeicon"></i>
                                </div>
                            </div>
                            <div class="form-options">
                                <label class="checkbox-wrapper">
                                    <input type="checkbox" name="remember">
                                    <span class="custom-checkbox"></span>
                                    Remember me
                                </label>
                            </div>
                            <button class="btn btn-primary-signin" type="submit">Sign In</button>
                        </form>


                        <div class="below">Don't have an account? <a onclick="getRegister()" href="#">Sign up</a></div>
                        <div class="auth-alt">
                            <div id="or-separator" class="or-separator" style="display:none;"><span>or</span></div>
                            <p id="forgot-section" class="forgot" style="display:none;">Forgot Password? <a onclick="getRecover()" href="#">Recover</a></p>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Registration success modal -->
    <div class="success-overlay" id="regSuccessModal" aria-hidden="true">
        <div class="success-card" role="dialog" aria-modal="true" aria-labelledby="regSuccessTitle">
            <div class="success-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
            </div>
            <h2 id="regSuccessTitle">Account Created Successfully!</h2>
            <p>Your account has been created and is now waiting for approval. You'll be able to sign in once an administrator approves your registration.</p>
            <div class="success-note"><i class="fa-solid fa-hourglass-half"></i> Awaiting admin approval</div>
            <button type="button" class="btn btn-primary-signin" id="regSuccessClose">Got it</button>
        </div>
    </div>

    <!-- Account activation success modal -->
    <div class="success-overlay" id="activationSuccessModal" aria-hidden="true">
        <div class="success-card" role="dialog" aria-modal="true" aria-labelledby="activationSuccessTitle">
            <h2 id="activationSuccessTitle">Account Setup Complete</h2>
            <p id="activationSuccessText">Your setup is complete. Sign in again with your username and new password.</p>
            <button type="button" class="btn btn-primary-signin" id="activationSuccessClose">Continue to Sign In</button>
        </div>
    </div>

    <!-- Inactive Super Admin notice after account setup -->
    <div class="success-overlay" id="awaitingPrivilegesModal" aria-hidden="true">
        <div class="success-card" role="dialog" aria-modal="true" aria-labelledby="awaitingPrivilegesTitle" aria-describedby="awaitingPrivilegesText">
            <div class="success-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="7" x2="12" y2="13"></line><circle cx="12" cy="17" r="1" fill="currentColor" stroke="none"></circle></svg>
            </div>
            <h2 id="awaitingPrivilegesTitle">Super Admin Account Inactive</h2>
            <p id="awaitingPrivilegesText">Another Super Admin is using the portal. Sign in after they log out.</p>
            <button type="button" class="btn btn-primary-signin" id="awaitingPrivilegesClose">Got it</button>
        </div>
    </div>

    <!-- Password reset success modal -->
    <div class="success-overlay" id="resetSuccessModal" aria-hidden="true">
        <div class="success-card" role="dialog" aria-modal="true" aria-labelledby="resetSuccessTitle">
            <h2 id="resetSuccessTitle">Password Changed Successfully</h2>
            <p>Your password has been updated. You can now sign in to your account using your new password.</p>
            <button type="button" class="btn btn-primary-signin" id="resetSuccessClose">Continue to Sign In</button>
        </div>
    </div>

    <script src="../javascript/shared/public_registration_draft.js?v=2"></script>
    <script src="../javascript/login.js?v=3.7"></script>
    <script src="../javascript/routing.js"></script>
</body>
</html>
