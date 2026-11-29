<?php

// Organizations exist on their own (attendance_organizations) and own the student scope.
// Admins are linked separately (attendance_organization_admins), keyed by the pair
// (user_id, organization_id): an organization can have many admins and an admin can be
// assigned to several organizations, but never twice to the same one.
//
// Isolation: an Admin works inside ONE organization at a time (the "active" organization,
// kept in the session and re-checked against this table on every request). Every scope
// helper below filters to that organization only. An Admin with no assignment gets a
// "denied" scope and sees nothing (fail closed).
// Events and attendance records still refer to an organization by its name.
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
            scope_type ENUM('all','college','program') NOT NULL DEFAULT 'all',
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
    attendanceUpgradeOrganizationAdminKey($connect);
    attendanceMigrateLegacyAdminScopes($connect);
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
            $orgs[(int)$row['id']] = $row;
        }
        mysqli_free_result($res);
    }
    $res = @mysqli_query(
        $connect,
        "SELECT a.organization_id, a.user_id, a.previous_role, u.first_name, u.last_name, u.username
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
        "SELECT u.id, u.first_name, u.last_name, u.username, u.role, u.institutional_id,
                s.college, s.program,
                GROUP_CONCAT(a.organization_id ORDER BY a.organization_id) AS org_ids
         FROM users u
         LEFT JOIN user_school_info s ON s.user_id = u.id
         LEFT JOIN attendance_organization_admins a ON a.user_id = u.id
         WHERE u.role IN ('User','Admin')
           AND u.approval_status = 'Approved'
           AND IFNULL(u.is_active, 1) = 1
           AND IFNULL(u.is_blocked, 0) = 0
         GROUP BY u.id, u.first_name, u.last_name, u.username, u.role, u.institutional_id, s.college, s.program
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

// Links a user to an organization. A student (User) is promoted to Admin. previous_role
// always holds the role from before the user's FIRST assignment, so removing them from
// their last organization restores it.
function attendanceAssignOrganizationAdmin($connect, $organizationId, $targetUserId, $actorUserId) {
    $organizationId = (int)$organizationId;
    $targetUserId = (int)$targetUserId;
    $actorUserId = (int)$actorUserId;
    if (!$connect || $organizationId <= 0 || $targetUserId <= 0) {
        return ['ok' => false, 'error' => 'Choose a user.'];
    }
    ensureAttendanceAdminScopes($connect);
    if (!attendanceOrganizationById($connect, $organizationId)) {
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
    $role = (string)$user['role'];
    $previousRole = $role;
    if ($user['org_ids']) {
        $res = @mysqli_query($connect, "SELECT previous_role FROM attendance_organization_admins WHERE user_id = " . $targetUserId . " ORDER BY assigned_at, organization_id LIMIT 1");
        $row = $res ? mysqli_fetch_assoc($res) : null;
        if ($row && $row['previous_role'] !== '') $previousRole = (string)$row['previous_role'];
    }

    $stmt = mysqli_prepare($connect, "INSERT INTO attendance_organization_admins (user_id, organization_id, previous_role, assigned_by) VALUES (?, ?, ?, ?)");
    if (!$stmt) {
        return ['ok' => false, 'error' => 'Unable to assign this admin.'];
    }
    mysqli_begin_transaction($connect);
    mysqli_stmt_bind_param($stmt, 'iisi', $targetUserId, $organizationId, $previousRole, $actorUserId);
    $ok = mysqli_stmt_execute($stmt);
    $duplicate = !$ok && mysqli_errno($connect) === 1062;
    mysqli_stmt_close($stmt);
    if ($ok && $role === 'User') {
        $ok = (bool)@mysqli_query($connect, "UPDATE users SET role = 'Admin' WHERE id = " . $targetUserId);
    }
    if (!$ok) {
        mysqli_rollback($connect);
        return ['ok' => false, 'error' => $duplicate ? 'That user is already an admin of this organization.' : 'Unable to assign this admin.'];
    }
    mysqli_commit($connect);
    if ($role === 'User' && function_exists('saveAdminPrivileges') && function_exists('getFullAdminPrivileges')) {
        saveAdminPrivileges($connect, $targetUserId, getFullAdminPrivileges());
    }
    return ['ok' => true, 'promoted' => $role === 'User', 'other_organizations' => count($user['org_ids'])];
}

// Unlinks an admin from ONE organization. Only when that was their last organization is
// the role recorded at their first assignment restored: User for promoted students (and
// for the Admin accounts that were created only for an organization), Admin for someone
// who was already an Admin. A restored student also loses the admin privileges row.
function attendanceRemoveOrganizationAdmin($connect, $targetUserId, $organizationId) {
    $targetUserId = (int)$targetUserId;
    $organizationId = (int)$organizationId;
    if (!$connect || $targetUserId <= 0 || $organizationId <= 0) {
        return ['ok' => false];
    }
    ensureAttendanceAdminScopes($connect);
    $row = null;
    if ($stmt = mysqli_prepare($connect, "SELECT a.previous_role, u.role FROM attendance_organization_admins a JOIN users u ON u.id = a.user_id WHERE a.user_id = ? AND a.organization_id = ? LIMIT 1")) {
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
    $demoted = false;
    if ($ok && $remaining === 0) {
        $restore = in_array($row['previous_role'], ['User', 'Admin'], true) ? $row['previous_role'] : 'User';
        if ($row['role'] === 'Admin' && $restore === 'User') {
            $ok = (bool)@mysqli_query($connect, "UPDATE users SET role = 'User' WHERE id = " . $targetUserId)
                && (bool)@mysqli_query($connect, "DELETE FROM admin_privileges WHERE user_id = " . $targetUserId);
            $demoted = true;
        }
    }
    if (!$ok) {
        mysqli_rollback($connect);
        return ['ok' => false];
    }
    mysqli_commit($connect);
    return ['ok' => true, 'remaining' => $remaining, 'demoted' => $demoted];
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
    $range = 'All students';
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

function attendanceAdminSchoolMatchSql($connect, $schoolAlias) {
    $scope = attendanceAdminScopeForSession($connect);
    if (!$scope) {
        return '';
    }
    if (!empty($scope['denied'])) {
        return ' AND 1=0';
    }
    $value = trim((string)($scope['scope_value'] ?? ''));
    $type = (string)($scope['scope_type'] ?? 'all');
    if ($value === '' || $type === 'all') {
        return '';
    }
    $needles = [$value];
    $column = $schoolAlias . '.college';
    if ($type === 'college') {
        if ($value === 'GRAD') {
            $needles[] = 'Graduate';
        }
        require_once __DIR__ . '/csu_programs.php';
        $catalog = csuCollegeCatalog();
        if (!empty($catalog[$value]['name'])) {
            $needles[] = $catalog[$value]['name'];
        }
        $stored = attendanceStoredCatalogName($connect, 'college', $value);
        if ($stored !== '') {
            $needles[] = $stored;
        }
    } elseif ($type === 'program') {
        $column = $schoolAlias . '.program';
        require_once __DIR__ . '/csu_programs.php';
        $program = csuProgramByCode($value);
        if (!empty($program['name'])) {
            $needles[] = $program['name'];
        }
        if (!empty($program['group'])) {
            $needles[] = $program['group'];
        }
        $stored = attendanceStoredCatalogName($connect, 'program', $value);
        if ($stored !== '') {
            $needles[] = $stored;
        }
    } else {
        return '';
    }
    $parts = [];
    foreach ($needles as $needle) {
        $safe = mysqli_real_escape_string($connect, $needle);
        $parts[] = "$column = '$safe' OR $column LIKE '%$safe%'";
    }
    return ' AND (' . implode(' OR ', $parts) . ')';
}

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
    $school = attendanceAdminSchoolMatchSql($connect, $schoolAlias);
    if ($school !== '') {
        $schoolBody = preg_replace('/^\s*AND\s+/i', '', $school);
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
        . attendanceAdminSchoolMatchSql($connect, $schoolAlias);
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

function attendanceAdminQueueDeleteRequest($connect, $requestedBy, $requestedByUsername, $targetType, $targetId, $targetLabel, $reason) {
    $requestedBy = (int)$requestedBy;
    $targetId = (int)$targetId;
    $targetType = trim((string)$targetType);
    $requestedByUsername = trim((string)$requestedByUsername);
    $targetLabel = trim((string)$targetLabel);
    $reason = trim((string)$reason);
    if (!$connect || $requestedBy <= 0 || $targetId <= 0 || $targetType === '' || $targetLabel === '') {
        return ['ok' => false, 'error' => 'save'];
    }
    if (strlen($reason) > 500) {
        $reason = substr($reason, 0, 500);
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
