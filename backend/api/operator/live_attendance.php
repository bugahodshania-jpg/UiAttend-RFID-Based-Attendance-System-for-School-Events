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
    echo json_encode(['success' => true, 'data' => ['records' => [], 'latest' => null, 'activeConfig' => null]]);
    exit;
}

$conn = getDbConnection();

try {
    $scope = attendanceScopeWhere($accessScope, 'sd');
    $todayDate = date('Y-m-d');

    $configStmt = $conn->prepare("SELECT * FROM attendance_config WHERE organization_office = ? AND status = 'active' AND event_date = ? LIMIT 1");
    $configStmt->bind_param('ss', $organization, $todayDate);
    $configStmt->execute();
    $activeConfig = $configStmt->get_result()->fetch_assoc() ?: null;
    $configStmt->close();

    $recordsSql = "
        SELECT a.*, sd.first_name, sd.middle_name, sd.surname AS student_surname,
               sd.school_id, sd.program, sd.year_level, sd.section, sd.sex, sd.rfid, sd.student_image
        FROM attendance a
        LEFT JOIN student_data sd ON a.student_id = sd.id
        WHERE a.date = ? AND a.organization_office = ? AND {$scope['sql']}
        ORDER BY a.id DESC LIMIT 200
    ";
    $stmt = $conn->prepare($recordsSql);
    $types = 'ss' . $scope['types'];
    $params = array_merge([$todayDate, $organization], $scope['params']);
    bindAttendanceScopeValues($stmt, $types, $params);
    $stmt->execute();
    $result = $stmt->get_result();
    $records = [];
    $latest = null;

    while ($row = $result->fetch_assoc()) {
        $record = [
            'id' => (int)$row['id'], 'student_id' => $row['student_id'],
            'school_id' => $row['school_id'],
            'full_name' => trim(($row['first_name'] ?? '') . ' ' . ($row['middle_name'] ?? '') . ' ' . ($row['student_surname'] ?? '')),
            'rfid' => $row['rfid'], 'program' => $row['program'], 'year_level' => $row['year_level'],
            'sex' => $row['sex'], 'event' => $row['event'], 'session' => $row['session'],
            'in_out' => $row['in_out'], 'time' => $row['time'], 'status' => $row['status'],
            'status_out' => $row['status_out'], 'student_image' => $row['student_image'],
        ];
        $records[] = $record;
        if ($latest === null) $latest = $record;
    }
    $stmt->close();

    echo json_encode(['success' => true, 'data' => ['records' => $records, 'latest' => $latest, 'activeConfig' => $activeConfig ? ['id' => (int)$activeConfig['id'], 'present_start' => $activeConfig['present_start'], 'late_start' => $activeConfig['late_start'], 'absent_start' => $activeConfig['absent_start'], 'event' => $activeConfig['event'], 'organization_office' => $activeConfig['organization_office'], 'session' => $activeConfig['session'], 'in_out' => $activeConfig['in_out'], 'attendees' => $activeConfig['attendees'] ?? 'ALL', 'event_date' => $activeConfig['event_date'], 'status' => $activeConfig['status']] : null]]);
} catch (Throwable $e) {
    error_log('operator live_attendance: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
?>