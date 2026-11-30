<?php
/*
 * Shared Admin sidebar navigation.
 *
 * Rendered inside an existing <nav class="sidebar-nav"> wrapper. Keep every Admin
 * page pointing here so the module list stays identical everywhere.
 *
 * Optional variables before including this file:
 *   $sidebarLockByPrivilege  Set true to render Users Management / Pending
 *                            Registration as disabled items when the current
 *                            admin lacks the matching privilege.
 * Used variables with fallbacks: $pendingApprovals, $myDeletePending,
 * $canManageUsers, $canApproveRegistration.
 */
$navPage = basename((string)($_SERVER['SCRIPT_NAME'] ?? ''));
$navActive = function ($file) use ($navPage) {
    return $navPage === $file ? ' active' : '';
};
$navPendingApprovals = isset($pendingApprovals) ? (int)$pendingApprovals : (int)($counts['Pending'] ?? 0);
$navMyDeletePending = isset($myDeletePending) ? (int)$myDeletePending : 0;
$navLockByPrivilege = !empty($sidebarLockByPrivilege);
$navCanManageUsers = !$navLockByPrivilege || !isset($canManageUsers) || (bool)$canManageUsers;
$navCanApproveRegistration = !$navLockByPrivilege || !isset($canApproveRegistration) || (bool)$canApproveRegistration;
?>
            <span class="sidebar-label">Main</span>
            <a href="AdminDashboard.php" class="side-item<?php echo $navActive('AdminDashboard.php'); ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="7" height="7"></rect>
                    <rect x="14" y="3" width="7" height="7"></rect>
                    <rect x="14" y="14" width="7" height="7"></rect>
                    <rect x="3" y="14" width="7" height="7"></rect>
                </svg>
                Dashboard
            </a>

            <span class="sidebar-label sidebar-label-group">Management</span>
            <<?php echo $navCanManageUsers ? 'a href="Users_management.php"' : 'div aria-disabled="true"'; ?> class="side-item<?php echo $navActive('Users_management.php'); ?><?php echo $navCanManageUsers ? '' : ' is-locked'; ?>" title="<?php echo $navCanManageUsers ? 'Open users management' : 'Blocked: user management privileges required'; ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                </svg>
                Users Management
            </<?php echo $navCanManageUsers ? 'a' : 'div'; ?>>
            <<?php echo $navCanApproveRegistration ? 'a href="RegistrationApproval.php"' : 'div aria-disabled="true"'; ?> class="side-item<?php echo $navActive('RegistrationApproval.php'); ?><?php echo $navCanApproveRegistration ? '' : ' is-locked'; ?>" title="<?php echo $navCanApproveRegistration ? 'Open pending registration' : 'Blocked: registration approval privilege required'; ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m2 10 10-5 10 5-10 5-10-5z"></path>
                    <path d="M6 12.5V17c0 2 12 2 12 0v-4.5"></path>
                    <path d="M22 10v6"></path>
                </svg>
                Pending Registration
                <?php if ($navPendingApprovals > 0): ?><span class="side-badge"><?php echo $navPendingApprovals; ?></span><?php endif; ?>
            </<?php echo $navCanApproveRegistration ? 'a' : 'div'; ?>>
            <a href="MyDeleteRequest.php" class="side-item<?php echo $navActive('MyDeleteRequest.php'); ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="3 6 5 6 21 6"></polyline>
                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                </svg>
                My Delete Request
                <?php if ($navMyDeletePending > 0): ?><span class="side-badge badge-red"><?php echo $navMyDeletePending; ?></span><?php endif; ?>
            </a>

            <?php include __DIR__ . '/../shared/attendance_nav.php'; ?>

            <span class="sidebar-label sidebar-label-group">Logs</span>
            <a href="LoginLogs.php" class="side-item<?php echo $navActive('LoginLogs.php'); ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path>
                    <polyline points="10 17 15 12 10 7"></polyline>
                    <line x1="15" y1="12" x2="3" y2="12"></line>
                </svg>
                Login Logs
            </a>
            <a href="ActivityLogs.php" class="side-item<?php echo $navActive('ActivityLogs.php'); ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline>
                </svg>
                Activity Logs
            </a>
            <?php include __DIR__ . '/../shared/system_logs_nav.php'; ?>
            <script src="../../javascript/Admin/sidebar_position.js?v=1.0"></script>
