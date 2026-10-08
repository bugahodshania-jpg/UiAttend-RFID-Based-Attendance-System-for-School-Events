<?php
if (!isset($unreadNotifications)) $unreadNotifications = 0;
if (!isset($notifications) || !is_array($notifications)) $notifications = [];
$notifications = array_slice($notifications, 0, 5);
?>
<div class="notif-wrap">
    <button type="button" class="notif-btn" id="notif-btn" aria-label="Notifications" aria-haspopup="true" aria-expanded="false">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
            <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
        </svg>
        <span class="notif-badge<?php echo $unreadNotifications > 0 ? '' : ' is-hidden'; ?>" id="notif-badge"><?php echo $unreadNotifications > 99 ? '99+' : (int)$unreadNotifications; ?></span>
    </button>
    <div class="notif-panel" id="notif-panel" hidden>
        <div class="notif-panel-head">
            <h4>Notifications</h4>
        </div>
        <div class="notif-list" id="notif-list">
            <?php if (empty($notifications)): ?>
            <p class="notif-empty">No notifications yet.</p>
            <?php else: ?>
            <?php foreach ($notifications as $item): ?>
            <?php
                $status = (string)($item['status'] ?? '');
                $unread = array_key_exists('is_read', $item) ? ((int)$item['is_read'] === 0) : ($status === 'Failed');
                $link = (string)($item['link'] ?? 'ActivityLogs.php');
                $statusClass = '';
                if ($status === 'Failed') $statusClass = ' is-failed';
                elseif ($status === 'Success') $statusClass = ' is-success';
                elseif ($status === 'Action needed') $statusClass = ' is-action';
            ?>
            <button type="button" class="notif-item<?php echo $unread ? ' is-unread' : ''; ?>" data-id="<?php echo htmlspecialchars((string)($item['id'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" data-link="<?php echo htmlspecialchars(rawurlencode($link), ENT_QUOTES, 'UTF-8'); ?>">
                <span class="notif-item-dot" aria-hidden="true"></span>
                <span class="notif-item-body">
                    <span class="notif-item-title"><?php echo htmlspecialchars((string)($item['title'] ?? 'Notification'), ENT_QUOTES, 'UTF-8'); ?></span>
                    <span class="notif-item-msg"><?php echo htmlspecialchars((string)($item['message'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
                    <span class="notif-item-meta">
                        <span class="notif-item-time"><?php echo htmlspecialchars((string)($item['time_label'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
                        <span class="notif-item-status<?php echo $statusClass; ?>"><?php echo htmlspecialchars($status, ENT_QUOTES, 'UTF-8'); ?></span>
                    </span>
                </span>
            </button>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <div class="notif-panel-foot">
            <a href="ActivityLogs.php" id="notif-view-all">View all</a>
        </div>
    </div>
</div>
