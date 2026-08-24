<?php
session_start();
if (!isset($_SESSION['role'])) {
    header("Location: /capstone/pages/auth/login.php");
    exit();
}

$role = $_SESSION['role'];

switch ($role) {
    case 'admin':
        header("Location: /capstone/pages/admin/dashboard.php");
        break;
    case 'teacher':
        header("Location: /capstone/pages/teacher/dashboard.php");
        break;
    case 'student':
        header("Location: /capstone/pages/student/dashboard.php");
        break;
    default:
        header("Location: /capstone/pages/auth/login.php");
        break;
}
exit();
