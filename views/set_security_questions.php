<?php
include __DIR__ . '/../server/db.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

function redirectByRole($role) {
    if ($role === 'SuperAdmin') {
        header('Location: ./SuperAdmin/SuperAdminDashboard.php');
    } elseif ($role === 'Admin') {
        header('Location: ./Admin/AdminDashboard.php');
    } else {
        header('Location: ./User/UserDashboard.php');
    }
    exit();
}

$securityQuestionsPage = './' . basename($_SERVER['SCRIPT_NAME']);
$allowPendingRegistration = $allowPendingRegistration ?? true;
$allowAuthenticatedSetup = $allowAuthenticatedSetup ?? true;
$securityQuestionsPageTitle = $securityQuestionsPageTitle ?? 'Security Questions | UiAttend';
$securityQuestionsHeading = $securityQuestionsHeading ?? 'Create Your Security Questions';
$securityQuestionsSubtitle = $securityQuestionsSubtitle ?? 'Choose security questions only you can answer.';
$securityQuestionsSubmitLabel = $securityQuestionsSubmitLabel ?? 'Create Account';
$securityQuestionsBackUrl = $securityQuestionsBackUrl ?? null;
$securityQuestionsHideBack = $securityQuestionsHideBack ?? false;
$isOnboardingSetup = $isOnboardingSetup ?? false;

$authUserId = isset($_SESSION['auth_user_id']) ? (int)$_SESSION['auth_user_id'] : 0;
$isAuthenticatedSetup = false;

if ($authUserId > 0) {
    $sessionRole = $_SESSION['auth_role'] ?? 'User';

    if (!$allowAuthenticatedSetup) {
        redirectByRole($sessionRole);
    }

    $sqlChk = "SELECT 1 FROM user_security_questions WHERE user_id = ? LIMIT 1";
    $stmtChk = mysqli_prepare($connect, $sqlChk);
    mysqli_stmt_bind_param($stmtChk, 'i', $authUserId);
    mysqli_stmt_execute($stmtChk);
    $resChk = mysqli_stmt_get_result($stmtChk);
    $hasSQ = ($resChk && mysqli_fetch_assoc($resChk)) ? true : false;
    mysqli_stmt_close($stmtChk);

    if ($hasSQ) {
        redirectWhenAccountSetupComplete($connect, $authUserId, $sessionRole);
    }

    $isAuthenticatedSetup = true;
}

$pending = isset($_SESSION['pending_registration']) ? $_SESSION['pending_registration'] : null;
if ($pending && !$allowPendingRegistration) {
    header('Location: ./login.php');
    exit();
}

if (!$pending && !$isAuthenticatedSetup) {
    header('Location: ' . ($allowPendingRegistration ? './register.php' : './login.php'));
    exit();
}

if ($securityQuestionsBackUrl === null) {
    $securityQuestionsBackUrl = $isAuthenticatedSetup ? './account_setup_prompt.php' : './register.php';
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    // fall through to HTML
} else {
    $q1 = isset($_POST['q1']) ? trim($_POST['q1']) : '';
    $q2 = isset($_POST['q2']) ? trim($_POST['q2']) : '';
    $q3 = isset($_POST['q3']) ? trim($_POST['q3']) : '';
    $a1 = isset($_POST['a1']) ? trim($_POST['a1']) : '';
    $a2 = isset($_POST['a2']) ? trim($_POST['a2']) : '';
    $a3 = isset($_POST['a3']) ? trim($_POST['a3']) : '';

    if ($q1 === '' || $q2 === '' || $q3 === '' || $a1 === '' || $a2 === '' || $a3 === '') {
        header('Location: ' . $securityQuestionsPage . '?error=required');
        exit();
    }
    if (count(array_unique([$q1, $q2, $q3])) < 3) {
        header('Location: ' . $securityQuestionsPage . '?error=duplicate');
        exit();
    }

    $a1 = mb_substr($a1, 0, 255);
    $a2 = mb_substr($a2, 0, 255);
    $a3 = mb_substr($a3, 0, 255);
    
    $h1 = password_hash($a1, PASSWORD_DEFAULT);
    $h2 = password_hash($a2, PASSWORD_DEFAULT);
    $h3 = password_hash($a3, PASSWORD_DEFAULT);

    if ($isAuthenticatedSetup) {
        $sql_sq = "INSERT INTO user_security_questions (user_id, q1, a1, q2, a2, q3, a3) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt_sq = mysqli_prepare($connect, $sql_sq);
        if ($stmt_sq === false) { header('Location: ' . $securityQuestionsPage . '?error=stmt'); exit(); }
        mysqli_stmt_bind_param($stmt_sq, 'issssss', $authUserId, $q1, $h1, $q2, $h2, $q3, $h3);
        $ok_sq = mysqli_stmt_execute($stmt_sq);
        mysqli_stmt_close($stmt_sq);

        if ($ok_sq) {
            logActivity($connect, $authUserId, $_SESSION['auth_username'] ?? '', $_SESSION['auth_role'] ?? 'User', 'Security', 'Set security questions', 'Success');
            clearAccountSetupRequired($connect, $authUserId);
            unset($_SESSION['onboarding_prompt_seen']);
            redirectWhenAccountSetupComplete($connect, $authUserId, $_SESSION['auth_role'] ?? 'User');
        }

        header('Location: ' . $securityQuestionsPage . '?error=save');
        exit();
    }

    if (usernameOrEmailIsTaken($connect, (string)($pending['username'] ?? ''), (string)($pending['email'] ?? ''))) {
        header('Location: ' . $securityQuestionsPage . '?error=exists');
        exit();
    }

    mysqli_begin_transaction($connect);

    $sql_user = "INSERT INTO `users` (`user_id`, `first_name`, `middle_name`, `last_name`, `extension_name`, `date_of_birth`, `age`, `sex`, `username`, `email`, `password_hash`, `is_blocked`, `email_verified`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 1)";
    $inserted = insertUserRowWithUniqueId($connect, $sql_user, 'ssssssissss', [
        $pending['first_name'],
        $pending['middle_name'],
        $pending['last_name'],
        $pending['extension_name'],
        $pending['date_of_birth'],
        $pending['age'],
        $pending['sex'],
        $pending['username'],
        $pending['email'],
        $pending['password_hash']
    ]);
    if (empty($inserted['ok'])) {
        mysqli_rollback($connect);
        $error = ($inserted['error'] ?? '') === 'stmt' ? 'stmt' : 'user';
        header('Location: ' . $securityQuestionsPage . '?error=' . $error);
        exit();
    }
    $publicUserId = $inserted['user_id'];
    $user_db_id = (int)$inserted['insert_id'];
    $ok_user = true;
    if(orgReady($connect)){
      try{orgQuery($connect,'UPDATE users SET institutional_id=?,contact_number=? WHERE id=?',[$pending['institutional_id']??null,$pending['contact_number']??null,$user_db_id]);}
      catch(Throwable$e){mysqli_rollback($connect);header('Location: '.$securityQuestionsPage.'?error=exists');exit;}
    }

    $sql_addr = "INSERT INTO `user_addresses` (`user_id`, `street`, `barangay`, `city_municipality`, `province`, `country`, `zip_code`) VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt_addr = mysqli_prepare($connect, $sql_addr);
    if ($stmt_addr === false) {
        mysqli_rollback($connect);
        header('Location: ' . $securityQuestionsPage . '?error=stmt');
        exit();
    }
    mysqli_stmt_bind_param($stmt_addr, 'issssss',
        $user_db_id,
        $pending['street'],
        $pending['barangay'],
        $pending['city'],
        $pending['province'],
        $pending['country'],
        $pending['zip_code']
    );
    $ok_addr = mysqli_stmt_execute($stmt_addr);
    if (!$ok_addr) {
        mysqli_stmt_close($stmt_addr);
        mysqli_rollback($connect);
        header('Location: ' . $securityQuestionsPage . '?error=address');
        exit();
    }
    mysqli_stmt_close($stmt_addr);

    $schoolOk = false;
    $photoFinal = function_exists('finalizeUserPhoto')
        ? finalizeUserPhoto($pending['photo_path'] ?? '', $publicUserId)
        : '';
    $schoolPayload = [
        'rfid_uid' => $pending['rfid_uid'] ?? '',
        'college' => $pending['college'] ?? '',
        'program' => $pending['program'] ?? '',
        'year_level' => $pending['year_level'] ?? '',
        'photo_path' => $photoFinal,
    ];
    $schoolValid = function_exists('validateSchoolInfo')
        ? validateSchoolInfo($connect, $schoolPayload, false)
        : ['ok' => false];
    if (!empty($schoolValid['ok']) && $photoFinal !== '' && function_exists('insertUserSchoolInfo')) {
        $schoolOk = insertUserSchoolInfo($connect, $user_db_id, [
            'rfid_uid' => $schoolValid['data']['rfid_uid'],
            'college' => $schoolValid['data']['college'],
            'program' => $schoolValid['data']['program'],
            'year_level' => $schoolValid['data']['year_level'],
            'photo_path' => $photoFinal,
        ]);
    }
    if (!$schoolOk) {
        mysqli_rollback($connect);
        header('Location: ' . $securityQuestionsPage . '?error=school');
        exit();
    }

    $sql_sq = "INSERT INTO user_security_questions (user_id, q1, a1, q2, a2, q3, a3) VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt_sq = mysqli_prepare($connect, $sql_sq);
    if ($stmt_sq === false) {
        mysqli_rollback($connect);
        header('Location: ' . $securityQuestionsPage . '?error=stmt');
        exit();
    }
    mysqli_stmt_bind_param($stmt_sq, 'issssss', $user_db_id, $q1, $h1, $q2, $h2, $q3, $h3);
    $ok_sq = mysqli_stmt_execute($stmt_sq);
    mysqli_stmt_close($stmt_sq);

    if ($ok_user && $ok_addr && $schoolOk && $ok_sq) {
        mysqli_commit($connect);
        markUserEmailVerified($connect, $user_db_id);
        logActivity($connect, $user_db_id, $pending['username'], 'User', 'Registration', 'Registered a new User account @' . $pending['username'], 'Success');
        unset($_SESSION['pending_registration']);
        header('Location: ./login.php?registered=success');
        exit();
    }

    mysqli_rollback($connect);
    header('Location: ' . $securityQuestionsPage . '?error=save');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?php echo htmlspecialchars($securityQuestionsPageTitle); ?></title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../css/login.css?v=2.6">
  <link rel="stylesheet" href="../css/SuperAdmin/Add_user_security.css">
</head>
<body<?php echo !empty($_SESSION['setup_link_flow']) ? ' data-setup-link-flow="1"' : ''; ?>>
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
                    <?php if (!empty($isAuthenticatedSetup) && empty($isOnboardingSetup)): ?>
                    <a href="../server/logout.php" class="btn-signin">Sign Out</a>
                    <?php elseif (empty($isOnboardingSetup) && empty($isAuthenticatedSetup)): ?>
                    <a onclick="getHome()" href="#" class="btn-signin">Home</a>
                    <a onclick="getLogin()" href="#" class="btn-getstarted">Login</a>
                    <?php endif; ?>
                </div>
                <button class="menu-toggle" aria-label="Toggle menu">
                    <span></span><span></span><span></span>
                </button>
            </div>
        </header>

        <main class="auth-main">
            <div class="auth-container" style="grid-template-columns: 1fr; max-width: 1200px;">
                <div class="signin-card" style="max-width: 100%;">

                    <form action="" method="POST" autocomplete="off" novalidate id="sqForm">

                        <!-- Wizard Header -->
                        <div class="wizard-header">
                            <div class="wizard-title-block">
                                <img src="../images/system_logo.png" alt="UiAttend" class="wizard-logo">
                                <div>
                                    <h1 class="wizard-title"><?php echo htmlspecialchars($securityQuestionsHeading); ?></h1>
                                    <p class="wizard-subtitle"><?php echo htmlspecialchars($securityQuestionsSubtitle); ?></p>
                                </div>
                            </div>
                            <?php if (!empty($isOnboardingSetup)): ?>
                            <?php echo renderAccountSetupStepper(accountSetupStepNumber('security')); ?>
                            <?php elseif (!empty($allowPendingRegistration) && empty($isAuthenticatedSetup)): ?>
                            <div class="stepper stepper-4" id="stepper">
                                <div class="stepper-item completed" data-step="1">
                                    <div class="stepper-circle">1</div>
                                    <span class="stepper-label">Personal Info & Address</span>
                                </div>
                                <div class="stepper-line completed"></div>
                                <div class="stepper-item completed" data-step="2">
                                    <div class="stepper-circle">2</div>
                                    <span class="stepper-label">School Information</span>
                                </div>
                                <div class="stepper-line completed"></div>
                                <div class="stepper-item completed" data-step="3">
                                    <div class="stepper-circle">3</div>
                                    <span class="stepper-label">Create Account</span>
                                </div>
                                <div class="stepper-line completed"></div>
                                <div class="stepper-item active" data-step="4">
                                    <div class="stepper-circle">4</div>
                                    <span class="stepper-label">Security Questions</span>
                                </div>
                            </div>
                            <?php else: ?>
                            <div class="stepper" id="stepper">
                                <div class="stepper-item completed" data-step="1">
                                    <div class="stepper-circle">1</div>
                                    <span class="stepper-label">Personal Info & Address</span>
                                </div>
                                <div class="stepper-line completed"></div>
                                <div class="stepper-item completed" data-step="2">
                                    <div class="stepper-circle">2</div>
                                    <span class="stepper-label">Create Account</span>
                                </div>
                                <div class="stepper-line completed"></div>
                                <div class="stepper-item active" data-step="3">
                                    <div class="stepper-circle">3</div>
                                    <span class="stepper-label">Security Questions</span>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>

                        <!-- Step 3: Security Questions -->
                        <div class="wizard-step active" data-step="3">
                            <div class="section-title">
                                <i class="fa-solid fa-lock"></i>
                                <span>Security Questions</span>
                            </div>

                            <div class="step3-layout">
                                <div class="sq-form-group">
                                    <div class="sq-pair">
                                        <label for="q1">Security Question 1 <span class="required">*</span></label>
                                        <select id="q1" name="q1" required>
                                            <option value="" selected disabled>Select a security question</option>
                                        </select>
                                        <label for="a1">Answer <span class="required">*</span></label>
                                        <div class="password-wrapper input-icon-wrap">
                                            <input type="password" id="a1" name="a1" placeholder="Enter your answer" required />
                                            <i class="fa-solid fa-eye-slash" id="eyeicon-a1"></i>
                                        </div>
                                    </div>

                                    <div class="sq-pair">
                                        <label for="q2">Security Question 2 <span class="required">*</span></label>
                                        <select id="q2" name="q2" required>
                                            <option value="" selected disabled>Select a security question</option>
                                        </select>
                                        <label for="a2">Answer <span class="required">*</span></label>
                                        <div class="password-wrapper input-icon-wrap">
                                            <input type="password" id="a2" name="a2" placeholder="Enter your answer" required />
                                            <i class="fa-solid fa-eye-slash" id="eyeicon-a2"></i>
                                        </div>
                                    </div>

                                    <div class="sq-pair">
                                        <label for="q3">Security Question 3 <span class="required">*</span></label>
                                        <select id="q3" name="q3" required>
                                            <option value="" selected disabled>Select a security question</option>
                                        </select>
                                        <label for="a3">Answer <span class="required">*</span></label>
                                        <div class="password-wrapper input-icon-wrap">
                                            <input type="password" id="a3" name="a3" placeholder="Enter your answer" required />
                                            <i class="fa-solid fa-eye-slash" id="eyeicon-a3"></i>
                                        </div>
                                    </div>
                                </div>

                                <div class="sq-why-panel">
                                    <div class="sq-why-header">
                                        <div class="sq-why-icon">
                                            <i class="fa-solid fa-shield-halved"></i>
                                        </div>
                                        <div class="sq-why-header-text">
                                            <h3>Why do we need this?</h3>
                                            <p>Your answers keep your account safe and recoverable.</p>
                                        </div>
                                    </div>
                                    <ul class="sq-why-list">
                                        <li>
                                            <span class="sq-why-item-icon icon-green">
                                                <i class="fa-solid fa-user-shield"></i>
                                            </span>
                                            <div class="sq-why-item-text">
                                                <h4>Account Recovery</h4>
                                                <p>Verify your identity instantly if you ever forget your password.</p>
                                            </div>
                                        </li>
                                        <li>
                                            <span class="sq-why-item-icon icon-blue">
                                                <i class="fa-solid fa-eye-slash"></i>
                                            </span>
                                            <div class="sq-why-item-text">
                                                <h4>Keep It Private</h4>
                                                <p>Pick answers only you would know and avoid guessable details.</p>
                                            </div>
                                        </li>
                                        <li>
                                            <span class="sq-why-item-icon icon-teal">
                                                <i class="fa-solid fa-lock"></i>
                                            </span>
                                            <div class="sq-why-item-text">
                                                <h4>Fully Encrypted</h4>
                                                <p>Your answers are hashed and stored securely — never shown to anyone.</p>
                                            </div>
                                        </li>
                                    </ul>
                                    <div class="sq-why-note">
                                        <i class="fa-solid fa-circle-info"></i>
                                        <span>Choose answers you'll remember easily — you'll need them to regain access to your account.</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Wizard Footer -->
                        <div class="wizard-footer">
                            <?php if (empty($securityQuestionsHideBack)): ?>
                            <button type="button" class="btn-back" id="btnBackSq" onclick="window.location.href='<?php echo htmlspecialchars($securityQuestionsBackUrl); ?>'">
                                <i class="fa-solid fa-arrow-left"></i> Back
                            </button>
                            <?php elseif (!empty($isOnboardingSetup)): ?>
                            <a href="<?php echo !empty($_SESSION['setup_link_flow']) ? './login.php' : './complete_account_info.php'; ?>" class="btn-back">
                                <i class="fa-solid fa-arrow-left"></i> Back
                            </a>
                            <?php else: ?>
                            <a href="../server/logout.php" class="btn-back">
                                <i class="fa-solid fa-arrow-right-from-bracket"></i> Sign Out
                            </a>
                            <?php endif; ?>
                            <span class="step-indicator"><?php echo (!empty($allowPendingRegistration) && empty($isAuthenticatedSetup) && empty($isOnboardingSetup)) ? 'Step 4 of 4' : accountSetupStepIndicator('security'); ?></span>
                            <div class="wizard-nav">
                                <button type="submit" name="submit" class="btn-create">
                                    <i class="fa-solid fa-check"></i> <?php echo htmlspecialchars($securityQuestionsSubmitLabel); ?>
                                </button>
                            </div>
                        </div>

                    </form>
                </div>
            </div>
        </main>
    </div>
  <script src="../javascript/sq.js"></script>
  <script src="../javascript/routing.js"></script>
  <?php if (!empty($isOnboardingSetup) && empty($_SESSION['setup_link_flow'])): ?>
  <script src="../javascript/shared/first_login_return_otp.js?v=1"></script>
  <?php endif; ?>
</body>
</html>
