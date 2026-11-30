<section class="dash-grid">
    <div class="dash-card span-12">
        <div class="dash-card-head">
            <div>
                <h3>Unregistered scanned cards</h3>
                <p>Each UID was read from a physical card and is still waiting to be enrolled.</p>
            </div>
        </div>

        <div class="records-filter-row">
            <label class="records-filter-field records-search-field" for="scanned-uid-search">
                <div class="records-search-wrap">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    <input type="search" readonly onpointerdown="this.readOnly=false" onkeydown="this.readOnly=false" id="scanned-uid-search" placeholder="Search UID" autocomplete="off" spellcheck="false" autocapitalize="off" aria-label="Search scanned UIDs">
                </div>
            </label>
        </div>

        <div class="table-wrap">
            <table class="dash-table records-table" id="scanned-uids-table">
                <thead>
                    <tr>
                        <th>RFID UID</th>
                        <th>First scanned</th>
                        <th>Last scanned</th>
                        <th>Scans</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($scannedUidRows)): ?>
                        <tr class="records-empty-row" data-empty="1">
                            <td colspan="4" class="empty-state">No unregistered cards have been scanned yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($scannedUidRows as $row): ?>
                            <?php
                                $uid = trim((string)($row['rfid_uid'] ?? ''));
                                $first = strtotime((string)($row['first_scanned_at'] ?? ''));
                                $last = strtotime((string)($row['last_scanned_at'] ?? ''));
                            ?>
                            <tr data-search="<?php echo htmlspecialchars(strtolower($uid)); ?>">
                                <td><?php echo htmlspecialchars($uid); ?></td>
                                <td><?php echo $first ? htmlspecialchars(date('M j, Y g:i A', $first)) : '—'; ?></td>
                                <td><?php echo $last ? htmlspecialchars(date('M j, Y g:i A', $last)) : '—'; ?></td>
                                <td><?php echo (int)($row['scan_count'] ?? 0); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="records-empty-row" data-empty="1" hidden>
                            <td colspan="4" class="empty-state">No scanned UID matches this search.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="pagination" id="scanned-pagination"></div>
    </div>
</section>
