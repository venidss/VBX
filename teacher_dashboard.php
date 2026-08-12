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

// Fetch teacher's courses with student count
$courses = $conn->prepare("SELECT c.*, (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id) as student_count FROM courses c WHERE c.teacher_id = ? ORDER BY c.id DESC");
$courses->bind_param("i", $teacher_id);
$courses->execute();
$coursesResult = $courses->get_result();
$total_courses = $coursesResult->num_rows;

// Fetch total students enrolled
$studentsStmt = $conn->prepare("SELECT COUNT(DISTINCT e.student_id) as total_students FROM enrollments e JOIN courses c ON e.course_id = c.id WHERE c.teacher_id = ?");
$studentsStmt->bind_param("i", $teacher_id);
$studentsStmt->execute();
$total_students = $studentsStmt->get_result()->fetch_assoc()['total_students'] ?? 0;

// Fetch total quizzes
$quizzesStmt = $conn->prepare("SELECT COUNT(*) as total_quizzes FROM quizzes q JOIN courses c ON q.course_id = c.id WHERE c.teacher_id = ?");
$quizzesStmt->bind_param("i", $teacher_id);
$quizzesStmt->execute();
$total_quizzes = $quizzesStmt->get_result()->fetch_assoc()['total_quizzes'] ?? 0;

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
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #6A5AE0;
            --secondary-color: #4F8CFF;
            --dark-bg: #FAFAFF;
            --card-shadow: 0 10px 30px rgba(106, 90, 224, 0.08);
            --hover-shadow: 0 15px 35px rgba(106, 90, 224, 0.15);
        }
        
        body {
            background-color: var(--dark-bg);
            font-family: 'Outfit', 'Inter', sans-serif;
            color: #14172B;
        }

        /* Navbar Styling */
        .navbar {
            background: rgba(255, 255, 255, 0.95) !important;
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 15px rgba(106, 90, 224, 0.06);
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
            background: linear-gradient(135deg, #6A5AE0 0%, #7B61FF 50%, #4F8CFF 100%);
            color: white;
            padding: 3rem 0 5.5rem;
            border-radius: 0 0 40px 40px;
            margin-bottom: -3rem;
            position: relative;
            overflow: hidden;
        }
        
        .dashboard-header::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: url('data:image/svg+xml,<svg width="20" height="20" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><circle cx="2" cy="2" r="2" fill="rgba(255,255,255,0.12)"/></svg>') repeat;
            opacity: 0.4;
        }

        /* Cards */
        .custom-card {
            border: 1.5px solid #E6E9FF;
            border-radius: 20px;
            background: white;
            box-shadow: var(--card-shadow);
            transition: all 0.3s ease;
            overflow: hidden;
        }
        
        .custom-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--hover-shadow);
        }

        /* Create Input */
        .create-input-group {
            background: #FAFAFF;
            padding: 0.5rem 0.5rem 0.5rem 1.25rem;
            border-radius: 50px;
            border: 1.5px solid #E6E9FF;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .create-input-group input {
            border: none;
            background: transparent;
            padding-left: 0;
            font-size: 1rem;
        }
        
        .create-input-group input:focus {
            box-shadow: none;
            background: transparent;
        }
        
        .btn-create {
            border-radius: 50px;
            padding: 0.75rem 1.75rem;
            font-weight: 600;
            background: linear-gradient(135deg, #6A5AE0, #4F8CFF);
            border: none;
            color: white;
            transition: all 0.2s;
        }
        
        .btn-create:hover {
            opacity: 0.92;
            transform: scale(1.02);
            color: white;
        }

        /* Stat Grid */
        .dash-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1.25rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: #fff;
            border-radius: 18px;
            padding: 1.4rem 1.5rem;
            box-shadow: 0 8px 25px rgba(106, 90, 224, 0.06);
            display: flex;
            align-items: center;
            gap: 1.25rem;
            border: 1.5px solid #E6E9FF;
            transition: all 0.25s ease;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            border-color: #6A5AE0;
            box-shadow: 0 12px 30px rgba(106, 90, 224, 0.12);
        }

        .stat-icon {
            width: 56px;
            height: 56px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
            flex-shrink: 0;
        }

        .stat-val {
            font-size: 2rem;
            font-weight: 700;
            color: #14172B;
            line-height: 1;
        }

        .stat-label {
            font-size: 0.82rem;
            color: #5A5980;
            margin-top: 0.35rem;
            font-weight: 500;
        }

        /* Course Cards */
        .course-card-premium {
            border: 1.5px solid #E6E9FF;
            border-radius: 20px;
            overflow: hidden;
            background: white;
            box-shadow: var(--card-shadow);
            transition: all 0.3s ease;
            height: 100%;
            display: flex;
            flex-direction: column;
        }
        
        .course-card-premium:hover {
            transform: translateY(-5px);
            border-color: #6A5AE0;
            box-shadow: var(--hover-shadow);
        }
        
        .course-header {
            height: 120px;
            background: linear-gradient(135deg, #6A5AE0 0%, #4F8CFF 100%);
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 3.2rem;
        }
        
        .course-body {
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            flex-grow: 1;
        }

        .btn-view-course {
            width: 100%;
            padding: 0.75rem;
            border-radius: 12px;
            font-weight: 600;
            background: rgba(106, 90, 224, 0.08);
            color: var(--primary-color);
            border: none;
            transition: all 0.2s;
            text-decoration: none;
            display: block;
            text-align: center;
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
            background: #F3F0FF;
            color: #6A5AE0;
            border: 1px solid #E6E9FF;
            padding: 0.3rem 0.75rem;
            border-radius: 30px;
            font-family: monospace;
            font-weight: 700;
            font-size: 0.8rem;
        }

        .student-count-badge {
            background: #E6F9FF;
            color: #0088CC;
            border: 1px solid #BEEAFF;
            padding: 0.3rem 0.75rem;
            border-radius: 30px;
            font-weight: 600;
            font-size: 0.8rem;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg sticky-top">
    <div class="container">
        <a class="navbar-brand" href="#">
            <i class="fas fa-chalkboard-teacher me-2"></i>VB EXPLORER
        </a>
        <div class="ms-auto d-flex align-items-center">
            <span class="me-3 text-muted fw-medium d-none d-md-inline">Welcome back, <?= htmlspecialchars($teacher_name) ?></span>
            <a href="logout.php" class="btn btn-outline-danger rounded-pill px-4 btn-sm">
                <i class="fas fa-sign-out-alt me-2"></i>Logout
            </a>
        </div>
    </div>
</nav>

<div class="dashboard-header text-center">
    <div class="container">
        <h1 class="display-4 fw-bold mb-3">Teacher Control Center</h1>
        <p class="lead opacity-85 mb-5">Manage your courses, monitor student performance, and create new learning paths.</p>
    </div>
</div>

<div class="container" style="margin-top: -3rem; position: relative; z-index: 10;">
    <!-- Course Creation Section -->
    <div class="row justify-content-center mb-4">
        <div class="col-lg-10">
            <div class="custom-card p-4 animate-fade-in">
                <form method="POST" class="d-flex align-items-center flex-column flex-md-row gap-3">
                    <div class="flex-grow-1 w-100">
                        <label class="form-label text-muted small fw-bold text-uppercase ms-3">Create New Course</label>
                        <div class="create-input-group d-flex align-items-center">
                            <i class="fas fa-book-open text-muted ms-2"></i>
                            <input type="text" name="course_name" class="form-control shadow-none bg-transparent" placeholder="Enter course name (e.g. VB.NET Fundamentals)..." required>
                        </div>
                    </div>
                    <div class="mt-4 mt-md-0 align-self-md-end">
                        <button type="submit" name="create_course" class="btn btn-create text-white shadow-lg">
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

    <!-- Stats Cards Row -->
    <div class="row justify-content-center mb-4 animate-fade-in" style="animation-delay: 0.1s;">
        <div class="col-lg-10">
            <div class="dash-stats">
                <div class="stat-card">
                    <div class="stat-icon" style="background:#F3F0FF; color:#6A5AE0;">
                        <i class="fas fa-book-open"></i>
                    </div>
                    <div>
                        <div class="stat-val"><?= $total_courses ?></div>
                        <div class="stat-label">Active Courses</div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon" style="background:#E6F9FF; color:#0088CC;">
                        <i class="fas fa-users"></i>
                    </div>
                    <div>
                        <div class="stat-val"><?= $total_students ?></div>
                        <div class="stat-label">Enrolled Students</div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon" style="background:#FFF3E0; color:#FF9800;">
                        <i class="fas fa-award"></i>
                    </div>
                    <div>
                        <div class="stat-val"><?= $total_quizzes ?></div>
                        <div class="stat-label">Published Quizzes</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Courses Section -->
    <div class="row justify-content-center mb-5 animate-fade-in" style="animation-delay: 0.2s;">
        <div class="col-lg-10">
            <h3 class="fw-bold mb-4"><i class="fas fa-layer-group text-primary me-2"></i>Your Courses</h3>
            
            <?php if ($coursesResult->num_rows > 0): ?>
                <div class="row g-4">
                    <?php while ($row = $coursesResult->fetch_assoc()): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="course-card-premium d-flex flex-column">
                                <div class="course-header">
                                    <i class="fas fa-chalkboard opacity-50"></i>
                                </div>
                                <div class="course-body d-flex flex-column flex-grow-1">
                                    <h4 class="card-title fw-bold mb-2"><?= htmlspecialchars($row['course_name']) ?></h4>
                                    <div class="d-flex gap-2 flex-wrap mb-4">
                                        <span class="course-code-badge">
                                            <i class="fas fa-key me-1"></i>CODE: <?= htmlspecialchars($row['code']) ?>
                                        </span>
                                        <span class="student-count-badge">
                                            <i class="fas fa-user-graduate me-1"></i><?= $row['student_count'] ?> Students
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
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
