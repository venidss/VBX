<?php
session_start();
include __DIR__ . '/../config/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: " . BASE_URL . "pages/auth/login.php");
    exit();
}

$fullname = trim($_POST['fullname'] ?? '');
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if (empty($fullname) || empty($username) || empty($password)) {
    $_SESSION['teacher_msg'] = "All fields are required.";
    $_SESSION['teacher_type'] = "error";
    header("Location: " . BASE_URL . "pages/admin/dashboard.php");
    exit();
}

if (strlen($password) < 8 || !preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/[0-9]/', $password)) {
    $_SESSION['teacher_msg'] = "Password must be at least 8 characters long and contain uppercase, lowercase, and a number.";
    $_SESSION['teacher_type'] = "error";
    header("Location: " . BASE_URL . "pages/admin/create_teacher.php");
    exit();
}

// Check duplicate username
$stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0) {
    $_SESSION['teacher_msg'] = "Username already exists. Choose another.";
    $_SESSION['teacher_type'] = "error";
    header("Location: " . BASE_URL . "pages/admin/create_teacher.php");
    exit();
}

$hashed = password_hash($password, PASSWORD_DEFAULT);
$stmt = $conn->prepare("INSERT INTO users (username, password, role, fullname) VALUES (?, ?, 'teacher', ?)");
$stmt->bind_param("sss", $username, $hashed, $fullname);

if ($stmt->execute()) {
    $_SESSION['teacher_msg'] = "Teacher account created successfully!";
    $_SESSION['teacher_type'] = "success";
} else {
    $_SESSION['teacher_msg'] = "Error creating teacher: " . $stmt->error;
    $_SESSION['teacher_type'] = "error";
}

header("Location: " . BASE_URL . "pages/admin/create_teacher.php");
exit();
