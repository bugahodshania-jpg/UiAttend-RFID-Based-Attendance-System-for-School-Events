<?php
require_once __DIR__ . '/attendance_events.php';
require_once __DIR__ . '/scanned_uids.php';

function ensureAttendanceRecordsTable($connect) {
    static $done = false;
    if ($done || !$connect) {
        return;
    }
    $done = true;
    @mysqli_query(
        $connect,
        "CREATE TABLE IF NOT EXISTS attendance_records (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            public_user_id VARCHAR(9) NOT NULL,
            rfid_uid VARCHAR(32) NOT NULL DEFAULT '',
            event_name VARCHAR(150) NOT NULL,
            organization_name VARCHAR(150) NOT NULL,
            event_date DATE NOT NULL,
            session ENUM('Morning','Afternoon','Evening') NOT NULL,
            sign_in_event_id INT NULL,
            sign_in_at DATETIME NULL,
            sign_in_status ENUM('On Time','Late','Absent','Not Register') NULL,
            sign_out_event_id INT NULL,
            sign_out_at DATETIME NULL,
            sign_out_status ENUM('On Time','Late','Absent','Not Register') NULL,
            is_guest TINYINT NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_attendance_record (user_id, rfid_uid, event_date, session, event_name, organization_name),
            INDEX idx_event_date (event_date),
            INDEX idx_rfid_uid (rfid_uid),
            INDEX idx_public_user_id (public_user_id),
            INDEX idx_sign_in_status (sign_in_status),
            INDEX idx_sign_out_status (sign_out_status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
    ensureAttendanceRecordDeviceSchema($connect);
}

function ensureAttendanceRecordDeviceSchema($connect) {
    static $done = false;
    if ($done || !$connect) {
        return;
    }
    $done = true;

    $needsEnum = true;
    if ($res = @mysqli_query($connect, "SHOW COLUMNS FROM attendance_records LIKE 'sign_in_status'")) {
        $row = mysqli_fetch_assoc($res);
        $needsEnum = stripos((string)($row['Type'] ?? ''), 'Not Register') === false;
        mysqli_free_result($res);
    }
    if ($needsEnum) {
        @mysqli_query(
            $connect,
            "ALTER TABLE attendance_records
                MODIFY sign_in_status ENUM('On Time','Late','Absent','Not Register') NULL,
                MODIFY sign_out_status ENUM('On Time','Late','Absent','Not Register') NULL"
        );
    }

    // Set when a student taps at the event of an organization that does not cover them.
    $res = @mysqli_query($connect, "SHOW COLUMNS FROM attendance_records LIKE 'is_guest'");
    if ($res && mysqli_num_rows($res) === 0) {
        @mysqli_query($connect, "ALTER TABLE attendance_records ADD COLUMN is_guest TINYINT NOT NULL DEFAULT 0");
    }

    $columns = [];
    if ($res = @mysqli_query($connect, "SHOW INDEX FROM attendance_records WHERE Key_name = 'uq_attendance_record'")) {
        while ($row = mysqli_fetch_assoc($res)) {
            $columns[] = (string)($row['Column_name'] ?? '');
        }
        mysqli_free_result($res);
    }
    if ($columns && !in_array('rfid_uid', $columns, true)) {
        @mysqli_query($connect, "ALTER TABLE attendance_records DROP INDEX uq_attendance_record");
        @mysqli_query(
            $connect,
            "ALTER TABLE attendance_records
                ADD UNIQUE KEY uq_attendance_record (user_id, rfid_uid, event_date, session, event_name, organization_name)"
        );
    }
}

function attendanceRecordFullName(array $row) {
    $name = trim(
        ($row['first_name'] ?? '')
        . (($row['middle_name'] ?? '') !== '' && $row['middle_name'] !== null ? ' ' . $row['middle_name'] : '')
        . ' ' . ($row['last_name'] ?? '')
        . (($row['extension_name'] ?? '') !== '' && $row['extension_name'] !== null ? ' ' . $row['extension_name'] : '')
    );
    if ($name !== '') {
        return $name;
    }
    if (isset($row['user_id']) && (string)$row['user_id'] === '0') {
        return 'Not Register';
    }
    $publicId = trim((string)($row['public_user_id'] ?? ''));
    return $publicId !== '' ? $publicId : 'Unknown';
}

function attendanceRecordStatusClass($status) {
    if ($status === 'On Time') {
        return 'pill-green';
    }
    if ($status === 'Late') {
        return 'pill-amber';
    }
    if ($status === 'Absent') {
        return 'pill-red';
    }
    if ($status === 'Not Register') {
        return 'pill-violet';
    }
    return '';
}

function formatAttendanceRecordPunch($datetime) {
    $raw = trim((string)$datetime);
    if ($raw === '') {
        return '—';
    }
    $ts = strtotime($raw);
    return $ts ? date('g:i A', $ts) : '—';
}

function formatAttendanceRecordPunchDate($datetime) {
    $raw = trim((string)$datetime);
    if ($raw === '') {
        return '';
    }
    $ts = strtotime($raw);
    return $ts ? date('M j, Y', $ts) : '';
}

function attendanceRecordTimeKey($datetime) {
    $raw = trim((string)$datetime);
    if ($raw === '') {
        return '';
    }
    if (preg_match('/(?:^|\s)(\d{1,2}):(\d{2})/', $raw, $m)) {
        return sprintf('%02d:%02d', (int)$m[1], (int)$m[2]);
    }
    $ts = strtotime($raw);
    return $ts ? date('H:i', $ts) : '';
}

function attendanceRecordTypes(array $row) {
    $types = [];
    $hasIn = !empty($row['sign_in_event_id']) || !empty($row['sign_in_at']) || !empty($row['sign_in_status']);
    $hasOut = !empty($row['sign_out_event_id']) || !empty($row['sign_out_at']) || !empty($row['sign_out_status']);
    if ($hasIn) {
        $types[] = 'IN';
    }
    if ($hasOut) {
        $types[] = 'OUT';
    }
    if (!$types) {
        $types = ['IN', 'OUT'];
    }
    return $types;
}

function listAttendanceRecords($connect, $includeAllRecords = false) {
    if (!$connect) {
        return [];
    }
    ensureAttendanceRecordsTable($connect);
    $sql = "SELECT
                r.id,r.parent_event_id,
                r.user_id,
                r.public_user_id,
                r.rfid_uid AS record_rfid_uid,
                r.event_name,
                r.organization_name,
                r.event_date,
                r.session,
                r.sign_in_event_id,
                r.sign_in_at,
                r.sign_in_status,
                r.sign_out_event_id,
                r.sign_out_at,
                r.sign_out_status,
                r.is_guest,
                u.first_name,
                u.middle_name,
                u.last_name,
                u.extension_name,
                s.rfid_uid AS school_rfid_uid,
                s.program,
                s.college
            FROM attendance_records r
            LEFT JOIN users u ON u.id = r.user_id
            LEFT JOIN user_school_info s ON s.user_id = r.user_id
            WHERE 1=1 " . ($includeAllRecords ? '' : attendanceAdminScopeSql($connect, 'r', 's', 'u')) . " ORDER BY r.event_date DESC, r.session ASC, r.public_user_id ASC, r.id DESC";
    $rows = [];
    $res = @mysqli_query($connect, $sql);
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $rows[] = $row;
        }
        mysqli_free_result($res);
    }
    return $rows;
}

function listAttendanceRecordsForUser($connect, $userId, $limit = 0) {
    if (!$connect) {
        return [];
    }
    ensureAttendanceRecordsTable($connect);
    $userId = (int)$userId;
    if ($userId <= 0) {
        return [];
    }
    $sql = "SELECT
                r.id,r.parent_event_id,
                r.user_id,
                r.public_user_id,
                r.rfid_uid AS record_rfid_uid,
                r.event_name,
                r.organization_name,
                r.event_date,
                r.session,
                r.sign_in_event_id,
                r.sign_in_at,
                r.sign_in_status,
                r.sign_out_event_id,
                r.sign_out_at,
                r.sign_out_status,
                r.is_guest
            FROM attendance_records r
            WHERE r.user_id = ?
            ORDER BY r.event_date DESC, r.session ASC, r.id DESC";
    $limit = (int)$limit;
    if ($limit > 0) {
        $sql .= ' LIMIT ' . $limit;
    }
    $rows = [];
    if ($stmt = mysqli_prepare($connect, $sql)) {
        mysqli_stmt_bind_param($stmt, 'i', $userId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if ($res) {
            while ($row = mysqli_fetch_assoc($res)) {
                $rows[] = $row;
            }
        }
        mysqli_stmt_close($stmt);
    }
    return $rows;
}

function attendanceRecordOverallStatus(array $row) {
    $in = trim((string)($row['sign_in_status'] ?? ''));
    $out = trim((string)($row['sign_out_status'] ?? ''));
    $statuses = array_values(array_filter([$in, $out], static function ($status) {
        return $status !== '';
    }));
    if (!$statuses) {
        return '';
    }
    if (in_array('Not Register', $statuses, true)) {
        return 'Not Register';
    }
    if (in_array('Late', $statuses, true)) {
        return 'Late';
    }
    if (in_array('On Time', $statuses, true)) {
        return 'On Time';
    }
    if (in_array('Absent', $statuses, true)) {
        return 'Absent';
    }
    return $statuses[0];
}

function attendanceRecordWasPresent($status) {
    return $status === 'On Time' || $status === 'Late' || $status === 'Present';
}

function getAttendanceRecordForEventSession($connect, $userId, $eventName, $organizationName, $eventDate, $session) {
    if (!$connect) {
        return null;
    }
    $userId = (int)$userId;
    $sql = "SELECT *
            FROM attendance_records
            WHERE user_id = ?
              AND event_name = ?
              AND organization_name = ?
              AND event_date = ?
              AND session = ?
            LIMIT 1";
    $row = null;
    if ($stmt = mysqli_prepare($connect, $sql)) {
        mysqli_stmt_bind_param($stmt, 'issss', $userId, $eventName, $organizationName, $eventDate, $session);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if ($res) {
            $row = mysqli_fetch_assoc($res) ?: null;
        }
        mysqli_stmt_close($stmt);
    }
    return $row;
}

function getUnregisteredAttendanceRecord($connect, $rfid, $eventName, $organizationName, $eventDate, $session) {
    if (!$connect || $rfid === '') {
        return null;
    }
    $userId = 0;
    $sql = "SELECT *
            FROM attendance_records
            WHERE user_id = ?
              AND rfid_uid = ?
              AND event_name = ?
              AND organization_name = ?
              AND event_date = ?
              AND session = ?
            LIMIT 1";
    $row = null;
    if ($stmt = mysqli_prepare($connect, $sql)) {
        mysqli_stmt_bind_param($stmt, 'isssss', $userId, $rfid, $eventName, $organizationName, $eventDate, $session);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if ($res) {
            $row = mysqli_fetch_assoc($res) ?: null;
        }
        mysqli_stmt_close($stmt);
    }
    return $row;
}

function saveUnregisteredAttendancePunch($connect, $rfid, array $event, $punchAt) {
    if (!$connect) {
        return ['ok' => false, 'error' => 'save'];
    }
    ensureAttendanceRecordsTable($connect);
    $type = strtoupper((string)($event['attendance_type'] ?? ''));
    if ($type !== 'IN' && $type !== 'OUT') {
        return ['ok' => false, 'error' => 'type'];
    }
    $rfid = function_exists('normalizeRfidUid')
        ? normalizeRfidUid($rfid)
        : strtoupper(preg_replace('/\s+/', '', trim((string)$rfid)));
    $userId = 0;
    $publicId = '';
    $status = 'Not Register';
    $eventName = (string)($event['event_name'] ?? '');
    $organization = (string)($event['organization_name'] ?? '');
    $eventDate = substr((string)($event['event_date'] ?? ''), 0, 10);
    $session = (string)($event['session'] ?? '');
    $eventId = (int)($event['id'] ?? 0);
    if ($rfid === '' || $eventName === '' || $organization === '' || $eventDate === '' || $session === '') {
        return ['ok' => false, 'error' => 'save'];
    }
    if (function_exists('recordScannedUnregisteredUid')) {
        recordScannedUnregisteredUid($connect, $rfid, $punchAt);
    }

    $existing = getUnregisteredAttendanceRecord($connect, $rfid, $eventName, $organization, $eventDate, $session);
    if ($type === 'IN' && $existing && !empty($existing['sign_in_at'])) {
        return ['ok' => false, 'error' => 'already_in', 'status' => $status, 'type' => $type];
    }
    if ($type === 'OUT' && $existing && !empty($existing['sign_out_at'])) {
        return ['ok' => false, 'error' => 'already_out', 'status' => $status, 'type' => $type];
    }

    $ok = false;
    if ($existing) {
        $recordId = (int)$existing['id'];
        if ($type === 'IN') {
            $sql = "UPDATE attendance_records
                    SET sign_in_event_id = ?, sign_in_at = ?, sign_in_status = ?
                    WHERE id = ?";
        } else {
            $sql = "UPDATE attendance_records
                    SET sign_out_event_id = ?, sign_out_at = ?, sign_out_status = ?
                    WHERE id = ?";
        }
        if ($stmt = mysqli_prepare($connect, $sql)) {
            mysqli_stmt_bind_param($stmt, 'issi', $eventId, $punchAt, $status, $recordId);
            $ok = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    } elseif ($type === 'IN') {
        $sql = "INSERT INTO attendance_records
                    (user_id, public_user_id, rfid_uid, event_name, organization_name, event_date, session,
                     sign_in_event_id, sign_in_at, sign_in_status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        if ($stmt = mysqli_prepare($connect, $sql)) {
            mysqli_stmt_bind_param(
                $stmt,
                'issssssiss',
                $userId,
                $publicId,
                $rfid,
                $eventName,
                $organization,
                $eventDate,
                $session,
                $eventId,
                $punchAt,
                $status
            );
            $ok = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    } else {
        $sql = "INSERT INTO attendance_records
                    (user_id, public_user_id, rfid_uid, event_name, organization_name, event_date, session,
                     sign_out_event_id, sign_out_at, sign_out_status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        if ($stmt = mysqli_prepare($connect, $sql)) {
            mysqli_stmt_bind_param(
                $stmt,
                'issssssiss',
                $userId,
                $publicId,
                $rfid,
                $eventName,
                $organization,
                $eventDate,
                $session,
                $eventId,
                $punchAt,
                $status
            );
            $ok = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    }

    if (!$ok) {
        return ['ok' => false, 'error' => 'save'];
    }
    return [
        'ok' => true,
        'record' => getUnregisteredAttendanceRecord($connect, $rfid, $eventName, $organization, $eventDate, $session),
        'type' => $type,
        'status' => $status,
        'punched_at' => $punchAt,
    ];
}

function saveAttendanceRecordPunchLegacy($connect, array $student, array $event, $punchAt, $status) {
    if (!$connect) {
        return ['ok' => false, 'error' => 'save'];
    }
    ensureAttendanceRecordsTable($connect);
    $type = strtoupper((string)($event['attendance_type'] ?? ''));
    if ($type !== 'IN' && $type !== 'OUT') {
        return ['ok' => false, 'error' => 'type'];
    }
    $userId = (int)($student['id'] ?? 0);
    $publicId = (string)($student['user_id'] ?? $student['public_user_id'] ?? '');
    $rfidRaw = (string)($student['rfid_uid'] ?? $student['school_rfid_uid'] ?? '');
    $rfid = function_exists('normalizeRfidUid')
        ? normalizeRfidUid($rfidRaw)
        : strtoupper(preg_replace('/\s+/', '', trim($rfidRaw)));
    $eventName = (string)($event['event_name'] ?? '');
    $organization = (string)($event['organization_name'] ?? '');
    $eventDate = substr((string)($event['event_date'] ?? ''), 0, 10);
    $session = (string)($event['session'] ?? '');
    $eventId = (int)($event['id'] ?? 0);
    if ($userId <= 0 || $publicId === '' || $eventName === '' || $organization === '' || $eventDate === '' || $session === '') {
        return ['ok' => false, 'error' => 'save'];
    }

    if (function_exists('attendanceEventPunchStatus')) {
        $status = attendanceEventPunchStatus($event, $punchAt);
    }

    $existing = getAttendanceRecordForEventSession($connect, $userId, $eventName, $organization, $eventDate, $session);
    if ($type === 'IN' && $existing && !empty($existing['sign_in_at'])) {
        $first = trim((string)($existing['sign_in_status'] ?? ''));
        return ['ok' => false, 'error' => 'already_in', 'status' => $first !== '' ? $first : $status, 'type' => $type];
    }
    if ($type === 'OUT' && $existing && !empty($existing['sign_out_at'])) {
        $first = trim((string)($existing['sign_out_status'] ?? ''));
        return ['ok' => false, 'error' => 'already_out', 'status' => $first !== '' ? $first : $status, 'type' => $type];
    }

    // Decided at the first tap and kept, so later changes to a student's program or
    // membership do not rewrite past attendance.
    $isGuest = $existing ? (int)$existing['is_guest'] : (int)attendanceStudentIsGuest($connect, $student, $organization);

    $ok = false;
    if ($existing) {
        $recordId = (int)$existing['id'];
        if ($type === 'IN') {
            $sql = "UPDATE attendance_records
                    SET rfid_uid = ?, sign_in_event_id = ?, sign_in_at = ?, sign_in_status = ?
                    WHERE id = ?";
        } else {
            $sql = "UPDATE attendance_records
                    SET rfid_uid = ?, sign_out_event_id = ?, sign_out_at = ?, sign_out_status = ?
                    WHERE id = ?";
        }
        if ($stmt = mysqli_prepare($connect, $sql)) {
            mysqli_stmt_bind_param($stmt, 'sissi', $rfid, $eventId, $punchAt, $status, $recordId);
            $ok = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    } elseif ($type === 'IN') {
        $sql = "INSERT INTO attendance_records
                    (user_id, public_user_id, rfid_uid, event_name, organization_name, event_date, session,
                     sign_in_event_id, sign_in_at, sign_in_status, is_guest)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        if ($stmt = mysqli_prepare($connect, $sql)) {
            mysqli_stmt_bind_param(
                $stmt,
                'issssssissi',
                $userId,
                $publicId,
                $rfid,
                $eventName,
                $organization,
                $eventDate,
                $session,
                $eventId,
                $punchAt,
                $status,
                $isGuest
            );
            $ok = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    } else {
        $sql = "INSERT INTO attendance_records
                    (user_id, public_user_id, rfid_uid, event_name, organization_name, event_date, session,
                     sign_out_event_id, sign_out_at, sign_out_status, is_guest)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        if ($stmt = mysqli_prepare($connect, $sql)) {
            mysqli_stmt_bind_param(
                $stmt,
                'issssssissi',
                $userId,
                $publicId,
                $rfid,
                $eventName,
                $organization,
                $eventDate,
                $session,
                $eventId,
                $punchAt,
                $status,
                $isGuest
            );
            $ok = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    }

    if (!$ok) {
        return ['ok' => false, 'error' => 'save'];
    }

    $saved = getAttendanceRecordForEventSession($connect, $userId, $eventName, $organization, $eventDate, $session);
    return ['ok' => true, 'record' => $saved, 'is_guest' => $isGuest === 1, 'type' => $type, 'status' => $status, 'punched_at' => $punchAt];
}

function getAttendanceRecordById($connect, $recordId) {
    if (!$connect) {
        return null;
    }
    $recordId = (int)$recordId;
    if ($recordId <= 0) {
        return null;
    }
    $sql = "SELECT
                r.id,r.parent_event_id,
                r.user_id,
                r.public_user_id,
                r.rfid_uid AS record_rfid_uid,
                r.event_name,
                r.organization_name,
                r.event_date,
                r.session,
                r.sign_in_event_id,
                r.sign_in_at,
                r.sign_in_status,
                r.sign_out_event_id,
                r.sign_out_at,
                r.sign_out_status,
                u.first_name,
                u.middle_name,
                u.last_name,
                u.extension_name
            FROM attendance_records r
            LEFT JOIN users u ON u.id = r.user_id
            WHERE r.id = ?
            LIMIT 1";
    $row = null;
    if ($stmt = mysqli_prepare($connect, $sql)) {
        mysqli_stmt_bind_param($stmt, 'i', $recordId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if ($res) {
            $row = mysqli_fetch_assoc($res) ?: null;
        }
        mysqli_stmt_close($stmt);
    }
    return $row;
}

function attendanceRecordDatetimeLocal($datetime) {
    $raw = trim((string)$datetime);
    if ($raw === '') {
        return '';
    }
    $ts = strtotime($raw);
    return $ts ? date('Y-m-d\TH:i', $ts) : '';
}

function attendanceRecordDatetimeFromInput($value) {
    $raw = trim((string)$value);
    if ($raw === '') {
        return null;
    }
    $raw = str_replace('T', ' ', $raw);
    if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $raw)) {
        $raw .= ':00';
    }
    $ts = strtotime($raw);
    return $ts ? date('Y-m-d H:i:s', $ts) : null;
}

function attendanceRecordStatusOrNull($status) {
    $status = trim((string)$status);
    if ($status === 'On Time' || $status === 'Late' || $status === 'Absent' || $status === 'Not Register') {
        return $status;
    }
    return null;
}

function updateAttendanceRecordPunches($connect, $recordId, $signInAt, $signInStatus, $signOutAt, $signOutStatus) {
    if (!$connect) {
        return ['ok' => false, 'error' => 'save'];
    }
    $recordId = (int)$recordId;
    if ($recordId <= 0) {
        return ['ok' => false, 'error' => 'missing'];
    }
    $existing = getAttendanceRecordById($connect, $recordId);
    if (!$existing) {
        return ['ok' => false, 'error' => 'missing'];
    }

    $inAt = attendanceRecordDatetimeFromInput($signInAt);
    $outAt = attendanceRecordDatetimeFromInput($signOutAt);
    $inStatus = attendanceRecordStatusOrNull($signInStatus);
    $outStatus = attendanceRecordStatusOrNull($signOutStatus);

    if ($inAt && !$inStatus && function_exists('attendanceEventPunchStatus')) {
        $inEvent = function_exists('getAttendanceEvent') ? getAttendanceEvent($connect, (int)($existing['sign_in_event_id'] ?? 0)) : null;
        if ($inEvent) {
            $inStatus = attendanceEventPunchStatus($inEvent, $inAt);
        }
    }
    if ($outAt && !$outStatus && function_exists('attendanceEventPunchStatus')) {
        $outEvent = function_exists('getAttendanceEvent') ? getAttendanceEvent($connect, (int)($existing['sign_out_event_id'] ?? 0)) : null;
        if ($outEvent) {
            $outStatus = attendanceEventPunchStatus($outEvent, $outAt);
        }
    }

    $sql = "UPDATE attendance_records
            SET sign_in_at = ?, sign_in_status = ?, sign_out_at = ?, sign_out_status = ?
            WHERE id = ?";
    $ok = false;
    if ($stmt = mysqli_prepare($connect, $sql)) {
        mysqli_stmt_bind_param($stmt, 'ssssi', $inAt, $inStatus, $outAt, $outStatus, $recordId);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
    if (!$ok) {
        return ['ok' => false, 'error' => 'save'];
    }
    return ['ok' => true, 'record' => getAttendanceRecordById($connect, $recordId)];
}

function saveAttendanceRecordPunch($connect,array $student,array $event,$punchAt,$status) {
 return saveAttendanceRecordPunchLegacy($connect,$student,$event,$punchAt,$status);
}
