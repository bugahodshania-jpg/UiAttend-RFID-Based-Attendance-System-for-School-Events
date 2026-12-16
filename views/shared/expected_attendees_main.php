<?php
if (!function_exists('expectedEsc')) {
    function expectedEsc($value) {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}
$expectedStudents = $expectedData['students'];
$expectedOrg = $expectedData['organization'];
$expectedRecordedCount = 0;
foreach ($expectedStudents as $student) {
    if (!empty($student['record'])) $expectedRecordedCount++;
}
$expectedTotal = count($expectedStudents);
?>
<a class="expected-back" href="Live_attendance.php">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
    Back to Live Attendance
</a>

<section class="dash-grid">
    <div class="dash-card span-12">
        <div class="dash-card-head expected-head">
            <div>
                <?php if ($expectedEvent): ?>
                    <h3><?php echo expectedEsc($expectedEvent['event_name']); ?> · <?php echo expectedEsc($expectedEvent['session']); ?></h3>
                    <p>
                        <?php echo expectedEsc(date('M j, Y', strtotime((string)$expectedEvent['event_date']))); ?> ·
                        <?php if ($expectedOrg): ?>
                            <?php echo expectedEsc($expectedData['scope_label']); ?>
                        <?php else: ?>
                            <?php echo expectedEsc($expectedEvent['organization_name']); ?> is not a registered organization, so all students are listed.
                        <?php endif; ?>
                    </p>
                <?php else: ?>
                    <h3>Expected Attendees</h3>
                    <p>Choose one of today's events.</p>
                <?php endif; ?>
            </div>
            <?php if (!empty($expectedEventOptions)): ?>
            <label class="live-field expected-event-field" for="expected-event-id">
                <span>Event</span>
                <select id="expected-event-id" aria-label="Choose an event">
                    <?php if (!$expectedEvent): ?><option value="" selected>Select an event</option><?php endif; ?>
                    <?php foreach ($expectedEventOptions as $option): ?>
                        <option value="<?php echo (int)$option['id']; ?>"<?php echo $expectedEvent && (int)$option['id'] === (int)$expectedEvent['id'] ? ' selected' : ''; ?>><?php echo expectedEsc(liveAttendanceEventOptionLabel($option)); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <?php endif; ?>
        </div>

        <?php if (!$expectedEvent): ?>
            <p class="empty-state expected-empty">
                <?php echo empty($expectedEventOptions) ? 'There is no approved event today.' : 'That event was not found, or it belongs to another organization.'; ?>
            </p>
        <?php else: ?>
            <div class="expected-stats">
                <div class="expected-stat"><span>Expected</span><strong><?php echo $expectedTotal; ?></strong></div>
                <div class="expected-stat is-recorded"><span>Recorded</span><strong><?php echo $expectedRecordedCount; ?></strong></div>
                <div class="expected-stat is-waiting"><span>Not yet recorded</span><strong><?php echo $expectedTotal - $expectedRecordedCount; ?></strong></div>
                <div class="expected-stat is-guest" title="Students outside this organization's scope who recorded attendance"><span>Guests</span><strong><?php echo (int)$expectedData['guests']; ?></strong></div>
            </div>

            <div class="records-filter-row">
                <label class="records-filter-field records-status-filter" for="expected-status-filter">
                    <select id="expected-status-filter" aria-label="Filter by attendance">
                        <option value="all" selected>All students</option>
                        <option value="recorded">Recorded</option>
                        <option value="waiting">Not yet recorded</option>
                    </select>
                </label>
                <button type="button" class="records-clear-btn" id="expected-clear" aria-label="Clear filters">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                    Clear
                </button>
                <label class="records-filter-field records-search-field" for="expected-search">
                    <div class="records-search-wrap">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                        <input type="search" id="expected-search" placeholder="Search name, ID or RFID" autocomplete="off" spellcheck="false" aria-label="Search by name, student ID or RFID">
                    </div>
                </label>
            </div>

            <div class="table-wrap">
                <table class="dash-table expected-table" id="expected-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>RFID UID</th>
                            <th>Program</th>
                            <th>Sign In</th>
                            <th>Sign Out</th>
                            <th>Attendance</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($expectedStudents as $student): ?>
                            <?php
                                $rec = $student['record'];
                                $name = attendanceRecordFullName($student);
                                $rfid = trim((string)($student['rfid_uid'] ?? ''));
                                $program = trim((string)($student['program'] ?? ''));
                                $college = trim((string)($student['college'] ?? ''));
                                $search = strtolower($name . ' ' . ($student['public_user_id'] ?? '') . ' ' . $rfid);
                            ?>
                            <tr data-state="<?php echo $rec ? 'recorded' : 'waiting'; ?>" data-search="<?php echo expectedEsc($search); ?>">
                                <td>
                                    <div class="record-stack">
                                        <span class="record-stack-main"><?php echo expectedEsc($name); ?></span>
                                        <span class="record-stack-sub"><?php echo expectedEsc($student['public_user_id'] ?? ''); ?></span>
                                    </div>
                                </td>
                                <td><?php echo $rfid !== '' ? expectedEsc($rfid) : '<span class="expected-muted">No card</span>'; ?></td>
                                <td>
                                    <div class="record-stack">
                                        <span class="record-stack-main"><?php echo $program !== '' ? expectedEsc($program) : '—'; ?></span>
                                        <span class="record-stack-sub"><?php echo expectedEsc($college); ?></span>
                                    </div>
                                </td>
                                <?php foreach (['sign_in', 'sign_out'] as $punch): ?>
                                <td>
                                    <?php if ($rec && !empty($rec[$punch . '_at'])): ?>
                                        <div class="record-stack">
                                            <span class="record-stack-main"><?php echo expectedEsc(formatAttendanceRecordPunch($rec[$punch . '_at'])); ?></span>
                                            <span><span class="status-pill <?php echo expectedEsc(attendanceRecordStatusClass((string)$rec[$punch . '_status'])); ?>"><?php echo expectedEsc($rec[$punch . '_status']); ?></span></span>
                                        </div>
                                    <?php else: ?>
                                        <span class="expected-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <?php endforeach; ?>
                                <td>
                                    <?php if ($rec): ?>
                                        <span class="status-pill pill-green">Recorded</span>
                                    <?php else: ?>
                                        <span class="status-pill expected-pill-waiting">Not yet</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr data-empty="1"<?php echo $expectedTotal ? ' hidden' : ''; ?>>
                            <td colspan="6" class="empty-state">
                                <?php if ($expectedTotal): ?>
                                    No students match these filters.
                                <?php elseif ($expectedOrg && $expectedOrg['scope_type'] === 'members'): ?>
                                    This organization has no members yet. A Super Admin can add them in Organization Registration.
                                <?php else: ?>
                                    No approved students fall inside this organization's scope.
                                <?php endif; ?>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="pagination" id="expected-pagination"></div>
        <?php endif; ?>
    </div>
</section>
