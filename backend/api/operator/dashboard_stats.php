<?php
declare(strict_types=1);

session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/attendance_config_compat.php';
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
$organization = $operator['organization'] ?? '';
$accessScope = $operator['access_scope'] ?? 'ALL';

if (!$organization) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'No organization assigned']);
    exit;
}

$conn = getDbConnection();

try {
    $todayDate = date('Y-m-d');
    $scope = attendanceScopeWhere($accessScope, 'sd');

    $totalStudentsQuery = "SELECT COUNT(*) as count FROM student_data sd WHERE {$scope['sql']}";
    $totalStudentsStmt = $conn->prepare($totalStudentsQuery);
    if ($scope['types'] !== '') {
        bindAttendanceScopeValues($totalStudentsStmt, $scope['types'], $scope['params']);
    }
    $totalStudentsStmt->execute();
    $totalStudents = (int)($totalStudentsStmt->get_result()->fetch_assoc()['count'] ?? 0);
    $totalStudentsStmt->close();

    $activeConfigStmt = $conn->prepare("
        SELECT * FROM attendance_config
        WHERE organization_office = ? AND status = 'active' AND event_date = ?
        LIMIT 1
    ");
    $activeConfigStmt->bind_param('ss', $organization, $todayDate);
    $activeConfigStmt->execute();
    $activeConfig = $activeConfigStmt->get_result()->fetch_assoc() ?: null;
    $activeConfigStmt->close();

    $todayAttendanceRecords = [];
    $presentToday = 0;
    $lateToday = 0;
    $absentToday = 0;

    if ($activeConfig) {
        $sessionName = $activeConfig['session'];
        $eventName = $activeConfig['event'];

        $recordsSql = "
            SELECT MAX(a.id) AS id, a.student_id, MAX(a.rfid) AS rfid, MAX(a.surname) AS surname,
                a.event, a.organization_office, a.session, a.date,
                MIN(CASE WHEN a.in_out = 'IN' THEN a.time END) AS time_in,
                MAX(CASE WHEN a.in_out = 'OUT' THEN a.time END) AS time_out,
                COALESCE(SUBSTRING_INDEX(GROUP_CONCAT(CASE WHEN a.in_out = 'IN' THEN a.status END ORDER BY a.time ASC, a.id ASC SEPARATOR ','), ',', 1), SUBSTRING_INDEX(GROUP_CONCAT(a.status ORDER BY a.time ASC, a.id ASC SEPARATOR ','), ',', 1)) AS status,
                COALESCE(SUBSTRING_INDEX(GROUP_CONCAT(CASE WHEN a.in_out = 'OUT' THEN a.status_out END ORDER BY a.time DESC, a.id DESC SEPARATOR ','), ',', 1), 'No Timeout') AS status_out,
                sd.first_name, sd.middle_name, sd.surname AS student_surname, sd.school_id, sd.program, sd.year_level, sd.section
            FROM attendance a
            INNER JOIN student_data sd ON a.student_id = sd.id
            WHERE a.date = ? AND a.session = ? AND a.event = ? AND a.organization_office = ? AND {$scope['sql']}
            GROUP BY a.student_id, a.date, a.event, a.organization_office, a.session, sd.first_name, sd.middle_name, sd.surname, sd.school_id, sd.program, sd.year_level, sd.section
            ORDER BY GREATEST(COALESCE(MIN(CASE WHEN a.in_out = 'IN' THEN a.time END), '00:00:00'), COALESCE(MAX(CASE WHEN a.in_out = 'OUT' THEN a.time END), '00:00:00')) DESC, MAX(a.id) DESC
            LIMIT 500
        ";
        $stmt = $conn->prepare($recordsSql);
        $types = 'ssss' . $scope['types'];
        $params = array_merge([$todayDate, $sessionName, $eventName, $organization], $scope['params']);
        bindAttendanceScopeValues($stmt, $types, $params);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $todayAttendanceRecords[] = [
                'id' => $row['id'], 'rfid' => $row['rfid'],
                'name' => trim($row['first_name'] . ' ' . $row['middle_name'] . ' ' . $row['student_surname']),
                'school_id' => $row['school_id'], 'program' => $row['program'],
                'year_level' => $row['year_level'], 'section' => $row['section'],
                'event' => $row['event'], 'organization_office' => $row['organization_office'],
                'session' => $row['session'], 'time_in' => $row['time_in'], 'time_out' => $row['time_out'],
                'status' => $row['status'], 'status_out' => $row['status_out'],
            ];
        }
        $stmt->close();

        $countStmt = $conn->prepare("
            SELECT LOWER(TRIM(a.status)) AS status_key, COUNT(*) AS cnt
            FROM attendance a INNER JOIN student_data sd ON sd.id = a.student_id
            WHERE a.date = ? AND a.session = ? AND a.event = ? AND a.in_out = 'IN' AND a.organization_office = ? AND {$scope['sql']}
            AND LOWER(TRIM(a.status)) IN ('present','late','absent')
            GROUP BY LOWER(TRIM(a.status))
        ");
        $types2 = 'ssss' . $scope['types'];
        $params2 = array_merge([$todayDate, $sessionName, $eventName, $organization], $scope['params']);
        bindAttendanceScopeValues($countStmt, $types2, $params2);
        $countStmt->execute();
        $countRes = $countStmt->get_result();
        while ($row = $countRes->fetch_assoc()) {
            if ($row['status_key'] === 'present') $presentToday = (int)$row['cnt'];
            if ($row['status_key'] === 'late') $lateToday = (int)$row['cnt'];
            if ($row['status_key'] === 'absent') $absentToday = (int)$row['cnt'];
        }
        $countStmt->close();
    }

    $absentToday = $absentToday ?: max(0, $totalStudents - $presentToday - $lateToday);
    $attendanceRate = $totalStudents > 0 ? round(($presentToday + $lateToday) / $totalStudents * 100, 1) : 0;

    $response = [
        'totalUsers' => 0,
        'totalStudents' => $totalStudents,
        'expectedAttendees' => $totalStudents,
        'todayAttendance' => $presentToday + $lateToday,
        'presentToday' => $presentToday,
        'absentToday' => $absentToday,
        'attendanceRate' => $attendanceRate,
        'attendanceChange' => 0,
        'growthRate' => 0,
        'todayAttendanceRecords' => $todayAttendanceRecords,
        'activeSchedule' => $activeConfig ? [
            'id' => (int)$activeConfig['id'],
            'present_start' => $activeConfig['present_start'],
            'late_start' => $activeConfig['late_start'],
            'absent_start' => $activeConfig['absent_start'],
            'event' => $activeConfig['event'],
            'organization_office' => $activeConfig['organization_office'],
            'session' => $activeConfig['session'],
            'in_out' => $activeConfig['in_out'],
            'attendees' => $activeConfig['attendees'] ?? 'ALL',
            'event_date' => $activeConfig['event_date'],
            'status' => $activeConfig['status'],
        ] : null,
        'serverDate' => $todayDate,
        'serverTime' => date('H:i'),
        'serverTimezone' => date_default_timezone_get(),
        'lateToday' => $lateToday,
        'currentSessionAttendance' => [
            'session' => $activeConfig['session'] ?? null,
            'present' => $presentToday,
            'late' => $lateToday,
            'presentPlusLate' => $presentToday + $lateToday,
            'absent' => $absentToday,
            'attendanceRate' => $attendanceRate,
            'expected' => $totalStudents,
        ],
        'sessionSummaries' => [],
        'currentSessionSummary' => ['session' => $activeConfig['session'] ?? null, 'total' => $totalStudents, 'statuses' => [], 'timeout' => []],
        'attendanceSummary' => [],
        'genderTotals' => ['male' => 0, 'female' => 0],
    ];

    echo json_encode(['success' => true, 'data' => $response]);

} catch (Throwable $e) {
    error_log('operator dashboard_stats: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
?>