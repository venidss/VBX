<?php
session_start();
include __DIR__ . '/../config/db.php';

// Teacher only
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: " . BASE_URL . "pages/auth/login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$attempt_id = $_GET['attempt_id'] ?? null;
$quiz_id = $_GET['quiz_id'] ?? null;
$course_id = $_GET['course_id'] ?? null;

if (!$attempt_id || !$quiz_id || !$course_id) {
    header("Location: " . BASE_URL . "pages/teacher/dashboard.php");
    exit();
}

// Sidebar requires $teacher_name
$uStmt = $conn->prepare("SELECT fullname FROM users WHERE id = ?");
$uStmt->bind_param("i", $teacher_id);
$uStmt->execute();
$teacher_name = $uStmt->get_result()->fetch_assoc()['fullname'] ?? 'Teacher';
$uStmt->close();

// Verify teacher owns this quiz & course
$stmt = $conn->prepare("
    SELECT q.*, c.course_name
    FROM quizzes q
    JOIN courses c ON q.course_id = c.id
    WHERE q.id = ? AND c.teacher_id = ?
");
$stmt->bind_param("ii", $quiz_id, $teacher_id);
$stmt->execute();
$quiz = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$quiz) {
    die("Quiz not found or access denied.");
}

// Fetch the attempt details
$att_stmt = $conn->prepare("
    SELECT qa.*, u.fullname, u.student_number
    FROM quiz_attempts qa
    JOIN users u ON qa.student_id = u.id
    WHERE qa.id = ? AND qa.quiz_id = ?
");
$att_stmt->bind_param("ii", $attempt_id, $quiz_id);
$att_stmt->execute();
$attempt = $att_stmt->get_result()->fetch_assoc();
$att_stmt->close();

if (!$attempt) {
    die("Attempt not found.");
}

// Get all questions for this quiz
$q_stmt = $conn->prepare("SELECT id, question_text, question_type FROM quiz_questions WHERE quiz_id = ? ORDER BY id");
$q_stmt->bind_param("i", $quiz_id);
$q_stmt->execute();
$all_questions = $q_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$q_stmt->close();

// For each question, get correct answers
$correct_answers_map = [];
foreach ($all_questions as $q) {
    $ca = $conn->prepare("SELECT choice_text FROM quiz_choices WHERE question_id = ? AND is_correct = 1 LIMIT 1");
    $ca->bind_param("i", $q['id']);
    $ca->execute();
    $row = $ca->get_result()->fetch_assoc();
    $correct_answers_map[$q['id']] = $row['choice_text'] ?? '';
    $ca->close();
}

// Fetch multiple choice options
$choices_map = [];
foreach ($all_questions as $q) {
    if (($q['question_type'] ?? 'multiple') === 'multiple') {
        $cs = $conn->prepare("SELECT choice_text FROM quiz_choices WHERE question_id = ? ORDER BY id");
        $cs->bind_param("i", $q['id']);
        $cs->execute();
        $rows = $cs->get_result()->fetch_all(MYSQLI_ASSOC);
        $cs->close();
        $choices_map[$q['id']] = array_column($rows, 'choice_text');
    }
}

// Fetch student's answers for this specific attempt
$answers_stmt = $conn->prepare("
    SELECT question_id, student_answer, is_correct, correct_answer
    FROM quiz_attempt_answers
    WHERE attempt_id = ?
");
$answers_stmt->bind_param("i", $attempt_id);
$answers_stmt->execute();
$answers_result = $answers_stmt->get_result();
$student_answers = [];
while ($row = $answers_result->fetch_assoc()) {
    $student_answers[$row['question_id']] = $row;
}
$answers_stmt->close();

// Calculate percentage
$pct = $attempt['total_questions'] > 0 ? ($attempt['score'] / $attempt['total_questions']) * 100 : 0;
if ($pct >= 90) {
    $bc = 'bdg-exc';
    $bt = 'Excellent';
} elseif ($pct >= 75) {
    $bc = 'bdg-good';
    $bt = 'Good';
} elseif ($pct >= 60) {
    $bc = 'bdg-fair';
    $bt = 'Fair';
} else {
    $bc = 'bdg-poor';
    $bt = 'Needs Work';
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Attempt Details – <?= htmlspecialchars($attempt['fullname']) ?></title>
    <?php include __DIR__ . '/../pages/teacher/includes/sidebar.php'; ?>
    <style>
        html,
        body {
            height: 100%;
        }

        .main {
            margin-left: 76px;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        /* Topbar */
        .topbar {
            background: #fff;
            padding: .85rem 1.75rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid #E6E9FF;
            position: sticky;
            top: 0;
            z-index: 50;
            box-shadow: 0 1px 4px rgba(106, 90, 224, .06);
        }

        .topbar-left h1 {
            font-size: 1rem;
            font-weight: 700;
            color: #14172B;
        }

        .topbar-left p {
            font-size: .78rem;
            color: #5A5980;
            margin-top: .1rem;
        }

        /* Content */
        .content {
            padding: 1.5rem 1.75rem;
            flex: 1;
        }

        /* Banner */
        .q-banner {
            background: linear-gradient(135deg, #6A5AE0, #4F8CFF);
            border-radius: 13px;
            padding: 1.25rem 1.5rem;
            margin-bottom: 1.25rem;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: .75rem;
        }

        .q-banner h1 {
            font-size: 1.05rem;
            font-weight: 700;
            margin: 0;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            background: rgba(255, 255, 255, 0.18);
            border: 1px solid rgba(255, 255, 255, 0.25);
            color: #fff;
            text-decoration: none;
            font-size: .8rem;
            font-weight: 600;
            padding: .4rem .9rem;
            border-radius: 8px;
            transition: background .2s;
        }

        .back-link:hover {
            background: rgba(255, 255, 255, 0.3);
            color: #fff;
        }

        /* Details Card */
        .details-card {
            background: #fff;
            border-radius: 13px;
            border: 1.5px solid #E6E9FF;
            padding: 1.25rem;
            margin-bottom: 1.25rem;
            box-shadow: 0 2px 8px rgba(106, 90, 224, .06);
            display: flex;
            flex-wrap: wrap;
            gap: 1.5rem;
        }

        .details-group {
            flex: 1;
            min-width: 150px;
        }

        .details-label {
            font-size: 0.72rem;
            color: #9ca3af;
            text-transform: uppercase;
            font-weight: 600;
            margin-bottom: 0.2rem;
        }

        .details-val {
            font-size: 0.95rem;
            font-weight: 700;
            color: #14172B;
        }

        /* Badges */
        .bdg {
            font-size: .72rem;
            font-weight: 700;
            padding: .25rem .65rem;
            border-radius: 20px;
            white-space: nowrap;
        }

        .bdg-exc {
            background: #F3F0FF;
            color: #6A5AE0;
        }

        .bdg-good {
            background: #dbeafe;
            color: #2563eb;
        }

        .bdg-fair {
            background: #fef9c3;
            color: #854d0e;
        }

        .bdg-poor {
            background: #fee2e2;
            color: #dc2626;
        }

        /* Questions container */
        .questions-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .question-card {
            background: #fff;
            border-radius: 13px;
            border: 1.5px solid #E6E9FF;
            box-shadow: 0 2px 8px rgba(106, 90, 224, .06);
            padding: 1.25rem;
        }

        .question-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: 0.75rem;
        }

        .question-text {
            font-size: 0.88rem;
            font-weight: 700;
            color: #14172B;
        }

        .ans-indicator {
            font-size: 0.72rem;
            font-weight: 700;
            padding: 0.2rem 0.6rem;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
        }

        .ans-indicator.correct {
            background: #dcfce7;
            color: #16a34a;
        }

        .ans-indicator.wrong {
            background: #fee2e2;
            color: #dc2626;
        }

        .ans-indicator.missing {
            background: #f3f4f6;
            color: #9ca3af;
        }

        .answer-block {
            padding: 0.75rem;
            border-radius: 8px;
            margin-top: 0.5rem;
            font-size: 0.8rem;
        }

        .answer-block.student-ans {
            background: #FAFAFF;
            border: 1px solid #E6E9FF;
            margin-bottom: 0.5rem;
        }

        .answer-block.correct-ans {
            background: #F0FDF4;
            border: 1px solid #DCFCE7;
            color: #16a34a;
        }

        .choice-option {
            font-size: 0.78rem;
            padding: 0.4rem 0.6rem;
            border-radius: 6px;
            margin-bottom: 0.25rem;
            border: 1px solid #f3f4f6;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .choice-option.selected-wrong {
            background: #fee2e2;
            border-color: #fecaca;
            color: #dc2626;
            font-weight: 600;
        }

        .choice-option.selected-correct {
            background: #dcfce7;
            border-color: #bbf7d0;
            color: #16a34a;
            font-weight: 600;
        }

        .choice-option.is-correct-choice {
            background: #dcfce7;
            border-color: #bbf7d0;
            color: #16a34a;
            font-weight: 600;
        }

        .choices-container {
            margin: 0.75rem 0;
        }
    </style>
</head>

<body>
    <div class="main">
        <div class="topbar">
            <div class="topbar-left">
                <h1>Attempt Details</h1>
                <p><?= htmlspecialchars($attempt['fullname']) ?> &mdash; <?= htmlspecialchars($quiz['title']) ?></p>
            </div>
            <a href="<?= BASE_URL ?>pages/auth/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>

        <div class="content">
            <!-- Banner -->
            <div class="q-banner">
                <div>
                    <h1><i class="fas fa-search" style="margin-right:.4rem"></i>Attempt Analysis</h1>
                    <p><?= htmlspecialchars($attempt['fullname']) ?> &mdash; <?= htmlspecialchars($quiz['title']) ?></p>
                </div>
                <a href="view_quiz_results.php?quiz_id=<?= $quiz_id ?>&course_id=<?= $course_id ?>" class="back-link">
                    <i class="fas fa-arrow-left"></i> Back to Results
                </a>
            </div>

            <!-- Student Info Details Card -->
            <div class="details-card">
                <div class="details-group">
                    <div class="details-label">Student Name</div>
                    <div class="details-val"><?= htmlspecialchars($attempt['fullname']) ?></div>
                </div>
                <div class="details-group">
                    <div class="details-label">Student Number</div>
                    <div class="details-val"><?= htmlspecialchars($attempt['student_number'] ?? '—') ?></div>
                </div>
                <div class="details-group">
                    <div class="details-label">Score / Total</div>
                    <div class="details-val"><?= $attempt['score'] ?> / <?= $attempt['total_questions'] ?></div>
                </div>
                <div class="details-group">
                    <div class="details-label">Percentage</div>
                    <div class="details-val"><?= number_format($pct, 1) ?>%</div>
                </div>
                <div class="details-group">
                    <div class="details-label">Performance Status</div>
                    <div class="details-val"><span class="bdg <?= $bc ?>"><?= $bt ?></span></div>
                </div>
            </div>

            <!-- Question Diagnostic List -->
            <div class="questions-list">
                <?php foreach ($all_questions as $index => $q):
                    $qid = $q['id'];
                    $qtype = $q['question_type'] ?? 'multiple';
                    $ans_record = $student_answers[$qid] ?? null;
                    $correct_text = $correct_answers_map[$qid] ?? '';

                    $is_correct = null;
                    $student_raw_ans = null;
                    if ($ans_record) {
                        $is_correct = (bool) $ans_record['is_correct'];
                        $student_raw_ans = $ans_record['student_answer'];
                    }
                    ?>
                    <div class="question-card">
                        <div class="question-header">
                            <div class="question-text">
                                Q<?= $index + 1 ?>. <?= htmlspecialchars($q['question_text']) ?>
                                <span
                                    style="font-size:0.7rem; font-weight:normal; color:#9ca3af; margin-left:0.5rem;">(<?= ucfirst($qtype) ?>)</span>
                            </div>
                            <div>
                                <?php if ($is_correct === null): ?>
                                    <span class="ans-indicator missing"><i class="fas fa-minus"></i> No Details</span>
                                <?php elseif ($is_correct): ?>
                                    <span class="ans-indicator correct"><i class="fas fa-check"></i> Correct</span>
                                <?php else: ?>
                                    <span class="ans-indicator wrong"><i class="fas fa-times"></i> Incorrect</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php if ($qtype === 'multiple'): ?>
                            <div class="choices-container">
                                <?php
                                $options = $choices_map[$qid] ?? [];
                                foreach ($options as $o_idx => $option_text):
                                    $letter = chr(65 + $o_idx); // A, B, C, D
                                    $is_option_correct = (trim($option_text) === trim($correct_text));
                                    $is_option_selected = ($student_raw_ans === $letter);

                                    $class = '';
                                    if ($is_option_selected) {
                                        $class = $is_option_correct ? 'selected-correct' : 'selected-wrong';
                                    } elseif ($is_option_correct) {
                                        $class = 'is-correct-choice';
                                    }
                                    ?>
                                    <div class="choice-option <?= $class ?>">
                                        <strong><?= $letter ?>.</strong> <?= htmlspecialchars($option_text) ?>
                                        <?php if ($is_option_selected): ?>
                                            <small style="margin-left:auto; font-weight:bold;">(Student Answer)</small>
                                        <?php elseif ($is_option_correct): ?>
                                            <small style="margin-left:auto; font-weight:bold;">(Correct Answer)</small>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <!-- Identification type -->
                            <div class="answer-block student-ans">
                                <strong>Student's Response:</strong>
                                <span style="color: <?= $is_correct ? '#16a34a' : '#dc2626' ?>; font-weight:bold;">
                                    <?= htmlspecialchars($student_raw_ans ?: '(No answer)') ?>
                                </span>
                            </div>
                            <?php if (!$is_correct && !empty($correct_text)): ?>
                                <div class="answer-block correct-ans">
                                    <strong>Expected Answer:</strong> <?= htmlspecialchars($correct_text) ?>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</body>

</html>