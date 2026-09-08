<?php
session_start();
include __DIR__ . '/../config/db.php';

// Check teacher logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: " . BASE_URL . "pages/auth/login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$lecture_id = $_GET['id'] ?? null;

if (!$lecture_id) {
    header("Location: " . BASE_URL . "pages/teacher/dashboard.php");
    exit();
}

// Fetch lecture and verify ownership
$stmt = $conn->prepare("
    SELECT l.*, c.teacher_id, c.id as course_id 
    FROM lectures l 
    JOIN courses c ON l.course_id = c.id 
    WHERE l.id = ?
");
$stmt->bind_param("i", $lecture_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: " . BASE_URL . "pages/teacher/dashboard.php");
    exit();
}

$lecture = $result->fetch_assoc();

// Verify teacher owns the course
if ($lecture['teacher_id'] != $teacher_id) {
    header("Location: " . BASE_URL . "pages/teacher/dashboard.php");
    exit();
}

$course_id = $lecture['course_id'];

// Delete the file if it exists
if (!empty($lecture['content']) && file_exists($lecture['content'])) {
    unlink($lecture['content']);
}

// Delete the lecture from database
$delete_stmt = $conn->prepare("DELETE FROM lectures WHERE id = ?");
$delete_stmt->bind_param("i", $lecture_id);

if ($delete_stmt->execute()) {
    header("Location: " . BASE_URL . "pages/teacher/course.php?id=" . $course_id . "&message=Lecture deleted successfully");
} else {
    header("Location: " . BASE_URL . "pages/teacher/course.php?id=" . $course_id . "&message=Failed to delete lecture");
}
exit();
?>