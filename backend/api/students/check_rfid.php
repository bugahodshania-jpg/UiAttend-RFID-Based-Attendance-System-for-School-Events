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

$rfid = trim((string) ($_GET['rfid'] ?? ''));

if ($rfid === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'RFID UID is required.']);
    exit;
}

$conn = getDbConnection();

try {
    $stmt = $conn->prepare('SELECT id FROM student_data WHERE rfid = ? LIMIT 1');
    $stmt->bind_param('s', $rfid);
    $stmt->execute();
    $result = $stmt->get_result();
    $exists = $result->num_rows > 0;
    $stmt->close();

    echo json_encode([
        'success' => true,
        'exists' => $exists,
        'message' => $exists ? 'RFID UID already exists.' : 'RFID UID is available.',
    ]);
} catch (Throwable $e) {
    error_log('check_rfid: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not check RFID UID']);
} finally {
    $conn->close();
}
