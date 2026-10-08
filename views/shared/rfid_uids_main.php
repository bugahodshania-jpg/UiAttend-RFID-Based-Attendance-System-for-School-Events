<section class="dash-grid">
    <div class="dash-card span-12">
        <div class="dash-card-head">
            <div>
                <h3>User RFID UIDs</h3>
                <p>Each UID is stored in the user school record and used when a card is tapped.</p>
            </div>
        </div>

        <div class="records-filter-row">
            <label class="records-filter-field records-search-field" for="rfid-user-search">
                <div class="records-search-wrap">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    <input type="search" id="rfid-user-search" placeholder="Search name, user ID, or UID" autocomplete="off" aria-label="Search RFID UIDs">
                </div>
            </label>
        </div>

        <div class="table-wrap">
            <table class="dash-table records-table" id="rfid-uids-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>User ID</th>
                        <th>Role</th>
                        <th>RFID UID</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rfidUidRows)): ?>
                        <tr class="records-empty-row" data-empty="1">
                            <td colspan="4" class="empty-state">No users yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($rfidUidRows as $row): ?>
                            <?php
                                $fullName = attendanceRecordFullName($row);
                                $publicId = (string)($row['user_id'] ?? '');
                                $role = (string)($row['role'] ?? '');
                                $uid = trim((string)($row['rfid_uid'] ?? ''));
                                $search = strtolower($fullName . ' ' . $publicId . ' ' . $uid . ' ' . $role);
                            ?>
                            <tr data-search="<?php echo htmlspecialchars($search); ?>">
                                <td><?php echo htmlspecialchars($fullName); ?></td>
                                <td><?php echo htmlspecialchars($publicId); ?></td>
                                <td><?php echo htmlspecialchars($role !== '' ? $role : '—'); ?></td>
                                <td><?php echo htmlspecialchars($uid !== '' ? $uid : '—'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="records-empty-row" data-empty="1" hidden>
                            <td colspan="4" class="empty-state">No users match this search.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
