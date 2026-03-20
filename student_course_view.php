<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['user_id'];
$course_id = $_GET['id'] ?? null;

if (!$course_id) {
    echo "No course specified.";
    exit();
}

// Check enrollment
$stmt = $conn->prepare("SELECT id FROM enrollments WHERE student_id = ? AND course_id = ?");
if (!$stmt) {
    die("Database error: " . $conn->error);
}
$stmt->bind_param("ii", $student_id, $course_id);
$stmt->execute();
$enrollment = $stmt->get_result();

if ($enrollment->num_rows === 0) {
    echo "You are not enrolled in this course.";
    exit();
}

// Fetch course name
$course_stmt = $conn->prepare("SELECT id, course_name, code FROM courses WHERE id = ?");
if (!$course_stmt) {
    die("Database error: " . $conn->error);
}
$course_stmt->bind_param("i", $course_id);
$course_stmt->execute();
$course_result = $course_stmt->get_result();
$course = $course_result->fetch_assoc();

if (!$course) {
    echo "Course not found.";
    exit();
}

// Fetch content safely using prepared statements
$lectures_stmt = $conn->prepare("SELECT * FROM lectures WHERE course_id = ?");
if (!$lectures_stmt) {
    die("Database error: " . $conn->error);
}
$lectures_stmt->bind_param("i", $course_id);
$lectures_stmt->execute();
$lectures = $lectures_stmt->get_result();

$activities_stmt = $conn->prepare("
    SELECT a.*, COALESCE(s.status, 'not_submitted') as submission_status, s.grade 
    FROM activities a 
    LEFT JOIN activity_submissions s ON a.id = s.activity_id AND s.student_id = ? 
    WHERE a.course_id = ?
");
if (!$activities_stmt) {
    die("Database error: " . $conn->error);
}
$activities_stmt->bind_param("ii", $student_id, $course_id);
$activities_stmt->execute();
$activities = $activities_stmt->get_result();

$quizzes_stmt = $conn->prepare("SELECT * FROM quizzes WHERE course_id = ?");
if (!$quizzes_stmt) {
    die("Database error: " . $conn->error);
}
$quizzes_stmt->bind_param("i", $course_id);
$quizzes_stmt->execute();
$quizzes = $quizzes_stmt->get_result();

// Get any success message
$message = $_GET['message'] ?? '';
?>

<!DOCTYPE html>
<html>
<head>    <title>VB EXPLORER - <?= htmlspecialchars($course['course_name'] ?? 'Course') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #1a73e8;
            --success: #34a853;
            --danger: #ea4335;
            --warning: #fbbc04;
            --info: #4285f4;
            --light-bg: #f8f9fa;
        }
        body {
            background-color: var(--light-bg);
            padding-top: 60px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .navbar {
            box-shadow: 0 2px 4px rgba(0,0,0,.1);
            background: white;
            border-bottom: 3px solid var(--primary);
        }
        .navbar-brand {
            color: var(--primary) !important;
            font-weight: 700;
            font-size: 1.3rem;
        }
        .nav-link {
            color: #6b7280 !important;
            transition: color 0.3s;
            margin-left: 10px;
        }
        .nav-link:hover {
            color: var(--primary) !important;
        }
        .course-header {
            background: white;
            padding: 2.5rem;
            margin-bottom: 2.5rem;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,.08);
            border-left: 5px solid var(--primary);
        }
        .course-header h1 {
            color: #1f2937;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        .course-header p {
            font-size: 1rem;
            color: #6b7280;
            margin-bottom: 0;
        }
        .card {
            border: none;
            transition: all 0.3s ease;
            border-radius: 12px;
            overflow: hidden;
        }
        .card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 24px rgba(0,0,0,0.12) !important;
        }
        .card-body {
            text-align: center;
            padding: 2rem 1.5rem;
        }
        .card-body i {
            margin-bottom: 1rem;
            transition: transform 0.3s ease;
        }
        .card:hover .card-body i {
            transform: scale(1.1);
        }
        .card-title {
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 0.75rem;
            font-size: 1.1rem;
        }
        .card-text {
            color: #6b7280;
            font-size: 0.95rem;
            margin-bottom: 1.5rem;
        }
        .btn {
            border-radius: 8px;
            padding: 0.65rem 1.5rem;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
        }
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        .btn-primary:hover {
            background: #1557b0;
            color: white;
        }
        .btn-success {
            background: var(--success);
            color: white;
        }
        .btn-success:hover {
            background: #2d8659;
            color: white;
        }
        .btn-warning {
            background: var(--warning);
            color: #1f2937;
        }
        .btn-warning:hover {
            background: #f0a500;
            color: #1f2937;
        }
        .btn-info {
            background: var(--info);
            color: white;
        }
        .btn-info:hover {
            background: #3367d6;
            color: white;
        }
        .btn-danger {
            background: var(--danger);
            color: white;
        }
        .btn-danger:hover {
            background: #d33627;
            color: white;
        }
        .alert {
            border-radius: 8px;
            border: none;
        }
        .alert-success {
            background: rgba(52, 168, 83, 0.1);
            color: #0f5132;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg fixed-top">
        <div class="container">            
            <a class="navbar-brand" href="student_dashboard.php">
                <i class="fas fa-graduation-cap"></i> VB EXPLORER Student Portal
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="student_dashboard.php">
                            <i class="fas fa-home"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <?php if (!empty($message)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="course-header">
            <h1><?= htmlspecialchars($course['course_name'] ?? 'Course') ?></h1>
            <p class="text-muted">Welcome to your course dashboard. Select a section below to get started.</p>
        </div>

        <!-- Course Navigation Cards -->
        <div class="row g-4">
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <div class="mb-3">
                            <i class="fas fa-book-open fa-3x" style="color: var(--primary);"></i>
                        </div>
                        <h5 class="card-title">Chapters</h5>
                        <p class="card-text">Access course chapters and topics</p>
                        <a href="student_chapters.php?course_id=<?= $course_id ?>" class="btn btn-primary w-100">
                            <i class="fas fa-arrow-right"></i> View Chapters
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <div class="mb-3">
                            <i class="fas fa-file-alt fa-3x" style="color: var(--success);"></i>
                        </div>
                        <h5 class="card-title">Lectures</h5>
                        <p class="card-text">View and download lecture materials</p>
                        <a href="student_lectures.php?course_id=<?= $course_id ?>" class="btn btn-success w-100">
                            <i class="fas fa-arrow-right"></i> View Lectures
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <div class="mb-3">
                            <i class="fas fa-tasks fa-3x" style="color: var(--warning);"></i>
                        </div>
                        <h5 class="card-title">Activities</h5>
                        <p class="card-text">Submit and track your activities</p>
                        <a href="student_activities.php?course_id=<?= $course_id ?>" class="btn btn-warning w-100">
                            <i class="fas fa-arrow-right"></i> View Activities
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <div class="mb-3">
                            <i class="fas fa-question-circle fa-3x" style="color: var(--info);"></i>
                        </div>
                        <h5 class="card-title">Quizzes</h5>
                        <p class="card-text">Take quizzes and view your scores</p>
                        <a href="student_quizzes.php?course_id=<?= $course_id ?>" class="btn btn-info w-100">
                            <i class="fas fa-arrow-right"></i> View Quizzes
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <div class="mb-3">
                            <i class="fas fa-code fa-3x" style="color: var(--danger);"></i>
                        </div>
                        <h5 class="card-title">VB.NET Simulation</h5>
                        <p class="card-text">Practice coding in the simulator</p>
                        <a href="vbnet_simulation.php?course_id=<?= $course_id ?>" class="btn btn-danger w-100">
                            <i class="fas fa-arrow-right"></i> Open Simulator
                        </a>
                    </div>
                </div>
            </div>
        </div>

    </div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
