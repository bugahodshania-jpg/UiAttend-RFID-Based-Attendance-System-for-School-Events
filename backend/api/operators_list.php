<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/cors.php';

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

$conn = getDbConnection();

try {
    $sql = "
        SELECT
            od.id,
            od.user_id,
            od.first_name,
            od.middle_name,
            od.surname,
            od.name_ext,
            od.sex,
            od.birth_day,
            od.age,
            od.contact_no,
            od.email,
            od.employee_id,
            od.organization,
            od.access_scope,
            od.position,
            od.can_manage_attendance,
            od.can_view_reports,
            od.can_configure_time,
            od.profile_image,
            od.created_at,
            od.updated_at,
            u.username,
            u.email AS user_email,
            u.created_at AS account_created_at
        FROM operator_data od
        INNER JOIN users u ON od.user_id = u.id
        ORDER BY od.surname ASC, od.first_name ASC
    ";

    $result = $conn->query($sql);
    $rows = [];

    while ($row = $result->fetch_assoc()) {
        $first = trim((string) ($row['first_name'] ?? ''));
        $mid = trim((string) ($row['middle_name'] ?? ''));
        $sur = trim((string) ($row['surname'] ?? ''));
        $ext = trim((string) ($row['name_ext'] ?? ''));
        $name = trim("$first $mid $sur $ext");

        $rows[] = [
            'id' => (int) $row['id'],
            'userId' => (int) $row['user_id'],
            'name' => $name !== '' ? $name : 'N/A',
            'firstName' => $row['first_name'] ?? '',
            'middleName' => $row['middle_name'] ?? '',
            'surname' => $row['surname'] ?? '',
            'nameExt' => $row['name_ext'] ?? '',
            'sex' => $row['sex'] ?? '',
            'birthDay' => $row['birth_day'] ?? '',
            'age' => $row['age'] ?? '',
            'contactNo' => $row['contact_no'] ?? '',
            'email' => !empty($row['email']) ? $row['email'] : ($row['user_email'] ?? ''),
            'employeeId' => $row['employee_id'] ?? '',
            'organization' => $row['organization'] ?? '',
            'accessScope' => $row['access_scope'] ?? '',
            'position' => $row['position'] ?? '',
            'canManageAttendance' => (bool) $row['can_manage_attendance'],
            'canViewReports' => (bool) $row['can_view_reports'],
            'canConfigureTime' => (bool) $row['can_configure_time'],
            'username' => $row['username'] ?? '',
            'createdAt' => $row['created_at'] ?? '',
            'updatedAt' => $row['updated_at'] ?? '',
            'accountCreatedAt' => $row['account_created_at'] ?? '',
        ];
    }

    echo json_encode(['success' => true, 'data' => $rows]);
} catch (Throwable $e) {
    error_log('operators_list: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not load operators']);
}
?>