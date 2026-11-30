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
require_once __DIR__ . '/../../server/attendance_concerns.php';

$notifications = [];
$unreadNotifications = 0;

$stats = [
    'total_users' => 0,
    'new_this_week' => 0,
    'staging' => 0,
    'pending' => 0,
];
$activeEventPresent = 0;
$activeEventAbsent = 0;
$activeEventLabel = 'No active event';
$donutPct = 0;
$weekData = [];
$recentRows = [];
$activityDays = [];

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

    /* Registered vs staging (same rules as Users Management) */
    $q = mysqli_query(
        $connect,
        "SELECT u.first_name, u.last_name, u.role, u.is_blocked, u.is_superadmin_active,
                CASE WHEN usq.user_id IS NULL THEN 0 ELSE 1 END AS has_security_questions,
                CASE WHEN ll.user_id IS NULL THEN 0 ELSE 1 END AS has_logged_in
         FROM users u
         LEFT JOIN user_security_questions usq ON usq.user_id = u.id
         LEFT JOIN (
             SELECT DISTINCT user_id FROM login_logs WHERE login_status = 'Success'
         ) ll ON ll.user_id = u.id
         WHERE u.approval_status = 'Approved'"
    );
    if ($q) {
        while ($row = mysqli_fetch_assoc($q)) {
            if (userManagementIsStaging($row)) {
                $stats['staging']++;
            } else {
                $stats['total_users']++;
            }
        }
    }

    $q = mysqli_query($connect, "SELECT COUNT(*) AS c FROM users WHERE created_at >= CURDATE() - INTERVAL 7 DAY");
    if ($q && $r = mysqli_fetch_assoc($q)) { $stats['new_this_week'] = (int)$r['c']; }

    $q = mysqli_query($connect, "SELECT COUNT(*) AS c FROM users WHERE approval_status = 'Pending'");
    if ($q && $r = mysqli_fetch_assoc($q)) { $stats['pending'] = (int)$r['c']; }

    /* Donut: On Time share of attendance records in the last 7 days */
    require_once __DIR__ . '/../../server/attendance_records.php';
    ensureAttendanceRecordsTable($connect);
    $donutPct = 0;
    $q = mysqli_query(
        $connect,
        "SELECT COUNT(*) AS total,
                SUM(CASE WHEN (
                    CASE
                        WHEN r.sign_out_at IS NOT NULL AND r.sign_out_status IS NOT NULL AND r.sign_out_status <> '' THEN r.sign_out_status
                        ELSE r.sign_in_status
                    END
                ) = 'On Time' THEN 1 ELSE 0 END) AS on_time
         FROM attendance_records r
         WHERE r.event_date >= CURDATE() - INTERVAL 6 DAY"
    );
    if ($q && ($r = mysqli_fetch_assoc($q)) && (int)$r['total'] > 0) {
        $donutPct = (int)round(((int)$r['on_time'] / (int)$r['total']) * 100);
    }

    /* Attendance records per day (last 7 days) */
    $dayCounts = [];
    for ($i = 6; $i >= 0; $i--) {
        $ts = strtotime('-' . $i . ' days', strtotime('today'));
        $dayCounts[date('Y-m-d', $ts)] = 0;
    }
    $q = mysqli_query($connect, "SELECT r.event_date AS d, COUNT(*) AS c FROM attendance_records r WHERE r.event_date >= CURDATE() - INTERVAL 6 DAY GROUP BY r.event_date");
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

    /* Recent activity (real, newest activity_logs entries) */
    $q = @mysqli_query($connect, "SELECT username, role, activity_type, description, activity_status, activity_time FROM activity_logs WHERE activity_type <> 'System' ORDER BY id DESC LIMIT 6");
    if ($q) {
        while ($r = mysqli_fetch_assoc($q)) {
            $atype = $r['activity_type'] ?? 'Account';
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

    /* Calendar activity days (real activity this month) */
    $qDays = @mysqli_query($connect, "SELECT DAY(created_at) AS d FROM users WHERE YEAR(created_at) = YEAR(CURDATE()) AND MONTH(created_at) = MONTH(CURDATE())");
    if ($qDays) {
        while ($r = mysqli_fetch_assoc($qDays)) { $activityDays[(int)$r['d']] = true; }
    }
    $qDays = @mysqli_query($connect, "SELECT DAY(login_time) AS d FROM login_logs WHERE YEAR(login_time) = YEAR(CURDATE()) AND MONTH(login_time) = MONTH(CURDATE())");
    if ($qDays) {
        while ($r = mysqli_fetch_assoc($qDays)) { $activityDays[(int)$r['d']] = true; }
    }
    $qDays = @mysqli_query($connect, "SELECT DAY(activity_time) AS d FROM activity_logs WHERE activity_type <> 'System' AND YEAR(activity_time) = YEAR(CURDATE()) AND MONTH(activity_time) = MONTH(CURDATE())");
    if ($qDays) {
        while ($r = mysqli_fetch_assoc($qDays)) { $activityDays[(int)$r['d']] = true; }
    }

    $dR = @mysqli_query($connect, "SELECT COUNT(*) AS c FROM delete_requests WHERE status = 'Pending'");
    if ($dR && $dRow = mysqli_fetch_assoc($dR)) {
        $pendingDelete = (int)$dRow['c'];
    }

    require_once __DIR__ . '/../../server/live_attendance.php';
    $activeEvent = null;
    $activeStart = 0;
    $nowTs = time();
    foreach (liveAttendanceTodayEvents($connect) as $eventRow) {
        $startTs = attendanceEventWindowTimestamp($eventRow, 'time_start', $nowTs);
        $absentTs = attendanceEventWindowTimestamp($eventRow, 'time_absent', $nowTs);
        if (!$startTs || !$absentTs) {
            continue;
        }
        if ($nowTs >= $startTs && $nowTs <= ($absentTs + 3600) && ($activeEvent === null || $startTs >= $activeStart)) {
            $activeEvent = $eventRow;
            $activeStart = $startTs;
        }
    }
    if ($activeEvent) {
        $activeEventLabel = trim((string)($activeEvent['event_name'] ?? ''));
        $activeSession = trim((string)($activeEvent['session'] ?? ''));
        if ($activeSession !== '') {
            $activeEventLabel .= ' · ' . $activeSession;
        }
        $statusColumn = strtoupper((string)($activeEvent['attendance_type'] ?? '')) === 'OUT' ? 'sign_out_status' : 'sign_in_status';
        $eventName = (string)($activeEvent['event_name'] ?? '');
        $organizationName = (string)($activeEvent['organization_name'] ?? '');
        $eventDate = substr((string)($activeEvent['event_date'] ?? ''), 0, 10);
        $sessionName = (string)($activeEvent['session'] ?? '');
        $countSql = "SELECT
                SUM(CASE WHEN $statusColumn IN ('On Time', 'Late') THEN 1 ELSE 0 END) AS present_count,
                SUM(CASE WHEN $statusColumn = 'Absent' THEN 1 ELSE 0 END) AS absent_count
            FROM attendance_records
            WHERE event_name = ? AND organization_name = ? AND event_date = ? AND session = ?";
        if ($countStmt = mysqli_prepare($connect, $countSql)) {
            mysqli_stmt_bind_param($countStmt, 'ssss', $eventName, $organizationName, $eventDate, $sessionName);
            mysqli_stmt_execute($countStmt);
            $countRes = mysqli_stmt_get_result($countStmt);
            if ($countRes && ($countRow = mysqli_fetch_assoc($countRes))) {
                $activeEventPresent = (int)($countRow['present_count'] ?? 0);
                $activeEventAbsent = (int)($countRow['absent_count'] ?? 0);
            }
            mysqli_stmt_close($countStmt);
        }
    }

    $notifications = getBellNotificationsForUser($connect, $userId, 5);
    $unreadNotifications = countUnreadNotifications($connect, $userId);
    $pendingConcerns = countPendingAttendanceConcerns($connect);

    mysqli_close($connect);
}

$displayName = $fullName !== '' ? htmlspecialchars($fullName) : 'Super Admin';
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

function trendLabel($pct) {
    $sign = $pct >= 0 ? '+' : '';
    return $sign . (int)round($pct) . '%';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Admin Dashboard | UiAttend</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../css/SuperAdmin/SuperAdminDashboard.css?v=4.9">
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
            <a href="SuperAdminDashboard.php" class="side-item active">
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
                <?php if ($stats['pending'] > 0): ?>
                    <span class="side-badge"><?php echo $stats['pending']; ?></span>
                <?php endif; ?>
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
                <h3 class="topbar-title">Super Admin Dashboard</h3>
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
                    <span class="welcome-badge">SYSTEM OVERVIEW</span>
                    <h2 class="welcome-heading">
                        Welcome back, <span class="gradient-text"><?php echo $displayName; ?>!</span>
                    </h2>
                    <p class="welcome-subtitle">
                        You have full system control. Monitor users, manage roles and oversee platform activity.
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
                        <span class="stat-label">Total Users</span>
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
                        <span class="stat-label">New This Week</span>
                    </div>
                </div>
                <div class="stat-card" title="<?php echo htmlspecialchars($activeEventLabel, ENT_QUOTES, 'UTF-8'); ?>">
                    <div class="stat-icon icon-green">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                            <polyline points="16 11 18 13 22 9"></polyline>
                        </svg>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value"><?php echo (int)$activeEventPresent; ?></span>
                        <span class="stat-label">Present</span>
                        <span class="stat-sub"><?php echo htmlspecialchars($activeEventLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                </div>
                <div class="stat-card" title="<?php echo htmlspecialchars($activeEventLabel, ENT_QUOTES, 'UTF-8'); ?>">
                    <div class="stat-icon icon-red">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                            <line x1="17" y1="8" x2="23" y2="14"></line>
                            <line x1="23" y1="8" x2="17" y2="14"></line>
                        </svg>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value"><?php echo (int)$activeEventAbsent; ?></span>
                        <span class="stat-label">Absent</span>
                        <span class="stat-sub"><?php echo htmlspecialchars($activeEventLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                </div>
            </section>

            <!-- Charts + Calendar -->
            <section class="dash-grid">
                <div class="dash-card span-8">
                    <div class="dash-card-head">
                        <div>
                            <h3>Weekly Attendance</h3>
                            <p>Attendance records per day for the last 7 days, scaled to the busiest day.</p>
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
                            <p>System overview this month.</p>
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
                            <h3>Recent Activity</h3>
                            <p>Latest events recorded on the platform.</p>
                        </div>
                        <a href="ActivityLogs.php" class="dash-link">View all &rarr;</a>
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
                        <a href="Users_management.php" class="action-card">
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
                                <p>Create, edit and remove user accounts.</p>
                            </div>
                            <span class="action-arrow">&rarr;</span>
                        </a>
                        <a href="RegistrationApproval.php" class="action-card">
                            <div class="action-icon icon-green">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="m2 10 10-5 10 5-10 5-10-5z"></path>
                                    <path d="M6 12.5V17c0 2 12 2 12 0v-4.5"></path>
                                    <path d="M22 10v6"></path>
                                </svg>
                            </div>
                            <div class="action-content">
                                <h4>Student Pending Registration</h4>
                                <p>Review and approve student registration requests.</p>
                            </div>
                            <span class="action-arrow">&rarr;</span>
                        </a>
                        <a href="#" class="action-card">
                            <div class="action-icon icon-purple">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="4" width="18" height="18" rx="2"></rect>
                                    <line x1="16" y1="2" x2="16" y2="6"></line>
                                    <line x1="8" y1="2" x2="8" y2="6"></line>
                                    <line x1="3" y1="10" x2="21" y2="10"></line>
                                </svg>
                            </div>
                            <div class="action-content">
                                <h4>My Schedule</h4>
                                <p>See upcoming sessions and activities.</p>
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

    <script src="../../javascript/shared/notifications.js?v=1.2"></script>
    <script src="../../javascript/SuperAdmin/SuperAdminDashboard.js?v=4"></script>
</body>
</html>
