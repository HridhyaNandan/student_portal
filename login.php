<?php
// login.php
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/auth_check.php';

// Redirect if already logged in
redirectIfLoggedIn();

$error = '';
$role  = isset($_GET['role']) && $_GET['role'] === 'student' ? 'student' : 'admin';

// ── Handle form submission ──────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role  = $_POST['role'] ?? 'admin';

    // Sanitize inputs
    $username_email = trim($_POST['username_email'] ?? '');
    $password       = trim($_POST['password'] ?? '');

    // ── Empty field validation ──────────────────
    if (empty($username_email) || empty($password)) {
        $error = "All fields are required.";
    } else {
        if ($role === 'admin') {
            // ── Admin Login ─────────────────────
            $stmt = $conn->prepare("SELECT id, username, password FROM admins WHERE username = ?");
            $stmt->bind_param("s", $username_email);
            $stmt->execute();
            $result = $stmt->get_result();
            $admin  = $result->fetch_assoc();
            $stmt->close();

            if ($admin && password_verify($password, $admin['password'])) {
                $_SESSION['admin_id']   = $admin['id'];
                $_SESSION['admin_name'] = $admin['username'];
                $_SESSION['role']       = 'admin';
                header("Location: " . BASE_URL . "/admin/dashboard.php");
                exit();
            } else {
                $error = "Invalid username or password.";
            }
        } else {
            // ── Student Login ───────────────────
            $stmt = $conn->prepare("SELECT id, full_name, email, password, status FROM students WHERE email = ?");
            $stmt->bind_param("s", $username_email);
            $stmt->execute();
            $result  = $stmt->get_result();
            $student = $result->fetch_assoc();
            $stmt->close();

            if ($student && password_verify($password, $student['password'])) {
                if ($student['status'] === 'Inactive') {
                    $error = "Your account has been deactivated. Contact admin.";
                } else {
                    $_SESSION['student_id']   = $student['id'];
                    $_SESSION['student_name'] = $student['full_name'];
                    $_SESSION['role']         = 'student';
                    header("Location: " . BASE_URL . "/student/dashboard.php");
                    exit();
                }
            } else {
                $error = "Invalid email or password.";
            }
        }
    }
}

$pageTitle = ucfirst($role) . " Login";

// Show a one-time success message after registration or password reset
$flashSuccess = $_SESSION['registration_success'] ?? '';
unset($_SESSION['registration_success']);

require_once 'includes/header.php';
?>
<div class="login-wrapper">
    <div class="login-card">
        <!-- Logo & Title -->
        <div class="text-center mb-4">
            <div class="login-logo"><i class="bi bi-mortarboard-fill"></i></div>
            <h2 class="mt-2">Student Portal</h2>
            <p class="text-muted mb-0"><?= ucfirst($role) ?> Login</p>
        </div>

        <!-- Role Toggle -->
        <div class="d-flex mb-4 border rounded-3 overflow-hidden">
            <a href="login.php?role=admin"
               class="flex-fill text-center py-2 text-decoration-none fw-semibold
                      <?= $role === 'admin' ? 'bg-primary text-white' : 'text-secondary bg-light' ?>">
                <i class="bi bi-shield-lock me-1"></i>Admin
            </a>
            <a href="login.php?role=student"
               class="flex-fill text-center py-2 text-decoration-none fw-semibold
                      <?= $role === 'student' ? 'bg-primary text-white' : 'text-secondary bg-light' ?>">
                <i class="bi bi-person me-1"></i>Student
            </a>
        </div>

        <!-- Success Message (e.g. after registration) -->
        <?php if ($flashSuccess): ?>
            <div class="alert alert-success py-2"><i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($flashSuccess) ?></div>
        <?php endif; ?>

        <!-- Error Message -->
        <?php if ($error): ?>
            <div class="alert alert-danger py-2"><i class="bi bi-exclamation-triangle me-2"></i><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <!-- Login Form -->
        <form method="POST" action="login.php" novalidate>
            <input type="hidden" name="role" value="<?= $role ?>">

            <div class="mb-3">
                <label class="form-label fw-semibold">
                    <?= $role === 'admin' ? 'Username' : 'Email Address' ?>
                </label>
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0">
                        <i class="bi bi-<?= $role === 'admin' ? 'person' : 'envelope' ?> text-muted"></i>
                    </span>
                    <input type="<?= $role === 'admin' ? 'text' : 'email' ?>"
                           name="username_email"
                           class="form-control border-start-0"
                           placeholder="<?= $role === 'admin' ? 'Enter username' : 'Enter email' ?>"
                           value="<?= htmlspecialchars($_POST['username_email'] ?? '') ?>"
                           required>
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label fw-semibold">Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0">
                        <i class="bi bi-lock text-muted"></i>
                    </span>
                    <input type="password" name="password" class="form-control border-start-0"
                           placeholder="Enter password" required>
                </div>
            </div>

            <button type="submit" class="btn-login">
                <i class="bi bi-box-arrow-in-right me-2"></i>Login
            </button>
        </form>

        <?php if ($role === 'student'): ?>
        <div class="text-center mt-3 d-flex justify-content-between">
            <a href="student/forgot_password.php" class="text-decoration-none small text-muted">
                <i class="bi bi-key me-1"></i>Forgot password?
            </a>
            <a href="student/register_student.php" class="text-decoration-none small text-primary fw-semibold">
                Create account <i class="bi bi-arrow-right"></i>
            </a>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php require_once 'includes/footer.php'; ?>
