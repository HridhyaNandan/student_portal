<?php
// admin/students.php
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/auth_check.php';
requireAdmin();

// ── Search ──────────────────────────────────────
$search = trim($_GET['search'] ?? '');
$isAjax = isset($_GET['ajax']);

if ($search !== '') {
    $like  = "%$search%";
    $stmt  = $conn->prepare("SELECT * FROM students WHERE full_name LIKE ? OR email LIKE ? ORDER BY created_at DESC");
    $stmt->bind_param("ss", $like, $like);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
} else {
    $result = $conn->query("SELECT * FROM students ORDER BY created_at DESC");
}

// ── AJAX response: return only table rows ───────
if ($isAjax) {
    if ($result->num_rows > 0):
        $i = 1;
        while ($s = $result->fetch_assoc()):
            $imgSrc = UPLOAD_URL . htmlspecialchars($s['profile_image'] ?? 'default.png');
            echo "<tr>
                <td>{$i}</td>
                <td><img src='{$imgSrc}' class='student-thumb' onerror=\"this.src='" . BASE_URL . "/assets/img/default.png'\"></td>
                <td class='fw-semibold'>" . htmlspecialchars($s['full_name']) . "</td>
                <td>" . htmlspecialchars($s['email']) . "</td>
                <td>" . htmlspecialchars($s['phone']) . "</td>
                <td>" . htmlspecialchars($s['course']) . "</td>
                <td><span class='badge " . ($s['status'] === 'Active' ? 'badge-active' : 'badge-inactive') . " px-2 py-1 rounded-pill'>" . $s['status'] . "</span></td>
                <td>
                    <a href='edit_student.php?id={$s['id']}' class='btn btn-sm btn-warning' title='Edit'><i class='bi bi-pencil'></i></a>
                    <button onclick=\"confirmDelete('delete_student.php?id={$s['id']}')\" class='btn btn-sm btn-danger' title='Delete'><i class='bi bi-trash'></i></button>
                </td>
            </tr>";
            $i++;
        endwhile;
    else:
        echo "<tr><td colspan='8' class='text-center text-muted py-4'>No students found.</td></tr>";
    endif;
    exit();
}

// ── Session messages ────────────────────────────
$success = $_SESSION['success'] ?? '';
$error   = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);

$pageTitle = "Manage Students";
require_once '../includes/header.php';
require_once '../includes/admin_sidebar.php';
?>
<div class="main-content">
    <div class="topbar">
        <h1 class="page-heading"><i class="bi bi-people me-2"></i>All Students</h1>
        <a href="<?= BASE_URL ?>/admin/add_student.php" class="btn btn-primary">
            <i class="bi bi-person-plus me-1"></i>Add Student
        </a>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span><i class="bi bi-table me-2"></i>Students List</span>
            <div style="max-width:280px;">
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" id="searchInput" class="form-control"
                           placeholder="Search by name or email..."
                           value="<?= htmlspecialchars($search) ?>">
                </div>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Photo</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Course</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="studentTableBody">
                    <?php if ($result->num_rows > 0):
                        $i = 1;
                        while ($s = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?= $i++ ?></td>
                            <td>
                                <img src="<?= UPLOAD_URL . htmlspecialchars($s['profile_image'] ?? 'default.png') ?>"
                                     class="student-thumb"
                                     onerror="this.src='<?= BASE_URL ?>/assets/img/default.png'">
                            </td>
                            <td class="fw-semibold"><?= htmlspecialchars($s['full_name']) ?></td>
                            <td><?= htmlspecialchars($s['email']) ?></td>
                            <td><?= htmlspecialchars($s['phone']) ?></td>
                            <td><?= htmlspecialchars($s['course']) ?></td>
                            <td>
                                <span class="badge <?= $s['status'] === 'Active' ? 'badge-active' : 'badge-inactive' ?> px-2 py-1 rounded-pill">
                                    <?= $s['status'] ?>
                                </span>
                            </td>
                            <td>
                                <a href="edit_student.php?id=<?= $s['id'] ?>" class="btn btn-sm btn-warning" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <button onclick="confirmDelete('delete_student.php?id=<?= $s['id'] ?>')"
                                        class="btn btn-sm btn-danger" title="Delete">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endwhile; else: ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">No students found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php require_once '../includes/footer.php'; ?>
