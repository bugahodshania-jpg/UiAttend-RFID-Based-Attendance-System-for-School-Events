<?php
require_once __DIR__ . '/../../server/attendance_records.php';
require_once __DIR__ . '/../../server/user_school_info.php';
require_once __DIR__ . '/../../server/scanned_uids.php';

$rfidUidRows = [];
$scannedUidRows = [];
$showScannedUids = (($_SESSION['auth_role'] ?? '') === 'SuperAdmin');
$rfidOrgScope = null;
$rfidUpdated = (string)($_GET['updated'] ?? '');
if ($connect) {
    ensureUserSchoolInfoTable($connect);
    $rfidOrgScope = function_exists('attendanceAdminScopeForSession') ? attendanceAdminScopeForSession($connect) : null;
    $studentScopeSql = $rfidOrgScope ? attendanceAdminStudentScopeSql($connect, 'u', 's') : '';

    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && (string)($_POST['action'] ?? '') === 'update_rfid') {
        $targetId = (int)($_POST['user_id'] ?? 0);
        $nextUid = function_exists('normalizeRfidUid') ? normalizeRfidUid($_POST['rfid_uid'] ?? '') : '';
        $allowed = $targetId > 0;
        if ($allowed && $rfidOrgScope && function_exists('attendanceAdminUserInScope')) {
            $allowed = attendanceAdminUserInScope($connect, $targetId);
        }
        if (!$allowed) {
            header('Location: Rfid_uids.php?updated=scope');
            exit();
        }
        if ($nextUid === '' || !preg_match('/^[A-Z0-9]{8,20}$/', $nextUid)) {
            header('Location: Rfid_uids.php?updated=rfid');
            exit();
        }
        $saved = saveUserRfidUid($connect, $targetId, $nextUid);
        header('Location: Rfid_uids.php?updated=' . ($saved === '' ? 'success' : $saved));
        exit();
    }

    $sql = "SELECT u.id, u.user_id, u.first_name, u.middle_name, u.last_name, u.extension_name, u.role, u.approval_status,
                   s.rfid_uid
            FROM users u
            LEFT JOIN user_school_info s ON s.user_id = u.id
            WHERE u.approval_status = 'Approved'
              AND TRIM(u.first_name) <> ''
              AND TRIM(u.last_name) <> ''
              AND u.role IN ('User','Student','Admin','SuperAdmin')" . $studentScopeSql . "
            ORDER BY u.last_name ASC, u.first_name ASC, u.user_id ASC";
    $res = mysqli_query($connect, $sql);
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $fullName = attendanceRecordFullName($row);
            if ($fullName === '' || in_array(strtolower($fullName), ['unknown', 'not register', 'not registered'], true)) {
                continue;
            }
            $row['full_name'] = $fullName;
            $rfidUidRows[] = $row;
        }
        mysqli_free_result($res);
    }
    if ($showScannedUids) {
        $scannedUidRows = listAvailableScannedUids($connect);
    }
    mysqli_close($connect);
    $connect = null;
}

$attendancePageTitle = 'RFID UIDs | UiAttend';
$attendanceTopbar = 'RFID UIDs';
$attendanceBadge = 'CARDS';
$attendanceHeadingHtml = 'RFID <span class="gradient-text">UIDs</span>';
$attendanceSubtitle = $rfidOrgScope
    ? 'Card numbers registered to each student.'
    : 'Card numbers registered to each user. The reader must send this exact UID.';
$attendanceCustomMain = __DIR__ . '/rfid_uids_main.php';
$attendanceExtraCss = [
    '../../css/shared/attendance_records.css?v=1.9',
    '../../css/shared/row-menu.css',
    '../../css/shared/event_configuration.css?v=1.6',
];
$attendanceExtraJs = [
    '../../javascript/shared_row_menu.js?v=1.0',
    '../../javascript/shared/rfid_uids.js?v=1.2.1',
    '../../javascript/shared/scanned_uids.js?v=1.1.1',
];
