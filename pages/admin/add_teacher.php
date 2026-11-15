<?php
session_start();
include __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: " . BASE_URL . "pages/auth/login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $fullname = $_POST['fullname'];
    $username = $_POST['username'];
    $password = $_POST['password'];

    if (strlen($password) < 8 || !preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        die("Password must be at least 8 characters long and contain uppercase, lowercase, and a number.");
    }

    // Check if username exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        echo "Username already taken.";
        exit();
    }

    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $conn->prepare("INSERT INTO users (username, password, role, fullname)
                            VALUES (?, ?, 'teacher', ?)");
    $stmt->bind_param("sss", $username, $hashed_password, $fullname);

    if ($stmt->execute()) {
        header("Location: " . BASE_URL . "pages/admin/dashboard.php");
        exit();
    } else {
        echo "Error: " . $stmt->error;
    }
}
?>