<?php
declare(strict_types=1);

session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../utils/attendance_scope.php';
require_once __DIR__ . '/../../config/cors.php';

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
$accessScope = $operator['access_scope'] ?? 'ALL';

$conn = getDbConnection();

try {
    $scope = attendanceScopeWhere($accessScope, 'sd');
    $sql = "SELECT sd.id, sd.user_id, sd.first_name, sd.middle_name, sd.surname, sd.school_id, sd.rfid, sd.program, sd.year_level, sd.section, sd.sex, u.email FROM student_data sd LEFT JOIN users u ON sd.user_id = u.id WHERE {$scope['sql']} ORDER BY sd.surname ASC, sd.first_name ASC";

    $stmt = $conn->prepare($sql);
    if ($scope['types'] !== '') {
        bindAttendanceScopeValues($stmt, $scope['types'], $scope['params']);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $rows = [];

    while ($row = $result->fetch_assoc()) {
        $first = trim((string)($row['first_name'] ?? ''));
        $mid = trim((string)($row['middle_name'] ?? ''));
        $sur = trim((string)($row['surname'] ?? ''));
        $name = trim("$first $mid $sur");
        $hasUser = !empty($row['user_id']);
        $rows[] = [
            'id' => (int)$row['id'],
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
    $stmt->close();

    echo json_encode(['success' => true, 'data' => $rows]);
} catch (Throwable $e) {
    error_log('operator students_list: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
?>