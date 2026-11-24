<?php
session_start();
include __DIR__ . '/../config/db.php';

// Check if user is logged in and is a teacher
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: ' . BASE_URL . 'pages/auth/login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $teacher_id    = (int) $_SESSION['user_id'];
    $submission_id = (int) ($_POST['submission_id'] ?? 0);
    $grade         = isset($_POST['grade']) ? (float) $_POST['grade'] : null;
    $feedback      = trim($_POST['feedback'] ?? '');
    $return_url    = $_POST['return_url'] ?? '';

    // Basic validation
    if ($submission_id <= 0 || $grade === null || $grade < 0 || $grade > 100) {
        header("Location: " . BASE_URL . "pages/teacher/grade_activity.php?submission_id=" . $submission_id . "&error=1");
        exit();
    }

    // Verify teacher owns the course for this submission
    $course_stmt = $conn->prepare("
        SELECT a.course_id
        FROM activity_submissions s
        JOIN activities a ON s.activity_id = a.id
        JOIN courses c ON a.course_id = c.id
        WHERE s.id = ? AND c.teacher_id = ?
    ");
    $course_stmt->bind_param("ii", $submission_id, $teacher_id);
    $course_stmt->execute();
    $course = $course_stmt->get_result()->fetch_assoc();
    $course_stmt->close();

    if (!$course) {
        header("Location: " . BASE_URL . "pages/teacher/dashboard.php");
        exit();
    }

    // Update submission with grade and feedback
    $stmt = $conn->prepare("UPDATE activity_submissions SET grade = ?, feedback = ?, status = 'graded' WHERE id = ?");
    $stmt->bind_param("dsi", $grade, $feedback, $submission_id);

    if ($stmt->execute()) {
        // Redirect back to where the teacher came from, or fall back to course page
        if ($return_url) {
            $delimiter = (strpos($return_url, '?') !== false) ? '&' : '?';
            header("Location: " . urldecode($return_url) . $delimiter . "msg=" . urlencode("Grade submitted successfully!"));
        } else {
            header("Location: " . BASE_URL . "pages/teacher/course.php?id=" . $course['course_id'] . "&message=Grade submitted successfully!");
        }
    } else {
        header("Location: " . BASE_URL . "pages/teacher/grade_activity.php?submission_id=" . $submission_id . "&error=1");
    }
    exit();
}

header("Location: " . BASE_URL . "pages/teacher/dashboard.php");
exit();
