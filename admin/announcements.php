<?php
// admin/announcements.php — Create & manage announcements (public or per-student)
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/auth_check.php';
requireAdmin();

$errors  = [];
$success = $_SESSION['success'] ?? '';
unset($_SESSION['success']);

// ── Create new announcement ─────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create') {
    $title       = trim($_POST['title'] ?? '');
    $message     = trim($_POST['message'] ?? '');
    $audience    = trim($_POST['audience'] ?? 'all'); // 'all' or 'specific'
    $studentId   = (int)($_POST['student_id'] ?? 0);

    if (empty($title))   $errors[] = "Title is required.";
    if (empty($message)) $errors[] = "Message is required.";
    if ($audience === 'specific' && $studentId <= 0) {
        $errors[] = "Please select a student for a targeted announcement.";
    }

    if (empty($errors)) {
        $targetId = ($audience === 'specific') ? $studentId : null;
        $createdBy = $_SESSION['admin_name'] ?? 'admin';

        $stmt = $conn->prepare("INSERT INTO announcements (title, message, target_student_id, created_by) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssis", $title, $message, $targetId, $createdBy);
        $stmt->execute();
        $stmt->close();

        $_SESSION['success'] = $targetId
            ? "Announcement sent to the selected student."
            : "Public announcement posted for all students.";
        header("Location: announcements.php");
        exit();
    }
}

// ── Delete announcement ──────────────────────────────────────
if (isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM announcements WHERE id = ?");
    $stmt->bind_param("i", $delId);
    $stmt->execute();
    $stmt->close();
    $_SESSION['success'] = "Announcement deleted.";
    header("Location: announcements.php");
    exit();
}

// ── Fetch all announcements with target student name (if any) ─
$announcements = $conn->query(
    "SELECT a.*, s.full_name AS student_name
     FROM announcements a
     LEFT JOIN students s ON a.target_student_id = s.id
     ORDER BY a.created_at DESC"
);

// ── Fetch students for the dropdown ─────────────────────────
$students = $conn->query("SELECT id, full_name, email FROM students ORDER BY full_name ASC");

$pageTitle = "Announcements";
require_once '../includes/header.php';
require_once '../includes/admin_sidebar.php';
?>
<div class="main-content">
    <div class="topbar">
        <h1 class="page-heading"><i class="bi bi-megaphone me-2"></i>Announcements</h1>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Create form -->
        <div class="col-lg-5">
            <div class="card">
                <div class="card-header"><i class="bi bi-plus-circle me-2"></i>New Announcement</div>
                <div class="card-body p-4">
                    <form method="POST">
                        <input type="hidden" name="action" value="create">

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control" placeholder="e.g. Exam Schedule Update" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Message <span class="text-danger">*</span></label>
                            <textarea name="message" class="form-control" rows="4" placeholder="Write the announcement..." required></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Audience</label>
                            <div class="d-flex gap-3">
                                <div class="form-check">
                                    <input class="form-check-input audience-radio" type="radio" name="audience" id="audAll" value="all" checked>
                                    <label class="form-check-label" for="audAll">All Students (Public)</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input audience-radio" type="radio" name="audience" id="audOne" value="specific">
                                    <label class="form-check-label" for="audOne">Specific Student</label>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3" id="studentSelectWrap" style="display:none;">
                            <label class="form-label fw-semibold">Select Student</label>
                            <select name="student_id" class="form-select">
                                <option value="">-- Select a student --</option>
                                <?php while ($st = $students->fetch_assoc()): ?>
                                <option value="<?= $st['id'] ?>"><?= htmlspecialchars($st['full_name']) ?> (<?= htmlspecialchars($st['email']) ?>)</option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-send me-2"></i>Post Announcement
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- List of announcements -->
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header"><i class="bi bi-list-ul me-2"></i>All Announcements</div>
                <div class="card-body p-0">
                    <div style="max-height:560px;overflow-y:auto;">
                    <?php if ($announcements->num_rows > 0): ?>
                        <?php while ($a = $announcements->fetch_assoc()): ?>
                        <div class="p-3 border-bottom">
                            <div class="d-flex justify-content-between align-items-start">
                                <div class="flex-grow-1">
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <h6 class="mb-0 fw-bold"><?= htmlspecialchars($a['title']) ?></h6>
                                        <?php if ($a['target_student_id']): ?>
                                            <span class="badge bg-warning text-dark">
                                                <i class="bi bi-person me-1"></i><?= htmlspecialchars($a['student_name'] ?? 'Unknown') ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-success">
                                                <i class="bi bi-people me-1"></i>All Students
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <p class="text-muted mb-1 small"><?= nl2br(htmlspecialchars($a['message'])) ?></p>
                                    <small class="text-muted"><?= date('d M Y, h:i A', strtotime($a['created_at'])) ?></small>
                                </div>
                                <button onclick="confirmDelete('announcements.php?delete=<?= $a['id'] ?>')"
                                        class="btn btn-sm btn-outline-danger" title="Delete">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="text-center text-muted py-4 mb-0">No announcements yet.</p>
                    <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.querySelectorAll('.audience-radio').forEach(radio => {
    radio.addEventListener('change', function () {
        document.getElementById('studentSelectWrap').style.display =
            document.getElementById('audOne').checked ? 'block' : 'none';
    });
});
</script>
<?php require_once '../includes/footer.php'; ?>
