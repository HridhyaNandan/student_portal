-- ============================================================
-- Migration: OTP Password Reset + Password Change Notice + Announcements
-- Run this in phpMyAdmin SQL tab on the student_portal database
-- ============================================================

-- ── 1. Remove old security question columns (if they exist) ───
ALTER TABLE students DROP COLUMN IF EXISTS security_question;
ALTER TABLE students DROP COLUMN IF EXISTS security_answer;

-- ── 2. Add password-change notice flag to students ─────────────
-- Set to 1 by admin when they change a student's password.
-- Student dashboard shows a banner while this is 1, then clears it.
ALTER TABLE students
ADD COLUMN password_changed_by_admin TINYINT(1) NOT NULL DEFAULT 0 AFTER status,
ADD COLUMN password_changed_at TIMESTAMP NULL DEFAULT NULL AFTER password_changed_by_admin;

-- ── 3. OTP table for password reset ─────────────────────────────
CREATE TABLE IF NOT EXISTS password_otps (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    email       VARCHAR(150) NOT NULL,
    otp_code    VARCHAR(6) NOT NULL,
    expires_at  DATETIME NOT NULL,
    is_used     TINYINT(1) NOT NULL DEFAULT 0,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email (email)
);

-- ── 4. Announcements table ──────────────────────────────────────
-- target_student_id = NULL  -> public announcement (all students)
-- target_student_id = <id>  -> private announcement (one student only)
CREATE TABLE IF NOT EXISTS announcements (
    id                 INT AUTO_INCREMENT PRIMARY KEY,
    title              VARCHAR(200) NOT NULL,
    message            TEXT NOT NULL,
    target_student_id  INT NULL DEFAULT NULL,
    created_by         VARCHAR(100) NOT NULL DEFAULT 'admin',
    created_at         TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (target_student_id) REFERENCES students(id) ON DELETE CASCADE
);

-- ── 5. Track which student has read which announcement ─────────
CREATE TABLE IF NOT EXISTS announcement_reads (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    announcement_id  INT NOT NULL,
    student_id       INT NOT NULL,
    read_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_read (announcement_id, student_id),
    FOREIGN KEY (announcement_id) REFERENCES announcements(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
);
