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
    <title>Course – <?= htmlspecialchars($course['course_name'] ?? 'Course') ?></title>
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <style>
        html,
        body {
            height: 100%
        }

        .main {
            height: 100vh;
            display: flex;
            flex-direction: column
        }

        .topbar {
            flex-shrink: 0
        }

        .content {
            flex: 1;
            padding: 1.25rem 1.75rem;
            overflow-y: auto
        }

        /* Banner */
        .course-banner {
            background: linear-gradient(135deg, #6A5AE0, #4F8CFF);
            border-radius: 13px;
            padding: 1.25rem 1.5rem;
            margin-bottom: 1.25rem;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: .75rem
        }

        .course-banner h1 {
            font-size: 1.1rem;
            font-weight: 700;
            margin: 0
        }

        .course-banner p {
            font-size: .78rem;
            opacity: .8;
            margin: .2rem 0 0
        }

        .banner-code {
            display: inline-block;
            background: rgba(255, 255, 255, .2);
            border-radius: 6px;
            padding: .25rem .65rem;
            font-family: monospace;
            font-size: .82rem;
            font-weight: 700
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            background: rgba(255, 255, 255, .18);
            border: 1px solid rgba(255, 255, 255, .25);
            color: #fff;
            text-decoration: none;
            font-size: .8rem;
            font-weight: 600;
            padding: .4rem .9rem;
            border-radius: 8px;
            transition: background .2s
        }

        .back-link:hover {
            background: rgba(255, 255, 255, .3);
            color: #fff
        }

        /* Stats grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem
        }

        .stat-card {
            background: #fff;
            border-radius: 13px;
            border: 1.5px solid #E6E9FF;
            box-shadow: 0 2px 10px rgba(106, 90, 224, .06);
            padding: 1.2rem 1.25rem;
            text-align: center;
            text-decoration: none;
            color: inherit;
            transition: all .25s;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: .5rem
        }

        .stat-card:hover {
            border-color: #7B61FF;
            box-shadow: 0 8px 24px rgba(106, 90, 224, .15);
            transform: translateY(-2px)
        }

        .stat-icon {
            width: 52px;
            height: 52px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem
        }

        .stat-val {
            font-size: 2rem;
            font-weight: 700;
            color: #14172B;
            line-height: 1
        }

        .stat-label {
            font-size: .75rem;
            color: #5A5980;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: .04em
        }

        .stat-action {
            font-size: .75rem;
            font-weight: 600;
            color: #6A5AE0;
            margin-top: .25rem
        }

        /* Quick actions */
        .qa-list {
            display: flex;
            flex-direction: column;
            gap: .75rem
        }

        .qa-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: .85rem 1.1rem;
            background: #fff;
            border-radius: 11px;
            border: 1.5px solid #E6E9FF;
            transition: all .2s
        }

        .qa-item:hover {
            border-color: #7B61FF;
            background: #FAFAFF
        }

        .qa-label {
            display: flex;
            align-items: center;
            gap: .75rem;
            font-size: .88rem;
            font-weight: 600;
            color: #14172B
        }

        .qa-label i {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: .9rem;
            background: #F3F0FF;
            color: #6A5AE0
        }
    </style>
</head>

<body>
    <div class="main">
        <div class="topbar">
            <div class="topbar-left">
                <h1><?= htmlspecialchars($course['course_name'] ?? 'Course') ?></h1>
                <p>Course Management</p>
            </div>
            <a href="/capstone/pages/auth/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
        <div class="content">

            <!-- Banner -->
            <div class="course-banner">
                <div>
                    <h1><i class="fas fa-book-open"
                            style="margin-right:.4rem"></i><?= htmlspecialchars($course['course_name'] ?? 'Course') ?>
                    </h1>
                    <p>Enrollment Code: <span class="banner-code"><?= htmlspecialchars($course['code']) ?></span></p>
                </div>
                <a href="/capstone/pages/teacher/dashboard.php" class="back-link"><i class="fas fa-arrow-left"></i> Back
                    to Dashboard</a>
            </div>

            <!-- Stats -->
            <div class="stats-grid">
                <a href="/capstone/pages/teacher/lectures.php?course_id=<?= $course_id ?>" class="stat-card">
                    <div class="stat-icon" style="background:#EDE9FE"><i class="fas fa-book" style="color:#6A5AE0"></i>
                    </div>
                    <div class="stat-val"><?= $lectureCount ?></div>
                    <div class="stat-label">Lectures</div>
                    <div class="stat-action">Manage →</div>
                </a>
                <a href="/capstone/pages/teacher/activities.php?course_id=<?= $course_id ?>" class="stat-card">
                    <div class="stat-icon" style="background:#DCFCE7"><i class="fas fa-tasks" style="color:#16a34a"></i>
                    </div>
                    <div class="stat-val"><?= $activityCount ?></div>
                    <div class="stat-label">Activities</div>
                    <div class="stat-action">Manage →</div>
                </a>
                <a href="/capstone/pages/teacher/quizzes.php?course_id=<?= $course_id ?>" class="stat-card">
                    <div class="stat-icon" style="background:#fef9c3"><i class="fas fa-question-circle"
                            style="color:#ca8a04"></i></div>
                    <div class="stat-val"><?= $quizCount ?></div>
                    <div class="stat-label">Quizzes</div>
                    <div class="stat-action">Manage →</div>
                </a>
                <a href="/capstone/pages/admin/enroll_student.php?course_id=<?= $course_id ?>" class="stat-card">
                    <div class="stat-icon" style="background:#fee2e2"><i class="fas fa-users" style="color:#dc2626"></i>
                    </div>
                    <div class="stat-val"><?= $studentCount ?></div>
                    <div class="stat-label">Students</div>
                    <div class="stat-action">Manage →</div>
                </a>
                <a href="/capstone/pages/teacher/view_feedback.php?course_id=<?= $course_id ?>&type=lectures"
                    class="stat-card">
                    <div class="stat-icon" style="background:#fef3c7"><i class="fas fa-star" style="color:#f59e0b"></i>
                    </div>
                    <div class="stat-val"><i class="fas fa-eye" style="font-size:1.5rem;color:#f59e0b"></i></div>
                    <div class="stat-label">Feedback</div>
                    <div class="stat-action">View →</div>
                </a>
            </div>

            <!-- Quick Actions -->
            <div class="panel">
                <div class="panel-header">
                    <h3><i class="fas fa-bolt"></i> Quick Actions</h3>
                </div>
                <div class="panel-body">
                    <div class="qa-list">
                        <div class="qa-item">
                            <div class="qa-label"><i class="fas fa-file-pdf"></i> Add New Lecture</div>
                            <a href="/capstone/pages/teacher/lectures.php?course_id=<?= $course_id ?>#add-lecture"
                                class="btn-primary btn-sm"><i class="fas fa-plus"></i> Add</a>
                        </div>
                        <div class="qa-item">
                            <div class="qa-label"><i class="fas fa-tasks"></i> Create Activity</div>
                            <a href="/capstone/pages/teacher/activities.php?course_id=<?= $course_id ?>#add-activity"
                                class="btn-primary btn-sm"><i class="fas fa-plus"></i> Create</a>
                        </div>
                        <div class="qa-item">
                            <div class="qa-label"><i class="fas fa-question-circle"></i> Create Quiz</div>
                            <a href="/capstone/pages/teacher/quizzes.php?course_id=<?= $course_id ?>#add-quiz"
                                class="btn-primary btn-sm"><i class="fas fa-plus"></i> Create</a>
                        </div>
                        <div class="qa-item">
                            <div class="qa-label"><i class="fas fa-layer-group"></i> Manage Lesson Sections</div>
                            <a href="/capstone/pages/teacher/lesson_sections.php" class="btn-primary btn-sm"><i
                                    class="fas fa-arrow-right"></i> Manage</a>
                        </div>
                        <div class="qa-item">
                            <div class="qa-label"><i class="fas fa-cog"></i> Course Settings</div>
                            <a href="/capstone/views/course_settings.php?course_id=<?= $course_id ?>"
                                class="btn-secondary btn-sm"><i class="fas fa-edit"></i> Edit</a>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</body>

</html>