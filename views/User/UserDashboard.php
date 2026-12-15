<?php 
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['auth_user_id'])) {
    header('Location: ../login.php');
    exit();
}
// RBAC: only regular users belong here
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
$roleLabel = $roleMap[$_SESSION['auth_role'] ?? 'User'] ?? 'User';

$firstName = '';
$lastName  = '';
$fullName  = '';
$username  = '';
$email     = '';

require_once __DIR__ . '/../../server/db.php';
require_once __DIR__ . '/../../server/attendance_records.php';

$attendanceRecords = [];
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
    $attendanceRecords = listAttendanceRecordsForUser($connect, $userId);
    mysqli_close($connect);
    $connect = null;
}

$displayName = $fullName !== '' ? htmlspecialchars($fullName) : 'Member';
$initial     = strtoupper(substr(trim($firstName !== '' ? $firstName : 'U'), 0, 1));
$showUser    = $username !== '' ? htmlspecialchars($username) : '—';
$showEmail   = $email !== '' ? htmlspecialchars($email) : '—';

$monthKey = date('Y-m');
$monthPresentDates = [];
$monthAbsentDates = [];
$lateArrivals = 0;
foreach ($attendanceRecords as $record) {
    if (!empty($record['is_guest'])) continue; // guest visits do not affect the attendance rate
    $eventDate = substr((string)($record['event_date'] ?? ''), 0, 10);
    $overall = attendanceRecordOverallStatus($record);
    if (strpos($eventDate, $monthKey) === 0) {
        if (attendanceRecordWasPresent($overall)) {
            $monthPresentDates[$eventDate] = true;
        } elseif ($overall === 'Absent') {
            $monthAbsentDates[$eventDate] = true;
        }
    }
    if (($record['sign_in_status'] ?? '') === 'Late') {
        $lateArrivals++;
    }
}
$daysPresent = count($monthPresentDates);
$daysAbsent = count($monthAbsentDates);
$monthTotal = $daysPresent + $daysAbsent;
$attendanceRate = $monthTotal > 0 ? (int)round(($daysPresent / $monthTotal) * 100) : 0;

$weekStart = strtotime('monday this week');
$weekCounts = [];
for ($i = 0; $i < 7; $i++) {
    $dayKey = date('Y-m-d', strtotime('+' . $i . ' day', $weekStart));
    $weekCounts[$dayKey] = ['present' => 0, 'total' => 0];
}
foreach ($attendanceRecords as $record) {
    if (!empty($record['is_guest'])) continue; // guest visits do not affect the attendance rate
    $eventDate = substr((string)($record['event_date'] ?? ''), 0, 10);
    if (!isset($weekCounts[$eventDate])) {
        continue;
    }
    $weekCounts[$eventDate]['total']++;
    if (attendanceRecordWasPresent(attendanceRecordOverallStatus($record))) {
        $weekCounts[$eventDate]['present']++;
    }
}

$weekData = [];
foreach ($weekCounts as $dayKey => $counts) {
    $pct = $counts['total'] > 0 ? (int)round(($counts['present'] / $counts['total']) * 100) : 0;
    $weekData[] = [
        'day' => date('D', strtotime($dayKey)),
        'pct' => $pct,
    ];
}

$LC_W = 520; $LC_H = 212;
$mL = 34; $mR = 16; $mT = 16; $mB = 26;
$plotW = $LC_W - $mL - $mR;
$plotH = $LC_H - $mT - $mB;
$nPts = count($weekData);
if ($nPts < 2) {
    $weekData[] = ['day' => '', 'pct' => 0];
    $nPts = count($weekData);
}

$pts = [];
foreach ($weekData as $i => $d) {
    $pts[] = [
        'x' => $mL + ($i * $plotW / max(1, $nPts - 1)),
        'y' => $mT + ((100 - $d['pct']) / 100) * $plotH,
        'pct' => $d['pct'],
        'day' => $d['day'],
    ];
}
$baseY = $mT + $plotH;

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

$daysInMonth = (int)date('t');
$startDow    = (int)date('w', mktime(0, 0, 0, (int)date('n'), 1, (int)date('Y')));
$todayDay    = (int)date('j');
$attendedDays = [];
foreach ($monthPresentDates as $presentDate => $unused) {
    $attendedDays[(int)date('j', strtotime($presentDate))] = true;
}

$recentRows = array_slice($attendanceRecords, 0, 8);
$donutOffset = round(163.36 * (1 - ($attendanceRate / 100)), 2);

function statusClass($s) {
    if ($s === 'Present' || $s === 'On Time') return 'pill-green';
    if ($s === 'Late') return 'pill-amber';
    return 'pill-red';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Dashboard | UiAttend</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../css/User/UserDashboard.css?v=1.1">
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
            <a href="UserDashboard.php" class="side-item active">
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
                <h3 class="topbar-title">My Dashboard</h3>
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
                    <span class="welcome-badge">OVERVIEW</span>
                    <h2 class="welcome-heading">
                        Welcome back, <span class="gradient-text"><?php echo $displayName; ?>!</span>
                    </h2>
                    <p class="welcome-subtitle">
                        Here's a quick overview of your attendance activity. Everything is up to date.
                    </p>
                </div>
            </section>

            <!-- Stats -->
            <section class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon icon-green">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 6L9 17l-5-5"></path>
                        </svg>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value"><?php echo (int)$daysPresent; ?></span>
                        <span class="stat-label">Days Present</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon icon-red">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="18" y1="6" x2="6" y2="18"></line>
                            <line x1="6" y1="6" x2="18" y2="18"></line>
                        </svg>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value"><?php echo (int)$daysAbsent; ?></span>
                        <span class="stat-label">Days Absent</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon icon-blue">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value"><?php echo (int)$lateArrivals; ?></span>
                        <span class="stat-label">Late Arrivals</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon icon-teal">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="18" y1="20" x2="18" y2="10"></line>
                            <line x1="12" y1="20" x2="12" y2="4"></line>
                            <line x1="6" y1="20" x2="6" y2="14"></line>
                        </svg>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value"><?php echo (int)$attendanceRate; ?>%</span>
                        <span class="stat-label">Attendance Rate</span>
                    </div>
                </div>
            </section>

            <!-- Charts + Calendar -->
            <section class="dash-grid">
                <div class="dash-card span-8">
                    <div class="dash-card-head">
                        <div>
                            <h3>Weekly Attendance</h3>
                            <p>Your presence throughout the week.</p>
                        </div>
                        <div class="chart-donut" title="<?php echo (int)$attendanceRate; ?>% attendance this month">
                            <svg viewBox="0 0 64 64">
                                <circle cx="32" cy="32" r="26" fill="none" stroke="#e2e8f0" stroke-width="7"></circle>
                                <circle cx="32" cy="32" r="26" fill="none" stroke="url(#donutGrad)" stroke-width="7"
                                        stroke-linecap="round" stroke-dasharray="163.36" stroke-dashoffset="<?php echo $donutOffset; ?>"
                                        transform="rotate(-90 32 32)"></circle>
                                <defs>
                                    <linearGradient id="donutGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                                        <stop offset="0%" stop-color="#2563eb"></stop>
                                        <stop offset="100%" stop-color="#10b981"></stop>
                                    </linearGradient>
                                </defs>
                            </svg>
                            <span class="chart-donut-value"><?php echo (int)$attendanceRate; ?>%</span>
                        </div>
                    </div>
                    <div class="line-chart">
                        <svg viewBox="0 0 <?php echo $LC_W . ' ' . $LC_H; ?>" role="img" aria-label="Weekly attendance line graph">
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
                                    <title><?php echo $p['day']; ?> — <?php echo $p['pct']; ?>% present</title>
                                    <circle class="lc-dot-bg" cx="<?php echo round($p['x'], 1); ?>" cy="<?php echo round($p['y'], 1); ?>"
                                            r="11"></circle>
                                    <circle cx="<?php echo round($p['x'], 1); ?>" cy="<?php echo round($p['y'], 1); ?>"
                                            r="3.6"></circle>
                                    <text x="<?php echo round($p['x'], 1); ?>" y="<?php echo round($p['y'] - 9, 1); ?>"
                                          class="lc-value" text-anchor="middle"><?php echo $p['pct']; ?></text>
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
                            <p>Your attendance this month.</p>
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
                                $attended = !empty($attendedDays[$d]);
                            ?>
                                <span class="cal-day<?php echo $isToday ? ' cal-today' : ''; ?>">
                                    <?php echo $d; ?>
                                    <?php if ($attended): ?><i class="cal-dot"></i><?php endif; ?>
                                </span>
                            <?php endfor; ?>
                        </div>
                    </div>
                    <div class="cal-legend">
                        <span><i class="cal-dot"></i> Attended</span>
                        <span><b class="cal-legend-today"></b> Today</span>
                    </div>
                </div>
            </section>

            <!-- Table + Profile -->
            <section class="dash-grid dash-grid-second">
                <div class="dash-card span-8">
                    <div class="dash-card-head">
                        <div>
                            <h3>Recent Attendance</h3>
                            <p>Your latest sign-in and sign-out records.</p>
                        </div>
                        <a href="My_attendance.php" class="dash-link">View all &rarr;</a>
                    </div>
                    <div class="table-wrap">
                        <table class="dash-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Event</th>
                                    <th>Session</th>
                                    <th>Sign In</th>
                                    <th>Sign Out</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($recentRows)): ?>
                                    <tr><td colspan="6" class="empty-state">No attendance records yet.</td></tr>
                                <?php else: ?>
                                <?php foreach ($recentRows as $row): ?>
                                    <?php
                                        $eventTs = strtotime((string)($row['event_date'] ?? ''));
                                        $overall = attendanceRecordOverallStatus($row);
                                        $signInDate = formatAttendanceRecordPunchDate($row['sign_in_at'] ?? '');
                                        $signOutDate = formatAttendanceRecordPunchDate($row['sign_out_at'] ?? '');
                                    ?>
                                    <tr>
                                        <td class="td-strong"><?php echo htmlspecialchars($eventTs ? date('M j, Y', $eventTs) : '—'); ?></td>
                                        <td>
                                            <div class="record-stack">
                                                <span class="record-stack-main"><?php echo htmlspecialchars($row['event_name'] ?? ''); ?></span>
                                                <span class="record-stack-sub"><?php echo htmlspecialchars($row['organization_name'] ?? ''); ?></span>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars($row['session'] ?? ''); ?></td>
                                        <td>
                                            <div class="record-stack">
                                                <span class="record-stack-main"><?php echo htmlspecialchars(formatAttendanceRecordPunch($row['sign_in_at'] ?? '')); ?></span>
                                                <?php if ($signInDate !== ''): ?>
                                                    <span class="record-stack-sub"><?php echo htmlspecialchars($signInDate); ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="record-stack">
                                                <span class="record-stack-main"><?php echo htmlspecialchars(formatAttendanceRecordPunch($row['sign_out_at'] ?? '')); ?></span>
                                                <?php if ($signOutDate !== ''): ?>
                                                    <span class="record-stack-sub"><?php echo htmlspecialchars($signOutDate); ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if ($overall !== ''): ?>
                                                <span class="status-pill <?php echo statusClass($overall); ?>"><?php echo htmlspecialchars($overall); ?></span>
                                            <?php else: ?>
                                                —
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="dash-card span-4 profile-card">
                    <div class="dash-card-head">
                        <div>
                            <h3>My Profile</h3>
                            <p>Account information.</p>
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
                                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                                </svg>
                                Status
                            </span>
                            <span class="status-pill pill-green">Active</span>
                        </div>
                    </div>
                </div>
            </section>

        </main>

        <footer class="footer">
            &copy; <?php echo date('Y'); ?> UiAttend. All Rights Reserved.
        </footer>
    </div>

    <script src="../../javascript/User/UserDashboard.js"></script>
    <script>
        const getHome = () => { window.location.href = "../home.php"; };
        const getLogout = () => { window.location.href = "../../server/logout.php"; };
    </script>
</body>
</html>
