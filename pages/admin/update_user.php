<?php
session_start();
include __DIR__ . '/../../config/db.php';

$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    if ($isAjax) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit();
    }
    header("Location: " . BASE_URL . "pages/auth/login.php");
    exit();
}

$id = intval($_POST['id'] ?? 0);
$username = trim($_POST['username'] ?? '');
$fullname = trim($_POST['fullname'] ?? '');
$password = $_POST['password'] ?? '';

if (!$id || !$username || !$fullname) {
    if ($isAjax) {
        echo json_encode(['success' => false, 'message' => 'Required fields missing']);
        exit();
    }
    header("Location: " . BASE_URL . "pages/admin/dashboard.php");
    exit();
}

if (!empty($password)) {
    if (strlen($password) < 8 || !preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        if ($isAjax) {
            echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters long and contain uppercase, lowercase, and a number']);
            exit();
        }
        $_SESSION['admin_msg'] = 'Password must be at least 8 characters long and contain uppercase, lowercase, and a number';
        $_SESSION['admin_msg_type'] = 'error';
        header("Location: " . BASE_URL . "pages/admin/dashboard.php");
        exit();
    }
}

// Get role
$stmt = $conn->prepare("SELECT role FROM users WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$role = $row['role'] ?? '';

if ($role === 'student') {
    $student_number = trim($_POST['student_number'] ?? '');
    $grade_section = trim($_POST['grade_section'] ?? '');
    if (!empty($password)) {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET username=?,fullname=?,password=?,student_number=?,grade_section=? WHERE id=?");
        $stmt->bind_param("sssssi", $username, $fullname, $hashed, $student_number, $grade_section, $id);
    } else {
        $stmt = $conn->prepare("UPDATE users SET username=?,fullname=?,student_number=?,grade_section=? WHERE id=?");
        $stmt->bind_param("ssssi", $username, $fullname, $student_number, $grade_section, $id);
    }
} else {
    if (!empty($password)) {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET username=?,fullname=?,password=? WHERE id=?");
        $stmt->bind_param("sssi", $username, $fullname, $hashed, $id);
    } else {
        $stmt = $conn->prepare("UPDATE users SET username=?,fullname=? WHERE id=?");
        $stmt->bind_param("ssi", $username, $fullname, $id);
    }
}

if ($stmt->execute()) {
    if ($isAjax) {
        echo json_encode(['success' => true, 'message' => 'User updated successfully']);
        exit();
    }
    $_SESSION['teacher_msg'] = 'User updated successfully';
    $_SESSION['teacher_type'] = 'success';
} else {
    if ($isAjax) {
        echo json_encode(['success' => false, 'message' => 'DB error: ' . $stmt->error]);
        exit();
    }
    $_SESSION['teacher_msg'] = 'Error: ' . $stmt->error;
    $_SESSION['teacher_type'] = 'error';
}

// Redirect back to referrer or dashboard
$ref = $_SERVER['HTTP_REFERER'] ?? (BASE_URL . 'pages/admin/dashboard.php');
header("Location: $ref");
exit();
