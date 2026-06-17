<?php
// student/forgot_password.php — Password Reset via Email OTP
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/auth_check.php';
require_once '../includes/helpers.php';

redirectIfLoggedIn();

// Steps: 1 = enter email, 2 = enter OTP, 3 = set new password
$step  = $_SESSION['fp_step'] ?? 1;
$error = '';
$success = '';

// ── STEP 1: Request OTP ─────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'request_otp') {
    $email = trim($_POST['email'] ?? '');

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        $stmt = $conn->prepare("SELECT id FROM students WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $student = $result->fetch_assoc();
        $stmt->close();

        if (!$student) {
            // Do not reveal whether the email exists — generic message
            $error = "If this email is registered, an OTP has been sent.";
        } else {
            $otp = createOtpForEmail($conn, $email);
            $sent = sendOtpEmail($email, $otp);

            if (!$sent && !MAIL_DEBUG_MODE) {
                $error = "Failed to send OTP. Please contact the site administrator.";
                if (isset($_SESSION['mail_error'])) {
                    $error .= ' (' . htmlspecialchars($_SESSION['mail_error']) . ')';
                }
                // keep $step = 1 to let user retry
            } else {
                $_SESSION['fp_email'] = $email;
                $_SESSION['fp_step']  = 2;
                $step = 2;
                $success = "An OTP has been sent to your email. It expires in " . OTP_EXPIRY_MINUTES . " minutes.";
            }
        }
    }
}

// ── STEP 2: Verify OTP ──────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'verify_otp') {
    $otp   = trim($_POST['otp'] ?? '');
    $email = $_SESSION['fp_email'] ?? '';

    if (empty($email)) {
        $error = "Session expired. Please start again.";
        $_SESSION['fp_step'] = 1;
        $step = 1;
    } elseif (empty($otp)) {
        $error = "Please enter the OTP code.";
        $step = 2;
    } elseif (verifyOtp($conn, $email, $otp)) {
        $_SESSION['fp_verified'] = true;
        $_SESSION['fp_step']     = 3;
        $step = 3;
    } else {
        $error = "Invalid or expired OTP. Please try again.";
        $step = 2;
    }
}

// ── Resend OTP ───────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'resend_otp') {
    $email = $_SESSION['fp_email'] ?? '';
    if ($email) {
        $otp = createOtpForEmail($conn, $email);
        $sent = sendOtpEmail($email, $otp);

        if (!$sent && !MAIL_DEBUG_MODE) {
            $error = "Failed to resend OTP. Please check the mail settings.";
            if (isset($_SESSION['mail_error'])) {
                $error .= ' (' . htmlspecialchars($_SESSION['mail_error']) . ')';
            }
        } else {
            $success = "A new OTP has been sent.";
        }
    }
    $step = 2;
}

// ── STEP 3: Set new password ─────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reset_password') {
    $email    = $_SESSION['fp_email'] ?? '';
    $verified = $_SESSION['fp_verified'] ?? false;
    $password = trim($_POST['password'] ?? '');
    $confirm  = trim($_POST['confirm_password'] ?? '');

    if (!$email || !$verified) {
        $error = "Session expired. Please start again.";
        $_SESSION['fp_step'] = 1;
        $step = 1;
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
        $step = 3;
    } elseif ($password !== $confirm) {
        $error = "Passwords do not match.";
        $step = 3;
    } else {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE students SET password = ?, password_changed_by_admin = 0 WHERE email = ?");
        $stmt->bind_param("ss", $hashed, $email);
        $stmt->execute();
        $stmt->close();

        // Clear the reset flow session data
        unset($_SESSION['fp_email'], $_SESSION['fp_verified'], $_SESSION['fp_step'], $_SESSION['debug_otp']);
        $_SESSION['registration_success'] = "Password reset successful! Please log in with your new password.";
        header("Location: " . BASE_URL . "/login.php?role=student");
        exit();
    }
}

$pageTitle = "Forgot Password";
require_once '../includes/header.php';
?>
<div class="login-wrapper">
    <div class="login-card">
        <div class="text-center mb-4">
            <div class="login-logo"><i class="bi bi-key-fill"></i></div>
            <h2 class="mt-2">Reset Password</h2>
            <p class="text-muted mb-0">
                <?= $step === 1 ? 'Enter your registered email' : ($step === 2 ? 'Enter the OTP sent to your email' : 'Set your new password') ?>
            </p>
        </div>

        <!-- Step indicator -->
        <div class="d-flex justify-content-center gap-2 mb-4">
            <?php for ($i = 1; $i <= 3; $i++): ?>
                <span class="badge rounded-pill <?= $i <= $step ? 'bg-primary' : 'bg-light text-muted' ?>" style="width:30px;height:30px;line-height:20px;"><?= $i ?></span>
            <?php endfor; ?>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger py-2"><i class="bi bi-exclamation-triangle me-2"></i><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success py-2"><i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <?php if (MAIL_DEBUG_MODE && isset($_SESSION['debug_otp']) && $step == 2): ?>
            <div class="alert alert-warning py-2">
                <i class="bi bi-bug me-2"></i><strong>Test mode:</strong> the OTP is <strong><?= htmlspecialchars($_SESSION['debug_otp']) ?></strong>
                <br><small>The app is showing the code on-screen because SMTP is not configured yet.</small>
            </div>
        <?php endif; ?>

        <?php if ($step === 1): ?>
            <!-- STEP 1: Enter email -->
            <form method="POST">
                <input type="hidden" name="action" value="request_otp">
                <div class="mb-4">
                    <label class="form-label fw-semibold">Email Address</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-envelope text-muted"></i></span>
                        <input type="email" name="email" class="form-control border-start-0" placeholder="Enter your registered email" required>
                    </div>
                </div>
                <button type="submit" class="btn-login"><i class="bi bi-send me-2"></i>Send OTP</button>
            </form>

        <?php elseif ($step === 2): ?>
            <!-- STEP 2: Enter OTP -->
            <form method="POST">
                <input type="hidden" name="action" value="verify_otp">
                <div class="mb-4">
                    <label class="form-label fw-semibold">OTP Code</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-shield-lock text-muted"></i></span>
                        <input type="text" name="otp" class="form-control border-start-0" placeholder="Enter 6-digit OTP" maxlength="6" required>
                    </div>
                    <small class="text-muted">Sent to <?= htmlspecialchars($_SESSION['fp_email'] ?? '') ?></small>
                </div>
                <button type="submit" class="btn-login"><i class="bi bi-check-circle me-2"></i>Verify OTP</button>
            </form>
            <form method="POST" class="mt-2">
                <input type="hidden" name="action" value="resend_otp">
                <button type="submit" class="btn btn-link w-100">Resend OTP</button>
            </form>

        <?php elseif ($step === 3): ?>
            <!-- STEP 3: New password -->
            <form method="POST">
                <input type="hidden" name="action" value="reset_password">
                <div class="mb-3">
                    <label class="form-label fw-semibold">New Password</label>
                    <input type="password" name="password" class="form-control" placeholder="Min. 6 characters" required minlength="6">
                </div>
                <div class="mb-4">
                    <label class="form-label fw-semibold">Confirm New Password</label>
                    <input type="password" name="confirm_password" class="form-control" placeholder="Re-enter new password" required minlength="6">
                </div>
                <button type="submit" class="btn-login"><i class="bi bi-save me-2"></i>Reset Password</button>
            </form>
        <?php endif; ?>

        <div class="text-center mt-3">
            <a href="<?= BASE_URL ?>/login.php?role=student" class="text-decoration-none small text-muted">
                <i class="bi bi-arrow-left me-1"></i>Back to login
            </a>
        </div>
    </div>
</div>
<?php require_once '../includes/footer.php'; ?>
