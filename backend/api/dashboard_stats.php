<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/attendance_config_compat.php';
require_once __DIR__ . '/../utils/attendance_scope.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

/**
 * Get dashboard statistics from database
 */
function getDashboardStats(): array
{
    $conn = getDbConnection();
    
    try {
        $todayDate = date('Y-m-d');
        $yesterdayDate = (new DateTimeImmutable('now'))->modify('-1 day')->format('Y-m-d');

        // Get total users count
        $totalUsersQuery = "SELECT COUNT(*) as count FROM users WHERE role = 'user'";
        $totalUsersResult = $conn->query($totalUsersQuery);
        $totalUsers = $totalUsersResult->fetch_assoc()['count'];
        
        // Get total students count
        $totalStudentsQuery = "SELECT COUNT(*) as count FROM student_data";
        $totalStudentsResult = $conn->query($totalStudentsQuery);
        $totalStudents = $totalStudentsResult->fetch_assoc()['count'];
        
        // Get today's attendance count
        $todayAttendanceStmt = $conn->prepare("SELECT COUNT(*) as count FROM attendance WHERE `date` = ?");
        $todayAttendanceStmt->bind_param('s', $todayDate);
        $todayAttendanceStmt->execute();
        $todayAttendanceResult = $todayAttendanceStmt->get_result();
        $todayAttendance = $todayAttendanceResult->fetch_assoc()['count'];
        $todayAttendanceStmt->close();
        
        // Get present count for today
        $presentTodayStmt = $conn->prepare("SELECT COUNT(*) as count FROM attendance WHERE `date` = ? AND in_out = 'IN' AND status = 'Present'");
        $presentTodayStmt->bind_param('s', $todayDate);
        $presentTodayStmt->execute();
        $presentTodayResult = $presentTodayStmt->get_result();
        $presentToday = $presentTodayResult->fetch_assoc()['count'];
        $presentTodayStmt->close();
        
        // Get late count for today
        $lateTodayStmt = $conn->prepare("SELECT COUNT(*) as count FROM attendance WHERE `date` = ? AND in_out = 'IN' AND status = 'Late'");
        $lateTodayStmt->bind_param('s', $todayDate);
        $lateTodayStmt->execute();
        $lateTodayResult = $lateTodayStmt->get_result();
        $lateToday = (int) ($lateTodayResult->fetch_assoc()['count'] ?? 0);
        $lateTodayStmt->close();
        
        // Get absent count for today
        $absentTodayStmt = $conn->prepare("SELECT COUNT(*) as count FROM attendance WHERE `date` = ? AND in_out = 'IN' AND status = 'Absent'");
        $absentTodayStmt->bind_param('s', $todayDate);
        $absentTodayStmt->execute();
        $absentTodayResult = $absentTodayStmt->get_result();
        $absentToday = $absentTodayResult->fetch_assoc()['count'];
        $absentTodayStmt->close();
        
        // Get today's attendance records for table
        $todayAttendanceRecordsQuery = "
            SELECT 
                MAX(a.id) AS id,
                a.student_id,
                MAX(a.rfid) AS rfid,
                MAX(a.surname) AS surname,
                a.event,
                a.organization_office,
                a.session,
                a.date,
                MIN(CASE WHEN a.in_out = 'IN' THEN a.time END) AS time_in,
                MAX(CASE WHEN a.in_out = 'OUT' THEN a.time END) AS time_out,
                COALESCE(
                    SUBSTRING_INDEX(
                        GROUP_CONCAT(CASE WHEN a.in_out = 'IN' THEN a.status END ORDER BY a.time ASC, a.id ASC SEPARATOR ','),
                        ',',
                        1
                    ),
                    SUBSTRING_INDEX(
                        GROUP_CONCAT(a.status ORDER BY a.time ASC, a.id ASC SEPARATOR ','),
                        ',',
                        1
                    )
                ) AS status,
                COALESCE(
                    SUBSTRING_INDEX(
                        GROUP_CONCAT(CASE WHEN a.in_out = 'OUT' THEN a.status_out END ORDER BY a.time DESC, a.id DESC SEPARATOR ','),
                        ',',
                        1
                    ),
                    'No Timeout'
                ) AS status_out,
                sd.first_name,
                sd.middle_name,
                sd.school_id,
                sd.program,
                sd.year_level,
                sd.section
            FROM attendance a
            LEFT JOIN student_data sd ON a.student_id = sd.id
            WHERE a.date = ?
            GROUP BY
                a.student_id,
                a.date,
                a.event,
                a.organization_office,
                a.session,
                sd.first_name,
                sd.middle_name,
                sd.surname,
                sd.school_id,
                sd.program,
                sd.year_level,
                sd.section
            ORDER BY
                GREATEST(
                    COALESCE(MIN(CASE WHEN a.in_out = 'IN' THEN a.time END), '00:00:00'),
                    COALESCE(MAX(CASE WHEN a.in_out = 'OUT' THEN a.time END), '00:00:00')
                ) DESC,
                MAX(a.id) DESC
            LIMIT 500
        ";
        $todayAttendanceRecordsStmt = $conn->prepare($todayAttendanceRecordsQuery);
        $todayAttendanceRecordsStmt->bind_param('s', $todayDate);
        $todayAttendanceRecordsStmt->execute();
        $todayAttendanceRecordsResult = $todayAttendanceRecordsStmt->get_result();
        $todayAttendanceRecords = [];
        
        while ($row = $todayAttendanceRecordsResult->fetch_assoc()) {
            $todayAttendanceRecords[] = [
                'id' => $row['id'],
                'rfid' => $row['rfid'],
                'name' => trim($row['first_name'] . ' ' . $row['middle_name'] . ' ' . $row['surname']),
                'school_id' => $row['school_id'],
                'program' => $row['program'],
                'year_level' => $row['year_level'],
                'section' => $row['section'],
                'event' => $row['event'],
                'organization_office' => $row['organization_office'],
                'session' => $row['session'],
                'time_in' => $row['time_in'],
                'time_out' => $row['time_out'],
                'status' => $row['status'],
                'status_out' => $row['status_out']
            ];
        }
        $todayAttendanceRecordsStmt->close();

        // Total student population by sex
        $genderTotals = [
            'male' => 0,
            'female' => 0,
        ];
        $genderTotalResult = $conn->query("
            SELECT LOWER(TRIM(sex)) AS sex, COUNT(*) AS cnt
            FROM student_data
            WHERE LOWER(TRIM(sex)) IN ('male', 'female')
            GROUP BY LOWER(TRIM(sex))
        ");
        while ($genderRow = $genderTotalResult->fetch_assoc()) {
            $key = $genderRow['sex'] === 'male' ? 'male' : 'female';
            $genderTotals[$key] = (int) $genderRow['cnt'];
        }

        // Today's status counts split by sex (counts from attendance rows)
        $genderStatus = [
            'present' => ['male' => 0, 'female' => 0],
            'late' => ['male' => 0, 'female' => 0],
            'absent' => ['male' => 0, 'female' => 0],
        ];
        $genderStatusStmt = $conn->prepare("
            SELECT
                LOWER(TRIM(sd.sex)) AS sex_key,
                LOWER(TRIM(a.status)) AS status_key,
                COUNT(*) AS cnt
            FROM attendance a
            INNER JOIN student_data sd ON sd.id = a.student_id
            WHERE a.date = ?
              AND a.in_out = 'IN'
              AND LOWER(TRIM(sd.sex)) IN ('male', 'female')
              AND LOWER(TRIM(a.status)) IN ('present', 'late', 'absent')
            GROUP BY LOWER(TRIM(sd.sex)), LOWER(TRIM(a.status))
        ");
        $genderStatusStmt->bind_param('s', $todayDate);
        $genderStatusStmt->execute();
        $genderStatusResult = $genderStatusStmt->get_result();
        while ($row = $genderStatusResult->fetch_assoc()) {
            $sex = $row['sex_key'];
            $status = $row['status_key'];
            if (isset($genderStatus[$status][$sex])) {
                $genderStatus[$status][$sex] = (int) $row['cnt'];
            }
        }
        $genderStatusStmt->close();

        $summaryTotalBase = max((int) $totalStudents, 1);
        $attendanceSummary = [];
        foreach (['present', 'late', 'absent'] as $statusKey) {
            $maleCount = $genderStatus[$statusKey]['male'];
            $femaleCount = $genderStatus[$statusKey]['female'];
            $totalCount = $maleCount + $femaleCount;
            $attendanceSummary[$statusKey] = [
                'male' => $maleCount,
                'female' => $femaleCount,
                'total' => $totalCount,
                'male_percent' => round(($maleCount / $summaryTotalBase) * 100, 1),
                'female_percent' => round(($femaleCount / $summaryTotalBase) * 100, 1),
                'total_percent' => round(($totalCount / $summaryTotalBase) * 100, 1),
            ];
        }
        
        // Calculate attendance rate
        $attendanceRate = $totalStudents > 0 ? round(($presentToday / $totalStudents) * 100, 1) : 0;
        
        // Get yesterday's attendance for comparison
        $yesterdayAttendanceStmt = $conn->prepare("SELECT COUNT(*) as count FROM attendance WHERE `date` = ?");
        $yesterdayAttendanceStmt->bind_param('s', $yesterdayDate);
        $yesterdayAttendanceStmt->execute();
        $yesterdayAttendanceResult = $yesterdayAttendanceStmt->get_result();
        $yesterdayAttendance = $yesterdayAttendanceResult->fetch_assoc()['count'];
        $yesterdayAttendanceStmt->close();
        
        // Calculate change percentage
        $attendanceChange = $yesterdayAttendance > 0 
            ? round((($todayAttendance - $yesterdayAttendance) / $yesterdayAttendance) * 100, 1) 
            : 0;
        
        // New linked student accounts (user created this month vs last) — student_data has no created_at
        $thisMonthStudentsQuery = "
            SELECT COUNT(*) AS count FROM student_data sd
            INNER JOIN users u ON sd.user_id = u.id
            WHERE u.role = 'user'
            AND MONTH(u.created_at) = MONTH(CURDATE()) AND YEAR(u.created_at) = YEAR(CURDATE())";
        $thisMonthStudentsResult = $conn->query($thisMonthStudentsQuery);
        $thisMonthStudents = (int) $thisMonthStudentsResult->fetch_assoc()['count'];

        $lastMonthStudentsQuery = "
            SELECT COUNT(*) AS count FROM student_data sd
            INNER JOIN users u ON sd.user_id = u.id
            WHERE u.role = 'user'
            AND MONTH(u.created_at) = MONTH(DATE_SUB(CURDATE(), INTERVAL 1 MONTH))
            AND YEAR(u.created_at) = YEAR(DATE_SUB(CURDATE(), INTERVAL 1 MONTH))";
        $lastMonthStudentsResult = $conn->query($lastMonthStudentsQuery);
        $lastMonthStudents = (int) $lastMonthStudentsResult->fetch_assoc()['count'];

        $growthRate = $lastMonthStudents > 0
            ? round((($thisMonthStudents - $lastMonthStudents) / $lastMonthStudents) * 100, 1)
            : ($thisMonthStudents > 0 ? 100.0 : 0.0);

        $schedRow = getActiveAttendanceConfigRow($conn);
        $activeSchedule = $schedRow ? [
            'id' => (int) $schedRow['id'],
            'present_start' => $schedRow['present_start'],
            'late_start' => $schedRow['late_start'],
            'absent_start' => $schedRow['absent_start'],
            'event' => $schedRow['event'],
            'organization_office' => $schedRow['organization_office'],
            'session' => $schedRow['session'],
            'in_out' => $schedRow['in_out'],
            'attendees' => $schedRow['attendees'] ?? 'ALL',
            'attendees_label' => attendanceScopeLabel($schedRow['attendees'] ?? 'ALL'),
            'event_date' => $schedRow['event_date'] ?? null,
            'status' => $schedRow['status'] ?? null,
        ] : null;

        $expectedAttendees = (int) $totalStudents;
        if ($activeSchedule) {
            $scope = attendanceScopeWhere($activeSchedule['attendees'] ?? 'ALL', 'sd');

            $expectedSql = "SELECT COUNT(*) AS count FROM student_data sd WHERE {$scope['sql']}";
            $expectedStmt = $conn->prepare($expectedSql);
            if ($expectedStmt !== false) {
                bindAttendanceScopeValues($expectedStmt, $scope['types'], $scope['params']);
                $expectedStmt->execute();
                $expectedAttendees = (int) ($expectedStmt->get_result()->fetch_assoc()['count'] ?? 0);
                $expectedStmt->close();
            }

            $sessionName = (string) ($activeSchedule['session'] ?? '');
            $eventName = (string) ($activeSchedule['event'] ?? '');
            $orgName = (string) ($activeSchedule['organization_office'] ?? '');

            $statusSql = "
                SELECT status_key, COUNT(*) AS cnt
                FROM (
                    SELECT
                        a.student_id,
                        SUBSTRING_INDEX(
                            GROUP_CONCAT(LOWER(TRIM(a.status)) ORDER BY a.time ASC, a.id ASC SEPARATOR ','),
                            ',',
                            1
                        ) AS status_key
                    FROM attendance a
                    INNER JOIN student_data sd ON sd.id = a.student_id
                    WHERE a.date = ?
                      AND a.in_out = 'IN'
                      AND a.session <=> ?
                      AND a.event <=> ?
                      AND a.organization_office <=> ?
                      AND {$scope['sql']}
                    GROUP BY a.student_id
                ) scoped_attendance
                WHERE status_key IN ('present', 'late', 'absent')
                GROUP BY status_key
            ";
            $statusStmt = $conn->prepare($statusSql);
            $scopedCounts = ['present' => 0, 'late' => 0, 'absent' => 0];
            if ($statusStmt !== false) {
                bindAttendanceScopeValues(
                    $statusStmt,
                    'ssss' . $scope['types'],
                    array_merge([$todayDate, $sessionName, $eventName, $orgName], $scope['params'])
                );
                $statusStmt->execute();
                $statusResult = $statusStmt->get_result();
                while ($row = $statusResult->fetch_assoc()) {
                    $key = $row['status_key'];
                    if (isset($scopedCounts[$key])) {
                        $scopedCounts[$key] = (int) $row['cnt'];
                    }
                }
                $statusStmt->close();
            }

            $presentToday = $scopedCounts['present'];
            $lateToday = $scopedCounts['late'];
            $absentToday = max(0, $expectedAttendees - $presentToday - $lateToday);
            $todayAttendance = $presentToday + $lateToday + $scopedCounts['absent'];
            $attendanceRate = $expectedAttendees > 0 ? round((($presentToday + $lateToday) / $expectedAttendees) * 100, 1) : 0;

            $genderTotals = ['male' => 0, 'female' => 0];
            $expectedGenderSql = "
                SELECT LOWER(TRIM(sd.sex)) AS sex_key, COUNT(*) AS cnt
                FROM student_data sd
                WHERE LOWER(TRIM(sd.sex)) IN ('male', 'female')
                  AND {$scope['sql']}
                GROUP BY LOWER(TRIM(sd.sex))
            ";
            $expectedGenderStmt = $conn->prepare($expectedGenderSql);
            if ($expectedGenderStmt !== false) {
                bindAttendanceScopeValues($expectedGenderStmt, $scope['types'], $scope['params']);
                $expectedGenderStmt->execute();
                $expectedGenderResult = $expectedGenderStmt->get_result();
                while ($row = $expectedGenderResult->fetch_assoc()) {
                    $sex = $row['sex_key'] === 'male' ? 'male' : 'female';
                    $genderTotals[$sex] = (int) $row['cnt'];
                }
                $expectedGenderStmt->close();
            }

            $genderStatus = [
                'present' => ['male' => 0, 'female' => 0],
                'late' => ['male' => 0, 'female' => 0],
                'absent' => ['male' => 0, 'female' => 0],
            ];
            $genderStatusSql = "
                SELECT sex_key, status_key, COUNT(*) AS cnt
                FROM (
                    SELECT
                        a.student_id,
                        LOWER(TRIM(sd.sex)) AS sex_key,
                        SUBSTRING_INDEX(
                            GROUP_CONCAT(LOWER(TRIM(a.status)) ORDER BY a.time ASC, a.id ASC SEPARATOR ','),
                            ',',
                            1
                        ) AS status_key
                    FROM attendance a
                    INNER JOIN student_data sd ON sd.id = a.student_id
                    WHERE a.date = ?
                      AND a.in_out = 'IN'
                      AND a.session <=> ?
                      AND a.event <=> ?
                      AND a.organization_office <=> ?
                      AND LOWER(TRIM(sd.sex)) IN ('male', 'female')
                      AND {$scope['sql']}
                    GROUP BY a.student_id, LOWER(TRIM(sd.sex))
                ) scoped_gender
                WHERE status_key IN ('present', 'late')
                GROUP BY sex_key, status_key
            ";
            $genderStatusStmt = $conn->prepare($genderStatusSql);
            if ($genderStatusStmt !== false) {
                bindAttendanceScopeValues(
                    $genderStatusStmt,
                    'ssss' . $scope['types'],
                    array_merge([$todayDate, $sessionName, $eventName, $orgName], $scope['params'])
                );
                $genderStatusStmt->execute();
                $genderStatusResult = $genderStatusStmt->get_result();
                while ($row = $genderStatusResult->fetch_assoc()) {
                    $sex = $row['sex_key'];
                    $status = $row['status_key'];
                    if (isset($genderStatus[$status][$sex])) {
                        $genderStatus[$status][$sex] = (int) $row['cnt'];
                    }
                }
                $genderStatusStmt->close();
            }
            foreach (['male', 'female'] as $sex) {
                $genderStatus['absent'][$sex] = max(
                    0,
                    $genderTotals[$sex] - $genderStatus['present'][$sex] - $genderStatus['late'][$sex]
                );
            }

            $summaryTotalBase = max($expectedAttendees, 1);
            $attendanceSummary = [];
            foreach (['present', 'late', 'absent'] as $statusKey) {
                $maleCount = $genderStatus[$statusKey]['male'];
                $femaleCount = $genderStatus[$statusKey]['female'];
                $totalCount = $maleCount + $femaleCount;
                $attendanceSummary[$statusKey] = [
                    'male' => $maleCount,
                    'female' => $femaleCount,
                    'total' => $totalCount,
                    'male_percent' => round(($maleCount / $summaryTotalBase) * 100, 1),
                    'female_percent' => round(($femaleCount / $summaryTotalBase) * 100, 1),
                    'total_percent' => round(($totalCount / $summaryTotalBase) * 100, 1),
                ];
            }

            $recordsSql = "
                SELECT
                    MAX(a.id) AS id,
                    a.student_id,
                    MAX(a.rfid) AS rfid,
                    MAX(a.surname) AS surname,
                    a.event,
                    a.organization_office,
                    a.session,
                    a.date,
                    MIN(CASE WHEN a.in_out = 'IN' THEN a.time END) AS time_in,
                    MAX(CASE WHEN a.in_out = 'OUT' THEN a.time END) AS time_out,
                    COALESCE(
                        SUBSTRING_INDEX(
                            GROUP_CONCAT(CASE WHEN a.in_out = 'IN' THEN a.status END ORDER BY a.time ASC, a.id ASC SEPARATOR ','),
                            ',',
                            1
                        ),
                        SUBSTRING_INDEX(GROUP_CONCAT(a.status ORDER BY a.time ASC, a.id ASC SEPARATOR ','), ',', 1)
                    ) AS status,
                    COALESCE(
                        SUBSTRING_INDEX(
                            GROUP_CONCAT(CASE WHEN a.in_out = 'OUT' THEN a.status_out END ORDER BY a.time DESC, a.id DESC SEPARATOR ','),
                            ',',
                            1
                        ),
                        'No Timeout'
                    ) AS status_out,
                    sd.first_name,
                    sd.middle_name,
                    sd.surname AS student_surname,
                    sd.school_id,
                    sd.program,
                    sd.year_level,
                    sd.section
                FROM attendance a
                INNER JOIN student_data sd ON a.student_id = sd.id
                WHERE a.date = ?
                  AND a.session <=> ?
                  AND a.event <=> ?
                  AND a.organization_office <=> ?
                  AND {$scope['sql']}
                GROUP BY
                    a.student_id, a.date, a.event, a.organization_office, a.session,
                    sd.first_name, sd.middle_name, sd.surname, sd.school_id, sd.program, sd.year_level, sd.section
                ORDER BY
                    GREATEST(
                        COALESCE(MIN(CASE WHEN a.in_out = 'IN' THEN a.time END), '00:00:00'),
                        COALESCE(MAX(CASE WHEN a.in_out = 'OUT' THEN a.time END), '00:00:00')
                    ) DESC,
                    MAX(a.id) DESC
                LIMIT 500
            ";
            $recordsStmt = $conn->prepare($recordsSql);
            if ($recordsStmt !== false) {
                bindAttendanceScopeValues(
                    $recordsStmt,
                    'ssss' . $scope['types'],
                    array_merge([$todayDate, $sessionName, $eventName, $orgName], $scope['params'])
                );
                $recordsStmt->execute();
                $recordsResult = $recordsStmt->get_result();
                $todayAttendanceRecords = [];
                while ($row = $recordsResult->fetch_assoc()) {
                    $todayAttendanceRecords[] = [
                        'id' => $row['id'],
                        'rfid' => $row['rfid'],
                        'name' => trim($row['first_name'] . ' ' . $row['middle_name'] . ' ' . $row['student_surname']),
                        'school_id' => $row['school_id'],
                        'program' => $row['program'],
                        'year_level' => $row['year_level'],
                        'section' => $row['section'],
                        'event' => $row['event'],
                        'organization_office' => $row['organization_office'],
                        'session' => $row['session'],
                        'time_in' => $row['time_in'],
                        'time_out' => $row['time_out'],
                        'status' => $row['status'],
                        'status_out' => $row['status_out'],
                    ];
                }
                $recordsStmt->close();
            }
        }

        $currentSessionAttendance = [
            'session' => $activeSchedule['session'] ?? null,
            'present' => $presentToday,
            'late' => $lateToday,
            'presentPlusLate' => $presentToday + $lateToday,
            'absent' => $absentToday,
            'attendanceRate' => $attendanceRate,
            'expected' => $expectedAttendees,
        ];
        $currentSessionSummary = [
            'session' => $activeSchedule['session'] ?? null,
            'total' => 0,
            'statuses' => [
                'present' => ['male' => 0, 'female' => 0, 'total' => 0, 'percent' => 0],
                'late' => ['male' => 0, 'female' => 0, 'total' => 0, 'percent' => 0],
                'absent' => ['male' => 0, 'female' => 0, 'total' => 0, 'percent' => 0],
            ],
            'timeout' => [
                'timedOut' => 0,
                'notTimedOut' => 0,
                'inCount' => 0,
                'outCount' => 0,
                'total' => 0,
                'timedOutPercent' => 0,
                'notTimedOutPercent' => 0,
            ],
        ];
        $buildSessionSummary = function (string $sessionName) use ($conn, $todayDate): array {
            $sessionCounts = ['present' => 0, 'late' => 0, 'absent' => 0];
            $sessionCountsStmt = $conn->prepare("
                SELECT LOWER(TRIM(status)) AS status_key, COUNT(*) AS cnt
                FROM attendance
                WHERE `date` = ?
                  AND in_out = 'IN'
                  AND session = ?
                  AND LOWER(TRIM(status)) IN ('present', 'late', 'absent')
                GROUP BY LOWER(TRIM(status))
            ");
            $sessionCountsStmt->bind_param('ss', $todayDate, $sessionName);
            $sessionCountsStmt->execute();
            $sessionCountsResult = $sessionCountsStmt->get_result();
            while ($row = $sessionCountsResult->fetch_assoc()) {
                $key = $row['status_key'];
                if (isset($sessionCounts[$key])) {
                    $sessionCounts[$key] = (int) $row['cnt'];
                }
            }
            $sessionCountsStmt->close();

            $sessionGenderStatus = [
                'present' => ['male' => 0, 'female' => 0],
                'late' => ['male' => 0, 'female' => 0],
                'absent' => ['male' => 0, 'female' => 0],
            ];
            $sessionGenderStmt = $conn->prepare("
                SELECT
                    LOWER(TRIM(sd.sex)) AS sex_key,
                    LOWER(TRIM(a.status)) AS status_key,
                    COUNT(*) AS cnt
                FROM attendance a
                INNER JOIN student_data sd ON sd.id = a.student_id
                WHERE a.date = ?
                  AND a.in_out = 'IN'
                  AND a.session = ?
                  AND LOWER(TRIM(sd.sex)) IN ('male', 'female')
                  AND LOWER(TRIM(a.status)) IN ('present', 'late', 'absent')
                GROUP BY LOWER(TRIM(sd.sex)), LOWER(TRIM(a.status))
            ");
            $sessionGenderStmt->bind_param('ss', $todayDate, $sessionName);
            $sessionGenderStmt->execute();
            $sessionGenderResult = $sessionGenderStmt->get_result();
            while ($row = $sessionGenderResult->fetch_assoc()) {
                $sex = $row['sex_key'];
                $status = $row['status_key'];
                if (isset($sessionGenderStatus[$status][$sex])) {
                    $sessionGenderStatus[$status][$sex] = (int) $row['cnt'];
                }
            }
            $sessionGenderStmt->close();

            $sessionTotal = array_sum($sessionCounts);
            $sessionStatusSummary = [];
            foreach (['present', 'late', 'absent'] as $statusKey) {
                $statusTotal = $sessionGenderStatus[$statusKey]['male'] + $sessionGenderStatus[$statusKey]['female'];
                $sessionStatusSummary[$statusKey] = [
                    'male' => $sessionGenderStatus[$statusKey]['male'],
                    'female' => $sessionGenderStatus[$statusKey]['female'],
                    'total' => $statusTotal,
                    'percent' => $sessionTotal > 0 ? round(($statusTotal / $sessionTotal) * 100, 1) : 0,
                ];
            }

            $timeoutStmt = $conn->prepare("
                SELECT status_out_key, has_in, has_out, COUNT(*) AS cnt
                FROM (
                    SELECT
                        MAX(CASE WHEN in_out = 'IN' THEN 1 ELSE 0 END) AS has_in,
                        MAX(CASE WHEN in_out = 'OUT' THEN 1 ELSE 0 END) AS has_out,
                        COALESCE(
                            SUBSTRING_INDEX(
                                GROUP_CONCAT(CASE WHEN in_out = 'OUT' THEN status_out END ORDER BY time DESC, id DESC SEPARATOR ','),
                                ',',
                                1
                            ),
                            'No Timeout'
                        ) AS status_out_key
                    FROM attendance
                    WHERE `date` = ?
                      AND session = ?
                    GROUP BY student_id, date, event, organization_office, session
                ) grouped_attendance
                GROUP BY status_out_key, has_in, has_out
            ");
            $timeoutStmt->bind_param('ss', $todayDate, $sessionName);
            $timeoutStmt->execute();
            $timeoutResult = $timeoutStmt->get_result();
            $timedOut = 0;
            $notTimedOut = 0;
            $inCount = 0;
            $outCount = 0;
            while ($row = $timeoutResult->fetch_assoc()) {
                $count = (int) $row['cnt'];
                $statusOut = strtolower(trim((string) $row['status_out_key']));
                if ((int) $row['has_in'] === 1) {
                    $inCount += $count;
                }
                if ((int) $row['has_out'] === 1) {
                    $outCount += $count;
                }
                if ($statusOut === 'timed out') {
                    $timedOut += $count;
                } else {
                    $notTimedOut += $count;
                }
            }
            $timeoutStmt->close();
            $timeoutTotal = $timedOut + $notTimedOut;

            return [
                'session' => $sessionName,
                'total' => $sessionTotal,
                'statuses' => $sessionStatusSummary,
                'timeout' => [
                    'timedOut' => $timedOut,
                    'notTimedOut' => $notTimedOut,
                    'inCount' => $inCount,
                    'outCount' => $outCount,
                    'total' => $timeoutTotal,
                    'timedOutPercent' => $timeoutTotal > 0 ? round(($timedOut / $timeoutTotal) * 100, 1) : 0,
                    'notTimedOutPercent' => $timeoutTotal > 0 ? round(($notTimedOut / $timeoutTotal) * 100, 1) : 0,
                ],
            ];
        };
        $sessionSummaries = [];
        foreach (['Morning', 'Afternoon', 'Evening'] as $sessionOption) {
            $sessionSummaries[$sessionOption] = $buildSessionSummary($sessionOption);
        }

        if (!empty($activeSchedule['session'])) {
            $sessionName = (string) $activeSchedule['session'];
            $sessionCountsStmt = $conn->prepare("
                SELECT LOWER(TRIM(status)) AS status_key, COUNT(*) AS cnt
                FROM attendance
                WHERE `date` = ?
                  AND in_out = 'IN'
                  AND session = ?
                  AND LOWER(TRIM(status)) IN ('present', 'late', 'absent')
                GROUP BY LOWER(TRIM(status))
            ");
            $sessionCountsStmt->bind_param('ss', $todayDate, $sessionName);
            $sessionCountsStmt->execute();
            $sessionCountsResult = $sessionCountsStmt->get_result();
            $sessionCounts = ['present' => 0, 'late' => 0, 'absent' => 0];
            while ($row = $sessionCountsResult->fetch_assoc()) {
                $key = $row['status_key'];
                if (isset($sessionCounts[$key])) {
                    $sessionCounts[$key] = (int) $row['cnt'];
                }
            }
            $sessionCountsStmt->close();

            $sessionPresentPlusLate = $sessionCounts['present'] + $sessionCounts['late'];
            $currentSessionAttendance = [
                'session' => $sessionName,
                'present' => $activeSchedule ? $presentToday : $sessionCounts['present'],
                'late' => $activeSchedule ? $lateToday : $sessionCounts['late'],
                'presentPlusLate' => $activeSchedule ? ($presentToday + $lateToday) : $sessionPresentPlusLate,
                'absent' => $activeSchedule ? $absentToday : $sessionCounts['absent'],
                'attendanceRate' => $activeSchedule
                    ? $attendanceRate
                    : ($totalStudents > 0 ? round(($sessionPresentPlusLate / $totalStudents) * 100, 1) : 0),
                'expected' => $expectedAttendees,
            ];

            $sessionGenderStatus = [
                'present' => ['male' => 0, 'female' => 0],
                'late' => ['male' => 0, 'female' => 0],
                'absent' => ['male' => 0, 'female' => 0],
            ];
            $sessionGenderStmt = $conn->prepare("
                SELECT
                    LOWER(TRIM(sd.sex)) AS sex_key,
                    LOWER(TRIM(a.status)) AS status_key,
                    COUNT(*) AS cnt
                FROM attendance a
                INNER JOIN student_data sd ON sd.id = a.student_id
                WHERE a.date = ?
                  AND a.in_out = 'IN'
                  AND a.session = ?
                  AND LOWER(TRIM(sd.sex)) IN ('male', 'female')
                  AND LOWER(TRIM(a.status)) IN ('present', 'late', 'absent')
                GROUP BY LOWER(TRIM(sd.sex)), LOWER(TRIM(a.status))
            ");
            $sessionGenderStmt->bind_param('ss', $todayDate, $sessionName);
            $sessionGenderStmt->execute();
            $sessionGenderResult = $sessionGenderStmt->get_result();
            while ($row = $sessionGenderResult->fetch_assoc()) {
                $sex = $row['sex_key'];
                $status = $row['status_key'];
                if (isset($sessionGenderStatus[$status][$sex])) {
                    $sessionGenderStatus[$status][$sex] = (int) $row['cnt'];
                }
            }
            $sessionGenderStmt->close();

            $sessionTotal = array_sum($sessionCounts);
            $sessionStatusSummary = [];
            foreach (['present', 'late', 'absent'] as $statusKey) {
                $statusTotal = $sessionGenderStatus[$statusKey]['male'] + $sessionGenderStatus[$statusKey]['female'];
                $sessionStatusSummary[$statusKey] = [
                    'male' => $sessionGenderStatus[$statusKey]['male'],
                    'female' => $sessionGenderStatus[$statusKey]['female'],
                    'total' => $statusTotal,
                    'percent' => $sessionTotal > 0 ? round(($statusTotal / $sessionTotal) * 100, 1) : 0,
                ];
            }

            $timeoutStmt = $conn->prepare("
                SELECT status_out_key, has_in, has_out, COUNT(*) AS cnt
                FROM (
                    SELECT
                        MAX(CASE WHEN in_out = 'IN' THEN 1 ELSE 0 END) AS has_in,
                        MAX(CASE WHEN in_out = 'OUT' THEN 1 ELSE 0 END) AS has_out,
                        COALESCE(
                            SUBSTRING_INDEX(
                                GROUP_CONCAT(CASE WHEN in_out = 'OUT' THEN status_out END ORDER BY time DESC, id DESC SEPARATOR ','),
                                ',',
                                1
                            ),
                            'No Timeout'
                        ) AS status_out_key
                    FROM attendance
                    WHERE `date` = ?
                      AND session = ?
                    GROUP BY student_id, date, event, organization_office, session
                ) grouped_attendance
                GROUP BY status_out_key, has_in, has_out
            ");
            $timeoutStmt->bind_param('ss', $todayDate, $sessionName);
            $timeoutStmt->execute();
            $timeoutResult = $timeoutStmt->get_result();
            $timedOut = 0;
            $notTimedOut = 0;
            $inCount = 0;
            $outCount = 0;
            while ($row = $timeoutResult->fetch_assoc()) {
                $count = (int) $row['cnt'];
                $statusOut = strtolower(trim((string) $row['status_out_key']));
                if ((int) $row['has_in'] === 1) {
                    $inCount += $count;
                }
                if ((int) $row['has_out'] === 1) {
                    $outCount += $count;
                }
                if ($statusOut === 'timed out') {
                    $timedOut += $count;
                } else {
                    $notTimedOut += $count;
                }
            }
            $timeoutStmt->close();
            $timeoutTotal = $timedOut + $notTimedOut;

            $currentSessionSummary = [
                'session' => $sessionName,
                'total' => $sessionTotal,
                'statuses' => $sessionStatusSummary,
                'timeout' => [
                    'timedOut' => $timedOut,
                    'notTimedOut' => $notTimedOut,
                    'inCount' => $inCount,
                    'outCount' => $outCount,
                    'total' => $timeoutTotal,
                    'timedOutPercent' => $timeoutTotal > 0 ? round(($timedOut / $timeoutTotal) * 100, 1) : 0,
                    'notTimedOutPercent' => $timeoutTotal > 0 ? round(($notTimedOut / $timeoutTotal) * 100, 1) : 0,
                ],
            ];

            if (isset($expectedAttendees) && $activeSchedule) {
                $sessionTotal = max($expectedAttendees, 0);
                $currentSessionSummary['total'] = $sessionTotal;
                foreach (['present', 'late', 'absent'] as $statusKey) {
                    $total = (int) ($attendanceSummary[$statusKey]['total'] ?? 0);
                    $currentSessionSummary['statuses'][$statusKey] = [
                        'male' => (int) ($attendanceSummary[$statusKey]['male'] ?? 0),
                        'female' => (int) ($attendanceSummary[$statusKey]['female'] ?? 0),
                        'total' => $total,
                        'percent' => $sessionTotal > 0 ? round(($total / $sessionTotal) * 100, 1) : 0,
                    ];
                }
                $sessionSummaries[$sessionName] = $currentSessionSummary;
            }
        }

        return [
            'totalUsers' => $totalUsers,
            'totalStudents' => $totalStudents,
            'expectedAttendees' => $expectedAttendees,
            'todayAttendance' => $todayAttendance,
            'presentToday' => $presentToday,
            'absentToday' => $absentToday,
            'attendanceRate' => $attendanceRate,
            'attendanceChange' => $attendanceChange,
            'growthRate' => $growthRate,
            'todayAttendanceRecords' => $todayAttendanceRecords,
            'activeSchedule' => $activeSchedule,
            'serverDate' => $todayDate,
            'serverTime' => date('H:i'),
            'serverTimezone' => date_default_timezone_get(),
            'genderTotals' => $genderTotals,
            'attendanceSummary' => $attendanceSummary,
            'lateToday' => $lateToday,
            'currentSessionAttendance' => $currentSessionAttendance,
            'currentSessionSummary' => $currentSessionSummary,
            'sessionSummaries' => $sessionSummaries,
        ];
        
    } catch (Exception $e) {
        error_log("Error fetching dashboard stats: " . $e->getMessage());
        return [
            'totalUsers' => 0,
            'totalStudents' => 0,
            'expectedAttendees' => 0,
            'todayAttendance' => 0,
            'presentToday' => 0,
            'absentToday' => 0,
            'attendanceRate' => 0,
            'attendanceChange' => 0,
            'growthRate' => 0,
            'todayAttendanceRecords' => [],
            'activeSchedule' => null,
            'serverDate' => date('Y-m-d'),
            'serverTime' => date('H:i'),
            'serverTimezone' => date_default_timezone_get(),
            'genderTotals' => ['male' => 0, 'female' => 0],
            'attendanceSummary' => [
                'present' => ['male' => 0, 'female' => 0, 'total' => 0, 'male_percent' => 0, 'female_percent' => 0, 'total_percent' => 0],
                'late' => ['male' => 0, 'female' => 0, 'total' => 0, 'male_percent' => 0, 'female_percent' => 0, 'total_percent' => 0],
                'absent' => ['male' => 0, 'female' => 0, 'total' => 0, 'male_percent' => 0, 'female_percent' => 0, 'total_percent' => 0],
            ],
            'lateToday' => 0,
            'currentSessionAttendance' => [
                'session' => null,
                'present' => 0,
                'late' => 0,
                'presentPlusLate' => 0,
                'absent' => 0,
                'attendanceRate' => 0,
            ],
            'currentSessionSummary' => [
                'session' => null,
                'total' => 0,
                'statuses' => [
                    'present' => ['male' => 0, 'female' => 0, 'total' => 0, 'percent' => 0],
                    'late' => ['male' => 0, 'female' => 0, 'total' => 0, 'percent' => 0],
                    'absent' => ['male' => 0, 'female' => 0, 'total' => 0, 'percent' => 0],
                ],
                'timeout' => [
                    'timedOut' => 0,
                    'notTimedOut' => 0,
                    'inCount' => 0,
                    'outCount' => 0,
                    'total' => 0,
                    'timedOutPercent' => 0,
                    'notTimedOutPercent' => 0,
                ],
            ],
            'sessionSummaries' => [
                'Morning' => ['session' => 'Morning', 'total' => 0, 'statuses' => [
                    'present' => ['male' => 0, 'female' => 0, 'total' => 0, 'percent' => 0],
                    'late' => ['male' => 0, 'female' => 0, 'total' => 0, 'percent' => 0],
                    'absent' => ['male' => 0, 'female' => 0, 'total' => 0, 'percent' => 0],
                ]],
                'Afternoon' => ['session' => 'Afternoon', 'total' => 0, 'statuses' => [
                    'present' => ['male' => 0, 'female' => 0, 'total' => 0, 'percent' => 0],
                    'late' => ['male' => 0, 'female' => 0, 'total' => 0, 'percent' => 0],
                    'absent' => ['male' => 0, 'female' => 0, 'total' => 0, 'percent' => 0],
                ]],
                'Evening' => ['session' => 'Evening', 'total' => 0, 'statuses' => [
                    'present' => ['male' => 0, 'female' => 0, 'total' => 0, 'percent' => 0],
                    'late' => ['male' => 0, 'female' => 0, 'total' => 0, 'percent' => 0],
                    'absent' => ['male' => 0, 'female' => 0, 'total' => 0, 'percent' => 0],
                ]],
            ],
        ];
    }
}

// Handle GET request
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stats = getDashboardStats();
    echo json_encode([
        'success' => true,
        'data' => $stats
    ]);
} else {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed'
    ]);
}
