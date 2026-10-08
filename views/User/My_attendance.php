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

$userId = (int)$_SESSION['auth_user_id'];
$roleMap = ['SuperAdmin' => 'Super Admin', 'Admin' => 'Admin', 'User' => 'Student', 'Student' => 'Student'];
$roleLabel = $roleMap[$authRole] ?? 'User';

$firstName = '';
$lastName  = '';
$fullName  = '';
$authUsername = '';
$publicUserId = '';

require_once __DIR__ . '/../../server/db.php';
require_once __DIR__ . '/../../server/attendance_records.php';
require_once __DIR__ . '/../../server/attendance_concerns.php';

$attendanceRecords = [];
$concernError = '';
$concernErrors = [
    'required' => 'Please describe your concern before submitting.',
    'missing' => 'That attendance record could not be found.',
    'open' => 'You already have an open concern for this record.',
    'length' => 'Keep your concern to 1,000 characters or fewer.',
    'save' => 'Could not submit the concern. Please try again.',
];

if ($connect) {
    $sql = "SELECT user_id, first_name, last_name, username FROM users WHERE id = ? LIMIT 1";
    if ($stmt = mysqli_prepare($connect, $sql)) {
        mysqli_stmt_bind_param($stmt, 'i', $userId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if ($res && $row = mysqli_fetch_assoc($res)) {
            $publicUserId = (string)($row['user_id'] ?? '');
            $firstName = $row['first_name'];
            $lastName  = $row['last_name'];
            $authUsername = (string)($row['username'] ?? '');
            $fullName  = trim($firstName . ' ' . $lastName);
        }
        mysqli_stmt_close($stmt);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string)($_POST['action'] ?? '') === 'add_concern') {
        $result = createAttendanceConcern(
            $connect,
            $userId,
            (int)($_POST['record_id'] ?? 0),
            $_POST['message'] ?? '',
            $fullName,
            $publicUserId
        );
        if (!empty($result['ok'])) {
            if (function_exists('logActivity')) {
                logActivity(
                    $connect,
                    $userId,
                    $authUsername,
                    $authRole,
                    'System',
                    'Submitted an attendance concern',
                    'Success'
                );
            }
            mysqli_close($connect);
            header('Location: My_concerns.php?submitted=1');
            exit();
        }
        $errorKey = $result['error'] ?? 'save';
        if ($errorKey === 'open') {
            mysqli_close($connect);
            header('Location: My_concerns.php?exists=1');
            exit();
        }
        $concernError = $concernErrors[$errorKey] ?? $concernErrors['save'];
    }

    $attendanceRecords = listAttendanceRecordsForUser($connect, $userId);
    mysqli_close($connect);
    $connect = null;
}

$displayName = $fullName !== '' ? htmlspecialchars($fullName) : 'Member';
$initial     = strtoupper(substr(trim($firstName !== '' ? $firstName : 'U'), 0, 1));

function myAttendanceStatusClass($status) {
    if ($status === 'Present' || $status === 'On Time') return 'pill-green';
    if ($status === 'Late') return 'pill-amber';
    if ($status === 'Absent') return 'pill-red';
    return '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Attendance | UiAttend</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../css/User/UserDashboard.css?v=1.6">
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

    <div class="main-wrapper">
        <header class="topbar">
            <div class="topbar-left">
                <button class="menu-toggle" id="menu-toggle" aria-label="Toggle menu">
                    <span></span><span></span><span></span>
                </button>
                <h3 class="topbar-title">My Attendance</h3>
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

        <main class="main-content">
            <section class="welcome-section">
                <div class="welcome-left">
                    <span class="welcome-badge">MY ATTENDANCE</span>
                    <h2 class="welcome-heading">
                        My <span class="gradient-text">Attendance</span>
                    </h2>
                    <p class="welcome-subtitle">
                        Sign-in and sign-out history from events recorded for your account. Use Add concern if a record looks wrong.
                    </p>
                </div>
            </section>

            <section class="dash-grid">
                <div class="dash-card span-12">
                    <div class="dash-card-head">
                        <div>
                            <h3>Attendance Records</h3>
                            <p>Each row is a real punch from Live Attendance. Add a concern if a time or status is incorrect.</p>
                        </div>
                    </div>
                    <?php if ($concernError !== ''): ?>
                        <p class="concern-banner concern-banner-error"><?php echo htmlspecialchars($concernError); ?></p>
                    <?php endif; ?>
                    <div class="my-att-toolbar">
                        <label class="my-att-field" for="my-att-date-filter">
                            <input type="date" id="my-att-date-filter" aria-label="Filter records by date">
                        </label>
                        <button type="button" class="my-att-clear" id="my-att-clear-filters" title="Clear filters" aria-label="Clear filters">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                            Clear
                        </button>
                        <label class="my-att-field my-att-search-field" for="my-att-event-search">
                            <div class="my-att-search-wrap">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                                <input type="search" id="my-att-event-search" placeholder="Search events" autocomplete="off" aria-label="Search events">
                            </div>
                        </label>
                    </div>
                    <div class="table-wrap">
                        <table class="dash-table" id="my-attendance-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Event</th>
                                    <th>Session</th>
                                    <th>Sign In</th>
                                    <th>Sign Out</th>
                                    <th>Status</th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($attendanceRecords)): ?>
                                    <tr class="my-att-empty-row" data-empty="1">
                                        <td colspan="7" class="empty-state">No attendance records yet.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($attendanceRecords as $row): ?>
                                        <?php
                                            $eventTs = strtotime((string)($row['event_date'] ?? ''));
                                            $eventDate = substr((string)($row['event_date'] ?? ''), 0, 10);
                                            $eventSearch = strtolower(trim(($row['event_name'] ?? '') . ' ' . ($row['organization_name'] ?? '')));
                                            $overall = attendanceRecordOverallStatus($row);
                                            $signInDate = formatAttendanceRecordPunchDate($row['sign_in_at'] ?? '');
                                            $signOutDate = formatAttendanceRecordPunchDate($row['sign_out_at'] ?? '');
                                            $signInStatus = trim((string)($row['sign_in_status'] ?? ''));
                                            $signOutStatus = trim((string)($row['sign_out_status'] ?? ''));
                                            $recordId = (int)($row['id'] ?? 0);
                                        ?>
                                        <tr data-date="<?php echo htmlspecialchars($eventDate); ?>" data-event="<?php echo htmlspecialchars($eventSearch); ?>" data-record-id="<?php echo $recordId; ?>">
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
                                                    <?php if ($signInStatus !== ''): ?>
                                                        <span class="status-pill <?php echo myAttendanceStatusClass($signInStatus); ?>"><?php echo htmlspecialchars($signInStatus); ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="record-stack">
                                                    <span class="record-stack-main"><?php echo htmlspecialchars(formatAttendanceRecordPunch($row['sign_out_at'] ?? '')); ?></span>
                                                    <?php if ($signOutDate !== ''): ?>
                                                        <span class="record-stack-sub"><?php echo htmlspecialchars($signOutDate); ?></span>
                                                    <?php endif; ?>
                                                    <?php if ($signOutStatus !== ''): ?>
                                                        <span class="status-pill <?php echo myAttendanceStatusClass($signOutStatus); ?>"><?php echo htmlspecialchars($signOutStatus); ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <?php if ($overall !== ''): ?>
                                                    <span class="status-pill <?php echo myAttendanceStatusClass($overall); ?>"><?php echo htmlspecialchars($overall); ?></span>
                                                <?php else: ?>
                                                    —
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center">
                                                <div class="row-actions">
                                                    <button type="button" class="my-att-action-btn" data-concern-action="add" data-record-id="<?php echo $recordId; ?>">
                                                        Add concern
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <tr class="my-att-empty-row" data-empty="1" hidden>
                                        <td colspan="7" class="empty-state">No attendance records match these filters.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </main>

        <footer class="footer">
            &copy; <?php echo date('Y'); ?> UiAttend. All Rights Reserved.
        </footer>
    </div>
<?php
$studentConcernPayload = [];
foreach ($attendanceRecords as $payloadRow) {
    $payloadId = (int)($payloadRow['id'] ?? 0);
    if ($payloadId <= 0) {
        continue;
    }
    $studentConcernPayload[(string)$payloadId] = [
        'record_id' => $payloadId,
        'event_name' => (string)($payloadRow['event_name'] ?? ''),
        'organization_name' => (string)($payloadRow['organization_name'] ?? ''),
        'event_date' => formatAttendanceEventDate($payloadRow['event_date'] ?? ''),
        'session' => (string)($payloadRow['session'] ?? ''),
        'sign_in' => formatAttendanceRecordPunch($payloadRow['sign_in_at'] ?? ''),
        'sign_out' => formatAttendanceRecordPunch($payloadRow['sign_out_at'] ?? ''),
        'status' => attendanceRecordOverallStatus($payloadRow),
    ];
}
$studentConcernJson = json_encode($studentConcernPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
if ($studentConcernJson === false) {
    $studentConcernJson = '{}';
}
?>
<div class="confirm-overlay" id="my-att-concern-modal" aria-hidden="true">
    <div class="confirm-card concern-card" role="dialog" aria-modal="true" aria-labelledby="my-att-concern-title">
        <form method="POST" action="My_attendance.php" id="my-att-concern-form">
            <input type="hidden" name="action" value="add_concern">
            <input type="hidden" name="record_id" id="my-att-record-id" value="">
            <div class="schedule-modal-head">
                <h3 id="my-att-concern-title">Add a concern</h3>
                <p id="my-att-concern-copy">Confirm this record and explain why it should be reviewed. After you submit, you will go to My Concerns.</p>
            </div>
            <div class="concern-review-body">
                <div class="concern-meta-grid">
                    <div class="schedule-field">
                        <span class="view-label">Event</span>
                        <span class="view-value" id="my-att-concern-event">—</span>
                        <span class="view-value-sub" id="my-att-concern-org"></span>
                    </div>
                    <div class="schedule-field">
                        <span class="view-label">Session</span>
                        <span class="view-value" id="my-att-concern-session">—</span>
                        <span class="view-value-sub" id="my-att-concern-date"></span>
                    </div>
                    <div class="schedule-field">
                        <span class="view-label">Sign in</span>
                        <span class="view-value" id="my-att-concern-signin">—</span>
                    </div>
                    <div class="schedule-field">
                        <span class="view-label">Sign out</span>
                        <span class="view-value" id="my-att-concern-signout">—</span>
                    </div>
                    <div class="schedule-field span-2">
                        <span class="view-label">Current status</span>
                        <span class="view-value" id="my-att-concern-status">—</span>
                    </div>
                    <div class="schedule-field span-2">
                        <label for="my-att-concern-message">Your concern</label>
                        <textarea id="my-att-concern-message" name="message" rows="4" maxlength="1000" required placeholder="Explain the issue and any valid reason, such as a late bus or a missed scan."></textarea>
                    </div>
                </div>
            </div>
            <div class="confirm-actions concern-review-actions">
                <button type="button" class="confirm-btn confirm-cancel" id="cancel-my-att-concern">Close</button>
                <button type="submit" class="confirm-btn confirm-ok" id="submit-my-att-concern">Submit concern</button>
            </div>
        </form>
    </div>
</div>
<textarea id="my-attendance-concern-data" hidden readonly style="display:none"><?php echo htmlspecialchars($studentConcernJson, ENT_QUOTES, 'UTF-8'); ?></textarea>

    <script src="../../javascript/User/UserDashboard.js"></script>
    <script src="../../javascript/User/My_attendance.js?v=1.3"></script>
    <script>
        const getHome = () => { window.location.href = "../home.php"; };
        const getLogout = () => { window.location.href = "../../server/logout.php"; };
    </script>
</body>
</html>
