<?php
/**
 * Live attendance status shown in the page header.
 *
 * The RFID terminal (server/device_attendance.php) records a heartbeat on every
 * request it makes: it polls every 15 seconds and posts each card tap. A reader
 * counts as online while its last heartbeat is newer than ATTENDANCE_READER_ONLINE_SECONDS.
 */
require_once __DIR__ . '/live_attendance.php';

const ATTENDANCE_READER_ONLINE_SECONDS = 45; // three missed 15-second polls

function ensureRfidDeviceHeartbeatTable($connect) {
    static $done = false;
    if ($done || !$connect) {
        return (bool)$connect;
    }
    $done = (bool)@mysqli_query($connect, "CREATE TABLE IF NOT EXISTS rfid_device_heartbeats (
        device_key VARCHAR(64) NOT NULL PRIMARY KEY,
        ip_address VARCHAR(45) NOT NULL DEFAULT '',
        last_seen_at DATETIME NOT NULL,
        last_action VARCHAR(16) NOT NULL DEFAULT '',
        last_scan_at DATETIME NULL DEFAULT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    return $done;
}

/** Called by the RFID terminal endpoint after the device token is accepted. */
function recordRfidDeviceHeartbeat($connect, $action) {
    if (!ensureRfidDeviceHeartbeatTable($connect)) {
        return;
    }
    $ip = substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
    $key = hash('sha256', $ip !== '' ? $ip : 'unknown');
    $action = substr(preg_replace('/[^a-z_]/', '', strtolower((string)$action)), 0, 16);
    $isScan = $action === 'punch' ? 1 : 0;
    $sql = "INSERT INTO rfid_device_heartbeats (device_key, ip_address, last_seen_at, last_action, last_scan_at)
            VALUES (?, ?, NOW(), ?, IF(? = 1, NOW(), NULL))
            ON DUPLICATE KEY UPDATE ip_address = VALUES(ip_address), last_seen_at = NOW(),
                last_action = VALUES(last_action),
                last_scan_at = IF(? = 1, NOW(), last_scan_at)";
    if ($stmt = @mysqli_prepare($connect, $sql)) {
        mysqli_stmt_bind_param($stmt, 'sssii', $key, $ip, $action, $isScan, $isScan);
        @mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}

/** The event whose scan window is open right now (same rule the RFID terminal uses). */
function attendanceCurrentOpenEvent($connect, array $events = null) {
    $events = $events ?? liveAttendanceTodayEvents($connect);
    $now = time();
    $best = null;
    $bestStart = 0;
    foreach ($events as $event) {
        $start = attendanceEventWindowTimestamp($event, 'time_start', $now);
        $absent = attendanceEventWindowTimestamp($event, 'time_absent', $now);
        if (!$start || !$absent) {
            continue;
        }
        if ($now >= $start && $now <= ($absent + 3600)) {
            if ($best === null || $start >= $bestStart) {
                $best = $event;
                $bestStart = $start;
            }
        }
    }
    return $best;
}

function attendanceStatusSnapshot($connect) {
    $readers = ['online' => 0, 'known' => 0, 'last_seen_seconds' => null, 'last_scan_seconds' => null];
    if (ensureRfidDeviceHeartbeatTable($connect)) {
        $sql = "SELECT COUNT(*) AS known,
                       SUM(last_seen_at >= DATE_SUB(NOW(), INTERVAL " . (int)ATTENDANCE_READER_ONLINE_SECONDS . " SECOND)) AS online,
                       TIMESTAMPDIFF(SECOND, MAX(last_seen_at), NOW()) AS seen_ago,
                       TIMESTAMPDIFF(SECOND, MAX(last_scan_at), NOW()) AS scan_ago
                FROM rfid_device_heartbeats";
        if ($res = @mysqli_query($connect, $sql)) {
            $row = mysqli_fetch_assoc($res) ?: [];
            mysqli_free_result($res);
            $readers['known'] = (int)($row['known'] ?? 0);
            $readers['online'] = (int)($row['online'] ?? 0);
            $readers['last_seen_seconds'] = isset($row['seen_ago']) ? max(0, (int)$row['seen_ago']) : null;
            $readers['last_scan_seconds'] = isset($row['scan_ago']) ? max(0, (int)$row['scan_ago']) : null;
        }
    }

    $events = liveAttendanceTodayEvents($connect);
    $open = attendanceCurrentOpenEvent($connect, $events);
    $now = time();
    $event = null;
    if ($open) {
        $absent = attendanceEventWindowTimestamp($open, 'time_absent', $now);
        $event = [
            'name' => (string)($open['event_name'] ?? ''),
            'session' => (string)($open['session'] ?? ''),
            'type' => strtoupper((string)($open['attendance_type'] ?? '')),
            'window' => trim(formatAttendanceEventTime($open['time_start'] ?? '') . ' - ' . formatAttendanceEventTime($open['time_absent'] ?? '')),
            'punch_status' => attendanceEventPunchStatus($open),
            'ends_in_seconds' => $absent > $now ? $absent - $now : 0,
        ];
    }
    $next = null;
    $nextStart = 0;
    foreach ($events as $row) {
        $start = attendanceEventWindowTimestamp($row, 'time_start', $now);
        if ($start > $now && ($next === null || $start < $nextStart)) {
            $next = $row;
            $nextStart = $start;
        }
    }

    $readerOnline = $readers['online'] > 0;
    if ($readers['known'] === 0) {
        $state = 'no_reader';
    } elseif (!$readerOnline) {
        $state = 'offline';
    } else {
        $state = $event ? 'online' : 'standby';
    }

    return [
        'ok' => true,
        'state' => $state,
        'readers' => $readers,
        'event' => $event,
        'next_event' => $next ? [
            'name' => (string)($next['event_name'] ?? ''),
            'starts' => formatAttendanceEventTime($next['time_start'] ?? ''),
            'starts_in_seconds' => $nextStart - $now,
        ] : null,
        'online_after_seconds' => ATTENDANCE_READER_ONLINE_SECONDS,
        'server_time' => date('Y-m-d H:i:s'),
    ];
}
