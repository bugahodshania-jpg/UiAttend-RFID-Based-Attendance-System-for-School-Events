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
                <h3>Recently scanned</h3>
                <p>The latest student attendance captured from a scan or school ID.</p>
            </div>
            <span class="live-pulse" aria-hidden="true"><span></span> Live</span>
        </div>

        <label class="live-scan-input-wrap" for="live-rfid-scan">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"></rect><path d="M7 8h10M7 12h6"></path></svg>
            <input type="text" id="live-rfid-scan" autocomplete="off" spellcheck="false" placeholder="Waiting for RFID scan…" aria-label="Scan RFID UID">
        </label>

        <div class="live-latest" id="live-latest">
            <div class="live-latest-empty" id="live-latest-empty">
                <div class="attendance-empty-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="2"></circle>
                        <path d="M16.24 7.76a6 6 0 0 1 0 8.49"></path>
                        <path d="M7.76 16.24a6 6 0 0 1 0-8.49"></path>
                    </svg>
                </div>
                <h4>Waiting for a scan</h4>
                <p>Scan a student RFID card or record a school ID to see the latest attendance here.</p>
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
                <h3>Manual school ID</h3>
                <p>Enter a school ID to look up the student and record attendance, RFID, and event details.</p>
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
                <span>School ID</span>
                <input type="text" id="live-school-id" name="school_id" maxlength="9" placeholder="e.g. 2026-0003" aria-label="School ID">
            </label>

            <div class="live-preview" id="live-preview" hidden>
                <div class="live-preview-row">
                    <span>Name</span>
                    <strong id="preview-name">—</strong>
                </div>
                <div class="live-preview-row">
                    <span>RFID UID</span>
                    <strong id="preview-rfid">—</strong>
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
        </form>
    </div>
</section>
