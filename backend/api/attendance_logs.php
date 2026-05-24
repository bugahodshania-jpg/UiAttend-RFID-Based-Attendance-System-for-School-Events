<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/cors.php';

applyCorsHeaders('GET, OPTIONS');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$conn = getDbConnection();

try {
    $sql = "
        SELECT
            MAX(a.id) AS id,
            a.student_id,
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
            ) AS status_out,
            sd.first_name,
            sd.middle_name,
            sd.surname,
            sd.school_id,
            sd.program,
            sd.year_level,
            sd.section
        FROM attendance a
        LEFT JOIN student_data sd ON a.student_id = sd.id
        GROUP BY
            a.student_id,
            a.date,
            a.event,
            a.organization_office,
            a.session,
            sd.first_name,
            sd.middle_name,
            sd.surname,
            sd.school_id,
            sd.program,
            sd.year_level,
            sd.section
        ORDER BY
            a.date DESC,
            GREATEST(
                COALESCE(MIN(CASE WHEN a.in_out = 'IN' THEN a.time END), '00:00:00'),
                COALESCE(MAX(CASE WHEN a.in_out = 'OUT' THEN a.time END), '00:00:00')
            ) DESC,
            MAX(a.id) DESC
        LIMIT 1000
    ";

    $result = $conn->query($sql);
    $rows = [];

    while ($row = $result->fetch_assoc()) {
        $first = trim((string) ($row['first_name'] ?? ''));
        $mid = trim((string) ($row['middle_name'] ?? ''));
        $sur = trim((string) ($row['surname'] ?? ''));
        $name = trim($first . ' ' . $mid . ' ' . $sur);

        $rows[] = [
            'id' => (int) $row['id'],
            'date' => $row['date'],
            'name' => $name !== '' ? $name : ($sur !== '' ? $sur : 'N/A'),
            'school_id' => $row['school_id'],
            'program' => $row['program'],
            'year_level' => $row['year_level'],
            'section' => $row['section'],
            'session' => $row['session'],
            'time_in' => $row['time_in'],
            'time_out' => $row['time_out'],
            'status' => $row['status'],
            'status_out' => $row['status_out'],
            'event' => $row['event'],
            'organization_office' => $row['organization_office'],
        ];
    }

    echo json_encode(['success' => true, 'data' => $rows]);
} catch (Throwable $e) {
    error_log('attendance_logs: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not load attendance logs']);
}
