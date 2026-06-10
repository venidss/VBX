<?php
session_start();
include __DIR__ . '/../../config/db.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') { header("Location: /capstone/pages/auth/login.php"); exit(); }
$tc = $conn->query("SELECT COUNT(*) c FROM users WHERE role='teacher'")->fetch_assoc()['c'];
$sc = $conn->query("SELECT COUNT(*) c FROM users WHERE role='student'")->fetch_assoc()['c'];
$sec_count = $conn->query("SELECT COUNT(DISTINCT grade_section) c FROM users WHERE role='student'")->fetch_assoc()['c'];
?><!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin Dashboard – VB Explorer</title>
<?php include __DIR__.'/includes/admin_style.php'; ?>
</head><body>
<?php include __DIR__.'/includes/sidebar.php'; ?>
<div class="main">
  <div class="topbar">
    <div style="font-size:.95rem;font-weight:700;color:#1a1a2e">Admin Dashboard</div>
    <div class="topbar-right">
      <div class="admin-info"><strong>Admin User</strong><span>System Administrator</span></div>
      <div class="av">A</div>
      <a href="/capstone/pages/auth/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
  </div>
  <div class="content">
    <div class="page-head">
      <h1>Admin Dashboard</h1>
      <p>Welcome back to VB Explorer Academic Management Portal.</p>
    </div>
    <div class="stat-cards">
      <div class="stat-card"><i class="fas fa-chalkboard-teacher"></i><div class="value"><?= $tc ?></div><div class="label">Teachers</div><div class="sub">Registered accounts</div></div>
      <div class="stat-card"><i class="fas fa-user-graduate"></i><div class="value"><?= $sc ?></div><div class="label">Students</div><div class="sub">Total enrolled</div></div>
      <div class="stat-card"><i class="fas fa-users"></i><div class="value"><?= $sec_count ?></div><div class="label">Sections</div><div class="sub">Active sections</div></div>
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.25rem">
      <div class="panel">
        <div class="panel-header"><h3><i class="fas fa-bolt"></i> Quick Links</h3></div>
        <div class="panel-body" style="display:flex;flex-direction:column;gap:.6rem">
          <a href="/capstone/pages/admin/create_teacher.php" class="btn-green"><i class="fas fa-user-plus"></i> Create Teacher Account</a>
          <a href="/capstone/pages/admin/teachers.php"       class="btn-green"><i class="fas fa-chalkboard-teacher"></i> View Registered Teachers</a>
          <a href="/capstone/pages/admin/students.php"       class="btn-green"><i class="fas fa-user-graduate"></i> View All Students</a>
          <a href="/capstone/pages/admin/sections.php"       class="btn-green"><i class="fas fa-users"></i> Students by Section</a>
        </div>
      </div>
      <div class="panel">
        <div class="panel-header"><h3><i class="fas fa-clock"></i> Recent Teachers</h3></div>
        <div class="tbl-wrap">
          <table>
            <thead><tr><th>ID</th><th>Username</th><th>Full Name</th></tr></thead>
            <tbody>
            <?php $rows=$conn->query("SELECT id,username,fullname FROM users WHERE role='teacher' ORDER BY id DESC LIMIT 5");
            while($r=$rows->fetch_assoc()): ?>
            <tr><td><?=$r['id']?></td><td><?=htmlspecialchars($r['username'])?></td><td><?=htmlspecialchars($r['fullname'])?></td></tr>
            <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
    <p style="text-align:center;color:#9ca3af;font-size:.73rem;margin-top:2rem">© 2024 VB Explorer Academic Excellence Portal. System Version 2.1.0-Emerald.</p>
  </div>
</div>
</body></html>
