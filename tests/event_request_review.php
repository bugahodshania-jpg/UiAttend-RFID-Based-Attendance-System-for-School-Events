<?php
// Run with a local MySQL connection. All test tables are temporary to this session.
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

function checkEventRequest($condition, $message) {
    if (!$condition) throw new RuntimeException($message);
}
function testEventPayload($name, $actor, $publicId, $isAdmin) {
    return [
        'event_name' => $name,
        'organization_name' => 'Test Organization',
        'event_date' => '2026-11-15',
        'session' => 'Morning',
        'attendance_type' => 'IN',
        'time_start' => '08:00',
        'time_late' => '08:15',
        'time_absent' => '08:30',
        'configured_by' => $actor,
        'configured_by_user_id' => $publicId,
        'status' => $isAdmin ? 'Pending' : 'Approved',
        'requested_by_admin' => $isAdmin,
    ];
}

try {
    checkEventRequest(mysqli_query($db, 'CREATE TEMPORARY TABLE users (id INT PRIMARY KEY, role VARCHAR(30) NOT NULL)'), 'Could not create temporary users table.');
    checkEventRequest(mysqli_query($db, "INSERT INTO users VALUES (900001, 'Admin'), (900002, 'SuperAdmin')"), 'Could not insert test users.');
    $legacy = "CREATE TEMPORARY TABLE attendance_events (
        id INT AUTO_INCREMENT PRIMARY KEY,
        event_name VARCHAR(150) NOT NULL,
        organization_name VARCHAR(150) NOT NULL,
        event_date DATE NOT NULL,
        session ENUM('Morning','Afternoon','Evening') NOT NULL,
        attendance_type ENUM('IN','OUT') NOT NULL,
        time_start TIME NOT NULL,
        time_late TIME NOT NULL,
        time_absent TIME NOT NULL,
        configured_by INT NOT NULL,
        configured_by_user_id VARCHAR(9) NOT NULL,
        schedule_key CHAR(64) NOT NULL,
        status ENUM('Pending','Approved') NOT NULL DEFAULT 'Pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_schedule_key (schedule_key)
    )";
    checkEventRequest(mysqli_query($db, $legacy), 'Could not create temporary legacy events table.');
    $insert = "INSERT INTO attendance_events
        (event_name, organization_name, event_date, session, attendance_type, time_start, time_late, time_absent, configured_by, configured_by_user_id, schedule_key, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($db, $insert);
    foreach ([['Legacy Admin Request', 900001, 'ADMTEST01'], ['Super Admin Schedule', 900002, 'SUPTEST01']] as $seed) {
        $payload = testEventPayload($seed[0], $seed[1], $seed[2], true);
        $key = attendanceEventScheduleKeyForTest($payload);
        mysqli_stmt_bind_param($stmt, 'ssssssssisss', $payload['event_name'], $payload['organization_name'], $payload['event_date'],
            $payload['session'], $payload['attendance_type'], $payload['time_start'], $payload['time_late'], $payload['time_absent'],
            $payload['configured_by'], $payload['configured_by_user_id'], $key, $payload['status']);
        checkEventRequest(mysqli_stmt_execute($stmt), 'Could not seed legacy event.');
    }
    mysqli_stmt_close($stmt);
    require_once __DIR__ . '/../server/attendance_events.php';
    ensureAttendanceEventsTable($db);
    $main = listAttendanceEvents($db);
    $requests = listAttendanceEventRequests($db);
    checkEventRequest(count($main) === 1 && $main[0]['event_name'] === 'Super Admin Schedule', 'Legacy Admin request was not separated.');
    checkEventRequest(count($requests) === 1 && $requests[0]['event_name'] === 'Legacy Admin Request', 'Legacy request was not found.');

    $approved = createAttendanceEvent($db, testEventPayload('Approve Me', 900001, 'ADMTEST01', true));
    checkEventRequest(!empty($approved['ok']), 'Could not create Admin request.');
    $approvedId = (int)$approved['id'];
    checkEventRequest(!empty(reviewAttendanceEventRequest($db, $approvedId, 'Approved', '', 900002)['ok']), 'Approval failed.');
    checkEventRequest(getAttendanceEvent($db, $approvedId)['status'] === 'Approved', 'Approval did not activate the schedule.');
    checkEventRequest(count(listAttendanceEvents($db)) === 2, 'Approved request did not move to main list.');
    checkEventRequest(empty(reviewAttendanceEventRequest($db, $approvedId, 'Approved', '', 900002)['ok']), 'Repeated approval was accepted.');

    $denied = createAttendanceEvent($db, testEventPayload('Deny Me', 900001, 'ADMTEST01', true));
    checkEventRequest(!empty($denied['ok']), 'Could not create request for denial.');
    $deniedId = (int)$denied['id'];
    checkEventRequest(empty(reviewAttendanceEventRequest($db, $deniedId, 'Denied', '', 900002)['ok']), 'Blank denial reason was accepted.');
    checkEventRequest(!empty(reviewAttendanceEventRequest($db, $deniedId, 'Denied', 'The venue is unavailable.', 900002)['ok']), 'Denial failed.');
    $deniedRow = getAttendanceEvent($db, $deniedId);
    checkEventRequest($deniedRow['review_state'] === 'Denied' && $deniedRow['denial_reason'] === 'The venue is unavailable.', 'Denial reason was not saved.');
    checkEventRequest(count(listAttendanceEvents($db)) === 2 && count(listAttendanceEventRequests($db, 900001)) === 2, 'Denied request appeared in main list.');
    $eventRequests = listAttendanceEventRequests($db, 900001);
    $isEventSuperAdmin = false;
    $isEventAdmin = true;
    $eventReviewError = '';
    ob_start();
    include __DIR__ . '/../views/shared/event_configuration_requests.php';
    $adminRequestHtml = ob_get_clean();
    checkEventRequest(strpos($adminRequestHtml, 'Revise') !== false, 'Denied request cannot be revised.');

    $revised = updateAttendanceEvent($db, $deniedId, testEventPayload('Deny Me', 900001, 'ADMTEST01', true));
    $revisedRow = getAttendanceEvent($db, $deniedId);
    checkEventRequest(!empty($revised['ok']) && $revisedRow['review_state'] === 'Pending' && $revisedRow['denial_reason'] === null, 'Revised denied request did not return to review.');

    $updated = updateAttendanceEvent($db, $approvedId, testEventPayload('Approve Me', 900001, 'ADMTEST01', true));
    checkEventRequest(!empty($updated['ok']) && getAttendanceEvent($db, $approvedId)['review_state'] === 'Pending', 'Admin edit did not return to review.');
    checkEventRequest(count(listAttendanceEvents($db)) === 1, 'Edited request stayed in the main list.');

    $cancelled = createAttendanceEvent($db, testEventPayload('Cancel Me', 900001, 'ADMTEST01', true));
    checkEventRequest(!empty($cancelled['ok']), 'Could not create request for cancellation.');
    $cancelledId = (int)$cancelled['id'];
    checkEventRequest(empty(cancelAttendanceEventRequest($db, $cancelledId, 900002)['ok']), 'Another user cancelled the request.');
    checkEventRequest(!empty(cancelAttendanceEventRequest($db, $cancelledId, 900001)['ok']), 'Cancellation failed.');
    checkEventRequest(getAttendanceEvent($db, $cancelledId)['review_state'] === 'Cancelled', 'Cancellation status was not saved.');
    checkEventRequest(empty(cancelAttendanceEventRequest($db, $cancelledId, 900001)['ok']), 'Repeated cancellation was accepted.');
    checkEventRequest(empty(reviewAttendanceEventRequest($db, $cancelledId, 'Approved', '', 900002)['ok']), 'Cancelled request was approved.');
    checkEventRequest(count(listAttendanceEventRequests($db, 900001)) === 4 && count(listAttendanceEventRequests($db)) === 3, 'Cancelled request visibility is incorrect.');

    $eventRequests = listAttendanceEventRequests($db);
    $isEventSuperAdmin = true;
    $isEventAdmin = false;
    $eventReviewError = '';
    $_SESSION['event_review_token'] = 'test-review-token';
    ob_start();
    include __DIR__ . '/../views/shared/event_configuration_requests.php';
    include __DIR__ . '/../views/shared/event_configuration_request_modal.php';
    $superHtml = ob_get_clean();
    checkEventRequest(strpos($superHtml, 'Approve event') !== false && strpos($superHtml, 'Deny request') !== false, 'Super Admin review controls did not render.');
    $isEventSuperAdmin = false;
    $isEventAdmin = true;
    ob_start();
    include __DIR__ . '/../views/shared/event_configuration_request_modal.php';
    $adminHtml = ob_get_clean();
    checkEventRequest(strpos($adminHtml, 'Approve event') === false && strpos($adminHtml, 'Deny request') === false, 'Admin received review controls.');
    checkEventRequest(strpos($adminHtml, 'Cancel request') !== false, 'Admin cancellation control did not render.');
    checkEventRequest(strpos($adminHtml, 'data-password-intent="cancel_event_request"') !== false, 'Cancellation form does not require password confirmation.');
    echo "Event request integration checks passed.\n";
} finally {
    mysqli_close($db);
}

function attendanceEventScheduleKeyForTest($payload) {
    return hash('sha256', strtolower($payload['event_name']) . "\n" . strtolower($payload['organization_name']) . "\n" .
        $payload['event_date'] . "\n" . $payload['session'] . "\n" . $payload['attendance_type']);
}
