<?php

function ensureAttendanceAdminScopes($connect) {
    if (!$connect) {
        return;
    }
    @mysqli_query(
        $connect,
        "CREATE TABLE IF NOT EXISTS attendance_admin_scopes (
            user_id INT NOT NULL PRIMARY KEY,
            organization_name VARCHAR(255) NOT NULL,
            scope_type ENUM('all','college','program') NOT NULL,
            scope_value VARCHAR(80) NOT NULL DEFAULT '',
            created_by INT NOT NULL DEFAULT 0,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
}

function attendanceRegisteredOrganizations($connect) {
    if (!$connect) {
        return [];
    }
    ensureAttendanceAdminScopes($connect);
    $names = [];
    $res = @mysqli_query($connect, "SELECT DISTINCT organization_name FROM attendance_admin_scopes WHERE TRIM(organization_name) <> '' ORDER BY organization_name");
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $names[] = (string)$row['organization_name'];
        }
    }
    $scope = attendanceAdminScopeForSession($connect);
    if ($scope && trim((string)($scope['organization_name'] ?? '')) !== '') {
        $own = (string)$scope['organization_name'];
        $names = array_values(array_filter($names, function ($name) use ($own) {
            return strcasecmp($name, $own) === 0;
        }));
        if (!$names) {
            $names = [$own];
        }
    }
    return $names;
}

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
    $sql = "SELECT user_id, organization_name, scope_type, scope_value FROM attendance_admin_scopes WHERE user_id = ? LIMIT 1";
    if ($stmt = mysqli_prepare($connect, $sql)) {
        mysqli_stmt_bind_param($stmt, 'i', $userId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $row = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);
        return $row ?: null;
    }
    return null;
}

function attendanceAdminScopeLabel($scope) {
    if (!$scope) {
        return '';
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
    return " AND $userAlias.role IN ('User','Student') AND $userAlias.approval_status = 'Approved'"
        . attendanceAdminSchoolMatchSql($connect, $schoolAlias);
}

function attendanceAdminUserInScope($connect, $targetUserId) {
    $scope = attendanceAdminScopeForSession($connect);
    if (!$scope) {
        return true;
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
    $organization = strtolower(trim((string)($scope['organization_name'] ?? '')));
    if ($organization === '') {
        return $rows;
    }
    return array_values(array_filter($rows, function ($row) use ($organization) {
        return strtolower(trim((string)($row['organization_name'] ?? ''))) === $organization;
    }));
}
