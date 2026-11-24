<?php
session_start();
include __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: " . BASE_URL . "pages/auth/login.php");
    exit();
}

$student_id = (int) $_SESSION['user_id'];
$success_msg = '';
$error_msg = '';

// ── 1. Fetch user data ──
$u = $conn->prepare("SELECT id, username, fullname, email, grade_section, student_number, password, profile_pic FROM users WHERE id=?");
if (!$u) {
    // Fallback if profile_pic column does not exist on this server
    $u = $conn->prepare("SELECT id, username, fullname, email, grade_section, student_number, password FROM users WHERE id=?");
}
if ($u) {
    $u->bind_param("i", $student_id);
    $u->execute();
    $user = $u->get_result()->fetch_assoc();
    $u->close();
} else {
    $user = [];
}

// ── 2. Handle Profile Update ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? ($user['email'] ?? ''));
    $student_number = trim($user['student_number'] ?? '');
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $remove_avatar = isset($_POST['remove_avatar']) && $_POST['remove_avatar'] == '1';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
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
            } elseif (strlen($new_password) < 8) {
                $error_msg = "New password must be at least 8 characters long.";
            } elseif (!preg_match('/[A-Z]/', $new_password)) {
                $error_msg = "New password must contain at least one uppercase letter.";
            } elseif (!preg_match('/[a-z]/', $new_password)) {
                $error_msg = "New password must contain at least one lowercase letter.";
            } elseif (!preg_match('/[0-9]/', $new_password)) {
                $error_msg = "New password must contain at least one number.";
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
            $fileTmpPath = $_FILES['avatar']['tmp_name'];
            $fileName = $_FILES['avatar']['name'];
            $fileSize = $_FILES['avatar']['size'];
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
                $newFileName = 'avatar_' . $student_id . '_' . time() . '.' . $fileExtension;
                $destPath = $uploadDir . $newFileName;

                if (move_uploaded_file($fileTmpPath, $destPath)) {
                    // Remove old avatar if exists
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
                $stmt = $conn->prepare("UPDATE users SET email=?, profile_pic=?, password=? WHERE id=?");
                if (!$stmt) {
                    // Fallback: profile_pic column may not exist on this server
                    $stmt = $conn->prepare("UPDATE users SET email=?, password=? WHERE id=?");
                    if ($stmt)
                        $stmt->bind_param("ssi", $email, $hashed, $student_id);
                } else {
                    $stmt->bind_param("sssi", $email, $profile_pic_path, $hashed, $student_id);
                }
            } else {
                $stmt = $conn->prepare("UPDATE users SET email=?, profile_pic=? WHERE id=?");
                if (!$stmt) {
                    // Fallback: profile_pic column may not exist on this server
                    $stmt = $conn->prepare("UPDATE users SET email=? WHERE id=?");
                    if ($stmt)
                        $stmt->bind_param("si", $email, $student_id);
                } else {
                    $stmt->bind_param("ssi", $email, $profile_pic_path, $student_id);
                }
            }

            if ($stmt && $stmt->execute()) {
                $success_msg = "Profile updated successfully!";
                $user['email'] = $email;
                $user['profile_pic'] = $profile_pic_path;
                if ($update_password) {
                    $user['password'] = $hashed;
                }
            } else {
                $error_msg = "Error saving profile details to database.";
            }
            if ($stmt)
                $stmt->close();
        }
    }
}

// ── 3. Fetch Student Stats ──
// Enrolled Course Name
$enrolled_course_name = 'Not Enrolled';
$c_stmt = $conn->prepare("SELECT c.course_name FROM courses c JOIN enrollments e ON c.id=e.course_id WHERE e.student_id=? ORDER BY e.id DESC LIMIT 1");
if ($c_stmt) {
    $c_stmt->bind_param("i", $student_id);
    $c_stmt->execute();
    $c_res = $c_stmt->get_result();
    if ($row = $c_res->fetch_assoc()) {
        $enrolled_course_name = $row['course_name'];
    }
    $c_stmt->close();
}

// Quizzes Passed Count
$quizzes_passed_count = 0;
$q_stmt = $conn->prepare("SELECT COUNT(DISTINCT section_quiz_id) AS total FROM section_quiz_attempts WHERE student_id=? AND passed=1");
if ($q_stmt) {
    $q_stmt->bind_param("i", $student_id);
    $q_stmt->execute();
    $quizzes_passed_count = $q_stmt->get_result()->fetch_assoc()['total'] ?? 0;
    $q_stmt->close();
}

// Activities Completed Count
$activities_completed_count = 0;
$act_stmt = $conn->prepare("SELECT COUNT(DISTINCT activity_id) AS total FROM activity_submissions WHERE student_id=?");
if ($act_stmt) {
    $act_stmt->bind_param("i", $student_id);
    $act_stmt->execute();
    $activities_completed_count = $act_stmt->get_result()->fetch_assoc()['total'] ?? 0;
    $act_stmt->close();
}

// Sections Unlocked Count
$sections_completed_count = 0;
$s_stmt = $conn->prepare("SELECT COUNT(DISTINCT section_id) AS total FROM student_section_progress WHERE student_id=? AND unlocked=1");
if ($s_stmt) {
    $s_stmt->bind_param("i", $student_id);
    $s_stmt->execute();
    $sections_completed_count = $s_stmt->get_result()->fetch_assoc()['total'] ?? 0;
    $s_stmt->close();
}

$student_name = $user['fullname'] ?? 'Student';
$student_email = $user['email'] ?? '';
$student_sec = $user['grade_section'] ?? 'Unassigned';
$student_sec = trim($student_sec);
$has_grade = preg_match('/^Grade\s+(7|8|9|10)\s*-\s*(.+)$/i', $student_sec, $grade_section_parts);
$has_grade_only = preg_match('/^Grade\s+(7|8|9|10)$/i', $student_sec, $grade_only_parts);
$grade_section_display = $student_sec === '' || strcasecmp($student_sec, 'Unassigned') === 0
    ? 'Not assigned'
    : ($has_grade
        ? $grade_section_parts[1] . ' - ' . trim($grade_section_parts[2])
        : ($has_grade_only
            ? 'Grade ' . $grade_only_parts[1] . ' (No Section)'
            : 'Grade not set · ' . $student_sec));
$student_num = !empty($user['student_number']) ? $user['student_number'] : 'Not set';
$username = $user['username'] ?? '';
$profile_pic = $user['profile_pic'] ?? '';
$initials = strtoupper(substr($student_name, 0, 1));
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
            gap: 1rem;
            align-items: start;
        }

        .form-card {
            background: #fff;
            border-radius: 14px;
            border: 1.5px solid #E6E9FF;
            box-shadow: 0 2px 10px rgba(106, 90, 224, .04);
            padding: 1.1rem 1.35rem;
            margin-bottom: 0;
        }

        .form-card h3 {
            font-size: 0.95rem;
            font-weight: 700;
            color: #14172B;
            margin-bottom: 0.75rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding-bottom: 0.4rem;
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
            margin-bottom: 0.65rem;
        }

        .form-group label {
            display: block;
            font-size: 0.78rem;
            font-weight: 600;
            color: #14172B;
            margin-bottom: 0.25rem;
        }

        .form-group input {
            width: 100%;
            padding: 0.55rem 0.85rem;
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

        /* Top Academic Overview Stats Card */
        .top-stats-card {
            background: #fff;
            border-radius: 14px;
            border: 1.5px solid #E6E9FF;
            box-shadow: 0 2px 8px rgba(106, 90, 224, .04);
            padding: 0.75rem 1.25rem;
            margin-bottom: 0.85rem;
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
            grid-template-columns: repeat(4, 1fr);
            gap: 0.85rem;
        }

        .stat-box {
            background: #F8F9FE;
            border: 1.5px solid #E6E9FF;
            border-radius: 10px;
            padding: 0.55rem 0.8rem;
            text-align: center;
            transition: all 0.2s ease;
        }

        .stat-box:hover {
            border-color: #C3C7FF;
        }

        .stat-box i {
            font-size: 1.1rem;
            color: #6A5AE0;
            margin-bottom: 0.25rem;
            display: block;
        }

        .stat-box .num {
            font-size: 1.3rem;
            font-weight: 800;
            color: #14172B;
            line-height: 1.1;
        }

        .stat-box .lbl {
            font-size: 0.72rem;
            color: #6B7280;
            font-weight: 600;
            margin-top: 0.15rem;
        }

        /* Right Side Profile Card Styling */
        .profile-card {
            background: #fff;
            border-radius: 14px;
            border: 1.5px solid #E6E9FF;
            box-shadow: 0 2px 10px rgba(106, 90, 224, .04);
            overflow: hidden;
            margin-bottom: 0;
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
                padding: 0.85rem;
            }

            .topbar {
                padding: 0.85rem 1rem;
            }

            .card {
                padding: 1.1rem 1.15rem;
                border-radius: 12px;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr) !important;
                gap: 0.65rem;
            }

            .stat-card {
                padding: 0.65rem 0.75rem;
                border-radius: 12px;
                gap: 0.35rem;
            }

            .stat-icon {
                font-size: 1.15rem;
                margin-bottom: 0.15rem;
            }

            .stat-value {
                font-size: 1.05rem;
            }

            .stat-label {
                font-size: 0.68rem;
            }

            .avatar-section {
                padding-bottom: 1rem;
                margin-bottom: 1rem;
            }

            .profile-avatar-large {
                width: 60px;
                height: 60px;
                font-size: 1.35rem;
            }

            .avatar-info h3 {
                font-size: 1.05rem;
            }
        }
    </style>
</head>

<body>
    <div class="main">
        <div class="topbar">
            <div class="topbar-left">
                <h1>My Profile</h1>
                <p>Manage your account settings and personal information</p>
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

            <form method="POST" action="" enctype="multipart/form-data" id="profileForm">

                <!-- Academic Overview Stats Card at Top -->
                <div class="top-stats-card">
                    <h4><i class="fas fa-chart-line" style="color:#6A5AE0"></i> Academic Overview</h4>
                    <div class="stats-grid">
                        <div class="stat-box">
                            <i class="fas fa-graduation-cap"></i>
                            <div class="num"
                                style="font-size: 0.92rem; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 100%;"
                                title="<?= htmlspecialchars($enrolled_course_name) ?>">
                                <?= htmlspecialchars($enrolled_course_name) ?>
                            </div>
                            <div class="lbl">Course</div>
                        </div>
                        <div class="stat-box">
                            <i class="fas fa-check-circle"></i>
                            <div class="num"><?= $quizzes_passed_count ?></div>
                            <div class="lbl">Quizzes Passed</div>
                        </div>
                        <div class="stat-box">
                            <i class="fas fa-tasks"></i>
                            <div class="num"><?= $activities_completed_count ?></div>
                            <div class="lbl">Activities Completed</div>
                        </div>
                        <div class="stat-box">
                            <i class="fas fa-book-open"></i>
                            <div class="num"><?= $sections_completed_count ?></div>
                            <div class="lbl">Sections Done</div>
                        </div>
                    </div>
                </div>

                <div class="profile-container">
                    <!-- Left Column: Profile Card -->
                    <div>
                        <!-- Profile Card -->
                        <div class="profile-card">
                            <div class="profile-card-header">
                                <!-- Interactive Clickable Avatar Wrapper -->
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

                                <h2><?= htmlspecialchars($student_name) ?></h2>
                                <span class="role-badge">Student Account</span>
                                <div style="margin-top: 0.35rem; font-size: 0.78rem; font-weight: 600; color: rgba(255,255,255,0.92);">
                                    <i class="fas fa-id-card"></i> LRN: <?= htmlspecialchars($student_num) ?>
                                </div>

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
                                    <div class="info-icon"><i class="fas fa-id-card"></i></div>
                                    <div class="info-text">
                                        <label>LRN (Learner Reference Number)</label>
                                        <span><?= htmlspecialchars($student_num) ?></span>
                                    </div>
                                </div>
                                <div class="info-item">
                                    <div class="info-icon"><i class="fas fa-at"></i></div>
                                    <div class="info-text">
                                        <label>Username</label>
                                        <span>@<?= htmlspecialchars($username) ?></span>
                                    </div>
                                </div>
                                <div class="info-item">
                                    <div class="info-icon"><i class="fas fa-envelope"></i></div>
                                    <div class="info-text">
                                        <label>Email</label>
                                        <span><?= $student_email !== '' ? htmlspecialchars($student_email) : 'Not set' ?></span>
                                    </div>
                                </div>
                                <div class="info-item">
                                    <div class="info-icon"><i class="fas fa-users"></i></div>
                                    <div class="info-text">
                                        <label>Grade &amp; Section</label>
                                        <span><?= htmlspecialchars($grade_section_display) ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column: Forms -->
                    <div>
                        <!-- Form 1: Edit Profile Information -->
                        <div class="form-card">
                            <h3><i class="fas fa-user-edit"></i> Profile Information</h3>

                            <div class="form-row">
                                <div class="form-group">
                                    <label>Full Name</label>
                                    <input type="text" value="<?= htmlspecialchars($student_name) ?>" disabled
                                        style="background:#F4F5FB;color:#6B7280;cursor:not-allowed;">
                                    <small>Contact an admin to change your name.</small>
                                </div>
                                <div class="form-group">
                                    <label>Email Address</label>
                                    <input type="email" name="email" value="<?= htmlspecialchars($student_email) ?>"
                                        placeholder="student@example.com" required>
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group" onclick="showReadOnlyWarning(event, 'LRN')"
                                    style="cursor:pointer;">
                                    <label>LRN (Learner Reference Number)</label>
                                    <input type="text" value="<?= htmlspecialchars($student_num) ?>" readonly
                                        tabindex="-1"
                                        style="background:#F4F5FB;cursor:pointer;color:#6B7280;font-weight:600;user-select:none;">
                                </div>
                                <div class="form-group" onclick="showReadOnlyWarning(event, 'Username')"
                                    style="cursor:pointer;">
                                    <label>Username</label>
                                    <input type="text" value="<?= htmlspecialchars($username) ?>" readonly tabindex="-1"
                                        style="background:#F4F5FB;cursor:pointer;color:#6B7280;user-select:none;">
                                </div>
                            </div>

                            <h3 style="margin-top:0.75rem"><i class="fas fa-lock"></i> Security & Password Change</h3>
                            <div class="form-group">
                                <label>Current Password</label>
                                <div style="position:relative">
                                    <input type="password" name="current_password" id="stu_pw1" placeholder="Enter current password..." style="padding-right:2.5rem">
                                    <button type="button" onclick="togglePw('stu_pw1',this)" style="position:absolute;right:0.75rem;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:#9CA3AF;font-size:0.9rem;padding:0"><i class="fas fa-eye"></i></button>
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label>New Password</label>
                                    <div style="position:relative">
                                        <input type="password" name="new_password" id="stu_pw2" minlength="8"
                                            pattern="(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}"
                                            title="At least 8 characters with uppercase, lowercase, and a number"
                                            placeholder="Min 8 chars, uppercase, lowercase, number..." style="padding-right:2.5rem">
                                        <button type="button" onclick="togglePw('stu_pw2',this)" style="position:absolute;right:0.75rem;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:#9CA3AF;font-size:0.9rem;padding:0"><i class="fas fa-eye"></i></button>
                                    </div>
                                    <small style="font-size:0.75rem; color:#6b7280; margin-top:3px; display:block;">Min 8 chars with uppercase, lowercase, and number</small>
                                </div>
                                <div class="form-group">
                                    <label>Confirm New Password</label>
                                    <div style="position:relative">
                                        <input type="password" name="confirm_password" id="stu_pw3" minlength="8" placeholder="Re-enter new password..." style="padding-right:2.5rem">
                                        <button type="button" onclick="togglePw('stu_pw3',this)" style="position:absolute;right:0.75rem;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:#9CA3AF;font-size:0.9rem;padding:0"><i class="fas fa-eye"></i></button>
                                    </div>
                                </div>
                            </div>

                            <button type="submit" name="update_profile" class="btn-save">
                                <i class="fas fa-save"></i> Save Profile Changes
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        function togglePw(id, btn) {
            const input = document.getElementById(id);
            const icon = btn.querySelector('i');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
                btn.style.color = '#6A5AE0';
            } else {
                input.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
                btn.style.color = '#9CA3AF';
            }
        }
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
    </script>
</body>

</html>
