<section class="dash-grid">
    <div class="dash-card span-12">
        <div class="dash-card-head">
            <div>
                <h3>Attendance Records</h3>
                <p><?php echo !empty($orgAdminScope) ? 'These are the students in your scope. Request deletion if a record should be removed.' : 'Sign-in and sign-out history for each event session.'; ?></p>
            </div>
        </div>

        <div class="records-filter-row">
            <label class="records-filter-field" for="records-date-filter">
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
                    <input type="search" id="records-user-search" placeholder="Search user ID or RFID" autocomplete="off" aria-label="Search by user ID or RFID">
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
                                        <span class="record-stack-sub"><?php echo htmlspecialchars($publicIdLabel); ?></span>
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
                                    <button type="button" class="records-request-btn" data-record-request="<?php echo (int)($record['id'] ?? 0); ?>" data-record-label="<?php echo htmlspecialchars($fullName . ' · ' . ($record['event_name'] ?? '')); ?>">Request deletion</button>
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
