<?php
// admin/add_student.php
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/auth_check.php';
requireAdmin();

$errors  = [];
$success = '';

// ── Handle Form Submission ──────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 1. Collect & sanitize inputs
    $full_name = trim($_POST['full_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $password  = trim($_POST['password'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $gender    = trim($_POST['gender'] ?? '');
    $course    = trim($_POST['course'] ?? '');
    $dob       = trim($_POST['dob'] ?? '');
    $address   = trim($_POST['address'] ?? '');
    $status    = trim($_POST['status'] ?? 'Active');

    // 2. Backend Validation
    if (empty($full_name))          $errors[] = "Full name is required.";
    if (empty($email))              $errors[] = "Email is required.";
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email format.";
    if (empty($password))           $errors[] = "Password is required.";
    elseif (strlen($password) < 6)  $errors[] = "Password must be at least 6 characters.";
    if (empty($phone))              $errors[] = "Phone is required.";
    elseif (!preg_match('/^[0-9]{7,15}$/', $phone)) $errors[] = "Phone must be 7-15 digits.";
    if (empty($course))             $errors[] = "Course is required.";

    // 3. Duplicate email check
    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT id FROM students WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) $errors[] = "Email already exists.";
        $stmt->close();
    }

    // 4. Handle file upload
    $profile_image = 'default.png';
    if (!empty($_FILES['profile_image']['name'])) {
        $file     = $_FILES['profile_image'];
        $ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed  = ALLOWED_EXTENSIONS;

        if (!in_array($ext, $allowed)) {
            $errors[] = "Only JPG, JPEG, PNG images are allowed.";
        } elseif ($file['size'] > MAX_FILE_SIZE) {
            $errors[] = "Image must be less than 2MB.";
        } elseif ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = "File upload error.";
        } else {
            // Rename: student_timestamp.ext
            $profile_image = 'student_' . time() . '.' . $ext;
            $destination   = UPLOAD_DIR . $profile_image;
            if (!move_uploaded_file($file['tmp_name'], $destination)) {
                $errors[] = "Failed to save uploaded file.";
                $profile_image = 'default.png';
            }
        }
    }

    // 5. Insert into database
    if (empty($errors)) {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt   = $conn->prepare(
            "INSERT INTO students (full_name, email, password, phone, gender, course, dob, profile_image, address, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("ssssssssss",
            $full_name, $email, $hashed, $phone,
            $gender, $course, $dob, $profile_image, $address, $status
        );

        if ($stmt->execute()) {
            $_SESSION['success'] = "Student '{$full_name}' added successfully.";
            header("Location: students.php");
            exit();
        } else {
            $errors[] = "Database error: " . $conn->error;
        }
        $stmt->close();
    }
}

$pageTitle = "Add Student";
require_once '../includes/header.php';
require_once '../includes/admin_sidebar.php';
?>
<div class="main-content">
    <div class="topbar">
        <h1 class="page-heading"><i class="bi bi-person-plus me-2"></i>Add New Student</h1>
        <a href="students.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Back
        </a>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header">Student Information</div>
        <div class="card-body p-4">
            <form method="POST" enctype="multipart/form-data" id="addStudentForm">

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="full_name" class="form-control"
                               value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>"
                               placeholder="e.g. John Doe" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Email Address <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-control"
                               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                               placeholder="e.g. john@email.com" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Password <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control"
                               placeholder="Min. 6 characters" minlength="6" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Phone Number <span class="text-danger">*</span></label>
                        <input type="text" name="phone" class="form-control"
                               value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>"
                               placeholder="e.g. 9876543210" pattern="[0-9]{7,15}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Gender</label>
                        <select name="gender" class="form-select">
                            <option value="">-- Select Gender --</option>
                            <option value="Male"   <?= ($_POST['gender'] ?? '') === 'Male'   ? 'selected' : '' ?>>Male</option>
                            <option value="Female" <?= ($_POST['gender'] ?? '') === 'Female' ? 'selected' : '' ?>>Female</option>
                            <option value="Other"  <?= ($_POST['gender'] ?? '') === 'Other'  ? 'selected' : '' ?>>Other</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Course <span class="text-danger">*</span></label>
                        <select name="course" class="form-select" required>
                            <option value="">-- Select Course --</option>
                            <?php
                            $courses = ['B.Tech','M.Tech','BCA','MCA','B.Sc','M.Sc','B.Com','MBA','BBA','Diploma'];
                            foreach ($courses as $c) {
                                $sel = ($_POST['course'] ?? '') === $c ? 'selected' : '';
                                echo "<option value='$c' $sel>$c</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Date of Birth</label>
                        <input type="date" name="dob" class="form-control"
                               value="<?= htmlspecialchars($_POST['dob'] ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Status</label>
                        <select name="status" class="form-select">
                            <option value="Active"   <?= ($_POST['status'] ?? 'Active') === 'Active'   ? 'selected' : '' ?>>Active</option>
                            <option value="Inactive" <?= ($_POST['status'] ?? '') === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Profile Image</label>
                        <input type="file" name="profile_image" id="profile_image"
                               class="form-control" accept=".jpg,.jpeg,.png">
                        <small class="text-muted">Allowed: JPG, JPEG, PNG (Max 2MB)</small>
                        <div class="mt-2">
                            <img id="imagePreview" src="#" alt="Preview"
                                 class="student-thumb" style="display:none;"
                                 onerror="this.style.display='none'">
                        </div>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Address</label>
                        <textarea name="address" class="form-control" rows="3"
                                  placeholder="Enter full address"><?= htmlspecialchars($_POST['address'] ?? '') ?></textarea>
                    </div>
                </div>

                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="bi bi-save me-2"></i>Add Student
                    </button>
                    <a href="students.php" class="btn btn-outline-secondary px-4">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Show image preview on file select
document.getElementById('profile_image').addEventListener('change', function () {
    const preview = document.getElementById('imagePreview');
    const file = this.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = e => { preview.src = e.target.result; preview.style.display = 'block'; };
        reader.readAsDataURL(file);
    }
});
</script>
<?php require_once '../includes/footer.php'; ?>
