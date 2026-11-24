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

$activity_id = (int) ($_GET['activity_id'] ?? 0);
$course_id = (int) ($_GET['course_id'] ?? 0);

if (!$activity_id || !$course_id) {
    header('Location: ' . BASE_URL . 'pages/teacher/dashboard.php');
    exit();
}

// Fetch activity details
$stmt = $conn->prepare("
    SELECT a.*, c.course_name 
    FROM activities a 
    JOIN courses c ON a.course_id = c.id 
    WHERE a.id = ? AND c.id = ? AND c.teacher_id = ?
");
$stmt->bind_param("iii", $activity_id, $course_id, $teacher_id);
$stmt->execute();
$activity = $stmt->get_result()->fetch_assoc();
if (!$activity) {
    header('Location: ' . BASE_URL . 'pages/teacher/dashboard.php');
    exit();
}

// Include enrolled students who have not submitted.
$submissions_stmt = $conn->prepare("
    SELECT s.*, u.id AS enrolled_student_id, u.fullname, u.student_number
    FROM (
        SELECT student_id FROM enrollments WHERE course_id = ?
        UNION
        SELECT student_id FROM activity_submissions WHERE activity_id = ?
    ) participants
    JOIN users u ON participants.student_id = u.id
    LEFT JOIN activity_submissions s ON s.student_id = u.id AND s.activity_id = ?
    ORDER BY s.id IS NULL, s.submission_date DESC, u.fullname
");
$submissions_stmt->bind_param("iii", $course_id, $activity_id, $activity_id);
$submissions_stmt->execute();
$students = $submissions_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$submittedCount = count(array_filter($students, fn($student) => $student['id'] !== null));
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Submissions – <?= htmlspecialchars($activity['title']); ?></title>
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

        .sub-banner {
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

        .sub-banner h1 {
            font-size: 1.1rem;
            font-weight: 700;
            margin: 0
        }

        .sub-banner p {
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

        .sub-item {
            background: #fff;
            border-radius: 11px;
            border: 1.5px solid #E6E9FF;
            padding: 1.25rem;
            margin-bottom: .85rem;
            box-shadow: 0 1px 4px rgba(106, 90, 224, .05);
            transition: all .2s
        }

        .sub-item:hover {
            border-color: #7B61FF;
            box-shadow: 0 4px 14px rgba(106, 90, 224, .12)
        }

        .sub-item:target {
            border-color: #6A5AE0;
            box-shadow: 0 0 0 3px rgba(106, 90, 224, .25);
            background-color: #f8f7ff;
        }

        .student-name {
            font-size: .95rem;
            font-weight: 700;
            color: #14172B;
            margin-bottom: .2rem
        }

        .student-meta {
            font-size: .78rem;
            color: #9ca3af;
            margin-bottom: .75rem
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

        .sub-actions {
            display: flex;
            gap: .5rem;
            align-items: center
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
    </style>
</head>

<body>
    <div class="main">
        <div class="topbar">
            <div class="topbar-left">
                <h1>Student Submissions</h1>
                <p><?= htmlspecialchars($activity['title']) ?></p>
            </div>
            <a href="<?= BASE_URL ?>pages/auth/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
        <div class="content">

            <div class="sub-banner">
                <div>
                    <h1><i class="fas fa-tasks"
                            style="margin-right:.4rem"></i><?= htmlspecialchars($activity['title']) ?></h1>
                    <p><?= htmlspecialchars($activity['course_name']) ?></p>
                </div>
                <a href="<?= BASE_URL ?>pages/teacher/activities.php?course_id=<?= $course_id ?>" class="back-link"><i
                        class="fas fa-arrow-left"></i> Back to Activities</a>
            </div>

            <?php
            $allowedMsgs = ['Submission removed successfully. Student can now resubmit.', 'Grade submitted successfully!'];
            $flashMsg = isset($_GET['msg']) && in_array($_GET['msg'], $allowedMsgs, true) ? $_GET['msg'] : '';
            if ($flashMsg): ?>
                <div style="background:#DCFCE7;color:#16a34a;border:1px solid #bbf7d0;border-radius:10px;padding:.75rem 1rem;margin-bottom:1.25rem;font-size:.85rem;font-weight:600">
                    <i class="fas fa-check-circle"></i> <?= htmlspecialchars($flashMsg) ?>
                </div>
            <?php endif; ?>

            <!-- Instructions card -->
            <div class="panel" style="margin-bottom:1.25rem">
                <div class="panel-header">
                    <h3><i class="fas fa-info-circle"></i> Instructions</h3>
                </div>
                <div class="panel-body" style="font-size:.88rem;color:#5A5980">
                    <?= nl2br(htmlspecialchars($activity['instructions'])) ?>
                    <div style="margin-top:.75rem;font-weight:600">
                        <i class="fas fa-calendar-alt"></i> Deadline:
                        <?= $activity['due_date'] ? date('M j, Y', strtotime($activity['due_date'])) : 'None set' ?>
                    </div>
                </div>
            </div>

            <!-- Submissions list -->
            <div class="panel">
                <div class="panel-header">
                    <h3><i class="fas fa-file-alt"></i> Submissions (<?= $submittedCount ?> / <?= count($students) ?>)</h3>
                </div>
                <div class="panel-body">
                    <?php if ($students): ?>
                        <?php foreach ($students as $sub):
                            $hasSubmitted = $sub['id'] !== null;
                            $timing = activityTimingLabel($activity['due_date'], $sub['submission_date']); ?>
                            <div class="sub-item" id="<?= $hasSubmitted ? 'submission-' . $sub['id'] : 'student-' . $sub['enrolled_student_id'] ?>">
                                <div
                                    style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:1rem">
                                    <div style="flex:1">
                                        <div class="student-name"><?= htmlspecialchars($sub['fullname']) ?></div>
                                        <div class="student-meta">LRN: <?= htmlspecialchars($sub['student_number'] ?? '') ?>
                                            <?php if ($hasSubmitted): ?>
                                                &nbsp;|&nbsp; Submitted: <?= date('M d, Y g:i A', strtotime($sub['submission_date'])) ?>
                                            <?php endif; ?>
                                        </div>
                                        <div style="font-size:.78rem;font-weight:700;margin:.4rem 0;color:<?= $hasSubmitted ? ($timing === 'On time' ? '#166534' : '#b45309') : '#b91c1c' ?>">
                                            <i class="fas <?= $hasSubmitted ? ($timing === 'On time' ? 'fa-check-circle' : 'fa-clock') : 'fa-exclamation-circle' ?>"></i>
                                            <?= htmlspecialchars($timing) ?>
                                        </div>

                                        <?php if ($hasSubmitted): ?>
                                        <div class="sub-text">
                                            <strong>Submission Text:</strong><br>
                                            <?= nl2br(htmlspecialchars($sub['submission_text'] ?? '')) ?>
                                        </div>

                                        <?php if ($sub['submission_file']): ?>
                                            <div style="margin-bottom:.75rem">
                                                <a href="<?= BASE_URL ?><?= htmlspecialchars($sub['submission_file']) ?>" target="_blank"
                                                    class="btn-secondary btn-sm"><i class="fas fa-paperclip"></i>
                                                    <?= htmlspecialchars(basename($sub['submission_file'])) ?></a>
                                            </div>
                                        <?php endif; ?>

                                        <?php if ($sub['grade'] !== null): ?>
                                            <div class="grade-badge"><i class="fas fa-check-circle"></i> Grade:
                                                <?= $sub['grade'] ?>%
                                            </div>
                                            <?php if ($sub['feedback']): ?>
                                                <div style="font-size:.8rem;color:#5A5980;margin-top:.4rem"><strong>Feedback:</strong>
                                                    <?= htmlspecialchars($sub['feedback']) ?>
                                                </div>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                        <?php else: ?>
                                            <div class="sub-text">No submission yet.</div>
                                        <?php endif; ?>
                                    </div>

                                    <?php if ($hasSubmitted): ?>
                                    <div class="sub-actions">
                                        <a href="<?= BASE_URL ?>pages/teacher/view_submission.php?id=<?= $sub['id'] ?>&course_id=<?= $course_id ?>&return_url=<?= urlencode($_SERVER['REQUEST_URI']) ?>"
                                            class="btn-secondary btn-sm"><i class="fas fa-eye"></i> Details</a>
                                        <a href="<?= BASE_URL ?>pages/teacher/grade_activity.php?submission_id=<?= $sub['id'] ?>&return_url=<?= urlencode($_SERVER['REQUEST_URI']) ?>"
                                            class="btn-primary btn-sm"><i class="fas fa-edit"></i>
                                            <?= $sub['grade'] !== null ? 'Update Grade' : 'Grade' ?></a>
                                        <a href="<?= BASE_URL ?>handlers/delete_submission.php?submission_id=<?= $sub['id'] ?>&return_url=<?= urlencode(BASE_URL . 'pages/teacher/view_submissions.php?activity_id=' . $activity_id . '&course_id=' . $course_id) ?>"
                                            class="btn-danger btn-sm"
                                            onclick="return confirm('Delete this submission? Use this if the student uploaded the wrong file or made a mistake. The student will be able to resubmit.')"><i
                                                class="fas fa-trash"></i> Delete</a>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state"><i class="fas fa-inbox"></i>
                            <p>No students are enrolled in this course yet.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (window.location.hash) {
                const target = document.querySelector(window.location.hash);
                if (target) {
                    setTimeout(() => {
                        target.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }, 150);
                }
            }
        });
    </script>
</body>

</html>
