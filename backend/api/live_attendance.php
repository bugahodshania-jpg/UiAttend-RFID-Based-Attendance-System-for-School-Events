<?php

declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Credentials: true');

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/attendance_config_compat.php';
require_once __DIR__ . '/../utils/attendance_scope.php';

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
if (!$sessionUser || ($sessionUser['role'] ?? '') !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Admin session required']);
    exit;
}

function liveAttendanceColumnExists(mysqli $conn, string $column): bool
{
    $escaped = $conn->real_escape_string($column);
    $result = $conn->query("SHOW COLUMNS FROM student_data LIKE '{$escaped}'");
    return $result && $result->num_rows > 0;
}

try {
    $conn = getDbConnection();
    $today = date('Y-m-d');
    $activeConfig = getActiveAttendanceConfigRow($conn);
    $records = [];
    $studentImageSelect = liveAttendanceColumnExists($conn, 'student_image') ? 'sd.student_image' : 'NULL AS student_image';
    $scope = attendanceScopeWhere($activeConfig['attendees'] ?? 'ALL', 'sd');
    $filters = [$today];
    $filterTypes = 's';
    $activeRecordSql = '';
    if ($activeConfig) {
        $activeRecordSql = ' AND a.event <=> ? AND a.organization_office <=> ? AND a.session = ? AND a.in_out = ?';
        $filters[] = (string) ($activeConfig['event'] ?? '');
        $filters[] = (string) ($activeConfig['organization_office'] ?? '');
        $filters[] = (string) ($activeConfig['session'] ?? '');
        $filters[] = (string) ($activeConfig['in_out'] ?? 'IN');
        $filterTypes .= 'ssss';
    }

    $stmt = $conn->prepare("
        SELECT
            a.id,
            a.student_id,
            a.rfid,
            a.event,
            a.organization_office,
            a.session,
            a.in_out,
            a.date,
            a.time,
            a.timestamp,
            a.status,
            a.status_out,
            sd.school_id,
            sd.first_name,
            sd.middle_name,
            sd.surname,
            sd.sex,
            sd.program,
            sd.year_level,
            sd.section,
            sd.profile_image,
            {$studentImageSelect}
        FROM attendance a
        INNER JOIN student_data sd ON sd.id = a.student_id
        WHERE a.date = ?
          {$activeRecordSql}
          AND {$scope['sql']}
        ORDER BY a.timestamp DESC, a.id DESC
        LIMIT 150
    ");
    bindAttendanceScopeValues($stmt, $filterTypes . $scope['types'], array_merge($filters, $scope['params']));
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $name = trim(($row['first_name'] ?? '') . ' ' . ($row['middle_name'] ?? '') . ' ' . ($row['surname'] ?? ''));
        $records[] = [
            'id' => (int) $row['id'],
            'student_id' => (int) $row['student_id'],
            'school_id' => $row['school_id'],
            'full_name' => $name !== '' ? $name : 'N/A',
            'rfid' => $row['rfid'],
            'sex' => $row['sex'],
            'program' => $row['program'],
            'year_level' => $row['year_level'],
            'section' => $row['section'],
            'profile_image' => $row['profile_image'],
            'student_image' => $row['student_image'] ?? null,
            'event' => $row['event'],
            'organization_office' => $row['organization_office'],
            'session' => $row['session'],
            'in_out' => $row['in_out'],
            'date' => $row['date'],
            'time' => $row['time'],
            'timestamp' => $row['timestamp'],
            'status' => $row['status'],
            'status_out' => $row['status_out'],
        ];
    }
    $stmt->close();

    echo json_encode([
        'success' => true,
        'data' => [
            'activeConfig' => $activeConfig ? array_merge($activeConfig, [
                'attendees' => attendanceScopeRaw($activeConfig['attendees'] ?? 'ALL'),
                'attendees_label' => attendanceScopeLabel($activeConfig['attendees'] ?? 'ALL'),
            ]) : null,
            'latest' => $records[0] ?? null,
            'records' => $records,
            'serverDate' => $today,
            'serverTime' => date('H:i:s'),
            'serverTimezone' => date_default_timezone_get(),
        ],
    ]);
} catch (Throwable $e) {
    error_log('live_attendance.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not load live attendance']);
}
