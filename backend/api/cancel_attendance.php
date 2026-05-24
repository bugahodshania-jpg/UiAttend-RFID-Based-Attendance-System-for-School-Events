<?php

declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Credentials: true');

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/db.php';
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
if (($sessionUser['role'] ?? '') === 'operator') {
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

    $attendanceId = (int) ($payload['attendance_id'] ?? 0);
    if ($attendanceId <= 0) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Attendance record is required']);
        exit;
    }

    $conn = getDbConnection();
    $today = date('Y-m-d');

    if ($operator) {
        $organization = (string) ($operator['organization'] ?? '');
        $accessScope = (string) ($operator['access_scope'] ?? 'ALL');
        $scope = attendanceScopeWhere($accessScope, 'sd');

        $checkSql = "
            SELECT a.id
            FROM attendance a
            LEFT JOIN student_data sd ON sd.id = a.student_id
            WHERE a.id = ?
              AND a.`date` = ?
              AND a.organization_office = ?
              AND {$scope['sql']}
            LIMIT 1
        ";
        $checkStmt = $conn->prepare($checkSql);
        if ($checkStmt === false) {
            throw new RuntimeException('prepare failed');
        }
        $checkTypes = 'iss' . $scope['types'];
        $checkParams = array_merge([$attendanceId, $today, $organization], $scope['params']);
        bindAttendanceScopeValues($checkStmt, $checkTypes, $checkParams);
        $checkStmt->execute();
        $row = $checkStmt->get_result()->fetch_assoc();
        $checkStmt->close();

        if (!$row) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Attendance record was not found today']);
            exit;
        }

        $stmt = $conn->prepare('DELETE FROM attendance WHERE id = ? AND `date` = ? AND organization_office = ? LIMIT 1');
        if ($stmt === false) {
            throw new RuntimeException('prepare failed');
        }
        $stmt->bind_param('iss', $attendanceId, $today, $organization);
        $stmt->execute();
        $deleted = $stmt->affected_rows;
        $stmt->close();
    } else {
        $stmt = $conn->prepare('
            DELETE FROM attendance
            WHERE id = ? AND `date` = ?
            LIMIT 1
        ');
        $stmt->bind_param('is', $attendanceId, $today);
        $stmt->execute();
        $deleted = $stmt->affected_rows;
        $stmt->close();
    }

    if ($deleted <= 0) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Attendance record was not found today']);
        exit;
    }

    echo json_encode([
        'success' => true,
        'message' => 'Attendance record cancelled',
        'data' => [
            'attendance_id' => $attendanceId,
        ],
    ]);
} catch (Throwable $e) {
    error_log('cancel_attendance.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not cancel attendance record']);
}
