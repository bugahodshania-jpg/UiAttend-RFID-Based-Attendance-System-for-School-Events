<?php
$concernToastCopy = [
    'replied' => ['Reply sent', 'The student can now see your response on My Attendance.'],
    'updated' => ['Record updated', 'The attendance record was corrected and the concern was marked Updated.'],
    'resolved' => ['Concern resolved', 'Any time changes were saved, the student can see your reason, and this concern is now closed.'],
    'reviewed' => ['Concern reviewed', 'Your review was saved.'],
];
$concernPayload = [];
foreach ($attendanceConcerns as $concern) {
    $studentName = trim((string)($concern['student_name'] ?? ''));
    if ($studentName === '') {
        $studentName = attendanceRecordFullName($concern);
    }
    $concernPayload[(string)(int)$concern['id']] = [
        'id' => (int)$concern['id'],
        'record_id' => (int)$concern['record_id'],
        'student_name' => $studentName,
        'student_user_id' => (string)($concern['student_public_user_id'] ?? $concern['public_user_id'] ?? ''),
        'event_name' => (string)($concern['event_name'] ?? ''),
        'organization_name' => (string)($concern['organization_name'] ?? ''),
        'event_date' => substr((string)($concern['event_date'] ?? ''), 0, 10),
        'event_date_label' => formatAttendanceEventDate($concern['event_date'] ?? ''),
        'session' => (string)($concern['session'] ?? ''),
        'message' => (string)($concern['message'] ?? ''),
        'status' => (string)($concern['status'] ?? 'Pending'),
        'reply' => (string)($concern['reply'] ?? ''),
        'sign_in_at' => attendanceRecordDatetimeLocal($concern['sign_in_at'] ?? ''),
        'sign_in_status' => (string)($concern['sign_in_status'] ?? ''),
        'sign_out_at' => attendanceRecordDatetimeLocal($concern['sign_out_at'] ?? ''),
        'sign_out_status' => (string)($concern['sign_out_status'] ?? ''),
        'sign_in_label' => formatAttendanceRecordPunch($concern['sign_in_at'] ?? ''),
        'sign_out_label' => formatAttendanceRecordPunch($concern['sign_out_at'] ?? ''),
    ];
}
$concernJson = json_encode($concernPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
if ($concernJson === false) {
    $concernJson = '{}';
}
?>
<?php if ($concernToast !== '' && isset($concernToastCopy[$concernToast])): ?>
<div class="toast-success" id="concern-toast" role="status">
    <span class="toast-icon">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
    </span>
    <div class="toast-content">
        <strong><?php echo htmlspecialchars($concernToastCopy[$concernToast][0]); ?></strong>
        <span><?php echo htmlspecialchars($concernToastCopy[$concernToast][1]); ?></span>
    </div>
    <button type="button" class="toast-close" id="concern-toast-close" aria-label="Dismiss">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
    </button>
</div>
<?php endif; ?>

<div class="confirm-overlay" id="review-concern-modal" aria-hidden="true">
    <div class="confirm-card schedule-card concern-card" role="dialog" aria-modal="true" aria-labelledby="review-concern-title">
        <form method="POST" action="Attendance_concerns.php" id="review-concern-form">
            <input type="hidden" name="action" value="review_concern">
            <input type="hidden" name="concern_id" id="review-concern-id" value="">
            <input type="hidden" name="review_mode" id="review-mode" value="save">
            <div class="schedule-modal-head">
                <h3 id="review-concern-title">Review concern</h3>
                <p id="review-concern-copy">Correct Sign In / Sign Out here, then Save review to keep it open or Resolve to close it with a reason.</p>
            </div>
            <div class="concern-review-body">
                <p class="schedule-form-error" id="review-form-error" hidden></p>
                <div class="concern-meta-grid">
                    <div class="schedule-field">
                        <span class="view-label">Student</span>
                        <span class="view-value" id="review-student">—</span>
                    </div>
                    <div class="schedule-field">
                        <span class="view-label">User ID</span>
                        <span class="view-value" id="review-student-id">—</span>
                    </div>
                    <div class="schedule-field">
                        <span class="view-label">Event</span>
                        <span class="view-value" id="review-event">—</span>
                        <span class="view-value-sub" id="review-event-org"></span>
                    </div>
                    <div class="schedule-field">
                        <span class="view-label">Session</span>
                        <span class="view-value" id="review-session">—</span>
                        <span class="view-value-sub" id="review-event-date"></span>
                    </div>
                    <div class="schedule-field span-2">
                        <span class="view-label">Student concern</span>
                        <p class="concern-message" id="review-message"></p>
                    </div>
                </div>
                <div class="concern-edit-grid">
                    <div class="schedule-field">
                        <label for="review-sign-in-at">Sign in</label>
                        <input type="datetime-local" id="review-sign-in-at" name="sign_in_at">
                    </div>
                    <div class="schedule-field">
                        <label for="review-sign-in-status">Sign in status</label>
                        <select id="review-sign-in-status" name="sign_in_status">
                            <option value="">Not set</option>
                            <option value="On Time">On Time</option>
                            <option value="Late">Late</option>
                            <option value="Absent">Absent</option>
                        </select>
                    </div>
                    <div class="schedule-field">
                        <label for="review-sign-out-at">Sign out</label>
                        <input type="datetime-local" id="review-sign-out-at" name="sign_out_at">
                    </div>
                    <div class="schedule-field">
                        <label for="review-sign-out-status">Sign out status</label>
                        <select id="review-sign-out-status" name="sign_out_status">
                            <option value="">Not set</option>
                            <option value="On Time">On Time</option>
                            <option value="Late">Late</option>
                            <option value="Absent">Absent</option>
                        </select>
                    </div>
                    <div class="schedule-field span-2">
                        <label for="review-reply">Reply / resolution reason</label>
                        <textarea id="review-reply" name="reply" rows="4" maxlength="1000" placeholder="Explain the decision, or why you are resolving this concern."></textarea>
                    </div>
                </div>
            </div>
            <div class="confirm-actions concern-review-actions">
                <button type="button" class="confirm-btn confirm-cancel" id="cancel-review-concern">Close</button>
                <button type="button" class="confirm-btn confirm-cancel" id="resolve-concern-btn" data-mode="resolve">Resolve</button>
                <button type="submit" class="confirm-btn confirm-ok" id="save-review-concern" data-mode="save">Save review</button>
            </div>
        </form>
    </div>
</div>
<textarea id="attendance-concerns-data" hidden readonly style="display:none"><?php echo htmlspecialchars($concernJson, ENT_QUOTES, 'UTF-8'); ?></textarea>
