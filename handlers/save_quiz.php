<?php
session_start();
include __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: " . BASE_URL . "pages/auth/login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$course_id = $_GET['course_id'] ?? null;

if (!$course_id) {
    die("No course specified.");
}

// Verify teacher owns the course
$verifyStmt = $conn->prepare("SELECT id FROM courses WHERE id = ? AND teacher_id = ?");
$verifyStmt->bind_param("ii", $course_id, $teacher_id);
$verifyStmt->execute();
if ($verifyStmt->get_result()->num_rows === 0) {
    die("Course not found or access denied.");
}
$verifyStmt->close();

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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $quiz_title = trim($_POST['quiz_title'] ?? '');
    $instructions = trim($_POST['instructions'] ?? '');
    $questions = $_POST['questions'] ?? [];

    if (!$quiz_title) {
        header("Location: " . BASE_URL . "pages/teacher/quizzes.php?course_id={$course_id}&message=Quiz+title+is+required");
        exit();
    }

    // Filter out empty question slots
    $validQuestions = [];
    foreach ($questions as $q) {
        if (!empty(trim($q['text'] ?? ''))) {
            $validQuestions[] = $q;
        }
    }

    if (empty($validQuestions)) {
        header("Location: " . BASE_URL . "pages/teacher/quizzes.php?course_id={$course_id}&message=At+least+one+question+is+required");
        exit();
    }

    // Insert into quizzes table
    $stmt = $conn->prepare("INSERT INTO quizzes (course_id, title, instructions) VALUES (?, ?, ?)");
    if (!$stmt) {
        die("Prepare failed (insert quiz): " . $conn->error);
    }
    $stmt->bind_param("iss", $course_id, $quiz_title, $instructions);
    if (!$stmt->execute()) {
        die("Execute failed (insert quiz): " . $stmt->error);
    }
    $quiz_id = $stmt->insert_id;
    $stmt->close();

    // Insert each question and choices
    foreach ($validQuestions as $q) {
        $question_text = trim($q['text'] ?? '');
        $question_type = trim($q['type'] ?? 'multiple');
        if (!$question_text)
            continue;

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

        if ($question_type === 'identification') {
            // Save answer for identification questions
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
        } elseif ($question_type === 'true_false') {
            $tf_answer = strtolower(trim($q['tf_answer'] ?? 'true'));
            $true_correct = ($tf_answer !== 'false') ? 1 : 0;
            $false_correct = $true_correct ? 0 : 1;
            $stmtC = $conn->prepare("INSERT INTO quiz_choices (question_id, choice_text, is_correct) VALUES (?, ?, ?)");
            if (!$stmtC) {
                die("Prepare failed (insert true/false): " . $conn->error);
            }
            $true_text = 'True';
            $false_text = 'False';
            $stmtC->bind_param("isi", $question_id, $true_text, $true_correct);
            if (!$stmtC->execute()) {
                die("Execute failed (insert true/false): " . $stmtC->error);
            }
            $stmtC->bind_param("isi", $question_id, $false_text, $false_correct);
            if (!$stmtC->execute()) {
                die("Execute failed (insert true/false): " . $stmtC->error);
            }
            $stmtC->close();
        } else {
            // Save choices for multiple choice questions
            $correct_choices = array_map('intval', $q['correct'] ?? []);
            $choices = $q['choices'] ?? [];

            $stmtC = $conn->prepare("INSERT INTO quiz_choices (question_id, choice_text, is_correct) VALUES (?, ?, ?)");
            if (!$stmtC) {
                die("Prepare failed (insert choice): " . $conn->error);
            }

            foreach ($choices as $idx => $choice_text) {
                $choice_text = trim($choice_text);
                if (!$choice_text)
                    continue;

                // $idx is 0-based; form sends values 1,2,3,4
                $is_correct = in_array($idx + 1, $correct_choices) ? 1 : 0;

                $stmtC->bind_param("isi", $question_id, $choice_text, $is_correct);
                if (!$stmtC->execute()) {
                    die("Execute failed (insert choice): " . $stmtC->error);
                }
            }
            $stmtC->close();
        }
    }

    header("Location: " . BASE_URL . "pages/teacher/quizzes.php?course_id={$course_id}&message=Quiz+saved+successfully");
    exit();
} else {
    header("Location: " . BASE_URL . "pages/teacher/quizzes.php?course_id={$course_id}");
    exit();
}
