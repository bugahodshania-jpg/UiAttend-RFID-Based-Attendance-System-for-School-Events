<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/attendance_config_compat.php';

function attendanceScopeRaw(?string $value): string
{
    $raw = trim((string) $value);
    return $raw === '' ? 'ALL' : $raw;
}

/**
 * @return array<int, string>
 */
function attendanceScopeTokens(?string $value): array
{
    $raw = attendanceScopeRaw($value);
    if (strtoupper($raw) === 'ALL') {
        return ['ALL'];
    }

    $tokens = preg_split('/[,|]+/', $raw) ?: [];
    $clean = [];
    foreach ($tokens as $token) {
        $token = trim((string) $token);
        if ($token !== '') {
            $clean[] = $token;
        }
    }

    return $clean ?: ['ALL'];
}

function attendanceScopeLabel(?string $value): string
{
    $tokens = attendanceScopeTokens($value);
    if (count($tokens) === 1 && strtoupper($tokens[0]) === 'ALL') {
        return 'ALL Students';
    }

    return implode(', ', $tokens);
}

/**
 * @return array<int, string>
 */
function attendanceScopeAliases(string $token): array
{
    $map = [
        'BSIT' => ['BSIT', 'BS INFORMATION TECHNOLOGY', 'BACHELOR OF SCIENCE IN INFORMATION TECHNOLOGY'],
        'BSEE' => ['BSEE', 'BS ELECTRICAL ENGINEERING', 'BACHELOR OF SCIENCE IN ELECTRICAL ENGINEERING'],
        'BSCPE' => ['BSCPE', 'BS COMPUTER ENGINEERING', 'BACHELOR OF SCIENCE IN COMPUTER ENGINEERING'],
        'BSA' => ['BSA', 'BS ACCOUNTANCY', 'BACHELOR OF SCIENCE IN ACCOUNTANCY'],
        'BSBA' => ['BSBA', 'BS BUSINESS ADMINISTRATION', 'BACHELOR OF SCIENCE IN BUSINESS ADMINISTRATION'],
        'BSE' => ['BSE', 'BS ENTREPRENEURSHIP', 'BACHELOR OF SCIENCE IN ENTREPRENEURSHIP'],
        'BSTM' => ['BSTM', 'BS TOURISM', 'BS TOURISM MANAGEMENT', 'BACHELOR OF SCIENCE IN TOURISM MANAGEMENT'],
        'BSHM' => ['BSHM', 'BS HOSPITALITY MANAGEMENT', 'BACHELOR OF SCIENCE IN HOSPITALITY MANAGEMENT'],
        'BSITech' => ['BSITECH', 'BS INDUSTRIAL TECHNOLOGY', 'BACHELOR OF SCIENCE IN INDUSTRIAL TECHNOLOGY'],
        'BTVTE' => ['BTVTE', 'BT VOCATIONAL TEACHER EDUCATION', 'BACHELOR OF TECHNICAL-VOCATIONAL TEACHER EDUCATION'],
        'BTLE' => ['BTLE', 'BT LIVELIHOOD EDUCATION', 'BACHELOR OF TECHNOLOGY AND LIVELIHOOD EDUCATION'],
        'CEIT' => ['CEIT', 'COLLEGE OF ENGINEERING AND INFORMATION TECHNOLOGY'],
        'CBA' => ['CBA', 'COLLEGE OF BUSINESS AND ACCOUNTANCY'],
        'CTHM' => ['CTHM', 'COLLEGE OF TOURISM AND HOSPITALITY MANAGEMENT'],
        'CITTE' => ['CITTE', 'COLLEGE OF INDUSTRIAL TECHNOLOGY AND TEACHER EDUCATION'],
    ];

    $upper = strtoupper(trim($token));
    $aliases = [$upper];
    foreach ($map as $key => $values) {
        if ($upper === strtoupper($key) || in_array($upper, $values, true)) {
            $aliases = array_merge($aliases, $values);
            break;
        }
    }

    return array_values(array_unique(array_map(static fn ($v) => strtoupper(trim((string) $v)), $aliases)));
}

/**
 * @return array{sql: string, params: array<int, string>, types: string}
 */
function attendanceScopeWhere(?string $value, string $studentAlias = 'sd'): array
{
    $tokens = attendanceScopeTokens($value);
    if (count($tokens) === 1 && strtoupper($tokens[0]) === 'ALL') {
        return ['sql' => '1=1', 'params' => [], 'types' => ''];
    }

    $clauses = [];
    $params = [];
    foreach ($tokens as $token) {
        $aliases = attendanceScopeAliases($token);
        $placeholders = implode(', ', array_fill(0, count($aliases), '?'));
        $clauses[] = "(UPPER(TRIM({$studentAlias}.program)) IN ({$placeholders}) OR UPPER(TRIM({$studentAlias}.school_department)) IN ({$placeholders}))";
        $params = array_merge($params, $aliases, $aliases);
    }

    return [
        'sql' => '(' . implode(' OR ', $clauses) . ')',
        'params' => $params,
        'types' => str_repeat('s', count($params)),
    ];
}

function studentMatchesAttendanceScope(array $student, ?string $value): bool
{
    $tokens = attendanceScopeTokens($value);
    if (count($tokens) === 1 && strtoupper($tokens[0]) === 'ALL') {
        return true;
    }

    $program = strtoupper(trim((string) ($student['program'] ?? '')));
    $college = strtoupper(trim((string) ($student['school_department'] ?? '')));
    foreach ($tokens as $token) {
        $aliases = attendanceScopeAliases($token);
        if (in_array($program, $aliases, true) || in_array($college, $aliases, true)) {
            return true;
        }
    }

    return false;
}

/**
 * @param array<int, mixed> $values
 */
function bindAttendanceScopeValues(mysqli_stmt $stmt, string $types, array $values): void
{
    if ($types === '') {
        return;
    }

    $params = [$types];
    foreach ($values as $k => $_) {
        $params[] = &$values[$k];
    }
    call_user_func_array([$stmt, 'bind_param'], $params);
}

function attendanceTimeToMinutes(?string $value): ?int
{
    if ($value === null || !preg_match('/^(\d{1,2}):(\d{2})/', $value, $matches)) {
        return null;
    }

    $hours = (int) $matches[1];
    $minutes = (int) $matches[2];
    if ($hours < 0 || $hours > 23 || $minutes < 0 || $minutes > 59) {
        return null;
    }

    return ($hours * 60) + $minutes;
}

function attendanceIsWithinTimeWindow(int $value, int $start, int $end): bool
{
    if ($start <= $end) {
        return $value >= $start && $value < $end;
    }

    return $value >= $start || $value < $end;
}

function attendanceMinutesAfterOrEqual(int $value, int $threshold): bool
{
    return $value >= $threshold;
}

/**
 * @return array{0: string, 1: string}
 */
function attendanceStatusForScan(string $scanTime, array $config): array
{
    if (($config['in_out'] ?? 'IN') === 'OUT') {
        return ['N/A', 'Timed Out'];
    }

    $scanMinutes = attendanceTimeToMinutes($scanTime);
    $presentMinutes = attendanceTimeToMinutes((string) ($config['present_start'] ?? ''));
    $lateMinutes = attendanceTimeToMinutes((string) ($config['late_start'] ?? ''));
    $absentMinutes = attendanceTimeToMinutes((string) ($config['absent_start'] ?? ''));

    if ($scanMinutes === null || $presentMinutes === null || $lateMinutes === null || $absentMinutes === null) {
        if ($scanTime >= (string) ($config['absent_start'] ?? '')) {
            return ['Absent', 'No Timeout'];
        }
        if ($scanTime >= (string) ($config['late_start'] ?? '')) {
            return ['Late', 'No Timeout'];
        }
        return ['Present', 'No Timeout'];
    }

    $earlyPresentStart = ($presentMinutes - 60 + (24 * 60)) % (24 * 60);
    if (attendanceIsWithinTimeWindow($scanMinutes, $earlyPresentStart, $lateMinutes)) {
        return ['Present', 'No Timeout'];
    }

    if (attendanceMinutesAfterOrEqual($scanMinutes, $absentMinutes)) {
        return ['Absent', 'No Timeout'];
    }

    if (attendanceMinutesAfterOrEqual($scanMinutes, $lateMinutes)) {
        return ['Late', 'No Timeout'];
    }

    return ['Present', 'No Timeout'];
}
