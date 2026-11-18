<?php
session_start();
include __DIR__ . '/../config/db.php';

// Check teacher role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('HTTP/1.1 403 Forbidden');
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$teacher_id = $_SESSION['user_id'];
$student_id = $_GET['student_id'] ?? null;
$course_id = $_GET['course_id'] ?? null;

if (!$student_id || !$course_id) {
    header('HTTP/1.1 400 Bad Request');
    echo json_encode(['error' => 'Missing student_id or course_id']);
    exit();
}

// Verify teacher owns the course
$cStmt = $conn->prepare("SELECT * FROM courses WHERE id = ? AND teacher_id = ?");
$cStmt->bind_param("ii", $course_id, $teacher_id);
$cStmt->execute();
$course = $cStmt->get_result()->fetch_assoc();

if (!$course) {
    header('HTTP/1.1 403 Forbidden');
    echo json_encode(['error' => 'Course not found or access denied']);
    exit();
}

$enrollmentStmt = $conn->prepare("SELECT id FROM enrollments WHERE student_id = ? AND course_id = ? LIMIT 1");
$enrollmentStmt->bind_param("ii", $student_id, $course_id);
$enrollmentStmt->execute();
if ($enrollmentStmt->get_result()->num_rows === 0) {
    header('HTTP/1.1 403 Forbidden');
    echo json_encode(['error' => 'Student is not enrolled in this course']);
    exit();
}

// Get student details
$sStmt = $conn->prepare("SELECT fullname, username, student_number, grade_section FROM users WHERE id = ?");
$sStmt->bind_param("i", $student_id);
$sStmt->execute();
$student = $sStmt->get_result()->fetch_assoc();

if (!$student) {
    header('HTTP/1.1 404 Not Found');
    echo json_encode(['error' => 'Student not found']);
    exit();
}

// Get activities and student's submissions
$actStmt = $conn->prepare("
    SELECT 
        a.id AS activity_id,
        a.title AS activity_title,
        a.instructions AS activity_instructions,
        sub.id AS submission_id,
        sub.submission_text,
        sub.submission_file,
        sub.submission_date,
        sub.grade,
        sub.feedback,
        sub.status
    FROM activities a
    LEFT JOIN activity_submissions sub ON sub.activity_id = a.id AND sub.student_id = ?
    WHERE a.course_id = ?
    ORDER BY a.id DESC
");
$actStmt->bind_param("ii", $student_id, $course_id);
$actStmt->execute();
$activitiesResult = $actStmt->get_result();
$activities = [];
while ($row = $activitiesResult->fetch_assoc()) {
    $activities[] = $row;
}

// Get quizzes and student's attempts
$quizStmt = $conn->prepare("
    SELECT 
        q.id AS quiz_id,
        q.title AS quiz_title,
        qa.id AS attempt_id,
        qa.score AS quiz_score,
        qa.total_questions AS quiz_total_questions,
        qa.submission_date AS quiz_submission_date
    FROM quizzes q
    LEFT JOIN quiz_attempts qa ON qa.quiz_id = q.id AND qa.student_id = ?
    WHERE q.course_id = ?
    ORDER BY q.id DESC, qa.submission_date DESC
");
$quizStmt->bind_param("ii", $student_id, $course_id);
$quizStmt->execute();
$quizzesResult = $quizStmt->get_result();
$quizzes = [];
while ($row = $quizzesResult->fetch_assoc()) {
    $quizzes[] = $row;
}

header('Content-Type: application/json');
echo json_encode([
    'student' => $student,
    'activities' => $activities,
    'quizzes' => $quizzes
]);
exit();
