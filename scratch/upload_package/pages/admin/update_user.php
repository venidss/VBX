<?php
ob_start(); // buffer any stray output so JSON responses are never corrupted
session_start();
include __DIR__ . '/../../config/db.php';

$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

// Always return JSON for AJAX calls — set header early so any PHP notice
// doesn't break JSON parsing in the browser.
if ($isAjax) {
    ob_clean(); // discard any output from includes before we write JSON
    header('Content-Type: application/json');
}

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
// Email is now updated via update_email.php — never processed here.

if (!$id || !$username || !$fullname) {
    if ($isAjax) {
        echo json_encode(['success' => false, 'message' => 'Required fields missing']);
        exit();
    }
    header("Location: " . BASE_URL . "pages/admin/dashboard.php");
    exit();
}

// Check if username is already taken by another user
$checkUser = $conn->prepare("SELECT id FROM users WHERE LOWER(username) = LOWER(?) AND id <> ? LIMIT 1");
$checkUser->bind_param("si", $username, $id);
$checkUser->execute();
if ($checkUser->get_result()->fetch_assoc()) {
    $checkUser->close();
    if ($isAjax) {
        echo json_encode(['success' => false, 'message' => 'That username is already taken by another account.']);
        exit();
    }
    $_SESSION['teacher_msg'] = 'That username is already taken by another account.';
    $_SESSION['teacher_type'] = 'error';
    $_SESSION['message'] = 'Error: That username is already taken.';
    header("Location: " . ($_SERVER['HTTP_REFERER'] ?? (BASE_URL . 'pages/admin/dashboard.php')));
    exit();
}
$checkUser->close();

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

// Get role only (email is now updated via update_email.php)
$stmt = $conn->prepare("SELECT role FROM users WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$role = $row['role'] ?? '';

if ($role === 'student') {
    $student_number = trim($_POST['student_number'] ?? '');
    if (!preg_match('/^\d{12}$/', $student_number)) {
        $error = 'LRN must contain exactly 12 numbers.';
        if ($isAjax) {
            echo json_encode(['success' => false, 'message' => $error]);
            exit();
        }
        $_SESSION['message'] = 'Error: ' . $error;
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? (BASE_URL . 'pages/admin/dashboard.php')));
        exit();
    }
    $grade_level = trim($_POST['grade_level'] ?? '');
    $section_name = trim($_POST['grade_section'] ?? '');
    if (!in_array($grade_level, ['7', '8', '9', '10'], true) || $section_name === '') {
        $error = 'Please select a grade level and section.';
        if ($isAjax) {
            echo json_encode(['success' => false, 'message' => $error]);
            exit();
        }
        $_SESSION['admin_msg'] = $error;
        $_SESSION['admin_msg_type'] = 'error';
        $_SESSION['message'] = 'Error: ' . $error;
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? (BASE_URL . 'pages/admin/dashboard.php')));
        exit();
    }
    $grade_section = 'Grade ' . $grade_level . ' - ' . $section_name;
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
    $_SESSION['message'] = 'User updated successfully';
} else {
    if ($isAjax) {
        echo json_encode(['success' => false, 'message' => 'DB error: ' . $stmt->error]);
        exit();
    }
    $_SESSION['teacher_msg'] = 'Error: ' . $stmt->error;
    $_SESSION['teacher_type'] = 'error';
    $_SESSION['message'] = 'Error: ' . $stmt->error;
}

// Redirect back to referrer or dashboard
$ref = $_SERVER['HTTP_REFERER'] ?? (BASE_URL . 'pages/admin/dashboard.php');
header("Location: $ref");
exit();
