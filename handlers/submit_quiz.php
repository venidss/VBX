<?php
session_start();
include __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: /capstone/pages/auth/login.php");
    exit();
}

$student_id = $_SESSION['user_id'];
$quiz_id = $_POST['quiz_id'] ?? null;

if (!$quiz_id) {
    die("No quiz specified.");
}

// Check if student has already attempted this quiz
$check_stmt = $conn->prepare("SELECT id FROM quiz_attempts WHERE student_id = ? AND quiz_id = ?");
$check_stmt->bind_param("ii", $student_id, $quiz_id);
$check_stmt->execute();
if ($check_stmt->get_result()->num_rows > 0) {
    header("Location: /capstone/pages/student/course_view.php?id=" . $_GET['course_id'] . "&error=already_attempted");
    exit();
}

// Get all questions for this quiz
$questions_stmt = $conn->prepare("SELECT id, question_type FROM quiz_questions WHERE quiz_id = ?");
$questions_stmt->bind_param("i", $quiz_id);
$questions_stmt->execute();
$questions_result = $questions_stmt->get_result();

$total_questions = $questions_result->num_rows;
$score = 0;

// Check each answer
while ($question = $questions_result->fetch_assoc()) {
    $question_id = $question['id'];
    $question_type = $question['question_type'] ?? 'multiple';
    $student_answer = $_POST['q' . $question_id] ?? '';

    if ($student_answer) {
        if ($question_type === 'identification') {
            // For identification, compare with the stored correct answer (case-insensitive)
            $correct_stmt = $conn->prepare("SELECT choice_text FROM quiz_choices WHERE question_id = ? AND is_correct = 1");
            $correct_stmt->bind_param("i", $question_id);
            $correct_stmt->execute();
            $correct_result = $correct_stmt->get_result();
            $correct_answer = $correct_result->fetch_assoc();
            
            if ($correct_answer && strcasecmp(trim($student_answer), trim($correct_answer['choice_text'])) === 0) {
                $score++;
            }
            $correct_stmt->close();
        } else {
            // For multiple choice, check by letter position
            // Get the correct answer
            $correct_stmt = $conn->prepare("SELECT id FROM quiz_choices WHERE question_id = ? AND is_correct = 1");
            $correct_stmt->bind_param("i", $question_id);
            $correct_stmt->execute();
            $correct_result = $correct_stmt->get_result();
            $correct_choice = $correct_result->fetch_assoc();

            // Convert letter answer to position (A=1, B=2, etc.)
            $student_answer_pos = ord(strtoupper($student_answer)) - 64;
            
            // Get the choice at student's selected position
            $choice_stmt = $conn->prepare("SELECT is_correct FROM quiz_choices WHERE question_id = ? ORDER BY id LIMIT ?, 1");
            $offset = $student_answer_pos - 1;
            $choice_stmt->bind_param("ii", $question_id, $offset);
            $choice_stmt->execute();
            $choice = $choice_stmt->get_result()->fetch_assoc();

            if ($choice && $choice['is_correct']) {
                $score++;
            }
            $choice_stmt->close();
            $correct_stmt->close();
        }
    }
}

// Save the attempt
$save_stmt = $conn->prepare("INSERT INTO quiz_attempts (student_id, quiz_id, score, total_questions) VALUES (?, ?, ?, ?)");
$save_stmt->bind_param("iiii", $student_id, $quiz_id, $score, $total_questions);
$save_stmt->execute();

// Get the course_id for redirection
$course_stmt = $conn->prepare("SELECT course_id FROM quizzes WHERE id = ?");
$course_stmt->bind_param("i", $quiz_id);
$course_stmt->execute();
$course = $course_stmt->get_result()->fetch_assoc();

// Redirect back to quiz list with success message
header("Location: /capstone/pages/student/quizzes.php?course_id=" . $course['course_id'] . "&quiz_done=1");
exit();
?>