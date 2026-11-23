<?php
session_start();
include __DIR__ . '/../config/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: " . BASE_URL . "pages/auth/login.php");
    exit();
}

$fullname = trim($_POST['fullname'] ?? '');
$username = trim($_POST['username'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if ($fullname === '' || $username === '' || $email === '' || $password === '') {
    $_SESSION['teacher_msg'] = "All fields are required.";
    $_SESSION['teacher_type'] = "error";
    header("Location: " . BASE_URL . "pages/admin/create_teacher.php");
    exit();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
    $_SESSION['teacher_msg'] = "Enter a valid email address (up to 100 characters).";
    $_SESSION['teacher_type'] = "error";
    header("Location: " . BASE_URL . "pages/admin/create_teacher.php");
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
$stmt->close();

// Email addresses must be unique for account recovery and notifications.
$emailStmt = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
$emailStmt->bind_param("s", $email);
$emailStmt->execute();
$emailStmt->store_result();
if ($emailStmt->num_rows > 0) {
    $emailStmt->close();
    $_SESSION['teacher_msg'] = "Email address is already in use. Please enter another.";
    $_SESSION['teacher_type'] = "error";
    header("Location: " . BASE_URL . "pages/admin/create_teacher.php");
    exit();
}
$emailStmt->close();

$hashed = password_hash($password, PASSWORD_DEFAULT);
$stmt = $conn->prepare("INSERT INTO users (username, password, role, fullname, email) VALUES (?, ?, 'teacher', ?, ?)");
$stmt->bind_param("ssss", $username, $hashed, $fullname, $email);

if ($stmt->execute()) {
    require_once __DIR__ . '/../lib/email_helper.php';
    $emailResult = send_teacher_credentials_email($email, $fullname, $username, $password);
    if ($emailResult === true) {
        $_SESSION['teacher_msg'] = "Teacher account created and credentials sent to {$email}.";
        $_SESSION['teacher_type'] = "success";
    } else {
        $_SESSION['teacher_msg'] = "Teacher account was created, but the email could not be sent. Please check email settings and edit the account to resend credentials.";
        $_SESSION['teacher_type'] = "error";
    }
} else {
    $_SESSION['teacher_msg'] = "Error creating teacher: " . $stmt->error;
    $_SESSION['teacher_type'] = "error";
}

header("Location: " . BASE_URL . "pages/admin/create_teacher.php");
exit();
