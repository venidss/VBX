<?php
session_start();
include 'db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$id = $_POST['id'];
$username = $_POST['username'];
$fullname = $_POST['fullname'];
$password = $_POST['password'];

// Get role
$stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$roleResult = $stmt->get_result()->fetch_assoc();
$role = $roleResult['role'];

// Determine fields to update
if ($role === 'student') {
    $student_number = $_POST['student_number'];
    $grade_section = $_POST['grade_section'];

    if (!empty($password)) {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET username=?, fullname=?, password=?, student_number=?, grade_section=? WHERE id=?");
        $stmt->bind_param("sssssi", $username, $fullname, $hashed, $student_number, $grade_section, $id);
    } else {
        $stmt = $conn->prepare("UPDATE users SET username=?, fullname=?, student_number=?, grade_section=? WHERE id=?");
        $stmt->bind_param("ssssi", $username, $fullname, $student_number, $grade_section, $id);
    }
} else {
    if (!empty($password)) {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET username=?, fullname=?, password=? WHERE id=?");
        $stmt->bind_param("sssi", $username, $fullname, $hashed, $id);
    } else {
        $stmt = $conn->prepare("UPDATE users SET username=?, fullname=? WHERE id=?");
        $stmt->bind_param("ssi", $username, $fullname, $id);
    }
}

if ($stmt->execute()) {
    header("Location: admin_dashboard.php");
    exit();
} else {
    echo "Error updating user: " . $stmt->error;
}
?>
