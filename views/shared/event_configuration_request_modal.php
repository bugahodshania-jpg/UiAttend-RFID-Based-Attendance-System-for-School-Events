<div class="confirm-overlay" id="event-request-view-modal" aria-hidden="true">
    <div class="confirm-card schedule-card event-request-card" role="dialog" aria-modal="true" aria-labelledby="event-request-view-title">
        <div class="schedule-modal-head">
            <h3 id="event-request-view-title">Event request</h3>
            <p>Review the requested attendance schedule.</p>
        </div>
        <div class="schedule-view-body">
            <div class="schedule-grid">
                <div class="schedule-field"><span class="view-label">Event</span><span class="view-value" data-request-detail="event-name"></span></div>
                <div class="schedule-field"><span class="view-label">Organization</span><span class="view-value" data-request-detail="organization"></span></div>
                <div class="schedule-field"><span class="view-label">Date</span><span class="view-value" data-request-detail="date"></span></div>
                <div class="schedule-field"><span class="view-label">Session</span><span class="view-value" data-request-detail="session"></span></div>
                <div class="schedule-field"><span class="view-label">Type</span><span class="view-value" data-request-detail="type"></span></div>
                <div class="schedule-field"><span class="view-label">Requested by</span><span class="view-value" data-request-detail="requested-by"></span></div>
                <div class="schedule-field"><span class="view-label">Start</span><span class="view-value" data-request-detail="start"></span></div>
                <div class="schedule-field"><span class="view-label">Late</span><span class="view-value" data-request-detail="late"></span></div>
                <div class="schedule-field"><span class="view-label">Absent</span><span class="view-value" data-request-detail="absent"></span></div>
                <div class="schedule-field"><span class="view-label">Status</span><span class="view-value" data-request-detail="state"></span></div>
                <div class="schedule-field span-2" id="event-request-denial-detail" hidden><span class="view-label">Reason for denial</span><span class="view-value" data-request-detail="reason"></span></div>
            </div>
        </div>
        <div class="event-request-footer">
            <div class="confirm-actions">
                <button type="button" class="confirm-btn confirm-cancel" data-request-close>Close</button>
                <?php if ($isEventAdmin): ?>
                    <button type="button" class="confirm-btn confirm-reject" id="event-request-open-cancel" hidden>Cancel request</button>
                <?php endif; ?>
                <?php if ($isEventSuperAdmin): ?>
                    <button type="button" class="confirm-btn confirm-reject" id="event-request-open-denial" hidden>Deny</button>
                    <form method="post" action="Event_configuration.php?view=requests" id="event-request-approve-form" class="event-request-inline-form" hidden>
                        <input type="hidden" name="action" value="approve_event_request">
                        <input type="hidden" name="event_id" value="">
                        <input type="hidden" name="review_token" value="<?php echo htmlspecialchars($_SESSION['event_review_token']); ?>">
                        <button type="submit" class="confirm-btn confirm-ok">Approve event</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php if ($isEventAdmin): ?>
<div class="confirm-overlay" id="event-request-cancel-modal" aria-hidden="true">
    <div class="confirm-card delete-card" role="dialog" aria-modal="true" aria-labelledby="event-request-cancel-title">
        <div class="confirm-icon reject-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><path d="m15 9-6 6"></path><path d="m9 9 6 6"></path></svg>
        </div>
        <h3 class="confirm-title" id="event-request-cancel-title">Cancel event request</h3>
        <p class="confirm-text">Cancel the pending request for <strong id="event-request-cancel-name"></strong>? It will no longer appear in the Super Admin review queue.</p>
        <form method="post" action="Event_configuration.php?view=requests" id="event-request-cancel-form" data-password-intent="cancel_event_request" data-password-target-field="event_id">
            <input type="hidden" name="action" value="cancel_event_request">
            <input type="hidden" name="event_id" value="">
            <input type="hidden" name="review_token" value="<?php echo htmlspecialchars($_SESSION['event_review_token']); ?>">
            <input type="hidden" name="password_proof" value="" data-password-proof>
            <div class="confirm-actions">
                <button type="button" class="confirm-btn confirm-cancel" data-request-close>Keep request</button>
                <button type="button" class="confirm-btn confirm-reject" id="event-request-confirm-cancel">Cancel request</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
<?php if ($isEventSuperAdmin): ?>
<div class="confirm-overlay" id="event-request-deny-modal" aria-hidden="true">
    <div class="confirm-card schedule-card event-request-deny-card" role="dialog" aria-modal="true" aria-labelledby="event-request-deny-title">
        <div class="schedule-modal-head">
            <h3 id="event-request-deny-title">Deny event request</h3>
            <p>Explain why this event cannot be approved. The Admin will see your reason.</p>
        </div>
        <form method="post" action="Event_configuration.php?view=requests" id="event-request-deny-form">
            <input type="hidden" name="action" value="deny_event_request">
            <input type="hidden" name="event_id" value="">
            <input type="hidden" name="review_token" value="<?php echo htmlspecialchars($_SESSION['event_review_token']); ?>">
            <label class="schedule-field" for="event-request-deny-reason">
                <span class="view-label">Reason for denial</span>
                <textarea id="event-request-deny-reason" name="reason" maxlength="500" rows="5" required placeholder="Explain why this request cannot be approved."></textarea>
            </label>
            <div class="confirm-actions">
                <button type="button" class="confirm-btn confirm-cancel" data-request-close>Cancel</button>
                <button type="submit" class="confirm-btn confirm-reject">Deny request</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
