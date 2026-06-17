<?php
// includes/config.php
// Central configuration constants

// Base URL - change 'student_portal' to your actual folder name in htdocs
define('BASE_URL', '/student_portal');

// Keep PHP and MySQL time calculations consistent for OTP expiry checks.
date_default_timezone_set('UTC');

// Uploads directory (relative path for file_get_contents / move_uploaded_file)
define('UPLOAD_DIR', __DIR__ . '/../uploads/');

// Uploads URL (for displaying images in browser)
define('UPLOAD_URL', BASE_URL . '/uploads/');

// Allowed image extensions
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png']);

// Max file size: 2MB
define('MAX_FILE_SIZE', 2 * 1024 * 1024);

// ── Allowed email domains for student registration ─────────
// Only these domains are accepted when a student registers.
define('ALLOWED_EMAIL_DOMAINS', ['gmail.com', 'rayblaze.com']);

// ── OTP settings (Forgot Password flow) ─────────────────────
define('OTP_LENGTH', 6);
define('OTP_EXPIRY_MINUTES', 10);

// ── Mailer settings ──────────────────────────────────────────
// Fill these in with real SMTP credentials before going live.
// If the SMTP password is still a placeholder, the app will automatically
// fall back to showing the OTP on screen for local testing.
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'passgener476@gmail.com');
define('SMTP_PASSWORD', 'jipi vksj wzzt kijh');
// Email address shown as the sender. Use the same Gmail account or a verified alias.
define('SMTP_FROM_EMAIL', 'passgener476@gmail.com');
define('SMTP_FROM_NAME', 'Student Portal');
define('MAIL_DEBUG_MODE', false);

// Start session globally
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
