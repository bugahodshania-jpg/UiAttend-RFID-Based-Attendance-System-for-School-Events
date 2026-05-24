<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/cors.php';

applyCorsHeaders('POST, OPTIONS');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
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

    if (!$data || empty($data['id'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Operator ID is required']);
        exit;
    }

    $operatorId = (int)$data['id'];

    $checkStmt = $conn->prepare("SELECT id FROM operator_data WHERE id = ?");
    $checkStmt->bind_param("i", $operatorId);
    $checkStmt->execute();
    if ($checkStmt->get_result()->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Operator not found']);
        exit;
    }
    $checkStmt->close();

    $updates = [];
    $params = [];
    $types = '';

    $editableFields = [
        'organization' => 's',
        'access_scope' => 's',
        'position' => 's',
        'employee_id' => 's',
        'contact_no' => 's',
        'can_manage_attendance' => 'i',
        'can_view_reports' => 'i',
        'can_configure_time' => 'i',
    ];

    foreach ($editableFields as $field => $type) {
        if (isset($data[$field])) {
            $updates[] = "$field = ?";
            $params[] = $type === 'i' ? (int)$data[$field] : $data[$field];
            $types .= $type;
        }
    }

    if (empty($updates)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'No editable fields provided']);
        exit;
    }

    $params[] = $operatorId;
    $types .= 'i';

    $sql = 'UPDATE operator_data SET ' . implode(', ', $updates) . ' WHERE id = ?';
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();

    if (!empty($data['username'])) {
        $username = trim((string) $data['username']);
        $userStmt = $conn->prepare("UPDATE users SET username = ? WHERE id = (SELECT user_id FROM operator_data WHERE id = ?)");
        $userStmt->bind_param('si', $username, $operatorId);
        $userStmt->execute();
        $userStmt->close();
    }

    if (!empty($data['password'])) {
        $password = trim((string) $data['password']);
        if (strlen($password) >= 8) {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $userStmt = $conn->prepare("UPDATE users SET password = ? WHERE id = (SELECT user_id FROM operator_data WHERE id = ?)");
            $userStmt->bind_param('si', $hashed, $operatorId);
            $userStmt->execute();
            $userStmt->close();
        }
    }

    echo json_encode(['success' => true, 'message' => 'Operator updated successfully']);
} catch (Throwable $e) {
    error_log('operator_update: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not update operator']);
}
?>