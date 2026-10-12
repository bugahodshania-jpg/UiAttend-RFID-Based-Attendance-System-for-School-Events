<?php
$rfidUpdated = (string)($rfidUpdated ?? '');
$rfidUpdatedMessage = '';
if ($rfidUpdated === 'rfid_taken') {
    $rfidUpdatedMessage = 'That RFID UID is already registered to another user.';
} elseif ($rfidUpdated === 'rfid_not_scanned') {
    $rfidUpdatedMessage = 'Scan this card on the reader first. Enrollment only accepts a UID from Scanned UID.';
} elseif ($rfidUpdated === 'rfid') {
    $rfidUpdatedMessage = 'RFID UID must be 8–20 letters or numbers, with no spaces.';
} elseif ($rfidUpdated === 'scope') {
    $rfidUpdatedMessage = 'That account is outside your student scope.';
} elseif ($rfidUpdated !== '' && $rfidUpdated !== 'success') {
    $rfidUpdatedMessage = 'The RFID UID could not be saved.';
}
?>
<?php if ($rfidUpdated === 'success'): ?>
<div class="toast-success" id="rfid-uid-toast" role="status">
    <span class="toast-icon">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
    </span>
    <div class="toast-content">
        <strong>RFID UID updated</strong>
        <span>The card number for this user has been saved.</span>
    </div>
    <button type="button" class="toast-close" id="rfid-uid-toast-close" aria-label="Dismiss">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
    </button>
</div>
<?php elseif ($rfidUpdatedMessage !== ''): ?>
<div class="toast-success toast-error" id="rfid-uid-toast" role="alert">
    <span class="toast-icon">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
    </span>
    <div class="toast-content">
        <strong>RFID UID was not saved</strong>
        <span><?php echo htmlspecialchars($rfidUpdatedMessage); ?></span>
    </div>
    <button type="button" class="toast-close" id="rfid-uid-toast-close" aria-label="Dismiss">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
    </button>
</div>
<?php endif; ?>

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
                        <th class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rfidUidRows)): ?>
                        <tr class="records-empty-row" data-empty="1">
                            <td colspan="5" class="empty-state">No registered users yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($rfidUidRows as $row): ?>
                            <?php
                                $fullName = (string)($row['full_name'] ?? '');
                                $publicId = (string)($row['user_id'] ?? '');
                                $role = (string)($row['role'] ?? '');
                                $uid = trim((string)($row['rfid_uid'] ?? ''));
                                $search = strtolower($fullName . ' ' . $publicId . ' ' . $uid . ' ' . $role);
                            ?>
                            <tr
                                data-search="<?php echo htmlspecialchars($search); ?>"
                                data-id="<?php echo (int)($row['id'] ?? 0); ?>"
                                data-name="<?php echo htmlspecialchars($fullName); ?>"
                                data-user-id="<?php echo htmlspecialchars($publicId); ?>"
                                data-role="<?php echo htmlspecialchars($role); ?>"
                                data-rfid="<?php echo htmlspecialchars($uid); ?>"
                            >
                                <td><?php echo htmlspecialchars($fullName); ?></td>
                                <td><?php echo htmlspecialchars($publicId); ?></td>
                                <td><?php echo htmlspecialchars($role !== '' ? $role : '—'); ?></td>
                                <td><?php echo htmlspecialchars($uid !== '' ? $uid : '—'); ?></td>
                                <td class="text-center">
                                    <div class="row-actions">
                                        <div class="row-menu">
                                            <button type="button" class="row-btn btn-menu" title="Actions" aria-label="Actions" aria-haspopup="true" aria-expanded="false">
                                                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="2"></circle><circle cx="12" cy="12" r="2"></circle><circle cx="12" cy="19" r="2"></circle></svg>
                                            </button>
                                            <div class="row-menu-drawer" role="menu" aria-hidden="true">
                                                <button type="button" class="row-menu-item" role="menuitem" onclick="openRfidViewModal(getMenuRow(this))">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                                    View
                                                </button>
                                                <button type="button" class="row-menu-item" role="menuitem" onclick="openRfidEditModal(getMenuRow(this))">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 1 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>
                                                    Edit
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="records-empty-row" data-empty="1" hidden>
                            <td colspan="5" class="empty-state">No users match this search.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="pagination" id="rfid-pagination"></div>
    </div>
</section>

<div class="confirm-overlay" id="rfid-view-modal" aria-hidden="true">
    <div class="confirm-card schedule-card" role="dialog" aria-modal="true" aria-labelledby="rfid-view-title">
        <div class="schedule-modal-head">
            <h3 id="rfid-view-title">View RFID UID</h3>
            <p>Registered card for this user.</p>
        </div>
        <div class="schedule-view-body">
            <div class="schedule-grid">
                <div class="schedule-field">
                    <span class="view-label">Name</span>
                    <span class="view-value" id="rfid-view-name"></span>
                </div>
                <div class="schedule-field">
                    <span class="view-label">User ID</span>
                    <span class="view-value" id="rfid-view-userid"></span>
                </div>
                <div class="schedule-field">
                    <span class="view-label">Role</span>
                    <span class="view-value" id="rfid-view-role"></span>
                </div>
                <div class="schedule-field">
                    <span class="view-label">RFID UID</span>
                    <span class="view-value" id="rfid-view-uid"></span>
                </div>
            </div>
            <div class="confirm-actions">
                <button type="button" class="confirm-btn confirm-cancel" id="rfid-view-close">Close</button>
            </div>
        </div>
    </div>
</div>

<div class="confirm-overlay" id="rfid-edit-modal" aria-hidden="true">
    <div class="confirm-card schedule-card" role="dialog" aria-modal="true" aria-labelledby="rfid-edit-title">
        <div class="schedule-modal-head">
            <h3 id="rfid-edit-title">Edit RFID UID</h3>
            <p>Use a UID that was scanned and is not enrolled yet, or keep this user's current card.</p>
        </div>
        <form method="post" action="Rfid_uids.php" id="rfid-edit-form">
            <input type="hidden" name="action" value="update_rfid">
            <input type="hidden" name="user_id" id="rfid-edit-id" value="">
            <div class="schedule-form-error" id="rfid-edit-error" hidden></div>
            <div class="schedule-grid">
                <div class="schedule-field">
                    <label for="rfid-edit-name">Name</label>
                    <input type="text" id="rfid-edit-name" readonly>
                </div>
                <div class="schedule-field">
                    <label for="rfid-edit-userid">User ID</label>
                    <input type="text" id="rfid-edit-userid" readonly>
                </div>
                <div class="schedule-field">
                    <label for="rfid-edit-role">Role</label>
                    <input type="text" id="rfid-edit-role" readonly>
                </div>
                <div class="schedule-field">
                    <label for="rfid-edit-uid">RFID UID</label>
                    <input type="text" id="rfid-edit-uid" name="rfid_uid" maxlength="20" autocomplete="off" required placeholder="Scan or enter RFID UID">
                </div>
            </div>
            <div class="confirm-actions">
                <button type="button" class="confirm-btn confirm-cancel" id="rfid-edit-cancel">Cancel</button>
                <button type="submit" class="confirm-btn confirm-ok">Save UID</button>
            </div>
        </form>
    </div>
</div>
