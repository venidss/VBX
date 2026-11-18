<?php
session_start();
include __DIR__ . '/../../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit();
}

$name = trim($_POST['name'] ?? '');
if (empty($name)) {
    echo json_encode(['success' => false, 'message' => 'Section name is required.']);
    exit();
}

$conn->begin_transaction();
try {
    // Clear grade_section for any students in this section
    $st = $conn->prepare("UPDATE users SET grade_section = NULL WHERE SUBSTRING_INDEX(grade_section, ' - ', -1) = ? AND role = 'student'");
    $st->bind_param("s", $name);
    $st->execute();

    // Delete from sections table
    $st2 = $conn->prepare("DELETE FROM sections WHERE name = ?");
    $st2->bind_param("s", $name);
    $st2->execute();

    $conn->commit();
    echo json_encode(['success' => true, 'message' => "Section \"$name\" has been deleted. Students have been unassigned."]);
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => 'Failed to delete section: ' . $e->getMessage()]);
}
exit();
