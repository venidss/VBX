<?php
include __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../lib/allowed_upload.php';
session_start();

// Check if user is logged in and is a student
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: ' . BASE_URL . 'pages/auth/login.php');
    exit();
}
$conn->query("SET time_zone = '+08:00'");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $activity_id = (int) ($_POST['activity_id'] ?? $_GET['activity_id'] ?? 0);
    $student_id = (int) $_SESSION['user_id'];
    $submission_text = trim($_POST['submission_text'] ?? '');
    $submission_file = '';
    $returnUrl = BASE_URL . 'handlers/submit_activity.php?activity_id=' . $activity_id;

    if ($activity_id <= 0) {
        header('Location: ' . BASE_URL . 'pages/student/dashboard.php');
        exit();
    }

    $access = $conn->prepare('SELECT a.id FROM activities a JOIN enrollments e ON e.course_id = a.course_id WHERE a.id = ? AND e.student_id = ?');
    $access->bind_param('ii', $activity_id, $student_id);
    $access->execute();
    if (!$access->get_result()->fetch_assoc()) {
        header('Location: ' . BASE_URL . 'pages/student/dashboard.php');
        exit();
    }
    $access->close();

    $requestBytes = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
    if ($requestBytes > MAX_ACTIVITY_UPLOAD_BYTES && empty($_POST)) {
        $_SESSION['activity_upload_error'] = 'The upload exceeded the server limit. Maximum file size is 50 MB.';
        header('Location: ' . $returnUrl . '&error=1');
        exit();
    }
    if ($submission_text === '') {
        $_SESSION['activity_upload_error'] = 'Please write your answer before submitting.';
        header('Location: ' . $returnUrl . '&error=1');
        exit();
    }

    // Check if submission already exists before accepting a new file
    $ss = $conn->prepare("SELECT id, status, submission_file FROM activity_submissions WHERE activity_id=? AND student_id=?");
    $ss->bind_param("ii", $activity_id, $student_id);
    $ss->execute();
    $submission = $ss->get_result()->fetch_assoc();
    $ss->close();

    if ($submission && $submission['status'] === 'graded') {
        header('Location: ' . $returnUrl . '&locked=1');
        exit();
    }

    // Handle file upload (save under project root /uploads/submissions/ keeping original name)
    if (isset($_FILES['submission_file']) && $_FILES['submission_file']['error'] !== UPLOAD_ERR_NO_FILE) {
        $uploadError = validateActivityUpload($_FILES['submission_file']);
        if ($uploadError !== null) {
            $_SESSION['activity_upload_error'] = $uploadError;
            header('Location: ' . $returnUrl . '&error=1');
            exit();
        }

        $upload_dir = __DIR__ . '/../uploads/submissions/';
        if (!is_dir($upload_dir) && !mkdir($upload_dir, 0755, true)) {
            $_SESSION['activity_upload_error'] = 'The upload folder is unavailable. Please try again later.';
            header('Location: ' . $returnUrl . '&error=1');
            exit();
        }

        // Clean and preserve the original filename
        $original_filename = basename($_FILES['submission_file']['name']);
        $path_info = pathinfo($original_filename);
        $file_base = preg_replace('/[^\w\s\-\.\(\)]/u', '_', $path_info['filename']);
        if (trim($file_base) === '') {
            $file_base = 'submission';
        }
        $file_ext = !empty($path_info['extension']) ? '.' . strtolower($path_info['extension']) : '';

        // If replacing an existing submission's file, delete the previous file from disk
        if ($submission && !empty($submission['submission_file'])) {
            $old_file = __DIR__ . '/../' . ltrim($submission['submission_file'], '/');
            if (file_exists($old_file) && is_file($old_file)) {
                @unlink($old_file);
            }
        }

        $file_name = $file_base . $file_ext;
        $target_path = $upload_dir . $file_name;

        // If a file with the same name already exists, append (1), (2), etc. to prevent overwriting
        $counter = 1;
        while (file_exists($target_path)) {
            $file_name = $file_base . " ($counter)" . $file_ext;
            $target_path = $upload_dir . $file_name;
            $counter++;
        }

        $relative_path = 'uploads/submissions/' . $file_name;

        if (move_uploaded_file($_FILES['submission_file']['tmp_name'], $target_path)) {
            $submission_file = $relative_path;
        } else {
            $_SESSION['activity_upload_error'] = 'Failed to save the uploaded file. Please try again.';
            header('Location: ' . $returnUrl . '&error=1');
            exit();
        }
    }

    if ($submission) {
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
        if ($submission_file !== '') {
            @unlink(__DIR__ . '/../' . $submission_file);
        }
        header("Location: " . BASE_URL . "handlers/submit_activity.php?activity_id=" . $activity_id . "&error=1");
    }
    exit();
}

header("Location: " . BASE_URL . "pages/student/course_view.php");
exit();
