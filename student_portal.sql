-- Student Portal Database
-- Database: student_portal

CREATE DATABASE IF NOT EXISTS student_portal;
USE student_portal;

-- --------------------------------------------------------
-- Table: admins
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- --------------------------------------------------------
-- Table: students
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    gender ENUM('Male','Female','Other'),
    course VARCHAR(100),
    dob DATE,
    profile_image VARCHAR(255) DEFAULT 'default.png',
    address TEXT,
    status ENUM('Active','Inactive') DEFAULT 'Active',
    password_changed_by_admin TINYINT(1) NOT NULL DEFAULT 0,
    password_changed_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- --------------------------------------------------------
-- Table: password_otps  (used for forgot-password OTP flow)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS password_otps (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    email       VARCHAR(150) NOT NULL,
    otp_code    VARCHAR(6) NOT NULL,
    expires_at  DATETIME NOT NULL,
    is_used     TINYINT(1) NOT NULL DEFAULT 0,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email (email)
);

-- --------------------------------------------------------
-- Table: announcements
-- target_student_id = NULL -> public (all students)
-- target_student_id = <id> -> private (one student only)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS announcements (
    id                 INT AUTO_INCREMENT PRIMARY KEY,
    title              VARCHAR(200) NOT NULL,
    message            TEXT NOT NULL,
    target_student_id  INT NULL DEFAULT NULL,
    created_by         VARCHAR(100) NOT NULL DEFAULT 'admin',
    created_at         TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (target_student_id) REFERENCES students(id) ON DELETE CASCADE
);

-- --------------------------------------------------------
-- Table: announcement_reads  (tracks per-student read status)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS announcement_reads (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    announcement_id  INT NOT NULL,
    student_id       INT NOT NULL,
    read_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_read (announcement_id, student_id),
    FOREIGN KEY (announcement_id) REFERENCES announcements(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
);

-- --------------------------------------------------------
-- Default Admin (password: Admin@123)
-- --------------------------------------------------------
INSERT INTO admins (username, password) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- Note: The password hash above is for 'Admin@123'
-- To regenerate: echo password_hash('Admin@123', PASSWORD_DEFAULT);
