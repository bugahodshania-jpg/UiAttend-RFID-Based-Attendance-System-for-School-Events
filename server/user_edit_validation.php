<?php
/** Validate fields changed in the Users Management Edit Information modal. */
function validateManagedUserEdit(mysqli $connect, int $targetId, array $input, bool $superAdmin): string
{
    $stmt = mysqli_prepare($connect, "SELECT u.user_id, u.role, u.username, u.email, u.first_name, u.middle_name, u.last_name, u.extension_name, u.sex, u.date_of_birth, a.street, a.barangay, a.city_municipality, a.province, a.zip_code FROM users u LEFT JOIN user_addresses a ON a.user_id = u.id WHERE u.id = ? LIMIT 1");
    if (!$stmt) return 'Unable to validate this account. Please try again.';
    mysqli_stmt_bind_param($stmt, 'i', $targetId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $old = $result ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($stmt);
    if (!$old) return 'This account could not be found.';

    $fields = [
        'edit_userid' => ['user_id', 'ID Number', 9],
        'edit_role' => ['role', 'Role', 30],
        'edit_username' => ['username', 'Username', 30],
        'edit_email' => ['email', 'Email', 100],
        'edit_first_name' => ['first_name', 'First Name', 50],
        'edit_middle_name' => ['middle_name', 'Middle Name', 50],
        'edit_last_name' => ['last_name', 'Last Name', 50],
        'edit_extension_name' => ['extension_name', 'Extension Name', 10],
        'edit_sex' => ['sex', 'Sex', 10],
        'edit_dob' => ['date_of_birth', 'Birthdate', 10],
        'edit_street' => ['street', 'Purok / Street', 100],
        'edit_barangay' => ['barangay', 'Barangay', 50],
        'edit_city' => ['city_municipality', 'City / Municipality', 50],
        'edit_province' => ['province', 'Province', 50],
        'edit_zip' => ['zip_code', 'Zip Code', 10],
    ];
    foreach ($fields as $key => [$column, $label, $limit]) {
        if (!array_key_exists($key, $input) || !is_scalar($input[$key])) return $label . ' is missing.';
        $value = trim((string)$input[$key]);
        if ($value === trim((string)($old[$column] ?? ''))) continue;
        if (mb_strlen($value) > $limit) return $label . ' is too long.';
        if ($key === 'edit_userid') return 'ID Number cannot be changed here.';
        if ($key === 'edit_role' && !in_array($value, $superAdmin ? ['SuperAdmin', 'Admin', 'User'] : ['Admin', 'User'], true)) return 'Choose a valid role.';
        if ($key === 'edit_username' && !preg_match('/^[a-z]+_[a-z]+$/', $value)) return 'Username must use lowercase firstname_lastname format.';
        if ($key === 'edit_email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) return 'Enter a valid email address.';
        if (in_array($key, ['edit_first_name', 'edit_middle_name', 'edit_last_name'], true)) {
            if ($value === '' && $key !== 'edit_middle_name') return $label . ' is required.';
            if ($value !== '' && !preg_match("/^[\\p{L} .'-]+$/u", $value)) return $label . ' must contain letters only.';
        }
        if ($key === 'edit_extension_name' && !in_array($value, ['', 'Jr.', 'Sr.', 'II', 'III', 'IV', 'V'], true)) return 'Choose a valid extension.';
        if ($key === 'edit_sex' && !in_array($value, ['Male', 'Female'], true)) return 'Choose a valid sex.';
        if ($key === 'edit_dob') {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
            if (!$date || $date->format('Y-m-d') !== $value) return 'Enter a valid birthdate.';
            $age = $date->diff(new DateTimeImmutable('today'))->y;
            if ($date > new DateTimeImmutable('today') || $age < 18) return 'User must be at least 18 years old.';
        }
        if (in_array($key, ['edit_street', 'edit_barangay', 'edit_city', 'edit_province'], true)
            && ($value === '' || preg_match('/[<>\\x00-\\x1f]/', $value) || !preg_match('/[\\p{L}\\p{N}]/u', $value))) return $label . ' contains invalid characters or is blank.';
        if ($key === 'edit_zip' && !preg_match('/^\\d{4}$/', $value)) return 'Zip Code must be exactly 4 digits.';
        if (in_array($key, ['edit_username', 'edit_email'], true)) {
            $sqlColumn = $key === 'edit_username' ? 'username' : 'email';
            $unique = mysqli_prepare($connect, "SELECT 1 FROM users WHERE $sqlColumn = ? AND id <> ? LIMIT 1");
            if (!$unique) return 'Unable to check ' . $label . '. Please try again.';
            mysqli_stmt_bind_param($unique, 'si', $value, $targetId);
            mysqli_stmt_execute($unique);
            $duplicate = mysqli_fetch_assoc(mysqli_stmt_get_result($unique));
            mysqli_stmt_close($unique);
            if ($duplicate) return $label . ' is already used by another account.';
        }
    }

    if ($superAdmin && function_exists('userSchoolInfoRow')) {
        foreach (['edit_college', 'edit_program', 'edit_year_level'] as $schoolKey) {
            if (!array_key_exists($schoolKey, $input) || !is_scalar($input[$schoolKey])) return 'School information is incomplete.';
        }
        $school = userSchoolInfoRow($connect, $targetId) ?: [];
        $college = trim((string)($input['edit_college'] ?? ''));
        $program = trim((string)($input['edit_program'] ?? ''));
        $year = trim((string)($input['edit_year_level'] ?? ''));
        $schoolChanged = $college !== trim((string)($school['college'] ?? ''))
            || $program !== trim((string)($school['program'] ?? ''))
            || $year !== trim((string)($school['year_level'] ?? ''));
        $studentRoleChanged = ($input['edit_role'] ?? '') === 'User' && $old['role'] !== 'User';
        if ($schoolChanged || $studentRoleChanged) {
            if ($college === '' || $program === '' || $year === '') return 'College, program, and year are required when school information changes.';
            $catalog = attendanceSchoolCatalog();
            if ((!isset($catalog[$college]) || !in_array($program, $catalog[$college], true))
                && ($college !== ($school['college'] ?? '') || $program !== ($school['program'] ?? ''))) return 'Choose a program for the selected college.';
            if (!in_array($year, attendanceSchoolYearLevels(), true) && $year !== ($school['year_level'] ?? '')) return 'Choose a valid year level.';
            if (trim((string)($school['rfid_uid'] ?? '')) === '') return 'Enroll an RFID card before saving school information.';
        }
    }
    return '';
}
