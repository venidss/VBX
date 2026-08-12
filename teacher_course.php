<?php
session_start();
include 'db.php';

// Check teacher logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$course_id = $_GET['id'] ?? null;

if (!$course_id) {
    header("Location: teacher_dashboard.php");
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

// Get counts for each section
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM lectures WHERE course_id = ?");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$lectureCount = $stmt->get_result()->fetch_assoc()['count'];

$stmt = $conn->prepare("SELECT COUNT(*) as count FROM activities WHERE course_id = ?");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$activityCount = $stmt->get_result()->fetch_assoc()['count'];

$stmt = $conn->prepare("SELECT COUNT(*) as count FROM quizzes WHERE course_id = ?");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$quizCount = $stmt->get_result()->fetch_assoc()['count'];

$stmt = $conn->prepare("SELECT COUNT(*) as count FROM enrollments WHERE course_id = ?");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$studentCount = $stmt->get_result()->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Course Management | VB EXPLORER</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3f37c9;
            --accent-color: #4895ef;
            --success-color: #4cc9f0;
            --danger-color: #ef233c;
            --warning-color: #ffb703;
            --info-color: #4cc9f0;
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
        .course-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 4rem 0 6rem;
            border-radius: 0 0 50px 50px;
            margin-bottom: -3rem;
            position: relative;
            overflow: hidden;
            text-align: center;
        }
        
        .course-header::before {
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
            height: 100%;
        }
        
        .custom-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--hover-shadow);
        }
        
        .card-icon-wrapper {
            width: 80px;
            height: 80px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            margin: 0 auto 1.5rem;
        }
        
        .bg-primary-soft { background: rgba(67, 97, 238, 0.1); color: var(--primary-color); }
        .bg-success-soft { background: rgba(76, 201, 240, 0.1); color: var(--success-color); }
        .bg-warning-soft { background: rgba(255, 183, 3, 0.1); color: var(--warning-color); }
        .bg-danger-soft { background: rgba(239, 35, 60, 0.1); color: var(--danger-color); }
        
        .btn-custom {
            border-radius: 12px;
            padding: 0.8rem 1.5rem;
            font-weight: 600;
            transition: all 0.2s;
        }
        
        .back-btn {
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
            transition: color 0.2s;
            position: absolute;
            top: 2rem;
            left: 2rem;
            z-index: 10;
        }
        
        .back-btn:hover {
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
            <a class="navbar-brand" href="teacher_dashboard.php">
                <i class="fas fa-chalkboard-teacher me-2"></i>VB EXPLORER
            </a>
            <div class="ms-auto">
                <a href="teacher_dashboard.php" class="btn btn-outline-primary rounded-pill px-4 btn-sm me-2 d-none d-md-inline-block">
                    <i class="fas fa-home me-2"></i>Dashboard
                </a>
                <a href="logout.php" class="btn btn-outline-danger rounded-pill px-4 btn-sm">
                    <i class="fas fa-sign-out-alt me-2"></i>Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="course-header">
        <a href="teacher_dashboard.php" class="back-btn d-none d-md-flex">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
        <div class="container position-relative" style="z-index: 5;">
            <h1 class="display-4 fw-bold mb-3"><?php echo htmlspecialchars($course['course_name'] ?? 'Course'); ?></h1>
            <p class="lead opacity-75 mx-auto" style="max-width: 600px;"><?php echo htmlspecialchars($course['description'] ?? ''); ?></p>
        </div>
    </div>

    <div class="container" style="margin-top: -3rem; position: relative; z-index: 10;">
        <div class="row g-4 mb-5 animate-fade-in">
            <!-- Lectures Card -->
            <div class="col-md-6 col-lg-3">
                <div class="custom-card p-4 text-center d-flex flex-column">
                    <div class="card-icon-wrapper bg-primary-soft">
                        <i class="fas fa-book fa-2x"></i>
                    </div>
                    <h2 class="fw-bold mb-1" style="color: var(--primary-color);"><?php echo $lectureCount; ?></h2>
                    <h5 class="fw-bold mb-3">Lectures</h5>
                    <div class="mt-auto">
                        <a href="teacher_lectures.php?course_id=<?php echo $course_id; ?>" class="btn btn-custom btn-primary w-100">
                            Manage <i class="fas fa-arrow-right ms-2"></i>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Activities Card -->
            <div class="col-md-6 col-lg-3">
                <div class="custom-card p-4 text-center d-flex flex-column">
                    <div class="card-icon-wrapper bg-success-soft">
                        <i class="fas fa-tasks fa-2x"></i>
                    </div>
                    <h2 class="fw-bold mb-1" style="color: var(--success-color);"><?php echo $activityCount; ?></h2>
                    <h5 class="fw-bold mb-3">Activities</h5>
                    <div class="mt-auto">
                        <a href="teacher_activities.php?course_id=<?php echo $course_id; ?>" class="btn btn-custom btn-info text-white w-100" style="background-color: var(--success-color); border-color: var(--success-color);">
                            Manage <i class="fas fa-arrow-right ms-2"></i>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Quizzes Card -->
            <div class="col-md-6 col-lg-3">
                <div class="custom-card p-4 text-center d-flex flex-column">
                    <div class="card-icon-wrapper bg-warning-soft">
                        <i class="fas fa-question-circle fa-2x"></i>
                    </div>
                    <h2 class="fw-bold mb-1" style="color: var(--warning-color);"><?php echo $quizCount; ?></h2>
                    <h5 class="fw-bold mb-3">Quizzes</h5>
                    <div class="mt-auto">
                        <a href="teacher_quizzes.php?course_id=<?php echo $course_id; ?>" class="btn btn-custom btn-warning text-white w-100" style="background-color: var(--warning-color); border-color: var(--warning-color);">
                            Manage <i class="fas fa-arrow-right ms-2"></i>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Students Card -->
            <div class="col-md-6 col-lg-3">
                <div class="custom-card p-4 text-center d-flex flex-column">
                    <div class="card-icon-wrapper bg-danger-soft">
                        <i class="fas fa-users fa-2x"></i>
                    </div>
                    <h2 class="fw-bold mb-1" style="color: var(--danger-color);"><?php echo $studentCount; ?></h2>
                    <h5 class="fw-bold mb-3">Students</h5>
                    <div class="mt-auto">
                        <a href="enroll_student.php?course_id=<?php echo $course_id; ?>" class="btn btn-custom btn-danger w-100" style="background-color: var(--danger-color); border-color: var(--danger-color);">
                            Manage <i class="fas fa-arrow-right ms-2"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Quick Actions Section -->
        <div class="animate-fade-in" style="animation-delay: 0.1s;">
            <div class="custom-card p-4">
                <h4 class="fw-bold mb-4"><i class="fas fa-bolt text-warning me-2"></i>Quick Actions</h4>
                <div class="row g-3">
                    <div class="col-md-6 col-lg-3">
                        <a href="teacher_lectures.php?course_id=<?php echo $course_id; ?>#add-lecture" class="btn btn-outline-primary btn-custom w-100 d-flex flex-column align-items-center py-3 h-100 justify-content-center">
                            <i class="fas fa-file-pdf fa-2x mb-2"></i>
                            <span>Add Lecture</span>
                        </a>
                    </div>
                    <div class="col-md-6 col-lg-3">
                        <a href="teacher_activities.php?course_id=<?php echo $course_id; ?>#add-activity" class="btn btn-outline-info btn-custom w-100 d-flex flex-column align-items-center py-3 h-100 justify-content-center" style="color: var(--success-color); border-color: var(--success-color);">
                            <i class="fas fa-checkbox fa-2x mb-2"></i>
                            <span>Create Activity</span>
                        </a>
                    </div>
                    <div class="col-md-6 col-lg-3">
                        <a href="teacher_quizzes.php?course_id=<?php echo $course_id; ?>#add-quiz" class="btn btn-outline-warning btn-custom w-100 d-flex flex-column align-items-center py-3 h-100 justify-content-center" style="color: var(--warning-color); border-color: var(--warning-color);">
                            <i class="fas fa-puzzle-piece fa-2x mb-2"></i>
                            <span>Create Quiz</span>
                        </a>
                    </div>
                    <div class="col-md-6 col-lg-3">
                        <a href="view_feedback.php?course_id=<?php echo $course_id; ?>&type=lectures" class="btn btn-outline-secondary btn-custom w-100 d-flex flex-column align-items-center py-3 h-100 justify-content-center">
                            <i class="fas fa-star fa-2x mb-2"></i>
                            <span>View Feedback</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
