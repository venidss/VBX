<?php
session_start();
include __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: " . BASE_URL . "pages/auth/login.php");
    exit();
}

$course_id = $_GET['course_id'] ?? null;

// You may want to validate the course belongs to this teacher here!

// Handle lecture add
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_lecture'])) {
    $title = $_POST['lecture_title'];
    $content = $_POST['lecture_content'];

    $stmt = $conn->prepare("INSERT INTO lectures (course_id, title, content) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $course_id, $title, $content);
    $stmt->execute();
    $stmt->close();
}
?>

<!DOCTYPE html>
<html>

<head>
    <title>Course View</title>
</head>

<body>
    <h2>Course ID: <?= htmlspecialchars($course_id) ?></h2>
    <a href="<?= BASE_URL ?>pages/teacher/dashboard.php">← Back to Dashboard</a>

    <h3>Add Lecture</h3>
    <form method="post">
        <input type="text" name="lecture_title" placeholder="Lecture Title" required><br>
        <textarea name="lecture_content" placeholder="Lecture content" rows="4"></textarea><br>
        <button type="submit" name="add_lecture">Add Lecture</button>
    </form>

    <!-- Activities and Quizzes can be added similarly -->

</body>

</html>