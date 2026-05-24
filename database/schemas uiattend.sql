
CREATE DATABASE IF NOT EXISTS uiattend_attendance_system;
USE uiattend_attendance_system;

-- =========================
-- USERS TABLE
-- =========================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) DEFAULT NULL,
    email VARCHAR(100) DEFAULT NULL,
    password VARCHAR(255) DEFAULT NULL,
    role ENUM('admin', 'user') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_email (email)
);

INSERT INTO users (username, email, password, role)
VALUES (
    'admin',
    'admin@gmail.com',
    '$2y$10$BcJSfrO0HeLEengF68hBAOte5jykX3iH8vfN0kaYOXpUhCVe1ekN6',
    'admin'
);

-- =========================
-- STUDENT DATA TABLE
-- =========================
CREATE TABLE IF NOT EXISTS student_data (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,

    first_name VARCHAR(50) DEFAULT NULL,
    middle_name VARCHAR(50) DEFAULT NULL,
    surname VARCHAR(50) DEFAULT NULL,
    name_ext VARCHAR(10) DEFAULT NULL,

    sex ENUM('Male', 'Female') DEFAULT NULL,
    birth_day DATE DEFAULT NULL,
    age INT DEFAULT NULL,

    contact_no VARCHAR(20) DEFAULT NULL,

    -- ADDRESS FIELDS (UPDATED)
    street VARCHAR(150) DEFAULT NULL,
    barangay VARCHAR(100) DEFAULT NULL,
    city VARCHAR(100) DEFAULT NULL,
    province VARCHAR(100) DEFAULT NULL,
    postal_code VARCHAR(20) DEFAULT NULL,

    school_id VARCHAR(20) DEFAULT NULL,
    school_department VARCHAR(100) DEFAULT NULL,
    program VARCHAR(50) DEFAULT NULL,
    year_level VARCHAR(20) DEFAULT NULL,
    section VARCHAR(20) DEFAULT NULL,

    rfid VARCHAR(100) DEFAULT NULL,
    profile_image VARCHAR(255) DEFAULT 'default.png',
    student_image LONGTEXT DEFAULT NULL,

    INDEX idx_user_id (user_id),
    INDEX idx_school_id (school_id),
    INDEX idx_rfid (rfid),

    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- =========================
-- ATTENDANCE CONFIG TABLE
-- =========================
CREATE TABLE IF NOT EXISTS attendance_config (
    id INT AUTO_INCREMENT PRIMARY KEY,

    present_start TIME NOT NULL,
    late_start TIME NOT NULL,
    absent_start TIME NOT NULL,

    event VARCHAR(255) DEFAULT NULL,
    organization_office VARCHAR(255) DEFAULT NULL,
    session ENUM('Morning', 'Afternoon', 'Evening') DEFAULT NULL,
    in_out ENUM('IN', 'OUT') DEFAULT NULL,
    attendees VARCHAR(255) NOT NULL DEFAULT 'ALL' COMMENT 'Expected attendee scope: ALL, program codes/names, or college codes/names',

    updated_by INT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    grace_period_minutes INT UNSIGNED NOT NULL DEFAULT 0,
    auto_mark_absent TINYINT(1) NOT NULL DEFAULT 0,
    manual_override_allowed TINYINT(1) NOT NULL DEFAULT 0,
    updated_by_ref VARCHAR(32) DEFAULT NULL COMMENT 'School ID or staff ref who saved',

    FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
);

INSERT INTO attendance_config (
    present_start, late_start, absent_start
) VALUES (
    '07:30:00', '07:45:00', '08:00:00'
);

-- =========================
-- ATTENDANCE TABLE
-- =========================
CREATE TABLE IF NOT EXISTS attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,

    rfid VARCHAR(50),
    surname VARCHAR(50),

    event VARCHAR(255),
    organization_office VARCHAR(255),
    session ENUM('Morning', 'Afternoon', 'Evening'),
    in_out ENUM('IN', 'OUT'),

    date DATE NOT NULL,
    time TIME NOT NULL,
    timestamp DATETIME DEFAULT CURRENT_TIMESTAMP,

    status ENUM('Present', 'Absent', 'Late') NOT NULL,

    FOREIGN KEY (student_id) REFERENCES student_data(id) ON DELETE CASCADE
);

-- =========================
-- CONTACT QUERIES TABLE
-- =========================
CREATE TABLE IF NOT EXISTS contact_queries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    contact_number VARCHAR(20) NOT NULL,
    subject VARCHAR(255) NOT NULL,

    reason_contact ENUM('general', 'support', 'feedback') NOT NULL,
    area_interest ENUM('tech', 'services', 'other') NOT NULL,
    urgency_request ENUM('low', 'medium', 'high') NOT NULL,

    message TEXT NOT NULL,
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =========================
-- ADMIN DATA TABLE
-- =========================
CREATE TABLE IF NOT EXISTS admin_data (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,

    first_name VARCHAR(50),
    middle_name VARCHAR(50),
    surname VARCHAR(50),
    name_ext VARCHAR(10),

    birth_day DATE,
    age INT,
    contact_no VARCHAR(20),
    email VARCHAR(100),

    -- ADDRESS FIELDS (UPDATED)
    street VARCHAR(150) DEFAULT NULL,
    barangay VARCHAR(100),
    city VARCHAR(100),
    province VARCHAR(100),
    postal_code VARCHAR(20) DEFAULT NULL,

    department VARCHAR(100),
    position VARCHAR(100),

    profile_image VARCHAR(255) DEFAULT 'default_admin.png',

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_user_id (user_id),
    INDEX idx_email (email),

    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

INSERT INTO admin_data (
    user_id, first_name, middle_name, surname,
    birth_day, contact_no, email,
    street, barangay, city, province, postal_code,
    department, position
) VALUES (
    1, 'System', 'A.', 'Administrator',
    '1990-01-01', '09123456789', 'admin@gmail.com',
    'Main Street', 'Barangay Uno', 'City Central', 'Province Norte', '8000',
    'IT Department', 'System Administrator'
);

-- =========================
-- LOGIN ATTEMPTS
-- =========================
CREATE TABLE IF NOT EXISTS login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    attempts INT DEFAULT 0,
    lock_time INT DEFAULT 0,
    last_attempt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- =========================
-- ATTENDANCE CONFIG HISTORY
-- =========================
CREATE TABLE IF NOT EXISTS attendance_config_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    config_id INT NOT NULL,
    changed_by INT DEFAULT NULL,

    old_present_start TIME,
    new_present_start TIME,

    old_late_start TIME,
    new_late_start TIME,

    old_absent_start TIME,
    new_absent_start TIME,

    old_event VARCHAR(255),
    new_event VARCHAR(255),

    old_organization_office VARCHAR(255),
    new_organization_office VARCHAR(255),

    old_session ENUM('Morning', 'Afternoon', 'Evening'),
    new_session ENUM('Morning', 'Afternoon', 'Evening'),

    old_in_out ENUM('IN', 'OUT'),
    new_in_out ENUM('IN', 'OUT'),

    change_description TEXT,
    changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (config_id) REFERENCES attendance_config(id) ON DELETE CASCADE,
    FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE SET NULL
);

-- =========================
-- TRIGGER FOR HISTORY LOG
-- =========================
DELIMITER $$

CREATE TRIGGER trg_attendance_config_history
BEFORE UPDATE ON attendance_config
FOR EACH ROW
BEGIN
    INSERT INTO attendance_config_history (
        config_id,
        changed_by,

        old_present_start, new_present_start,
        old_late_start, new_late_start,
        old_absent_start, new_absent_start,

        old_event, new_event,
        old_organization_office, new_organization_office,
        old_session, new_session,
        old_in_out, new_in_out,

        change_description
    )
    VALUES (
        OLD.id,
        NEW.updated_by,

        OLD.present_start, NEW.present_start,
        OLD.late_start, NEW.late_start,
        OLD.absent_start, NEW.absent_start,

        OLD.event, NEW.event,
        OLD.organization_office, NEW.organization_office,
        OLD.session, NEW.session,
        OLD.in_out, NEW.in_out,

        CONCAT(
            'Config updated: ',
            'Present ', OLD.present_start, '→', NEW.present_start, ', ',
            'Late ', OLD.late_start, '→', NEW.late_start, ', ',
            'Absent ', OLD.absent_start, '→', NEW.absent_start
        )
    );
END$$

DELIMITER ;

-- =========================
-- UNREGISTERED ATTENDANCE
-- =========================
CREATE TABLE IF NOT EXISTS unregistered_attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    rfid VARCHAR(100),
    date DATE NOT NULL,
    time TIME NOT NULL,
    timestamp DATETIME DEFAULT CURRENT_TIMESTAMP
);
