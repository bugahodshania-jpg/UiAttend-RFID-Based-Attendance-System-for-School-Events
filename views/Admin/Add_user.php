<?php
include '../../server/db.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['auth_user_id'])) {
    header('Location: ../login.php');
    exit();
}
if (($_SESSION['auth_role'] ?? '') === 'SuperAdmin') {
    header('Location: ../SuperAdmin/SuperAdminDashboard.php');
    exit();
}
if (($_SESSION['auth_role'] ?? '') !== 'Admin') {
    header('Location: ../User/UserDashboard.php');
    exit();
}

$userId = (int)$_SESSION['auth_user_id'];
$authRole = $_SESSION['auth_role'];
$roleMap = ['SuperAdmin' => 'Super Admin', 'Admin' => 'Admin', 'User' => 'Student', 'Student' => 'Student'];
$roleLabel = $roleMap[$authRole ?? 'Admin'] ?? 'Admin';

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

$availableRoles = $connect ? assignableRolesForActor($connect, getAvailableRoles($connect), 'Admin') : ['Admin', 'User'];
$allowedRoles = $availableRoles;

foreach ($availableRoles as $_r) {
    if (!isset($roleMap[$_r])) {
        $_label = preg_replace('/([a-z])([A-Z])/', '$1 $2', $_r);
        $roleMap[$_r] = $_label;
    }
}
unset($_r, $_label);

$displayName = $fullName !== '' ? htmlspecialchars($fullName) : 'Admin';
$initial     = strtoupper(substr(trim($firstName !== '' ? $firstName : 'S'), 0, 1));

function isValidAddUsername($username) {
    if (!preg_match('/^[a-z]+_[a-z]+$/', (string)$username)) return false;
    if (strlen((string)$username) > 30) return false;
    $parts = explode('_', (string)$username);
    return isset($parts[0], $parts[1]) && strlen($parts[0]) >= 2 && strlen($parts[1]) >= 2;
}
function isValidAddEmail($email) {
    $email = (string)$email;
    if ($email === '' || strlen($email) > 100 || preg_match('/\s/', $email)) return false;
    return (bool)filter_var($email, FILTER_VALIDATE_EMAIL) && preg_match('/^[^\s@]+@[^\s@]+\.[A-Za-z]{2,}$/', $email);
}
function isValidPersonName($name) {
    $name = (string)$name;
    if (strlen($name) < 2 || strlen($name) > 50) return false;
    return (bool)preg_match('/^[A-Z][a-z]*(?: [A-Z][a-z]*)*$/', $name);
}
function addUserColumnTaken($connect, $column, $value) {
    $column = ($column === 'email') ? 'email' : 'username';
    $value = (string)$value;
    if (!$connect || $value === '') return false;
    foreach (['users', 'rejected_registrations'] as $table) {
        $sql = "SELECT 1 FROM {$table} WHERE {$column} = ? LIMIT 1";
        if ($stmt = @mysqli_prepare($connect, $sql)) {
            @mysqli_stmt_bind_param($stmt, 's', $value);
            @mysqli_stmt_execute($stmt);
            $res = @mysqli_stmt_get_result($stmt);
            $taken = $res && @mysqli_fetch_row($res);
            @mysqli_stmt_close($stmt);
            if ($taken) return true;
        }
    }
    return false;
}
function pv($key, $default = '') {
    global $prefill;
    $val = (is_array($prefill) && isset($prefill[$key])) ? $prefill[$key] : $default;
    return htmlspecialchars((string)$val, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function fieldErrorHtml($id) {
    global $fieldErrors;
    if (empty($fieldErrors[$id])) return;
    echo '<p class="field-error" id="' . htmlspecialchars($id, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '-error">' . htmlspecialchars((string)$fieldErrors[$id], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>';
}
function fieldInvalidClass($id) {
    global $fieldErrors;
    return empty($fieldErrors[$id]) ? '' : ' is-invalid';
}

$prefill = [];
$fieldErrors = [];
$formError = '';
if (isset($_GET['error'])) {
    $errorMap = [
        'exists' => 'Username or email is already in use.',
        'db' => 'Unable to save the user. Please try again.',
        'save' => 'Unable to save the user. Please try again.',
    ];
    $formError = $errorMap[$_GET['error']] ?? '';
}

if(isset($_POST['submit'])){
    $role = trim((string)($_POST['role'] ?? ''));
    $first_name = trim((string)($_POST['fname'] ?? ''));
    $middle_name = '';
    $last_name = trim((string)($_POST['lname'] ?? ''));
    $extension_name = '';
    $date_of_birth = date('Y-m-d');
    $age = 0;
    $username = trim((string)($_POST['uname'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $temporaryPassword = in_array($role, ['Admin', 'SuperAdmin'], true)
        ? (string)($_POST['temporary_password'] ?? '') : '';
    $prefill = [
        'email' => $email,
        'uname' => $username,
        'role' => $role,
        'fname' => $first_name,
        'lname' => $last_name,
    ];

    if ($email === '') $fieldErrors['email'] = 'Email is required';
    elseif (!isValidAddEmail($email)) $fieldErrors['email'] = 'Enter a valid email address';
    else {
        $domainCheck = validateEmailDomain($email);
        if ($domainCheck !== 'ok') $fieldErrors['email'] = emailDomainErrorMessage($domainCheck);
    }

    if ($first_name === '') $fieldErrors['fname'] = 'First name is required';
    elseif (!isValidPersonName($first_name)) $fieldErrors['fname'] = 'Use proper capitalization (e.g. Juan)';

    if ($last_name === '') $fieldErrors['lname'] = 'Last name is required';
    elseif (!isValidPersonName($last_name)) $fieldErrors['lname'] = 'Use proper capitalization (e.g. Dela)';

    if ($username === '') $fieldErrors['user'] = 'Username is required';
    elseif (!isValidAddUsername($username)) $fieldErrors['user'] = 'Use lowercase firstname_lastname format';

    if ($role === '') $fieldErrors['role'] = 'Role is required';
    elseif (!in_array($role, $allowedRoles, true)) $fieldErrors['role'] = 'Select a valid role';

    if (in_array($role, ['Admin', 'SuperAdmin'], true)) {
        $expectedPassword = expectedNewAccountTemporaryPassword($username);
        if ($temporaryPassword === '') $fieldErrors['pass'] = 'Temporary password is required';
        elseif ($expectedPassword === '' || !hash_equals($expectedPassword, $temporaryPassword)) {
            $fieldErrors['pass'] = 'Use Firstname_LastnameMM based on the username and current month.';
        }
    }

    if (!$fieldErrors) {
        $saveConnect = @mysqli_connect('localhost', 'root', '', 'uiattend_event_db', 3308);
        if (!$saveConnect) {
            $formError = 'Unable to save the user. Please try again.';
        } else {
            @mysqli_set_charset($saveConnect, 'utf8mb4');
            if (addUserColumnTaken($saveConnect, 'email', $email)) {
                $fieldErrors['email'] = 'Email already exists. Please use a different email.';
            }
            if (addUserColumnTaken($saveConnect, 'username', $username)) {
                $fieldErrors['user'] = 'Username already exists. Please choose a different username.';
            }
            if (!$fieldErrors) {
                $hashed_password = $temporaryPassword !== '' ? hashPasswordForStorage($temporaryPassword) : placeholderPasswordHash();
                ensureAccountSetupColumns($saveConnect);
                $sql_user = "INSERT INTO `users` (`user_id`, `first_name`, `middle_name`, `last_name`, `extension_name`, `date_of_birth`, `age`, `sex`, `username`, `email`, `password_hash`, `role`, `approval_status`, `is_active`, `is_blocked`, `must_change_password`, `setup_required`, `email_verified`) VALUES (?, ?, ?, ?, ?, ?, ?, NULL, ?, ?, ?, ?, 'Approved', 1, 0, 1, 1, 0)";
                $inserted = insertUserRowWithUniqueId($saveConnect, $sql_user, 'ssssssissss', [
                    $first_name,
                    $middle_name,
                    $last_name,
                    $extension_name,
                    $date_of_birth,
                    $age,
                    $username,
                    $email,
                    $hashed_password,
                    $role
                ]);
                $ok_user = !empty($inserted['ok']);
                $user_db_id = (int)($inserted['insert_id'] ?? 0);

                if ($ok_user) {
                    if ($role === 'Admin' && $user_db_id > 0) {
                        saveAdminPrivileges($saveConnect, $user_db_id, getFullAdminPrivileges());
                    }
                    $actorName = $_SESSION['auth_username'] ?? '';
                    $actorRole = $_SESSION['auth_role'] ?? 'Admin';
                    logActivity($saveConnect, $userId, $actorName, $actorRole, 'Account', 'Created new ' . $role . ' account @' . $username, 'Success');
                    if ($temporaryPassword !== '') {
                        $credentialMailSent = provisionAccountCredentialsEmail(
                            $saveConnect,
                            $user_db_id,
                            (string)($inserted['user_id'] ?? ''),
                            $email,
                            $username,
                            $role,
                            $temporaryPassword
                        );
                        // SMTP acceptance does not prove inbox delivery. Show the credentials
                        // once so the creator can still hand them to the account holder.
                        $_SESSION['new_account_credentials'] = [
                            'username' => $username,
                            'password' => $temporaryPassword,
                            'role' => $role,
                            'email' => $email,
                            'email_sent' => $credentialMailSent,
                        ];
                        @mysqli_close($saveConnect);
                        unset($_SESSION['pending_admin_registration']);
                        header('Location: ./Users_management.php?added=' . ($credentialMailSent ? 'credentials_emailed' : 'credentials'));
                        exit();
                    }
                    $invite = sendAccountSetupInvite($saveConnect, $user_db_id, false);
                    @mysqli_close($saveConnect);
                    unset($_SESSION['pending_admin_registration']);
                    $mailQs = !empty($invite['sent']) ? '' : '&setup_mail=failed';
                    header('Location: ./Users_management.php?added=success' . $mailQs);
                    exit();
                }
                $formError = 'Unable to save the user. Please try again.';
            }
            @mysqli_close($saveConnect);
        }
    }
}

$previewUserId = formatPublicUserId(1);
$passwordExample = expectedNewAccountTemporaryPassword((string)($prefill['uname'] ?? ''));
if ($passwordExample === '') $passwordExample = 'Firstname_Lastname' . date('m');
$previewConnect = @mysqli_connect('localhost', 'root', '', 'uiattend_event_db', 3308);
if ($previewConnect) {
    @mysqli_set_charset($previewConnect, 'utf8mb4');
    $previewUserId = nextPublicUserId($previewConnect);
    @mysqli_close($previewConnect);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New User | UiAttend</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../css/login.css?v=2.3">
    <link rel="stylesheet" href="../../css/Admin/Add_user.css?v=3">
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
                        <i class="fa-solid fa-arrow-left" style="margin-right:6px;"></i> Back to Users
                    </a>
                    <a onclick="getDashboard()" href="#" class="btn-getstarted">Dashboard</a>
                </div>
                <button class="menu-toggle" aria-label="Toggle menu">
                    <span></span><span></span><span></span>
                </button>
            </div>
        </header>

        <main class="auth-main">
            <div class="auth-container add-user-container">
                <div class="signin-card add-user-card">

                    <form action="" method="POST" novalidate id="registerForm">

                    <div class="simple-header">
                        <div class="wizard-title-block">
                            <img src="../../images/system_logo.png" alt="UiAttend" class="wizard-logo">
                            <div>
                                <h1 class="wizard-title">Add New User</h1>
                                <p class="wizard-subtitle">Enter the account details and a temporary password for Admin. Student accounts receive an activation link. They then verify OTP and finish setup.</p>
                                <?php if ($formError !== ''): ?>
                                <p class="form-error-banner"><?= htmlspecialchars($formError, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="simple-add-user">
                        <div class="simple-form-row">
                            <div class="form-box">
                                <label for="id">ID Number</label>
                                <input type="text" id="id" name="id" value="<?= htmlspecialchars($previewUserId, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" readonly>
                                <p class="field-hint">Assigned automatically</p>
                            </div>
                            <div class="form-box">
                                <label for="email">Email <span class="required">*</span></label>
                                <input type="email" id="email" name="email" placeholder="Enter email" maxlength="100" autocomplete="off" required value="<?= pv('email') ?>" class="<?= trim(fieldInvalidClass('email')) ?>">
                                <?php fieldErrorHtml('email'); ?>
                            </div>
                        </div>

                        <div class="simple-form-row">
                            <div class="form-box">
                                <label for="fname">First Name <span class="required">*</span></label>
                                <input type="text" id="fname" name="fname" placeholder="Enter first name" maxlength="50" autocomplete="off" required value="<?= pv('fname') ?>" class="<?= trim(fieldInvalidClass('fname')) ?>">
                                <?php fieldErrorHtml('fname'); ?>
                            </div>
                            <div class="form-box">
                                <label for="lname">Last Name <span class="required">*</span></label>
                                <input type="text" id="lname" name="lname" placeholder="Enter last name" maxlength="50" autocomplete="off" required value="<?= pv('lname') ?>" class="<?= trim(fieldInvalidClass('lname')) ?>">
                                <?php fieldErrorHtml('lname'); ?>
                            </div>
                        </div>

                        <div class="simple-form-row">
                            <div class="form-box">
                                <label for="user">Username <span class="required">*</span></label>
                                <input type="text" id="user" name="uname" placeholder="firstname_lastname" maxlength="30" autocomplete="off" required value="<?= pv('uname') ?>" class="<?= trim(fieldInvalidClass('user')) ?>">
                                <?php fieldErrorHtml('user'); ?>
                            </div>
                            <div class="form-box">
                                <label for="role">Role <span class="required">*</span></label>
                                <select name="role" id="role" required class="<?= trim(fieldInvalidClass('role')) ?>">
                                    <?php
                                        $roleValue = (!empty($prefill['role']))
                                            ? $prefill['role']
                                            : (in_array('Admin', $availableRoles, true) ? 'Admin' : $availableRoles[0]);
                                        foreach ($availableRoles as $_role) {
                                            $_label = $roleMap[$_role] ?? $_role;
                                            $selected = $_role === $roleValue ? ' selected' : '';
                                            echo '<option value="' . htmlspecialchars($_role) . '"' . $selected . '>' . htmlspecialchars($_label) . '</option>';
                                        }
                                        unset($_role, $_label);
                                    ?>
                                </select>
                                <?php fieldErrorHtml('role'); ?>
                            </div>
                        </div>
                        <div class="simple-form-row temporary-password-row" id="temporary-password-row" <?= in_array($roleValue, ['Admin', 'SuperAdmin'], true) ? '' : 'hidden' ?>>
                            <div class="form-box">
                                <label for="pass">Temporary Password <span class="required">*</span></label>
                                <div class="password-wrapper">
                                    <input type="password" id="pass" name="temporary_password" placeholder="<?= htmlspecialchars($passwordExample, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" maxlength="64" autocomplete="new-password" spellcheck="false" data-creation-month="<?= date('m') ?>" aria-describedby="temporary-password-hint" required class="<?= trim(fieldInvalidClass('pass')) ?>">
                                    <button type="button" class="password-toggle" id="passwordToggle" aria-label="Show password"><i class="fa-solid fa-eye"></i></button>
                                </div>
                                <p class="field-hint" id="temporary-password-hint">Type <strong id="password-example"><?= htmlspecialchars($passwordExample, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong> using the username and creation month. This exact password will be emailed to the new account.</p>
                                <?php fieldErrorHtml('pass'); ?>
                            </div>
                        </div>
                    </div>

                    <div class="wizard-footer simple-footer">
                        <button type="button" class="btn-cancel" id="btnCancel">Cancel</button>
                        <button type="submit" class="btn-submit" name="submit" value="1">
                            Add User <i class="fa-solid fa-user-plus"></i>
                        </button>
                    </div>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <script src="../../javascript/shared/email_domains.js?v=1"></script>
    <script src="../../javascript/Admin/Add_user.js?v=8"></script>
</body>
</html>
