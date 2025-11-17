<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['user_id'];
$enrollError = "";
$enrollSuccess = "";

// Handle course enrollment
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['course_code'])) {
    $code = $_POST['course_code'];
    $stmt = $conn->prepare("SELECT * FROM courses WHERE code = ?");
    $stmt->bind_param("s", $code);
    $stmt->execute();
    $course = $stmt->get_result()->fetch_assoc();

    if ($course) {
        // Check if already enrolled
        $check = $conn->prepare("SELECT * FROM enrollments WHERE student_id = ? AND course_id = ?");
        $check->bind_param("ii", $student_id, $course['id']);
        $check->execute();
        $checkResult = $check->get_result();
        if ($checkResult->num_rows === 0) {
            $insert = $conn->prepare("INSERT INTO enrollments (student_id, course_id) VALUES (?, ?)");
            $insert->bind_param("ii", $student_id, $course['id']);
            if ($insert->execute()) {
                $enrollSuccess = "Successfully enrolled in course: " . htmlspecialchars($course['course_name']);
            } else {
                $enrollError = "Enrollment failed.";
            }
        } else {
            $enrollError = "You are already enrolled in this course.";
        }
    } else {
        $enrollError = "Course code not found.";
    }
}

// Get enrolled courses
$courses = $conn->prepare("SELECT c.id, c.course_name, c.code FROM courses c JOIN enrollments e ON c.id = e.course_id WHERE e.student_id = ?");
$courses->bind_param("i", $student_id);
$courses->execute();
$coursesResult = $courses->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Student Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
            padding-top: 60px;
        }
        .navbar {
            background: #ffffff !important;
            box-shadow: 0 2px 4px rgba(0,0,0,0.08);
            border-bottom: 3px solid #1a73e8;
        }
        .navbar .navbar-brand {
            color: #1a73e8 !important;
            font-weight: 600;
        }
        .course-card {
            border-left: 4px solid #37005d;
            transition: transform 0.2s;
            margin-bottom: 1rem;
        }
        .course-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 8px rgba(0,0,0,.1);
        }
        .enroll-form {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,.1);
            margin-bottom: 2rem;
        }
        .alert {
            animation: fadeIn 0.5s;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-light bg-white fixed-top shadow-sm">
    <div class="container">        <a class="navbar-brand" href="#">
            <i class="fas fa-graduation-cap"></i> VISBAEXP Student Dashboard
        </a>
        <div class="ms-auto">
            <a href="logout.php" class="btn btn-light">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </div>
</nav>

<div class="container py-4">
    <div class="enroll-form">
        <h4 class="mb-4"><i class="fas fa-plus-circle"></i> Enroll in a Course</h4>
        <form method="post" action="" class="row g-3">
            <div class="col-md-9">
                <input type="text" class="form-control" name="course_code" placeholder="Enter course code" required>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-plus"></i> Enroll
                </button>
            </div>
        </form>

        <?php if ($enrollError): ?>
            <div class="alert alert-danger mt-3">
                <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($enrollError) ?>
            </div>
        <?php elseif ($enrollSuccess): ?>
            <div class="alert alert-success mt-3">
                <i class="fas fa-check-circle"></i> <?= htmlspecialchars($enrollSuccess) ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="row">
        <div class="col-12">
            <h4 class="mb-4">
                <i class="fas fa-book"></i> Your Enrolled Courses
            </h4>
            <?php if ($coursesResult->num_rows > 0): ?>
                <div class="row">
                    <?php while ($course = $coursesResult->fetch_assoc()): ?>
                        <div class="col-md-6 mb-3">
                            <div class="card course-card">
                                <div class="card-body">
                                    <h5 class="card-title"><?= htmlspecialchars($course['course_name']) ?></h5>
                                    <p class="card-text text-muted">
                                        <i class="fas fa-hashtag"></i> Code: <?= htmlspecialchars($course['code']) ?>
                                    </p>
                                    <a href="student_course_view.php?id=<?= $course['id'] ?>" 
                                       class="btn btn-primary btn-sm">
                                        <i class="fas fa-arrow-right"></i> View Course
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> You are not enrolled in any course yet.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
