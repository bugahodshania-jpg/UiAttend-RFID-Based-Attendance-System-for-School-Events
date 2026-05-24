<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

require_once __DIR__ . '/../config/db.php';

$conn = getDbConnection();

function ensureOperatorDataColumns(mysqli $conn): void {
    $needed = [
        'organization' => "ALTER TABLE operator_data ADD COLUMN organization VARCHAR(100) NOT NULL DEFAULT '' AFTER employee_id",
        'access_scope' => "ALTER TABLE operator_data ADD COLUMN access_scope VARCHAR(150) NOT NULL DEFAULT '' AFTER organization",
    ];
    $existing = [];
    $colResult = $conn->query("SHOW COLUMNS FROM operator_data");
    if ($colResult) {
        while ($row = $colResult->fetch_assoc()) {
            $existing[] = $row['Field'];
        }
    }
    foreach ($needed as $col => $alterSql) {
        if (!in_array($col, $existing)) {
            $conn->query($alterSql);
        }
    }
}

try {
    $json = file_get_contents('php://input');
    $data = json_decode($json, true);

    if (!$data) {
        throw new Exception('Invalid input data');
    }

    ensureOperatorDataColumns($conn);

    $conn->begin_transaction();

    $existingUserId = !empty($data['existing_user_id']) ? (int)$data['existing_user_id'] : null;

    if ($existingUserId) {
        $checkUser = $conn->prepare("SELECT id, role FROM users WHERE id = ?");
        $checkUser->bind_param("i", $existingUserId);
        $checkUser->execute();
        $userRow = $checkUser->get_result()->fetch_assoc();
        if (!$userRow) {
            throw new Exception('Linked user account not found.');
        }
        $checkUser->close();

        $opCheck = $conn->prepare("SELECT id FROM operator_data WHERE user_id = ?");
        $opCheck->bind_param("i", $existingUserId);
        $opCheck->execute();
        if ($opCheck->get_result()->num_rows > 0) {
            throw new Exception('This student already has an operator account.');
        }
        $opCheck->close();

        $user_id = $existingUserId;
    } else {
        $checkStmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $checkStmt->bind_param("s", $data['username']);
        $checkStmt->execute();
        if ($checkStmt->get_result()->num_rows > 0) {
            throw new Exception('Username already exists');
        }
        $checkStmt->close();

        if (!empty($data['email'])) {
            $checkStmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
            $checkStmt->bind_param("s", $data['email']);
            $checkStmt->execute();
            if ($checkStmt->get_result()->num_rows > 0) {
                throw new Exception('Email already exists');
            }
            $checkStmt->close();
        }

        $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);

        $stmtUser = $conn->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, 'operator')");
        $stmtUser->bind_param("sss", $data['username'], $data['email'], $hashedPassword);
        if (!$stmtUser->execute()) {
            throw new Exception('Failed to create user: ' . $stmtUser->error);
        }
        $user_id = $conn->insert_id;
        $stmtUser->close();
    }

    $stmtOperator = $conn->prepare("
        INSERT INTO operator_data (
            user_id, first_name, middle_name, surname, name_ext, sex, birth_day, age,
            contact_no, email, street, barangay, city, province, postal_code,
            employee_id, organization, access_scope, position,
            can_manage_attendance, can_view_reports, can_configure_time, profile_image, created_by_admin
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $firstName = $data['first_name'] ?? '';
    $middleName = $data['middle_name'] ?? null;
    $surname = $data['surname'] ?? '';
    $nameExt = $data['name_ext'] ?? null;
    $sex = $data['sex'] ?? '';
    $birthDay = !empty($data['birth_day']) ? $data['birth_day'] : null;
    $age = !empty($data['age']) ? (int)$data['age'] : null;
    $contactNo = $data['contact_no'] ?? '';
    $email = $data['email'] ?? '';
    $street = $data['street'] ?? '';
    $barangay = $data['barangay'] ?? '';
    $city = $data['city'] ?? '';
    $province = $data['province'] ?? '';
    $postalCode = $data['postal_code'] ?? '';
    $employeeId = $data['employee_id'] ?? '';
    $organization = $data['organization'] ?? '';
    $accessScope = $data['access_scope'] ?? '';
    $position = $data['position'] ?? null;
    $canManage = (int)($data['can_manage_attendance'] ?? 1);
    $canView = (int)($data['can_view_reports'] ?? 1);
    $canConfig = (int)($data['can_configure_time'] ?? 1);
    $profileImage = 'default_operator.png';
    $createdBy = !empty($data['created_by_admin']) ? (int)$data['created_by_admin'] : null;

    $stmtOperator->bind_param(
        "issssssisssssssssssiiisi",
        $user_id, $firstName, $middleName, $surname, $nameExt, $sex, $birthDay, $age,
        $contactNo, $email, $street, $barangay, $city, $province, $postalCode,
        $employeeId, $organization, $accessScope, $position,
        $canManage, $canView, $canConfig, $profileImage, $createdBy
    );

    if (!$stmtOperator->execute()) {
        throw new Exception('Failed to create operator record: ' . $stmtOperator->error);
    }

    $operatorId = $conn->insert_id;
    $stmtOperator->close();

    $conn->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Operator registered successfully',
        'data' => [
            'user_id' => $user_id,
            'operator_id' => $operatorId,
        ]
    ]);

} catch (Exception $e) {
    $conn->rollback();
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}
?>