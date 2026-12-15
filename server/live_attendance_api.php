<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

$role = (string)($_SESSION['auth_role'] ?? '');
if (!isset($_SESSION['auth_user_id']) || ($role !== 'SuperAdmin' && $role !== 'Admin')) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'auth']);
    exit();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/live_attendance.php';

// An organization Admin may only look up or record students inside their active
// organization's scope (an Admin with no organization has no students at all).
function liveAttendanceRequireStudentInScope($connect, $student) {
    if (function_exists('attendanceAdminUserInScope') && !attendanceAdminUserInScope($connect, (int)($student['id'] ?? 0))) {
        echo json_encode(['ok' => false, 'error' => 'out_of_scope']);
        exit();
    }
}

if (!$connect) {
    echo json_encode(['ok' => false, 'error' => 'save']);
    exit();
}

$action = (string)($_POST['action'] ?? $_GET['action'] ?? 'record');
$authUserId = (int)($_SESSION['auth_user_id'] ?? 0);
$authUsername = (string)($_SESSION['auth_username'] ?? '');

function liveAttendanceJsonError($error) {
    echo json_encode(['ok' => false, 'error' => $error]);
    exit();
}

if ($action === 'lookup') {
    $code = trim((string)($_POST['school_id'] ?? $_POST['code'] ?? ''));
    if ($code === '') {
        liveAttendanceJsonError('required');
    }
    $student = liveAttendanceFindStudent($connect, $code);
    if (!$student) {
        liveAttendanceJsonError('not_found');
    }
    $invalid = liveAttendanceValidateStudent($student);
    if ($invalid !== '') {
        liveAttendanceJsonError($invalid);
    }
    liveAttendanceRequireStudentInScope($connect, $student);
    echo json_encode(['ok' => true, 'student' => liveAttendanceStudentPayload($student)]);
    exit();
}

if ($action === 'recent') {
    echo json_encode(['ok' => true, 'recent' => liveAttendanceRecentRows($connect, 12)]);
    exit();
}

$eventId = (int)($_POST['event_id'] ?? 0);
$events = liveAttendanceTodayEvents($connect);
$event = null;
foreach ($events as $row) {
    if ((int)$row['id'] === $eventId) {
        $event = $row;
        break;
    }
}
if (!$event) {
    liveAttendanceJsonError('no_event');
}

$code = trim((string)($_POST['school_id'] ?? $_POST['rfid_uid'] ?? $_POST['code'] ?? ''));
if ($code === '') {
    liveAttendanceJsonError('required');
}

$student = liveAttendanceFindStudent($connect, $code);
if (!$student) {
    liveAttendanceJsonError('not_found');
}
$invalid = liveAttendanceValidateStudent($student);
if ($invalid !== '') {
    liveAttendanceJsonError($invalid);
}
liveAttendanceRequireStudentInScope($connect, $student);

$now = date('Y-m-d H:i:s');
$status = attendanceEventPunchStatus($event, $now);
$result = saveAttendanceRecordPunch($connect, $student, $event, $now, $status);
if (empty($result['ok'])) {
    $punchError = (string)($result['error'] ?? 'save');
    if ($punchError !== 'already_in' && $punchError !== 'already_out' && function_exists('logSystem')) {
        logSystem($connect, $authUserId, $authUsername, $role, 'System', 'Attendance punch could not be saved.', 'Failed');
    }
    liveAttendanceJsonError($punchError);
}

$type = (string)($result['type'] ?? $event['attendance_type']);
$payload = liveAttendancePunchPayload($student, $event, $type, $status, $now, !empty($result['is_guest']));

logSystem(
    $connect,
    $authUserId,
    $authUsername,
    $role,
    'System',
    'Recorded live attendance ' . $type . ' for ' . ($payload['public_user_id'] ?: $payload['full_name']),
    'Success'
);

echo json_encode([
    'ok' => true,
    'record' => $payload,
    'recent' => liveAttendanceRecentRows($connect, 12),
]);
