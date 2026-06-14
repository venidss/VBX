<?php
session_start();
include __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: /capstone/pages/auth/login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$message = "";

// Only run course creation logic if the form was submitted
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['create_course']) && isset($_POST['course_name'])) {
    $course_name = trim($_POST['course_name']);
    $code = strtoupper(substr(md5(uniqid(rand(), true)), 0, 6));

    // Check if code already exists
    $stmt = $conn->prepare("SELECT id FROM courses WHERE code = ?");
    if (!$stmt) {
        die("Prepare failed: " . $conn->error);
    }
    $stmt->bind_param("s", $code);
    $stmt->execute();
    $res = $stmt->get_result();

    $attempt = 0;
    while ($res->num_rows > 0 && $attempt < 5) {
        $code = strtoupper(substr(md5(uniqid(rand(), true)), 0, 6));
        $stmt->bind_param("s", $code);
        $stmt->execute();
        $res = $stmt->get_result();
        $attempt++;
    }

    $stmt->close();

    $stmt = $conn->prepare("INSERT INTO courses (teacher_id, course_name, code) VALUES (?, ?, ?)");
    if (!$stmt) {
        die("Insert failed: " . $conn->error);
    }
    $stmt->bind_param("iss", $teacher_id, $course_name, $code);
    if ($stmt->execute()) {
        $message = "Course '$course_name' created with code: $code";
    } else {
        $message = "Error creating course: " . $stmt->error;
    }
    $stmt->close();


}

// Fetch teacher's courses
$stmt = $conn->prepare("SELECT * FROM courses WHERE teacher_id = ?");
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$courses = $stmt->get_result();
?>


<!DOCTYPE html>
<html>

<head>
    <title>VB EXPLORER - Teacher Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
            padding-top: 60px;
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

        .course-card {
            background: white;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            box-shadow: 0 2px 4px rgba(0, 0, 0, .1);
            transition: transform 0.2s;
        }

        .course-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, .1);
        }

        .course-code {
            background: #e9ecef;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-family: monospace;
        }

        .create-course-card {
            background: white;
            border-radius: 8px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 4px rgba(0, 0, 0, .1);
        }
    </style>
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-white fixed-top shadow-sm">
        <div class="container"> <a class="navbar-brand" href="#">
                <i class="fas fa-chalkboard-teacher"></i> VB EXPLORER Teacher Dashboard
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="/capstone/pages/teacher/lesson_sections.php">
                            <i class="fas fa-layer-group"></i> Manage Lessons
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/capstone/views/section_quiz_scores.php">
                            <i class="fas fa-chart-bar"></i> All Scores
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/capstone/pages/auth/logout.php">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <div class="create-course-card">
            <h3><i class="fas fa-plus-circle"></i> Create New Course</h3>
            <?php if ($message): ?>
                <div class="alert alert-<?= strpos($message, 'Error') !== false ? 'danger' : 'success' ?> mt-3">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="mt-3">
                <div class="mb-3">
                    <label class="form-label">Course Name</label>
                    <input type="text" name="course_name" class="form-control" required>
                </div>
                <button type="submit" name="create_course" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Create Course
                </button>
            </form>
        </div>

        <h3><i class="fas fa-book"></i> Your Courses</h3>
        <div class="row">
            <?php while ($row = $courses->fetch_assoc()): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="course-card">
                        <h4><?= htmlspecialchars($row['course_name']) ?></h4>
                        <p class="text-muted mb-3">
                            Code: <span class="course-code"><?= htmlspecialchars($row['code']) ?></span>
                        </p>
                        <a href="/capstone/pages/teacher/course.php?id=<?= $row['id'] ?>" class="btn btn-primary">
                            <i class="fas fa-arrow-right"></i> Open Course
                        </a>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>