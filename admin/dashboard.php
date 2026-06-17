<?php
// admin/dashboard.php
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/auth_check.php';
requireAdmin();

// ── Statistics ──────────────────────────────────
$total    = $conn->query("SELECT COUNT(*) AS c FROM students")->fetch_assoc()['c'];
$active   = $conn->query("SELECT COUNT(*) AS c FROM students WHERE status='Active'")->fetch_assoc()['c'];
$inactive = $conn->query("SELECT COUNT(*) AS c FROM students WHERE status='Inactive'")->fetch_assoc()['c'];

// ── Latest 5 students ───────────────────────────
$latest = $conn->query("SELECT * FROM students ORDER BY created_at DESC LIMIT 5");

$pageTitle = "Admin Dashboard";
require_once '../includes/header.php';
require_once '../includes/admin_sidebar.php';
?>
<div class="main-content">
    <!-- Topbar -->
    <div class="topbar">
        <h1 class="page-heading"><i class="bi bi-grid me-2"></i>Dashboard</h1>
        <span class="text-muted">Welcome, <strong><?= htmlspecialchars($_SESSION['admin_name']) ?></strong> 👋</span>
    </div>

    <!-- Stat Cards -->
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="stat-card total">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-number"><?= $total ?></div>
                        <div class="stat-label">Total Students</div>
                    </div>
                    <div class="stat-icon"><i class="bi bi-people-fill"></i></div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card active">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-number"><?= $active ?></div>
                        <div class="stat-label">Active Students</div>
                    </div>
                    <div class="stat-icon"><i class="bi bi-person-check-fill"></i></div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card inactive">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-number"><?= $inactive ?></div>
                        <div class="stat-label">Inactive Students</div>
                    </div>
                    <div class="stat-icon"><i class="bi bi-person-x-fill"></i></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Latest Students Table -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="bi bi-clock-history me-2"></i>Latest Registrations</span>
            <a href="<?= BASE_URL ?>/admin/students.php" class="btn btn-sm btn-primary">
                View All <i class="bi bi-arrow-right"></i>
            </a>
        </div>
        <div class="card-body p-0">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Photo</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Course</th>
                        <th>Status</th>
                        <th>Joined</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($latest->num_rows > 0):
                    $i = 1;
                    while ($s = $latest->fetch_assoc()): ?>
                    <tr>
                        <td><?= $i++ ?></td>
                        <td>
                            <img src="<?= UPLOAD_URL . htmlspecialchars($s['profile_image'] ?? 'default.png') ?>"
                                 class="student-thumb"
                                 onerror="this.src='<?= BASE_URL ?>/assets/img/default.png'">
                        </td>
                        <td class="fw-semibold"><?= htmlspecialchars($s['full_name']) ?></td>
                        <td><?= htmlspecialchars($s['email']) ?></td>
                        <td><?= htmlspecialchars($s['course']) ?></td>
                        <td>
                            <span class="badge <?= $s['status'] === 'Active' ? 'badge-active' : 'badge-inactive' ?> px-2 py-1 rounded-pill">
                                <?= $s['status'] ?>
                            </span>
                        </td>
                        <td class="text-muted small"><?= date('d M Y', strtotime($s['created_at'])) ?></td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">No students found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require_once '../includes/footer.php'; ?>
