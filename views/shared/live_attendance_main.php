<?php
if (!function_exists('liveAttendanceEsc')) {
    function liveAttendanceEsc($value) {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}
?>
<section class="dash-grid">
    <div class="dash-card span-8 live-scan-card">
        <div class="dash-card-head">
            <div>
                <h3>Latest attendance</h3>
                <p>The latest student attendance recorded from a student ID.</p>
            </div>
            <span class="live-pulse" aria-hidden="true"><span></span> Live</span>
        </div>

        <div class="live-latest" id="live-latest">
            <div class="live-latest-empty" id="live-latest-empty">
                <div class="attendance-empty-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="2"></circle>
                        <path d="M16.24 7.76a6 6 0 0 1 0 8.49"></path>
                        <path d="M7.76 16.24a6 6 0 0 1 0-8.49"></path>
                    </svg>
                </div>
                <h4>Waiting for a student ID</h4>
                <p>Enter a student ID to record attendance and see it here.</p>
            </div>

            <div class="live-latest-body" id="live-latest-body" hidden>
                <div class="live-latest-photo">
                    <img id="live-photo" alt="" hidden>
                    <span class="live-photo-fallback" id="live-photo-fallback">S</span>
                </div>
                <div class="live-latest-main">
                    <h4 id="live-full-name"></h4>
                    <p class="live-user-id" id="live-user-id"></p>
                    <div class="live-meta-grid">
                        <div>
                            <span class="live-label">RFID UID</span>
                            <strong id="live-rfid">—</strong>
                        </div>
                        <div>
                            <span class="live-label">Department / College</span>
                            <strong id="live-college">—</strong>
                            <em id="live-program"></em>
                        </div>
                        <div>
                            <span class="live-label">Event</span>
                            <strong id="live-event"></strong>
                            <em id="live-organization"></em>
                        </div>
                        <div>
                            <span class="live-label">Session / Type</span>
                            <strong id="live-session"></strong>
                            <span class="type-pill type-in" id="live-type">IN</span>
                        </div>
                        <div>
                            <span class="live-label">Timestamp</span>
                            <strong id="live-timestamp"></strong>
                        </div>
                        <div>
                            <span class="live-label">Status</span>
                            <span class="status-pill" id="live-status"></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="live-recent-wrap">
            <h4>Recent this event day</h4>
            <ul class="live-recent-list" id="live-recent-list">
                <li class="live-recent-empty" data-empty="1">No attendance has been recorded yet today.</li>
            </ul>
        </div>
    </div>

    <div class="dash-card span-4 live-manual-card">
        <div class="dash-card-head">
            <div>
                <h3>Student ID</h3>
                <p>Enter a student ID to look up the student and record attendance.</p>
            </div>
        </div>

        <form id="live-manual-form" autocomplete="off" novalidate>
            <label class="live-field" for="live-event-id">
                <span>Event</span>
                <select id="live-event-id" name="event_id" required<?php echo empty($liveEvents) ? ' disabled' : ''; ?>>
                    <?php if (empty($liveEvents)): ?>
                        <option value="">No approved event today</option>
                    <?php else: ?>
                        <?php foreach ($liveEvents as $eventRow): ?>
                            <option value="<?php echo (int)$eventRow['id']; ?>"<?php echo (int)$eventRow['id'] === (int)$liveDefaultEventId ? ' selected' : ''; ?>>
                                <?php echo liveAttendanceEsc(liveAttendanceEventOptionLabel($eventRow)); ?>
                            </option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </label>

            <label class="live-field" for="live-school-id">
                <span>Student ID</span>
                <input type="text" id="live-school-id" name="school_id" maxlength="9" placeholder="e.g. 2026-0003" aria-label="Student ID" autocomplete="off">
            </label>

            <div class="live-preview" id="live-preview" hidden>
                <div class="live-preview-row">
                    <span>Name</span>
                    <strong id="preview-name">—</strong>
                </div>
                <div class="live-preview-row">
                    <span>College</span>
                    <strong id="preview-college">—</strong>
                </div>
                <div class="live-preview-row">
                    <span>Program</span>
                    <strong id="preview-program">—</strong>
                </div>
            </div>

            <p class="live-form-error" id="live-form-error" hidden></p>
            <p class="live-form-ok" id="live-form-ok" hidden></p>

            <button type="submit" class="live-record-btn" id="live-record-btn"<?php echo empty($liveEvents) ? ' disabled' : ''; ?>>Record attendance</button>

            <?php if (!empty($liveEvents)): ?>
            <a class="live-expected-btn" id="live-expected-link" href="Expected_attendees.php?event_id=<?php echo (int)$liveDefaultEventId; ?>">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                View Expected Attendees
            </a>
            <?php endif; ?>
        </form>
    </div>
</section>
