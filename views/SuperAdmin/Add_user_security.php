<?php
include '../../server/db.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['auth_user_id'])) {
    header('Location: ../login.php');
    exit();
}
if (($_SESSION['auth_role'] ?? '') !== 'SuperAdmin') {
    header('Location: ../Admin/AdminDashboard.php');
    exit();
}

$pending = isset($_SESSION['pending_admin_registration']) ? $_SESSION['pending_admin_registration'] : null;
if (!$pending) {
    header('Location: ./Add_user.php');
    exit();
}

$userId = (int)$_SESSION['auth_user_id'];
$authRole = $_SESSION['auth_role'];
$roleMap = ['SuperAdmin' => 'Super Admin', 'Admin' => 'Admin', 'User' => 'Student', 'Student' => 'Student'];
$roleLabel = $roleMap[$authRole ?? 'SuperAdmin'] ?? 'Super Admin';

$firstName = '';
$lastName  = '';
$fullName  = '';

if ($connect) {
    $sql = "SELECT first_name, last_name FROM users WHERE id = ? LIMIT 1";
    if ($stmt = mysqli_prepare($connect, $sql)) {
        mysqli_stmt_bind_param($stmt, 'i', $userId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if ($res && $row = mysqli_fetch_assoc($res)) {
            $firstName = $row['first_name'];
            $lastName  = $row['last_name'];
            $fullName  = trim($firstName . ' ' . $lastName);
        }
        mysqli_stmt_close($stmt);
    }
}

$availableRoles = ['User'];
try {
    $availableRoles = assignableRolesForActor($connect, getAvailableRoles($connect), 'SuperAdmin');
} catch (Throwable $e) {
}
$allowedRoles = $availableRoles;
foreach ($availableRoles as $_r) {
    if (!isset($roleMap[$_r])) {
        $_label = preg_replace('/([a-z])([A-Z])/', '$1 $2', $_r);
        $roleMap[$_r] = $_label;
    }
}
unset($_r, $_label);

$displayName = $fullName !== '' ? htmlspecialchars($fullName) : 'Super Admin';
$initial     = strtoupper(substr(trim($firstName !== '' ? $firstName : 'S'), 0, 1));

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
} else {
    $q1 = isset($_POST['q1']) ? trim($_POST['q1']) : '';
    $q2 = isset($_POST['q2']) ? trim($_POST['q2']) : '';
    $q3 = isset($_POST['q3']) ? trim($_POST['q3']) : '';
    $a1 = isset($_POST['a1']) ? trim($_POST['a1']) : '';
    $a2 = isset($_POST['a2']) ? trim($_POST['a2']) : '';
    $a3 = isset($_POST['a3']) ? trim($_POST['a3']) : '';

    if ($q1 === '' || $q2 === '' || $q3 === '' || $a1 === '' || $a2 === '' || $a3 === '') {
        header('Location: ./Add_user_security.php?error=required');
        exit();
    }
    if (count(array_unique([$q1, $q2, $q3])) < 3) {
        header('Location: ./Add_user_security.php?error=duplicate');
        exit();
    }

    $a1 = mb_substr($a1, 0, 255);
    $a2 = mb_substr($a2, 0, 255);
    $a3 = mb_substr($a3, 0, 255);
    
    $h1 = password_hash($a1, PASSWORD_DEFAULT);
    $h2 = password_hash($a2, PASSWORD_DEFAULT);
    $h3 = password_hash($a3, PASSWORD_DEFAULT);

    $role = $pending['role'] ?? 'User';
    if (!in_array($role, $allowedRoles, true) || ($role === 'SuperAdmin' && !canAddSuperAdminAccount($connect))) {
        header('Location: ./Add_user.php?error=sa_slot');
        exit();
    }

    if (!$connect) {
        header('Location: ./Add_user_security.php?error=db');
        exit();
    }

    @mysqli_begin_transaction($connect);

    $newIsBlocked = 0;
    $newIsSuperAdminActive = 0;
    $sql_user = "INSERT INTO `users` (`user_id`, `first_name`, `middle_name`, `last_name`, `extension_name`, `date_of_birth`, `age`, `sex`, `username`, `email`, `password_hash`, `role`, `approval_status`, `is_active`, `is_blocked`, `is_superadmin_active`, `must_change_password`, `setup_required`, `email_verified`) VALUES (?, ?, ?, ?, ?, ?, ?, NULL, ?, ?, ?, ?, 'Approved', 1, ?, ?, 1, 1, 0)";
    $inserted = insertUserRowWithUniqueId($connect, $sql_user, 'ssssssissssii', [
        $pending['first_name'],
        $pending['middle_name'],
        $pending['last_name'],
        $pending['extension_name'],
        $pending['date_of_birth'] ?? null,
        $pending['age'] ?? null,
        $pending['username'],
        $pending['email'],
        $pending['password_hash'],
        $role,
        $newIsBlocked,
        $newIsSuperAdminActive
    ]);
    if (empty($inserted['ok'])) {
        @mysqli_rollback($connect);
        $error = ($inserted['error'] ?? '') === 'stmt' ? 'stmt' : 'user';
        header('Location: ./Add_user_security.php?error=' . $error);
        exit();
    }
    $ok_user = true;
    $user_db_id = (int)$inserted['insert_id'];

    $sql_addr = "INSERT INTO `user_addresses` (`user_id`, `street`, `barangay`, `city_municipality`, `province`, `country`, `zip_code`) VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt_addr = @mysqli_prepare($connect, $sql_addr);
    if ($stmt_addr === false) { @mysqli_rollback($connect); header('Location: ./Add_user_security.php?error=stmt'); exit(); }
    @mysqli_stmt_bind_param($stmt_addr, 'issssss',
        $user_db_id,
        $pending['street'],
        $pending['barangay'],
        $pending['city'],
        $pending['province'],
        $pending['country'],
        $pending['zip_code']
    );
    $ok_addr = @mysqli_stmt_execute($stmt_addr);
    if (!$ok_addr) { @mysqli_stmt_close($stmt_addr); @mysqli_rollback($connect); header('Location: ./Add_user_security.php?error=address'); exit(); }
    @mysqli_stmt_close($stmt_addr);

    $sql_sq = "INSERT INTO user_security_questions (user_id, q1, a1, q2, a2, q3, a3) VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt_sq = @mysqli_prepare($connect, $sql_sq);
    if ($stmt_sq === false) { @mysqli_rollback($connect); header('Location: ./Add_user_security.php?error=stmt'); exit(); }
    @mysqli_stmt_bind_param($stmt_sq, 'issssss', $user_db_id, $q1, $h1, $q2, $h2, $q3, $h3);
    $ok_sq = @mysqli_stmt_execute($stmt_sq);
    @mysqli_stmt_close($stmt_sq);

    $ok_privileges = true;
    if ($role === 'Admin') {
        $ok_privileges = saveAdminPrivileges($connect, $user_db_id, getFullAdminPrivileges());
    }

    if ($ok_user && $ok_addr && $ok_sq && $ok_privileges) {
        @mysqli_commit($connect);
        $actorName = $_SESSION['auth_username'] ?? '';
        $actorRole = $_SESSION['auth_role'] ?? 'SuperAdmin';
        logActivity($connect, $userId, $actorName, $actorRole, 'Account', 'Created new ' . $role . ' account @' . $pending['username'], 'Success');
        @mysqli_close($connect);
        unset($_SESSION['pending_admin_registration']);
        header('Location: ./Users_management.php?added=success');
        exit();
    } else {
        @mysqli_rollback($connect);
        header('Location: ./Add_user_security.php?error=save');
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Security Questions | Add User</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../../css/login.css?v=2.5">
  <link rel="stylesheet" href="../../css/SuperAdmin/Add_user_security.css">
</head>
<body>
    <div class="page-wrapper">
        <div class="bg-wave bg-wave-bottom"></div>
        <div class="bg-blob bg-blob-top"></div>

        <header class="navbar">
            <div class="nav-container">
                <a onclick="goBack()" href="#" class="nav-logo logo-link">
                    <img src="../../images/system_logo.png" alt="UiAttend" class="nav-logo-img">
                    <div class="nav-logo-text">
                        <h1>UiAttend</h1>
                        <span>Attendance that works for you.</span>
                    </div>
                </a>
                <nav class="nav-menu">
                    
                </nav>
                <div class="nav-actions">
                    <a onclick="goBack()" href="#" class="btn-signin">
                        <i class="fa-solid fa-arrow-left" style="margin-right:6px;"></i> Back
                    </a>
                    <a onclick="getDashboard()" href="#" class="btn-getstarted">Dashboard</a>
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
                                <img src="../../images/system_logo.png" alt="UiAttend" class="wizard-logo">
                                <div>
                                    <h1 class="wizard-title">Set Security Questions</h1>
                                    <p class="wizard-subtitle">Pick recovery questions for the new user account.</p>
                                </div>
                            </div>
                            <div class="stepper" id="stepper">
                                <div class="stepper-item completed" data-step="1">
                                    <div class="stepper-circle">1</div>
                                    <span class="stepper-label">Personal Info &amp; Address</span>
                                </div>
                                <div class="stepper-line completed"></div>
                                <div class="stepper-item completed" data-step="2">
                                    <div class="stepper-circle">2</div>
                                    <span class="stepper-label">Account &amp; Role</span>
                                </div>
                                <div class="stepper-line completed"></div>
                                <div class="stepper-item active" data-step="3">
                                    <div class="stepper-circle">3</div>
                                    <span class="stepper-label">Security Questions</span>
                                </div>
                            </div>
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
                                            <input type="password" id="a1" name="a1" placeholder="Enter the answer" required />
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
                                            <input type="password" id="a2" name="a2" placeholder="Enter the answer" required />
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
                                            <input type="password" id="a3" name="a3" placeholder="Enter the answer" required />
                                            <i class="fa-solid fa-eye-slash" id="eyeicon-a3"></i>
                                        </div>
                                    </div>
                                </div>

                                <div class="sq-why-panel">
                                    <div class="sq-why-header">
                                    <div class="sq-why-header-text">
                                        <h3>Why do we need this?</h3>
                                        <p>Security questions allow the user to recover their account.</p>
                                    </div>
                                </div>
                                    <ul class="sq-why-list">
                                        <li>
                                            <span class="sq-why-item-icon icon-green">
                                                <i class="fa-solid fa-user-shield"></i>
                                            </span>
                                            <div class="sq-why-item-text">
                                                <h4>Account Recovery</h4>
                                                <p>The user can verify their identity if they forget their password.</p>
                                            </div>
                                        </li>
                                        <li>
                                            <span class="sq-why-item-icon icon-blue">
                                                <i class="fa-solid fa-eye-slash"></i>
                                            </span>
                                            <div class="sq-why-item-text">
                                                <h4>Keep It Private</h4>
                                                <p>Use answers that aren't easily guessable from public information.</p>
                                            </div>
                                        </li>
                                        <li>
                                            <span class="sq-why-item-icon icon-teal">
                                                <i class="fa-solid fa-lock"></i>
                                            </span>
                                            <div class="sq-why-item-text">
                                                <h4>Fully Encrypted</h4>
                                                <p>Answers are hashed and stored securely — never shown as plain text.</p>
                                            </div>
                                        </li>
                                    </ul>
                                    <div class="sq-why-note">
                                        <i class="fa-solid fa-circle-info"></i>
                                        <span>Consider sharing these answers securely with the user after account creation.</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Wizard Footer -->
                        <div class="wizard-footer">
                            <button type="button" class="btn-back" id="btnBackSq" onclick="window.location.href='./Add_user.php'">
                                <i class="fa-solid fa-arrow-left"></i> Back
                            </button>
                            <span class="step-indicator">Step 3 of 3</span>
                            <div class="wizard-nav">
                                <button type="submit" name="submit" class="btn-create">
                                    <i class="fa-solid fa-check"></i> Create User
                                </button>
                            </div>
                        </div>

                    </form>
                </div>
            </div>
        </main>
    </div>
  <script src="../../javascript/sq.js"></script>
  <script>
      const goBack = () => { window.location.href = "./Users_management.php"; };
      const getDashboard = () => { window.location.href = "./SuperAdminDashboard.php"; };
  </script>
</body>
</html>
