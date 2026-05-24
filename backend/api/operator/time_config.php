<?php
declare(strict_types=1);

session_start();
require_once __DIR__ . '/../../config/db.php';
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
$organization = $operator['organization'] ?? '';
$canConfigureTime = !empty($operator['can_configure_time']);

if (!$organization) {
    echo json_encode(['success' => true, 'data' => [], 'today' => date('Y-m-d')]);
    exit;
}

$conn = getDbConnection();

try {
    $todayDate = date('Y-m-d');

    $sql = "
        SELECT ac.*, u.username AS updated_by_username, u.id AS updated_by_user_id, od.employee_id AS updated_by_employee_id, sd.school_id AS updated_by_school_id
        FROM attendance_config ac
        LEFT JOIN users u ON ac.updated_by = u.id
        LEFT JOIN operator_data od ON od.user_id = u.id
        LEFT JOIN student_data sd ON sd.user_id = u.id
        WHERE ac.organization_office = ?
        ORDER BY ac.event_date DESC, ac.id DESC
        LIMIT 500
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('s', $organization);
    $stmt->execute();
    $result = $stmt->get_result();
    $configs = [];

    while ($row = $result->fetch_assoc()) {
        $configs[] = [
            'id' => (int)$row['id'],
            'present_start' => $row['present_start'],
            'late_start' => $row['late_start'],
            'absent_start' => $row['absent_start'],
            'event' => $row['event'],
            'organization_office' => $row['organization_office'],
            'session' => $row['session'],
            'in_out' => $row['in_out'],
            'attendees' => $row['attendees'] ?? 'ALL',
            'status' => $row['status'] ?? 'inactive',
            'event_date' => $row['event_date'] ?? null,
            'grace_period_minutes' => (int)($row['grace_period_minutes'] ?? 0),
            'auto_mark_absent' => (bool)($row['auto_mark_absent'] ?? false),
            'manual_override_allowed' => (bool)($row['manual_override_allowed'] ?? false),
            'updated_by_ref' => $row['updated_by_ref'] ?? '',
            'updated_by_username' => $row['updated_by_username'] ?? '',
            'updated_by_user_id' => $row['updated_by_user_id'] ? (int) $row['updated_by_user_id'] : null,
            'updated_by_employee_id' => $row['updated_by_employee_id'] ?? '',
            'updated_by_school_id' => $row['updated_by_school_id'] ?? '',
        ];
    }
    $stmt->close();

    echo json_encode(['success' => true, 'data' => $configs, 'today' => $todayDate, 'can_configure_time' => $canConfigureTime]);
} catch (Throwable $e) {
    error_log('operator time_config: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
?>