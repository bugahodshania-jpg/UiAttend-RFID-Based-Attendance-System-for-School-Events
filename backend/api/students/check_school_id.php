<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/cors.php';

applyCorsHeaders('GET, OPTIONS');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$schoolId = trim((string) ($_GET['school_id'] ?? ''));

if (!preg_match('/^\d{4}-\d{4}$/', $schoolId)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'School ID must follow xxxx-xxxx.',
    ]);
    exit;
}

$conn = getDbConnection();

try {
    $stmt = $conn->prepare('SELECT id FROM student_data WHERE school_id = ? LIMIT 1');
    $stmt->bind_param('s', $schoolId);
    $stmt->execute();
    $result = $stmt->get_result();
    $exists = $result->num_rows > 0;
    $stmt->close();

    echo json_encode([
        'success' => true,
        'exists' => $exists,
        'message' => $exists ? 'School ID already exists.' : 'School ID is available.',
    ]);
} catch (Throwable $e) {
    error_log('check_school_id: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not check School ID']);
} finally {
    $conn->close();
}
