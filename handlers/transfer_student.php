<?php
session_start();
include __DIR__ . '/../config/db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit();
}

$teacher_id = $_SESSION['user_id'];
$student_id = intval($_POST['student_id'] ?? 0);
$from_course_id = intval($_POST['from_course_id'] ?? 0);
$to_course_id = intval($_POST['to_course_id'] ?? 0);

if (!$student_id || !$from_course_id || !$to_course_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters.']);
    exit();
}

if ($from_course_id === $to_course_id) {
    echo json_encode(['success' => false, 'message' => 'Source and destination courses must be different.']);
    exit();
}

// Verify teacher owns both courses
$stmt = $conn->prepare("SELECT id FROM courses WHERE id IN (?, ?) AND teacher_id = ?");
$stmt->bind_param("iii", $from_course_id, $to_course_id, $teacher_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows < 2) {
    echo json_encode(['success' => false, 'message' => 'Access denied or invalid courses.']);
    exit();
}
$stmt->close();

// Check if student is enrolled in target course
$stmt = $conn->prepare("SELECT id FROM enrollments WHERE student_id = ? AND course_id = ?");
$stmt->bind_param("ii", $student_id, $to_course_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'Student is already enrolled in the destination course.']);
    exit();
}
$stmt->close();

// Update enrollment
$stmt = $conn->prepare("UPDATE enrollments SET course_id = ? WHERE student_id = ? AND course_id = ?");
$stmt->bind_param("iii", $to_course_id, $student_id, $from_course_id);
if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Student successfully transferred.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to transfer student: ' . $stmt->error]);
}
$stmt->close();
$conn->close();
