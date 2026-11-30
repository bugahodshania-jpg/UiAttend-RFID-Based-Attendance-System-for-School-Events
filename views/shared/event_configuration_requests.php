<?php
$pendingRequestCount = count(array_filter($eventRequests, function ($row) {
    return ($row['review_state'] ?? '') === 'Pending';
}));
?>
<section class="dash-grid">
    <div class="dash-card span-12">
        <div class="dash-card-head">
            <div>
                <h3><?php echo $isEventSuperAdmin ? 'Request Event' : 'My event requests'; ?></h3>
                <p><?php echo $isEventSuperAdmin ? $pendingRequestCount . ' request' . ($pendingRequestCount === 1 ? '' : 's') . ' waiting for review.' : 'Your pending, denied, and cancelled event requests are shown here.'; ?></p>
            </div>
            <a class="event-request-back" href="Event_configuration.php">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5"></path><path d="m12 19-7-7 7-7"></path></svg>
                Back to Event Configuration
            </a>
        </div>
        <?php if ($eventReviewError !== ''): ?>
            <div class="event-request-notice event-request-error" role="alert"><?php echo htmlspecialchars($eventReviewError); ?></div>
        <?php elseif (isset($_GET['submitted'])): ?>
            <div class="event-request-notice" role="status">Event request sent for Super Admin approval.</div>
        <?php elseif (($_GET['reviewed'] ?? '') === 'denied'): ?>
            <div class="event-request-notice" role="status">The event request was denied and the reason was saved.</div>
        <?php elseif (isset($_GET['cancelled'])): ?>
            <div class="event-request-notice" role="status">The event request was cancelled.</div>
        <?php endif; ?>
        <div class="table-wrap">
            <table class="dash-table event-table event-request-table">
                <thead>
                    <tr>
                        <th>Event</th>
                        <th>Date</th>
                        <th>Session</th>
                        <th>Type</th>
                        <th>Start</th>
                        <th>Late</th>
                        <th>Absent</th>
                        <th>Requested by</th>
                        <th>Status</th>
                        <th class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$eventRequests): ?>
                        <tr><td colspan="10" class="empty-state">No event requests to show.</td></tr>
                    <?php else: ?>
                        <?php foreach ($eventRequests as $request): ?>
                            <?php $requestState = (string)($request['review_state'] ?? 'Pending'); ?>
                            <tr
                                data-request-id="<?php echo (int)$request['id']; ?>"
                                data-event-name="<?php echo htmlspecialchars($request['event_name'] ?? ''); ?>"
                                data-organization="<?php echo htmlspecialchars($request['organization_name'] ?? ''); ?>"
                                data-date="<?php echo htmlspecialchars(formatAttendanceEventDate($request['event_date'] ?? '')); ?>"
                                data-session="<?php echo htmlspecialchars($request['session'] ?? ''); ?>"
                                data-type="<?php echo htmlspecialchars($request['attendance_type'] ?? ''); ?>"
                                data-start="<?php echo htmlspecialchars(formatAttendanceEventTime($request['time_start'] ?? '')); ?>"
                                data-late="<?php echo htmlspecialchars(formatAttendanceEventTime($request['time_late'] ?? '')); ?>"
                                data-absent="<?php echo htmlspecialchars(formatAttendanceEventTime($request['time_absent'] ?? '')); ?>"
                                data-requested-by="<?php echo htmlspecialchars($request['configured_by_user_id'] ?? ''); ?>"
                                data-state="<?php echo htmlspecialchars($requestState); ?>"
                                data-reason="<?php echo htmlspecialchars($request['denial_reason'] ?? ''); ?>"
                            >
                                <td class="event-org-td">
                                    <div class="event-org-cell">
                                        <span class="event-org-name"><?php echo htmlspecialchars($request['event_name'] ?? ''); ?></span>
                                        <span class="event-org-org"><?php echo htmlspecialchars($request['organization_name'] ?? ''); ?></span>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars(formatAttendanceEventDate($request['event_date'] ?? '')); ?></td>
                                <td><?php echo htmlspecialchars($request['session'] ?? ''); ?></td>
                                <td><span class="type-pill type-<?php echo strtolower((string)($request['attendance_type'] ?? 'in')); ?>"><?php echo htmlspecialchars($request['attendance_type'] ?? ''); ?></span></td>
                                <td><?php echo htmlspecialchars(formatAttendanceEventTime($request['time_start'] ?? '')); ?></td>
                                <td><?php echo htmlspecialchars(formatAttendanceEventTime($request['time_late'] ?? '')); ?></td>
                                <td><?php echo htmlspecialchars(formatAttendanceEventTime($request['time_absent'] ?? '')); ?></td>
                                <td><?php echo htmlspecialchars($request['configured_by_user_id'] ?? ''); ?></td>
                                <td><span class="status-pill <?php echo $requestState === 'Denied' ? 'pill-red' : ($requestState === 'Cancelled' ? 'pill-muted' : 'pill-amber'); ?>"><?php echo htmlspecialchars($requestState); ?></span></td>
                                <td class="text-center">
                                    <div class="row-actions">
                                        <div class="row-menu">
                                            <button type="button" class="row-btn btn-menu" title="Actions" aria-label="Event request actions" aria-haspopup="menu" aria-expanded="false">
                                                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="2"></circle><circle cx="12" cy="12" r="2"></circle><circle cx="12" cy="19" r="2"></circle></svg>
                                            </button>
                                            <div class="row-menu-drawer" role="menu" aria-hidden="true">
                                                <button type="button" class="row-menu-item" role="menuitem" data-request-action="view">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                                    View
                                                </button>
                                                <?php if ($isEventAdmin && in_array($requestState, ['Denied', 'Cancelled'], true)): ?>
                                                    <a class="row-menu-item" role="menuitem" href="Event_configuration.php?edit_request=<?php echo (int)$request['id']; ?>">
                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>
                                                        Revise
                                                    </a>
                                                <?php endif; ?>
                                                <?php if ($isEventAdmin && $requestState === 'Pending'): ?>
                                                    <div class="row-menu-sep" aria-hidden="true"></div>
                                                    <button type="button" class="row-menu-item row-menu-item-danger" role="menuitem" data-request-action="cancel">
                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><path d="m15 9-6 6"></path><path d="m9 9 6 6"></path></svg>
                                                        Cancel request
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
