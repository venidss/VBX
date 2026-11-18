<?php
session_start();
include __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/activity_deadline.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: ' . BASE_URL . 'pages/auth/login.php');
    exit();
}
ensureActivityDeadlineColumn($conn);

$teacher_id = $_SESSION['user_id'];
$uStmt = $conn->prepare("SELECT fullname FROM users WHERE id=?");
$uStmt->bind_param("i", $teacher_id);
$uStmt->execute();
$teacher_name = $uStmt->get_result()->fetch_assoc()['fullname'] ?? 'Teacher';

$submission_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$provided_course_id = isset($_GET['course_id']) ? (int) $_GET['course_id'] : 0;
$return_url = isset($_GET['return_url']) ? $_GET['return_url'] : '';

if ($submission_id <= 0) {
    die("Error: Invalid submission ID. <a href='" . BASE_URL . "pages/teacher/dashboard.php'>Back to Dashboard</a>");
}

$stmt = $conn->prepare('
    SELECT s.*, 
           a.title AS activity_title,
           a.instructions,
           a.due_date,
           a.course_id,
           c.course_name,
           u.fullname AS student_name,
           u.student_number
    FROM activity_submissions s
    JOIN activities a ON s.activity_id = a.id
    JOIN courses c ON a.course_id = c.id
    JOIN users u ON s.student_id = u.id
    WHERE s.id = ? AND c.teacher_id = ?
');

if (!$stmt) {
    die('Failed to prepare statement: ' . $conn->error);
}

$stmt->bind_param('ii', $submission_id, $teacher_id);
$stmt->execute();
$result = $stmt->get_result();
$submission = $result->fetch_assoc();
$stmt->close();

if (!$submission) {
    error_log("Submission not found - ID: $submission_id, Teacher: $teacher_id");
    die("Error: Submission not found or you don't have access. <a href='" . BASE_URL . "pages/teacher/dashboard.php'>Back to Dashboard</a>");
}

$course_id = (int) $submission['course_id'];
$back_course_id = $provided_course_id > 0 ? $provided_course_id : $course_id;
$back_link = $return_url ? urldecode($return_url) : BASE_URL . 'pages/teacher/course.php?id=' . $back_course_id;
$grade_link = BASE_URL . 'pages/teacher/grade_activity.php?submission_id=' . $submission_id;
if ($return_url) {
    $grade_link .= '&return_url=' . urlencode($return_url);
} else {
    $grade_link .= '&return_url=' . urlencode($_SERVER['REQUEST_URI']);
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Submission Details – <?= htmlspecialchars($submission['activity_title']); ?></title>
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

        .detail-banner {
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

        .detail-banner h1 {
            font-size: 1.1rem;
            font-weight: 700;
            margin: 0
        }

        .detail-banner p {
            font-size: .78rem;
            opacity: .8;
            margin: .2rem 0 0
        }

        .banner-actions {
            display: flex;
            gap: .5rem;
            flex-wrap: wrap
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

        .grade-link {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            background: #fff;
            border: none;
            color: #6A5AE0;
            text-decoration: none;
            font-size: .8rem;
            font-weight: 700;
            padding: .4rem .9rem;
            border-radius: 8px;
            transition: background .2s, color .2s
        }

        .grade-link:hover {
            background: #F0EEFF;
            color: #4F46C8
        }

        .meta-row {
            display: flex;
            flex-wrap: wrap;
            gap: .75rem 1.25rem;
            font-size: .82rem;
            color: #5A5980;
            margin-bottom: .25rem
        }

        .meta-row strong {
            color: #14172B
        }

        .sub-text {
            background: #FAFAFF;
            border-radius: 8px;
            border: 1px solid #E6E9FF;
            padding: .75rem 1rem;
            font-size: .85rem;
            color: #5A5980;
            margin-bottom: .75rem
        }

        .grade-badge {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            background: #DCFCE7;
            color: #16a34a;
            font-weight: 700;
            font-size: .8rem;
            padding: .3rem .75rem;
            border-radius: 20px
        }

        .feedback-box {
            border-left: 4px solid #7B61FF;
            background: #FAFAFF;
            border: 1px solid #E6E9FF;
            border-left: 4px solid #7B61FF;
            padding: .85rem 1rem;
            border-radius: 8px;
            font-size: .85rem;
            color: #5A5980
        }
    </style>
</head>

<body>
    <div class="main">
        <div class="topbar">
            <div class="topbar-left">
                <h1>Submission Details</h1>
                <p><?= htmlspecialchars($submission['activity_title']) ?></p>
            </div>
            <a href="<?= BASE_URL ?>pages/auth/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
        <div class="content">

            <div class="detail-banner">
                <div>
                    <h1><i class="fas fa-file-alt" style="margin-right:.4rem"></i><?= htmlspecialchars($submission['activity_title']) ?></h1>
                    <p><?= htmlspecialchars($submission['course_name']) ?></p>
                </div>
                <div class="banner-actions">
                    <a href="<?= htmlspecialchars($back_link) ?>" class="back-link"><i class="fas fa-arrow-left"></i> Back</a>
                    <a href="<?= htmlspecialchars($grade_link) ?>" class="grade-link"><i class="fas fa-edit"></i>
                        <?= $submission['grade'] === null ? 'Grade Submission' : 'Update Grade' ?></a>
                    <a href="<?= BASE_URL ?>handlers/delete_submission.php?submission_id=<?= $submission_id ?>&return_url=<?= urlencode(BASE_URL . 'pages/teacher/view_submissions.php?activity_id=' . (int) $submission['activity_id'] . '&course_id=' . $course_id) ?>"
                        class="btn-danger btn-sm"
                        onclick="return confirm('Delete this submission? Use this if the student uploaded the wrong file or made a mistake. The student will be able to resubmit.')"><i
                            class="fas fa-trash"></i> Delete</a>
                </div>
            </div>

            <div class="panel" style="margin-bottom:1.25rem">
                <div class="panel-header">
                    <h3><i class="fas fa-user"></i> Student Info</h3>
                </div>
                <div class="panel-body">
                    <div class="meta-row">
                        <span><strong>Student:</strong> <?= htmlspecialchars($submission['student_name']) ?></span>
                        <span><strong>LRN:</strong> <?= htmlspecialchars($submission['student_number']) ?></span>
                        <span><strong>Submitted:</strong> <?= date('F j, Y g:i A', strtotime($submission['submission_date'])) ?></span>
                        <span><strong>Deadline:</strong> <?= $submission['due_date'] ? date('F j, Y', strtotime($submission['due_date'])) : 'None set' ?></span>
                        <span><strong>Timing:</strong> <?= htmlspecialchars(activityTimingLabel($submission['due_date'], $submission['submission_date'])) ?></span>
                        <?php if ($submission['grade'] !== null): ?>
                            <span class="grade-badge"><i class="fas fa-check-circle"></i> Grade: <?= htmlspecialchars($submission['grade']) ?>%</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="panel" style="margin-bottom:1.25rem">
                <div class="panel-header">
                    <h3><i class="fas fa-comment-alt"></i> Student Response</h3>
                </div>
                <div class="panel-body">
                    <div class="sub-text">
                        <?= nl2br(htmlspecialchars($submission['submission_text'])) ?>
                    </div>
                    <?php if (!empty($submission['submission_file'])): ?>
                        <a href="<?= BASE_URL ?><?= htmlspecialchars($submission['submission_file']) ?>" target="_blank"
                            class="btn-secondary btn-sm"><i class="fas fa-paperclip"></i>
                            <?= htmlspecialchars(basename($submission['submission_file'])) ?></a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="panel" style="margin-bottom:1.25rem">
                <div class="panel-header">
                    <h3><i class="fas fa-info-circle"></i> Activity Instructions</h3>
                </div>
                <div class="panel-body" style="font-size:.88rem;color:#5A5980">
                    <?= nl2br(htmlspecialchars($submission['instructions'])) ?>
                </div>
            </div>

            <?php if ($submission['grade'] !== null): ?>
                <div class="panel">
                    <div class="panel-header">
                        <h3><i class="fas fa-star"></i> Provided Feedback</h3>
                    </div>
                    <div class="panel-body">
                        <div class="feedback-box">
                            <p style="margin:0 0 .4rem"><strong>Grade:</strong> <?= htmlspecialchars($submission['grade']) ?>%</p>
                            <p style="margin:0"><?= nl2br(htmlspecialchars($submission['feedback'] ?? '')) ?></p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

        </div>
    </div>
</body>

</html>
