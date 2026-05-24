<?php

declare(strict_types=1);

session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/attendance_config_compat.php';
require_once __DIR__ . '/../utils/attendance_scope.php';

applyCorsHeaders('POST, OPTIONS');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

/**
 * @param array<int, mixed> $values
 */
function mysqli_stmt_bind_values(mysqli_stmt $stmt, string $types, array $values): void
{
    $params = [$types];
    foreach ($values as $k => $_) {
        $params[] = &$values[$k];
    }
    call_user_func_array([$stmt, 'bind_param'], $params);
}

function findDuplicateScheduleConfigId(
    mysqli $conn,
    string $present,
    string $late,
    string $absent,
    string $event,
    string $org,
    string $session,
    string $inOut,
    bool $hasEventDateCol,
    string $eventDate,
    bool $hasGrace,
    int $graceMinutes,
    int $autoMarkAbsent,
    int $manualOverride,
    bool $hasAttendees,
    string $attendees,
    ?int $excludeId
): ?int
{
    $where = [
        'present_start = ?',
        'late_start = ?',
        'absent_start = ?',
        'event = ?',
        'organization_office = ?',
        'session = ?',
        'in_out = ?',
    ];
    $bindValues = [$present, $late, $absent, $event, $org, $session, $inOut];
    $bindTypes = 'sssssss';

    if ($hasEventDateCol) {
        $where[] = 'event_date = ?';
        $bindValues[] = $eventDate;
        $bindTypes .= 's';
    }

    if ($hasGrace) {
        $where[] = 'grace_period_minutes = ?';
        $where[] = 'auto_mark_absent = ?';
        $where[] = 'manual_override_allowed = ?';
        $bindValues[] = $graceMinutes;
        $bindValues[] = $autoMarkAbsent;
        $bindValues[] = $manualOverride;
        $bindTypes .= 'iii';
    }

    if ($hasAttendees) {
        $where[] = 'attendees = ?';
        $bindValues[] = $attendees;
        $bindTypes .= 's';
    }

    $sql = 'SELECT id FROM attendance_config WHERE ' . implode(' AND ', $where);
    if ($excludeId !== null) {
        $sql .= ' AND id <> ?';
        $bindValues[] = $excludeId;
        $bindTypes .= 'i';
    }
    $sql .= ' LIMIT 1';

    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        return null;
    }
    mysqli_stmt_bind_values($stmt, $bindTypes, $bindValues);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    $stmt->close();
    return $row ? (int) $row['id'] : null;
}

/**
 * @return non-falsy-string
 */
function normalizeTimeString(string $t): string
{
    $t = trim($t);
    if (preg_match('/^\d{2}:\d{2}$/', $t)) {
        return $t . ':00';
    }
    if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $t)) {
        return $t;
    }
    throw new InvalidArgumentException('Invalid time format');
}

$conn = getDbConnection();

$sessionUser = $_SESSION['auth_user'] ?? null;
$currentUserId = $sessionUser ? (int) $sessionUser['id'] : null;

try {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);

    $present = normalizeTimeString((string) ($data['present_start'] ?? ''));
    $late = normalizeTimeString((string) ($data['late_start'] ?? ''));
    $absent = normalizeTimeString((string) ($data['absent_start'] ?? ''));

    $event = isset($data['event']) ? trim((string) $data['event']) : '';
    $org = isset($data['organization_office']) ? trim((string) $data['organization_office']) : '';

    $session = $data['session'] ?? 'Morning';
    $inOut = $data['in_out'] ?? 'IN';
    $attendees = attendanceScopeRaw(isset($data['attendees']) ? (string) $data['attendees'] : 'ALL');
    if (strlen($attendees) > 255) {
        throw new InvalidArgumentException('Attendees scope must be at most 255 characters');
    }

    $graceMinutes = isset($data['grace_period_minutes']) ? max(0, min(999, (int) $data['grace_period_minutes'])) : 0;
    $autoMarkAbsent = !empty($data['auto_mark_absent']) ? 1 : 0;
    $manualOverride = !empty($data['manual_override_allowed']) ? 1 : 0;

    $updatedByRef = isset($data['updated_by_ref']) ? trim((string) $data['updated_by_ref']) : '';
    if (strlen($updatedByRef) > 32) {
        throw new InvalidArgumentException('Updated-by ID must be at most 32 characters');
    }

    $allowedSessions = ['Morning', 'Afternoon', 'Evening'];
    if (!in_array($session, $allowedSessions, true)) {
        throw new InvalidArgumentException('Invalid session');
    }
    $allowedInOut = ['IN', 'OUT'];
    if (!in_array($inOut, $allowedInOut, true)) {
        throw new InvalidArgumentException('Invalid in_out');
    }

    $id = isset($data['id']) ? (int) $data['id'] : 0;
    $hasGrace = attendanceConfigHasExtendedFields($conn);
    $hasRef = attendanceConfigHasUpdatedRef($conn);
    $hasEventDateCol = attendanceConfigHasEventDate($conn);
    $hasAttendees = attendanceConfigHasAttendees($conn);

    $eventDate = '';
    if ($hasEventDateCol) {
        $eventDate = isset($data['event_date']) ? trim((string) $data['event_date']) : '';
        if ($eventDate === '') {
            throw new InvalidArgumentException('event_date is required (YYYY-MM-DD)');
        }
        $dt = DateTimeImmutable::createFromFormat('Y-m-d', $eventDate);
        if ($dt === false || $dt->format('Y-m-d') !== $eventDate) {
            throw new InvalidArgumentException('Invalid event_date');
        }
    }

    $excludeId = $id > 0 ? $id : null;
    $dupId = findDuplicateScheduleConfigId(
        $conn,
        $present,
        $late,
        $absent,
        $event,
        $org,
        $session,
        $inOut,
        $hasEventDateCol,
        $eventDate,
        $hasGrace,
        $graceMinutes,
        $autoMarkAbsent,
        $manualOverride,
        $hasAttendees,
        $attendees,
        $excludeId
    );
    if ($dupId !== null) {
        http_response_code(409);
        echo json_encode([
            'success' => false,
            'message' => 'An identical configuration already exists. Change any schedule detail or edit that row.',
            'existing_id' => $dupId,
        ]);
        exit;
    }

    if ($id > 0) {
        $setParts = [
            'present_start = ?',
            'late_start = ?',
            'absent_start = ?',
            'event = ?',
            'organization_office = ?',
            'session = ?',
            'in_out = ?',
        ];
        $bindValues = [$present, $late, $absent, $event, $org, $session, $inOut];
        $bindTypes = 'sssssss';

        if ($hasGrace) {
            $setParts[] = 'grace_period_minutes = ?';
            $setParts[] = 'auto_mark_absent = ?';
            $setParts[] = 'manual_override_allowed = ?';
            $bindValues[] = $graceMinutes;
            $bindValues[] = $autoMarkAbsent;
            $bindValues[] = $manualOverride;
            $bindTypes .= 'iii';
        }
        if ($hasAttendees) {
            $setParts[] = 'attendees = ?';
            $bindValues[] = $attendees;
            $bindTypes .= 's';
        }
        if ($hasRef) {
            $setParts[] = 'updated_by_ref = ?';
            $bindValues[] = $updatedByRef;
            $bindTypes .= 's';
        }
        if ($hasEventDateCol) {
            $setParts[] = 'event_date = ?';
            $bindValues[] = $eventDate;
            $bindTypes .= 's';
        }

        $setParts[] = 'updated_by = ?';
        $bindValues[] = $currentUserId;
        $bindTypes .= 'i';

        $bindValues[] = $id;
        $bindTypes .= 'i';

        $sql = 'UPDATE attendance_config SET ' . implode(', ', $setParts) . ' WHERE id = ?';
        $stmt = $conn->prepare($sql);
        if ($stmt === false) {
            throw new RuntimeException('prepare failed');
        }
        mysqli_stmt_bind_values($stmt, $bindTypes, $bindValues);
        $stmt->execute();
        $stmt->close();

        echo json_encode(['success' => true, 'message' => 'Configuration updated', 'id' => $id]);

        return;
    }

    $cols = ['present_start', 'late_start', 'absent_start', 'event', 'organization_office', 'session', 'in_out'];
    $placeholders = ['?', '?', '?', '?', '?', '?', '?'];
    $bindValues = [$present, $late, $absent, $event, $org, $session, $inOut];
    $bindTypes = 'sssssss';

    if ($hasGrace) {
        $cols[] = 'grace_period_minutes';
        $cols[] = 'auto_mark_absent';
        $cols[] = 'manual_override_allowed';
        $placeholders[] = '?';
        $placeholders[] = '?';
        $placeholders[] = '?';
        $bindValues[] = $graceMinutes;
        $bindValues[] = $autoMarkAbsent;
        $bindValues[] = $manualOverride;
        $bindTypes .= 'iii';
    }
    if ($hasAttendees) {
        $cols[] = 'attendees';
        $placeholders[] = '?';
        $bindValues[] = $attendees;
        $bindTypes .= 's';
    }
    if ($hasRef) {
        $cols[] = 'updated_by_ref';
        $placeholders[] = '?';
        $bindValues[] = $updatedByRef;
        $bindTypes .= 's';
    }
    if ($hasEventDateCol) {
        $cols[] = 'event_date';
        $placeholders[] = '?';
        $bindValues[] = $eventDate;
        $bindTypes .= 's';
    }

    $userIdBind = $currentUserId;
    $sql = 'INSERT INTO attendance_config (' . implode(', ', $cols) . ', updated_by) VALUES (' . implode(', ', $placeholders) . ', ?)';
    $bindValues[] = $userIdBind;
    $bindTypes .= 'i';
    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        throw new RuntimeException('prepare failed');
    }
    mysqli_stmt_bind_values($stmt, $bindTypes, $bindValues);
    $stmt->execute();
    $newId = (int) $conn->insert_id;
    $stmt->close();

    echo json_encode(['success' => true, 'message' => 'Configuration created', 'id' => $newId]);
} catch (JsonException $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid JSON']);
} catch (InvalidArgumentException $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} catch (Throwable $e) {
    error_log('time_config_save: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not save configuration']);
}
