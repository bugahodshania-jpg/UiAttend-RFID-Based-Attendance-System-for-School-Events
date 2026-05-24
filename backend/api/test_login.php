<?php
// Run this in browser:
// http://localhost:8000/backend/api/test_login.php

require_once __DIR__ . '/../config/db.php';

$conn = getDbConnection();

try {

    echo "✅ Database connected successfully!<br><br>";

    // =========================
    // TEST CREDENTIALS
    // =========================
    $input_username = "jeth.taguran"; // change if needed
    $input_password = "jeth.taguran1016"; // plain password

    echo "🔐 Attempting login...<br>";
    echo "Username: $input_username<br><br>";

    // =========================
    // 1. FIND USER
    // =========================
    $stmt = $conn->prepare("
        SELECT id, username, email, password, role
        FROM users
        WHERE username = ?
    ");

    $stmt->bind_param("s", $input_username);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        throw new Exception("User not found");
    }

    $user = $result->fetch_assoc();

    echo "👤 User found!<br>";
    echo "User ID: " . $user['id'] . "<br>";
    echo "Email: " . $user['email'] . "<br>";
    echo "Role: " . $user['role'] . "<br><br>";

    // =========================
    // 2. VERIFY PASSWORD
    // =========================
    if (!password_verify($input_password, $user['password'])) {
        throw new Exception("Invalid password");
    }

    echo "🔑 Password verified successfully!<br><br>";

    // =========================
    // 3. ROLE-BASED ACCESS
    // =========================
    if ($user['role'] === 'admin') {

        echo "🛠 ROLE: ADMIN<br>";
        echo "➡ Access: Full system control<br>";
        echo "➡ Redirect target: /admin/dashboard<br><br>";

    } elseif ($user['role'] === 'user') {

        echo "👤 ROLE: USER<br>";
        echo "➡ Access: Student dashboard<br>";
        echo "➡ Redirect target: /user/dashboard<br><br>";

    } else {

        echo "⚠️ Unknown role detected<br>";
        echo "➡ Access limited<br><br>";
    }

    // =========================
    // 4. GET STUDENT DATA (ONLY FOR USER)
    // =========================
    if ($user['role'] === 'user') {

        $stmtStudent = $conn->prepare("
            SELECT *
            FROM student_data
            WHERE user_id = ?
        ");

        $stmtStudent->bind_param("i", $user['id']);
        $stmtStudent->execute();

        $studentResult = $stmtStudent->get_result();

        if ($studentResult->num_rows === 0) {
            echo "⚠️ No student data found for this user<br>";
        } else {
            $student = $studentResult->fetch_assoc();

            echo "🎓 Student Data Found!<br>";
            echo "Name: " . $student['first_name'] . " " . $student['surname'] . "<br>";
            echo "RFID: " . $student['rfid'] . "<br>";
            echo "Program: " . $student['program'] . "<br>";
            echo "Year: " . $student['year_level'] . "<br><br>";
        }
    }

    echo "✅ LOGIN TEST SUCCESSFUL!<br>";

} catch (Exception $e) {
    echo "❌ LOGIN FAILED: " . $e->getMessage();
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}