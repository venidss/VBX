<?php
session_start();
include __DIR__ . '/../config/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: /capstone/pages/auth/login.php");
    exit();
}

$student_id = $_SESSION['user_id'];
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['course_code'])) {
    $code = strtoupper(trim($_POST['course_code']));

    // Find course by code
    $stmt = $conn->prepare("SELECT id FROM courses WHERE code = ?");
    $stmt->bind_param("s", $code);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows === 0) {
        $message = "Invalid course code.";
    } else {
        $course = $res->fetch_assoc();
        $course_id = $course['id'];

        // Check if already enrolled
        $stmt = $conn->prepare("SELECT * FROM enrollments WHERE course_id = ? AND student_id = ?");
        $stmt->bind_param("ii", $course_id, $student_id);
        $stmt->execute();
        $res2 = $stmt->get_result();

        if ($res2->num_rows > 0) {
            $message = "You are already enrolled in this course.";
        } else {
            // Enroll student - use consistent column order
            $stmt = $conn->prepare("INSERT INTO enrollments (student_id, course_id) VALUES (?, ?)");
            $stmt->bind_param("ii", $student_id, $course_id);
            if ($stmt->execute()) {
                $message = "Successfully enrolled!";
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

<form method="POST">
    <label>Enter Course Code:</label><br>
    <input type="text" name="course_code" required><br><br>
    <button type="submit">Enroll</button>
</form>

<?php if ($message): ?>
<p><?= htmlspecialchars($message) ?></p>
<?php endif; ?>

<a href="/capstone/pages/student/dashboard.php">Back to Dashboard</a>
</body>
</html>
