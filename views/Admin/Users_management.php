<?php 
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
$newAccountCredentials = $_SESSION['new_account_credentials'] ?? null;
unset($_SESSION['new_account_credentials']);
if (!is_array($newAccountCredentials)
    || empty($newAccountCredentials['username'])
    || empty($newAccountCredentials['password'])
    || !in_array($newAccountCredentials['role'] ?? '', ['Admin', 'SuperAdmin'], true)) {
    $newAccountCredentials = null;
} else {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
}
$roleMap = ['SuperAdmin' => 'Super Admin', 'Admin' => 'Admin', 'User' => 'Student', 'Student' => 'Student'];
$roleLabel = $roleMap[$authRole ?? 'Admin'] ?? 'Admin';

$firstName = '';
$lastName  = '';
$fullName  = '';
$username  = '';
$email     = '';
$pendingApprovals = 0;
$myDeletePending = 0;
$pendingConcerns = 0;

require_once __DIR__ . '/../../server/db.php';
require_once __DIR__ . '/../../server/user_edit_validation.php';
require_once __DIR__ . '/../../server/delete_request_evidence.php';
$orgAdminScope = ($connect && function_exists('attendanceAdminScopeForSession')) ? attendanceAdminScopeForSession($connect) : null;
$adminPrivileges = $connect ? getAdminPrivileges($connect, $userId) : getDefaultAdminPrivileges();
$canEditUser = !empty($adminPrivileges['can_edit_user']);
$canRequestDeletion = !empty($adminPrivileges['can_request_deletion']);
$canBlockUser = !empty($adminPrivileges['can_block_user']);

/* Handle block/unblock/delete POST */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $targetUserId = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
    if ($action === 'edit' && isset($_POST['edit_id'])) {
        $targetUserId = (int)$_POST['edit_id'];
    }

    if ($action === 'resend_setup' && $targetUserId > 0 && $connect) {
        if ($orgAdminScope && !attendanceAdminUserInScope($connect, $targetUserId)) {
            header('Location: Users_management.php?unauthorized=scope');
            exit();
        }
        $invite = sendAccountSetupInvite($connect, $targetUserId, false);
        header('Location: Users_management.php?setup=' . (!empty($invite['sent']) ? 'sent' : (($invite['reason'] ?? '') === 'not_needed' ? 'not_needed' : 'failed')));
        exit();
    }

    if (($action === 'block' || $action === 'unblock') && !$canBlockUser) {
        header('Location: Users_management.php?unauthorized=privilege');
        exit();
    }
    if ($action === 'delete' && !$canRequestDeletion) {
        header('Location: Users_management.php?unauthorized=privilege');
        exit();
    }

    $targetName = '';
    $targetUsername = '';
    $targetRole = '';
    $targetAccountRow = [];
    if ($targetUserId > 0 && $connect) {
        $st = mysqli_prepare($connect, "SELECT u.username, u.first_name, u.last_name, u.role, u.is_blocked, u.is_superadmin_active,
                CASE WHEN usq.user_id IS NULL THEN 0 ELSE 1 END AS has_security_questions,
                CASE WHEN ll.user_id IS NULL THEN 0 ELSE 1 END AS has_logged_in
            FROM users u
            LEFT JOIN user_security_questions usq ON usq.user_id = u.id
            LEFT JOIN (SELECT DISTINCT user_id FROM login_logs WHERE login_status = 'Success') ll ON ll.user_id = u.id
            WHERE u.id = ? LIMIT 1");
        if ($st) {
            mysqli_stmt_bind_param($st, 'i', $targetUserId);
            mysqli_stmt_execute($st);
            $rr = mysqli_stmt_get_result($st);
            if ($rr && $tr = mysqli_fetch_assoc($rr)) {
                $targetAccountRow = $tr;
                $targetUsername = $tr['username'] ?? '';
                $targetName = trim(($tr['first_name'] ?? '') . ' ' . ($tr['last_name'] ?? ''));
                $targetRole = $tr['role'] ?? '';
            }
            mysqli_stmt_close($st);
        }
    }

    if (in_array($action, ['edit', 'block'], true)
        && $targetAccountRow && userManagementIsStaging($targetAccountRow)) {
        header('Location: Users_management.php?staging_action=denied');
        exit();
    }

    if (($action === 'block' || $action === 'unblock' || $action === 'delete' || $action === 'edit') && $targetRole === 'SuperAdmin') {
        header('Location: Users_management.php?unauthorized=privilege');
        exit();
    }
    if (in_array($action, ['block', 'unblock', 'delete'], true) && $targetUserId === $userId) {
        header('Location: Users_management.php?unauthorized=self');
        exit();
    }
    if ($orgAdminScope && in_array($action, ['block', 'unblock', 'delete', 'edit'], true) && !attendanceAdminUserInScope($connect, $targetUserId)) {
        header('Location: Users_management.php?unauthorized=scope');
        exit();
    }

    if (($action === 'block' || $action === 'unblock') && $targetUserId > 0 && $connect) {
        $newBlocked = ($action === 'block') ? 1 : 0;
        $stmt = mysqli_prepare($connect, "UPDATE users SET is_blocked = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, 'ii', $newBlocked, $targetUserId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $actorName = $_SESSION['auth_username'] ?? '';
        $actorRole = $_SESSION['auth_role'] ?? 'Admin';
        $label = ($action === 'block') ? 'blocked' : 'unblocked';
        logActivity($connect, $userId, $actorName, $actorRole, 'Account', ucfirst($label) . ' account ' . ($targetName !== '' ? $targetName : '@' . $targetUsername), 'Success');
        header('Location: Users_management.php?blocked=' . $action);
        exit();
    }
    if ($action === 'delete' && $targetUserId > 0 && $connect) {
        $insLabel = ($targetName !== '' ? $targetName : '@' . $targetUsername);
        $reqReason = trim(isset($_POST['reason']) ? (string)$_POST['reason'] : '');
        if (deletionReasonError($reqReason) !== null) {
            header('Location: Users_management.php?requested=reason');
            exit();
        }
        if (deletionEvidenceError($_FILES['proof'] ?? null, $reqReason) !== null) {
            header('Location: Users_management.php?requested=proof');
            exit();
        }
        $stmt = mysqli_prepare($connect, "INSERT INTO delete_requests (requested_by, requested_by_username, target_type, target_id, target_label, reason, status) VALUES (?, ?, 'account', ?, ?, ?, 'Pending')");
        $okReq = false;
        $requestId = 0;
        if ($stmt) {
            $reqBy = $_SESSION['auth_username'] ?? '';
            mysqli_stmt_bind_param($stmt, 'isiss', $userId, $reqBy, $targetUserId, $insLabel, $reqReason);
            $okReq = mysqli_stmt_execute($stmt);
            if ($okReq) $requestId = (int)mysqli_insert_id($connect);
            mysqli_stmt_close($stmt);
            $okReq = completeDeletionRequestWithEvidence($connect, $okReq, $_FILES['proof']);
        }
        $actorName = $_SESSION['auth_username'] ?? '';
        $actorRole = $_SESSION['auth_role'] ?? 'Admin';
        logActivity($connect, $userId, $actorName, $actorRole, 'Account', ($okReq ? 'Submitted delete request #' . $requestId . ' for account ' : 'Failed to submit delete request for account ') . $insLabel, $okReq ? 'Success' : 'Failed');
        header('Location: Users_management.php?requested=' . ($okReq ? 'success' : 'error'));
        exit();
    }
    if ($action === 'edit' && $canEditUser && $targetUserId > 0 && $connect) {
        $editUserId = trim($_POST['edit_userid'] ?? '');
        $editRole = trim($_POST['edit_role'] ?? '');
        $editUsername = trim($_POST['edit_username'] ?? '');
        $editFirstName = trim($_POST['edit_first_name'] ?? '');
        $editMiddleName = trim($_POST['edit_middle_name'] ?? '');
        $editLastName = trim($_POST['edit_last_name'] ?? '');
        $editExtName = trim($_POST['edit_extension_name'] ?? '');
        $editSex = $_POST['edit_sex'] ?? '';
        $editDob = $_POST['edit_dob'] ?: null;
        $editEmail = trim($_POST['edit_email'] ?? '');
        $editStreet = trim($_POST['edit_street'] ?? '');
        $editBarangay = trim($_POST['edit_barangay'] ?? '');
        $editCity = trim($_POST['edit_city'] ?? '');
        $editProvince = trim($_POST['edit_province'] ?? '');
        $editZip = trim($_POST['edit_zip'] ?? '');

        $editValidationError = validateManagedUserEdit($connect, $targetUserId, $_POST, false);
        if ($editValidationError !== '') {
            $_SESSION['edit_validation_error'] = $editValidationError;
            header('Location: Users_management.php?updated=validation');
            exit();
        }
        if ($editRole === 'SuperAdmin') {
            header('Location: Users_management.php?unauthorized=privilege');
            exit();
        }
        if ($orgAdminScope || ($editRole !== 'Admin' && $editRole !== 'User')) {
            $editRole = 'User';
        }
        $age = null;
        if ($editDob) {
            $dobDate = new DateTime($editDob);
            $age = $dobDate->diff(new DateTime())->y;
        }
        $stmt = mysqli_prepare($connect, "UPDATE users SET user_id=?, role=?, username=?, first_name=?, middle_name=?, last_name=?, extension_name=?, sex=NULLIF(?, ''), date_of_birth=?, age=?, email=? WHERE id=?");
        mysqli_stmt_bind_param($stmt, 'sssssssssssi', $editUserId, $editRole, $editUsername, $editFirstName, $editMiddleName, $editLastName, $editExtName, $editSex, $editDob, $age, $editEmail, $targetUserId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $hasAddress = false;
        $chk = mysqli_prepare($connect, "SELECT 1 FROM user_addresses WHERE user_id=? LIMIT 1");
        mysqli_stmt_bind_param($chk, 'i', $targetUserId);
        mysqli_stmt_execute($chk);
        $chkRes = mysqli_stmt_get_result($chk);
        $hasAddress = mysqli_num_rows($chkRes) > 0;
        mysqli_stmt_close($chk);

        if ($hasAddress) {
            $stmt2 = mysqli_prepare($connect, "UPDATE user_addresses SET street=?, barangay=?, city_municipality=?, province=?, zip_code=? WHERE user_id=?");
            mysqli_stmt_bind_param($stmt2, 'sssssi', $editStreet, $editBarangay, $editCity, $editProvince, $editZip, $targetUserId);
            mysqli_stmt_execute($stmt2);
            mysqli_stmt_close($stmt2);
        } else {
            $stmt2 = mysqli_prepare($connect, "INSERT INTO user_addresses (user_id, street, barangay, city_municipality, province, zip_code) VALUES (?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt2, 'isssss', $targetUserId, $editStreet, $editBarangay, $editCity, $editProvince, $editZip);
            mysqli_stmt_execute($stmt2);
            mysqli_stmt_close($stmt2);
        }

        $actorName = $_SESSION['auth_username'] ?? '';
        $actorRole = $_SESSION['auth_role'] ?? 'Admin';
        logActivity($connect, $userId, $actorName, $actorRole, 'Account', 'Updated account information for ' . $editFirstName . ' ' . $editLastName, 'Success');
        header('Location: Users_management.php?updated=success');
        exit();
    }
}

$users = [];
$stats = [
    'total' => 0,
    'admins' => 0,
    'users' => 0,
];
$counts = [
    'all' => 0,
    'Admin' => 0,
    'User' => 0,
    'staging' => 0,
];

if ($connect) {
    $sql = "SELECT first_name, last_name, username, email FROM users WHERE id = ? LIMIT 1";
    if ($stmt = mysqli_prepare($connect, $sql)) {
        mysqli_stmt_bind_param($stmt, 'i', $userId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if ($res && $row = mysqli_fetch_assoc($res)) {
            $firstName = $row['first_name'];
            $lastName  = $row['last_name'];
            $fullName  = trim($firstName . ' ' . $lastName);
            $username  = $row['username'];
            $email     = $row['email'];
        }
        mysqli_stmt_close($stmt);
    }

    /* Campus admins see every approved account. Organization admins see only students in their scope. */
    $studentScopeSql = $orgAdminScope ? attendanceAdminStudentScopeSql($connect, 'u', 'usi') : '';
    $res = mysqli_query($connect, "SELECT u.id, u.user_id, u.must_change_password, u.setup_required, u.first_name, u.middle_name, u.last_name, u.extension_name, u.date_of_birth, u.age, u.sex, u.username, u.email, u.role, u.is_active, u.is_blocked, u.created_at, u.updated_at, u.approval_status, usi.rfid_uid, usi.college, usi.program, ua.street, ua.barangay, ua.city_municipality, ua.province, ua.country, ua.zip_code, usq.created_at AS security_created, usq.updated_at AS security_updated, CASE WHEN usq.user_id IS NULL THEN 0 ELSE 1 END AS has_security_questions, CASE WHEN ll.user_id IS NULL THEN 0 ELSE 1 END AS has_logged_in FROM users u LEFT JOIN user_security_questions usq ON usq.user_id = u.id LEFT JOIN user_addresses ua ON ua.user_id = u.id LEFT JOIN user_school_info usi ON usi.user_id = u.id LEFT JOIN (SELECT DISTINCT user_id FROM login_logs WHERE login_status = 'Success') ll ON ll.user_id = u.id WHERE u.approval_status = 'Approved' AND u.role <> 'SuperAdmin'" . $studentScopeSql . " ORDER BY u.user_id ASC, u.id ASC");
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $row['needs_setup_link_to_login'] = $row['role'] === 'Admin' && userNeedsSetupLinkToLogin($connect, (int)$row['id']);
            $users[] = $row;
        }
    }

    /* Role breakdown (approved only) */
    $q = mysqli_query($connect, "SELECT role, COUNT(*) AS c FROM users WHERE approval_status = 'Approved' AND role <> 'SuperAdmin' GROUP BY role");
    if ($q) {
        while ($r = mysqli_fetch_assoc($q)) {
            if ($r['role'] === 'Admin') $stats['admins'] = (int)$r['c'];
            else $stats['users'] += (int)$r['c'];
        }
    }
    $stats['total'] = count($users);

    $counts = [
        'all' => 0,
        'Admin' => 0,
        'User' => 0,
        'staging' => 0,
    ];
    foreach ($users as $u) {
        $statusLabel = userManagementStatus($u)['label'] ?? '';
        $isStaging = ($statusLabel === 'Awaiting First Login' || $statusLabel === 'Incomplete');
        if ($isStaging) {
            $counts['staging']++;
            continue;
        }
        $counts['all']++;
        $role = $u['role'] === 'Student' ? 'User' : $u['role'];
        if (isset($counts[$role])) {
            $counts[$role]++;
        }
    }

    $stats['total'] = $counts['all'];
    $stats['admins'] = $counts['Admin'];
    $stats['users'] = $counts['User'];

    $pQ = mysqli_query($connect, "SELECT COUNT(*) AS c FROM users WHERE approval_status = 'Pending'");
    if ($pQ && $pR = mysqli_fetch_assoc($pQ)) {
        $pendingApprovals = (int)$pR['c'];
    }

    $dR = mysqli_query($connect, "SELECT COUNT(*) AS c FROM delete_requests WHERE requested_by = " . (int)$userId . " AND status = 'Pending'");
    if ($dR && $dRow = mysqli_fetch_assoc($dR)) {
        $myDeletePending = (int)$dRow['c'];
    }

    require_once __DIR__ . '/../../server/attendance_concerns.php';
    $pendingConcerns = countPendingAttendanceConcerns($connect);

    mysqli_close($connect);
}

$displayName = $fullName !== '' ? htmlspecialchars($fullName) : 'Admin';
$initial     = strtoupper(substr(trim($firstName !== '' ? $firstName : 'S'), 0, 1));

function roleClass($role) {
    if ($role === 'SuperAdmin') return 'pill-purple';
    if ($role === 'Admin') return 'pill-blue';
    return 'pill-green';
}

function roleTextClass($role) {
    if ($role === 'SuperAdmin') return 'role-text-purple';
    if ($role === 'Admin') return 'role-text-blue';
    return 'role-text-green';
}

function fullName($u) {
    return trim($u['first_name']
        . (($u['middle_name'] ?? '') !== '' && $u['middle_name'] !== null ? ' ' . $u['middle_name'] : '')
        . ' ' . $u['last_name']
        . (($u['extension_name'] ?? '') !== '' && $u['extension_name'] !== null ? ' ' . $u['extension_name'] : ''));
}

function initialOf($u) {
    return strtoupper(substr(trim($u['first_name']), 0, 1));
}

function statusClass($active) {
    return ((int)$active === 1) ? 'pill-green' : 'pill-red';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users Management | UiAttend</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../css/Admin/Users_management.css?v=8.11">
    <link rel="stylesheet" href="../../css/shared/deletion_proof.css?v=1.5">
    <link rel="stylesheet" href="../../css/shared/row-menu.css?v=1.0">
    <link rel="stylesheet" href="../../css/shared/temporary_credentials.css?v=1">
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
            <?php include __DIR__ . '/_sidebar_nav.php'; ?>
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
                    <a href="MyPrivileges.php" class="account-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                        </svg>
                        My Privileges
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
                <h3 class="topbar-title">Users Management</h3>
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

            <?php if (isset($_GET['staging_action'])): ?>
            <div class="toast-success toast-error" id="toastStagingAction" role="alert">
                <div class="toast-content">
                    <strong>Action not available</strong>
                    <span>Finish account setup before editing or blocking this account.</span>
                </div>
                <button type="button" class="toast-close" onclick="document.getElementById('toastStagingAction').style.display='none'" aria-label="Close">&times;</button>
            </div>
            <?php endif; ?>

            <?php if (isset($_GET['blocked'])): ?>
            <div class="toast-success" id="toastBlocked">
                <div class="toast-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                </div>
                <div class="toast-content">
                    <strong>User <?php echo $_GET['blocked'] === 'block' ? 'blocked' : 'unblocked'; ?> successfully</strong>
                    <span>The user account has been <?php echo $_GET['blocked'] === 'block' ? 'blocked' : 'unblocked'; ?>.</span>
                </div>
                <button type="button" class="toast-close" onclick="document.getElementById('toastBlocked').style.display='none'" aria-label="Close">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>
            <?php endif; ?>

            <?php if (isset($_GET['requested']) && $_GET['requested'] === 'success'): ?>
            <div class="toast-success" id="toastDeleted">
                <div class="toast-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                </div>
                <div class="toast-content">
                    <strong>Deletion request sent</strong>
                    <span>The account deletion now awaits Super Admin approval.</span>
                </div>
                <button type="button" class="toast-close" onclick="document.getElementById('toastDeleted').style.display='none'" aria-label="Close">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>
            <?php endif; ?>

            <?php if (isset($_GET['requested']) && $_GET['requested'] !== 'success'): ?>
            <div class="toast-success toast-error" id="toastRequestError" role="alert">
                <div class="toast-content">
                    <strong>Deletion request was not sent</strong>
                    <span><?php echo $_GET['requested'] === 'reason' ? 'Explain the reason in at least 20 characters and three words.' : ($_GET['requested'] === 'proof' ? 'Attach a PDF, JPEG, or PNG proof file no larger than 5 MB.' : 'Please try again.'); ?></span>
                </div>
            </div>
            <?php endif; ?>

            <?php if (isset($_GET['added']) && $_GET['added'] === 'success'): ?>
            <div class="toast-success" id="toastSuccess">
                <div class="toast-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                </div>
                <div class="toast-content">
                    <strong>User added successfully</strong>
                    <span>A one-time activation link was emailed. They will verify OTP, create a password, then finish profile and security setup.</span>
                </div>
                <button type="button" class="toast-close" onclick="document.getElementById('toastSuccess').style.display='none'" aria-label="Close">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>
            <?php endif; ?>

            <?php if (isset($_GET['added']) && $_GET['added'] === 'credentials_emailed'): ?>
            <div class="toast-success" id="toastCredentialsEmailed">
                <div class="toast-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                </div>
                <div class="toast-content">
                    <strong>Credential email accepted for delivery</strong>
                    <span>The mail server accepted the User ID, username, temporary password, and login link. Inbox delivery is not confirmed; check spam or quarantine if it does not arrive.</span>
                </div>
                <button type="button" class="toast-close" onclick="document.getElementById('toastCredentialsEmailed').style.display='none'" aria-label="Close">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>
            <?php endif; ?>

            <?php if (isset($_GET['setup'])): ?>
            <div class="toast-success<?php echo $_GET['setup'] === 'sent' ? '' : ' toast-error'; ?>" id="toastSetup">
                <div class="toast-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                </div>
                <div class="toast-content">
                    <strong><?php echo $_GET['setup'] === 'sent' ? 'Setup link sent' : 'Setup link not sent'; ?></strong>
                    <span><?php echo $_GET['setup'] === 'sent' ? 'A new one-time activation link was emailed. It expires in 15 minutes and becomes invalid after setup is complete.' : ($_GET['setup'] === 'not_needed' ? 'This account already has a password, so it does not need a setup link. Ask the user to sign in, or use Reset Password.' : 'The setup email could not be sent. Try again in a moment.'); ?></span>
                </div>
                <button type="button" class="toast-close" onclick="document.getElementById('toastSetup').style.display='none'" aria-label="Close">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>
            <?php endif; ?>


            <?php if (isset($_GET['setup_mail']) && $_GET['setup_mail'] === 'failed'): ?>
            <div class="toast-success toast-error" id="toastSetupMail">
                <div class="toast-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
                </div>
                <div class="toast-content">
                    <strong>Account created, email not sent</strong>
                    <span>Ask a Super Admin to resend the setup link so the account holder can create a password.</span>
                </div>
                <button type="button" class="toast-close" onclick="document.getElementById('toastSetupMail').style.display='none'" aria-label="Close">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>
            <?php endif; ?>

            <?php if (isset($_GET['updated']) && $_GET['updated'] === 'success'): ?>
            <div class="toast-success" id="toastUpdated">
                <div class="toast-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                </div>
                <div class="toast-content">
                    <strong>Information updated successfully</strong>
                    <span>The user information has been saved.</span>
                </div>
                <button type="button" class="toast-close" onclick="document.getElementById('toastUpdated').style.display='none'" aria-label="Close">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>
            <?php elseif (isset($_GET['updated']) && $_GET['updated'] === 'validation'): ?>
            <div class="toast-success toast-error" id="toastUpdated">
                <div class="toast-content">
                    <strong>Information not updated</strong>
                    <span><?php echo htmlspecialchars((string)($_SESSION['edit_validation_error'] ?? 'Please check the changed fields.'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); unset($_SESSION['edit_validation_error']); ?></span>
                </div>
                <button type="button" class="toast-close" onclick="document.getElementById('toastUpdated').style.display='none'" aria-label="Close">&times;</button>
            </div>
            <?php elseif (isset($_GET['updated']) && ($_GET['updated'] === 'rfid' || $_GET['updated'] === 'rfid_taken' || $_GET['updated'] === 'rfid_not_scanned')): ?>
            <div class="toast-success toast-error" id="toastUpdated">
                <div class="toast-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </div>
                <div class="toast-content">
                    <strong>RFID UID was not saved</strong>
                    <span><?php echo $_GET['updated'] === 'rfid_taken' ? 'That RFID UID is already registered to another user.' : ($_GET['updated'] === 'rfid_not_scanned' ? 'Scan this card on the reader first. Enrollment only accepts a UID from Scanned UID.' : 'RFID UID must be 8–20 letters or numbers, with no spaces.'); ?></span>
                </div>
                <button type="button" class="toast-close" onclick="document.getElementById('toastUpdated').style.display='none'" aria-label="Close">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>
            <?php endif; ?>

            <?php if (isset($_GET['unauthorized']) && in_array($_GET['unauthorized'], ['privilege', 'scope', 'self'], true)): ?>
            <div class="toast-success toast-error" id="toastPrivilegeDenied">
                <div class="toast-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </div>
                <div class="toast-content">
                    <strong>Action not allowed</strong>
                    <span><?php echo $_GET['unauthorized'] === 'self' ? 'You cannot block or request deletion of your own account.' : 'Your account does not have permission to perform that action.'; ?></span>
                </div>
                <button type="button" class="toast-close" onclick="document.getElementById('toastPrivilegeDenied').style.display='none'" aria-label="Close">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>
            <?php endif; ?>

            <!-- Welcome -->
            <section class="welcome-section">
                <div class="welcome-left">
                    <span class="welcome-badge">MANAGEMENT</span>
                    <h2 class="welcome-heading">
                        All <span class="gradient-text">Users</span>
                    </h2>
                    <p class="welcome-subtitle">
                        <?php echo $orgAdminScope
                            ? 'View approved students and other Admins. You can manage student accounts.'
                            : 'Registered Admin and Student accounts you can manage from this portal.'; ?>
                    </p>
                </div>
            </section>

            <!-- Stats -->
            <section class="stats-grid stats-grid-3">
                <div class="stat-card">
                    <div class="stat-icon icon-blue">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                        </svg>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value" id="stat-total"><?php echo $stats['total']; ?></span>
                        <span class="stat-label">Total Users</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon icon-teal">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value" id="stat-admins"><?php echo $stats['admins']; ?></span>
                        <span class="stat-label">Admins</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon icon-green">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                        </svg>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value" id="stat-users"><?php echo $stats['users']; ?></span>
                        <span class="stat-label">Students</span>
                    </div>
                </div>
            </section>

            <!-- Users table -->
            <section class="dash-grid">
                <div class="dash-card span-12">
                    <div class="dash-card-head">
                        <div>
                            <h3 id="users-list-title">Users Accounts</h3>
                            <p id="users-list-subtitle">Complete list of Admin and Student accounts.</p>
                        </div>
                        <button type="button" class="filter-tab staging-tab" id="staging-tab" data-filter-view="staging" aria-pressed="false" title="Accounts awaiting first login or with incomplete data">
                            <span class="staging-tab-label">Staging</span>
                            <span class="filter-count" data-count-view="staging"><?php echo (int)($counts['staging'] ?? 0); ?></span>
                        </button>
                    </div>

                    <div class="users-toolbar">
                        <div class="users-toolbar-filters">
                            <label class="role-filter" for="role-filter">
                                <select id="role-filter" class="role-filter-select" aria-label="Filter accounts by role">
                                    <option value="All" data-role-label="All" selected>All (<?php echo (int)$counts['all']; ?>)</option>
                                    <option value="Admin" data-role-label="Admin">Admin (<?php echo (int)$counts['Admin']; ?>)</option>
                                    <option value="User" data-role-label="Students">Students (<?php echo (int)$counts['User']; ?>)</option>
                                </select>
                            </label>
                            <label class="role-filter" for="status-filter">
                                <select id="status-filter" class="role-filter-select status-filter-select" aria-label="Filter accounts by status">
                                    <option value="All" data-status-label="All Statuses" selected>All Statuses</option>
                                    <option value="Active" data-status-label="Active" data-status-mode="registered">Active</option>
                                    <option value="Inactive" data-status-label="Inactive" data-status-mode="registered">Inactive</option>
                                    <option value="Blocked" data-status-label="Blocked" data-status-mode="registered">Blocked</option>
                                    <option value="Awaiting First Login" data-status-label="Awaiting First Login" data-status-mode="staging">Awaiting First Login</option>
                                    <option value="Incomplete" data-status-label="Incomplete" data-status-mode="staging">Incomplete</option>
                                </select>
                            </label>
                        </div>

                        <div class="user-search">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                            <input type="search" readonly onpointerdown="this.readOnly=false" onkeydown="this.readOnly=false" id="user-id-search" placeholder="Search name or User ID" aria-label="Search users by name, ID, username, or email" autocomplete="off" spellcheck="false" autocapitalize="off">
                        </div>
                    </div>

                    <div class="table-wrap">
                        <table class="dash-table users-table">
                            <thead>
                                <tr>
                                    <th>User ID</th>
                                    <th>User</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                    <th>Registered</th>
                                    <th class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($users)): ?>
                                    <tr>
                                        <td colspan="7" class="empty-state">No registered users yet.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($users as $u): ?>
                                        <?php $acctStatus = userManagementStatus($u); $isStaging = userManagementIsStaging($u); ?>
                                        <tr data-id="<?php echo (int)$u['id']; ?>" data-role="<?php echo htmlspecialchars($u['role']); ?>" data-user-id="<?php echo htmlspecialchars($u['user_id']); ?>" data-blocked="<?php echo (int)($u['is_blocked'] ?? 0); ?>" data-first-name="<?php echo htmlspecialchars($u['first_name']); ?>" data-middle-name="<?php echo htmlspecialchars($u['middle_name'] ?? ''); ?>" data-last-name="<?php echo htmlspecialchars($u['last_name']); ?>" data-extension-name="<?php echo htmlspecialchars($u['extension_name'] ?? ''); ?>" data-sex="<?php echo htmlspecialchars($u['sex'] ?? ''); ?>" data-dob="<?php echo htmlspecialchars($u['date_of_birth'] ?? ''); ?>" data-age="<?php echo htmlspecialchars($u['age'] ?? ''); ?>" data-email="<?php echo htmlspecialchars($u['email']); ?>" data-username="<?php echo htmlspecialchars($u['username']); ?>" data-street="<?php echo htmlspecialchars($u['street'] ?? ''); ?>" data-barangay="<?php echo htmlspecialchars($u['barangay'] ?? ''); ?>" data-city="<?php echo htmlspecialchars($u['city_municipality'] ?? ''); ?>" data-province="<?php echo htmlspecialchars($u['province'] ?? ''); ?>" data-country="<?php echo htmlspecialchars($u['country'] ?? ''); ?>" data-zip="<?php echo htmlspecialchars($u['zip_code'] ?? ''); ?>" data-approval="<?php echo htmlspecialchars($u['approval_status'] ?? ''); ?>" data-active="<?php echo (int)($u['is_active'] ?? 1); ?>" data-created="<?php echo htmlspecialchars($u['created_at']); ?>" data-updated="<?php echo htmlspecialchars($u['updated_at'] ?? ''); ?>" data-security-has="<?php echo (int)($u['has_security_questions'] ?? 0); ?>" data-security-updated="<?php echo htmlspecialchars($u['security_updated'] ?? ''); ?>" data-security-created="<?php echo htmlspecialchars($u['security_created'] ?? ''); ?>" data-logged-in="<?php echo (int)($u['has_logged_in'] ?? 0); ?>" data-account-status="<?php echo htmlspecialchars($acctStatus['label']); ?>" data-account-status-badge="<?php echo htmlspecialchars($acctStatus['badge']); ?>">
                                            <td><?php echo htmlspecialchars($u['user_id']); ?></td>
                                            <td>
                                                <div class="user-cell">
                                                    <span class="user-avatar-sm"><?php echo htmlspecialchars(initialOf($u)); ?></span>
                                                    <div class="user-meta">
                                                        <span class="user-name"><?php echo htmlspecialchars(fullName($u)); ?></span>
                                                        <span class="user-username">@<?php echo htmlspecialchars($u['username']); ?></span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td><?php echo htmlspecialchars($u['email']); ?></td>
                                            <td><span class="role-text <?php echo roleTextClass($u['role']); ?>"><?php echo in_array($u['role'], ['User', 'Student'], true) ? 'Student' : htmlspecialchars($u['role']); ?></span></td>
                                            <td>
                                                <div class="status-cell">
                                                    <span class="status-pill <?php echo htmlspecialchars($acctStatus['pill']); ?>"><?php echo htmlspecialchars($acctStatus['label']); ?></span>
                                                </div>
                                            </td>
                                            <td><?php echo date('M j, Y', strtotime($u['created_at'])); ?></td>
                                            <td class="text-center">
                                                <div class="row-actions">
                                                    <?php if ($u['role'] !== 'SuperAdmin'): ?>
                                                    <div class="row-menu">
                                                        <button type="button" class="row-btn btn-menu" title="Actions" aria-label="Actions" aria-haspopup="true" aria-expanded="false">
                                                            <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="2"></circle><circle cx="12" cy="12" r="2"></circle><circle cx="12" cy="19" r="2"></circle></svg>
                                                        </button>
                                                        <div class="row-menu-drawer" role="menu" aria-hidden="true">
                                                            <button type="button" class="row-menu-item" role="menuitem" onclick="openViewModal(getMenuRow(this))">
                                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                                                View
                                                            </button>
                                                            <?php if (!$orgAdminScope || $u['role'] !== 'Admin'): ?>
                                                            <?php if (!$isStaging): ?>
                                                            <button type="button" class="row-menu-item" role="menuitem" title="<?php echo $canEditUser ? 'Edit' : 'Privilege required: Edit User Information'; ?>" aria-label="Edit user" <?php echo $canEditUser ? 'onclick="openEditModal(getMenuRow(this))"' : 'disabled'; ?>>
                                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 1 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>
                                                                Edit
                                                            </button>
                                                            <?php endif; ?>
                                                            <?php if ((int)($u['must_change_password'] ?? 0) === 1 && (int)($u['setup_required'] ?? 0) === 1): // only accounts still waiting to create a password ?>
                                                            <button type="button" class="row-menu-item" role="menuitem" onclick="document.getElementById('resend-setup-user-id').value='<?php echo (int)$u['id']; ?>'; document.getElementById('resend-setup-form').submit();">
                                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 2L11 13"></path><path d="M22 2l-7 20-4-9-9-4 20-7z"></path></svg>
                                                                Resend setup link
                                                            </button>
                                                            <?php endif; ?>
                                                            <?php if ((int)$u['id'] !== $userId): ?>
                                                            <?php if ((int)($u['is_blocked'] ?? 0) === 0 && !$isStaging): ?>
                                                            <button type="button" class="row-menu-item" role="menuitem" title="<?php echo $canBlockUser ? 'Block' : 'Privilege required: Block or Unblock User'; ?>" aria-label="Block user" <?php echo $canBlockUser ? "onclick=\"openBlockModal(" . (int)$u['id'] . ", '" . htmlspecialchars(addslashes(fullName($u))) . "', '" . htmlspecialchars(addslashes($u['username'])) . "')\"" : 'disabled'; ?>>
                                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                                                                Block
                                                            </button>
                                                            <?php elseif ((int)($u['is_blocked'] ?? 0) === 1): ?>
                                                            <button type="button" class="row-menu-item" role="menuitem" title="<?php echo $canBlockUser ? 'Unblock' : 'Privilege required: Block or Unblock User'; ?>" aria-label="Unblock user" <?php echo $canBlockUser ? "onclick=\"openUnblockModal(" . (int)$u['id'] . ", '" . htmlspecialchars(addslashes(fullName($u))) . "', '" . htmlspecialchars(addslashes($u['username'])) . "')\"" : 'disabled'; ?>>
                                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 9.9-1"></path></svg>
                                                                Unblock
                                                            </button>
                                                            <?php endif; ?>
                                                            <div class="row-menu-sep" aria-hidden="true"></div>
                                                            <button type="button" class="row-menu-item row-menu-item-danger" role="menuitem" title="<?php echo $canRequestDeletion ? 'Request deletion' : 'Privilege required: Request Deletion'; ?>" aria-label="Request user deletion" <?php echo $canRequestDeletion ? "onclick=\"openDeleteModal(" . (int)$u['id'] . ", '" . htmlspecialchars(addslashes(fullName($u))) . "', '" . htmlspecialchars(addslashes($u['username'])) . "')\"" : 'disabled'; ?>>
                                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6l-2 14a2 2 0 0 1-2 2H9a2 2 0 0 1-2-2L5 6"></path><path d="M10 11v6"></path><path d="M14 11v6"></path><path d="M9 6V4a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2"></path></svg>
                                                                Request Deletion
                                                            </button>
                                                            <?php endif; ?>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <tr id="no-filter-match" style="display:none;">
                                        <td colspan="7" class="empty-state">No users found for this filter.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="pagination" id="users-pagination"></div>
                </div>
            </section>

        </main>

        <footer class="footer">
            &copy; <?php echo date('Y'); ?> UiAttend. All Rights Reserved.
        </footer>
    </div>

    <?php require __DIR__ . '/../shared/temporary_credentials_modal.php'; ?>

    <!-- BLOCK CONFIRM MODAL -->
    <div class="confirm-overlay" id="block-modal" aria-hidden="true">
        <div class="confirm-card" role="dialog" aria-modal="true">
            <div class="confirm-icon reject-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
            </div>
            <h3 class="confirm-title">Block User</h3>
            <p class="confirm-text">Are you sure you want to block <strong id="block-name"></strong> (<span id="block-user"></span>)?</p>
            <div class="confirm-actions">
                <button type="button" class="confirm-btn confirm-cancel" id="block-cancel">Cancel</button>
                <form method="POST" action="Users_management.php" id="block-form" style="display:inline;">
                    <input type="hidden" name="action" value="block">
                    <input type="hidden" name="user_id" id="block-target" value="">
                    <button type="button" class="confirm-btn confirm-reject" onclick="requirePassword('block-form')">Block</button>
                </form>
            </div>
        </div>
    </div>

    <form method="POST" action="Users_management.php" id="resend-setup-form" style="display:none;">
        <input type="hidden" name="action" value="resend_setup">
        <input type="hidden" name="user_id" id="resend-setup-user-id" value="">
    </form>

    <!-- UNBLOCK CONFIRM MODAL -->
    <div class="confirm-overlay" id="unblock-modal" aria-hidden="true">
        <div class="confirm-card" role="dialog" aria-modal="true">
            <div class="confirm-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 9.9-1"></path></svg>
            </div>
            <h3 class="confirm-title">Unblock User</h3>
            <p class="confirm-text">Are you sure you want to unblock <strong id="unblock-name"></strong> (<span id="unblock-user"></span>)?</p>
            <div class="confirm-actions">
                <button type="button" class="confirm-btn confirm-cancel" id="unblock-cancel">Cancel</button>
                <form method="POST" action="Users_management.php" id="unblock-form" style="display:inline;">
                    <input type="hidden" name="action" value="unblock">
                    <input type="hidden" name="user_id" id="unblock-target" value="">
                    <button type="button" class="confirm-btn confirm-ok" onclick="requirePassword('unblock-form')">Unblock</button>
                </form>
            </div>
        </div>
    </div>

    <!-- DELETE CONFIRM MODAL -->
    <div class="confirm-overlay" id="delete-modal" aria-hidden="true">
        <div class="confirm-card" role="dialog" aria-modal="true">
            <div class="confirm-icon reject-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6l-2 14a2 2 0 0 1-2 2H9a2 2 0 0 1-2-2L5 6"></path><path d="M10 11v6"></path><path d="M14 11v6"></path><path d="M9 6V4a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2"></path></svg>
            </div>
            <h3 class="confirm-title">Request Account Deletion</h3>
            <p class="confirm-text">You are about to request deletion of <strong id="delete-name"></strong> (<span id="delete-user"></span>). The Super Admin must approve this before the account is permanently deleted.</p>
            <div class="confirm-actions">
                <button type="button" class="confirm-btn confirm-cancel" id="delete-cancel">Cancel</button>
                <form method="POST" action="Users_management.php" id="delete-form" enctype="multipart/form-data" style="display:inline;">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="user_id" id="delete-target" value="">
                    <input type="hidden" name="reason" id="delete-reason" value="">
                    <button type="button" class="confirm-btn confirm-reject" id="delete-send" onclick="openReasonModal()">Send Request</button>
                </form>
            </div>
        </div>
    </div>

    <!-- DELETION REASON MODAL -->
    <div class="confirm-overlay" id="reason-modal" aria-hidden="true">
        <div class="confirm-card reason-card" role="dialog" aria-modal="true">
            <h3 class="confirm-title">Reason for deletion</h3>
            <p class="confirm-text">Explain why this account should be deleted and attach supporting proof for the Super Admin to review.</p>
            <div class="deletion-reason-field">
                <label class="reason-label" for="reason-input">Reason</label>
                <textarea class="reason-textarea" id="reason-input" data-deletion-reason minlength="20" maxlength="255" placeholder="Describe what is wrong with this account and why it should be removed" required aria-describedby="reason-input-guidance reason-input-error"></textarea>
                <div class="deletion-reason-guidance"><span id="reason-input-guidance">At least 20 characters and 3 words.</span><span class="deletion-reason-count">0 / 255</span></div>
                <p class="deletion-reason-error" id="reason-input-error" role="alert" hidden></p>
            </div>
            <?php $proofInputId = 'delete-proof'; $proofFormId = 'delete-form'; include __DIR__ . '/../shared/deletion_proof_field.php'; ?>
            <div class="confirm-actions">
                <button type="button" class="confirm-btn confirm-cancel" id="reason-cancel">Cancel</button>
                <button type="button" class="confirm-btn confirm-reject" id="reason-confirm" disabled>Submit Request</button>
            </div>
        </div>
    </div>

    <!-- PASSWORD CONFIRM MODAL -->
    <div class="confirm-overlay" id="pwd-modal" aria-hidden="true">
        <div class="confirm-card pwd-card" role="dialog" aria-modal="true">
            <h3 class="confirm-title">Confirm with your password</h3>
            <p class="confirm-text">Enter your password to complete this action.</p>
            <label class="reason-label" for="pwd-input">Your password</label>
            <div class="password-wrapper">
                <input type="password" class="pwd-input" id="pwd-input" placeholder="Enter your password" autocomplete="off">
                <button type="button" class="pwd-toggle" id="pwd-eyeicon" aria-label="Show password" aria-pressed="false">
                    <svg class="pwd-eye-closed" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 3l18 18"></path>
                        <path d="M10.58 10.58A2 2 0 0 0 12 14a2 2 0 0 0 1.42-.58"></path>
                        <path d="M9.88 5.09A9.6 9.6 0 0 1 12 4c5 0 8.5 4.5 10 8a16.6 16.6 0 0 1-3.22 4.36"></path>
                        <path d="M6.61 6.61A16.3 16.3 0 0 0 2 12c1.5 3.5 5 8 10 8a9.7 9.7 0 0 0 4.12-.91"></path>
                    </svg>
                    <svg class="pwd-eye-open" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                    </svg>
                </button>
            </div>
            <p class="pwd-error" id="pwd-error" role="alert"></p>
            <div class="confirm-actions">
                <button type="button" class="confirm-btn confirm-cancel" id="pwd-cancel">Cancel</button>
                <button type="button" class="confirm-btn confirm-reject" id="pwd-confirm">Confirm</button>
            </div>
        </div>
    </div>

    <!-- VIEW INFORMATION MODAL -->
    <div class="confirm-overlay" id="view-modal" aria-hidden="true">
        <div class="confirm-card view-card" role="dialog" aria-modal="true">
            <div class="view-header">
                <h3 class="view-title">View Information</h3>
            </div>
            <div class="view-body">
                <div class="view-body-cols">
                    <div class="view-section">
                        <h4 class="view-section-title">Personal Information</h4>
                        <div class="view-col-fields">
                            <div class="view-field">
                                <span class="view-label">ID Number</span>
                                <span class="view-value" id="view-userid"></span>
                            </div>
                            <div class="view-field">
                                <span class="view-label">Name</span>
                                <span class="view-value" id="view-fullname-pi"></span>
                            </div>
                            <div class="view-field">
                                <span class="view-label">Sex</span>
                                <span class="view-value" id="view-sex"></span>
                            </div>
                            <div class="view-field">
                                <span class="view-label">Birthdate</span>
                                <span class="view-value" id="view-dob"></span>
                            </div>
                            <div class="view-field">
                                <span class="view-label">Age</span>
                                <span class="view-value" id="view-age"></span>
                            </div>
                            <div class="view-field view-field-address">
                                <span class="view-label">Address</span>
                                <span class="view-value" id="view-address">&mdash;</span>
                            </div>
                            <div class="view-field">
                                <span class="view-label">Security Question</span>
                                <span class="view-value"><span class="view-badge" id="view-security-status"></span></span>
                            </div>
                        </div>
                    </div>
                    <div class="view-section">
                        <h4 class="view-section-title">Account Details</h4>
                        <div class="view-col-fields">
                            <div class="view-field">
                                <span class="view-label">Username</span>
                                <span class="view-value" id="view-username"></span>
                            </div>
                            <div class="view-field">
                                <span class="view-label">Email</span>
                                <span class="view-value" id="view-email"></span>
                            </div>
                            <div class="view-field">
                                <span class="view-label">Role</span>
                                <span class="view-value" id="view-role-text"></span>
                            </div>
                            <div class="view-field">
                                <span class="view-label">Approval</span>
                                <span class="view-value"><span class="view-badge" id="view-approval"></span></span>
                            </div>
                            <div class="view-field">
                                <span class="view-label">Status</span>
                                <span class="view-value"><span class="view-badge" id="view-active"></span></span>
                            </div>
                            <div class="view-field">
                                <span class="view-label">Created</span>
                                <span class="view-value" id="view-created"></span>
                            </div>
                            <div class="view-field">
                                <span class="view-label">Updated</span>
                                <span class="view-value" id="view-updated"></span>
                            </div>
                            <div class="view-field">
                                <span class="view-label">Security Set</span>
                                <span class="view-value" id="view-security-date"></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="confirm-actions">
                <button type="button" class="confirm-btn confirm-cancel" id="view-close">Close</button>
            </div>
        </div>
    </div>

    <!-- EDIT INFORMATION MODAL -->
    <div class="confirm-overlay" id="edit-modal" aria-hidden="true">
        <div class="confirm-card view-card" role="dialog" aria-modal="true">
            <div class="view-header">
                <h3 class="view-title">Edit Information</h3>
            </div>
            <form method="POST" action="Users_management.php" id="edit-form" novalidate>
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="edit_id" id="edit-id" value="">
                <div class="view-body">
                    <div class="edit-layout">
                        <div class="edit-layout-left">
                            <h4 class="view-section-title">Account Information</h4>
                            <div class="view-col-fields">
                                <div class="view-field">
                                    <label class="view-label" for="edit-userid">ID Number</label>
                                    <input type="text" class="view-input" id="edit-userid-display" name="edit_userid" readonly>
                                </div>
                                <div class="view-field">
                                    <label class="view-label" for="edit-role">Role</label>
                                    <select class="view-input" id="edit-role-display" name="edit_role"<?php echo $orgAdminScope ? ' disabled' : ''; ?>>
                                        <?php if (!$orgAdminScope): ?>
                                        <option value="Admin">Admin</option>
                                        <?php endif; ?>
                                        <option value="User"<?php echo $orgAdminScope ? ' selected' : ''; ?>>Student</option>
                                    </select>
                                    <?php if ($orgAdminScope): ?>
                                    <input type="hidden" name="edit_role" value="User">
                                    <?php endif; ?>
                                </div>
                                <div class="view-field">
                                    <label class="view-label" for="edit-username">Username</label>
                                    <input type="text" class="view-input" id="edit-username-display" name="edit_username">
                                </div>
                                <div class="view-field">
                                    <label class="view-label" for="edit-email">Email</label>
                                    <input type="email" class="view-input" id="edit-email" name="edit_email" required>
                                </div>
                            </div>
                        </div>
                        <div class="edit-layout-right">
                            <h4 class="view-section-title">Personal Information</h4>
                            <div class="view-col-fields">
                                <div class="view-grid" style="grid-template-columns:1fr 1fr;gap:10px 20px;">
                                    <div class="view-field">
                                        <label class="view-label" for="edit-first-name">First Name</label>
                                        <input type="text" class="view-input" id="edit-first-name" name="edit_first_name" required>
                                    </div>
                                    <div class="view-field">
                                        <label class="view-label" for="edit-last-name">Last Name</label>
                                        <input type="text" class="view-input" id="edit-last-name" name="edit_last_name" required>
                                    </div>
                                    <div class="view-field">
                                        <label class="view-label" for="edit-middle-name">Middle Name</label>
                                        <input type="text" class="view-input" id="edit-middle-name" name="edit_middle_name">
                                    </div>
                                    <div class="view-field">
                                        <label class="view-label" for="edit-extension-name">Extension Name</label>
                                        <select class="view-input" id="edit-extension-name" name="edit_extension_name">
                                            <option value="">None</option>
                                            <option value="Jr.">Jr.</option>
                                            <option value="Sr.">Sr.</option>
                                            <option value="II">II</option>
                                            <option value="III">III</option>
                                            <option value="IV">IV</option>
                                            <option value="V">V</option>
                                        </select>
                                    </div>
                                    <div class="view-field">
                                        <label class="view-label" for="edit-dob">Birthdate</label>
                                        <input type="date" class="view-input" id="edit-dob" name="edit_dob">
                                    </div>
                                    <div class="view-field">
                                        <label class="view-label" for="edit-age">Age</label>
                                        <input type="number" class="view-input" id="edit-age" name="edit_age" readonly>
                                    </div>
                                    <div class="view-field">
                                        <label class="view-label" for="edit-sex">Sex</label>
                                        <select class="view-input" id="edit-sex" name="edit_sex">
                                            <option value="">Select sex</option>
                                            <option value="Male">Male</option>
                                            <option value="Female">Female</option>
                                        </select>
                                    </div>
                                    <div class="view-field">
                                        <label class="view-label" for="edit-street">Purok / Street</label>
                                        <input type="text" class="view-input" id="edit-street" name="edit_street">
                                    </div>
                                    <div class="view-field">
                                        <label class="view-label" for="edit-barangay">Barangay</label>
                                        <input type="text" class="view-input" id="edit-barangay" name="edit_barangay">
                                    </div>
                                    <div class="view-field">
                                        <label class="view-label" for="edit-city">City / Municipality</label>
                                        <input type="text" class="view-input" id="edit-city" name="edit_city">
                                    </div>
                                    <div class="view-field">
                                        <label class="view-label" for="edit-province">Province</label>
                                        <input type="text" class="view-input" id="edit-province" name="edit_province">
                                    </div>
                                    <div class="view-field">
                                        <label class="view-label" for="edit-zip">Zip Code</label>
                                        <input type="text" class="view-input" id="edit-zip" name="edit_zip">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="confirm-actions">
                    <button type="button" class="confirm-btn confirm-cancel" id="edit-cancel">Cancel</button>
                    <button type="button" class="confirm-btn confirm-approve" onclick="requirePassword('edit-form')">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <script src="../../javascript/shared/deletion_proof.js?v=1.1"></script>
    <script src="../../javascript/shared/deletion_reason.js?v=1.0"></script>
    <script src="../../javascript/Admin/Users_management.js?v=5.0.1"></script>
    <script src="../../javascript/shared/user_edit_validation.js?v=2"></script>
    <script src="../../javascript/shared_row_menu.js?v=1.0"></script>
    <script src="../../javascript/shared/temporary_credentials.js?v=1"></script>
</body>
</html>
