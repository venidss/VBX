<?php
include __DIR__ . '/../config/db.php';
session_start();

// Check if user is logged in and is a teacher
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: ' . BASE_URL . 'pages/auth/login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submission_id = $_POST['submission_id'];
    $grade = $_POST['grade'];
    $feedback = $_POST['feedback'];

    // Get course_id for redirection
    $course_stmt = $conn->prepare("
        SELECT a.course_id 
        FROM activity_submissions s
        JOIN activities a ON s.activity_id = a.id
        WHERE s.id = ?
    ");
    $course_stmt->bind_param("i", $submission_id);
    $course_stmt->execute();
    $course_result = $course_stmt->get_result();
    $course = $course_result->fetch_assoc();
    $course_id = $course['course_id'];

    // Update submission with grade and feedback
    $stmt = $conn->prepare("UPDATE activity_submissions SET grade = ?, feedback = ?, status = 'graded' WHERE id = ?");
    $stmt->bind_param("dsi", $grade, $feedback, $submission_id);

    if ($stmt->execute()) {
        header("Location: " . BASE_URL . "pages/teacher/course.php?id=" . $course_id . "&message=Grade submitted successfully!");
    } else {
        header("Location: " . BASE_URL . "pages/teacher/grade_activity.php?submission_id=" . $submission_id . "&error=1");
    }
    exit();
}

header("Location: " . BASE_URL . "pages/teacher/dashboard.php");
exit();
