<?php
session_start();
include __DIR__ . '/../config/db.php';

// Verify teacher role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: " . BASE_URL . "pages/auth/login.php");
    exit();
}

$teacher_id = (int) $_SESSION['user_id'];
$submission_id = (int) ($_GET['submission_id'] ?? $_POST['submission_id'] ?? 0);
$return_url = $_GET['return_url'] ?? $_POST['return_url'] ?? '';

if ($submission_id <= 0) {
    header("Location: " . BASE_URL . "pages/teacher/dashboard.php");
    exit();
}

// Fetch submission details ensuring teacher owns the course
$stmt = $conn->prepare("
    SELECT s.id, s.submission_file, s.activity_id, a.course_id
    FROM activity_submissions s
    JOIN activities a ON s.activity_id = a.id
    JOIN courses c ON a.course_id = c.id
    WHERE s.id = ? AND c.teacher_id = ?
");
$stmt->bind_param("ii", $submission_id, $teacher_id);
$stmt->execute();
$submission = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$submission) {
    die("Submission not found or access denied.");
}

// If there's an uploaded file, delete it from disk
if (!empty($submission['submission_file'])) {
    $filePath = __DIR__ . '/../' . ltrim($submission['submission_file'], '/');
    if (file_exists($filePath) && is_file($filePath)) {
        @unlink($filePath);
    }
}

// Delete submission record
$delStmt = $conn->prepare("DELETE FROM activity_submissions WHERE id = ?");
$delStmt->bind_param("i", $submission_id);
$delStmt->execute();
$delStmt->close();

// Redirect back with notification
$redirect = $return_url ? urldecode($return_url) : BASE_URL . "pages/teacher/view_submissions.php?activity_id=" . $submission['activity_id'] . "&course_id=" . $submission['course_id'];

// Append success message parameter to redirect URL if possible
$delimiter = (strpos($redirect, '?') !== false) ? '&' : '?';
header("Location: " . $redirect . $delimiter . "msg=" . urlencode("Submission removed successfully. Student can now resubmit."));
exit();
