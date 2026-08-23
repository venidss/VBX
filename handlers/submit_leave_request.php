<?php
session_start();
include __DIR__ . '/../config/db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit();
}

$student_id = $_SESSION['user_id'];
$course_id = intval($_POST['course_id'] ?? 0);
$reason = trim($_POST['reason'] ?? '');

if (!$course_id || empty($reason)) {
    echo json_encode(['success' => false, 'message' => 'Course and reason are required.']);
    exit();
}

// Check enrolled
$chk = $conn->prepare("SELECT id FROM enrollments WHERE student_id=? AND course_id=?");
$chk->bind_param("ii", $student_id, $course_id);
$chk->execute();
if ($chk->get_result()->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'You are not enrolled in this course.']);
    exit();
}

// Check no pending request
$chk2 = $conn->prepare("SELECT id FROM leave_requests WHERE student_id=? AND course_id=? AND status='pending'");
$chk2->bind_param("ii", $student_id, $course_id);
$chk2->execute();
if ($chk2->get_result()->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'A leave request is already pending for this course.']);
    exit();
}

// Insert leave request
$ins = $conn->prepare("INSERT INTO leave_requests (student_id, course_id, reason) VALUES (?, ?, ?)");
$ins->bind_param("iis", $student_id, $course_id, $reason);
if ($ins->execute()) {
    echo json_encode(['success' => true, 'message' => 'Leave request submitted. Awaiting teacher approval.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to submit request.']);
}
