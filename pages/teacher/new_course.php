<?php
session_start();
include __DIR__ . '/../../config/db.php';

// Check teacher logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: " . BASE_URL . "pages/auth/login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$course_id = $_GET['id'] ?? null;

if (!$course_id) {
    echo "No course specified.";
    exit();
}

// Verify teacher owns the course
$stmt = $conn->prepare("SELECT * FROM courses WHERE id = ? AND teacher_id = ?");
$stmt->bind_param("ii", $course_id, $teacher_id);
$stmt->execute();
$course = $stmt->get_result()->fetch_assoc();

if (!$course) {
    echo "Course not found or you do not have access.";
    exit();
}

// Fetch activities with submission counts
$activities_stmt = $conn->prepare("
    SELECT a.*, 
           COUNT(DISTINCT s.id) as total_submissions,
           COUNT(DISTINCT CASE WHEN s.grade IS NOT NULL THEN s.id END) as graded_submissions
    FROM activities a
    LEFT JOIN activity_submissions s ON a.id = s.activity_id
    WHERE a.course_id = ?
    GROUP BY a.id
    ORDER BY a.id DESC
");
$activities_stmt->bind_param("i", $course_id);
$activities_stmt->execute();
$activities = $activities_stmt->get_result();
?>

<!DOCTYPE html>
<html>

<head>
    <title>Course Management: <?= htmlspecialchars($course['course_name']) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: #FAFAFF !important;
            color: #14172B;
        }

        .navbar {
            background: #ffffff !important;
            box-shadow: 0 2px 10px rgba(106, 90, 224, 0.08);
            border-bottom: 3px solid #6A5AE0;
        }

        .navbar .navbar-brand {
            color: #6A5AE0 !important;
            font-weight: 700;
        }

        .navbar .nav-link {
            color: #1f2937 !important;
            font-weight: 500;
        }

        .navbar .nav-link:hover {
            color: #6A5AE0 !important;
        }

        .activity-card {
            border-left: 4px solid #6A5AE0;
            border-radius: 10px;
            border-top: 1px solid #E6E9FF;
            border-right: 1px solid #E6E9FF;
            border-bottom: 1px solid #E6E9FF;
            margin-bottom: 1rem;
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .activity-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 14px rgba(106, 90, 224, .12);
        }

        .submission-table {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(106, 90, 224, .06);
            border: 1px solid #E6E9FF;
        }

        .btn-primary {
            background: linear-gradient(135deg, #6A5AE0, #4F8CFF);
            border: none;
            border-radius: 8px;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #5b4bd1, #3b7be8);
        }
    </style>
</head>

<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
        <div class="container"> <a class="navbar-brand" href="<?= BASE_URL ?>pages/teacher/dashboard.php">
                <i class="fas fa-chalkboard-teacher"></i> VB EXPLORER Teacher Portal
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="<?= BASE_URL ?>pages/teacher/dashboard.php">
                            <i class="fas fa-home"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= BASE_URL ?>pages/auth/logout.php">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h3 class="card-title mb-0">
                    <i class="fas fa-book"></i> <?= htmlspecialchars($course['course_name']) ?>
                </h3>
            </div>
        </div>

        <!-- Activities Section -->
        <div class="card mb-4">
            <div class="card-header">
                <h4 class="mb-0"><i class="fas fa-tasks"></i> Activities</h4>
            </div>
            <div class="card-body">
                <?php if ($activities->num_rows > 0): ?>
                    <?php while ($activity = $activities->fetch_assoc()): ?>
                        <div class="card activity-card mb-3">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h5><?= htmlspecialchars($activity['title']) ?></h5>
                                        <p class="text-muted mb-2"><?= nl2br(htmlspecialchars($activity['instructions'])) ?></p>
                                        <div class="badges">
                                            <span class="badge bg-primary">
                                                Total Submissions: <?= $activity['total_submissions'] ?>
                                            </span>
                                            <span class="badge bg-success">
                                                Graded: <?= $activity['graded_submissions'] ?>
                                            </span>
                                        </div>
                                    </div>
                                    <div>
                                        <button class="btn btn-primary" type="button" data-bs-toggle="collapse"
                                            data-bs-target="#submissions-<?= $activity['id'] ?>">
                                            <i class="fas fa-list"></i> View Submissions
                                        </button>
                                    </div>
                                </div>

                                <div class="collapse mt-3" id="submissions-<?= $activity['id'] ?>">
                                    <?php
                                    // Fetch submissions for this activity
                                    $submissions_stmt = $conn->prepare("
                                        SELECT s.*, u.fullname, u.student_number 
                                        FROM activity_submissions s
                                        JOIN users u ON s.student_id = u.id
                                        WHERE s.activity_id = ?
                                        ORDER BY s.submission_date DESC
                                    ");
                                    $submissions_stmt->bind_param("i", $activity['id']);
                                    $submissions_stmt->execute();
                                    $submissions = $submissions_stmt->get_result();
                                    ?>

                                    <?php if ($submissions->num_rows > 0): ?>
                                        <div class="table-responsive submission-table">
                                            <table class="table table-hover mb-0">
                                                <tr>
                                                    <th>Student</th>
                                                    <th>Submitted</th>
                                                    <th>Status</th>
                                                    <th>Actions</th>
                                                </tr>
                                                </thead>
                                                <tbody>
                                                    <?php while ($submission = $submissions->fetch_assoc()): ?>
                                                        <tr>
                                                            <td>
                                                                <strong><?= htmlspecialchars($submission['fullname']) ?></strong>
                                                                <br>
                                                                <small class="text-muted">
                                                                    <?= htmlspecialchars($submission['student_number']) ?>
                                                                </small>
                                                            </td>
                                                            <td>
                                                                <?= date('M j, Y g:i A', strtotime($submission['submission_date'])) ?>
                                                            </td>
                                                            <td>
                                                                <?php if ($submission['grade'] !== null): ?>
                                                                    <span class="badge bg-success">
                                                                        Graded: <?= $submission['grade'] ?>%
                                                                    </span>
                                                                <?php else: ?>
                                                                    <span class="badge bg-warning text-dark">
                                                                        Needs Grading
                                                                    </span>
                                                                <?php endif; ?>
                                                            </td>
                                                            <td>
                                                                <a href="<?= BASE_URL ?>pages/teacher/grade_activity.php?submission_id=<?= $submission['id'] ?>"
                                                                    class="btn btn-sm btn-primary">
                                                                    <?= $submission['grade'] !== null ? 'Update Grade' : 'Grade' ?>
                                                                </a>
                                                                <a href="<?= BASE_URL ?>pages/teacher/view_submission.php?id=<?= $submission['id'] ?>&course_id=<?= $course_id ?>"
                                                                    class="btn btn-sm btn-info">
                                                                    View Details
                                                                </a>
                                                            </td>
                                                        </tr>
                                                    <?php endwhile; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    <?php else: ?>
                                        <div class="alert alert-info">
                                            No submissions yet for this activity.
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="alert alert-info">
                        No activities have been created yet.
                    </div>
                <?php endif; ?>

                <!-- Add New Activity Form -->
                <div class="card mt-4">
                    <div class="card-header">
                        <h5 class="mb-0">Add New Activity</h5>
                    </div>
                    <div class="card-body">
                        <form method="post" action="add_activity.php">
                            <input type="hidden" name="course_id" value="<?= $course_id ?>">

                            <div class="mb-3">
                                <label class="form-label">Title</label>
                                <input type="text" name="title" class="form-control" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Instructions</label>
                                <textarea name="instructions" class="form-control" rows="4" required></textarea>
                            </div>

                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-plus"></i> Create Activity
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>