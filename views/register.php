<?php
include '../server/db.php';
require_once __DIR__ . '/../server/registration_identity.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (isset($_SESSION['auth_user_id'])) {
    $sessionRole = $_SESSION['auth_role'] ?? 'User';
    if ($sessionRole === 'SuperAdmin') {
        header('Location: ./SuperAdmin/SuperAdminDashboard.php');
    } elseif ($sessionRole === 'Admin') {
        header('Location: ./Admin/AdminDashboard.php');
    } else {
        header('Location: ./User/UserDashboard.php');
    }
    exit();
}

if(isset($_POST['submit'])){
    if (!$connect) {
        header('location: ./register.php?error=db');
        exit();
    }

    $user_id = nextPublicUserId($connect);
    if (!preg_match('/^\d{4}-\d{4}$/', $user_id)) {
        header('location: ./register.php?error=invalid_id_format');
        exit();
    }
    
    $institutionalId=trim($_POST['institutional_id']??'');$contact=trim($_POST['contact_number']??'');
    if(orgReady($connect)){
        if($institutionalId===''||strlen($institutionalId)>50||$contact===''||strlen($contact)>30){header('Location: register.php?error=identity');exit;}
        if(!preg_match('/^09[0-9]{9}$/',$contact)){header('Location: register.php?error=contact');exit;}
        if(registrationIdentityExists($connect,'institutional_id',$institutionalId)){header('Location: register.php?error=institutional_id_taken');exit;}
        if(registrationIdentityExists($connect,'contact_number',$contact)){header('Location: register.php?error=contact_taken');exit;}
    }
    $first_name = $_POST['fname'];
    $middle_name = $_POST['mname'];
    $last_name = $_POST['lname'];
    $extension_name = $_POST['ename'];
    $date_of_birth = $_POST['bday'];
    $age = $_POST['age'];
    $sex = $_POST['sex'];
    $username = $_POST['uname'];
    $email = trim((string)($_POST['email'] ?? ''));
    if (function_exists('validateEmailDomain')) {
        $domainCheck = validateEmailDomain($email);
        if ($domainCheck !== 'ok') {
            header('location: ./register.php?error=email_domain');
            exit();
        }
    }
    if (function_exists('usernameOrEmailIsTaken') && usernameOrEmailIsTaken($connect, $username, $email)) {
        header('location: ./register.php?error=exists');
        exit();
    }
    $password = $_POST['pass'];
    if(!isStrongAccountPassword($password)||$password!==($_POST['repass']??'')){header('Location: register.php?error=password');exit;}
    $street = $_POST['street'];
    $barangay = $_POST['brgy'];
    $city = $_POST['city'];
    $province = $_POST['province'];
    $country = $_POST['country'];
    $zip_code = $_POST['zipcode'];
    $schoolCheck = validateSchoolInfo($connect, [
        'rfid_uid' => $_POST['rfid_uid'] ?? '',
        'college' => $_POST['college'] ?? '',
        'program' => $_POST['program'] ?? '',
        'year_level' => $_POST['year_level'] ?? '',
        'photo_data' => $_POST['photo_data'] ?? '',
    ]);
    if (empty($schoolCheck['ok'])) {
        header('location: ./register.php?error=' . urlencode($schoolCheck['error'] ?? 'school_required'));
        exit();
    }
    $school = $schoolCheck['data'];
    $photoPath = saveUserPhotoFromDataUrl($school['photo_data'], 'pending-' . bin2hex(random_bytes(8)));
    if ($photoPath === '') {
        header('location: ./register.php?error=school_photo');
        exit();
    }
    
    $hashed_password = hashPasswordForStorage($password);

    $_SESSION['pending_registration'] = array(
        'institutional_id'=>$institutionalId,'contact_number'=>$contact,
        'user_id' => $user_id,
        'first_name' => $first_name,
        'middle_name' => $middle_name,
        'last_name' => $last_name,
        'extension_name' => $extension_name,
        'date_of_birth' => $date_of_birth,
        'age' => $age,
        'sex' => $sex,
        'username' => $username,
        'email' => $email,
        'password_hash' => $hashed_password,
        'street' => $street,
        'barangay' => $barangay,
        'city' => $city,
        'province' => $province,
        'country' => $country,
        'zip_code' => $zip_code,
        'rfid_uid' => $school['rfid_uid'],
        'college' => $school['college'],
        'program' => $school['program'],
        'year_level' => $school['year_level'],
        'photo_path' => $photoPath
    );

    header('Location: ./registration_security_questions.php');
    exit();
}

$previewUserId = function_exists('nextPublicUserId') ? nextPublicUserId($connect) : '2026-0001';
$schoolCatalog = function_exists('attendanceSchoolCatalog') ? attendanceSchoolCatalog() : [];
$schoolYears = function_exists('attendanceSchoolYearLevels') ? attendanceSchoolYearLevels() : [];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up | UiAttend</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/login.css?v=2.9">
    <link rel="stylesheet" href="../css/SuperAdmin/Add_user.css">
</head>
<body>
    <div class="page-wrapper">
        <div class="bg-wave bg-wave-bottom"></div>
        <div class="bg-blob bg-blob-top"></div>

        <header class="navbar">
            <div class="nav-container">
                <a onclick="getHome()" href="#" class="nav-logo logo-link">
                    <img src="../images/system_logo.png" alt="UiAttend" class="nav-logo-img">
                    <div class="nav-logo-text">
                        <h1>UiAttend</h1>
                        <span>Attendance that works for you.</span>
                    </div>
                </a>
                <nav class="nav-menu">
                    
                </nav>
                <div class="nav-actions">
                    <a onclick="getHome()" href="#" class="btn-signin">Home</a>
                    <a onclick="getLogin()" href="#" class="btn-getstarted">Login</a>
                </div>
                <button class="menu-toggle" aria-label="Toggle menu">
                    <span></span><span></span><span></span>
                </button>
            </div>
        </header>

        <main class="auth-main">
            <div class="auth-container" style="grid-template-columns: 1fr; max-width: 1200px;">
                <div class="signin-card" style="max-width: 100%;">

                    <form action="" method="POST" novalidate id="registerForm"><?php if(($_GET["error"]??"")==="contact"):?><p role="alert" style="color:#a32222">Contact number must start with 09 and contain exactly 11 digits.</p><?php endif;?><?php if(($_GET["error"]??"")==="identity"):?><p role="alert" style="color:#a32222">Enter a unique institutional student ID and contact number. Existing account holders must sign in.</p><?php endif;?><?php if(($_GET["error"]??"")==="institutional_id_taken"):?><p role="alert" style="color:#a32222">That institutional student ID is already registered. If it is yours, sign in instead.</p><?php endif;?><?php if(($_GET["error"]??"")==="contact_taken"):?><p role="alert" style="color:#a32222">That contact number is already registered to another account.</p><?php endif;?><?php if(($_GET["error"]??"")==="rfid_not_scanned"):?><p role="alert" style="color:#a32222">Scan this card on the reader first. Enrollment only accepts a UID from Scanned UID.</p><?php endif;?><?php if(($_GET["error"]??"")==="rfid_taken"):?><p role="alert" style="color:#a32222">That RFID UID is already registered to another user.</p><?php endif;?>

                    <!-- Wizard Header -->
                    <div class="wizard-header">
                        <div class="wizard-title-block">
                            <img src="../images/system_logo.png" alt="TechnoKeeper" class="wizard-logo">
                            <div>
                                <h1 class="wizard-title">Create Your Account</h1>
                                <p class="wizard-subtitle" id="wizardSubtitle">Fill in your personal information and address.</p>
                            </div>
                        </div>
                        <div class="stepper stepper-4" id="stepper">
                            <div class="stepper-item active" data-step="1">
                                <div class="stepper-circle">1</div>
                                <span class="stepper-label">Personal Info &amp; Address</span>
                            </div>
                            <div class="stepper-line"></div>
                            <div class="stepper-item" data-step="2">
                                <div class="stepper-circle">2</div>
                                <span class="stepper-label">School Information</span>
                            </div>
                            <div class="stepper-line"></div>
                            <div class="stepper-item" data-step="3">
                                <div class="stepper-circle">3</div>
                                <span class="stepper-label">Create Account</span>
                            </div>
                            <div class="stepper-line"></div>
                            <div class="stepper-item" data-step="4">
                                <div class="stepper-circle">4</div>
                                <span class="stepper-label">Security Questions</span>
                            </div>
                        </div>
                    </div>

                    <!-- Step 1: Personal Info & Address -->
                    <div class="wizard-step active" data-step="1">
                        <div class="section-title">
                            <i class="fa-solid fa-user"></i>
                            <span>Personal Information</span>
                        </div>
                        <div class="form-group form-grid-3">
                            <div class="form-box">
                                <label for="id">UiAttend Account ID</label>
                                <input type="text" id="id" name="id" value="<?php echo htmlspecialchars($previewUserId, ENT_QUOTES, 'UTF-8'); ?>" readonly class="input-disabled" tabindex="-1">
                                <p class="field-hint">Assigned automatically; separate from your institutional ID</p>
                            </div>
                            <?php if(orgReady($connect)):?><div class="form-box"><label for="institutional_id">Institutional Student ID <span class="required">*</span></label><input id="institutional_id" name="institutional_id" maxlength="50" required placeholder="Your CSUCC student ID"></div><div class="form-box"><label for="contact_number">Contact Number <span class="required">*</span></label><input type="tel" inputmode="numeric" pattern="09[0-9]{9}" id="contact_number" name="contact_number" maxlength="11" required placeholder="09XXXXXXXXX"></div><?php endif;?>
                            <div class="form-box">
                                <label for="email">Email Address <span class="required">*</span></label>
                                <input type="text" id="email" name="email" placeholder="Enter your email address" required>
                            </div>
                            <div class="form-box">
                                <label for="fname">First Name <span class="required">*</span></label>
                                <input type="text" id="fname" name="fname" placeholder="Enter your first name" required>
                            </div>
                            <div class="form-box">
                                <label for="mname">Middle Name <span class="optional">(Optional)</span></label>
                                <input type="text" id="mname" name="mname" placeholder="Enter your middle name">
                            </div>
                            <div class="form-box">
                                <label for="lname">Last Name <span class="required">*</span></label>
                                <input type="text" id="lname" name="lname" placeholder="Enter your last name" required>
                            </div>
                            <div class="form-box">
                                <label for="ename">Extension Name <span class="optional">(Optional)</span></label>
                                <input type="text" id="ename" name="ename" placeholder="e.g. Jr., III, Sr.">
                            </div>
                            <div class="form-box">
                                <label for="bday">Date of Birth <span class="required">*</span></label>
                                <input type="date" id="bday" name="bday" onchange="calculateAge()">
                            </div>
                            <div class="form-box">
                                <label for="age">Age</label>
                                <input type="text" id="age" name="age" readonly placeholder="Age will auto-calculate" class="input-disabled">
                            </div>
                            <div class="form-box">
                                <label for="sex">Sex <span class="required">*</span></label>
                                <select name="sex" id="sex" required>
                                        <option value="">Select sex</option>
                                        <option value="Male">Male</option>
                                        <option value="Female">Female</option>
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

                    <!-- Step 2: School Information -->
                    <div class="wizard-step" data-step="2">
                        <div class="school-step-layout">
                            <div>
                                <div class="section-title">
                                    <i class="fa-solid fa-school"></i>
                                    <span>School Information</span>
                                </div>
                                <div class="form-group form-grid-1">
                                    <div class="form-box">
                                        <label for="rfid_uid">RFID UID <span class="required">*</span></label>
                                        <input type="text" id="rfid_uid" name="rfid_uid" maxlength="20" autocomplete="off" placeholder="Scan the card first, then enter its UID" required>
                                        <p class="field-hint">8–20 letters or numbers. No spaces.</p>
                                    </div>
                                    <div class="form-box">
                                        <label for="college">College <span class="required">*</span></label>
                                        <select id="college" name="college" required>
                                            <option value="">Select college</option>
                                            <?php foreach ($schoolCatalog as $collegeName => $programs): ?>
                                                <option value="<?php echo htmlspecialchars($collegeName); ?>"><?php echo htmlspecialchars($collegeName); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="form-box">
                                        <label for="program">Program <span class="required">*</span></label>
                                        <select id="program" name="program" required disabled>
                                            <option value="">Select college first</option>
                                        </select>
                                    </div>
                                    <div class="form-box">
                                        <label for="year_level">Year <span class="required">*</span></label>
                                        <select id="year_level" name="year_level" required>
                                            <option value="">Select year</option>
                                            <?php foreach ($schoolYears as $yearLabel): ?>
                                                <option value="<?php echo htmlspecialchars($yearLabel); ?>"><?php echo htmlspecialchars($yearLabel); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="school-photo-panel">
                                <div class="section-title">
                                    <i class="fa-solid fa-camera"></i>
                                    <span>Capture Image <span class="required">*</span></span>
                                </div>
                                <div class="photo-stage">
                                    <video id="school-camera" autoplay playsinline muted hidden></video>
                                    <img id="school-photo-preview" alt="Captured photo" hidden>
                                    <canvas id="school-photo-canvas" hidden></canvas>
                                    <div class="photo-placeholder" id="school-photo-placeholder">
                                        <i class="fa-solid fa-user"></i>
                                        <span>Open the camera or upload a clear front-facing photo.</span>
                                    </div>
                                </div>
                                <div class="photo-actions">
                                    <button type="button" class="btn-photo" id="btnStartCamera"><i class="fa-solid fa-camera"></i> Open Camera</button>
                                    <button type="button" class="btn-photo btn-photo-primary" id="btnCapturePhoto" hidden>Capture</button>
                                    <button type="button" class="btn-photo" id="btnRetakePhoto" hidden><i class="fa-solid fa-xmark"></i> Close Camera</button>
                                    <button type="button" class="btn-photo" id="btnUploadPhoto"><i class="fa-solid fa-upload"></i> Upload Photo</button>
                                    <input type="file" id="school-photo-file" accept="image/jpeg,image/png,image/webp" hidden>
                                </div>
                                <p class="field-hint" id="school-photo-hint">Open the camera or upload a JPG, PNG, or WEBP photo.</p>
                                <input type="hidden" name="photo_data" id="photo_data" value="">
                            </div>
                        </div>
                    </div>

                    <!-- Step 3: Create Account -->
                    <div class="wizard-step" data-step="3">
                        <div class="step2-layout">
                            <div class="info-panel">
                                <div class="info-panel-icon">
                                    <i class="fa-solid fa-shield-halved"></i>
                                </div>
                                <h3>Keep your account secure</h3>
                                <p>Choose a strong password to protect your personal information. Your username and password will be used to access your TechnoKeeper account.</p>
                            </div>
                            <div class="step2-form step2-form-equal">
                                <div class="section-title">
                                    <i class="fa-solid fa-user-lock"></i>
                                    <span>Create Account</span>
                                </div>
                                <div class="username-row" style="margin-bottom: 14px;">
                                        <div class="form-box">
                                            <label for="user">Username <span class="required">*</span></label>
                                            <input type="text" id="user" name="uname" placeholder="Enter your username" required>
                                            <p class="field-hint">Use firstname_lastname format: lowercase letters only, with one underscore between them (e.g. juan_delacruz). Each part needs at least 2 letters.</p>
                                        </div>
                                </div>
                                <div class="password-row">
                                    <div class="password-fields">
                                        <div class="form-box">
                                            <label for="pass">Password <span class="required">*</span></label>
                                            <div class="password-wrapper">
                                                <input type="password" id="pass" name="pass" placeholder="Enter your password" required>
                                                <i class="fa-solid fa-eye-slash" id="eyeicon-register"></i>
                                            </div>
                                            <div class="strength-bars" id="strengthBars">
                                                <span class="bar"></span><span class="bar"></span><span class="bar"></span><span class="bar"></span>
                                            </div>
                                            <span id="pass-strength" class="field-hint"></span>
                                        </div>
                                        <div class="form-box">
                                            <label for="repass">Re-enter Password <span class="required">*</span></label>
                                            <div class="password-wrapper">
                                                <input type="password" id="repass" name="repass" placeholder="Re-enter your password" required>
                                                <i class="fa-solid fa-eye-slash" id="eyeicon-repass"></i>
                                            </div>
                                            <span id="repass-match" class="field-hint"></span>
                                        </div>
                                    </div>
                                    <div class="password-requirements">
                                        <p class="req-title">Password must contain:</p>
                                        <ul class="req-list">
                                            <li id="req-length"><i class="fa-solid fa-circle"></i> 8+ characters</li>
                                            <li id="req-upper"><i class="fa-solid fa-circle"></i> Uppercase letter</li>
                                            <li id="req-lower"><i class="fa-solid fa-circle"></i> Lowercase letter</li>
                                            <li id="req-number"><i class="fa-solid fa-circle"></i> A number</li>
                                            <li id="req-special"><i class="fa-solid fa-circle"></i> A special character</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Wizard Footer -->
                    <div class="wizard-footer">
                        <button type="button" class="btn-cancel" id="btnCancel">Cancel</button>
                        <span class="step-indicator" id="stepIndicator">Step 1 of 4</span>
                        <div class="wizard-nav">
                            <button type="button" class="btn-back" id="btnBack" style="display:none">
                                <i class="fa-solid fa-arrow-left"></i> Back
                            </button>
                            <button type="button" class="btn-next" id="btnNext">
                                Next <i class="fa-solid fa-arrow-right"></i>
                            </button>
                            <button type="button" class="btn-submit" id="btnSubmit" style="display:none">
                                Next <i class="fa-solid fa-arrow-right"></i>
                            </button>
                        </div>
                    </div>

                    <div class="below">Already have an account? <a onclick="getLogin()" href="#">Sign in</a></div>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <script type="application/json" id="school-catalog"><?php echo json_encode($schoolCatalog, JSON_UNESCAPED_UNICODE); ?></script>
    <script src="../javascript/shared/email_domains.js?v=1"></script>
    <script src="../javascript/register.js?v=3.2"></script>
    <script src="../javascript/routing.js"></script>
</body>
</html>
