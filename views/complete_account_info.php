<?php
include '../server/db.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!isset($_SESSION['auth_user_id'])) {
    header('Location: ./login.php');
    exit();
}

$authUserId = (int)$_SESSION['auth_user_id'];
$sessionRole = $_SESSION['auth_role'] ?? 'User';
$needs = getAccountSetupNeeds($connect, $authUserId);
if (empty($needs['any'])) {
    redirectWhenAccountSetupComplete($connect, $authUserId, $sessionRole);
}

$account = [
    'user_id' => '',
    'username' => '',
    'email' => '',
    'role' => $sessionRole,
    'first_name' => '',
    'middle_name' => '',
    'last_name' => '',
    'extension_name' => '',
    'date_of_birth' => '',
    'age' => '',
    'sex' => '',
];
if ($stmt = mysqli_prepare($connect, "SELECT user_id, username, email, role, first_name, middle_name, last_name, extension_name, date_of_birth, age, sex FROM users WHERE id = ? LIMIT 1")) {
    mysqli_stmt_bind_param($stmt, 'i', $authUserId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if ($res && $row = mysqli_fetch_assoc($res)) {
        $account = $row;
    }
    mysqli_stmt_close($stmt);
}

$roleMap = ['SuperAdmin' => 'Super Admin', 'Admin' => 'Admin', 'User' => 'User', 'Student' => 'Student'];
$roleLabel = $roleMap[$account['role'] ?? 'User'] ?? ($account['role'] ?? 'User');

function setupRedirectError($code) {
    header('Location: ./complete_account_info.php?error=' . urlencode($code));
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION['onboarding_prompt_seen'] = 1;
    $first = trim((string)($_POST['fname'] ?? ''));
    $middle = trim((string)($_POST['mname'] ?? ''));
    $last = trim((string)($_POST['lname'] ?? ''));
    $ext = trim((string)($_POST['ename'] ?? ''));
    $dob = trim((string)($_POST['bday'] ?? ''));
    $sex = trim((string)($_POST['sex'] ?? ''));
    $street = trim((string)($_POST['street'] ?? ''));
    $barangay = trim((string)($_POST['brgy'] ?? ''));
    $city = trim((string)($_POST['city'] ?? ''));
    $province = trim((string)($_POST['province'] ?? ''));
    $country = trim((string)($_POST['country'] ?? 'Philippines'));
    $zip = trim((string)($_POST['zipcode'] ?? ''));

    if ($first === '' || $last === '' || $dob === '' || $sex === '' || $street === '' || $barangay === '' || $city === '' || $province === '' || $country === '' || $zip === '') {
        setupRedirectError('required');
    }
    if (!in_array($sex, ['Male', 'Female'], true)) {
        setupRedirectError('required');
    }
    $dobDate = DateTime::createFromFormat('Y-m-d', $dob);
    if (!$dobDate) {
        setupRedirectError('dob');
    }
    $age = (int)$dobDate->diff(new DateTime())->y;
    if ($age < 18) {
        setupRedirectError('age');
    }
    if (!preg_match('/^\d{4,}$/', $zip)) {
        setupRedirectError('zip');
    }

    $okUser = false;
    if ($stmtU = mysqli_prepare($connect, "UPDATE users SET first_name=?, middle_name=?, last_name=?, extension_name=?, date_of_birth=?, age=?, sex=?, setup_required=1, updated_at=NOW() WHERE id=?")) {
        mysqli_stmt_bind_param($stmtU, 'sssssisi', $first, $middle, $last, $ext, $dob, $age, $sex, $authUserId);
        $okUser = mysqli_stmt_execute($stmtU);
        mysqli_stmt_close($stmtU);
    }
    if (!$okUser) {
        setupRedirectError('save');
    }

    $hasAddress = false;
    if ($chk = mysqli_prepare($connect, "SELECT 1 FROM user_addresses WHERE user_id=? LIMIT 1")) {
        mysqli_stmt_bind_param($chk, 'i', $authUserId);
        mysqli_stmt_execute($chk);
        $chkRes = mysqli_stmt_get_result($chk);
        $hasAddress = $chkRes && mysqli_num_rows($chkRes) > 0;
        mysqli_stmt_close($chk);
    }
    if ($hasAddress) {
        $stmtA = mysqli_prepare($connect, "UPDATE user_addresses SET street=?, barangay=?, city_municipality=?, province=?, country=?, zip_code=? WHERE user_id=?");
        mysqli_stmt_bind_param($stmtA, 'ssssssi', $street, $barangay, $city, $province, $country, $zip, $authUserId);
        mysqli_stmt_execute($stmtA);
        mysqli_stmt_close($stmtA);
    } else {
        $stmtA = mysqli_prepare($connect, "INSERT INTO user_addresses (user_id, street, barangay, city_municipality, province, country, zip_code) VALUES (?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmtA, 'issssss', $authUserId, $street, $barangay, $city, $province, $country, $zip);
        mysqli_stmt_execute($stmtA);
        mysqli_stmt_close($stmtA);
    }

    logActivity($connect, $authUserId, $_SESSION['auth_username'] ?? '', $sessionRole, 'Profile', 'Completed first-login account information', 'Success');
    $needs = getAccountSetupNeeds($connect, $authUserId);
    if (empty($needs['any'])) {
        redirectWhenAccountSetupComplete($connect, $authUserId, $sessionRole);
    }
    $next = accountSetupNextFile($needs);
    header('Location: ./' . ($next !== '' ? $next : 'account_security_questions.php'));
    exit();
}

$errorText = '';
if (isset($_GET['error'])) {
    $map = [
        'required' => 'Please complete all required fields.',
        'dob' => 'Please enter a valid date of birth.',
        'age' => 'You must be at least 18 years old.',
        'zip' => 'Zip code must be at least 4 digits.',
        'save' => 'Your information could not be saved. Please try again.',
    ];
    $errorText = $map[$_GET['error']] ?? 'Please review your details and try again.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Complete Your Information | UiAttend</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../css/login.css?v=2.5">
  <link rel="stylesheet" href="../css/SuperAdmin/Add_user.css">
</head>
<body<?php echo !empty($_SESSION['setup_link_flow']) ? ' data-setup-link-flow="1"' : ''; ?>>
    <div class="page-wrapper">
        <div class="bg-wave bg-wave-bottom"></div>
        <div class="bg-blob bg-blob-top"></div>
        <header class="navbar">
            <div class="nav-container">
                <span class="nav-logo logo-link">
                    <img src="../images/system_logo.png" alt="UiAttend" class="nav-logo-img">
                    <div class="nav-logo-text">
                        <h1>UiAttend</h1>
                        <span>Attendance that works for you.</span>
                    </div>
                </span>
                <div class="nav-actions"></div>
            </div>
        </header>

        <main class="auth-main">
            <div class="auth-container" style="grid-template-columns: 1fr; max-width: 1200px;">
                <div class="signin-card" style="max-width: 100%;">
                    <form action="" method="POST" novalidate id="completeInfoForm">
                        <div class="wizard-header">
                            <div class="wizard-title-block">
                                <img src="../images/system_logo.png" alt="UiAttend" class="wizard-logo">
                                <div>
                                    <h1 class="wizard-title">Complete Your Information</h1>
                                    <p class="wizard-subtitle" id="wizardSubtitle">Fill in your personal information and address. Your user ID cannot be changed.</p>
                                </div>
                            </div>
                            <?php echo renderAccountSetupStepper(accountSetupStepNumber('profile')); ?>
                        </div>

                        <?php if ($errorText !== ''): ?>
                        <p class="field-error" style="margin: 0 0 16px;"><?php echo htmlspecialchars($errorText); ?></p>
                        <?php endif; ?>

                        <div class="wizard-step active">
                            <div class="section-title">
                                <i class="fa-solid fa-user"></i>
                                <span>Personal Information</span>
                            </div>
                            <div class="form-group form-grid-3">
                                <div class="form-box">
                                    <label for="id">User ID</label>
                                    <input type="text" id="id" value="<?php echo htmlspecialchars((string)$account['user_id']); ?>" readonly class="input-disabled" tabindex="-1">
                                    <p class="field-hint">Assigned automatically</p>
                                </div>
                                <div class="form-box">
                                    <label for="acct-username">Username</label>
                                    <input type="text" id="acct-username" value="<?php echo htmlspecialchars((string)$account['username']); ?>" readonly class="input-disabled" tabindex="-1">
                                </div>
                                <div class="form-box">
                                    <label for="acct-email">Email Address</label>
                                    <input type="text" id="acct-email" value="<?php echo htmlspecialchars((string)$account['email']); ?>" readonly class="input-disabled" tabindex="-1">
                                </div>
                                <div class="form-box">
                                    <label for="acct-role">Role</label>
                                    <input type="text" id="acct-role" value="<?php echo htmlspecialchars($roleLabel); ?>" readonly class="input-disabled" tabindex="-1">
                                </div>
                                <div class="form-box">
                                    <label for="fname">First Name <span class="required">*</span></label>
                                    <input type="text" id="fname" name="fname" placeholder="Enter your first name" required value="<?php echo htmlspecialchars((string)($account['first_name'] ?? '')); ?>">
                                </div>
                                <div class="form-box">
                                    <label for="mname">Middle Name <span class="optional">(Optional)</span></label>
                                    <input type="text" id="mname" name="mname" placeholder="Enter your middle name" value="<?php echo htmlspecialchars((string)($account['middle_name'] ?? '')); ?>">
                                </div>
                                <div class="form-box">
                                    <label for="lname">Last Name <span class="required">*</span></label>
                                    <input type="text" id="lname" name="lname" placeholder="Enter your last name" required value="<?php echo htmlspecialchars((string)($account['last_name'] ?? '')); ?>">
                                </div>
                                <div class="form-box">
                                    <label for="ename">Extension Name <span class="optional">(Optional)</span></label>
                                    <input type="text" id="ename" name="ename" placeholder="e.g. Jr., III, Sr." value="<?php echo htmlspecialchars((string)($account['extension_name'] ?? '')); ?>">
                                </div>
                                <div class="form-box">
                                    <label for="bday">Date of Birth <span class="required">*</span></label>
                                    <input type="date" id="bday" name="bday" onchange="calculateAge()" value="<?php echo htmlspecialchars(substr((string)($account['date_of_birth'] ?? ''), 0, 10)); ?>">
                                </div>
                                <div class="form-box">
                                    <label for="age">Age</label>
                                    <input type="text" id="age" name="age" readonly placeholder="Age will auto-calculate" class="input-disabled" value="<?php echo htmlspecialchars((string)($account['age'] ?? '')); ?>">
                                </div>
                                <div class="form-box">
                                    <label for="sex">Sex <span class="required">*</span></label>
                                    <select name="sex" id="sex" required>
                                        <option value="">Select sex</option>
                                        <option value="Male"<?php echo ($account['sex'] ?? '') === 'Male' ? ' selected' : ''; ?>>Male</option>
                                        <option value="Female"<?php echo ($account['sex'] ?? '') === 'Female' ? ' selected' : ''; ?>>Female</option>
                                    </select>
                                </div>
                            </div>

                            <div class="section-title">
                                <i class="fa-solid fa-location-dot"></i>
                                <span>Address Information</span>
                            </div>
                            <div class="form-group form-grid-3">
                                <div class="form-box">
                                    <label for="street">Purok / Street <span class="required">*</span></label>
                                    <input type="text" name="street" id="street" placeholder="Enter purok / street" required>
                                </div>
                                <div class="form-box">
                                    <label for="brgy">Barangay <span class="required">*</span></label>
                                    <input type="text" name="brgy" id="brgy" placeholder="Enter barangay" required>
                                </div>
                                <div class="form-box">
                                    <label for="city">City / Municipality <span class="required">*</span></label>
                                    <input type="text" name="city" id="city" placeholder="Enter city or municipality" required>
                                </div>
                                <div class="form-box">
                                    <label for="province">Province <span class="required">*</span></label>
                                    <input type="text" name="province" id="province" placeholder="Enter province" required>
                                </div>
                                <div class="form-box">
                                    <label for="zipcode">Zip Code <span class="required">*</span></label>
                                    <input type="number" name="zipcode" id="zipcode" placeholder="Enter zip code" required>
                                </div>
                                <div class="form-box">
                                    <label for="country">Country <span class="required">*</span></label>
                                    <select name="country" id="country" required>
                                        <option value="Philippines" selected>Philippines</option>
                                        <option value="Other">Other</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="wizard-footer">
                            <a href="<?php echo !empty($_SESSION['setup_link_flow']) ? './login.php' : './account_setup_prompt.php'; ?>" class="btn-back">
                                <i class="fa-solid fa-arrow-left"></i> Back
                            </a>
                            <span class="step-indicator"><?php echo accountSetupStepIndicator('profile'); ?></span>
                            <div class="wizard-nav">
                                <button type="submit" name="submit" value="1" class="btn-create">
                                    Save and Continue <i class="fa-solid fa-arrow-right"></i>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
    <script src="../javascript/shared/email_domains.js?v=1"></script>
    <script src="../javascript/register.js?v=2.5"></script>
    <?php if (empty($_SESSION['setup_link_flow'])): ?>
    <script src="../javascript/shared/first_login_return_otp.js?v=1"></script>
    <?php endif; ?>
</body>
</html>
