<?php
include 'db.php';
session_start();

// Check if user is logged in and is a student
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: login.php');
    exit();
}

$activity_id = isset($_GET['activity_id']) ? $_GET['activity_id'] : null;
$message = '';

// Fetch activity details
if ($activity_id) {
    $stmt = $conn->prepare("SELECT * FROM activities WHERE id = ?");
    $stmt->bind_param("i", $activity_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $activity = $result->fetch_assoc();
    
    // Check if already submitted
    $stmt = $conn->prepare("SELECT * FROM activity_submissions WHERE activity_id = ? AND student_id = ?");
    $stmt->bind_param("ii", $activity_id, $_SESSION['user_id']);
    $stmt->execute();
    $submission = $stmt->get_result()->fetch_assoc();
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>VB EXPLORER - Submit Activity</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5">
        <div class="card">
            <div class="card-header">
                <h3><?php echo htmlspecialchars($activity['title'] ?? 'Submit Activity'); ?></h3>
            </div>
            <div class="card-body">
                <?php if ($submission): ?>
                    <div class="alert alert-info">
                        <h5>Your Previous Submission</h5>
                        <p>Submitted on: <?php echo date('F j, Y g:i A', strtotime($submission['submission_date'])); ?></p>
                        <?php if ($submission['grade']): ?>
                            <p>Grade: <?php echo $submission['grade']; ?></p>
                            <p>Feedback: <?php echo htmlspecialchars($submission['feedback']); ?></p>
                        <?php else: ?>
                            <p>Status: Pending grade</p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <form action="handle_activity_submission.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="activity_id" value="<?php echo htmlspecialchars($activity_id); ?>">
                    
                    <div class="mb-3">
                        <label class="form-label">Your Answer</label>
                        <textarea name="submission_text" class="form-control" rows="5" required><?php echo htmlspecialchars($submission['submission_text'] ?? ''); ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Attach File (optional)</label>
                        <input type="file" name="submission_file" class="form-control">
                        <?php if (!empty($submission['submission_file'])): ?>
                            <div class="mt-2">
                                <p>Current file: <?php echo htmlspecialchars(basename($submission['submission_file'])); ?></p>
                            </div>
                        <?php endif; ?>
                    </div>                    <button type="submit" class="btn btn-primary">
                        <?php echo $submission ? 'Update Submission' : 'Submit Activity'; ?>
                    </button>
                    <?php
                    // Get course_id from the activity
                    $course_stmt = $conn->prepare("SELECT course_id FROM activities WHERE id = ?");
                    $course_stmt->bind_param("i", $activity_id);
                    $course_stmt->execute();
                    $course_result = $course_stmt->get_result();
                    $course = $course_result->fetch_assoc();
                    $course_id = $course['course_id'];
                    ?>
                    <a href="student_course_view.php?id=<?php echo htmlspecialchars($course_id); ?>" class="btn btn-secondary">Back to Course</a>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
