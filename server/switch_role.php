<?php
// Switches the signed-in account between its student dashboard and the organizations it
// administers ("admin mode"), after the account's password is confirmed.
//   POST target=student      -> back to the student dashboard (students only)
//   POST target=<org id>     -> admin of that organization (must be assigned to it)
// Responds with JSON: {ok: true, redirect: "..."} or {ok: false, error: "..."}.
// CSRF is checked for every POST by orgLegacyGuard (db.php); the page sends the token.
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');

function switchRoleRespond(array $payload, $status = 200) {
    http_response_code($status);
    echo json_encode($payload);
    exit();
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || empty($_SESSION['auth_user_id'])
    || !in_array($_SESSION['auth_role'] ?? '', ['User', 'Admin'], true)) {
    switchRoleRespond(['ok' => false, 'error' => 'Please sign in again.'], 401);
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/attendance_admin_scope.php';
if (!$connect) {
    switchRoleRespond(['ok' => false, 'error' => 'The server is unavailable. Try again in a moment.'], 503);
}

$userId = (int)$_SESSION['auth_user_id'];
$username = (string)($_SESSION['auth_username'] ?? '');
$target = trim((string)($_POST['target'] ?? ''));
$password = (string)($_POST['password'] ?? '');

$res = mysqli_query($connect, "SELECT role, password_hash FROM users WHERE id = " . $userId . " LIMIT 1");
$account = $res ? mysqli_fetch_assoc($res) : null;
if (!$account || !in_array($account['role'], ['User', 'Admin'], true)) {
    switchRoleRespond(['ok' => false, 'error' => 'This account cannot switch roles.'], 403);
}
$dbRole = (string)$account['role'];

// Failed password attempts are limited to 5 per 10 minutes per account
// (stored in organization_rate_limits, the table the app already uses for this).
$limitBucket = hash('sha256', 'role-switch:' . $userId);
$limitRow = null;
if ($stmt = mysqli_prepare($connect, "SELECT attempts, window_started FROM organization_rate_limits WHERE bucket_hash = ? LIMIT 1")) {
    mysqli_stmt_bind_param($stmt, 's', $limitBucket);
    mysqli_stmt_execute($stmt);
    $r = mysqli_stmt_get_result($stmt);
    $limitRow = $r ? mysqli_fetch_assoc($r) : null;
    mysqli_stmt_close($stmt);
}
$windowOpen = $limitRow && strtotime($limitRow['window_started']) > time() - 600;
if ($windowOpen && (int)$limitRow['attempts'] >= 5) {
    switchRoleRespond(['ok' => false, 'error' => 'Too many wrong passwords. Wait 10 minutes, then try again.'], 429);
}

if ($password === '' || empty($account['password_hash']) || !password_verify($password, $account['password_hash'])) {
    if ($windowOpen) {
        mysqli_query($connect, "UPDATE organization_rate_limits SET attempts = attempts + 1 WHERE bucket_hash = '" . $limitBucket . "'");
    } else {
        mysqli_query($connect, "INSERT INTO organization_rate_limits (bucket_hash, attempts, window_started) VALUES ('" . $limitBucket . "', 1, NOW())
                                ON DUPLICATE KEY UPDATE attempts = 1, window_started = NOW()");
    }
    if (function_exists('logActivity')) {
        logActivity($connect, $userId, $username, $_SESSION['auth_role'], 'Security', 'Wrong password while switching role', 'Failed');
    }
    switchRoleRespond(['ok' => false, 'error' => $password === '' ? 'Enter your password.' : 'Incorrect password.']);
}
mysqli_query($connect, "DELETE FROM organization_rate_limits WHERE bucket_hash = '" . $limitBucket . "'");

$appUrl = '/UiAttend';
$docRoot = rtrim(str_replace('\\', '/', (string)($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
$appRoot = str_replace('\\', '/', dirname(__DIR__));
if ($docRoot !== '' && stripos($appRoot, $docRoot) === 0) {
    $appUrl = substr($appRoot, strlen($docRoot));
}

if ($target === 'student') {
    if ($dbRole !== 'User') {
        switchRoleRespond(['ok' => false, 'error' => 'This account has no student dashboard.'], 403);
    }
    unset($_SESSION['org_admin_mode'], $_SESSION['attendance_active_org_id'], $_SESSION['attendance_org_admin'], $_SESSION['attendance_org_name']);
    $_SESSION['auth_role'] = 'User';
    if (function_exists('logActivity')) {
        logActivity($connect, $userId, $username, 'User', 'Security', 'Switched to the student dashboard', 'Success');
    }
    switchRoleRespond(['ok' => true, 'redirect' => $appUrl . '/views/User/UserDashboard.php']);
}

$organizationId = (int)$target;
$organization = null;
foreach (attendanceAdminOrganizationsForUser($connect, $userId) as $org) {
    if ($org['organization_id'] === $organizationId) {
        $organization = $org;
        break;
    }
}
if (!$organization) {
    if (function_exists('logActivity')) {
        logActivity($connect, $userId, $username, $_SESSION['auth_role'], 'Security', 'Refused switch to an organization they are not assigned to (#' . $organizationId . ')', 'Failed');
    }
    switchRoleRespond(['ok' => false, 'error' => 'You are not an admin of that organization.'], 403);
}

$_SESSION['attendance_active_org_id'] = $organization['organization_id'];
$_SESSION['attendance_org_name'] = $organization['organization_name'];
$_SESSION['attendance_org_admin'] = 1;
if ($dbRole === 'User') {
    $_SESSION['org_admin_mode'] = 1;
}
$_SESSION['auth_role'] = 'Admin';
if (function_exists('logActivity')) {
    logActivity($connect, $userId, $username, 'Admin', 'Organization', 'Switched to organization admin of ' . $organization['organization_name'], 'Success');
}
switchRoleRespond(['ok' => true, 'redirect' => $appUrl . '/views/Admin/AdminDashboard.php']);
