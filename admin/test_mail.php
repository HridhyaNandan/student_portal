<?php
// admin/test_mail.php — simple admin-only mail tester
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/helpers.php';
requireAdmin();

$result = '';
$error = '';
$debug = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $fromEmail = trim($_POST['from_email'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid recipient email.';
    } elseif ($fromEmail !== '' && !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid sender email.';
    } else {
        $otp = createOtpForEmail($conn, $email);
        $sent = sendOtpEmail($email, $otp, $fromEmail);
        if ($sent) {
            $result = "Test OTP sent to {$email}.";
        } else {
            $error = 'Failed to send test OTP.';
        }
        if (isset($_SESSION['mail_error'])) {
            $debug = $_SESSION['mail_error'];
        }
        if (isset($_SESSION['debug_otp'])) {
            $debug .= ($debug ? ' | ' : '') . 'debug_otp=' . $_SESSION['debug_otp'];
        }
        if (isset($_SESSION['debug_from'])) {
            $debug .= ($debug ? ' | ' : '') . 'debug_from=' . $_SESSION['debug_from'];
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="container py-4" style="max-width:720px;">
    <h3 class="mb-3">Mail Test (Admin)</h3>
    <?php if ($result): ?><div class="alert alert-success"><?= htmlspecialchars($result) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($debug): ?><div class="alert alert-warning"><strong>Debug:</strong> <?= htmlspecialchars($debug) ?></div><?php endif; ?>

    <form method="POST" class="row g-3">
        <div class="col-md-6">
            <label class="form-label">Recipient Email</label>
            <input type="email" name="email" class="form-control" placeholder="you@example.com" required>
        </div>
        <div class="col-md-6">
            <label class="form-label">Sender Email (optional)</label>
            <input type="email" name="from_email" class="form-control" placeholder="sender@example.com">
            <small class="text-muted">Leave empty to use SMTP_FROM_EMAIL from config.</small>
        </div>
        <div class="col-12">
            <button class="btn btn-primary w-100" type="submit">Send Test OTP</button>
        </div>
    </form>

    <div class="mt-4">
        <p class="small text-muted">Notes: Set <code>MAIL_DEBUG_MODE</code> to <code>false</code> and fill SMTP credentials in <code>includes/config.php</code>.</p>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
