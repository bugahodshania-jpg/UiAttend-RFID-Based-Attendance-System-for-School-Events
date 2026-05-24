<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/cors.php';
require_once __DIR__ . '/../../config/attendance_config_compat.php';
require_once __DIR__ . '/../../utils/attendance_scope.php';

applyCorsHeaders('POST, OPTIONS');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $payload = json_decode(file_get_contents('php://input'), true);
    if (!is_array($payload)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid JSON payload']);
        exit;
    }

    $rfid = trim((string) ($payload['rfid'] ?? $payload['uid'] ?? ''));
    if ($rfid === '') {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'RFID UID is required']);
        exit;
    }

    $conn = getDbConnection();
    $config = getActiveAttendanceConfigRow($conn);
    if (!$config) {
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'No active attendance configuration']);
        exit;
    }

    $studentStmt = $conn->prepare("
        SELECT id, school_id, rfid, surname, first_name, middle_name, program, school_department
        FROM student_data
        WHERE rfid = ?
        LIMIT 1
    ");
    if ($studentStmt === false) {
        throw new RuntimeException('prepare failed');
    }
    $studentStmt->bind_param('s', $rfid);
    $studentStmt->execute();
    $student = $studentStmt->get_result()->fetch_assoc();
    $studentStmt->close();

    if (!$student) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'RFID was not registered to a student']);
        exit;
    }

    if (!studentMatchesAttendanceScope($student, $config['attendees'] ?? 'ALL')) {
        http_response_code(409);
        echo json_encode([
            'success' => false,
            'message' => 'Student is not included in the active configuration attendees',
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
    if ($dupStmt === false) {
        throw new RuntimeException('prepare failed');
    }
    $dupStmt->bind_param('isssss', $studentId, $today, $session, $event, $organization, $inOut);
    $dupStmt->execute();
    $existing = $dupStmt->get_result()->fetch_assoc();
    $dupStmt->close();

    if ($existing) {
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'Attendance already exists for this student and active configuration']);
        exit;
    }

    $surname = (string) ($student['surname'] ?? '');
    $insertStmt = $conn->prepare("
        INSERT INTO attendance (
            student_id, rfid, surname, event, organization_office, session, in_out,
            date, time, status, status_out
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    if ($insertStmt === false) {
        throw new RuntimeException('prepare failed');
    }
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
    $newId = (int) $conn->insert_id;
    $insertStmt->close();

    echo json_encode([
        'success' => true,
        'message' => 'Attendance recorded using the active configuration',
        'data' => [
            'id' => $newId,
            'student_id' => $studentId,
            'school_id' => $student['school_id'] ?? null,
            'rfid' => $rfid,
            'date' => $today,
            'time' => $scanTime,
            'session' => $session,
            'in_out' => $inOut,
            'status' => $status,
            'status_out' => $statusOut,
            'config' => $config,
        ],
    ]);
} catch (Throwable $e) {
    error_log('attendance/scan.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not record attendance scan']);
}
