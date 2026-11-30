<?php
require_once __DIR__ . '/attendance_admin_scope.php';

function ensureAttendanceEventsTable($connect) {
    static $done = false;
    if ($done || !$connect) {
        return;
    }
    $done = true;
    @mysqli_query(
        $connect,
        "CREATE TABLE IF NOT EXISTS attendance_events (
            id INT AUTO_INCREMENT PRIMARY KEY,
            event_name VARCHAR(150) NOT NULL,
            organization_name VARCHAR(150) NOT NULL,
            event_date DATE NOT NULL,
            session ENUM('Morning','Afternoon','Evening') NOT NULL,
            attendance_type ENUM('IN','OUT') NOT NULL,
            time_start TIME NOT NULL,
            time_late TIME NOT NULL,
            time_absent TIME NOT NULL,
            configured_by INT NOT NULL,
            configured_by_user_id VARCHAR(9) NOT NULL,
            schedule_key CHAR(64) NOT NULL,
            status ENUM('Pending','Approved') NOT NULL DEFAULT 'Pending',
            requested_by_admin TINYINT(1) NOT NULL DEFAULT 0,
            review_state ENUM('Pending','Approved','Denied','Cancelled') NOT NULL DEFAULT 'Pending',
            denial_reason VARCHAR(500) DEFAULT NULL,
            reviewed_by INT DEFAULT NULL,
            reviewed_at DATETIME DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_schedule_key (schedule_key),
            INDEX idx_event_date (event_date),
            INDEX idx_status (status),
            INDEX idx_configured_by (configured_by)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
    $reviewColumns = [
        'requested_by_admin' => "TINYINT(1) NOT NULL DEFAULT 0",
        'review_state' => "ENUM('Pending','Approved','Denied','Cancelled') NOT NULL DEFAULT 'Pending'",
        'denial_reason' => 'VARCHAR(500) DEFAULT NULL',
        'reviewed_by' => 'INT DEFAULT NULL',
        'reviewed_at' => 'DATETIME DEFAULT NULL',
    ];
    $existingColumns = [];
    $res = @mysqli_query($connect, 'SHOW COLUMNS FROM attendance_events');
    if ($res) {
        while ($columnRow = mysqli_fetch_assoc($res)) $existingColumns[$columnRow['Field']] = $columnRow['Type'];
        mysqli_free_result($res);
    }
    $migrateLegacyRequests = !isset($existingColumns['requested_by_admin']);
    foreach ($reviewColumns as $column => $definition) {
        if (!isset($existingColumns[$column])) {
            $added = @mysqli_query($connect, "ALTER TABLE attendance_events ADD COLUMN $column $definition");
            if ($column === 'requested_by_admin') $migrateLegacyRequests = (bool)$added;
        }
    }
    if (isset($existingColumns['review_state']) && strpos($existingColumns['review_state'], "'Cancelled'") === false) {
        @mysqli_query($connect, "ALTER TABLE attendance_events MODIFY COLUMN review_state ENUM('Pending','Approved','Denied','Cancelled') NOT NULL DEFAULT 'Pending'");
    }
    // Existing Admin-created pending schedules were requests before review tracking existed.
    if ($migrateLegacyRequests) {
        @mysqli_query($connect, "UPDATE attendance_events e JOIN users u ON u.id = e.configured_by SET e.requested_by_admin = 1 WHERE u.role = 'Admin' AND e.status = 'Pending' AND e.requested_by_admin = 0");
    }
}

function attendanceEventNormalizeName($value) {
    return preg_replace('/\s+/', ' ', trim((string)$value));
}

function attendanceEventScheduleKey($eventName, $organizationName, $eventDate, $session, $type) {
    $parts = [
        function_exists('mb_strtolower') ? mb_strtolower($eventName, 'UTF-8') : strtolower($eventName),
        function_exists('mb_strtolower') ? mb_strtolower($organizationName, 'UTF-8') : strtolower($organizationName),
        $eventDate,
        $session,
        strtoupper($type),
    ];
    return hash('sha256', implode("\n", $parts));
}

function attendanceEventDuplicateExists($connect, $eventName, $organizationName, $eventDate, $session, $type, $excludeId = 0) {
    if (!$connect) {
        return false;
    }
    $excludeId = (int)$excludeId;
    $sql = "SELECT 1
            FROM attendance_events
            WHERE LOWER(event_name) = LOWER(?)
              AND LOWER(organization_name) = LOWER(?)
              AND event_date = ?
              AND session = ?
              AND attendance_type = ?
              AND id <> ?
            LIMIT 1";
    $exists = false;
    if ($stmt = mysqli_prepare($connect, $sql)) {
        mysqli_stmt_bind_param($stmt, 'sssssi', $eventName, $organizationName, $eventDate, $session, $type, $excludeId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $exists = (bool)($res && mysqli_fetch_assoc($res));
        mysqli_stmt_close($stmt);
    }
    return $exists;
}

function getAttendanceEvent($connect, $id) {
    $id = (int)$id;
    if (!$connect || $id <= 0) {
        return null;
    }
    $sql = "SELECT id, event_name, organization_name, event_date, session, attendance_type,
                   time_start, time_late, time_absent, configured_by, configured_by_user_id, status,
                   requested_by_admin, review_state, denial_reason, reviewed_by, reviewed_at, created_at
            FROM attendance_events
            WHERE id = ?
            LIMIT 1";
    $row = null;
    if ($stmt = mysqli_prepare($connect, $sql)) {
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if ($res) {
            $row = mysqli_fetch_assoc($res) ?: null;
        }
        mysqli_stmt_close($stmt);
    }
    return $row;
}

function validateAttendanceEventFields(array $input) {
    $eventName = attendanceEventNormalizeName($input['event_name'] ?? '');
    $organization = attendanceEventNormalizeName($input['organization_name'] ?? '');
    $eventDate = trim((string)($input['event_date'] ?? ''));
    $session = trim((string)($input['session'] ?? ''));
    $type = strtoupper(trim((string)($input['attendance_type'] ?? '')));
    $timeStart = trim((string)($input['time_start'] ?? ''));
    $timeLate = trim((string)($input['time_late'] ?? ''));
    $timeAbsent = trim((string)($input['time_absent'] ?? ''));
    $status = trim((string)($input['status'] ?? 'Pending'));

    if ($eventName === '' || $organization === '' || $eventDate === '' || $session === '' || $type === '' || $timeStart === '' || $timeLate === '' || $timeAbsent === '') {
        return ['ok' => false, 'error' => 'required'];
    }
    $nameLen = function_exists('mb_strlen') ? mb_strlen($eventName, 'UTF-8') : strlen($eventName);
    $orgLen = function_exists('mb_strlen') ? mb_strlen($organization, 'UTF-8') : strlen($organization);
    if ($nameLen > 150 || $orgLen > 255) {
        return ['ok' => false, 'error' => 'length'];
    }
    $dateObj = DateTime::createFromFormat('Y-m-d', $eventDate);
    if (!$dateObj || $dateObj->format('Y-m-d') !== $eventDate) {
        return ['ok' => false, 'error' => 'date'];
    }
    if (!in_array($session, ['Morning', 'Afternoon', 'Evening'], true)) {
        return ['ok' => false, 'error' => 'session'];
    }
    if (!in_array($type, ['IN', 'OUT'], true)) {
        return ['ok' => false, 'error' => 'type'];
    }
    if (!in_array($status, ['Pending', 'Approved'], true)) {
        return ['ok' => false, 'error' => 'status'];
    }
    foreach ([$timeStart, $timeLate, $timeAbsent] as $timeVal) {
        if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $timeVal)) {
            return ['ok' => false, 'error' => 'time'];
        }
    }
    $startTs = strtotime('1970-01-01 ' . $timeStart);
    $lateTs = strtotime('1970-01-01 ' . $timeLate);
    $absentTs = strtotime('1970-01-01 ' . $timeAbsent);
    if ($startTs === false || $lateTs === false || $absentTs === false) {
        return ['ok' => false, 'error' => 'time'];
    }
    if ($lateTs <= $startTs || $absentTs <= $lateTs) {
        return ['ok' => false, 'error' => 'window'];
    }

    return [
        'ok' => true,
        'data' => [
            'event_name' => $eventName,
            'organization_name' => $organization,
            'event_date' => $eventDate,
            'session' => $session,
            'attendance_type' => $type,
            'time_start' => $timeStart,
            'time_late' => $timeLate,
            'time_absent' => $timeAbsent,
            'status' => $status,
        ],
    ];
}

function listAttendanceEvents($connect) {
    $rows = [];
    if (!$connect) {
        return $rows;
    }
    $sql = "SELECT id, event_name, organization_name, event_date, session, attendance_type,
                   time_start, time_late, time_absent, configured_by, configured_by_user_id, status,
                   requested_by_admin, review_state, denial_reason, reviewed_by, reviewed_at, created_at
            FROM attendance_events
            WHERE requested_by_admin = 0 OR review_state = 'Approved'
            ORDER BY event_date DESC, time_start ASC, id DESC";
    $res = mysqli_query($connect, $sql);
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $rows[] = $row;
        }
    }
    return $rows;
}

function listAttendanceEventRequests($connect, $adminUserId = null) {
    if (!$connect) return [];
    $sql = "SELECT id, event_name, organization_name, event_date, session, attendance_type,
                   time_start, time_late, time_absent, configured_by, configured_by_user_id,
                   review_state, denial_reason, reviewed_by, reviewed_at, created_at
            FROM attendance_events
            WHERE requested_by_admin = 1 AND review_state <> 'Approved'";
    if ($adminUserId === null) {
        $sql .= " AND review_state <> 'Cancelled'";
    } else {
        $sql .= ' AND configured_by = ' . (int)$adminUserId;
    }
    $sql .= ' ORDER BY (review_state = \'Pending\') DESC, created_at DESC, id DESC';
    $rows = [];
    $res = mysqli_query($connect, $sql);
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) $rows[] = $row;
        mysqli_free_result($res);
    }
    return $rows;
}

function cancelAttendanceEventRequest($connect, $id, $adminUserId) {
    $id = (int)$id;
    $adminUserId = (int)$adminUserId;
    if (!$connect || $id <= 0 || $adminUserId <= 0) return ['ok' => false, 'error' => 'missing'];
    $sql = "UPDATE attendance_events SET review_state = 'Cancelled'
            WHERE id = ? AND configured_by = ? AND requested_by_admin = 1 AND review_state = 'Pending'";
    if (!$stmt = mysqli_prepare($connect, $sql)) return ['ok' => false, 'error' => 'save'];
    mysqli_stmt_bind_param($stmt, 'ii', $id, $adminUserId);
    $ok = mysqli_stmt_execute($stmt);
    $changed = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
    if (!$ok) return ['ok' => false, 'error' => 'save'];
    return $changed === 1 ? ['ok' => true] : ['ok' => false, 'error' => 'review'];
}

function reviewAttendanceEventRequest($connect, $id, $decision, $reason, $reviewedBy) {
    $id = (int)$id;
    $reviewedBy = (int)$reviewedBy;
    $reason = trim((string)$reason);
    if (!$connect || $id <= 0 || $reviewedBy <= 0) return ['ok' => false, 'error' => 'missing'];
    if (!in_array($decision, ['Approved', 'Denied'], true)) return ['ok' => false, 'error' => 'review'];
    if ($decision === 'Denied' && ($reason === '' || (function_exists('mb_strlen') ? mb_strlen($reason, 'UTF-8') : strlen($reason)) > 500)) {
        return ['ok' => false, 'error' => 'reason'];
    }
    $status = $decision === 'Approved' ? 'Approved' : 'Pending';
    $storedReason = $decision === 'Denied' ? $reason : null;
    $sql = "UPDATE attendance_events
            SET status = ?, review_state = ?, denial_reason = ?, reviewed_by = ?, reviewed_at = NOW()
            WHERE id = ? AND requested_by_admin = 1 AND review_state = 'Pending'";
    if (!$stmt = mysqli_prepare($connect, $sql)) return ['ok' => false, 'error' => 'save'];
    mysqli_stmt_bind_param($stmt, 'sssii', $status, $decision, $storedReason, $reviewedBy, $id);
    $ok = mysqli_stmt_execute($stmt);
    $changed = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
    if (!$ok) return ['ok' => false, 'error' => 'save'];
    return $changed === 1 ? ['ok' => true] : ['ok' => false, 'error' => 'review'];
}

function createAttendanceEvent($connect, array $input) {
    $validated = validateAttendanceEventFields($input);
    if (empty($validated['ok'])) {
        return $validated;
    }
    $data = $validated['data'];
    $configuredBy = (int)($input['configured_by'] ?? 0);
    $configuredByUserId = trim((string)($input['configured_by_user_id'] ?? ''));
    $requestedByAdmin = !empty($input['requested_by_admin']) ? 1 : 0;
    if ($configuredBy <= 0 || $configuredByUserId === '') {
        return ['ok' => false, 'error' => 'configurer'];
    }
    if (attendanceEventDuplicateExists($connect, $data['event_name'], $data['organization_name'], $data['event_date'], $data['session'], $data['attendance_type'])) {
        return ['ok' => false, 'error' => 'duplicate'];
    }

    $scheduleKey = attendanceEventScheduleKey($data['event_name'], $data['organization_name'], $data['event_date'], $data['session'], $data['attendance_type']);
    $sql = "INSERT INTO attendance_events
            (event_name, organization_name, event_date, session, attendance_type, time_start, time_late, time_absent, configured_by, configured_by_user_id, schedule_key, status, requested_by_admin)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $ok = false;
    $errno = 0;
    if ($stmt = mysqli_prepare($connect, $sql)) {
        mysqli_stmt_bind_param(
            $stmt,
            'ssssssssisssi',
            $data['event_name'],
            $data['organization_name'],
            $data['event_date'],
            $data['session'],
            $data['attendance_type'],
            $data['time_start'],
            $data['time_late'],
            $data['time_absent'],
            $configuredBy,
            $configuredByUserId,
            $scheduleKey,
            $data['status'],
            $requestedByAdmin
        );
        $ok = mysqli_stmt_execute($stmt);
        $errno = (int)mysqli_stmt_errno($stmt);
        mysqli_stmt_close($stmt);
    }
    if (!$ok) {
        if ($errno === 1062) {
            return ['ok' => false, 'error' => 'duplicate'];
        }
        return ['ok' => false, 'error' => 'save'];
    }
    return ['ok' => true, 'id' => (int)mysqli_insert_id($connect)];
}

function updateAttendanceEvent($connect, $id, array $input) {
    $id = (int)$id;
    if ($id <= 0) {
        return ['ok' => false, 'error' => 'missing'];
    }
    if (!getAttendanceEvent($connect, $id)) {
        return ['ok' => false, 'error' => 'notfound'];
    }
    $validated = validateAttendanceEventFields($input);
    if (empty($validated['ok'])) {
        return $validated;
    }
    $data = $validated['data'];
    if (attendanceEventDuplicateExists($connect, $data['event_name'], $data['organization_name'], $data['event_date'], $data['session'], $data['attendance_type'], $id)) {
        return ['ok' => false, 'error' => 'duplicate'];
    }

    $scheduleKey = attendanceEventScheduleKey($data['event_name'], $data['organization_name'], $data['event_date'], $data['session'], $data['attendance_type']);
    $reviewSet = !empty($input['requested_by_admin'])
        ? ", requested_by_admin = 1, review_state = 'Pending', denial_reason = NULL, reviewed_by = NULL, reviewed_at = NULL"
        : '';
    $sql = "UPDATE attendance_events
            SET event_name = ?, organization_name = ?, event_date = ?, session = ?, attendance_type = ?,
                time_start = ?, time_late = ?, time_absent = ?, schedule_key = ?, status = ?$reviewSet
            WHERE id = ?";
    $ok = false;
    $errno = 0;
    if ($stmt = mysqli_prepare($connect, $sql)) {
        mysqli_stmt_bind_param(
            $stmt,
            'ssssssssssi',
            $data['event_name'],
            $data['organization_name'],
            $data['event_date'],
            $data['session'],
            $data['attendance_type'],
            $data['time_start'],
            $data['time_late'],
            $data['time_absent'],
            $scheduleKey,
            $data['status'],
            $id
        );
        $ok = mysqli_stmt_execute($stmt);
        $errno = (int)mysqli_stmt_errno($stmt);
        mysqli_stmt_close($stmt);
    }
    if (!$ok) {
        if ($errno === 1062) {
            return ['ok' => false, 'error' => 'duplicate'];
        }
        return ['ok' => false, 'error' => 'save'];
    }
    return ['ok' => true];
}

function deleteAttendanceEvent($connect, $id) {
    $id = (int)$id;
    if (!$connect || $id <= 0) {
        return ['ok' => false, 'error' => 'missing'];
    }
    $existing = getAttendanceEvent($connect, $id);
    if (!$existing) {
        return ['ok' => false, 'error' => 'notfound'];
    }
    $ok = false;
    if ($stmt = mysqli_prepare($connect, "DELETE FROM attendance_events WHERE id = ?")) {
        mysqli_stmt_bind_param($stmt, 'i', $id);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
    if (!$ok) {
        return ['ok' => false, 'error' => 'save'];
    }
    return ['ok' => true, 'event_name' => $existing['event_name'] ?? 'event'];
}

function attendanceEventWhenBucket($eventDate) {
    $today = date('Y-m-d');
    $date = substr((string)$eventDate, 0, 10);
    if ($date === $today) {
        return 'today';
    }
    if ($date > $today) {
        return 'incoming';
    }
    return 'history';
}

function formatAttendanceEventTime($time) {
    $ts = strtotime((string)$time);
    return $ts ? date('g:i A', $ts) : (string)$time;
}

function formatAttendanceEventDate($date) {
    $ts = strtotime((string)$date);
    return $ts ? date('M j, Y', $ts) : (string)$date;
}

function attendanceEventTimeInput($time) {
    $raw = trim((string)$time);
    if (preg_match('/^(\d{1,2}):(\d{2})/', $raw, $m)) {
        return sprintf('%02d:%02d', (int)$m[1], (int)$m[2]);
    }
    $ts = strtotime($raw);
    return $ts ? date('H:i', $ts) : '';
}

function attendanceEventWindowTimestamp(array $event, $field, $punchTs = null) {
    $date = substr((string)($event['event_date'] ?? ''), 0, 10);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        $date = date('Y-m-d', $punchTs ?: time());
    }
    $time = attendanceEventTimeInput($event[$field] ?? '');
    if ($time === '') {
        return 0;
    }
    return strtotime($date . ' ' . $time) ?: 0;
}

function attendanceEventPunchStatus(array $event, $punchAt = null) {
    if (is_numeric($punchAt) && (int)$punchAt > 100000) {
        $punchTs = (int)$punchAt;
    } else {
        $raw = trim((string)($punchAt ?? ''));
        $punchTs = $raw !== '' ? (strtotime($raw) ?: 0) : time();
    }
    if ($punchTs <= 0) {
        $punchTs = time();
    }

    $eventDate = substr((string)($event['event_date'] ?? ''), 0, 10);
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $eventDate) && date('Y-m-d', $punchTs) !== $eventDate) {
        return 'Absent';
    }

    $lateTs = attendanceEventWindowTimestamp($event, 'time_late', $punchTs);
    $absentTs = attendanceEventWindowTimestamp($event, 'time_absent', $punchTs);

    if ($absentTs > 0 && $punchTs >= $absentTs) {
        return 'Absent';
    }
    if ($lateTs > 0 && $punchTs >= $lateTs) {
        return 'Late';
    }
    return 'On Time';
}

function ensureAttendanceEventHistoryTable($connect) {
    static $done = false;
    if ($done || !$connect) {
        return;
    }
    $done = true;
    @mysqli_query(
        $connect,
        "CREATE TABLE IF NOT EXISTS attendance_event_history (
            id INT AUTO_INCREMENT PRIMARY KEY,
            event_id INT NOT NULL,
            action ENUM('Created','Updated') NOT NULL,
            actor_user_id INT NOT NULL DEFAULT 0,
            actor_public_user_id VARCHAR(9) NOT NULL DEFAULT '',
            actor_username VARCHAR(100) NOT NULL DEFAULT '',
            actor_role VARCHAR(30) NOT NULL DEFAULT '',
            summary VARCHAR(255) NOT NULL DEFAULT '',
            changes_json TEXT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_event_history_event (event_id),
            INDEX idx_event_history_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
}

function attendanceEventHistoryFieldLabel($key) {
    $labels = [
        'event_name' => 'Event',
        'organization_name' => 'Organization',
        'event_date' => 'Date',
        'session' => 'Session',
        'attendance_type' => 'Type',
        'time_start' => 'Time Start',
        'time_late' => 'Late',
        'time_absent' => 'Absent',
        'status' => 'Status',
    ];
    return $labels[$key] ?? $key;
}

function attendanceEventHistorySnapshot($row) {
    if (!$row) {
        return [];
    }
    return [
        'event_name' => (string)($row['event_name'] ?? ''),
        'organization_name' => (string)($row['organization_name'] ?? ''),
        'event_date' => substr((string)($row['event_date'] ?? ''), 0, 10),
        'session' => (string)($row['session'] ?? ''),
        'attendance_type' => (string)($row['attendance_type'] ?? ''),
        'time_start' => attendanceEventTimeInput($row['time_start'] ?? ''),
        'time_late' => attendanceEventTimeInput($row['time_late'] ?? ''),
        'time_absent' => attendanceEventTimeInput($row['time_absent'] ?? ''),
        'status' => (string)($row['status'] ?? ''),
    ];
}

function attendanceEventHistoryFormatValue($field, $value) {
    $value = trim((string)$value);
    if ($value === '') {
        return '—';
    }
    if ($field === 'event_date') {
        return formatAttendanceEventDate($value);
    }
    if ($field === 'time_start' || $field === 'time_late' || $field === 'time_absent') {
        return formatAttendanceEventTime($value);
    }
    return $value;
}

function attendanceEventHistoryDiff(array $before, array $after) {
    $changes = [];
    foreach ($after as $field => $newValue) {
        $oldValue = (string)($before[$field] ?? '');
        if ((string)$newValue !== $oldValue) {
            $changes[] = [
                'field' => $field,
                'label' => attendanceEventHistoryFieldLabel($field),
                'from' => attendanceEventHistoryFormatValue($field, $oldValue),
                'to' => attendanceEventHistoryFormatValue($field, $newValue),
            ];
        }
    }
    return $changes;
}

function attendanceEventHistoryInitialChanges(array $snapshot) {
    $changes = [];
    foreach ($snapshot as $field => $value) {
        $changes[] = [
            'field' => $field,
            'label' => attendanceEventHistoryFieldLabel($field),
            'from' => '',
            'to' => attendanceEventHistoryFormatValue($field, $value),
        ];
    }
    return $changes;
}

function logAttendanceEventHistory($connect, $eventId, $action, array $actor, array $changes, $summary = '') {
    if (!$connect) {
        return false;
    }
    ensureAttendanceEventHistoryTable($connect);
    $eventId = (int)$eventId;
    if ($eventId <= 0 || ($action !== 'Created' && $action !== 'Updated')) {
        return false;
    }
    $actorUserId = (int)($actor['user_id'] ?? 0);
    $actorPublicId = (string)($actor['public_user_id'] ?? '');
    $actorUsername = (string)($actor['username'] ?? '');
    $actorRole = (string)($actor['role'] ?? '');
    $summary = mb_substr(trim((string)$summary), 0, 255);
    $json = json_encode($changes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $sql = "INSERT INTO attendance_event_history
                (event_id, action, actor_user_id, actor_public_user_id, actor_username, actor_role, summary, changes_json)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $ok = false;
    if ($stmt = mysqli_prepare($connect, $sql)) {
        mysqli_stmt_bind_param(
            $stmt,
            'isisssss',
            $eventId,
            $action,
            $actorUserId,
            $actorPublicId,
            $actorUsername,
            $actorRole,
            $summary,
            $json
        );
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
    return $ok;
}

function attendanceEventHistoryPayload(array $row) {
    $changes = [];
    $raw = json_decode((string)($row['changes_json'] ?? ''), true);
    if (is_array($raw)) {
        $changes = $raw;
    }
    $created = (string)($row['created_at'] ?? '');
    $ts = strtotime($created);
    return [
        'action' => (string)($row['action'] ?? 'Updated'),
        'actor_user_id' => (string)($row['actor_public_user_id'] ?? ''),
        'actor_username' => (string)($row['actor_username'] ?? ''),
        'actor_role' => (string)($row['actor_role'] ?? ''),
        'summary' => (string)($row['summary'] ?? ''),
        'when_label' => $ts ? date('M j, Y g:i A', $ts) : $created,
        'changes' => $changes,
    ];
}

function listAttendanceEventHistoryMap($connect, array $events) {
    $map = [];
    if (!$connect) {
        return $map;
    }
    ensureAttendanceEventHistoryTable($connect);
    $ids = [];
    foreach ($events as $event) {
        $id = (int)($event['id'] ?? 0);
        if ($id > 0) {
            $ids[] = $id;
            $map[$id] = [];
        }
    }
    if (!$ids) {
        return $map;
    }
    $in = implode(',', array_map('intval', $ids));
    $sql = "SELECT event_id, action, actor_public_user_id, actor_username, actor_role, summary, changes_json, created_at
            FROM attendance_event_history
            WHERE event_id IN ($in)
            ORDER BY id DESC";
    $res = @mysqli_query($connect, $sql);
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $eventId = (int)$row['event_id'];
            if (!isset($map[$eventId])) {
                $map[$eventId] = [];
            }
            $map[$eventId][] = attendanceEventHistoryPayload($row);
        }
        mysqli_free_result($res);
    }

    foreach ($events as $event) {
        $eventId = (int)($event['id'] ?? 0);
        if ($eventId <= 0 || !empty($map[$eventId])) {
            continue;
        }
        $created = (string)($event['created_at'] ?? '');
        $ts = strtotime($created);
        $map[$eventId][] = [
            'action' => 'Created',
            'actor_user_id' => (string)($event['configured_by_user_id'] ?? ''),
            'actor_username' => '',
            'actor_role' => '',
            'summary' => 'Schedule created',
            'when_label' => $ts ? date('M j, Y g:i A', $ts) : $created,
            'changes' => attendanceEventHistoryInitialChanges(attendanceEventHistorySnapshot($event)),
        ];
    }
    return $map;
}
