<?php
session_start();
include __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: " . BASE_URL . "pages/auth/login.php");
    exit();
}

$teacher_id = (int) $_SESSION['user_id'];
$success_msg = '';
$error_msg = '';

// ── Update Last Login if null ──
$conn->query("UPDATE users SET last_login = NOW() WHERE id = $teacher_id AND (last_login IS NULL OR last_login < DATE_SUB(NOW(), INTERVAL 1 HOUR))");

// ── Handle Leave Request Action from Profile Page ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_leave_id'], $_POST['leave_status'])) {
    $leave_id = (int) $_POST['action_leave_id'];
    $status   = $_POST['leave_status'] === 'approved' ? 'approved' : 'rejected';

    // Verify leave request belongs to teacher's course/student
    $chk = $conn->prepare("SELECT lr.id FROM leave_requests lr JOIN courses c ON lr.course_id = c.id WHERE lr.id = ? AND c.teacher_id = ?");
    if ($chk) {
        $chk->bind_param("ii", $leave_id, $teacher_id);
        $chk->execute();
        if ($chk->get_result()->num_rows > 0) {
            $up = $conn->prepare("UPDATE leave_requests SET status = ? WHERE id = ?");
            $up->bind_param("si", $status, $leave_id);
            $up->execute();
            $up->close();
            $success_msg = "Leave request successfully " . ucfirst($status) . ".";
        }
        $chk->close();
    }
}

// ── Fetch teacher data ──
$u = $conn->prepare("SELECT id, username, fullname, email, password, profile_pic, department, office_hours, last_login, email_notifications, created_at FROM users WHERE id=?");
if ($u) {
    $u->bind_param("i", $teacher_id);
    $u->execute();
    $user = $u->get_result()->fetch_assoc();
    $u->close();
} else {
    $user = [];
}

// ── Handle Profile Updates ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['action_leave_id'])) {
    $fullname            = trim($_POST['fullname'] ?? ($user['fullname'] ?? ''));
    $email               = trim($_POST['email'] ?? ($user['email'] ?? ''));
    $department          = trim($_POST['department'] ?? ($user['department'] ?? ''));
    $office_hours        = trim($_POST['office_hours'] ?? ($user['office_hours'] ?? ''));
    $email_notifications = isset($_POST['email_notifications']) ? 1 : 0;

    $current_password  = $_POST['current_password'] ?? '';
    $new_password      = $_POST['new_password'] ?? '';
    $confirm_password  = $_POST['confirm_password'] ?? '';
    $remove_avatar     = isset($_POST['remove_avatar']) && $_POST['remove_avatar'] == '1';

    if (empty($fullname)) {
        $error_msg = "Full name cannot be empty.";
    } elseif (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_msg = "Please enter a valid email address.";
    } else {
        $update_password = false;
        $hashed = '';

        if (!empty($current_password) || !empty($new_password) || !empty($confirm_password)) {
            if (empty($current_password)) {
                $error_msg = "Please enter your current password to change password.";
            } elseif (empty($new_password)) {
                $error_msg = "Please enter a new password.";
            } elseif (empty($confirm_password)) {
                $error_msg = "Please confirm your new password.";
            } elseif (!password_verify($current_password, $user['password'] ?? '')) {
                $error_msg = "Current password is incorrect.";
            } elseif ($new_password !== $confirm_password) {
                $error_msg = "New passwords do not match.";
            } elseif (strlen($new_password) < 6) {
                $error_msg = "New password must be at least 6 characters long.";
            } else {
                $update_password = true;
                $hashed = password_hash($new_password, PASSWORD_BCRYPT);
            }
        }

        // Handle Avatar Upload
        $profile_pic_path = $user['profile_pic'] ?? null;
        if ($remove_avatar) {
            if (!empty($profile_pic_path) && file_exists(__DIR__ . '/../../' . $profile_pic_path)) {
                @unlink(__DIR__ . '/../../' . $profile_pic_path);
            }
            $profile_pic_path = null;
        }

        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $fileTmpPath   = $_FILES['avatar']['tmp_name'];
            $fileName      = $_FILES['avatar']['name'];
            $fileSize      = $_FILES['avatar']['size'];
            $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

            $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            if (!in_array($fileExtension, $allowedExtensions)) {
                $error_msg = "Invalid avatar image format. Allowed: JPG, PNG, WEBP, GIF.";
            } elseif ($fileSize > 5 * 1024 * 1024) {
                $error_msg = "Avatar image file size must be less than 5MB.";
            } else {
                $uploadDir = __DIR__ . '/../../uploads/avatars/';
                if (!file_exists($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                $newFileName = 'avatar_teacher_' . $teacher_id . '_' . time() . '.' . $fileExtension;
                $destPath    = $uploadDir . $newFileName;

                if (move_uploaded_file($fileTmpPath, $destPath)) {
                    if (!empty($user['profile_pic']) && file_exists(__DIR__ . '/../../' . $user['profile_pic'])) {
                        @unlink(__DIR__ . '/../../' . $user['profile_pic']);
                    }
                    $profile_pic_path = 'uploads/avatars/' . $newFileName;
                } else {
                    $error_msg = "Failed to upload profile photo.";
                }
            }
        }

        if (empty($error_msg)) {
            if ($update_password) {
                $stmt = $conn->prepare("UPDATE users SET fullname=?, email=?, department=?, office_hours=?, email_notifications=?, profile_pic=?, password=? WHERE id=?");
                $stmt->bind_param("ssssissi", $fullname, $email, $department, $office_hours, $email_notifications, $profile_pic_path, $hashed, $teacher_id);
            } else {
                $stmt = $conn->prepare("UPDATE users SET fullname=?, email=?, department=?, office_hours=?, email_notifications=?, profile_pic=? WHERE id=?");
                $stmt->bind_param("ssssisi", $fullname, $email, $department, $office_hours, $email_notifications, $profile_pic_path, $teacher_id);
            }

            if ($stmt->execute()) {
                $_SESSION['fullname'] = $fullname;
                $success_msg = "Profile and settings updated successfully!";
                $user['fullname']            = $fullname;
                $user['email']               = $email;
                $user['department']          = $department;
                $user['office_hours']        = $office_hours;
                $user['email_notifications'] = $email_notifications;
                $user['profile_pic']         = $profile_pic_path;
                if ($update_password) $user['password'] = $hashed;
            } else {
                $error_msg = "Error updating profile details in database.";
            }
            $stmt->close();
        }
    }
}

// ── Teacher KPI Statistics ──
$courses_count = 0;
$cs = $conn->prepare("SELECT COUNT(*) AS total FROM courses WHERE teacher_id=?");
if ($cs) {
    $cs->bind_param("i", $teacher_id);
    $cs->execute();
    $courses_count = $cs->get_result()->fetch_assoc()['total'] ?? 0;
    $cs->close();
}

$students_count = 0;
$ss = $conn->prepare("SELECT COUNT(DISTINCT e.student_id) AS total FROM enrollments e JOIN courses c ON e.course_id=c.id WHERE c.teacher_id=?");
if ($ss) {
    $ss->bind_param("i", $teacher_id);
    $ss->execute();
    $students_count = $ss->get_result()->fetch_assoc()['total'] ?? 0;
    $ss->close();
}

$activities_count = 0;
$as = $conn->prepare("SELECT COUNT(*) AS total FROM activities a JOIN courses c ON a.course_id=c.id WHERE c.teacher_id=?");
if ($as) {
    $as->bind_param("i", $teacher_id);
    $as->execute();
    $activities_count = $as->get_result()->fetch_assoc()['total'] ?? 0;
    $as->close();
}

$quizzes_count = 0;
$qs = $conn->prepare("SELECT COUNT(*) AS total FROM quizzes q JOIN courses c ON q.course_id=c.id WHERE c.teacher_id=?");
if ($qs) {
    $qs->bind_param("i", $teacher_id);
    $qs->execute();
    $quizzes_count = $qs->get_result()->fetch_assoc()['total'] ?? 0;
    $qs->close();
}

// Average Student Quiz Score across teacher's courses
$avg_quiz_score = 0;
$avg_stmt = $conn->prepare("SELECT AVG( (qa.score / NULLIF(qa.total_questions, 0)) * 100 ) AS avg_score FROM quiz_attempts qa JOIN quizzes q ON qa.quiz_id = q.id JOIN courses c ON q.course_id = c.id WHERE c.teacher_id = ?");
if ($avg_stmt) {
    $avg_stmt->bind_param("i", $teacher_id);
    $avg_stmt->execute();
    $avg_res = $avg_stmt->get_result()->fetch_assoc();
    $avg_quiz_score = round($avg_res['avg_score'] ?? 0, 1);
    $avg_stmt->close();
}

// ── Fetch Teacher's Courses with Enrolled Student Count ──
$my_courses = [];
$c_stmt = $conn->prepare("SELECT c.id, c.code, c.course_name, (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id) AS enrolled FROM courses c WHERE c.teacher_id = ? ORDER BY c.id DESC LIMIT 5");
if ($c_stmt) {
    $c_stmt->bind_param("i", $teacher_id);
    $c_stmt->execute();
    $c_res = $c_stmt->get_result();
    while ($row = $c_res->fetch_assoc()) {
        $my_courses[] = $row;
    }
    $c_stmt->close();
}

// ── Fetch Student Leave Requests for Teacher's Courses ──
$leave_requests = [];
$lr_stmt = $conn->prepare("
    SELECT lr.id, lr.reason, lr.status, lr.created_at, u.fullname AS student_name, c.course_name 
    FROM leave_requests lr 
    JOIN users u ON lr.student_id = u.id 
    JOIN courses c ON lr.course_id = c.id 
    WHERE c.teacher_id = ? 
    ORDER BY CASE WHEN lr.status = 'pending' THEN 1 ELSE 2 END, lr.id DESC LIMIT 4
");
if ($lr_stmt) {
    $lr_stmt->bind_param("i", $teacher_id);
    $lr_stmt->execute();
    $lr_res = $lr_stmt->get_result();
    while ($lr = $lr_res->fetch_assoc()) {
        $leave_requests[] = $lr;
    }
    $lr_stmt->close();
}

$teacher_name        = $user['fullname'] ?? 'Teacher';
$teacher_email       = $user['email'] ?? '';
$username            = $user['username'] ?? '';
$department          = $user['department'] ?? '';
$office_hours        = $user['office_hours'] ?? '';
$last_login          = $user['last_login'] ?? '';
$email_notifications = $user['email_notifications'] ?? 1;
$profile_pic         = $user['profile_pic'] ?? '';
$initials            = strtoupper(substr($teacher_name, 0, 1));
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile – VB Explorer</title>
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <style>
        .topbar {
            margin-bottom: 0.5rem !important;
            padding-bottom: 0 !important;
        }

        .topbar h1 {
            font-size: 1.35rem !important;
            margin-bottom: 0.1rem !important;
        }

        .topbar p {
            font-size: 0.8rem !important;
        }

        .content {
            padding: 0.75rem 1.5rem !important;
        }

        .profile-container {
            display: grid;
            grid-template-columns: 320px 1fr;
            gap: 1.25rem;
            align-items: start;
        }

        .form-card {
            background: #fff;
            border-radius: 14px;
            border: 1.5px solid #E6E9FF;
            box-shadow: 0 2px 10px rgba(106, 90, 224, .04);
            padding: 1.25rem 1.4rem;
            margin-bottom: 1.25rem;
        }

        .form-card h3 {
            font-size: 0.95rem;
            font-weight: 700;
            color: #14172B;
            margin-bottom: 0.85rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding-bottom: 0.45rem;
            border-bottom: 1px dashed #E6E9FF;
        }

        .form-card h3 i {
            color: #6A5AE0;
            background: #F3F0FF;
            width: 28px;
            height: 28px;
            border-radius: 7px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.85rem;
        }

        .form-group {
            margin-bottom: 0.75rem;
        }

        .form-group label {
            display: block;
            font-size: 0.78rem;
            font-weight: 600;
            color: #14172B;
            margin-bottom: 0.28rem;
        }

        .form-group input {
            width: 100%;
            padding: 0.58rem 0.85rem;
            border: 1.5px solid #E6E9FF;
            border-radius: 9px;
            font-size: 0.88rem;
            font-family: inherit;
            outline: none;
            transition: all 0.2s ease;
            background: #fff;
        }

        .form-group input:focus {
            border-color: #6A5AE0;
            box-shadow: 0 0 0 3px rgba(106, 90, 224, 0.12);
        }

        .btn-save {
            background: linear-gradient(135deg, #6A5AE0, #7B61FF);
            color: #fff;
            border: none;
            padding: 0.6rem 1.35rem;
            border-radius: 9px;
            font-weight: 600;
            font-size: 0.88rem;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            box-shadow: 0 3px 10px rgba(106, 90, 224, 0.2);
            transition: all 0.2s ease;
            margin-top: 0.4rem;
        }

        .btn-save:hover {
            transform: translateY(-1px);
            box-shadow: 0 5px 14px rgba(106, 90, 224, 0.3);
        }

        /* Top Stats Card */
        .top-stats-card {
            background: #fff;
            border-radius: 14px;
            border: 1.5px solid #E6E9FF;
            box-shadow: 0 2px 8px rgba(106, 90, 224, .04);
            padding: 0.75rem 1.25rem;
            margin-bottom: 1rem;
        }

        .top-stats-card h4 {
            font-size: 0.88rem;
            font-weight: 700;
            color: #14172B;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.4rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 0.75rem;
        }

        .stat-box {
            background: #F8F9FE;
            border: 1.5px solid #E6E9FF;
            border-radius: 10px;
            padding: 0.55rem 0.65rem;
            text-align: center;
            transition: all 0.2s ease;
        }

        .stat-box:hover {
            border-color: #C3C7FF;
        }

        .stat-box i {
            font-size: 1.1rem;
            color: #6A5AE0;
            margin-bottom: 0.2rem;
            display: block;
        }

        .stat-box .num {
            font-size: 1.25rem;
            font-weight: 800;
            color: #14172B;
            line-height: 1.1;
        }

        .stat-box .lbl {
            font-size: 0.7rem;
            color: #6B7280;
            font-weight: 600;
            margin-top: 0.15rem;
        }

        /* Profile Card */
        .profile-card {
            background: #fff;
            border-radius: 14px;
            border: 1.5px solid #E6E9FF;
            box-shadow: 0 2px 10px rgba(106, 90, 224, .04);
            overflow: hidden;
            margin-bottom: 1.25rem;
        }

        .profile-card-header {
            background: linear-gradient(135deg, #6A5AE0, #7B61FF);
            padding: 1.25rem 0.85rem 0.85rem;
            text-align: center;
            color: #fff;
            position: relative;
        }

        .profile-card-avatar-wrapper {
            width: 72px;
            height: 72px;
            border-radius: 50%;
            margin: 0 auto 0.5rem;
            position: relative;
            cursor: pointer;
            display: block;
        }

        .profile-card-avatar-wrapper img {
            width: 72px;
            height: 72px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #fff;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.18);
            transition: filter 0.2s ease;
        }

        .profile-card-avatar-wrapper:hover img {
            filter: brightness(0.85);
        }

        .profile-card-avatar-wrapper .initials-avatar {
            width: 72px;
            height: 72px;
            border-radius: 50%;
            background: #fff;
            color: #6A5AE0;
            font-size: 1.75rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.18);
            border: 3px solid #fff;
            transition: transform 0.2s ease;
        }

        .profile-card-avatar-wrapper:hover .initials-avatar {
            transform: scale(1.02);
        }

        .avatar-camera-overlay {
            position: absolute;
            bottom: 0px;
            right: 0px;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: #fff;
            color: #6A5AE0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.72rem;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
            border: 1.5px solid #6A5AE0;
            transition: all 0.2s ease;
        }

        .profile-card-avatar-wrapper:hover .avatar-camera-overlay {
            background: #6A5AE0;
            color: #fff;
            border-color: #fff;
        }

        .profile-card-header h2 {
            font-size: 1.05rem;
            font-weight: 700;
            margin-bottom: 0.15rem;
        }

        .role-badge {
            display: inline-block;
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(4px);
            padding: 2px 10px;
            border-radius: 14px;
            font-size: 0.7rem;
            font-weight: 600;
        }

        .profile-info-list {
            padding: 0.85rem 1rem;
            display: flex;
            flex-direction: column;
            gap: 0.55rem;
        }

        .info-item {
            display: flex;
            align-items: center;
            gap: 0.65rem;
        }

        .info-icon {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            background: #F3F0FF;
            color: #6A5AE0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.82rem;
            flex-shrink: 0;
        }

        .info-text label {
            display: block;
            font-size: 0.68rem;
            color: #5A5980;
            font-weight: 500;
        }

        .info-text span {
            font-size: 0.85rem;
            color: #14172B;
            font-weight: 600;
        }

        .alert-box {
            padding: 0.6rem 1rem;
            border-radius: 9px;
            font-size: 0.82rem;
            margin-bottom: 0.65rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 500;
        }

        .alert-success {
            background: #EDFDF5;
            border: 1px solid #A7F3D0;
            color: #065F46;
        }

        .alert-error {
            background: #FEF2F2;
            border: 1px solid #FCA5A5;
            color: #991B1B;
        }

        /* Toggle switch */
        .toggle-switch {
            position: relative;
            display: inline-block;
            width: 44px;
            height: 24px;
        }

        .toggle-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #E2E8F0;
            transition: .3s;
            border-radius: 24px;
        }

        .slider:before {
            position: absolute;
            content: "";
            height: 18px;
            width: 18px;
            left: 3px;
            bottom: 3px;
            background-color: white;
            transition: .3s;
            border-radius: 50%;
            box-shadow: 0 1px 3px rgba(0,0,0,0.2);
        }

        input:checked + .slider {
            background-color: #6A5AE0;
        }

        input:checked + .slider:before {
            transform: translateX(20px);
        }

        /* List Items Styling */
        .custom-list-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.55rem 0.75rem;
            border: 1px solid #E6E9FF;
            border-radius: 9px;
            margin-bottom: 0.45rem;
            background: #FAFAFF;
            font-size: 0.82rem;
        }

        .custom-list-item:last-child {
            margin-bottom: 0;
        }

        .pill-badge {
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 0.7rem;
            font-weight: 600;
        }

        .pill-pending { background: #FEF3C7; color: #D97706; }
        .pill-approved { background: #D1FAE5; color: #059669; }
        .pill-rejected { background: #FEE2E2; color: #DC2626; }

        @media (max-width: 900px) {
            .profile-container {
                grid-template-columns: 1fr;
            }

            .form-row {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .content {
                padding: 0.85rem !important;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr) !important;
                gap: 0.65rem;
            }
        }
    </style>
</head>

<body>
    <div class="main">
        <div class="topbar">
            <div class="topbar-left">
                <h1>My Profile & Settings</h1>
                <p>Manage your account, professional profile, courses, and security preferences</p>
            </div>
        </div>

        <div class="content">
            <?php if ($success_msg): ?>
                <div class="alert-box alert-success"><i class="fas fa-check-circle"></i>
                    <?= htmlspecialchars($success_msg) ?>
                </div>
            <?php endif; ?>
            <?php if ($error_msg): ?>
                <div class="alert-box alert-error"><i class="fas fa-exclamation-circle"></i>
                    <?= htmlspecialchars($error_msg) ?>
                </div>
            <?php endif; ?>

            <!-- Academic Overview Stats -->
            <div class="top-stats-card">
                <h4><i class="fas fa-chart-line" style="color:#6A5AE0"></i> Teaching Overview</h4>
                <div class="stats-grid">
                    <div class="stat-box">
                        <i class="fas fa-book"></i>
                        <div class="num"><?= $courses_count ?></div>
                        <div class="lbl">Courses</div>
                    </div>
                    <div class="stat-box">
                        <i class="fas fa-users"></i>
                        <div class="num"><?= $students_count ?></div>
                        <div class="lbl">Students</div>
                    </div>
                    <div class="stat-box">
                        <i class="fas fa-tasks"></i>
                        <div class="num"><?= $activities_count ?></div>
                        <div class="lbl">Activities</div>
                    </div>
                    <div class="stat-box">
                        <i class="fas fa-question-circle"></i>
                        <div class="num"><?= $quizzes_count ?></div>
                        <div class="lbl">Quizzes</div>
                    </div>
                    <div class="stat-box">
                        <i class="fas fa-award"></i>
                        <div class="num"><?= $avg_quiz_score ?>%</div>
                        <div class="lbl">Avg Quiz Score</div>
                    </div>
                </div>
            </div>

            <form method="POST" action="" enctype="multipart/form-data" id="profileForm">

                <div class="profile-container">
                    <!-- Left Column: Profile Card + Active Courses -->
                    <div>
                        <!-- Profile Card -->
                        <div class="profile-card">
                            <div class="profile-card-header">
                                <label for="avatarInput" class="profile-card-avatar-wrapper"
                                    title="Click to change profile picture">
                                    <?php if (!empty($profile_pic) && file_exists(__DIR__ . '/../../' . $profile_pic)): ?>
                                        <img src="<?= BASE_URL . htmlspecialchars($profile_pic) ?>" alt="Avatar">
                                    <?php else: ?>
                                        <div class="initials-avatar"><?= $initials ?></div>
                                    <?php endif; ?>
                                    <div class="avatar-camera-overlay">
                                        <i class="fas fa-camera"></i>
                                    </div>
                                    <input type="file" id="avatarInput" name="avatar"
                                        accept="image/png, image/jpeg, image/jpg, image/webp, image/gif"
                                        style="display:none;"
                                        onchange="document.getElementById('profileForm').submit();">
                                </label>

                                <h2><?= htmlspecialchars($teacher_name) ?></h2>
                                <span class="role-badge">Teacher Account</span>

                                <?php if (!empty($profile_pic)): ?>
                                    <div style="margin-top: 0.35rem;">
                                        <button type="submit" name="remove_avatar" value="1"
                                            style="background:none; border:none; color:rgba(255,255,255,0.85); font-size:0.72rem; cursor:pointer; text-decoration:underline; font-weight:500;">
                                            <i class="fas fa-trash-alt"></i> Remove photo
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="profile-info-list">
                                <div class="info-item">
                                    <div class="info-icon"><i class="fas fa-at"></i></div>
                                    <div class="info-text">
                                        <label>Username</label>
                                        <span>@<?= htmlspecialchars($username) ?></span>
                                    </div>
                                </div>
                                <?php if (!empty($department)): ?>
                                    <div class="info-item">
                                        <div class="info-icon"><i class="fas fa-building"></i></div>
                                        <div class="info-text">
                                            <label>Department</label>
                                            <span><?= htmlspecialchars($department) ?></span>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($teacher_email)): ?>
                                    <div class="info-item">
                                        <div class="info-icon"><i class="fas fa-envelope"></i></div>
                                        <div class="info-text">
                                            <label>Email</label>
                                            <span><?= htmlspecialchars($teacher_email) ?></span>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <div class="info-item">
                                    <div class="info-icon"><i class="fas fa-chalkboard-teacher"></i></div>
                                    <div class="info-text">
                                        <label>Role</label>
                                        <span>Course Instructor</span>
                                    </div>
                                </div>
                                <div style="margin-top: 0.5rem; padding-top: 0.5rem; border-top: 1px solid #E6E9FF;">
                                    <a href="<?= BASE_URL ?>pages/auth/logout.php"
                                        style="display: flex; align-items: center; justify-content: center; gap: 0.4rem; width: 100%; padding: 0.5rem 0.85rem; border-radius: 9px; background: #FEF2F2; color: #EF4444; text-decoration: none; font-weight: 600; font-size: 0.82rem; border: 1px solid #FCA5A5; transition: all 0.2s ease;">
                                        <i class="fas fa-sign-out-alt"></i> Log Out Account
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- Active Courses Card -->
                        <div class="form-card" style="padding: 1rem 1.15rem;">
                            <h3><i class="fas fa-graduation-cap"></i> My Managed Courses</h3>
                            <?php if (!empty($my_courses)): ?>
                                <?php foreach ($my_courses as $mc): ?>
                                    <div class="custom-list-item">
                                        <div>
                                            <strong style="color:#14172B;"><?= htmlspecialchars($mc['code']) ?></strong>
                                            <div style="font-size:0.75rem; color:#6B7280;"><?= htmlspecialchars($mc['course_name']) ?></div>
                                        </div>
                                        <span class="pill-badge" style="background:#F3F0FF; color:#6A5AE0;">
                                            <i class="fas fa-users" style="font-size:0.65rem; margin-right:3px;"></i><?= $mc['enrolled'] ?> Students
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p style="font-size:0.8rem; color:#9CA3AF; text-align:center; padding:0.5rem 0;">No courses created yet.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Right Column: Settings, Professional Info, Leave Requests, Security -->
                    <div>
                        <!-- Professional Info -->
                        <div class="form-card">
                            <h3><i class="fas fa-briefcase"></i> Professional Information</h3>

                            <div class="form-row">
                                <div class="form-group">
                                    <label>Full Name</label>
                                    <input type="text" name="fullname" value="<?= htmlspecialchars($teacher_name) ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Department / Subject Area</label>
                                    <input type="text" name="department" value="<?= htmlspecialchars($department) ?>" placeholder="e.g. Information Technology">
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label>Email Address</label>
                                    <input type="email" name="email" value="<?= htmlspecialchars($teacher_email) ?>" placeholder="teacher@example.com">
                                </div>
                                <div class="form-group">
                                    <label>Office Hours / Availability</label>
                                    <input type="text" name="office_hours" value="<?= htmlspecialchars($office_hours) ?>" placeholder="e.g. Mon-Thu 9am-12pm (Room 302)">
                                </div>
                            </div>

                            <div class="form-group" onclick="showReadOnlyWarning(event, 'Username')" style="cursor:pointer; margin-bottom:0;">
                                <label>Username (Read Only)</label>
                                <input type="text" value="<?= htmlspecialchars($username) ?>" readonly tabindex="-1" style="background:#F4F5FB;cursor:pointer;color:#6B7280;user-select:none;">
                            </div>
                        </div>

                        <!-- Notification Settings -->
                        <div class="form-card">
                            <h3><i class="fas fa-bell"></i> Notifications & Preferences</h3>
                            <div style="display:flex; align-items:center; justify-content:space-between; padding:0.25rem 0;">
                                <div>
                                    <strong style="font-size:0.85rem; color:#14172B; display:block;">Email Submissions & Alerts</strong>
                                    <span style="font-size:0.75rem; color:#6B7280;">Receive email notifications when students submit activities or submit leave requests</span>
                                </div>
                                <label class="toggle-switch">
                                    <input type="checkbox" name="email_notifications" value="1" <?= $email_notifications ? 'checked' : '' ?>>
                                    <span class="slider"></span>
                                </label>
                            </div>
                        </div>

                        <!-- Leave Requests Widget -->
                        <div class="form-card">
                            <h3><i class="fas fa-calendar-minus"></i> Student Leave Requests</h3>
                            <?php if (!empty($leave_requests)): ?>
                                <?php foreach ($leave_requests as $lr): ?>
                                    <div class="custom-list-item" style="flex-direction:column; align-items:flex-start; gap:0.35rem;">
                                        <div style="display:flex; align-items:center; justify-content:space-between; width:100%;">
                                            <strong style="color:#14172B;"><?= htmlspecialchars($lr['student_name']) ?></strong>
                                            <span class="pill-badge pill-<?= htmlspecialchars($lr['status']) ?>">
                                                <?= ucfirst(htmlspecialchars($lr['status'])) ?>
                                            </span>
                                        </div>
                                        <div style="font-size:0.75rem; color:#4B5563;">
                                            <em><?= htmlspecialchars($lr['course_name']) ?></em> — "<?= htmlspecialchars($lr['reason']) ?>"
                                        </div>
                                        <div style="display:flex; align-items:center; justify-content:space-between; width:100%; margin-top:3px;">
                                            <span style="font-size:0.68rem; color:#9CA3AF;"><?= date('M j, Y g:i a', strtotime($lr['created_at'])) ?></span>
                                            <?php if ($lr['status'] === 'pending'): ?>
                                                <div style="display:flex; gap:0.4rem;">
                                                    <button type="submit" form="leaveActionForm_<?= $lr['id'] ?>" class="btn-save" style="padding:0.25rem 0.6rem; font-size:0.72rem; margin:0; background:#10B981;">Approve</button>
                                                    <button type="submit" form="leaveRejectForm_<?= $lr['id'] ?>" class="btn-save" style="padding:0.25rem 0.6rem; font-size:0.72rem; margin:0; background:#EF4444;">Reject</button>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p style="font-size:0.8rem; color:#9CA3AF; text-align:center; padding:0.5rem 0;">No student leave requests found.</p>
                            <?php endif; ?>
                        </div>

                        <!-- Security & Session Info -->
                        <div class="form-card">
                            <h3><i class="fas fa-shield-alt"></i> Security & Session</h3>

                            <div style="background:#F8F9FE; border:1px solid #E6E9FF; border-radius:10px; padding:0.75rem 0.85rem; margin-bottom:1rem; display:flex; align-items:center; justify-content:space-between;">
                                <div style="font-size:0.75rem; color:#6B7280; font-weight:600;">LAST LOGIN RECORD</div>
                                <div style="font-size:0.8rem; color:#10B981; font-weight:700;">
                                    <i class="fas fa-circle" style="font-size:0.5rem; vertical-align:middle; margin-right:3px;"></i>
                                    <?= !empty($last_login) ? date('M j, Y g:i a', strtotime($last_login)) : 'Active Now' ?>
                                </div>
                            </div>

                            <h4 style="font-size:0.85rem; font-weight:700; color:#14172B; margin-bottom:0.6rem;"><i class="fas fa-key" style="color:#6A5AE0; margin-right:4px;"></i> Change Account Password</h4>
                            <div class="form-group">
                                <label>Current Password</label>
                                <input type="password" name="current_password" placeholder="Enter current password...">
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label>New Password</label>
                                    <input type="password" name="new_password" placeholder="Enter new password (min 6 chars)...">
                                </div>
                                <div class="form-group">
                                    <label>Confirm New Password</label>
                                    <input type="password" name="confirm_password" placeholder="Re-enter new password...">
                                </div>
                            </div>

                            <button type="submit" name="update_profile" class="btn-save">
                                <i class="fas fa-save"></i> Save Profile & Preferences
                            </button>
                        </div>
                    </div>
                </div>
            </form>

            <!-- Hidden Action Forms for Leave Approval/Rejection -->
            <?php foreach ($leave_requests as $lr): ?>
                <?php if ($lr['status'] === 'pending'): ?>
                    <form id="leaveActionForm_<?= $lr['id'] ?>" method="POST" action="" style="display:none;">
                        <input type="hidden" name="action_leave_id" value="<?= $lr['id'] ?>">
                        <input type="hidden" name="leave_status" value="approved">
                    </form>
                    <form id="leaveRejectForm_<?= $lr['id'] ?>" method="POST" action="" style="display:none;">
                        <input type="hidden" name="action_leave_id" value="<?= $lr['id'] ?>">
                        <input type="hidden" name="leave_status" value="rejected">
                    </form>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </div>

    <script>
        function showReadOnlyWarning(event, fieldName) {
            if (event) event.stopPropagation();
            let existingToast = document.getElementById('readOnlyToast');
            if (existingToast) existingToast.remove();

            const toast = document.createElement('div');
            toast.id = 'readOnlyToast';
            toast.innerHTML = `<i class="fas fa-exclamation-triangle" style="color:#F59E0B;font-size:1.05rem;"></i> <span><strong>${fieldName}</strong> cannot be edited.</span>`;
            toast.style.cssText = `
                position: fixed;
                bottom: 24px;
                right: 24px;
                background: #1E293B;
                color: #FFFFFF;
                padding: 12px 20px;
                border-radius: 12px;
                font-size: 0.88rem;
                font-family: 'Inter', sans-serif;
                display: flex;
                align-items: center;
                gap: 10px;
                box-shadow: 0 10px 25px rgba(0,0,0,0.25);
                z-index: 99999;
                transition: opacity 0.3s ease, transform 0.3s ease;
                transform: translateY(0);
            `;
            document.body.appendChild(toast);

            setTimeout(() => {
                toast.style.opacity = '0';
                toast.style.transform = 'translateY(10px)';
                setTimeout(() => toast.remove(), 300);
            }, 2500);
        }

        document.addEventListener('DOMContentLoaded', function () {
            const logoutLinks = document.querySelectorAll('a[href*="logout.php"]');
            logoutLinks.forEach(function (link) {
                link.addEventListener('click', function (e) {
                    if (!confirm('Are you sure you want to log out?')) {
                        e.preventDefault();
                    }
                });
            });
        });
    </script>
</body>

</html>