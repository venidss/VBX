<?php
session_start();
include __DIR__ . '/../config/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: " . BASE_URL . "pages/auth/login.php");
    exit();
}

$student_id = $_SESSION['user_id'];
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['course_code'])) {
    $code = strtoupper(trim($_POST['course_code']));

    // Check if student already enrolled in any course
    $chkStmt = $conn->prepare("SELECT COUNT(*) c FROM enrollments WHERE student_id = ?");
    $chkStmt->bind_param("i", $student_id);
    $chkStmt->execute();
    $enrollCount = $chkStmt->get_result()->fetch_assoc()['c'];
    if ($enrollCount > 0) {
        $message = "You can only enroll in one course at a time.";
    }

    // Find course by code
    if (empty($message)) {
        $stmt = $conn->prepare("SELECT id FROM courses WHERE code = ?");
        $stmt->bind_param("s", $code);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res->num_rows === 0) {
            $message = "Invalid course code.";
        } else {
            $course = $res->fetch_assoc();
            $course_id = $course['id'];

            // Section restriction check
            $secStmt = $conn->prepare("SELECT c.section_id, s.name AS section_name FROM courses c LEFT JOIN sections s ON s.id = c.section_id WHERE c.id = ?");
            $secStmt->bind_param("i", $course_id);
            $secStmt->execute();
            $secRow = $secStmt->get_result()->fetch_assoc();

            if ($secRow && $secRow['section_id']) {
                // Get student's section
                $stuStmt = $conn->prepare("SELECT grade_section FROM users WHERE id = ?");
                $stuStmt->bind_param("i", $student_id);
                $stuStmt->execute();
                $stuRow = $stuStmt->get_result()->fetch_assoc();
                $studentSection = trim($stuRow['grade_section'] ?? '');
                $studentSection = preg_replace('/^Grade\s+(?:7|8|9|10)\s*-\s*/i', '', $studentSection);
                $courseSection = trim($secRow['section_name'] ?? '');

                if (strcasecmp($studentSection, $courseSection) !== 0) {
                    $message = "This course is restricted to section \"$courseSection\". Your section is \"$studentSection\".";
                }
            }

            if (empty($message)) {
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
    } // end if(empty($message))
}

// If AJAX request, return JSON
if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
    header('Content-Type: application/json');
    $success = ($message === 'Successfully enrolled!');
    echo json_encode(['success' => $success, 'message' => $message]);
    exit();
}
?>

<!DOCTYPE html>
<html>

<head>
    <title>Enroll in Course</title>
</head>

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

    <a href="<?= BASE_URL ?>pages/student/dashboard.php">Back to Dashboard</a>
</body>

</html>
