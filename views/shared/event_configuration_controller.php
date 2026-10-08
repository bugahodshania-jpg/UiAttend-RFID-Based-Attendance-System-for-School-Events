<?php
require_once __DIR__ . '/../../server/attendance_events.php';

if ($connect) {
    ensureAttendanceEventsTable($connect);
    ensureAttendanceEventHistoryTable($connect);
}

$adminScope = function_exists('attendanceAdminScopeForSession') ? attendanceAdminScopeForSession($connect) : null;
$registeredOrganizations = function_exists('attendanceRegisteredOrganizations') ? attendanceRegisteredOrganizations($connect) : [];
$defaultEventStatus = $defaultEventStatus ?? 'Pending';
$configuredByUserId = $publicUserId ?? '';
$eventFormOld = [];
$eventFormError = '';
$eventFormOpen = false;
$eventFormMode = 'add';
$eventFormId = 0;
$eventFormConfiguredBy = $configuredByUserId;
$eventToast = '';
if (isset($_GET['saved'])) {
    $eventToast = 'added';
} elseif (isset($_GET['updated'])) {
    $eventToast = 'updated';
} elseif (isset($_GET['deleted'])) {
    $eventToast = 'deleted';
} elseif (isset($_GET['requested'])) {
    $eventToast = 'requested';
}

$eventErrorMessages = [
    'required' => 'Please complete all schedule fields.',
    'length' => 'Event and organization names must be 150 characters or fewer.',
    'date' => 'Enter a valid event date.',
    'session' => 'Choose Morning, Afternoon, or Evening.',
    'type' => 'Choose IN or OUT.',
    'status' => 'Choose Approved or Pending.',
    'time' => 'Enter valid times for Start, Late, and Absent.',
    'window' => 'Time Start must be earlier than Late, and Late must be earlier than Absent.',
    'configurer' => 'Your user ID could not be loaded. Please sign in again.',
    'duplicate' => 'This schedule already exists for the same event, organization, date, session, and type.',
    'missing' => 'The selected schedule could not be found.',
    'notfound' => 'The selected schedule could not be found.',
    'save' => 'Could not save the schedule. Please try again.',
    'organization' => 'Choose a registered organization.',
    'forbidden' => 'You can only change schedules for your own organization.',
    'duplicate' => 'A deletion request for this schedule is already waiting for the Super Admin.',
];

if (!function_exists('eventConfigRedirect')) {
    function eventConfigRedirect($connect, $query) {
        if ($connect) {
            mysqli_close($connect);
        }
        header('Location: Event_configuration.php?' . $query);
        exit();
    }
}

$postAction = $_SERVER['REQUEST_METHOD'] === 'POST' ? (string)($_POST['action'] ?? '') : '';

if ($postAction === 'add_schedule' || $postAction === 'update_schedule') {
    $eventFormOld = $_POST;
    $eventFormId = (int)($_POST['event_id'] ?? 0);
    $eventFormMode = $postAction === 'update_schedule' ? 'edit' : 'add';
    $payload = [
        'event_name' => $_POST['event_name'] ?? '',
        'organization_name' => ($adminScope['organization_name'] ?? '') !== '' ? $adminScope['organization_name'] : ($_POST['organization_name'] ?? ''),
        'event_date' => $_POST['event_date'] ?? '',
        'session' => $_POST['session'] ?? '',
        'attendance_type' => $_POST['attendance_type'] ?? '',
        'time_start' => $_POST['time_start'] ?? '',
        'time_late' => $_POST['time_late'] ?? '',
        'time_absent' => $_POST['time_absent'] ?? '',
        'status' => $adminScope ? 'Pending' : ($_POST['status'] ?? $defaultEventStatus),
        'configured_by' => $userId ?? 0,
        'configured_by_user_id' => $configuredByUserId,
    ];
    $chosenOrganization = (string)$payload['organization_name'];
    $organizationAllowed = false;
    foreach ($registeredOrganizations as $registeredName) {
        if (strcasecmp($registeredName, $chosenOrganization) === 0) {
            $payload['organization_name'] = $registeredName;
            $organizationAllowed = true;
            break;
        }
    }

    if (!$organizationAllowed) {
        $result = ['ok' => false, 'error' => 'organization'];
    } elseif ($adminScope && $eventFormMode === 'edit') {
        $existingEvent = getAttendanceEvent($connect, $eventFormId);
        if (!$existingEvent || !attendanceAdminOwnsOrganizationName($connect, $existingEvent['organization_name'] ?? '')) {
            $result = ['ok' => false, 'error' => 'forbidden'];
        } else {
            $beforeEvent = $existingEvent;
            $result = updateAttendanceEvent($connect, $eventFormId, $payload);
        }
    } elseif ($eventFormMode === 'edit') {
        $beforeEvent = getAttendanceEvent($connect, $eventFormId);
        $result = updateAttendanceEvent($connect, $eventFormId, $payload);
    } else {
        $beforeEvent = null;
        $result = createAttendanceEvent($connect, $payload);
    }

    if (!empty($result['ok'])) {
        $savedName = attendanceEventNormalizeName($_POST['event_name'] ?? 'event');
        $actor = [
            'user_id' => (int)($userId ?? 0),
            'public_user_id' => (string)$configuredByUserId,
            'username' => (string)($authUsername ?? ''),
            'role' => (string)($authRole ?? ''),
        ];
        if ($eventFormMode === 'edit') {
            $afterEvent = getAttendanceEvent($connect, $eventFormId);
            $changes = attendanceEventHistoryDiff(
                attendanceEventHistorySnapshot($beforeEvent),
                attendanceEventHistorySnapshot($afterEvent)
            );
            if ($changes) {
                logAttendanceEventHistory(
                    $connect,
                    $eventFormId,
                    'Updated',
                    $actor,
                    $changes,
                    'Updated attendance schedule: ' . $savedName
                );
            }
        } else {
            $newId = (int)($result['id'] ?? 0);
            $afterEvent = $newId > 0 ? getAttendanceEvent($connect, $newId) : null;
            logAttendanceEventHistory(
                $connect,
                $newId,
                'Created',
                $actor,
                attendanceEventHistoryInitialChanges(attendanceEventHistorySnapshot($afterEvent ?: $payload)),
                'Added attendance schedule: ' . $savedName
            );
        }
        $logVerb = $eventFormMode === 'edit' ? 'Updated attendance schedule: ' : 'Added attendance schedule: ';
        logActivity(
            $connect,
            (int)($userId ?? 0),
            $authUsername ?? '',
            $authRole ?? '',
            'System',
            $logVerb . $savedName,
            'Success'
        );
        eventConfigRedirect($connect, $eventFormMode === 'edit' ? 'updated=1' : 'saved=1');
    }

    $errorKey = $result['error'] ?? 'save';
    $eventFormError = $eventErrorMessages[$errorKey] ?? $eventErrorMessages['save'];
    $eventFormOpen = true;
    if ($eventFormMode === 'edit') {
        $existing = getAttendanceEvent($connect, $eventFormId);
        if ($existing) {
            $eventFormConfiguredBy = (string)($existing['configured_by_user_id'] ?? $configuredByUserId);
        }
    }
} elseif ($postAction === 'delete_schedule' || $postAction === 'request_delete_schedule') {
    $deleteId = (int)($_POST['event_id'] ?? 0);
    $existingEvent = getAttendanceEvent($connect, $deleteId);
    if ($adminScope) {
        if (!$existingEvent || !attendanceAdminOwnsOrganizationName($connect, $existingEvent['organization_name'] ?? '')) {
            $result = ['ok' => false, 'error' => 'forbidden'];
        } else {
            $label = trim((string)($existingEvent['event_name'] ?? 'Schedule')) . ' · ' . trim((string)($existingEvent['event_date'] ?? '')) . ' · ' . trim((string)($existingEvent['session'] ?? ''));
            $result = attendanceAdminQueueDeleteRequest(
                $connect,
                (int)($userId ?? 0),
                (string)($authUsername ?? ''),
                'attendance_event',
                $deleteId,
                $label,
                (string)($_POST['reason'] ?? '')
            );
            if (!empty($result['ok'])) {
                logActivity($connect, (int)($userId ?? 0), $authUsername ?? '', $authRole ?? '', 'System', 'Requested deletion of attendance schedule: ' . $label, 'Success');
                eventConfigRedirect($connect, 'requested=1');
            }
        }
    } else {
        $result = deleteAttendanceEvent($connect, $deleteId);
    }
    if (!empty($result['ok'])) {
        logActivity(
            $connect,
            (int)($userId ?? 0),
            $authUsername ?? '',
            $authRole ?? '',
            'System',
            'Deleted attendance schedule: ' . attendanceEventNormalizeName($result['event_name'] ?? 'event'),
            'Success'
        );
        eventConfigRedirect($connect, 'deleted=1');
    }
    $errorKey = $result['error'] ?? 'save';
    $eventFormError = $eventErrorMessages[$errorKey] ?? $eventErrorMessages['save'];
}

$attendanceEvents = listAttendanceEvents($connect);
$eventHistoryById = listAttendanceEventHistoryMap($connect, $attendanceEvents);
if ($connect) {
    mysqli_close($connect);
    $connect = null;
}

$attendancePageTitle = 'Event Configuration | UiAttend';
$attendanceTopbar = 'Event Configuration';
$attendanceBadge = 'ATTENDANCE';
$attendanceHeadingHtml = 'Event <span class="gradient-text">Configuration</span>';
$attendanceSubtitle = $adminScope
    ? 'View every organization schedule, then add your own. New and edited schedules wait for Super Admin approval.'
    : 'Set up events, schedules, and attendance windows for your organization.';
$attendanceCustomMain = __DIR__ . '/event_configuration_main.php';
$attendanceCustomFooter = __DIR__ . '/event_configuration_modal.php';
$attendanceExtraCss = ['../../css/shared/event_configuration.css?v=1.6'];
$attendanceExtraJs = ['../../javascript/shared/event_configuration.js?v=1.5'];

if (!function_exists('eventConfigOld')) {
    function eventConfigOld($key, $default = '') {
        global $eventFormOld;
        if (isset($eventFormOld[$key]) && (string)$eventFormOld[$key] !== '') {
            return (string)$eventFormOld[$key];
        }
        return $default;
    }
}
