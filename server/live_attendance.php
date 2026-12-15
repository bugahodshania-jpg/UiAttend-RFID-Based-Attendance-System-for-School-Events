<?php
require_once __DIR__ . '/attendance_events.php';
require_once __DIR__ . '/attendance_records.php';
require_once __DIR__ . '/user_school_info.php';
require_once __DIR__ . '/attendance_admin_scope.php';

function liveAttendanceTodayEvents($connect) {
    $rows = [];
    if (!$connect) {
        return $rows;
    }
    ensureAttendanceEventsTable($connect);
    $today = date('Y-m-d');
    $sql = "SELECT id, event_name, organization_name, event_date, session, attendance_type,
                   time_start, time_late, time_absent, status
            FROM attendance_events
            WHERE event_date = ? AND status = 'Approved'
            ORDER BY time_start ASC, id ASC";
    if ($stmt = mysqli_prepare($connect, $sql)) {
        mysqli_stmt_bind_param($stmt, 's', $today);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($res && $row = mysqli_fetch_assoc($res)) {
            $rows[] = $row;
        }
        mysqli_stmt_close($stmt);
    }
    return attendanceAdminFilterEventRows($connect, $rows);
}

function liveAttendanceDefaultEventId(array $events) {
    if (!$events) {
        return 0;
    }
    $now = time();
    foreach ($events as $event) {
        $start = attendanceEventWindowTimestamp($event, 'time_start', $now);
        $absent = attendanceEventWindowTimestamp($event, 'time_absent', $now);
        if ($start && $absent && $now >= $start && $now <= $absent + 3600) {
            return (int)$event['id'];
        }
    }
    return (int)($events[0]['id'] ?? 0);
}

function liveAttendancePunchStatus(array $event, $punchAt = null) {
    return attendanceEventPunchStatus($event, $punchAt);
}

function liveAttendanceFindStudent($connect, $code, $hardware=false) {
    if (!$connect) {
        return null;
    }
    ensureUserSchoolInfoTable($connect);
    $raw = trim((string)$code);
    if ($raw === '') {
        return null;
    }
    $schoolId = $raw;
    $rfid = normalizeRfidUid($raw);
    $sql = "SELECT u.id, u.user_id, u.first_name, u.middle_name, u.last_name, u.extension_name,
                   u.role, u.approval_status, u.is_blocked,
                   s.rfid_uid, s.college, s.program, s.year_level, s.photo_path
            FROM users u
            LEFT JOIN user_school_info s ON s.user_id = u.id
            WHERE u.user_id = ? OR s.rfid_uid = ?
            LIMIT 1";
    $modern=function_exists('orgReady')&&orgReady($connect);if($modern)$sql=str_replace('WHERE u.user_id = ? OR s.rfid_uid = ?','WHERE u.user_id = ? OR s.rfid_uid = ? OR u.institutional_id = ?',$sql);
    $row = null;
    if ($stmt = mysqli_prepare($connect, $sql)) {
        if($modern)mysqli_stmt_bind_param($stmt,'sss',$schoolId,$rfid,$schoolId);else mysqli_stmt_bind_param($stmt, 'ss', $schoolId, $rfid);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if ($res) {
            $row = mysqli_fetch_assoc($res) ?: null;
        }
        mysqli_stmt_close($stmt);
    }
    return $row;
}

function liveAttendancePhotoUrl($photoPath, $publicUserId) {
    $publicUserId = preg_replace('/[^0-9\-]/', '', (string)$publicUserId);
    $root = dirname(__DIR__) . DIRECTORY_SEPARATOR;
    $rel = str_replace('\\', '/', trim((string)$photoPath));
    if ($rel !== '') {
        $abs = $root . str_replace('/', DIRECTORY_SEPARATOR, $rel);
        if (is_file($abs)) {
            return '../../' . ltrim($rel, '/');
        }
    }
    if ($publicUserId !== '') {
        $abs = $root . 'uploads' . DIRECTORY_SEPARATOR . 'user_photos' . DIRECTORY_SEPARATOR . $publicUserId . '.jpg';
        if (is_file($abs)) {
            return '../../uploads/user_photos/' . $publicUserId . '.jpg';
        }
    }
    return '';
}

function liveAttendanceStudentPayload(array $student) {
    return [
        'full_name' => attendanceRecordFullName($student),
        'public_user_id' => (string)($student['user_id'] ?? ''),
        'rfid_uid' => (string)($student['rfid_uid'] ?? ''),
        'college' => (string)($student['college'] ?? ''),
        'program' => (string)($student['program'] ?? ''),
        'year_level' => (string)($student['year_level'] ?? ''),
        'photo_url' => liveAttendancePhotoUrl($student['photo_path'] ?? '', $student['user_id'] ?? ''),
    ];
}

function liveAttendancePunchPayload(array $student, array $event, $type, $status, $punchedAt, $isGuest = false) {
    $payload = liveAttendanceStudentPayload($student);
    $payload['event_name'] = (string)($event['event_name'] ?? '');
    $payload['organization_name'] = (string)($event['organization_name'] ?? '');
    $payload['session'] = (string)($event['session'] ?? '');
    $payload['type'] = strtoupper((string)$type);
    $payload['status'] = $status === 'Not Register' ? 'Not Registered' : (string)$status;
    $payload['timestamp'] = (string)$punchedAt;
    $payload['timestamp_label'] = formatAttendanceRecordPunch($punchedAt);
    $payload['status_class'] = attendanceRecordStatusClass($status);
    $payload['is_guest'] = (bool)$isGuest;
    return $payload;
}

function liveAttendanceValidateStudent(array $student) {
    $role = (string)($student['role'] ?? '');
    if ($role === 'SuperAdmin' || empty($student['rfid_uid'])) {
        return 'not_student';
    }
    if ((string)($student['approval_status'] ?? '') !== 'Approved') {
        return 'not_approved';
    }
    if ((int)($student['is_blocked'] ?? 0) === 1) {
        return 'blocked';
    }
    return '';
}

function liveAttendanceRecentRows($connect, $limit = 12) {
    if (!$connect) {
        return [];
    }
    ensureAttendanceRecordsTable($connect);
    $limit = max(1, min(40, (int)$limit));
    $sql = "SELECT
                r.id,
                r.user_id,
                r.public_user_id,
                r.rfid_uid AS record_rfid_uid,
                r.event_name,
                r.organization_name,
                r.event_date,
                r.session,
                r.sign_in_at,
                r.sign_in_status,
                r.sign_out_at,
                r.sign_out_status,
                r.is_guest,
                r.updated_at,
                u.first_name,
                u.middle_name,
                u.last_name,
                u.extension_name,
                s.rfid_uid AS school_rfid_uid,
                s.college,
                s.program,
                s.photo_path
            FROM attendance_records r
            LEFT JOIN users u ON u.id = r.user_id
            LEFT JOIN user_school_info s ON s.user_id = r.user_id
            WHERE r.event_date = CURDATE() " . attendanceAdminScopeSql($connect, 'r', 's', 'u', true) . "
            ORDER BY r.updated_at DESC, r.id DESC
            LIMIT " . $limit;
    $rows = [];
    $res = @mysqli_query($connect, $sql);
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $inTs = strtotime((string)($row['sign_in_at'] ?? '')) ?: 0;
            $outTs = strtotime((string)($row['sign_out_at'] ?? '')) ?: 0;
            $useOut = $outTs >= $inTs && $outTs > 0;
            $student = [
                'first_name' => (int)($row['user_id'] ?? 0) === 0 ? 'Not Registered' : ($row['first_name'] ?? ''),
                'middle_name' => $row['middle_name'] ?? '',
                'last_name' => $row['last_name'] ?? '',
                'extension_name' => $row['extension_name'] ?? '',
                'user_id' => $row['public_user_id'] ?? '',
                'rfid_uid' => ($row['school_rfid_uid'] ?? '') !== '' ? $row['school_rfid_uid'] : ($row['record_rfid_uid'] ?? ''),
                'college' => $row['college'] ?? '',
                'program' => $row['program'] ?? '',
                'photo_path' => $row['photo_path'] ?? '',
            ];
            $event = [
                'event_name' => $row['event_name'] ?? '',
                'organization_name' => $row['organization_name'] ?? '',
                'session' => $row['session'] ?? '',
            ];
            $rows[] = liveAttendancePunchPayload(
                $student,
                $event,
                $useOut ? 'OUT' : 'IN',
                $useOut ? (string)($row['sign_out_status'] ?? '') : (string)($row['sign_in_status'] ?? ''),
                $useOut ? (string)($row['sign_out_at'] ?? '') : (string)($row['sign_in_at'] ?? ''),
                !empty($row['is_guest'])
            );
        }
        mysqli_free_result($res);
    }
    return $rows;
}

function liveAttendanceEventOptionLabel(array $event) {
    return trim(
        ($event['event_name'] ?? '')
        . ' · '
        . ($event['session'] ?? '')
        . ' · '
        . ($event['attendance_type'] ?? '')
    );
}
