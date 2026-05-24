<?php

declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Credentials: true');
require_once __DIR__ . '/../../config/cors.php';
applyCorsHeaders('GET, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed. Use GET.',
    ]);
    exit;
}

$user = $_SESSION['auth_user'] ?? null;

if (!$user) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Not authenticated.',
    ]);
    exit;
}

$conn = getDbConnection();

if ($user['role'] === 'operator' && empty($user['operator'])) {
    $stmt = $conn->prepare('SELECT * FROM operator_data WHERE user_id = ? LIMIT 1');
    $stmt->bind_param('i', $user['id']);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res && $res->num_rows > 0) {
        $user['operator'] = $res->fetch_assoc();
    }
    $stmt->close();
}

if ($user['role'] === 'user') {
    $stmt = $conn->prepare('SELECT * FROM student_data WHERE user_id = ? LIMIT 1');
    $stmt->bind_param('i', $user['id']);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res && $res->num_rows > 0) {
        $user['student'] = $res->fetch_assoc();
    }
    $stmt->close();
}

$conn->close();

http_response_code(200);
echo json_encode([
    'success' => true,
    'user' => $user,
]);
