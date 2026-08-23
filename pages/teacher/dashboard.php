<?php
session_start();
include __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: /capstone/pages/auth/login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$message = "";

// Fetch teacher name & user info
$uStmt = $conn->prepare("SELECT fullname, username FROM users WHERE id=?");
$uStmt->bind_param("i", $teacher_id);
$uStmt->execute();
$uRow = $uStmt->get_result()->fetch_assoc();
$teacher_name = $uRow['fullname'] ?? 'Teacher';
$teacher_uname = $uRow['username'] ?? '';
$nameParts = explode(' ', trim($teacher_name));
$initials = strtoupper(substr($nameParts[0], 0, 1) . (isset($nameParts[1]) ? substr($nameParts[1], 0, 1) : ''));

// Fetch sections for dropdown
$sectionsResult = $conn->query("SELECT id, name FROM sections ORDER BY name ASC");
$allSections = [];
while ($sRow = $sectionsResult->fetch_assoc()) {
    $allSections[] = $sRow;
}

// Handle course creation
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

    $stmt = $conn->prepare("INSERT INTO courses (teacher_id, course_name, code, section_id) VALUES (?, ?, ?, ?)");
    if (!$stmt) {
        die("Insert failed: " . $conn->error);
    }
    $section_id = intval($_POST['section_id'] ?? 0) ?: null;
    $stmt->bind_param("issi", $teacher_id, $course_name, $code, $section_id);
    if ($stmt->execute()) {
        $message = "success:Course '$course_name' created with code: $code";
    } else {
        $message = "error:Error creating course: " . $stmt->error;
    }
    $stmt->close();
}

// Fetch stats and courses
$coursesStmt = $conn->prepare("SELECT c.*, s.name AS section_name, (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id) as student_count FROM courses c LEFT JOIN sections s ON s.id = c.section_id WHERE c.teacher_id = ? ORDER BY c.id DESC");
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
        html,
        body {
            height: 100%;
            overflow: hidden;
            background: #FAFAFF;
        }

        .main {
            height: 100vh;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        .topbar {
            flex-shrink: 0;
        }

        .content {
            flex: 1;
            padding: 1.25rem 1.75rem;
            display: flex;
            flex-direction: column;
            gap: 1rem;
            overflow: hidden;
        }

        /* Two-column layout matching Student Dashboard */
        .dash-body {
            display: grid;
            grid-template-columns: 1fr 320px;
            gap: 1.25rem;
            flex: 1;
            min-height: 0;
        }

        .left-col {
            display: flex;
            flex-direction: column;
            gap: 1.25rem;
            overflow-y: auto;
            padding-right: 0.25rem;
        }

        /* Flash Message */
        .flash {
            padding: 0.85rem 1.25rem;
            border-radius: 12px;
            font-size: 0.88rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.6rem;
        }

        .flash.success {
            background: #DCFCE7;
            color: #15803D;
            border: 1px solid #BBF7D0;
        }

        .flash.error {
            background: #FEE2E2;
            color: #B91C1C;
            border: 1px solid #FECACA;
        }

        /* Stats Cards Row */
        .dash-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }

        .stat-card {
            background: #fff;
            border-radius: 14px;
            padding: 1.1rem 1.25rem;
            box-shadow: 0 4px 15px rgba(106, 90, 224, 0.05);
            display: flex;
            align-items: center;
            gap: 1rem;
            border: 1.5px solid #E6E9FF;
            transition: all 0.25s ease;
        }

        .stat-card:hover {
            transform: translateY(-3px);
            border-color: #6A5AE0;
            box-shadow: 0 8px 20px rgba(106, 90, 224, 0.12);
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            flex-shrink: 0;
        }

        .stat-val {
            font-size: 1.7rem;
            font-weight: 800;
            color: #14172B;
            line-height: 1;
        }

        .stat-label {
            font-size: 0.76rem;
            color: #5A5980;
            margin-top: 0.25rem;
            font-weight: 500;
        }

        /* Create Course Input Pill Group */
        .create-course-card {
            background: #fff;
            border-radius: 16px;
            padding: 1.25rem;
            border: 1.5px solid #E6E9FF;
            box-shadow: 0 4px 15px rgba(106, 90, 224, 0.05);
        }

        .create-input-group {
            background: #FAFAFF;
            padding: 0.4rem 0.4rem 0.4rem 1rem;
            border-radius: 50px;
            border: 1.5px solid #E6E9FF;
            display: flex;
            align-items: center;
            gap: 0.65rem;
            transition: border-color 0.2s;
        }

        .create-input-group:focus-within {
            border-color: #6A5AE0;
            background: #fff;
            box-shadow: 0 0 0 3px rgba(106, 90, 224, 0.12);
        }

        .create-input-group input {
            border: none;
            outline: none;
            background: transparent;
            font-size: 0.92rem;
            font-family: inherit;
            width: 100%;
            color: #14172B;
        }

        .btn-create {
            border-radius: 50px;
            padding: 0.65rem 1.4rem;
            font-weight: 600;
            background: linear-gradient(135deg, #6A5AE0, #4F8CFF);
            color: white;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            font-size: 0.88rem;
            font-family: inherit;
            white-space: nowrap;
            transition: all 0.2s;
        }

        .btn-create:hover {
            opacity: 0.95;
            transform: scale(1.02);
            color: white;
        }

        /* Managed Courses Section */
        .section-header-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: #14172B;
            margin-bottom: 0.85rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .courses-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
            gap: 1rem;
        }

        .course-card-premium {
            border-radius: 16px;
            background: white;
            border: 1.5px solid #E6E9FF;
            box-shadow: 0 4px 15px rgba(106, 90, 224, 0.05);
            transition: all 0.25s ease;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        .course-card-premium:hover {
            transform: translateY(-3px);
            border-color: #6A5AE0;
            box-shadow: 0 8px 25px rgba(106, 90, 224, 0.12);
        }

        .course-header-bg {
            height: 90px;
            background: linear-gradient(135deg, #6A5AE0 0%, #4F8CFF 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2.5rem;
        }

        .course-body {
            padding: 1.1rem;
            display: flex;
            flex-direction: column;
            flex: 1;
        }

        .course-title {
            font-size: 1rem;
            font-weight: 700;
            color: #14172B;
            margin-bottom: 0.6rem;
        }

        .course-code-badge {
            background: #F3F0FF;
            color: #6A5AE0;
            border: 1px solid #E6E9FF;
            padding: 0.25rem 0.65rem;
            border-radius: 30px;
            font-family: monospace;
            font-weight: 700;
            font-size: 0.76rem;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
        }

        .student-count-badge {
            background: #DCFCE7;
            color: #15803D;
            border: 1px solid #BBF7D0;
            padding: 0.25rem 0.65rem;
            border-radius: 30px;
            font-weight: 600;
            font-size: 0.76rem;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
        }

        .btn-view-course {
            width: 100%;
            padding: 0.65rem;
            border-radius: 10px;
            font-weight: 600;
            background: #F3F0FF;
            color: #6A5AE0;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            text-decoration: none;
            transition: all 0.2s;
            font-size: 0.85rem;
            margin-top: 0.85rem;
        }

        .btn-view-course:hover {
            background: #6A5AE0;
            color: white;
        }

        /* Right Column Profile Panel - Matching Student Dashboard */
        .profile-panel {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(106, 90, 224, 0.06);
            border: 1.5px solid #E6E9FF;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .profile-header {
            padding: 0.9rem 1.25rem;
            border-bottom: 1px solid #E6E9FF;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.92rem;
            font-weight: 700;
            color: #14172B;
            flex-shrink: 0;
        }

        .profile-header i {
            color: #6A5AE0;
        }

        .profile-avatar-block {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 1.5rem 1.25rem;
            border-bottom: 1px solid #F1F5F9;
            flex-shrink: 0;
        }

        .big-avatar {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            background: linear-gradient(135deg, #F3F0FF, #E6E9FF);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.6rem;
            font-weight: 700;
            color: #6A5AE0;
            margin-bottom: 0.65rem;
            border: 2px solid #6A5AE0;
        }

        .profile-name {
            font-size: 1rem;
            font-weight: 700;
            color: #14172B;
        }

        .profile-sec {
            font-size: 0.78rem;
            color: #5A5980;
            margin-top: 0.15rem;
            font-weight: 600;
        }

        .profile-fields {
            padding: 0.5rem 1.25rem;
            display: flex;
            flex-direction: column;
            flex: 1;
            justify-content: center;
            gap: 0.1rem;
        }

        .pf-row {
            display: flex;
            justify-content: space-between;
            font-size: 0.84rem;
            padding: 0.75rem 0;
            border-bottom: 1px solid #F8FAFC;
        }

        .pf-row:last-child {
            border: none;
        }

        .pf-label {
            color: #5A5980;
            font-weight: 500;
        }

        .pf-val {
            font-weight: 700;
            color: #14172B;
        }

        .profile-footer {
            padding: 0.85rem 1.25rem;
            border-top: 1px solid #F1F5F9;
            text-align: center;
            font-size: 0.72rem;
            color: #5A5980;
            flex-shrink: 0;
        }

        /* ── MOBILE RESPONSIVE ── */
        @media (max-width: 768px) {

            html,
            body {
                overflow: auto;
                height: auto;
            }

            .main {
                height: auto;
                overflow: auto;
            }

            .content {
                overflow: auto;
                padding: 1rem;
            }

            .dash-body {
                grid-template-columns: 1fr;
            }

            .dash-stats {
                grid-template-columns: 1fr;
            }

            .courses-grid {
                grid-template-columns: 1fr;
            }

            .left-col {
                overflow: visible;
                padding-right: 0;
            }

            .profile-panel {
                margin-top: 0;
            }

            .create-input-group {
                flex-direction: column;
                border-radius: 14px;
                padding: 0.75rem;
                gap: 0.5rem;
            }

            .create-input-group input {
                width: 100%;
                text-align: center;
            }

            .btn-create {
                width: 100%;
                justify-content: center;
                border-radius: 10px;
            }

            .stat-card {
                padding: 0.85rem 1rem;
            }

            .stat-val {
                font-size: 1.4rem;
            }
        }
    </style>
</head>

<body>
    <div class="main">
        <div class="topbar">
            <div class="topbar-left">
                <h1>Dashboard</h1>
                <p>Welcome back,
                    <?= htmlspecialchars($teacher_name) ?> 👋
                </p>
            </div>
            <a href="/capstone/pages/auth/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>

        <div class="content">
            <div class="dash-body">

                <!-- Left Column: Stats, Create Form, Courses Grid -->
                <div class="left-col">
                        <?php
                        $msgType = '';
                        $msgText = '';
                        if ($message) {
                            [$msgType, $msgText] = explode(':', $message, 2);
                        }
                        ?>
                        <?php if ($message): ?>
                            <div class="flash <?= $msgType ?>">
                                <?= $msgType === 'success' ? '<i class="fas fa-check-circle"></i>' : '<i class="fas fa-exclamation-circle"></i>' ?>
                                <?= htmlspecialchars($msgText) ?>
                            </div>
                        <?php endif; ?>

                        <!-- Stats Row -->
                        <div class="dash-stats">
                            <div class="stat-card">
                                <div class="stat-icon" style="background:#F3F0FF; color:#6A5AE0;">
                                    <i class="fas fa-book-open"></i>
                                </div>
                                <div>
                                    <div class="stat-val">
                                        <?= $total_courses ?>
                                    </div>
                                    <div class="stat-label">Active Courses</div>

                                </div>
                            </div>

                            <div class="stat-card">
                                <div class="stat-icon" style="background:#DCFCE7; color:#16a34a;">
                                    <i class="fas fa-users"></i>
                                </div>
                                <div>
                                    <div class="stat-val" style="color:#16a34a;">
                                        <?= $total_students ?>
                                    </div>
                                    <div class="stat-label">Enrolled Students</div>
                                </div>
                            </div>

                            <div class="stat-card">
                                <div class="stat-icon" style="background:#DBEAFE; color:#2563eb;">
                                    <i class="fas fa-question-circle"></i>
                                </div>
                                <div>
                                    <div class="stat-val" style="color:#2563eb;">
                                        <?= $total_quizzes ?>
                                    </div>
                                    <div class="stat-label">Published Quizzes</div>
                                </div>
                            </div>
                        </div>

                        <!-- Create New Course Card -->
                        <div class="create-course-card">
                            <form method="POST">
                                <label
                                    style="font-size: 0.78rem; font-weight: 700; color: #5A5980; text-transform: uppercase; letter-spacing: 0.05em; display: block; margin-bottom: 0.5rem;">
                                    <i class="fas fa-plus-circle" style="color:#6A5AE0; margin-right:0.3rem;"></i>
                                    Create New Course
                                </label>
                                <div class="create-input-group" style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                                    <i class="fas fa-book-open" style="color: #9CA3AF; font-size: 1.1rem; line-height: 2.2;"></i>
                                    <input type="text" name="course_name"
                                        placeholder="Enter course title (e.g. Visual Basic Programming)..." required style="flex:1;">
                                    <select name="section_id" required style="padding: 0.5rem 0.8rem; border: 1px solid #E6E9FF; border-radius: 8px; font-size: 0.82rem; font-family:'Inter',sans-serif; outline:none; background:#fff; color:#5A5980; min-width: 160px; height: 42px;">
                                        <option value="">-- Select Section --</option>
                                        <?php foreach ($allSections as $sec): ?>
                                            <option value="<?= $sec['id'] ?>"><?= htmlspecialchars($sec['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" name="create_course" class="btn-create">
                                        <i class="fas fa-plus"></i> Create Course
                                    </button>
                                </div>
                            </form>
                        </div>

                        <!-- Courses Grid -->
                        <div>
                            <div class="section-header-title">
                                <i class="fas fa-layer-group" style="color:#6A5AE0;"></i> Managed Courses
                            </div>

                            <?php if ($total_courses === 0): ?>
                                <div
                                    style="background:#fff; border-radius:16px; border:1.5px solid #E6E9FF; padding:2.5rem; text-align:center; color:#5A5980;">
                                    <i class="fas fa-chalkboard-teacher"
                                        style="font-size: 2.5rem; color: #CBD5E1; margin-bottom: 0.75rem; display: block;"></i>
                                    <h3
                                        style="font-size: 1.05rem; font-weight: 700; color: #14172B; margin-bottom: 0.35rem;">
                                        No courses created yet</h3>
                                    <p style="font-size: 0.85rem; margin: 0;">Use the form above to create your first class
                                        and generate enrollment codes for your students.</p>
                                </div>
                            <?php else: ?>
                                <div class="courses-grid">
                                    <?php while ($row = $allCourses->fetch_assoc()): ?>
                                        <div class="course-card-premium">
                                            <div class="course-header-bg">
                                                <i class="fas fa-chalkboard" style="opacity:0.6;"></i>
                                            </div>
                                            <div class="course-body">
                                                <div class="course-title">
                                                    <?= htmlspecialchars($row['course_name']) ?>
                                                </div>
                                                <div style="display: flex; gap: 0.4rem; flex-wrap: wrap; margin-bottom: 0.5rem;">
                                                    <span class="course-code-badge">
                                                        <i class="fas fa-key"></i> CODE:
                                                        <?= htmlspecialchars($row['code']) ?>
                                                    </span>
                                                    <span class="student-count-badge">
                                                        <i class="fas fa-user-graduate"></i>
                                                        <?= $row['student_count'] ?> Students
                                                    </span>
                                                    <?php if (!empty($row['section_name'])): ?>
                                                        <span class="student-count-badge" style="background:#ede9fe; color:#7c3aed;">
                                                            <i class="fas fa-users"></i> <?= htmlspecialchars($row['section_name']) ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                                <a href="/capstone/pages/teacher/course.php?id=<?= $row['id'] ?>"
                                                    class="btn-view-course">
                                                    Manage Course <i class="fas fa-arrow-right"></i>
                                                </a>
                                            </div>
                                        </div>
                                    <?php endwhile; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Right Column: Profile Panel (Matching Student Dashboard) -->
                    <div class="profile-panel">
                        <div class="profile-header"><i class="fas fa-user-circle"></i> My Profile</div>
                        <div class="profile-avatar-block">
                            <div class="big-avatar">
                                <?= $initials ?>
                            </div>
                            <div class="profile-name">
                                <?= htmlspecialchars($teacher_name) ?>
                            </div>
                            <div class="profile-sec"><i class="fas fa-user-shield" style="color:#6A5AE0"></i> Course
                                Instructor</div>
                        </div>
                        <div class="profile-fields">
                            <div class="pf-row">
                                <span class="pf-label">Full Name</span>
                                <span class="pf-val">
                                    <?= htmlspecialchars($teacher_name) ?>
                                </span>
                            </div>
                            <div class="pf-row">
                                <span class="pf-label">Username</span>
                                <span class="pf-val">@
                                    <?= htmlspecialchars($teacher_uname ?: 'teacher') ?>
                                </span>
                            </div>
                            <div class="pf-row">
                                <span class="pf-label">Active Courses</span>
                                <span class="pf-val">
                                    <?= $total_courses ?>
                                </span>
                            </div>
                            <div class="pf-row">
                                <span class="pf-label">Total Students</span>
                                <span class="pf-val">
                                    <?= $total_students ?>
                                </span>
                            </div>
                        </div>
                        <div class="profile-footer">© 2024 VB Explorer Teacher Portal</div>
                    </div>

            </div>
        </div>
    </div>
</body>

</html>