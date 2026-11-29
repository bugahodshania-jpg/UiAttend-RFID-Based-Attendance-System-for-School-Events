<?php
// Duplicate checks for the institutional student ID and contact number,
// shared by the live check (check_identity.php) and the final register.php submit.

// Digits only; PH numbers are compared by their last 10 digits so that
// 09171234567, +63 917 123 4567 and 917-123-4567 count as the same number.
function registrationContactKey($value) {
    $digits = preg_replace('/\D+/', '', (string)$value);
    return strlen($digits) >= 10 ? substr($digits, -10) : $digits;
}

function registrationIdentityExists($connect, $field, $value) {
    $value = trim((string)$value);
    if (!$connect || $value === '') {
        return false;
    }
    if ($field === 'institutional_id') {
        $sql = 'SELECT id FROM users WHERE LOWER(TRIM(institutional_id)) = LOWER(?) LIMIT 1';
        $param = $value;
    } elseif ($field === 'contact_number') {
        $key = registrationContactKey($value);
        if ($key === '') {
            return false;
        }
        $sql = "SELECT id FROM users WHERE contact_number IS NOT NULL AND contact_number <> ''
                AND RIGHT(REGEXP_REPLACE(contact_number, '[^0-9]', ''), " . strlen($key) . ") = ? LIMIT 1";
        $param = $key;
    } else {
        return false;
    }
    $stmt = @mysqli_prepare($connect, $sql);
    if (!$stmt) {
        return false;
    }
    @mysqli_stmt_bind_param($stmt, 's', $param);
    @mysqli_stmt_execute($stmt);
    $result = @mysqli_stmt_get_result($stmt);
    $exists = $result && @mysqli_num_rows($result) > 0;
    @mysqli_stmt_close($stmt);
    return $exists;
}
