<?php
include __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../lib/activity_deadline.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: ' . BASE_URL . 'pages/auth/login.php');
    exit();
}
ensureActivityDeadlineColumn($conn);

$student_id = $_SESSION['user_id'];
$activity_id = intval($_GET['activity_id'] ?? 0);

if (!$activity_id) {
    header('Location: ' . BASE_URL . 'pages/student/dashboard.php');
    exit();
}

// Sidebar vars
$u = $conn->prepare("SELECT fullname, grade_section FROM users WHERE id=?");
$u->bind_param("i", $student_id);
$u->execute();
$uRow = $u->get_result()->fetch_assoc();
$student_name = $uRow['fullname'] ?? 'Student';
$student_sec = $uRow['grade_section'] ?? '';
$nameParts = explode(' ', trim($student_name));
$initials = strtoupper(substr($nameParts[0], 0, 1) . (isset($nameParts[1]) ? substr($nameParts[1], 0, 1) : ''));

// Fetch activity + course info
$stmt = $conn->prepare("SELECT a.*, c.course_name, c.id AS course_id FROM activities a JOIN courses c ON a.course_id=c.id WHERE a.id=?");
$stmt->bind_param("i", $activity_id);
$stmt->execute();
$activity = $stmt->get_result()->fetch_assoc();

if (!$activity) {
    header('Location: ' . BASE_URL . 'pages/student/dashboard.php');
    exit();
}

$course_id = $activity['course_id'];
$course_name = $activity['course_name'];

// Check enrollment
$e = $conn->prepare("SELECT id FROM enrollments WHERE student_id=? AND course_id=?");
$e->bind_param("ii", $student_id, $course_id);
$e->execute();
if ($e->get_result()->num_rows === 0) {
    header('Location: ' . BASE_URL . 'pages/student/dashboard.php');
    exit();
}

// Existing submission
$ss = $conn->prepare("SELECT * FROM activity_submissions WHERE activity_id=? AND student_id=?");
$ss->bind_param("ii", $activity_id, $student_id);
$ss->execute();
$submission = $ss->get_result()->fetch_assoc();

$flash = '';
if (isset($_GET['success'])) $flash = 'success';
if (isset($_GET['error'])) $flash = 'error';
if (isset($_GET['locked'])) $flash = 'locked';
$uploadError = $_SESSION['activity_upload_error'] ?? '';
unset($_SESSION['activity_upload_error']);

$isGraded = $submission && ($submission['status'] ?? '') === 'graded';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= htmlspecialchars($activity['title']) ?> – Submit Activity</title>
    <?php include __DIR__ . '/../pages/student/includes/sidebar.php'; ?>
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

        .submit-banner {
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

        .submit-banner h1 {
            font-size: 1.1rem;
            font-weight: 700;
            margin: 0
        }

        .submit-banner p {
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

        .flash {
            padding: .75rem 1rem;
            border-radius: 10px;
            font-size: .85rem;
            font-weight: 600;
            margin-bottom: 1.25rem;
            display: flex;
            align-items: center;
            gap: .5rem
        }

        .flash.success {
            background: #DCFCE7;
            color: #16a34a;
            border: 1px solid #bbf7d0
        }

        .flash.error {
            background: #fee2e2;
            color: #b91c1c;
            border: 1px solid #fecaca
        }

        .sub-text {
            background: #FAFAFF;
            border-radius: 8px;
            border: 1px solid #E6E9FF;
            padding: .75rem 1rem;
            font-size: .85rem;
            color: #5A5980;
            margin-bottom: .75rem;
            white-space: pre-wrap;
            line-height: 1.6
        }

        .meta-row {
            display: flex;
            flex-wrap: wrap;
            gap: .75rem 1.25rem;
            font-size: .82rem;
            color: #5A5980;
            margin-bottom: .5rem
        }

        .meta-row strong {
            color: #14172B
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

        .pending-badge {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            background: #EDE9FE;
            color: #6A5AE0;
            font-weight: 700;
            font-size: .8rem;
            padding: .3rem .75rem;
            border-radius: 20px
        }

        .form-group {
            margin-bottom: 1rem
        }

        .form-label {
            font-size: .8rem;
            font-weight: 700;
            color: #14172B;
            margin-bottom: .4rem;
            display: block
        }

        .form-label i {
            color: #6A5AE0;
            margin-right: .25rem
        }

        .form-control {
            width: 100%;
            padding: .65rem .85rem;
            border: 1.5px solid #E6E9FF;
            border-radius: 9px;
            font-size: .85rem;
            font-family: inherit;
            outline: none;
            transition: border-color .2s;
            background: #fff;
            color: #14172B;
            box-sizing: border-box
        }

        .form-control:focus {
            border-color: #6A5AE0;
            box-shadow: 0 0 0 3px rgba(106, 90, 224, .12)
        }

        .file-note {
            font-size: .74rem;
            color: #9ca3af;
            margin-top: .35rem
        }

        .current-file {
            font-size: .78rem;
            color: #5A5980;
            margin-top: .45rem;
            padding: .4rem .75rem;
            background: #FAFAFF;
            border: 1px solid #E6E9FF;
            border-radius: 7px;
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            text-decoration: none
        }

        .current-file:hover {
            border-color: #7B61FF;
            color: #6A5AE0
        }

        .form-actions {
            display: flex;
            gap: .6rem;
            flex-wrap: wrap;
            padding-top: .35rem
        }

        .locked-note {
            background: #FEF3C7;
            border: 1px solid #FCD34D;
            border-radius: 10px;
            padding: .85rem 1rem;
            display: flex;
            align-items: flex-start;
            gap: .75rem;
            margin-bottom: 1rem
        }

        .feedback-box {
            background: #FAFAFF;
            border: 1px solid #E6E9FF;
            border-left: 4px solid #7B61FF;
            padding: .75rem 1rem;
            border-radius: 8px;
            font-size: .85rem;
            color: #5A5980;
            margin-top: .5rem
        }

        @media (max-width:768px) {
            .content {
                padding: .85rem
            }

            .form-actions {
                flex-direction: column
            }

            .form-actions .btn-primary,
            .form-actions .btn-secondary {
                width: 100%;
                justify-content: center
            }
        }
    </style>
</head>

<body>
    <div class="main">
        <div class="topbar">
            <div class="topbar-left">
                <h1>Submit Activity</h1>
                <p><?= htmlspecialchars($activity['title']) ?></p>
            </div>
            <a href="<?= BASE_URL ?>pages/auth/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
        <div class="content">

            <div class="submit-banner">
                <div>
                    <h1><i class="fas fa-clipboard-list" style="margin-right:.4rem"></i><?= htmlspecialchars($activity['title']) ?></h1>
                    <p><?= htmlspecialchars($course_name) ?></p>
                </div>
                <a href="<?= BASE_URL ?>pages/student/activities.php?course_id=<?= $course_id ?>" class="back-link">
                    <i class="fas fa-arrow-left"></i> Back to Activities
                </a>
            </div>

            <?php if ($flash === 'success'): ?>
                <div class="flash success"><i class="fas fa-check-circle"></i> Submission saved successfully!</div>
            <?php elseif ($flash === 'locked'): ?>
                <div class="flash error"><i class="fas fa-lock"></i> Your submission is already graded and cannot be updated.</div>
            <?php elseif ($flash === 'error'): ?>
                <div class="flash error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($uploadError ?: 'Something went wrong. Please try again.') ?></div>
            <?php endif; ?>

            <?php if (!empty($activity['instructions'])): ?>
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
            <?php endif; ?>

            <?php if ($submission): ?>
                <div class="panel" style="margin-bottom:1.25rem">
                    <div class="panel-header">
                        <h3><i class="fas fa-file-alt"></i> Current Submission</h3>
                    </div>
                    <div class="panel-body">
                        <div class="meta-row">
                            <span><strong>Submitted:</strong> <?= date('M j, Y g:i A', strtotime($submission['submission_date'])) ?></span>
                            <span><strong>Timing:</strong> <?= htmlspecialchars(activityTimingLabel($activity['due_date'], $submission['submission_date'])) ?></span>
                            <?php if (!empty($submission['grade'])): ?>
                                <span class="grade-badge"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($submission['grade']) ?>%</span>
                            <?php else: ?>
                                <span class="pending-badge"><i class="fas fa-clock"></i> Pending Grade</span>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($submission['feedback'])): ?>
                            <div class="feedback-box">
                                <strong style="color:#14172B">Teacher Feedback:</strong><br>
                                <?= nl2br(htmlspecialchars($submission['feedback'])) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="panel">
                <div class="panel-header">
                    <h3><i class="fas fa-pen"></i> <?= $isGraded ? 'Your Answer' : ($submission ? 'Update Submission' : 'Your Answer') ?></h3>
                </div>
                <div class="panel-body">
                    <?php if ($isGraded): ?>
                        <div class="locked-note">
                            <i class="fas fa-lock" style="color:#b45309;margin-top:.15rem"></i>
                            <div>
                                <div style="font-size:.85rem;font-weight:700;color:#b45309">Submission Locked</div>
                                <div style="font-size:.78rem;color:#92400e;margin-top:.15rem">Your submission has been graded and can no longer be edited.</div>
                            </div>
                        </div>
                        <div class="form-group">
                            <div class="form-label"><i class="fas fa-pen"></i> Your Answer</div>
                            <div class="sub-text"><?= htmlspecialchars($submission['submission_text'] ?? '') ?></div>
                        </div>
                        <?php if (!empty($submission['submission_file'])): ?>
                            <div class="form-group">
                                <div class="form-label"><i class="fas fa-paperclip"></i> Attached File</div>
                                <a href="<?= BASE_URL ?><?= htmlspecialchars($submission['submission_file']) ?>" target="_blank" class="current-file">
                                    <i class="fas fa-file"></i>
                                    <?= htmlspecialchars(basename($submission['submission_file'])) ?>
                                </a>
                            </div>
                        <?php endif; ?>
                        <a href="<?= BASE_URL ?>pages/student/activities.php?course_id=<?= $course_id ?>" class="btn-secondary btn-sm">
                            <i class="fas fa-arrow-left"></i> Back to Activities
                        </a>
                    <?php else: ?>
                        <form action="<?= BASE_URL ?>handlers/handle_activity_submission.php?activity_id=<?= $activity_id ?>" method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="activity_id" value="<?= htmlspecialchars($activity_id) ?>">

                            <div class="form-group">
                                <label class="form-label" for="submission_text">
                                    <i class="fas fa-pen"></i> Your Answer <?= $submission ? '(Update)' : '' ?>
                                </label>
                                <textarea id="submission_text" name="submission_text" class="form-control" rows="6" required
                                    placeholder="Write your answer here..."><?= htmlspecialchars($submission['submission_text'] ?? '') ?></textarea>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="submission_file">
                                    <i class="fas fa-paperclip"></i> Attach File <span style="font-weight:400;color:#9ca3af">(optional)</span>
                                </label>
                                <input type="file" id="submission_file" name="submission_file" class="form-control" data-upload-rules
                                    accept=".pdf,.doc,.docx,.ppt,.pptx,.jpg,.jpeg,.png,.gif,.webp,.bmp">
                                <div id="submission_file-error" class="flash error" role="alert" style="display:none"></div>
                                <?php if (!empty($submission['submission_file'])): ?>
                                    <a href="<?= BASE_URL ?><?= htmlspecialchars($submission['submission_file']) ?>" target="_blank" class="current-file">
                                        <i class="fas fa-file"></i>
                                        Current: <?= htmlspecialchars(basename($submission['submission_file'])) ?>
                                    </a>
                                <?php endif; ?>
                                <div class="file-note"><i class="fas fa-info-circle"></i> PDF, Word, PowerPoint, or image files only. Maximum 50 MB. Uploading a new file replaces the existing one.</div>
                            </div>

                            <div class="form-actions">
                                <button type="submit" class="btn-primary btn-sm">
                                    <i class="fas fa-<?= $submission ? 'sync' : 'paper-plane' ?>"></i>
                                    <?= $submission ? 'Update Submission' : 'Submit Activity' ?>
                                </button>
                                <a href="<?= BASE_URL ?>pages/student/activities.php?course_id=<?= $course_id ?>" class="btn-secondary btn-sm">
                                    <i class="fas fa-times"></i> Cancel
                                </a>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
    <script src="<?= BASE_URL ?>assets/js/file-upload-rules.js"></script>
</body>

</html>
