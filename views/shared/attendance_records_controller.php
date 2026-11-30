<?php
require_once __DIR__ . '/../../server/attendance_records.php';
require_once __DIR__ . '/../../server/live_attendance.php';

$recordRequestNotice = '';
$orgAdminScope = ($connect && function_exists('attendanceAdminScopeForSession')) ? attendanceAdminScopeForSession($connect) : null;

if ($connect && $orgAdminScope && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'request_delete_record') {
    ensureAttendanceRecordsTable($connect);
    $record = attendanceAdminFindScopedRecord($connect, (int)($_POST['record_id'] ?? 0));
    $notice = 'error';
    if ($record) {
        $student = trim((string)($record['first_name'] ?? '') . ' ' . (string)($record['last_name'] ?? ''));
        if ($student === '') {
            $student = (string)($record['public_user_id'] ?? 'Student');
        }
        $label = $student . ' · ' . (string)($record['event_name'] ?? 'Event') . ' · ' . (string)($record['event_date'] ?? '') . ' · ' . (string)($record['session'] ?? '');
        $queued = attendanceAdminQueueDeleteRequest(
            $connect,
            (int)($userId ?? 0),
            (string)($authUsername ?? ''),
            'attendance_record',
            (int)$record['id'],
            $label,
            (string)($_POST['reason'] ?? ''),
            $_FILES['proof'] ?? null
        );
        if (!empty($queued['ok'])) {
            if (function_exists('logActivity')) {
                logSystem($connect, (int)($userId ?? 0), $authUsername ?? '', $authRole ?? '', 'System', 'Requested deletion of attendance record: ' . $label, 'Success');
            }
            $notice = 'success';
        } elseif (($queued['error'] ?? '') === 'duplicate') {
            $notice = 'duplicate';
        } elseif (($queued['error'] ?? '') === 'proof') {
            $notice = 'proof';
        } elseif (($queued['error'] ?? '') === 'reason') {
            $notice = 'reason';
        }
    }
    if ($connect) {
        mysqli_close($connect);
        $connect = null;
    }
    header('Location: Attendance_records.php?requested=' . $notice);
    exit();
}

$liveEvents = [];
$liveDefaultEventId = 0;
if ($connect) {
    ensureAttendanceRecordsTable($connect);
    $liveEvents = liveAttendanceTodayEvents($connect);
    $liveDefaultEventId = liveAttendanceDefaultEventId($liveEvents);
}

$adminRequestableRecordIds = $orgAdminScope ? attendanceAdminScopedRecordIds($connect) : [];
$attendanceRecords = listAttendanceRecords($connect, true);
if ($connect) {
    mysqli_close($connect);
    $connect = null;
}

$attendancePageTitle = 'Attendance Records | UiAttend';
$attendanceTopbar = 'Attendance Records';
$attendanceBadge = 'ATTENDANCE';
$attendanceHeadingHtml = 'Attendance <span class="gradient-text">Records</span>';
$attendanceSubtitle = 'Review all recorded attendance by participant, event, and session.';
$attendanceCustomMain = __DIR__ . '/attendance_records_main.php';
$attendanceExtraCss = [
    '../../css/shared/attendance_records.css?v=2.7',
    '../../css/shared/event_configuration.css?v=1.6',
    '../../css/shared/live_attendance.css?v=1.4',
    '../../css/shared/deletion_proof.css?v=1.5',
];
$attendanceExtraJs = [
    '../../javascript/shared/live_attendance.js?v=1.6',
    '../../javascript/shared/deletion_proof.js?v=1.1',
    '../../javascript/shared/deletion_reason.js?v=1.0',
    '../../javascript/shared/attendance_records.js?v=1.8.1',
];
