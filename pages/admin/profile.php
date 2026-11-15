<?php
session_start();
include __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: " . BASE_URL . "pages/auth/login.php");
    exit();
}

$admin_id = (int) $_SESSION['user_id'];
$message = '';
$msg_type = 'success';

// Handle POST: Update Profile Info
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $fullname = trim($_POST['fullname'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');

    if ($fullname && $username && $email) {
        // Check username uniqueness
        $chk_u = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $chk_u->bind_param("si", $username, $admin_id);
        $chk_u->execute();
        $res_u = $chk_u->get_result();
        $chk_u->close();

        // Check email uniqueness
        $chk_e = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $chk_e->bind_param("si", $email, $admin_id);
        $chk_e->execute();
        $res_e = $chk_e->get_result();
        $chk_e->close();

        if ($res_u->num_rows > 0) {
            $message = "Username '{$username}' is already taken.";
            $msg_type = 'error';
        } elseif ($res_e->num_rows > 0) {
            $message = "Email address '{$email}' is already registered by another account.";
            $msg_type = 'error';
        } else {
            $upd = $conn->prepare("UPDATE users SET fullname = ?, username = ?, email = ? WHERE id = ?");
            $upd->bind_param("sssi", $fullname, $username, $email, $admin_id);
            if ($upd->execute()) {
                $_SESSION['fullname'] = $fullname;
                $_SESSION['username'] = $username;
                $message = "Admin profile details updated successfully!";
            } else {
                $message = "Database error: " . $upd->error;
                $msg_type = 'error';
            }
            $upd->close();
        }
    } else {
        $message = "Full Name, Username, and Email are required fields.";
        $msg_type = 'error';
    }
}

// Handle POST: Change Password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_pass = $_POST['current_password'] ?? '';
    $new_pass = $_POST['new_password'] ?? '';
    $confirm_pass = $_POST['confirm_password'] ?? '';

    if ($current_pass && $new_pass && $confirm_pass) {
        // Fetch current stored password
        $p_stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $p_stmt->bind_param("i", $admin_id);
        $p_stmt->execute();
        $db_pass = $p_stmt->get_result()->fetch_assoc()['password'] ?? '';
        $p_stmt->close();

        if (!password_verify($current_pass, $db_pass)) {
            $message = "Current password is incorrect.";
            $msg_type = 'error';
        } elseif (strlen($new_pass) < 8) {
            $message = "New password must be at least 8 characters long.";
            $msg_type = 'error';
        } elseif (!preg_match('/[A-Z]/', $new_pass)) {
            $message = "New password must contain at least one uppercase letter.";
            $msg_type = 'error';
        } elseif (!preg_match('/[a-z]/', $new_pass)) {
            $message = "New password must contain at least one lowercase letter.";
            $msg_type = 'error';
        } elseif (!preg_match('/[0-9]/', $new_pass)) {
            $message = "New password must contain at least one number.";
            $msg_type = 'error';
        } elseif ($new_pass !== $confirm_pass) {
            $message = "New password and confirmation do not match.";
            $msg_type = 'error';
        } else {
            $new_hash = password_hash($new_pass, PASSWORD_DEFAULT);
            $upd_p = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $upd_p->bind_param("si", $new_hash, $admin_id);
            if ($upd_p->execute()) {
                $message = "Password updated successfully!";
            } else {
                $message = "Failed to update password: " . $upd_p->error;
                $msg_type = 'error';
            }
            $upd_p->close();
        }
    } else {
        $message = "Please fill in all password fields.";
        $msg_type = 'error';
    }
}

// Fetch fresh admin details
$a_stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$a_stmt->bind_param("i", $admin_id);
$a_stmt->execute();
$admin = $a_stmt->get_result()->fetch_assoc();
$a_stmt->close();

// Fetch System KPI counts
$tc = $conn->query("SELECT COUNT(*) c FROM users WHERE role='teacher'")->fetch_assoc()['c'] ?? 0;
$sc = $conn->query("SELECT COUNT(*) c FROM users WHERE role='student'")->fetch_assoc()['c'] ?? 0;
$sec_count = $conn->query("SELECT COUNT(DISTINCT grade_section) c FROM users WHERE role='student'")->fetch_assoc()['c'] ?? 0;

$admin_name = $admin['fullname'] ?? 'Admin';
$initials = strtoupper(substr($admin_name, 0, 1));
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Admin Profile & Account Settings – VB Explorer</title>
    <?php include __DIR__ . '/includes/admin_style.php'; ?>
    <style>
        .profile-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.25rem;
            align-items: start;
        }

        .profile-header-card {
            background: linear-gradient(135deg, #6A5AE0 0%, #4F8CFF 100%);
            border-radius: 16px;
            padding: 1.5rem 1.75rem;
            color: #fff;
            margin-bottom: 1.25rem;
            box-shadow: 0 4px 20px rgba(106, 90, 224, 0.15);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1.25rem;
        }

        .prof-user-group {
            display: flex;
            align-items: center;
            gap: 1.1rem;
        }

        .prof-avatar {
            width: 64px;
            height: 64px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.22);
            border: 2.5px solid rgba(255, 255, 255, 0.4);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.6rem;
            font-weight: 700;
            color: #fff;
            flex-shrink: 0;
        }

        .prof-details h2 {
            font-size: 1.25rem;
            font-weight: 700;
            margin: 0 0 0.25rem;
            color: #fff;
        }

        .prof-details p {
            font-size: 0.85rem;
            margin: 0 0 0.4rem;
            opacity: 0.9;
        }

        .role-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            background: rgba(255, 255, 255, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: #fff;
            font-size: 0.72rem;
            font-weight: 700;
            padding: 0.22rem 0.7rem;
            border-radius: 20px;
        }

        .prof-kpis {
            display: flex;
            gap: 0.75rem;
            flex-wrap: wrap;
        }

        .prof-kpi-chip {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(4px);
            border: 1px solid rgba(255, 255, 255, 0.25);
            border-radius: 12px;
            padding: 0.6rem 1rem;
            text-align: center;
            min-width: 90px;
        }

        .prof-kpi-chip .val {
            font-size: 1.15rem;
            font-weight: 700;
            line-height: 1.1;
        }

        .prof-kpi-chip .lbl {
            font-size: 0.68rem;
            opacity: 0.85;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .card-title-icon {
            color: #6A5AE0 !important;
        }

        .btn-purple {
            background: #6A5AE0;
            color: #fff;
            border: none;
            border-radius: 9px;
            padding: 0.65rem 1.4rem;
            font-size: 0.88rem;
            font-weight: 600;
            font-family: 'Inter', sans-serif;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            transition: background 0.2s;
        }

        .btn-purple:hover {
            background: #5647c9;
            color: #fff;
        }

        @media (max-width: 768px) {
            .profile-container {
                grid-template-columns: 1fr !important;
            }

            .profile-header-card {
                flex-direction: column !alignment: flex-start !important;
            }

            .prof-kpis {
                width: 100%;
                justify-content: space-between;
            }

            .prof-kpi-chip {
                flex: 1;
            }
        }
    </style>
</head>

<body>
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <div class="main">
        <div class="topbar">
            <div class="topbar-left">
                <h1 style="font-size:1.2rem;font-weight:700;color:#14172B;margin:0;">Admin Profile</h1>
                <p style="font-size:.82rem;color:#5A5980;margin-top:.15rem;margin-bottom:0;">Manage your administrator
                    account credentials and security settings</p>
            </div>
            <a href="<?= BASE_URL ?>pages/auth/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i>
                Logout</a>
        </div>
        <div class="content">

            <?php if ($message): ?>
                <div class="flash <?= $msg_type ?>"><i
                        class="fas fa-<?= $msg_type === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <!-- Profile Summary Header Card -->
            <div class="profile-header-card">
                <div class="prof-user-group">
                    <div class="prof-avatar">
                        <?= $initials ?>
                    </div>
                    <div class="prof-details">
                        <h2>
                            <?= htmlspecialchars($admin['fullname'] ?? 'Admin') ?>
                        </h2>
                        <p><i class="fas fa-envelope" style="opacity:0.75;margin-right:0.35rem"></i>
                            <?= htmlspecialchars($admin['email'] ?? 'admin@system.local') ?> &nbsp;|&nbsp; <i
                                class="fas fa-at" style="opacity:0.75;margin-right:0.2rem"></i>
                            <?= htmlspecialchars($admin['username'] ?? 'admin') ?>
                        </p>
                        <span class="role-badge"><i class="fas fa-user-shield"></i> System Administrator</span>
                    </div>
                </div>

                <div class="prof-kpis">
                    <div class="prof-kpi-chip">
                        <div class="val">
                            <?= $tc ?>
                        </div>
                        <div class="lbl">Teachers</div>
                    </div>
                    <div class="prof-kpi-chip">
                        <div class="val">
                            <?= $sc ?>
                        </div>
                        <div class="lbl">Students</div>
                    </div>
                    <div class="prof-kpi-chip">
                        <div class="val">
                            <?= $sec_count ?>
                        </div>
                        <div class="lbl">Sections</div>
                    </div>
                </div>
            </div>

            <!-- Profile Forms 2-Column Grid -->
            <div class="profile-container">

                <!-- Left Column: Personal Information -->
                <div class="panel">
                    <div class="panel-header">
                        <h3><i class="fas fa-user-edit card-title-icon"></i> Account Information</h3>
                    </div>
                    <div class="panel-body">
                        <form method="POST">
                            <div class="form-field">
                                <label>Full Name *</label>
                                <input type="text" name="fullname" class="form-control"
                                    value="<?= htmlspecialchars($admin['fullname'] ?? '') ?>" required
                                    placeholder="e.g. System Administrator">
                            </div>

                            <div class="form-field">
                                <label>Username *</label>
                                <input type="text" name="username" class="form-control"
                                    value="<?= htmlspecialchars($admin['username'] ?? '') ?>" required
                                    placeholder="e.g. admin">
                            </div>

                            <div class="form-field">
                                <label>Email Address *</label>
                                <input type="email" name="email" class="form-control"
                                    value="<?= htmlspecialchars($admin['email'] ?? '') ?>" required
                                    placeholder="admin@example.com">
                            </div>

                            <div class="form-field" style="margin-top:1.25rem">
                                <button type="submit" name="update_profile" class="btn-purple full"><i
                                        class="fas fa-save"></i> Save Profile Details</button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Right Column: Security & Password -->
                <div class="panel">
                    <div class="panel-header">
                        <h3><i class="fas fa-lock card-title-icon"></i> Security & Password</h3>
                    </div>
                    <div class="panel-body">
                        <form method="POST">
                            <div class="form-field">
                                <label>Current Password *</label>
                                <div style="position:relative">
                                    <input type="password" name="current_password" id="adm_pw1" class="form-control" required placeholder="Enter current password" style="padding-right:2.5rem">
                                    <button type="button" onclick="togglePw('adm_pw1',this)" style="position:absolute;right:0.75rem;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:#9CA3AF;font-size:0.9rem;padding:0"><i class="fas fa-eye"></i></button>
                                </div>
                            </div>

                            <div class="form-field">
                                <label>New Password *</label>
                                <div style="position:relative">
                                    <input type="password" name="new_password" id="adm_pw2" class="form-control" required minlength="8"
                                        pattern="(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}"
                                        title="At least 8 characters with uppercase, lowercase, and a number"
                                        placeholder="Min 8 chars, uppercase, lowercase, number" style="padding-right:2.5rem">
                                    <button type="button" onclick="togglePw('adm_pw2',this)" style="position:absolute;right:0.75rem;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:#9CA3AF;font-size:0.9rem;padding:0"><i class="fas fa-eye"></i></button>
                                </div>
                                <small style="font-size:0.75rem; color:#6b7280; margin-top:3px; display:block;">At least 8 characters with uppercase, lowercase, and a number</small>
                            </div>

                            <div class="form-field">
                                <label>Confirm New Password *</label>
                                <div style="position:relative">
                                    <input type="password" name="confirm_password" id="adm_pw3" class="form-control" required minlength="8" placeholder="Re-type new password" style="padding-right:2.5rem">
                                    <button type="button" onclick="togglePw('adm_pw3',this)" style="position:absolute;right:0.75rem;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:#9CA3AF;font-size:0.9rem;padding:0"><i class="fas fa-eye"></i></button>
                                </div>
                            </div>

                            <div class="form-field" style="margin-top:1.25rem">
                                <button type="submit" name="change_password" class="btn-purple full"
                                    style="background:#4F8CFF;"><i class="fas fa-key"></i> Update Password</button>
                            </div>
                        </form>
                    </div>
                </div>

            </div>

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
</script>
</body>

</html>