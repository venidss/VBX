<?php
session_start();
include __DIR__ . '/../../config/db.php';

// Check if user is logged in and is a teacher
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: /capstone/pages/auth/login.php');
    exit();
}

$activity_id = isset($_GET['activity_id']) ? $_GET['activity_id'] : null;
$course_id = isset($_GET['course_id']) ? $_GET['course_id'] : null;

if (!$activity_id || !$course_id) {
    header('Location: /capstone/pages/teacher/dashboard.php');
    exit();
}

// Fetch activity details
$stmt = $conn->prepare("
    SELECT a.*, c.course_name 
    FROM activities a 
    JOIN courses c ON a.course_id = c.id 
    WHERE a.id = ? AND c.id = ?
");
$stmt->bind_param("ii", $activity_id, $course_id);
$stmt->execute();
$activity = $stmt->get_result()->fetch_assoc();

// Fetch all submissions for this activity
$submissions_stmt = $conn->prepare("
    SELECT s.*, u.fullname, u.student_number 
    FROM activity_submissions s
    JOIN users u ON s.student_id = u.id
    WHERE s.activity_id = ?
    ORDER BY s.submission_date DESC
");
$submissions_stmt->bind_param("i", $activity_id);
$submissions_stmt->execute();
$submissions = $submissions_stmt->get_result();

?>
<!DOCTYPE html>
<html>
<head>
    <title>View Submissions - <?php echo htmlspecialchars($activity['title']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
            padding-top: 20px;
        }
        .submission-card {
            border-left: 4px solid #0d6efd;
            margin-bottom: 20px;
        }
        .status-badge {
            font-size: 0.9em;
            padding: 0.5em 1em;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card mb-4">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                <div>
                    <h4 class="mb-0"><?php echo htmlspecialchars($activity['title']); ?></h4>
                    <small><?php echo htmlspecialchars($activity['course_name']); ?></small>
                </div>
                <a href="/capstone/pages/teacher/course.php?id=<?php echo $course_id; ?>" class="btn btn-light">
                    <i class="fas fa-arrow-left"></i> Back to Course
                </a>
            </div>
            <div class="card-body">
                <h5>Activity Instructions:</h5>
                <p><?php echo nl2br(htmlspecialchars($activity['instructions'])); ?></p>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Student Submissions</h5>
            </div>
            <div class="card-body">
                <?php if ($submissions->num_rows > 0): ?>
                    <?php while ($submission = $submissions->fetch_assoc()): ?>
                        <div class="card submission-card mb-3">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h5><?php echo htmlspecialchars($submission['fullname']); ?></h5>
                                        <p class="text-muted mb-2">
                                            Student Number: <?php echo htmlspecialchars($submission['student_number']); ?><br>
                                            Submitted: <?php echo date('F j, Y g:i A', strtotime($submission['submission_date'])); ?>
                                        </p>
                                        
                                        <div class="mb-3">
                                            <strong>Submission Text:</strong><br>
                                            <?php echo nl2br(htmlspecialchars($submission['submission_text'])); ?>
                                        </div>
                                        
                                        <?php if ($submission['submission_file']): ?>
                                            <div class="mb-3">
                                                <strong>Attached File:</strong><br>
                                                <a href="<?php echo htmlspecialchars($submission['submission_file']); ?>" 
                                                   target="_blank" class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-file"></i> 
                                                    <?php echo htmlspecialchars(basename($submission['submission_file'])); ?>
                                                </a>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <?php if ($submission['grade']): ?>
                                            <div class="alert alert-success">
                                                <strong>Grade:</strong> <?php echo $submission['grade']; ?>%<br>
                                                <strong>Feedback:</strong> <?php echo nl2br(htmlspecialchars($submission['feedback'])); ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="d-flex gap-2">
                                        <a href="/capstone/pages/teacher/view_submission.php?id=<?php echo $submission['id']; ?>&course_id=<?php echo $course_id; ?>&return_url=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>" 
                                           class="btn btn-info">
                                            <i class="fas fa-eye"></i> View Details
                                        </a>
                                        <a href="/capstone/pages/teacher/grade_activity.php?submission_id=<?php echo $submission['id']; ?>&return_url=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>" 
                                           class="btn btn-primary">
                                            <i class="fas fa-edit"></i> <?php echo $submission['grade'] ? 'Update Grade' : 'Grade Submission'; ?>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="alert alert-info">
                        No submissions yet for this activity.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
