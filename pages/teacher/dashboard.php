<?php
session_start();
include __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: /capstone/pages/auth/login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$message = "";

// Fetch teacher name
$uStmt = $conn->prepare("SELECT fullname FROM users WHERE id=?");
$uStmt->bind_param("i", $teacher_id);
$uStmt->execute();
$uRow = $uStmt->get_result()->fetch_assoc();
$teacher_name = $uRow['fullname'] ?? 'Teacher';

// Only run course creation logic if the form was submitted
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['create_course']) && isset($_POST['course_name'])) {
    $course_name = trim($_POST['course_name']);
    $code = strtoupper(substr(md5(uniqid(rand(), true)), 0, 6));

    $stmt = $conn->prepare("SELECT id FROM courses WHERE code = ?");
    if (!$stmt)
        die("Prepare failed: " . $conn->error);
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
    if (!$stmt)
        die("Insert failed: " . $conn->error);
    $stmt->bind_param("iss", $teacher_id, $course_name, $code);
    if ($stmt->execute()) {
        $message = "success:Course '$course_name' created with code: $code";
    } else {
        $message = "error:Error creating course: " . $stmt->error;
    }
    $stmt->close();
}

// Fetch stats and courses
$coursesStmt = $conn->prepare("SELECT c.*, (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id) as student_count FROM courses c WHERE c.teacher_id = ? ORDER BY c.id DESC");
$coursesStmt->bind_param("i", $teacher_id);
$coursesStmt->execute();
$allCourses = $coursesStmt->get_result();
$total_courses = $allCourses->num_rows;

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
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Teacher Dashboard | VB EXPLORER</title>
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

        /* Hero Header Matching Student View */
        .dashboard-header {
            background: linear-gradient(135deg, #6A5AE0 0%, #7B61FF 50%, #4F8CFF 100%);
            color: white;
            padding: 3rem 2rem 5.5rem;
            border-radius: 0 0 40px 40px;
            margin-bottom: -3rem;
            position: relative;
            overflow: hidden;
            text-align: center;
        }
        
        .dashboard-header::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: url('data:image/svg+xml,<svg width="20" height="20" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><circle cx="2" cy="2" r="2" fill="rgba(255,255,255,0.12)"/></svg>') repeat;
            opacity: 0.4;
        }

        .dashboard-header h1 {
            font-size: 2.2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            letter-spacing: -0.5px;
        }

        .dashboard-header p {
            font-size: 1rem;
            opacity: 0.85;
            max-width: 600px;
            margin: 0 auto;
        }

        .dashboard-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1.75rem;
            position: relative;
            z-index: 10;
        }

        /* Custom Cards */
        .custom-card {
            border: none;
            border-radius: 20px;
            background: white;
            box-shadow: 0 10px 30px rgba(106, 90, 224, 0.08);
            border: 1.5px solid #E6E9FF;
            transition: all 0.3s ease;
            overflow: hidden;
        }
        
        .custom-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 15px 35px rgba(106, 90, 224, 0.14);
        }

        /* Create Course Input Pill Group */
        .create-input-group {
            background: #FAFAFF;
            padding: 0.5rem 0.5rem 0.5rem 1.25rem;
            border-radius: 50px;
            border: 1.5px solid #E6E9FF;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            transition: border-color 0.2s;
        }

        .create-input-group:focus-within {
            border-color: #6A5AE0;
            background: #fff;
            box-shadow: 0 0 0 4px rgba(106, 90, 224, 0.1);
        }
        
        .create-input-group input {
            border: none;
            outline: none;
            background: transparent;
            font-size: 1rem;
            font-family: inherit;
            width: 100%;
            color: #14172B;
        }

        .btn-create {
            border-radius: 50px;
            padding: 0.75rem 1.75rem;
            font-weight: 600;
            background: linear-gradient(135deg, #6A5AE0, #4F8CFF);
            color: white;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.95rem;
            font-family: inherit;
            white-space: nowrap;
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

        /* Course Cards Grid */
        .courses-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
        }

        .course-card-premium {
            border-radius: 20px;
            background: white;
            border: 1.5px solid #E6E9FF;
            box-shadow: 0 10px 30px rgba(106, 90, 224, 0.07);
            transition: all 0.3s ease;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            height: 100%;
        }
        
        .course-card-premium:hover {
            transform: translateY(-5px);
            border-color: #6A5AE0;
            box-shadow: 0 15px 35px rgba(106, 90, 224, 0.15);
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

        .course-title {
            font-size: 1.15rem;
            font-weight: 700;
            color: #14172B;
            margin-bottom: 0.75rem;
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
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
        }

        .student-count-badge {
            background: #E6F9FF;
            color: #0088CC;
            border: 1px solid #BEEAFF;
            padding: 0.3rem 0.75rem;
            border-radius: 30px;
            font-weight: 600;
            font-size: 0.8rem;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
        }

        .btn-view-course {
            width: 100%;
            padding: 0.75rem;
            border-radius: 12px;
            font-weight: 600;
            background: rgba(106, 90, 224, 0.08);
            color: #6A5AE0;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            text-decoration: none;
            transition: all 0.2s;
            font-size: 0.9rem;
        }
        
        .btn-view-course:hover {
            background: #6A5AE0;
            color: white;
        }

        .section-header-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: #14172B;
            margin-bottom: 1.25rem;
            display: flex;
            align-items: center;
            gap: 0.6rem;
        }

        .section-header-title i {
            color: #6A5AE0;
        }

        .animate-fade-in {
            animation: fadeIn 0.5s ease-out forwards;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(15px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>

<body>
    <div class="main">
        <div class="topbar">
            <div class="topbar-left">
                <h1>Teacher Dashboard</h1>
                <p>Welcome back, <?= htmlspecialchars($teacher_name) ?> 👋</p>
            </div>
            <a href="/capstone/pages/auth/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>

        <div class="content-scroll">
            <!-- Hero Header -->
            <div class="dashboard-header">
                <h1>Teacher Control Center</h1>
                <p>Manage your courses, monitor student performance, and create new learning paths.</p>
            </div>

            <div class="dashboard-container">
                <?php
                $msgType = '';
                $msgText = '';
                if ($message) {
                    [$msgType, $msgText] = explode(':', $message, 2);
                }
                ?>
                <?php if ($message): ?>
                    <div class="flash <?= $msgType ?>" style="margin-bottom: 1.5rem;">
                        <?= $msgType === 'success' ? '<i class="fas fa-check-circle"></i>' : '<i class="fas fa-exclamation-circle"></i>' ?>
                        <?= htmlspecialchars($msgText) ?>
                    </div>
                <?php endif; ?>

                <!-- Create Course Floating Form Card -->
                <div class="custom-card p-4 mb-4 animate-fade-in" style="padding: 1.75rem;">
                    <form method="POST">
                        <div style="margin-bottom: 0.5rem;">
                            <label style="font-size: 0.8rem; font-weight: 700; color: #5A5980; text-transform: uppercase; letter-spacing: 0.05em; margin-left: 0.5rem; display: block; margin-bottom: 0.5rem;">
                                <i class="fas fa-plus-circle text-primary me-1" style="color:#6A5AE0;"></i> Create New Course
                            </label>
                            <div class="create-input-group">
                                <i class="fas fa-book-open" style="color: #9CA3AF; font-size: 1.1rem;"></i>
                                <input type="text" name="course_name" placeholder="Enter course name (e.g. VB.NET Programming Fundamentals)..." required>
                                <button type="submit" name="create_course" class="btn-create">
                                    <i class="fas fa-plus"></i> Create Course
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Stats Cards Row -->
                <div class="dash-stats animate-fade-in" style="animation-delay: 0.1s;">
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

                <!-- Courses Grid -->
                <div class="animate-fade-in" style="animation-delay: 0.2s;">
                    <div class="section-header-title">
                        <i class="fas fa-layer-group"></i> Your Courses
                    </div>

                    <?php if ($total_courses === 0): ?>
                        <div class="custom-card p-5 text-center" style="padding: 3rem; text-align: center;">
                            <i class="fas fa-chalkboard-teacher" style="font-size: 3rem; color: #D1D5DB; margin-bottom: 1rem; display: block;"></i>
                            <h3 style="font-size: 1.2rem; font-weight: 700; color: #14172B; margin-bottom: 0.5rem;">No courses created yet</h3>
                            <p style="color: #5A5980; font-size: 0.9rem;">Use the form above to create your first class and generate enrollment codes for your students.</p>
                        </div>
                    <?php else: ?>
                        <div class="courses-grid">
                            <?php while ($row = $allCourses->fetch_assoc()): ?>
                                <div class="course-card-premium">
                                    <div class="course-header">
                                        <i class="fas fa-chalkboard opacity-50"></i>
                                    </div>
                                    <div class="course-body">
                                        <div class="course-title"><?= htmlspecialchars($row['course_name']) ?></div>
                                        <div style="display: flex; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 1.25rem;">
                                            <span class="course-code-badge">
                                                <i class="fas fa-key"></i> CODE: <?= htmlspecialchars($row['code']) ?>
                                            </span>
                                            <span class="student-count-badge">
                                                <i class="fas fa-user-graduate"></i> <?= $row['student_count'] ?> Students
                                            </span>
                                        </div>
                                        <div style="margin-top: auto;">
                                            <a href="/capstone/pages/teacher/course.php?id=<?= $row['id'] ?>" class="btn-view-course">
                                                Open Course <i class="fas fa-arrow-right"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </div>
</body>

</html>