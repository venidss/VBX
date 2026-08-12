<?php
session_start();
include __DIR__ . '/../../config/db.php';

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

// Fetch teacher name for sidebar
$uStmt = $conn->prepare("SELECT fullname FROM users WHERE id=?");
$uStmt->bind_param("i", $teacher_id);
$uStmt->execute();
$teacher_name = $uStmt->get_result()->fetch_assoc()['fullname'] ?? 'Teacher';

// Verify teacher owns the course
$stmt = $conn->prepare("SELECT * FROM courses WHERE id = ? AND teacher_id = ?");
$stmt->bind_param("ii", $course_id, $teacher_id);
$stmt->execute();
$course = $stmt->get_result()->fetch_assoc();
if (!$course)
    die("Course not found or access denied.");

// Get counts
$lectureCount = $conn->prepare("SELECT COUNT(*) c FROM lectures WHERE course_id=?");
$lectureCount->bind_param("i", $course_id);
$lectureCount->execute();
$lectureCount = $lectureCount->get_result()->fetch_assoc()['c'];

$activityCount = $conn->prepare("SELECT COUNT(*) c FROM activities WHERE course_id=?");
$activityCount->bind_param("i", $course_id);
$activityCount->execute();
$activityCount = $activityCount->get_result()->fetch_assoc()['c'];

$quizCount = $conn->prepare("SELECT COUNT(*) c FROM quizzes WHERE course_id=?");
$quizCount->bind_param("i", $course_id);
$quizCount->execute();
$quizCount = $quizCount->get_result()->fetch_assoc()['c'];

$studentCount = $conn->prepare("SELECT COUNT(*) c FROM enrollments WHERE course_id=?");
$studentCount->bind_param("i", $course_id);
$studentCount->execute();
$studentCount = $studentCount->get_result()->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= htmlspecialchars($course['course_name'] ?? 'Course') ?> | VB EXPLORER</title>
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <style>
        html, body {
            height: 100%;
        }

        .main {
            height: 100vh;
            display: flex;
            flex-direction: column;
            background: #FAFAFF;
        }

        .topbar {
            flex-shrink: 0;
        }

        .content-scroll {
            flex: 1;
            overflow-y: auto;
            padding-bottom: 3rem;
        }

        /* Course Banner */
        .course-banner {
            background: linear-gradient(135deg, #6A5AE0 0%, #7B61FF 50%, #4F8CFF 100%);
            border-radius: 20px;
            padding: 2.25rem;
            margin-bottom: 1.75rem;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1.25rem;
            box-shadow: 0 10px 30px rgba(106, 90, 224, 0.15);
            position: relative;
            overflow: hidden;
        }

        .course-banner::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: url('data:image/svg+xml,<svg width="20" height="20" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><circle cx="2" cy="2" r="2" fill="rgba(255,255,255,0.12)"/></svg>') repeat;
            opacity: 0.4;
        }

        .course-banner h1 {
            font-size: 1.75rem;
            font-weight: 700;
            margin: 0 0 0.5rem 0;
            letter-spacing: -0.5px;
            position: relative;
            z-index: 1;
        }

        .course-banner p {
            font-size: 0.95rem;
            opacity: 0.9;
            margin: 0;
            position: relative;
            z-index: 1;
        }

        .banner-code {
            display: inline-block;
            background: rgba(255, 255, 255, 0.25);
            backdrop-filter: blur(5px);
            border-radius: 30px;
            padding: 0.35rem 0.9rem;
            font-family: monospace;
            font-size: 0.9rem;
            font-weight: 700;
            letter-spacing: 0.05em;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: rgba(255, 255, 255, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: #fff;
            text-decoration: none;
            font-size: 0.88rem;
            font-weight: 600;
            padding: 0.6rem 1.25rem;
            border-radius: 50px;
            transition: all 0.2s;
            position: relative;
            z-index: 1;
        }

        .back-link:hover {
            background: rgba(255, 255, 255, 0.35);
            color: #fff;
            transform: translateX(-3px);
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.25rem;
            margin-bottom: 1.75rem;
        }

        .stat-card {
            background: #fff;
            border-radius: 18px;
            border: 1.5px solid #E6E9FF;
            box-shadow: 0 8px 25px rgba(106, 90, 224, 0.06);
            padding: 1.5rem;
            text-align: center;
            text-decoration: none;
            color: inherit;
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.6rem;
        }

        .stat-card:hover {
            border-color: #6A5AE0;
            box-shadow: 0 12px 30px rgba(106, 90, 224, 0.15);
            transform: translateY(-4px);
        }

        .stat-icon {
            width: 58px;
            height: 58px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        .stat-val {
            font-size: 2.2rem;
            font-weight: 700;
            color: #14172B;
            line-height: 1;
        }

        .stat-label {
            font-size: 0.8rem;
            color: #5A5980;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .stat-action {
            font-size: 0.8rem;
            font-weight: 700;
            color: #6A5AE0;
            margin-top: 0.25rem;
        }

        /* Panels & Quick Actions */
        .panel {
            background: #fff;
            border-radius: 20px;
            box-shadow: 0 8px 25px rgba(106, 90, 224, 0.06);
            overflow: hidden;
            margin-bottom: 1.5rem;
            border: 1.5px solid #E6E9FF;
        }

        .panel-header {
            padding: 1.2rem 1.5rem;
            border-bottom: 1.5px solid #E6E9FF;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #FAFAFF;
        }

        .panel-header h3 {
            font-size: 1.05rem;
            font-weight: 700;
            color: #14172B;
            display: flex;
            align-items: center;
            gap: 0.6rem;
            margin: 0;
        }

        .panel-header h3 i {
            color: #6A5AE0;
        }

        .panel-body {
            padding: 1.5rem;
        }

        .qa-list {
            display: flex;
            flex-direction: column;
            gap: 0.85rem;
        }

        .qa-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1rem 1.25rem;
            background: #fff;
            border-radius: 14px;
            border: 1.5px solid #E6E9FF;
            transition: all 0.2s;
        }

        .qa-item:hover {
            border-color: #6A5AE0;
            background: #FAFAFF;
            transform: translateX(3px);
        }

        .qa-label {
            display: flex;
            align-items: center;
            gap: 0.85rem;
            font-size: 0.95rem;
            font-weight: 600;
            color: #14172B;
        }

        .qa-label i {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            background: #F3F0FF;
            color: #6A5AE0;
        }

        .container-padding {
            max-width: 1200px;
            margin: 0 auto;
            padding: 1.75rem;
        }

        .btn-primary-custom {
            background: linear-gradient(135deg, #6A5AE0, #4F8CFF);
            color: #fff;
            border: none;
            border-radius: 10px;
            padding: 0.55rem 1.2rem;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            transition: all 0.2s;
            text-decoration: none;
        }

        .btn-primary-custom:hover {
            opacity: 0.92;
            color: #fff;
            transform: scale(1.02);
        }
    </style>
</head>

<body>
    <div class="main">
        <div class="topbar">
            <div class="topbar-left">
                <h1><?= htmlspecialchars($course['course_name'] ?? 'Course') ?></h1>
                <p>Course Management Hub</p>
            </div>
            <a href="/capstone/pages/auth/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>

        <div class="content-scroll">
            <div class="container-padding">

                <!-- Course Banner -->
                <div class="course-banner">
                    <div>
                        <h1><i class="fas fa-book-open" style="margin-right:0.5rem"></i><?= htmlspecialchars($course['course_name'] ?? 'Course') ?></h1>
                        <p>Student Enrollment Code: <span class="banner-code"><?= htmlspecialchars($course['code']) ?></span></p>
                    </div>
                    <a href="/capstone/pages/teacher/dashboard.php" class="back-link">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                </div>

                <!-- Stats Grid -->
                <div class="stats-grid">
                    <a href="/capstone/pages/teacher/lectures.php?course_id=<?= $course_id ?>" class="stat-card">
                        <div class="stat-icon" style="background:#F3F0FF; color:#6A5AE0;">
                            <i class="fas fa-book"></i>
                        </div>
                        <div class="stat-val"><?= $lectureCount ?></div>
                        <div class="stat-label">Lectures</div>
                        <div class="stat-action">Manage →</div>
                    </a>

                    <a href="/capstone/pages/teacher/activities.php?course_id=<?= $course_id ?>" class="stat-card">
                        <div class="stat-icon" style="background:#DCFCE7; color:#16a34a;">
                            <i class="fas fa-tasks"></i>
                        </div>
                        <div class="stat-val"><?= $activityCount ?></div>
                        <div class="stat-label">Activities</div>
                        <div class="stat-action">Manage →</div>
                    </a>

                    <a href="/capstone/pages/teacher/quizzes.php?course_id=<?= $course_id ?>" class="stat-card">
                        <div class="stat-icon" style="background:#FEF9C3; color:#CA8A04;">
                            <i class="fas fa-question-circle"></i>
                        </div>
                        <div class="stat-val"><?= $quizCount ?></div>
                        <div class="stat-label">Quizzes</div>
                        <div class="stat-action">Manage →</div>
                    </a>

                    <a href="/capstone/pages/admin/enroll_student.php?course_id=<?= $course_id ?>" class="stat-card">
                        <div class="stat-icon" style="background:#FEE2E2; color:#DC2626;">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-val"><?= $studentCount ?></div>
                        <div class="stat-label">Students</div>
                        <div class="stat-action">Manage →</div>
                    </a>

                    <a href="/capstone/pages/teacher/view_feedback.php?course_id=<?= $course_id ?>&type=lectures" class="stat-card">
                        <div class="stat-icon" style="background:#FEF3C7; color:#F59E0B;">
                            <i class="fas fa-star"></i>
                        </div>
                        <div class="stat-val"><i class="fas fa-eye" style="font-size:1.6rem;color:#f59e0b"></i></div>
                        <div class="stat-label">Feedback</div>
                        <div class="stat-action">View →</div>
                    </a>
                </div>

                <!-- Quick Actions -->
                <div class="panel">
                    <div class="panel-header">
                        <h3><i class="fas fa-bolt"></i> Quick Actions & Curriculum Tools</h3>
                    </div>
                    <div class="panel-body">
                        <div class="qa-list">
                            <div class="qa-item">
                                <div class="qa-label"><i class="fas fa-file-pdf"></i> Add New Lecture Material</div>
                                <a href="/capstone/pages/teacher/lectures.php?course_id=<?= $course_id ?>#add-lecture" class="btn-primary-custom">
                                    <i class="fas fa-plus"></i> Add Lecture
                                </a>
                            </div>

                            <div class="qa-item">
                                <div class="qa-label"><i class="fas fa-tasks"></i> Create Classroom Activity</div>
                                <a href="/capstone/pages/teacher/activities.php?course_id=<?= $course_id ?>#add-activity" class="btn-primary-custom">
                                    <i class="fas fa-plus"></i> Create Activity
                                </a>
                            </div>

                            <div class="qa-item">
                                <div class="qa-label"><i class="fas fa-question-circle"></i> Create Assessment Quiz</div>
                                <a href="/capstone/pages/teacher/quizzes.php?course_id=<?= $course_id ?>#add-quiz" class="btn-primary-custom">
                                    <i class="fas fa-plus"></i> Create Quiz
                                </a>
                            </div>

                            <div class="qa-item">
                                <div class="qa-label"><i class="fas fa-key" style="background:#DCFCE7; color:#16a34a;"></i> VB.NET Simulation Right Answer Keys</div>
                                <a href="/capstone/pages/teacher/simulation_answers.php" class="btn-primary-custom" style="background: #22c55e;">
                                    <i class="fas fa-key"></i> View Answer Keys
                                </a>
                            </div>

                            <div class="qa-item">
                                <div class="qa-label"><i class="fas fa-layer-group"></i> Manage Interactive Lesson Sections</div>
                                <a href="/capstone/pages/teacher/lesson_sections.php" class="btn-primary-custom">
                                    <i class="fas fa-arrow-right"></i> Manage Sections
                                </a>
                            </div>

                            <div class="qa-item">
                                <div class="qa-label"><i class="fas fa-cog"></i> Course Settings</div>
                                <a href="/capstone/views/course_settings.php?course_id=<?= $course_id ?>" class="btn-primary-custom" style="background: #F3F0FF; color: #6A5AE0; border: 1px solid #E6E9FF;">
                                    <i class="fas fa-edit"></i> Edit Settings
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</body>

</html>