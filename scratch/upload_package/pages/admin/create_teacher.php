<?php
session_start();
include __DIR__ . '/../../config/db.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
  header("Location: " . BASE_URL . "pages/auth/login.php");
  exit();
}
$msg = $_SESSION['teacher_msg'] ?? '';
$msgT = $_SESSION['teacher_type'] ?? '';
unset($_SESSION['teacher_msg'], $_SESSION['teacher_type']);
?><!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Create Teacher – VB Explorer Admin</title>
  <?php include __DIR__ . '/includes/admin_style.php'; ?>
  <style>
    .content {
      display: flex;
      align-items: center;
      justify-content: center;
      min-height: calc(100vh - 65px);
    }

    .teacher-container {
      width: 80%;
      min-width: 320px;
      margin: auto;
    }

    .teacher-form-wrap {
      max-width: 100%;
      margin: 0;
      min-height: 480px;
      display: flex;
      flex-direction: column;
    }

    .teacher-form-wrap .panel-body {
      flex: 1;
      display: flex;
      flex-direction: column;
      justify-content: center;
      padding: 2.25rem 2.5rem;
    }

    .teacher-form-wrap .form-field {
      margin-bottom: 1.5rem;
    }

    .form-field input {
      padding: .85rem 1.1rem !important;
      border: 2px solid #e5e7eb !important;
      font-size: .9rem !important;
    }

    .form-field input:focus {
      border-color: #6A5AE0 !important;
    }

    .form-field label {
      font-weight: 700 !important;
    }

    .btn-green {
      padding: .85rem 1.5rem !important;
      font-size: .95rem !important;
    }
  </style>
</head>

<body>
  <?php include __DIR__ . '/includes/sidebar.php'; ?>
  <div class="main">
    <div class="topbar">
      <div style="font-size:.95rem;font-weight:700;color:#14172B"><i class="fas fa-user-plus"
          style="color:#6A5AE0;margin-right:.4rem"></i> Create Teacher Account</div>
      <div class="topbar-right">
        <div class="admin-info"><strong>Admin User</strong><span>System Administrator</span></div>
        <div class="av">A</div>
        <a href="<?= BASE_URL ?>pages/auth/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
      </div>
    </div>
    <div class="content">
      <div class="teacher-container">
        <div class="page-head" style="text-align: center; margin-bottom: 1.5rem;">
          <h1>Create Teacher Account</h1>
          <p>Add a new teacher to the VB Explorer system.</p>
        </div>
        <?php if ($msg): ?>
          <div class="flash <?= $msgT ?>"><i
              class="fas fa-<?= $msgT === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
            <?= htmlspecialchars($msg) ?>
          </div>
        <?php endif; ?>
        <div class="panel teacher-form-wrap">
          <div class="panel-header">
            <h3><i class="fas fa-user-plus"></i> Teacher Information</h3>
          </div>
          <div class="panel-body">
            <form method="POST" action="<?= BASE_URL ?>handlers/add_teacher.php">
              <div class="form-field">
                <label>Full Name</label>
                <input type="text" name="fullname" placeholder="Enter teacher's full name" required>
              </div>
              <div class="form-field">
                <label>Username</label>
                <input type="text" name="username" placeholder="Enter username" required pattern="[A-Za-z0-9_]+"
                  title="Letters, numbers, underscores only">
              </div>
              <div class="form-field">
                <label>Email</label>
                <input type="email" name="email" placeholder="Enter teacher's email address" required maxlength="100"
                  autocomplete="email">
              </div>
              <div class="form-field">
                <label>Password</label>
                <div style="position:relative">
                  <input type="password" name="password" id="teacherPassword" placeholder="••••••••" required minlength="8"
                    pattern="(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}"
                    title="Must be at least 8 characters long and contain uppercase, lowercase, and a number."
                    style="padding-right:2.8rem !important;width:100%">
                  <button type="button" onclick="toggleTeacherPw()"
                    style="position:absolute;right:.85rem;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:#9ca3af;font-size:.95rem;padding:.2rem;display:flex;align-items:center;justify-content:center;transition:color .2s"
                    onmouseover="this.style.color='#6A5AE0'" onmouseout="this.style.color='#9ca3af'"
                    title="Show/Hide password" aria-label="Toggle password visibility">
                    <i class="fas fa-eye" id="teacherPwIcon"></i>
                  </button>
                </div>
                <small style="font-size:0.75rem; color:#6b7280; margin-top:4px; display:block;">Min 8 characters with uppercase, lowercase, and number</small>
              </div>
              <div style="margin-top:1.25rem">
                <button type="submit" class="btn-green full"><i class="fas fa-user-plus"></i> Add Teacher</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
  <script>
    function toggleTeacherPw() {
      const inp = document.getElementById('teacherPassword');
      const icon = document.getElementById('teacherPwIcon');
      if (inp.type === 'password') {
        inp.type = 'text';
        icon.className = 'fas fa-eye-slash';
      } else {
        inp.type = 'password';
        icon.className = 'fas fa-eye';
      }
    }
  </script>
</body>

</html>
