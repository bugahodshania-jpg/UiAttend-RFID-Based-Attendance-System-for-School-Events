<?php

declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Credentials: true');

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/db.php';

applyCorsHeaders('POST, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed. Use POST.']);
    exit;
}

$sessionUser = $_SESSION['auth_user'] ?? null;
if (!$sessionUser || ($sessionUser['role'] ?? '') !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Admin authentication required.']);
    exit;
}

function postValue(array $data, string $key, int $max = 150): string
{
    $value = trim((string) ($data[$key] ?? ''));
    return substr($value, 0, $max);
}

try {
    $data = json_decode(file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($data)) {
        throw new InvalidArgumentException('Invalid request payload.');
    }

    $adminId = (int) $sessionUser['id'];
    $username = postValue($data, 'username', 50);
    $email = postValue($data, 'email', 100);

    if ($username === '' || $email === '') {
        throw new InvalidArgumentException('Username and email are required.');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new InvalidArgumentException('Enter a valid email address.');
    }

    $conn = getDbConnection();
    $conn->begin_transaction();

    $dupeStmt = $conn->prepare('SELECT id FROM users WHERE (username = ? OR email = ?) AND id <> ? LIMIT 1');
    $dupeStmt->bind_param('ssi', $username, $email, $adminId);
    $dupeStmt->execute();
    if ($dupeStmt->get_result()->num_rows > 0) {
        throw new InvalidArgumentException('Username or email is already used by another account.');
    }
    $dupeStmt->close();

    $userStmt = $conn->prepare('UPDATE users SET username = ?, email = ? WHERE id = ? AND role = "admin"');
    $userStmt->bind_param('ssi', $username, $email, $adminId);
    $userStmt->execute();
    $userStmt->close();

    $firstName = postValue($data, 'first_name', 50);
    $middleName = postValue($data, 'middle_name', 50);
    $surname = postValue($data, 'surname', 50);
    $nameExt = postValue($data, 'name_ext', 10);
    $contactNo = postValue($data, 'contact_no', 20);
    $street = postValue($data, 'street', 150);
    $barangay = postValue($data, 'barangay', 100);
    $city = postValue($data, 'city', 100);
    $province = postValue($data, 'province', 100);
    $postalCode = postValue($data, 'postal_code', 20);
    $department = postValue($data, 'department', 100);
    $position = postValue($data, 'position', 100);

    $existingStmt = $conn->prepare('SELECT id FROM admin_data WHERE user_id = ? LIMIT 1');
    $existingStmt->bind_param('i', $adminId);
    $existingStmt->execute();
    $existing = $existingStmt->get_result()->fetch_assoc();
    $existingStmt->close();

    if ($existing) {
        $adminDataId = (int) $existing['id'];
        $adminStmt = $conn->prepare('
            UPDATE admin_data
            SET first_name = ?, middle_name = ?, surname = ?, name_ext = ?, contact_no = ?, email = ?,
                street = ?, barangay = ?, city = ?, province = ?, postal_code = ?, department = ?, position = ?
            WHERE id = ?
        ');
        $adminStmt->bind_param(
            'sssssssssssssi',
            $firstName,
            $middleName,
            $surname,
            $nameExt,
            $contactNo,
            $email,
            $street,
            $barangay,
            $city,
            $province,
            $postalCode,
            $department,
            $position,
            $adminDataId
        );
        $adminStmt->execute();
        $adminStmt->close();
    } else {
        $adminStmt = $conn->prepare('
            INSERT INTO admin_data (
                user_id, first_name, middle_name, surname, name_ext, contact_no, email,
                street, barangay, city, province, postal_code, department, position
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $adminStmt->bind_param(
            'isssssssssssss',
            $adminId,
            $firstName,
            $middleName,
            $surname,
            $nameExt,
            $contactNo,
            $email,
            $street,
            $barangay,
            $city,
            $province,
            $postalCode,
            $department,
            $position
        );
        $adminStmt->execute();
        $adminStmt->close();
    }

    $conn->commit();

    $_SESSION['auth_user']['username'] = $username;
    $_SESSION['auth_user']['email'] = $email;

    echo json_encode([
        'success' => true,
        'message' => 'Admin details updated.',
        'user' => $_SESSION['auth_user'],
    ]);
} catch (JsonException $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid JSON payload.']);
} catch (InvalidArgumentException $e) {
    if (isset($conn)) {
        $conn->rollback();
    }
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} catch (Throwable $e) {
    if (isset($conn)) {
        $conn->rollback();
    }
    error_log('admin_update.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not update admin details.']);
}
