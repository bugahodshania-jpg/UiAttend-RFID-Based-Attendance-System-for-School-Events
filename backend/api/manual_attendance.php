<?php

declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Credentials: true');

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/attendance_config_compat.php';
require_once __DIR__ . '/../utils/attendance_scope.php';

applyCorsHeaders('POST, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$sessionUser = $_SESSION['auth_user'] ?? null;
if (!$sessionUser || !in_array($sessionUser['role'] ?? '', ['admin', 'operator'], true)) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Admin or operator session required']);
    exit;
}

$operator = null;
if ($sessionUser['role'] === 'operator') {
    $operator = $sessionUser['operator'] ?? null;
    if (!$operator || empty($operator['organization'])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Operator has no organization assigned']);
        exit;
    }
}

try {
    $payload = json_decode(file_get_contents('php://input'), true);
    if (!is_array($payload)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid JSON payload']);
        exit;
    }

    $schoolId = trim((string) ($payload['school_id'] ?? ''));
    $reason = trim((string) ($payload['reason'] ?? ''));
    if ($schoolId === '') {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'School ID is required']);
        exit;
    }

    if ($reason === '') {
        $reason = 'Manual entry';
    }

    $conn = getDbConnection();

    if ($operator) {
        $todayDate = date('Y-m-d');
        $configStmt = $conn->prepare("SELECT * FROM attendance_config WHERE organization_office = ? AND status = 'active' AND event_date = ? LIMIT 1");
        $configStmt->bind_param('ss', $operator['organization'], $todayDate);
        $configStmt->execute();
        $config = $configStmt->get_result()->fetch_assoc();
        $configStmt->close();
    } else {
        $config = getActiveAttendanceConfigRow($conn);
    }

    if (!$config) {
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'No active attendance configuration for today']);
        exit;
    }

    if ($operator && !empty($operator['access_scope'])) {
        $scope = attendanceScopeWhere($operator['access_scope'], 'sd');
        $studentSql = "SELECT id, rfid, surname, program, school_department FROM student_data sd WHERE school_id = ? AND {$scope['sql']} LIMIT 1";
        $studentStmt = $conn->prepare($studentSql);
        $types = 's' . $scope['types'];
        $params = array_merge([$schoolId], $scope['params']);
        bindAttendanceScopeValues($studentStmt, $types, $params);
    } else {
        $studentStmt = $conn->prepare("SELECT id, rfid, surname, program, school_department FROM student_data WHERE school_id = ? LIMIT 1");
        $studentStmt->bind_param('s', $schoolId);
    }
    $studentStmt->execute();
    $student = $studentStmt->get_result()->fetch_assoc();
    $studentStmt->close();

    if (!$student) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'School ID was not found']);
        exit;
    }

    if (!studentMatchesAttendanceScope($student, $config['attendees'] ?? 'ALL')) {
        http_response_code(409);
        echo json_encode([
            'success' => false,
            'message' => 'This student is not included in the expected attendees for the active configuration',
            'attendees' => attendanceScopeLabel($config['attendees'] ?? 'ALL'),
        ]);
        exit;
    }

    $today = date('Y-m-d');
    $scanTime = date('H:i:s');

    $scanMinutes = attendanceTimeToMinutes($scanTime);
    $presentMinutes = attendanceTimeToMinutes((string) ($config['present_start'] ?? ''));
    if (($config['in_out'] ?? 'IN') !== 'OUT' && $scanMinutes !== null && $presentMinutes !== null) {
        $earlyGraceMinutes = 60;
        $earlyPresentStart = max(0, $presentMinutes - $earlyGraceMinutes);
        if ($scanMinutes < $earlyPresentStart) {
            http_response_code(409);
            echo json_encode([
                'success' => false,
                'message' => 'Too early to scan. Scanning opens 1 hour before Present time.',
            ]);
            exit;
        }
    }

    [$status, $statusOut] = attendanceStatusForScan($scanTime, $config);
    $studentId = (int) $student['id'];
    $rfid = (string) ($student['rfid'] ?? '');
    $surname = (string) ($student['surname'] ?? '');
    $event = (string) ($config['event'] ?? '');
    $organization = (string) ($config['organization_office'] ?? '');
    $session = (string) ($config['session'] ?? 'Morning');
    $inOut = (string) ($config['in_out'] ?? 'IN');

    $dupStmt = $conn->prepare("
        SELECT id
        FROM attendance
        WHERE student_id = ?
          AND date = ?
          AND session = ?
          AND event <=> ?
          AND organization_office <=> ?
          AND in_out = ?
        LIMIT 1
    ");
    $dupStmt->bind_param('isssss', $studentId, $today, $session, $event, $organization, $inOut);
    $dupStmt->execute();
    $existing = $dupStmt->get_result()->fetch_assoc();
    $dupStmt->close();

    if ($existing) {
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'Attendance already exists for this student and active configuration']);
        exit;
    }

    $insertStmt = $conn->prepare("
        INSERT INTO attendance (
            student_id, rfid, surname, event, organization_office, session, in_out,
            date, time, status, status_out
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $insertStmt->bind_param(
        'issssssssss',
        $studentId,
        $rfid,
        $surname,
        $event,
        $organization,
        $session,
        $inOut,
        $today,
        $scanTime,
        $status,
        $statusOut
    );
    $insertStmt->execute();
    $newId = $conn->insert_id;
    $insertStmt->close();

    echo json_encode([
        'success' => true,
        'message' => 'Manual attendance recorded',
        'data' => [
            'id' => $newId,
            'student_id' => $studentId,
            'school_id' => $schoolId,
            'time' => $scanTime,
            'date' => $today,
            'status' => $status,
            'status_out' => $statusOut,
            'config' => $config,
        ],
    ]);
} catch (Throwable $e) {
    error_log('manual_attendance.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not record manual attendance']);
}
