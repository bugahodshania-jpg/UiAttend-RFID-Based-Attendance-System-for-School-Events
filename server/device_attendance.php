<?php
/**
 * RFID terminal endpoint for the ESP32 + RDM6300 reader.
 * The device token must match DEVICE_TOKEN in the Arduino sketch.
 */
define('UIATTEND_DEVICE_TOKEN', 'uiattend-rfid-2026');

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/live_attendance.php';
require_once __DIR__ . '/attendance_records.php';
require_once __DIR__ . '/scanned_uids.php';

header('Content-Type: application/json; charset=utf-8');

function deviceAttendanceRespond(array $payload) {
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit();
}

function deviceAttendanceAuthorized() {
    $header = (string)($_SERVER['HTTP_X_DEVICE_TOKEN'] ?? '');
    $posted = (string)($_POST['token'] ?? $_GET['token'] ?? '');
    $token = $header !== '' ? $header : $posted;
    return $token !== '' && hash_equals(UIATTEND_DEVICE_TOKEN, $token);
}

function deviceAttendanceCurrentEvent($connect) {
    $events = liveAttendanceTodayEvents($connect);
    $now = time();
    $best = null;
    $bestStart = 0;
    foreach ($events as $event) {
        $start = attendanceEventWindowTimestamp($event, 'time_start', $now);
        $absent = attendanceEventWindowTimestamp($event, 'time_absent', $now);
        if (!$start || !$absent) {
            continue;
        }
        if ($now >= $start && $now <= ($absent + 3600)) {
            if ($best === null || $start >= $bestStart) {
                $best = $event;
                $bestStart = $start;
            }
        }
    }
    return $best;
}

function deviceAttendanceEventFields($event) {
    if (!$event) {
        return [
            'event' => '',
            'session' => '',
            'type' => '',
            'window' => '',
            'window_status' => '',
        ];
    }
    $start = formatAttendanceEventTime($event['time_start'] ?? '');
    $absent = formatAttendanceEventTime($event['time_absent'] ?? '');
    return [
        'event' => (string)($event['event_name'] ?? ''),
        'session' => (string)($event['session'] ?? ''),
        'type' => strtoupper((string)($event['attendance_type'] ?? '')),
        'window' => trim($start . ' - ' . $absent),
        'window_status' => attendanceEventPunchStatus($event),
    ];
}

function deviceAttendanceEndsIn($event) {
    if (!$event) {
        return '';
    }
    $now = time();
    $absent = attendanceEventWindowTimestamp($event, 'time_absent', $now);
    if ($absent <= $now) {
        return 'Ended';
    }
    $mins = (int)ceil(($absent - $now) / 60);
    $hours = intdiv($mins, 60);
    $remain = $mins % 60;
    if ($hours > 0) {
        return $hours . 'h ' . $remain . 'm';
    }
    return $remain . 'm';
}

function deviceAttendanceNextFields($connect) {
    $next = null;
    $nextStart = 0;
    $now = time();
    foreach (liveAttendanceTodayEvents($connect) as $row) {
        $start = attendanceEventWindowTimestamp($row, 'time_start', $now);
        if ($start > $now && ($next === null || $start < $nextStart)) {
            $next = $row;
            $nextStart = $start;
        }
    }
    if (!$next) {
        return ['next_event' => '', 'next_window' => ''];
    }
    $start = formatAttendanceEventTime($next['time_start'] ?? '');
    $absent = formatAttendanceEventTime($next['time_absent'] ?? '');
    return [
        'next_event' => (string)($next['event_name'] ?? ''),
        'next_window' => trim($start . ' - ' . $absent),
    ];
}

function deviceAttendanceBasePayload($event, $uid, $registered, $status, $name, $publicId, $message, $ok, $error, $timeLabel) {
    global $connect;
    $fields = deviceAttendanceEventFields($event);
    $next = deviceAttendanceNextFields($connect);
    return array_merge($fields, $next, [
        'ends_in' => deviceAttendanceEndsIn($event),
        'ok' => $ok,
        'error' => $error,
        'registered' => $registered,
        'status' => $status,
        'name' => $name,
        'user_id' => $publicId,
        'uid' => $uid,
        'time' => $timeLabel,
        'message' => $message,
        'server_time' => date('Y-m-d H:i:s'),
    ]);
}

if (!deviceAttendanceAuthorized()) {
    deviceAttendanceRespond([
        'ok' => false,
        'error' => 'unauthorized',
        'message' => 'Device token rejected',
        'server_time' => date('Y-m-d H:i:s'),
    ]);
}

if (!$connect) {
    deviceAttendanceRespond([
        'ok' => false,
        'error' => 'database',
        'message' => 'Database offline',
        'server_time' => date('Y-m-d H:i:s'),
    ]);
}

ensureAttendanceRecordsTable($connect);

$action = (string)($_POST['action'] ?? $_GET['action'] ?? 'poll');
$event = deviceAttendanceCurrentEvent($connect);

if ($action === 'poll') {
    $payload = deviceAttendanceBasePayload(
        $event,
        '',
        false,
        '',
        '',
        '',
        $event ? 'Tap card' : 'No schedule right now',
        true,
        '',
        ''
    );
    deviceAttendanceRespond($payload);
}

if ($action !== 'punch') {
    deviceAttendanceRespond(deviceAttendanceBasePayload($event, '', false, '', '', '', 'Unknown action', false, 'action', ''));
}

$rfid = normalizeRfidUid($_POST['rfid_uid'] ?? $_POST['uid'] ?? '');
if (!preg_match('/^[A-Z0-9]{8,20}$/', $rfid)) {
    deviceAttendanceRespond(deviceAttendanceBasePayload($event, $rfid, false, '', '', '', 'Invalid card', false, 'invalid_uid', ''));
}

if (!$event) {
    $known = liveAttendanceFindStudent($connect, $rfid);
    if (!$known) {
        recordScannedUnregisteredUid($connect, $rfid);
    }
    deviceAttendanceRespond(deviceAttendanceBasePayload($event, $rfid, false, '', '', '', 'No schedule right now', false, 'no_event', ''));
}

$now = date('Y-m-d H:i:s');
$timeLabel = formatAttendanceRecordPunch($now);
$student = liveAttendanceFindStudent($connect, $rfid);

if (!$student) {
    $saved = saveUnregisteredAttendancePunch($connect, $rfid, $event, $now);
    $error = (string)($saved['error'] ?? '');
    $already = $error === 'already_in' || $error === 'already_out';
    if (empty($saved['ok']) && !$already) {
        deviceAttendanceRespond(deviceAttendanceBasePayload($event, $rfid, false, 'Not Register', 'Not Register', '', 'Could not save', false, $error !== '' ? $error : 'save', $timeLabel));
    }
    $message = $error === 'already_in' ? 'Already signed in' : ($error === 'already_out' ? 'Already signed out' : 'Not Register');
    if (!empty($saved['ok']) && function_exists('logActivity')) {
        logActivity($connect, 0, 'rfid-terminal', 'Device', 'System', 'Recorded unregistered RFID ' . $rfid, 'Success');
    }
    deviceAttendanceRespond(deviceAttendanceBasePayload(
        $event,
        $rfid,
        false,
        'Not Register',
        'Not Register',
        '',
        $message,
        !empty($saved['ok']),
        $already ? $error : '',
        $timeLabel
    ));
}

$invalid = liveAttendanceValidateStudent($student);
if ($invalid !== '') {
    $messages = [
        'not_student' => 'Not a student',
        'not_approved' => 'Not approved',
        'blocked' => 'Account blocked',
    ];
    deviceAttendanceRespond(deviceAttendanceBasePayload(
        $event,
        $rfid,
        true,
        '',
        attendanceRecordFullName($student),
        (string)($student['user_id'] ?? ''),
        $messages[$invalid] ?? 'Cannot record',
        false,
        $invalid,
        $timeLabel
    ));
}

$status = attendanceEventPunchStatus($event, $now);
$result = saveAttendanceRecordPunch($connect, $student, $event, $now, $status);
$error = (string)($result['error'] ?? '');
$already = $error === 'already_in' || $error === 'already_out';
if (empty($result['ok']) && !$already) {
    deviceAttendanceRespond(deviceAttendanceBasePayload(
        $event,
        $rfid,
        true,
        '',
        attendanceRecordFullName($student),
        (string)($student['user_id'] ?? ''),
        'Could not save',
        false,
        $error !== '' ? $error : 'save',
        $timeLabel
    ));
}

$savedStatus = (string)($result['status'] ?? $status);
$type = (string)($result['type'] ?? $event['attendance_type']);
$message = $error === 'already_in' ? 'Already signed in' : ($error === 'already_out' ? 'Already signed out' : $savedStatus);
if (!empty($result['ok']) && function_exists('logActivity')) {
    logActivity(
        $connect,
        (int)($student['id'] ?? 0),
        'rfid-terminal',
        'Device',
        'System',
        'Recorded ' . $type . ' ' . $savedStatus . ' for ' . attendanceRecordFullName($student),
        'Success'
    );
}

deviceAttendanceRespond(deviceAttendanceBasePayload(
    $event,
    $rfid,
    true,
    $savedStatus,
    attendanceRecordFullName($student),
    (string)($student['user_id'] ?? ''),
    $message,
    !empty($result['ok']),
    $already ? $error : '',
    $timeLabel
));
