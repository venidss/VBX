<?php
session_start();
if (!isset($_SESSION['role'])) {
    header("Location: pages/auth/login.php");
    exit();
}

$role = $_SESSION['role'];

switch ($role) {
    case 'admin':
        header("Location: pages/admin/dashboard.php");
        break;
    case 'teacher':
        header("Location: pages/teacher/dashboard.php");
        break;
    case 'student':
        header("Location: pages/student/dashboard.php");
        break;
    default:
        header("Location: pages/auth/login.php");
        break;
}
exit();

