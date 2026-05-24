<?php
declare(strict_types=1);

session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/cors.php';
require_once __DIR__ . '/../../utils/attendance_scope.php';

applyCorsHeaders('GET, OPTIONS');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$authUser = $_SESSION['auth_user'] ?? null;
if (!$authUser || ($authUser['role'] !== 'operator' && empty($authUser['operator']))) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}

$operator = $authUser['operator'] ?? null;
$organization = $operator['organization'] ?? '';
$accessScope = $operator['access_scope'] ?? 'ALL';

if (!$organization) {
    echo json_encode(['success' => true, 'data' => []]);
    exit;
}

$conn = getDbConnection();

try {
    $scope = attendanceScopeWhere($accessScope, 'sd');
    $sql = "
        SELECT a.id, a.student_id, a.rfid, a.surname, a.event, a.organization_office,
            a.session, a.in_out, a.date, a.time, a.status, a.status_out,
            sd.first_name, sd.middle_name, sd.surname AS student_surname,
            sd.school_id, sd.program, sd.year_level, sd.section
        FROM attendance a
        LEFT JOIN student_data sd ON a.student_id = sd.id
        WHERE a.organization_office = ? AND {$scope['sql']}
        ORDER BY a.date DESC, a.time DESC
        LIMIT 2000
    ";
    $stmt = $conn->prepare($sql);
    $types = 's' . $scope['types'];
    $params = array_merge([$organization], $scope['params']);
    bindAttendanceScopeValues($stmt, $types, $params);
    $stmt->execute();
    $result = $stmt->get_result();
    $rows = [];

    while ($row = $result->fetch_assoc()) {
        $rows[] = [
            'id' => (int)$row['id'],
            'rfid' => $row['rfid'],
            'name' => trim(($row['first_name'] ?? '') . ' ' . ($row['middle_name'] ?? '') . ' ' . ($row['student_surname'] ?? $row['surname'])),
            'school_id' => $row['school_id'],
            'program' => $row['program'],
            'year_level' => $row['year_level'],
            'section' => $row['section'],
            'event' => $row['event'],
            'organization_office' => $row['organization_office'],
            'session' => $row['session'],
            'time_in' => $row['in_out'] === 'IN' ? $row['time'] : null,
            'time_out' => $row['in_out'] === 'OUT' ? $row['time'] : null,
            'status' => $row['status'],
            'status_out' => $row['status_out'],
            'date' => $row['date'],
        ];
    }

    echo json_encode(['success' => true, 'data' => $rows]);
} catch (Throwable $e) {
    error_log('operator attendance_logs: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
?>