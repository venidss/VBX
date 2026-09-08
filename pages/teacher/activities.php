<?php
session_start();
include __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: " . BASE_URL . "pages/auth/login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$course_id = $_GET['course_id'] ?? null;

if (!$course_id) {
    header("Location: " . BASE_URL . "pages/teacher/dashboard.php");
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

$message = $_GET['message'] ?? "";

// Handle adding an activity
if (isset($_POST['add_activity'])) {
    $title = trim($_POST['activity_title'] ?? '');
    $instructions = trim($_POST['activity_instructions'] ?? '');
    if ($title && $instructions) {
        $stmt = $conn->prepare("INSERT INTO activities (course_id, title, instructions) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $course_id, $title, $instructions);
        if ($stmt->execute()) {
            header("Location: " . BASE_URL . "pages/teacher/activities.php?course_id=$course_id&message=Activity added successfully");
            exit();
        }
    } else {
        $message = "Activity title and instructions required.";
    }
}

// Handle deleting
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $stmt = $conn->prepare("DELETE FROM activities WHERE id = ? AND course_id = ?");
    $stmt->bind_param("ii", $delete_id, $course_id);
    $stmt->execute();
    header("Location: " . BASE_URL . "pages/teacher/activities.php?course_id=$course_id&message=Activity deleted");
    exit();
}

// Get all activities
$stmt = $conn->prepare("SELECT * FROM activities WHERE course_id = ? ORDER BY id DESC");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$activities = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

foreach ($activities as &$activity) {
    $subStmt = $conn->prepare("SELECT COUNT(*) c FROM activity_submissions WHERE activity_id = ?");
    $subStmt->bind_param("i", $activity['id']);
    $subStmt->execute();
    $activity['submission_count'] = $subStmt->get_result()->fetch_assoc()['c'];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Activities – <?= htmlspecialchars($course['course_name'] ?? 'Course') ?></title>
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

        .act-banner {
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

        .act-banner h1 {
            font-size: 1.1rem;
            font-weight: 700;
            margin: 0
        }

        .act-banner p {
            font-size: .78rem;
            opacity: .8;
            margin: .2rem 0 0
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

        .act-item {
            background: #fff;
            border-radius: 11px;
            border: 1.5px solid #E6E9FF;
            padding: 1rem 1.25rem;
            margin-bottom: .75rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            box-shadow: 0 1px 4px rgba(106, 90, 224, .05);
            transition: all .2s
        }

        .act-item:hover {
            border-color: #7B61FF;
            box-shadow: 0 4px 14px rgba(106, 90, 224, .12)
        }

        .act-info h5 {
            font-size: .9rem;
            font-weight: 700;
            color: #14172B;
            margin: 0 0 .25rem
        }

        .act-info small {
            font-size: .75rem;
            color: #9ca3af
        }

        .sub-badge {
            display: inline-flex;
            align-items: center;
            gap: .3rem;
            background: #F3F0FF;
            color: #6A5AE0;
            font-size: .75rem;
            font-weight: 700;
            padding: .25rem .65rem;
            border-radius: 20px
        }

        .act-actions {
            display: flex;
            gap: .5rem;
            flex-wrap: wrap;
            flex-shrink: 0
        }
    </style>
</head>

<body>
    <div class="main">
        <div class="topbar">
            <div class="topbar-left">
                <h1>Activities</h1>
                <p><?= htmlspecialchars($course['course_name'] ?? 'Course') ?></p>
            </div>
            <a href="<?= BASE_URL ?>pages/auth/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i>
                Logout</a>
        </div>
        <div class="content">

            <div class="act-banner">
                <div>
                    <h1><i class="fas fa-tasks" style="margin-right:.4rem"></i>Activities</h1>
                    <p><?= htmlspecialchars($course['course_name'] ?? '') ?></p>
                </div>
                <a href="<?= BASE_URL ?>pages/teacher/course.php?id=<?= $course_id ?>" class="back-link"><i
                        class="fas fa-arrow-left"></i> Back to Course</a>
            </div>

            <?php if ($message): ?>
                <div
                    class="flash <?= str_contains($message, 'deleted') || str_contains($message, 'Error') ? ($message === 'Activity deleted' ? 'success' : 'error') : 'success' ?>">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <!-- Add form -->
            <div id="add-activity" class="panel" style="margin-bottom:1.25rem">
                <div class="panel-header">
                    <h3><i class="fas fa-plus"></i> Add New Activity</h3>
                </div>
                <div class="panel-body">
                    <form method="POST">
                        <div class="form-group">
                            <label class="form-label">Activity Title</label>
                            <input type="text" name="activity_title" class="form-control"
                                placeholder="e.g. Arithmetic Calculator App" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Instructions</label>
                            <textarea name="activity_instructions" class="form-control" rows="5" required
                                placeholder="Describe what students need to do…"></textarea>
                        </div>
                        <button type="submit" name="add_activity" class="btn-primary"><i class="fas fa-save"></i> Add
                            Activity</button>
                    </form>
                </div>
            </div>

            <!-- List -->
            <div class="panel">
                <div class="panel-header">
                    <h3><i class="fas fa-list"></i> All Activities (<?= count($activities) ?>)</h3>
                </div>
                <div class="panel-body">
                    <?php if (empty($activities)): ?>
                        <div class="empty-state">
                            <i class="fas fa-tasks"></i>
                            <p>No activities added yet.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($activities as $activity): ?>
                            <div class="act-item">
                                <div class="act-info">
                                    <h5><?= htmlspecialchars($activity['title']) ?></h5>
                                    <small><?= htmlspecialchars(substr($activity['instructions'], 0, 100)) ?>…</small>
                                </div>
                                <div class="act-actions">
                                    <span class="sub-badge"><i class="fas fa-check-circle"></i>
                                        <?= $activity['submission_count'] ?> Submitted</span>
                                    <a href="<?= BASE_URL ?>pages/teacher/view_submissions.php?activity_id=<?= $activity['id'] ?>&course_id=<?= $course_id ?>"
                                        class="btn-secondary btn-sm"><i class="fas fa-eye"></i> Submissions</a>
                                    <a href="?course_id=<?= $course_id ?>&delete_id=<?= $activity['id'] ?>"
                                        class="btn-danger btn-sm" onclick="return confirm('Delete this activity?')"><i
                                            class="fas fa-trash"></i> Delete</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</body>

</html>