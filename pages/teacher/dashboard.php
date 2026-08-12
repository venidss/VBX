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

// Fetch teacher's courses
$stmt = $conn->prepare("SELECT * FROM courses WHERE teacher_id = ?");
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$courses = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Teacher Dashboard – VB Explorer</title>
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

        /* Stats row */
        .dash-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem
        }

        .stat-card {
            background: #fff;
            border-radius: 13px;
            padding: 1.2rem 1.4rem;
            box-shadow: 0 2px 10px rgba(106, 90, 224, .07);
            display: flex;
            align-items: center;
            gap: 1rem;
            border: 1.5px solid #E6E9FF
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            flex-shrink: 0
        }

        .stat-val {
            font-size: 1.8rem;
            font-weight: 700;
            color: #14172B;
            line-height: 1
        }

        .stat-label {
            font-size: .73rem;
            color: #9ca3af;
            margin-top: .25rem;
            font-weight: 500
        }

        /* Create course form */
        .create-card {
            background: #fff;
            border-radius: 13px;
            border: 1.5px solid #E6E9FF;
            box-shadow: 0 2px 10px rgba(106, 90, 224, .07);
            padding: 1.4rem;
            margin-bottom: 1.5rem
        }

        .create-card h3 {
            font-size: .95rem;
            font-weight: 700;
            color: #14172B;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: .5rem
        }

        .create-card h3 i {
            color: #6A5AE0
        }

        .create-row {
            display: flex;
            gap: .75rem;
            align-items: flex-end
        }

        .create-row .form-group {
            flex: 1;
            margin-bottom: 0
        }

        /* Course cards grid */
        .courses-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
            gap: 1rem
        }

        .course-card {
            background: #fff;
            border-radius: 13px;
            border: 1.5px solid #E6E9FF;
            box-shadow: 0 2px 10px rgba(106, 90, 224, .06);
            padding: 1.25rem;
            transition: all .25s;
            display: flex;
            flex-direction: column;
            gap: .75rem
        }

        .course-card:hover {
            border-color: #7B61FF;
            box-shadow: 0 8px 24px rgba(106, 90, 224, .15);
            transform: translateY(-2px)
        }

        .course-badge {
            font-size: .7rem;
            font-weight: 700;
            background: #F3F0FF;
            color: #6A5AE0;
            padding: .25rem .65rem;
            border-radius: 20px;
            font-family: monospace;
            letter-spacing: .04em
        }

        .course-name {
            font-size: .95rem;
            font-weight: 700;
            color: #14172B
        }

        .section-label {
            font-size: .9rem;
            font-weight: 700;
            color: #14172B;
            margin-bottom: .75rem;
            display: flex;
            align-items: center;
            gap: .5rem
        }

        .section-label i {
            color: #6A5AE0
        }
    </style>
</head>

<body>
    <div class="main">
        <div class="topbar">
            <div class="topbar-left">
                <h1>Dashboard</h1>
                <p>Welcome back, <?= htmlspecialchars($teacher_name) ?> 👋</p>
            </div>
            <a href="/capstone/pages/auth/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
        <div class="content">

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
                    <?= htmlspecialchars($msgText) ?></div>
            <?php endif; ?>

            <!-- Stats -->
            <div class="dash-stats">
                <div class="stat-card">
                    <div class="stat-icon" style="background:#F3F0FF"><i class="fas fa-book-open"
                            style="color:#6A5AE0"></i></div>
                    <div>
                        <div class="stat-val"><?= $courses->num_rows ?></div>
                        <div class="stat-label">Your Courses</div>
                    </div>
                </div>
            </div>

            <!-- Create Course -->
            <div class="create-card">
                <h3><i class="fas fa-plus-circle"></i> Create New Course</h3>
                <form method="POST">
                    <div class="create-row">
                        <div class="form-group">
                            <label class="form-label">Course Name</label>
                            <input type="text" name="course_name" class="form-control"
                                placeholder="e.g. Introduction to VB.NET" required>
                        </div>
                        <button type="submit" name="create_course" class="btn-primary" style="flex-shrink:0">
                            <i class="fas fa-plus"></i> Create
                        </button>
                    </div>
                </form>
            </div>

            <!-- Courses -->
            <p class="section-label"><i class="fas fa-book"></i> Your Courses</p>
            <?php
            // Re-fetch since we may have added
            $stmt2 = $conn->prepare("SELECT * FROM courses WHERE teacher_id = ? ORDER BY id DESC");
            $stmt2->bind_param("i", $teacher_id);
            $stmt2->execute();
            $allCourses = $stmt2->get_result();

            if ($allCourses->num_rows === 0):
                ?>
                <div class="empty-state panel">
                    <i class="fas fa-book-open"></i>
                    <p>No courses yet. Create your first course above.</p>
                </div>
            <?php else: ?>
                <div class="courses-grid">
                    <?php while ($row = $allCourses->fetch_assoc()): ?>
                        <div class="course-card">
                            <div>
                                <span class="course-badge"><?= htmlspecialchars($row['code']) ?></span>
                            </div>
                            <div class="course-name"><?= htmlspecialchars($row['course_name']) ?></div>
                            <a href="/capstone/pages/teacher/course.php?id=<?= $row['id'] ?>" class="btn-primary btn-sm">
                                <i class="fas fa-arrow-right"></i> Open Course
                            </a>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php endif; ?>

        </div>
    </div>
</body>

</html>