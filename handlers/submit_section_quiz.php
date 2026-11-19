<?php
session_start();
include __DIR__ . '/../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$student_id = (int) $_SESSION['user_id'];
$section_quiz_id = (int) ($_POST['section_quiz_id'] ?? 0);

if (!$section_quiz_id) {
    echo json_encode(['error' => 'No quiz specified']);
    exit();
}

// Fetch pass_score threshold and section_id for this quiz
$quiz_stmt = $conn->prepare("SELECT sq.pass_score, sq.section_id, ls.lesson_number, ls.section_number
    FROM section_quizzes sq
    JOIN lesson_sections ls ON ls.id = sq.section_id
    WHERE sq.id = ?");
$quiz_stmt->bind_param("i", $section_quiz_id);
$quiz_stmt->execute();
$quiz_row = $quiz_stmt->get_result()->fetch_assoc();
$quiz_stmt->close();

if (!$quiz_row) {
    echo json_encode(['error' => 'Quiz not found']);
    exit();
}

$pass_score = (int) $quiz_row['pass_score'];
$section_id = (int) $quiz_row['section_id'];
$lesson_number = (int) $quiz_row['lesson_number'];
$section_number = (int) $quiz_row['section_number'];

// Check if student already attempted and passed — if passed, don't re-record
$prev_stmt = $conn->prepare("SELECT id, passed FROM section_quiz_attempts WHERE student_id = ? AND section_quiz_id = ?");
$prev_stmt->bind_param("ii", $student_id, $section_quiz_id);
$prev_stmt->execute();
$prev_attempt = $prev_stmt->get_result()->fetch_assoc();
$prev_stmt->close();

if ($prev_attempt && $prev_attempt['passed']) {
    // Already passed — just return success without re-grading
    echo json_encode([
        'already_passed' => true,
        'passed' => true,
        'section_id' => $section_id,
    ]);
    exit();
}

// Fetch all questions for grading
$q_stmt = $conn->prepare("SELECT id, question_type FROM section_quiz_questions WHERE section_quiz_id = ?");
$q_stmt->bind_param("i", $section_quiz_id);
$q_stmt->execute();
$questions = $q_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$q_stmt->close();

$total = count($questions);
$score = 0;

foreach ($questions as $question) {
    $qid = (int) $question['id'];
    $qtype = $question['question_type'];
    $student_answer = $_POST['q' . $qid] ?? '';

    if ($student_answer === '' || $student_answer === null)
        continue;

    if ($qtype === 'identification' || $qtype === 'true_false') {
        $ca_stmt = $conn->prepare("SELECT choice_text FROM section_quiz_choices WHERE question_id = ? AND is_correct = 1 LIMIT 1");
        $ca_stmt->bind_param("i", $qid);
        $ca_stmt->execute();
        $ca = $ca_stmt->get_result()->fetch_assoc();
        $ca_stmt->close();
        if ($ca && strcasecmp(trim($student_answer), trim($ca['choice_text'])) === 0) {
            $score++;
        }
    } else {
        // Multiple choice: student sends choice_id
        $student_choice_id = (int) $student_answer;
        $cc_stmt = $conn->prepare("SELECT is_correct FROM section_quiz_choices WHERE id = ? AND question_id = ?");
        $cc_stmt->bind_param("ii", $student_choice_id, $qid);
        $cc_stmt->execute();
        $cc = $cc_stmt->get_result()->fetch_assoc();
        $cc_stmt->close();
        if ($cc && $cc['is_correct']) {
            $score++;
        }
    }
}

$percent = $total > 0 ? round(($score / $total) * 100) : 0;
$passed = $percent >= $pass_score ? 1 : 0;

// Save attempt (INSERT or UPDATE on re-try)
if ($prev_attempt) {
    // Update existing failed attempt
    $save_stmt = $conn->prepare("UPDATE section_quiz_attempts SET score = ?, total_questions = ?, passed = ?, attempted_at = NOW() WHERE student_id = ? AND section_quiz_id = ?");
    $save_stmt->bind_param("iiiii", $score, $total, $passed, $student_id, $section_quiz_id);
} else {
    $save_stmt = $conn->prepare("INSERT INTO section_quiz_attempts (student_id, section_quiz_id, score, total_questions, passed) VALUES (?, ?, ?, ?, ?)");
    $save_stmt->bind_param("iiiii", $student_id, $section_quiz_id, $score, $total, $passed);
}
$save_stmt->execute();
$save_stmt->close();

// If passed: unlock the next section for this lesson
$next_section_id = null;
$next_lesson_number = null;
if ($passed) {
    // Ensure this section is marked unlocked
    $ul_stmt = $conn->prepare("INSERT IGNORE INTO student_section_progress (student_id, section_id, unlocked, unlocked_at) VALUES (?, ?, 1, NOW())
        ON DUPLICATE KEY UPDATE unlocked = 1, unlocked_at = NOW()");
    $ul_stmt->bind_param("ii", $student_id, $section_id);
    $ul_stmt->execute();
    $ul_stmt->close();

    // Find next section in same lesson
    $ns_stmt = $conn->prepare("SELECT id FROM lesson_sections WHERE lesson_number = ? AND section_number > ? ORDER BY section_number ASC LIMIT 1");
    $ns_stmt->bind_param("ii", $lesson_number, $section_number);
    $ns_stmt->execute();
    $ns = $ns_stmt->get_result()->fetch_assoc();
    $ns_stmt->close();

    if ($ns) {
        $next_section_id = (int) $ns['id'];
        // Unlock next section
        $un_stmt = $conn->prepare("INSERT IGNORE INTO student_section_progress (student_id, section_id, unlocked, unlocked_at) VALUES (?, ?, 1, NOW())
            ON DUPLICATE KEY UPDATE unlocked = 1, unlocked_at = NOW()");
        $un_stmt->bind_param("ii", $student_id, $next_section_id);
        $un_stmt->execute();
        $un_stmt->close();
    } else {
        // Last section of the lesson. Check if all quizzes in this lesson are passed
        $chk_stmt = $conn->prepare("
            SELECT COUNT(sq.id) AS total_quizzes,
                   COUNT(CASE WHEN sqa.passed = 1 THEN 1 END) AS passed_quizzes
            FROM lesson_sections ls
            JOIN section_quizzes sq ON sq.section_id = ls.id
            LEFT JOIN section_quiz_attempts sqa ON sqa.section_quiz_id = sq.id AND sqa.student_id = ?
            WHERE ls.lesson_number = ?
        ");
        $chk_stmt->bind_param("ii", $student_id, $lesson_number);
        $chk_stmt->execute();
        $chk_res = $chk_stmt->get_result()->fetch_assoc();
        $chk_stmt->close();

        if ($chk_res && (int) $chk_res['passed_quizzes'] >= (int) $chk_res['total_quizzes']) {
            $next_ls_stmt = $conn->prepare("SELECT id FROM lesson_sections WHERE lesson_number = ? AND section_number = 1 LIMIT 1");
            $next_lesson_num = $lesson_number + 1;
            $next_ls_stmt->bind_param("i", $next_lesson_num);
            $next_ls_stmt->execute();
            $next_ls_row = $next_ls_stmt->get_result()->fetch_assoc();
            $next_ls_stmt->close();

            if ($next_ls_row) {
                $next_lesson_number = $next_lesson_num;
                $next_ch_sec1 = (int) $next_ls_row['id'];
                $un_stmt = $conn->prepare("INSERT IGNORE INTO student_section_progress (student_id, section_id, unlocked, unlocked_at) VALUES (?, ?, 1, NOW())
                    ON DUPLICATE KEY UPDATE unlocked = 1, unlocked_at = NOW()");
                $un_stmt->bind_param("ii", $student_id, $next_ch_sec1);
                $un_stmt->execute();
                $un_stmt->close();
            }
        }
    }
}

echo json_encode([
    'score' => $score,
    'total' => $total,
    'percent' => $percent,
    'passed' => (bool) $passed,
    'pass_score' => $pass_score,
    'next_section_id' => $next_section_id,
    'lesson_number' => $lesson_number,
    'next_lesson_number' => $next_lesson_number,
]);
