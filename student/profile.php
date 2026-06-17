<?php
// student/profile.php
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/auth_check.php';
requireStudent();

$id     = (int)$_SESSION['student_id'];
$errors  = [];
$success = '';

// Fetch current student
$stmt = $conn->prepare("SELECT * FROM students WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$student) {
    session_destroy();
    header("Location: " . BASE_URL . "/login.php?role=student");
    exit();
}

// ── Handle Form Submission ──────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Accept all editable fields
    $full_name = trim($_POST['full_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $gender    = trim($_POST['gender'] ?? '');
    $course    = trim($_POST['course'] ?? '');
    $dob       = trim($_POST['dob'] ?? '');
    $address   = trim($_POST['address'] ?? '');

    // Basic validations
    if ($full_name === '') {
        $errors[] = "Full name is required.";
    }

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "A valid email is required.";
    } else {
        // Enforce allowed domains (same as registration)
        $parts = explode('@', $email);
        $domain = strtolower(array_pop($parts));
        if (!in_array($domain, ALLOWED_EMAIL_DOMAINS)) {
            $errors[] = "Email domain not allowed.";
        } else {
            // Ensure email is unique among other students
            $check = $conn->prepare("SELECT id FROM students WHERE email = ? AND id != ? LIMIT 1");
            $check->bind_param("si", $email, $id);
            $check->execute();
            $res = $check->get_result();
            if ($res && $res->num_rows > 0) {
                $errors[] = "Email is already in use.";
            }
            $check->close();
        }
    }

    if (!empty($phone) && !preg_match('/^[0-9]{7,15}$/', $phone)) {
        $errors[] = "Phone must be 7-15 digits.";
    }

    if ($dob !== '') {
        $d = DateTime::createFromFormat('Y-m-d', $dob);
        if (!$d || $d->format('Y-m-d') !== $dob) {
            $errors[] = "Date of birth must be in YYYY-MM-DD format.";
        }
    }

    $allowedGenders = ['Male', 'Female', 'Other'];
    if ($gender !== '' && !in_array($gender, $allowedGenders, true)) {
        $errors[] = "Invalid gender selection.";
    }

    // Handle image upload (same logic)
    $profile_image = $student['profile_image'];
    if (!empty($_FILES['profile_image']['name'])) {
        $file = $_FILES['profile_image'];
        $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, ALLOWED_EXTENSIONS)) {
            $errors[] = "Only JPG, JPEG, PNG allowed.";
        } elseif ($file['size'] > MAX_FILE_SIZE) {
            $errors[] = "Image must be less than 2MB.";
        } elseif ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = "Upload error.";
        } else {
            $newName = 'student_' . time() . '.' . $ext;
            if (move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $newName)) {
                if ($student['profile_image'] !== 'default.png' && file_exists(UPLOAD_DIR . $student['profile_image'])) {
                    unlink(UPLOAD_DIR . $student['profile_image']);
                }
                $profile_image = $newName;
            } else {
                $errors[] = "Failed to save image.";
            }
        }
    }

    if (empty($errors)) {
        $stmt = $conn->prepare("UPDATE students SET full_name=?, email=?, phone=?, gender=?, course=?, dob=?, address=?, profile_image=? WHERE id=?");
        $stmt->bind_param("ssssssssi", $full_name, $email, $phone, $gender, $course, $dob, $address, $profile_image, $id);
        if ($stmt->execute()) {
            $success = "Profile updated successfully!";
            // Refresh student data in the page
            $student['full_name']    = $full_name;
            $student['email']        = $email;
            $student['phone']        = $phone;
            $student['gender']       = $gender;
            $student['course']       = $course;
            $student['dob']          = $dob;
            $student['address']      = $address;
            $student['profile_image']= $profile_image;
        } else {
            $errors[] = "Update failed.";
        }
        $stmt->close();
    }
}

$pageTitle = "My Profile";
require_once '../includes/header.php';
?>

<nav class="navbar navbar-expand-lg navbar-dark" style="background: linear-gradient(135deg,#1a1f36,#2d3561);">
    <div class="container-fluid px-4">
        <a class="navbar-brand fw-bold" href="dashboard.php">
            <i class="bi bi-mortarboard-fill me-2"></i>Student Portal
        </a>
        <div class="d-flex align-items-center gap-3">
            <a href="dashboard.php" class="btn btn-outline-light btn-sm">Dashboard</a>
            <a href="<?= BASE_URL ?>/logout.php" class="btn btn-danger btn-sm">Logout</a>
        </div>
    </div>
</nav>

<div class="container py-4" style="max-width:680px;">
    <div class="d-flex align-items-center mb-4 gap-3">
        <img src="<?= UPLOAD_URL . htmlspecialchars($student['profile_image']) ?>"
             class="profile-img-lg"
             onerror="this.src='<?= BASE_URL ?>/assets/img/default.png'"
             id="imagePreview">
        <div>
            <h4 class="mb-0 fw-bold"><?= htmlspecialchars($student['full_name']) ?></h4>
            <p class="text-muted mb-0"><?= htmlspecialchars($student['email']) ?></p>
            <span class="badge badge-active px-2 py-1 rounded-pill"><?= htmlspecialchars($student['course']) ?></span>
        </div>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success"><i class="bi bi-check-circle me-2"></i><?= $success ?></div>
    <?php endif; ?>
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header"><i class="bi bi-pencil-square me-2"></i>Edit Profile</div>
        <div class="card-body p-4">
            <!-- Editable fields -->
            <form method="POST" enctype="multipart/form-data">
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Full Name</label>
                        <input type="text" name="full_name" class="form-control"
                               value="<?= htmlspecialchars($student['full_name']) ?>"
                               placeholder="Your full name">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Email</label>
                        <input type="email" name="email" class="form-control"
                               value="<?= htmlspecialchars($student['email']) ?>"
                               placeholder="you@example.com">
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Phone Number</label>
                        <input type="text" name="phone" class="form-control"
                               value="<?= htmlspecialchars($student['phone']) ?>"
                               placeholder="Your phone number">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Gender</label>
                        <select name="gender" class="form-select">
                            <option value="">Choose...</option>
                            <option value="Male" <?= ($student['gender'] === 'Male') ? 'selected' : '' ?>>Male</option>
                            <option value="Female" <?= ($student['gender'] === 'Female') ? 'selected' : '' ?>>Female</option>
                            <option value="Other" <?= ($student['gender'] === 'Other') ? 'selected' : '' ?>>Other</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Course</label>
                        <input type="text" name="course" class="form-control"
                               value="<?= htmlspecialchars($student['course']) ?>"
                               placeholder="Your course">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Date of Birth</label>
                        <input type="date" name="dob" class="form-control"
                               value="<?= htmlspecialchars($student['dob']) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Profile Image</label>
                        <input type="file" name="profile_image" id="profile_image"
                               class="form-control" accept=".jpg,.jpeg,.png">
                        <small class="text-muted">JPG/PNG, max 2MB</small>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Address</label>
                        <textarea name="address" class="form-control" rows="3"><?= htmlspecialchars($student['address']) ?></textarea>
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="bi bi-save me-2"></i>Save Changes
                    </button>
                    <a href="dashboard.php" class="btn btn-outline-secondary ms-2">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('profile_image').addEventListener('change', function () {
    const preview = document.getElementById('imagePreview');
    const file = this.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = e => { preview.src = e.target.result; };
        reader.readAsDataURL(file);
    }
});
</script>
<?php require_once '../includes/footer.php'; ?>
