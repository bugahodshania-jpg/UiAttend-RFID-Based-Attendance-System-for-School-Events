<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/cors.php';

applyCorsHeaders('DELETE, OPTIONS');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid id']);
    exit;
}

$conn = getDbConnection();

try {
    $chk = $conn->prepare('SELECT COUNT(*) AS c FROM attendance_config');
    $chk->execute();
    $count = (int) $chk->get_result()->fetch_assoc()['c'];
    $chk->close();

    if ($count <= 1) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Cannot delete the last configuration']);
        exit;
    }

    $stmt = $conn->prepare('DELETE FROM attendance_config WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $affected = $stmt->affected_rows;
    $stmt->close();

    if ($affected === 0) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Configuration not found']);
        exit;
    }

    echo json_encode(['success' => true, 'message' => 'Deleted']);
} catch (Throwable $e) {
    error_log('time_config_delete: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not delete configuration']);
}
