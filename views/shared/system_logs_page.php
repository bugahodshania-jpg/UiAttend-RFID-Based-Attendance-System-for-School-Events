<?php
$systemLogsPortal = ($systemLogsPortal ?? '') === 'SuperAdmin' ? 'SuperAdmin' : 'Admin';
$isSuperLogs = $systemLogsPortal === 'SuperAdmin';
$userId = (int)($_SESSION['auth_user_id'] ?? 0);
$authRole = $_SESSION['auth_role'] ?? $systemLogsPortal;
$roleMap = ['SuperAdmin' => 'Super Admin', 'Admin' => 'Admin', 'User' => 'Student', 'Student' => 'Student'];
$roleLabel = $roleMap[$authRole] ?? ($isSuperLogs ? 'Super Admin' : 'Admin');
$dashboardHref = $isSuperLogs ? 'SuperAdminDashboard.php' : 'AdminDashboard.php';
$logsCss = $isSuperLogs ? '../../css/SuperAdmin/ActivityLogs.css?v=1.7' : '../../css/Admin/ActivityLogs.css?v=2.3';
$logsJs = $isSuperLogs ? '../../javascript/SuperAdmin/ActivityLogs.js?v=1.8.1' : '../../javascript/Admin/ActivityLogs.js?v=2.1.1';

$firstName = '';
$lastName = '';
$fullName = '';
$username = '';
$pendingApprovals = 0;
$pendingDelete = 0;
$myDeletePending = 0;
$systemLogs = [];
$catCounts = ['All' => 0, 'Email' => 0, 'OTP' => 0, 'Session' => 0, 'System' => 0];
$statusCounts = ['All' => 0, 'Success' => 0, 'Failed' => 0];

require_once __DIR__ . '/../../server/db.php';

if ($connect) {
    ensureSystemLogsTable($connect);
    if ($stmt = mysqli_prepare($connect, "SELECT first_name, last_name, username FROM users WHERE id = ? LIMIT 1")) {
        mysqli_stmt_bind_param($stmt, 'i', $userId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if ($res && ($row = mysqli_fetch_assoc($res))) {
            $firstName = (string)($row['first_name'] ?? '');
            $lastName = (string)($row['last_name'] ?? '');
            $fullName = trim($firstName . ' ' . $lastName);
            $username = (string)($row['username'] ?? '');
        }
        mysqli_stmt_close($stmt);
    }

    $visibleLogWhere = "(log_category IN ('Email', 'OTP', 'Session') OR (log_category = 'System' AND log_status = 'Failed'))";
    if (!$isSuperLogs) {
        $visibleLogWhere .= " AND role IN ('Admin', 'User', 'Student')";
    }
    /* The list query joins users, which also has role/username/device columns, so its predicate
       must be qualified with the system_logs alias to avoid an ambiguous-column error. */
    $visibleLogWhereList = "(s.log_category IN ('Email', 'OTP', 'Session') OR (s.log_category = 'System' AND s.log_status = 'Failed'))";
    if (!$isSuperLogs) {
        $visibleLogWhereList .= " AND s.role IN ('Admin', 'User', 'Student')";
    }
    $countSql = "SELECT
                    (SELECT COUNT(*) FROM system_logs WHERE $visibleLogWhere) AS total,
                    (SELECT COUNT(*) FROM system_logs WHERE $visibleLogWhere AND log_category = 'Email') AS email_count,
                    (SELECT COUNT(*) FROM system_logs WHERE $visibleLogWhere AND log_category = 'OTP') AS otp_count,
                    (SELECT COUNT(*) FROM system_logs WHERE $visibleLogWhere AND log_category = 'Session') AS session_count,
                    (SELECT COUNT(*) FROM system_logs WHERE $visibleLogWhere AND log_category = 'System') AS system_count,
                    (SELECT COUNT(*) FROM system_logs WHERE $visibleLogWhere AND log_status = 'Success') AS success_count,
                    (SELECT COUNT(*) FROM system_logs WHERE $visibleLogWhere AND log_status = 'Failed') AS failed_count";
    $q = mysqli_query($connect, $countSql);
    if ($q && ($r = mysqli_fetch_assoc($q))) {
        $catCounts['All'] = (int)$r['total'];
        $catCounts['Email'] = (int)$r['email_count'];
        $catCounts['OTP'] = (int)$r['otp_count'];
        $catCounts['Session'] = (int)$r['session_count'];
        $catCounts['System'] = (int)$r['system_count'];
        $statusCounts['All'] = (int)$r['total'];
        $statusCounts['Success'] = (int)$r['success_count'];
        $statusCounts['Failed'] = (int)$r['failed_count'];
    }

    $res = mysqli_query($connect, "SELECT s.id, s.user_id, s.username, s.role, s.log_category, s.description, s.log_status, s.logged_at, s.device, s.browser, s.os,
                                          u.user_id AS public_user_id, u.first_name, u.last_name
                                   FROM system_logs s
                                   LEFT JOIN users u ON u.id = s.user_id
                                   WHERE $visibleLogWhereList
                                   ORDER BY s.logged_at DESC, s.id DESC
                                   LIMIT 300");
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $systemLogs[] = $row;
        }
    }

    $pQ = mysqli_query($connect, "SELECT COUNT(*) AS c FROM users WHERE approval_status = 'Pending'");
    if ($pQ && ($pR = mysqli_fetch_assoc($pQ))) {
        $pendingApprovals = (int)$pR['c'];
    }
    if ($isSuperLogs) {
        $dR = mysqli_query($connect, "SELECT COUNT(*) AS c FROM delete_requests WHERE status = 'Pending'");
        if ($dR && ($dRow = mysqli_fetch_assoc($dR))) {
            $pendingDelete = (int)$dRow['c'];
        }
    } else {
        $dR = mysqli_query($connect, "SELECT COUNT(*) AS c FROM delete_requests WHERE requested_by = " . (int)$userId . " AND status = 'Pending'");
        if ($dR && ($dRow = mysqli_fetch_assoc($dR))) {
            $myDeletePending = (int)$dRow['c'];
        }
    }
}

$displayName = $fullName !== '' ? htmlspecialchars($fullName) : htmlspecialchars($isSuperLogs ? 'Super Admin' : 'Admin');
$initial = strtoupper(substr(trim($firstName !== '' ? $firstName : 'S'), 0, 1));

function systemLogTypeClass($type) {
    if ($type === 'Email') return 'pill-blue';
    if ($type === 'OTP') return 'pill-amber';
    if ($type === 'Session') return 'pill-teal';
    return 'pill-amber';
}
function systemLogStatusClass($status) {
    return $status === 'Success' ? 'pill-green' : 'pill-red';
}
function systemLogInitial($row) {
    $name = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
    $source = $name !== '' ? $name : ($row['username'] ?? '?');
    return strtoupper(substr(trim($source), 0, 1));
}
function systemLogDisplayName($row) {
    $name = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
    if ($name !== '') {
        return $name;
    }
    $username = trim((string)($row['username'] ?? ''));
    return $username !== '' ? $username : 'System';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Logs | UiAttend</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo $logsCss; ?>">
    <?php if ($isSuperLogs): ?>
    <link rel="stylesheet" href="../../css/shared/notifications.css?v=1.2">
    <?php endif; ?>
</head>
<body>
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
            <a href="<?php echo $dashboardHref; ?>" class="side-item">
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
            <?php if ($isSuperLogs): ?>
            <a href="DeleteRequest.php" class="side-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="3 6 5 6 21 6"></polyline>
                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                </svg>
                Delete Request
                <?php if ($pendingDelete > 0): ?><span class="side-badge badge-red"><?php echo $pendingDelete; ?></span><?php endif; ?>
            </a>
            <?php else: ?>
            <a href="MyDeleteRequest.php" class="side-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="3 6 5 6 21 6"></polyline>
                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                </svg>
                My Delete Request
                <?php if ($myDeletePending > 0): ?><span class="side-badge badge-red"><?php echo $myDeletePending; ?></span><?php endif; ?>
            </a>
            <?php endif; ?>
            <?php include __DIR__ . '/attendance_nav.php'; ?>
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
            <?php include __DIR__ . '/system_logs_nav.php'; ?>
        </nav>
        <div class="sidebar-footer">
            <button type="button" class="side-user" id="profile-btn" aria-haspopup="true" aria-expanded="false">
                <span class="avatar"><?php echo $initial; ?></span>
                <div class="side-user-info">
                    <span class="side-user-name"><?php echo $displayName; ?></span>
                    <span class="side-user-role"><?php echo htmlspecialchars($roleLabel); ?></span>
                </div>
                <span class="side-user-chevron">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="9 18 15 12 9 6"></polyline>
                    </svg>
                </span>
            </button>
            <div class="account-popover" id="account-drawer" aria-hidden="true">
                <div class="account-head">
                    <span class="avatar avatar-lg"><?php echo $initial; ?></span>
                    <div class="account-id">
                        <h4><?php echo $displayName; ?></h4>
                        <p><?php echo htmlspecialchars($roleLabel); ?></p>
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
    <div class="main-wrapper">
        <header class="topbar">
            <div class="topbar-left">
                <button class="menu-toggle" id="menu-toggle" aria-label="Toggle menu">
                    <span></span><span></span><span></span>
                </button>
                <h3 class="topbar-title">System Logs</h3>
            </div>
            <div class="topbar-right">
                <?php include __DIR__ . '/attendance_status_pill.php'; ?>
                <script src="../../javascript/shared/table_page_size.js?v=1.1"></script>
                <?php if ($isSuperLogs) { include __DIR__ . '/../SuperAdmin/_notification_bell.php'; } ?>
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
        <main class="main-content">
            <section class="welcome-section">
                <div class="welcome-left">
                    <span class="welcome-badge">SYSTEM</span>
                    <h2 class="welcome-heading">System <span class="gradient-text">Logs</span></h2>
                    <p class="welcome-subtitle">Email delivery, sessions and codes, attendance actions, schedules, concerns, and deletion events.</p>
                </div>
            </section>
            <section class="dash-grid">
                <div class="dash-card span-12">
                    <div class="dash-card-head">
                        <div>
                            <h3>Automatic Events</h3>
                            <p>Email delivery, OTP verification, session locks and expirations, and system failures (latest 300 records shown).</p>
                        </div>
                        <div class="dash-card-actions">
                            <div class="user-search">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                                <input type="search" readonly onpointerdown="this.readOnly=false" onkeydown="this.readOnly=false" id="summary-search" placeholder="Search username, user ID, description or device" autocomplete="off" spellcheck="false" autocapitalize="off">
                            </div>
                            <button type="button" class="btn-export" id="btn-export-system">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                                Export
                            </button>
                        </div>
                    </div>
                    <div class="users-toolbar">
                        <div class="filter-select-wrap">
                            <svg class="filter-select-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon></svg>
                            <select id="activity-filter" class="filter-select" aria-label="Filter system logs">
                                <option value="All" selected>All Events (<?php echo $catCounts['All']; ?>)</option>
                                <option value="Email">Email (<?php echo $catCounts['Email']; ?>)</option>
                                <option value="OTP">OTP (<?php echo $catCounts['OTP']; ?>)</option>
                                <option value="Session">Session (<?php echo $catCounts['Session']; ?>)</option>
                                <option value="System">System (<?php echo $catCounts['System']; ?>)</option>
                            </select>
                        </div>
                        <div class="filter-select-wrap">
                            <svg class="filter-select-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon></svg>
                            <select id="activity-role-filter" class="filter-select" aria-label="Filter system logs by role">
                                <option value="All" selected>All Roles</option>
                                <?php if ($isSuperLogs): ?><option value="SuperAdmin">Super Admin</option><?php endif; ?>
                                <option value="Admin">Admin</option>
                                <option value="Student">Student</option>
                                <?php if ($isSuperLogs): ?><option value="System">System</option><?php endif; ?>
                            </select>
                        </div>
                        <div class="filter-select-wrap">
                            <svg class="filter-select-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon></svg>
                            <select id="activity-status-filter" class="filter-select" aria-label="Filter system logs by status">
                                <option value="All" selected>All Statuses (<?php echo $statusCounts['All']; ?>)</option>
                                <option value="Success">Success (<?php echo $statusCounts['Success']; ?>)</option>
                                <option value="Failed">Failed (<?php echo $statusCounts['Failed']; ?>)</option>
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
                                    <th>Event</th>
                                    <th>Description</th>
                                    <th>Status</th>
                                    <th>Device</th>
                                    <th>Timestamp</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($systemLogs)): ?>
                                    <tr>
                                        <td colspan="7" class="empty-state">No system events recorded yet.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($systemLogs as $logRow): ?>
                                        <tr data-cat="<?php echo htmlspecialchars((string)$logRow['log_category']); ?>"
                                            data-status="<?php echo htmlspecialchars((string)($logRow['log_status'] ?? '')); ?>"
                                            data-role="<?php echo htmlspecialchars(in_array($logRow['role'] ?? '', ['User', 'Student'], true) ? 'Student' : (trim((string)($logRow['role'] ?? '')) !== '' ? (string)$logRow['role'] : 'System')); ?>"
                                            data-user="<?php echo htmlspecialchars(strtolower((string)($logRow['username'] ?? ''))); ?>"
                                            data-user-id="<?php echo htmlspecialchars(strtolower((string)($logRow['public_user_id'] ?? ''))); ?>"
                                            data-desc="<?php echo htmlspecialchars(strtolower((string)($logRow['description'] ?? ''))); ?>"
                                            data-date="<?php echo htmlspecialchars(date('Y-m-d', strtotime((string)$logRow['logged_at']))); ?>"
                                            data-device="<?php echo htmlspecialchars(strtolower((string)($logRow['device'] ?? '') . ' ' . (string)($logRow['browser'] ?? '') . ' ' . (string)($logRow['os'] ?? ''))); ?>">
                                            <td><?php echo ($logRow['public_user_id'] ?? '') !== '' ? htmlspecialchars((string)$logRow['public_user_id']) : '&mdash;'; ?></td>
                                            <td>
                                                <div class="user-cell">
                                                    <span class="user-avatar-sm"><?php echo htmlspecialchars(systemLogInitial($logRow)); ?></span>
                                                    <div class="user-meta">
                                                        <span class="user-name"><?php echo htmlspecialchars(systemLogDisplayName($logRow)); ?></span>
                                                        <span class="user-username">@<?php echo htmlspecialchars(trim((string)($logRow['username'] ?? '')) !== '' ? (string)$logRow['username'] : 'system'); ?></span>
                                                        <span class="user-role"><?php echo htmlspecialchars(in_array($logRow['role'] ?? '', ['User', 'Student'], true) ? 'Student' : (trim((string)($logRow['role'] ?? '')) !== '' ? (string)$logRow['role'] : 'System')); ?></span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td><span class="status-pill <?php echo systemLogTypeClass($logRow['log_category']); ?>"><?php echo htmlspecialchars((string)$logRow['log_category']); ?></span></td>
                                            <td class="desc-cell"><?php echo htmlspecialchars((string)($logRow['description'] ?? '-')); ?></td>
                                            <td><span class="status-pill <?php echo systemLogStatusClass($logRow['log_status']); ?>"><?php echo htmlspecialchars((string)$logRow['log_status']); ?></span></td>
                                            <td>
                                                <div class="device-cell">
                                                    <?php if (($logRow['device'] ?? '') !== ''): ?>
                                                    <span class="dev-name"><?php echo htmlspecialchars((string)$logRow['device']); ?></span>
                                                    <?php endif; ?>
                                                    <span class="dev-detail"><?php echo htmlspecialchars((string)(($logRow['browser'] ?? 'Unknown') . ' / ' . ($logRow['os'] ?? 'Unknown'))); ?></span>
                                                </div>
                                            </td>
                                            <td><span class="dt-top"><?php echo date('M j, Y', strtotime((string)$logRow['logged_at'])); ?></span><span class="dt-sub"><?php echo date('g:i A', strtotime((string)$logRow['logged_at'])); ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <tr id="no-filter-match" style="display:none;">
                                        <td colspan="7" class="empty-state">No system events match this filter.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="pagination" id="activity-pagination"></div>
                </div>
            </section>
        </main>
        <footer class="footer">&copy; <?php echo date('Y'); ?> UiAttend. All Rights Reserved.</footer>
    </div>
    <?php if ($isSuperLogs): ?>
    <script src="../../javascript/shared/notifications.js?v=1.2"></script>
    <?php endif; ?>
    <script src="../../javascript/shared/table_export.js?v=1"></script>
    <script src="<?php echo $logsJs; ?>"></script>
</body>
</html>
