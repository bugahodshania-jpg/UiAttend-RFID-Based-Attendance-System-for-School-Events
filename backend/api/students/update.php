<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/cors.php';

applyCorsHeaders('POST, PUT, OPTIONS');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $_SERVER['REQUEST_METHOD'] !== 'PUT') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$conn = getDbConnection();

try {
    $json = file_get_contents('php://input');
    $data = json_decode($json, true);

    if (!$data || empty($data['id'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Student ID is required']);
        exit;
    }

    $studentId = (int) $data['id'];

    // Verify student exists
    $checkStmt = $conn->prepare("SELECT id, rfid FROM student_data WHERE id = ?");
    $checkStmt->bind_param("i", $studentId);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();

    if ($checkResult->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Student not found']);
        exit;
    }

    $existing = $checkResult->fetch_assoc();
    $checkStmt->close();

    // Build update fields (only allowed fields: section, program, school_department, rfid, address)
    $updates = [];
    $params = [];
    $types = '';

    // Section
    if (isset($data['section'])) {
        $updates[] = 'section = ?';
        $params[] = $data['section'];
        $types .= 's';
    }

    // Program
    if (isset($data['program'])) {
        $updates[] = 'program = ?';
        $params[] = $data['program'];
        $types .= 's';
    }

    // College (school_department)
    if (isset($data['school_department'])) {
        $updates[] = 'school_department = ?';
        $params[] = $data['school_department'];
        $types .= 's';
    }

    // RFID
    if (isset($data['rfid'])) {
        $newRfid = trim($data['rfid']);

        // Check RFID uniqueness if changed
        if ($newRfid !== $existing['rfid'] && $newRfid !== '') {
            $rfidCheck = $conn->prepare("SELECT id FROM student_data WHERE rfid = ? AND id != ?");
            $rfidCheck->bind_param("si", $newRfid, $studentId);
            $rfidCheck->execute();
            if ($rfidCheck->get_result()->num_rows > 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'RFID already assigned to another student']);
                exit;
            }
            $rfidCheck->close();
        }

        $updates[] = 'rfid = ?';
        $params[] = $newRfid;
        $types .= 's';
    }

    // Contact number
    if (isset($data['contact_no'])) {
        $updates[] = 'contact_no = ?';
        $params[] = $data['contact_no'];
        $types .= 's';
    }

    // Address fields
    $addressFields = ['street', 'barangay', 'city', 'province', 'postal_code'];
    foreach ($addressFields as $field) {
        if (isset($data[$field])) {
            $updates[] = "$field = ?";
            $params[] = $data[$field];
            $types .= 's';
        }
    }

    // Student image
    if (isset($data['student_image'])) {
        $updates[] = 'student_image = ?';
        $params[] = $data['student_image'];
        $types .= 's';
    }

    // Password update
    $passwordUpdated = false;
    $newPassword = trim($data['new_password'] ?? '');

    if ($newPassword !== '') {
        if (strlen($newPassword) < 8) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters']);
            exit;
        }

        // Get user_id from student record
        $userStmt = $conn->prepare("SELECT user_id FROM student_data WHERE id = ?");
        $userStmt->bind_param("i", $studentId);
        $userStmt->execute();
        $userResult = $userStmt->get_result();
        $userRow = $userResult->fetch_assoc();
        $userStmt->close();

        if (!empty($userRow['user_id'])) {
            $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
            $pwdStmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $pwdStmt->bind_param("si", $hashed, $userRow['user_id']);
            $pwdStmt->execute();
            $passwordUpdated = $pwdStmt->affected_rows > 0;
            $pwdStmt->close();
        }
    }

    if (empty($updates) && !$passwordUpdated) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'No editable fields provided']);
        exit;
    }

    if (!empty($updates)) {
        // Append student ID as last param
        $params[] = $studentId;
        $types .= 'i';

        $sql = 'UPDATE student_data SET ' . implode(', ', $updates) . ' WHERE id = ?';
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
    }

    echo json_encode([
        'success' => true,
        'message' => $passwordUpdated ? 'Student and password updated successfully' : 'Student updated successfully',
    ]);
} catch (Throwable $e) {
    error_log('students/update: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not update student: ' . $e->getMessage()]);
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}
