<?php
// student/clear_password_notice.php
// Called via AJAX when the student dismisses the "password changed by admin" banner.
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/auth_check.php';
requireStudent();

$id = (int)$_SESSION['student_id'];

$stmt = $conn->prepare("UPDATE students SET password_changed_by_admin = 0 WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$stmt->close();

header('Content-Type: application/json');
echo json_encode(['success' => true]);
exit();
?>
