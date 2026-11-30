<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['auth_user_id'])) {
    header('Location: ../login.php');
    exit();
}
if (($_SESSION['auth_role'] ?? '') === 'SuperAdmin') {
    header('Location: ../SuperAdmin/SystemLogs.php');
    exit();
}
if (($_SESSION['auth_role'] ?? '') !== 'Admin') {
    header('Location: ../User/UserDashboard.php');
    exit();
}
$systemLogsPortal = 'Admin';
require __DIR__ . '/../shared/system_logs_page.php';
