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
$authUsername = '';
$publicUserId = '';
$pendingApprovals = 0;
$pendingDelete = 0;
$pendingConcerns = 0;
$notifications = [];
$unreadNotifications = 0;

require_once __DIR__ . '/../../server/db.php';
require_once __DIR__ . '/../../server/attendance_concerns.php';

if ($connect) {
    $sql = "SELECT user_id, first_name, last_name, username FROM users WHERE id = ? LIMIT 1";
    if ($stmt = mysqli_prepare($connect, $sql)) {
        mysqli_stmt_bind_param($stmt, 'i', $userId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if ($res && $row = mysqli_fetch_assoc($res)) {
            $publicUserId = (string)($row['user_id'] ?? '');
            $firstName = (string)($row['first_name'] ?? '');
            $lastName  = (string)($row['last_name'] ?? '');
            $authUsername = (string)($row['username'] ?? '');
            $fullName  = trim($firstName . ' ' . $lastName);
        }
        mysqli_stmt_close($stmt);
    }

    $pQ = mysqli_query($connect, "SELECT COUNT(*) AS c FROM users WHERE approval_status = 'Pending'");
    if ($pQ && $pR = mysqli_fetch_assoc($pQ)) {
        $pendingApprovals = (int)$pR['c'];
    }

    $dR = mysqli_query($connect, "SELECT COUNT(*) AS c FROM delete_requests WHERE status = 'Pending'");
    if ($dR && $dRow = mysqli_fetch_assoc($dR)) {
        $pendingDelete = (int)$dRow['c'];
    }

    $pendingConcerns = countPendingAttendanceConcerns($connect);

    $notifications = getBellNotificationsForUser($connect, $userId, 5);
    $unreadNotifications = countUnreadNotifications($connect, $userId);
}

$displayName = $fullName !== '' ? htmlspecialchars($fullName) : 'Super Admin';
$initial     = strtoupper(substr(trim($firstName !== '' ? $firstName : 'S'), 0, 1));
