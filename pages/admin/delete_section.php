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

$sessionToken = $_SESSION['admin_csrf_token'] ?? '';
$requestToken = $_POST['csrf_token'] ?? '';
if ($sessionToken === '' || !hash_equals($sessionToken, $requestToken)) {
    echo json_encode(['success' => false, 'message' => 'Your session expired. Refresh the page and try again.']);
    exit();
}

$name = trim($_POST['name'] ?? '');
if ($name === '') {
    echo json_encode(['success' => false, 'message' => 'Section name is required.']);
    exit();
}

$find = $conn->prepare("SELECT id FROM sections WHERE name = ? LIMIT 1");
$find->bind_param("s", $name);
$find->execute();
$section = $find->get_result()->fetch_assoc();
$find->close();
if (!$section) {
    echo json_encode(['success' => false, 'message' => 'Section not found.']);
    exit();
}
$section_id = (int) $section['id'];

$conn->begin_transaction();
try {
    // Clear grade_section for any students in this section
    $st = $conn->prepare("UPDATE users SET grade_section = NULL WHERE SUBSTRING_INDEX(grade_section, ' - ', -1) = ? AND role = 'student'");
    $st->bind_param("s", $name);
    if (!$st->execute()) throw new RuntimeException($st->error);

    // Keep course content intact while removing its link to the deleted section.
    $courseStmt = $conn->prepare("UPDATE courses SET section_id = NULL WHERE section_id = ?");
    $courseStmt->bind_param("i", $section_id);
    if (!$courseStmt->execute()) throw new RuntimeException($courseStmt->error);

    // Delete from sections table
    $st2 = $conn->prepare("DELETE FROM sections WHERE id = ?");
    $st2->bind_param("i", $section_id);
    if (!$st2->execute()) throw new RuntimeException($st2->error);

    $conn->commit();
    echo json_encode(['success' => true, 'message' => "Section \"$name\" has been removed. Students are unassigned, and its courses remain without a section."]);
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => 'Failed to delete section: ' . $e->getMessage()]);
}
exit();
