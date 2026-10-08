<?php
$todayCount = 0;
$incomingCount = 0;
$historyCount = 0;
foreach ($attendanceEvents as $eventRow) {
    $bucket = attendanceEventWhenBucket($eventRow['event_date'] ?? '');
    if ($bucket === 'today') {
        $todayCount++;
    } elseif ($bucket === 'incoming') {
        $incomingCount++;
    } else {
        $historyCount++;
    }
}
?>
<section class="dash-grid">
    <div class="dash-card span-12">
        <div class="dash-card-head">
            <div>
                <h3>Event Configuration</h3>
                <p><?php echo !empty($adminScope) ? 'Every organization is listed so you can see which times are already taken. You can add a schedule only for your organization.' : 'Create and manage the events that live attendance and records will use.'; ?></p>
            </div>
            <button type="button" class="btn-add-schedule" id="open-schedule-modal">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                Add Schedule
            </button>
        </div>

        <div class="event-tabs-row">
            <div class="event-tabs" role="tablist" aria-label="Event schedules">
                <button type="button" class="event-tab active" data-when="today" role="tab" aria-selected="true">
                    Today's Event
                    <span class="event-tab-count" data-count-when="today"><?php echo (int)$todayCount; ?></span>
                </button>
                <button type="button" class="event-tab" data-when="incoming" role="tab" aria-selected="false">
                    Incoming Event
                    <span class="event-tab-count" data-count-when="incoming"><?php echo (int)$incomingCount; ?></span>
                </button>
                <button type="button" class="event-tab" data-when="history" role="tab" aria-selected="false">
                    History of last event
                    <span class="event-tab-count" data-count-when="history"><?php echo (int)$historyCount; ?></span>
                </button>
            </div>
            <label class="event-status-filter" for="event-status-filter">
                <select id="event-status-filter" aria-label="Filter events by status">
                    <option value="All" selected>All Statuses</option>
                    <option value="Approved">Approved</option>
                    <option value="Pending">Pending</option>
                </select>
            </label>
        </div>

        <div class="table-wrap">
            <table class="dash-table event-table" id="event-schedule-table">
                <thead>
                    <tr>
                        <th>Event</th>
                        <th>Date</th>
                        <th>Session</th>
                        <th>Type</th>
                        <th>Start</th>
                        <th>Late</th>
                        <th>Absent</th>
                        <th>Configured by</th>
                        <th>Status</th>
                        <th class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($attendanceEvents)): ?>
                        <tr class="event-empty-row" data-empty="1">
                            <td colspan="10" class="empty-state">No events scheduled for today.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($attendanceEvents as $eventRow): ?>
                            <?php
                                $bucket = attendanceEventWhenBucket($eventRow['event_date'] ?? '');
                                $status = (string)($eventRow['status'] ?? 'Pending');
                                $pill = $status === 'Approved' ? 'pill-green' : 'pill-amber';
                                $ownsEvent = empty($adminScope) || strcasecmp((string)($adminScope['organization_name'] ?? ''), (string)($eventRow['organization_name'] ?? '')) === 0;
                            ?>
                            <tr
                                data-id="<?php echo (int)($eventRow['id'] ?? 0); ?>"
                                data-when="<?php echo htmlspecialchars($bucket); ?>"
                                data-status="<?php echo htmlspecialchars($status); ?>"
                                data-event-name="<?php echo htmlspecialchars($eventRow['event_name'] ?? ''); ?>"
                                data-organization="<?php echo htmlspecialchars($eventRow['organization_name'] ?? ''); ?>"
                                data-date="<?php echo htmlspecialchars(substr((string)($eventRow['event_date'] ?? ''), 0, 10)); ?>"
                                data-date-label="<?php echo htmlspecialchars(formatAttendanceEventDate($eventRow['event_date'] ?? '')); ?>"
                                data-session="<?php echo htmlspecialchars($eventRow['session'] ?? ''); ?>"
                                data-type="<?php echo htmlspecialchars($eventRow['attendance_type'] ?? ''); ?>"
                                data-start="<?php echo htmlspecialchars(attendanceEventTimeInput($eventRow['time_start'] ?? '')); ?>"
                                data-late="<?php echo htmlspecialchars(attendanceEventTimeInput($eventRow['time_late'] ?? '')); ?>"
                                data-absent="<?php echo htmlspecialchars(attendanceEventTimeInput($eventRow['time_absent'] ?? '')); ?>"
                                data-start-label="<?php echo htmlspecialchars(formatAttendanceEventTime($eventRow['time_start'] ?? '')); ?>"
                                data-late-label="<?php echo htmlspecialchars(formatAttendanceEventTime($eventRow['time_late'] ?? '')); ?>"
                                data-absent-label="<?php echo htmlspecialchars(formatAttendanceEventTime($eventRow['time_absent'] ?? '')); ?>"
                                data-configured-by="<?php echo htmlspecialchars($eventRow['configured_by_user_id'] ?? ''); ?>"
                            >
                                <td class="event-org-td">
                                    <div class="event-org-cell">
                                        <span class="event-org-name"><?php echo htmlspecialchars($eventRow['event_name'] ?? ''); ?></span>
                                        <span class="event-org-org"><?php echo htmlspecialchars($eventRow['organization_name'] ?? ''); ?></span>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars(formatAttendanceEventDate($eventRow['event_date'] ?? '')); ?></td>
                                <td><?php echo htmlspecialchars($eventRow['session'] ?? ''); ?></td>
                                <td><span class="type-pill type-<?php echo strtolower((string)($eventRow['attendance_type'] ?? 'in')); ?>"><?php echo htmlspecialchars($eventRow['attendance_type'] ?? ''); ?></span></td>
                                <td><?php echo htmlspecialchars(formatAttendanceEventTime($eventRow['time_start'] ?? '')); ?></td>
                                <td><?php echo htmlspecialchars(formatAttendanceEventTime($eventRow['time_late'] ?? '')); ?></td>
                                <td><?php echo htmlspecialchars(formatAttendanceEventTime($eventRow['time_absent'] ?? '')); ?></td>
                                <td><?php echo htmlspecialchars($eventRow['configured_by_user_id'] ?? ''); ?></td>
                                <td><span class="status-pill <?php echo $pill; ?>"><?php echo htmlspecialchars($status); ?></span></td>
                                <td class="text-center">
                                    <div class="row-actions">
                                        <button type="button" class="row-btn" data-event-action="view" title="View" aria-label="View schedule">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                        </button>
                                        <button type="button" class="row-btn" data-event-action="view-history" title="View history" aria-label="View schedule history">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                                        </button>
                                        <?php if ($ownsEvent): ?>
                                        <button type="button" class="row-btn" data-event-action="edit" title="Edit" aria-label="Edit schedule">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>
                                        </button>
                                        <button type="button" class="row-btn row-btn-danger" data-event-action="delete" title="<?php echo !empty($adminScope) ? 'Request deletion' : 'Delete'; ?>" aria-label="<?php echo !empty($adminScope) ? 'Request deletion' : 'Delete schedule'; ?>">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="event-empty-row" data-empty="1" hidden>
                            <td colspan="10" class="empty-state">No events scheduled for today.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
