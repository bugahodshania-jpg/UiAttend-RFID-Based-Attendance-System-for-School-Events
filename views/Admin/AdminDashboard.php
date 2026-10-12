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
require_once __DIR__ . '/../../server/attendance_concerns.php';

$adminPrivileges = $connect ? getAdminPrivileges($connect, $userId) : getDefaultAdminPrivileges();
$canManageUsers = !empty($adminPrivileges['can_edit_user'])
    || !empty($adminPrivileges['can_block_user'])
    || !empty($adminPrivileges['can_request_deletion']);
$canApproveRegistration = !empty($adminPrivileges['can_approve_registration']);

$stats = [
    'total_users' => 0,
    'total_admins' => 0,
    'new_this_week' => 0,
    'pending' => 0,
];
$donutPct = 0;
$weekData = [];
$recentRows = [];
$activityDays = [];
$isOrganizationAdmin = false;
$orgScopeLabel = '';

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

    $orgAdminScope = function_exists('attendanceAdminScopeForSession') ? attendanceAdminScopeForSession($connect) : null;
    $isOrganizationAdmin = (bool)$orgAdminScope;
    $orgScopeLabel = $isOrganizationAdmin ? attendanceAdminScopeLabel($orgAdminScope) : '';
    $studentScopeSql = $isOrganizationAdmin ? attendanceAdminStudentScopeSql($connect, 'u', 's') : '';

    if ($isOrganizationAdmin) {
        $q = mysqli_query($connect, "SELECT COUNT(*) AS c FROM users u LEFT JOIN user_school_info s ON s.user_id = u.id WHERE 1=1" . $studentScopeSql);
        if ($q && $r = mysqli_fetch_assoc($q)) { $stats['total_users'] = (int)$r['c']; }

        $q = mysqli_query($connect, "SELECT COUNT(*) AS c FROM users u LEFT JOIN user_school_info s ON s.user_id = u.id WHERE u.created_at >= CURDATE() - INTERVAL 7 DAY" . $studentScopeSql);
        if ($q && $r = mysqli_fetch_assoc($q)) { $stats['new_this_week'] = (int)$r['c']; }

        require_once __DIR__ . '/../../server/attendance_records.php';
        ensureAttendanceRecordsTable($connect);
        $recordScopeSql = attendanceAdminScopeSql($connect, 'r', 's', 'u');
        $q = mysqli_query($connect, "SELECT COUNT(*) AS c FROM attendance_records r LEFT JOIN users u ON u.id = r.user_id LEFT JOIN user_school_info s ON s.user_id = r.user_id WHERE 1=1" . $recordScopeSql);
        if ($q && $r = mysqli_fetch_assoc($q)) { $stats['total_admins'] = (int)$r['c']; }
    } else {
        /* System-wide statistics for campus admins */
        $q = mysqli_query($connect, "SELECT COUNT(*) AS c FROM users");
        if ($q && $r = mysqli_fetch_assoc($q)) { $stats['total_users'] = (int)$r['c']; }

        $q = mysqli_query($connect, "SELECT COUNT(*) AS c FROM users WHERE role = 'Admin'");
        if ($q && $r = mysqli_fetch_assoc($q)) { $stats['total_admins'] = (int)$r['c']; }

        $q = mysqli_query($connect, "SELECT COUNT(*) AS c FROM users WHERE created_at >= CURDATE() - INTERVAL 7 DAY");
        if ($q && $r = mysqli_fetch_assoc($q)) { $stats['new_this_week'] = (int)$r['c']; }
    }

    if (!$isOrganizationAdmin) {
        $q = mysqli_query($connect, "SELECT COUNT(*) AS c FROM users WHERE approval_status = 'Pending'");
        if ($q && $r = mysqli_fetch_assoc($q)) { $stats['pending'] = (int)$r['c']; }
    }

    /* Donut and line: attendance records for the last 7 days */
    require_once __DIR__ . '/../../server/attendance_records.php';
    ensureAttendanceRecordsTable($connect);
    $attendanceScopeSql = $isOrganizationAdmin ? attendanceAdminScopeSql($connect, 'r', 's', 'u', true) : '';
    $attendanceFrom = " FROM attendance_records r LEFT JOIN users u ON u.id = r.user_id LEFT JOIN user_school_info s ON s.user_id = r.user_id WHERE r.event_date >= CURDATE() - INTERVAL 6 DAY" . $attendanceScopeSql;
    $statusExpr = "CASE WHEN r.sign_out_at IS NOT NULL AND r.sign_out_status IS NOT NULL AND r.sign_out_status <> '' THEN r.sign_out_status ELSE r.sign_in_status END";
    $donutPct = 0;
    $q = mysqli_query($connect, "SELECT COUNT(*) AS total, SUM(CASE WHEN ($statusExpr) = 'On Time' THEN 1 ELSE 0 END) AS on_time" . $attendanceFrom);
    if ($q && ($r = mysqli_fetch_assoc($q)) && (int)$r['total'] > 0) {
        $donutPct = (int)round(((int)$r['on_time'] / (int)$r['total']) * 100);
    }

    /* Attendance records per day (last 7 days) */
    $dayCounts = [];
    for ($i = 6; $i >= 0; $i--) {
        $ts = strtotime('-' . $i . ' days', strtotime('today'));
        $dayCounts[date('Y-m-d', $ts)] = 0;
    }
    $q = mysqli_query($connect, "SELECT r.event_date AS d, COUNT(*) AS c" . $attendanceFrom . " GROUP BY r.event_date");
    if ($q) {
        while ($r = mysqli_fetch_assoc($q)) {
            if (isset($dayCounts[$r['d']])) $dayCounts[$r['d']] = (int)$r['c'];
        }
    }
    $maxC = max($dayCounts);
    if ($maxC < 1) { $maxC = 1; }
    foreach ($dayCounts as $dateKey => $c) {
        $weekData[] = [
            'day' => date('D', strtotime($dateKey)),
            'count' => $c,
            'pct' => (int)round($c / $maxC * 100),
        ];
    }

    /* Recent activity stays inside the signed-in admin's range */
    if ($isOrganizationAdmin) {
        $q = @mysqli_query($connect, "SELECT r.public_user_id, r.event_name, r.sign_in_status, r.sign_in_at, u.first_name, u.last_name
            FROM attendance_records r
            LEFT JOIN users u ON u.id = r.user_id
            LEFT JOIN user_school_info s ON s.user_id = r.user_id
            WHERE 1=1" . $recordScopeSql . " ORDER BY r.id DESC LIMIT 6");
        if ($q) {
            while ($r = mysqli_fetch_assoc($q)) {
                $student = trim((string)($r['first_name'] ?? '') . ' ' . (string)($r['last_name'] ?? ''));
                $status = (string)($r['sign_in_status'] ?? '');
                $recentRows[] = [
                    'time' => !empty($r['sign_in_at']) ? date('M j, g:i A', strtotime($r['sign_in_at'])) : '—',
                    'user' => htmlspecialchars($student !== '' ? $student : ($r['public_user_id'] ?? 'Student')),
                    'type' => 'Attendance',
                    'typeClass' => 'pill-teal',
                    'desc' => htmlspecialchars((string)($r['event_name'] ?? '')),
                    'status' => htmlspecialchars($status !== '' ? $status : '—'),
                    'statusClass' => actStatusClass($status === 'On Time' ? 'Success' : 'Failed'),
                ];
            }
        }
    } else {
        $q = @mysqli_query($connect, "SELECT username, role, activity_type, description, activity_status, activity_time FROM activity_logs ORDER BY id DESC LIMIT 6");
        if ($q) {
            while ($r = mysqli_fetch_assoc($q)) {
                $atype = $r['activity_type'] ?? 'System';
                $astatus = $r['activity_status'] ?? 'Failed';
                $recentRows[] = [
                    'time' => date('M j, g:i A', strtotime($r['activity_time'])),
                    'user' => htmlspecialchars($r['username'] ?? 'Unknown'),
                    'type' => htmlspecialchars($atype),
                    'typeClass' => actTypeClass($atype),
                    'desc' => htmlspecialchars($r['description'] ?? '-'),
                    'status' => htmlspecialchars($astatus),
                    'statusClass' => actStatusClass($astatus),
                ];
            }
        }
    }

    /* Calendar activity days (real activity this month) */
    if ($isOrganizationAdmin) {
        $qDays = @mysqli_query($connect, "SELECT DAY(u.created_at) AS d FROM users u LEFT JOIN user_school_info s ON s.user_id = u.id WHERE YEAR(u.created_at) = YEAR(CURDATE()) AND MONTH(u.created_at) = MONTH(CURDATE())" . $studentScopeSql);
        if ($qDays) {
            while ($r = mysqli_fetch_assoc($qDays)) { $activityDays[(int)$r['d']] = true; }
        }
        $qDays = @mysqli_query($connect, "SELECT DAY(r.event_date) AS d FROM attendance_records r LEFT JOIN user_school_info s ON s.user_id = r.user_id WHERE YEAR(r.event_date) = YEAR(CURDATE()) AND MONTH(r.event_date) = MONTH(CURDATE())" . $recordScopeSql);
        if ($qDays) {
            while ($r = mysqli_fetch_assoc($qDays)) { $activityDays[(int)$r['d']] = true; }
        }
    } else {
        $qDays = @mysqli_query($connect, "SELECT DAY(created_at) AS d FROM users WHERE YEAR(created_at) = YEAR(CURDATE()) AND MONTH(created_at) = MONTH(CURDATE())");
        if ($qDays) {
            while ($r = mysqli_fetch_assoc($qDays)) { $activityDays[(int)$r['d']] = true; }
        }
        $qDays = @mysqli_query($connect, "SELECT DAY(login_time) AS d FROM login_logs WHERE YEAR(login_time) = YEAR(CURDATE()) AND MONTH(login_time) = MONTH(CURDATE())");
        if ($qDays) {
            while ($r = mysqli_fetch_assoc($qDays)) { $activityDays[(int)$r['d']] = true; }
        }
        $qDays = @mysqli_query($connect, "SELECT DAY(activity_time) AS d FROM activity_logs WHERE YEAR(activity_time) = YEAR(CURDATE()) AND MONTH(activity_time) = MONTH(CURDATE())");
        if ($qDays) {
            while ($r = mysqli_fetch_assoc($qDays)) { $activityDays[(int)$r['d']] = true; }
        }
    }

    $dR = @mysqli_query($connect, "SELECT COUNT(*) AS c FROM delete_requests WHERE requested_by = " . (int)$userId . " AND status = 'Pending'");
    if ($dR && $dRow = mysqli_fetch_assoc($dR)) {
        $myDeletePending = (int)$dRow['c'];
    }
    if ($isOrganizationAdmin) {
        $stats['pending'] = $myDeletePending;
    }

    $pendingConcerns = countPendingAttendanceConcerns($connect);

    mysqli_close($connect);
}

$displayName = $fullName !== '' ? htmlspecialchars($fullName) : 'Admin';
$initial     = strtoupper(substr(trim($firstName !== '' ? $firstName : 'S'), 0, 1));
$showUser    = $username !== '' ? htmlspecialchars($username) : '—';
$showEmail   = $email !== '' ? htmlspecialchars($email) : '—';

/* Weekly attendance records are computed from the live DB above ($weekData). */
if (empty($weekData)) {
    for ($i = 6; $i >= 0; $i--) {
        $weekData[] = ['day' => date('D', strtotime('-' . $i . ' days')), 'count' => 0, 'pct' => 0];
    }
}
/* Line graph geometry (viewBox coordinates) */
$LC_W = 520; $LC_H = 212;
$mL = 34; $mR = 16; $mT = 16; $mB = 26;
$plotW = $LC_W - $mL - $mR;
$plotH = $LC_H - $mT - $mB;
$nPts = count($weekData);

$pts = [];
foreach ($weekData as $i => $d) {
    $pts[] = [
        'x' => $mL + ($i * $plotW / ($nPts - 1)),
        'y' => $mT + ((100 - $d['pct']) / 100) * $plotH,
        'pct' => $d['pct'],
        'day' => $d['day'],
        'count' => $d['count'],
    ];
}
$baseY = $mT + $plotH;

/* Smooth path via Catmull-Rom to cubic Bezier */
$linePath = '';
$lastIdx = count($pts) - 1;
for ($i = 0; $i < $lastIdx; $i++) {
    $p0 = $pts[max($i - 1, 0)];
    $p1 = $pts[$i];
    $p2 = $pts[$i + 1];
    $p3 = $pts[min($i + 2, $lastIdx)];
    $c1x = $p1['x'] + ($p2['x'] - $p0['x']) / 6;
    $c1y = $p1['y'] + ($p2['y'] - $p0['y']) / 6;
    $c2x = $p2['x'] - ($p3['x'] - $p1['x']) / 6;
    $c2y = $p2['y'] - ($p3['y'] - $p1['y']) / 6;
    if ($i === 0) {
        $linePath .= 'M' . round($p1['x'], 1) . ',' . round($p1['y'], 1);
    }
    $linePath .= ' C' . round($c1x, 1) . ',' . round($c1y, 1)
               . ' ' . round($c2x, 1) . ',' . round($c2y, 1)
               . ' ' . round($p2['x'], 1) . ',' . round($p2['y'], 1);
}
$areaPath = $linePath
          . ' L' . round($pts[$lastIdx]['x'], 1) . ',' . $baseY
          . ' L' . round($pts[0]['x'], 1) . ',' . $baseY . ' Z';

/* Calendar widget data (current month) */
$daysInMonth = (int)date('t');
$startDow    = (int)date('w', mktime(0, 0, 0, (int)date('n'), 1, (int)date('Y')));
$todayDay    = (int)date('j');

/* Recent activity entries are computed from the live DB above ($recentRows). */

function statusClass($s) {
    if ($s === 'Active') return 'pill-green';
    if ($s === 'Pending') return 'pill-amber';
    return 'pill-red';
}

function actTypeClass($t) {
    if ($t === 'Login') return 'pill-blue';
    if ($t === 'Logout') return 'pill-purple';
    if ($t === 'Registration') return 'pill-teal';
    if ($t === 'Account') return 'pill-amber';
    if ($t === 'Security') return 'pill-green';
    return 'pill-red';
}

function actStatusClass($s) {
    return ($s === 'Success') ? 'pill-green' : 'pill-red';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | UiAttend</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../css/Admin/AdminDashboard.css?v=5.0">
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
            <a href="AdminDashboard.php" class="side-item active">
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
            <?php if (!$isOrganizationAdmin): ?>
            <a href="RegistrationApproval.php" class="side-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <polyline points="16 11 18 13 22 9"></polyline>
                </svg>
                Pending Registration
                <?php if ($stats['pending'] > 0): ?>
                    <span class="side-badge"><?php echo $stats['pending']; ?></span>
                <?php endif; ?>
            </a>
            <?php endif; ?>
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
                <h3 class="topbar-title">Admin Dashboard</h3>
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
                    <span class="welcome-badge"><?php echo $isOrganizationAdmin ? 'YOUR SCOPE' : 'SYSTEM OVERVIEW'; ?></span>
                    <h2 class="welcome-heading">
                        Welcome back, <span class="gradient-text"><?php echo $displayName; ?>!</span>
                    </h2>
                    <p class="welcome-subtitle">
                        <?php echo $isOrganizationAdmin
                            ? 'You manage ' . htmlspecialchars($orgScopeLabel) . '. Student lists, records, and requests stay inside this range.'
                            : 'You have full system control. Monitor users, manage roles and oversee platform activity.'; ?>
                    </p>
                </div>
            </section>

            <!-- Stats -->
            <section class="stats-grid">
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
                        <span class="stat-value"><?php echo $stats['total_users']; ?></span>
                        <span class="stat-label"><?php echo $isOrganizationAdmin ? 'Students in scope' : 'Total Users'; ?></span>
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
                        <span class="stat-value"><?php echo $stats['total_admins']; ?></span>
                        <span class="stat-label"><?php echo $isOrganizationAdmin ? 'Attendance records' : 'Administrators'; ?></span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon icon-green">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                            <polyline points="16 11 18 13 22 9"></polyline>
                        </svg>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value"><?php echo $stats['new_this_week']; ?></span>
                        <span class="stat-label"><?php echo $isOrganizationAdmin ? 'New students this week' : 'New This Week'; ?></span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon icon-red">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="3 6 5 6 21 6"></polyline>
                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                        </svg>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value"><?php echo $stats['pending']; ?></span>
                        <span class="stat-label"><?php echo $isOrganizationAdmin ? 'Delete requests' : 'Pending Approvals'; ?></span>
                    </div>
                </div>
            </section>

            <!-- Charts + Calendar -->
            <section class="dash-grid">
                <div class="dash-card span-8">
                    <div class="dash-card-head">
                        <div>
                            <h3>Weekly Attendance</h3>
                            <p><?php echo $isOrganizationAdmin ? 'Attendance records in your scope for the last 7 days, scaled to the busiest day.' : 'Attendance records per day for the last 7 days, scaled to the busiest day.'; ?></p>
                        </div>
                        <div class="chart-donut" title="<?php echo $donutPct; ?>% of this week's attendance records are On Time">
                            <svg viewBox="0 0 64 64">
                                <circle cx="32" cy="32" r="26" fill="none" stroke="#e2e8f0" stroke-width="7"></circle>
                                <circle cx="32" cy="32" r="26" fill="none" stroke="url(#donutGrad)" stroke-width="7"
                                        stroke-linecap="round" stroke-dasharray="163.36" stroke-dashoffset="<?php echo round(163.36 * (1 - $donutPct / 100), 2); ?>"
                                        transform="rotate(-90 32 32)"></circle>
                                <defs>
                                    <linearGradient id="donutGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                                        <stop offset="0%" stop-color="#2563eb"></stop>
                                        <stop offset="100%" stop-color="#10b981"></stop>
                                    </linearGradient>
                                </defs>
                            </svg>
                            <span class="chart-donut-value"><?php echo $donutPct; ?>%</span>
                        </div>
                    </div>
                    <div class="line-chart">
                        <svg viewBox="0 0 <?php echo $LC_W . ' ' . $LC_H; ?>" role="img" aria-label="Weekly attendance records line graph">
                            <defs>
                                <linearGradient id="lineGrad" gradientUnits="userSpaceOnUse"
                                                x1="<?php echo $mL; ?>" y1="0" x2="<?php echo $LC_W - $mR; ?>" y2="0">
                                    <stop offset="0%" stop-color="#2563eb"></stop>
                                    <stop offset="100%" stop-color="#10b981"></stop>
                                </linearGradient>
                                <linearGradient id="areaGrad" gradientUnits="userSpaceOnUse"
                                                x1="0" y1="<?php echo $mT; ?>" x2="0" y2="<?php echo $baseY; ?>">
                                    <stop offset="0%" stop-color="#2563eb" stop-opacity="0.18"></stop>
                                    <stop offset="100%" stop-color="#10b981" stop-opacity="0.02"></stop>
                                </linearGradient>
                            </defs>

                            <!-- Gridlines + axis labels -->
                            <?php foreach ([100, 75, 50, 25, 0] as $tick):
                                $ty = $mT + ((100 - $tick) / 100) * $plotH; ?>
                                <line x1="<?php echo $mL; ?>" y1="<?php echo round($ty, 1); ?>"
                                      x2="<?php echo $LC_W - $mR; ?>" y2="<?php echo round($ty, 1); ?>"
                                      class="lc-grid"></line>
                                <text x="<?php echo $mL - 8; ?>" y="<?php echo round($ty + 3, 1); ?>"
                                      class="lc-axis" text-anchor="end"><?php echo $tick; ?></text>
                            <?php endforeach; ?>

                            <!-- Area fill -->
                            <path d="<?php echo $areaPath; ?>" fill="url(#areaGrad)"></path>

                            <!-- Line -->
                            <path d="<?php echo $linePath; ?>" fill="none" stroke="url(#lineGrad)"
                                  stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"></path>

                            <!-- Points -->
                            <?php foreach ($pts as $p): ?>
                                <g class="lc-point">
                                    <title><?php echo $p['day']; ?> — <?php echo $p['count']; ?> attendance record<?php echo $p['count'] === 1 ? '' : 's'; ?></title>
                                    <circle class="lc-dot-bg" cx="<?php echo round($p['x'], 1); ?>" cy="<?php echo round($p['y'], 1); ?>"
                                            r="11"></circle>
                                    <circle cx="<?php echo round($p['x'], 1); ?>" cy="<?php echo round($p['y'], 1); ?>"
                                            r="3.6"></circle>
                                    <text x="<?php echo round($p['x'], 1); ?>" y="<?php echo round($p['y'] - 9, 1); ?>"
                                          class="lc-value" text-anchor="middle"><?php echo $p['count']; ?></text>
                                    <text x="<?php echo round($p['x'], 1); ?>" y="<?php echo $LC_H - 7; ?>"
                                          class="lc-day" text-anchor="middle"><?php echo $p['day']; ?></text>
                                </g>
                            <?php endforeach; ?>
                        </svg>
                    </div>
                </div>

                <div class="dash-card span-4">
                    <div class="dash-card-head">
                        <div>
                            <h3><?php echo date('F Y'); ?></h3>
                            <p><?php echo $isOrganizationAdmin ? 'Activity inside your scope this month.' : 'System overview this month.'; ?></p>
                        </div>
                    </div>
                    <div class="calendar">
                        <div class="cal-weekdays">
                            <span>S</span><span>M</span><span>T</span><span>W</span><span>T</span><span>F</span><span>S</span>
                        </div>
                        <div class="cal-days">
                            <?php for ($i = 0; $i < $startDow; $i++): ?>
                                <span class="cal-blank"></span>
                            <?php endfor; ?>
                            <?php for ($d = 1; $d <= $daysInMonth; $d++):
                                $isToday = $d === $todayDay;
                                $dow = (int)date('w', mktime(0, 0, 0, (int)date('n'), $d, (int)date('Y')));
                                $hasActivity = isset($activityDays[$d]);
                            ?>
                                <span class="cal-day<?php echo $isToday ? ' cal-today' : ''; ?>">
                                    <?php echo $d; ?>
                                    <?php if ($hasActivity): ?><i class="cal-dot"></i><?php endif; ?>
                                </span>
                            <?php endfor; ?>
                        </div>
                    </div>
                    <div class="cal-legend">
                        <span><i class="cal-dot"></i> Activity</span>
                        <span><b class="cal-legend-today"></b> Today</span>
                    </div>
                </div>
            </section>

            <!-- Table + Quick Actions -->
            <section class="dash-grid dash-grid-second">
                <div class="dash-card span-8">
                    <div class="dash-card-head">
                        <div>
                            <h3><?php echo $isOrganizationAdmin ? 'Recent attendance' : 'Recent Activity'; ?></h3>
                            <p><?php echo $isOrganizationAdmin ? 'Latest records for students in your scope.' : 'Latest events recorded on the platform.'; ?></p>
                        </div>
                        <a href="<?php echo $isOrganizationAdmin ? 'Attendance_records.php' : 'ActivityLogs.php'; ?>" class="dash-link">View all &rarr;</a>
                    </div>
                    <div class="table-wrap">
                        <table class="dash-table">
                            <thead>
                                <tr>
                                    <th>Time</th>
                                    <th>User</th>
                                    <th>Activity</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($recentRows)): ?>
                                    <tr><td colspan="4" class="empty-state">No activity recorded yet.</td></tr>
                                <?php else: ?>
                                <?php foreach ($recentRows as $row): ?>
                                    <tr>
                                        <td class="td-strong"><?php echo $row['time']; ?></td>
                                        <td><?php echo $row['user']; ?></td>
                                        <td>
                                            <div class="act-cell">
                                                <span class="status-pill <?php echo $row['typeClass']; ?>"><?php echo $row['type']; ?></span>
                                                <span class="act-text"><?php echo $row['desc']; ?></span>
                                            </div>
                                        </td>
                                        <td><span class="status-pill <?php echo $row['statusClass']; ?>"><?php echo $row['status']; ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="dash-card span-4 quick-card">
                    <div class="dash-card-head">
                        <div>
                            <h3>Quick Actions</h3>
                            <p>Jump straight into what you need.</p>
                        </div>
                    </div>
                    <div class="quick-actions-grid">
                        <<?php echo $canManageUsers ? 'a href="Users_management.php"' : 'div aria-disabled="true"'; ?> class="action-card <?php echo $canManageUsers ? '' : 'is-locked'; ?>" title="<?php echo $canManageUsers ? 'Open users management' : 'Blocked: user management privileges required'; ?>">
                            <div class="action-icon icon-blue">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="9" cy="7" r="4"></circle>
                                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                                </svg>
                            </div>
                            <div class="action-content">
                                <h4>Users Management</h4>
                                <p><?php echo $isOrganizationAdmin ? 'Students in your scope. Deletion is a request.' : 'Create, edit and remove user accounts.'; ?></p>
                            </div>
                            <?php if ($canManageUsers): ?>
                                <span class="action-arrow">&rarr;</span>
                            <?php else: ?>
                                <span class="action-state">Blocked</span>
                            <?php endif; ?>
                        </<?php echo $canManageUsers ? 'a' : 'div'; ?>>
                        <?php if (!$isOrganizationAdmin): ?>
                        <<?php echo $canApproveRegistration ? 'a href="RegistrationApproval.php"' : 'div aria-disabled="true"'; ?> class="action-card <?php echo $canApproveRegistration ? '' : 'is-locked'; ?>" title="<?php echo $canApproveRegistration ? 'Open registration approval' : 'Blocked: registration approval privilege required'; ?>">
                            <div class="action-icon icon-green">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="9" cy="7" r="4"></circle>
                                    <polyline points="16 11 18 13 22 9"></polyline>
                                </svg>
                            </div>
                            <div class="action-content">
                                <h4>Registration Approval</h4>
                                <p>Review and approve pending registrations.</p>
                            </div>
                            <?php if ($canApproveRegistration): ?>
                                <span class="action-arrow">&rarr;</span>
                            <?php else: ?>
                                <span class="action-state">Blocked</span>
                            <?php endif; ?>
                        </<?php echo $canApproveRegistration ? 'a' : 'div'; ?>>
                        <?php endif; ?>
                        <a href="<?php echo $isOrganizationAdmin ? 'Event_configuration.php' : '#'; ?>" class="action-card">
                            <div class="action-icon icon-purple">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="4" width="18" height="18" rx="2"></rect>
                                    <line x1="16" y1="2" x2="16" y2="6"></line>
                                    <line x1="8" y1="2" x2="8" y2="6"></line>
                                    <line x1="3" y1="10" x2="21" y2="10"></line>
                                </svg>
                            </div>
                            <div class="action-content">
                                <h4><?php echo $isOrganizationAdmin ? 'Event schedules' : 'My Schedule'; ?></h4>
                                <p><?php echo $isOrganizationAdmin ? 'See open times, then add a schedule for approval.' : 'See upcoming sessions and activities.'; ?></p>
                            </div>
                            <span class="action-arrow">&rarr;</span>
                        </a>
                    </div>
                </div>
            </section>

        </main>

        <footer class="footer">
            &copy; <?php echo date('Y'); ?> UiAttend. All Rights Reserved.
        </footer>
    </div>

    <script src="../../javascript/Admin/AdminDashboard.js?v=2"></script>
</body>
</html>
