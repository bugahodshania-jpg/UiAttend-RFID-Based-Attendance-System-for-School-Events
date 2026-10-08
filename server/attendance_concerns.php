<?php
require_once __DIR__ . '/attendance_records.php';

function ensureAttendanceConcernsTable($connect) {
    static $done = false;
    if ($done || (function_exists('isOpenMysqli') ? !isOpenMysqli($connect) : !$connect)) {
        return;
    }
    $done = true;
    @mysqli_query(
        $connect,
        "CREATE TABLE IF NOT EXISTS attendance_concerns (
            id INT AUTO_INCREMENT PRIMARY KEY,
            record_id INT NOT NULL,
            student_user_id INT NOT NULL,
            student_public_user_id VARCHAR(9) NOT NULL DEFAULT '',
            student_name VARCHAR(150) NOT NULL DEFAULT '',
            message TEXT NOT NULL,
            status ENUM('Pending','Reviewed','Updated','Replied','Resolved') NOT NULL DEFAULT 'Pending',
            reply TEXT NULL,
            replied_by INT NULL,
            replied_by_name VARCHAR(150) NOT NULL DEFAULT '',
            replied_at DATETIME NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_concern_record (record_id),
            INDEX idx_concern_student (student_user_id),
            INDEX idx_concern_status (status),
            INDEX idx_concern_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
}

function attendanceConcernPunchFingerprint($datetime, $status) {
    $dt = attendanceRecordDatetimeFromInput($datetime);
    $st = attendanceRecordStatusOrNull($status);
    return ($dt ?: '') . '|' . ($st ?: '');
}

function attendanceConcernStatusClass($status) {
    if ($status === 'Resolved' || $status === 'Updated') {
        return 'pill-green';
    }
    if ($status === 'Replied' || $status === 'Reviewed') {
        return 'pill-blue';
    }
    return 'pill-amber';
}

function countPendingAttendanceConcerns($connect) {
    if (function_exists('isOpenMysqli') ? !isOpenMysqli($connect) : !$connect) {
        return 0;
    }
    ensureAttendanceConcernsTable($connect);
    $scopeSql = function_exists('attendanceAdminScopeSql') ? attendanceAdminScopeSql($connect, 'r', 's', 'u') : '';
    $res = @mysqli_query($connect, "SELECT COUNT(*) AS c FROM attendance_concerns c JOIN attendance_records r ON r.id=c.record_id LEFT JOIN users u ON u.id = c.student_user_id LEFT JOIN user_school_info s ON s.user_id = c.student_user_id WHERE c.status = 'Pending'" . $scopeSql);
    if ($res && $row = mysqli_fetch_assoc($res)) {
        mysqli_free_result($res);
        return (int)$row['c'];
    }
    return 0;
}

function getOpenAttendanceConcernForRecord($connect, $recordId, $studentUserId) {
    if (!$connect) {
        return null;
    }
    $recordId = (int)$recordId;
    $studentUserId = (int)$studentUserId;
    if ($recordId <= 0 || $studentUserId <= 0) {
        return null;
    }
    ensureAttendanceConcernsTable($connect);
    $sql = "SELECT * FROM attendance_concerns
            WHERE record_id = ? AND student_user_id = ? AND status IN ('Pending','Reviewed','Replied','Updated')
            ORDER BY id DESC
            LIMIT 1";
    $row = null;
    if ($stmt = mysqli_prepare($connect, $sql)) {
        mysqli_stmt_bind_param($stmt, 'ii', $recordId, $studentUserId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if ($res) {
            $row = mysqli_fetch_assoc($res) ?: null;
        }
        mysqli_stmt_close($stmt);
    }
    return $row;
}

function latestAttendanceConcernsByRecordIds($connect, array $recordIds) {
    $map = [];
    if (!$connect || !$recordIds) {
        return $map;
    }
    ensureAttendanceConcernsTable($connect);
    $ids = [];
    foreach ($recordIds as $id) {
        $id = (int)$id;
        if ($id > 0) {
            $ids[] = $id;
        }
    }
    if (!$ids) {
        return $map;
    }
    $in = implode(',', $ids);
    $sql = "SELECT * FROM attendance_concerns WHERE record_id IN ($in) ORDER BY id DESC";
    $res = @mysqli_query($connect, $sql);
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $recordId = (int)$row['record_id'];
            if (!isset($map[$recordId])) {
                $map[$recordId] = $row;
            }
        }
        mysqli_free_result($res);
    }
    return $map;
}

function createAttendanceConcern($connect, $studentUserId, $recordId, $message, $studentName = '', $publicUserId = '') {
    if (!$connect) {
        return ['ok' => false, 'error' => 'save'];
    }
    ensureAttendanceConcernsTable($connect);
    $studentUserId = (int)$studentUserId;
    $recordId = (int)$recordId;
    $message = trim((string)$message);
    if ($studentUserId <= 0 || $recordId <= 0) {
        return ['ok' => false, 'error' => 'missing'];
    }
    if ($message === '') {
        return ['ok' => false, 'error' => 'required'];
    }
    if (strlen($message) > 1000) {
        return ['ok' => false, 'error' => 'length'];
    }

    $record = getAttendanceRecordById($connect, $recordId);
    if (!$record || (int)($record['user_id'] ?? 0) !== $studentUserId) {
        return ['ok' => false, 'error' => 'missing'];
    }
    if (getOpenAttendanceConcernForRecord($connect, $recordId, $studentUserId)) {
        return ['ok' => false, 'error' => 'open'];
    }

    $studentName = trim((string)$studentName);
    if ($studentName === '') {
        $studentName = attendanceRecordFullName($record);
    }
    $publicUserId = trim((string)$publicUserId);
    if ($publicUserId === '') {
        $publicUserId = (string)($record['public_user_id'] ?? '');
    }

    $sql = "INSERT INTO attendance_concerns
                (record_id, student_user_id, student_public_user_id, student_name, message, status)
            VALUES (?, ?, ?, ?, ?, 'Pending')";
    $ok = false;
    $newId = 0;
    if ($stmt = mysqli_prepare($connect, $sql)) {
        mysqli_stmt_bind_param($stmt, 'iisss', $recordId, $studentUserId, $publicUserId, $studentName, $message);
        $ok = mysqli_stmt_execute($stmt);
        $newId = (int)mysqli_insert_id($connect);
        mysqli_stmt_close($stmt);
    }
    if (!$ok) {
        return ['ok' => false, 'error' => 'save'];
    }
    notifyAttendanceStaffAboutConcern(
        $connect,
        $studentUserId,
        'Attendance concern',
        $studentName . ' submitted a concern about ' . ($record['event_name'] ?? 'an attendance record') . '.', (int)($record['parent_event_id']??0)
    );
    return ['ok' => true, 'id' => $newId];
}

function listAttendanceConcerns($connect) {
    if (!$connect) {
        return [];
    }
    ensureAttendanceConcernsTable($connect);
    $sql = "SELECT
                c.*,
                r.event_name,
                r.organization_name,
                r.event_date,
                r.session,
                r.sign_in_at,
                r.sign_in_status,
                r.sign_out_at,
                r.sign_out_status,
                r.public_user_id,r.parent_event_id,
                u.first_name,
                u.middle_name,
                u.last_name,
                u.extension_name
            FROM attendance_concerns c
            LEFT JOIN attendance_records r ON r.id = c.record_id
            LEFT JOIN users u ON u.id = c.student_user_id
            LEFT JOIN user_school_info s ON s.user_id = c.student_user_id
            WHERE 1=1 " . attendanceAdminScopeSql($connect, 'r', 's', 'u') . " ORDER BY
                CASE c.status WHEN 'Pending' THEN 0 WHEN 'Reviewed' THEN 1 WHEN 'Replied' THEN 2 WHEN 'Updated' THEN 3 ELSE 4 END,
                c.created_at DESC, c.id DESC";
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

function listAttendanceConcernsForStudent($connect, $studentUserId) {
    if (!$connect) {
        return [];
    }
    $studentUserId = (int)$studentUserId;
    if ($studentUserId <= 0) {
        return [];
    }
    ensureAttendanceConcernsTable($connect);
    $sql = "SELECT
                c.*,
                r.event_name,
                r.organization_name,
                r.event_date,
                r.session,
                r.sign_in_at,
                r.sign_in_status,
                r.sign_out_at,
                r.sign_out_status
            FROM attendance_concerns c
            LEFT JOIN attendance_records r ON r.id = c.record_id
            WHERE c.student_user_id = ?
            ORDER BY
                CASE c.status WHEN 'Pending' THEN 0 WHEN 'Reviewed' THEN 1 WHEN 'Replied' THEN 2 WHEN 'Updated' THEN 3 ELSE 4 END,
                c.created_at DESC, c.id DESC";
    $rows = [];
    if ($stmt = mysqli_prepare($connect, $sql)) {
        mysqli_stmt_bind_param($stmt, 'i', $studentUserId);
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

function getAttendanceConcern($connect, $concernId) {
    if (!$connect) {
        return null;
    }
    $concernId = (int)$concernId;
    if ($concernId <= 0) {
        return null;
    }
    ensureAttendanceConcernsTable($connect);
    $sql = "SELECT c.*, r.event_name, r.organization_name, r.event_date, r.session,
                   r.sign_in_at, r.sign_in_status, r.sign_out_at, r.sign_out_status, r.public_user_id,r.parent_event_id
            FROM attendance_concerns c
            LEFT JOIN attendance_records r ON r.id = c.record_id
            WHERE c.id = ?
            LIMIT 1";
    $row = null;
    if ($stmt = mysqli_prepare($connect, $sql)) {
        mysqli_stmt_bind_param($stmt, 'i', $concernId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if ($res) {
            $row = mysqli_fetch_assoc($res) ?: null;
        }
        mysqli_stmt_close($stmt);
    }
    return $row;
}

function reviewAttendanceConcern($connect, $concernId, array $input, $actorUserId, $actorName, $actorRole) {
    if (!$connect) {
        return ['ok' => false, 'error' => 'save'];
    }
    $concern = getAttendanceConcern($connect, $concernId);
    if (!$concern || (function_exists('attendanceAdminConcernInScope') && !attendanceAdminConcernInScope($connect, $concernId))) {
        return ['ok' => false, 'error' => 'missing'];
    }

    $mode = (string)($input['review_mode'] ?? 'save');
    $reply = trim((string)($input['reply'] ?? ''));
    $recordChanged = false;

    $oldIn = attendanceConcernPunchFingerprint($concern['sign_in_at'] ?? '', $concern['sign_in_status'] ?? '');
    $newIn = attendanceConcernPunchFingerprint($input['sign_in_at'] ?? '', $input['sign_in_status'] ?? '');
    $oldOut = attendanceConcernPunchFingerprint($concern['sign_out_at'] ?? '', $concern['sign_out_status'] ?? '');
    $newOut = attendanceConcernPunchFingerprint($input['sign_out_at'] ?? '', $input['sign_out_status'] ?? '');
    if ($oldIn !== $newIn || $oldOut !== $newOut) {
        $update = updateAttendanceRecordPunches(
            $connect,
            (int)$concern['record_id'],
            $input['sign_in_at'] ?? '',
            $input['sign_in_status'] ?? '',
            $input['sign_out_at'] ?? '',
            $input['sign_out_status'] ?? ''
        );
        if (empty($update['ok'])) {
            return $update;
        }
        $recordChanged = true;
    }

    if ($mode === 'resolve' && $reply === '') {
        return ['ok' => false, 'error' => 'resolve_reason'];
    }
    if ($mode !== 'resolve' && $reply === '' && !$recordChanged) {
        return ['ok' => false, 'error' => 'required'];
    }

    $status = (string)($concern['status'] ?? 'Pending');
    if ($mode === 'resolve') {
        $status = 'Resolved';
    } elseif ($recordChanged) {
        $status = 'Updated';
    } elseif ($reply !== '') {
        $status = 'Replied';
    } else {
        $status = 'Reviewed';
    }

    $repliedBy = (int)$actorUserId;
    $repliedName = trim((string)$actorName);
    $replyValue = $reply !== '' ? $reply : (string)($concern['reply'] ?? '');
    $sql = "UPDATE attendance_concerns
            SET status = ?, reply = ?, replied_by = ?, replied_by_name = ?, replied_at = IF(? <> '', NOW(), replied_at)
            WHERE id = ?";
    $ok = false;
    $replyFlag = $reply !== '' ? '1' : '';
    if ($stmt = mysqli_prepare($connect, $sql)) {
        mysqli_stmt_bind_param($stmt, 'ssissi', $status, $replyValue, $repliedBy, $repliedName, $replyFlag, $concernId);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
    if (!$ok) {
        return ['ok' => false, 'error' => 'save'];
    }

    $studentId = (int)($concern['student_user_id'] ?? 0);
    if ($studentId > 0 && ($reply !== '' || $recordChanged || $mode === 'resolve')) {
        notifyAttendanceStudentAboutConcern(
            $connect,
            $studentId,
            $repliedBy,
            $recordChanged ? 'Your attendance record was updated' : ($mode === 'resolve' ? 'Your attendance concern was resolved' : 'Reply to your attendance concern'),
            $reply !== ''
                ? $reply
                : ($recordChanged
                    ? 'An administrator updated your attendance record after reviewing your concern.'
                    : 'Your attendance concern was marked resolved.')
        );
    }

    return ['ok' => true, 'status' => $status];
}

function notifyAttendanceStaffAboutConcern($connect, $actorUserId, $title, $message, $eventId=0) {
    if (!$connect) {
        return;
    }
    $actorUserId = (int)$actorUserId;
    $title = substr((string)$title, 0, 255);
    $message = substr((string)$message, 0, 500);
    $sql = "SELECT id FROM users
            WHERE role IN ('SuperAdmin','Admin')
              AND approval_status = 'Approved'
              AND id <> ?
            LIMIT 40";
    if ($stmt = mysqli_prepare($connect, $sql)) {
        mysqli_stmt_bind_param($stmt, 'i', $actorUserId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($res && $row = mysqli_fetch_assoc($res)) {
            $recipientId = (int)$row['id'];
            if ($ins = mysqli_prepare($connect, "INSERT INTO notifications (recipient_user_id, actor_user_id, type, title, message) VALUES (?, ?, 'attendance_concern', ?, ?)")) {
                mysqli_stmt_bind_param($ins, 'iiss', $recipientId, $actorUserId, $title, $message);
                mysqli_stmt_execute($ins);
                mysqli_stmt_close($ins);
            }
        }
        mysqli_stmt_close($stmt);
    }
}

function notifyAttendanceStudentAboutConcern($connect, $studentUserId, $actorUserId, $title, $message) {
    if (!$connect) {
        return;
    }
    $studentUserId = (int)$studentUserId;
    $actorUserId = (int)$actorUserId;
    $title = substr((string)$title, 0, 255);
    $message = substr((string)$message, 0, 500);
    if ($studentUserId <= 0) {
        return;
    }
    if ($ins = mysqli_prepare($connect, "INSERT INTO notifications (recipient_user_id, actor_user_id, type, title, message) VALUES (?, ?, 'attendance_concern_reply', ?, ?)")) {
        mysqli_stmt_bind_param($ins, 'iiss', $studentUserId, $actorUserId, $title, $message);
        mysqli_stmt_execute($ins);
        mysqli_stmt_close($ins);
    }
}
