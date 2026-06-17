<?php
// admin/delete_student.php
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/auth_check.php';
requireAdmin();

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    header("Location: students.php");
    exit();
}

// Fetch the student to get their image file name
$stmt = $conn->prepare("SELECT profile_image FROM students WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result  = $stmt->get_result();
$student = $result->fetch_assoc();
$stmt->close();

if (!$student) {
    $_SESSION['error'] = "Student not found.";
    header("Location: students.php");
    exit();
}

// Delete profile image from uploads folder (if not default)
if ($student['profile_image'] !== 'default.png') {
    $imagePath = UPLOAD_DIR . $student['profile_image'];
    if (file_exists($imagePath)) {
        unlink($imagePath);
    }
}

// Delete database record
$stmt = $conn->prepare("DELETE FROM students WHERE id = ?");
$stmt->bind_param("i", $id);
if ($stmt->execute()) {
    $_SESSION['success'] = "Student deleted successfully.";
} else {
    $_SESSION['error'] = "Failed to delete student.";
}
$stmt->close();

header("Location: students.php");
exit();
?>
