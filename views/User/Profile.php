<?php 
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['auth_user_id'])) {
    header('Location: ../login.php');
    exit();
}
$authRole = $_SESSION['auth_role'] ?? 'User';
if ($authRole === 'SuperAdmin') {
    header('Location: ../SuperAdmin/SuperAdminDashboard.php');
    exit();
}
if ($authRole === 'Admin') {
    header('Location: ../Admin/AdminDashboard.php');
    exit();
}
$userId = (int)$_SESSION['auth_user_id'];
$roleMap = ['SuperAdmin' => 'Super Admin', 'Admin' => 'Admin', 'User' => 'Student', 'Student' => 'Student'];
$roleLabel = $roleMap[$authRole] ?? 'Student';

$firstName = '';
$middleName = '';
$lastName  = '';
$extensionName = '';
$fullName  = '';
$username  = '';
$email     = '';
$memberId  = '';
$dob       = '';
$age       = '';
$sex       = '';
$street    = '';
$barangay  = '';
$city      = '';
$province  = '';
$zip       = '';
$rfidUid   = '';
$college   = '';
$program   = '';
$yearLevel = '';
$createdAt = '';
$approvalStatus = 'Approved';
$sqQ1 = '';
$sqQ2 = '';
$sqQ3 = '';

require_once __DIR__ . '/../../server/db.php';

function calculateAgeFromDob($dob) {
    $birthDate = DateTime::createFromFormat('Y-m-d', $dob);
    $errors = DateTime::getLastErrors();
    if (!$birthDate || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
        return -1;
    }
    $today = new DateTime('today');
    if ($birthDate > $today) return -1;
    return (int)$birthDate->diff($today)->y;
}

function securityQuestionChoices() {
    return [
        'Who is your best friend in Elementary?',
        'What is the name of your favorite pet?',
        'Who is your favorite teacher in high school?',
        'What city were you born in?',
        "What is your mother's maiden name?",
        'What was the name of your first school?',
    ];
}

function isValidSecurityAnswer($answer) {
    if (preg_match('/^\s|\s$/', $answer)) {
        return false;
    }
    $value = trim($answer);
    $len = function_exists('mb_strlen') ? mb_strlen($value) : strlen($value);
    if ($len < 3 || $len > 50) {
        return false;
    }
    return (bool)preg_match("/^[A-Za-z0-9 .'-]+$/", $value);
}

function renderSecurityQuestionOptions($selected) {
    $html = '<option value="" disabled' . ($selected === '' ? ' selected' : '') . '>Select a security question</option>';
    $choices = securityQuestionChoices();
    if ($selected !== '' && !in_array($selected, $choices, true)) {
        $html .= '<option value="' . htmlspecialchars($selected, ENT_QUOTES, 'UTF-8') . '" selected>' . htmlspecialchars($selected) . '</option>';
    }
    foreach ($choices as $question) {
        $isSelected = ($selected !== '' && $selected === $question) ? ' selected' : '';
        $html .= '<option value="' . htmlspecialchars($question, ENT_QUOTES, 'UTF-8') . '"' . $isSelected . '>' . htmlspecialchars($question) . '</option>';
    }
    return $html;
}

/* Live verification of the current password against the database */
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'verify_password') {
    header('Content-Type: application/json; charset=utf-8');
    $current = isset($_POST['current_password']) ? (string)$_POST['current_password'] : '';
    $ok = false;
    $message = 'Please enter your current password.';
    if ($current !== '' && $connect) {
        $hashCurrent = '';
        $stmt = mysqli_prepare($connect, "SELECT password_hash FROM users WHERE id = ? LIMIT 1");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'i', $userId);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            if ($res && $row = mysqli_fetch_assoc($res)) {
                $hashCurrent = (string)($row['password_hash'] ?? '');
            }
            mysqli_stmt_close($stmt);
        }
        if ($hashCurrent !== '' && password_verify($current, $hashCurrent)) {
            $ok = true;
            $message = 'Current password verified.';
        } else {
            $message = 'Current password does not match.';
        }
    }
    echo json_encode(array('ok' => $ok, 'message' => $message));
    exit();
}

/* Handle change-password POST */
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $current = isset($_POST['current_password']) ? (string)$_POST['current_password'] : '';
    $newp    = isset($_POST['new_password']) ? (string)$_POST['new_password'] : '';
    $confirm = isset($_POST['confirm_password']) ? (string)$_POST['confirm_password'] : '';

    if ($current === '' || $newp === '' || $confirm === '') {
        header('Location: Profile.php?error=empty');
        exit();
    }
    if ($newp !== $confirm) {
        header('Location: Profile.php?error=mismatch');
        exit();
    }
    if ($newp === $current) {
        header('Location: Profile.php?error=same');
        exit();
    }
    if (strlen($newp) < 8) {
        header('Location: Profile.php?error=weak');
        exit();
    }

    $error = 'save';
    if ($connect) {
        $hashCurrent = '';
        $stmt = mysqli_prepare($connect, "SELECT password_hash FROM users WHERE id = ? LIMIT 1");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'i', $userId);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            if ($res && $row = mysqli_fetch_assoc($res)) {
                $hashCurrent = (string)($row['password_hash'] ?? '');
            }
            mysqli_stmt_close($stmt);
        }

        if ($hashCurrent !== '' && password_verify($current, $hashCurrent)) {
            $newHash = password_hash($newp, PASSWORD_DEFAULT);
            $stmtU = mysqli_prepare($connect, "UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?");
            if ($stmtU) {
                mysqli_stmt_bind_param($stmtU, 'si', $newHash, $userId);
                $okU = mysqli_stmt_execute($stmtU);
                mysqli_stmt_close($stmtU);
                if ($okU) {
                    logActivity($connect, $userId, $_SESSION['auth_username'] ?? '', $authRole, 'Security', 'User changed their account password', 'Success');
                    header('Location: Profile.php?password=success');
                    exit();
                }
            }
        } else {
            $error = 'current';
        }
    }
    logActivity($connect, $userId, $_SESSION['auth_username'] ?? '', $authRole, 'Security', 'Password change attempt failed', 'Failed');
    header('Location: Profile.php?error=' . $error);
    exit();
}

/* Handle profile information update */
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $editFirstName = trim((string)($_POST['first_name'] ?? ''));
    $editMiddleName = trim((string)($_POST['middle_name'] ?? ''));
    $editLastName = trim((string)($_POST['last_name'] ?? ''));
    $editExtensionName = trim((string)($_POST['extension_name'] ?? ''));
    $editUsername = trim((string)($_POST['username'] ?? ''));
    $editEmail = trim((string)($_POST['email'] ?? ''));
    $editDob = trim((string)($_POST['date_of_birth'] ?? ''));
    $editAgeRaw = trim((string)($_POST['age'] ?? ''));
    $editSex = trim((string)($_POST['sex'] ?? ''));
    $editStreet = trim((string)($_POST['street'] ?? ''));
    $editBarangay = trim((string)($_POST['barangay'] ?? ''));
    $editCity = trim((string)($_POST['city'] ?? ''));
    $editProvince = trim((string)($_POST['province'] ?? ''));
    $editZip = trim((string)($_POST['zip'] ?? ''));
    $editRfid = trim((string)($_POST['rfid_uid'] ?? ''));
    $editCollege = trim((string)($_POST['college'] ?? ''));
    $editProgram = trim((string)($_POST['program'] ?? ''));
    $editYear = trim((string)($_POST['year_level'] ?? ''));

    if ($editFirstName === '' || $editLastName === '' || $editUsername === '' || $editEmail === '' || $editDob === '' || $editAgeRaw === '') {
        header('Location: Profile.php?info_error=empty');
        exit();
    }
    if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $editUsername)) {
        header('Location: Profile.php?info_error=username');
        exit();
    }
    if (!filter_var($editEmail, FILTER_VALIDATE_EMAIL)) {
        header('Location: Profile.php?info_error=email');
        exit();
    }
    if (strlen($editFirstName) > 50 || strlen($editMiddleName) > 50 || strlen($editLastName) > 50 || strlen($editExtensionName) > 10 || strlen($editEmail) > 100) {
        header('Location: Profile.php?info_error=length');
        exit();
    }

    $calculatedAge = calculateAgeFromDob($editDob);
    if ($calculatedAge < 0) {
        header('Location: Profile.php?info_error=dob');
        exit();
    }
    if (!ctype_digit($editAgeRaw) || (int)$editAgeRaw < 0 || (int)$editAgeRaw > 120) {
        header('Location: Profile.php?info_error=age');
        exit();
    }
    $editAge = (int)$editAgeRaw;

    $infoError = 'save';
    if ($connect) {
        $duplicateField = '';
        $dupeSql = "SELECT username, email FROM users WHERE (username = ? OR email = ?) AND id <> ? LIMIT 1";
        if ($dupeStmt = mysqli_prepare($connect, $dupeSql)) {
            mysqli_stmt_bind_param($dupeStmt, 'ssi', $editUsername, $editEmail, $userId);
            mysqli_stmt_execute($dupeStmt);
            $dupeRes = mysqli_stmt_get_result($dupeStmt);
            if ($dupeRes && $dupeRow = mysqli_fetch_assoc($dupeRes)) {
                $duplicateField = strcasecmp((string)$dupeRow['username'], $editUsername) === 0 ? 'username_taken' : 'email_taken';
            }
            mysqli_stmt_close($dupeStmt);
        }

        if ($duplicateField !== '') {
            header('Location: Profile.php?info_error=' . $duplicateField);
            exit();
        }

        $updateSql = "UPDATE users
            SET first_name = ?, middle_name = ?, last_name = ?, extension_name = ?, username = ?, email = ?, date_of_birth = ?, age = ?, sex = NULLIF(?, ''), updated_at = NOW()
            WHERE id = ?";
        if ($updateStmt = mysqli_prepare($connect, $updateSql)) {
            mysqli_stmt_bind_param(
                $updateStmt,
                'sssssssisi',
                $editFirstName,
                $editMiddleName,
                $editLastName,
                $editExtensionName,
                $editUsername,
                $editEmail,
                $editDob,
                $editAge,
                $editSex,
                $userId
            );
            $updated = mysqli_stmt_execute($updateStmt);
            mysqli_stmt_close($updateStmt);
            if ($updated) {
                $hasAddress = false;
                if ($chk = mysqli_prepare($connect, "SELECT 1 FROM user_addresses WHERE user_id = ? LIMIT 1")) {
                    mysqli_stmt_bind_param($chk, 'i', $userId);
                    mysqli_stmt_execute($chk);
                    $chkRes = mysqli_stmt_get_result($chk);
                    $hasAddress = $chkRes && mysqli_num_rows($chkRes) > 0;
                    mysqli_stmt_close($chk);
                }
                if ($hasAddress) {
                    $stmt2 = mysqli_prepare($connect, "UPDATE user_addresses SET street = ?, barangay = ?, city_municipality = ?, province = ?, zip_code = ? WHERE user_id = ?");
                    if ($stmt2) {
                        mysqli_stmt_bind_param($stmt2, 'sssssi', $editStreet, $editBarangay, $editCity, $editProvince, $editZip, $userId);
                        mysqli_stmt_execute($stmt2);
                        mysqli_stmt_close($stmt2);
                    }
                } else {
                    $stmt2 = mysqli_prepare($connect, "INSERT INTO user_addresses (user_id, street, barangay, city_municipality, province, zip_code) VALUES (?, ?, ?, ?, ?, ?)");
                    if ($stmt2) {
                        mysqli_stmt_bind_param($stmt2, 'isssss', $userId, $editStreet, $editBarangay, $editCity, $editProvince, $editZip);
                        mysqli_stmt_execute($stmt2);
                        mysqli_stmt_close($stmt2);
                    }
                }
                $schoolError = saveUserSchoolProfile($connect, $userId, [
                    'rfid_uid' => $editRfid,
                    'college' => $editCollege,
                    'program' => $editProgram,
                    'year_level' => $editYear,
                ], false);
                if ($schoolError !== '') {
                    header('Location: Profile.php?info_error=' . $schoolError);
                    exit();
                }
                $_SESSION['auth_username'] = $editUsername;
                logActivity($connect, $userId, $editUsername, $authRole, 'Profile', 'User updated their profile information', 'Success');
                header('Location: Profile.php?profile=success');
                exit();
            }
        }
    }

    logActivity($connect, $userId, $_SESSION['auth_username'] ?? '', $authRole, 'Profile', 'Profile information update failed', 'Failed');
    header('Location: Profile.php?info_error=' . $infoError);
    exit();
}

/* Handle security questions update */
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_security_questions') {
    $q1 = trim((string)($_POST['q1'] ?? ''));
    $q2 = trim((string)($_POST['q2'] ?? ''));
    $q3 = trim((string)($_POST['q3'] ?? ''));
    $a1 = (string)($_POST['a1'] ?? '');
    $a2 = (string)($_POST['a2'] ?? '');
    $a3 = (string)($_POST['a3'] ?? '');

    if ($q1 === '' || $q2 === '' || $q3 === '' || trim($a1) === '' || trim($a2) === '' || trim($a3) === '') {
        header('Location: Profile.php?sq_error=required');
        exit();
    }
    if (count(array_unique([$q1, $q2, $q3])) < 3) {
        header('Location: Profile.php?sq_error=duplicate');
        exit();
    }
    if (!isValidSecurityAnswer($a1) || !isValidSecurityAnswer($a2) || !isValidSecurityAnswer($a3)) {
        header('Location: Profile.php?sq_error=answer');
        exit();
    }

    $allowedQuestions = securityQuestionChoices();
    if ($connect) {
        $stmtAllowed = mysqli_prepare($connect, "SELECT q1, q2, q3 FROM user_security_questions WHERE user_id = ? LIMIT 1");
        if ($stmtAllowed) {
            mysqli_stmt_bind_param($stmtAllowed, 'i', $userId);
            mysqli_stmt_execute($stmtAllowed);
            $resAllowed = mysqli_stmt_get_result($stmtAllowed);
            if ($resAllowed && $rowAllowed = mysqli_fetch_assoc($resAllowed)) {
                foreach (['q1', 'q2', 'q3'] as $qKey) {
                    $existing = trim((string)($rowAllowed[$qKey] ?? ''));
                    if ($existing !== '' && !in_array($existing, $allowedQuestions, true)) {
                        $allowedQuestions[] = $existing;
                    }
                }
            }
            mysqli_stmt_close($stmtAllowed);
        }
    }
    if (!in_array($q1, $allowedQuestions, true) || !in_array($q2, $allowedQuestions, true) || !in_array($q3, $allowedQuestions, true)) {
        header('Location: Profile.php?sq_error=invalid');
        exit();
    }

    $a1 = trim($a1);
    $a2 = trim($a2);
    $a3 = trim($a3);
    $h1 = password_hash($a1, PASSWORD_DEFAULT);
    $h2 = password_hash($a2, PASSWORD_DEFAULT);
    $h3 = password_hash($a3, PASSWORD_DEFAULT);

    $sqSaved = false;
    if ($connect) {
        $sqlSq = "INSERT INTO user_security_questions (user_id, q1, a1, q2, a2, q3, a3)
                  VALUES (?, ?, ?, ?, ?, ?, ?)
                  ON DUPLICATE KEY UPDATE q1 = VALUES(q1), a1 = VALUES(a1), q2 = VALUES(q2), a2 = VALUES(a2), q3 = VALUES(q3), a3 = VALUES(a3)";
        if ($stmtSq = mysqli_prepare($connect, $sqlSq)) {
            mysqli_stmt_bind_param($stmtSq, 'issssss', $userId, $q1, $h1, $q2, $h2, $q3, $h3);
            $sqSaved = mysqli_stmt_execute($stmtSq);
            mysqli_stmt_close($stmtSq);
        }
    }

    if ($sqSaved) {
        logActivity($connect, $userId, $_SESSION['auth_username'] ?? '', $authRole, 'Security', 'User updated their security questions', 'Success');
        header('Location: Profile.php?sq=success');
        exit();
    }

    logActivity($connect, $userId, $_SESSION['auth_username'] ?? '', $authRole, 'Security', 'Security questions update failed', 'Failed');
    header('Location: Profile.php?sq_error=save');
    exit();
}

if ($connect) {
    $sql = "SELECT u.user_id, u.first_name, u.middle_name, u.last_name, u.extension_name, u.username, u.email, u.date_of_birth, u.age, u.sex, u.role, u.created_at, u.approval_status, ua.street, ua.barangay, ua.city_municipality, ua.province, ua.zip_code, usi.rfid_uid, usi.college, usi.program, usi.year_level
            FROM users u
            LEFT JOIN user_addresses ua ON ua.user_id = u.id
            LEFT JOIN user_school_info usi ON usi.user_id = u.id
            WHERE u.id = ? LIMIT 1";
    if ($stmt = mysqli_prepare($connect, $sql)) {
        mysqli_stmt_bind_param($stmt, 'i', $userId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if ($res && $row = mysqli_fetch_assoc($res)) {
            $firstName = (string)($row['first_name'] ?? '');
            $middleName = (string)($row['middle_name'] ?? '');
            $lastName  = (string)($row['last_name'] ?? '');
            $extensionName = (string)($row['extension_name'] ?? '');
            $fullName  = trim(implode(' ', array_filter([$firstName, $middleName, $lastName, $extensionName])));
            $username  = (string)($row['username'] ?? '');
            $email     = (string)($row['email'] ?? '');
            $memberId  = (string)($row['user_id'] ?? '');
            $dob       = (string)($row['date_of_birth'] ?? '');
            $age       = (string)($row['age'] ?? '');
            $sex       = (string)($row['sex'] ?? '');
            $street    = (string)($row['street'] ?? '');
            $barangay  = (string)($row['barangay'] ?? '');
            $city      = (string)($row['city_municipality'] ?? '');
            $province  = (string)($row['province'] ?? '');
            $zip       = (string)($row['zip_code'] ?? '');
            $rfidUid   = (string)($row['rfid_uid'] ?? '');
            $college   = (string)($row['college'] ?? '');
            $program   = (string)($row['program'] ?? '');
            $yearLevel = (string)($row['year_level'] ?? '');
            $createdAt = (string)($row['created_at'] ?? '');
            $approvalStatus = (string)($row['approval_status'] ?? 'Approved');
        }
        mysqli_stmt_close($stmt);
    }

    if ($stmtSqLoad = mysqli_prepare($connect, "SELECT q1, q2, q3 FROM user_security_questions WHERE user_id = ? LIMIT 1")) {
        mysqli_stmt_bind_param($stmtSqLoad, 'i', $userId);
        mysqli_stmt_execute($stmtSqLoad);
        $resSqLoad = mysqli_stmt_get_result($stmtSqLoad);
        if ($resSqLoad && $rowSqLoad = mysqli_fetch_assoc($resSqLoad)) {
            $sqQ1 = (string)($rowSqLoad['q1'] ?? '');
            $sqQ2 = (string)($rowSqLoad['q2'] ?? '');
            $sqQ3 = (string)($rowSqLoad['q3'] ?? '');
        }
        mysqli_stmt_close($stmtSqLoad);
    }
    if (function_exists('attendanceSchoolCatalog')) {
        attendanceSchoolCatalog();
    }
    mysqli_close($connect);
}

$displayName = $fullName !== '' ? htmlspecialchars($fullName) : 'Member';
$initial     = strtoupper(substr(trim($firstName !== '' ? $firstName : 'U'), 0, 1));
$showUser    = $username !== '' ? htmlspecialchars($username) : '—';
$showEmail   = $email !== '' ? htmlspecialchars($email) : '—';
$showDob     = $dob !== '' ? date('F j, Y', strtotime($dob)) : '—';
$showAge     = $age !== '' ? htmlspecialchars($age) : '—';
$showSince   = $createdAt !== '' ? date('M j, Y', strtotime($createdAt)) : '—';
$showActive  = $approvalStatus === 'Approved' ? 'Active' : htmlspecialchars($approvalStatus);

$pwdError = '';
$pwdOk    = false;
$infoError = '';
$infoOk = false;
$sqError = '';
$sqOk = false;
if (isset($_GET['password']) && $_GET['password'] === 'success') $pwdOk = true;
if (isset($_GET['profile']) && $_GET['profile'] === 'success') $infoOk = true;
if (isset($_GET['sq']) && $_GET['sq'] === 'success') $sqOk = true;
if (isset($_GET['error'])) {
    $map = [
        'empty' => 'All password fields are required.',
        'mismatch' => 'New password and confirmation do not match.',
        'same' => 'New password must be different from your current password.',
        'weak' => 'New password must be at least 8 characters long.',
        'current' => 'Your current password is incorrect.',
        'save' => 'Something went wrong while saving. Please try again.',
    ];
    $pwdError = $map[$_GET['error']] ?? 'Unable to update password. Please try again.';
}
if (isset($_GET['info_error'])) {
    $map = [
        'empty' => 'First name, last name, username, email, date of birth, and age are required.',
        'username' => 'Username must be 3-30 characters and use only letters, numbers, or underscores.',
        'email' => 'Please enter a valid email address.',
        'dob' => 'Please enter a valid date of birth.',
        'age' => 'Age must be a valid number from 0 to 120.',
        'length' => 'One or more fields are longer than allowed.',
        'username_taken' => 'That username is already in use.',
        'email_taken' => 'That email address is already in use.',
        'school_required' => 'College, program, and year are required.',
        'school_program' => 'Choose a program that belongs to the selected college.',
        'school_year' => 'Choose a valid year level.',
        'school_rfid' => 'Enter an RFID UID before saving school information.',
        'rfid' => 'RFID UID must be 8–20 letters or numbers, with no spaces.',
        'rfid_taken' => 'That RFID UID is already registered to another user.',
        'rfid_not_scanned' => 'Scan this card on the reader first. Enrollment only accepts a UID from Scanned UID.',
        'school' => 'Something went wrong while saving school information. Please try again.',
        'save' => 'Something went wrong while saving your profile. Please try again.',
    ];
    $infoError = $map[$_GET['info_error']] ?? 'Unable to update profile information. Please try again.';
}
if (isset($_GET['sq_error'])) {
    $map = [
        'required' => 'Please choose three questions and enter an answer for each one.',
        'duplicate' => 'Please choose three different security questions.',
        'answer' => 'Answers must be 3-50 characters and can only include letters, numbers, spaces, periods, apostrophes, or hyphens.',
        'invalid' => 'Please choose a valid security question.',
        'save' => 'Something went wrong while saving your security questions. Please try again.',
    ];
    $sqError = $map[$_GET['sq_error']] ?? 'Unable to update security questions. Please try again.';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | UiAttend</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../css/User/Profile.css?v=1.4">
    <script>
    window.openSecurityQuestionsModal = function(ev){
      if (ev) {
        if (ev.preventDefault) ev.preventDefault();
        if (ev.stopPropagation) ev.stopPropagation();
      }
      var modal = document.getElementById('profile-sq-modal');
      if (!modal) return false;
      if (modal.parentNode !== document.body) document.body.appendChild(modal);
      modal.classList.add('open');
      modal.setAttribute('aria-hidden', 'false');
      document.body.classList.add('modal-open');
      return false;
    };
    window.closeSecurityQuestionsModal = function(){
      var modal = document.getElementById('profile-sq-modal');
      var form = document.getElementById('profile-sq-form');
      if (form) form.reset();
      if (modal) {
        modal.classList.remove('open');
        modal.setAttribute('aria-hidden', 'true');
      }
      document.body.classList.remove('modal-open');
    };
    </script>
</head>

<body>

    <!-- SIDEBAR -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <a onclick="getHome()" class="sidebar-logo">
                <img src="../../images/system_logo.png" alt="UiAttend" class="sidebar-logo-img">
                <div class="sidebar-logo-text">
                    <h2>UiAttend</h2>
                    <span>Attendance that works for you.</span>
                </div>
            </a>
        </div>

        <nav class="sidebar-nav">
            <span class="sidebar-label">Main</span>
            <a href="UserDashboard.php" class="side-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="7" height="7"></rect>
                    <rect x="14" y="3" width="7" height="7"></rect>
                    <rect x="14" y="14" width="7" height="7"></rect>
                    <rect x="3" y="14" width="7" height="7"></rect>
                </svg>
                My Dashboard
            </a>

            <?php include __DIR__ . '/_user_attendance_nav.php'; ?>

            <span class="sidebar-label sidebar-label-group">Logs</span>
            <a href="LoginLogs.php" class="side-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path>
                    <polyline points="10 17 15 12 10 7"></polyline>
                    <line x1="15" y1="12" x2="3" y2="12"></line>
                </svg>
                Login Logs
            </a>
            <a href="ActivityLogs.php" class="side-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline>
                </svg>
                Activity Logs
            </a>
        </nav>

        <div class="sidebar-footer">
            <button type="button" class="side-user" id="profile-btn" aria-haspopup="true" aria-expanded="false">
                <span class="avatar"><?php echo $initial; ?></span>
                <div class="side-user-info">
                    <span class="side-user-name"><?php echo $displayName; ?></span>
                    <span class="side-user-role"><?php echo $roleLabel; ?></span>
                </div>
                <span class="side-user-chevron">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="9 18 15 12 9 6"></polyline>
                    </svg>
                </span>
            </button>

            <!-- ACCOUNT POPOVER -->
            <div class="account-popover" id="account-drawer" aria-hidden="true">
                <div class="account-head">
                    <span class="avatar avatar-lg"><?php echo $initial; ?></span>
                    <div class="account-id">
                        <h4><?php echo $displayName; ?></h4>
                        <p><?php echo $roleLabel; ?></p>
                    </div>
                </div>
                <div class="account-body">
                    <a href="Profile.php" class="account-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                        My Profile
                    </a>
                    <a href="Profile.php" class="account-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="3"></circle>
                            <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
                        </svg>
                        Account Settings
                    </a>
                </div>
                <div class="account-footer">
                    <button type="button" onclick="getLogout()" class="btn-account-logout">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                            <polyline points="16 17 21 12 16 7"></polyline>
                            <line x1="21" y1="12" x2="9" y2="12"></line>
                        </svg>
                        Log Out
                    </button>
                </div>
            </div>
        </div>
    </aside>

    <div class="sidebar-overlay" id="sidebar-overlay"></div>

    <!-- MAIN WRAPPER -->
    <div class="main-wrapper">

        <!-- TOPBAR -->
        <header class="topbar">
            <div class="topbar-left">
                <button class="menu-toggle" id="menu-toggle" aria-label="Toggle menu">
                    <span></span><span></span><span></span>
                </button>
                <h3 class="topbar-title">My Profile</h3>
            </div>
            <div class="topbar-right">
                <?php include __DIR__ . '/../shared/attendance_status_pill.php'; ?>
                <script src="../../javascript/shared/table_page_size.js?v=1.1"></script>
                <div class="topbar-date">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="4" width="18" height="18" rx="2"></rect>
                        <line x1="16" y1="2" x2="16" y2="6"></line>
                        <line x1="8" y1="2" x2="8" y2="6"></line>
                        <line x1="3" y1="10" x2="21" y2="10"></line>
                    </svg>
                    <?php echo date('D, M j, Y'); ?>
                </div>
            </div>
        </header>

        <!-- CONTENT -->
        <main class="main-content">

            <?php if ($pwdOk): ?>
            <div class="toast-success" id="toastPwd">
                <div class="toast-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                </div>
                <div class="toast-content">
                    <strong>Password updated successfully</strong>
                    <span>Your account password has been changed.</span>
                </div>
                <button type="button" class="toast-close" onclick="document.getElementById('toastPwd').style.display='none'" aria-label="Close">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>
            <?php endif; ?>

            <?php if ($infoOk): ?>
            <div class="toast-success" id="toastProfile">
                <div class="toast-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                </div>
                <div class="toast-content">
                    <strong>Profile updated successfully</strong>
                    <span>Your account information has been saved.</span>
                </div>
                <button type="button" class="toast-close" onclick="document.getElementById('toastProfile').style.display='none'" aria-label="Close">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>
            <?php endif; ?>

            <?php if ($sqOk): ?>
            <div class="toast-success" id="toastSq">
                <div class="toast-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                </div>
                <div class="toast-content">
                    <strong>Security questions updated</strong>
                    <span>Your recovery questions have been saved.</span>
                </div>
                <button type="button" class="toast-close" onclick="document.getElementById('toastSq').style.display='none'" aria-label="Close">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>
            <?php endif; ?>

            <!-- Welcome -->
            <section class="welcome-section">
                <div class="welcome-left">
                    <span class="welcome-badge">ACCOUNT</span>
                    <h2 class="welcome-heading">
                        My <span class="gradient-text">Profile</span>
                    </h2>
                    <p class="welcome-subtitle">
                        View your account information and update your password anytime.
                    </p>
                </div>
            </section>

            <!-- Profile + Password -->
            <section class="dash-grid profile-layout">
                <div class="dash-card span-6 profile-card">
                    <div class="dash-card-head">
                        <div>
                            <h3>Account Information</h3>
                            <p>Your registered details.</p>
                        </div>
                        <div class="profile-head-actions">
                            <button type="button" class="btn-edit-info" id="edit-sq-btn" onclick="return openSecurityQuestionsModal(event);">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                                </svg>
                                Update Security Question
                            </button>
                            <button type="button" class="btn-edit-info" id="edit-profile-btn">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 20h9"></path>
                                    <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"></path>
                                </svg>
                                Edit
                            </button>
                        </div>
                    </div>
                    <div class="profile-top">
                        <span class="avatar avatar-lg"><?php echo $initial; ?></span>
                        <div class="profile-id">
                            <h4><?php echo $displayName; ?></h4>
                            <span class="profile-role"><?php echo $roleLabel; ?></span>
                        </div>
                    </div>
                    <div class="profile-details">
                        <div class="profile-row">
                            <span class="profile-key">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="12" cy="7" r="4"></circle>
                                </svg>
                                Username
                            </span>
                            <span class="profile-val"><?php echo $showUser; ?></span>
                        </div>
                        <div class="profile-row">
                            <span class="profile-key">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                                    <polyline points="22,6 12,13 2,6"></polyline>
                                </svg>
                                Email
                            </span>
                            <span class="profile-val"><?php echo $showEmail; ?></span>
                        </div>
                        <div class="profile-row">
                            <span class="profile-key">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="9" cy="7" r="4"></circle>
                                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                                </svg>
                                Full Name
                            </span>
                            <span class="profile-val"><?php echo htmlspecialchars($fullName !== '' ? $fullName : '—'); ?></span>
                        </div>
                        <div class="profile-row">
                            <span class="profile-key">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="1" y="4" width="22" height="16" rx="2"></rect>
                                    <line x1="1" y1="10" x2="23" y2="10"></line>
                                </svg>
                                Member ID
                            </span>
                            <span class="profile-val"><?php echo $memberId !== '' ? htmlspecialchars($memberId) : '—'; ?></span>
                        </div>
                        <div class="profile-row">
                            <span class="profile-key">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                                    <line x1="2" y1="10" x2="22" y2="10"></line>
                                </svg>
                                RFID UID
                            </span>
                            <span class="profile-val"><?php echo $rfidUid !== '' ? htmlspecialchars($rfidUid) : '—'; ?></span>
                        </div>
                        <div class="profile-row">
                            <span class="profile-key">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M22 10v6"></path>
                                    <path d="M2 10l10-5 10 5-10 5z"></path>
                                    <path d="M6 12v5c0 1.7 2.7 3 6 3s6-1.3 6-3v-5"></path>
                                </svg>
                                College
                            </span>
                            <span class="profile-val"><?php echo $college !== '' ? htmlspecialchars($college) : '—'; ?></span>
                        </div>
                        <div class="profile-row">
                            <span class="profile-key">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                                    <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                                </svg>
                                Program
                            </span>
                            <span class="profile-val"><?php echo $program !== '' ? htmlspecialchars($program) : '—'; ?></span>
                        </div>
                        <div class="profile-row">
                            <span class="profile-key">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="10"></circle>
                                    <polyline points="12 6 12 12 16 14"></polyline>
                                </svg>
                                Year
                            </span>
                            <span class="profile-val"><?php echo $yearLevel !== '' ? htmlspecialchars($yearLevel) : '—'; ?></span>
                        </div>
                        <div class="profile-row">
                            <span class="profile-key">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="4" width="18" height="18" rx="2"></rect>
                                    <line x1="16" y1="2" x2="16" y2="6"></line>
                                    <line x1="8" y1="2" x2="8" y2="6"></line>
                                    <line x1="3" y1="10" x2="21" y2="10"></line>
                                </svg>
                                Date of Birth
                            </span>
                            <span class="profile-val"><?php echo $showDob; ?></span>
                        </div>
                        <div class="profile-row">
                            <span class="profile-key">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 2v20"></path>
                                    <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7H14a3.5 3.5 0 0 1 0 7H6"></path>
                                </svg>
                                Age
                            </span>
                            <span class="profile-val"><?php echo $showAge; ?></span>
                        </div>
                        <div class="profile-row">
                            <span class="profile-key">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="12" cy="7" r="4"></circle>
                                </svg>
                                Member Since
                            </span>
                            <span class="profile-val"><?php echo $showSince; ?></span>
                        </div>
                        <div class="profile-row">
                            <span class="profile-key">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                                </svg>
                                Status
                            </span>
                            <span class="status-pill <?php echo ($approvalStatus === 'Approved') ? 'pill-green' : 'pill-red'; ?>"><?php echo htmlspecialchars($showActive); ?></span>
                        </div>
                    </div>
                </div>

                <div class="dash-card span-6 password-card">
                    <div class="dash-card-head">
                        <div>
                            <h3>Change Password</h3>
                            <p>Use a strong password you have not used before.</p>
                        </div>
                    </div>

                    <?php if ($pwdError !== ''): ?>
                    <div class="notice-error" id="notice-error"><?php echo htmlspecialchars($pwdError); ?></div>
                    <?php endif; ?>

                    <form method="POST" action="Profile.php" id="pwd-form" novalidate>
                        <input type="hidden" name="action" value="change_password">
                        <div class="pwd-field">
                            <label for="current_password">Current Password</label>
                            <div class="password-wrapper">
                                <input type="password" id="current_password" name="current_password" placeholder="Enter your current password" autocomplete="current-password">
                                <button type="button" class="eye-btn" data-target="current_password" aria-label="Show current password">
                                    <svg class="eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                    <svg class="eye-closed" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"></path><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
                                </button>
                            </div>
                            <small class="pwd-hint" id="verify-hint">Enter your current password to unlock the fields below.</small>
                        </div>
                        <div class="pwd-field">
                            <label for="new_password">New Password</label>
                            <div class="password-wrapper">
                                <input type="password" id="new_password" name="new_password" placeholder="At least 8 characters" autocomplete="new-password" disabled>
                                <button type="button" class="eye-btn" data-target="new_password" aria-label="Show new password">
                                    <svg class="eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                    <svg class="eye-closed" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"></path><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
                                </button>
                            </div>
                            <small class="pwd-hint" id="strength-hint">Strength: —</small>
                        </div>
                        <div class="pwd-field">
                            <label for="confirm_password">Confirm New Password</label>
                            <div class="password-wrapper">
                                <input type="password" id="confirm_password" name="confirm_password" placeholder="Re-enter new password" autocomplete="new-password" disabled>
                                <button type="button" class="eye-btn" data-target="confirm_password" aria-label="Show confirmed password">
                                    <svg class="eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                    <svg class="eye-closed" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"></path><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
                                </button>
                            </div>
                            <small class="pwd-hint" id="match-hint">Must match the new password.</small>
                        </div>
                        <button type="submit" class="btn-primary" id="save-password-btn">Update Password</button>
                    </form>
                </div>
            </section>

            <div class="confirm-overlay" id="profile-edit-modal" aria-hidden="true">
                <div class="confirm-card view-card profile-edit-card" role="dialog" aria-modal="true" aria-labelledby="profile-edit-title">
                    <div class="view-header">
                        <h3 class="view-title" id="profile-edit-title">Edit Information</h3>
                    </div>
                    <form method="POST" action="Profile.php" class="profile-edit-form" id="profile-edit-form" data-fetch-submit="1" novalidate>
                        <input type="hidden" name="action" value="update_profile">

                        <?php if ($infoError !== ''): ?>
                        <div class="notice-error" id="profile-notice-error"><?php echo htmlspecialchars($infoError); ?></div>
                        <?php endif; ?>

                        <div class="view-body">
                        <div class="edit-layout">
                            <div class="edit-layout-left">
                                <h4 class="view-section-title">Account Information</h4>
                                <div class="view-col-fields">
                                    <div class="view-field">
                                        <label class="view-label" for="readonly_member_id">ID Number</label>
                                        <input type="text" class="view-input" id="readonly_member_id" value="<?php echo htmlspecialchars($memberId, ENT_QUOTES, 'UTF-8'); ?>" readonly>
                                    </div>
                                    <div class="view-field">
                                        <label class="view-label" for="readonly_role">Role</label>
                                        <select class="view-input" id="readonly_role" disabled>
                                            <option value="<?php echo htmlspecialchars($authRole, ENT_QUOTES, 'UTF-8'); ?>" selected><?php echo htmlspecialchars($roleLabel); ?></option>
                                        </select>
                                    </div>
                                    <div class="view-field">
                                        <label class="view-label" for="edit_username">Username</label>
                                        <input type="text" class="view-input" id="edit_username" name="username" maxlength="30" required value="<?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?>">
                                    </div>
                                    <div class="view-field">
                                        <label class="view-label" for="edit_email">Email</label>
                                        <input type="email" class="view-input" id="edit_email" name="email" maxlength="100" required value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>">
                                    </div>
                                </div>
                            </div>
                            <div class="edit-layout-right">
                                <h4 class="view-section-title">Personal Information</h4>
                                <div class="view-col-fields">
                                    <div class="view-grid edit-personal-grid">
                                        <div class="view-field">
                                            <label class="view-label" for="edit_first_name">First Name</label>
                                            <input type="text" class="view-input" id="edit_first_name" name="first_name" maxlength="50" required value="<?php echo htmlspecialchars($firstName, ENT_QUOTES, 'UTF-8'); ?>">
                                        </div>
                                        <div class="view-field">
                                            <label class="view-label" for="edit_last_name">Last Name</label>
                                            <input type="text" class="view-input" id="edit_last_name" name="last_name" maxlength="50" required value="<?php echo htmlspecialchars($lastName, ENT_QUOTES, 'UTF-8'); ?>">
                                        </div>
                                        <div class="view-field">
                                            <label class="view-label" for="edit_middle_name">Middle Name</label>
                                            <input type="text" class="view-input" id="edit_middle_name" name="middle_name" maxlength="50" value="<?php echo htmlspecialchars($middleName, ENT_QUOTES, 'UTF-8'); ?>">
                                        </div>
                                        <div class="view-field">
                                            <label class="view-label" for="edit_extension_name">Extension Name</label>
                                            <select class="view-input" id="edit_extension_name" name="extension_name">
                                                <option value=""<?php echo $extensionName === '' ? ' selected' : ''; ?>>None</option>
                                                <option value="Jr."<?php echo $extensionName === 'Jr.' ? ' selected' : ''; ?>>Jr.</option>
                                                <option value="Sr."<?php echo $extensionName === 'Sr.' ? ' selected' : ''; ?>>Sr.</option>
                                                <option value="II"<?php echo $extensionName === 'II' ? ' selected' : ''; ?>>II</option>
                                                <option value="III"<?php echo $extensionName === 'III' ? ' selected' : ''; ?>>III</option>
                                                <option value="IV"<?php echo $extensionName === 'IV' ? ' selected' : ''; ?>>IV</option>
                                                <option value="V"<?php echo $extensionName === 'V' ? ' selected' : ''; ?>>V</option>
                                            </select>
                                        </div>
                                        <div class="view-field">
                                            <label class="view-label" for="edit_date_of_birth">Birthdate</label>
                                            <input type="date" class="view-input" id="edit_date_of_birth" name="date_of_birth" required max="<?php echo date('Y-m-d'); ?>" value="<?php echo htmlspecialchars($dob, ENT_QUOTES, 'UTF-8'); ?>">
                                        </div>
                                        <div class="view-field">
                                            <label class="view-label" for="edit_age">Age</label>
                                            <input type="number" class="view-input" id="edit_age" name="age" min="0" max="120" required readonly value="<?php echo htmlspecialchars($age, ENT_QUOTES, 'UTF-8'); ?>">
                                        </div>
                                        <div class="view-field">
                                            <label class="view-label" for="edit_sex">Sex</label>
                                            <select class="view-input" id="edit_sex" name="sex">
                                                <option value=""<?php echo $sex === '' ? ' selected' : ''; ?>>Select sex</option>
                                                <option value="Male"<?php echo $sex === 'Male' ? ' selected' : ''; ?>>Male</option>
                                                <option value="Female"<?php echo $sex === 'Female' ? ' selected' : ''; ?>>Female</option>
                                            </select>
                                        </div>
                                        <div class="view-field">
                                            <label class="view-label" for="edit_street">Purok / Street</label>
                                            <input type="text" class="view-input" id="edit_street" name="street" value="<?php echo htmlspecialchars($street, ENT_QUOTES, 'UTF-8'); ?>">
                                        </div>
                                        <div class="view-field">
                                            <label class="view-label" for="edit_barangay">Barangay</label>
                                            <input type="text" class="view-input" id="edit_barangay" name="barangay" value="<?php echo htmlspecialchars($barangay, ENT_QUOTES, 'UTF-8'); ?>">
                                        </div>
                                        <div class="view-field">
                                            <label class="view-label" for="edit_city">City / Municipality</label>
                                            <input type="text" class="view-input" id="edit_city" name="city" value="<?php echo htmlspecialchars($city, ENT_QUOTES, 'UTF-8'); ?>">
                                        </div>
                                        <div class="view-field">
                                            <label class="view-label" for="edit_province">Province</label>
                                            <input type="text" class="view-input" id="edit_province" name="province" value="<?php echo htmlspecialchars($province, ENT_QUOTES, 'UTF-8'); ?>">
                                        </div>
                                        <div class="view-field">
                                            <label class="view-label" for="edit_zip">Zip Code</label>
                                            <input type="text" class="view-input" id="edit_zip" name="zip" value="<?php echo htmlspecialchars($zip, ENT_QUOTES, 'UTF-8'); ?>">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="edit-school">
                            <h4 class="view-section-title">School Information</h4>
                            <div class="edit-school-grid">
                                <div class="view-field">
                                    <label class="view-label" for="edit_rfid_uid">RFID UID</label>
                                    <input type="text" class="view-input" id="edit_rfid_uid" name="rfid_uid" maxlength="20" autocomplete="off" placeholder="Scan or enter RFID UID" value="<?php echo htmlspecialchars($rfidUid, ENT_QUOTES, 'UTF-8'); ?>">
                                </div>
                                <div class="view-field">
                                    <label class="view-label" for="edit_year_level">Year</label>
                                    <select class="view-input" id="edit_year_level" name="year_level" required>
                                        <?php echo attendanceSchoolYearOptions($yearLevel); ?>
                                    </select>
                                </div>
                                <div class="view-field">
                                    <label class="view-label" for="edit_college">College</label>
                                    <select class="view-input" id="edit_college" name="college" required>
                                        <?php echo attendanceSchoolCollegeOptions($college); ?>
                                    </select>
                                </div>
                                <div class="view-field">
                                    <label class="view-label" for="edit_program">Program</label>
                                    <select class="view-input" id="edit_program" name="program" required data-current="<?php echo htmlspecialchars($program, ENT_QUOTES, 'UTF-8'); ?>" data-legacy-college="<?php echo htmlspecialchars($college, ENT_QUOTES, 'UTF-8'); ?>">
                                        <?php echo attendanceSchoolProgramOptions($college, $program); ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        </div>
                        <div class="confirm-actions">
                            <button type="button" class="confirm-btn confirm-cancel" id="cancel-profile-edit">Cancel</button>
                            <button type="button" class="confirm-btn confirm-approve" id="save-profile-edit">Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>

        </main>

        <footer class="footer">
            &copy; <?php echo date('Y'); ?> UiAttend. All Rights Reserved.
        </footer>
    </div>

    <div class="confirm-overlay" id="profile-sq-modal" aria-hidden="true">
                <div class="confirm-card view-card profile-edit-card profile-sq-card" role="dialog" aria-modal="true" aria-labelledby="profile-sq-title">
                    <div class="view-header">
                        <h3 class="view-title" id="profile-sq-title">Update Security Questions</h3>
                    </div>
                    <form method="POST" action="Profile.php" class="profile-edit-form" id="profile-sq-form" data-fetch-submit="1" novalidate>
                        <input type="hidden" name="action" value="update_security_questions">

                        <?php if ($sqError !== ''): ?>
                        <div class="notice-error" id="sq-notice-error"><?php echo htmlspecialchars($sqError); ?></div>
                        <?php endif; ?>

                        <div class="view-body">
                            <div class="sq-update-layout">
                                <div class="sq-update-form">
                                    <div class="sq-pair">
                                        <label class="view-label" for="sq_q1">Security Question 1</label>
                                        <select class="view-input" id="sq_q1" name="q1" required>
                                            <?php echo renderSecurityQuestionOptions($sqQ1); ?>
                                        </select>
                                        <label class="view-label" for="sq_a1">Answer</label>
                                        <div class="password-wrapper">
                                            <input type="password" class="view-input" id="sq_a1" name="a1" maxlength="50" placeholder="Enter your answer" autocomplete="off" required>
                                            <button type="button" class="eye-btn" data-target="sq_a1" aria-label="Show answer 1">
                                                <svg class="eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                                <svg class="eye-closed" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"></path><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="sq-pair">
                                        <label class="view-label" for="sq_q2">Security Question 2</label>
                                        <select class="view-input" id="sq_q2" name="q2" required>
                                            <?php echo renderSecurityQuestionOptions($sqQ2); ?>
                                        </select>
                                        <label class="view-label" for="sq_a2">Answer</label>
                                        <div class="password-wrapper">
                                            <input type="password" class="view-input" id="sq_a2" name="a2" maxlength="50" placeholder="Enter your answer" autocomplete="off" required>
                                            <button type="button" class="eye-btn" data-target="sq_a2" aria-label="Show answer 2">
                                                <svg class="eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                                <svg class="eye-closed" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"></path><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="sq-pair">
                                        <label class="view-label" for="sq_q3">Security Question 3</label>
                                        <select class="view-input" id="sq_q3" name="q3" required>
                                            <?php echo renderSecurityQuestionOptions($sqQ3); ?>
                                        </select>
                                        <label class="view-label" for="sq_a3">Answer</label>
                                        <div class="password-wrapper">
                                            <input type="password" class="view-input" id="sq_a3" name="a3" maxlength="50" placeholder="Enter your answer" autocomplete="off" required>
                                            <button type="button" class="eye-btn" data-target="sq_a3" aria-label="Show answer 3">
                                                <svg class="eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                                <svg class="eye-closed" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"></path><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                <aside class="sq-why-panel">
                                    <div class="sq-why-header">
                                        <div class="sq-why-icon">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                                            </svg>
                                        </div>
                                        <div class="sq-why-header-text">
                                            <h4>Why do we need this?</h4>
                                            <p>Your answers keep your account safe and recoverable.</p>
                                        </div>
                                    </div>
                                    <ul class="sq-why-list">
                                        <li>
                                            <span class="sq-why-item-icon icon-green">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
                                            </span>
                                            <div class="sq-why-item-text">
                                                <h4>Account Recovery</h4>
                                                <p>Verify your identity if you ever forget your password.</p>
                                            </div>
                                        </li>
                                        <li>
                                            <span class="sq-why-item-icon icon-blue">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"></path><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
                                            </span>
                                            <div class="sq-why-item-text">
                                                <h4>Keep It Private</h4>
                                                <p>Pick answers only you would know and avoid guessable details.</p>
                                            </div>
                                        </li>
                                        <li>
                                            <span class="sq-why-item-icon icon-teal">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                                            </span>
                                            <div class="sq-why-item-text">
                                                <h4>Fully Encrypted</h4>
                                                <p>Your answers are hashed and stored securely — never shown to anyone.</p>
                                            </div>
                                        </li>
                                    </ul>
                                    <div class="sq-why-note">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                                        <span>Choose answers you'll remember. You'll need them to regain access to your account.</span>
                                    </div>
                                </aside>
                            </div>
                        </div>
                        <div class="confirm-actions">
                            <button type="button" class="confirm-btn confirm-cancel" id="cancel-profile-sq" onclick="closeSecurityQuestionsModal();">Cancel</button>
                            <button type="button" class="confirm-btn confirm-approve" id="save-profile-sq">Update</button>
                        </div>
                    </form>
                </div>
    </div>

    <script src="../../javascript/shared_password_confirm.js?v=7"></script>
    <script type="application/json" id="school-catalog"><?php echo json_encode(attendanceSchoolCatalog(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?></script>
    <script src="../../javascript/User/Profile.js?v=1.4"></script>
</body>
</html>