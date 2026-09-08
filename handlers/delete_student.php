<?php
session_start();
include __DIR__ . '/../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit();
}

$student_id = intval($_POST['student_id'] ?? 0);
if (!$student_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid student ID.']);
    exit();
}

// Fetch user by ID (no role restriction — handles edge-case roles)
$check = $conn->prepare("SELECT id, fullname FROM users WHERE id=?");
$check->bind_param("i", $student_id);
$check->execute();
$student = $check->get_result()->fetch_assoc();

// If record doesn't exist at all, treat as already deleted — reload cleanly
if (!$student) {
    echo json_encode(['success' => true, 'message' => 'Student has been removed.']);
    exit();
}

// Delete related data in correct FK-safe order
$delQueries = [
    "DELETE FROM quiz_attempts      WHERE student_id = ?",
    "DELETE FROM activity_submissions WHERE student_id = ?",
    "DELETE FROM leave_requests      WHERE student_id = ?",
    "DELETE FROM enrollments         WHERE student_id = ?",
    "DELETE FROM users               WHERE id = ?",
];

foreach ($delQueries as $sql) {
    $st = $conn->prepare($sql);
    $st->bind_param("i", $student_id);
    if (!$st->execute()) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
        exit();
    }
}

$name = !empty($student['fullname']) ? htmlspecialchars($student['fullname']) : 'Student';
echo json_encode(['success' => true, 'message' => "$name has been deleted."]);
