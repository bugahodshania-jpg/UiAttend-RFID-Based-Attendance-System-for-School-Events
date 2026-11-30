<section class="dash-grid">
    <div class="dash-card span-12">
        <div class="dash-card-head">
            <div>
                <h3>Student concerns</h3>
                <p>Open a concern to read the student’s reason, correct the record if needed, and reply.</p>
            </div>
        </div>

        <?php if ($concernError !== ''): ?>
            <p class="concern-banner concern-banner-error"><?php echo htmlspecialchars($concernError); ?></p>
        <?php endif; ?>

        <div class="records-filter-row">
            <label class="records-filter-field records-status-filter" for="concern-status-filter">
                <select id="concern-status-filter" aria-label="Filter concerns by status">
                    <option value="All" selected>All Statuses</option>
                    <option value="Pending">Pending</option>
                    <option value="Reviewed">Reviewed</option>
                    <option value="Replied">Replied</option>
                    <option value="Updated">Updated</option>
                    <option value="Resolved">Resolved</option>
                </select>
            </label>
            <button type="button" class="records-clear-btn" id="concern-clear-filters" title="Clear filters" aria-label="Clear filters">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                Clear
            </button>
            <label class="records-filter-field records-search-field" for="concern-search">
                <div class="records-search-wrap">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    <input type="search" readonly onpointerdown="this.readOnly=false" onkeydown="this.readOnly=false" id="concern-search" placeholder="Search student or event" autocomplete="off" spellcheck="false" autocapitalize="off" aria-label="Search student or event">
                </div>
            </label>
        </div>

        <div class="table-wrap concerns-table-wrap">
            <table class="dash-table concerns-table" id="attendance-concerns-table">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Event</th>
                        <th>Session</th>
                        <th>Concern</th>
                        <th>Status</th>
                        <th>Submitted</th>
                        <th class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($attendanceConcerns)): ?>
                        <tr class="records-empty-row" data-empty="1">
                            <td colspan="7" class="empty-state">No attendance concerns yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($attendanceConcerns as $concern): ?>
                            <?php
                                $studentName = trim((string)($concern['student_name'] ?? ''));
                                if ($studentName === '') {
                                    $studentName = attendanceRecordFullName($concern);
                                }
                                $status = (string)($concern['status'] ?? 'Pending');
                                $submitted = strtotime((string)($concern['created_at'] ?? ''));
                                $preview = (string)($concern['message'] ?? '');
                                if (strlen($preview) > 80) {
                                    $preview = substr($preview, 0, 77) . '...';
                                }
                                $search = strtolower(trim($studentName . ' ' . ($concern['student_public_user_id'] ?? '') . ' ' . ($concern['event_name'] ?? '') . ' ' . ($concern['organization_name'] ?? '')));
                            ?>
                            <tr
                                data-id="<?php echo (int)$concern['id']; ?>"
                                data-status="<?php echo htmlspecialchars($status); ?>"
                                data-search="<?php echo htmlspecialchars($search); ?>"
                            >
                                <td class="records-stack-td">
                                    <div class="record-stack">
                                        <span class="record-stack-main"><?php echo htmlspecialchars($studentName); ?></span>
                                        <span class="record-stack-sub"><?php echo htmlspecialchars($concern['student_public_user_id'] ?? $concern['public_user_id'] ?? ''); ?></span>
                                    </div>
                                </td>
                                <td class="records-stack-td">
                                    <div class="record-stack">
                                        <span class="record-stack-main"><?php echo htmlspecialchars($concern['event_name'] ?? '—'); ?></span>
                                        <span class="record-stack-sub"><?php echo htmlspecialchars($concern['organization_name'] ?? ''); ?></span>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($concern['session'] ?? '—'); ?></td>
                                <td class="records-stack-td"><?php echo htmlspecialchars($preview); ?></td>
                                <td><span class="status-pill <?php echo htmlspecialchars(attendanceConcernStatusClass($status)); ?>"><?php echo htmlspecialchars($status); ?></span></td>
                                <td class="records-stack-td">
                                    <div class="record-stack">
                                        <span class="record-stack-main"><?php echo htmlspecialchars($submitted ? date('M j, Y', $submitted) : '—'); ?></span>
                                        <?php if ($submitted): ?>
                                            <span class="record-stack-sub"><?php echo htmlspecialchars(date('g:i A', $submitted)); ?></span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <div class="row-actions">
                                        <button type="button" class="row-btn" data-concern-action="review" title="Review concern" aria-label="Review concern">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="records-empty-row" data-empty="1" hidden>
                            <td colspan="7" class="empty-state">No concerns match these filters.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
