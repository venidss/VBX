<?php
session_start();
include __DIR__ . '/../../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name        = trim($_POST['name'] ?? '');
    $grade_level = trim($_POST['grade_level'] ?? '');

    if (empty($name)) {
        echo json_encode(['success' => false, 'message' => 'Section name cannot be empty.']);
        exit();
    }
    if (empty($grade_level)) {
        echo json_encode(['success' => false, 'message' => 'Grade level cannot be empty.']);
        exit();
    }

    // Add grade_level column if it doesn't exist yet (safe migration)
    $conn->query("ALTER TABLE sections ADD COLUMN IF NOT EXISTS grade_level varchar(20) DEFAULT NULL");

    // Check if section already exists
    $stmt = $conn->prepare("SELECT id FROM sections WHERE name = ?");
    $stmt->bind_param("s", $name);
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
