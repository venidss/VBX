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

$old_name = trim($_POST['old_name'] ?? '');
$new_name = trim($_POST['new_name'] ?? '');

if (empty($old_name) || empty($new_name)) {
    echo json_encode(['success' => false, 'message' => 'Section name cannot be empty.']);
    exit();
}

if ($old_name === $new_name) {
    echo json_encode(['success' => false, 'message' => 'New name is the same as the current name.']);
    exit();
}

// Check if new name already exists
$stmt = $conn->prepare("SELECT id FROM sections WHERE name = ?");
$stmt->bind_param("s", $new_name);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'A section with that name already exists.']);
    $stmt->close();
    exit();
}
$stmt->close();

$conn->begin_transaction();
try {
    // Rename in sections table
    $st = $conn->prepare("UPDATE sections SET name = ? WHERE name = ?");
    $st->bind_param("ss", $new_name, $old_name);
    $st->execute();

    // Update students' grade_section
    $st2 = $conn->prepare("UPDATE users SET grade_section = CASE WHEN grade_section LIKE 'Grade 11 - %' THEN CONCAT('Grade 11 - ', ?) WHEN grade_section LIKE 'Grade 12 - %' THEN CONCAT('Grade 12 - ', ?) ELSE ? END WHERE SUBSTRING_INDEX(grade_section, ' - ', -1) = ? AND role = 'student'");
    $st2->bind_param("ssss", $new_name, $new_name, $new_name, $old_name);
    $st2->execute();

    $conn->commit();
    echo json_encode(['success' => true, 'message' => "Section renamed to \"$new_name\" successfully."]);
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => 'Failed to rename section: ' . $e->getMessage()]);
}
exit();
