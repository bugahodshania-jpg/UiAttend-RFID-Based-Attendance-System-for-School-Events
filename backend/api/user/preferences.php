<?php
declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Credentials: true');

require_once __DIR__ . '/../../config/cors.php';
require_once __DIR__ . '/../../config/db.php';

applyCorsHeaders('GET, POST, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

$sessionUser = $_SESSION['auth_user'] ?? null;
if (!$sessionUser || ($sessionUser['role'] ?? '') !== 'user') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'User session required']);
    exit;
}

$userId = (int) $sessionUser['id'];
$conn = getDbConnection();

$conn->query("
    CREATE TABLE IF NOT EXISTS user_preferences (
        user_id INT PRIMARY KEY,
        attendance_alerts TINYINT(1) DEFAULT 1,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )
");

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $conn->prepare("SELECT attendance_alerts FROM user_preferences WHERE user_id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    echo json_encode([
        'success' => true,
        'data' => [
            'attendance_alerts' => $row ? (bool) $row['attendance_alerts'] : true,
        ],
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$payload = json_decode(file_get_contents('php://input'), true);
$alerts = !empty($payload['attendance_alerts']) ? 1 : 0;

$stmt = $conn->prepare("INSERT INTO user_preferences (user_id, attendance_alerts) VALUES (?, ?) ON DUPLICATE KEY UPDATE attendance_alerts = ?");
$stmt->bind_param("iii", $userId, $alerts, $alerts);
$stmt->execute();
$stmt->close();

echo json_encode(['success' => true, 'message' => 'Preference saved']);
?>