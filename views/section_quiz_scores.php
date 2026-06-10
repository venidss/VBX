<?php
session_start();
include __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: /capstone/pages/auth/login.php");
    exit();
}

$quiz_id = (int) ($_GET['quiz_id'] ?? 0);
$section_id = (int) ($_GET['section_id'] ?? 0);
$lesson_filter = (int) ($_GET['lesson'] ?? 0);

// Build score query
$where_parts = [];
$params = [];
$types = '';

if ($quiz_id) {
    $where_parts[] = "sqa.section_quiz_id = ?";
    $params[] = &$quiz_id;
    $types .= 'i';
}
if ($section_id) {
    $where_parts[] = "sq.section_id = ?";
    $params[] = &$section_id;
    $types .= 'i';
}
if ($lesson_filter) {
    $where_parts[] = "ls.lesson_number = ?";
    $params[] = &$lesson_filter;
    $types .= 'i';
}

$where = $where_parts ? "WHERE " . implode(" AND ", $where_parts) : "";

$sql = "SELECT u.fullname, u.username, ls.lesson_number, ls.section_number, ls.title AS section_title,
        sq.title AS quiz_title, sq.pass_score,
        sqa.score, sqa.total_questions,
        ROUND(sqa.score/sqa.total_questions*100) AS percent,
        sqa.passed, sqa.attempted_at
    FROM section_quiz_attempts sqa
    JOIN users u ON u.id = sqa.student_id
    JOIN section_quizzes sq ON sq.id = sqa.section_quiz_id
    JOIN lesson_sections ls ON ls.id = sq.section_id
    $where
    ORDER BY ls.lesson_number, ls.section_number, sqa.attempted_at DESC";

$stmt = $conn->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Distinct lessons for filter
$lessons = $conn->query("SELECT DISTINCT lesson_number FROM lesson_sections ORDER BY lesson_number")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Section Quiz Scores — Teacher View</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #1a73e8;
            --green: #1a5c2a
        }

        body {
            background: #f8f9fa;
            font-family: 'Segoe UI', sans-serif
        }

        .navbar {
            background: #fff;
            box-shadow: 0 2px 8px rgba(0, 0, 0, .08);
            padding: 14px 0
        }

        .navbar h5 {
            margin: 0;
            color: var(--primary);
            font-weight: 700
        }

        .table thead {
            background: var(--primary);
            color: #fff
        }

        .table thead th {
            font-weight: 600;
            font-size: .85rem;
            white-space: nowrap
        }

        .badge-pass {
            background: #dcfce7;
            color: #166534;
            font-size: .75rem;
            padding: 3px 8px;
            border-radius: 20px;
            font-weight: 700
        }

        .badge-fail {
            background: #fee2e2;
            color: #991b1b;
            font-size: .75rem;
            padding: 3px 8px;
            border-radius: 20px;
            font-weight: 700
        }

        .score-bar {
            height: 6px;
            border-radius: 3px;
            background: #e5e7eb;
            overflow: hidden;
            margin-top: 3px
        }

        .score-fill {
            height: 100%;
            border-radius: 3px;
            transition: width .4s
        }

        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, .07)
        }

        .stat-box {
            background: #fff;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, .06);
            text-align: center
        }

        .stat-box .num {
            font-size: 2rem;
            font-weight: 800;
            color: var(--primary)
        }

        .stat-box .lbl {
            font-size: .78rem;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: .06em
        }
    </style>
</head>

<body>
    <nav class="navbar">
        <div class="container d-flex align-items-center justify-content-between">
            <a href="/capstone/pages/teacher/lesson_sections.php" class="text-decoration-none text-primary me-3"><i
                    class="fas fa-arrow-left"></i> Back to Sections</a>
            <h5><i class="fas fa-chart-bar me-2"></i>Section Quiz Scores</h5>
            <span class="text-muted" style="font-size:.8rem">Teacher View Only</span>
        </div>
    </nav>

    <div class="container py-4">
        <!-- Stat boxes -->
        <?php
        $total_attempts = count($rows);
        $passed_count = count(array_filter($rows, fn($r) => $r['passed']));
        $avg_pct = $total_attempts ? round(array_sum(array_column($rows, 'percent')) / $total_attempts) : 0;
        ?>
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="stat-box">
                    <div class="num">
                        <?= $total_attempts ?>
                    </div>
                    <div class="lbl">Total Attempts</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-box">
                    <div class="num" style="color:#166534">
                        <?= $passed_count ?>
                    </div>
                    <div class="lbl">Passed</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-box">
                    <div class="num" style="color:#991b1b">
                        <?= $total_attempts - $passed_count ?>
                    </div>
                    <div class="lbl">Failed</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-box">
                    <div class="num">
                        <?= $avg_pct ?>%
                    </div>
                    <div class="lbl">Avg Score</div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="card mb-4">
            <div class="card-body py-3">
                <form method="GET" class="d-flex flex-wrap gap-3 align-items-end">
                    <div>
                        <label class="form-label mb-1" style="font-size:.82rem;font-weight:600">Filter by Lesson</label>
                        <select name="lesson" class="form-select form-select-sm" style="min-width:140px">
                            <option value="">All Lessons</option>
                            <?php foreach ($lessons as $l): ?>
                                <option value="<?= $l['lesson_number'] ?>" <?= $lesson_filter == $l['lesson_number'] ? 'selected' : '' ?>>Lesson
                                    <?= $l['lesson_number'] ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-filter me-1"></i>Apply
                        Filter</button>
                    <a href="/capstone/views/section_quiz_scores.php" class="btn btn-sm btn-outline-secondary">Clear</a>
                </form>
            </div>
        </div>

        <!-- Table -->
        <div class="card">
            <div class="card-body p-0">
                <?php if (empty($rows)): ?>
                    <div class="p-4 text-center text-muted">
                        <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                        No quiz attempts recorded yet.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Student</th>
                                    <th>Lesson</th>
                                    <th>Section</th>
                                    <th>Quiz</th>
                                    <th>Score</th>
                                    <th>Result</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($rows as $r): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-semibold" style="font-size:.85rem">
                                                <?= htmlspecialchars($r['fullname']) ?>
                                            </div>
                                            <small class="text-muted">
                                                <?= htmlspecialchars($r['username']) ?>
                                            </small>
                                        </td>
                                        <td><span class="badge bg-primary">L
                                                <?= $r['lesson_number'] ?>
                                            </span></td>
                                        <td style="font-size:.82rem">
                                            <?= htmlspecialchars(substr($r['section_title'], 0, 35)) ?>
                                            <?= strlen($r['section_title']) > 35 ? '…' : '' ?>
                                        </td>
                                        <td style="font-size:.82rem">
                                            <?= htmlspecialchars($r['quiz_title']) ?>
                                        </td>
                                        <td style="min-width:100px">
                                            <div style="font-size:.82rem;font-weight:700">
                                                <?= $r['score'] ?>/
                                                <?= $r['total_questions'] ?> (
                                                <?= $r['percent'] ?>%)
                                            </div>
                                            <div class="score-bar">
                                                <div class="score-fill"
                                                    style="width:<?= min($r['percent'], 100) ?>%;background:<?= $r['passed'] ? '#22c55e' : '#f87171' ?>">
                                                </div>
                                            </div>
                                            <small class="text-muted" style="font-size:.7rem">Pass:
                                                <?= $r['pass_score'] ?>%
                                            </small>
                                        </td>
                                        <td><span class="<?= $r['passed'] ? 'badge-pass' : 'badge-fail' ?>">
                                                <?= $r['passed'] ? 'PASSED' : 'FAILED' ?>
                                            </span></td>
                                        <td style="font-size:.78rem;white-space:nowrap">
                                            <?= date('M d, Y H:i', strtotime($r['attempted_at'])) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>