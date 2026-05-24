<?php

declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Credentials: true');

require_once __DIR__ . '/../../config/cors.php';
require_once __DIR__ . '/../../config/db.php';

applyCorsHeaders('POST, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

$sessionUser = $_SESSION['auth_user'] ?? null;
if (!$sessionUser || ($sessionUser['role'] ?? '') !== 'operator') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Operator authentication required.']);
    exit;
}

try {
    $data = json_decode(file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($data)) {
        throw new InvalidArgumentException('Invalid request payload.');
    }

    $operator = $sessionUser['operator'] ?? [];
    $operatorId = (int) ($operator['id'] ?? 0);

    if ($operatorId <= 0) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Operator record not found.']);
        exit;
    }

    $conn = getDbConnection();

    $updates = [];
    $params = [];
    $types = '';

    $editableFields = [
        'email' => 's',
        'contact_no' => 's',
        'position' => 's',
    ];

    foreach ($editableFields as $field => $type) {
        if (isset($data[$field])) {
            $updates[] = "$field = ?";
            $params[] = $data[$field];
            $types .= $type;
        }
    }

    if (!empty($updates)) {
        $params[] = $operatorId;
        $types .= 'i';
        $sql = 'UPDATE operator_data SET ' . implode(', ', $updates) . ' WHERE id = ?';
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $stmt->close();
    }

    echo json_encode(['success' => true, 'message' => 'Profile updated successfully.']);
} catch (JsonException $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid JSON payload.']);
} catch (InvalidArgumentException $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} catch (Throwable $e) {
    error_log('operator/update_profile.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not update profile.']);
}
