<?php
// run this to chrome: http://localhost:8000/backend/api/test_create_student_user.php

require_once __DIR__ . '/../config/db.php';

$conn = getDbConnection();

try {

    echo "✅ Database connected successfully!<br><br>";

    // =========================
    // 1. CREATE USER
    // =========================
    $username = "shania.bugahod";
    $email = "shania.bugahod@csucc.edu.ph";
    $password = password_hash("Sh@ni@bug@hod1016", PASSWORD_DEFAULT);
    $role = "user";

    $stmtUser = $conn->prepare("
        INSERT INTO users (username, email, password, role)
        VALUES (?, ?, ?, ?)
    ");

    $stmtUser->bind_param("ssss", $username, $email, $password, $role);
    $stmtUser->execute();

    $user_id = $conn->insert_id;

    echo "👤 User created with ID: $user_id<br>";

    // =========================
    // 2. CREATE STUDENT DATA
    // =========================
    $first_name = "Shania";
    $middle_name = "Gultiano";
    $surname = "Bugahod";
    $name_ext = null;

    $sex = "Female";
    $birth_day = "2002-01-30";
    $age = 21;

    $contact_no = "09514618653";

    $street = "Purok 4";
    $barangay = "Barangay Tolosa";
    $city = "Cabadbran City";
    $province = "Agusan Del Norte";
    $postal_code = "8605";

    $school_id = "2023-0471";
    $school_department = "College of Engineering and Information Technology";
    $program = "Bachelor of Science in Information Technology";
    $year_level = "3rd Year";
    $section = "C";

    $rfid = "7854hf85";
    $profile_image = "default.png";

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
        )
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
    ");

    $stmtStudent->bind_param(
        "issssssiissssssssssss",
        $user_id,
        $first_name,
        $middle_name,
        $surname,
        $name_ext,
        $sex,
        $birth_day,
        $age,
        $contact_no,
        $street,
        $barangay,
        $city,
        $province,
        $postal_code,
        $school_id,
        $school_department,
        $program,
        $year_level,
        $section,
        $rfid,
        $profile_image
    );

    $stmtStudent->execute();

    $student_id = $conn->insert_id;

    echo "🎓 Student created with ID: $student_id<br><br>";

    echo "✅ TEST SUCCESSFUL!<br>";
    echo "User ID: $user_id<br>";
    echo "Student ID: $student_id<br>";
    echo "RFID: $rfid<br>";

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}