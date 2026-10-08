<?php
require_once __DIR__ . '/../../server/attendance_records.php';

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
            (string)($_POST['reason'] ?? '')
        );
        if (!empty($queued['ok'])) {
            if (function_exists('logActivity')) {
                logActivity($connect, (int)($userId ?? 0), $authUsername ?? '', $authRole ?? '', 'System', 'Requested deletion of attendance record: ' . $label, 'Success');
            }
            $notice = 'success';
        } elseif (($queued['error'] ?? '') === 'duplicate') {
            $notice = 'duplicate';
        }
    }
    if ($connect) {
        mysqli_close($connect);
        $connect = null;
    }
    header('Location: Attendance_records.php?requested=' . $notice);
    exit();
}

if ($connect) {
    ensureAttendanceRecordsTable($connect);
}

$attendanceRecords = listAttendanceRecords($connect);
if ($connect) {
    mysqli_close($connect);
    $connect = null;
}

$attendancePageTitle = 'Attendance Records | UiAttend';
$attendanceTopbar = 'Attendance Records';
$attendanceBadge = 'ATTENDANCE';
$attendanceHeadingHtml = 'Attendance <span class="gradient-text">Records</span>';
$attendanceSubtitle = $orgAdminScope
    ? 'Records for students in your scope. Deletion is a request to the Super Admin.'
    : 'Review recorded attendance by participant, event, and session.';
$attendanceCustomMain = __DIR__ . '/attendance_records_main.php';
$attendanceExtraCss = ['../../css/shared/attendance_records.css?v=1.7'];
$attendanceExtraJs = ['../../javascript/shared/attendance_records.js?v=1.4'];
