<?php
/* ============================================================
   ACTIVITY LOG HELPER — UiAttend
   Shared User-Agent detection + generic activity recorder.
   Included automatically by server/db.php so logActivity()
   is available on every page that connects to the database.
   ============================================================ */

function activityDevice($ua) {
    $ua = $ua !== null ? $ua : '';
    if (stripos($ua, 'android') !== false) return 'Mobile (Android)';
    if (stripos($ua, 'iphone') !== false || stripos($ua, 'ipad') !== false) return 'iOS Device';
    if (stripos($ua, 'windows') !== false) return 'Desktop (Windows)';
    if (stripos($ua, 'macintosh') !== false || stripos($ua, 'mac os') !== false) return 'Desktop (Mac)';
    if (stripos($ua, 'linux') !== false) return 'Desktop (Linux)';
    return 'Unknown Device';
}

function activityBrowser($ua) {
    $ua = $ua !== null ? $ua : '';
    if (stripos($ua, 'edg') !== false) return 'Edge';
    if (stripos($ua, 'chrome') !== false) return 'Chrome';
    if (stripos($ua, 'firefox') !== false) return 'Firefox';
    if (stripos($ua, 'safari') !== false) return 'Safari';
    if (stripos($ua, 'opera') !== false || stripos($ua, 'opr') !== false) return 'Opera';
    return 'Unknown';
}

function activityOs($ua) {
    $ua = $ua !== null ? $ua : '';
    if (stripos($ua, 'windows nt 10') !== false) return 'Windows 10/11';
    if (stripos($ua, 'windows') !== false) return 'Windows';
    if (stripos($ua, 'android') !== false) return 'Android';
    if (stripos($ua, 'iphone') !== false) return 'iOS (iPhone)';
    if (stripos($ua, 'ipad') !== false) return 'iPadOS';
    if (stripos($ua, 'mac os') !== false) return 'macOS';
    if (stripos($ua, 'linux') !== false) return 'Linux';
    return 'Unknown';
}

/**
 * Record a transaction into the activity_logs table.
 *
 * @param mysqli|null $connect    Database connection
 * @param int|null    $userId     Acting user's users.id (null when unknown)
 * @param string|null $username   Acting username (or attempted username)
 * @param string|null $role       Acting user's role ('SuperAdmin','Admin','User')
 * @param string      $type       Category: Login, Logout, Registration, Account, Security, Profile
 * @param string|null $desc       Human-readable description
 * @param string      $status     'Success' or 'Failed'
 */
function logActivity($connect, $userId, $username, $role, $type, $desc, $status = 'Success') {
    if (!$connect) return;
    if ($type === 'System' && function_exists('logSystem')) {
        logSystem($connect, $userId, $username, $role, 'System', $desc, $status);
        return;
    }
    $userAgent = isset($_SERVER['HTTP_USER_AGENT']) ? (string)$_SERVER['HTTP_USER_AGENT'] : '';
    $ip        = isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : '';
    if ($ip === '::1') { $ip = '127.0.0.1'; }
    $device  = activityDevice($userAgent);
    $browser = activityBrowser($userAgent);
    $os      = activityOs($userAgent);
    $desc    = mb_substr((string)$desc, 0, 255);

    $sql = "INSERT INTO activity_logs (user_id, username, role, activity_type, description, activity_status, ip_address, device, browser, os, user_agent)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    if ($stmt = @mysqli_prepare($connect, $sql)) {
        @mysqli_stmt_bind_param($stmt, 'issssssssss', $userId, $username, $role, $type, $desc, $status, $ip, $device, $browser, $os, $userAgent);
        @mysqli_stmt_execute($stmt);
        @mysqli_stmt_close($stmt);
    }
}