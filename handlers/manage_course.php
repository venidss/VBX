<?php
session_start();
include __DIR__ . '/../config/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'teacher') {
    header("Location: " . BASE_URL . "pages/auth/login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$course_id = intval($_GET['course_id'] ?? 0);

// Verify this course belongs to this teacher
$stmt = $conn->prepare("SELECT * FROM courses WHERE id = ? AND teacher_id = ?");
$stmt->bind_param("ii", $course_id, $teacher_id);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) {
    die("Course not found or access denied.");
}

$course = $res->fetch_assoc();

// Handle new activity form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_activity'])) {
    $type = $_POST['type'];
    $title = $_POST['title'];
    $content = $_POST['content'];
    $due_date = $_POST['due_date'] ?: null;

    $stmt = $conn->prepare("INSERT INTO activities (course_id, type, title, content, due_date) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issss", $course_id, $type, $title, $content, $due_date);
    $stmt->execute();
    header("Location: " . BASE_URL . "handlers/manage_course.php?course_id=$course_id");
    exit();
}

// Fetch activities
$stmt = $conn->prepare("SELECT * FROM activities WHERE course_id = ?");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$activities = $stmt->get_result();

// Fetch enrolled students
$stmt = $conn->prepare("SELECT u.fullname, u.student_number FROM enrollments e JOIN users u ON e.student_id = u.id WHERE e.course_id = ?");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$students = $stmt->get_result();
?>

<!DOCTYPE html>
<html>

<head>
    <title>Manage Course - <?= htmlspecialchars($course['title']) ?></title>
    <style>
        table,
        th,
        td {
            border: 1px solid black;
            border-collapse: collapse;
            padding: 6px;
        }

        h2 {
            margin-top: 30px;
        }

        a.button {
            padding: 4px 8px;
            background-color: #007BFF;
            color: white;
            text-decoration: none;
            border-radius: 4px;
        }
    </style>
</head>

<body>
    <h1>Manage Course: <?= htmlspecialchars($course['title']) ?></h1>
    <a href="<?= BASE_URL ?>pages/teacher/dashboard.php">Back to Dashboard</a>

    <h2>Course Code to Share with Students</h2>
    <p><strong><?= $course['code'] ?></strong></p>

    <h2>Add Activity / Assignment / Quiz</h2>
    <form method="POST">
        <input type="hidden" name="add_activity" value="1">
        <label>Type:</label><br>
        <select name="type" required>
            <option value="activity">Activity</option>
            <option value="assignment">Assignment</option>
            <option value="quiz">Quiz</option>
        </select><br>

        <label>Title:</label><br>
        <input type="text" name="title" required><br>

        <label>Content / Instructions:</label><br>
        <textarea name="content"></textarea><br>

        <label>Due Date (optional):</label><br>
        <input type="datetime-local" name="due_date"><br><br>

        <button type="submit">Add</button>
    </form>

    <h2>Activities</h2>
    <?php if ($activities->num_rows === 0): ?>
        <p>No activities added yet.</p>
    <?php else: ?>
        <table>
            <tr>
                <th>Type</th>
                <th>Title</th>
                <th>Content</th>
                <th>Due Date</th>
            </tr>
            <?php while ($act = $activities->fetch_assoc()): ?>
                <tr>
                    <td><?= ucfirst($act['type']) ?></td>
                    <td><?= htmlspecialchars($act['title']) ?></td>
                    <td><?= nl2br(htmlspecialchars($act['content'])) ?></td>
                    <td><?= $act['due_date'] ? date('Y-m-d H:i', strtotime($act['due_date'])) : '-' ?></td>
                </tr>
            <?php endwhile; ?>
        </table>
    <?php endif; ?>

    <h2>Enrolled Students</h2>
    <?php if ($students->num_rows === 0): ?>
        <p>No students enrolled yet.</p>
    <?php else: ?>
        <table>
            <tr>
                <th>Full Name</th>
                <th>Student Number</th>
            </tr>
            <?php while ($stu = $students->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($stu['fullname']) ?></td>
                    <td><?= htmlspecialchars($stu['student_number']) ?></td>
                </tr>
            <?php endwhile; ?>
        </table>
    <?php endif; ?>

</body>

</html>