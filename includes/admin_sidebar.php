<!-- includes/admin_sidebar.php -->
<div class="sidebar d-flex flex-column">
    <div class="brand">
        <i class="bi bi-mortarboard-fill"></i>
        <span>Student Portal</span>
    </div>
    <nav class="mt-3 flex-grow-1">
        <a href="<?= BASE_URL ?>/admin/dashboard.php"
           class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : '' ?>">
            <i class="bi bi-grid-1x2"></i> Dashboard
        </a>
        <a href="<?= BASE_URL ?>/admin/students.php"
           class="nav-link <?= in_array(basename($_SERVER['PHP_SELF']), ['students.php','add_student.php','edit_student.php']) ? 'active' : '' ?>">
            <i class="bi bi-people"></i> All Students
        </a>
        <a href="<?= BASE_URL ?>/admin/add_student.php"
           class="nav-link">
            <i class="bi bi-person-plus"></i> Add Student
        </a>
        <a href="<?= BASE_URL ?>/admin/announcements.php"
           class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'announcements.php' ? 'active' : '' ?>">
            <i class="bi bi-megaphone"></i> Announcements
        </a>
    </nav>
    <div class="p-3 border-top border-white border-opacity-10">
        <div class="d-flex align-items-center gap-2 text-white mb-2">
            <i class="bi bi-shield-fill-check text-success"></i>
            <small><?= htmlspecialchars($_SESSION['admin_name'] ?? 'Admin') ?></small>
        </div>
        <a href="<?= BASE_URL ?>/logout.php" class="nav-link text-danger">
            <i class="bi bi-box-arrow-right"></i> Logout
        </a>
    </div>
</div>
