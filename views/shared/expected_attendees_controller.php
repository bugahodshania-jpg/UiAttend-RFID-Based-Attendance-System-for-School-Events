<?php
require_once __DIR__ . '/../../server/live_attendance.php';
require_once __DIR__ . '/../../server/expected_attendees.php';

if ($connect) {
    ensureAttendanceEventsTable($connect);
    ensureAttendanceRecordsTable($connect);
    ensureUserSchoolInfoTable($connect);
}

// Today's events fill the event switcher; the requested event (from Live Attendance)
// is shown, falling back to the one Live Attendance would pick.
$expectedTodayEvents = liveAttendanceTodayEvents($connect);
$expectedEventId = (int)($_GET['event_id'] ?? 0);
if ($expectedEventId <= 0) {
    $expectedEventId = liveAttendanceDefaultEventId($expectedTodayEvents);
}
$expectedEvent = $connect ? expectedAttendeesEvent($connect, $expectedEventId) : null;
$expectedData = ($connect && $expectedEvent) ? expectedAttendeesList($connect, $expectedEvent) : ['organization' => null, 'scope_label' => '', 'students' => [], 'guests' => []];

$expectedEventOptions = $expectedTodayEvents;
if ($expectedEvent) {
    $listed = false;
    foreach ($expectedEventOptions as $option) {
        if ((int)$option['id'] === (int)$expectedEvent['id']) { $listed = true; break; }
    }
    if (!$listed) array_unshift($expectedEventOptions, $expectedEvent);
}

if ($connect) {
    mysqli_close($connect);
    $connect = null;
}

$attendancePageTitle = 'Expected Attendees | UiAttend';
$attendanceTopbar = 'Expected Attendees';
$attendanceBadge = 'ATTENDANCE';
$attendanceHeadingHtml = 'Expected <span class="gradient-text">Attendees</span>';
$attendanceSubtitle = 'Who should attend this event, and who has recorded.';
$attendanceCustomMain = __DIR__ . '/expected_attendees_main.php';
$attendanceExtraCss = [
    '../../css/shared/attendance_records.css?v=3.0',
    '../../css/shared/live_attendance.css?v=2.0',
];
$attendanceExtraJs = ['../../javascript/shared/expected_attendees.js?v=1.1'];
