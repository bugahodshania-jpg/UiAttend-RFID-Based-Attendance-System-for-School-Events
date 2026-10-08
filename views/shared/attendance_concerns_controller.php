<?php
require_once __DIR__ . '/../../server/attendance_concerns.php';

if ($connect) {
    ensureAttendanceConcernsTable($connect);
}

$concernToast = '';
$concernError = '';
if (isset($_GET['replied'])) {
    $concernToast = 'replied';
} elseif (isset($_GET['updated'])) {
    $concernToast = 'updated';
} elseif (isset($_GET['resolved'])) {
    $concernToast = 'resolved';
} elseif (isset($_GET['reviewed'])) {
    $concernToast = 'reviewed';
}

$concernErrors = [
    'required' => 'Please add a reply or record change before saving.',
    'resolve_reason' => 'Please enter a reason before resolving this concern.',
    'missing' => 'That concern could not be found.',
    'save' => 'Could not save the review. Please try again.',
];

if (!function_exists('attendanceConcernRedirect')) {
    function attendanceConcernRedirect($connect, $query) {
        if ($connect) {
            mysqli_close($connect);
        }
        header('Location: Attendance_concerns.php?' . $query);
        exit();
    }
}

$postAction = $_SERVER['REQUEST_METHOD'] === 'POST' ? (string)($_POST['action'] ?? '') : '';
if ($postAction === 'review_concern') {
    $concernId = (int)($_POST['concern_id'] ?? 0);
    $result = reviewAttendanceConcern(
        $connect,
        $concernId,
        $_POST,
        (int)($userId ?? 0),
        $fullName !== '' ? $fullName : ($authUsername ?? 'Staff'),
        $authRole ?? ''
    );
    if (!empty($result['ok'])) {
        if (function_exists('logActivity')) {
            logActivity(
                $connect,
                (int)($userId ?? 0),
                $authUsername ?? '',
                $authRole ?? '',
                'System',
                'Reviewed attendance concern #' . $concernId,
                'Success'
            );
        }
        $status = (string)($result['status'] ?? 'Reviewed');
        $query = 'reviewed=1';
        if ($status === 'Updated') {
            $query = 'updated=1';
        } elseif ($status === 'Replied') {
            $query = 'replied=1';
        } elseif ($status === 'Resolved') {
            $query = 'resolved=1';
        }
        attendanceConcernRedirect($connect, $query);
    }
    $concernError = $concernErrors[$result['error'] ?? 'save'] ?? $concernErrors['save'];
}

$orgAdminScope = ($connect && function_exists('attendanceAdminScopeForSession')) ? attendanceAdminScopeForSession($connect) : null;
$attendanceConcerns = listAttendanceConcerns($connect);
$pendingConcerns = 0;
foreach ($attendanceConcerns as $concernRow) {
    if (($concernRow['status'] ?? '') === 'Pending') {
        $pendingConcerns++;
    }
}

if ($connect) {
    mysqli_close($connect);
    $connect = null;
}

$attendancePageTitle = 'Attendance Concerns | UiAttend';
$attendanceTopbar = 'Concerns';
$attendanceBadge = 'ATTENDANCE';
$attendanceHeadingHtml = 'Attendance <span class="gradient-text">Concerns</span>';
$attendanceSubtitle = $orgAdminScope
    ? 'Concerns from students in ' . attendanceAdminScopeLabel($orgAdminScope) . '.'
    : 'Review student concerns about attendance records, correct data, and reply.';
$attendanceCustomMain = __DIR__ . '/attendance_concerns_main.php';
$attendanceCustomFooter = __DIR__ . '/attendance_concerns_modal.php';
$attendanceExtraCss = [
    '../../css/shared/attendance_records.css?v=1.5',
    '../../css/shared/attendance_concerns.css?v=1.4',
];
$attendanceExtraJs = ['../../javascript/shared/attendance_concerns.js?v=1.2'];
