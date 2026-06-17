<?php
// student/register_student.php — Student Self-Registration
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/auth_check.php';
require_once '../includes/helpers.php';

redirectIfLoggedIn();

$errors   = [];
$old_data = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name        = trim($_POST['full_name'] ?? '');
    $email             = trim($_POST['email'] ?? '');
    $password          = trim($_POST['password'] ?? '');
    $confirm_password  = trim($_POST['confirm_password'] ?? '');
    $phone             = trim($_POST['phone'] ?? '');
    $gender            = trim($_POST['gender'] ?? '');
    $course            = trim($_POST['course'] ?? '');
    $dob               = trim($_POST['dob'] ?? '');
    $address           = trim($_POST['address'] ?? '');

    $old_data = compact('full_name', 'email', 'phone', 'gender', 'course', 'dob', 'address');

    // ── Validation ───────────────────────────────────────────
    if (empty($full_name)) {
        $errors['full_name'] = "Full name is required.";
    } elseif (strlen($full_name) < 2) {
        $errors['full_name'] = "Full name must be at least 2 characters.";
    }

    if (empty($email)) {
        $errors['email'] = "Email address is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "Please enter a valid email address.";
    } elseif (!isAllowedEmailDomain($email)) {
        $errors['email'] = "Only " . allowedDomainsText() . " email addresses are allowed.";
    }

    if (empty($password)) {
        $errors['password'] = "Password is required.";
    } elseif (strlen($password) < 6) {
        $errors['password'] = "Password must be at least 6 characters long.";
    }

    if (empty($confirm_password)) {
        $errors['confirm_password'] = "Please confirm your password.";
    } elseif ($password !== $confirm_password) {
        $errors['confirm_password'] = "Passwords do not match.";
    }

    if (!empty($phone) && !preg_match('/^[0-9\-\+\s\(\)]{7,}$/', $phone)) {
        $errors['phone'] = "Please enter a valid phone number.";
    }

    if (!empty($dob)) {
        $dob_obj = DateTime::createFromFormat('Y-m-d', $dob);
        if (!$dob_obj || $dob_obj > new DateTime('now')) {
            $errors['dob'] = "Please enter a valid date of birth.";
        }
    }

    // Duplicate email check
    if (empty($errors['email'])) {
        $stmt = $conn->prepare("SELECT id FROM students WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $errors['email'] = "Email already registered. Please use a different email.";
        }
        $stmt->close();
    }

    // Profile image upload
    $profile_image = 'default.png';
    if (!empty($_FILES['profile_image']['name'])) {
        $allowed   = ALLOWED_EXTENSIONS;
        $filename  = $_FILES['profile_image']['name'];
        $ext       = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $file_size = $_FILES['profile_image']['size'];

        if ($_FILES['profile_image']['error'] !== UPLOAD_ERR_OK) {
            $errors['profile_image'] = "Error uploading file. Please try again.";
        } elseif (!in_array($ext, $allowed)) {
            $errors['profile_image'] = "Only JPG, JPEG, and PNG files are allowed.";
        } elseif ($file_size > MAX_FILE_SIZE) {
            $errors['profile_image'] = "File size exceeds 2MB limit.";
        } else {
            if (!is_dir(UPLOAD_DIR)) {
                mkdir(UPLOAD_DIR, 0755, true);
            }
            $new_filename = time() . '_' . uniqid() . '.' . $ext;
            if (move_uploaded_file($_FILES['profile_image']['tmp_name'], UPLOAD_DIR . $new_filename)) {
                $profile_image = $new_filename;
            } else {
                $errors['profile_image'] = "Failed to upload profile image.";
            }
        }
    }

    // ── Insert if no errors ──────────────────────────────────
    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare(
            "INSERT INTO students (full_name, email, password, phone, gender, course, dob, profile_image, address, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Active')"
        );
        $stmt->bind_param(
            "sssssssss",
            $full_name, $email, $hashed_password, $phone,
            $gender, $course, $dob, $profile_image, $address
        );

        if ($stmt->execute()) {
            $_SESSION['registration_success'] = "Registration successful! You can now log in.";
            header("Location: " . BASE_URL . "/login.php?role=student");
            exit();
        } else {
            $errors['general'] = "Registration failed. Please try again.";
        }
        $stmt->close();
    }
}

$pageTitle = "Student Registration";
require_once '../includes/header.php';
?>
<div class="login-wrapper">
    <div class="login-card" style="max-width:560px;">
        <div class="text-center mb-4">
            <div class="login-logo"><i class="bi bi-person-plus-fill"></i></div>
            <h2 class="mt-2">Create Student Account</h2>
            <p class="text-muted mb-0">Register to access your student portal</p>
        </div>

        <?php if (!empty($errors['general'])): ?>
            <div class="alert alert-danger py-2"><?= htmlspecialchars($errors['general']) ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" novalidate>
            <div class="mb-3">
                <label class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                <input type="text" name="full_name" class="form-control <?= isset($errors['full_name']) ? 'is-invalid' : '' ?>"
                       value="<?= htmlspecialchars($old_data['full_name'] ?? '') ?>" placeholder="Enter your full name">
                <?php if (isset($errors['full_name'])): ?>
                    <small class="text-danger"><?= htmlspecialchars($errors['full_name']) ?></small>
                <?php endif; ?>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Email Address <span class="text-danger">*</span></label>
                <input type="email" name="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                       value="<?= htmlspecialchars($old_data['email'] ?? '') ?>" placeholder="you@gmail.com">
                <?php if (isset($errors['email'])): ?>
                    <small class="text-danger"><?= htmlspecialchars($errors['email']) ?></small>
                <?php else: ?>
                    <small class="text-muted">Only <?= htmlspecialchars(allowedDomainsText()) ?> emails are accepted</small>
                <?php endif; ?>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Password <span class="text-danger">*</span></label>
                    <input type="password" name="password" class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                           placeholder="Min. 6 characters">
                    <?php if (isset($errors['password'])): ?>
                        <small class="text-danger"><?= htmlspecialchars($errors['password']) ?></small>
                    <?php endif; ?>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Confirm Password <span class="text-danger">*</span></label>
                    <input type="password" name="confirm_password" class="form-control <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>"
                           placeholder="Re-enter password">
                    <?php if (isset($errors['confirm_password'])): ?>
                        <small class="text-danger"><?= htmlspecialchars($errors['confirm_password']) ?></small>
                    <?php endif; ?>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Phone Number</label>
                <input type="tel" name="phone" class="form-control <?= isset($errors['phone']) ? 'is-invalid' : '' ?>"
                       value="<?= htmlspecialchars($old_data['phone'] ?? '') ?>" placeholder="Optional">
                <?php if (isset($errors['phone'])): ?>
                    <small class="text-danger"><?= htmlspecialchars($errors['phone']) ?></small>
                <?php endif; ?>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Gender</label>
                    <select name="gender" class="form-select">
                        <option value="">Select Gender</option>
                        <?php foreach (['Male','Female','Other'] as $g): ?>
                        <option value="<?= $g ?>" <?= (($old_data['gender'] ?? '') === $g) ? 'selected' : '' ?>><?= $g ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Date of Birth</label>
                    <input type="date" name="dob" class="form-control <?= isset($errors['dob']) ? 'is-invalid' : '' ?>"
                           value="<?= htmlspecialchars($old_data['dob'] ?? '') ?>">
                    <?php if (isset($errors['dob'])): ?>
                        <small class="text-danger"><?= htmlspecialchars($errors['dob']) ?></small>
                    <?php endif; ?>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Course</label>
                <input type="text" name="course" class="form-control"
                       value="<?= htmlspecialchars($old_data['course'] ?? '') ?>" placeholder="Optional">
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Profile Picture</label>
                <input type="file" name="profile_image" class="form-control <?= isset($errors['profile_image']) ? 'is-invalid' : '' ?>"
                       accept=".jpg,.jpeg,.png">
                <?php if (isset($errors['profile_image'])): ?>
                    <small class="text-danger"><?= htmlspecialchars($errors['profile_image']) ?></small>
                <?php else: ?>
                    <small class="text-muted">JPG, JPEG, PNG (max 2MB) — Optional</small>
                <?php endif; ?>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Address</label>
                <textarea name="address" class="form-control" rows="3" placeholder="Optional"><?= htmlspecialchars($old_data['address'] ?? '') ?></textarea>
            </div>

            <button type="submit" class="btn-login mt-2">
                <i class="bi bi-check-circle me-2"></i>Register
            </button>

            <div class="text-center mt-3">
                <p class="text-muted mb-0">Already have an account?
                    <a href="<?= BASE_URL ?>/login.php?role=student" class="text-primary text-decoration-none fw-semibold">Login here</a>
                </p>
            </div>
        </form>
    </div>
</div>
<?php require_once '../includes/footer.php'; ?>
