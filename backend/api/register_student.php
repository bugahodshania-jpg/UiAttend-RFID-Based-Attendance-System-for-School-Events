<?php
// backend/api/register_student.php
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

function studentImageColumnExists(mysqli $conn): bool
{
    $result = $conn->query("SHOW COLUMNS FROM student_data LIKE 'student_image'");
    return $result && $result->num_rows > 0;
}

try {
    // Get JSON input
    $json = file_get_contents('php://input');
    $data = json_decode($json, true);

    if (!$data) {
        throw new Exception('Invalid input data');
    }

    if (!studentImageColumnExists($conn)) {
        $conn->query("ALTER TABLE student_data ADD COLUMN student_image LONGTEXT DEFAULT NULL AFTER profile_image");
    }

    $hasStudentImage = studentImageColumnExists($conn);

    // Start transaction
    $conn->begin_transaction();

    // Check if username already exists
    $checkStmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $checkStmt->bind_param("s", $data['username']);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    
    if ($checkResult->num_rows > 0) {
        throw new Exception('Username already exists');
    }
    $checkStmt->close();

    // Check if email already exists
    $checkStmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $checkStmt->bind_param("s", $data['email']);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    
    if ($checkResult->num_rows > 0) {
        throw new Exception('Email already exists');
    }
    $checkStmt->close();

    // Check if RFID already exists
    $checkStmt = $conn->prepare("SELECT id FROM student_data WHERE rfid = ?");
    $checkStmt->bind_param("s", $data['rfid']);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    
    if ($checkResult->num_rows > 0) {
        throw new Exception('RFID already exists');
    }
    $checkStmt->close();

    // Check if School ID already exists
    $checkStmt = $conn->prepare("SELECT id FROM student_data WHERE school_id = ?");
    $checkStmt->bind_param("s", $data['school_id']);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();

    if ($checkResult->num_rows > 0) {
        throw new Exception('School ID already exists');
    }
    $checkStmt->close();

    // 1. Insert into users table
    $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
    
    $stmtUser = $conn->prepare("
        INSERT INTO users (username, email, password, role)
        VALUES (?, ?, ?, ?)
    ");
    
    $stmtUser->bind_param("ssss", 
        $data['username'], 
        $data['email'], 
        $hashedPassword, 
        $data['role']
    );
    
    if (!$stmtUser->execute()) {
        throw new Exception('Failed to create user: ' . $stmtUser->error);
    }
    
    $user_id = $conn->insert_id;
    $stmtUser->close();

    // 2. Insert into student_data table
    if ($hasStudentImage) {
        $stmtStudent = $conn->prepare("
            INSERT INTO student_data (
                user_id,
                first_name,
                middle_name,
                surname,
                name_ext,
                sex,
                birth_day,
                age,
                contact_no,
                street,
                barangay,
                city,
                province,
                postal_code,
                school_id,
                school_department,
                program,
                year_level,
                section,
                rfid,
                profile_image,
                student_image
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $studentImage = $data['student_image'] ?? null;
        $stmtStudent->bind_param(
            "issssssissssssssssssss",
            $user_id,
            $data['first_name'],
            $data['middle_name'],
            $data['surname'],
            $data['name_ext'],
            $data['sex'],
            $data['birth_day'],
            $data['age'],
            $data['contact_no'],
            $data['street'],
            $data['barangay'],
            $data['city'],
            $data['province'],
            $data['postal_code'],
            $data['school_id'],
            $data['school_department'],
            $data['program'],
            $data['year_level'],
            $data['section'],
            $data['rfid'],
            $data['profile_image'],
            $studentImage
        );
    } else {
        $stmtStudent = $conn->prepare("
            INSERT INTO student_data (
                user_id,
                first_name,
                middle_name,
                surname,
                name_ext,
                sex,
                birth_day,
                age,
                contact_no,
                street,
                barangay,
                city,
                province,
                postal_code,
                school_id,
                school_department,
                program,
                year_level,
                section,
                rfid,
                profile_image
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmtStudent->bind_param(
            "issssssisssssssssssss",
            $user_id,
            $data['first_name'],
            $data['middle_name'],
            $data['surname'],
            $data['name_ext'],
            $data['sex'],
            $data['birth_day'],
            $data['age'],
            $data['contact_no'],
            $data['street'],
            $data['barangay'],
            $data['city'],
            $data['province'],
            $data['postal_code'],
            $data['school_id'],
            $data['school_department'],
            $data['program'],
            $data['year_level'],
            $data['section'],
            $data['rfid'],
            $data['profile_image']
        );
    }
    
    if (!$stmtStudent->execute()) {
        throw new Exception('Failed to create student record: ' . $stmtStudent->error);
    }
    
    $student_id = $conn->insert_id;
    $stmtStudent->close();

    // Commit transaction
    $conn->commit();

    // Return success response
    echo json_encode([
        'success' => true,
        'message' => 'Student registered successfully',
        'data' => [
            'user_id' => $user_id,
            'student_id' => $student_id,
            'rfid' => $data['rfid']
        ]
    ]);

} catch (Exception $e) {
    // Rollback transaction on error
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
