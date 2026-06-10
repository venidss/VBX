<?php
include __DIR__ . '/../../config/db.php';
session_start();

// Check if user is logged in and is a teacher
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: /capstone/pages/auth/login.php');
    exit();
}

$submission_id = isset($_GET['submission_id']) ? $_GET['submission_id'] : null;
$message = '';

// Fetch submission details
if ($submission_id) {
    $stmt = $conn->prepare("
        SELECT s.*, a.title as activity_title, u.fullname as student_name 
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
<html>
<head>
    <title>Grade Activity Submission</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5">
        <div class="card">
            <div class="card-header">
                <h3>Grade Submission - <?php echo htmlspecialchars($submission['activity_title'] ?? ''); ?></h3>
                <p class="mb-0">Student: <?php echo htmlspecialchars($submission['student_name'] ?? ''); ?></p>
            </div>
            <div class="card-body">
                <div class="mb-4">
                    <h5>Student's Submission</h5>
                    <p><?php echo nl2br(htmlspecialchars($submission['submission_text'] ?? '')); ?></p>
                    
                    <?php if (!empty($submission['submission_file'])): ?>
                        <p>
                            <strong>Attached File:</strong>
                            <a href="<?php echo htmlspecialchars($submission['submission_file']); ?>" target="_blank">
                                <?php echo htmlspecialchars(basename($submission['submission_file'])); ?>
                            </a>
                        </p>
                    <?php endif; ?>
                    
                    <p><small>Submitted on: <?php echo date('F j, Y g:i A', strtotime($submission['submission_date'])); ?></small></p>
                </div>

                <form action="/capstone/handlers/handle_grading.php" method="POST">
                    <input type="hidden" name="submission_id" value="<?php echo htmlspecialchars($submission_id); ?>">
                    
                    <div class="mb-3">
                        <label class="form-label">Grade (0-100)</label>
                        <input type="number" name="grade" class="form-control" min="0" max="100" value="<?php echo htmlspecialchars($submission['grade'] ?? ''); ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Feedback</label>
                        <textarea name="feedback" class="form-control" rows="4" required><?php echo htmlspecialchars($submission['feedback'] ?? ''); ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary">Submit Grade</button>
                    <a href="/capstone/pages/teacher/course.php" class="btn btn-secondary">Back to Course</a>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
