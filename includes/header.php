<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
$role = $_SESSION['role'];
?>
<!DOCTYPE html>
<html>
<head>
    <title><?= $pageTitle ?? 'VB EXPLORER' ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Google+Sans:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body { 
            font-family: 'Google Sans', Roboto, Arial, sans-serif;
            background: #f5f5f5;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .main-nav {
            background: #ffffff;
            padding: 0 24px;
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
            box-shadow: 0 2px 4px rgba(0,0,0,0.08);
            border-bottom: 1px solid #e0e0e0;
        }

        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            height: 64px;
        }

        .logo {
            color: #1a73e8;
            text-decoration: none;
            font-size: 20px;
            font-weight: 500;
        }

        .nav-links {
            display: flex;
            gap: 24px;
            align-items: center;
        }

        .nav-links a {
            color: #1f2937;
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 4px;
            transition: color 0.2s, background 0.2s;
        }

        .nav-links a:hover {
            color: #1a73e8;
            background: rgba(26,115,232,0.08);
        }

        .user-info {
            color: #1f2937;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .avatar {
            width: 32px;
            height: 32px;
            background: rgba(26,115,232,0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 500;
            color: #1a73e8;
        }

        .content-wrapper {
            max-width: 1200px;
            margin: 84px auto 20px;
            padding: 0 24px;
            flex: 1;
        }

        .page-header {
            margin-bottom: 24px;
        }

        .page-title {
            font-size: 24px;
            color: #202124;
            margin-bottom: 8px;
        }

        @media (max-width: 768px) {
            .nav-links {
                display: none;
            }
            
            .nav-container {
                justify-content: space-between;
            }
        }
    </style>
</head>
<body>
    <nav class="main-nav">
        <div class="nav-container">
            <a href="<?= $role ?>_dashboard.php" class="logo">VB EXPLORER</a>
            <div class="nav-links">
                <?php if ($role === 'student'): ?>
                    <a href="student_dashboard.php">My Courses</a>
                <?php elseif ($role === 'teacher'): ?>
                    <a href="teacher_dashboard.php">My Courses</a>
                <?php elseif ($role === 'admin'): ?>
                    <a href="admin_dashboard.php">Dashboard</a>
                <?php endif; ?>
            </div>
            <div class="user-info">
                <div class="avatar">
                    <?= strtoupper(substr($_SESSION['role'], 0, 1)) ?>
                </div>
                <a href="logout.php" style="color: #1a73e8; text-decoration: none;">Logout</a>
            </div>
        </div>
    </nav>
    
    <div class="content-wrapper">
