<?php
session_start();
include __DIR__ . '/../config/db.php';

// Check teacher logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: /capstone/pages/auth/login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$quiz_id = $_GET['quiz_id'] ?? null;
$course_id = $_GET['course_id'] ?? null;

if (!$quiz_id || !$course_id) {
    header("Location: /capstone/pages/teacher/dashboard.php");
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

// Get all attempts for this quiz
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
$attempts = $attempts_stmt->get_result();

// Calculate statistics
$total_attempts = $attempts->num_rows;
$avg_score = 0;
$highest_score = 0;
$lowest_score = 100;

if ($total_attempts > 0) {
    $attempts->data_seek(0);
    $sum = 0;
    while ($attempt = $attempts->fetch_assoc()) {
        $percentage = ($attempt['score'] / $attempt['total_questions']) * 100;
        $sum += $percentage;
        if ($percentage > $highest_score) $highest_score = $percentage;
        if ($percentage < $lowest_score) $lowest_score = $percentage;
    }
    $avg_score = $sum / $total_attempts;
    $attempts->data_seek(0);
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
            --primary: #1a73e8;
            --success: #34a853;
            --danger: #ea4335;
            --light-bg: #f8f9fa;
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
        .back-btn:hover {
            color: #1557b0;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            text-align: center;
        }
        .stat-card h3 {
            font-size: 2rem;
            font-weight: 700;
            margin: 10px 0;
        }
        .stat-card.primary h3 { color: var(--primary); }
        .stat-card.success h3 { color: var(--success); }
        .stat-card.danger h3 { color: var(--danger); }
        .stat-card.warning h3 { color: #fbbc04; }
        .card {
            border: none;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .card-header {
            background: var(--light-bg);
            border-bottom: 1px solid #dee2e6;
            padding: 15px 20px;
            font-weight: 600;
            border-radius: 8px 8px 0 0 !important;
        }
        .table {
            margin-bottom: 0;
        }
        .badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: 600;
        }
        .badge.perfect { background: var(--success); color: white; }
        .badge.good { background: var(--primary); color: white; }
        .badge.fair { background: #fbbc04; color: white; }
        .badge.poor { background: var(--danger); color: white; }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar">
        <div class="container">
            <a href="/capstone/pages/teacher/quizzes.php?course_id=<?php echo $course_id; ?>" class="back-btn">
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
                <i class="fas fa-trophy" style="font-size: 2rem; color: #fbbc04;"></i>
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
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($attempt = $attempts->fetch_assoc()): ?>
                                    <?php
                                    $percentage = ($attempt['score'] / $attempt['total_questions']) * 100;
                                    $badge_class = 'poor';
                                    $status_text = 'Needs Improvement';
                                    if ($percentage >= 90) {
                                        $badge_class = 'perfect';
                                        $status_text = 'Perfect/Excellent';
                                    } elseif ($percentage >= 75) {
                                        $badge_class = 'good';
                                        $status_text = 'Good';
                                    } elseif ($percentage >= 60) {
                                        $badge_class = 'fair';
                                        $status_text = 'Fair';
                                    }
                                    ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($attempt['fullname']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($attempt['student_number']); ?></td>
                                        <td><?php echo $attempt['score']; ?> / <?php echo $attempt['total_questions']; ?></td>
                                        <td><strong><?php echo number_format($percentage, 1); ?>%</strong></td>
                                        <td><span class="badge <?php echo $badge_class; ?>"><?php echo $status_text; ?></span></td>
                                        <td>-</td>
                                    </tr>
                                <?php endwhile; ?>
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
</body>
</html>
