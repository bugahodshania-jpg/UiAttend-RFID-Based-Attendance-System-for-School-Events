<?php
declare(strict_types=1);

session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/cors.php';

applyCorsHeaders('GET, OPTIONS');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$authUser = $_SESSION['auth_user'] ?? null;
if (!$authUser || ($authUser['role'] !== 'operator' && empty($authUser['operator']))) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}

$operator = $authUser['operator'] ?? null;
$organization = $operator['organization'] ?? '';

$conn = getDbConnection();

try {
    $todayDate = date('Y-m-d');

    $orgCountStmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM attendance_config WHERE organization_office = ?");
    $orgCountStmt->bind_param('s', $organization);
    $orgCountStmt->execute();
    $orgConfigs = (int)$orgCountStmt->get_result()->fetch_assoc()['cnt'];
    $orgCountStmt->close();

    $activeStmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM attendance_config WHERE organization_office = ? AND status = 'active'");
    $activeStmt->bind_param('s', $organization);
    $activeStmt->execute();
    $activeConfigs = (int)$activeStmt->get_result()->fetch_assoc()['cnt'];
    $activeStmt->close();

    $todayStmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM attendance WHERE organization_office = ? AND date = ?");
    $todayStmt->bind_param('ss', $organization, $todayDate);
    $todayStmt->execute();
    $todayAttendance = (int)$todayStmt->get_result()->fetch_assoc()['cnt'];
    $todayStmt->close();

    $profileImage = $operator['profile_image'] ?? 'default_operator.png';
    $profileImageUrl = '';
    if ($profileImage && $profileImage !== 'default_operator.png') {
        $profileImageUrl = $profileImage;
    }

    echo json_encode([
        'success' => true,
        'data' => [
            'system' => ['backend_url' => '', 'timezone' => 'Asia/Manila', 'server_time' => date('Y-m-d H:i:s'), 'database' => 'MySQL'],
            'organization' => ['name' => $organization, 'total_configs' => $orgConfigs, 'active_configs' => $activeConfigs, 'today_attendance' => $todayAttendance],
            'operator' => [
                'username' => $authUser['username'] ?? '',
                'email' => $operator['email'] ?? '',
                'first_name' => $operator['first_name'] ?? '',
                'middle_name' => $operator['middle_name'] ?? '',
                'surname' => $operator['surname'] ?? '',
                'name_ext' => $operator['name_ext'] ?? '',
                'sex' => $operator['sex'] ?? '',
                'birth_day' => $operator['birth_day'] ?? '',
                'age' => $operator['age'] ?? '',
                'contact_no' => $operator['contact_no'] ?? '',
                'employee_id' => $operator['employee_id'] ?? '',
                'organization' => $operator['organization'] ?? '',
                'access_scope' => $operator['access_scope'] ?? '',
                'position' => $operator['position'] ?? '',
                'can_manage_attendance' => (bool)($operator['can_manage_attendance'] ?? true),
                'can_view_reports' => (bool)($operator['can_view_reports'] ?? true),
                'can_configure_time' => (bool)($operator['can_configure_time'] ?? true),
                'profile_image' => $profileImageUrl,
                'created_at' => $operator['created_at'] ?? '',
            ],
            'notifications' => [],
        ],
    ]);
} catch (Throwable $e) {
    error_log('operator settings: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
?>