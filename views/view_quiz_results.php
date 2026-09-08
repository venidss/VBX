<?php
session_start();
include __DIR__ . '/../config/db.php';

// Teacher only
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: " . BASE_URL . "pages/auth/login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$quiz_id = $_GET['quiz_id'] ?? null;
$course_id = $_GET['course_id'] ?? null;

if (!$quiz_id || !$course_id) {
    header("Location: " . BASE_URL . "pages/teacher/dashboard.php");
    exit();
}

// Sidebar requires $teacher_name
$uStmt = $conn->prepare("SELECT fullname FROM users WHERE id = ?");
$uStmt->bind_param("i", $teacher_id);
$uStmt->execute();
$teacher_name = $uStmt->get_result()->fetch_assoc()['fullname'] ?? 'Teacher';
$uStmt->close();

// Verify teacher owns this quiz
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

// Get all attempts with student info
$att_stmt = $conn->prepare("
    SELECT qa.id, qa.score, qa.total_questions, u.fullname, u.student_number
    FROM quiz_attempts qa
    JOIN users u ON qa.student_id = u.id
    WHERE qa.quiz_id = ?
    ORDER BY qa.id DESC
");
$att_stmt->bind_param("i", $quiz_id);
$att_stmt->execute();
$attempts = $att_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$att_stmt->close();

// Get all questions for this quiz
$q_stmt = $conn->prepare("SELECT id, question_text, question_type FROM quiz_questions WHERE quiz_id = ? ORDER BY id");
$q_stmt->bind_param("i", $quiz_id);
$q_stmt->execute();
$all_questions = $q_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$q_stmt->close();

// For each question, get the correct answer (for fallback display)
$correct_answers_map = []; // question_id => correct_answer_text
foreach ($all_questions as $q) {
    $ca = $conn->prepare("SELECT choice_text FROM quiz_choices WHERE question_id = ? AND is_correct = 1 LIMIT 1");
    $ca->bind_param("i", $q['id']);
    $ca->execute();
    $row = $ca->get_result()->fetch_assoc();
    $correct_answers_map[$q['id']] = $row['choice_text'] ?? '';
    $ca->close();
}

// For each question in multiple choice, get all choices (for answer label reconstruction)
$choices_map = []; // question_id => [choice_text, ...]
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

// Stats
$total_attempts = count($attempts);
$avg_score = 0;
$highest_score = 0;
$lowest_score = 100;
if ($total_attempts > 0) {
    $sum = 0;
    foreach ($attempts as $a) {
        $pct = $a['total_questions'] > 0 ? ($a['score'] / $a['total_questions']) * 100 : 0;
        $sum += $pct;
        if ($pct > $highest_score)
            $highest_score = $pct;
        if ($pct < $lowest_score)
            $lowest_score = $pct;
    }
    $avg_score = $sum / $total_attempts;
}

// Fetch per-question answers for each attempt (from quiz_attempt_answers table)
$attempt_answers = []; // attempt_id => [question_id => answer_data]
foreach ($attempts as $attempt) {
    $ans = $conn->prepare("
        SELECT question_id, student_answer, is_correct, correct_answer
        FROM quiz_attempt_answers
        WHERE attempt_id = ?
        ORDER BY question_id
    ");
    if ($ans) {
        $ans->bind_param("i", $attempt['id']);
        $ans->execute();
        $res = $ans->get_result();
        $attempt_answers[$attempt['id']] = [];
        while ($row = $res->fetch_assoc()) {
            $attempt_answers[$attempt['id']][$row['question_id']] = $row;
        }
        $ans->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Quiz Results – <?= htmlspecialchars($quiz['title']) ?></title>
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
            background: rgba(255, 255, 255, .18);
            border: 1px solid rgba(255, 255, 255, .25);
            color: #fff;
            text-decoration: none;
            font-size: .8rem;
            font-weight: 600;
            padding: .4rem .9rem;
            border-radius: 8px;
            transition: background .2s;
        }

        .back-link:hover {
            background: rgba(255, 255, 255, .3);
            color: #fff;
        }

        /* Stats */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
            gap: 1rem;
            margin-bottom: 1.25rem;
        }

        .stat-card {
            background: #fff;
            border-radius: 13px;
            border: 1.5px solid #E6E9FF;
            padding: 1.1rem 1.25rem;
            text-align: center;
            box-shadow: 0 2px 8px rgba(106, 90, 224, .06);
        }

        .stat-card h3 {
            font-size: 1.65rem;
            font-weight: 800;
            margin: .4rem 0 .15rem;
        }

        .stat-card p {
            font-size: .73rem;
            color: #9ca3af;
            margin: 0;
        }

        .stat-icon {
            font-size: 1.2rem;
        }

        /* Table panel */
        .panel {
            background: #fff;
            border-radius: 13px;
            border: 1.5px solid #E6E9FF;
            box-shadow: 0 2px 8px rgba(106, 90, 224, .06);
            overflow: hidden;
            margin-bottom: 1.25rem;
        }

        .panel-hdr {
            padding: .9rem 1.25rem;
            border-bottom: 1.5px solid #E6E9FF;
            display: flex;
            align-items: center;
            gap: .5rem;
            font-weight: 700;
            font-size: .88rem;
            color: #6A5AE0;
        }

        .panel-hdr small {
            font-weight: 400;
            color: #9ca3af;
            font-size: .73rem;
            margin-left: .3rem;
        }

        /* Table */
        .tbl {
            width: 100%;
            border-collapse: collapse;
            font-size: .83rem;
        }

        .tbl th {
            background: #FAFAFF;
            font-weight: 700;
            font-size: .75rem;
            color: #5A5980;
            text-transform: uppercase;
            letter-spacing: .04em;
            padding: .65rem 1rem;
            border-bottom: 1.5px solid #E6E9FF;
            text-align: left;
        }

        .tbl td {
            padding: .8rem 1rem;
            border-bottom: 1px solid #f3f4f6;
            vertical-align: middle;
            color: #14172B;
        }

        .tbl tr:last-child td {
            border: none;
        }

        .tbl tr:hover td {
            background: #FAFAFF;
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

        /* View answers button */
        .btn-detail {
            background: #F3F0FF;
            color: #6A5AE0;
            border: 1px solid #E6E9FF;
            border-radius: 8px;
            padding: .3rem .8rem;
            font-size: .75rem;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: .3rem;
            transition: all .2s;
            font-family: inherit;
        }

        .btn-detail:hover {
            background: #6A5AE0;
            color: #fff;
            border-color: #6A5AE0;
        }

        /* Answers breakdown rows */
        .ans-row td {
            padding: 0 !important;
        }

        .ans-breakdown {
            background: #FAFAFF;
            border-top: 1px solid #E6E9FF;
            padding: 1rem 1.25rem 1.25rem;
        }

        .ans-title {
            font-size: .82rem;
            font-weight: 700;
            color: #6A5AE0;
            margin-bottom: .85rem;
            display: flex;
            align-items: center;
            gap: .4rem;
        }

        .ans-item {
            display: flex;
            gap: .75rem;
            padding: .65rem 0;
            border-bottom: 1px solid #E6E9FF;
            align-items: flex-start;
        }

        .ans-item:last-child {
            border-bottom: none;
        }

        .ans-icon {
            width: 26px;
            height: 26px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: .65rem;
            flex-shrink: 0;
            margin-top: 2px;
        }

        .ans-icon.ok {
            background: #dcfce7;
            color: #16a34a;
        }

        .ans-icon.bad {
            background: #fee2e2;
            color: #dc2626;
        }

        .ans-icon.nil {
            background: #f3f4f6;
            color: #9ca3af;
        }

        .ans-body {
            flex: 1;
        }

        .ans-q {
            font-size: .8rem;
            font-weight: 700;
            color: #14172B;
            margin-bottom: .25rem;
        }

        .ans-given {
            font-size: .76rem;
            color: #5A5980;
        }

        .ans-correct-note {
            font-size: .76rem;
            color: #16a34a;
            font-weight: 600;
            margin-top: .2rem;
        }

        .ans-nodata {
            font-size: .76rem;
            color: #9ca3af;
            font-style: italic;
        }

        /* Empty state */
        .empty-state {
            text-align: center;
            padding: 2.5rem;
            color: #9ca3af;
        }

        .empty-state i {
            font-size: 2rem;
            display: block;
            margin-bottom: .5rem;
            opacity: .3;
        }
    </style>
</head>

<body>
    <div class="main">
        <!-- Topbar -->
        <div class="topbar">
            <div class="topbar-left">
                <h1>Quiz Results</h1>
                <p><?= htmlspecialchars($quiz['title']) ?> &mdash; <?= htmlspecialchars($quiz['course_name']) ?></p>
            </div>
            <a href="<?= BASE_URL ?>pages/auth/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>

        <div class="content">

            <!-- Banner -->
            <div class="q-banner">
                <div>
                    <h1><i class="fas fa-chart-bar" style="margin-right:.4rem"></i>Quiz Results</h1>
                    <p><?= htmlspecialchars($quiz['title']) ?> &mdash; <?= htmlspecialchars($quiz['course_name']) ?></p>
                </div>
                <a href="<?= BASE_URL ?>pages/teacher/quizzes.php?course_id=<?= $course_id ?>" class="back-link">
                    <i class="fas fa-arrow-left"></i> Back to Quizzes
                </a>
            </div>

            <!-- Stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <span class="stat-icon" style="color:#6A5AE0"><i class="fas fa-users"></i></span>
                    <h3 style="color:#6A5AE0"><?= $total_attempts ?></h3>
                    <p>Total Attempts</p>
                </div>
                <div class="stat-card">
                    <span class="stat-icon" style="color:#16a34a"><i class="fas fa-chart-line"></i></span>
                    <h3 style="color:#16a34a"><?= number_format($avg_score, 1) ?>%</h3>
                    <p>Average Score</p>
                </div>
                <div class="stat-card">
                    <span class="stat-icon" style="color:#ca8a04"><i class="fas fa-trophy"></i></span>
                    <h3 style="color:#ca8a04"><?= number_format($highest_score, 1) ?>%</h3>
                    <p>Highest Score</p>
                </div>
                <div class="stat-card">
                    <span class="stat-icon" style="color:#dc2626"><i class="fas fa-arrow-down"></i></span>
                    <h3 style="color:#dc2626"><?= $total_attempts > 0 ? number_format($lowest_score, 1) : '0' ?>%</h3>
                    <p>Lowest Score</p>
                </div>
            </div>

            <!-- Attempts Table Panel -->
            <div class="panel">
                <div class="panel-hdr">
                    <i class="fas fa-list-alt"></i> Student Attempts
                    <small>— Click "View Answers" to view detailed diagnostic response breakdowns</small>
                </div>

                <?php if ($total_attempts > 0): ?>
                    <div style="overflow-x:auto">
                        <table class="tbl">
                            <thead>
                                <tr>
                                    <th>Student</th>
                                    <th>Student No.</th>
                                    <th>Score</th>
                                    <th>Percentage</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($attempts as $attempt):
                                    $pct = $attempt['total_questions'] > 0
                                        ? ($attempt['score'] / $attempt['total_questions']) * 100 : 0;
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
                                    <tr>
                                        <td><strong><?= htmlspecialchars($attempt['fullname']) ?></strong></td>
                                        <td style="color:#9ca3af;font-size:.78rem">
                                            <?= htmlspecialchars($attempt['student_number'] ?? '—') ?></td>
                                        <td><strong><?= $attempt['score'] ?></strong><span style="color:#9ca3af"> /
                                                <?= $attempt['total_questions'] ?></span></td>
                                        <td><strong><?= number_format($pct, 1) ?>%</strong></td>
                                        <td><span class="bdg <?= $bc ?>"><?= $bt ?></span></td>
                                        <td>
                                            <a href="view_student_attempt.php?attempt_id=<?= $attempt['id'] ?>&quiz_id=<?= $quiz_id ?>&course_id=<?= $course_id ?>"
                                                class="btn-detail" style="text-decoration:none;">
                                                <i class="fas fa-search"></i> View Answers
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <strong style="display:block;color:#374151;margin-bottom:.3rem">No attempts yet</strong>
                        <p style="font-size:.82rem">No students have taken this quiz yet.</p>
                    </div>
                <?php endif; ?>
            </div>

        </div>
    </div>
</body>

</html>