<?php
require_once __DIR__ . '/../../server/live_attendance.php';

if ($connect) {
    ensureAttendanceEventsTable($connect);
    ensureAttendanceRecordsTable($connect);
    ensureUserSchoolInfoTable($connect);
}

$liveEvents = liveAttendanceTodayEvents($connect);
$liveDefaultEventId = liveAttendanceDefaultEventId($liveEvents);

if ($connect) {
    mysqli_close($connect);
    $connect = null;
}

$attendancePageTitle = 'Live Attendance | UiAttend';
$attendanceTopbar = 'Live Attendance';
$attendanceBadge = 'ATTENDANCE';
$attendanceHeadingHtml = 'Live <span class="gradient-text">Attendance</span>';
$attendanceSubtitle = 'Scan a student card or enter a school ID to record attendance in real time.';
$attendanceCustomMain = __DIR__ . '/live_attendance_main.php';
$attendanceExtraCss = ['../../css/shared/live_attendance.css?v=1.3'];
$attendanceExtraJs = ['../../javascript/shared/live_attendance.js?v=1.4'];
