<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['auth_user_id']) || ($_SESSION['auth_role'] ?? '') !== 'SuperAdmin') {
    http_response_code(401);
    echo json_encode(['ok' => false, 'message' => 'Unauthorized']);
    exit();
}

require_once __DIR__ . '/db.php';

$userId = (int)$_SESSION['auth_user_id'];
$action = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = trim((string)($_POST['action'] ?? ''));
} else {
    $action = trim((string)($_GET['action'] ?? 'list'));
}

if ($action === 'mark_read') {
    $id = (int)($_POST['id'] ?? 0);
    $ok = markNotificationRead($connect, $id, $userId);
    echo json_encode([
        'ok' => (bool)$ok,
        'unread' => countUnreadNotifications($connect, $userId),
    ]);
    exit();
}

if ($action === 'mark_all') {
    $ok = markAllNotificationsRead($connect, $userId);
    echo json_encode([
        'ok' => (bool)$ok,
        'unread' => countUnreadNotifications($connect, $userId),
    ]);
    exit();
}

backfillBlockedSuperAdminNotifications($connect);
$list = getBellNotificationsForUser($connect, $userId, 5);

echo json_encode([
    'ok' => true,
    'unread' => countUnreadNotifications($connect, $userId),
    'notifications' => $list,
]);
