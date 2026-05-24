<?php

declare(strict_types=1);

date_default_timezone_set('Asia/Manila');

/**
 * Database connection config for UiAttend.
 */
const DB_HOST = '127.0.0.1';
const DB_PORT = 3307; // use int directly
const DB_NAME = 'uiattend_attendance_system';
const DB_USER = 'root';
define('DB_PASS', getenv('DB_PASS') ?: '');
const DB_CHARSET = 'utf8mb4';

/**
 * Get a shared mysqli connection instance.
 */
function getDbConnection(): mysqli
{
    static $conn = null;

    if ($conn instanceof mysqli) {
        return $conn;
    }

    // Enable strict error reporting
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    try {
        $conn = new mysqli(
            DB_HOST,
            DB_USER,
            DB_PASS,
            DB_NAME,
            DB_PORT
        );

        // Set charset
        $conn->set_charset(DB_CHARSET);

        // Align session TZ with PHP (Asia/Manila, +08:00) for CURDATE() / NOW() in SQL
        try {
            $conn->query("SET time_zone = '+08:00'");
        } catch (Throwable $e) {
            // Ignore if the server disallows offset time zones
        }

    } catch (mysqli_sql_exception $e) {
        // Clean error output (safe for debugging)
        http_response_code(500);
        die("Database connection failed: " . $e->getMessage());
    }

    return $conn;
}
