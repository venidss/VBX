<?php
session_start();
include __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: " . BASE_URL . "pages/auth/login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$uStmt = $conn->prepare("SELECT fullname FROM users WHERE id=?");
$uStmt->bind_param("i", $teacher_id);
$uStmt->execute();
$teacher_name = $uStmt->get_result()->fetch_assoc()['fullname'] ?? 'Teacher';

$course_id = $_GET['course_id'] ?? null;
$feedback_type = $_GET['type'] ?? 'lectures'; // 'lectures' or 'activities'

if (!$course_id) {
    header("Location: " . BASE_URL . "pages/teacher/dashboard.php");
    exit();
}

// Verify teacher owns this course
$stmt = $conn->prepare("SELECT id, course_name FROM courses WHERE id = ? AND teacher_id = ?");
$stmt->bind_param("ii", $course_id, $teacher_id);
$stmt->execute();
$course_result = $stmt->get_result();
if ($course_result->num_rows === 0) {
    header("Location: " . BASE_URL . "pages/teacher/dashboard.php");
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
    $detail_sql = "SELECT u.fullname, l.title, lf.rating, lf.comment, lf.created_at
                   FROM lecture_feedback lf
                   JOIN lectures l ON lf.lecture_id = l.id
                   JOIN users u ON lf.student_id = u.id
                   WHERE l.course_id = ? AND lf.comment IS NOT NULL
                   ORDER BY lf.created_at DESC LIMIT 20";
} else {
    $detail_sql = "SELECT u.fullname, a.title, af.rating, af.comment, af.created_at
                   FROM activity_feedback af
                   JOIN activities a ON af.activity_id = a.id
                   JOIN users u ON af.student_id = u.id
                   WHERE a.course_id = ? AND af.comment IS NOT NULL
                   ORDER BY af.created_at DESC LIMIT 20";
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
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Feedback Analytics – <?= htmlspecialchars($course['course_name']) ?></title>
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <style>
        html,
        body {
            height: 100%
        }

        .main {
            height: 100vh;
            display: flex;
            flex-direction: column
        }

        .topbar {
            flex-shrink: 0
        }

        .content {
            flex: 1;
            padding: 1.25rem 1.75rem;
            overflow-y: auto
        }

        .fb-banner {
            background: linear-gradient(135deg, #6A5AE0, #4F8CFF);
            border-radius: 13px;
            padding: 1.25rem 1.5rem;
            margin-bottom: 1.25rem;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: .75rem
        }

        .fb-banner h1 {
            font-size: 1.1rem;
            font-weight: 700;
            margin: 0
        }

        .fb-banner p {
            font-size: .78rem;
            opacity: .8;
            margin: .2rem 0 0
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
            transition: background .2s
        }

        .back-link:hover {
            background: rgba(255, 255, 255, .3);
            color: #fff
        }

        .tab-bar {
            display: flex;
            gap: .5rem;
            margin-bottom: 1.25rem;
            border-bottom: 1.5px solid #E6E9FF;
            padding-bottom: .5rem
        }

        .tab-item {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            padding: .5rem 1.1rem;
            font-size: .85rem;
            font-weight: 600;
            color: #5A5980;
            text-decoration: none;
            border-radius: 8px;
            transition: all .2s
        }

        .tab-item.active {
            background: #F3F0FF;
            color: #6A5AE0
        }

        .tab-item:hover:not(.active) {
            background: #FAFAFF;
            color: #14172B
        }

        .grid-2col {
            display: grid;
            grid-template-columns: 1fr 340px;
            gap: 1.25rem
        }

        @media (max-width:900px) {
            .grid-2col {
                grid-template-columns: 1fr
            }
        }

        .feedback-card {
            background: #fff;
            border-radius: 12px;
            border: 1.5px solid #E6E9FF;
            padding: 1.25rem;
            margin-bottom: 1rem;
            box-shadow: 0 2px 8px rgba(106, 90, 224, .05)
        }

        .feedback-title {
            font-size: .92rem;
            font-weight: 700;
            color: #14172B;
            margin-bottom: .85rem
        }

        .rating-row {
            display: flex;
            align-items: center;
            gap: .85rem;
            margin-bottom: .85rem
        }

        .rating-stars {
            font-size: 1.3rem;
            color: #f59e0b
        }

        .star-bar {
            display: flex;
            align-items: center;
            gap: .5rem;
            margin-bottom: .35rem
        }

        .star-label {
            width: 45px;
            font-size: .78rem;
            color: #5A5980
        }

        .bar-bg {
            flex: 1;
            height: 8px;
            background: #e5e7eb;
            border-radius: 4px;
            overflow: hidden
        }

        .bar-fill {
            height: 100%;
            background: linear-gradient(90deg, #f59e0b, #fbbf24)
        }

        .comment-card {
            background: #FAFAFF;
            border-radius: 9px;
            border: 1px solid #E6E9FF;
            padding: .85rem;
            margin-bottom: .65rem
        }

        .comment-author {
            font-weight: 700;
            font-size: .83rem;
            color: #14172B;
            display: flex;
            align-items: center;
            justify-content: space-between
        }

        .comment-text {
            font-size: .82rem;
            color: #5A5980;
            margin-top: .35rem;
            line-height: 1.4
        }

        .comment-date {
            font-size: .72rem;
            color: #9ca3af;
            margin-top: .25rem
        }
    </style>
</head>

<body>
    <div class="main">
        <div class="topbar">
            <div class="topbar-left">
                <h1>Feedback Analytics</h1>
                <p><?= htmlspecialchars($course['course_name']) ?></p>
            </div>
            <a href="<?= BASE_URL ?>pages/auth/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i>
                Logout</a>
        </div>
        <div class="content">

            <div class="fb-banner">
                <div>
                    <h1><i class="fas fa-star" style="margin-right:.4rem;color:#f59e0b"></i>Student Feedback Analytics
                    </h1>
                    <p><?= htmlspecialchars($course['course_name']) ?></p>
                </div>
                <a href="<?= BASE_URL ?>pages/teacher/course.php?id=<?= $course_id ?>" class="back-link"><i
                        class="fas fa-arrow-left"></i> Back to Course</a>
            </div>

            <!-- Tabs -->
            <div class="tab-bar">
                <a href="?course_id=<?= $course_id ?>&type=lectures"
                    class="tab-item <?= $feedback_type === 'lectures' ? 'active' : '' ?>">
                    <i class="fas fa-book"></i> Lectures
                </a>
                <a href="?course_id=<?= $course_id ?>&type=activities"
                    class="tab-item <?= $feedback_type === 'activities' ? 'active' : '' ?>">
                    <i class="fas fa-tasks"></i> Activities
                </a>
            </div>

            <div class="grid-2col">
                <!-- Left: list by item -->
                <div>
                    <?php if ($feedback->num_rows > 0): ?>
                        <?php while ($item = $feedback->fetch_assoc()): ?>
                            <div class="feedback-card">
                                <div class="feedback-title"><?= htmlspecialchars($item['title']) ?></div>
                                <?php if ($item['total_feedback'] > 0):
                                    $avg = round($item['avg_rating'], 1);
                                    ?>
                                    <div class="rating-row">
                                        <div class="rating-stars">
                                            <?php for ($i = 0; $i < 5; $i++):
                                                if ($i < floor($avg))
                                                    echo '<i class="fas fa-star"></i>';
                                                elseif ($i < $avg)
                                                    echo '<i class="fas fa-star-half-alt"></i>';
                                                else
                                                    echo '<i class="far fa-star"></i>';
                                            endfor; ?>
                                        </div>
                                        <div>
                                            <strong
                                                style="font-size:1.1rem;color:#14172B"><?= number_format($avg, 1) ?></strong>/5.0
                                            <span
                                                style="font-size:.75rem;color:#9ca3af;margin-left:.3rem">(<?= $item['total_feedback'] ?>
                                                ratings)</span>
                                        </div>
                                    </div>
                                    <div>
                                        <?php
                                        $stars = [5 => $item['five_star'], 4 => $item['four_star'], 3 => $item['three_star'], 2 => $item['two_star'], 1 => $item['one_star']];
                                        foreach ($stars as $star => $count):
                                            $percent = ($count / $item['total_feedback']) * 100;
                                            ?>
                                            <div class="star-bar">
                                                <div class="star-label"><?= $star ?> <i class="fas fa-star"
                                                        style="color:#f59e0b;font-size:.7rem"></i></div>
                                                <div class="bar-bg">
                                                    <div class="bar-fill" style="width:<?= $percent ?>%"></div>
                                                </div>
                                                <div style="width:30px;text-align:right;font-size:.75rem;color:#9ca3af"><?= $count ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="flash info" style="margin:0"><i class="fas fa-info-circle"></i> No feedback ratings
                                        yet</div>
                                <?php endif; ?>

                                <?php
                                if ($feedback_type === 'lectures') {
                                    $comment_stmt = $conn->prepare("SELECT u.fullname, lf.rating, lf.comment, lf.created_at FROM lecture_feedback lf JOIN users u ON lf.student_id = u.id WHERE lf.lecture_id = ? AND lf.comment IS NOT NULL ORDER BY lf.created_at DESC LIMIT 5");
                                } else {
                                    $comment_stmt = $conn->prepare("SELECT u.fullname, af.rating, af.comment, af.created_at FROM activity_feedback af JOIN users u ON af.student_id = u.id WHERE af.activity_id = ? AND af.comment IS NOT NULL ORDER BY af.created_at DESC LIMIT 5");
                                }
                                if ($comment_stmt) {
                                    $comment_stmt->bind_param("i", $item['id']);
                                    $comment_stmt->execute();
                                    $item_comments = $comment_stmt->get_result();
                                } else {
                                    $item_comments = null;
                                }
                                ?>
                                <?php if ($item_comments && $item_comments->num_rows > 0): ?>
                                    <div style="margin-top:1rem;border-top:1px solid #E6E9FF;padding-top:.75rem">
                                        <div style="font-size:.78rem;font-weight:700;color:#14172B;margin-bottom:.5rem">Recent
                                            Comments</div>
                                        <?php while ($lc = $item_comments->fetch_assoc()): ?>
                                            <div class="comment-card">
                                                <div class="comment-author">
                                                    <?= htmlspecialchars($lc['fullname']) ?>
                                                    <span>
                                                        <?php for ($i = 0; $i < $lc['rating']; $i++): ?>
                                                            <i class="fas fa-star" style="color:#f59e0b;font-size:.72rem"></i>
                                                        <?php endfor; ?>
                                                    </span>
                                                </div>
                                                <div class="comment-text">"<?= htmlspecialchars($lc['comment']) ?>"</div>
                                                <div class="comment-date"><?= date('M d, Y', strtotime($lc['created_at'])) ?></div>
                                            </div>
                                        <?php endwhile; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="empty-state panel">
                            <i class="fas fa-comments"></i>
                            <p>No <?= $feedback_type ?> feedback available.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Right: recent comments overview -->
                <div>
                    <div class="panel">
                        <div class="panel-header">
                            <h3><i class="fas fa-comments"></i> All Recent Comments</h3>
                        </div>
                        <div class="panel-body">
                            <?php if ($comments->num_rows > 0): ?>
                                <?php while ($comment = $comments->fetch_assoc()): ?>
                                    <div class="comment-card">
                                        <div class="comment-author">
                                            <?= htmlspecialchars($comment['fullname']) ?>
                                            <span>
                                                <?php for ($i = 0; $i < $comment['rating']; $i++): ?>
                                                    <i class="fas fa-star" style="color:#f59e0b;font-size:.72rem"></i>
                                                <?php endfor; ?>
                                            </span>
                                        </div>
                                        <div style="font-size:.75rem;font-weight:600;color:#6A5AE0;margin-top:.2rem">
                                            <?= htmlspecialchars($comment['title']) ?>
                                        </div>
                                        <div class="comment-text">"<?= htmlspecialchars($comment['comment']) ?>"</div>
                                        <div class="comment-date"><?= date('M d, Y', strtotime($comment['created_at'])) ?></div>
                                    </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <div class="empty-state"><i class="fas fa-comment-slash"></i>
                                    <p>No comments received yet.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</body>

</html>