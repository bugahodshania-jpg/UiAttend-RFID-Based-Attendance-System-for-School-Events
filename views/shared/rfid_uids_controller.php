<?php
require_once __DIR__ . '/../../server/attendance_records.php';
require_once __DIR__ . '/../../server/user_school_info.php';

$rfidUidRows = [];
$rfidOrgScope = null;
if ($connect) {
    ensureUserSchoolInfoTable($connect);
    $rfidOrgScope = function_exists('attendanceAdminScopeForSession') ? attendanceAdminScopeForSession($connect) : null;
    $studentScopeSql = $rfidOrgScope ? attendanceAdminStudentScopeSql($connect, 'u', 's') : '';
    $sql = "SELECT u.id, u.user_id, u.first_name, u.middle_name, u.last_name, u.extension_name, u.role,
                   s.rfid_uid
            FROM users u
            LEFT JOIN user_school_info s ON s.user_id = u.id
            WHERE 1=1" . $studentScopeSql . "
            ORDER BY u.last_name ASC, u.first_name ASC, u.user_id ASC";
    $res = mysqli_query($connect, $sql);
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $rfidUidRows[] = $row;
        }
        mysqli_free_result($res);
    }
    mysqli_close($connect);
    $connect = null;
}

$attendancePageTitle = 'RFID UIDs | UiAttend';
$attendanceTopbar = 'RFID UIDs';
$attendanceBadge = 'CARDS';
$attendanceHeadingHtml = 'RFID <span class="gradient-text">UIDs</span>';
$attendanceSubtitle = $rfidOrgScope
    ? 'Card numbers for students in ' . attendanceAdminScopeLabel($rfidOrgScope) . '.'
    : 'Card numbers registered to each user. The reader must send this exact UID.';
$attendanceCustomMain = __DIR__ . '/rfid_uids_main.php';
$attendanceExtraCss = ['../../css/shared/attendance_records.css?v=1.6'];
$attendanceExtraJs = ['../../javascript/shared/rfid_uids.js?v=1.0'];
