<?php

function ensureScannedUidsTable($connect) {
    static $done = false;
    if ($done || !$connect) {
        return;
    }
    $done = true;
    @mysqli_query(
        $connect,
        "CREATE TABLE IF NOT EXISTS scanned_uids (
            id INT AUTO_INCREMENT PRIMARY KEY,
            rfid_uid VARCHAR(32) NOT NULL,
            first_scanned_at DATETIME NOT NULL,
            last_scanned_at DATETIME NOT NULL,
            scan_count INT NOT NULL DEFAULT 1,
            enrolled_user_id INT NULL,
            enrolled_at DATETIME NULL,
            UNIQUE KEY uq_scanned_rfid (rfid_uid),
            INDEX idx_scanned_enrolled (enrolled_user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
    if (function_exists('ensureUserSchoolInfoTable')) {
        ensureUserSchoolInfoTable($connect);
    }
    @mysqli_query(
        $connect,
        "INSERT IGNORE INTO scanned_uids (rfid_uid, first_scanned_at, last_scanned_at, scan_count)
         SELECT r.rfid_uid,
                MIN(COALESCE(r.sign_in_at, r.sign_out_at, r.created_at)),
                MAX(COALESCE(r.sign_out_at, r.sign_in_at, r.created_at)),
                COUNT(*)
         FROM attendance_records r
         LEFT JOIN user_school_info s ON s.rfid_uid = r.rfid_uid
         WHERE r.rfid_uid <> ''
           AND s.id IS NULL
           AND (r.user_id = 0 OR r.sign_in_status = 'Not Register' OR r.sign_out_status = 'Not Register')
         GROUP BY r.rfid_uid"
    );
}

function recordScannedUnregisteredUid($connect, $rfid, $scannedAt = null) {
    if (!$connect || !function_exists('normalizeRfidUid')) {
        return false;
    }
    ensureScannedUidsTable($connect);
    $rfid = normalizeRfidUid($rfid);
    if (!preg_match('/^[A-Z0-9]{8,20}$/', $rfid)) {
        return false;
    }
    if (function_exists('rfidUidIsTaken') && rfidUidIsTaken($connect, $rfid, 0)) {
        return false;
    }
    $scannedAt = $scannedAt ?: date('Y-m-d H:i:s');
    $ok = false;
    $sql = "INSERT INTO scanned_uids (rfid_uid, first_scanned_at, last_scanned_at, scan_count)
            VALUES (?, ?, ?, 1)
            ON DUPLICATE KEY UPDATE
                scan_count = scan_count + 1,
                last_scanned_at = VALUES(last_scanned_at),
                enrolled_user_id = NULL,
                enrolled_at = NULL";
    if ($stmt = mysqli_prepare($connect, $sql)) {
        mysqli_stmt_bind_param($stmt, 'sss', $rfid, $scannedAt, $scannedAt);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
    return $ok;
}

function scannedUidEnrollmentError($connect, $rfid, $keepUserId = 0) {
    if (!$connect || !function_exists('normalizeRfidUid')) {
        return 'rfid';
    }
    ensureScannedUidsTable($connect);
    $rfid = normalizeRfidUid($rfid);
    $keepUserId = (int)$keepUserId;
    if ($rfid === '') {
        return '';
    }
    if (!preg_match('/^[A-Z0-9]{8,20}$/', $rfid)) {
        return 'rfid';
    }
    if ($keepUserId > 0 && function_exists('userSchoolInfoRow')) {
        $current = userSchoolInfoRow($connect, $keepUserId);
        $currentUid = normalizeRfidUid($current['rfid_uid'] ?? '');
        if ($currentUid !== '' && $currentUid === $rfid) {
            return '';
        }
    }
    if (function_exists('rfidUidIsTaken') && rfidUidIsTaken($connect, $rfid, $keepUserId)) {
        return 'rfid_taken';
    }
    $owner = 0;
    $found = false;
    if ($stmt = mysqli_prepare($connect, "SELECT enrolled_user_id FROM scanned_uids WHERE rfid_uid = ? LIMIT 1")) {
        mysqli_stmt_bind_param($stmt, 's', $rfid);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $row = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);
        if ($row) {
            $found = true;
            $owner = (int)($row['enrolled_user_id'] ?? 0);
        }
    }
    if (!$found) {
        return 'rfid_not_scanned';
    }
    if ($owner > 0 && $owner !== $keepUserId && function_exists('userSchoolInfoRow')) {
        $ownerRow = userSchoolInfoRow($connect, $owner);
        $ownerUid = normalizeRfidUid($ownerRow['rfid_uid'] ?? '');
        if ($ownerUid === $rfid) {
            return 'rfid_taken';
        }
    }
    return '';
}

function releaseScannedUid($connect, $rfid, $userId) {
    if (!$connect || !function_exists('normalizeRfidUid')) {
        return;
    }
    ensureScannedUidsTable($connect);
    $rfid = normalizeRfidUid($rfid);
    $userId = (int)$userId;
    if ($rfid === '' || $userId <= 0) {
        return;
    }
    if ($stmt = mysqli_prepare($connect, "UPDATE scanned_uids SET enrolled_user_id = NULL, enrolled_at = NULL WHERE rfid_uid = ? AND enrolled_user_id = ?")) {
        mysqli_stmt_bind_param($stmt, 'si', $rfid, $userId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}

function markScannedUidEnrolled($connect, $rfid, $userId) {
    if (!$connect || !function_exists('normalizeRfidUid')) {
        return;
    }
    ensureScannedUidsTable($connect);
    $rfid = normalizeRfidUid($rfid);
    $userId = (int)$userId;
    if ($rfid === '' || $userId <= 0) {
        return;
    }
    $now = date('Y-m-d H:i:s');
    if ($stmt = mysqli_prepare($connect, "UPDATE scanned_uids SET enrolled_user_id = ?, enrolled_at = ? WHERE rfid_uid = ? AND (enrolled_user_id IS NULL OR enrolled_user_id = ?)")) {
        mysqli_stmt_bind_param($stmt, 'issi', $userId, $now, $rfid, $userId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}

function commitScannedUidEnrollment($connect, $userId, $newRfid, $previousRfid) {
    $newRfid = function_exists('normalizeRfidUid') ? normalizeRfidUid($newRfid) : trim((string)$newRfid);
    $previousRfid = function_exists('normalizeRfidUid') ? normalizeRfidUid($previousRfid) : trim((string)$previousRfid);
    if ($previousRfid !== '' && $previousRfid !== $newRfid) {
        releaseScannedUid($connect, $previousRfid, $userId);
    }
    if ($newRfid !== '') {
        markScannedUidEnrolled($connect, $newRfid, $userId);
    }
}

function listAvailableScannedUids($connect) {
    $rows = [];
    if (!$connect) {
        return $rows;
    }
    ensureScannedUidsTable($connect);
    $sql = "SELECT scanned.rfid_uid, scanned.first_scanned_at, scanned.last_scanned_at, scanned.scan_count
            FROM scanned_uids scanned
            WHERE scanned.enrolled_user_id IS NULL
              AND NOT EXISTS (
                    SELECT 1 FROM user_school_info school
                    WHERE school.rfid_uid = scanned.rfid_uid AND school.rfid_uid <> ''
              )
            ORDER BY scanned.last_scanned_at DESC, scanned.rfid_uid ASC";
    $res = mysqli_query($connect, $sql);
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $rows[] = $row;
        }
        mysqli_free_result($res);
    }
    return $rows;
}
