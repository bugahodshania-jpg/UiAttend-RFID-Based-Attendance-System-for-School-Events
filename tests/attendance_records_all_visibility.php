<?php
// Temporary tables keep this check separate from live attendance data.
session_set_save_handler(
    function () { return true; },
    function () { return true; },
    function () { return ''; },
    function () { return true; },
    function () { return true; },
    function () { return true; }
);
session_start();
mysqli_report(MYSQLI_REPORT_OFF);
$db = @mysqli_connect(
    getenv('UIATTEND_DB_HOST') ?: '127.0.0.1',
    getenv('UIATTEND_DB_USER') ?: 'root',
    getenv('UIATTEND_DB_PASSWORD') ?: '',
    getenv('UIATTEND_DB_NAME') ?: 'uiattend_event_db',
    (int)(getenv('UIATTEND_DB_PORT') ?: 3308)
);
if (!$db) {
    fwrite(STDERR, "Local MySQL is unavailable.\n");
    exit(2);
}

require_once __DIR__ . '/../server/attendance_records.php';

function checkAttendanceVisibility($condition, $message) {
    if (!$condition) throw new RuntimeException($message);
}

try {
    checkAttendanceVisibility(mysqli_query($db, "CREATE TEMPORARY TABLE users (
        id INT PRIMARY KEY, first_name VARCHAR(40), middle_name VARCHAR(40), last_name VARCHAR(40),
        extension_name VARCHAR(40), role VARCHAR(20), approval_status VARCHAR(20)
    )"), 'Could not create test users.');
    checkAttendanceVisibility(mysqli_query($db, "CREATE TEMPORARY TABLE user_school_info (
        user_id INT PRIMARY KEY, rfid_uid VARCHAR(32), program VARCHAR(80), college VARCHAR(80)
    )"), 'Could not create test school info.');
    checkAttendanceVisibility(mysqli_query($db, "CREATE TEMPORARY TABLE attendance_admin_scopes (
        user_id INT PRIMARY KEY, organization_name VARCHAR(150), scope_type VARCHAR(20), scope_value VARCHAR(80)
    )"), 'Could not create test Admin scope.');
    checkAttendanceVisibility(mysqli_query($db, "CREATE TEMPORARY TABLE attendance_records (
        id INT PRIMARY KEY, parent_event_id INT NULL, user_id INT, public_user_id VARCHAR(20),
        rfid_uid VARCHAR(32), event_name VARCHAR(150), organization_name VARCHAR(150),
        event_date DATE, session VARCHAR(20), sign_in_event_id INT NULL, sign_in_at DATETIME NULL,
        sign_in_status ENUM('On Time','Late','Absent','Not Register') NULL,
        sign_out_event_id INT NULL, sign_out_at DATETIME NULL,
        sign_out_status ENUM('On Time','Late','Absent','Not Register') NULL
    )"), 'Could not create test attendance records.');

    checkAttendanceVisibility(mysqli_query($db, "INSERT INTO users VALUES
        (11, 'Own', NULL, 'Student', NULL, 'Student', 'Approved'),
        (12, 'Other', NULL, 'Student', NULL, 'Student', 'Approved'),
        (13, 'Unapproved', NULL, 'Student', NULL, 'Student', 'Pending')"), 'Could not insert test users.');
    checkAttendanceVisibility(mysqli_query($db, "INSERT INTO user_school_info VALUES
        (11, 'RFID11', 'Program A', 'College A'),
        (12, 'RFID12', 'Program B', 'College B'),
        (13, 'RFID13', 'Program A', 'College A')"), 'Could not insert test school info.');
    checkAttendanceVisibility(mysqli_query($db, "INSERT INTO attendance_admin_scopes VALUES
        (99, 'Organization A', 'all', '')"), 'Could not insert test scope.');
    checkAttendanceVisibility(mysqli_query($db, "INSERT INTO attendance_records
        (id, user_id, public_user_id, rfid_uid, event_name, organization_name, event_date, session, sign_in_status)
        VALUES
        (1, 11, 'S11', 'RFID11', 'Event A', 'Organization A', '2026-10-25', 'Morning', 'On Time'),
        (2, 12, 'S12', 'RFID12', 'Event B', 'Organization B', '2026-10-25', 'Morning', 'Late'),
        (3, 0, '', 'UNKNOWN', 'Event A', 'Organization A', '2026-10-25', 'Morning', 'Not Register'),
        (4, 13, 'S13', 'RFID13', 'Event A', 'Organization A', '2026-10-25', 'Morning', 'On Time')"), 'Could not insert test records.');

    $_SESSION['auth_role'] = 'Admin';
    $_SESSION['auth_user_id'] = 99;
    checkAttendanceVisibility(count(listAttendanceRecords($db)) === 1, 'Scoped lookup changed unexpectedly.');
    $allRecords = listAttendanceRecords($db, true);
    checkAttendanceVisibility(count($allRecords) === 4, 'Admin listing omitted attendance records.');
    $requestable = attendanceAdminScopedRecordIds($db);
    checkAttendanceVisibility(array_keys($requestable) === [1], 'Deletion requests were offered for out-of-scope records.');

    $_SESSION['auth_role'] = 'SuperAdmin';
    checkAttendanceVisibility(count(listAttendanceRecords($db, true)) === 4, 'Super Admin listing omitted attendance records.');
    echo "Attendance record visibility checks passed.\n";
} finally {
    mysqli_close($db);
}
