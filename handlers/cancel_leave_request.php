<?php
session_start();
include __DIR__ . '/../config/db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit();
}

$student_id = $_SESSION['user_id'];
$request_id = isset($_POST['request_id']) && is_numeric($_POST['request_id']) ? (int) $_POST['request_id'] : 0;
$course_id = isset($_POST['course_id']) && is_numeric($_POST['course_id']) ? (int) $_POST['course_id'] : 0;

if (!$request_id && !$course_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid request parameters.']);
    exit();
}

if ($request_id > 0) {
    $stmt = $conn->prepare("DELETE FROM leave_requests WHERE id=? AND student_id=? AND status='pending'");
    $stmt->bind_param("ii", $request_id, $student_id);
} else {
    $stmt = $conn->prepare("DELETE FROM leave_requests WHERE course_id=? AND student_id=? AND status='pending'");
    $stmt->bind_param("ii", $course_id, $student_id);
}

if ($stmt->execute() && $stmt->affected_rows > 0) {
    echo json_encode(['success' => true, 'message' => 'Leave request cancelled successfully.']);
} else {
    echo json_encode(['success' => false, 'message' => 'No pending leave request found to cancel.']);
}
