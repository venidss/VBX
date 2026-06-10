<?php
session_start();
include __DIR__ . '/../../config/db.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') { header("Location: /capstone/pages/auth/login.php"); exit(); }
$msg  = $_SESSION['teacher_msg']  ?? ''; $msgT = $_SESSION['teacher_type'] ?? '';
unset($_SESSION['teacher_msg'], $_SESSION['teacher_type']);
?><!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Create Teacher – VB Explorer Admin</title>
<?php include __DIR__.'/includes/admin_style.php'; ?>
<style>
.teacher-form-wrap{max-width:500px}
</style>
</head><body>
<?php include __DIR__.'/includes/sidebar.php'; ?>
<div class="main">
  <div class="topbar">
    <div style="font-size:.95rem;font-weight:700;color:#1a1a2e"><i class="fas fa-user-plus" style="color:#1a5c2a;margin-right:.4rem"></i> Create Teacher Account</div>
    <div class="topbar-right">
      <div class="admin-info"><strong>Admin User</strong><span>System Administrator</span></div>
      <div class="av">A</div>
      <a href="/capstone/pages/auth/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
  </div>
  <div class="content">
    <div class="page-head">
      <h1>Create Teacher Account</h1>
      <p>Add a new teacher to the VB Explorer system.</p>
    </div>
    <?php if ($msg): ?>
    <div class="flash <?= $msgT ?>"><i class="fas fa-<?= $msgT==='success'?'check-circle':'exclamation-circle' ?>"></i> <?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>
    <div class="panel teacher-form-wrap">
      <div class="panel-header"><h3><i class="fas fa-user-plus"></i> Teacher Information</h3></div>
      <div class="panel-body">
        <form method="POST" action="/capstone/handlers/add_teacher.php">
          <div class="form-field">
            <label>Full Name</label>
            <input type="text" name="fullname" placeholder="Enter teacher's full name" required>
          </div>
          <div class="form-field">
            <label>Username</label>
            <input type="text" name="username" placeholder="Enter username" required pattern="[A-Za-z0-9_]+" title="Letters, numbers, underscores only">
          </div>
          <div class="form-field">
            <label>Password</label>
            <input type="password" name="password" placeholder="••••••••" required minlength="6">
          </div>
          <div style="margin-top:1.25rem">
            <button type="submit" class="btn-green full"><i class="fas fa-user-plus"></i> Add Teacher</button>
          </div>
        </form>
      </div>
    </div>
    <!-- Recently added teachers -->
    <div class="panel teacher-form-wrap">
      <div class="panel-header"><h3><i class="fas fa-history"></i> Recently Added</h3></div>
      <div class="tbl-wrap">
        <table>
          <thead><tr><th>ID</th><th>Username</th><th>Full Name</th><th></th></tr></thead>
          <tbody>
          <?php $rows=$conn->query("SELECT id,username,fullname FROM users WHERE role='teacher' ORDER BY id DESC LIMIT 5");
          while($r=$rows->fetch_assoc()): ?>
          <tr>
            <td><?=$r['id']?></td>
            <td><?=htmlspecialchars($r['username'])?></td>
            <td><?=htmlspecialchars($r['fullname'])?></td>
            <td><a href="/capstone/pages/admin/edit_user.php?id=<?=$r['id']?>" class="edit-btn"><i class="fas fa-pen"></i></a></td>
          </tr>
          <?php endwhile; ?>
          </tbody>
        </table>
      </div>
      <div style="padding:.75rem 1.25rem">
        <a href="/capstone/pages/admin/teachers.php" class="link-green"><i class="fas fa-arrow-right"></i> View all teachers</a>
      </div>
    </div>
  </div>
</div>
</body></html>
