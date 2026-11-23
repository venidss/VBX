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
$stmt = $conn->prepare("SELECT role, email FROM users WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$role = $row['role'] ?? '';
$email = trim($_POST['email'] ?? ($row['email'] ?? ''));

if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $error = 'Please enter a valid email address.';
} elseif ($email !== '') {
    $emailCheck = $conn->prepare('SELECT id FROM users WHERE LOWER(email) = LOWER(?) AND id <> ? LIMIT 1');
    $emailCheck->bind_param('si', $email, $id);
    $emailCheck->execute();
    $error = $emailCheck->get_result()->fetch_assoc() ? 'That email address is already used by another account.' : '';
    $emailCheck->close();
} else {
    $error = '';
}
if ($error !== '') {
    if ($isAjax) {
        echo json_encode(['success' => false, 'message' => $error]);
        exit();
    }
    $_SESSION['message'] = 'Error: ' . $error;
    header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? (BASE_URL . 'pages/admin/dashboard.php')));
    exit();
}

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
        $stmt = $conn->prepare("UPDATE users SET username=?,fullname=?,email=?,password=?,student_number=?,grade_section=? WHERE id=?");
        $stmt->bind_param("ssssssi", $username, $fullname, $email, $hashed, $student_number, $grade_section, $id);
    } else {
        $stmt = $conn->prepare("UPDATE users SET username=?,fullname=?,email=?,student_number=?,grade_section=? WHERE id=?");
        $stmt->bind_param("sssssi", $username, $fullname, $email, $student_number, $grade_section, $id);
    }
} else {
    if (!empty($password)) {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET username=?,fullname=?,email=?,password=? WHERE id=?");
        $stmt->bind_param("ssssi", $username, $fullname, $email, $hashed, $id);
    } else {
        $stmt = $conn->prepare("UPDATE users SET username=?,fullname=?,email=? WHERE id=?");
        $stmt->bind_param("sssi", $username, $fullname, $email, $id);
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
