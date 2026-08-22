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

// Handle course enrollment — strictly allowed only if student has NO enrolled course yet
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['course_code'])) {
    $countStmt = $conn->prepare("SELECT COUNT(*) c FROM enrollments WHERE student_id = ?");
    $countStmt->bind_param("i", $student_id);
    $countStmt->execute();
    $existingCourses = intval($countStmt->get_result()->fetch_assoc()['c'] ?? 0);

    if ($existingCourses > 0) {
        $enrollError = "You are already enrolled in a course. Multiple course enrollments are not allowed.";
    } else {
        $code = trim($_POST['course_code']);
        $stmt = $conn->prepare("SELECT * FROM courses WHERE UPPER(code) = UPPER(?)");
        $stmt->bind_param("s", $code);
        $stmt->execute();
        $course = $stmt->get_result()->fetch_assoc();

        if ($course) {
            $insert = $conn->prepare("INSERT INTO enrollments (student_id, course_id) VALUES (?, ?)");
            $insert->bind_param("ii", $student_id, $course['id']);
            if ($insert->execute()) {
                $enrollSuccess = "Successfully enrolled in course: " . htmlspecialchars($course['course_name']);
            } else {
                $enrollError = "Enrollment failed.";
            }
        } else {
            $enrollError = "Course code not found.";
        }
    }
}

// Get enrolled courses
$courses = $conn->prepare("SELECT c.id, c.course_name, c.code FROM courses c JOIN enrollments e ON c.id = e.course_id WHERE e.student_id = ?");
$courses->bind_param("i", $student_id);
$courses->execute();
$coursesResult = $courses->get_result();

// Get user details
$userStmt = $conn->prepare("SELECT fullname FROM users WHERE id = ?");
$userStmt->bind_param("i", $student_id);
$userStmt->execute();
$userRes = $userStmt->get_result()->fetch_assoc();
$student_name = $userRes['fullname'] ?? 'Student';

// --- ACHIEVEMENTS MODULE ---
require_once 'achievements_lib.php';
// Check for enrollment-based achievements
$enrollmentCount = getStudentEnrollmentCount($conn, $student_id);
$newBadges = checkAndAwardAchievement($conn, $student_id, 'enrollments_count', $enrollmentCount);

// Fetch all user achievements
$myAchievements = getUserAchievements($conn, $student_id);
// ---------------------------
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard | VB EXPLORER</title>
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

        /* Enroll Input */
        .enroll-input-group {
            background: white;
            padding: 0.5rem;
            border-radius: 50px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            border: 1px solid rgba(0,0,0,0.05);
        }
        
        .enroll-input-group input {
            border: none;
            padding-left: 1.5rem;
            font-size: 1.1rem;
        }
        
        .enroll-input-group input:focus {
            box-shadow: none;
        }
        
        .btn-enroll {
            border-radius: 50px;
            padding: 0.8rem 2rem;
            font-weight: 600;
            background: var(--primary-color);
            border: none;
            transition: all 0.2s;
        }
        
        .btn-enroll:hover {
            background: var(--secondary-color);
            transform: scale(1.02);
        }

        /* Achievements */
        .achievement-badge {
            transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            cursor: pointer;
            border: 1px solid rgba(0,0,0,0.03);
            background: linear-gradient(to bottom right, #ffffff, #f8f9fa);
        }
        
        .achievement-badge:hover {
            transform: translateY(-5px) scale(1.03);
            border-color: var(--accent-color);
            box-shadow: 0 10px 20px rgba(67, 97, 238, 0.15);
        }
        
        .badge-icon-wrapper {
            width: 80px;
            height: 80px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: rgba(67, 97, 238, 0.1);
            margin: 0 auto 1rem;
            color: var(--primary-color);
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
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg sticky-top">
    <div class="container">
        <a class="navbar-brand" href="#">
            <i class="fas fa-graduation-cap me-2"></i>VB EXPLORER
        </a>
        <div class="ms-auto">
            <span class="me-3 text-muted fw-medium d-none d-md-inline">Welcome back, <?= htmlspecialchars($student_name) ?></span>
            <a href="logout.php" class="btn btn-outline-danger rounded-pill px-4 btn-sm">
                <i class="fas fa-sign-out-alt me-2"></i>Logout
            </a>
        </div>
    </div>
</nav>

<div class="dashboard-header text-center">
    <div class="container">
        <h1 class="display-4 fw-bold mb-3">Your Learning Journey</h1>
        <p class="lead opacity-75 mb-5">Track your progress, earn badges, and master new skills.</p>
    </div>
</div>

<div class="container" style="margin-top: -3rem; position: relative; z-index: 10;">
    <!-- Enrollment Section -->
    <div class="row justify-content-center mb-5">
        <div class="col-lg-8">
            <div class="custom-card p-4 animate-fade-in">
                <?php if ($coursesResult->num_rows > 0): ?>
                    <div class="text-center py-2">
                        <span class="badge bg-danger bg-opacity-10 text-danger rounded-pill px-3 py-2 fw-bold mb-2">
                            <i class="fas fa-lock me-1"></i> Enrollment Locked
                        </span>
                        <h5 class="fw-bold mb-1">Course Enrollment Limit Reached</h5>
                        <p class="text-muted small m-0">You are already enrolled in a course. Multiple course enrollments are not allowed.</p>
                    </div>
                <?php else: ?>
                    <form method="post" action="" class="d-flex align-items-center flex-column flex-md-row gap-3">
                        <div class="flex-grow-1 w-100">
                            <label class="form-label text-muted small fw-bold text-uppercase ms-3">Have a class code?</label>
                            <div class="enroll-input-group d-flex align-items-center">
                                <i class="fas fa-key text-muted ms-3"></i>
                                <input type="text" class="form-control shadow-none bg-transparent" name="course_code" placeholder="Enter course code to enroll..." required>
                            </div>
                        </div>
                        <div class="mt-4 mt-md-0">
                            <button type="submit" class="btn btn-enroll btn-primary text-white shadow-lg">
                                <i class="fas fa-plus-circle me-2"></i>Enroll Now
                            </button>
                        </div>
                    </form>
                <?php endif; ?>
                
                <?php if ($enrollError): ?>
                    <div class="alert alert-danger mt-3 rounded-pill text-center border-0 bg-danger bg-opacity-10 text-danger fw-bold">
                        <i class="fas fa-exclamation-circle me-2"></i> <?= htmlspecialchars($enrollError) ?>
                    </div>
                <?php elseif ($enrollSuccess): ?>
                    <div class="alert alert-success mt-3 rounded-pill text-center border-0 bg-success bg-opacity-10 text-success fw-bold">
                        <i class="fas fa-check-circle me-2"></i> <?= htmlspecialchars($enrollSuccess) ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Achievements Section -->
    <div class="mb-5 animate-fade-in" style="animation-delay: 0.1s;">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <h3 class="fw-bold m-0"><i class="fas fa-trophy text-warning me-2"></i>Achievements</h3>
            <span class="badge bg-light text-dark border rounded-pill px-3 py-2">Total Badges: <?= count($myAchievements) ?></span>
        </div>

        <?php if (!empty($newBadges)): ?>
            <div class="alert alert-warning border-0 shadow-sm rounded-3 mb-4 d-flex align-items-center" role="alert">
                <div class="fs-1 me-3">🎉</div>
                <div>
                    <h5 class="alert-heading fw-bold mb-1">New Achievement Unlocked!</h5>
                    <p class="mb-0">You've just earned <?= count($newBadges) ?> new badge(s). Keep up the great work!</p>
                </div>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <?php if (count($myAchievements) > 0): ?>
                <?php foreach ($myAchievements as $badge): ?>
                    <div class="col-6 col-md-4 col-lg-3">
                        <div class="custom-card achievement-badge h-100 p-4 text-center position-relative">
                            <div class="badge-icon-wrapper">
                                <i class="fas <?= htmlspecialchars($badge['icon']) ?> fa-2x"></i>
                            </div>
                            <h5 class="fw-bold mb-2"><?= htmlspecialchars($badge['title']) ?></h5>
                            <p class="text-muted small mb-3"><?= htmlspecialchars($badge['description']) ?></p>
                            <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-3">+<?= $badge['points'] ?> XP</span>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="custom-card p-5 text-center text-muted dashed-border">
                        <i class="fas fa-medal fa-3x mb-3 opacity-25"></i>
                        <h5>No achievements yet</h5>
                        <p>Complete courses and quizzes to earn your first badge!</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Courses Section -->
    <div class="mb-5 animate-fade-in" style="animation-delay: 0.2s;">
        <h3 class="fw-bold mb-4"><i class="fas fa-layer-group text-primary me-2"></i>My Courses</h3>
        
        <?php if ($coursesResult->num_rows > 0): ?>
            <div class="row g-4">
                <?php while ($course = $coursesResult->fetch_assoc()): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="course-card-premium d-flex flex-column">
                            <div class="course-header">
                                <i class="fas fa-book-reader opacity-50"></i>
                            </div>
                            <div class="course-body d-flex flex-column flex-grow-1">
                                <h4 class="card-title fw-bold mb-2"><?= htmlspecialchars($course['course_name']) ?></h4>
                                <div class="mb-4">
                                    <span class="badge bg-secondary bg-opacity-10 text-secondary border rounded-pill">
                                        <i class="fas fa-hashtag me-1"></i><?= htmlspecialchars($course['code']) ?>
                                    </span>
                                </div>
                                <div class="mt-auto">
                                    <a href="student_course_view.php?id=<?= $course['id'] ?>" class="btn btn-view-course">
                                        Enter Classroom <i class="fas fa-arrow-right ms-2"></i>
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
                <h4 class="text-muted">You haven't enrolled in any courses yet.</h4>
                <p class="text-muted">Use the form above to join your first class!</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
