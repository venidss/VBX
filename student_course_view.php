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
$stmt = $conn->prepare("SELECT * FROM enrollments WHERE student_id = ? AND course_id = ?");
$stmt->bind_param("ii", $student_id, $course_id);
$stmt->execute();
$enrollment = $stmt->get_result();

if ($enrollment->num_rows === 0) {
    echo "You are not enrolled in this course.";
    exit();
}

// Fetch course name
$course_stmt = $conn->prepare("SELECT course_name FROM courses WHERE id = ?");
$course_stmt->bind_param("i", $course_id);
$course_stmt->execute();
$course_result = $course_stmt->get_result();
$course = $course_result->fetch_assoc();

// Fetch content safely using prepared statements
$lectures_stmt = $conn->prepare("SELECT * FROM lectures WHERE course_id = ?");
$lectures_stmt->bind_param("i", $course_id);
$lectures_stmt->execute();
$lectures = $lectures_stmt->get_result();

$activities_stmt = $conn->prepare("
    SELECT a.*, COALESCE(s.status, 'not_submitted') as submission_status, s.grade 
    FROM activities a 
    LEFT JOIN activity_submissions s ON a.id = s.activity_id AND s.student_id = ? 
    WHERE a.course_id = ?
");
$activities_stmt->bind_param("ii", $student_id, $course_id);
$activities_stmt->execute();
$activities = $activities_stmt->get_result();

$quizzes_stmt = $conn->prepare("SELECT * FROM quizzes WHERE course_id = ?");
$quizzes_stmt->bind_param("i", $course_id);
$quizzes_stmt->execute();
$quizzes = $quizzes_stmt->get_result();

// Get any success message
$message = $_GET['message'] ?? '';
?>

<!DOCTYPE html>
<html>
<head>    <title>VISBAEXP - <?= htmlspecialchars($course['course_name']) ?></title>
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
        .course-header {
            background: white;
            padding: 2rem;
            margin-bottom: 2rem;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,.1);
        }
        .activity-item {
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
        }
        .activity-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,.1);
        }
        .activity-status {
            font-size: 0.9rem;
            padding: 0.25rem 0.75rem;
            border-radius: 1rem;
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
        .section {
            background: white;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 4px rgba(0,0,0,.1);
        }
        .section-header {
            padding: 1rem;
            border-bottom: 1px solid #dee2e6;
            background: #f8f9fa;
        }
        .section-content {
            padding: 1.5rem;
        }
        .quiz-item {
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            transition: transform 0.2s;
        }
        .quiz-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,.1);
        }
        /* Remove nav-tabs related CSS */
        .btn-quiz {
            background: #007bff;
            color: white;
            padding: 0.5rem 1.5rem;
            border-radius: 4px;
            border: none;
            transition: background 0.2s;
        }
        .btn-quiz:hover {
            background: #0056b3;
        }
        .quiz-score {
            background: #e9ecef;
            padding: 1rem;
            border-radius: 4px;
            margin-top: 1rem;
        }
        .question-card {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }
        .chapter-section {
            background: white;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 4px rgba(0,0,0,.1);
        }
        .chapter-header {
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid #dee2e6;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            cursor: pointer;
            transition: all 0.3s ease;
            border-radius: 8px 8px 0 0;
        }
        .chapter-header:hover {
            opacity: 0.9;
        }
        .chapter-header i {
            transition: transform 0.3s ease;
        }
        .chapter-header.collapsed i {
            transform: rotate(-90deg);
        }
        .topic-list {
            padding: 0;
            margin: 0;
            list-style: none;
        }
        .topic-item {
            padding: 1rem 1.5rem;
            border-bottom: 1px solid #f0f0f0;
            transition: background 0.2s;
            cursor: pointer;
        }
        .topic-item:last-child {
            border-bottom: none;
        }
        .topic-item:hover {
            background: #f8f9fa;
        }
        .topic-icon {
            color: #667eea;
            margin-right: 0.75rem;
            font-size: 1.1rem;
        }
        .topic-title {
            font-weight: 500;
            color: #2c3e50;
        }
        .topic-description {
            color: #6c757d;
            font-size: 0.9rem;
            margin-top: 0.25rem;
        }
        .hover-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .hover-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 16px rgba(0,0,0,0.15) !important;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary fixed-top">
        <div class="container">            <a class="navbar-brand" href="student_dashboard.php">
                <i class="fas fa-graduation-cap"></i> VISBAEXP Student Portal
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
            <h1><?= htmlspecialchars($course['course_name']) ?></h1>
            <p class="text-muted">Welcome to your course dashboard. Select a section below to get started.</p>
        </div>

        <!-- Course Navigation Cards -->
        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm hover-card">
                    <div class="card-body text-center p-4">
                        <div class="mb-3">
                            <i class="fas fa-book-open fa-3x text-primary"></i>
                        </div>
                        <h5 class="card-title">Chapters</h5>
                        <p class="card-text text-muted">Access course chapters and topics</p>
                        <a href="student_chapters.php?course_id=<?= $course_id ?>" class="btn btn-primary">
                            <i class="fas fa-arrow-right"></i> View Chapters
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm hover-card">
                    <div class="card-body text-center p-4">
                        <div class="mb-3">
                            <i class="fas fa-file-alt fa-3x text-success"></i>
                        </div>
                        <h5 class="card-title">Lectures</h5>
                        <p class="card-text text-muted">View and download lecture materials</p>
                        <a href="student_lectures.php?course_id=<?= $course_id ?>" class="btn btn-success">
                            <i class="fas fa-arrow-right"></i> View Lectures
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm hover-card">
                    <div class="card-body text-center p-4">
                        <div class="mb-3">
                            <i class="fas fa-tasks fa-3x text-warning"></i>
                        </div>
                        <h5 class="card-title">Activities</h5>
                        <p class="card-text text-muted">Submit and track your activities</p>
                        <a href="student_activities.php?course_id=<?= $course_id ?>" class="btn btn-warning">
                            <i class="fas fa-arrow-right"></i> View Activities
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm hover-card">
                    <div class="card-body text-center p-4">
                        <div class="mb-3">
                            <i class="fas fa-question-circle fa-3x text-info"></i>
                        </div>
                        <h5 class="card-title">Quizzes</h5>
                        <p class="card-text text-muted">Take quizzes and view your scores</p>
                        <a href="student_quizzes.php?course_id=<?= $course_id ?>" class="btn btn-info">
                            <i class="fas fa-arrow-right"></i> View Quizzes
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm hover-card">
                    <div class="card-body text-center p-4">
                        <div class="mb-3">
                            <i class="fas fa-code fa-3x text-danger"></i>
                        </div>
                        <h5 class="card-title">VB.NET Simulation</h5>
                        <p class="card-text text-muted">Practice coding in the simulator</p>
                        <a href="vbnet_simulation.php?course_id=<?= $course_id ?>" class="btn btn-danger">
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
