<?php
session_start();
include __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: /capstone/pages/auth/login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$course_id = $_GET['course_id'] ?? null;
$feedback_type = $_GET['type'] ?? 'lectures'; // 'lectures' or 'activities'

if (!$course_id) {
    header("Location: /capstone/pages/teacher/dashboard.php");
    exit();
}

// Verify teacher owns this course
$stmt = $conn->prepare("SELECT id, course_name FROM courses WHERE id = ? AND teacher_id = ?");
$stmt->bind_param("ii", $course_id, $teacher_id);
$stmt->execute();
$course_result = $stmt->get_result();
if ($course_result->num_rows === 0) {
    header("Location: /capstone/pages/teacher/dashboard.php");
    exit();
}
$course = $course_result->fetch_assoc();

// Fetch feedback based on type
if ($feedback_type === 'lectures') {
    $sql = "SELECT 
                l.id,
                l.title,
                AVG(lf.rating) as avg_rating,
                COUNT(lf.id) as total_feedback,
                SUM(CASE WHEN lf.rating = 5 THEN 1 ELSE 0 END) as five_star,
                SUM(CASE WHEN lf.rating = 4 THEN 1 ELSE 0 END) as four_star,
                SUM(CASE WHEN lf.rating = 3 THEN 1 ELSE 0 END) as three_star,
                SUM(CASE WHEN lf.rating = 2 THEN 1 ELSE 0 END) as two_star,
                SUM(CASE WHEN lf.rating = 1 THEN 1 ELSE 0 END) as one_star
            FROM lectures l
            LEFT JOIN lecture_feedback lf ON l.id = lf.lecture_id
            WHERE l.course_id = ?
            GROUP BY l.id, l.title
            ORDER BY l.id ASC";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $course_id);
    $stmt->execute();
    $feedback = $stmt->get_result();
} else {
    $sql = "SELECT 
                a.id,
                a.title,
                AVG(af.rating) as avg_rating,
                COUNT(af.id) as total_feedback,
                SUM(CASE WHEN af.rating = 5 THEN 1 ELSE 0 END) as five_star,
                SUM(CASE WHEN af.rating = 4 THEN 1 ELSE 0 END) as four_star,
                SUM(CASE WHEN af.rating = 3 THEN 1 ELSE 0 END) as three_star,
                SUM(CASE WHEN af.rating = 2 THEN 1 ELSE 0 END) as two_star,
                SUM(CASE WHEN af.rating = 1 THEN 1 ELSE 0 END) as one_star
            FROM activities a
            LEFT JOIN activity_feedback af ON a.id = af.activity_id
            WHERE a.course_id = ?
            GROUP BY a.id, a.title
            ORDER BY a.id ASC";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $course_id);
    $stmt->execute();
    $feedback = $stmt->get_result();
}

// Fetch detailed comments
if ($feedback_type === 'lectures') {
    $detail_sql = "SELECT 
                    u.fullname,
                    l.title,
                    lf.rating,
                    lf.comment,
                    lf.created_at
                FROM lecture_feedback lf
                JOIN lectures l ON lf.lecture_id = l.id
                JOIN users u ON lf.student_id = u.id
                WHERE l.course_id = ? AND lf.comment IS NOT NULL
                ORDER BY lf.created_at DESC
                LIMIT 20";
} else {
    $detail_sql = "SELECT 
                    u.fullname,
                    a.title,
                    af.rating,
                    af.comment,
                    af.created_at
                FROM activity_feedback af
                JOIN activities a ON af.activity_id = a.id
                JOIN users u ON af.student_id = u.id
                WHERE a.course_id = ? AND af.comment IS NOT NULL
                ORDER BY af.created_at DESC
                LIMIT 20";
}

$detail_stmt = $conn->prepare($detail_sql);
$detail_stmt->bind_param("i", $course_id);
$detail_stmt->execute();
$comments = $detail_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feedback Analytics - <?= htmlspecialchars($course['course_name']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #1a73e8;
            --success: #34a853;
            --danger: #ea4335;
            --warning: #fbbc04;
            --light-bg: #f8f9fa;
        }
        body {
            background-color: var(--light-bg);
            padding-top: 60px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .navbar {
            box-shadow: 0 2px 4px rgba(0,0,0,.1);
            background: white;
            border-bottom: 3px solid var(--primary);
        }
        .navbar-brand {
            color: var(--primary) !important;
            font-weight: 700;
            font-size: 1.3rem;
        }
        .btn-light {
            background: transparent;
            color: #6b7280;
            border: none;
            padding: 0.65rem 1rem;
            border-radius: 6px;
            transition: all 0.3s ease;
            font-weight: 600;
        }
        .btn-light:hover {
            color: var(--primary);
        }
        .page-header {
            background: white;
            padding: 1.5rem 2rem;
            margin-bottom: 2rem;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,.08);
            border-left: 5px solid var(--primary);
        }
        .page-header h1 {
            color: #1f2937;
            font-weight: 700;
            margin-bottom: 0.25rem;
            font-size: 1.8rem;
        }
        .feedback-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 8px rgba(0,0,0,.08);
            border: 1px solid #e5e7eb;
        }
        .feedback-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 1rem;
        }
        .rating-display {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        .rating-stars {
            font-size: 1.5rem;
            color: #fbbc04;
        }
        .rating-count {
            color: #6b7280;
            font-size: 0.9rem;
        }
        .star-bar {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 0.5rem;
        }
        .star-label {
            width: 60px;
            font-size: 0.85rem;
            color: #6b7280;
        }
        .bar-container {
            flex: 1;
            height: 8px;
            background: #e5e7eb;
            border-radius: 4px;
            overflow: hidden;
        }
        .bar-fill {
            height: 100%;
            background: linear-gradient(90deg, #fbbc04, #f5a600);
        }
        .comment-card {
            background: #f9fafb;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
            border-left: 4px solid var(--primary);
        }
        .comment-author {
            font-weight: 600;
            color: #1f2937;
            font-size: 0.95rem;
        }
        .comment-date {
            color: #6b7280;
            font-size: 0.85rem;
        }
        .comment-text {
            color: #374151;
            margin-top: 0.5rem;
            font-size: 0.95rem;
            line-height: 1.5;
        }
        .nav-tabs {
            border-bottom: 2px solid #e5e7eb;
        }
        .nav-link {
            color: #6b7280;
            border: none;
            border-bottom: 3px solid transparent;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .nav-link:hover {
            color: var(--primary);
        }
        .nav-link.active {
            color: var(--primary);
            border-bottom-color: var(--primary);
            background: none;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg fixed-top">
        <div class="container">
            <a class="navbar-brand" href="/capstone/pages/teacher/dashboard.php">
                <i class="fas fa-chalkboard-user"></i> Teacher Portal
            </a>
            <div class="ms-auto d-flex gap-2">
                <a href="/capstone/pages/teacher/course.php?id=<?= $course_id ?>" class="btn btn-light">
                    <i class="fas fa-arrow-left"></i> Back to Course
                </a>
                <a href="/capstone/pages/auth/logout.php" class="btn btn-light">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <div class="page-header">
            <h1><i class="fas fa-chart-line"></i> Feedback Analytics</h1>
            <p><?= htmlspecialchars($course['course_name']) ?></p>
        </div>

        <ul class="nav nav-tabs mb-4">
            <li class="nav-item">
                <a class="nav-link <?= $feedback_type === 'lectures' ? 'active' : '' ?>" href="?course_id=<?= $course_id ?>&type=lectures">
                    <i class="fas fa-book"></i> Lectures
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $feedback_type === 'activities' ? 'active' : '' ?>" href="?course_id=<?= $course_id ?>&type=activities">
                    <i class="fas fa-tasks"></i> Activities
                </a>
            </li>
        </ul>

        <div class="row">
            <div class="col-lg-8">
                <?php if ($feedback->num_rows > 0): ?>
                    <?php while ($item = $feedback->fetch_assoc()): ?>
                        <div class="feedback-card">
                            <div class="feedback-title">
                                <?= htmlspecialchars($item['title']) ?>
                            </div>
                            
                            <?php if ($item['total_feedback'] > 0): ?>
                                <div class="rating-display mb-3">
                                    <div class="rating-stars">
                                        <?php 
                                        $avg = round($item['avg_rating'], 1);
                                        for ($i = 0; $i < 5; $i++) {
                                            if ($i < floor($avg)) {
                                                echo '<i class="fas fa-star"></i>';
                                            } elseif ($i < $avg) {
                                                echo '<i class="fas fa-star-half-alt"></i>';
                                            } else {
                                                echo '<i class="far fa-star"></i>';
                                            }
                                        }
                                        ?>
                                    </div>
                                    <div>
                                        <strong><?= number_format($avg, 1) ?>/5.0</strong>
                                        <div class="rating-count"><?= $item['total_feedback'] ?> feedback</div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <?php 
                                    $stars = [
                                        5 => $item['five_star'],
                                        4 => $item['four_star'],
                                        3 => $item['three_star'],
                                        2 => $item['two_star'],
                                        1 => $item['one_star']
                                    ];
                                    
                                    foreach ($stars as $star => $count) {
                                        $percent = ($count / $item['total_feedback']) * 100;
                                    ?>
                                        <div class="star-bar">
                                            <div class="star-label"><?= $star ?> <i class="fas fa-star" style="color: #fbbc04;"></i></div>
                                            <div class="bar-container">
                                                <div class="bar-fill" style="width: <?= $percent ?>%"></div>
                                            </div>
                                            <div style="width: 40px; text-align: right; color: #6b7280; font-size: 0.85rem;"><?= $count ?></div>
                                        </div>
                                    <?php } ?>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-info mb-0">
                                        <i class="fas fa-info-circle"></i> No feedback received yet
                                </div>
                            <?php endif; ?>
                            
                                <?php
                                // Fetch recent comments for this specific lecture/activity item (per-item comments)
                                if ($feedback_type === 'lectures') {
                                    $comment_stmt = $conn->prepare("SELECT u.fullname, lf.rating, lf.comment, lf.created_at FROM lecture_feedback lf JOIN users u ON lf.student_id = u.id WHERE lf.lecture_id = ? AND lf.comment IS NOT NULL ORDER BY lf.created_at DESC LIMIT 5");
                                } else {
                                    $comment_stmt = $conn->prepare("SELECT u.fullname, af.rating, af.comment, af.created_at FROM activity_feedback af JOIN users u ON af.student_id = u.id WHERE af.activity_id = ? AND af.comment IS NOT NULL ORDER BY af.created_at DESC LIMIT 5");
                                }

                                if ($comment_stmt) {
                                    $comment_stmt->bind_param("i", $item['id']);
                                    $comment_stmt->execute();
                                    $lecture_comments = $comment_stmt->get_result();
                                } else {
                                    $lecture_comments = null;
                                }
                                ?>

                                <?php if ($lecture_comments && $lecture_comments->num_rows > 0): ?>
                                    <div class="mt-3">
                                        <div style="font-weight:700; margin-bottom:0.75rem;">Recent Comments for this item</div>
                                        <?php while ($lc = $lecture_comments->fetch_assoc()): ?>
                                            <div class="comment-card" style="margin-top:0.75rem;">
                                                <div class="comment-author">
                                                    <?= htmlspecialchars($lc['fullname']) ?>
                                                    <?php for ($i = 0; $i < $lc['rating']; $i++): ?>
                                                        <i class="fas fa-star" style="color: #fbbc04; font-size: 0.8rem;"></i>
                                                    <?php endfor; ?>
                                                </div>
                                                <div class="comment-date" style="font-size:0.9rem; color:#6b7280; margin-top:0.25rem;">
                                                    <?= date('M d, Y', strtotime($lc['created_at'])) ?>
                                                </div>
                                                <div class="comment-text" style="margin-top:0.5rem;">
                                                    <?= htmlspecialchars($lc['comment']) ?>
                                                </div>
                                            </div>
                                        <?php endwhile; ?>
                                    </div>
                                <?php endif; ?>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> No <?= $feedback_type ?> with feedback data available.
                    </div>
                <?php endif; ?>
            </div>

            <div class="col-lg-4">
                <div class="feedback-card">
                    <div class="feedback-title">
                        <i class="fas fa-comments"></i> Recent Comments
                    </div>
                    
                    <?php if ($comments->num_rows > 0): ?>
                        <?php while ($comment = $comments->fetch_assoc()): ?>
                            <div class="comment-card">
                                <div class="comment-author">
                                    <?= htmlspecialchars($comment['fullname']) ?>
                                    <?php for ($i = 0; $i < $comment['rating']; $i++): ?>
                                        <i class="fas fa-star" style="color: #fbbc04; font-size: 0.8rem;"></i>
                                    <?php endfor; ?>
                                </div>
                                <div class="comment-date"><?= htmlspecialchars($comment['title']) ?></div>
                                <div class="comment-text">
                                    <?= htmlspecialchars($comment['comment']) ?>
                                </div>
                                <small class="comment-date"><?= date('M d, Y', strtotime($comment['created_at'])) ?></small>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="alert alert-info mb-0">
                            <i class="fas fa-info-circle"></i> No comments yet
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
