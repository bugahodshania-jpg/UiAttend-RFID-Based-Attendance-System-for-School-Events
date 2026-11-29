<?php
require __DIR__ . '/_attendance_bootstrap.php';
require_once __DIR__ . '/../../server/attendance_admin_scope.php';
require_once __DIR__ . '/../../server/csu_programs.php';

$orgRegError = '';
$orgRegNotice = '';
$orgRegNoticeTitle = '';
$orgRegOld = [];
$orgEditError = '';
$orgEditOld = [];
$orgAdminsOpenId = 0;   // reopen the Admins modal for this organization after an add/remove
$orgAdminsError = '';
$orgRegCatalog = csuCollegeCatalog();
$orgRegRows = [];
$orgAssignableUsers = [];

function orgRegUserLabel($connect, $id) {
    $label = '';
    if ($stmt = mysqli_prepare($connect, "SELECT first_name, last_name, username FROM users WHERE id = ? LIMIT 1")) {
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if ($res && $row = mysqli_fetch_assoc($res)) {
            $label = trim($row['first_name'] . ' ' . $row['last_name']) . ' (@' . $row['username'] . ')';
        }
        mysqli_stmt_close($stmt);
    }
    return $label;
}

function orgRegOrganizationName($connect, $organizationId) {
    $name = '';
    if ($stmt = mysqli_prepare($connect, "SELECT name FROM attendance_organizations WHERE id = ? LIMIT 1")) {
        mysqli_stmt_bind_param($stmt, 'i', $organizationId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if ($res && $row = mysqli_fetch_assoc($res)) $name = (string)$row['name'];
        mysqli_stmt_close($stmt);
    }
    return $name;
}

if ($connect) {
    ensureAttendanceAdminScopes($connect);
    $isPost = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';

    // Register an organization, optionally with its first admin.
    if ($isPost && isset($_POST['register_org'])) {
        $orgRegOld = [
            'organization_name' => preg_replace('/\s+/', ' ', trim((string)($_POST['organization_name'] ?? ''))),
            'scope_type' => (string)($_POST['scope_type'] ?? 'all'),
            'college' => (string)($_POST['college'] ?? ''),
            'program_college' => (string)($_POST['program_college'] ?? ''),
            'program' => (string)($_POST['program'] ?? ''),
            'admin_user_id' => (int)($_POST['admin_user_id'] ?? 0),
        ];
        $scopeType = $orgRegOld['scope_type'];
        if ($orgRegOld['organization_name'] === '' || strlen($orgRegOld['organization_name']) > 150) {
            $orgRegError = 'Enter the organization name (up to 150 characters).';
        } elseif (!in_array($scopeType, ['all', 'college', 'program'], true)) {
            $orgRegError = 'Choose a student scope.';
        } elseif ($scopeType === 'college' && !isset($orgRegCatalog[$orgRegOld['college']])) {
            $orgRegError = 'Choose a college.';
        } elseif ($scopeType === 'program' && (!isset($orgRegCatalog[$orgRegOld['program_college']]) || !csuProgramBelongsToCollege($orgRegOld['program'], $orgRegOld['program_college']))) {
            $orgRegError = 'Choose the college, then a program from that college.';
        }

        if ($orgRegError === '') {
            $exists = false;
            if ($stmt = mysqli_prepare($connect, "SELECT id FROM attendance_organizations WHERE LOWER(name) = LOWER(?) LIMIT 1")) {
                mysqli_stmt_bind_param($stmt, 's', $orgRegOld['organization_name']);
                mysqli_stmt_execute($stmt);
                $res = mysqli_stmt_get_result($stmt);
                $exists = (bool)($res && mysqli_fetch_assoc($res));
                mysqli_stmt_close($stmt);
            }
            if ($exists) {
                $orgRegError = 'An organization with that name is already registered.';
            }
        }

        if ($orgRegError === '') {
            $scopeValue = $scopeType === 'college' ? $orgRegOld['college'] : ($scopeType === 'program' ? $orgRegOld['program'] : '');
            $newOrgId = 0;
            if ($stmt = mysqli_prepare($connect, "INSERT INTO attendance_organizations (name, scope_type, scope_value, created_by) VALUES (?, ?, ?, ?)")) {
                mysqli_stmt_bind_param($stmt, 'sssi', $orgRegOld['organization_name'], $scopeType, $scopeValue, $userId);
                if (mysqli_stmt_execute($stmt)) $newOrgId = (int)mysqli_insert_id($connect);
                mysqli_stmt_close($stmt);
            }
            if ($newOrgId <= 0) {
                $orgRegError = 'Unable to save this organization. Please try again.';
            } else {
                if (function_exists('logActivity')) {
                    logActivity($connect, $userId, $authUsername, 'SuperAdmin', 'Organization', 'Registered organization ' . $orgRegOld['organization_name'], 'Success');
                }
                $orgRegNoticeTitle = 'Organization registered';
                $orgRegNotice = $orgRegOld['organization_name'] . ' was registered.';
                if ($orgRegOld['admin_user_id'] > 0) {
                    $adminLabel = orgRegUserLabel($connect, $orgRegOld['admin_user_id']);
                    $assigned = attendanceAssignOrganizationAdmin($connect, $newOrgId, $orgRegOld['admin_user_id'], $userId);
                    if (!empty($assigned['ok'])) {
                        $orgRegNotice .= ' ' . $adminLabel . ' is its admin' . (!empty($assigned['promoted']) ? ' and now has Admin access.' : '.');
                        if (function_exists('logActivity')) {
                            logActivity($connect, $userId, $authUsername, 'SuperAdmin', 'Organization', 'Assigned ' . $adminLabel . ' as admin of ' . $orgRegOld['organization_name'], 'Success');
                        }
                    } else {
                        $orgRegNotice .= ' The admin was not assigned: ' . ($assigned['error'] ?? 'unknown error') . ' Use Add admin to try again.';
                    }
                }
                $orgRegOld = [];
            }
        }
    }

    // Add an admin to an organization (from the Admins modal).
    if ($isPost && isset($_POST['add_org_admin'])) {
        $orgAdminsOpenId = (int)($_POST['organization_id'] ?? 0);
        $targetId = (int)($_POST['admin_user_id'] ?? 0);
        $orgName = orgRegOrganizationName($connect, $orgAdminsOpenId);
        if ($orgName === '') {
            $orgAdminsError = 'That organization no longer exists.';
            $orgAdminsOpenId = 0;
        } elseif ($targetId <= 0) {
            $orgAdminsError = 'Choose a user to add as admin.';
        } else {
            $adminLabel = orgRegUserLabel($connect, $targetId);
            $assigned = attendanceAssignOrganizationAdmin($connect, $orgAdminsOpenId, $targetId, $userId);
            if (empty($assigned['ok'])) {
                $orgAdminsError = $assigned['error'] ?? 'Unable to add this admin.';
            } else {
                if (function_exists('logActivity')) {
                    logActivity($connect, $userId, $authUsername, 'SuperAdmin', 'Organization', 'Assigned ' . $adminLabel . ' as admin of ' . $orgName, 'Success');
                }
                $orgRegNoticeTitle = 'Admin added';
                $orgRegNotice = $adminLabel . ' is now an admin of ' . $orgName . (!empty($assigned['promoted']) ? ' and has Admin access.' : '.')
                    . (!empty($assigned['other_organizations']) ? ' They can switch between their organizations from the sidebar.' : '');
            }
        }
    }

    // Remove an admin from their organization.
    if ($isPost && isset($_POST['remove_org_admin'])) {
        $orgAdminsOpenId = (int)($_POST['organization_id'] ?? 0);
        $targetId = (int)($_POST['admin_user_id'] ?? 0);
        $adminLabel = orgRegUserLabel($connect, $targetId);
        $orgName = orgRegOrganizationName($connect, $orgAdminsOpenId);
        $removed = attendanceRemoveOrganizationAdmin($connect, $targetId, $orgAdminsOpenId);
        if (!empty($removed['ok'])) {
            if (function_exists('logActivity')) {
                logActivity($connect, $userId, $authUsername, 'SuperAdmin', 'Organization', 'Removed ' . $adminLabel . ' as admin of ' . $orgName, 'Success');
            }
            $orgRegNoticeTitle = 'Admin removed';
            $orgRegNotice = $adminLabel . ' is no longer an admin of ' . $orgName . '.';
            if ($removed['remaining'] > 0) {
                $orgRegNotice .= ' They are still an admin of ' . $removed['remaining'] . ' other organization' . ($removed['remaining'] === 1 ? '' : 's') . '.';
            } elseif (!empty($removed['demoted'])) {
                $orgRegNotice .= ' Their account is a student account again.';
            }
        } else {
            $orgAdminsError = 'That admin could not be removed. Reload the page and try again.';
        }
    }

    // Edit an organization's name and student scope.
    if ($isPost && isset($_POST['edit_org'])) {
        $orgEditOld = [
            'organization_id' => (int)($_POST['organization_id'] ?? 0),
            'organization_name' => preg_replace('/\s+/', ' ', trim((string)($_POST['organization_name'] ?? ''))),
            'scope_type' => (string)($_POST['scope_type'] ?? 'all'),
            'college' => (string)($_POST['college'] ?? ''),
            'program_college' => (string)($_POST['program_college'] ?? ''),
            'program' => (string)($_POST['program'] ?? ''),
        ];
        $scopeType = $orgEditOld['scope_type'];
        if ($orgEditOld['organization_name'] === '' || strlen($orgEditOld['organization_name']) > 150) {
            $orgEditError = 'Enter the organization name (up to 150 characters).';
        } elseif (!in_array($scopeType, ['all', 'college', 'program'], true)) {
            $orgEditError = 'Choose a student scope.';
        } elseif ($scopeType === 'college' && !isset($orgRegCatalog[$orgEditOld['college']])) {
            $orgEditError = 'Choose a college.';
        } elseif ($scopeType === 'program' && (!isset($orgRegCatalog[$orgEditOld['program_college']]) || !csuProgramBelongsToCollege($orgEditOld['program'], $orgEditOld['program_college']))) {
            $orgEditError = 'Choose the college, then a program from that college.';
        } else {
            $scopeValue = $scopeType === 'college' ? $orgEditOld['college'] : ($scopeType === 'program' ? $orgEditOld['program'] : '');
            $updated = attendanceUpdateOrganization($connect, $orgEditOld['organization_id'], $orgEditOld['organization_name'], $scopeType, $scopeValue);
            if (empty($updated['ok'])) {
                $orgEditError = $updated['error'] ?? 'Unable to save these changes.';
            } else {
                $newName = $orgEditOld['organization_name'];
                $orgRegNoticeTitle = 'Organization updated';
                $orgRegNotice = $newName . ' was updated.';
                if (!empty($updated['renamed'])) {
                    $orgRegNotice = $updated['old_name'] . ' was renamed to ' . $newName . '. '
                        . $updated['events'] . ' event schedule(s) and ' . $updated['records'] . ' attendance record(s) now use the new name.';
                }
                if (function_exists('logActivity')) {
                    logActivity($connect, $userId, $authUsername, 'SuperAdmin', 'Organization', 'Updated organization ' . $updated['old_name'] . (!empty($updated['renamed']) ? ' (renamed to ' . $newName . ')' : ''), 'Success');
                }
                $orgEditOld = [];
            }
        }
    }

    // Delete an organization after the Super Admin re-enters their password.
    if ($isPost && isset($_POST['delete_org'])) {
        $orgEditOld = ['organization_id' => (int)($_POST['organization_id'] ?? 0), 'delete' => true];
        $password = (string)($_POST['confirm_password'] ?? '');
        $hash = '';
        if ($stmt = mysqli_prepare($connect, "SELECT password_hash FROM users WHERE id = ? LIMIT 1")) {
            mysqli_stmt_bind_param($stmt, 'i', $userId);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            if ($res && $row = mysqli_fetch_assoc($res)) $hash = (string)$row['password_hash'];
            mysqli_stmt_close($stmt);
        }
        if ($password === '') {
            $orgEditError = 'Enter your password to delete this organization.';
        } elseif ($hash === '' || !password_verify($password, $hash)) {
            $orgEditError = 'Incorrect password. The organization was not deleted.';
            if (function_exists('logActivity')) {
                logActivity($connect, $userId, $authUsername, 'SuperAdmin', 'Organization', 'Failed password check while deleting organization #' . $orgEditOld['organization_id'], 'Failed');
            }
        } else {
            $deleted = attendanceDeleteOrganization($connect, $orgEditOld['organization_id']);
            if (empty($deleted['ok'])) {
                $orgEditError = $deleted['error'] ?? 'Unable to delete this organization.';
            } else {
                $orgRegNoticeTitle = 'Organization deleted';
                $orgRegNotice = $deleted['name'] . ' was deleted.'
                    . ($deleted['admins_removed'] > 0 ? ' Its ' . $deleted['admins_removed'] . ' admin(s) no longer have organization access.' : '')
                    . ' Past events and attendance records keep its name.';
                if (function_exists('logActivity')) {
                    logActivity($connect, $userId, $authUsername, 'SuperAdmin', 'Organization', 'Deleted organization ' . $deleted['name'], 'Success');
                }
                $orgEditOld = [];
            }
        }
    }

    $orgRegRows = attendanceOrganizationsWithAdmins($connect);
    foreach ($orgRegRows as &$orgRow) {
        $orgRow['usage'] = attendanceOrganizationUsage($connect, $orgRow['name']);
    }
    unset($orgRow);
    $orgAssignableUsers = attendanceAssignableAdminUsers($connect);
}

$attendancePageTitle = 'Organization Registration | UiAttend';
$attendanceTopbar = 'Organization Registration';
$attendanceBadge = 'REGISTRATION';
$attendanceHeadingHtml = 'Registered <span class="gradient-text">Organizations</span>';
$attendanceSubtitle = 'Register organizations and assign their admins.';
$attendanceCustomMain = __DIR__ . '/../shared/organization_registration_main.php';
$attendanceExtraCss = [
    '../../css/shared/event_configuration.css?v=1.6',
    '../../css/shared/attendance_records.css?v=1.8',
    '../../css/shared/row-menu.css?v=1.0',
];
$attendanceExtraJs = ['../../javascript/shared_row_menu.js?v=1.0'];

include __DIR__ . '/_attendance_layout.php';
