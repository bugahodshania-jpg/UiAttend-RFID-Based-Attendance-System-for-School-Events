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
$pendingApprovals = 0;
$pendingDelete = 0;

require_once __DIR__ . '/../../server/db.php';
require_once __DIR__ . '/../../server/activity_log_details.php';
require_once __DIR__ . '/../../server/superadmin_deletion.php';

/* Handle delete activity POST */
if ((isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') && isset($_POST['action']) && $_POST['action'] === 'delete_activity') {
    $actId = isset($_POST['activity_id']) ? (int)$_POST['activity_id'] : 0;
    if ($actId > 0 && $connect) {
        $reason = trim((string)($_POST['reason'] ?? ''));
        if (superAdminDeletionReasonError($reason) !== null) {
            header('Location: ActivityLogs.php?deleted=reason');
            exit();
        }
        $okDel = false;
        if (ensureSuperAdminDeletionTable($connect) && mysqli_begin_transaction($connect)) {
            $stmt = mysqli_prepare($connect, 'DELETE FROM activity_logs WHERE id = ?');
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'i', $actId);
                $okDel = mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) === 1;
                mysqli_stmt_close($stmt);
            }
            $okDel = $okDel && recordSuperAdminDeletion($connect, $userId, (string)($_SESSION['auth_username'] ?? ''), 'activity_log', $actId, 'Activity log #' . $actId, $reason);
            if (!$okDel || !mysqli_commit($connect)) {
                mysqli_rollback($connect);
                $okDel = false;
            }
        }
        $actorName = $_SESSION['auth_username'] ?? '';
        $actorRole = $_SESSION['auth_role'] ?? 'SuperAdmin';
        $description = 'Deleted an activity log entry (#' . $actId . ')';
        if ($okDel) $description = superAdminDeletionLogDescription($description, $reason);
        logSystem($connect, $userId, $actorName, $actorRole, 'System', $description, $okDel ? 'Success' : 'Failed');
        header('Location: ActivityLogs.php?deleted=' . ($okDel ? 'success' : 'error'));
        exit();
    }
}

$activities = [];
$stats = [
    'total' => 0,
    'success' => 0,
    'failed' => 0,
    'week' => 0,
];
$catCounts = [
    'All' => 0,
    'Registration' => 0,
    'Account' => 0,
    'Security' => 0,
    'Attendance' => 0,
    'Activity' => 0,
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

    /* Login and Logout events are shown on the Login Logs page instead. */
    $countSql = "SELECT
                    (SELECT COUNT(*) FROM activity_logs WHERE activity_type NOT IN ('System', 'Login', 'Logout')) AS total,
                    (SELECT COUNT(*) FROM activity_logs WHERE activity_type NOT IN ('System', 'Login', 'Logout') AND activity_status = 'Success') AS success,
                    (SELECT COUNT(*) FROM activity_logs WHERE activity_type NOT IN ('System', 'Login', 'Logout') AND activity_status = 'Failed') AS failed,
                    (SELECT COUNT(*) FROM activity_logs WHERE activity_type NOT IN ('System', 'Login', 'Logout') AND activity_time >= NOW() - INTERVAL 7 DAY) AS week";
    $q = mysqli_query($connect, $countSql);
    if ($q && $r = mysqli_fetch_assoc($q)) {
        $stats['total']   = (int)$r['total'];
        $stats['success'] = (int)$r['success'];
        $stats['failed']  = (int)$r['failed'];
        $stats['week']    = (int)$r['week'];
    }
    $catCounts['All'] = $stats['total'];

    $qCat = mysqli_query($connect, "SELECT activity_type, COUNT(*) AS c FROM activity_logs WHERE activity_type NOT IN ('System', 'Login', 'Logout') GROUP BY activity_type");
    if ($qCat) {
        while ($r = mysqli_fetch_assoc($qCat)) {
            $t = $r['activity_type'] ?? '';
            if (isset($catCounts[$t])) $catCounts[$t] = (int)$r['c'];
        }
    }

$res = mysqli_query($connect, "SELECT a.id, a.user_id, a.username, a.role, a.activity_type, a.description, a.activity_status, a.activity_time, a.ip_address, a.device, a.browser, a.os,
                                           u.user_id AS public_user_id, u.first_name, u.last_name
                                    FROM activity_logs a
                                    LEFT JOIN users u ON u.id = a.user_id
                                    WHERE a.activity_type NOT IN ('System', 'Login', 'Logout')
                                    ORDER BY a.activity_time DESC, a.id DESC
                                    LIMIT 300");
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $activities[] = $row;
        }
    }
    attachDeleteRequestDetailsToActivities($connect, $activities, 'SuperAdmin', $userId);

    $pQ = mysqli_query($connect, "SELECT COUNT(*) AS c FROM users WHERE approval_status = 'Pending'");
    if ($pQ && $pR = mysqli_fetch_assoc($pQ)) {
        $pendingApprovals = (int)$pR['c'];
    }

    $dR = mysqli_query($connect, "SELECT COUNT(*) AS c FROM delete_requests WHERE status = 'Pending'");
    if ($dR && $dRow = mysqli_fetch_assoc($dR)) {
        $pendingDelete = (int)$dRow['c'];
    }

    mysqli_close($connect);
}

$displayName = $fullName !== '' ? htmlspecialchars($fullName) : 'Super Admin';
$initial     = strtoupper(substr(trim($firstName !== '' ? $firstName : 'S'), 0, 1));

function actTypePillClass($type) {
    if ($type === 'Login') return 'pill-blue';
    if ($type === 'Logout') return 'pill-purple';
    if ($type === 'Registration') return 'pill-teal';
    if ($type === 'Account') return 'pill-amber';
    if ($type === 'Security') return 'pill-green';
    if ($type === 'Attendance') return 'pill-teal';
    if ($type === 'Activity') return 'pill-blue';
    return 'pill-red';
}

function actStatusPillClass($status) {
    return ($status === 'Success') ? 'pill-green' : 'pill-red';
}

function actInitial($row) {
    $name = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
    $source = ($name !== '') ? $name : ($row['username'] ?? '?');
    return strtoupper(substr(trim($source), 0, 1));
}

function actDisplayName($row) {
    $name = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
    if ($name !== '') return $name;
    return ($row['username'] ?? 'Unknown');
}

function actIp($ip) {
    return ($ip === '::1') ? '127.0.0.1' : ($ip ?? '-');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activity Logs | UiAttend</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../css/SuperAdmin/ActivityLogs.css?v=1.7">
    <link rel="stylesheet" href="../../css/shared/activity_log_details.css?v=1">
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
            <a href="RegistrationApproval.php" class="side-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m2 10 10-5 10 5-10 5-10-5z"></path>
                    <path d="M6 12.5V17c0 2 12 2 12 0v-4.5"></path>
                    <path d="M22 10v6"></path>
                </svg>
                Pending Registration
                <?php if ($pendingApprovals > 0): ?><span class="side-badge"><?php echo $pendingApprovals; ?></span><?php endif; ?>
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
            <a href="ActivityLogs.php" class="side-item active">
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
                <h3 class="topbar-title">Activity Logs</h3>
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

            <?php if (isset($_GET['deleted']) && $_GET['deleted'] === 'success'): ?>
            <div class="toast-success" id="toastDeleted">
                <div class="toast-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                </div>
                <div class="toast-content">
                    <strong>Activity entry deleted successfully</strong>
                    <span>The activity transaction has been permanently removed.</span>
                </div>
                <button type="button" class="toast-close" onclick="document.getElementById('toastDeleted').style.display='none'" aria-label="Close">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>
            <?php endif; ?>

            <!-- Welcome -->
            <section class="welcome-section">
                <div class="welcome-left">
                    <span class="welcome-badge">SYSTEM</span>
                    <h2 class="welcome-heading">
                        Activity <span class="gradient-text">Logs</span>
                    </h2>
                    <p class="welcome-subtitle">
                        Every transaction across the platform — logins, logouts, registrations, account changes and more.
                    </p>
                </div>
            </section>

            <!-- Activity log table -->
            <section class="dash-grid">
                <div class="dash-card span-12">
                    <div class="dash-card-head">
                        <div>
                            <h3>All System Transactions</h3>
                            <p>Recent activity performed by Super Admins, Admins and Users (latest 300 records shown).</p>
                        </div>
                        <div class="dash-card-actions">
                            <div class="user-search">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                                <input type="search" readonly onpointerdown="this.readOnly=false" onkeydown="this.readOnly=false" id="summary-search" placeholder="Search username, user ID, description or device" autocomplete="off" spellcheck="false" autocapitalize="off">
                            </div>
                            <button type="button" class="btn-export">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                                Export
                            </button>
                        </div>
                    </div>

                    <div class="users-toolbar">
                        <div class="filter-select-wrap">
                            <svg class="filter-select-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon></svg>
                            <select id="activity-filter" class="filter-select" aria-label="Filter logs by activity">
                                <option value="All" selected>All Activities (<?php echo $catCounts['All']; ?>)</option>
                                <option value="Registration">Registration (<?php echo $catCounts['Registration']; ?>)</option>
                                <option value="Account">Account (<?php echo $catCounts['Account']; ?>)</option>
                                <option value="Security">Security (<?php echo $catCounts['Security']; ?>)</option>
                                <option value="Attendance">Attendance (<?php echo $catCounts['Attendance']; ?>)</option>
                                <option value="Activity">Activity (<?php echo $catCounts['Activity']; ?>)</option>
                            </select>
                        </div>

                        <div class="filter-select-wrap">
                            <svg class="filter-select-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon></svg>
                            <select id="activity-role-filter" class="filter-select" aria-label="Filter logs by role">
                                <option value="All" selected>All Roles</option>
                                <option value="SuperAdmin">Super Admin</option>
                                <option value="Admin">Admin</option>
                                <option value="Student">Student</option>
                                <option value="Unknown">Unknown</option>
                            </select>
                        </div>

                        <div class="filter-select-wrap">
                            <svg class="filter-select-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon></svg>
                            <select id="activity-status-filter" class="filter-select" aria-label="Filter logs by status">
                                <option value="All" selected>All Statuses (<?php echo $stats['total']; ?>)</option>
                                <option value="Success">Success (<?php echo $stats['success']; ?>)</option>
                                <option value="Failed">Failed (<?php echo $stats['failed']; ?>)</option>
                            </select>
                        </div>

                        <div class="date-range-filter" aria-label="Filter logs by date range">
                            <label for="date-from">From</label>
                            <input type="date" id="date-from" class="date-filter-input">
                            <label for="date-to">To</label>
                            <input type="date" id="date-to" class="date-filter-input">
                            <button type="button" class="date-clear-btn" id="date-clear" title="Clear date filter" aria-label="Clear date filter">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                            </button>
                        </div>

                    </div>

                    <div class="table-wrap">
                        <table class="dash-table activity-table">
                            <thead>
                                <tr>
                                    <th>User ID</th>
                                    <th>User</th>
                                     <th>Activity</th>
                                     <th>Description</th>
                                     <th>Status</th>
                                     <th>Device</th>
                                     <th>Timestamp</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($activities)): ?>
                                    <tr>
                                        <td colspan="7" class="empty-state">No activity transactions recorded yet.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($activities as $actRow): ?>
                                        <tr data-cat="<?php echo htmlspecialchars($actRow['activity_type']); ?>"
                                            data-status="<?php echo htmlspecialchars($actRow['activity_status']); ?>"
                                            data-role="<?php echo htmlspecialchars(in_array($actRow['role'] ?? '', ['User', 'Student'], true) ? 'Student' : ((string)($actRow['role'] ?? '') !== '' ? (string)$actRow['role'] : 'Unknown')); ?>"
                                            data-user="<?php echo htmlspecialchars(strtolower($actRow['username'] ?? '')); ?>"
                                            data-user-id="<?php echo htmlspecialchars(strtolower($actRow['public_user_id'] ?? '')); ?>"
                                            data-desc="<?php echo htmlspecialchars(strtolower($actRow['description'] ?? '')); ?>"
                                            data-date="<?php echo htmlspecialchars(date('Y-m-d', strtotime($actRow['activity_time']))); ?>"
                                            data-device="<?php echo htmlspecialchars(strtolower(($actRow['device'] ?? '') . ' ' . ($actRow['browser'] ?? '') . ' ' . ($actRow['os'] ?? ''))); ?>">
                                            <td><?php echo ($actRow['public_user_id'] ?? '') !== '' ? htmlspecialchars($actRow['public_user_id']) : '&mdash;'; ?></td>
                                            <td>
                                                <div class="user-cell">
                                                    <span class="user-avatar-sm"><?php echo htmlspecialchars(actInitial($actRow)); ?></span>
                                                    <div class="user-meta">
                                                        <span class="user-name"><?php echo htmlspecialchars(actDisplayName($actRow)); ?></span>
                                                        <span class="user-username">@<?php echo htmlspecialchars($actRow['username'] ?? 'unknown'); ?></span>
                                                        <span class="user-role"><?php echo htmlspecialchars(in_array($actRow['role'] ?? '', ['User', 'Student'], true) ? 'Student' : ((string)($actRow['role'] ?? '') !== '' ? (string)$actRow['role'] : 'Unknown')); ?></span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td><span class="status-pill <?php echo actTypePillClass($actRow['activity_type']); ?>"><?php echo htmlspecialchars($actRow['activity_type']); ?></span></td>
                                            <td class="desc-cell">
                                                <span><?php echo htmlspecialchars($actRow['description'] ?? '-'); ?></span>
                                                <?php
                                                    $detailRequestId = (int)($actRow['detail_request_id'] ?? 0);
                                                    $detailProofMime = (string)($actRow['detail_proof_mime'] ?? '');
                                                    $detailProofName = (string)($actRow['detail_proof_name'] ?? '');
                                                    $detailProofUrl = $detailRequestId > 0 && $detailProofName !== '' && in_array($detailProofMime, ['application/pdf', 'image/jpeg', 'image/png'], true)
                                                        ? '../../server/delete_request_proof.php?request_id=' . $detailRequestId : '';
                                                ?>
                                                <button type="button" class="activity-details-trigger"
                                                    data-activity-description="<?php echo htmlspecialchars($actRow['description'] ?? '-', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"
                                                    data-activity-reason="<?php echo htmlspecialchars($actRow['detail_reason'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"
                                                    data-proof-name="<?php echo htmlspecialchars($detailProofName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"
                                                    data-proof-mime="<?php echo htmlspecialchars($detailProofMime, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"
                                                    data-proof-url="<?php echo htmlspecialchars($detailProofUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>">View details</button>
                                            </td>
                                            <td><span class="status-pill <?php echo actStatusPillClass($actRow['activity_status']); ?>"><?php echo htmlspecialchars($actRow['activity_status']); ?></span></td>
                                            <td>
                                                 <div class="device-cell">
                                                     <?php $dev = $actRow['device'] ?? ''; ?>
                                                     <?php if ($dev !== ''): ?>
                                                     <span class="dev-name"><?php echo htmlspecialchars($dev); ?></span>
                                                     <?php endif; ?>
                                                     <span class="dev-detail"><?php echo htmlspecialchars(($actRow['browser'] ?? 'Unknown') . ' / ' . ($actRow['os'] ?? 'Unknown')); ?></span>
                                                 </div>
                                             </td>
                                            <td><span class="dt-top"><?php echo date('M j, Y', strtotime($actRow['activity_time'])); ?></span><span class="dt-sub"><?php echo date('g:i A', strtotime($actRow['activity_time'])); ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <tr id="no-filter-match" style="display:none;">
                                        <td colspan="7" class="empty-state">No activity entries found for this filter.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="pagination" id="activity-pagination"></div>
                </div>
            </section>

        </main>

        <?php include __DIR__ . '/../shared/activity_log_details_modal.php'; ?>

        <footer class="footer">
            &copy; <?php echo date('Y'); ?> UiAttend. All Rights Reserved.
        </footer>
    </div>

    <script src="../../javascript/shared/notifications.js?v=1.2"></script>
    <script src="../../javascript/shared/table_export.js?v=1"></script>
    <script src="../../javascript/SuperAdmin/ActivityLogs.js?v=1.8.1"></script>
    <script src="../../javascript/shared/activity_log_details.js?v=1"></script>
</body>
</html>
