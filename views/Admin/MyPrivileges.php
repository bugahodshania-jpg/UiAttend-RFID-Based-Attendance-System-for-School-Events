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
if ($authRole !== 'Admin') {
    header('Location: ../User/UserDashboard.php');
    exit();
}
$userId = (int)$_SESSION['auth_user_id'];
$roleMap = ['SuperAdmin' => 'Super Admin', 'Admin' => 'Admin', 'User' => 'Student', 'Student' => 'Student'];
$roleLabel = $roleMap[$authRole] ?? 'Admin';

$firstName = '';
$lastName  = '';
$fullName  = '';
$username  = '';
$pendingApprovals = 0;
$myDeletePending = 0;

require_once __DIR__ . '/../../server/db.php';
$adminPrivileges = $connect ? getAdminPrivileges($connect, $userId) : getDefaultAdminPrivileges();
$canManageUsers = !empty($adminPrivileges['can_edit_user'])
    || !empty($adminPrivileges['can_block_user'])
    || !empty($adminPrivileges['can_request_deletion']);
$canApproveRegistration = !empty($adminPrivileges['can_approve_registration']);

$privilegeDefinitions = getAdminPrivilegeDefinitions();
$privilegeDescriptions = [
    'can_approve_registration' => 'You can approve or reject pending account registrations.',
    'can_block_user' => 'You can block or unblock user accounts.',
    'can_edit_user' => 'You can update user account information.',
    'can_request_deletion' => 'You can request deletion of users, registration records.',
];
$deniedDescriptions = [
    'can_approve_registration' => 'You cannot approve or reject pending account registrations.',
    'can_block_user' => 'You cannot block or unblock user accounts.',
    'can_edit_user' => 'You cannot update user account information.',
    'can_request_deletion' => 'You cannot request deletion of users, registration records.',
];

$grantedCount = 0;
foreach ($privilegeDefinitions as $privKey => $_privLabel) {
    if (!empty($adminPrivileges[$privKey])) {
        $grantedCount++;
    }
}
$deniedCount = count($privilegeDefinitions) - $grantedCount;

if ($connect) {
    $sql = "SELECT first_name, last_name, username FROM users WHERE id = ? LIMIT 1";
    if ($stmt = mysqli_prepare($connect, $sql)) {
        mysqli_stmt_bind_param($stmt, 'i', $userId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if ($res && $row = mysqli_fetch_assoc($res)) {
            $firstName = (string)($row['first_name'] ?? '');
            $lastName  = (string)($row['last_name'] ?? '');
            $fullName  = trim($firstName . ' ' . $lastName);
            $username  = (string)($row['username'] ?? '');
        }
        mysqli_stmt_close($stmt);
    }

    $pQ = mysqli_query($connect, "SELECT COUNT(*) AS c FROM users WHERE approval_status = 'Pending'");
    if ($pQ && $pR = mysqli_fetch_assoc($pQ)) {
        $pendingApprovals = (int)$pR['c'];
    }

    $dR = mysqli_query($connect, "SELECT COUNT(*) AS c FROM delete_requests WHERE requested_by = " . (int)$userId . " AND status = 'Pending'");
    if ($dR && $dRow = mysqli_fetch_assoc($dR)) {
        $myDeletePending = (int)$dRow['c'];
    }
    mysqli_close($connect);
}

$displayName = $fullName !== '' ? htmlspecialchars($fullName) : 'Admin';
$initial     = strtoupper(substr(trim($firstName !== '' ? $firstName : 'A'), 0, 1));

function privilegeIconSvg($key) {
    $icons = [
        'can_approve_registration' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><polyline points="16 11 18 13 22 9"></polyline>',
        'can_block_user' => '<rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path>',
        'can_edit_user' => '<path d="M12 20h9"></path><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"></path>',
        'can_request_deletion' => '<polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>',
    ];
    return $icons[$key] ?? '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Privileges | UiAttend</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../css/Admin/Profile.css?v=2.2">
    <link rel="stylesheet" href="../../css/Admin/MyPrivileges.css?v=1.2">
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
            <<?php echo $canManageUsers ? 'a href="Users_management.php"' : 'div aria-disabled="true"'; ?> class="side-item <?php echo $canManageUsers ? '' : 'is-locked'; ?>" title="<?php echo $canManageUsers ? 'Open users management' : 'Blocked: user management privileges required'; ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                </svg>
                Users Management
            </<?php echo $canManageUsers ? 'a' : 'div'; ?>>
            <<?php echo $canApproveRegistration ? 'a href="RegistrationApproval.php"' : 'div aria-disabled="true"'; ?> class="side-item <?php echo $canApproveRegistration ? '' : 'is-locked'; ?>" title="<?php echo $canApproveRegistration ? 'Open registration approval' : 'Blocked: registration approval privilege required'; ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <polyline points="16 11 18 13 22 9"></polyline>
                </svg>
                Pending Registration
                <?php if ($pendingApprovals > 0): ?>
                    <span class="side-badge"><?php echo $pendingApprovals; ?></span>
                <?php endif; ?>
            </<?php echo $canApproveRegistration ? 'a' : 'div'; ?>>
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

    <div class="main-wrapper">
        <header class="topbar">
            <div class="topbar-left">
                <button class="menu-toggle" id="menu-toggle" aria-label="Toggle menu">
                    <span></span><span></span><span></span>
                </button>
                <h3 class="topbar-title">My Privileges</h3>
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
                    <span class="welcome-badge">ACCOUNT</span>
                    <h2 class="welcome-heading">
                        My <span class="gradient-text">Privileges</span>
                    </h2>
                    <p class="welcome-subtitle">
                        These are the actions Super Admin has allowed or blocked for your account.
                    </p>
                </div>
            </section>

            <section class="dash-grid">
                <div class="dash-card span-12">
                    <div class="dash-card-head">
                        <div>
                            <h3>Account Privileges</h3>
                            <p>
                                <?php echo (int)$grantedCount; ?> allowed, <?php echo (int)$deniedCount; ?> not allowed.
                            </p>
                        </div>
                    </div>

                    <div class="privilege-card-list">
                        <?php foreach ($privilegeDefinitions as $privKey => $privLabel): ?>
                        <?php $isAllowed = !empty($adminPrivileges[$privKey]); ?>
                        <article class="privilege-item<?php echo $isAllowed ? '' : ' is-denied'; ?>">
                            <span class="privilege-item-icon">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <?php echo privilegeIconSvg($privKey); ?>
                                </svg>
                            </span>
                            <div class="privilege-item-copy">
                                <div class="privilege-item-head">
                                    <h4><?php echo htmlspecialchars($privLabel); ?></h4>
                                    <span class="status-pill <?php echo $isAllowed ? 'pill-green' : 'pill-red'; ?>"><?php echo $isAllowed ? 'Allowed' : 'Not Allowed'; ?></span>
                                </div>
                                <p><?php echo htmlspecialchars($isAllowed
                                    ? ($privilegeDescriptions[$privKey] ?? 'This action is enabled for your account.')
                                    : ($deniedDescriptions[$privKey] ?? 'This action is not allowed for your account.')); ?></p>
                            </div>
                        </article>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>
        </main>

        <footer class="footer">
            &copy; <?php echo date('Y'); ?> UiAttend. All Rights Reserved.
        </footer>
    </div>

    <script src="../../javascript/Admin/MyPrivileges.js?v=1.0"></script>
</body>
</html>
