<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/attendance_config_compat.php';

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
    $hasEventDate = attendanceConfigHasEventDate($conn);
    $hasAttendees = attendanceConfigHasAttendees($conn);
    $hasStatus = attendanceConfigHasStatus($conn);
    $today = null;
    if ($hasEventDate) {
        $today = date('Y-m-d');
    }

    $statusOrder = $hasStatus ? "CASE WHEN status = 'active' THEN 0 ELSE 1 END, " : '';
    $orderSql = $hasEventDate
        ? "SELECT ac.*, u.username AS updated_by_username, u.id AS updated_by_user_id, od.employee_id AS updated_by_employee_id, sd.school_id AS updated_by_school_id FROM attendance_config ac LEFT JOIN users u ON ac.updated_by = u.id LEFT JOIN operator_data od ON od.user_id = u.id LEFT JOIN student_data sd ON sd.user_id = u.id ORDER BY {$statusOrder}ac.event_date DESC, ac.id DESC"
        : "SELECT ac.*, u.username AS updated_by_username, u.id AS updated_by_user_id, od.employee_id AS updated_by_employee_id, sd.school_id AS updated_by_school_id FROM attendance_config ac LEFT JOIN users u ON ac.updated_by = u.id LEFT JOIN operator_data od ON od.user_id = u.id LEFT JOIN student_data sd ON sd.user_id = u.id ORDER BY {$statusOrder}ac.id ASC";
    $result = $conn->query($orderSql);
    if ($result === false) {
        throw new RuntimeException('query failed');
    }
    $rows = [];

    while ($row = $result->fetch_assoc()) {
        $out = [
            'id' => (int) $row['id'],
            'present_start' => $row['present_start'],
            'late_start' => $row['late_start'],
            'absent_start' => $row['absent_start'],
            'event' => $row['event'],
            'organization_office' => $row['organization_office'],
            'session' => $row['session'],
            'in_out' => $row['in_out'],
            'attendees' => $hasAttendees && isset($row['attendees']) ? $row['attendees'] : 'ALL',
            'updated_by' => $row['updated_by'] !== null ? (int) $row['updated_by'] : null,
            'updated_at' => $row['updated_at'] ?? null,
            'grace_period_minutes' => isset($row['grace_period_minutes']) ? (int) $row['grace_period_minutes'] : 0,
            'auto_mark_absent' => !empty($row['auto_mark_absent']),
            'manual_override_allowed' => !empty($row['manual_override_allowed']),
            'updated_by_ref' => isset($row['updated_by_ref']) ? $row['updated_by_ref'] : '',
            'updated_by_username' => $row['updated_by_username'] ?? '',
            'updated_by_user_id' => $row['updated_by_user_id'] ? (int) $row['updated_by_user_id'] : null,
            'updated_by_employee_id' => $row['updated_by_employee_id'] ?? '',
            'updated_by_school_id' => $row['updated_by_school_id'] ?? '',
        ];
        if ($hasStatus) {
            $out['status'] = $row['status'] ?? 'inactive';
            $out['activated_at'] = $row['activated_at'] ?? null;
            $out['ended_at'] = $row['ended_at'] ?? null;
        }
        if ($hasEventDate && isset($row['event_date'])) {
            $out['event_date'] = $row['event_date'];
        }
        $rows[] = $out;
    }

    $payload = ['success' => true, 'data' => $rows];
    if ($today !== null) {
        $payload['today'] = $today;
    }
    echo json_encode($payload);
} catch (Throwable $e) {
    error_log('time_config: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not load time configuration']);
}
