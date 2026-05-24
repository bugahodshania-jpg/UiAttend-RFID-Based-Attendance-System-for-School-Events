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
            h.id,
            h.config_id,
            h.changed_at,
            h.changed_by,
            u.username AS changed_by_username,

            h.old_event,
            h.new_event,
            h.old_organization_office,
            h.new_organization_office,
            h.old_session,
            h.new_session,
            h.old_in_out,
            h.new_in_out,

            h.old_present_start,
            h.new_present_start,
            h.old_late_start,
            h.new_late_start,
            h.old_absent_start,
            h.new_absent_start,

            h.change_description
        FROM attendance_config_history h
        LEFT JOIN users u ON h.changed_by = u.id
        ORDER BY h.changed_at DESC
        LIMIT 200
    ";

    $result = $conn->query($sql);
    $rows = [];

    while ($row = $result->fetch_assoc()) {
        $fmtTime = static function ($v) {
            if ($v === null || $v === '') {
                return null;
            }

            return substr((string) $v, 0, 5);
        };

        $rows[] = [
            'id' => (int) $row['id'],
            'config_id' => (int) $row['config_id'],
            'changed_at' => $row['changed_at'],
            'changed_by_username' => $row['changed_by_username'],
            'old_event' => $row['old_event'],
            'new_event' => $row['new_event'],
            'old_organization_office' => $row['old_organization_office'],
            'new_organization_office' => $row['new_organization_office'],
            'old_session' => $row['old_session'],
            'new_session' => $row['new_session'],
            'old_in_out' => $row['old_in_out'],
            'new_in_out' => $row['new_in_out'],
            'old_present_start' => $fmtTime($row['old_present_start']),
            'new_present_start' => $fmtTime($row['new_present_start']),
            'old_late_start' => $fmtTime($row['old_late_start']),
            'new_late_start' => $fmtTime($row['new_late_start']),
            'old_absent_start' => $fmtTime($row['old_absent_start']),
            'new_absent_start' => $fmtTime($row['new_absent_start']),
            'change_description' => $row['change_description'],
        ];
    }

    echo json_encode(['success' => true, 'data' => $rows]);
} catch (Throwable $e) {
    error_log('time_config_history: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not load history']);
}
