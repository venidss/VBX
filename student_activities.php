<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['user_id'];
$course_id = $_GET['course_id'] ?? null;

if (!$course_id) {
    header("Location: student_dashboard.php");
    exit();
}

// Check enrollment
$stmt = $conn->prepare("SELECT * FROM enrollments WHERE student_id = ? AND course_id = ?");
$stmt->bind_param("ii", $student_id, $course_id);
$stmt->execute();
$enrollment = $stmt->get_result();

if ($enrollment->num_rows === 0) {
    header("Location: student_dashboard.php");
    exit();
}

// Fetch course name
$course_stmt = $conn->prepare("SELECT course_name FROM courses WHERE id = ?");
$course_stmt->bind_param("i", $course_id);
$course_stmt->execute();
$course_result = $course_stmt->get_result();
$course = $course_result->fetch_assoc();

// Fetch activities with submission status
$activities_stmt = $conn->prepare("
    SELECT a.*, COALESCE(s.status, 'not_submitted') as submission_status, s.grade 
    FROM activities a 
    LEFT JOIN activity_submissions s ON a.id = s.activity_id AND s.student_id = ? 
    WHERE a.course_id = ?
    ORDER BY a.id ASC
");
$activities_stmt->bind_param("ii", $student_id, $course_id);
$activities_stmt->execute();
$activities = $activities_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activities - <?= htmlspecialchars($course['course_name']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
            padding-top: 60px;
        }
        .navbar {
            box-shadow: 0 2px 4px rgba(0,0,0,.1);
        }
        .page-header {
            background: white;
            padding: 2rem;
            margin-bottom: 2rem;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,.1);
        }
        .activity-card {
            background: white;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 4px rgba(0,0,0,.1);
            transition: transform 0.2s;
        }
        .activity-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,.15);
        }
        .activity-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 0.5rem;
        }
        .activity-instructions {
            color: #6c757d;
            margin-bottom: 1rem;
        }
        .activity-status {
            font-size: 0.9rem;
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            display: inline-block;
            font-weight: 500;
        }
        .status-not-submitted {
            background-color: #f8d7da;
            color: #842029;
        }
        .status-submitted {
            background-color: #cff4fc;
            color: #055160;
        }
        .status-graded {
            background-color: #d1e7dd;
            color: #0f5132;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary fixed-top">
        <div class="container">
            <a class="navbar-brand" href="student_dashboard.php">
                <i class="fas fa-graduation-cap"></i> VISBAEXP Student Portal
            </a>
            <div class="ms-auto">
                <a href="student_course_view.php?id=<?= $course_id ?>" class="btn btn-light me-2">
                    <i class="fas fa-arrow-left"></i> Back to Course
                </a>
                <a href="logout.php" class="btn btn-light">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <div class="page-header">
            <h1><i class="fas fa-tasks"></i> Activities</h1>
            <p class="text-muted mb-0"><?= htmlspecialchars($course['course_name']) ?></p>
        </div>

        <?php if ($activities->num_rows > 0): ?>
            <?php while ($activity = $activities->fetch_assoc()): ?>
                <div class="activity-card">
                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                        <div class="flex-grow-1">
                            <div class="activity-title">
                                <i class="fas fa-clipboard-list text-warning"></i>
                                <?= htmlspecialchars($activity['title']) ?>
                            </div>
                            <div class="activity-instructions">
                                <?= nl2br(htmlspecialchars($activity['instructions'] ?? 'No instructions provided')) ?>
                            </div>
                            
                            <?php
                            $statusClass = '';
                            $statusText = '';
                            $statusIcon = '';
                            switch($activity['submission_status']) {
                                case 'graded':
                                    $statusClass = 'status-graded';
                                    $statusText = "Graded: " . $activity['grade'] . "%";
                                    $statusIcon = 'fa-check-circle';
                                    break;
                                case 'submitted':
                                    $statusClass = 'status-submitted';
                                    $statusText = "Submitted - Pending Grade";
                                    $statusIcon = 'fa-clock';
                                    break;
                                default:
                                    $statusClass = 'status-not-submitted';
                                    $statusText = "Not Submitted";
                                    $statusIcon = 'fa-exclamation-circle';
                            }
                            ?>
                            <span class="activity-status <?= $statusClass ?>">
                                <i class="fas <?= $statusIcon ?>"></i> <?= $statusText ?>
                            </span>
                        </div>
                        <div>
                            <a href="submit_activity.php?activity_id=<?= $activity['id'] ?>" class="btn btn-warning">
                                <i class="fas <?= $activity['submission_status'] === 'not_submitted' ? 'fa-upload' : 'fa-eye' ?>"></i>
                                <?= $activity['submission_status'] === 'not_submitted' ? 'Submit Activity' : 'View/Update' ?>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i> No activities available for this course yet.
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
