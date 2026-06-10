<?php
session_start();
include __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

// Create tables if they don't exist
$check_tables = $conn->query("SHOW TABLES LIKE 'lecture_feedback'");
if ($check_tables->num_rows === 0) {
    $sql = "CREATE TABLE lecture_feedback (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        lecture_id INT NOT NULL,
        course_id INT NOT NULL,
        rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
        comment TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY unique_feedback (student_id, lecture_id),
        FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (lecture_id) REFERENCES lectures(id) ON DELETE CASCADE,
        FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
        INDEX idx_lecture (lecture_id),
        INDEX idx_student (student_id),
        INDEX idx_course (course_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    if (!$conn->query($sql)) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Table creation error: ' . $conn->error]);
        exit();
    }
}

$check_tables = $conn->query("SHOW TABLES LIKE 'activity_feedback'");
if ($check_tables->num_rows === 0) {
    $sql = "CREATE TABLE activity_feedback (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        activity_id INT NOT NULL,
        course_id INT NOT NULL,
        rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
        comment TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY unique_feedback (student_id, activity_id),
        FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (activity_id) REFERENCES activities(id) ON DELETE CASCADE,
        FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
        INDEX idx_activity (activity_id),
        INDEX idx_student (student_id),
        INDEX idx_course (course_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    if (!$conn->query($sql)) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Table creation error: ' . $conn->error]);
        exit();
    }
}

$student_id = $_SESSION['user_id'];
$lecture_id = isset($_POST['lecture_id']) && $_POST['lecture_id'] !== '' ? intval($_POST['lecture_id']) : null;
$activity_id = isset($_POST['activity_id']) && $_POST['activity_id'] !== '' ? intval($_POST['activity_id']) : null;
$course_id = isset($_POST['course_id']) ? intval($_POST['course_id']) : null;
$rating = isset($_POST['rating']) ? intval($_POST['rating']) : null;
$comment = isset($_POST['comment']) ? trim($_POST['comment']) : '';

// Validate inputs
if (!$course_id || !$rating || $rating < 1 || $rating > 5) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid rating or course']);
    exit();
}

// Check enrollment
$stmt = $conn->prepare("SELECT id FROM enrollments WHERE student_id = ? AND course_id = ?");
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error (check enrollment): ' . $conn->error]);
    exit();
}

$stmt->bind_param("ii", $student_id, $course_id);
$stmt->execute();
if ($stmt->get_result()->num_rows === 0) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Not enrolled in this course']);
    exit();
}
$stmt->close();

// Handle lecture feedback
if ($lecture_id) {
    // Verify lecture exists and belongs to the course
    $stmt = $conn->prepare("SELECT id FROM lectures WHERE id = ? AND course_id = ?");
    if (!$stmt) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error (verify lecture): ' . $conn->error]);
        exit();
    }
    
    $stmt->bind_param("ii", $lecture_id, $course_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Lecture not found']);
        exit();
    }
    $stmt->close();

    // Check if already rated
    $chk = $conn->prepare("SELECT id FROM lecture_feedback WHERE student_id=? AND lecture_id=?");
    $chk->bind_param("ii", $student_id, $lecture_id); $chk->execute();
    if ($chk->get_result()->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'You have already rated this lecture.', 'already_rated' => true]);
        exit();
    }
    $chk->close();

    // Insert new feedback
    $stmt = $conn->prepare("INSERT INTO lecture_feedback (student_id, lecture_id, course_id, rating, comment) VALUES (?, ?, ?, ?, ?)");
    if (!$stmt) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
        exit();
    }
    $stmt->bind_param("iiiis", $student_id, $lecture_id, $course_id, $rating, $comment);
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Feedback submitted successfully']);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error submitting feedback: ' . $stmt->error]);
    }
    $stmt->close();
}
// Handle activity feedback
elseif ($activity_id) {
    // Verify activity exists and belongs to the course
    $stmt = $conn->prepare("SELECT id FROM activities WHERE id = ? AND course_id = ?");
    if (!$stmt) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error (verify activity): ' . $conn->error]);
        exit();
    }
    
    $stmt->bind_param("ii", $activity_id, $course_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Activity not found']);
        exit();
    }
    $stmt->close();

    // Check if already rated
    $chk = $conn->prepare("SELECT id FROM activity_feedback WHERE student_id=? AND activity_id=?");
    $chk->bind_param("ii", $student_id, $activity_id); $chk->execute();
    if ($chk->get_result()->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'You have already rated this activity.', 'already_rated' => true]);
        exit();
    }
    $chk->close();

    // Insert new feedback
    $stmt = $conn->prepare("INSERT INTO activity_feedback (student_id, activity_id, course_id, rating, comment) VALUES (?, ?, ?, ?, ?)");
    if (!$stmt) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
        exit();
    }
    $stmt->bind_param("iiiis", $student_id, $activity_id, $course_id, $rating, $comment);
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Feedback submitted successfully']);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error submitting feedback: ' . $stmt->error]);
    }
    $stmt->close();
} else {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Either lecture_id or activity_id is required']);
}
?>

