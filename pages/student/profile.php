<?php
session_start();
include __DIR__ . '/../../config/db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: " . BASE_URL . "pages/auth/login.php");
    exit();
}

$student_id = $_SESSION['user_id'];
$success_msg = '';
$error_msg = '';

// Fetch user data
$u = $conn->prepare("SELECT username, fullname, grade_section, student_number, password FROM users WHERE id=?");
if ($u) {
    $u->bind_param("i", $student_id);
    $u->execute();
    $user = $u->get_result()->fetch_assoc();
} else {
    $user = [];
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $fullname = trim($_POST['fullname'] ?? '');
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($fullname)) {
        $error_msg = "Full name cannot be empty.";
    } else {
        $update_password = false;
        $hashed = '';

        if (!empty($current_password) || !empty($new_password) || !empty($confirm_password)) {
            if (empty($current_password)) {
                $error_msg = "Please enter your current password.";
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

        if (empty($error_msg)) {
            if ($update_password) {
                $stmt = $conn->prepare("UPDATE users SET fullname=?, password=? WHERE id=?");
                $stmt->bind_param("ssi", $fullname, $hashed, $student_id);
            } else {
                $stmt = $conn->prepare("UPDATE users SET fullname=? WHERE id=?");
                $stmt->bind_param("si", $fullname, $student_id);
            }

            if ($stmt->execute()) {
                $_SESSION['fullname'] = $fullname;
                $success_msg = "Profile updated successfully!";
                $user['fullname'] = $fullname;
                if ($update_password) {
                    $user['password'] = $hashed;
                }
            } else {
                $error_msg = "Error updating profile.";
            }
        }
    }
}

$student_name = $user['fullname'] ?? 'Student';
$student_sec = $user['grade_section'] ?? 'Unassigned';
$student_num = $user['student_number'] ?? 'Not set';
$username = $user['username'] ?? '';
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
        .profile-container {
            display: grid;
            grid-template-columns: 1fr 320px;
            gap: 1.5rem;
            align-items: start;
        }

        .profile-card {
            background: #fff;
            border-radius: 16px;
            border: 1.5px solid #E6E9FF;
            box-shadow: 0 2px 12px rgba(106, 90, 224, .06);
            overflow: hidden;
        }

        .profile-card-header {
            background: linear-gradient(135deg, #6A5AE0, #7B61FF);
            padding: 2.5rem 1rem 1.5rem;
            text-align: center;
            color: #fff;
        }

        .profile-big-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: #fff;
            color: #6A5AE0;
            font-size: 2rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.15);
        }

        .profile-card-header h2 {
            font-size: 1.1rem;
            font-weight: 700;
        }

        .profile-card-header p {
            font-size: 0.8rem;
            opacity: 0.85;
            margin-top: 0.2rem;
        }

        .profile-info-list {
            padding: 1.25rem;
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .info-item {
            display: flex;
            align-items: center;
            gap: 0.85rem;
        }

        .info-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: #F3F0FF;
            color: #6A5AE0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
        }

        .info-text label {
            display: block;
            font-size: 0.72rem;
            color: #5A5980;
            font-weight: 500;
        }

        .info-text span {
            font-size: 0.9rem;
            color: #14172B;
            font-weight: 600;
        }

        .form-card {
            background: #fff;
            border-radius: 16px;
            border: 1.5px solid #E6E9FF;
            box-shadow: 0 2px 12px rgba(106, 90, 224, .06);
            padding: 1.5rem;
        }

        .form-card h3 {
            font-size: 1rem;
            font-weight: 700;
            color: #14172B;
            margin-bottom: 1.25rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .form-card h3 i {
            color: #6A5AE0;
        }

        .form-group {
            margin-bottom: 1.2rem;
        }

        .form-group label {
            display: block;
            font-size: 0.8rem;
            font-weight: 600;
            color: #14172B;
            margin-bottom: 0.4rem;
        }

        .form-group input {
            width: 100%;
            padding: 0.7rem 1rem;
            border: 1.5px solid #E6E9FF;
            border-radius: 10px;
            font-size: 0.88rem;
            font-family: inherit;
            outline: none;
            transition: border-color 0.2s;
        }

        .form-group input:focus {
            border-color: #6A5AE0;
            box-shadow: 0 0 0 3px rgba(106, 90, 224, 0.1);
        }

        .btn-save {
            background: #6A5AE0;
            color: #fff;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 10px;
            font-weight: 600;
            font-size: 0.88rem;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: background 0.2s;
        }

        .btn-save:hover {
            background: #5A4AD0;
        }

        .alert-box {
            padding: 0.85rem 1rem;
            border-radius: 10px;
            font-size: 0.85rem;
            margin-bottom: 1.2rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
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

        @media (max-width: 768px) {
            .profile-container {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>
    <div class="main">
        <div class="topbar">
            <div class="topbar-left">
                <h1>My Profile</h1>
                <p>Manage your account settings & personal information</p>
            </div>
            <a href="<?= BASE_URL ?>pages/auth/logout.php" class="btn-logout"
                style="background:#EF4444;color:#fff;padding:.4rem .9rem;border-radius:8px;text-decoration:none;font-size:.82rem;font-weight:600;display:flex;align-items:center;gap:.4rem;"><i
                    class="fas fa-sign-out-alt"></i> Logout</a>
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

            <div class="profile-container">
                <!-- Left Edit Form -->
                <div class="form-card">
                    <h3><i class="fas fa-user-edit"></i> Edit Profile Information</h3>
                    <form method="POST" action="">
                        <div class="form-group"> <label>Full Name</label>
                            <input type="text" name="fullname" value="<?= htmlspecialchars($student_name) ?>" required>
                        </div>

                        <div class="form-group">
                            <label>Username (Read Only)</label>
                            <input type="text" value="<?= htmlspecialchars($username) ?>" disabled
                                style="background:#F4F5FB;cursor:not-allowed;">
                        </div>

                        <div class="form-group">
                            <label>Current Password</label>
                            <input type="password" name="current_password" placeholder="Enter current password...">
                        </div>

                        <div class="form-group"> <label>New Password</label>
                            <input type="password" name="new_password" placeholder="Enter new password...">
                        </div>

                        <div class="form-group">
                            <label>Confirm New Password</label>
                            <input type="password" name="confirm_password" placeholder="Confirm new password...">
                        </div>

                        <button type="submit" name="update_profile" class="btn-save"><i class="fas fa-save"></i> Save
                            Changes</button>
                    </form>
                </div>

                <!-- Right Info Card -->
                <div class=" profile-card">
                            <div class="profile-card-header"> <div class="profile-big-avatar">
                                <?= $initials ?>
                            </div>
                            <h2>
                                <?= htmlspecialchars($student_name) ?>
                            </h2>
                            <p>Student Account</p>
                </div>
                <div class="profile-info-list">
                    <div class="info-item">
                        <div class="info-icon"><i class="fas fa-user"></i></div>
                        <div class="info-text">
                            <label>Username</label>
                            <span>@
                                <?= htmlspecialchars($username) ?>
                            </span>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-icon"><i class="fas fa-users"></i></div>
                        <div class="info-text">
                            <label>Section</label>
                            <span>
                                <?= htmlspecialchars($student_sec) ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    </div>
</body>

</html>