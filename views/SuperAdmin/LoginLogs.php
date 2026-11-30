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
require_once __DIR__ . '/../../server/superadmin_deletion.php';

/* Handle delete log POST */
if ((isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') && isset($_POST['action']) && $_POST['action'] === 'delete_log') {
    $logId = isset($_POST['log_id']) ? (int)$_POST['log_id'] : 0;
    $logSource = $_POST['log_source'] ?? 'login';
    if ($logId > 0 && $connect) {
        $reason = trim((string)($_POST['reason'] ?? ''));
        if (superAdminDeletionReasonError($reason) !== null) {
            header('Location: LoginLogs.php?deleted=reason');
            exit();
        }
        $logSource = $logSource === 'logout' ? 'logout' : 'login';
        $okDel = false;
        if (ensureSuperAdminDeletionTable($connect) && mysqli_begin_transaction($connect)) {
            $sql = $logSource === 'logout'
                ? "DELETE FROM activity_logs WHERE id = ? AND activity_type = 'Logout'"
                : 'DELETE FROM login_logs WHERE id = ?';
            $stmt = mysqli_prepare($connect, $sql);
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'i', $logId);
                $okDel = mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) === 1;
                mysqli_stmt_close($stmt);
            }
            $okDel = $okDel && recordSuperAdminDeletion($connect, $userId, (string)($_SESSION['auth_username'] ?? ''), $logSource . '_log', $logId, ucfirst($logSource) . ' log #' . $logId, $reason);
            if (!$okDel || !mysqli_commit($connect)) {
                mysqli_rollback($connect);
                $okDel = false;
            }
        }
        $actorName = $_SESSION['auth_username'] ?? '';
        $actorRole = $_SESSION['auth_role'] ?? 'SuperAdmin';
        $description = 'Deleted a ' . $logSource . ' log entry (#' . $logId . ')';
        if ($okDel) $description = superAdminDeletionLogDescription($description, $reason);
        logSystem($connect, $userId, $actorName, $actorRole, 'System', $description, $okDel ? 'Success' : 'Failed');
        header('Location: LoginLogs.php?deleted=' . ($okDel ? 'success' : 'error'));
        exit();
    }
}

$logs = [];
$stats = [
    'total' => 0,
    'login' => 0,
    'logout' => 0,
    'success' => 0,
    'failed' => 0,
    'locked' => 0,
    'blocked' => 0,
    'rejected' => 0,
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

    $countSql = "SELECT
                    ((SELECT COUNT(*) FROM login_logs) + (SELECT COUNT(*) FROM activity_logs WHERE activity_type = 'Logout')) AS total,
                    (SELECT COUNT(*) FROM login_logs) AS login,
                    (SELECT COUNT(*) FROM activity_logs WHERE activity_type = 'Logout') AS logout,
                    ((SELECT COUNT(*) FROM login_logs WHERE login_status = 'Success') + (SELECT COUNT(*) FROM activity_logs WHERE activity_type = 'Logout' AND IFNULL(activity_status, 'Success') = 'Success')) AS success,
                    ((SELECT COUNT(*) FROM login_logs WHERE login_status = 'Failed') + (SELECT COUNT(*) FROM activity_logs WHERE activity_type = 'Logout' AND activity_status = 'Failed')) AS failed,
                    (SELECT COUNT(*) FROM login_logs WHERE login_status = 'Locked') AS locked,
                    (SELECT COUNT(*) FROM login_logs WHERE login_status = 'Blocked') AS blocked,
                    (SELECT COUNT(*) FROM login_logs WHERE login_status = 'Rejected') AS rejected";
    $q = mysqli_query($connect, $countSql);
    if ($q && $r = mysqli_fetch_assoc($q)) {
        $stats['total']    = (int)$r['total'];
        $stats['login']    = (int)$r['login'];
        $stats['logout']   = (int)$r['logout'];
        $stats['success']  = (int)$r['success'];
        $stats['failed']   = (int)$r['failed'];
        $stats['locked']   = (int)$r['locked'];
        $stats['blocked']  = (int)$r['blocked'];
        $stats['rejected'] = (int)$r['rejected'];
    }

    $res = mysqli_query($connect, "SELECT *
                                   FROM (
                                       SELECT ll.id, 'login' AS log_source, ll.user_id, ll.username, u.role AS role, ll.login_status, ll.login_time, ll.ip_address, ll.device, ll.browser, ll.os,
                                              u.user_id AS public_user_id, u.first_name, u.last_name
                                       FROM login_logs ll
                                       LEFT JOIN users u ON u.id = ll.user_id
                                       UNION ALL
                                       SELECT al.id, 'logout' AS log_source, al.user_id, al.username, u.role AS role, IFNULL(NULLIF(al.activity_status, ''), 'Success') AS login_status, al.activity_time AS login_time, al.ip_address, al.device, al.browser, al.os,
                                              u.user_id AS public_user_id, u.first_name, u.last_name
                                       FROM activity_logs al
                                       LEFT JOIN users u ON u.id = al.user_id
                                       WHERE al.activity_type = 'Logout'
                                   ) AS combined_logs
                                   ORDER BY login_time DESC, id DESC
                                   LIMIT 300");
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $logs[] = $row;
        }
    }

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

function statusPillClass($status) {
    if ($status === 'Success') return 'pill-green';
    if ($status === 'Locked') return 'pill-amber';
    if ($status === 'Blocked') return 'pill-purple';
    return 'pill-red';
}

function logTypeLabel($row) {
    return (($row['log_source'] ?? '') === 'logout') ? 'Logout' : 'Login';
}

function typePillClass($type) {
    return $type === 'Logout' ? 'pill-purple' : 'pill-blue';
}

function logInitial($row) {
    $name = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
    $source = ($name !== '') ? $name : ($row['username'] ?? '?');
    return strtoupper(substr(trim($source), 0, 1));
}

function logDisplayName($row) {
    $name = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
    if ($name !== '') return $name;
    return ($row['username'] ?? 'Unknown');
}

function ipDisplay($ip) {
    return ($ip === '::1') ? '127.0.0.1' : ($ip ?? '-');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Logs | UiAttend</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../css/SuperAdmin/LoginLogs.css?v=1.9">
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
            <a href="LoginLogs.php" class="side-item active">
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
                <h3 class="topbar-title">Login Logs</h3>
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
                    <strong>Log entry deleted successfully</strong>
                    <span>The login transaction has been permanently removed.</span>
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
                        Login <span class="gradient-text">Logs</span>
                    </h2>
                    <p class="welcome-subtitle">
                        Every sign-in and logout event tracked: who, when, from which device, and what happened.
                    </p>
                </div>
            </section>

            <!-- Login logs table -->
            <section class="dash-grid">
                <div class="dash-card span-12">
                    <div class="dash-card-head">
                        <div>
                            <h3>All Sign-in and Logout Transactions</h3>
                            <p>Recent login and logout activity across the platform (latest 300 records shown).</p>
                        </div>
                        <div class="dash-card-actions">
                            <div class="user-search">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                                <input type="search" readonly onpointerdown="this.readOnly=false" onkeydown="this.readOnly=false" id="log-search" placeholder="Search username, user ID or IP" autocomplete="off" spellcheck="false" autocapitalize="off">
                            </div>
                            <button type="button" class="btn-export">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                                Export
                            </button>
                        </div>
                    </div>

                    <div class="users-toolbar">
                        <div class="filter-select-wrap">
                            <svg class="filter-select-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                            <select id="login-type-filter" class="filter-select" aria-label="Filter logs by type">
                                <option value="All" selected>All Types (<?php echo $stats['total']; ?>)</option>
                                <option value="Login">Login (<?php echo $stats['login']; ?>)</option>
                                <option value="Logout">Logout (<?php echo $stats['logout']; ?>)</option>
                            </select>
                        </div>
                        <div class="filter-select-wrap">
                            <svg class="filter-select-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon></svg>
                            <select id="login-role-filter" class="filter-select" aria-label="Filter logs by role">
                                <option value="All" selected>All Roles</option>
                                <option value="SuperAdmin">Super Admin</option>
                                <option value="Admin">Admin</option>
                                <option value="Student">Student</option>
                                <option value="Unknown">Unknown</option>
                            </select>
                        </div>
                        <div class="filter-select-wrap">
                            <svg class="filter-select-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon></svg>
                            <select id="login-filter" class="filter-select" aria-label="Filter logs by status">
                                <option value="All" selected>All Statuses (<?php echo $stats['total']; ?>)</option>
                                <option value="Success">Success (<?php echo $stats['success']; ?>)</option>
                                <option value="Failed">Failed (<?php echo $stats['failed']; ?>)</option>
                                <option value="Locked">Locked (<?php echo $stats['locked']; ?>)</option>
                                <option value="Blocked">Blocked (<?php echo $stats['blocked']; ?>)</option>
                                <option value="Rejected">Rejected (<?php echo $stats['rejected']; ?>)</option>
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
                        <table class="dash-table logs-table">
                            <thead>
                                <tr>
                                    <th>User ID</th>
                                    <th>User</th>
                                    <th>Type</th>
                                    <th>Status</th>
                                    <th>Device</th>
                                    <th>Browser</th>
                                    <th>OS</th>
                                    <th>IP Address</th>
                                    <th>Timestamp</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($logs)): ?>
                                    <tr>
                                        <td colspan="9" class="empty-state">No login transactions recorded yet.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($logs as $log): ?>
                                        <?php $logType = logTypeLabel($log); ?>
                                        <tr data-type="<?php echo htmlspecialchars($logType); ?>"
                                            data-status="<?php echo htmlspecialchars($log['login_status']); ?>"
                                            data-role="<?php echo htmlspecialchars(in_array($log['role'] ?? '', ['User', 'Student'], true) ? 'Student' : ((string)($log['role'] ?? '') !== '' ? (string)$log['role'] : 'Unknown')); ?>"
                                            data-user="<?php echo htmlspecialchars(strtolower($log['username'] ?? '')); ?>"
                                            data-user-id="<?php echo htmlspecialchars(strtolower($log['public_user_id'] ?? '')); ?>"
                                            data-date="<?php echo htmlspecialchars(date('Y-m-d', strtotime($log['login_time']))); ?>"
                                            data-ip="<?php echo htmlspecialchars(strtolower(ipDisplay($log['ip_address']))); ?>">
                                            <td><?php echo ($log['public_user_id'] ?? '') !== '' ? htmlspecialchars($log['public_user_id']) : '&mdash;'; ?></td>
                                            <td>
                                                <div class="user-cell">
                                                    <span class="user-avatar-sm"><?php echo htmlspecialchars(logInitial($log)); ?></span>
                                                    <div class="user-meta">
                                                        <span class="user-name"><?php echo htmlspecialchars(logDisplayName($log)); ?></span>
                                                        <span class="user-username">@<?php echo htmlspecialchars($log['username'] ?? 'unknown'); ?></span>
                                                        <span class="user-role"><?php echo htmlspecialchars(in_array($log['role'] ?? '', ['User', 'Student'], true) ? 'Student' : ((string)($log['role'] ?? '') !== '' ? (string)$log['role'] : 'Unknown')); ?></span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td><span class="status-pill <?php echo typePillClass($logType); ?>"><?php echo htmlspecialchars($logType); ?></span></td>
                                            <td><span class="status-pill <?php echo statusPillClass($log['login_status']); ?>"><?php echo htmlspecialchars($log['login_status']); ?></span></td>
                                            <td><?php echo htmlspecialchars($log['device'] ?? 'Unknown Device'); ?></td>
                                            <td><?php echo htmlspecialchars($log['browser'] ?? 'Unknown'); ?></td>
                                            <td><?php echo htmlspecialchars($log['os'] ?? 'Unknown'); ?></td>
                                            <td class="ip-cell"><?php echo htmlspecialchars(ipDisplay($log['ip_address'])); ?></td>
                                            <td><?php echo date('M j, Y g:i A', strtotime($log['login_time'])); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <tr id="no-filter-match" style="display:none;">
                                        <td colspan="9" class="empty-state">No log entries found for this filter.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="pagination" id="logs-pagination"></div>
                </div>
            </section>

        </main>

        <footer class="footer">
            &copy; <?php echo date('Y'); ?> UiAttend. All Rights Reserved.
        </footer>
    </div>

    <script src="../../javascript/shared/notifications.js?v=1.2"></script>
    <script src="../../javascript/shared/table_export.js?v=1"></script>
    <script src="../../javascript/SuperAdmin/LoginLogs.js?v=1.9.1"></script>
</body>
</html>
