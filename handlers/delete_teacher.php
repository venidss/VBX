<?php
session_start();
include __DIR__ . '/../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit();
}

$sessionToken = $_SESSION['admin_csrf_token'] ?? '';
$requestToken = $_POST['csrf_token'] ?? '';
if ($sessionToken === '' || !hash_equals($sessionToken, $requestToken)) {
    echo json_encode(['success' => false, 'message' => 'Your session expired. Refresh the page and try again.']);
    exit();
}

$teacher_id = intval($_POST['teacher_id'] ?? 0);
if (!$teacher_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid teacher ID.']);
    exit();
}

// Fetch teacher by ID
$check = $conn->prepare("SELECT id, fullname FROM users WHERE id=? AND role='teacher'");
$check->bind_param("i", $teacher_id);
$check->execute();
$teacher = $check->get_result()->fetch_assoc();

if (!$teacher) {
    echo json_encode(['success' => true, 'message' => 'Teacher account has been removed.']);
    exit();
}

$conn->begin_transaction();

try {
    // 1. Fetch all courses owned by teacher
    $cStmt = $conn->prepare("SELECT id FROM courses WHERE teacher_id = ?");
    $cStmt->bind_param("i", $teacher_id);
    $cStmt->execute();
    $courses = $cStmt->get_result()->fetch_all(MYSQLI_ASSOC);

    foreach ($courses as $c) {
        $course_id = $c['id'];

        // Delete lecture upload files
        $fStmt = $conn->prepare("SELECT content FROM lectures WHERE course_id = ? AND content LIKE 'uploads/%'");
        $fStmt->bind_param("i", $course_id);
        $fStmt->execute();
        $lectures = $fStmt->get_result()->fetch_all(MYSQLI_ASSOC);
        foreach ($lectures as $l) {
            $filePath = __DIR__ . '/../' . $l['content'];
            if (file_exists($filePath)) {
                @unlink($filePath);
            }
        }

        // Delete activity feedback & submissions
        $st = $conn->prepare("DELETE FROM activity_feedback WHERE activity_id IN (SELECT id FROM activities WHERE course_id = ?)");
        $st->bind_param("i", $course_id);
        $st->execute();

        $st = $conn->prepare("DELETE FROM activity_submissions WHERE activity_id IN (SELECT id FROM activities WHERE course_id = ?)");
        $st->bind_param("i", $course_id);
        $st->execute();

        // Delete quiz attempts, choices, questions
        $st = $conn->prepare("DELETE FROM quiz_attempts WHERE quiz_id IN (SELECT id FROM quizzes WHERE course_id = ?)");
        $st->bind_param("i", $course_id);
        $st->execute();

        $st = $conn->prepare("DELETE FROM quiz_choices WHERE question_id IN (SELECT q.id FROM quiz_questions q JOIN quizzes qz ON qz.id = q.quiz_id WHERE qz.course_id = ?)");
        $st->bind_param("i", $course_id);
        $st->execute();

        $st = $conn->prepare("DELETE FROM quiz_questions WHERE quiz_id IN (SELECT id FROM quizzes WHERE course_id = ?)");
        $st->bind_param("i", $course_id);
        $st->execute();

        // Delete lecture feedback, leave requests, lectures, activities, quizzes, enrollments
        $tables = ['lecture_feedback', 'leave_requests', 'lectures', 'activities', 'quizzes', 'enrollments'];
        foreach ($tables as $tbl) {
            $st = $conn->prepare("DELETE FROM $tbl WHERE course_id = ?");
            $st->bind_param("i", $course_id);
            $st->execute();
        }

        // Delete course
        $st = $conn->prepare("DELETE FROM courses WHERE id = ?");
        $st->bind_param("i", $course_id);
        $st->execute();
    }

    // 2. Delete teacher user record
    $uStmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'teacher'");
    $uStmt->bind_param("i", $teacher_id);
    $uStmt->execute();

    $conn->commit();

    $name = !empty($teacher['fullname']) ? htmlspecialchars($teacher['fullname']) : 'Teacher';
    echo json_encode(['success' => true, 'message' => "Teacher $name and all associated courses have been deleted successfully."]);
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => 'Failed to delete teacher: ' . $e->getMessage()]);
}
exit();
