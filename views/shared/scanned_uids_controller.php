<?php
require_once __DIR__ . '/../../server/scanned_uids.php';

$scannedUidRows = [];
if ($connect && (($_SESSION['auth_role'] ?? '') === 'SuperAdmin')) {
    $scannedUidRows = listAvailableScannedUids($connect);
    mysqli_close($connect);
    $connect = null;
}

$attendancePageTitle = 'Scanned UID | UiAttend';
$attendanceTopbar = 'Scanned UID';
$attendanceBadge = 'CARDS';
$attendanceHeadingHtml = 'Scanned <span class="gradient-text">UID</span>';
$attendanceSubtitle = 'Cards tapped on the reader that are not enrolled yet. Enrollment accepts only a UID from this list.';
$attendanceCustomMain = __DIR__ . '/scanned_uids_main.php';
$attendanceExtraCss = ['../../css/shared/attendance_records.css?v=1.8'];
$attendanceExtraJs = ['../../javascript/shared/scanned_uids.js?v=1.1.1'];
