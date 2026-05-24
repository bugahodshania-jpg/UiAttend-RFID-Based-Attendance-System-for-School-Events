<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/attendance_config_compat.php';

applyCorsHeaders('POST, OPTIONS');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$conn = getDbConnection();

try {
    if (!attendanceConfigHasStatus($conn)) {
        http_response_code(409);
        echo json_encode([
            'success' => false,
            'message' => 'Event activation requires the attendance_config.status column. Run the activation migration first.',
        ]);
        exit;
    }

    $payload = json_decode(file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
    $id = (int) ($payload['id'] ?? 0);
    $action = trim((string) ($payload['action'] ?? ''));

    if ($id <= 0 || !in_array($action, ['activate', 'deactivate'], true)) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'A valid configuration and action are required']);
        exit;
    }

    $selectCols = 'id, event_date, status';
    if (!attendanceConfigHasEventDate($conn)) {
        $selectCols = 'id, status';
    }

    $stmt = $conn->prepare("SELECT {$selectCols} FROM attendance_config WHERE id = ? LIMIT 1");
    if ($stmt === false) {
        throw new RuntimeException('prepare failed');
    }
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $config = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$config) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Configuration was not found']);
        exit;
    }

    if (attendanceConfigHasEventDate($conn) && isset($config['event_date']) && (string) $config['event_date'] < date('Y-m-d')) {
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'Old configurations are history only and cannot be activated or ended']);
        exit;
    }

    $hasActivatedAt = attendanceConfigHasActivatedAt($conn);
    $hasEndedAt = attendanceConfigHasEndedAt($conn);

    $conn->begin_transaction();

    if ($action === 'activate') {
        $endActiveSql = "UPDATE attendance_config SET status = 'ended'";
        if ($hasEndedAt) {
            $endActiveSql .= ', ended_at = NOW()';
        }
        $endActiveSql .= " WHERE status = 'active' AND id <> ?";
        $endActiveStmt = $conn->prepare($endActiveSql);
        if ($endActiveStmt === false) {
            throw new RuntimeException('prepare failed');
        }
        $endActiveStmt->bind_param('i', $id);
        $endActiveStmt->execute();
        $endActiveStmt->close();

        $activateSql = "UPDATE attendance_config SET status = 'active'";
        if ($hasActivatedAt) {
            $activateSql .= ', activated_at = NOW()';
        }
        if ($hasEndedAt) {
            $activateSql .= ', ended_at = NULL';
        }
        $activateSql .= ' WHERE id = ?';
        $activateStmt = $conn->prepare($activateSql);
        if ($activateStmt === false) {
            throw new RuntimeException('prepare failed');
        }
        $activateStmt->bind_param('i', $id);
        $activateStmt->execute();
        $activateStmt->close();

        $message = 'Event activated';
    } else {
        $deactivateSql = "UPDATE attendance_config SET status = 'ended'";
        if ($hasEndedAt) {
            $deactivateSql .= ', ended_at = NOW()';
        }
        $deactivateSql .= " WHERE id = ? AND status = 'active'";
        $deactivateStmt = $conn->prepare($deactivateSql);
        if ($deactivateStmt === false) {
            throw new RuntimeException('prepare failed');
        }
        $deactivateStmt->bind_param('i', $id);
        $deactivateStmt->execute();
        $deactivateStmt->close();

        $message = 'Event ended';
    }

    $conn->commit();
    echo json_encode(['success' => true, 'message' => $message, 'id' => $id]);
} catch (JsonException $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid JSON']);
} catch (Throwable $e) {
    try {
        $conn->rollback();
    } catch (Throwable $rollbackError) {
        error_log('time_config_status rollback: ' . $rollbackError->getMessage());
    }
    error_log('time_config_status: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not update event status']);
}
