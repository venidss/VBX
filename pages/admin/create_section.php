<?php
session_start();
include __DIR__ . '/../../config/db.php';

// Upgrade existing local databases on first use of section management.
$gradeColumn = $conn->query("SHOW COLUMNS FROM sections LIKE 'grade_level'");
if ($gradeColumn && $gradeColumn->num_rows === 0) {
    $conn->query("ALTER TABLE sections ADD COLUMN grade_level VARCHAR(20) NOT NULL DEFAULT 'Grade 7' AFTER name");
}

header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST['name'] ?? '');
    $grade_level = trim($_POST['grade_level'] ?? '');
    $valid_grades = ['Grade 7', 'Grade 8', 'Grade 9', 'Grade 10'];
    if ($name === '' || !in_array($grade_level, $valid_grades, true)) {
        echo json_encode(['success' => false, 'message' => 'Enter a section name and select a valid grade level.']);
        exit();
    }

    // Check if section already exists
    $stmt = $conn->prepare("SELECT id FROM sections WHERE name = ? AND grade_level = ?");
    $stmt->bind_param("ss", $name, $grade_level);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Section already exists.']);
        $stmt->close();
        exit();
    }
    $stmt->close();

    $stmt = $conn->prepare("INSERT INTO sections (name, grade_level) VALUES (?, ?)");
    $stmt->bind_param("ss", $name, $grade_level);
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Section created successfully!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to create section: ' . $stmt->error]);
    }
    $stmt->close();
    $conn->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}
