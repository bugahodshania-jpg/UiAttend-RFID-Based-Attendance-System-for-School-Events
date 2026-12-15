<?php 
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['auth_user_id'])) {
    header('Location: ../login.php');
    exit();
}
if (($_SESSION['auth_role'] ?? '') !== 'SuperAdmin') {
    header('Location: ../Admin/AdminDashboard.php');
    exit();
}
$userId = (int)$_SESSION['auth_user_id'];
$authRole = $_SESSION['auth_role'];
$roleMap = ['SuperAdmin' => 'Super Admin', 'Admin' => 'Admin', 'User' => 'Student', 'Student' => 'Student'];
$roleLabel = $roleMap[$authRole ?? 'SuperAdmin'] ?? 'Super Admin';

$firstName = '';
$lastName  = '';
$fullName  = '';
$username  = '';
$email     = '';
$pendingDelete = 0;
$pendingConcerns = 0;

require_once __DIR__ . '/../../server/db.php';
require_once __DIR__ . '/../../server/superadmin_deletion.php';

/* Handle approve / reject actions (PRG pattern) */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $connect) {
    $action   = isset($_POST['action']) ? $_POST['action'] : '';
    $targetId = isset($_POST['target_id']) ? (int)$_POST['target_id'] : 0;
    $newStatus = $action === 'approve' ? 'Approved' : '';

    if ($action === 'reject' && $targetId > 0 && $targetId !== $userId) {
        $tName = '';
        $tUsername = '';
        $st = mysqli_prepare($connect, "SELECT username, first_name, last_name FROM users WHERE id = ? LIMIT 1");
        if ($st) {
            mysqli_stmt_bind_param($st, 'i', $targetId);
            mysqli_stmt_execute($st);
            $rr = mysqli_stmt_get_result($st);
            if ($rr && $tr = mysqli_fetch_assoc($rr)) {
                $tUsername = $tr['username'] ?? '';
                $tName = trim(($tr['first_name'] ?? '') . ' ' . ($tr['last_name'] ?? ''));
            }
            mysqli_stmt_close($st);
        }
        $okAct = releasePublicUserIdOnReject($connect, $targetId);
        $actorName = $_SESSION['auth_username'] ?? '';
        $actorRole = $_SESSION['auth_role'] ?? 'SuperAdmin';
        logActivity($connect, $userId, $actorName, $actorRole, 'Registration', 'Rejected registration for ' . ($tName !== '' ? $tName : '@' . $tUsername) . ' and moved it out of the user ID sequence', $okAct ? 'Success' : 'Failed');
        header('Location: RegistrationApproval.php?done=rejected');
        exit();
    }

    if ($newStatus !== '' && $targetId > 0) {
        $newBlocked = $action === 'approve' ? 0 : 1;
        $sqlAct = "UPDATE users SET approval_status = ?, is_blocked = ? WHERE id = ? AND id <> ?";
        $okAct = false;
        if ($stmtAct = mysqli_prepare($connect, $sqlAct)) {
            mysqli_stmt_bind_param($stmtAct, 'siii', $newStatus, $newBlocked, $targetId, $userId);
            $okAct = mysqli_stmt_execute($stmtAct);
            mysqli_stmt_close($stmtAct);
        }
        $tName = '';
        $tUsername = '';
        $tEmail    = '';
        $st = mysqli_prepare($connect, "SELECT username, first_name, last_name, email FROM users WHERE id = ? LIMIT 1");
        if ($st) {
            mysqli_stmt_bind_param($st, 'i', $targetId);
            mysqli_stmt_execute($st);
            $rr = mysqli_stmt_get_result($st);
            if ($rr && $tr = mysqli_fetch_assoc($rr)) {
                $tUsername = $tr['username'] ?? '';
                $tName = trim(($tr['first_name'] ?? '') . ' ' . ($tr['last_name'] ?? ''));
                $tEmail = $tr['email'] ?? '';
            }
            mysqli_stmt_close($st);
        }
        $actorName = $_SESSION['auth_username'] ?? '';
        $actorRole = $_SESSION['auth_role'] ?? 'SuperAdmin';
        logActivity($connect, $userId, $actorName, $actorRole, 'Registration', ucfirst(strtolower($newStatus)) . ' registration for ' . ($tName !== '' ? $tName : '@' . $tUsername), $okAct ? 'Success' : 'Failed');
        /* Email the approved student that the account is ready, and record it in the System Logs for whoever approved it. */
        if ($okAct && $newStatus === 'Approved' && $tEmail !== '') {
            notifyRegistrationApproved($connect, $tEmail, $tName, $tUsername, $userId, $actorName, $actorRole);
        }
        header('Location: RegistrationApproval.php?done=' . strtolower($newStatus));
        exit();
    }

    if ($action === 'delete') {
        $deleteReason = trim((string)($_POST['reason'] ?? ''));
        if (superAdminDeletionReasonError($deleteReason) !== null) {
            header('Location: RegistrationApproval.php?deleted=reason');
            exit();
        }
        $dName = '';
        $dUsername = '';
        $targetCanDelete = false;
        $ds = $targetId > 0 && $targetId !== $userId
            ? mysqli_prepare($connect, "SELECT username, first_name, last_name, role, approval_status FROM users WHERE id = ? LIMIT 1")
            : false;
        if ($ds) {
            mysqli_stmt_bind_param($ds, 'i', $targetId);
            mysqli_stmt_execute($ds);
            $dl = mysqli_stmt_get_result($ds);
            if ($dl && $dt = mysqli_fetch_assoc($dl)) {
                $dUsername = $dt['username'] ?? '';
                $dName = trim(($dt['first_name'] ?? '') . ' ' . ($dt['last_name'] ?? ''));
                $targetCanDelete = ($dt['role'] ?? '') !== 'SuperAdmin' && ($dt['approval_status'] ?? '') === 'Pending';
            }
            mysqli_stmt_close($ds);
        }
        $deleted = false;
        $deleteResult = 'invalid';
        if ($targetCanDelete) {
            $deleteResult = 'error';
        }
        if ($targetCanDelete && ensureSuperAdminDeletionTable($connect) && mysqli_begin_transaction($connect)) {
            $stmt = mysqli_prepare($connect, "DELETE FROM users WHERE id = ? AND id <> ? AND role <> 'SuperAdmin' AND approval_status = 'Pending'");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'ii', $targetId, $userId);
                $executed = mysqli_stmt_execute($stmt);
                $deleted = $executed && mysqli_stmt_affected_rows($stmt) === 1;
                $deleteResult = $deleted ? 'success' : (mysqli_stmt_errno($stmt) === 1451 ? 'linked' : 'error');
                mysqli_stmt_close($stmt);
                if ($deleted) {
                    $deleted = recordSuperAdminDeletion($connect, $userId, (string)($_SESSION['auth_username'] ?? ''), 'pending_registration', $targetId, $dName !== '' ? $dName : '@' . $dUsername, $deleteReason)
                        && mysqli_commit($connect);
                    if (!$deleted) $deleteResult = 'error';
                }
            } else {
                $deleteResult = 'error';
            }
            if (!$deleted) mysqli_rollback($connect);
        }
        $actorName = $_SESSION['auth_username'] ?? '';
        $actorRole = $_SESSION['auth_role'] ?? 'SuperAdmin';
        $deleteDescription = ($deleted ? 'Deleted' : 'Failed to delete') . ' registration account ' . ($dName !== '' ? $dName : '@' . $dUsername);
        if ($deleted) $deleteDescription = superAdminDeletionLogDescription($deleteDescription, $deleteReason);
        logActivity($connect, $userId, $actorName, $actorRole, 'Account', $deleteDescription, $deleted ? 'Success' : 'Failed');
        header('Location: RegistrationApproval.php?deleted=' . $deleteResult);
        exit();
    }

    if ($action === 'cancel' && $targetId > 0) {
        $preview = fetchRejectedRegistrationById($connect, $targetId);
        $tUsername = $preview['username'] ?? '';
        $tName = trim(($preview['first_name'] ?? '') . ' ' . ($preview['last_name'] ?? ''));
        $okAct = restoreRejectedRegistration($connect, $targetId);
        $actorName = $_SESSION['auth_username'] ?? '';
        $actorRole = $_SESSION['auth_role'] ?? 'SuperAdmin';
        logActivity($connect, $userId, $actorName, $actorRole, 'Registration', ($okAct ? 'Cancelled rejection and assigned a new user ID for ' : 'Failed to cancel rejection for ') . ($tName !== '' ? $tName : '@' . $tUsername), $okAct ? 'Success' : 'Failed');
        header('Location: RegistrationApproval.php?cancelled=' . ($okAct ? 'success' : 'error'));
        exit();
    }
    header('Location: RegistrationApproval.php');
    exit();
}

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
}

/* Fetch pending (and later rejected) registrations — already-approved accounts stay off this list */
$users = [];
$approvedCount = 0;
if ($connect) {
    $res = mysqli_query($connect, "SELECT u.id, u.user_id, u.first_name, u.middle_name, u.last_name, u.extension_name, u.username, u.email, u.role, u.is_active, u.approval_status, u.date_of_birth, u.age, u.sex, u.created_at,
        TRIM(BOTH ', ' FROM CONCAT_WS(', ', NULLIF(ua.street,''), NULLIF(ua.barangay,''), NULLIF(ua.city_municipality,''), NULLIF(ua.province,''), NULLIF(ua.country,''), NULLIF(ua.zip_code,''))) AS address
        FROM users u
        LEFT JOIN user_addresses ua ON ua.user_id = u.id
        WHERE u.approval_status = 'Pending'
          AND u.role IN ('User','Student')
        ORDER BY u.created_at DESC");
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $users[] = $row;
        }
    }
    $users = mergeRejectedIntoApprovalList($connect, $users, false);
    $users = array_values(array_filter($users, function ($u) {
        return ($u['approval_status'] ?? '') !== 'Approved'
            && in_array(($u['role'] ?? ''), ['User', 'Student'], true);
    }));

    $qA = mysqli_query($connect, "SELECT COUNT(*) AS c FROM users WHERE role IN ('User','Student') AND (approval_status = 'Approved' OR approval_status IS NULL OR approval_status = '')");
    if ($qA && $aRow = mysqli_fetch_assoc($qA)) {
        $approvedCount = (int)$aRow['c'];
    }

    $dR = mysqli_query($connect, "SELECT COUNT(*) AS c FROM delete_requests WHERE status = 'Pending'");
    if ($dR && $dRow = mysqli_fetch_assoc($dR)) {
        $pendingDelete = (int)$dRow['c'];
    }
    require_once __DIR__ . '/../../server/attendance_concerns.php';
    $pendingConcerns = countPendingAttendanceConcerns($connect);
    mysqli_close($connect);
}

$counts = ['listed' => count($users), 'all' => 0, 'Pending' => 0, 'Approved' => $approvedCount, 'Rejected' => 0];
foreach ($users as $u) {
    $st = $u['approval_status'] ?? '';
    if ($st === 'Pending' || $st === 'Rejected') {
        $counts[$st]++;
    }
}
$counts['all'] = $counts['Pending'] + $counts['Approved'] + $counts['Rejected'];

$displayName = $fullName !== '' ? htmlspecialchars($fullName) : 'Super Admin';
$initial     = strtoupper(substr(trim($firstName !== '' ? $firstName : 'S'), 0, 1));

function statusClass($status) {
    if ($status === 'Approved') return 'pill-green';
    if ($status === 'Pending') return 'pill-amber';
    return 'pill-red';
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

function roleClass($role) {
    if ($role === 'SuperAdmin') return 'pill-purple';
    if ($role === 'Admin') return 'pill-blue';
    return 'pill-green';
}

function applicantViewDataAttrs($u) {
    $dob = !empty($u['date_of_birth']) && $u['date_of_birth'] !== '0000-00-00'
        ? date('M j, Y', strtotime($u['date_of_birth'])) : '';
    $age = isset($u['age']) && $u['age'] !== '' && $u['age'] !== null ? (string)(int)$u['age'] : '';
    $attrs = [
        'name' => fullName($u),
        'userid' => (string)($u['user_id'] ?? ''),
        'username' => (string)($u['username'] ?? ''),
        'email' => (string)($u['email'] ?? ''),
        'dob' => $dob,
        'age' => $age,
        'sex' => (string)($u['sex'] ?? ''),
        'role' => userRoleLabel($u['role'] ?? ''),
        'address' => (string)($u['address'] ?? ''),
        'registered' => !empty($u['created_at']) ? date('M j, Y', strtotime($u['created_at'])) : '',
        'status' => (string)($u['approval_status'] ?? ''),
    ];
    $html = '';
    foreach ($attrs as $key => $val) {
        $html .= ' data-' . $key . '="' . htmlspecialchars($val, ENT_QUOTES, 'UTF-8') . '"';
    }
    return $html;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pending Registration | UiAttend</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../css/SuperAdmin/RegistrationApproval.css?v=4.0">
    <link rel="stylesheet" href="../../css/shared/superadmin_deletion_reason.css?v=1">
    <link rel="stylesheet" href="../../css/shared/row-menu.css?v=1.0">
    <link rel="stylesheet" href="../../css/shared/notifications.css?v=1.2">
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
            <a href="SuperAdminDashboard.php" class="side-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="7" height="7"></rect>
                    <rect x="14" y="3" width="7" height="7"></rect>
                    <rect x="14" y="14" width="7" height="7"></rect>
                    <rect x="3" y="14" width="7" height="7"></rect>
                </svg>
                Dashboard
            </a>

            <span class="sidebar-label sidebar-label-group">Management</span>
            <a href="Users_management.php" class="side-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                </svg>
                Users Management
            </a>
            <a href="RegistrationApproval.php" class="side-item active">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m2 10 10-5 10 5-10 5-10-5z"></path>
                    <path d="M6 12.5V17c0 2 12 2 12 0v-4.5"></path>
                    <path d="M22 10v6"></path>
                </svg>
                Pending Registration
                <?php if ($counts['Pending'] > 0): ?><span class="side-badge"><?php echo $counts['Pending']; ?></span><?php endif; ?>
            </a>
            <a href="DeleteRequest.php" class="side-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="3 6 5 6 21 6"></polyline>
                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                </svg>
                Delete Request
                <?php if ($pendingDelete > 0): ?><span class="side-badge badge-red"><?php echo $pendingDelete; ?></span><?php endif; ?>
            </a>

            <?php include __DIR__ . '/../shared/attendance_nav.php'; ?>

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
            <?php include __DIR__ . '/../shared/system_logs_nav.php'; ?>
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
                <h3 class="topbar-title">Pending Registration</h3>
            </div>
            <div class="topbar-right">
                <?php include __DIR__ . '/../shared/attendance_status_pill.php'; ?>
                <script src="../../javascript/shared/table_page_size.js?v=1.1"></script>
                <?php include __DIR__ . '/_notification_bell.php'; ?>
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

            <!-- Welcome -->
            <section class="welcome-section">
                <div class="welcome-left">
                    <span class="welcome-badge">MANAGEMENT</span>
                    <h2 class="welcome-heading">
                        Student <span class="gradient-text">Pending Registration</span>
                    </h2>
                    <p class="welcome-subtitle">
                        Review pending student registrations and approve or reject each request.
                    </p>
                </div>
            </section>

            <?php if (isset($_GET['done'])): ?>
                <div class="flash-notice<?php echo $_GET['done'] === 'rejected' ? ' flash-rejected' : ''; ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <?php if ($_GET['done'] === 'rejected'): ?>
                            <circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line>
                        <?php else: ?>
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline>
                        <?php endif; ?>
                    </svg>
                    <?php echo $_GET['done'] === 'rejected' ? 'Registration rejected. That user ID is now free for another applicant.' : 'Account approved successfully.'; ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['deleted']) && in_array($_GET['deleted'], ['success', 'linked', 'invalid', 'reason', 'error'], true)): ?>
                <div class="flash-notice<?php echo $_GET['deleted'] === 'success' ? '' : ' flash-rejected'; ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6l-2 14a2 2 0 0 1-2 2H9a2 2 0 0 1-2-2L5 6"></path><path d="M10 11v6"></path><path d="M14 11v6"></path><path d="M9 6V4a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2"></path></svg>
                    <?php
                        if ($_GET['deleted'] === 'success') echo 'Account deleted successfully.';
                        elseif ($_GET['deleted'] === 'linked') echo 'Account was not deleted because it has linked records.';
                        elseif ($_GET['deleted'] === 'invalid') echo 'Account was not deleted because it is unavailable or protected.';
                        elseif ($_GET['deleted'] === 'reason') echo 'Explain the deletion reason in at least 20 characters and three words.';
                        else echo 'Account could not be deleted. Please try again.';
                    ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['cancelled'])): ?>
                <div class="flash-notice<?php echo $_GET['cancelled'] === 'error' ? ' flash-rejected' : ''; ?>" id="toastCancelled">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <?php if ($_GET['cancelled'] === 'error'): ?>
                            <circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line>
                        <?php else: ?>
                            <polyline points="20 6 9 17 4 12"></polyline>
                        <?php endif; ?>
                    </svg>
                    <?php echo $_GET['cancelled'] === 'error' ? 'Failed to cancel the rejection. Please try again.' : 'Rejection cancelled. A new user ID was assigned and the request is back in review.'; ?>
                </div>
            <?php endif; ?>

            <!-- Stats -->
            <section class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon icon-blue">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m2 10 10-5 10 5-10 5-10-5z"></path>
                            <path d="M6 12.5V17c0 2 12 2 12 0v-4.5"></path>
                            <path d="M22 10v6"></path>
                        </svg>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value"><?php echo $counts['all']; ?></span>
                        <span class="stat-label">Total Student Registered</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon icon-purple">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value"><?php echo $counts['Pending']; ?></span>
                        <span class="stat-label">Pending Requests</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon icon-green">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                            <polyline points="22 4 12 14.01 9 11.01"></polyline>
                        </svg>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value"><?php echo $counts['Approved']; ?></span>
                        <span class="stat-label">Approved</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon icon-red">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="15" y1="9" x2="9" y2="15"></line>
                            <line x1="9" y1="9" x2="15" y2="15"></line>
                        </svg>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value"><?php echo $counts['Rejected']; ?></span>
                        <span class="stat-label">Rejected</span>
                    </div>
                </div>
            </section>

            <!-- Approvals table -->
            <section class="dash-grid">
                <div class="dash-card span-12">
                    <div class="dash-card-head">
                        <div>
                            <h3>Pending Student Registrations</h3>
                            <p>Student registration requests awaiting approval.</p>
                        </div>
                    </div>

                    <div class="users-toolbar">
                        <div class="filter-select-wrap">
                            <svg class="filter-select-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon></svg>
                            <select id="approval-filter" class="filter-select" aria-label="Filter requests by status">
                                <option value="all" selected>All Statuses (<?php echo $counts['listed']; ?>)</option>
                                <option value="Pending">Pending (<?php echo $counts['Pending']; ?>)</option>
                                <option value="Rejected">Rejected (<?php echo $counts['Rejected']; ?>)</option>
                            </select>
                        </div>
                        <div class="user-search">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                            <input type="search" readonly onpointerdown="this.readOnly=false" onkeydown="this.readOnly=false" id="user-id-search" placeholder="Search User ID" autocomplete="off" spellcheck="false" autocapitalize="off">
                        </div>
                    </div>

                    <div class="table-wrap">
                        <table class="dash-table" id="approval-table">
                            <thead>
                                <tr>
                                    <th>User ID</th>
                                    <th>Applicant</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Requested</th>
                                    <th>Status</th>
                                    <th class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($users)): ?>
                                    <tr><td colspan="7" class="empty-state">No registration requests yet.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($users as $u): ?>
                                        <tr data-status="<?php echo $u['approval_status']; ?>" data-user-id="<?php echo htmlspecialchars($u['user_id']); ?>">
                                            <td><?php
                                                $shownId = publicUserIdForDisplay($u['user_id'], $u['approval_status']);
                                                echo $shownId !== '' ? htmlspecialchars($shownId) : '&mdash;';
                                            ?></td>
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
                                            <td><span class="status-pill <?php echo roleClass($u['role']); ?>"><?php echo htmlspecialchars(userRoleLabel($u['role'])); ?></span></td>
                                            <td><?php echo date('M j, Y', strtotime($u['created_at'])); ?></td>
                                            <td><span class="status-pill <?php echo statusClass($u['approval_status']); ?>"><?php echo $u['approval_status']; ?></span></td>
                                            <td class="text-center">
                                                <?php if ($u['approval_status'] === 'Approved' && (int)$u['id'] !== $userId): ?>
                                                    <div class="row-actions">
                                                        <div class="row-menu">
                                                            <button type="button" class="row-btn btn-menu" title="Actions" aria-label="Actions" aria-haspopup="true" aria-expanded="false">
                                                                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="2"></circle><circle cx="12" cy="12" r="2"></circle><circle cx="12" cy="19" r="2"></circle></svg>
                                                            </button>
                                                            <div class="row-menu-drawer" role="menu" aria-hidden="true">
                                                                <button type="button" class="row-menu-item btn-view" role="menuitem" title="View personal information"<?php echo applicantViewDataAttrs($u); ?> disabled>
                                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                                                    View
                                                                </button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php elseif ($u['approval_status'] === 'Pending' && (int)$u['id'] !== $userId): ?>
                                                    <div class="row-actions">
                                                        <div class="row-menu">
                                                            <button type="button" class="row-btn btn-menu" title="Actions" aria-label="Actions" aria-haspopup="true" aria-expanded="false">
                                                                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="2"></circle><circle cx="12" cy="12" r="2"></circle><circle cx="12" cy="19" r="2"></circle></svg>
                                                            </button>
                                                            <div class="row-menu-drawer" role="menu" aria-hidden="true">
                                                                <button type="button" class="row-menu-item btn-view" role="menuitem" title="View personal information"<?php echo applicantViewDataAttrs($u); ?>>
                                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                                                    View
                                                                </button>
                                                                <button type="button" class="row-menu-item" role="menuitem" onclick="openApproveModal(<?php echo (int)$u['id']; ?>, '<?php echo htmlspecialchars(addslashes(fullName($u))); ?>', '<?php echo htmlspecialchars(addslashes($u['username'])); ?>')">
                                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                                                                    Approve
                                                                </button>
                                                                <div class="row-menu-sep" aria-hidden="true"></div>
                                                                <button type="button" class="row-menu-item row-menu-item-danger" role="menuitem" onclick="openRejectModal(<?php echo (int)$u['id']; ?>, '<?php echo htmlspecialchars(addslashes(fullName($u))); ?>', '<?php echo htmlspecialchars(addslashes($u['username'])); ?>')">
                                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
                                                                    Reject
                                                                </button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php elseif ($u['approval_status'] === 'Rejected'): ?>
                                                    <div class="row-actions">
                                                        <div class="row-menu">
                                                            <button type="button" class="row-btn btn-menu" title="Actions" aria-label="Actions" aria-haspopup="true" aria-expanded="false">
                                                                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="2"></circle><circle cx="12" cy="12" r="2"></circle><circle cx="12" cy="19" r="2"></circle></svg>
                                                            </button>
                                                            <div class="row-menu-drawer" role="menu" aria-hidden="true">
                                                                <button type="button" class="row-menu-item btn-view" role="menuitem" title="View personal information"<?php echo applicantViewDataAttrs($u); ?> disabled>
                                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                                                    View
                                                                </button>
                                                                <button type="button" class="row-menu-item" role="menuitem" onclick="openCancelModal(<?php echo (int)$u['id']; ?>, '<?php echo htmlspecialchars(addslashes(fullName($u))); ?>', '<?php echo htmlspecialchars(addslashes($u['username'])); ?>')">
                                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 4v6h6"></path><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path></svg>
                                                                    Cancel Rejection
                                                                </button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="user-username">&mdash;</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <tr id="no-filter-match" style="display:none;"><td colspan="7" class="empty-state">No requests found for this filter.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="pagination" id="approval-pagination"></div>
                </div>
            </section>

        </main>

        <footer class="footer">
            &copy; <?php echo date('Y'); ?> UiAttend. All Rights Reserved.
        </footer>
    </div>

    <!-- VIEW APPLICANT MODAL -->
    <div class="confirm-overlay" id="view-modal" aria-hidden="true">
        <div class="confirm-card view-card" role="dialog" aria-modal="true" aria-labelledby="view-title">
            <div class="view-header">
                <h3 class="view-title" id="view-title">View Information</h3>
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
                                <span class="view-label">Registered</span>
                                <span class="view-value" id="view-registered"></span>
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

    <!-- APPROVE CONFIRM MODAL -->
    <div class="confirm-overlay" id="approve-modal" aria-hidden="true">
        <div class="confirm-card" role="dialog" aria-modal="true">
            <div class="confirm-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
            </div>
            <h3 class="confirm-title">Approve Registration</h3>
            <p class="confirm-text">Are you sure you want to approve <strong id="approve-name"></strong> (<span id="approve-user"></span>)?</p>
            <div class="confirm-actions">
                <button type="button" class="confirm-btn confirm-cancel" id="approve-cancel">Cancel</button>
                <form method="POST" action="RegistrationApproval.php" id="approve-form" style="display:inline;">
                    <input type="hidden" name="target_id" id="approve-target" value="">
                    <input type="hidden" name="action" value="approve">
                    <button type="button" class="confirm-btn confirm-ok" onclick="requirePassword('approve-form')">Approve</button>
                </form>
            </div>
        </div>
    </div>

    <!-- REJECT CONFIRM MODAL -->
    <div class="confirm-overlay" id="reject-modal" aria-hidden="true">
        <div class="confirm-card" role="dialog" aria-modal="true">
            <div class="confirm-icon reject-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="15" y1="9" x2="9" y2="15"></line>
                    <line x1="9" y1="9" x2="15" y2="15"></line>
                </svg>
            </div>
            <h3 class="confirm-title">Reject Registration</h3>
            <p class="confirm-text">Are you sure you want to reject <strong id="reject-name"></strong> (<span id="reject-user"></span>)?</p>
            <div class="confirm-actions">
                <button type="button" class="confirm-btn confirm-cancel" id="reject-cancel">Cancel</button>
                <form method="POST" action="RegistrationApproval.php" id="reject-form" style="display:inline;">
                    <input type="hidden" name="target_id" id="reject-target" value="">
                    <input type="hidden" name="action" value="reject">
                    <button type="button" class="confirm-btn confirm-reject" onclick="requirePassword('reject-form')">Reject</button>
                </form>
            </div>
        </div>
    </div>

    <!-- DELETE CONFIRM MODAL -->
    <div class="confirm-overlay" id="delete-modal" aria-hidden="true">
        <div class="confirm-card superadmin-delete-card" role="dialog" aria-modal="true">
            <div class="confirm-icon reject-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6l-2 14a2 2 0 0 1-2 2H9a2 2 0 0 1-2-2L5 6"></path><path d="M10 11v6"></path><path d="M14 11v6"></path><path d="M9 6V4a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2"></path></svg>
            </div>
            <h3 class="confirm-title">Delete Account</h3>
            <p class="confirm-text">Are you sure you want to permanently delete <strong id="delete-name"></strong> (<span id="delete-user"></span>)? This action cannot be undone.</p>
            <?php $reasonInputId = 'delete-registration-reason'; $reasonFormId = 'delete-form'; include __DIR__ . '/../shared/superadmin_deletion_reason_field.php'; ?>
            <div class="confirm-actions">
                <button type="button" class="confirm-btn confirm-cancel" id="delete-cancel">Cancel</button>
                <form method="POST" action="RegistrationApproval.php" id="delete-form" style="display:inline;">
                    <input type="hidden" name="target_id" id="delete-target" value="">
                    <input type="hidden" name="action" value="delete">
                    <button type="button" class="confirm-btn confirm-reject" onclick="confirmSuperAdminDeletion('delete-form', true)">Delete</button>
                </form>
            </div>
        </div>
    </div>

    <!-- CANCEL REJECTION CONFIRM MODAL -->
    <div class="confirm-overlay" id="cancel-modal" aria-hidden="true">
        <div class="confirm-card" role="dialog" aria-modal="true">
            <div class="confirm-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 4v6h6"></path><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path></svg>
            </div>
            <h3 class="confirm-title">Cancel Rejection</h3>
            <p class="confirm-text">Return <strong id="cancel-name"></strong> (<span id="cancel-user"></span>) to pending review?</p>
            <div class="confirm-actions">
                <button type="button" class="confirm-btn confirm-cancel" id="cancel-cancel">Keep Rejected</button>
                <form method="POST" action="RegistrationApproval.php" id="cancel-form" style="display:inline;">
                    <input type="hidden" name="target_id" id="cancel-target" value="">
                    <input type="hidden" name="action" value="cancel">
                    <button type="button" class="confirm-btn confirm-ok" onclick="requirePassword('cancel-form')">Return to Review</button>
                </form>
            </div>
        </div>
    </div>

    <script src="../../javascript/shared/notifications.js?v=1.2"></script>
    <script src="../../javascript/SuperAdmin/RegistrationApproval.js?v=2.6.1"></script>
    <script src="../../javascript/shared_row_menu.js?v=1.0"></script>
    <script src="../../javascript/shared_password_confirm.js?v=4"></script>
    <script src="../../javascript/shared/deletion_reason.js?v=1.0"></script>
    <script src="../../javascript/shared/superadmin_deletion_reason.js?v=1"></script>
</body>
</html>
