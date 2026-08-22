<?php
session_start();
include 'db.php';

// Check teacher logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$quiz_id    = $_GET['quiz_id'] ?? null;
$course_id  = $_GET['course_id'] ?? null;

if (!$quiz_id || !$course_id) {
    header("Location: teacher_dashboard.php");
    exit();
}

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

// Get all attempts for this quiz with student info
$attempts_stmt = $conn->prepare("
    SELECT qa.*, u.fullname, u.student_number
    FROM quiz_attempts qa
    JOIN users u ON qa.student_id = u.id
    WHERE qa.quiz_id = ?
    ORDER BY qa.id DESC
");

if (!$attempts_stmt) {
    die("Prepare failed: " . $conn->error);
}

$attempts_stmt->bind_param("i", $quiz_id);
$attempts_stmt->execute();
$attempts_result = $attempts_stmt->get_result();
$attempts = [];
while ($row = $attempts_result->fetch_assoc()) {
    $attempts[] = $row;
}

// Get all questions for this quiz
$q_stmt = $conn->prepare("SELECT id, question_text, question_type FROM quiz_questions WHERE quiz_id = ? ORDER BY id");
$q_stmt->bind_param("i", $quiz_id);
$q_stmt->execute();
$all_questions = $q_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Calculate statistics
$total_attempts = count($attempts);
$avg_score = 0;
$highest_score = 0;
$lowest_score = 100;

if ($total_attempts > 0) {
    $sum = 0;
    foreach ($attempts as $attempt) {
        if ($attempt['total_questions'] > 0) {
            $percentage = ($attempt['score'] / $attempt['total_questions']) * 100;
            $sum += $percentage;
            if ($percentage > $highest_score) $highest_score = $percentage;
            if ($percentage < $lowest_score) $lowest_score = $percentage;
        }
    }
    $avg_score = $sum / $total_attempts;
}

// Fetch per-question answers for each attempt
$attempt_answers = []; // attempt_id => [ question_id => answer_data ]
foreach ($attempts as $attempt) {
    $ans_stmt = $conn->prepare("
        SELECT qaa.*, qq.question_text, qq.question_type
        FROM quiz_attempt_answers qaa
        JOIN quiz_questions qq ON qaa.question_id = qq.id
        WHERE qaa.attempt_id = ?
        ORDER BY qaa.question_id
    ");
    if ($ans_stmt) {
        $ans_stmt->bind_param("i", $attempt['id']);
        $ans_stmt->execute();
        $ans_res = $ans_stmt->get_result();
        $attempt_answers[$attempt['id']] = [];
        while ($ar = $ans_res->fetch_assoc()) {
            $attempt_answers[$attempt['id']][$ar['question_id']] = $ar;
        }
        $ans_stmt->close();
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Quiz Results - <?php echo htmlspecialchars($quiz['title']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #6A5AE0;
            --success: #34a853;
            --danger: #ea4335;
            --warning: #fbbc04;
            --light-bg: #FAFAFF;
        }
        body {
            background: var(--light-bg);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .navbar {
            background: white;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            padding: 15px 0;
            margin-bottom: 30px;
            border-bottom: 3px solid var(--primary);
        }
        .navbar h5 {
            margin: 0;
            color: var(--primary);
            font-weight: 600;
        }
        .back-btn {
            color: var(--primary);
            text-decoration: none;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .back-btn:hover { color: #4F8CFF; }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 14px;
            box-shadow: 0 4px 18px rgba(106,90,224,0.07);
            text-align: center;
            border: 1.5px solid #E6E9FF;
        }
        .stat-card h3 {
            font-size: 2rem;
            font-weight: 700;
            margin: 10px 0;
        }
        .stat-card.primary h3 { color: var(--primary); }
        .stat-card.success h3 { color: var(--success); }
        .stat-card.danger h3 { color: var(--danger); }
        .stat-card.warning h3 { color: var(--warning); }
        .card {
            border: none;
            box-shadow: 0 4px 18px rgba(106,90,224,0.07);
            border-radius: 14px;
            margin-bottom: 20px;
            border: 1.5px solid #E6E9FF;
        }
        .card-header {
            background: #FAFAFF;
            border-bottom: 1.5px solid #E6E9FF;
            padding: 15px 20px;
            font-weight: 600;
            border-radius: 14px 14px 0 0 !important;
            color: var(--primary);
        }
        .table { margin-bottom: 0; }
        .badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: 600;
        }
        .badge.perfect { background: var(--success); color: white; }
        .badge.good { background: var(--primary); color: white; }
        .badge.fair { background: var(--warning); color: white; }
        .badge.poor { background: var(--danger); color: white; }
        /* Per-question breakdown */
        .student-answers-row td { padding: 0 !important; }
        .answers-breakdown {
            background: #FAFAFF;
            border-top: 1px solid #E6E9FF;
            padding: 16px 20px;
        }
        .answer-row {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 8px 0;
            border-bottom: 1px solid #E6E9FF;
        }
        .answer-row:last-child { border-bottom: none; }
        .answer-status {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
            flex-shrink: 0;
            margin-top: 2px;
        }
        .answer-status.correct { background: #DCFCE7; color: #15803D; }
        .answer-status.wrong { background: #FEE2E2; color: #DC2626; }
        .answer-status.unanswered { background: #F3F4F6; color: #6B7280; }
        .answer-detail { flex: 1; }
        .answer-question { font-weight: 600; font-size: 0.88rem; color: #14172B; margin-bottom: 4px; }
        .answer-given { font-size: 0.82rem; color: #5A5980; }
        .answer-correct { font-size: 0.82rem; color: var(--success); font-weight: 600; }
        .btn-toggle-answers {
            background: #F3F0FF;
            color: var(--primary);
            border: 1px solid #E6E9FF;
            border-radius: 8px;
            padding: 4px 12px;
            font-size: 0.78rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }
        .btn-toggle-answers:hover {
            background: var(--primary);
            color: white;
        }
        .no-answers-note {
            font-size: 0.82rem;
            color: #9CA3AF;
            font-style: italic;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar">
        <div class="container">
            <a href="teacher_quizzes.php?course_id=<?php echo $course_id; ?>" class="back-btn">
                <i class="fas fa-arrow-left"></i> Back to Quizzes
            </a>
            <h5 style="margin-top: 10px;"><i class="fas fa-chart-bar"></i> Quiz Results - <?php echo htmlspecialchars($quiz['title']); ?></h5>
        </div>
    </nav>

    <div class="container">
        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card primary">
                <i class="fas fa-users" style="font-size: 2rem; color: var(--primary);"></i>
                <h3><?php echo $total_attempts; ?></h3>
                <p class="text-muted mb-0">Total Attempts</p>
            </div>
            <div class="stat-card success">
                <i class="fas fa-chart-line" style="font-size: 2rem; color: var(--success);"></i>
                <h3><?php echo number_format($avg_score, 1); ?>%</h3>
                <p class="text-muted mb-0">Average Score</p>
            </div>
            <div class="stat-card warning">
                <i class="fas fa-trophy" style="font-size: 2rem; color: var(--warning);"></i>
                <h3><?php echo number_format($highest_score, 1); ?>%</h3>
                <p class="text-muted mb-0">Highest Score</p>
            </div>
            <div class="stat-card danger">
                <i class="fas fa-arrow-down" style="font-size: 2rem; color: var(--danger);"></i>
                <h3><?php echo $total_attempts > 0 ? number_format($lowest_score, 1) : '0'; ?>%</h3>
                <p class="text-muted mb-0">Lowest Score</p>
            </div>
        </div>

        <!-- Attempts Table -->
        <div class="card">
            <div class="card-header">
                <i class="fas fa-list"></i> All Student Attempts
                <small class="text-muted ms-2" style="font-weight:400;">(Click "View Answers" to see per-question breakdown)</small>
            </div>
            <div class="card-body p-0">
                <?php if ($total_attempts > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Student</th>
                                    <th>Student Number</th>
                                    <th>Score</th>
                                    <th>Percentage</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Details</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($attempts as $attempt): ?>
                                    <?php
                                    $percentage = $attempt['total_questions'] > 0 
                                        ? ($attempt['score'] / $attempt['total_questions']) * 100 
                                        : 0;
                                    $badge_class = 'poor';
                                    $status_text = 'Needs Improvement';
                                    if ($percentage >= 90) {
                                        $badge_class = 'perfect';
                                        $status_text = 'Excellent';
                                    } elseif ($percentage >= 75) {
                                        $badge_class = 'good';
                                        $status_text = 'Good';
                                    } elseif ($percentage >= 60) {
                                        $badge_class = 'fair';
                                        $status_text = 'Fair';
                                    }
                                    $attempt_ans = $attempt_answers[$attempt['id']] ?? [];
                                    ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($attempt['fullname']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($attempt['student_number'] ?? '—'); ?></td>
                                        <td><?php echo $attempt['score']; ?> / <?php echo $attempt['total_questions']; ?></td>
                                        <td><strong><?php echo number_format($percentage, 1); ?>%</strong></td>
                                        <td><span class="badge <?php echo $badge_class; ?>"><?php echo $status_text; ?></span></td>
                                        <td><?php echo isset($attempt['created_at']) ? date('M d, Y', strtotime($attempt['created_at'])) : '—'; ?></td>
                                        <td>
                                            <?php if (!empty($attempt_ans)): ?>
                                                <button class="btn-toggle-answers" onclick="toggleAnswers(<?php echo $attempt['id']; ?>)">
                                                    <i class="fas fa-search"></i> View Answers
                                                </button>
                                            <?php else: ?>
                                                <span class="no-answers-note">No detail data</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php if (!empty($attempt_ans)): ?>
                                    <tr id="answers-<?php echo $attempt['id']; ?>" class="student-answers-row" style="display:none;">
                                        <td colspan="7">
                                            <div class="answers-breakdown">
                                                <strong style="color:var(--primary); font-size:0.9rem; display:block; margin-bottom:12px;">
                                                    <i class="fas fa-clipboard-list"></i> Per-Question Breakdown: <?php echo htmlspecialchars($attempt['fullname']); ?>
                                                </strong>
                                                <?php foreach ($all_questions as $qi => $q_info): ?>
                                                    <?php 
                                                    $ans_data = $attempt_ans[$q_info['id']] ?? null;
                                                    $is_corr = $ans_data['is_correct'] ?? null;
                                                    $student_ans = $ans_data['student_answer'] ?? null;
                                                    $correct_ans = $ans_data['correct_answer'] ?? '';
                                                    ?>
                                                    <div class="answer-row">
                                                        <?php if ($ans_data === null): ?>
                                                            <div class="answer-status unanswered"><i class="fas fa-minus"></i></div>
                                                        <?php elseif ($is_corr): ?>
                                                            <div class="answer-status correct"><i class="fas fa-check"></i></div>
                                                        <?php else: ?>
                                                            <div class="answer-status wrong"><i class="fas fa-times"></i></div>
                                                        <?php endif; ?>
                                                        <div class="answer-detail">
                                                            <div class="answer-question">Q<?php echo $qi + 1; ?>: <?php echo htmlspecialchars($q_info['question_text']); ?></div>
                                                            <?php if ($ans_data !== null): ?>
                                                                <div class="answer-given">
                                                                    <span style="color:#9CA3AF;">Student answered:</span>
                                                                    <strong style="color:<?php echo $is_corr ? 'var(--success)' : 'var(--danger)'; ?>;">
                                                                        <?php echo htmlspecialchars($student_ans); ?>
                                                                    </strong>
                                                                </div>
                                                                <?php if (!$is_corr && $correct_ans): ?>
                                                                    <div class="answer-correct">
                                                                        <i class="fas fa-check-circle"></i> Correct answer: <?php echo htmlspecialchars($correct_ans); ?>
                                                                    </div>
                                                                <?php endif; ?>
                                                            <?php else: ?>
                                                                <div class="answer-given" style="color:#9CA3AF;">No answer recorded for this question.</div>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="p-4 text-center text-muted">
                        <i class="fas fa-inbox fa-3x mb-3"></i>
                        <p>No students have attempted this quiz yet.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleAnswers(attemptId) {
            const row = document.getElementById('answers-' + attemptId);
            if (!row) return;
            const isHidden = row.style.display === 'none';
            row.style.display = isHidden ? 'table-row' : 'none';
            // Update button text
            const btn = event.target.closest('.btn-toggle-answers');
            if (btn) {
                btn.innerHTML = isHidden 
                    ? '<i class="fas fa-chevron-up"></i> Hide Answers' 
                    : '<i class="fas fa-search"></i> View Answers';
            }
        }
    </script>
</body>
</html>
