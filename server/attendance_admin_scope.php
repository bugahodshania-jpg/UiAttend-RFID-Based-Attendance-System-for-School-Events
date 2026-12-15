<?php
require_once __DIR__ . '/delete_request_evidence.php';

// Organizations exist on their own (attendance_organizations) and own the student scope.
// Admins are linked separately (attendance_organization_admins), keyed by the pair
// (user_id, organization_id): an organization can have many admins and an admin can be
// assigned to several organizations, but never twice to the same one.
//
// Isolation: an Admin works inside ONE organization at a time (the "active" organization,
// kept in the session and re-checked against this table on every request). Every scope
// helper below filters to that organization only. An Admin with no assignment gets a
// "denied" scope and sees nothing (fail closed).
//
// Students who are organization admins keep the User role. They sign in as students and
// switch into "admin mode" for one of their organizations after confirming their password
// (server/switch_role.php). While in admin mode the session acts as role Admin for that
// organization only; see attendanceEffectiveRole().
// Events and attendance records still refer to an organization by its name.
//
// Student scope: 'all', 'college', 'program', or 'members'. A 'members' organization
// (religious, music, interest clubs) covers only the students on its own list,
// attendance_organization_members, whatever their college. Only the Super Admin edits that
// list: an organization's admins can edit and block the students it covers, so letting
// them add members would give them control over any student's account.
function ensureAttendanceAdminScopes($connect) {
    static $done = false;
    if (!$connect || $done) {
        return;
    }
    $done = true;
    @mysqli_query(
        $connect,
        "CREATE TABLE IF NOT EXISTS attendance_organizations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            scope_type ENUM('all','college','program','members') NOT NULL DEFAULT 'all',
            scope_value VARCHAR(80) NOT NULL DEFAULT '',
            created_by INT NOT NULL DEFAULT 0,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_attendance_org_name (name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
    @mysqli_query(
        $connect,
        "CREATE TABLE IF NOT EXISTS attendance_organization_admins (
            user_id INT NOT NULL,
            organization_id INT NOT NULL,
            previous_role VARCHAR(30) NOT NULL DEFAULT 'User',
            assigned_by INT NOT NULL DEFAULT 0,
            assigned_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (user_id, organization_id),
            INDEX idx_attendance_org_admin_org (organization_id),
            CONSTRAINT fk_attendance_org_admin_org FOREIGN KEY (organization_id) REFERENCES attendance_organizations (id) ON DELETE CASCADE,
            CONSTRAINT fk_attendance_org_admin_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
    @mysqli_query(
        $connect,
        "CREATE TABLE IF NOT EXISTS attendance_organization_members (
            organization_id INT NOT NULL,
            user_id INT NOT NULL,
            added_by INT NOT NULL DEFAULT 0,
            added_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (organization_id, user_id),
            INDEX idx_attendance_org_member_user (user_id),
            CONSTRAINT fk_attendance_org_member_org FOREIGN KEY (organization_id) REFERENCES attendance_organizations (id) ON DELETE CASCADE,
            CONSTRAINT fk_attendance_org_member_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
    attendanceUpgradeOrganizationScopeTypes($connect);
    attendanceUpgradeOrganizationAdminKey($connect);
    attendanceMigrateLegacyAdminScopes($connect);
}

// Tables created before member lists existed only allow all/college/program.
function attendanceUpgradeOrganizationScopeTypes($connect) {
    $res = @mysqli_query($connect, "SHOW COLUMNS FROM attendance_organizations LIKE 'scope_type'");
    $row = $res ? mysqli_fetch_assoc($res) : null;
    if ($res) mysqli_free_result($res);
    if ($row && strpos((string)$row['Type'], "'members'") === false
        && !@mysqli_query($connect, "ALTER TABLE attendance_organizations MODIFY scope_type ENUM('all','college','program','members') NOT NULL DEFAULT 'all'")) {
        error_log('UiAttend: could not add the members scope type: ' . mysqli_error($connect));
    }
}

// Tables created before multi-organization support used user_id alone as the primary
// key (one organization per admin). Widen it to (user_id, organization_id) in place;
// the existing rows already satisfy the new key.
function attendanceUpgradeOrganizationAdminKey($connect) {
    $res = @mysqli_query($connect, "SHOW KEYS FROM attendance_organization_admins WHERE Key_name = 'PRIMARY'");
    $columns = $res ? mysqli_num_rows($res) : 0;
    if ($res) mysqli_free_result($res);
    if ($columns === 1 && !@mysqli_query($connect, "ALTER TABLE attendance_organization_admins DROP PRIMARY KEY, ADD PRIMARY KEY (user_id, organization_id)")) {
        error_log('UiAttend: could not widen attendance_organization_admins primary key: ' . mysqli_error($connect));
    }
}

// One-time move from the old one-row-per-admin table. The old table is renamed
// (kept as a backup), so this never runs again and removed admins never come back.
function attendanceMigrateLegacyAdminScopes($connect) {
    $old = @mysqli_query($connect, "SHOW TABLES LIKE 'attendance_admin_scopes'");
    $exists = $old && mysqli_num_rows($old) > 0;
    if ($old) mysqli_free_result($old);
    if (!$exists) {
        return;
    }
    mysqli_begin_transaction($connect);
    $ok = @mysqli_query(
        $connect,
        "INSERT IGNORE INTO attendance_organizations (name, scope_type, scope_value, created_by, created_at)
         SELECT s.organization_name, s.scope_type, s.scope_value, s.created_by, s.created_at
         FROM attendance_admin_scopes s
         WHERE TRIM(s.organization_name) <> ''
         ORDER BY s.created_at"
    );
    // These accounts were created as Admins only to run their organization,
    // so removing them as admin later turns them into a regular user.
    $ok = $ok && @mysqli_query(
        $connect,
        "INSERT IGNORE INTO attendance_organization_admins (user_id, organization_id, previous_role, assigned_by, assigned_at)
         SELECT s.user_id, o.id, 'User', s.created_by, s.created_at
         FROM attendance_admin_scopes s
         JOIN attendance_organizations o ON o.name = s.organization_name
         JOIN users u ON u.id = s.user_id"
    );
    if ($ok) {
        mysqli_commit($connect);
        @mysqli_query($connect, "RENAME TABLE attendance_admin_scopes TO attendance_admin_scopes_backup_20261129");
    } else {
        mysqli_rollback($connect);
        error_log('UiAttend: attendance_admin_scopes migration failed: ' . mysqli_error($connect));
    }
}

function attendanceOrganizationsWithAdmins($connect) {
    if (!$connect) {
        return [];
    }
    ensureAttendanceAdminScopes($connect);
    $orgs = [];
    $res = @mysqli_query($connect, "SELECT id, name, scope_type, scope_value, created_at FROM attendance_organizations ORDER BY created_at DESC, id DESC");
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $row['admins'] = [];
            $row['members'] = [];
            $orgs[(int)$row['id']] = $row;
        }
        mysqli_free_result($res);
    }
    $res = @mysqli_query(
        $connect,
        "SELECT a.organization_id, a.user_id, a.previous_role, u.role, u.first_name, u.last_name, u.username
         FROM attendance_organization_admins a JOIN users u ON u.id = a.user_id
         ORDER BY u.first_name, u.last_name"
    );
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $oid = (int)$row['organization_id'];
            if (isset($orgs[$oid])) $orgs[$oid]['admins'][] = $row;
        }
        mysqli_free_result($res);
    }
    $res = @mysqli_query(
        $connect,
        "SELECT m.organization_id, m.user_id, u.user_id AS public_user_id, u.first_name, u.last_name, u.username,
                u.institutional_id, s.college, s.program
         FROM attendance_organization_members m
         JOIN users u ON u.id = m.user_id
         LEFT JOIN user_school_info s ON s.user_id = u.id
         ORDER BY u.last_name, u.first_name, u.username"
    );
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $oid = (int)$row['organization_id'];
            if (isset($orgs[$oid])) $orgs[$oid]['members'][] = $row;
        }
        mysqli_free_result($res);
    }
    return array_values($orgs);
}

// Approved, active students and Admins. Each row carries org_ids (comma-separated ids of
// the organizations they already administer) so a picker can leave out the members of
// the organization being edited. Being an admin elsewhere does not exclude anyone.
function attendanceAssignableAdminUsers($connect) {
    if (!$connect) {
        return [];
    }
    ensureAttendanceAdminScopes($connect);
    $users = [];
    $res = @mysqli_query(
        $connect,
        "SELECT u.id, u.user_id AS public_user_id, u.first_name, u.last_name, u.username, u.role, u.institutional_id,
                s.college, s.program,
                GROUP_CONCAT(a.organization_id ORDER BY a.organization_id) AS org_ids
         FROM users u
         LEFT JOIN user_school_info s ON s.user_id = u.id
         LEFT JOIN attendance_organization_admins a ON a.user_id = u.id
         WHERE u.role IN ('User','Admin')
           AND u.approval_status = 'Approved'
           AND IFNULL(u.is_active, 1) = 1
           AND IFNULL(u.is_blocked, 0) = 0
         GROUP BY u.id, u.user_id, u.first_name, u.last_name, u.username, u.role, u.institutional_id, s.college, s.program
         ORDER BY u.first_name, u.last_name, u.username"
    );
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $row['org_ids'] = array_values(array_filter(array_map('intval', explode(',', (string)$row['org_ids']))));
            $users[] = $row;
        }
        mysqli_free_result($res);
    }
    return $users;
}

// Links a user to an organization. Roles are never changed: a student stays a student and
// reaches the organization through admin mode. previous_role records the account's role at
// the time of its first assignment (kept for reference). A student without an admin
// privileges row gets the full organization-admin privileges used while in admin mode.
function attendanceAssignOrganizationAdmin($connect, $organizationId, $targetUserId, $actorUserId) {
    $organizationId = (int)$organizationId;
    $targetUserId = (int)$targetUserId;
    $actorUserId = (int)$actorUserId;
    if (!$connect || $organizationId <= 0 || $targetUserId <= 0) {
        return ['ok' => false, 'error' => 'Choose a user.'];
    }
    ensureAttendanceAdminScopes($connect);
    $org = attendanceOrganizationById($connect, $organizationId);
    if (!$org) {
        return ['ok' => false, 'error' => 'That organization no longer exists.'];
    }
    $user = null;
    foreach (attendanceAssignableAdminUsers($connect) as $u) {
        if ((int)$u['id'] === $targetUserId) {
            $user = $u;
            break;
        }
    }
    if (!$user) {
        return ['ok' => false, 'error' => 'That user cannot be assigned. Their account must be active and approved.'];
    }
    if (in_array($organizationId, $user['org_ids'], true)) {
        return ['ok' => false, 'error' => 'That user is already an admin of this organization.'];
    }
    // A members-only organization has no college or program to match: a student officer is
    // added to its member list below.
    $membersOnly = $org['scope_type'] === 'members';
    if (!$membersOnly && !attendanceSchoolInScope($connect, $user['college'] ?? '', $user['program'] ?? '', $org['scope_type'], $org['scope_value'])) {
        return ['ok' => false, 'error' => 'That user is not in this organization\'s student scope, so they cannot be its admin.'];
    }
    $role = (string)$user['role'];
    $stmt = mysqli_prepare($connect, "INSERT INTO attendance_organization_admins (user_id, organization_id, previous_role, assigned_by) VALUES (?, ?, ?, ?)");
    if (!$stmt) {
        return ['ok' => false, 'error' => 'Unable to assign this admin.'];
    }
    mysqli_stmt_bind_param($stmt, 'iisi', $targetUserId, $organizationId, $role, $actorUserId);
    $ok = mysqli_stmt_execute($stmt);
    $duplicate = !$ok && mysqli_errno($connect) === 1062;
    mysqli_stmt_close($stmt);
    if (!$ok) {
        return ['ok' => false, 'error' => $duplicate ? 'That user is already an admin of this organization.' : 'Unable to assign this admin.'];
    }
    if ($membersOnly && $role === 'User') {
        attendanceAddOrganizationMember($connect, $organizationId, $targetUserId, $actorUserId);
    }
    if ($role === 'User' && function_exists('saveAdminPrivileges') && function_exists('getFullAdminPrivileges')) {
        $has = @mysqli_query($connect, "SELECT 1 FROM admin_privileges WHERE user_id = " . $targetUserId . " LIMIT 1");
        if (!$has || !mysqli_num_rows($has)) {
            saveAdminPrivileges($connect, $targetUserId, getFullAdminPrivileges());
        }
    }
    return ['ok' => true, 'student' => $role === 'User', 'other_organizations' => count($user['org_ids'])];
}

// Unlinks an admin from ONE organization. Roles are never changed. A student removed from
// their last organization loses the admin privileges row (they can no longer enter admin
// mode anyway); an Admin account with no organization left simply has no access.
function attendanceRemoveOrganizationAdmin($connect, $targetUserId, $organizationId) {
    $targetUserId = (int)$targetUserId;
    $organizationId = (int)$organizationId;
    if (!$connect || $targetUserId <= 0 || $organizationId <= 0) {
        return ['ok' => false];
    }
    ensureAttendanceAdminScopes($connect);
    $row = null;
    if ($stmt = mysqli_prepare($connect, "SELECT u.role FROM attendance_organization_admins a JOIN users u ON u.id = a.user_id WHERE a.user_id = ? AND a.organization_id = ? LIMIT 1")) {
        mysqli_stmt_bind_param($stmt, 'ii', $targetUserId, $organizationId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $row = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);
    }
    if (!$row) {
        return ['ok' => false];
    }
    mysqli_begin_transaction($connect);
    $ok = (bool)@mysqli_query($connect, "DELETE FROM attendance_organization_admins WHERE user_id = " . $targetUserId . " AND organization_id = " . $organizationId);
    $remaining = 0;
    if ($ok) {
        $res = @mysqli_query($connect, "SELECT COUNT(*) FROM attendance_organization_admins WHERE user_id = " . $targetUserId);
        $remaining = $res ? (int)mysqli_fetch_row($res)[0] : 0;
    }
    if ($ok && $remaining === 0 && $row['role'] === 'User') {
        $ok = (bool)@mysqli_query($connect, "DELETE FROM admin_privileges WHERE user_id = " . $targetUserId);
    }
    if (!$ok) {
        mysqli_rollback($connect);
        return ['ok' => false];
    }
    mysqli_commit($connect);
    return ['ok' => true, 'remaining' => $remaining, 'student' => $row['role'] === 'User'];
}

// ---- Member lists (scope_type 'members') -------------------------------------------------

// Adds one student. Returns 'added', 'exists' or 'error'.
function attendanceAddOrganizationMember($connect, $organizationId, $targetUserId, $actorUserId) {
    $stmt = mysqli_prepare($connect, "INSERT IGNORE INTO attendance_organization_members (organization_id, user_id, added_by) VALUES (?, ?, ?)");
    if (!$stmt) {
        return 'error';
    }
    $organizationId = (int)$organizationId;
    $targetUserId = (int)$targetUserId;
    $actorUserId = (int)$actorUserId;
    mysqli_stmt_bind_param($stmt, 'iii', $organizationId, $targetUserId, $actorUserId);
    $ok = mysqli_stmt_execute($stmt);
    $added = $ok && mysqli_stmt_affected_rows($stmt) > 0;
    mysqli_stmt_close($stmt);
    return !$ok ? 'error' : ($added ? 'added' : 'exists');
}

// Adds every student whose ID appears in the text (separated by lines, spaces, commas or
// semicolons). Accepts the UiAttend ID (2026-0003) or the school ID on file. IDs that do not
// belong to exactly one active, approved student are reported back, not guessed.
function attendanceAddOrganizationMembersByIds($connect, $organizationId, $text, $actorUserId) {
    ensureAttendanceAdminScopes($connect);
    $org = attendanceOrganizationById($connect, $organizationId);
    if (!$org || $org['scope_type'] !== 'members') {
        return ['ok' => false, 'error' => 'That organization does not use a member list.'];
    }
    $ids = array_values(array_unique(preg_split('/[\s,;]+/', trim((string)$text), -1, PREG_SPLIT_NO_EMPTY)));
    if (!$ids) {
        return ['ok' => false, 'error' => 'Enter at least one student ID.'];
    }
    if (count($ids) > 1000) {
        return ['ok' => false, 'error' => 'Add up to 1,000 student IDs at a time.'];
    }
    $byId = [];
    foreach (attendanceAssignableAdminUsers($connect) as $user) {
        if ($user['role'] !== 'User') continue;
        foreach (array_unique([strtolower((string)$user['public_user_id']), strtolower(trim((string)$user['institutional_id']))]) as $key) {
            if ($key !== '') $byId[$key][(int)$user['id']] = true;
        }
    }
    $result = ['ok' => true, 'added' => 0, 'already' => 0, 'not_found' => []];
    foreach ($ids as $id) {
        $matches = array_keys($byId[strtolower($id)] ?? []);
        $state = count($matches) === 1 ? attendanceAddOrganizationMember($connect, $org['id'], $matches[0], $actorUserId) : 'error';
        if ($state === 'added') $result['added']++;
        elseif ($state === 'exists') $result['already']++;
        else $result['not_found'][] = $id;
    }
    return $result;
}

// Removes a student from a member list. Someone who is also an admin of the organization
// has to be removed as admin first, so an admin is never outside their own organization.
function attendanceRemoveOrganizationMember($connect, $organizationId, $targetUserId) {
    ensureAttendanceAdminScopes($connect);
    $where = " WHERE organization_id = " . (int)$organizationId . " AND user_id = " . (int)$targetUserId;
    $res = mysqli_query($connect, "SELECT 1 FROM attendance_organization_admins" . $where);
    if (!$res) {
        return ['ok' => false, 'error' => 'That member could not be removed. Try again.'];
    }
    if (mysqli_num_rows($res) > 0) {
        return ['ok' => false, 'error' => 'This member is also an admin of the organization. Remove them as admin first.'];
    }
    if (!mysqli_query($connect, "DELETE FROM attendance_organization_members" . $where) || mysqli_affected_rows($connect) < 1) {
        return ['ok' => false, 'error' => 'That member could not be removed. Reload the page and try again.'];
    }
    return ['ok' => true];
}

// Is this student a guest at an organization's event, i.e. outside the students it covers?
// $student needs id, college and program. An event whose organization is not registered
// has no known scope, so nobody is a guest there.
function attendanceStudentIsGuest($connect, array $student, $organizationName) {
    if (!$connect) {
        return false;
    }
    ensureAttendanceAdminScopes($connect);
    $org = null;
    if ($stmt = mysqli_prepare($connect, "SELECT id, scope_type, scope_value FROM attendance_organizations WHERE LOWER(name) = LOWER(?) LIMIT 1")) {
        $organizationName = trim((string)$organizationName);
        mysqli_stmt_bind_param($stmt, 's', $organizationName);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $org = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);
    }
    if (!$org || $org['scope_type'] === 'all') {
        return false;
    }
    if ($org['scope_type'] === 'members') {
        $res = mysqli_query($connect, "SELECT 1 FROM attendance_organization_members WHERE organization_id = " . (int)$org['id'] . " AND user_id = " . (int)($student['id'] ?? 0));
        return !$res || mysqli_num_rows($res) === 0;
    }
    return !attendanceSchoolInScope($connect, $student['college'] ?? '', $student['program'] ?? '', $org['scope_type'], $org['scope_value']);
}

// How many events and attendance records point at an organization name.
function attendanceOrganizationUsage($connect, $name) {
    $usage = ['events' => 0, 'records' => 0];
    foreach (['events' => 'attendance_events', 'records' => 'attendance_records'] as $key => $table) {
        if ($stmt = @mysqli_prepare($connect, "SELECT COUNT(*) FROM {$table} WHERE LOWER(organization_name) = LOWER(?)")) {
            mysqli_stmt_bind_param($stmt, 's', $name);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $usage[$key] = $res ? (int)mysqli_fetch_row($res)[0] : 0;
            mysqli_stmt_close($stmt);
        }
    }
    return $usage;
}

function attendanceOrganizationById($connect, $organizationId) {
    $row = null;
    if ($stmt = mysqli_prepare($connect, "SELECT id, name, scope_type, scope_value FROM attendance_organizations WHERE id = ? LIMIT 1")) {
        $organizationId = (int)$organizationId;
        mysqli_stmt_bind_param($stmt, 'i', $organizationId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $row = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);
    }
    return $row ?: null;
}

// Saves a new name and/or scope. Events and attendance records refer to the
// organization by name, so a rename carries over to them (and to each event's
// schedule_key, which is built from the name) in the same transaction.
function attendanceUpdateOrganization($connect, $organizationId, $newName, $scopeType, $scopeValue) {
    ensureAttendanceAdminScopes($connect);
    $org = attendanceOrganizationById($connect, $organizationId);
    if (!$org) {
        return ['ok' => false, 'error' => 'That organization no longer exists.'];
    }
    $oldName = (string)$org['name'];
    $renamed = $newName !== $oldName;
    $caseOnly = $renamed && strcasecmp($newName, $oldName) === 0;
    if ($renamed && !$caseOnly) {
        if ($stmt = mysqli_prepare($connect, "SELECT id FROM attendance_organizations WHERE LOWER(name) = LOWER(?) AND id <> ? LIMIT 1")) {
            $oid = (int)$org['id'];
            mysqli_stmt_bind_param($stmt, 'si', $newName, $oid);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $taken = $res && mysqli_fetch_assoc($res);
            mysqli_stmt_close($stmt);
            if ($taken) {
                return ['ok' => false, 'error' => 'Another organization already uses that name.'];
            }
        }
        $used = attendanceOrganizationUsage($connect, $newName);
        if ($used['events'] > 0 || $used['records'] > 0) {
            return ['ok' => false, 'error' => 'Existing events or attendance records already use the name "' . $newName . '". Choose a different name so their data does not get mixed.'];
        }
    }

    mysqli_begin_transaction($connect);
    $ok = false;
    if ($stmt = mysqli_prepare($connect, "UPDATE attendance_organizations SET name = ?, scope_type = ?, scope_value = ? WHERE id = ?")) {
        $oid = (int)$org['id'];
        mysqli_stmt_bind_param($stmt, 'sssi', $newName, $scopeType, $scopeValue, $oid);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
    $movedEvents = 0;
    $movedRecords = 0;
    if ($ok && $renamed) {
        $events = [];
        if ($stmt = mysqli_prepare($connect, "SELECT id, event_name, event_date, session, attendance_type FROM attendance_events WHERE LOWER(organization_name) = LOWER(?)")) {
            mysqli_stmt_bind_param($stmt, 's', $oldName);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            while ($res && $row = mysqli_fetch_assoc($res)) $events[] = $row;
            mysqli_stmt_close($stmt);
        }
        $upd = mysqli_prepare($connect, "UPDATE attendance_events SET organization_name = ?, schedule_key = ? WHERE id = ?");
        foreach ($events as $ev) {
            if (!$ok || !$upd) { $ok = false; break; }
            $key = function_exists('attendanceEventScheduleKey')
                ? attendanceEventScheduleKey($ev['event_name'], $newName, $ev['event_date'], $ev['session'], $ev['attendance_type'])
                : hash('sha256', implode("\n", [strtolower($ev['event_name']), strtolower($newName), $ev['event_date'], $ev['session'], strtoupper($ev['attendance_type'])]));
            $eid = (int)$ev['id'];
            mysqli_stmt_bind_param($upd, 'ssi', $newName, $key, $eid);
            $ok = mysqli_stmt_execute($upd);
            $movedEvents++;
        }
        if ($upd) mysqli_stmt_close($upd);
        if ($ok && ($stmt = mysqli_prepare($connect, "UPDATE attendance_records SET organization_name = ? WHERE LOWER(organization_name) = LOWER(?)"))) {
            mysqli_stmt_bind_param($stmt, 'ss', $newName, $oldName);
            $ok = mysqli_stmt_execute($stmt);
            $movedRecords = (int)mysqli_stmt_affected_rows($stmt);
            mysqli_stmt_close($stmt);
        }
    }
    if (!$ok) {
        mysqli_rollback($connect);
        error_log('UiAttend: organization update failed: ' . mysqli_error($connect));
        return ['ok' => false, 'error' => 'Unable to save these changes. Nothing was changed.'];
    }
    mysqli_commit($connect);
    return ['ok' => true, 'old_name' => $oldName, 'renamed' => $renamed, 'events' => $movedEvents, 'records' => $movedRecords];
}

// Deletes an organization. Its admins are unlinked first (an admin of other organizations
// keeps those; one with none left returns to their previous role). Events and attendance records keep the organization name
// as history; they are not deleted.
function attendanceDeleteOrganization($connect, $organizationId) {
    ensureAttendanceAdminScopes($connect);
    $org = attendanceOrganizationById($connect, $organizationId);
    if (!$org) {
        return ['ok' => false, 'error' => 'That organization no longer exists.'];
    }
    $oid = (int)$org['id'];
    $adminIds = [];
    $res = @mysqli_query($connect, "SELECT user_id FROM attendance_organization_admins WHERE organization_id = " . $oid);
    while ($res && $row = mysqli_fetch_row($res)) $adminIds[] = (int)$row[0];
    foreach ($adminIds as $adminId) {
        $removed = attendanceRemoveOrganizationAdmin($connect, $adminId, $oid);
        if (empty($removed['ok'])) {
            return ['ok' => false, 'error' => 'Unable to remove this organization\'s admins. Nothing else was changed.'];
        }
    }
    if (!@mysqli_query($connect, "DELETE FROM attendance_organizations WHERE id = " . $oid)) {
        return ['ok' => false, 'error' => 'Unable to delete this organization.'];
    }
    return ['ok' => true, 'name' => $org['name'], 'admins_removed' => count($adminIds)];
}

// Organization names offered in forms (e.g. Event Configuration). A Super Admin gets all
// of them; an organization Admin only their ACTIVE organization; a denied Admin none.
function attendanceRegisteredOrganizations($connect) {
    if (!$connect) {
        return [];
    }
    ensureAttendanceAdminScopes($connect);
    $scope = attendanceAdminScopeForSession($connect);
    if ($scope) {
        return !empty($scope['denied']) ? [] : [(string)$scope['organization_name']];
    }
    $names = [];
    $res = @mysqli_query($connect, "SELECT name FROM attendance_organizations WHERE TRIM(name) <> '' ORDER BY name");
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $names[] = (string)$row['name'];
        }
        mysqli_free_result($res);
    }
    return $names;
}

// ---- Admin mode -------------------------------------------------------------------------
// The role a signed-in session acts with, given the account's role in the database:
//   SuperAdmin / Admin -> unchanged (Admin accounts always work inside an organization)
//   User               -> 'Admin' only while the session is in admin mode for an organization
//                         the student is still assigned to; otherwise 'User'.
// Admin mode is cleared (and the session falls back to the student dashboard) as soon as
// the assignment it relies on is gone.
function attendanceEffectiveRole($connect, $userId, $dbRole) {
    $dbRole = (string)$dbRole;
    if ($dbRole !== 'User') {
        unset($_SESSION['org_admin_mode']);
        return $dbRole;
    }
    if (empty($_SESSION['org_admin_mode'])) {
        return 'User';
    }
    $active = (int)($_SESSION['attendance_active_org_id'] ?? 0);
    foreach (attendanceAdminOrganizationsForUser($connect, $userId) as $org) {
        if ($org['organization_id'] === $active) {
            return 'Admin';
        }
    }
    unset($_SESSION['org_admin_mode'], $_SESSION['attendance_active_org_id']);
    return 'User';
}

// What the profile menu's "Switch role / organization" offers the signed-in account.
// Returns null when there is nothing to switch to.
function attendanceRoleSwitchOptions($connect) {
    if (!$connect || session_status() !== PHP_SESSION_ACTIVE || empty($_SESSION['auth_user_id'])) {
        return null;
    }
    $sessionRole = (string)($_SESSION['auth_role'] ?? '');
    if ($sessionRole !== 'User' && $sessionRole !== 'Admin') {
        return null;
    }
    $userId = (int)$_SESSION['auth_user_id'];
    $res = @mysqli_query($connect, "SELECT role FROM users WHERE id = " . $userId . " LIMIT 1");
    $dbRole = $res ? (string)(mysqli_fetch_row($res)[0] ?? '') : '';
    if ($dbRole !== 'User' && $dbRole !== 'Admin') {
        return null;
    }
    $orgs = attendanceAdminOrganizationsForUser($connect, $userId);
    $isStudent = $dbRole === 'User';
    $inAdminMode = $sessionRole === 'Admin';
    $current = $inAdminMode ? (int)($_SESSION['attendance_active_org_id'] ?? 0) : 0;
    $choices = [];
    if ($isStudent && $inAdminMode) {
        $choices[] = ['target' => 'student', 'label' => 'Student dashboard', 'detail' => 'Your own attendance and concerns'];
    }
    foreach ($orgs as $org) {
        if ($inAdminMode && $org['organization_id'] === $current) {
            continue;
        }
        $choices[] = [
            'target' => (string)$org['organization_id'],
            'label' => $org['organization_name'],
            'detail' => 'Organization admin · ' . preg_replace('/^\x{00B7}\s*/u', '', attendanceAdminScopeLabel(['organization_name' => '', 'scope_type' => $org['scope_type'], 'scope_value' => $org['scope_value']])),
        ];
    }
    if (!$choices) {
        return null;
    }
    $currentLabel = 'Student';
    foreach ($orgs as $org) {
        if ($org['organization_id'] === $current) $currentLabel = $org['organization_name'] . ' (organization admin)';
    }
    return ['current' => $inAdminMode ? $currentLabel : 'Student', 'choices' => $choices];
}

// Organizations an Admin is assigned to, with each one's student scope.
function attendanceAdminOrganizationsForUser($connect, $userId) {
    $orgs = [];
    $sql = "SELECT o.id AS organization_id, o.name AS organization_name, o.scope_type, o.scope_value
            FROM attendance_organization_admins a
            JOIN attendance_organizations o ON o.id = a.organization_id
            WHERE a.user_id = ?
            ORDER BY o.name, o.id";
    if ($stmt = mysqli_prepare($connect, $sql)) {
        $userId = (int)$userId;
        mysqli_stmt_bind_param($stmt, 'i', $userId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($res && $row = mysqli_fetch_assoc($res)) {
            $row['organization_id'] = (int)$row['organization_id'];
            $orgs[] = $row;
        }
        mysqli_stmt_close($stmt);
    }
    return $orgs;
}

// The scope that limits what the signed-in Admin can see and change.
//   null                 -> not an Admin session (Super Admin, student, device, CLI): no limit
//   ['denied' => true]   -> Admin with no organization: sees nothing (fail closed)
//   otherwise            -> the ACTIVE organization: organization_id, organization_name,
//                           scope_type, scope_value, plus 'organizations' (all assignments)
// The active organization comes from the session but is re-validated against the database
// on every call, so a removed assignment or a tampered session value can't grant access.
function attendanceAdminScopeForSession($connect) {
    if (!$connect || session_status() !== PHP_SESSION_ACTIVE) {
        return null;
    }
    if (($_SESSION['auth_role'] ?? '') !== 'Admin') {
        return null;
    }
    $userId = (int)($_SESSION['auth_user_id'] ?? 0);
    if ($userId <= 0) {
        return null;
    }
    ensureAttendanceAdminScopes($connect);
    $orgs = attendanceAdminOrganizationsForUser($connect, $userId);
    if (!$orgs) {
        unset($_SESSION['attendance_active_org_id']);
        return [
            'user_id' => $userId,
            'denied' => true,
            'organization_id' => 0,
            'organization_name' => '',
            'scope_type' => 'none',
            'scope_value' => '',
            'organizations' => [],
        ];
    }
    $wanted = (int)($_SESSION['attendance_active_org_id'] ?? 0);
    $active = $orgs[0];
    foreach ($orgs as $org) {
        if ($org['organization_id'] === $wanted) {
            $active = $org;
            break;
        }
    }
    $_SESSION['attendance_active_org_id'] = $active['organization_id'];
    return $active + ['user_id' => $userId, 'denied' => false, 'organizations' => $orgs];
}

// Switches the signed-in Admin's active organization. Only an organization they are
// assigned to is accepted.
function attendanceAdminSetActiveOrganization($connect, $organizationId) {
    $scope = attendanceAdminScopeForSession($connect);
    if (!$scope || !empty($scope['denied'])) {
        return false;
    }
    foreach ($scope['organizations'] as $org) {
        if ($org['organization_id'] === (int)$organizationId) {
            $_SESSION['attendance_active_org_id'] = $org['organization_id'];
            return true;
        }
    }
    return false;
}

function attendanceAdminScopeLabel($scope) {
    if (!$scope) {
        return '';
    }
    if (!empty($scope['denied'])) {
        return 'no assigned organization';
    }
    $organization = trim((string)($scope['organization_name'] ?? ''));
    $type = (string)($scope['scope_type'] ?? 'all');
    $value = trim((string)($scope['scope_value'] ?? ''));
    $range = $type === 'members' ? 'Members only' : 'All students';
    if ($type === 'college' && $value !== '') {
        require_once __DIR__ . '/csu_programs.php';
        $catalog = csuCollegeCatalog();
        $name = (string)($catalog[$value]['name'] ?? $value);
        $range = $value === 'GRAD' ? $name : ($value . ' — ' . $name);
    } elseif ($type === 'program' && $value !== '') {
        require_once __DIR__ . '/csu_programs.php';
        $program = csuProgramByCode($value);
        if ($program && !empty($program['group'])) {
            $range = $program['group'] . ' — ' . $program['name'];
        } elseif ($program) {
            $range = $program['code'] . ' — ' . $program['name'];
        } else {
            $range = $value;
        }
    }
    return trim($organization . ' · ' . $range);
}

function attendanceStoredCatalogName($connect, $kind, $code) {
    $code = trim((string)$code);
    if (!$connect || $code === '') {
        return '';
    }
    $table = $kind === 'college' ? 'colleges' : 'programs';
    $name = '';
    if ($stmt = mysqli_prepare($connect, "SELECT name FROM {$table} WHERE code = ? LIMIT 1")) {
        mysqli_stmt_bind_param($stmt, 's', $code);
        if (mysqli_stmt_execute($stmt)) {
            $res = mysqli_stmt_get_result($stmt);
            $row = $res ? mysqli_fetch_assoc($res) : null;
            $name = trim((string)($row['name'] ?? ''));
        }
        mysqli_stmt_close($stmt);
    }
    return $name;
}

// What a student's school info must contain to fall inside an organization's student scope.
// Returns null for "All students" (no condition), otherwise
//   ['column' => 'college'|'program', 'needles' => [...]]
// A student matches when that column equals, or contains, any needle (case-insensitive).
// Needles cover the code, the catalog name and the name stored in the colleges/programs
// tables, because older records store "CEIT" while newer ones store full names.
// Shared by the SQL filters below and the admin picker, so both agree on who is in scope.
function attendanceScopeNeedles($connect, $type, $value) {
    static $cache = [];
    $type = (string)$type;
    $value = trim((string)$value);
    if ($value === '' || ($type !== 'college' && $type !== 'program')) {
        return null;
    }
    $key = $type . ':' . $value;
    if (isset($cache[$key])) {
        return $cache[$key];
    }
    require_once __DIR__ . '/csu_programs.php';
    $needles = [$value];
    if ($type === 'college') {
        if ($value === 'GRAD') {
            $needles[] = 'Graduate';
        }
        $catalog = csuCollegeCatalog();
        if (!empty($catalog[$value]['name'])) {
            $needles[] = $catalog[$value]['name'];
        }
    } else {
        $program = csuProgramByCode($value);
        if (!empty($program['name'])) {
            $needles[] = $program['name'];
        }
        if (!empty($program['group'])) {
            $needles[] = $program['group'];
        }
    }
    $stored = $connect ? attendanceStoredCatalogName($connect, $type, $value) : '';
    if ($stored !== '') {
        $needles[] = $stored;
    }
    $needles = array_values(array_unique(array_filter(array_map('trim', $needles), 'strlen')));
    return $cache[$key] = ['column' => $type, 'needles' => $needles];
}

// PHP twin of the SQL condition: is a student with this college/program inside the scope?
function attendanceSchoolInScope($connect, $college, $program, $type, $value) {
    if ((string)$type === 'all') {
        return true;
    }
    $rule = attendanceScopeNeedles($connect, $type, $value);
    if (!$rule) {
        return (string)$type === 'all';
    }
    $haystack = trim((string)($rule['column'] === 'college' ? $college : $program));
    if ($haystack === '') {
        return false;
    }
    foreach ($rule['needles'] as $needle) {
        if (strcasecmp($haystack, $needle) === 0 || stripos($haystack, $needle) !== false) {
            return true;
        }
    }
    return false;
}

// SQL condition for one scope, against the user_school_info alias given. $userIdSql is the
// column holding users.id; it is matched against the member list of $organizationId.
function attendanceScopeSchoolSql($connect, $type, $value, $schoolAlias, $userIdSql, $organizationId) {
    if ((string)$type === 'all') {
        return '';
    }
    if ((string)$type === 'members') {
        return " AND EXISTS (SELECT 1 FROM attendance_organization_members aom WHERE aom.organization_id = " . (int)$organizationId . " AND aom.user_id = $userIdSql)";
    }
    $rule = attendanceScopeNeedles($connect, $type, $value);
    if (!$rule) {
        return '';
    }
    $column = $schoolAlias . '.' . $rule['column'];
    $parts = [];
    foreach ($rule['needles'] as $needle) {
        $safe = mysqli_real_escape_string($connect, $needle);
        $parts[] = "$column = '$safe' OR $column LIKE '%$safe%'";
    }
    return ' AND (' . implode(' OR ', $parts) . ')';
}

function attendanceAdminSchoolMatchSql($connect, $schoolAlias, $userIdSql) {
    $scope = attendanceAdminScopeForSession($connect);
    if (!$scope) {
        return '';
    }
    if (!empty($scope['denied'])) {
        return ' AND 1=0';
    }
    return attendanceScopeSchoolSql($connect, (string)($scope['scope_type'] ?? 'all'), (string)($scope['scope_value'] ?? ''), $schoolAlias, $userIdSql, (int)($scope['organization_id'] ?? 0));
}

// Attendance records of the active organization: its own students, plus guests who tapped
// at its events (attendance_records.is_guest).
function attendanceAdminScopeSql($connect, $recordAlias, $schoolAlias, $userAlias = '', $includeUnregistered = false) {
    $scope = attendanceAdminScopeForSession($connect);
    if (!$scope) {
        return '';
    }
    if (!empty($scope['denied'])) {
        return ' AND 1=0';
    }
    $sql = '';
    $organization = trim((string)($scope['organization_name'] ?? ''));
    if ($organization !== '') {
        $sql .= " AND LOWER($recordAlias.organization_name) = LOWER('" . mysqli_real_escape_string($connect, $organization) . "')";
    }
    $person = '';
    if ($userAlias !== '') {
        $person = "$userAlias.role IN ('User','Student') AND $userAlias.approval_status = 'Approved'";
    }
    $school = attendanceAdminSchoolMatchSql($connect, $schoolAlias, "$recordAlias.user_id");
    if ($school !== '') {
        $schoolBody = '(' . preg_replace('/^\s*AND\s+/i', '', $school) . " OR $recordAlias.is_guest = 1)";
        $person = $person === '' ? $schoolBody : "($person) AND ($schoolBody)";
    }
    if ($includeUnregistered) {
        $unregistered = "$recordAlias.user_id = 0 OR $recordAlias.sign_in_status = 'Not Register' OR $recordAlias.sign_out_status = 'Not Register'";
        $person = $person === '' ? "($unregistered)" : "(($person) OR $unregistered)";
    }
    if ($person !== '') {
        $sql .= ' AND (' . $person . ')';
    }
    return $sql;
}

function attendanceAdminStudentScopeSql($connect, $userAlias, $schoolAlias) {
    $scope = attendanceAdminScopeForSession($connect);
    if (!$scope) {
        return '';
    }
    if (!empty($scope['denied'])) {
        return ' AND 1=0';
    }
    return " AND $userAlias.role IN ('User','Student') AND $userAlias.approval_status = 'Approved'"
        . attendanceAdminSchoolMatchSql($connect, $schoolAlias, "$userAlias.id");
}

function attendanceAdminUserInScope($connect, $targetUserId) {
    $scope = attendanceAdminScopeForSession($connect);
    if (!$scope) {
        return true;
    }
    if (!empty($scope['denied'])) {
        return false;
    }
    $targetUserId = (int)$targetUserId;
    if (!$connect || $targetUserId <= 0) {
        return false;
    }
    $sql = "SELECT u.id FROM users u LEFT JOIN user_school_info s ON s.user_id = u.id WHERE u.id = $targetUserId"
        . attendanceAdminStudentScopeSql($connect, 'u', 's') . ' LIMIT 1';
    $res = mysqli_query($connect, $sql);
    $ok = $res && mysqli_fetch_assoc($res);
    if ($res) {
        mysqli_free_result($res);
    }
    return (bool)$ok;
}

function attendanceAdminFindScopedRecord($connect, $recordId) {
    $scope = attendanceAdminScopeForSession($connect);
    $recordId = (int)$recordId;
    if (!$scope || !$connect || $recordId <= 0) {
        return null;
    }
    $sql = "SELECT r.id, r.public_user_id, r.event_name, r.event_date, r.session, r.organization_name,
                   u.first_name, u.last_name
            FROM attendance_records r
            LEFT JOIN users u ON u.id = r.user_id
            LEFT JOIN user_school_info s ON s.user_id = r.user_id
            WHERE r.id = $recordId " . attendanceAdminScopeSql($connect, 'r', 's', 'u') . ' LIMIT 1';
    $res = mysqli_query($connect, $sql);
    $row = $res ? mysqli_fetch_assoc($res) : null;
    if ($res) {
        mysqli_free_result($res);
    }
    return $row ?: null;
}

function attendanceAdminScopedRecordIds($connect) {
    if (!$connect || !attendanceAdminScopeForSession($connect)) {
        return [];
    }
    $sql = "SELECT r.id
            FROM attendance_records r
            LEFT JOIN users u ON u.id = r.user_id
            LEFT JOIN user_school_info s ON s.user_id = r.user_id
            WHERE 1=1 " . attendanceAdminScopeSql($connect, 'r', 's', 'u');
    $ids = [];
    if ($res = mysqli_query($connect, $sql)) {
        while ($row = mysqli_fetch_assoc($res)) {
            $ids[(int)$row['id']] = true;
        }
        mysqli_free_result($res);
    }
    return $ids;
}

function attendanceAdminConcernInScope($connect, $concernId) {
    $scope = attendanceAdminScopeForSession($connect);
    if (!$scope) {
        return true;
    }
    if (!empty($scope['denied'])) {
        return false;
    }
    $concernId = (int)$concernId;
    if (!$connect || $concernId <= 0) {
        return false;
    }
    $sql = "SELECT c.id
            FROM attendance_concerns c
            LEFT JOIN attendance_records r ON r.id = c.record_id
            LEFT JOIN users u ON u.id = c.student_user_id
            LEFT JOIN user_school_info s ON s.user_id = c.student_user_id
            WHERE c.id = $concernId " . attendanceAdminScopeSql($connect, 'r', 's', 'u') . ' LIMIT 1';
    $res = mysqli_query($connect, $sql);
    $ok = $res && mysqli_fetch_assoc($res);
    if ($res) {
        mysqli_free_result($res);
    }
    return (bool)$ok;
}

function attendanceAdminOwnsOrganizationName($connect, $organizationName) {
    $scope = attendanceAdminScopeForSession($connect);
    if (!$scope) {
        return true;
    }
    if (!empty($scope['denied']) || trim((string)$organizationName) === '') {
        return false;
    }
    return strcasecmp(trim((string)($scope['organization_name'] ?? '')), trim((string)$organizationName)) === 0;
}

function attendanceAdminQueueDeleteRequest($connect, $requestedBy, $requestedByUsername, $targetType, $targetId, $targetLabel, $reason, $proof = null) {
    $requestedBy = (int)$requestedBy;
    $targetId = (int)$targetId;
    $targetType = trim((string)$targetType);
    $requestedByUsername = trim((string)$requestedByUsername);
    $targetLabel = trim((string)$targetLabel);
    $reason = trim((string)$reason);
    if (!$connect || $requestedBy <= 0 || $targetId <= 0 || $targetType === '' || $targetLabel === '') {
        return ['ok' => false, 'error' => 'save'];
    }
    if (deletionReasonError($reason) !== null) {
        return ['ok' => false, 'error' => 'reason'];
    }
    if (deletionEvidenceError($proof, $reason) !== null) {
        return ['ok' => false, 'error' => 'proof'];
    }
    $existing = null;
    if ($stmt = mysqli_prepare($connect, "SELECT id FROM delete_requests WHERE requested_by = ? AND target_type = ? AND target_id = ? AND status = 'Pending' LIMIT 1")) {
        mysqli_stmt_bind_param($stmt, 'isi', $requestedBy, $targetType, $targetId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $existing = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);
    }
    if ($existing) {
        return ['ok' => false, 'error' => 'duplicate'];
    }
    $ok = false;
    if ($stmt = mysqli_prepare($connect, "INSERT INTO delete_requests (requested_by, requested_by_username, target_type, target_id, target_label, reason, status) VALUES (?, ?, ?, ?, ?, ?, 'Pending')")) {
        mysqli_stmt_bind_param($stmt, 'ississ', $requestedBy, $requestedByUsername, $targetType, $targetId, $targetLabel, $reason);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $ok = completeDeletionRequestWithEvidence($connect, $ok, $proof);
    }
    return $ok ? ['ok' => true] : ['ok' => false, 'error' => 'save'];
}

function attendanceAdminOrganizationOnlySql($connect) {
    $scope = attendanceAdminScopeForSession($connect);
    if (!$scope) {
        return '';
    }
    if (!empty($scope['denied'])) {
        return ' AND 1=0';
    }
    $organization = trim((string)($scope['organization_name'] ?? ''));
    if ($organization === '') {
        return '';
    }
    return " AND LOWER(organization_name) = LOWER('" . mysqli_real_escape_string($connect, $organization) . "')";
}

function attendanceAdminFilterEventRows($connect, array $rows) {
    $scope = attendanceAdminScopeForSession($connect);
    if (!$scope) {
        return $rows;
    }
    if (!empty($scope['denied'])) {
        return [];
    }
    $organization = strtolower(trim((string)($scope['organization_name'] ?? '')));
    if ($organization === '') {
        return $rows;
    }
    return array_values(array_filter($rows, function ($row) use ($organization) {
        return strtolower(trim((string)($row['organization_name'] ?? ''))) === $organization;
    }));
}
