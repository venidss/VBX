<?php
session_start();
include __DIR__ . '/../../config/db.php';

// Check teacher logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: /capstone/pages/auth/login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$course_id = $_GET['id'] ?? null;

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
<html>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Course Management - <?php echo htmlspecialchars($course['title'] ?? 'Course'); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #1a73e8;
            --success: #34a853;
            --warning: #fbbc04;
            --danger: #ea4335;
            --light-bg: #f8f9fa;
        }

        body {
            background: var(--light-bg);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .navbar {
            background: #ffffff !important;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.08);
            border-bottom: 3px solid var(--primary);
        }

        .navbar .navbar-brand {
            font-weight: 700;
            font-size: 18px;
            color: var(--primary) !important;
        }

        .navbar .nav-link {
            color: #1f2937 !important;
            font-weight: 500;
        }

        .navbar .nav-link:hover {
            color: var(--primary) !important;
        }

        .header {
            background: white;
            padding: 30px 0;
            margin-bottom: 30px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.08);
        }

        .header h1 {
            color: var(--primary);
            font-weight: 700;
            margin-bottom: 10px;
        }

        .header p {
            color: #6b7280;
            margin-bottom: 0;
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .dashboard-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            color: inherit;
            border: 2px solid transparent;
        }

        .dashboard-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.12);
            border-color: var(--primary);
        }

        .dashboard-card.lectures {
            --card-color: var(--primary);
        }

        .dashboard-card.activities {
            --card-color: var(--success);
        }

        .dashboard-card.quizzes {
            --card-color: var(--warning);
        }

        .dashboard-card.students {
            --card-color: var(--danger);
        }

        .dashboard-card.feedback {
            --card-color: #f59e0b;
        }

        .card-icon {
            font-size: 48px;
            margin-bottom: 15px;
            color: var(--card-color);
        }

        .card-count {
            font-size: 32px;
            font-weight: 700;
            color: var(--card-color);
            margin-bottom: 10px;
        }

        .card-label {
            font-size: 14px;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 15px;
        }

        .card-action {
            display: inline-block;
            padding: 8px 16px;
            background: var(--card-color);
            color: white;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            transition: all 0.2s;
        }

        .dashboard-card:hover .card-action {
            transform: scale(1.05);
        }

        .section-title {
            color: var(--primary);
            font-weight: 700;
            font-size: 20px;
            margin-top: 40px;
            margin-bottom: 25px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--primary);
        }

        .quick-access {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        }

        .quick-access-item {
            padding: 12px 0;
            border-bottom: 1px solid #e5e7eb;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .quick-access-item:last-child {
            border-bottom: none;
        }

        .quick-access-label {
            display: flex;
            align-items: center;
            gap: 12px;
            color: #1f2937;
            font-weight: 500;
        }

        .quick-access-label i {
            font-size: 18px;
            color: var(--primary);
        }

        .quick-access-btn {
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 6px;
            padding: 8px 16px;
            font-size: 13px;
            cursor: pointer;
            transition: all 0.2s;
        }

        .quick-access-btn:hover {
            background: #1557b0;
            transform: scale(1.05);
        }

        .back-btn {
            color: var(--primary);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            margin-bottom: 20px;
        }

        .back-btn:hover {
            color: #1557b0;
        }
    </style>
</head>

<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="/capstone/pages/teacher/dashboard.php">
                <i class="fas fa-chalkboard-teacher"></i> Teacher Portal
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="/capstone/pages/teacher/dashboard.php">
                            <i class="fas fa-home"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/capstone/pages/teacher/lesson_sections.php">
                            <i class="fas fa-layer-group"></i> Sections
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/capstone/views/section_quiz_scores.php">
                            <i class="fas fa-chart-bar"></i> Scores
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

    <!-- Header -->
    <div class="header">
        <div class="container">
            <a href="/capstone/pages/teacher/dashboard.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
            <h1><i class="fas fa-book-open"></i> <?php echo htmlspecialchars($course['title'] ?? 'Course'); ?></h1>
            <p><?php echo htmlspecialchars($course['description'] ?? ''); ?></p>
        </div>
    </div>

    <div class="container">
        <!-- Dashboard Cards -->
        <div class="dashboard-grid">
            <!-- Lectures Card -->
            <a href="/capstone/pages/teacher/lectures.php?course_id=<?php echo $course_id; ?>"
                class="dashboard-card lectures">
                <div class="card-icon">
                    <i class="fas fa-book"></i>
                </div>
                <div class="card-count"><?php echo $lectureCount; ?></div>
                <div class="card-label">Lectures</div>
                <div class="card-action">Manage →</div>
            </a>

            <!-- Activities Card -->
            <a href="/capstone/pages/teacher/activities.php?course_id=<?php echo $course_id; ?>"
                class="dashboard-card activities">
                <div class="card-icon">
                    <i class="fas fa-tasks"></i>
                </div>
                <div class="card-count"><?php echo $activityCount; ?></div>
                <div class="card-label">Activities</div>
                <div class="card-action">Manage →</div>
            </a>

            <!-- Quizzes Card -->
            <a href="/capstone/pages/teacher/quizzes.php?course_id=<?php echo $course_id; ?>"
                class="dashboard-card quizzes">
                <div class="card-icon">
                    <i class="fas fa-question-circle"></i>
                </div>
                <div class="card-count"><?php echo $quizCount; ?></div>
                <div class="card-label">Quizzes</div>
                <div class="card-action">Manage →</div>
            </a>

            <!-- Students Card -->
            <a href="/capstone/pages/admin/enroll_student.php?course_id=<?php echo $course_id; ?>"
                class="dashboard-card students">
                <div class="card-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="card-count"><?php echo $studentCount; ?></div>
                <div class="card-label">Enrolled Students</div>
                <div class="card-action">Manage →</div>
            </a>

            <!-- Feedback Card -->
            <a href="/capstone/pages/teacher/view_feedback.php?course_id=<?php echo $course_id; ?>&type=lectures"
                class="dashboard-card feedback">
                <div class="card-icon">
                    <i class="fas fa-star"></i>
                </div>
                <div class="card-label">Student Feedback</div>
                <div class="card-action">View →</div>
            </a>
        </div>

        <!-- Quick Access Section -->
        <div class="section-title">
            <i class="fas fa-flash"></i> Quick Actions
        </div>

        <div class="quick-access">
            <div class="quick-access-item">
                <div class="quick-access-label">
                    <i class="fas fa-file-pdf"></i>
                    <span>Add New Lecture</span>
                </div>
                <a href="/capstone/pages/teacher/lectures.php?course_id=<?php echo $course_id; ?>#add-lecture"
                    class="quick-access-btn">Add</a>
            </div>
            <div class="quick-access-item">
                <div class="quick-access-label">
                    <i class="fas fa-checkbox"></i>
                    <span>Create Activity</span>
                </div>
                <a href="/capstone/pages/teacher/activities.php?course_id=<?php echo $course_id; ?>#add-activity"
                    class="quick-access-btn">Create</a>
            </div>
            <div class="quick-access-item">
                <div class="quick-access-label">
                    <i class="fas fa-puzzle-piece"></i>
                    <span>Create Quiz</span>
                </div>
                <a href="/capstone/pages/teacher/quizzes.php?course_id=<?php echo $course_id; ?>#add-quiz"
                    class="quick-access-btn">Create</a>
            </div>
            <div class="quick-access-item">
                <div class="quick-access-label">
                    <i class="fas fa-layer-group"></i>
                    <span>Manage Lesson Sections</span>
                </div>
                <a href="/capstone/pages/teacher/lesson_sections.php" class="quick-access-btn">Manage</a>
            </div>
            <div class="quick-access-item">
                <div class="quick-access-label">
                    <i class="fas fa-cog"></i>
                    <span>Course Settings</span>
                </div>
                <a href="/capstone/views/course_settings.php?course_id=<?php echo $course_id; ?>"
                    class="quick-access-btn">Edit</a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>