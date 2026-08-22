<?php
session_start();
include 'db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['user_id'];
$message = '';

// Check if student is already enrolled in any course
$cntStmt = $conn->prepare("SELECT COUNT(*) c FROM enrollments WHERE student_id = ?");
$cntStmt->bind_param("i", $student_id);
$cntStmt->execute();
$currentCount = intval($cntStmt->get_result()->fetch_assoc()['c'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['course_code'])) {
    if ($currentCount > 0) {
        $message = "You are already enrolled in a course. Multiple course enrollments are not allowed.";
    } else {
        $code = strtoupper(trim($_POST['course_code']));

        // Find course by code
        $stmt = $conn->prepare("SELECT id FROM courses WHERE UPPER(code) = ?");
        $stmt->bind_param("s", $code);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res->num_rows === 0) {
            $message = "Invalid course code.";
        } else {
            $course = $res->fetch_assoc();
            $course_id = $course['id'];

            // Enroll student
            $stmt = $conn->prepare("INSERT INTO enrollments (student_id, course_id) VALUES (?, ?)");
            $stmt->bind_param("ii", $student_id, $course_id);
            if ($stmt->execute()) {
                $message = "Successfully enrolled!";
                $currentCount = 1;
            } else {
                $message = "Enrollment failed: " . $stmt->error;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head><title>Enroll in Course</title></head>
<body>
<h1>Enroll in Course</h1>

<?php if ($currentCount > 0): ?>
    <p style="color: red; font-weight: bold;">You are already enrolled in a course. Multiple course enrollments are not allowed.</p>
<?php else: ?>
    <form method="POST">
        <label>Enter Course Code:</label><br>
        <input type="text" name="course_code" required><br><br>
        <button type="submit">Enroll</button>
    </form>
<?php endif; ?>

<?php if ($message): ?>
<p><?= htmlspecialchars($message) ?></p>
<?php endif; ?>

<a href="/capstone/pages/student/dashboard.php">Back to Dashboard</a>
</body>
</html>
