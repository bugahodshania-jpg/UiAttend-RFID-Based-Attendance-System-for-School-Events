<?php
require_once __DIR__ . '/../../server/attendance_events.php';
require_once __DIR__ . '/../../server/actor_password_proof.php';
require_once __DIR__ . '/../../server/superadmin_deletion.php';

if ($connect) {
    ensureAttendanceEventsTable($connect);
    ensureAttendanceEventHistoryTable($connect);
}

$adminScope = function_exists('attendanceAdminScopeForSession') ? attendanceAdminScopeForSession($connect) : null;
$isEventAdmin = ($authRole ?? '') === 'Admin';
$isEventSuperAdmin = ($authRole ?? '') === 'SuperAdmin';
$showEventRequests = ($_GET['view'] ?? '') === 'requests' && ($isEventAdmin || $isEventSuperAdmin);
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
$eventReviewError = '';
if (empty($_SESSION['event_review_token'])) {
    $_SESSION['event_review_token'] = bin2hex(random_bytes(32));
}
if (isset($_GET['saved'])) {
    $eventToast = 'added';
} elseif (isset($_GET['updated'])) {
    $eventToast = 'updated';
} elseif (isset($_GET['deleted'])) {
    $eventToast = 'deleted';
} elseif (isset($_GET['requested'])) {
    $eventToast = 'requested';
} elseif (($_GET['reviewed'] ?? '') === 'approved') {
    $eventToast = 'approved';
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
    'delete_duplicate' => 'A deletion request for this schedule is already waiting for the Super Admin.',
    'proof' => 'Enter a reason and attach a PDF, JPEG, or PNG proof file no larger than 5 MB.',
    'reason' => 'Explain the reason in at least 20 characters and three words.',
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

if ($isEventAdmin && isset($_GET['edit_request'])) {
    $requestToRevise = getAttendanceEvent($connect, (int)$_GET['edit_request']);
    if ($adminScope && $requestToRevise && (int)$requestToRevise['configured_by'] === (int)$userId
        && (int)$requestToRevise['requested_by_admin'] === 1 && in_array($requestToRevise['review_state'], ['Denied', 'Cancelled'], true)
        && attendanceAdminOwnsOrganizationName($connect, $requestToRevise['organization_name'] ?? '')) {
        $eventFormMode = 'edit';
        $eventFormId = (int)$requestToRevise['id'];
        $eventFormOpen = true;
        $eventFormOld = $requestToRevise;
        foreach (['time_start', 'time_late', 'time_absent'] as $timeField) {
            $eventFormOld[$timeField] = attendanceEventTimeInput($requestToRevise[$timeField] ?? '');
        }
        $eventFormConfiguredBy = (string)($requestToRevise['configured_by_user_id'] ?? $configuredByUserId);
    }
}

if ($postAction === 'cancel_event_request') {
    $showEventRequests = true;
    if (!$isEventAdmin || !hash_equals((string)$_SESSION['event_review_token'], (string)($_POST['review_token'] ?? ''))) {
        $eventReviewError = 'This cancellation is not allowed. Refresh the page and try again.';
    } else {
        $requestId = (int)($_POST['event_id'] ?? 0);
        if (!consumeActorPasswordProof($_POST['password_proof'] ?? '', (int)$userId, 'cancel_event_request', $requestId)) {
            $eventReviewError = 'Confirm your password before cancelling this request.';
        } else {
            $requestToCancel = getAttendanceEvent($connect, $requestId);
            $cancelResult = cancelAttendanceEventRequest($connect, $requestId, (int)$userId);
            if (!empty($cancelResult['ok'])) {
                logSystem($connect, (int)$userId, $authUsername ?? '', $authRole ?? '', 'System',
                    'Cancelled event request: ' . attendanceEventNormalizeName($requestToCancel['event_name'] ?? 'event'), 'Success');
                eventConfigRedirect($connect, 'view=requests&cancelled=1');
            }
            $eventReviewError = 'This request is no longer pending or could not be cancelled. Refresh the page and try again.';
        }
    }
} elseif ($postAction === 'approve_event_request' || $postAction === 'deny_event_request') {
    $showEventRequests = true;
    if (!$isEventSuperAdmin || !hash_equals((string)$_SESSION['event_review_token'], (string)($_POST['review_token'] ?? ''))) {
        $eventReviewError = 'This review action is not allowed. Refresh the page and try again.';
    } else {
        $reviewId = (int)($_POST['event_id'] ?? 0);
        $decision = $postAction === 'approve_event_request' ? 'Approved' : 'Denied';
        $beforeReview = getAttendanceEvent($connect, $reviewId);
        $reviewResult = reviewAttendanceEventRequest($connect, $reviewId, $decision, $_POST['reason'] ?? '', (int)$userId);
        if (!empty($reviewResult['ok'])) {
            $reviewName = attendanceEventNormalizeName($beforeReview['event_name'] ?? 'event');
            logSystem($connect, (int)$userId, $authUsername ?? '', $authRole ?? '', 'System', $decision . ' event request: ' . $reviewName, 'Success');
            if ($decision === 'Approved') {
                $afterReview = getAttendanceEvent($connect, $reviewId);
                $actor = ['user_id' => (int)$userId, 'public_user_id' => (string)$configuredByUserId, 'username' => (string)($authUsername ?? ''), 'role' => 'SuperAdmin'];
                logAttendanceEventHistory($connect, $reviewId, 'Updated', $actor,
                    attendanceEventHistoryDiff(attendanceEventHistorySnapshot($beforeReview), attendanceEventHistorySnapshot($afterReview)),
                    'Approved event request: ' . $reviewName);
            }
            $reviewRedirect = $decision === 'Approved'
                ? 'reviewed=approved&when=' . rawurlencode(attendanceEventWhenBucket($beforeReview['event_date'] ?? ''))
                : 'view=requests&reviewed=denied';
            eventConfigRedirect($connect, $reviewRedirect);
        }
        $eventReviewError = ($reviewResult['error'] ?? '') === 'reason'
            ? 'Enter a reason of 500 characters or fewer before denying the request.'
            : 'This request is no longer pending or could not be reviewed. Refresh the page and try again.';
    }
} elseif ($postAction === 'add_schedule' || $postAction === 'update_schedule') {
    $eventFormOld = $_POST;
    $eventFormId = (int)($_POST['event_id'] ?? 0);
    $eventFormMode = $postAction === 'update_schedule' ? 'edit' : 'add';
    $payload = [
        'event_name' => $_POST['event_name'] ?? '',
        'organization_name' => ($authRole ?? '') === 'Admin' ? ($adminScope['organization_name'] ?? '') : ($_POST['organization_name'] ?? ''),
        'event_date' => $_POST['event_date'] ?? '',
        'session' => $_POST['session'] ?? '',
        'attendance_type' => $_POST['attendance_type'] ?? '',
        'time_start' => $_POST['time_start'] ?? '',
        'time_late' => $_POST['time_late'] ?? '',
        'time_absent' => $_POST['time_absent'] ?? '',
        'status' => $isEventAdmin ? 'Pending' : ($_POST['status'] ?? $defaultEventStatus),
        'configured_by' => $userId ?? 0,
        'configured_by_user_id' => $configuredByUserId,
        'requested_by_admin' => $isEventAdmin,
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
    } elseif ($isEventAdmin && $eventFormMode === 'edit') {
        $existingEvent = getAttendanceEvent($connect, $eventFormId);
        if (!$adminScope || !$existingEvent || !attendanceAdminOwnsOrganizationName($connect, $existingEvent['organization_name'] ?? '')
            || ((int)($existingEvent['requested_by_admin'] ?? 0) === 1 && ($existingEvent['review_state'] ?? '') !== 'Approved'
                && (int)($existingEvent['configured_by'] ?? 0) !== (int)$userId)) {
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
        logSystem(
            $connect,
            (int)($userId ?? 0),
            $authUsername ?? '',
            $authRole ?? '',
            'System',
            $logVerb . $savedName,
            'Success'
        );
        eventConfigRedirect($connect, $isEventAdmin ? 'view=requests&submitted=1' : ($eventFormMode === 'edit' ? 'updated=1' : 'saved=1'));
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
    if ($isEventAdmin) {
        if (!$adminScope || !$existingEvent || !attendanceAdminOwnsOrganizationName($connect, $existingEvent['organization_name'] ?? '')) {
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
                (string)($_POST['reason'] ?? ''),
                $_FILES['proof'] ?? null
            );
            if (!empty($result['ok'])) {
                logSystem($connect, (int)($userId ?? 0), $authUsername ?? '', $authRole ?? '', 'System', 'Requested deletion of attendance schedule: ' . $label, 'Success');
                eventConfigRedirect($connect, 'requested=1');
            }
        }
    } else {
        $deleteReason = trim((string)($_POST['reason'] ?? ''));
        if (superAdminDeletionReasonError($deleteReason) !== null) {
            $result = ['ok' => false, 'error' => 'reason'];
        } elseif (!ensureSuperAdminDeletionTable($connect) || !mysqli_begin_transaction($connect)) {
            $result = ['ok' => false, 'error' => 'save'];
        } else {
            $result = deleteAttendanceEvent($connect, $deleteId);
            $label = $existingEvent ? trim((string)($existingEvent['event_name'] ?? 'Schedule')) . ' · ' . (string)($existingEvent['event_date'] ?? '') : 'Schedule';
            $saved = !empty($result['ok']) && recordSuperAdminDeletion($connect, (int)$userId, (string)$authUsername, 'attendance_event', $deleteId, $label, $deleteReason);
            if (!$saved || !mysqli_commit($connect)) {
                mysqli_rollback($connect);
                $result = ['ok' => false, 'error' => 'save'];
            }
        }
    }
    if (!empty($result['ok'])) {
        logSystem(
            $connect,
            (int)($userId ?? 0),
            $authUsername ?? '',
            $authRole ?? '',
            'System',
            superAdminDeletionLogDescription('Deleted attendance schedule: ' . attendanceEventNormalizeName($result['event_name'] ?? 'event'), $deleteReason ?? ''),
            'Success'
        );
        eventConfigRedirect($connect, 'deleted=1');
    }
    $errorKey = $result['error'] ?? 'save';
    $eventFormError = $eventErrorMessages[$errorKey === 'duplicate' ? 'delete_duplicate' : $errorKey] ?? $eventErrorMessages['save'];
}

$attendanceEvents = $showEventRequests ? [] : listAttendanceEvents($connect);
$eventRequests = $showEventRequests ? listAttendanceEventRequests($connect, $isEventAdmin ? (int)$userId : null) : [];
$eventHistoryById = listAttendanceEventHistoryMap($connect, $attendanceEvents);
if ($connect) {
    mysqli_close($connect);
    $connect = null;
}

$attendancePageTitle = 'Event Configuration | UiAttend';
$attendanceTopbar = 'Event Configuration';
$attendanceBadge = 'ATTENDANCE';
$attendanceHeadingHtml = 'Event <span class="gradient-text">Configuration</span>';
$attendanceSubtitle = $showEventRequests
    ? ($isEventSuperAdmin ? 'Review event requests from organization admins.' : 'Track event requests sent for Super Admin approval.')
    : ($isEventAdmin ? 'View approved schedules and request events for your organization.' : 'Set up events, schedules, and attendance windows.');
$attendanceCustomMain = __DIR__ . ($showEventRequests ? '/event_configuration_requests.php' : '/event_configuration_main.php');
$attendanceCustomFooter = __DIR__ . ($showEventRequests ? '/event_configuration_request_modal.php' : '/event_configuration_modal.php');
$attendanceExtraCss = [
    '../../css/shared/event_configuration.css?v=2.4',
    '../../css/shared/row-menu.css?v=1.0',
    '../../css/shared/deletion_proof.css?v=1.5',
    '../../css/shared/superadmin_deletion_reason.css?v=1',
];
$attendanceExtraJs = [
    '../../javascript/shared_row_menu.js?v=1.0',
    '../../javascript/shared/deletion_proof.js?v=1.1',
    '../../javascript/shared/deletion_reason.js?v=1.0',
];
if ($showEventRequests && $isEventAdmin) {
    $attendanceExtraJs[] = '../../javascript/shared_password_confirm.js?v=5';
}
$attendanceExtraJs[] = $showEventRequests
    ? '../../javascript/shared/event_configuration_requests.js?v=1.5'
    : '../../javascript/shared/event_configuration.js?v=2.0.1';

if (!function_exists('eventConfigOld')) {
    function eventConfigOld($key, $default = '') {
        global $eventFormOld;
        if (isset($eventFormOld[$key]) && (string)$eventFormOld[$key] !== '') {
            return (string)$eventFormOld[$key];
        }
        return $default;
    }
}
