<?php
session_start();
include __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['teacher', 'admin'])) {
    header("Location: " . BASE_URL . "pages/auth/login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$uStmt = $conn->prepare("SELECT fullname FROM users WHERE id=?");
$uStmt->bind_param("i", $teacher_id);
$uStmt->execute();
$teacher_name = $uStmt->get_result()->fetch_assoc()['fullname'] ?? 'Teacher';

$quiz_id = (int) ($_GET['quiz_id'] ?? 0);
$section_id = (int) ($_GET['section_id'] ?? 0);
$lesson_filter = (int) ($_GET['lesson'] ?? 0);

// Build score query — always filter by teacher's enrolled students
$where_parts = [];
$params = [];
$types = '';

// Only show students enrolled in this teacher's courses (skip filter for admin)
if ($_SESSION['role'] === 'teacher') {
    $where_parts[] = "EXISTS (
        SELECT 1 FROM enrollments e
        JOIN courses c ON c.id = e.course_id
        WHERE e.student_id = sqa.student_id
          AND c.teacher_id = ?
    )";
    $params[] = $teacher_id;
    $types .= 'i';
}

if ($quiz_id) {
    $where_parts[] = "sqa.section_quiz_id = ?";
    $params[] = $quiz_id;
    $types .= 'i';
}
if ($section_id) {
    $where_parts[] = "sq.section_id = ?";
    $params[] = $section_id;
    $types .= 'i';
}
if ($lesson_filter) {
    $where_parts[] = "ls.lesson_number = ?";
    $params[] = $lesson_filter;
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

$total_attempts = count($rows);
$passed_count = count(array_filter($rows, fn($r) => $r['passed']));
$failed_count = $total_attempts - $passed_count;
$avg_pct = $total_attempts ? round(array_sum(array_column($rows, 'percent')) / $total_attempts) : 0;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Section Quiz Scores | VB EXPLORER</title>
    <?php include __DIR__ . '/../pages/teacher/includes/sidebar.php'; ?>
    <style>
        :root {
            --primary-color: #6A5AE0;
            --secondary-color: #4F8CFF;
            --bg-color: #FAFAFF;
        }

        html,
        body {
            height: 100%;
            background: var(--bg-color);
        }

        .content {
            flex: 1;
            padding: 1.25rem 1.75rem;
            overflow-y: auto;
        }

        /* Banner */
        .sq-banner {
            background: linear-gradient(135deg, #6A5AE0 0%, #7B61FF 50%, #4F8CFF 100%);
            border-radius: 16px;
            padding: 1.5rem 1.75rem;
            margin-bottom: 1.5rem;
            color: #fff;
            box-shadow: 0 8px 24px rgba(106, 90, 224, 0.2);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1rem;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .sq-banner h1 {
            font-size: 1.35rem;
            font-weight: 700;
            margin: 0 0 0.3rem 0;
            display: flex;
            align-items: center;
            gap: 0.55rem;
        }

        .sq-banner p {
            font-size: 0.88rem;
            opacity: 0.9;
            margin: 0;
        }

        .back-link-btn {
            background: rgba(255, 255, 255, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: #fff;
            text-decoration: none;
            padding: 0.45rem 1rem;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.8rem;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            transition: all 0.2s;
        }

        .back-link-btn:hover {
            background: rgba(255, 255, 255, 0.3);
            color: #fff;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 1.25rem;
            margin-bottom: 1.5rem;
        }

        .stat-card {
            background: #fff;
            border-radius: 14px;
            padding: 1.25rem;
            border: 1.5px solid #E6E9FF;
            box-shadow: 0 4px 15px rgba(106, 90, 224, 0.05);
            display: flex;
            align-items: center;
            gap: 1rem;
            transition: transform 0.2s;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            border-color: #6A5AE0;
        }

        .stat-icon {
            width: 46px;
            height: 46px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            flex-shrink: 0;
        }

        .stat-info {
            display: flex;
            flex-direction: column;
        }

        .stat-val {
            font-size: 1.45rem;
            font-weight: 800;
            color: #14172B;
            line-height: 1.2;
        }

        .stat-lbl {
            font-size: 0.76rem;
            color: #5A5980;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        /* Filter Box */
        .filter-panel {
            background: #fff;
            border-radius: 14px;
            padding: 1rem 1.25rem;
            margin-bottom: 1.5rem;
            border: 1.5px solid #E6E9FF;
            box-shadow: 0 4px 15px rgba(106, 90, 224, 0.04);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .filter-form {
            display: flex;
            align-items: center;
            gap: 0.85rem;
            flex-wrap: wrap;
            width: 100%;
        }

        .filter-group {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .filter-label {
            font-size: 0.85rem;
            font-weight: 600;
            color: #14172B;
            white-space: nowrap;
        }

        .filter-select {
            padding: 0.45rem 0.85rem;
            border-radius: 8px;
            border: 1.5px solid #E6E9FF;
            font-size: 0.85rem;
            font-family: inherit;
            outline: none;
            background: #FAFAFF;
            color: #14172B;
        }

        .filter-select:focus {
            border-color: #6A5AE0;
        }

        .btn-apply {
            background: linear-gradient(135deg, #6A5AE0, #4F8CFF);
            color: #fff;
            border: none;
            padding: 0.45rem 1rem;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
        }

        .btn-clear {
            background: #F3F0FF;
            color: #6A5AE0;
            text-decoration: none;
            padding: 0.45rem 1rem;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        /* Table Card */
        .table-panel {
            background: #fff;
            border-radius: 14px;
            border: 1.5px solid #E6E9FF;
            box-shadow: 0 4px 20px rgba(106, 90, 224, 0.05);
            overflow: hidden;
        }

        .table-responsive {
            width: 100%;
            overflow-x: auto;
        }

        table.tbl-custom {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        table.tbl-custom th {
            background: #F8FAFC;
            color: #5A5980;
            font-size: 0.78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            padding: 0.85rem 1.1rem;
            border-bottom: 1.5px solid #E6E9FF;
        }

        table.tbl-custom td {
            padding: 0.85rem 1.1rem;
            font-size: 0.86rem;
            color: #14172B;
            border-bottom: 1px solid #F1F5F9;
            vertical-align: middle;
        }

        table.tbl-custom tr:hover td {
            background: #FAFAFF;
        }

        .badge-lesson {
            background: #F3F0FF;
            color: #6A5AE0;
            font-size: 0.75rem;
            font-weight: 700;
            padding: 0.25rem 0.6rem;
            border-radius: 6px;
        }

        .badge-pass {
            background: #DCFCE7;
            color: #15803D;
            font-size: 0.72rem;
            font-weight: 700;
            padding: 0.25rem 0.65rem;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
        }

        .badge-fail {
            background: #FEE2E2;
            color: #B91C1C;
            font-size: 0.72rem;
            font-weight: 700;
            padding: 0.25rem 0.65rem;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
        }

        .score-bar-wrap {
            width: 110px;
            height: 6px;
            background: #E2E8F0;
            border-radius: 3px;
            overflow: hidden;
            margin-top: 4px;
        }

        .score-bar-fill {
            height: 100%;
            border-radius: 3px;
            transition: width 0.3s;
        }
    </style>
</head>

<body>
    <div class="main">
        <div class="topbar">
            <div class="topbar-left">
                <h1>Section Quiz Scores</h1>
                <p>Student Performance & Assessment Analytics</p>
            </div>
            <a href="<?= BASE_URL ?>pages/auth/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i>
                Logout</a>
        </div>

        <div class="content">
            <!-- Hero Banner -->
            <div class="sq-banner">
                <div>
                    <h1><i class="fas fa-chart-bar"></i> Quiz Analytics & Student Scores</h1>
                    <p>Comprehensive breakdown of student scores, completion rates, and pass/fail metrics across all
                        interactive lesson sections.</p>
                </div>
                <a href="<?= BASE_URL ?>pages/teacher/lesson_sections.php" class="back-link-btn">
                    <i class="fas fa-arrow-left"></i> Back to Sections
                </a>
            </div>

            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon" style="background:#F3F0FF; color:#6A5AE0;">
                        <i class="fas fa-clipboard-list"></i>
                    </div>
                    <div class="stat-info">
                        <span class="stat-val"><?= $total_attempts ?></span>
                        <span class="stat-lbl">Total Attempts</span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon" style="background:#DCFCE7; color:#16a34a;">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-info">
                        <span class="stat-val" style="color:#16a34a;"><?= $passed_count ?></span>
                        <span class="stat-lbl">Passed Quizzes</span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon" style="background:#FEE2E2; color:#ef4444;">
                        <i class="fas fa-times-circle"></i>
                    </div>
                    <div class="stat-info">
                        <span class="stat-val" style="color:#ef4444;"><?= $failed_count ?></span>
                        <span class="stat-lbl">Failed Quizzes</span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon" style="background:#FEF9C3; color:#ca8a04;">
                        <i class="fas fa-percentage"></i>
                    </div>
                    <div class="stat-info">
                        <span class="stat-val" style="color:#ca8a04;"><?= $avg_pct ?>%</span>
                        <span class="stat-lbl">Average Score</span>
                    </div>
                </div>
            </div>

            <!-- Filter Panel -->
            <div class="filter-panel">
                <form method="GET" class="filter-form">
                    <div class="filter-group">
                        <label class="filter-label"><i class="fas fa-filter" style="color:#6A5AE0"></i> Filter by
                            Lesson:</label>
                        <select name="lesson" class="filter-select">
                            <option value="">All Lessons</option>
                            <?php foreach ($lessons as $l): ?>
                                <option value="<?= $l['lesson_number'] ?>" <?= $lesson_filter == $l['lesson_number'] ? 'selected' : '' ?>>
                                    Lesson <?= $l['lesson_number'] ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <button type="submit" class="btn-apply"><i class="fas fa-check"></i> Apply</button>
                    <?php if ($lesson_filter): ?>
                        <a href="<?= BASE_URL ?>views/section_quiz_scores.php" class="btn-clear">Reset</a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Data Table Card -->
            <div class="table-panel">
                <?php if (empty($rows)): ?>
                    <div style="padding:3rem; text-align:center; color:#5A5980;">
                        <i class="fas fa-inbox"
                            style="font-size:2.5rem; margin-bottom:0.75rem; color:#cbd5e1; display:block;"></i>
                        <h4 style="font-size:1rem; font-weight:700; color:#14172B; margin-bottom:0.25rem;">No Quiz Attempts
                            Found</h4>
                        <p style="font-size:0.85rem; margin:0;">Student quiz submissions will automatically appear here once
                            completed.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="tbl-custom">
                            <thead>
                                <tr>
                                    <th>Student</th>
                                    <th>Lesson</th>
                                    <th>Section Title</th>
                                    <th>Quiz Name</th>
                                    <th>Score & Progress</th>
                                    <th>Status</th>
                                    <th>Submitted Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($rows as $r): ?>
                                    <tr>
                                        <td>
                                            <div style="font-weight:700; color:#14172B; font-size:0.88rem;">
                                                <?= htmlspecialchars($r['fullname']) ?>
                                            </div>
                                            <small style="color:#5A5980; font-size:0.75rem;">
                                                @<?= htmlspecialchars($r['username']) ?>
                                            </small>
                                        </td>
                                        <td>
                                            <span class="badge-lesson">Lesson <?= $r['lesson_number'] ?></span>
                                        </td>
                                        <td style="max-width:240px; font-weight:500;">
                                            <?= htmlspecialchars(substr($r['section_title'], 0, 40)) ?>
                                            <?= strlen($r['section_title']) > 40 ? '…' : '' ?>
                                        </td>
                                        <td style="font-weight:600; color:#6A5AE0;">
                                            <?= htmlspecialchars($r['quiz_title']) ?>
                                        </td>
                                        <td>
                                            <div style="font-weight:700; font-size:0.85rem; color:#14172B;">
                                                <?= $r['score'] ?> / <?= $r['total_questions'] ?> (<?= $r['percent'] ?>%)
                                            </div>
                                            <div class="score-bar-wrap">
                                                <div class="score-bar-fill"
                                                    style="width:<?= min($r['percent'], 100) ?>%; background:<?= $r['passed'] ? '#16a34a' : '#ef4444' ?>;">
                                                </div>
                                            </div>
                                            <div style="font-size:0.7rem; color:#5A5980; margin-top:2px;">
                                                Required: <?= $r['pass_score'] ?>%
                                            </div>
                                        </td>
                                        <td>
                                            <?php if ($r['passed']): ?>
                                                <span class="badge-pass"><i class="fas fa-check"></i> PASSED</span>
                                            <?php else: ?>
                                                <span class="badge-fail"><i class="fas fa-times"></i> FAILED</span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="font-size:0.8rem; color:#5A5980; white-space:nowrap;">
                                            <?= date('M d, Y • h:i A', strtotime($r['attempted_at'])) ?>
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
</body>

</html>