<?php if (!empty($orgAdminScope) && isset($_GET['requested'])): ?>
<p class="records-request-notice" role="status"><?php
    $notices = [
        'success' => 'Deletion request sent for Super Admin review.',
        'duplicate' => 'A deletion request for this record is already pending.',
        'proof' => 'Enter a reason and attach a PDF, JPEG, or PNG proof file no larger than 5 MB.',
        'reason' => 'Explain the reason in at least 20 characters and three words.',
        'error' => 'The deletion request could not be sent. Please try again.',
    ];
    echo htmlspecialchars($notices[(string)$_GET['requested']] ?? $notices['error']);
?></p>
<?php endif; ?>
<?php
    // Today's tab uses the event date, in the server's time zone (Asia/Manila).
    $recordsToday = date('Y-m-d');
    $recordsTodayCount = 0;
    foreach ($attendanceRecords as $record) {
        if (substr((string)($record['event_date'] ?? ''), 0, 10) === $recordsToday) $recordsTodayCount++;
    }
?>
<div class="event-tabs records-tabs" role="tablist" aria-label="Attendance records" data-today="<?php echo htmlspecialchars($recordsToday); ?>">
    <button type="button" class="event-tab active" data-records-tab="today" role="tab" aria-selected="true">
        Today's Attendance
        <span class="event-tab-count"><?php echo (int)$recordsTodayCount; ?></span>
    </button>
    <button type="button" class="event-tab" data-records-tab="all" role="tab" aria-selected="false">
        All Attendance
        <span class="event-tab-count"><?php echo count($attendanceRecords); ?></span>
    </button>
</div>
<section class="dash-grid">
    <div class="dash-card span-12">
        <div class="dash-card-head">
            <div>
                <h3 id="records-card-title">Today's Attendance</h3>
                <p id="records-card-subtitle">Sign-ins and sign-outs for today's events.</p>
            </div>
            <button type="button" class="btn-live-scan" id="open-live-scan">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="2" y="6" width="20" height="12" rx="2"></rect>
                    <path d="M6 10h.01"></path>
                    <path d="M10 10h.01"></path>
                    <path d="M14 10h.01"></path>
                    <path d="M18 10h.01"></path>
                    <path d="M8 14h8"></path>
                </svg>
                Add Attendance
            </button>
        </div>

        <?php
            // One option per event name, newest first (records arrive newest first).
            $recordEventOptions = [];
            foreach ($attendanceRecords as $record) {
                $eventKey = strtolower(trim((string)($record['event_name'] ?? '')));
                if (!isset($recordEventOptions[$eventKey])) {
                    $recordEventOptions[$eventKey] = trim((string)($record['event_name'] ?? ''));
                }
            }
        ?>
        <div class="records-filter-row">
            <label class="records-filter-field records-status-filter records-event-filter" for="records-event-filter">
                <select id="records-event-filter" aria-label="Filter records by event">
                    <option value="All" selected>All Events</option>
                    <?php foreach ($recordEventOptions as $eventKey => $eventLabel): ?>
                        <option value="<?php echo htmlspecialchars($eventKey); ?>" title="<?php echo htmlspecialchars($eventLabel); ?>"><?php echo htmlspecialchars($eventLabel); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="records-filter-field records-date-field" for="records-date-filter">
                <input type="date" id="records-date-filter" aria-label="Filter records by date">
            </label>
            <label class="records-filter-field" for="records-time-filter">
                <input type="time" id="records-time-filter" aria-label="Filter records by time">
            </label>
            <label class="records-filter-field records-status-filter" for="records-status-filter">
                <select id="records-status-filter" aria-label="Filter records by status">
                    <option value="All" selected>All Statuses</option>
                    <option value="On Time">On Time</option>
                    <option value="Late">Late</option>
                    <option value="Absent">Absent</option>
                    <option value="Not Register">Not Register</option>
                </select>
            </label>
            <button type="button" class="records-clear-btn" id="records-clear-filters" title="Clear filters" aria-label="Clear filters">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                Clear
            </button>
            <label class="records-filter-field records-search-field" for="records-user-search">
                <div class="records-search-wrap">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    <input type="search" readonly onpointerdown="this.readOnly=false" onkeydown="this.readOnly=false" id="records-user-search" placeholder="Search user ID or RFID" autocomplete="off" spellcheck="false" autocapitalize="off" aria-label="Search by user ID or RFID">
                </div>
            </label>
        </div>

        <div class="table-wrap">
            <table class="dash-table records-table<?php echo !empty($orgAdminScope) ? ' has-request' : ''; ?>" id="attendance-records-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>RFID UID</th>
                        <th>Program</th>
                        <th>Event</th>
                        <th>Session</th>
                        <th>Sign In</th>
                        <th>Sign Out</th>
                        <?php if (!empty($orgAdminScope)): ?><th class="text-center">Request</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($attendanceRecords)): ?>
                        <tr class="records-empty-row" data-empty="1">
                            <td colspan="<?php echo !empty($orgAdminScope) ? 8 : 7; ?>" class="empty-state">No attendance records yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($attendanceRecords as $record): ?>
                            <?php
                                $fullName = attendanceRecordFullName($record);
                                $publicIdLabel = (int)($record['user_id'] ?? 0) === 0
                                    ? 'Unregistered'
                                    : (string)($record['public_user_id'] ?? '');
                                $rfid = trim((string)($record['school_rfid_uid'] ?? ''));
                                if ($rfid === '') {
                                    $rfid = trim((string)($record['record_rfid_uid'] ?? ''));
                                }
                                $program = trim((string)($record['program'] ?? ''));
                                $college = trim((string)($record['college'] ?? ''));
                                $signInStatus = trim((string)($record['sign_in_status'] ?? ''));
                                $signOutStatus = trim((string)($record['sign_out_status'] ?? ''));
                                $signInTimeKey = attendanceRecordTimeKey($record['sign_in_at'] ?? '');
                                $signOutTimeKey = attendanceRecordTimeKey($record['sign_out_at'] ?? '');
                                $signInDateLabel = formatAttendanceRecordPunchDate($record['sign_in_at'] ?? '');
                                $signOutDateLabel = formatAttendanceRecordPunchDate($record['sign_out_at'] ?? '');
                                $types = attendanceRecordTypes($record);
                                $eventDate = substr((string)($record['event_date'] ?? ''), 0, 10);
                            ?>
                            <tr
                                data-event="<?php echo htmlspecialchars(strtolower(trim((string)($record['event_name'] ?? '')))); ?>"
                                data-date="<?php echo htmlspecialchars($eventDate); ?>"
                                data-sign-in-time="<?php echo htmlspecialchars($signInTimeKey); ?>"
                                data-sign-out-time="<?php echo htmlspecialchars($signOutTimeKey); ?>"
                                data-sign-in-status="<?php echo htmlspecialchars($signInStatus); ?>"
                                data-sign-out-status="<?php echo htmlspecialchars($signOutStatus); ?>"
                                data-user-id="<?php echo htmlspecialchars(strtolower((string)($record['public_user_id'] ?? ''))); ?>"
                                data-rfid="<?php echo htmlspecialchars(strtolower($rfid)); ?>"
                            >
                                <td class="records-stack-td">
                                    <div class="record-stack">
                                        <span class="record-stack-main"><?php echo htmlspecialchars($fullName); ?></span>
                                        <span class="record-stack-sub"><?php echo htmlspecialchars($publicIdLabel); ?><?php if (!empty($record['is_guest'])): ?><span class="guest-tag" title="Not covered by this event's organization">Guest</span><?php endif; ?></span>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($rfid !== '' ? $rfid : '—'); ?></td>
                                <td class="records-stack-td">
                                    <div class="record-stack">
                                        <span class="record-stack-main"><?php echo htmlspecialchars($program !== '' ? $program : '—'); ?></span>
                                        <span class="record-stack-sub"><?php echo htmlspecialchars($college !== '' ? $college : '—'); ?></span>
                                    </div>
                                </td>
                                <td class="records-stack-td">
                                    <div class="record-stack">
                                        <span class="record-stack-main"><?php echo htmlspecialchars($record['event_name'] ?? ''); ?></span>
                                        <span class="record-stack-sub"><?php echo htmlspecialchars($record['organization_name'] ?? ''); ?></span>
                                    </div>
                                </td>
                                <td class="records-stack-td">
                                    <div class="record-stack">
                                        <span class="record-stack-main"><?php echo htmlspecialchars($record['session'] ?? ''); ?></span>
                                        <span class="record-type-row">
                                            <?php foreach ($types as $type): ?>
                                                <span class="type-pill type-<?php echo strtolower($type); ?>"><?php echo htmlspecialchars($type); ?></span>
                                            <?php endforeach; ?>
                                        </span>
                                    </div>
                                </td>
                                <td class="records-stack-td">
                                    <div class="record-stack">
                                        <span class="record-stack-main"><?php echo htmlspecialchars(formatAttendanceRecordPunch($record['sign_in_at'] ?? '')); ?></span>
                                        <?php if ($signInDateLabel !== ''): ?>
                                            <span class="record-stack-sub"><?php echo htmlspecialchars($signInDateLabel); ?></span>
                                        <?php endif; ?>
                                        <?php if ($signInStatus !== ''): ?>
                                            <span class="status-pill <?php echo htmlspecialchars(attendanceRecordStatusClass($signInStatus)); ?>"><?php echo htmlspecialchars($signInStatus); ?></span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="records-stack-td">
                                    <div class="record-stack">
                                        <span class="record-stack-main"><?php echo htmlspecialchars(formatAttendanceRecordPunch($record['sign_out_at'] ?? '')); ?></span>
                                        <?php if ($signOutDateLabel !== ''): ?>
                                            <span class="record-stack-sub"><?php echo htmlspecialchars($signOutDateLabel); ?></span>
                                        <?php endif; ?>
                                        <?php if ($signOutStatus !== ''): ?>
                                            <span class="status-pill <?php echo htmlspecialchars(attendanceRecordStatusClass($signOutStatus)); ?>"><?php echo htmlspecialchars($signOutStatus); ?></span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <?php if (!empty($orgAdminScope)): ?>
                                <td class="text-center">
                                    <?php if (!empty($adminRequestableRecordIds[(int)($record['id'] ?? 0)])): ?>
                                    <button type="button" class="records-request-btn" data-record-request="<?php echo (int)($record['id'] ?? 0); ?>" data-record-label="<?php echo htmlspecialchars($fullName . ' · ' . ($record['event_name'] ?? '')); ?>">Request deletion</button>
                                    <?php else: ?>
                                    <span aria-label="Deletion request unavailable">—</span>
                                    <?php endif; ?>
                                </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="records-empty-row" data-empty="1" hidden>
                            <td colspan="<?php echo !empty($orgAdminScope) ? 8 : 7; ?>" class="empty-state">No attendance records match these filters.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="pagination" id="records-pagination"></div>
    </div>
</section>

<?php if (!empty($orgAdminScope)): ?>
<div class="confirm-overlay" id="record-delete-modal" aria-hidden="true">
    <div class="confirm-card record-delete-card" role="dialog" aria-modal="true" aria-labelledby="record-delete-title">
        <h3 class="confirm-title" id="record-delete-title">Request record deletion</h3>
        <p class="confirm-text">Explain why <strong id="record-delete-label"></strong> should be removed. A Super Admin will review your proof.</p>
        <form method="POST" action="Attendance_records.php" enctype="multipart/form-data" id="record-delete-form">
            <input type="hidden" name="action" value="request_delete_record">
            <input type="hidden" name="record_id" id="record-delete-id">
            <div class="deletion-reason-field">
                <label for="record-delete-reason">Reason</label>
                <textarea id="record-delete-reason" name="reason" data-deletion-reason minlength="20" maxlength="255" placeholder="Describe what is wrong with this record and why it should be removed" required aria-describedby="record-delete-reason-guidance record-delete-reason-error"></textarea>
                <div class="deletion-reason-guidance"><span id="record-delete-reason-guidance">At least 20 characters and 3 words.</span><span class="deletion-reason-count">0 / 255</span></div>
                <p class="deletion-reason-error" id="record-delete-reason-error" role="alert" hidden></p>
            </div>
            <?php $proofInputId = 'record-delete-proof'; $proofFormId = ''; include __DIR__ . '/deletion_proof_field.php'; ?>
            <div class="confirm-actions">
                <button type="button" class="confirm-btn confirm-cancel" id="record-delete-cancel">Cancel</button>
                <button type="submit" class="confirm-btn confirm-reject">Send request</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<div class="confirm-overlay live-scan-modal" id="live-scan-modal" aria-hidden="true">
    <div class="confirm-card schedule-card" role="dialog" aria-modal="true" aria-labelledby="live-scan-title">
        <div class="schedule-modal-head">
            <h3 id="live-scan-title">Add Attendance</h3>
            <p>Enter a student ID to record attendance for an approved event today.</p>
        </div>
        <div class="schedule-view-body">
            <form id="live-manual-form" autocomplete="off" novalidate>
            <div class="live-scan-row">
            <div class="live-latest" id="live-latest">
                <div class="live-latest-empty" id="live-latest-empty">
                    <h4>Waiting for a student ID</h4>
                    <p>Enter a student ID to see the latest attendance here.</p>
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

            <div class="live-id-panel">
                <label class="live-field" for="live-event-id">
                    <span>Event</span>
                    <select id="live-event-id" name="event_id" required<?php echo empty($liveEvents) ? ' disabled' : ''; ?>>
                        <?php if (empty($liveEvents)): ?>
                            <option value="">No approved event today</option>
                        <?php else: ?>
                            <?php foreach ($liveEvents as $eventRow): ?>
                                <option value="<?php echo (int)$eventRow['id']; ?>"<?php echo (int)$eventRow['id'] === (int)$liveDefaultEventId ? ' selected' : ''; ?>>
                                    <?php echo htmlspecialchars(liveAttendanceEventOptionLabel($eventRow), ENT_QUOTES, 'UTF-8'); ?>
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
            </div>
            </div>
            </form>

            <div class="live-recent-wrap">
                <h4>Recent this event day</h4>
                <ul class="live-recent-list" id="live-recent-list">
                    <li class="live-recent-empty" data-empty="1">No attendance has been recorded yet today.</li>
                </ul>
            </div>

            <div class="confirm-actions">
                <button type="button" class="confirm-btn confirm-cancel" id="live-scan-close">Close</button>
            </div>
        </div>
    </div>
</div>
