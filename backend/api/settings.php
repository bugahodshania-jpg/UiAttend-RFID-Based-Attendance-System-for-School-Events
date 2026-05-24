<?php

declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Credentials: true');

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/attendance_config_compat.php';

applyCorsHeaders('GET, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed. Use GET.']);
    exit;
}

$sessionUser = $_SESSION['auth_user'] ?? null;

function scalarQuery(mysqli $conn, string $sql): string
{
    $result = $conn->query($sql);
    $row = $result ? $result->fetch_row() : null;
    return $row ? (string) $row[0] : '0';
}

function getAttendanceCountForDate(mysqli $conn, string $date): int
{
    $stmt = $conn->prepare('
        SELECT COUNT(*)
        FROM attendance
        WHERE `date` = ?
    ');
    $stmt->bind_param('s', $date);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_row();
    $stmt->close();

    return (int) ($row[0] ?? 0);
}

function getLatestAttendanceScanForDate(mysqli $conn, string $date): ?string
{
    $stmt = $conn->prepare('
        SELECT `date`, `time`
        FROM attendance
        WHERE `date` = ?
        ORDER BY `date` DESC, `time` DESC, id DESC
        LIMIT 1
    ');
    $stmt->bind_param('s', $date);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row || empty($row['date']) || empty($row['time'])) {
        return null;
    }

    return $row['date'] . ' ' . $row['time'];
}

function tableExists(mysqli $conn, string $tableName): bool
{
    $stmt = $conn->prepare('
        SELECT COUNT(*)
        FROM information_schema.tables
        WHERE table_schema = DATABASE() AND table_name = ?
    ');
    $stmt->bind_param('s', $tableName);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_row();
    $stmt->close();

    return (int) ($row[0] ?? 0) > 0;
}

function columnExists(mysqli $conn, string $tableName, string $columnName): bool
{
    $stmt = $conn->prepare('
        SELECT COUNT(*)
        FROM information_schema.columns
        WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?
    ');
    $stmt->bind_param('ss', $tableName, $columnName);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_row();
    $stmt->close();

    return (int) ($row[0] ?? 0) > 0;
}

function getLatestDeviceTelemetry(mysqli $conn): ?array
{
    $candidateTables = ['device_status', 'esp32_status', 'device_telemetry'];
    $tableName = null;

    foreach ($candidateTables as $candidate) {
        if (tableExists($conn, $candidate)) {
            $tableName = $candidate;
            break;
        }
    }

    if ($tableName === null) {
        return null;
    }

    $timestampColumn = 'updated_at';
    foreach (['updated_at', 'last_seen', 'created_at', 'timestamp'] as $candidateColumn) {
        if (columnExists($conn, $tableName, $candidateColumn)) {
            $timestampColumn = $candidateColumn;
            break;
        }
    }

    $safeTable = '`' . str_replace('`', '``', $tableName) . '`';
    $safeTimestamp = '`' . str_replace('`', '``', $timestampColumn) . '`';
    $result = $conn->query("SELECT * FROM {$safeTable} ORDER BY {$safeTimestamp} DESC LIMIT 1");
    $row = $result ? $result->fetch_assoc() : null;

    if (!$row) {
        return null;
    }

    $lastSeen = $row['last_seen'] ?? $row['updated_at'] ?? $row['created_at'] ?? $row['timestamp'] ?? null;
    $lastSeenTs = $lastSeen ? strtotime((string) $lastSeen) : false;
    $isFresh = $lastSeenTs !== false && (time() - $lastSeenTs) <= 120;

    return [
        'wifi' => [
            'available' => true,
            'connected' => (bool) ($row['wifi_connected'] ?? $row['connected'] ?? $isFresh),
            'ssid' => $row['ssid'] ?? null,
            'ip_address' => $row['ip_address'] ?? $row['ip'] ?? null,
            'mac_address' => $row['mac_address'] ?? $row['mac'] ?? null,
            'signal_strength' => isset($row['signal_strength']) ? (int) $row['signal_strength'] : (isset($row['rssi']) ? (int) $row['rssi'] : null),
            'channel' => $row['channel'] ?? null,
            'last_seen' => $lastSeen,
        ],
        'esp32' => [
            'available' => true,
            'online' => (bool) ($row['online'] ?? $isFresh),
            'device_name' => $row['device_name'] ?? $row['name'] ?? null,
            'firmware_version' => $row['firmware_version'] ?? $row['firmware'] ?? null,
            'uptime' => $row['uptime'] ?? $row['uptime_seconds'] ?? null,
            'heap_usage_percent' => isset($row['heap_usage_percent']) ? (float) $row['heap_usage_percent'] : null,
            'cpu_temperature' => isset($row['cpu_temperature']) ? (float) $row['cpu_temperature'] : null,
            'last_seen' => $lastSeen,
        ],
    ];
}

try {
    $conn = getDbConnection();
    $adminId = isset($sessionUser['id']) && ($sessionUser['role'] ?? '') === 'admin'
        ? (int) $sessionUser['id']
        : 0;

    if ($adminId === 0) {
        $adminIdResult = $conn->query('SELECT id FROM users WHERE role = "admin" ORDER BY id ASC LIMIT 1');
        if ($adminIdResult && ($row = $adminIdResult->fetch_assoc())) {
            $adminId = (int) $row['id'];
        }
    }

    $admin = null;

    $adminStmt = $conn->prepare('
        SELECT
            u.id AS user_id,
            u.username,
            u.email AS account_email,
            u.role,
            u.created_at AS account_created_at,
            a.id AS admin_data_id,
            a.first_name,
            a.middle_name,
            a.surname,
            a.name_ext,
            a.birth_day,
            a.contact_no,
            a.email,
            a.street,
            a.barangay,
            a.city,
            a.province,
            a.postal_code,
            a.department,
            a.position,
            a.profile_image,
            a.updated_at
        FROM users u
        LEFT JOIN admin_data a ON a.user_id = u.id
        WHERE u.id = ? AND u.role = "admin"
        LIMIT 1
    ');
    $adminStmt->bind_param('i', $adminId);
    $adminStmt->execute();
    $adminResult = $adminStmt->get_result();
    if ($row = $adminResult->fetch_assoc()) {
        $admin = [
            'user_id' => (int) $row['user_id'],
            'admin_data_id' => isset($row['admin_data_id']) ? (int) $row['admin_data_id'] : null,
            'username' => $row['username'] ?? '',
            'email' => $row['account_email'] ?? ($row['email'] ?? ''),
            'role' => $row['role'] ?? 'admin',
            'first_name' => $row['first_name'] ?? '',
            'middle_name' => $row['middle_name'] ?? '',
            'surname' => $row['surname'] ?? '',
            'name_ext' => $row['name_ext'] ?? '',
            'birth_day' => $row['birth_day'] ?? '',
            'contact_no' => $row['contact_no'] ?? '',
            'street' => $row['street'] ?? '',
            'barangay' => $row['barangay'] ?? '',
            'city' => $row['city'] ?? '',
            'province' => $row['province'] ?? '',
            'postal_code' => $row['postal_code'] ?? '',
            'department' => $row['department'] ?? '',
            'position' => $row['position'] ?? '',
            'profile_image' => $row['profile_image'] ?? '',
            'updated_at' => $row['updated_at'] ?? null,
            'account_created_at' => $row['account_created_at'] ?? null,
        ];
    }
    $adminStmt->close();

    if ($admin === null) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Admin account was not found in the database.']);
        exit;
    }

    $today = date('Y-m-d');
    $todayAttendance = getAttendanceCountForDate($conn, $today);

    $latestScan = getLatestAttendanceScanForDate($conn, $today);

    $activeSchedule = getActiveAttendanceConfigRow($conn);

    $notifications = [];
    if (!$activeSchedule) {
        $notifications[] = [
            'id' => 'missing-schedule',
            'type' => 'error',
            'title' => 'No attendance schedule configured',
            'message' => 'Create an active schedule under Time Configuration before recording attendance.',
            'created_at' => date(DATE_ATOM),
        ];
    }

    $telemetry = getLatestDeviceTelemetry($conn);
    if ($telemetry === null) {
        $notifications[] = [
            'id' => 'device-telemetry-unavailable',
            'type' => 'warning',
            'title' => 'Device telemetry unavailable',
            'message' => 'No ESP32/Wi-Fi telemetry table has been found in the current database.',
            'created_at' => date(DATE_ATOM),
        ];
    }

    echo json_encode([
        'success' => true,
        'data' => [
            'wifi' => $telemetry['wifi'] ?? [
                'available' => false,
                'connected' => false,
            ],
            'esp32' => array_merge($telemetry['esp32'] ?? [
                'available' => false,
                'online' => false,
            ], [
                'scans_today' => $todayAttendance,
                'last_scan_at' => $latestScan,
            ]),
            'system' => [
                'backend_url' => '',
                'timezone' => date_default_timezone_get(),
                'server_time' => date(DATE_ATOM),
                'database' => 'MySQL - ' . DB_NAME,
                'attendance_records_today' => $todayAttendance,
                'active_schedule' => $activeSchedule,
            ],
            'notifications' => $notifications,
            'admin' => $admin,
        ],
    ]);
} catch (Throwable $e) {
    error_log('settings.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not load settings.']);
}
