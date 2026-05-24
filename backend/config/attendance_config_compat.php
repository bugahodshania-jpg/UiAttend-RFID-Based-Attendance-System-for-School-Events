<?php

declare(strict_types=1);

/**
 * Cache SHOW COLUMNS checks for optional attendance_config fields.
 */
function attendanceConfigColumnExists(mysqli $conn, string $column): bool
{
    static $cache = [];

    if (array_key_exists($column, $cache)) {
        return $cache[$column];
    }

    if (!preg_match('/^[a-zA-Z0-9_]+$/', $column)) {
        return false;
    }

    try {
        $escaped = $conn->real_escape_string($column);
        $result = $conn->query("SHOW COLUMNS FROM `attendance_config` LIKE '" . $escaped . "'");
        $cache[$column] = $result !== false && $result->num_rows > 0;
    } catch (Throwable $e) {
        $cache[$column] = false;
    }

    return $cache[$column];
}

function attendanceConfigHasExtendedFields(mysqli $conn): bool
{
    return attendanceConfigColumnExists($conn, 'grace_period_minutes');
}

function attendanceConfigHasUpdatedRef(mysqli $conn): bool
{
    return attendanceConfigColumnExists($conn, 'updated_by_ref');
}

function attendanceConfigHasEventDate(mysqli $conn): bool
{
    return attendanceConfigColumnExists($conn, 'event_date');
}

function attendanceConfigHasAttendees(mysqli $conn): bool
{
    return attendanceConfigColumnExists($conn, 'attendees');
}

function attendanceConfigHasStatus(mysqli $conn): bool
{
    return attendanceConfigColumnExists($conn, 'status');
}

function attendanceConfigHasActivatedAt(mysqli $conn): bool
{
    return attendanceConfigColumnExists($conn, 'activated_at');
}

function attendanceConfigHasEndedAt(mysqli $conn): bool
{
    return attendanceConfigColumnExists($conn, 'ended_at');
}

function attendanceConfigSelectColumns(mysqli $conn): string
{
    $selectCols = 'id, present_start, late_start, absent_start, event, organization_office, session, in_out';
    if (attendanceConfigHasAttendees($conn)) {
        $selectCols .= ', attendees';
    }
    if (attendanceConfigHasEventDate($conn)) {
        $selectCols .= ', event_date';
    }
    if (attendanceConfigHasStatus($conn)) {
        $selectCols .= ', status';
    }
    if (attendanceConfigHasActivatedAt($conn)) {
        $selectCols .= ', activated_at';
    }
    if (attendanceConfigHasEndedAt($conn)) {
        $selectCols .= ', ended_at';
    }

    return $selectCols;
}

function getActiveAttendanceConfigRow(mysqli $conn): ?array
{
    $selectCols = attendanceConfigSelectColumns($conn);

    if (attendanceConfigHasStatus($conn)) {
        $result = $conn->query("
            SELECT {$selectCols}
            FROM attendance_config
            WHERE status = 'active'
            ORDER BY activated_at DESC, id DESC
            LIMIT 1
        ");
        $row = $result ? $result->fetch_assoc() : null;
        return $row ?: null;
    }

    if (attendanceConfigHasEventDate($conn)) {
        $today = date('Y-m-d');
        $stmt = $conn->prepare("
            SELECT {$selectCols}
            FROM attendance_config
            WHERE event_date = ?
            ORDER BY
                CASE WHEN present_start <= CURTIME() THEN 0 ELSE 1 END ASC,
                CASE WHEN present_start <= CURTIME() THEN present_start END DESC,
                CASE WHEN present_start > CURTIME() THEN present_start END ASC,
                id DESC
            LIMIT 1
        ");
        if ($stmt === false) {
            return null;
        }
        $stmt->bind_param('s', $today);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }

    $result = $conn->query("SELECT {$selectCols} FROM attendance_config ORDER BY id ASC LIMIT 1");
    $row = $result ? $result->fetch_assoc() : null;
    return $row ?: null;
}
