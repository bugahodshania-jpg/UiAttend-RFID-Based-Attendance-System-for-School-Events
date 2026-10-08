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
$pendingApprovals = 0;
$myDeletePending = 0;
$pendingConcerns = 0;

require_once __DIR__ . '/../../server/db.php';

$requests = [];
$myStats = ['total' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0, 'reverted' => 0];

// Cancel a pending deletion request (withdrawn by the requesting admin)
if ($connect && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'cancel_delete') {
    $reqId = isset($_POST['request_id']) ? (int)$_POST['request_id'] : 0;
    $stmt  = mysqli_prepare($connect, "DELETE FROM delete_requests WHERE id = ? AND requested_by = ? AND status = 'Pending'");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'ii', $reqId, $userId);
        mysqli_stmt_execute($stmt);
        $cancelled = mysqli_stmt_affected_rows($stmt) > 0;
        mysqli_stmt_close($stmt);
    }
    header('Location: MyDeleteRequest.php' . ($cancelled ? '?cancelled=success' : ''));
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

    $stmt = mysqli_prepare($connect, "SELECT id, requested_by, requested_by_username, target_type, target_id, target_label, reason, status, decided_by, decided_by_username, created_at, decided_at FROM delete_requests WHERE requested_by = ? ORDER BY FIELD(status, 'Pending', 'Approved', 'Rejected', 'Reverted'), created_at DESC");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'i', $userId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if ($res) {
            while ($row = mysqli_fetch_assoc($res)) {
                $requests[] = $row;
            }
        }
        mysqli_stmt_close($stmt);
    }

    foreach ($requests as $r) {
        $myStats['total']++;
        $s = $r['status'];
        if (isset($myStats[strtolower($s)])) { $myStats[strtolower($s)]++; }
        if ($s === 'Pending') { $myDeletePending++; }
    } 

    $pQ = mysqli_query($connect, "SELECT COUNT(*) AS c FROM users WHERE approval_status = 'Pending'");
    if ($pQ && $pR = mysqli_fetch_assoc($pQ)) {
        $pendingApprovals = (int)$pR['c'];
    }

    require_once __DIR__ . '/../../server/attendance_concerns.php';
    $pendingConcerns = countPendingAttendanceConcerns($connect);

    mysqli_close($connect);
}

$displayName = $fullName !== '' ? htmlspecialchars($fullName) : 'Admin';
$initial     = strtoupper(substr(trim($firstName !== '' ? $firstName : 'S'), 0, 1));

function statusClass($status) {
    if ($status === 'Approved') return 'pill-green';
    if ($status === 'Pending') return 'pill-amber';
    if ($status === 'Reverted') return 'pill-blue';
    return 'pill-red';
}

function typeLabel($type) {
    $map = ['account' => 'Account', 'registration' => 'Registration', 'login_log' => 'Login Log', 'activity_log' => 'Activity Log', 'attendance_event' => 'Event Schedule', 'attendance_record' => 'Attendance Record'];
    return $map[$type] ?? ucfirst(str_replace('_', ' ', $type));
}

function reqInitial($label) {
    $source = ($label !== '' ) ? $label : '?';
    return strtoupper(substr(trim($source), 0, 1));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Delete Request | UiAttend</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../css/Admin/MyDeleteRequest.css?v=1.5">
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
            <a href="RegistrationApproval.php" class="side-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <polyline points="16 11 18 13 22 9"></polyline>
                </svg>
                Pending Registration
                <?php if ($pendingApprovals > 0): ?><span class="side-badge"><?php echo $pendingApprovals; ?></span><?php endif; ?>
            </a>
            <a href="MyDeleteRequest.php" class="side-item active">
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
                <h3 class="topbar-title">My Delete Request</h3>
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

            <?php if (isset($_GET['requested']) && $_GET['requested'] === 'success'): ?>
            <div class="toast-success" id="toastRequested">
                <div class="toast-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                </div>
                <div class="toast-content">
                    <strong>Deletion request sent</strong>
                    <span>The item now awaits Super Admin approval.</span>
                </div>
                <button type="button" class="toast-close" onclick="document.getElementById('toastRequested').style.display='none'" aria-label="Close">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>
            <?php endif; ?>

            <?php if (isset($_GET['cancelled']) && $_GET['cancelled'] === 'success'): ?>
            <div class="toast-success" id="toastCancelled">
                <div class="toast-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
                </div>
                <div class="toast-content">
                    <strong>Request cancelled</strong>
                    <span>The deletion request has been withdrawn.</span>
                </div>
                <button type="button" class="toast-close" onclick="document.getElementById('toastCancelled').style.display='none'" aria-label="Close">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>
            <?php endif; ?>

            <!-- Welcome -->
            <section class="welcome-section">
                <div class="welcome-left">
                    <span class="welcome-badge">MANAGEMENT</span>
                    <h2 class="welcome-heading">
                        My Delete <span class="gradient-text">Request</span>
                    </h2>
                    <p class="welcome-subtitle">
                        Track the deletion requests you submitted and whether the Super Admin approved or rejected them.
                    </p>
                </div>
            </section>

            <!-- Stats -->
            <section class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon icon-blue">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="3 6 5 6 21 6"></polyline>
                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                        </svg>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value"><?php echo $myStats['total']; ?></span>
                        <span class="stat-label">Total Requests</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon icon-purple">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value"><?php echo $myStats['pending']; ?></span>
                        <span class="stat-label">Pending</span>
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
                        <span class="stat-value"><?php echo $myStats['approved']; ?></span>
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
                        <span class="stat-value"><?php echo $myStats['rejected']; ?></span>
                        <span class="stat-label">Rejected</span>
                    </div>
                </div>
            </section>

            <!-- Delete requests table -->
            <section class="dash-grid">
                <div class="dash-card span-12">
                    <div class="dash-card-head">
                        <div>
                            <h3>All Deletion Requests</h3>
                            <p>Every request you submitted, with its approval status.</p>
                        </div>
                        <button type="button" class="btn-export">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                            Export
                        </button>
                    </div>

                    <div class="users-toolbar">
                        <div class="filter-select-wrap">
                            <svg class="filter-select-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon></svg>
                            <select id="request-filter" class="filter-select" aria-label="Filter requests by status">
                                <option value="All" selected>All Statuses (<?php echo $myStats['total']; ?>)</option>
                                <option value="Pending">Pending (<?php echo $myStats['pending']; ?>)</option>
                                <option value="Approved">Approved (<?php echo $myStats['approved']; ?>)</option>
                                <option value="Rejected">Rejected (<?php echo $myStats['rejected']; ?>)</option>
                                <option value="Reverted">Reverted (<?php echo $myStats['reverted']; ?>)</option>
                            </select>
                        </div>

                        <div class="user-search">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                            <input type="text" id="request-search" placeholder="Search label or type" autocomplete="off">
                        </div>
                    </div>

                    <div class="table-wrap">
                        <table class="dash-table logs-table">
                            <thead>
                                <tr>
                                    <th>Request</th>
                                    <th>Type</th>
                                    <th>Status</th>
                                    <th>Requested On</th>
                                    <th>Decided By</th>
                                    <th>Decided On</th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($requests)): ?>
                                    <tr>
                                        <td colspan="7" class="empty-state">You have not submitted any deletion requests yet.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($requests as $r): ?>
                                        <tr data-status="<?php echo htmlspecialchars($r['status']); ?>"
                                            data-label="<?php echo htmlspecialchars(strtolower($r['target_label'])); ?>"
                                            data-type="<?php echo htmlspecialchars(strtolower(typeLabel($r['target_type']))); ?>">
                                            <td>
                                                <div class="user-cell">
                                                    <span class="user-avatar-sm"><?php echo htmlspecialchars(reqInitial($r['target_label'])); ?></span>
                                                    <div class="user-meta">
                                                        <span class="user-name"><?php echo htmlspecialchars($r['target_label']); ?></span>
                                                        <span class="user-username">@<?php echo htmlspecialchars($r['requested_by_username']); ?></span>
                                                        <?php if (trim((string)$r['reason']) !== ''): ?>
                                                        <span class="req-reason">&ldquo;<?php echo htmlspecialchars($r['reason']); ?>&rdquo;</span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </td>
                                            <td><span class="user-username"><?php echo htmlspecialchars(typeLabel($r['target_type'])); ?></span></td>
                                            <td><span class="status-pill <?php echo statusClass($r['status']); ?>"><?php echo htmlspecialchars($r['status']); ?></span></td>
                                            <td><span class="dt-top"><?php echo date('M j, Y', strtotime($r['created_at'])); ?></span><span class="dt-sub"><?php echo date('g:i A', strtotime($r['created_at'])); ?></span></td>
                                            <td><?php echo $r['decided_by_username'] !== null && $r['decided_by_username'] !== '' ? htmlspecialchars($r['decided_by_username']) : '&mdash;'; ?></td>
                                            <td><?php if ($r['decided_at'] !== null): ?><span class="dt-top"><?php echo date('M j, Y', strtotime($r['decided_at'])); ?></span><span class="dt-sub"><?php echo date('g:i A', strtotime($r['decided_at'])); ?></span><?php else: ?>&mdash;<?php endif; ?></td>
                                            <td class="text-center">
                                                <?php if ($r['status'] === 'Pending'): ?>
                                                <div class="row-actions">
                                                    <div class="row-menu">
                                                        <button type="button" class="row-btn btn-menu" title="Actions" aria-label="Actions" aria-haspopup="true" aria-expanded="false">
                                                            <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="2"></circle><circle cx="12" cy="12" r="2"></circle><circle cx="12" cy="19" r="2"></circle></svg>
                                                        </button>
                                                        <div class="row-menu-drawer" role="menu" aria-hidden="true">
                                                            <button type="button" class="row-menu-item row-menu-item-danger" role="menuitem"
                                                                onclick="openCancelModal(<?php echo (int)$r['id']; ?>, '<?php echo htmlspecialchars(addslashes($r['target_label'])); ?>', '<?php echo htmlspecialchars(addslashes($r['requested_by_username'])); ?>')">
                                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                                                                Cancel Request
                                                            </button>
                                                        </div>
                                                    </div>
                                                </div>
                                                <?php else: ?>
                                                &mdash;
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <tr id="no-filter-match" style="display:none;">
                                        <td colspan="7" class="empty-state">No requests found for this filter.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="pagination" id="requests-pagination"></div>
                </div>
            </section>

        </main>

        <footer class="footer">
            &copy; <?php echo date('Y'); ?> UiAttend. All Rights Reserved.
        </footer>
    </div>

    <!-- CANCEL DELETE CONFIRM MODAL -->
    <div class="confirm-overlay" id="cancel-modal" aria-hidden="true">
        <div class="confirm-card" role="dialog" aria-modal="true">
            <div class="confirm-icon reject-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
            </div>
            <h3 class="confirm-title">Cancel Deletion Request</h3>
            <p class="confirm-text">Withdraw the deletion request for <strong id="cancel-name"></strong> (<span id="cancel-user"></span>)? The item will no longer be queued for deletion.</p>
            <div class="confirm-actions">
                <button type="button" class="confirm-btn confirm-cancel" id="cancel-cancel">Cancel</button>
                <form method="POST" action="MyDeleteRequest.php" id="cancel-form" style="display:inline;">
                    <input type="hidden" name="action" value="cancel_delete">
                    <input type="hidden" name="request_id" id="cancel-target" value="">
                    <button type="button" class="confirm-btn confirm-reject" onclick="requirePassword('cancel-form')">Withdraw Request</button>
                </form>
            </div>
        </div>
    </div>

    <script src="../../javascript/Admin/MyDeleteRequest.js?v=1.1"></script>
    <script src="../../javascript/shared_row_menu.js?v=1.0"></script>
    <script src="../../javascript/shared_password_confirm.js?v=4"></script>
</body>
</html>
