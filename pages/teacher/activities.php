<?php
session_start();
include __DIR__ . '/../../config/db.php';

// Check teacher logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: /capstone/pages/auth/login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$course_id = $_GET['course_id'] ?? null;

if (!$course_id) {
    header("Location: /capstone/pages/teacher/dashboard.php");
    exit();
}

// Verify teacher owns the course
$stmt = $conn->prepare("SELECT * FROM courses WHERE id = ? AND teacher_id = ?");
$stmt->bind_param("ii", $course_id, $teacher_id);
$stmt->execute();
$course = $stmt->get_result()->fetch_assoc();

if (!$course) {
    die("Course not found or access denied.");
}

$message = $_GET['message'] ?? "";

// Handle adding an activity
if (isset($_POST['add_activity'])) {
    $title = trim($_POST['activity_title'] ?? '');
    $instructions = trim($_POST['activity_instructions'] ?? '');

    if ($title && $instructions) {
        $stmt = $conn->prepare("INSERT INTO activities (course_id, title, instructions) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $course_id, $title, $instructions);
        if ($stmt->execute()) {
            header("Location: /capstone/pages/teacher/activities.php?course_id=$course_id&message=Activity added successfully");
            exit();
        }
    } else {
        $message = "Activity title and instructions required.";
    }
}

// Handle deleting an activity
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $stmt = $conn->prepare("DELETE FROM activities WHERE id = ? AND course_id = ?");
    $stmt->bind_param("ii", $delete_id, $course_id);
    $stmt->execute();
    header("Location: /capstone/pages/teacher/activities.php?course_id=$course_id&message=Activity deleted");
    exit();
}

// Get all activities for this course
$stmt = $conn->prepare("SELECT * FROM activities WHERE course_id = ? ORDER BY id DESC");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$activities = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get submission count for each activity
foreach ($activities as &$activity) {
    $subStmt = $conn->prepare("SELECT COUNT(*) as count FROM activity_submissions WHERE activity_id = ?");
    $subStmt->bind_param("i", $activity['id']);
    $subStmt->execute();
    $activity['submission_count'] = $subStmt->get_result()->fetch_assoc()['count'];
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Manage Activities - <?php echo htmlspecialchars($course['title'] ?? 'Activities'); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #1a73e8;
            --success: #34a853;
            --danger: #ea4335;
            --light-bg: #f8f9fa;
        }
        body {
            background: var(--light-bg);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .navbar {
            background: white;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            padding: 15px 0;
            margin-bottom: 30px;
        }
        .navbar h5 {
            margin: 0;
            color: var(--primary);
            font-weight: 600;
        }
        .back-btn {
            color: var(--primary);
            text-decoration: none;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .back-btn:hover {
            color: #1557b0;
        }
        .section-header {
            margin-bottom: 30px;
        }
        .section-header h2 {
            color: var(--primary);
            font-weight: 700;
            margin-bottom: 10px;
        }
        .alert {
            border-radius: 8px;
        }
        .card {
            border: none;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            border-radius: 8px;
            margin-bottom: 20px;
            transition: all 0.3s;
        }
        .card:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.12);
        }
        .card-header {
            background: var(--light-bg);
            border-bottom: 1px solid #dee2e6;
            padding: 15px 20px;
            font-weight: 600;
            border-radius: 8px 8px 0 0 !important;
        }
        .form-control, .form-select, textarea {
            border-radius: 6px;
            border: 1px solid #dee2e6;
        }
        .form-control:focus, .form-select:focus, textarea:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 0.2rem rgba(26, 115, 232, 0.25);
        }
        .btn-primary {
            background: var(--primary);
            border: none;
            border-radius: 6px;
            padding: 10px 20px;
        }
        .btn-primary:hover {
            background: #1557b0;
        }
        .btn-sm {
            border-radius: 4px;
            padding: 6px 12px;
            font-size: 12px;
        }
        .activity-item {
            background: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 12px;
            border-left: 4px solid var(--primary);
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.3s;
        }
        .activity-item:hover {
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }
        .activity-info h5 {
            margin: 0 0 5px 0;
            color: #1f2937;
            font-weight: 600;
        }
        .activity-info small {
            color: #6b7280;
        }
        .submission-badge {
            background: var(--primary);
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .activity-actions {
            display: flex;
            gap: 8px;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar">
        <div class="container">
            <a href="/capstone/pages/teacher/dashboard.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Back to Course
            </a>
            <h5 style="margin-top: 10px;"><i class="fas fa-tasks"></i> Manage Activities - <?php echo htmlspecialchars($course['title'] ?? 'Activities'); ?></h5>
        </div>
    </nav>

    <div class="container">
        <?php if ($message): ?>
            <div class="alert alert-info alert-dismissible fade show" role="alert">
                <i class="fas fa-info-circle"></i> <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Add New Activity -->
        <div class="card">
            <div class="card-header">
                <i class="fas fa-plus"></i> Add New Activity
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Activity Title</label>
                        <input type="text" name="activity_title" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Instructions</label>
                        <textarea name="activity_instructions" class="form-control" rows="6" required></textarea>
                    </div>
                    <button type="submit" name="add_activity" class="btn btn-primary">
                        <i class="fas fa-save"></i> Add Activity
                    </button>
                </form>
            </div>
        </div>

        <!-- List Activities -->
        <div class="section-header">
            <h2><i class="fas fa-list"></i> All Activities (<?php echo count($activities); ?>)</h2>
        </div>

        <?php if (empty($activities)): ?>
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i> No activities added yet.
            </div>
        <?php else: ?>
            <?php foreach ($activities as $activity): ?>
                <div class="activity-item">
                    <div class="activity-info">
                        <h5><?php echo htmlspecialchars($activity['title']); ?></h5>
                        <small><?php echo htmlspecialchars(substr($activity['instructions'], 0, 100)); ?>...</small>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <span class="submission-badge">
                            <i class="fas fa-check-circle"></i> <?php echo $activity['submission_count']; ?> Submissions
                        </span>
                        <div class="activity-actions">
                            <a href="/capstone/pages/teacher/view_submissions.php?activity_id=<?php echo $activity['id']; ?>&course_id=<?php echo $course_id; ?>" class="btn btn-sm btn-info">
                                <i class="fas fa-eye"></i> View Submissions
                            </a>
                            <a href="?course_id=<?php echo $course_id; ?>&delete_id=<?php echo $activity['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this activity?')">
                                <i class="fas fa-trash"></i> Delete
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
