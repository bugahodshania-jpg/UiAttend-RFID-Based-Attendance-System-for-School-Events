<?php
// Switches the signed-in Admin's active organization (the organization every Admin page
// is limited to). Only an organization the Admin is assigned to is accepted, and the
// choice is re-checked against the database on every later request as well.
if (session_status() === PHP_SESSION_NONE) { session_start(); }

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/attendance_admin_scope.php';

// Return to the Admin page the switch was made from (a bare file name in views/Admin only).
$back = (string)($_POST['return_to'] ?? '');
if (!preg_match('/^[A-Za-z_]+\.php$/', $back) || !is_file(__DIR__ . '/../views/Admin/' . $back)) {
    $back = 'AdminDashboard.php';
}
$target = '../views/Admin/' . $back;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || ($_SESSION['auth_role'] ?? '') !== 'Admin' || empty($_SESSION['auth_user_id'])) {
    header('Location: ../views/login.php');
    exit();
}

$token = (string)($_POST['switch_token'] ?? '');
$expected = (string)($_SESSION['attendance_switch_token'] ?? '');
if ($expected === '' || !hash_equals($expected, $token)) {
    header('Location: ' . $target);
    exit();
}

$organizationId = (int)($_POST['organization_id'] ?? 0);
$before = attendanceAdminScopeForSession($connect);
if ($connect && attendanceAdminSetActiveOrganization($connect, $organizationId)) {
    $after = attendanceAdminScopeForSession($connect);
    if (function_exists('logActivity') && $before && (int)($before['organization_id'] ?? 0) !== $organizationId) {
        logActivity(
            $connect,
            (int)$_SESSION['auth_user_id'],
            (string)($_SESSION['auth_username'] ?? ''),
            'Admin',
            'Organization',
            'Switched active organization to ' . (string)($after['organization_name'] ?? ''),
            'Success'
        );
    }
    $_SESSION['attendance_org_name'] = (string)($after['organization_name'] ?? '');
} elseif (function_exists('logActivity')) {
    logActivity($connect, (int)$_SESSION['auth_user_id'], (string)($_SESSION['auth_username'] ?? ''), 'Admin', 'Organization', 'Refused switch to an organization they are not assigned to (#' . $organizationId . ')', 'Failed');
}

header('Location: ' . $target);
exit();
