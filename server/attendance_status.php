<?php
/**
 * JSON status for the header's attendance pill (views/shared/attendance_status_pill.php).
 * Polled every few seconds by signed-in users. It is a background request, so it does
 * not count as activity for the idle session timeout.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');

if (empty($_SESSION['auth_user_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'state' => 'signed_out']);
    exit();
}

require_once __DIR__ . '/db.php';
// Release the session lock so this poll never delays the user's own page requests.
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

if (!$connect) {
    http_response_code(503);
    echo json_encode(['ok' => false, 'state' => 'unavailable', 'reason' => 'database']);
    exit();
}

require_once __DIR__ . '/attendance_status_lib.php';

echo json_encode(attendanceStatusSnapshot($connect), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
