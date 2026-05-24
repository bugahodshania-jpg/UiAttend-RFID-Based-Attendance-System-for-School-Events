<?php

declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Credentials: true');

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../utils/concerns.php';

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
if (!$sessionUser || !in_array(($sessionUser['role'] ?? ''), ['admin', 'user'], true)) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Session required']);
    exit;
}

try {
    $conn = getDbConnection();
    ensureConcernTables($conn);

    $role = (string) $sessionUser['role'];
    if ($role === 'admin') {
        $countResult = $conn->query("
            SELECT
                COUNT(*) AS total,
                SUM(status = 'Pending') AS pending,
                SUM(status = 'Replied') AS replied
            FROM student_concerns
            WHERE admin_hidden = 0
        ");
        $counts = $countResult->fetch_assoc() ?: ['total' => 0, 'pending' => 0, 'replied' => 0];

        $latest = $conn->query("
            SELECT sc.id, sc.subject, sc.created_at, sd.first_name, sd.surname, sd.school_id
            FROM student_concerns sc
            INNER JOIN student_data sd ON sc.student_id = sd.id
            WHERE sc.status = 'Pending'
              AND sc.admin_hidden = 0
            ORDER BY sc.created_at DESC, sc.id DESC
            LIMIT 1
        ")->fetch_assoc();

        $pending = (int) ($counts['pending'] ?? 0);
        $message = $pending > 0
            ? $pending . ' pending concern' . ($pending === 1 ? '' : 's') . ' need admin reply.'
            : 'No pending student concerns.';

        if ($latest) {
            $studentName = trim((string) (($latest['first_name'] ?? '') . ' ' . ($latest['surname'] ?? '')));
            $message .= ' Latest: ' . concernTicketId((int) $latest['id']) . ' from ' . ($studentName ?: ($latest['school_id'] ?? 'student')) . '.';
        }

        echo json_encode([
            'success' => true,
            'count' => $pending,
            'notifications' => $pending > 0 ? [[
                'id' => 'student-concerns-summary',
                'type' => 'warning',
                'title' => 'Student concerns',
                'message' => $message,
                'created_at' => $latest['created_at'] ?? date('Y-m-d H:i:s'),
                'count' => $pending,
            ]] : [],
            'summary' => [
                'total' => (int) ($counts['total'] ?? 0),
                'pending' => $pending,
                'replied' => (int) ($counts['replied'] ?? 0),
            ],
        ]);
        exit;
    }

    $studentId = (int) ($sessionUser['student']['id'] ?? 0);
    if ($studentId <= 0) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Student profile was not found']);
        exit;
    }

    $stmt = $conn->prepare("
        SELECT
            COUNT(*) AS total,
            SUM(status = 'Pending') AS pending,
            SUM(status = 'Replied') AS replied
        FROM student_concerns
        WHERE student_id = ?
    ");
    $stmt->bind_param('i', $studentId);
    $stmt->execute();
    $counts = $stmt->get_result()->fetch_assoc() ?: ['total' => 0, 'pending' => 0, 'replied' => 0];
    $stmt->close();

    $latestStmt = $conn->prepare("
        SELECT id, subject, status, reply, updated_at
        FROM student_concerns
        WHERE student_id = ?
        ORDER BY updated_at DESC, id DESC
        LIMIT 1
    ");
    $latestStmt->bind_param('i', $studentId);
    $latestStmt->execute();
    $latest = $latestStmt->get_result()->fetch_assoc();
    $latestStmt->close();

    $total = (int) ($counts['total'] ?? 0);
    $pending = (int) ($counts['pending'] ?? 0);
    $replied = (int) ($counts['replied'] ?? 0);
    $message = $total > 0
        ? $total . ' submitted concern' . ($total === 1 ? '' : 's') . ': ' . $pending . ' pending, ' . $replied . ' replied.'
        : 'You have no submitted concerns yet.';

    if ($latest) {
        $message .= ' Latest: ' . concernTicketId((int) $latest['id']) . ' is ' . strtolower((string) $latest['status']) . '.';
    }

    echo json_encode([
        'success' => true,
        'count' => $total,
        'notifications' => $total > 0 ? [[
            'id' => 'my-concerns-summary',
            'type' => $replied > 0 ? 'info' : 'warning',
            'title' => 'My concerns',
            'message' => $message,
            'created_at' => $latest['updated_at'] ?? date('Y-m-d H:i:s'),
            'count' => $total,
        ]] : [],
        'summary' => [
            'total' => $total,
            'pending' => $pending,
            'replied' => $replied,
        ],
    ]);
} catch (Throwable $e) {
    error_log('concern_notifications.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not load concern notifications']);
}
