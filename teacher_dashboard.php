<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: login.php");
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

// Get user details
$userStmt = $conn->prepare("SELECT fullname FROM users WHERE id = ?");
$userStmt->bind_param("i", $teacher_id);
$userStmt->execute();
$userRes = $userStmt->get_result()->fetch_assoc();
$teacher_name = $userRes['fullname'] ?? 'Teacher';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard | VB EXPLORER</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3f37c9;
            --accent-color: #4895ef;
            --success-color: #4cc9f0;
            --dark-bg: #f8f9fa;
            --card-shadow: 0 10px 30px rgba(0,0,0,0.05);
            --hover-shadow: 0 15px 35px rgba(0,0,0,0.1);
        }
        
        body {
            background-color: var(--dark-bg);
            font-family: 'Outfit', sans-serif;
            color: #2b2d42;
        }

        /* Navbar Styling */
        .navbar {
            background: rgba(255, 255, 255, 0.95) !important;
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 15px rgba(0,0,0,0.04);
            padding: 1rem 0;
        }
        
        .navbar-brand {
            font-weight: 700;
            color: var(--primary-color) !important;
            font-size: 1.5rem;
            letter-spacing: -0.5px;
        }

        /* Hero Section */
        .dashboard-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 3rem 0 5rem;
            border-radius: 0 0 50px 50px;
            margin-bottom: -3rem;
            position: relative;
            overflow: hidden;
        }
        
        .dashboard-header::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: url('data:image/svg+xml,<svg width="20" height="20" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><circle cx="2" cy="2" r="2" fill="rgba(255,255,255,0.1)"/></svg>') repeat;
            opacity: 0.3;
        }

        /* Cards */
        .custom-card {
            border: none;
            border-radius: 20px;
            background: white;
            box-shadow: var(--card-shadow);
            transition: all 0.3s ease;
            overflow: hidden;
        }
        
        .custom-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--hover-shadow);
        }

        /* Input */
        .create-input-group {
            background: white;
            padding: 0.5rem;
            border-radius: 50px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            border: 1px solid rgba(0,0,0,0.05);
        }
        
        .create-input-group input {
            border: none;
            padding-left: 1.5rem;
            font-size: 1.1rem;
        }
        
        .create-input-group input:focus {
            box-shadow: none;
        }
        
        .btn-create {
            border-radius: 50px;
            padding: 0.8rem 2rem;
            font-weight: 600;
            background: var(--primary-color);
            border: none;
            transition: all 0.2s;
        }
        
        .btn-create:hover {
            background: var(--secondary-color);
            transform: scale(1.02);
        }

        /* Course Cards */
        .course-card-premium {
            border: none;
            border-radius: 20px;
            overflow: hidden;
            background: white;
            box-shadow: var(--card-shadow);
            transition: all 0.3s ease;
            height: 100%;
        }
        
        .course-card-premium:hover {
            transform: translateY(-5px);
            box-shadow: var(--hover-shadow);
        }
        
        .course-header {
            height: 120px;
            background: linear-gradient(45deg, #4facfe 0%, #00f2fe 100%);
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 3rem;
        }
        
        .course-body {
            padding: 1.5rem;
        }

        .btn-view-course {
            width: 100%;
            padding: 0.8rem;
            border-radius: 12px;
            font-weight: 600;
            background: rgba(67, 97, 238, 0.1);
            color: var(--primary-color);
            border: none;
            transition: all 0.2s;
        }
        
        .btn-view-course:hover {
            background: var(--primary-color);
            color: white;
        }
        
        .animate-fade-in {
            animation: fadeIn 0.6s ease-out forwards;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .course-code-badge {
            background: #e9ecef;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-family: monospace;
            font-weight: bold;
            color: var(--primary-color);
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg sticky-top">
    <div class="container">
        <a class="navbar-brand" href="#">
            <i class="fas fa-chalkboard-teacher me-2"></i>VB EXPLORER
        </a>
        <div class="ms-auto">
            <span class="me-3 text-muted fw-medium d-none d-md-inline">Welcome back, <?= htmlspecialchars($teacher_name) ?></span>
            <a href="logout.php" class="btn btn-outline-danger rounded-pill px-4 btn-sm">
                <i class="fas fa-sign-out-alt me-2"></i>Logout
            </a>
        </div>
    </div>
</nav>

<div class="dashboard-header text-center">
    <div class="container">
        <h1 class="display-4 fw-bold mb-3">Teacher Dashboard</h1>
        <p class="lead opacity-75 mb-5">Manage your courses, create new classes, and track student progress.</p>
    </div>
</div>

<div class="container" style="margin-top: -3rem; position: relative; z-index: 10;">
    <!-- Course Creation Section -->
    <div class="row justify-content-center mb-5">
        <div class="col-lg-8">
            <div class="custom-card p-4 animate-fade-in">
                <form method="POST" class="d-flex align-items-center flex-column flex-md-row gap-3">
                    <div class="flex-grow-1 w-100">
                        <label class="form-label text-muted small fw-bold text-uppercase ms-3">Create New Course</label>
                        <div class="create-input-group d-flex align-items-center">
                            <i class="fas fa-book-open text-muted ms-3"></i>
                            <input type="text" name="course_name" class="form-control shadow-none bg-transparent" placeholder="Enter course name..." required>
                        </div>
                    </div>
                    <div class="mt-4 mt-md-0">
                        <button type="submit" name="create_course" class="btn btn-create btn-primary text-white shadow-lg">
                            <i class="fas fa-plus-circle me-2"></i>Create Course
                        </button>
                    </div>
                </form>
                
                <?php if ($message): ?>
                    <div class="alert alert-<?= strpos($message, 'Error') !== false ? 'danger' : 'success' ?> mt-3 rounded-pill text-center border-0 fw-bold">
                        <i class="fas fa-<?= strpos($message, 'Error') !== false ? 'exclamation-circle' : 'check-circle' ?> me-2"></i> <?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Courses Section -->
    <div class="mb-5 animate-fade-in" style="animation-delay: 0.1s;">
        <h3 class="fw-bold mb-4"><i class="fas fa-layer-group text-primary me-2"></i>Your Courses</h3>
        
        <?php if ($courses->num_rows > 0): ?>
            <div class="row g-4">
                <?php while ($row = $courses->fetch_assoc()): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="course-card-premium d-flex flex-column">
                            <div class="course-header">
                                <i class="fas fa-chalkboard opacity-50"></i>
                            </div>
                            <div class="course-body d-flex flex-column flex-grow-1">
                                <h4 class="card-title fw-bold mb-2"><?= htmlspecialchars($row['course_name']) ?></h4>
                                <div class="mb-4">
                                    <span class="badge bg-secondary bg-opacity-10 text-secondary border rounded-pill">
                                        <i class="fas fa-key me-1"></i>Code: <?= htmlspecialchars($row['code']) ?>
                                    </span>
                                </div>
                                <div class="mt-auto">
                                    <a href="teacher_course.php?id=<?= $row['id'] ?>" class="btn btn-view-course">
                                        Open Course <i class="fas fa-arrow-right ms-2"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <img src="https://cdn-icons-png.flaticon.com/512/7486/7486744.png" alt="Empty" width="150" class="opacity-50 mb-4">
                <h4 class="text-muted">You haven't created any courses yet.</h4>
                <p class="text-muted">Use the form above to create your first class!</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
