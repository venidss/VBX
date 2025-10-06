<?php
session_start();
if (!isset($_SESSION['role'])) {
    header("Location: login.php");
    exit();
}

$role = $_SESSION['role'];

switch ($role) {
    case 'admin':
        header("Location: admin_dashboard.php");
        break;
    case 'teacher':
        header("Location: teacher_dashboard.php");
        break;
    case 'student':
        header("Location: student_dashboard.php");
        break;
    default:
        echo "Unknown role.";
        break;
}
exit();
