<?php
session_start();
include __DIR__ . '/../../config/db.php';

// Ensure a teacher is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: ' . BASE_URL . 'pages/auth/login.php');
    exit();
}

$teacher_id = $_SESSION['user_id'];
$submission_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$provided_course_id = isset($_GET['course_id']) ? (int) $_GET['course_id'] : 0;
$return_url = isset($_GET['return_url']) ? $_GET['return_url'] : '';

// Debug output
echo "<!-- Debug: submission_id=$submission_id, teacher_id=$teacher_id, course_id=$provided_course_id -->";

if ($submission_id <= 0) {
    die("Error: Invalid submission ID. <a href='" . BASE_URL . "pages/teacher/dashboard.php'>Back to Dashboard</a>");
}

// Fetch submission with ownership validation
$stmt = $conn->prepare('
    SELECT s.*, 
           a.title AS activity_title,
           a.instructions,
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
    // Debug: Log why submission wasn't found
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
<html>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Submission Details - <?php echo htmlspecialchars($submission['activity_title']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: #f8f9fa;
            padding-top: 70px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .navbar {
            background: #ffffff !important;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.08);
            border-bottom: 3px solid #1a73e8;
        }

        .navbar .navbar-brand {
            color: #1a73e8 !important;
            font-weight: 600;
        }

        .navbar .nav-link {
            color: #1f2937 !important;
            font-weight: 500;
        }

        .navbar .nav-link:hover {
            color: #1a73e8 !important;
        }

        .submission-header {
            background: white;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            margin-bottom: 24px;
        }

        .submission-content {
            background: white;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            margin-bottom: 24px;
        }

        .submission-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
            color: #6b7280;
            font-size: 0.95rem;
        }

        .file-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 16px;
            border-radius: 999px;
            background: rgba(26, 115, 232, 0.1);
            color: #1a73e8;
            text-decoration: none;
            font-weight: 600;
        }

        .file-pill:hover {
            background: rgba(26, 115, 232, 0.15);
            color: #1557b0;
        }

        .feedback-card {
            border-left: 4px solid #34a853;
            background: rgba(52, 168, 83, 0.08);
            padding: 16px 20px;
            border-radius: 10px;
            color: #1f2937;
        }
    </style>
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-white fixed-top shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="<?= BASE_URL ?>pages/teacher/dashboard.php">
                <i class="fas fa-chalkboard-teacher"></i> VB EXPLORER Teacher Portal
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="<?= BASE_URL ?>pages/teacher/dashboard.php">
                            <i class="fas fa-home"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= BASE_URL ?>pages/auth/logout.php">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <a href="<?php echo htmlspecialchars($back_link); ?>" class="btn btn-outline-primary">
                <i class="fas fa-arrow-left"></i> Back
            </a>
            <a href="<?php echo htmlspecialchars($grade_link); ?>" class="btn btn-primary">
                <i class="fas fa-clipboard-check"></i>
                <?php echo $submission['grade'] === null ? 'Grade Submission' : 'Update Grade'; ?>
            </a>
        </div>

        <div class="submission-header">
            <h2 class="mb-2">
                <i class="fas fa-file-alt text-primary me-2"></i>
                <?php echo htmlspecialchars($submission['activity_title']); ?>
            </h2>
            <div class="submission-meta">
                <span><strong>Student:</strong> <?php echo htmlspecialchars($submission['student_name']); ?></span>
                <span><strong>Student #:</strong> <?php echo htmlspecialchars($submission['student_number']); ?></span>
                <span><strong>Submitted:</strong>
                    <?php echo date('F j, Y g:i A', strtotime($submission['submission_date'])); ?></span>
                <?php if (!empty($submission['grade'])): ?>
                    <span><strong>Grade:</strong> <?php echo htmlspecialchars($submission['grade']); ?>%</span>
                <?php endif; ?>
            </div>
        </div>

        <div class="submission-content">
            <h4 class="mb-3">Student Response</h4>
            <p><?php echo nl2br(htmlspecialchars($submission['submission_text'])); ?></p>

            <?php if (!empty($submission['submission_file'])): ?>
                <div class="mt-3">
                    <a href="<?= BASE_URL ?><?php echo htmlspecialchars($submission['submission_file']); ?>" target="_blank"
                        class="file-pill">
                        <i class="fas fa-paperclip"></i>
                        <?php echo htmlspecialchars(basename($submission['submission_file'])); ?>
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <div class="submission-content">
            <h4 class="mb-2">Activity Instructions</h4>
            <p class="mb-0 text-muted"><?php echo nl2br(htmlspecialchars($submission['instructions'])); ?></p>
        </div>

        <?php if (!empty($submission['grade'])): ?>
            <div class="submission-content">
                <h4 class="mb-3">Provided Feedback</h4>
                <div class="feedback-card">
                    <p class="mb-2"><strong>Grade:</strong> <?php echo htmlspecialchars($submission['grade']); ?>%</p>
                    <p class="mb-0"><?php echo nl2br(htmlspecialchars($submission['feedback'])); ?></p>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>