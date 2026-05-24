<?php

declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Credentials: true');

require_once __DIR__ . '/../../config/cors.php';
require_once __DIR__ . '/../../config/db.php';

applyCorsHeaders('GET, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$sessionUser = $_SESSION['auth_user'] ?? null;
if (!$sessionUser || ($sessionUser['role'] ?? '') !== 'user') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'User session required']);
    exit;
}

$studentId = (int) ($sessionUser['student']['id'] ?? 0);
if ($studentId <= 0) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Student profile was not found for this account']);
    exit;
}

function normalizeStatusKey(?string $status): string
{
    $key = strtolower(trim((string) $status));
    return in_array($key, ['present', 'late', 'absent'], true) ? $key : 'other';
}

try {
    $conn = getDbConnection();
    $stmt = $conn->prepare("
        SELECT
            MAX(a.id) AS id,
            a.date,
            a.session,
            a.event,
            a.organization_office,
            MIN(CASE WHEN a.in_out = 'IN' THEN a.time END) AS time_in,
            MAX(CASE WHEN a.in_out = 'OUT' THEN a.time END) AS time_out,
            COALESCE(
                SUBSTRING_INDEX(
                    GROUP_CONCAT(CASE WHEN a.in_out = 'IN' THEN a.status END ORDER BY a.time ASC, a.id ASC SEPARATOR ','),
                    ',',
                    1
                ),
                SUBSTRING_INDEX(
                    GROUP_CONCAT(a.status ORDER BY a.time ASC, a.id ASC SEPARATOR ','),
                    ',',
                    1
                )
            ) AS status,
            COALESCE(
                SUBSTRING_INDEX(
                    GROUP_CONCAT(CASE WHEN a.in_out = 'OUT' THEN a.status_out END ORDER BY a.time DESC, a.id DESC SEPARATOR ','),
                    ',',
                    1
                ),
                'No Timeout'
            ) AS status_out
        FROM attendance a
        WHERE a.student_id = ?
        GROUP BY a.student_id, a.date, a.event, a.organization_office, a.session
        ORDER BY
            a.date DESC,
            GREATEST(
                COALESCE(MIN(CASE WHEN a.in_out = 'IN' THEN a.time END), '00:00:00'),
                COALESCE(MAX(CASE WHEN a.in_out = 'OUT' THEN a.time END), '00:00:00')
            ) DESC,
            MAX(a.id) DESC
        LIMIT 500
    ");
    $stmt->bind_param('i', $studentId);
    $stmt->execute();
    $result = $stmt->get_result();

    $records = [];
    $summary = [
        'present' => 0,
        'late' => 0,
        'absent' => 0,
        'total' => 0,
        'rate' => 0,
        'by_session' => [],
        'recent_activity' => [],
    ];

    while ($row = $result->fetch_assoc()) {
        $record = [
            'id' => (int) $row['id'],
            'date' => $row['date'],
            'session' => $row['session'],
            'event' => $row['event'],
            'organization_office' => $row['organization_office'],
            'time_in' => $row['time_in'],
            'time_out' => $row['time_out'],
            'status' => $row['status'],
            'status_out' => $row['status_out'],
        ];
        $records[] = $record;

        $statusKey = normalizeStatusKey($record['status']);
        if (isset($summary[$statusKey])) {
            $summary[$statusKey]++;
        }
        $summary['total']++;

        $session = $record['session'] ?: 'Unassigned';
        if (!isset($summary['by_session'][$session])) {
            $summary['by_session'][$session] = ['present' => 0, 'late' => 0, 'absent' => 0, 'total' => 0];
        }
        if (isset($summary['by_session'][$session][$statusKey])) {
            $summary['by_session'][$session][$statusKey]++;
        }
        $summary['by_session'][$session]['total']++;
    }
    $stmt->close();

    $attended = $summary['present'] + $summary['late'];
    $summary['rate'] = $summary['total'] > 0 ? round(($attended / $summary['total']) * 100, 1) : 0;
    $summary['recent_activity'] = array_slice($records, 0, 5);

    echo json_encode([
        'success' => true,
        'data' => [
            'student' => $sessionUser['student'],
            'records' => $records,
            'summary' => $summary,
            'serverTimezone' => date_default_timezone_get(),
            'serverTime' => date('c'),
        ],
    ]);
} catch (Throwable $e) {
    error_log('user/attendance_records.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not load attendance records']);
}
