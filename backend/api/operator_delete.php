<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/cors.php';

applyCorsHeaders('POST, DELETE, OPTIONS');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

session_start();
$authUser = $_SESSION['auth_user'] ?? null;
if (!$authUser || $authUser['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}

$conn = getDbConnection();

try {
    $json = file_get_contents('php://input');
    $data = json_decode($json, true);
    $operatorId = isset($data['id']) ? (int)$data['id'] : 0;

    if ($operatorId <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid operator ID']);
        exit;
    }

    $checkStmt = $conn->prepare("SELECT user_id FROM operator_data WHERE id = ?");
    $checkStmt->bind_param("i", $operatorId);
    $checkStmt->execute();
    $result = $checkStmt->get_result();
    $operator = $result->fetch_assoc();
    $checkStmt->close();

    if (!$operator) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Operator not found']);
        exit;
    }

    $conn->begin_transaction();

    $delOp = $conn->prepare("DELETE FROM operator_data WHERE id = ?");
    $delOp->bind_param("i", $operatorId);
    $delOp->execute();
    $delOp->close();

    $delUser = $conn->prepare("DELETE FROM users WHERE id = ?");
    $delUser->bind_param("i", $operator['user_id']);
    $delUser->execute();
    $delUser->close();

    $conn->commit();

    echo json_encode(['success' => true, 'message' => 'Operator deleted successfully']);
} catch (Throwable $e) {
    $conn->rollback();
    error_log('operator_delete: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not delete operator']);
}
?>