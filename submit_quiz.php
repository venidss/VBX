<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['user_id'];
$quiz_id    = $_POST['quiz_id'] ?? null;

if (!$quiz_id) {
    die("No quiz specified.");
}

// Check if student has already attempted this quiz
$check_stmt = $conn->prepare("SELECT id FROM quiz_attempts WHERE student_id = ? AND quiz_id = ?");
$check_stmt->bind_param("ii", $student_id, $quiz_id);
$check_stmt->execute();
if ($check_stmt->get_result()->num_rows > 0) {
    // Already attempted - get course_id and redirect
    $course_stmt = $conn->prepare("SELECT course_id FROM quizzes WHERE id = ?");
    $course_stmt->bind_param("i", $quiz_id);
    $course_stmt->execute();
    $course = $course_stmt->get_result()->fetch_assoc();
    header("Location: student_quizzes.php?course_id=" . $course['course_id'] . "&error=already_attempted");
    exit();
}

// Ensure per-question answers table exists
$conn->query("CREATE TABLE IF NOT EXISTS quiz_attempt_answers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    attempt_id INT NOT NULL,
    question_id INT NOT NULL,
    student_answer TEXT,
    is_correct TINYINT(1) DEFAULT 0,
    correct_answer TEXT,
    INDEX idx_attempt (attempt_id),
    INDEX idx_question (question_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Get all questions for this quiz
$questions_stmt = $conn->prepare("SELECT id, question_text, question_type FROM quiz_questions WHERE quiz_id = ?");
$questions_stmt->bind_param("i", $quiz_id);
$questions_stmt->execute();
$questions_result = $questions_stmt->get_result();

$total_questions = $questions_result->num_rows;
$score = 0;
$answered_questions = []; // store for per-question answer saving

// Check each answer
while ($question = $questions_result->fetch_assoc()) {
    $question_id   = $question['id'];
    $question_type = $question['question_type'] ?? 'multiple';
    $student_answer = $_POST['q' . $question_id] ?? '';
    $is_correct = 0;
    $correct_answer_text = '';

    if ($student_answer !== '') {
        if ($question_type === 'identification') {
            // For identification, compare with the stored correct answer (case-insensitive)
            $correct_stmt = $conn->prepare("SELECT choice_text FROM quiz_choices WHERE question_id = ? AND is_correct = 1");
            $correct_stmt->bind_param("i", $question_id);
            $correct_stmt->execute();
            $correct_result = $correct_stmt->get_result();
            $correct_ans = $correct_result->fetch_assoc();

            if ($correct_ans) {
                $correct_answer_text = $correct_ans['choice_text'];
                if (strcasecmp(trim($student_answer), trim($correct_answer_text)) === 0) {
                    $score++;
                    $is_correct = 1;
                }
            }
            $correct_stmt->close();
        } else {
            // For multiple choice, check by letter position
            $student_answer_pos = ord(strtoupper($student_answer)) - 64;

            // Get the choice at student's selected position
            $choice_stmt = $conn->prepare("SELECT choice_text, is_correct FROM quiz_choices WHERE question_id = ? ORDER BY id LIMIT ?, 1");
            $offset = $student_answer_pos - 1;
            $choice_stmt->bind_param("ii", $question_id, $offset);
            $choice_stmt->execute();
            $choice = $choice_stmt->get_result()->fetch_assoc();

            if ($choice && $choice['is_correct']) {
                $score++;
                $is_correct = 1;
            }
            $choice_stmt->close();

            // Get the correct answer text
            $correct_stmt2 = $conn->prepare("SELECT choice_text FROM quiz_choices WHERE question_id = ? AND is_correct = 1 LIMIT 1");
            $correct_stmt2->bind_param("i", $question_id);
            $correct_stmt2->execute();
            $correct_row = $correct_stmt2->get_result()->fetch_assoc();
            $correct_answer_text = $correct_row['choice_text'] ?? '';
            $correct_stmt2->close();
        }
    } else {
        // Unanswered - get correct answer for display
        if ($question_type === 'identification') {
            $correct_stmt = $conn->prepare("SELECT choice_text FROM quiz_choices WHERE question_id = ? AND is_correct = 1");
            $correct_stmt->bind_param("i", $question_id);
            $correct_stmt->execute();
            $correct_ans = $correct_stmt->get_result()->fetch_assoc();
            $correct_answer_text = $correct_ans['choice_text'] ?? '';
            $correct_stmt->close();
        } else {
            $correct_stmt2 = $conn->prepare("SELECT choice_text FROM quiz_choices WHERE question_id = ? AND is_correct = 1 LIMIT 1");
            $correct_stmt2->bind_param("i", $question_id);
            $correct_stmt2->execute();
            $correct_row = $correct_stmt2->get_result()->fetch_assoc();
            $correct_answer_text = $correct_row['choice_text'] ?? '';
            $correct_stmt2->close();
        }
    }

    $answered_questions[] = [
        'question_id'    => $question_id,
        'question_text'  => $question['question_text'],
        'student_answer' => $student_answer ?: '(No answer)',
        'is_correct'     => $is_correct,
        'correct_answer' => $correct_answer_text,
    ];
}

// Save the attempt
$save_stmt = $conn->prepare("INSERT INTO quiz_attempts (student_id, quiz_id, score, total_questions) VALUES (?, ?, ?, ?)");
$save_stmt->bind_param("iiii", $student_id, $quiz_id, $score, $total_questions);
$save_stmt->execute();
$attempt_id = $save_stmt->insert_id;
$save_stmt->close();

// Save per-question answers
if ($attempt_id) {
    $ans_stmt = $conn->prepare("INSERT INTO quiz_attempt_answers (attempt_id, question_id, student_answer, is_correct, correct_answer) VALUES (?, ?, ?, ?, ?)");
    foreach ($answered_questions as $aq) {
        $ans_stmt->bind_param("iisis", $attempt_id, $aq['question_id'], $aq['student_answer'], $aq['is_correct'], $aq['correct_answer']);
        $ans_stmt->execute();
    }
    $ans_stmt->close();
}

// Get the course_id for redirection
$course_stmt = $conn->prepare("SELECT course_id FROM quizzes WHERE id = ?");
$course_stmt->bind_param("i", $quiz_id);
$course_stmt->execute();
$course = $course_stmt->get_result()->fetch_assoc();

// Redirect back to quiz list with success message
header("Location: student_quizzes.php?course_id=" . $course['course_id'] . "&quiz_done=1");
exit();
?>