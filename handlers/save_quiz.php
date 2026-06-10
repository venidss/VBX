<?php
session_start();
include __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: /capstone/pages/auth/login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$course_id = $_GET['course_id'] ?? null;

if (!$course_id) {
    die("No course specified.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $quiz_title = trim($_POST['quiz_title'] ?? '');
    $questions = $_POST['questions'] ?? [];

    if (!$quiz_title || empty($questions)) {
        die("Quiz title and questions are required.");
    }

    // Insert into quizzes table
    $stmt = $conn->prepare("INSERT INTO quizzes (course_id, title) VALUES (?, ?)");
    if (!$stmt) {
        die("Prepare failed (insert quiz): " . $conn->error);
    }
    $stmt->bind_param("is", $course_id, $quiz_title);
    if (!$stmt->execute()) {
        die("Execute failed (insert quiz): " . $stmt->error);
    }
    $quiz_id = $stmt->insert_id;
    $stmt->close();

    // Insert each question and choices
    foreach ($questions as $q) {
        $question_text = trim($q['text'] ?? '');
        $question_type = trim($q['type'] ?? 'multiple');
        if (!$question_text) continue;

        $stmtQ = $conn->prepare("INSERT INTO quiz_questions (quiz_id, question_text, question_type) VALUES (?, ?, ?)");
        if (!$stmtQ) {
            die("Prepare failed (insert question): " . $conn->error);
        }
        $stmtQ->bind_param("iss", $quiz_id, $question_text, $question_type);
        if (!$stmtQ->execute()) {
            die("Execute failed (insert question): " . $stmtQ->error);
        }
        $question_id = $stmtQ->insert_id;
        $stmtQ->close();

        // For identification type, save the answer
        if ($question_type === 'identification') {
            $correct_answer = trim($q['answer'] ?? '');
            if ($correct_answer) {
                $stmtC = $conn->prepare("INSERT INTO quiz_choices (question_id, choice_text, is_correct) VALUES (?, ?, 1)");
                if (!$stmtC) {
                    die("Prepare failed (insert identification answer): " . $conn->error);
                }
                $stmtC->bind_param("is", $question_id, $correct_answer);
                if (!$stmtC->execute()) {
                    die("Execute failed (insert identification answer): " . $stmtC->error);
                }
                $stmtC->close();
            }
        } else {
            // For multiple choice, save the choices
            $correct_choices = $q['correct'] ?? [];
            $choices = $q['choices'] ?? [];

            // Insert choices
            $stmtC = $conn->prepare("INSERT INTO quiz_choices (question_id, choice_text, is_correct) VALUES (?, ?, ?)");
            if (!$stmtC) {
                die("Prepare failed (insert choice): " . $conn->error);
            }

            foreach ($choices as $idx => $choice_text) {
                $choice_text = trim($choice_text);
                if (!$choice_text) continue;

                // Check if this choice is correct (checkbox was checked)
                $is_correct = in_array($idx+1, $correct_choices) ? 1 : 0;

                $stmtC->bind_param("isi", $question_id, $choice_text, $is_correct);
                if (!$stmtC->execute()) {
                    die("Execute failed (insert choice): " . $stmtC->error);
                }
            }
            $stmtC->close();
        }
    }

    // Redirect with success message
    header("Location: /capstone/pages/teacher/quizzes.php?course_id=" . $course_id . "&message=Quiz saved successfully");
    exit();
} else {
    echo "Invalid request method.";
}
