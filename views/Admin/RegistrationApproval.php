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
$roleMap = ['SuperAdmin' => 'Super Admin', 'Admin' => 'Admin', 'User' => 'Student', 'Student' => 'Student'];
$roleLabel = $roleMap[$authRole ?? 'Admin'] ?? 'Admin';

$firstName = '';
$lastName  = '';
$fullName  = '';
$username  = '';
$email     = '';
$myDeletePending = 0;
$pendingConcerns = 0;

require_once __DIR__ . '/../../server/db.php';
if (!empty($_SESSION['attendance_org_admin'])) {
    header('Location: AdminDashboard.php');
    exit();
}
$adminPrivileges = $connect ? getAdminPrivileges($connect, $userId) : getDefaultAdminPrivileges();
$canApproveRegistration = !empty($adminPrivileges['can_approve_registration']);
$canRequestDeletion = !empty($adminPrivileges['can_request_deletion']);

/* Handle approve / reject actions (PRG pattern) */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $connect) {
    $action   = isset($_POST['action']) ? $_POST['action'] : '';
    $targetId = isset($_POST['target_id']) ? (int)$_POST['target_id'] : 0;
    $newStatus = $action === 'approve' ? 'Approved' : '';

    if (($action === 'approve' || $action === 'reject' || $action === 'cancel') && !$canApproveRegistration) {
        header('Location: RegistrationApproval.php?unauthorized=privilege');
        exit();
    }
    if ($action === 'delete_request' && !$canRequestDeletion) {
        header('Location: RegistrationApproval.php?unauthorized=privilege');
        exit();
    }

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
        $actorRole = $_SESSION['auth_role'] ?? 'Admin';
        logActivity($connect, $userId, $actorName, $actorRole, 'Registration', 'Rejected registration for ' . ($tName !== '' ? $tName : '@' . $tUsername) . ' and moved it out of the user ID sequence', $okAct ? 'Success' : 'Failed');
        header('Location: RegistrationApproval.php?done=rejected');
        exit();
    }

    if ($action === 'delete_request' && $targetId > 0) {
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
        $stmt2 = mysqli_prepare($connect, "INSERT INTO delete_requests (requested_by, requested_by_username, target_type, target_id, target_label, reason, status) VALUES (?, ?, 'registration', ?, ?, ?, 'Pending')");
        $okReq = false;
        if ($stmt2) {
            $reqBy = $_SESSION['auth_username'] ?? '';
            $reqLabel = ($tName !== '' ? $tName : '@' . $tUsername);
            $reqReason = trim(isset($_POST['reason']) ? (string)$_POST['reason'] : '');
            mysqli_stmt_bind_param($stmt2, 'isiss', $userId, $reqBy, $targetId, $reqLabel, $reqReason);
            $okReq = mysqli_stmt_execute($stmt2);
            mysqli_stmt_close($stmt2);
        }
        $actorName = $_SESSION['auth_username'] ?? '';
        $actorRole = $_SESSION['auth_role'] ?? 'Admin';
        logActivity($connect, $userId, $actorName, $actorRole, 'Registration', ($okReq ? 'Requested deletion of registration for ' : 'Failed to request deletion of registration for ') . ($tName !== '' ? $tName : '@' . $tUsername), $okReq ? 'Success' : 'Failed');
        header('Location: RegistrationApproval.php?requested=' . ($okReq ? 'success' : 'error'));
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
        $actorName = $_SESSION['auth_username'] ?? '';
        $actorRole = $_SESSION['auth_role'] ?? 'Admin';
        logActivity($connect, $userId, $actorName, $actorRole, 'Registration', ucfirst(strtolower($newStatus)) . ' registration for ' . ($tName !== '' ? $tName : '@' . $tUsername), $okAct ? 'Success' : 'Failed');
        header('Location: RegistrationApproval.php?done=' . strtolower($newStatus));
        exit();
    }
    if ($action === 'cancel' && $targetId > 0) {
        $preview = fetchRejectedRegistrationById($connect, $targetId);
        $tUsername = $preview['username'] ?? '';
        $tName = trim(($preview['first_name'] ?? '') . ' ' . ($preview['last_name'] ?? ''));
        $okAct = restoreRejectedRegistration($connect, $targetId);
        $actorName = $_SESSION['auth_username'] ?? '';
        $actorRole = $_SESSION['auth_role'] ?? 'Admin';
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
         WHERE u.role <> 'SuperAdmin'
           AND u.approval_status = 'Pending'
         ORDER BY u.created_at DESC");
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $users[] = $row;
        }
    }
    $users = mergeRejectedIntoApprovalList($connect, $users, true);
    $users = array_values(array_filter($users, function ($u) {
        return ($u['approval_status'] ?? '') !== 'Approved';
    }));

    $qA = mysqli_query($connect, "SELECT COUNT(*) AS c FROM users WHERE role <> 'SuperAdmin' AND (approval_status = 'Approved' OR approval_status IS NULL OR approval_status = '')");
    if ($qA && $aRow = mysqli_fetch_assoc($qA)) {
        $approvedCount = (int)$aRow['c'];
    }

    $dR = mysqli_query($connect, "SELECT COUNT(*) AS c FROM delete_requests WHERE requested_by = " . (int)$userId . " AND status = 'Pending'");
    if ($dR && $dRow = mysqli_fetch_assoc($dR)) {
        $myDeletePending = (int)$dRow['c'];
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

$displayName = $fullName !== '' ? htmlspecialchars($fullName) : 'Admin';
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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration Approval | UiAttend</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../css/Admin/RegistrationApproval.css?v=3.13">
    <link rel="stylesheet" href="../../css/shared/row-menu.css?v=1.0">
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
            <a href="AdminDashboard.php" class="side-item">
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
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <polyline points="16 11 18 13 22 9"></polyline>
                </svg>
                Pending Registration
                <?php if ($counts['Pending'] > 0): ?><span class="side-badge"><?php echo $counts['Pending']; ?></span><?php endif; ?>
            </a>
            <a href="MyDeleteRequest.php" class="side-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="3 6 5 6 21 6"></polyline>
                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                </svg>
                My Delete Request
                <?php if ($myDeletePending > 0): ?><span class="side-badge badge-red"><?php echo $myDeletePending; ?></span><?php endif; ?>
            </a>

            <?php include __DIR__ . '/../shared/attendance_nav.php'; ?>

            <span class="sidebar-label sidebar-label-group">System</span>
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
                <h3 class="topbar-title">Registration Approval</h3>
            </div>
            <div class="topbar-right">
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
                        Registration <span class="gradient-text">Approvals</span>
                    </h2>
                    <p class="welcome-subtitle">
                        Review new sign-up requests. Approved accounts can sign in immediately.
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

            <?php if (isset($_GET['requested'])): ?>
                <div class="flash-notice<?php echo $_GET['requested'] === 'error' ? ' flash-rejected' : ''; ?>" id="toastRequested">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <?php if ($_GET['requested'] === 'error'): ?>
                            <circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line>
                        <?php else: ?>
                            <polyline points="20 6 9 17 4 12"></polyline>
                        <?php endif; ?>
                    </svg>
                    <?php echo $_GET['requested'] === 'error' ? 'Failed to send deletion request. Please try again.' : 'Deletion request sent. It now awaits Super Admin approval.'; ?>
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
                        <span class="stat-value"><?php echo $counts['all']; ?></span>
                        <span class="stat-label">Total Accounts</span>
                    </div>
                </div>
            </section>

            <!-- Approvals table -->
            <section class="dash-grid">
                <div class="dash-card span-12">
                    <div class="dash-card-head">
                        <div>
                            <h3>Pending Registrations</h3>
                            <p>All registration requests across every role.</p>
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
                            <input type="text" id="user-id-search" placeholder="Search User ID" autocomplete="off">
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
                                            <td><span class="status-pill <?php echo roleClass($u['role']); ?>"><?php echo htmlspecialchars($u['role']); ?></span></td>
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
                                                                <button type="button" class="row-menu-item btn-view" role="menuitem" title="View personal information"
                                                                    data-name="<?php echo htmlspecialchars(fullName($u)); ?>"
                                                                    data-userid="<?php echo htmlspecialchars($u['user_id']); ?>"
                                                                    data-username="<?php echo htmlspecialchars($u['username']); ?>"
                                                                    data-email="<?php echo htmlspecialchars($u['email']); ?>"
                                                                    data-dob="<?php echo date('M j, Y', strtotime($u['date_of_birth'])); ?>"
                                                                    data-age="<?php echo (int)$u['age']; ?>"
                                                                    data-sex="<?php echo htmlspecialchars($u['sex']); ?>"
                                                                    data-role="<?php echo htmlspecialchars($u['role']); ?>"
                                                                    data-address="<?php echo htmlspecialchars($u['address'] ?? '—'); ?>"
                                                                    data-registered="<?php echo date('M j, Y', strtotime($u['created_at'])); ?>" disabled>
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
                                                                <button type="button" class="row-menu-item btn-view" role="menuitem" title="View personal information"
                                                                    data-name="<?php echo htmlspecialchars(fullName($u)); ?>"
                                                                    data-userid="<?php echo htmlspecialchars($u['user_id']); ?>"
                                                                    data-username="<?php echo htmlspecialchars($u['username']); ?>"
                                                                    data-email="<?php echo htmlspecialchars($u['email']); ?>"
                                                                    data-dob="<?php echo date('M j, Y', strtotime($u['date_of_birth'])); ?>"
                                                                    data-age="<?php echo (int)$u['age']; ?>"
                                                                    data-sex="<?php echo htmlspecialchars($u['sex']); ?>"
                                                                    data-role="<?php echo htmlspecialchars($u['role']); ?>"
                                                                    data-address="<?php echo htmlspecialchars($u['address'] ?? '—'); ?>"
                                                                    data-registered="<?php echo date('M j, Y', strtotime($u['created_at'])); ?>">
                                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                                                    View
                                                                </button>
                                                                <button type="button" class="row-menu-item" role="menuitem" title="<?php echo $canApproveRegistration ? 'Approve' : 'Privilege required: Approve Registration'; ?>" <?php echo $canApproveRegistration ? "onclick=\"openApproveModal(" . (int)$u['id'] . ", '" . htmlspecialchars(addslashes(fullName($u))) . "', '" . htmlspecialchars(addslashes($u['username'])) . "')\"" : 'disabled'; ?>>
                                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                                                                    Approve
                                                                </button>
                                                                <div class="row-menu-sep" aria-hidden="true"></div>
                                                                <button type="button" class="row-menu-item row-menu-item-danger" role="menuitem" title="<?php echo $canApproveRegistration ? 'Reject' : 'Privilege required: Approve Registration'; ?>" <?php echo $canApproveRegistration ? "onclick=\"openRejectModal(" . (int)$u['id'] . ", '" . htmlspecialchars(addslashes(fullName($u))) . "', '" . htmlspecialchars(addslashes($u['username'])) . "')\"" : 'disabled'; ?>>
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
                                                                <button type="button" class="row-menu-item btn-view" role="menuitem" title="View personal information"
                                                                    data-name="<?php echo htmlspecialchars(fullName($u)); ?>"
                                                                    data-userid="<?php echo htmlspecialchars($u['user_id']); ?>"
                                                                    data-username="<?php echo htmlspecialchars($u['username']); ?>"
                                                                    data-email="<?php echo htmlspecialchars($u['email']); ?>"
                                                                    data-dob="<?php echo date('M j, Y', strtotime($u['date_of_birth'])); ?>"
                                                                    data-age="<?php echo (int)$u['age']; ?>"
                                                                    data-sex="<?php echo htmlspecialchars($u['sex']); ?>"
                                                                    data-role="<?php echo htmlspecialchars($u['role']); ?>"
                                                                    data-address="<?php echo htmlspecialchars($u['address'] ?? '—'); ?>"
                                                                    data-registered="<?php echo date('M j, Y', strtotime($u['created_at'])); ?>" disabled>
                                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                                                    View
                                                                </button>
                                                                <button type="button" class="row-menu-item" role="menuitem" title="<?php echo $canApproveRegistration ? 'Cancel rejection' : 'Privilege required: Approve Registration'; ?>" <?php echo $canApproveRegistration ? "onclick=\"openCancelModal(" . (int)$u['id'] . ", '" . htmlspecialchars(addslashes(fullName($u))) . "', '" . htmlspecialchars(addslashes($u['username'])) . "')\"" : 'disabled'; ?>>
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
    <div class="modal-overlay" id="view-modal" aria-hidden="true">
        <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="vm-name">
            <button type="button" class="modal-close" id="view-modal-close" aria-label="Close">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>

            <!-- Header -->
            <div class="modal-head">
                <span class="vm-avatar" id="vm-avatar">?</span>
                <div class="vm-heading">
                    <h3 id="vm-name">Applicant</h3>
                    <p>@<span id="vm-username">username</span> &middot; <span id="vm-role">User</span></p>
                </div>
            </div>

            <!-- Body -->
            <div class="modal-body">
                <h4 class="vm-section-title">Account Information</h4>

                <div class="vm-grid">
                    <!-- Left column -->
                    <div class="vm-field">
                        <div class="vm-field-info">
                            <span class="vm-label">User ID</span>
                            <span class="vm-value" id="vm-userid">&mdash;</span>
                        </div>
                    </div>
                    <!-- Right column -->
                    <div class="vm-field">
                        <div class="vm-field-info">
                            <span class="vm-label">Email</span>
                            <span class="vm-value" id="vm-email">&mdash;</span>
                        </div>
                    </div>

                    <!-- Left column -->
                    <div class="vm-field">
                        <div class="vm-field-info">
                            <span class="vm-label">Date of Birth</span>
                            <span class="vm-value" id="vm-dob">&mdash;</span>
                        </div>
                    </div>
                    <!-- Right column -->
                    <div class="vm-field">
                        <div class="vm-field-info">
                            <span class="vm-label">Age</span>
                            <span class="vm-value" id="vm-age">&mdash;</span>
                        </div>
                    </div>

                    <!-- Left column -->
                    <div class="vm-field vm-field-last">
                        <div class="vm-field-info">
                            <span class="vm-label">Sex</span>
                            <span class="vm-value" id="vm-sex">&mdash;</span>
                        </div>
                    </div>
                    <!-- Right column -->
                    <div class="vm-field vm-field-last">
                        <div class="vm-field-info">
                            <span class="vm-label">Registered On</span>
                            <span class="vm-value" id="vm-registered">&mdash;</span>
                        </div>
                    </div>
                </div>

                <!-- Address -->
                <div class="vm-address">
                    <div class="vm-field">
                        <div class="vm-field-info">
                            <span class="vm-label">Address</span>
                            <span class="vm-value" id="vm-address">&mdash;</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="modal-foot">
                <button type="button" class="vm-btn-close" id="view-modal-dismiss">Close</button>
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

    <!-- REQUEST DELETION CONFIRM MODAL -->
    <div class="confirm-overlay" id="request-delete-modal" aria-hidden="true">
        <div class="confirm-card" role="dialog" aria-modal="true">
            <div class="confirm-icon reject-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6l-2 14a2 2 0 0 1-2 2H9a2 2 0 0 1-2-2L5 6"></path><path d="M10 11v6"></path><path d="M14 11v6"></path><path d="M9 6V4a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2"></path></svg>
            </div>
            <h3 class="confirm-title">Request Account Deletion</h3>
            <p class="confirm-text">You are about to request deletion of <strong id="request-delete-name"></strong> (<span id="request-delete-user"></span>). The Super Admin must approve this before the account is permanently deleted.</p>
            <div class="confirm-actions">
                <button type="button" class="confirm-btn confirm-cancel" id="request-delete-cancel">Cancel</button>
                <form method="POST" action="RegistrationApproval.php" id="request-delete-form" style="display:inline;">
                    <input type="hidden" name="target_id" id="request-delete-target" value="">
                    <input type="hidden" name="action" value="delete_request">
                    <input type="hidden" name="reason" id="delete-reason" value="">
                    <button type="button" class="confirm-btn confirm-reject" id="request-delete-send" onclick="openReasonModal()">Send Request</button>
                </form>
            </div>
        </div>
    </div>

    <!-- DELETION REASON MODAL -->
    <div class="confirm-overlay" id="reason-modal" aria-hidden="true">
        <div class="confirm-card reason-card" role="dialog" aria-modal="true">
            <h3 class="confirm-title">Reason for deletion</h3>
            <p class="confirm-text">Briefly explain why this record should be deleted. The Super Admin will review this reason before approving.</p>
            <label class="reason-label" for="reason-input">Reason</label>
            <textarea class="reason-textarea" id="reason-input" maxlength="255" placeholder="e.g., Duplicate entry, inactive account, incorrect record, data cleanup…"></textarea>
            <div class="confirm-actions">
                <button type="button" class="confirm-btn confirm-cancel" id="reason-cancel">Cancel</button>
                <button type="button" class="confirm-btn confirm-reject" id="reason-confirm" disabled>Submit Request</button>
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
            <p class="confirm-text">Return <strong id="cancel-name"></strong> (<span id="cancel-user"></span>) to pending so the registration can be reviewed again?</p>
            <div class="confirm-actions">
                <button type="button" class="confirm-btn confirm-cancel" id="cancel-cancel">Cancel</button>
                <form method="POST" action="RegistrationApproval.php" id="cancel-form" style="display:inline;">
                    <input type="hidden" name="target_id" id="cancel-target" value="">
                    <input type="hidden" name="action" value="cancel">
                    <button type="button" class="confirm-btn confirm-ok" onclick="requirePassword('cancel-form')">Return to Review</button>
                </form>
            </div>
        </div>
    </div>

    <script src="../../javascript/Admin/RegistrationApproval.js?v=2.5"></script>
    <script src="../../javascript/shared_row_menu.js?v=1.0"></script>
    <script src="../../javascript/shared_password_confirm.js?v=4"></script>
</body>
</html>
