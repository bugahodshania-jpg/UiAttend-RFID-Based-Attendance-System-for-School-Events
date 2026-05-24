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

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid student ID']);
    exit;
}

$conn = getDbConnection();

try {
    $stmt = $conn->prepare("
        SELECT
            sd.id,
            sd.user_id,
            sd.first_name,
            sd.middle_name,
            sd.surname,
            sd.name_ext,
            sd.sex,
            sd.birth_day,
            sd.age,
            sd.contact_no,
            sd.street,
            sd.barangay,
            sd.city,
            sd.province,
            sd.postal_code,
            sd.school_id,
            sd.school_department,
            sd.program,
            sd.year_level,
            sd.section,
            sd.rfid,
            sd.profile_image,
            sd.student_image,
            u.email,
            u.username
        FROM student_data sd
        LEFT JOIN users u ON sd.user_id = u.id
        WHERE sd.id = ?
    ");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Student not found']);
        exit;
    }

    $row = $result->fetch_assoc();

    $fullName = trim(
        ($row['first_name'] ?? '') . ' ' .
        ($row['middle_name'] ?? '') . ' ' .
        ($row['surname'] ?? '')
    );

    echo json_encode([
        'success' => true,
        'data' => [
            'id' => (int) $row['id'],
            'user_id' => $row['user_id'] ? (int) $row['user_id'] : null,
            'firstName' => $row['first_name'] ?? '',
            'middleName' => $row['middle_name'] ?? '',
            'surname' => $row['surname'] ?? '',
            'nameExt' => $row['name_ext'] ?? '',
            'fullName' => $fullName,
            'sex' => $row['sex'] ?? '',
            'birthDay' => $row['birth_day'] ?? '',
            'age' => $row['age'] ?? '',
            'contactNo' => $row['contact_no'] ?? '',
            'street' => $row['street'] ?? '',
            'barangay' => $row['barangay'] ?? '',
            'city' => $row['city'] ?? '',
            'province' => $row['province'] ?? '',
            'postalCode' => $row['postal_code'] ?? '',
            'schoolId' => $row['school_id'] ?? '',
            'schoolDepartment' => $row['school_department'] ?? '',
            'program' => $row['program'] ?? '',
            'yearLevel' => $row['year_level'] ?? '',
            'section' => $row['section'] ?? '',
            'rfid' => $row['rfid'] ?? '',
            'profileImage' => $row['profile_image'] ?? '',
            'studentImage' => $row['student_image'] ?? '',
            'email' => $row['email'] ?? '',
            'username' => $row['username'] ?? '',
        ]
    ]);
} catch (Throwable $e) {
    error_log('students/read: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not load student']);
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}
