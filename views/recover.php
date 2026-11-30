<?php
include '../server/db.php';
require_once __DIR__ . '/../server/recovery_access.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Prevent the browser from serving stale copies of this page (e.g. via bfcache)
// when stepping back through the recovery flow.
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

function clear_recovery_session() {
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

function return_password_reset_to_otp_step() {
    if (isset($_SESSION['pw_reset_user_id'])) {
        $_SESSION['recover_otp_user_id'] = (int)$_SESSION['pw_reset_user_id'];
    }

    unset(
        $_SESSION['pw_reset_user_id'],
        $_SESSION['recover_otp'],
        $_SESSION['recover_otp_expires']
    );
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && !isset($_GET['step']) && !isset($_GET['resend_otp']) && !isset($_GET['back'])) {
    clear_recovery_session();
}

// Redirect if logged in
if (isset($_SESSION['auth_user_id'])) {
    $sessionRole = $_SESSION['auth_role'] ?? 'User';
    if ($sessionRole === 'SuperAdmin') {
        header('Location: ./SuperAdmin/SuperAdminDashboard.php');
    } elseif ($sessionRole === 'Admin') {
        header('Location: ./Admin/AdminDashboard.php');
    } else {
        header('Location: ./User/UserDashboard.php');
    }
    exit();
}

// Back button on the questions step: clear recovery progress and return to the email form
if (isset($_GET['back'])) {
    clear_recovery_session();
    header('Location: ./recover.php');
    exit();
}

// Fetch user by a single identifier that matches EITHER user_id (ID number) OR username
function fetch_user_by_identifier($connect, $identifier) {
    $identifier = trim($identifier);
    if ($identifier === '') return null;

    $sql = "SELECT id, email, user_id, username, approval_status, is_blocked FROM users WHERE user_id = ? OR username = ? LIMIT 1";
    $stmt = mysqli_prepare($connect, $sql);
    if (!$stmt) return null;
    mysqli_stmt_bind_param($stmt, 'ss', $identifier, $identifier);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $user = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($stmt);
    return $user;
}

// Fetch security questions
function fetch_questions($connect, $user_id) {
    $sql = "SELECT q1, a1, q2, a2, q3, a3 FROM user_security_questions WHERE user_id = ? LIMIT 1";
    $stmt = mysqli_prepare($connect, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $user_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($stmt);
    return $row;
}

function recovery_question_sets() {
    return [
        1 => [
            'Who is your best friend in Elementary?',
            'What city were you born in?',
            'What was the name of your first school?',
            'What was your childhood nickname?'
        ],
        2 => [
            'What is the name of your favorite pet?',
            'What is your mother\'s maiden name?',
            'What was the name of your first car?',
            'What is your favorite food?'
        ],
        3 => [
            'Who is your favorite teacher in high school?',
            'What is your favorite book?',
            'What street did you grow up on?',
            'What was your dream job as a child?'
        ]
    ];
}

function recovery_question_choices($savedQuestion, $slotIndex, $allSavedQuestions = []) {
    static $renderedRecoveryQuestions = [];

    $questionSets = recovery_question_sets();
    $slotQuestions = $questionSets[$slotIndex] ?? [];
    $otherSavedQuestions = array_values(array_diff($allSavedQuestions, [$savedQuestion]));
    $choices = [$savedQuestion];
    $renderedRecoveryQuestions[] = $savedQuestion;

    foreach ($slotQuestions as $question) {
        if (
            $question !== $savedQuestion
            && !in_array($question, $otherSavedQuestions, true)
            && !in_array($question, $renderedRecoveryQuestions, true)
            && !in_array($question, $choices, true)
        ) {
            $choices[] = $question;
            $renderedRecoveryQuestions[] = $question;
        }
        if (count($choices) === 4) {
            break;
        }
    }

    if (count($choices) < 4) {
        foreach ($questionSets as $fallbackQuestions) {
            foreach ($fallbackQuestions as $question) {
                if (
                    $question !== $savedQuestion
                    && !in_array($question, $otherSavedQuestions, true)
                    && !in_array($question, $renderedRecoveryQuestions, true)
                    && !in_array($question, $choices, true)
                ) {
                    $choices[] = $question;
                    $renderedRecoveryQuestions[] = $question;
                }
                if (count($choices) === 4) {
                    break 2;
                }
            }
        }
    }

    $offset = abs(crc32($savedQuestion . ':' . $slotIndex)) % count($choices);
    return array_merge(array_slice($choices, $offset), array_slice($choices, 0, $offset));
}

function render_recovery_question_select($name, $savedQuestion, $slotIndex, $allSavedQuestions = []) {
    echo '<select id="' . htmlspecialchars($name) . '" name="' . htmlspecialchars($name) . '" required data-static-options="1">';
    echo '<option value="" selected disabled>Select your security question</option>';
    foreach (recovery_question_choices($savedQuestion, $slotIndex, $allSavedQuestions) as $question) {
        echo '<option value="' . htmlspecialchars($question) . '">' . htmlspecialchars($question) . '</option>';
    }
    echo '</select>';
}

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

// Mask a user ID (xxxx-xxxx), keeping the first 2 and last 2 digits
function mask_user_id($userId) {
    $userId = trim($userId);
    if (strlen($userId) <= 4) return $userId;
    $parts = explode('-', $userId);
    if (count($parts) === 2) {
        return substr($parts[0], 0, 2) . str_repeat('*', max(1, strlen($parts[0]) - 2))
             . '-' . str_repeat('*', max(1, strlen($parts[1]) - 2)) . substr($parts[1], -2);
    }
    return substr($userId, 0, 2) . str_repeat('*', max(1, strlen($userId) - 4)) . substr($userId, -2);
}

// Re-check accounts already in recovery if approval or block status changes mid-flow.
foreach (['recover_user_id', 'recover_otp_user_id', 'pw_reset_user_id'] as $recoverySessionKey) {
    if (isset($_SESSION[$recoverySessionKey])) {
        $accessError = passwordRecoveryAccessErrorForUser($connect, (int)$_SESSION[$recoverySessionKey]);
        if ($accessError !== '') {
            clear_recovery_session();
            header('Location: ./recover.php?error=' . $accessError);
            exit();
        }
    }
}

// Handle POST for identifier submission (accepts either ID Number or Username)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['stage']) && $_POST['stage'] === 'email') {
    $identifier = isset($_POST['identifier']) ? trim($_POST['identifier']) : '';

    // Identifier must not be empty
    if ($identifier === '') {
        header('Location: ./recover.php?error=empty_identifier');
        exit();
    }

    // Detect format: if it has a dash, validate as ID number; otherwise validate as username
    $looksLikeId = strpos($identifier, '-') !== false;
    if ($looksLikeId) {
        if (!preg_match('/^\d{4}-\d{4}$/', $identifier)) {
            header('Location: ./recover.php?error=invalid_identifier');
            exit();
        }
    } else {
        if (!preg_match('/^[a-z]{2,}_[a-z]{2,}$/', $identifier)) {
            header('Location: ./recover.php?error=invalid_identifier');
            exit();
        }
    }

    $user = fetch_user_by_identifier($connect, $identifier);
    if (!$user) {
        header('Location: ./recover.php?error=unknown_id');
        exit();
    }

    $accessError = passwordRecoveryAccessError($user);
    if ($accessError !== '') {
        clear_recovery_session();
        header('Location: ./recover.php?error=' . $accessError);
        exit();
    }

    $qs = fetch_questions($connect, (int)$user['id']);
    if (!$qs) {
        header('Location: ./recover.php?error=no_questions');
        exit();
    }

    $_SESSION['recover_user_id'] = (int)$user['id'];
    $_SESSION['recover_email'] = $user['email'];
    $_SESSION['recover_username'] = $user['username'];
    $_SESSION['recover_idnum'] = $user['user_id'];
    header('Location: ./recover.php?step=questions');
    exit();
}

// Handle POST for security answers
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['stage']) && $_POST['stage'] === 'answers') {
    if (!isset($_SESSION['recover_user_id'])) {
        header('Location: ./recover.php');
        exit();
    }

    $user_id = (int)$_SESSION['recover_user_id'];
    $qs = fetch_questions($connect, $user_id);
    if (!$qs) {
        header('Location: ./recover.php?error=no_questions');
        exit();
    }

    $a1 = isset($_POST['a1']) ? trim($_POST['a1']) : '';
    $a2 = isset($_POST['a2']) ? trim($_POST['a2']) : '';
    $a3 = isset($_POST['a3']) ? trim($_POST['a3']) : '';
    $q1 = isset($_POST['q1']) ? trim($_POST['q1']) : '';
    $q2 = isset($_POST['q2']) ? trim($_POST['q2']) : '';
    $q3 = isset($_POST['q3']) ? trim($_POST['q3']) : '';

    if ($q1 === '' || $q2 === '' || $q3 === '' || $a1 === '' || $a2 === '' || $a3 === '') {
        header('Location: ./recover.php?step=questions&error=empty');
        exit();
    }

    $c1 = hash_equals((string)$qs['q1'], $q1) && password_verify($a1, $qs['a1']);
    $c2 = hash_equals((string)$qs['q2'], $q2) && password_verify($a2, $qs['a2']);
    $c3 = hash_equals((string)$qs['q3'], $q3) && password_verify($a3, $qs['a3']);
    $correct = ($c1 ? 1 : 0) + ($c2 ? 1 : 0) + ($c3 ? 1 : 0);
    if ($correct < 2) {
        $wrong = 3 - $correct;
        header('Location: ./recover.php?step=questions&error=mismatch&wrong=' . $wrong);
        exit();
    }

    // Security answers passed: generate an OTP and send it to the user's email.
    $otp = strval(random_int(100000, 999999));
    $_SESSION['recover_otp'] = $otp;
    $_SESSION['recover_otp_expires'] = time() + 600; // valid for 10 minutes
    $_SESSION['recover_otp_user_id'] = $user_id;

    require_once __DIR__ . '/../server/send_otp_mail.php';
    $sent = send_otp_email($_SESSION['recover_email'], $otp);
    if (function_exists('logSystemEmail')) {
        logSystemEmail($connect, (int)($_SESSION['recover_otp_user_id'] ?? 0), (string)($_SESSION['recover_username'] ?? ''), '', 'Password-recovery code', (string)$_SESSION['recover_email'], (bool)$sent);
    }

    unset($_SESSION['recover_user_id'], $_SESSION['recover_idnum']);
    // Keep recover_email so the OTP step can display where the code was sent / allow resend.

    if (!$sent) {
        header('Location: ./recover.php?step=otp&error=send_failed');
        exit();
    }

    header('Location: ./recover.php?step=otp&sent=1');
    exit();
}

// Resend the OTP code
if (isset($_GET['resend_otp'])) {
    if (isset($_SESSION['recover_email'])) {
        // Re-establish a full OTP from the stored email so a fresh code can be
        // delivered even if the previous one was already consumed.
        if (isset($_SESSION['pw_reset_user_id'])) {
            $_SESSION['recover_otp_user_id'] = (int)$_SESSION['pw_reset_user_id'];
        }
        $otp = strval(random_int(100000, 999999));
        $_SESSION['recover_otp'] = $otp;
        $_SESSION['recover_otp_expires'] = time() + 600;

        require_once __DIR__ . '/../server/send_otp_mail.php';
        $sent = send_otp_email($_SESSION['recover_email'], $otp);
        if (function_exists('logSystemEmail')) {
            logSystemEmail($connect, (int)($_SESSION['recover_otp_user_id'] ?? 0), (string)($_SESSION['recover_username'] ?? ''), '', 'Password-recovery code', (string)$_SESSION['recover_email'], (bool)$sent);
        }

        header('Location: ./recover.php?step=otp' . ($sent ? '&resent=1' : '&error=resend_failed'));
        exit();
    }

    // No email in session anymore (e.g. recovery was fully completed). Keep the
    // user on the OTP step and show the expired message instead of dropping them.
    header('Location: ./recover.php?step=otp&error=expired');
    exit();
}

// Handle POST for OTP verification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['stage']) && $_POST['stage'] === 'otp') {
    if (!isset($_SESSION['recover_otp'], $_SESSION['recover_otp_user_id'])) {
        logSystem($connect, (int)($_SESSION['recover_otp_user_id'] ?? 0), (string)($_SESSION['recover_username'] ?? ''), '', 'OTP', 'Password-recovery code verification failed: no active code.', 'Failed');
        header('Location: ./recover.php?step=otp&error=expired');
        exit();
    }

    $entered = isset($_POST['otp']) ? trim($_POST['otp']) : '';
    if ($entered === '') {
        logSystem($connect, (int)$_SESSION['recover_otp_user_id'], (string)($_SESSION['recover_username'] ?? ''), '', 'OTP', 'Password-recovery code verification failed: no code entered.', 'Failed');
        header('Location: ./recover.php?step=otp&error=empty');
        exit();
    }

    if (time() > (int)$_SESSION['recover_otp_expires']) {
        logSystem($connect, (int)$_SESSION['recover_otp_user_id'], (string)($_SESSION['recover_username'] ?? ''), '', 'OTP', 'Password-recovery code verification failed: code expired.', 'Failed');
        unset($_SESSION['recover_otp'], $_SESSION['recover_otp_expires'], $_SESSION['recover_otp_user_id']);
        header('Location: ./recover.php?step=otp&error=expired');
        exit();
    }

    if (!hash_equals((string)$_SESSION['recover_otp'], $entered)) {
        logSystem($connect, (int)$_SESSION['recover_otp_user_id'], (string)($_SESSION['recover_username'] ?? ''), '', 'OTP', 'Password-recovery code verification failed.', 'Failed');
        header('Location: ./recover.php?step=otp&error=invalid');
        exit();
    }

    // OTP matched: allow the password reset to proceed.
    logSystem($connect, (int)$_SESSION['recover_otp_user_id'], (string)($_SESSION['recover_username'] ?? ''), '', 'OTP', 'Password-recovery code verified.', 'Success');
    $_SESSION['pw_reset_user_id'] = (int)$_SESSION['recover_otp_user_id'];
    // Keep recover_email in the session so the Resend link can still send a fresh
    // code if the user navigates back to the OTP step. The used OTP itself is cleared.
    unset(
        $_SESSION['recover_otp'],
        $_SESSION['recover_otp_expires'],
        $_SESSION['recover_otp_user_id'],
        $_SESSION['recover_user_id'],
        $_SESSION['recover_idnum']
    );
    header('Location: ./change_password.php');
    exit();
}

// Determine stage
$step = isset($_GET['step']) ? $_GET['step'] : 'email';
if ($step === 'otp') {
    if (isset($_SESSION['pw_reset_user_id'])) {
        return_password_reset_to_otp_step();
        header('Location: ./recover.php?step=otp&error=expired');
        exit();
    }

    if (!isset($_SESSION['recover_otp_user_id'])) {
        header('Location: ./recover.php');
        exit();
    }
}
$qs = null;
if ($step === 'questions' && isset($_SESSION['recover_user_id'])) {
    $qs = fetch_questions($connect, (int)$_SESSION['recover_user_id']);
}
$savedRecoveryQuestions = $qs ? [$qs['q1'], $qs['q2'], $qs['q3']] : [];
?>


<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Account Recovery | UiAttend</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/recovery.css?v=5.4" />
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
                    Secure Account Recovery
                </div>
                <h1 class="hero-heading">
                    Regain access to<br>your <span class="gradient-text">account.</span>
                </h1>
                <p class="hero-desc">
                    Forgot your password? No worries. Verify your identity using your credentials and security questions to safely reset your password and get back to tracking attendance.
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
                            <p>Protected verification</p>
                        </div>
                    </div>
                    <div class="hero-feature-divider"></div>
                    <div class="hero-feature">
                        <div class="hero-feature-icon icon-blue">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"></path>
                            </svg>
                        </div>
                        <div>
                            <h4>Fast</h4>
                            <p>Quick recovery steps</p>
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
                            <p>Easy to follow</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="auth-right">
                <div class="recover-card <?php echo ($step === 'questions' && $qs) ? 'recover-card--questions' : ''; ?>">
                    <?php if ($step === 'otp') {
                        $otpExpiresAt = isset($_SESSION['recover_otp_expires']) ? (int)$_SESSION['recover_otp_expires'] : 0;
                        $otpRemaining = max(0, $otpExpiresAt - time());
                        $otpCountdown = sprintf('%02d:%02d', intdiv($otpRemaining, 60), $otpRemaining % 60);
                    ?>

<form action="" method="POST" id="recover-otp-form" novalidate>
  <input type="hidden" name="stage" value="otp">
    <div class="card-header">
    <h2>OTP Verification</h2>
    <p>Enter the 6-digit verification code sent to
      <?php if (isset($_SESSION['recover_email'])): ?>
        <strong><?php echo htmlspecialchars(mask_email($_SESSION['recover_email'])); ?></strong>
      <?php endif; ?>
    </p>
      <?php if (isset($_GET['resent'])): ?>
        <p class="otp-success-note" id="otp-success-note"><i class="fa-solid fa-circle-check"></i> A new code has been sent. Check your inbox.</p>
        <script>
          setTimeout(function () {
            var el = document.getElementById('otp-success-note');
            if (el) {
              el.style.transition = 'opacity 0.5s ease';
              el.style.opacity = '0';
              setTimeout(function () { el.style.display = 'none'; }, 500);
            }
          }, 5000);
        </script>
      <?php endif; ?>
    </div>
        <div class="form-group">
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
              <div id="otp-error" class="error-inline" role="alert"></div>
          </div>
        </div>
        <div class="form-actions">
          <button type="submit" class="btn btn-primary"<?php echo $otpRemaining <= 0 ? ' disabled' : ''; ?>>Verify Code</button>
      </div>
        <p class="otp-resend-line">
          Didn't get the code?
          <a href="./recover.php?resend_otp=1">Resend</a>
        </p>
</form>
                    <?php } elseif ($step !== 'questions' || !$qs) { ?>

<form action="" method="POST" id="recover-email-form">
  <input type="hidden" name="stage" value="email">
    <div class="card-header">
    <h2>Recover Account</h2>
    <p>Verify your identity using your ID Number or Username.</p>
    </div>
        <div class="form-group">
          <div class="form-box">
              <label for="identifier">ID Number or Username <span class="required">*</span></label>
              <div class="input-wrapper password-wrapper input-wrapper--icon">
                  <i class="fa-solid fa-user-shield input-prefix-icon"></i>
                  <input type="password" id="identifier" name="identifier" placeholder="xxxx-xxxx or firstname_lastname" autocomplete="off" spellcheck="false" aria-describedby="identifier-error combined-hint">
                  <i class="fa-solid fa-eye-slash" id="eyeicon-identifier" role="button" tabindex="0" aria-label="Show ID Number or Username"></i>
              </div>
              <div id="identifier-error" class="error-inline" role="alert" style="display:none;"></div>
          </div>
          <div id="combined-hint" class="combined-hint">
            <i class="fa-solid fa-circle-info"></i> Use your ID Number or Username to locate your account
          </div>
        </div>
        <div class="form-actions">
          <button type="submit" class="btn btn-primary">Continue</button>
      </div>
</form>
          <?php } else { ?>
          <form action="" method="POST" id="recover-answers-form" novalidate>
            <input type="hidden" name="stage" value="answers" />
            <div class="card-header">
              <h2>Account Recovery</h2>
              <p>This helps you to show that this account really belongs to you.</p>

              <?php if (isset($_SESSION['recover_email'], $_SESSION['recover_idnum'])): ?>
                <div class="verified-line">
                  <span class="info-tag">
                    <i class="fa-solid fa-circle-user"></i>
                    <?php echo htmlspecialchars(mask_email($_SESSION['recover_email'])); ?>
                  </span>
                  <span class="info-tag">
                    <i class="fa-solid fa-id-card"></i>
                    <?php echo htmlspecialchars(mask_user_id($_SESSION['recover_idnum'])); ?>
                  </span>
                </div>
                <p class="answer-prompt">Select each correct security question and enter its matching answer to continue recovery.</p>
              <?php endif; ?>

            </div>

            <div class="form-group">
              <div class="form-box">
                <div class="question-column">
                  <label for="q1">Security Question 1 <span class="required">*</span></label>
                  <?php render_recovery_question_select('q1', $qs['q1'], 1, $savedRecoveryQuestions); ?>
                </div>
                <div class="answer-column">
                  <label for="a1" class="answer-label">Answer <span class="required">*</span></label>
                  <div class="input-wrapper password-wrapper">
                    <input type="password" id="a1" name="a1" required />
                    <i class="fa-solid fa-eye-slash" id="eyeicon-a1"></i>
                  </div>
                </div>
              </div>

              <div class="form-box">
                <div class="question-column">
                  <label for="q2">Security Question 2 <span class="required">*</span></label>
                  <?php render_recovery_question_select('q2', $qs['q2'], 2, $savedRecoveryQuestions); ?>
                </div>
                <div class="answer-column">
                  <label for="a2" class="answer-label">Answer <span class="required">*</span></label>
                  <div class="input-wrapper password-wrapper">
                    <input type="password" id="a2" name="a2" required />
                    <i class="fa-solid fa-eye-slash" id="eyeicon-a2"></i>
                  </div>
                </div>
              </div>

              <div class="form-box">
                <div class="question-column">
                  <label for="q3">Security Question 3 <span class="required">*</span></label>
                  <?php render_recovery_question_select('q3', $qs['q3'], 3, $savedRecoveryQuestions); ?>
                </div>
                <div class="answer-column">
                  <label for="a3" class="answer-label">Answer <span class="required">*</span></label>
                  <div class="input-wrapper password-wrapper">
                    <input type="password" id="a3" name="a3" required />
                    <i class="fa-solid fa-eye-slash" id="eyeicon-a3"></i>
                  </div>
                </div>
              </div>
            </div>

            <div class="form-actions btn-row">
              <a href="./recover.php?back=1" class="btn btn-secondary">Cancel</a>
              <button type="submit" class="btn btn-primary">Verify</button>
            </div>
          </form>
          <?php } ?>
                </div>
            </div>
        </div>
    </main>

    <footer class="footer">
        <p>&copy; <?php echo date('Y'); ?> UiAttend | All Rights Reserved</p>
    </footer>
  </div>

  <div class="recovery-blocked-overlay" id="recovery-blocked-modal" hidden role="alertdialog" aria-modal="true" aria-labelledby="recovery-blocked-title" aria-describedby="recovery-blocked-message">
    <div class="recovery-blocked-card">
      <div class="recovery-blocked-icon" aria-hidden="true"><i class="fa-solid fa-lock"></i></div>
      <h2 id="recovery-blocked-title">Account blocked</h2>
      <p id="recovery-blocked-message">You are blocked and cannot change your password. Please contact the administrator for help.</p>
      <button type="button" class="btn btn-primary" id="recovery-blocked-close">OK</button>
    </div>
  </div>

  <script src="../javascript/shared/otp_timer.js?v=1"></script>
  <script src="../javascript/sq.js?v=2"></script>
  <script src="../javascript/recover.js?v=22"></script>
  <script src="../javascript/routing.js"></script>
</body>
</html>
