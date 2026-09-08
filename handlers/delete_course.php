<?php
session_start();
include __DIR__ . '/../config/db.php';

// Check teacher logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: " . BASE_URL . "pages/auth/login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$course_id = $_GET['course_id'] ?? null;

if (!$course_id) {
    header("Location: " . BASE_URL . "pages/teacher/dashboard.php");
    exit();
}

// Verify teacher owns the course
$stmt = $conn->prepare("SELECT id FROM courses WHERE id = ? AND teacher_id = ?");
$stmt->bind_param("ii", $course_id, $teacher_id);
$stmt->execute();
$course = $stmt->get_result()->fetch_assoc();

if (!$course) {
    die("Course not found or access denied.");
}

// Delete all course-related data
$conn->begin_transaction();

try {
    // Delete lecture files from disk
    $stmt = $conn->prepare("SELECT content FROM lectures WHERE course_id = ? AND content LIKE 'uploads/%'");
    $stmt->bind_param("i", $course_id);
    $stmt->execute();
    $lectures = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    foreach ($lectures as $lecture) {
        $file = $lecture['content'];
        if (file_exists($file)) {
            unlink($file);
        }
    }

    // 1. Delete activity_feedback and activity_submissions
    $stmt = $conn->prepare("DELETE FROM activity_feedback WHERE activity_id IN (SELECT id FROM activities WHERE course_id = ?)");
    $stmt->bind_param("i", $course_id);
    $stmt->execute();

    $stmt = $conn->prepare("DELETE FROM activity_submissions WHERE activity_id IN (SELECT id FROM activities WHERE course_id = ?)");
    $stmt->bind_param("i", $course_id);
    $stmt->execute();

    // 2. Delete quiz_attempts, quiz_choices, quiz_questions
    $stmt = $conn->prepare("DELETE FROM quiz_attempts WHERE quiz_id IN (SELECT id FROM quizzes WHERE course_id = ?)");
    $stmt->bind_param("i", $course_id);
    $stmt->execute();

    $stmt = $conn->prepare("DELETE FROM quiz_choices WHERE question_id IN (SELECT q.id FROM quiz_questions q JOIN quizzes qz ON qz.id = q.quiz_id WHERE qz.course_id = ?)");
    $stmt->bind_param("i", $course_id);
    $stmt->execute();

    $stmt = $conn->prepare("DELETE FROM quiz_questions WHERE quiz_id IN (SELECT id FROM quizzes WHERE course_id = ?)");
    $stmt->bind_param("i", $course_id);
    $stmt->execute();

    // 3. Delete lecture_feedback
    $stmt = $conn->prepare("DELETE FROM lecture_feedback WHERE course_id = ?");
    $stmt->bind_param("i", $course_id);
    $stmt->execute();

    // 4. Delete leave_requests
    $stmt = $conn->prepare("DELETE FROM leave_requests WHERE course_id = ?");
    $stmt->bind_param("i", $course_id);
    $stmt->execute();

    // Delete lectures
    $stmt = $conn->prepare("DELETE FROM lectures WHERE course_id = ?");
    $stmt->bind_param("i", $course_id);
    $stmt->execute();

    // Delete activities
    $stmt = $conn->prepare("DELETE FROM activities WHERE course_id = ?");
    $stmt->bind_param("i", $course_id);
    $stmt->execute();

    // Delete quizzes
    $stmt = $conn->prepare("DELETE FROM quizzes WHERE course_id = ?");
    $stmt->bind_param("i", $course_id);
    $stmt->execute();

    // Delete enrollments
    $stmt = $conn->prepare("DELETE FROM enrollments WHERE course_id = ?");
    $stmt->bind_param("i", $course_id);
    $stmt->execute();

    // Delete course
    $stmt = $conn->prepare("DELETE FROM courses WHERE id = ? AND teacher_id = ?");
    $stmt->bind_param("ii", $course_id, $teacher_id);
    $stmt->execute();

    $conn->commit();

    header("Location: " . BASE_URL . "pages/teacher/dashboard.php?message=Course deleted successfully");
} catch (Exception $e) {
    $conn->rollback();
    header("Location: " . BASE_URL . "views/course_settings.php?course_id=$course_id&error=Failed to delete course: " . urlencode($e->getMessage()));
}
exit();
?>