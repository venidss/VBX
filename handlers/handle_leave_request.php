<?php
session_start();
include __DIR__ . '/../config/db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit();
}

$teacher_id = $_SESSION['user_id'];
$request_id = isset($_POST['request_id']) && is_numeric($_POST['request_id']) ? (int) $_POST['request_id'] : -1;
$action = $_POST['action'] ?? ''; // 'approve' or 'reject'
$note = trim($_POST['note'] ?? '');

if ($request_id < 0 || !in_array($action, ['approve', 'reject'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit();
}

// Fetch the leave request and verify teacher owns the course
$stmt = $conn->prepare("
    SELECT lr.*, c.teacher_id 
    FROM leave_requests lr
    JOIN courses c ON c.id = lr.course_id
    WHERE lr.id = ? AND lr.status = 'pending'
");
$stmt->bind_param("i", $request_id);
$stmt->execute();
$req = $stmt->get_result()->fetch_assoc();

if (!$req) {
    echo json_encode(['success' => false, 'message' => 'Request not found or already handled.']);
    exit();
}
if ($req['teacher_id'] != $teacher_id) {
    echo json_encode(['success' => false, 'message' => 'Access denied.']);
    exit();
}

$status = ($action === 'approve') ? 'approved' : 'rejected';

// Update status
$upd = $conn->prepare("UPDATE leave_requests SET status=?, teacher_note=?, reviewed_at=NOW() WHERE id=?");
$upd->bind_param("ssi", $status, $note, $request_id);
$upd->execute();

// If approved, remove from enrollments
if ($action === 'approve') {
    $del = $conn->prepare("DELETE FROM enrollments WHERE student_id=? AND course_id=?");
    $del->bind_param("ii", $req['student_id'], $req['course_id']);
    $del->execute();
    echo json_encode(['success' => true, 'message' => 'Student has been unenrolled.']);
} else {
    echo json_encode(['success' => true, 'message' => 'Leave request rejected.']);
}
