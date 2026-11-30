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
$roleLabel = $roleMap[$authRole] ?? 'User';

$firstName = '';
$lastName  = '';
$fullName  = '';
$username  = '';
$email     = '';

require_once __DIR__ . '/../../server/db.php';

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
                    ((SELECT COUNT(*) FROM login_logs WHERE user_id = ?) + (SELECT COUNT(*) FROM activity_logs WHERE user_id = ? AND activity_type = 'Logout')) AS total,
                    (SELECT COUNT(*) FROM login_logs WHERE user_id = ?) AS login,
                    (SELECT COUNT(*) FROM activity_logs WHERE user_id = ? AND activity_type = 'Logout') AS logout,
                    (SELECT COUNT(*) FROM login_logs WHERE user_id = ? AND login_status = 'Success') AS success,
                    (SELECT COUNT(*) FROM login_logs WHERE user_id = ? AND login_status = 'Failed') AS failed,
                    (SELECT COUNT(*) FROM login_logs WHERE user_id = ? AND login_status = 'Locked') AS locked,
                    (SELECT COUNT(*) FROM login_logs WHERE user_id = ? AND login_status = 'Blocked') AS blocked,
                    (SELECT COUNT(*) FROM login_logs WHERE user_id = ? AND login_status = 'Rejected') AS rejected";
    $q = mysqli_prepare($connect, $countSql);
    if ($q) {
        mysqli_stmt_bind_param($q, 'iiiiiiiii', $userId, $userId, $userId, $userId, $userId, $userId, $userId, $userId, $userId);
        mysqli_stmt_execute($q);
        $r = mysqli_stmt_get_result($q);
        if ($r && $row = mysqli_fetch_assoc($r)) {
            $stats['total']    = (int)$row['total'];
            $stats['login']    = (int)$row['login'];
            $stats['logout']   = (int)$row['logout'];
            $stats['success']  = (int)$row['success'];
            $stats['failed']   = (int)$row['failed'];
            $stats['locked']   = (int)$row['locked'];
            $stats['blocked']  = (int)$row['blocked'];
            $stats['rejected'] = (int)$row['rejected'];
        }
        mysqli_stmt_close($q);
    }

    $stmtLogs = mysqli_prepare($connect, "SELECT *
                                          FROM (
                                              SELECT id, 'login' AS log_source, user_id, username, login_status, login_time, ip_address, device, browser, os
                                              FROM login_logs
                                              WHERE user_id = ?
                                              UNION ALL
                                              SELECT id, 'logout' AS log_source, user_id, username, IFNULL(NULLIF(activity_status, ''), 'Success') AS login_status, activity_time AS login_time, ip_address, device, browser, os
                                              FROM activity_logs
                                              WHERE user_id = ? AND activity_type = 'Logout'
                                          ) AS combined_logs
                                          ORDER BY login_time DESC, id DESC
                                          LIMIT 300");
    if ($stmtLogs) {
        mysqli_stmt_bind_param($stmtLogs, 'ii', $userId, $userId);
        mysqli_stmt_execute($stmtLogs);
        $res = mysqli_stmt_get_result($stmtLogs);
        if ($res) {
            while ($row = mysqli_fetch_assoc($res)) {
                $logs[] = $row;
            }
        }
        mysqli_stmt_close($stmtLogs);
    }

    mysqli_close($connect);
}

$displayName = $fullName !== '' ? htmlspecialchars($fullName) : 'Member';
$initial     = strtoupper(substr(trim($firstName !== '' ? $firstName : 'U'), 0, 1));
$showUser    = $username !== '' ? htmlspecialchars($username) : '—';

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

function ipDisplay($ip) {
    return ($ip === '::1') ? '127.0.0.1' : ($ip ?? '-');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Login Logs | UiAttend</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../css/User/LoginLogs.css?v=1.0">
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
                <h3 class="topbar-title">Login Logs</h3>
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

            <!-- Welcome -->
            <section class="welcome-section">
                <div class="welcome-left">
                    <span class="welcome-badge">MY LOGS</span>
                    <h2 class="welcome-heading">
                        My Login <span class="gradient-text">Logs</span>
                    </h2>
                    <p class="welcome-subtitle">
                        Your sign-in and logout history for this account.
                    </p>
                </div>
            </section>

            <!-- Stats (own account only) -->
            <section class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon icon-blue">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path>
                            <polyline points="10 17 15 12 10 7"></polyline>
                            <line x1="15" y1="12" x2="3" y2="12"></line>
                        </svg>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value"><?php echo $stats['total']; ?></span>
                        <span class="stat-label">My Logs</span>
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
                        <span class="stat-value"><?php echo $stats['success']; ?></span>
                        <span class="stat-label">Successful</span>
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
                        <span class="stat-value"><?php echo $stats['failed']; ?></span>
                        <span class="stat-label">Failed</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon icon-purple">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                        </svg>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value"><?php echo $stats['blocked'] + $stats['locked']; ?></span>
                        <span class="stat-label">Blocked / Locked</span>
                    </div>
                </div>
            </section>

            <!-- Login logs table -->
            <section class="dash-grid">
                <div class="dash-card span-12">
                    <div class="dash-card-head">
                        <div>
                            <h3>My Sign-in and Logout Transactions</h3>
                            <p>Your recent login and logout activity (latest 300 records shown).</p>
                        </div>
                    </div>

                    <div class="users-toolbar">
                        <div class="filter-select-wrap">
                            <svg class="filter-select-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                            <select id="month-filter" class="filter-select" aria-label="Filter by month"></select>
                        </div>
                        <div class="filter-select-wrap">
                            <svg class="filter-select-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                            <select id="date-filter" class="filter-select" aria-label="Filter by date"></select>
                        </div>
                    </div>

                    <div class="table-wrap">
                        <table class="dash-table logs-table">
                            <thead>
                                <tr>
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
                                        <td colspan="8" class="empty-state">No login transactions recorded yet.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($logs as $log): ?>
                                        <?php $logType = logTypeLabel($log); ?>
                                        <tr data-month="<?php echo date('Y-m', strtotime($log['login_time'])); ?>"
                                            data-date="<?php echo date('Y-m-d', strtotime($log['login_time'])); ?>">
                                            <td>
                                                <div class="user-cell">
                                                    <span class="user-avatar-sm"><?php echo htmlspecialchars($initial); ?></span>
                                                    <div class="user-meta">
                                                        <span class="user-name"><?php echo htmlspecialchars($displayName); ?></span>
                                                        <span class="user-username">@<?php echo htmlspecialchars($username !== '' ? $username : 'you'); ?></span>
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
                                        <td colspan="8" class="empty-state">No login entries found for this month or date.</td>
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

    <script src="../../javascript/User/LoginLogs.js?v=1.0.1"></script>
</body>
</html>
