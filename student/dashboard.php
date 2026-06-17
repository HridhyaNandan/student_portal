<?php
// student/dashboard.php
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/auth_check.php';
requireStudent();

// Fetch current student's data
$id   = (int)$_SESSION['student_id'];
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

// ── Fetch announcements: public (all students) + targeted to this student ─
$annStmt = $conn->prepare(
    "SELECT * FROM announcements
     WHERE target_student_id IS NULL OR target_student_id = ?
     ORDER BY created_at DESC LIMIT 10"
);
$annStmt->bind_param("i", $id);
$annStmt->execute();
$announcements = $annStmt->get_result();
$annStmt->close();

$pageTitle = "Student Dashboard";
require_once '../includes/header.php';
?>

<!-- Student Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark" style="background: linear-gradient(135deg,#1a1f36,#2d3561);">
    <div class="container-fluid px-4">
        <a class="navbar-brand fw-bold" href="dashboard.php">
            <i class="bi bi-mortarboard-fill me-2"></i>Student Portal
        </a>
        <div class="d-flex align-items-center gap-3">
            <span class="text-white-50"><i class="bi bi-person-circle me-1"></i><?= htmlspecialchars($student['full_name']) ?></span>
            <a href="profile.php" class="btn btn-outline-light btn-sm">Profile</a>
            <a href="<?= BASE_URL ?>/logout.php" class="btn btn-danger btn-sm">Logout</a>
        </div>
    </div>
</nav>

<div class="container py-4">
    <!-- Admin Password Change Notice -->
    <?php if ((int)$student['password_changed_by_admin'] === 1): ?>
    <div class="alert alert-warning d-flex justify-content-between align-items-center" id="pwNotice">
        <div>
            <i class="bi bi-shield-exclamation me-2"></i>
            <strong>Your password was changed by the admin</strong>
            <?php if ($student['password_changed_at']): ?>
                on <?= date('d M Y, h:i A', strtotime($student['password_changed_at'])) ?>.
            <?php endif; ?>
            If you did not expect this, please contact the admin.
        </div>
        <button class="btn btn-sm btn-outline-dark" onclick="dismissPwNotice()">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>
    <?php endif; ?>

    <!-- Announcements -->
    <?php if ($announcements->num_rows > 0): ?>
    <div class="card mb-4">
        <div class="card-header d-flex align-items-center gap-2">
            <i class="bi bi-megaphone-fill text-primary"></i>
            <span>Announcements</span>
        </div>
        <div class="card-body p-0" style="max-height:280px;overflow-y:auto;">
            <?php while ($a = $announcements->fetch_assoc()): ?>
            <div class="p-3 border-bottom">
                <div class="d-flex align-items-center gap-2 mb-1">
                    <h6 class="mb-0 fw-bold"><?= htmlspecialchars($a['title']) ?></h6>
                    <?php if ($a['target_student_id']): ?>
                        <span class="badge bg-warning text-dark"><i class="bi bi-person me-1"></i>For You</span>
                    <?php else: ?>
                        <span class="badge bg-success"><i class="bi bi-people me-1"></i>Announcement</span>
                    <?php endif; ?>
                </div>
                <p class="text-muted mb-1 small"><?= nl2br(htmlspecialchars($a['message'])) ?></p>
                <small class="text-muted"><?= date('d M Y, h:i A', strtotime($a['created_at'])) ?></small>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Welcome Banner -->
    <div class="card mb-4" style="background:linear-gradient(135deg,#667eea,#764ba2);border:none;border-radius:16px;">
        <div class="card-body p-4 d-flex align-items-center gap-4">
            <img src="<?= UPLOAD_URL . htmlspecialchars($student['profile_image'] ?? 'default.png') ?>"
                 class="profile-img-lg border-white"
                 onerror="this.src='<?= BASE_URL ?>/assets/img/default.png'">
            <div class="text-white">
                <h3 class="mb-1 fw-bold">Welcome, <?= htmlspecialchars($student['full_name']) ?>! 👋</h3>
                <p class="mb-1 opacity-75"><?= htmlspecialchars($student['email']) ?></p>
                <span class="badge bg-white text-primary px-3 py-1"><?= htmlspecialchars($student['course']) ?></span>
            </div>
        </div>
    </div>

    <!-- Profile Details -->
    <div class="row g-4">
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header"><i class="bi bi-person-lines-fill me-2"></i>Personal Info</div>
                <div class="card-body">
                    <table class="table table-borderless mb-0">
                        <tr>
                            <td class="text-muted fw-semibold" style="width:140px;">Full Name</td>
                            <td><?= htmlspecialchars($student['full_name']) ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted fw-semibold">Gender</td>
                            <td><?= htmlspecialchars($student['gender'] ?: 'N/A') ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted fw-semibold">Date of Birth</td>
                            <td><?= $student['dob'] ? date('d M Y', strtotime($student['dob'])) : 'N/A' ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted fw-semibold">Status</td>
                            <td><span class="badge <?= $student['status'] === 'Active' ? 'badge-active' : 'badge-inactive' ?> px-2 py-1 rounded-pill"><?= $student['status'] ?></span></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header"><i class="bi bi-book me-2"></i>Academic & Contact</div>
                <div class="card-body">
                    <table class="table table-borderless mb-0">
                        <tr>
                            <td class="text-muted fw-semibold" style="width:140px;">Course</td>
                            <td><?= htmlspecialchars($student['course'] ?: 'N/A') ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted fw-semibold">Email</td>
                            <td><?= htmlspecialchars($student['email']) ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted fw-semibold">Phone</td>
                            <td><?= htmlspecialchars($student['phone'] ?: 'N/A') ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted fw-semibold">Address</td>
                            <td><?= htmlspecialchars($student['address'] ?: 'N/A') ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="text-center mt-4">
        <a href="profile.php" class="btn btn-primary px-4">
            <i class="bi bi-pencil-square me-2"></i>Edit My Profile
        </a>
    </div>
</div>

<script>
function dismissPwNotice() {
    fetch('clear_password_notice.php')
        .then(() => {
            const el = document.getElementById('pwNotice');
            if (el) el.remove();
        });
}
</script>
<?php require_once '../includes/footer.php'; ?>
