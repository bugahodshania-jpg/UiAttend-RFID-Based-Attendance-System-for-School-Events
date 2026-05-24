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
            sd.id,
            sd.user_id,
            sd.first_name,
            sd.middle_name,
            sd.surname,
            sd.school_id,
            sd.rfid,
            sd.program,
            sd.year_level,
            sd.section,
            sd.sex,
            u.email
        FROM student_data sd
        LEFT JOIN users u ON sd.user_id = u.id
        ORDER BY sd.surname ASC, sd.first_name ASC
    ";

    $result = $conn->query($sql);
    $rows = [];

    while ($row = $result->fetch_assoc()) {
        $first = trim((string) ($row['first_name'] ?? ''));
        $mid = trim((string) ($row['middle_name'] ?? ''));
        $sur = trim((string) ($row['surname'] ?? ''));
        $name = trim($first . ' ' . $mid . ' ' . $sur);

        $hasUser = !empty($row['user_id']);

        $rows[] = [
            'id' => (int) $row['id'],
            'userId' => $row['user_id'] ? (int) $row['user_id'] : null,
            'name' => $name !== '' ? $name : 'N/A',
            'schoolId' => $row['school_id'] ?? '',
            'rfid' => $row['rfid'] ?? '',
            'program' => $row['program'] ?? '',
            'yearLevel' => $row['year_level'] ?? '',
            'section' => $row['section'] ?? '',
            'sex' => $row['sex'] ?? '',
            'email' => $row['email'] ?? '',
            'status' => $hasUser ? 'active' : 'pending',
        ];
    }

    echo json_encode(['success' => true, 'data' => $rows]);
} catch (Throwable $e) {
    error_log('students_list: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not load students']);
}
