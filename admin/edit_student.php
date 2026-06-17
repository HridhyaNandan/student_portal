<?php
// admin/edit_student.php
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/auth_check.php';
require_once '../includes/helpers.php';
requireAdmin();

$errors  = [];

// ── Fetch existing student data ─────────────────
$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header("Location: students.php");
    exit();
}

$stmt = $conn->prepare("SELECT * FROM students WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$student) {
    $_SESSION['error'] = "Student not found.";
    header("Location: students.php");
    exit();
}

// ── Handle Form Submission ──────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $full_name = trim($_POST['full_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $gender    = trim($_POST['gender'] ?? '');
    $course    = trim($_POST['course'] ?? '');
    $dob       = trim($_POST['dob'] ?? '');
    $address   = trim($_POST['address'] ?? '');
    $status    = trim($_POST['status'] ?? 'Active');
    $new_password = trim($_POST['new_password'] ?? '');

    // Validation
    if (empty($full_name))         $errors[] = "Full name is required.";
    if (empty($email))             $errors[] = "Email is required.";
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email format.";
    if (!empty($phone) && !preg_match('/^[0-9]{7,15}$/', $phone)) $errors[] = "Phone must be 7-15 digits.";
    if (!empty($new_password) && strlen($new_password) < 6) $errors[] = "New password must be at least 6 characters.";

    // Duplicate email (excluding current student)
    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT id FROM students WHERE email = ? AND id != ?");
        $stmt->bind_param("si", $email, $id);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) $errors[] = "Email already used by another student.";
        $stmt->close();
    }

    // File upload
    $profile_image = $student['profile_image']; // Keep old image by default
    if (!empty($_FILES['profile_image']['name'])) {
        $file    = $_FILES['profile_image'];
        $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, ALLOWED_EXTENSIONS)) {
            $errors[] = "Only JPG, JPEG, PNG allowed.";
        } elseif ($file['size'] > MAX_FILE_SIZE) {
            $errors[] = "Image must be less than 2MB.";
        } elseif ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = "File upload error.";
        } else {
            $newName = 'student_' . time() . '.' . $ext;
            if (move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $newName)) {
                // Delete old image if not default
                if ($student['profile_image'] !== 'default.png' && file_exists(UPLOAD_DIR . $student['profile_image'])) {
                    unlink(UPLOAD_DIR . $student['profile_image']);
                }
                $profile_image = $newName;
            } else {
                $errors[] = "Failed to save image.";
            }
        }
    }

    // Update database
    if (empty($errors)) {
        $adminChangedPassword = !empty($new_password);

        if ($adminChangedPassword) {
            $hashed = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare(
                "UPDATE students SET full_name=?, email=?, password=?, phone=?, gender=?, course=?, dob=?, profile_image=?, address=?, status=?,
                 password_changed_by_admin=1, password_changed_at=NOW() WHERE id=?"
            );
            $stmt->bind_param("ssssssssssi", $full_name, $email, $hashed, $phone, $gender, $course, $dob, $profile_image, $address, $status, $id);
        } else {
            $stmt = $conn->prepare(
                "UPDATE students SET full_name=?, email=?, phone=?, gender=?, course=?, dob=?, profile_image=?, address=?, status=? WHERE id=?"
            );
            $stmt->bind_param("sssssssssi", $full_name, $email, $phone, $gender, $course, $dob, $profile_image, $address, $status, $id);
        }

        if ($stmt->execute()) {
            $_SESSION['success'] = $adminChangedPassword
                ? "Student updated successfully. They will see a notice that their password was changed."
                : "Student updated successfully.";
            header("Location: students.php");
            exit();
        } else {
            $errors[] = "Update failed: " . $conn->error;
        }
        $stmt->close();
    }

    // Re-populate with submitted data on error
    $student = array_merge($student, compact('full_name','email','phone','gender','course','dob','address','status'));
}

$pageTitle = "Edit Student";
require_once '../includes/header.php';
require_once '../includes/admin_sidebar.php';
?>
<div class="main-content">
    <div class="topbar">
        <h1 class="page-heading"><i class="bi bi-pencil-square me-2"></i>Edit Student</h1>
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
        <div class="card-header">Edit: <?= htmlspecialchars($student['full_name']) ?></div>
        <div class="card-body p-4">
            <form method="POST" enctype="multipart/form-data">

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="full_name" class="form-control" required
                               value="<?= htmlspecialchars($student['full_name']) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-control" required
                               value="<?= htmlspecialchars($student['email']) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">New Password <small class="text-muted">(leave blank to keep current)</small></label>
                        <input type="password" name="new_password" class="form-control" placeholder="Enter new password" minlength="6">
                        <small class="text-muted"><i class="bi bi-info-circle me-1"></i>Student will see a notice on their dashboard if you set this.</small>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Phone</label>
                        <input type="text" name="phone" class="form-control"
                               value="<?= htmlspecialchars($student['phone']) ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Gender</label>
                        <select name="gender" class="form-select">
                            <option value="">-- Select --</option>
                            <?php foreach (['Male','Female','Other'] as $g): ?>
                            <option value="<?= $g ?>" <?= $student['gender'] === $g ? 'selected' : '' ?>><?= $g ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Course</label>
                        <select name="course" class="form-select">
                            <option value="">-- Select --</option>
                            <?php
                            $courses = ['B.Tech','M.Tech','BCA','MCA','B.Sc','M.Sc','B.Com','MBA','BBA','Diploma'];
                            foreach ($courses as $c) {
                                $sel = $student['course'] === $c ? 'selected' : '';
                                echo "<option value='$c' $sel>$c</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Date of Birth</label>
                        <input type="date" name="dob" class="form-control"
                               value="<?= htmlspecialchars($student['dob']) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Status</label>
                        <select name="status" class="form-select">
                            <option value="Active"   <?= $student['status'] === 'Active'   ? 'selected' : '' ?>>Active</option>
                            <option value="Inactive" <?= $student['status'] === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Profile Image</label>
                        <div class="d-flex align-items-center gap-3 mb-2">
                            <img id="imagePreview"
                                 src="<?= UPLOAD_URL . htmlspecialchars($student['profile_image']) ?>"
                                 class="student-thumb" style="width:60px;height:60px;">
                            <input type="file" name="profile_image" id="profile_image"
                                   class="form-control" accept=".jpg,.jpeg,.png">
                        </div>
                        <small class="text-muted">Leave blank to keep current image.</small>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Address</label>
                        <textarea name="address" class="form-control" rows="3"><?= htmlspecialchars($student['address']) ?></textarea>
                    </div>
                </div>

                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-success px-4">
                        <i class="bi bi-save me-2"></i>Update Student
                    </button>
                    <a href="students.php" class="btn btn-outline-secondary px-4">Cancel</a>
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
