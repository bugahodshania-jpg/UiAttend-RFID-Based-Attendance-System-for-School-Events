<?php
// Member lists and guest attendance. CLI only; needs an isolated copy of the database:
//   php tests/organization_clone.php uiattend_org_test_members
//   php tests/organization_members.php
// Everything runs in the copy, never in the real database.
if (PHP_SAPI !== 'cli') exit;
putenv('UIATTEND_DB_NAME=uiattend_org_test_members');
session_save_path(sys_get_temp_dir());
session_start();
require __DIR__ . '/../server/db.php';
require_once __DIR__ . '/../server/live_attendance.php';

$failed = 0;
function check($ok, $label) {
    global $failed;
    if (!$ok) $failed++;
    echo ($ok ? 'PASS ' : 'FAIL ') . $label . "\n";
}
function one($sql) {
    global $connect;
    $res = mysqli_query($connect, $sql);
    if (!$res) { echo 'SQL error: ' . mysqli_error($connect) . "\n"; return null; }
    return mysqli_fetch_row($res)[0] ?? null;
}
if (one('SELECT DATABASE()') !== 'uiattend_org_test_members') exit("Not the test database.\n");

ensureAttendanceAdminScopes($connect);
ensureAttendanceRecordsTable($connect);
check(strpos(one("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'attendance_organizations' AND COLUMN_NAME = 'scope_type'"), "'members'") !== false, 'existing table accepts the members scope');
mysqli_query($connect, "DELETE FROM attendance_organizations WHERE name IN ('Test Music Club')");
mysqli_query($connect, "INSERT INTO attendance_organizations (name, scope_type, scope_value) VALUES ('Test Music Club', 'members', '')");
$club = (int)mysqli_insert_id($connect);

// Three active students and one staff Admin.
$students = array_values(array_filter(attendanceAssignableAdminUsers($connect), function ($u) { return $u['role'] === 'User'; }));
$staff = array_values(array_filter(attendanceAssignableAdminUsers($connect), function ($u) { return $u['role'] === 'Admin'; }));
[$member, $outsider, $officer] = $students;

// Adding by ID
$text = $member['public_user_id'] . "\n 9999-9999, " . $staff[0]['public_user_id'];
$r = attendanceAddOrganizationMembersByIds($connect, $club, $text, 1);
check($r['ok'] && $r['added'] === 1 && count($r['not_found']) === 2, 'adds students by ID; unknown IDs and non-students are reported');
$r = attendanceAddOrganizationMembersByIds($connect, $club, $member['public_user_id'], 1);
check($r['added'] === 0 && $r['already'] === 1, 'adding twice changes nothing');
check(!attendanceAddOrganizationMembersByIds($connect, $club, ' , ', 1)['ok'], 'empty list is refused');
$college = (int)one("SELECT id FROM attendance_organizations WHERE scope_type = 'college' LIMIT 1");
check(!attendanceAddOrganizationMembersByIds($connect, $college, $member['public_user_id'], 1)['ok'], 'college organizations have no member list');

// Admins of a members-only organization
check(!empty(attendanceAssignOrganizationAdmin($connect, $club, $officer['id'], 1)['ok']), 'a student can be made admin');
check((int)one("SELECT COUNT(*) FROM attendance_organization_members WHERE organization_id = $club AND user_id = {$officer['id']}") === 1, 'and joins the member list');
check(!attendanceRemoveOrganizationMember($connect, $club, $officer['id'])['ok'], 'an admin cannot be removed from the list');
check(!empty(attendanceAssignOrganizationAdmin($connect, $club, $staff[0]['id'], 1)['ok']), 'a staff Admin can be assigned');
check((int)one("SELECT COUNT(*) FROM attendance_organization_members WHERE organization_id = $club AND user_id = {$staff[0]['id']}") === 0, 'and is not listed as a member');

// Guests
$asStudent = function ($u) use ($connect) { return liveAttendanceFindStudent($connect, $u['public_user_id']); };
check(!attendanceStudentIsGuest($connect, $asStudent($member), 'test music club'), 'member is not a guest');
check(attendanceStudentIsGuest($connect, $asStudent($outsider), 'Test Music Club'), 'non-member is a guest');
check(!attendanceStudentIsGuest($connect, $asStudent($outsider), 'USG (not registered)'), 'unregistered organization has no guests');
$bsit = ['id' => 0, 'college' => 'CEIT', 'program' => 'BS Information Technology'];
$cba = ['id' => 0, 'college' => 'CBA', 'program' => ''];
$lsg = one("SELECT name FROM attendance_organizations WHERE scope_type = 'college' AND scope_value = 'CEIT' LIMIT 1");
check(!attendanceStudentIsGuest($connect, $bsit, $lsg), 'CEIT student is not a guest at a CEIT event');
check(attendanceStudentIsGuest($connect, $cba, $lsg), 'CBA student is a guest at a CEIT event');

// Taps
$event = ['id' => 0, 'event_name' => 'Test Concert', 'organization_name' => 'Test Music Club', 'event_date' => date('Y-m-d'), 'session' => 'Morning',
    'attendance_type' => 'IN', 'time_start' => '00:00:00', 'time_late' => '23:58:00', 'time_absent' => '23:59:00'];
foreach ([[$member, false, 'member'], [$outsider, true, 'non-member']] as [$u, $guest, $label]) {
    $r = saveAttendanceRecordPunch($connect, $asStudent($u), $event, date('Y-m-d H:i:s'), '');
    check(!empty($r['ok']) && $r['is_guest'] === $guest && (bool)$r['record']['is_guest'] === $guest, "tap by $label is saved with guest = " . var_export($guest, true));
}
attendanceAddOrganizationMember($connect, $club, $outsider['id'], 1);
$r = saveAttendanceRecordPunch($connect, $asStudent($outsider), ['attendance_type' => 'OUT'] + $event, date('Y-m-d H:i:s'), '');
check(!empty($r['ok']) && $r['is_guest'] === true, 'joining later does not rewrite the guest mark');
check(!empty(attendanceRemoveOrganizationMember($connect, $club, $outsider['id'])['ok']), 'a member can be removed');

// What the organization's admin can see and change
$_SESSION['auth_role'] = 'Admin';
$_SESSION['auth_user_id'] = (int)$staff[0]['id'];
$_SESSION['attendance_active_org_id'] = $club;
check(attendanceAdminUserInScope($connect, $member['id']), 'admin manages members');
check(!attendanceAdminUserInScope($connect, $outsider['id']), 'admin cannot manage a guest\'s account');
check(count(listAttendanceRecords($connect)) === 2, 'admin sees attendance of members and guests');
check(count(attendanceAdminScopedRecordIds($connect)) === 2, 'guest records can be reviewed');
check(count(array_filter(liveAttendanceRecentRows($connect), function ($x) { return $x['is_guest']; })) === 1, 'live attendance marks the guest');
$_SESSION['attendance_active_org_id'] = $college;

mysqli_query($connect, "DELETE FROM attendance_records WHERE organization_name = 'Test Music Club'");
check(!empty(attendanceDeleteOrganization($connect, $club)['ok']) && (int)one("SELECT COUNT(*) FROM attendance_organization_members WHERE organization_id = $club") === 0, 'deleting the organization clears its list');
echo $failed ? "$failed failed\n" : "All passed\n";
exit($failed ? 1 : 0);
