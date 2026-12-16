<?php
// Expected attendees of an event: every active, approved student that the event's
// organization covers (all students, one college, one program, or its member list),
// with what they have recorded so far in the event's session.
require_once __DIR__ . '/attendance_events.php';
require_once __DIR__ . '/attendance_records.php';
require_once __DIR__ . '/user_school_info.php';
require_once __DIR__ . '/attendance_admin_scope.php';

// One approved event the signed-in admin may open (an org admin only sees their own
// organization's events), or null.
function expectedAttendeesEvent($connect, $eventId) {
    $eventId = (int)$eventId;
    if (!$connect || $eventId <= 0) {
        return null;
    }
    $row = null;
    $sql = "SELECT id, event_name, organization_name, event_date, session, attendance_type,
                   time_start, time_late, time_absent
            FROM attendance_events
            WHERE id = ? AND status = 'Approved'
            LIMIT 1";
    if ($stmt = mysqli_prepare($connect, $sql)) {
        mysqli_stmt_bind_param($stmt, 'i', $eventId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $row = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);
    }
    if (!$row) {
        return null;
    }
    $allowed = attendanceAdminFilterEventRows($connect, [$row]);
    return $allowed[0] ?? null;
}

// The registered organization behind an event, or null when its name is not registered.
function expectedAttendeesOrganization($connect, $organizationName) {
    ensureAttendanceAdminScopes($connect);
    $org = null;
    $organizationName = trim((string)$organizationName);
    if ($stmt = mysqli_prepare($connect, "SELECT id, name, scope_type, scope_value FROM attendance_organizations WHERE LOWER(name) = LOWER(?) LIMIT 1")) {
        mysqli_stmt_bind_param($stmt, 's', $organizationName);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $org = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);
    }
    return $org ?: null;
}

// Returns:
//   organization  the registered organization row, or null
//   scope_label   e.g. "LSG · CEIT — College of Engineering and Information Technology"
//   students      expected students, each with its record for this session (if any)
//   guests        students outside the scope who recorded attendance in this session
//                 (same shape as students, record always set)
function expectedAttendeesList($connect, array $event) {
    $result = ['organization' => null, 'scope_label' => '', 'students' => [], 'guests' => []];
    if (!$connect) {
        return $result;
    }
    ensureUserSchoolInfoTable($connect);
    ensureAttendanceRecordsTable($connect);

    $org = expectedAttendeesOrganization($connect, $event['organization_name'] ?? '');
    $result['organization'] = $org;
    if ($org) {
        $result['scope_label'] = attendanceAdminScopeLabel([
            'organization_name' => $org['name'],
            'scope_type' => $org['scope_type'],
            'scope_value' => $org['scope_value'],
        ]);
    }
    // An unregistered organization has no known scope, so every student is expected
    // (the same rule that marks nobody a guest at its events).
    $scopeSql = $org
        ? attendanceScopeSchoolSql($connect, (string)$org['scope_type'], (string)$org['scope_value'], 's', 'u.id', (int)$org['id'])
        : '';

    $sql = "SELECT u.id, u.user_id AS public_user_id, u.first_name, u.middle_name, u.last_name, u.extension_name,
                   s.rfid_uid, s.college, s.program, s.year_level
            FROM users u
            LEFT JOIN user_school_info s ON s.user_id = u.id
            WHERE u.role = 'User' AND u.approval_status = 'Approved' AND u.is_active = 1 AND u.is_blocked = 0"
            . $scopeSql . "
            ORDER BY u.last_name ASC, u.first_name ASC, u.id ASC";
    $students = [];
    $res = mysqli_query($connect, $sql);
    while ($res && $row = mysqli_fetch_assoc($res)) {
        $row['record'] = null;
        $students[(int)$row['id']] = $row;
    }

    // This session's records: one row per student, holding both sign-in and sign-out.
    // Guests' names and school info come along, since they are not in $students.
    $recSql = "SELECT r.user_id, r.sign_in_at, r.sign_in_status, r.sign_out_at, r.sign_out_status,
                      u.user_id AS public_user_id, u.first_name, u.middle_name, u.last_name, u.extension_name,
                      COALESCE(NULLIF(s.rfid_uid, ''), r.rfid_uid) AS rfid_uid, s.college, s.program, s.year_level
               FROM attendance_records r
               JOIN users u ON u.id = r.user_id
               LEFT JOIN user_school_info s ON s.user_id = r.user_id
               WHERE LOWER(r.event_name) = LOWER(?) AND LOWER(r.organization_name) = LOWER(?)
                 AND r.event_date = ? AND r.session = ? AND r.user_id > 0
               ORDER BY u.last_name ASC, u.first_name ASC";
    if ($stmt = mysqli_prepare($connect, $recSql)) {
        $name = (string)($event['event_name'] ?? '');
        $orgName = (string)($event['organization_name'] ?? '');
        $date = (string)($event['event_date'] ?? '');
        $session = (string)($event['session'] ?? '');
        mysqli_stmt_bind_param($stmt, 'ssss', $name, $orgName, $date, $session);
        mysqli_stmt_execute($stmt);
        $recRes = mysqli_stmt_get_result($stmt);
        $guests = [];
        while ($recRes && $rec = mysqli_fetch_assoc($recRes)) {
            $uid = (int)$rec['user_id'];
            if (isset($students[$uid])) {
                $students[$uid]['record'] = $rec;
            } elseif (!isset($guests[$uid])) {
                $guest = $rec;
                $guest['id'] = $uid;
                $guest['record'] = $rec;
                $guests[$uid] = $guest;
            }
        }
        $result['guests'] = array_values($guests);
        mysqli_stmt_close($stmt);
    }

    $result['students'] = array_values($students);
    return $result;
}
