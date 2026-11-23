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

$section_id = (int) ($_POST['section_id'] ?? 0);
$old_name = trim($_POST['old_name'] ?? '');
$new_name = trim($_POST['new_name'] ?? '');
$grade_level = trim($_POST['grade_level'] ?? '');
$valid_grades = ['Grade 7', 'Grade 8', 'Grade 9', 'Grade 10', 'Grade 11', 'Grade 12'];

if ($section_id <= 0 || empty($new_name) || !in_array($grade_level, $valid_grades, true)) {
    echo json_encode(['success' => false, 'message' => 'Enter a section name and select a valid grade level.']);
    exit();
}

// Check if new name already exists
$stmt = $conn->prepare("SELECT id FROM sections WHERE name = ? AND grade_level = ? AND id <> ?");
$stmt->bind_param("ssi", $new_name, $grade_level, $section_id);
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
    // Update the section identity and the grade/name stored on its students.
    $st = $conn->prepare("UPDATE sections SET name = ?, grade_level = ? WHERE id = ?");
    $st->bind_param("ssi", $new_name, $grade_level, $section_id);
    $st->execute();

    // Update students' grade_section
    $st2 = $conn->prepare("UPDATE users SET grade_section = CONCAT(?, ' - ', ?) WHERE SUBSTRING_INDEX(grade_section, ' - ', -1) = ? AND role = 'student'");
    $st2->bind_param("sss", $grade_level, $new_name, $old_name);
    $st2->execute();

    $conn->commit();
    echo json_encode(['success' => true, 'message' => "Section renamed to \"$new_name\" successfully."]);
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => 'Failed to rename section: ' . $e->getMessage()]);
}
exit();
