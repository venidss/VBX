<?php
session_start();
include __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: " . BASE_URL . "pages/auth/login.php");
    exit();
}

$student_id = $_SESSION['user_id'];
$quiz_id    = $_POST['quiz_id'] ?? null;

if (!$quiz_id) {
    die("No quiz specified.");
}

// Get the course_id early (needed for redirects)
$course_stmt = $conn->prepare("SELECT course_id FROM quizzes WHERE id = ?");
$course_stmt->bind_param("i", $quiz_id);
$course_stmt->execute();
$course = $course_stmt->get_result()->fetch_assoc();
$course_stmt->close();
$course_id = $course['course_id'] ?? null;

// Check if student has already attempted this quiz
$check_stmt = $conn->prepare("SELECT id FROM quiz_attempts WHERE student_id = ? AND quiz_id = ?");
$check_stmt->bind_param("ii", $student_id, $quiz_id);
$check_stmt->execute();
if ($check_stmt->get_result()->num_rows > 0) {
    // Already attempted – send back to quiz page
    header("Location: " . BASE_URL . "pages/student/quizzes.php?course_id={$course_id}&error=already_attempted");
    exit();
}
$check_stmt->close();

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

$total_questions  = $questions_result->num_rows;
$score            = 0;
$answered_questions = [];

while ($question = $questions_result->fetch_assoc()) {
    $question_id    = $question['id'];
    $question_type  = $question['question_type'] ?? 'multiple';
    $student_answer = trim($_POST['q' . $question_id] ?? '');
    $is_correct     = 0;
    $correct_answer_text = '';

    if ($question_type === 'identification' || $question_type === 'true_false') {
        // Get the stored correct answer
        $cs = $conn->prepare("SELECT choice_text FROM quiz_choices WHERE question_id = ? AND is_correct = 1 LIMIT 1");
        $cs->bind_param("i", $question_id);
        $cs->execute();
        $cr = $cs->get_result()->fetch_assoc();
        $cs->close();
        $correct_answer_text = $cr['choice_text'] ?? '';

        if ($student_answer !== '' && $correct_answer_text !== '' &&
            strcasecmp(trim($student_answer), trim($correct_answer_text)) === 0) {
            $score++;
            $is_correct = 1;
        }
    } else {
        // Multiple choice — student sends a letter (A/B/C/D), convert to 0-based offset
        $offset = $student_answer !== '' ? (ord(strtoupper($student_answer)) - 65) : -1;

        if ($offset >= 0) {
            $cs2 = $conn->prepare("SELECT choice_text, is_correct FROM quiz_choices WHERE question_id = ? ORDER BY id LIMIT ?, 1");
            $cs2->bind_param("ii", $question_id, $offset);
            $cs2->execute();
            $chosen = $cs2->get_result()->fetch_assoc();
            $cs2->close();

            if ($chosen && $chosen['is_correct']) {
                $score++;
                $is_correct = 1;
            }
        }

        // Get the correct choice text for display in results
        $cc = $conn->prepare("SELECT choice_text FROM quiz_choices WHERE question_id = ? AND is_correct = 1 LIMIT 1");
        $cc->bind_param("i", $question_id);
        $cc->execute();
        $cr2 = $cc->get_result()->fetch_assoc();
        $cc->close();
        $correct_answer_text = $cr2['choice_text'] ?? '';
    }

    $answered_questions[] = [
        'question_id'    => $question_id,
        'student_answer' => $student_answer !== '' ? $student_answer : '(No answer)',
        'is_correct'     => $is_correct,
        'correct_answer' => $correct_answer_text,
    ];
}
$questions_stmt->close();

// Save the attempt
$save_stmt = $conn->prepare("INSERT INTO quiz_attempts (student_id, quiz_id, score, total_questions) VALUES (?, ?, ?, ?)");
$save_stmt->bind_param("iiii", $student_id, $quiz_id, $score, $total_questions);
$save_stmt->execute();
$attempt_id = $save_stmt->insert_id;
$save_stmt->close();

// Save per-question answers (for teacher review)
if ($attempt_id && !empty($answered_questions)) {
    $ans_stmt = $conn->prepare("INSERT INTO quiz_attempt_answers (attempt_id, question_id, student_answer, is_correct, correct_answer) VALUES (?, ?, ?, ?, ?)");
    foreach ($answered_questions as $aq) {
        $ans_stmt->bind_param("iisis",
            $attempt_id,
            $aq['question_id'],
            $aq['student_answer'],
            $aq['is_correct'],
            $aq['correct_answer']
        );
        $ans_stmt->execute();
    }
    $ans_stmt->close();
}

// Redirect back to quiz list
header("Location: " . BASE_URL . "pages/student/quizzes.php?course_id={$course_id}&quiz_done=1");
exit();
?>