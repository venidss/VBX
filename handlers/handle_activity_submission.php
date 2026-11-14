<?php
include __DIR__ . '/../config/db.php';
session_start();

// Check if user is logged in and is a student
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: ' . BASE_URL . 'pages/auth/login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $activity_id = $_POST['activity_id'];
    $student_id = $_SESSION['user_id'];
    $submission_text = $_POST['submission_text'];
    $submission_file = '';
    
    // Handle file upload (save under project root /uploads/submissions/)
    if (isset($_FILES['submission_file']) && $_FILES['submission_file']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = __DIR__ . '/../uploads/submissions/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $file_extension = pathinfo($_FILES['submission_file']['name'], PATHINFO_EXTENSION);
        $file_name = time() . '_' . uniqid() . '.' . $file_extension;
        $target_path = $upload_dir . $file_name;
        $relative_path = 'uploads/submissions/' . $file_name;

        if (move_uploaded_file($_FILES['submission_file']['tmp_name'], $target_path)) {
            $submission_file = $relative_path;
        }
    }

    // Check if submission already exists
    $stmt = $conn->prepare("SELECT id, status FROM activity_submissions WHERE activity_id = ? AND student_id = ?");
    $stmt->bind_param("ii", $activity_id, $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $submission = $result->fetch_assoc();

        // BLOCK update if already graded
        if ($submission['status'] === 'graded') {
            header("Location: " . BASE_URL . "handlers/submit_activity.php?activity_id=" . $activity_id . "&locked=1");
            exit();
        }

        // Update existing submission
        if ($submission_file) {
            $stmt = $conn->prepare("UPDATE activity_submissions SET submission_text = ?, submission_file = ?, submission_date = CURRENT_TIMESTAMP WHERE id = ?");
            $stmt->bind_param("ssi", $submission_text, $submission_file, $submission['id']);
        } else {
            $stmt = $conn->prepare("UPDATE activity_submissions SET submission_text = ?, submission_date = CURRENT_TIMESTAMP WHERE id = ?");
            $stmt->bind_param("si", $submission_text, $submission['id']);
        }
    } else {
        // Create new submission
        $stmt = $conn->prepare("INSERT INTO activity_submissions (activity_id, student_id, submission_text, submission_file) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiss", $activity_id, $student_id, $submission_text, $submission_file);
    }
      if ($stmt->execute()) {
        // Get course_id for redirection
        $course_stmt = $conn->prepare("SELECT course_id FROM activities WHERE id = ?");
        $course_stmt->bind_param("i", $activity_id);
        $course_stmt->execute();
        $course_result = $course_stmt->get_result();
        $course = $course_result->fetch_assoc();
        $course_id = $course['course_id'];
        
        header("Location: " . BASE_URL . "pages/student/course_view.php?id=" . $course_id . "&message=Submission successful!");
    } else {
        header("Location: " . BASE_URL . "handlers/submit_activity.php?activity_id=" . $activity_id . "&error=1");
    }
    exit();
}

header("Location: " . BASE_URL . "pages/student/course_view.php");
exit();
