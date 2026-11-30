<?php
$selectedSession = eventConfigOld('session', '');
$selectedType = eventConfigOld('attendance_type', '');
$selectedStatus = eventConfigOld('status', $eventFormMode === 'edit' ? '' : $defaultEventStatus);
$toastCopy = $isEventAdmin ? [
    'added' => ['Sent for approval', 'The schedule stays pending until a Super Admin approves it.'],
    'updated' => ['Sent for approval', 'The updated schedule stays pending until a Super Admin approves it.'],
    'requested' => ['Deletion requested', 'The schedule stays in place until a Super Admin approves the request.'],
    'deleted' => ['Schedule deleted', 'The event schedule was removed successfully.'],
] : [
    'added' => ['Schedule added', 'The event schedule was saved successfully.'],
    'updated' => ['Schedule updated', 'The event schedule was updated successfully.'],
    'deleted' => ['Schedule deleted', 'The event schedule was removed successfully.'],
    'approved' => ['Request approved', 'The event now appears in Event Configuration.'],
];
$isEditForm = $eventFormMode === 'edit';
?>
<?php if ($eventToast !== '' && isset($toastCopy[$eventToast])): ?>
<div class="toast-success" id="event-toast" role="status">
    <span class="toast-icon">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
    </span>
    <div class="toast-content">
        <strong><?php echo htmlspecialchars($toastCopy[$eventToast][0]); ?></strong>
        <span><?php echo htmlspecialchars($toastCopy[$eventToast][1]); ?></span>
    </div>
    <button type="button" class="toast-close" id="event-toast-close" aria-label="Dismiss">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
    </button>
</div>
<?php elseif ($eventFormError !== '' && empty($eventFormOpen)): ?>
<div class="toast-success toast-error" id="event-toast" role="status">
    <span class="toast-icon">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
    </span>
    <div class="toast-content">
        <strong>Action failed</strong>
        <span><?php echo htmlspecialchars($eventFormError); ?></span>
    </div>
    <button type="button" class="toast-close" id="event-toast-close" aria-label="Dismiss">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
    </button>
</div>
<?php endif; ?>

<div class="confirm-overlay<?php echo !empty($eventFormOpen) ? ' open' : ''; ?>" id="add-schedule-modal" aria-hidden="<?php echo !empty($eventFormOpen) ? 'false' : 'true'; ?>">
    <div class="confirm-card schedule-card" role="dialog" aria-modal="true" aria-labelledby="add-schedule-title">
        <div class="schedule-modal-head">
            <h3 id="add-schedule-title"><?php echo $isEventAdmin ? ($isEditForm ? 'Revise event request' : 'Request event') : ($isEditForm ? 'Edit Schedule' : 'Add Schedule'); ?></h3>
            <p id="add-schedule-copy"><?php echo $isEventAdmin
                ? ($isEditForm ? 'Your revised request will return to pending review.' : 'This event request will wait for Super Admin approval.')
                : ($isEditForm ? 'Update the event window used for attendance check-in.' : 'Define the event window used for attendance check-in.'); ?></p>
        </div>
        <form method="POST" action="Event_configuration.php" id="add-schedule-form" data-mode="<?php echo htmlspecialchars($eventFormMode); ?>" data-default-status="<?php echo $isEventAdmin ? 'Pending' : htmlspecialchars($defaultEventStatus); ?>" data-org-admin="<?php echo $isEventAdmin ? '1' : '0'; ?>" data-current-user-id="<?php echo htmlspecialchars($configuredByUserId); ?>" novalidate>
            <input type="hidden" name="action" id="schedule-form-action" value="<?php echo $isEditForm ? 'update_schedule' : 'add_schedule'; ?>">
            <input type="hidden" name="event_id" id="schedule-event-id" value="<?php echo (int)$eventFormId; ?>">
            <div class="schedule-form-error" id="schedule-form-error"<?php echo $eventFormError === '' || empty($eventFormOpen) ? ' hidden' : ''; ?>><?php echo !empty($eventFormOpen) ? htmlspecialchars($eventFormError) : ''; ?></div>
            <div class="schedule-grid">
                <div class="schedule-field span-2">
                    <label for="event_name">Name of event</label>
                    <input type="text" id="event_name" name="event_name" maxlength="150" required placeholder="e.g. Foundation Day" value="<?php echo htmlspecialchars(eventConfigOld('event_name')); ?>">
                </div>
                <div class="schedule-field span-2">
                    <label for="organization_name">Name of Organization who implement the events</label>
                    <?php if (($authRole ?? '') === 'Admin'): ?>
                    <input type="text" id="organization_name" name="organization_name" value="<?php echo htmlspecialchars($adminScope['organization_name'] ?? ''); ?>" data-locked="<?php echo htmlspecialchars($adminScope['organization_name'] ?? ''); ?>" placeholder="No organization assigned" readonly required>
                    <?php else: ?>
                    <select id="organization_name" name="organization_name" required>
                        <option value=""<?php echo eventConfigOld('organization_name') === '' ? ' selected' : ''; ?>><?php echo $registeredOrganizations ? 'Select organization' : 'No registered organization yet'; ?></option>
                        <?php foreach ($registeredOrganizations as $registeredName): ?>
                            <option value="<?php echo htmlspecialchars($registeredName); ?>"<?php echo strcasecmp(eventConfigOld('organization_name'), $registeredName) === 0 ? ' selected' : ''; ?>><?php echo htmlspecialchars($registeredName); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php endif; ?>
                </div>
                <div class="schedule-field">
                    <label for="event_date">Date of event</label>
                    <input type="date" id="event_date" name="event_date" required value="<?php echo htmlspecialchars(eventConfigOld('event_date')); ?>">
                </div>
                <div class="schedule-field">
                    <label for="session">Session of attendance</label>
                    <select id="session" name="session" required>
                        <option value=""<?php echo $selectedSession === '' ? ' selected' : ''; ?>>Select session</option>
                        <option value="Morning"<?php echo $selectedSession === 'Morning' ? ' selected' : ''; ?>>Morning</option>
                        <option value="Afternoon"<?php echo $selectedSession === 'Afternoon' ? ' selected' : ''; ?>>Afternoon</option>
                        <option value="Evening"<?php echo $selectedSession === 'Evening' ? ' selected' : ''; ?>>Evening</option>
                    </select>
                </div>
                <div class="schedule-field">
                    <label for="attendance_type">Type</label>
                    <select id="attendance_type" name="attendance_type" required>
                        <option value=""<?php echo $selectedType === '' ? ' selected' : ''; ?>>Select type</option>
                        <option value="IN"<?php echo $selectedType === 'IN' ? ' selected' : ''; ?>>IN</option>
                        <option value="OUT"<?php echo $selectedType === 'OUT' ? ' selected' : ''; ?>>OUT</option>
                    </select>
                </div>
                <div class="schedule-field">
                    <label for="configured_by_user_id">User ID of who configured</label>
                    <input type="text" id="configured_by_user_id" value="<?php echo htmlspecialchars($eventFormConfiguredBy); ?>" readonly>
                </div>
                <div class="schedule-field">
                    <label for="time_start">Time Start</label>
                    <input type="time" id="time_start" name="time_start" required value="<?php echo htmlspecialchars(eventConfigOld('time_start')); ?>">
                </div>
                <div class="schedule-field">
                    <label for="time_late">Late</label>
                    <input type="time" id="time_late" name="time_late" required value="<?php echo htmlspecialchars(eventConfigOld('time_late')); ?>">
                </div>
                <div class="schedule-field">
                    <label for="time_absent">Absent</label>
                    <input type="time" id="time_absent" name="time_absent" required value="<?php echo htmlspecialchars(eventConfigOld('time_absent')); ?>">
                </div>
                <div class="schedule-field">
                    <label for="status">Status</label>
                    <?php if ($isEventAdmin): ?>
                        <input type="text" id="status-note" value="Pending — waits for Super Admin" readonly>
                        <input type="hidden" name="status" value="Pending">
                    <?php else: ?>
                    <select id="status" name="status" required>
                        <option value="Approved"<?php echo $selectedStatus === 'Approved' ? ' selected' : ''; ?>>Approved</option>
                        <option value="Pending"<?php echo $selectedStatus === 'Pending' ? ' selected' : ''; ?>>Pending</option>
                    </select>
                    <?php endif; ?>
                </div>
            </div>
            <div class="confirm-actions">
                <button type="button" class="confirm-btn confirm-cancel" id="cancel-schedule-modal">Cancel</button>
                <button type="submit" class="confirm-btn confirm-ok" id="schedule-submit-btn"><?php echo $isEventAdmin ? 'Send for approval' : ($isEditForm ? 'Save Changes' : 'Save Schedule'); ?></button>
            </div>
        </form>
    </div>
</div>

<div class="confirm-overlay" id="view-schedule-modal" aria-hidden="true">
    <div class="confirm-card schedule-card" role="dialog" aria-modal="true" aria-labelledby="view-schedule-title">
        <div class="schedule-modal-head">
            <h3 id="view-schedule-title">View Schedule</h3>
            <p>Read-only details for this event attendance window.</p>
        </div>
        <div class="schedule-view-body">
            <div class="schedule-grid">
                <div class="schedule-field span-2">
                    <span class="view-label">Name of event</span>
                    <span class="view-value" id="view-event-name">&mdash;</span>
                </div>
                <div class="schedule-field span-2">
                    <span class="view-label">Name of Organization who implement the events</span>
                    <span class="view-value" id="view-organization">&mdash;</span>
                </div>
                <div class="schedule-field">
                    <span class="view-label">Date of event</span>
                    <span class="view-value" id="view-event-date">&mdash;</span>
                </div>
                <div class="schedule-field">
                    <span class="view-label">Session of attendance</span>
                    <span class="view-value" id="view-session">&mdash;</span>
                </div>
                <div class="schedule-field">
                    <span class="view-label">Type</span>
                    <span class="view-value" id="view-type">&mdash;</span>
                </div>
                <div class="schedule-field">
                    <span class="view-label">User ID of who configured</span>
                    <span class="view-value" id="view-configured-by">&mdash;</span>
                </div>
                <div class="schedule-field">
                    <span class="view-label">Time Start</span>
                    <span class="view-value" id="view-start">&mdash;</span>
                </div>
                <div class="schedule-field">
                    <span class="view-label">Late</span>
                    <span class="view-value" id="view-late">&mdash;</span>
                </div>
                <div class="schedule-field">
                    <span class="view-label">Absent</span>
                    <span class="view-value" id="view-absent">&mdash;</span>
                </div>
                <div class="schedule-field">
                    <span class="view-label">Status</span>
                    <span class="view-value" id="view-status">&mdash;</span>
                </div>
            </div>
            <div class="confirm-actions">
                <button type="button" class="confirm-btn confirm-cancel" id="close-view-schedule">Close</button>
            </div>
        </div>
    </div>
</div>

<div class="confirm-overlay" id="history-schedule-modal" aria-hidden="true">
    <div class="confirm-card schedule-card history-card" role="dialog" aria-modal="true" aria-labelledby="history-schedule-title">
        <div class="schedule-modal-head">
            <h3 id="history-schedule-title">Schedule history</h3>
            <p id="history-schedule-copy">All create and edit activity for this schedule.</p>
        </div>
        <div class="schedule-history-body" id="schedule-history-body">
            <p class="schedule-history-empty" id="schedule-history-empty">No edit history yet for this schedule.</p>
        </div>
        <div class="confirm-actions history-actions">
            <button type="button" class="confirm-btn confirm-cancel" id="close-history-schedule">Close</button>
        </div>
    </div>
</div>

<div class="confirm-overlay" id="delete-schedule-modal" aria-hidden="true">
    <div class="confirm-card delete-card superadmin-delete-card" role="dialog" aria-modal="true" aria-labelledby="delete-schedule-title">
        <div class="confirm-icon reject-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6l-2 14a2 2 0 0 1-2 2H9a2 2 0 0 1-2-2L5 6"></path><path d="M10 11v6"></path><path d="M14 11v6"></path><path d="M9 6V4a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2"></path></svg>
        </div>
        <h3 class="confirm-title" id="delete-schedule-title"><?php echo $isEventAdmin ? 'Request deletion' : 'Delete Schedule'; ?></h3>
        <p class="confirm-text"><?php echo $isEventAdmin ? 'Send a request for the Super Admin to delete' : 'Are you sure you want to delete'; ?> <strong id="delete-event-name"></strong> on <span id="delete-event-date"></span> (<span id="delete-event-meta"></span>)?<?php echo $isEventAdmin ? ' The schedule stays until they approve it.' : ' This action cannot be undone.'; ?></p>
        <form method="POST" action="Event_configuration.php" id="delete-schedule-form" enctype="multipart/form-data">
            <input type="hidden" name="action" value="<?php echo $isEventAdmin ? 'request_delete_schedule' : 'delete_schedule'; ?>">
            <input type="hidden" name="event_id" id="delete-event-id" value="">
            <?php if ($isEventAdmin): ?>
                <div class="deletion-reason-field">
                    <label class="schedule-field" for="delete-event-reason">Reason
                        <input type="text" id="delete-event-reason" name="reason" data-deletion-reason minlength="20" maxlength="255" placeholder="Why should this schedule be removed?" required aria-describedby="delete-event-reason-guidance delete-event-reason-error">
                    </label>
                    <div class="deletion-reason-guidance"><span id="delete-event-reason-guidance">At least 20 characters and 3 words.</span><span class="deletion-reason-count">0 / 255</span></div>
                    <p class="deletion-reason-error" id="delete-event-reason-error" role="alert" hidden></p>
                </div>
                <?php $proofInputId = 'delete-event-proof'; $proofFormId = ''; include __DIR__ . '/deletion_proof_field.php'; ?>
            <?php else: ?>
                <?php $reasonInputId = 'delete-schedule-reason'; $reasonFormId = ''; include __DIR__ . '/superadmin_deletion_reason_field.php'; ?>
            <?php endif; ?>
            <div class="confirm-actions">
                <button type="button" class="confirm-btn confirm-cancel" id="cancel-delete-schedule">Cancel</button>
                <button type="submit" class="confirm-btn confirm-reject"><?php echo $isEventAdmin ? 'Send request' : 'Delete'; ?></button>
            </div>
        </form>
    </div>
</div>
<?php
$historyPayload = new stdClass();
foreach ((array)($eventHistoryById ?? []) as $historyEventId => $historyEntries) {
    $historyPayload->{(string)$historyEventId} = $historyEntries;
}
$historyJson = json_encode($historyPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
if ($historyJson === false) {
    $historyJson = '{}';
}
?>
<textarea id="schedule-history-data" hidden readonly style="display:none"><?php echo htmlspecialchars($historyJson, ENT_QUOTES, 'UTF-8'); ?></textarea>
