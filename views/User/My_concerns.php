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

require_once __DIR__ . '/../../server/db.php';
require_once __DIR__ . '/../../server/attendance_records.php';
require_once __DIR__ . '/../../server/attendance_concerns.php';

$myConcerns = [];
$concernToast = '';
if (isset($_GET['submitted'])) {
    $concernToast = 'submitted';
} elseif (isset($_GET['exists'])) {
    $concernToast = 'exists';
}

if ($connect) {
    $sql = "SELECT first_name, last_name FROM users WHERE id = ? LIMIT 1";
    if ($stmt = mysqli_prepare($connect, $sql)) {
        mysqli_stmt_bind_param($stmt, 'i', $userId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if ($res && $row = mysqli_fetch_assoc($res)) {
            $firstName = $row['first_name'];
            $lastName  = $row['last_name'];
            $fullName  = trim($firstName . ' ' . $lastName);
        }
        mysqli_stmt_close($stmt);
    }
    $myConcerns = listAttendanceConcernsForStudent($connect, $userId);
    mysqli_close($connect);
    $connect = null;
}

$displayName = $fullName !== '' ? htmlspecialchars($fullName) : 'Member';
$initial     = strtoupper(substr(trim($firstName !== '' ? $firstName : 'U'), 0, 1));

$concernToastCopy = [
    'submitted' => ['Concern sent', 'Administrators can now review your attendance concern here.'],
    'exists' => ['Concern already open', 'You already have an open concern for that record. Review it below.'],
];

$concernPayload = [];
foreach ($myConcerns as $concern) {
    $concernPayload[(string)(int)$concern['id']] = [
        'id' => (int)$concern['id'],
        'event_name' => (string)($concern['event_name'] ?? ''),
        'organization_name' => (string)($concern['organization_name'] ?? ''),
        'event_date' => formatAttendanceEventDate($concern['event_date'] ?? ''),
        'session' => (string)($concern['session'] ?? ''),
        'sign_in' => formatAttendanceRecordPunch($concern['sign_in_at'] ?? ''),
        'sign_out' => formatAttendanceRecordPunch($concern['sign_out_at'] ?? ''),
        'status' => (string)($concern['status'] ?? 'Pending'),
        'message' => (string)($concern['message'] ?? ''),
        'reply' => (string)($concern['reply'] ?? ''),
        'replied_by' => (string)($concern['replied_by_name'] ?? ''),
    ];
}
$concernJson = json_encode($concernPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
if ($concernJson === false) {
    $concernJson = '{}';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Concerns | UiAttend</title>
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
                            <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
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
                <h3 class="topbar-title">My Concerns</h3>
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

        <main class="main-content">
            <section class="welcome-section">
                <div class="welcome-left">
                    <span class="welcome-badge">MY CONCERNS</span>
                    <h2 class="welcome-heading">
                        My <span class="gradient-text">Concerns</span>
                    </h2>
                    <p class="welcome-subtitle">
                        Track concerns you submitted about attendance records, including staff replies and status.
                    </p>
                </div>
            </section>

            <section class="dash-grid">
                <div class="dash-card span-12">
                    <div class="dash-card-head">
                        <div>
                            <h3>Submitted concerns</h3>
                            <p>Open a concern to read your reason and any reply from Super Admin or Admin.</p>
                        </div>
                    </div>
                    <div class="my-att-toolbar">
                        <label class="my-att-field" for="my-concern-status-filter">
                            <select id="my-concern-status-filter" aria-label="Filter concerns by status">
                                <option value="All" selected>All Statuses</option>
                                <option value="Pending">Pending</option>
                                <option value="Reviewed">Reviewed</option>
                                <option value="Replied">Replied</option>
                                <option value="Updated">Updated</option>
                                <option value="Resolved">Resolved</option>
                            </select>
                        </label>
                        <button type="button" class="my-att-clear" id="my-concern-clear-filters" title="Clear filters" aria-label="Clear filters">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                            Clear
                        </button>
                        <label class="my-att-field my-att-search-field" for="my-concern-search">
                            <div class="my-att-search-wrap">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                                <input type="search" readonly onpointerdown="this.readOnly=false" onkeydown="this.readOnly=false" id="my-concern-search" placeholder="Search events" autocomplete="off" spellcheck="false" autocapitalize="off" aria-label="Search events">
                            </div>
                        </label>
                    </div>
                    <div class="table-wrap concerns-table-wrap">
                        <table class="dash-table my-concerns-table" id="my-concerns-table">
                            <thead>
                                <tr>
                                    <th>Event</th>
                                    <th>Session</th>
                                    <th>Concern</th>
                                    <th>Status</th>
                                    <th>Submitted</th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($myConcerns)): ?>
                                    <tr class="my-att-empty-row" data-empty="1">
                                        <td colspan="6" class="empty-state">No concerns yet. Add one from My Attendance.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($myConcerns as $concern): ?>
                                        <?php
                                            $status = (string)($concern['status'] ?? 'Pending');
                                            $submitted = strtotime((string)($concern['created_at'] ?? ''));
                                            $preview = (string)($concern['message'] ?? '');
                                            if (strlen($preview) > 72) {
                                                $preview = substr($preview, 0, 69) . '...';
                                            }
                                            $search = strtolower(trim(($concern['event_name'] ?? '') . ' ' . ($concern['organization_name'] ?? '') . ' ' . ($concern['session'] ?? '')));
                                        ?>
                                        <tr
                                            data-id="<?php echo (int)$concern['id']; ?>"
                                            data-status="<?php echo htmlspecialchars($status); ?>"
                                            data-search="<?php echo htmlspecialchars($search); ?>"
                                        >
                                            <td>
                                                <div class="record-stack">
                                                    <span class="record-stack-main"><?php echo htmlspecialchars($concern['event_name'] ?? '—'); ?></span>
                                                    <span class="record-stack-sub"><?php echo htmlspecialchars($concern['organization_name'] ?? ''); ?></span>
                                                </div>
                                            </td>
                                            <td><?php echo htmlspecialchars($concern['session'] ?? '—'); ?></td>
                                            <td><?php echo htmlspecialchars($preview); ?></td>
                                            <td><span class="status-pill <?php echo htmlspecialchars(attendanceConcernStatusClass($status)); ?>"><?php echo htmlspecialchars($status); ?></span></td>
                                            <td>
                                                <div class="record-stack">
                                                    <span class="record-stack-main"><?php echo htmlspecialchars($submitted ? date('M j, Y', $submitted) : '—'); ?></span>
                                                    <?php if ($submitted): ?>
                                                        <span class="record-stack-sub"><?php echo htmlspecialchars(date('g:i A', $submitted)); ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td class="text-center">
                                                <div class="row-actions">
                                                    <button type="button" class="my-att-action-btn" data-concern-action="view" data-concern-id="<?php echo (int)$concern['id']; ?>">
                                                        View
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <tr class="my-att-empty-row" data-empty="1" hidden>
                                        <td colspan="6" class="empty-state">No concerns match these filters.</td>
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

<?php if ($concernToast !== '' && isset($concernToastCopy[$concernToast])): ?>
<div class="toast-success<?php echo $concernToast === 'exists' ? ' toast-error' : ''; ?>" id="my-concern-toast" role="status">
    <span class="toast-icon">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
    </span>
    <div class="toast-content">
        <strong><?php echo htmlspecialchars($concernToastCopy[$concernToast][0]); ?></strong>
        <span><?php echo htmlspecialchars($concernToastCopy[$concernToast][1]); ?></span>
    </div>
    <button type="button" class="toast-close" id="my-concern-toast-close" aria-label="Dismiss">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
    </button>
</div>
<?php endif; ?>

<div class="confirm-overlay" id="my-concern-view-modal" aria-hidden="true">
    <div class="confirm-card concern-card" role="dialog" aria-modal="true" aria-labelledby="my-concern-view-title">
        <div class="schedule-modal-head">
            <h3 id="my-concern-view-title">Concern details</h3>
            <p>Your submitted reason and any staff reply for this attendance record.</p>
        </div>
        <div class="concern-review-body">
            <div class="concern-meta-grid">
                <div class="schedule-field">
                    <span class="view-label">Event</span>
                    <span class="view-value" id="my-concern-event">—</span>
                    <span class="view-value-sub" id="my-concern-org"></span>
                </div>
                <div class="schedule-field">
                    <span class="view-label">Session</span>
                    <span class="view-value" id="my-concern-session">—</span>
                    <span class="view-value-sub" id="my-concern-date"></span>
                </div>
                <div class="schedule-field">
                    <span class="view-label">Sign in</span>
                    <span class="view-value" id="my-concern-signin">—</span>
                </div>
                <div class="schedule-field">
                    <span class="view-label">Sign out</span>
                    <span class="view-value" id="my-concern-signout">—</span>
                </div>
                <div class="schedule-field span-2">
                    <span class="view-label">Status</span>
                    <span class="view-value" id="my-concern-status">—</span>
                </div>
                <div class="schedule-field span-2">
                    <span class="view-label">Your concern</span>
                    <p class="concern-message" id="my-concern-message"></p>
                </div>
                <div class="schedule-field span-2" id="my-concern-reply-wrap" hidden>
                    <span class="view-label">Staff response</span>
                    <p class="concern-message" id="my-concern-reply"></p>
                    <span class="view-value-sub" id="my-concern-replied-by"></span>
                </div>
            </div>
        </div>
        <div class="confirm-actions concern-review-actions">
            <button type="button" class="confirm-btn confirm-cancel" id="close-my-concern-view">Close</button>
        </div>
    </div>
</div>
<textarea id="my-concerns-data" hidden readonly style="display:none"><?php echo htmlspecialchars($concernJson, ENT_QUOTES, 'UTF-8'); ?></textarea>

    <script src="../../javascript/shared/search_autofill_guard.js?v=1.2" defer></script>
    <script src="../../javascript/User/UserDashboard.js"></script>
    <script src="../../javascript/User/My_concerns.js?v=1.0"></script>
    <script>
        const getHome = () => { window.location.href = "../home.php"; };
        const getLogout = () => { window.location.href = "../../server/logout.php"; };
    </script>
</body>
</html>
