<?php
// includes/auth_check.php
// Checks if session is active, redirects to login if not.

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Require Admin login.
 * Call this at the top of every admin page.
 */
function requireAdmin() {
    if (!isset($_SESSION['admin_id'])) {
        header("Location: " . BASE_URL . "/login.php?role=admin");
        exit();
    }
}

/**
 * Require Student login.
 * Call this at the top of every student page.
 */
function requireStudent() {
    if (!isset($_SESSION['student_id'])) {
        header("Location: " . BASE_URL . "/login.php?role=student");
        exit();
    }
}

/**
 * Redirect already-logged-in users away from login page.
 */
function redirectIfLoggedIn() {
    if (isset($_SESSION['admin_id'])) {
        header("Location: " . BASE_URL . "/admin/dashboard.php");
        exit();
    }
    if (isset($_SESSION['student_id'])) {
        header("Location: " . BASE_URL . "/student/dashboard.php");
        exit();
    }
}
?>
