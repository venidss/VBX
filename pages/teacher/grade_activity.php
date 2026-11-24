<?php
session_start();
include __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: ' . BASE_URL . 'pages/auth/login.php');
    exit();
}

$teacher_id = $_SESSION['user_id'];
$uStmt = $conn->prepare("SELECT fullname FROM users WHERE id=?");
$uStmt->bind_param("i", $teacher_id);
$uStmt->execute();
$teacher_name = $uStmt->get_result()->fetch_assoc()['fullname'] ?? 'Teacher';

$submission_id = $_GET['submission_id'] ?? null;
$return_url = $_GET['return_url'] ?? (BASE_URL . 'pages/teacher/dashboard.php');

if ($submission_id) {
    $stmt = $conn->prepare("
        SELECT s.*, a.title as activity_title, u.fullname as student_name, a.course_id
        FROM activity_submissions s
        JOIN activities a ON s.activity_id = a.id
        JOIN users u ON s.student_id = u.id
        WHERE s.id = ?
    ");
    $stmt->bind_param("i", $submission_id);
    $stmt->execute();
    $submission = $stmt->get_result()->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Grade Submission – <?= htmlspecialchars($submission['activity_title'] ?? 'Activity') ?></title>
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

        .grade-banner {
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

        .grade-banner h1 {
            font-size: 1.1rem;
            font-weight: 700;
            margin: 0
        }

        .grade-banner p {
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

        .sub-box {
            background: #FAFAFF;
            border-radius: 10px;
            border: 1px solid #E6E9FF;
            padding: 1rem 1.25rem;
            margin-bottom: 1.25rem;
            font-size: .88rem;
            color: #5A5980
        }
    </style>
</head>

<body>
    <div class="main">
        <div class="topbar">
            <div class="topbar-left">
                <h1>Grade Submission</h1>
                <p><?= htmlspecialchars($submission['student_name'] ?? 'Student') ?></p>
            </div>
            <a href="<?= BASE_URL ?>pages/auth/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i>
                Logout</a>
        </div>
        <div class="content">

            <div class="grade-banner">
                <div>
                    <h1><i class="fas fa-edit"
                            style="margin-right:.4rem"></i><?= htmlspecialchars($submission['activity_title'] ?? '') ?>
                    </h1>
                    <p>Student: <?= htmlspecialchars($submission['student_name'] ?? '') ?></p>
                </div>
                <a href="<?= htmlspecialchars($return_url) ?>" class="back-link"><i class="fas fa-arrow-left"></i>
                    Back</a>
            </div>

            <!-- Student submission details -->
            <div class="panel" style="margin-bottom:1.25rem">
                <div class="panel-header">
                    <h3><i class="fas fa-file-alt"></i> Student's Submission</h3>
                </div>
                <div class="panel-body">
                    <div class="sub-box">
                        <strong>Submission Text:</strong><br>
                        <?= nl2br(htmlspecialchars($submission['submission_text'] ?? '')) ?>
                    </div>

                    <?php if (!empty($submission['submission_file'])): ?>
                        <div style="margin-bottom:1rem">
                            <strong>Attached File:</strong> &nbsp;
                            <a href="<?= BASE_URL ?><?= htmlspecialchars($submission['submission_file']) ?>" target="_blank"
                                class="btn-secondary btn-sm"><i class="fas fa-paperclip"></i>
                                <?= htmlspecialchars(basename($submission['submission_file'])) ?></a>
                        </div>
                    <?php endif; ?>

                    <div style="font-size:.78rem;color:#9ca3af">Submitted on:
                        <?= date('F j, Y g:i A', strtotime($submission['submission_date'])) ?>
                    </div>
                </div>
            </div>

            <!-- Grade form -->
            <div class="panel">
                <div class="panel-header">
                    <h3><i class="fas fa-check-circle"></i> Grade & Feedback</h3>
                </div>
                <div class="panel-body">
                    <form action="<?= BASE_URL ?>handlers/handle_grading.php" method="POST">
                        <input type="hidden" name="submission_id" value="<?= htmlspecialchars($submission_id) ?>">
                        <input type="hidden" name="return_url" value="<?= htmlspecialchars($return_url) ?>">

                        <div class="form-group">
                            <label class="form-label">Grade (0–100 %)</label>
                            <input type="number" name="grade" class="form-control" min="0" max="100"
                                value="<?= htmlspecialchars($submission['grade'] ?? '') ?>" required
                                style="max-width:200px">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Teacher Feedback</label>
                            <textarea name="feedback" class="form-control" rows="4" required
                                placeholder="Provide helpful comments/feedback for the student…"><?= htmlspecialchars($submission['feedback'] ?? '') ?></textarea>
                        </div>

                        <div style="display:flex;gap:.75rem">
                            <button type="submit" class="btn-primary"><i class="fas fa-save"></i> Save Grade</button>
                            <a href="<?= htmlspecialchars($return_url) ?>" class="btn-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</body>

</html>