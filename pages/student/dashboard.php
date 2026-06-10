<?php
session_start();
include __DIR__ . '/../../config/db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') { header("Location: /capstone/pages/auth/login.php"); exit(); }

$student_id = $_SESSION['user_id'];

// User info
$u = $conn->prepare("SELECT fullname, grade_section, student_number FROM users WHERE id=?");
$u->bind_param("i", $student_id); $u->execute();
$uRow = $u->get_result()->fetch_assoc();
$student_name = $uRow['fullname']       ?? 'Student';
$student_sec  = $uRow['grade_section']  ?? '';
$student_num  = $uRow['student_number'] ?? '';
$nameParts    = explode(' ', trim($student_name));
$initials     = strtoupper(substr($nameParts[0],0,1).(isset($nameParts[1])?substr($nameParts[1],0,1):''));

// Counts
$courseCount = intval($conn->query("SELECT COUNT(*) c FROM enrollments WHERE student_id=$student_id")->fetch_assoc()['c']);


?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Dashboard – VB Explorer</title>
<?php include __DIR__.'/includes/sidebar.php'; ?>
<style>
/* Make main fill full height with no scroll */
html,body{height:100%;overflow:hidden}
.main{height:100vh;overflow:hidden;display:flex;flex-direction:column}
.topbar{flex-shrink:0}
.content{flex:1;padding:1.25rem 1.75rem;display:flex;flex-direction:column;gap:1rem;overflow:hidden}

/* Two-column layout fills remaining space */
.dash-body{display:grid;grid-template-columns:1fr 320px;gap:1rem;flex:1;min-height:0}

/* Left: stat cards stack */
.left-col{display:flex;flex-direction:column;gap:1rem}
.stat-card{background:#fff;border-radius:13px;padding:1.2rem 1.4rem;box-shadow:0 2px 10px rgba(0,0,0,.05);display:flex;align-items:center;gap:1rem;flex:1}
.stat-icon{width:48px;height:48px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:1.2rem;flex-shrink:0}
.stat-val{font-size:1.8rem;font-weight:700;color:#1a1a2e;line-height:1}
.stat-label{font-size:.73rem;color:#9ca3af;margin-top:.25rem;font-weight:500}

/* Right: profile fills height */
.profile-panel{background:#fff;border-radius:14px;box-shadow:0 2px 12px rgba(0,0,0,.06);display:flex;flex-direction:column;overflow:hidden}
.profile-header{padding:.9rem 1.25rem;border-bottom:1px solid #f3f4f6;display:flex;align-items:center;gap:.5rem;font-size:.92rem;font-weight:700;color:#1a1a2e;flex-shrink:0}
.profile-header i{color:#1a5c2a}
.profile-avatar-block{display:flex;flex-direction:column;align-items:center;padding:1.5rem 1.25rem;border-bottom:1px solid #f3f4f6;flex-shrink:0}
.big-avatar{width:70px;height:70px;border-radius:50%;background:linear-gradient(135deg,#86efac,#4ade80);display:flex;align-items:center;justify-content:center;font-size:1.6rem;font-weight:700;color:#1a5c2a;margin-bottom:.65rem}
.profile-name{font-size:1rem;font-weight:700;color:#1a1a2e}
.profile-sec{font-size:.78rem;color:#9ca3af;margin-top:.15rem}
.profile-fields{padding:.5rem 1.25rem;display:flex;flex-direction:column;flex:1;justify-content:center;gap:.1rem}
.pf-row{display:flex;justify-content:space-between;font-size:.84rem;padding:.75rem 0;border-bottom:1px solid #f9f9f9}
.pf-row:last-child{border:none}
.pf-label{color:#9ca3af;font-weight:500}
.pf-val{font-weight:600;color:#1a1a2e}
.profile-footer{padding:.85rem 1.25rem;border-top:1px solid #f3f4f6;text-align:center;font-size:.72rem;color:#9ca3af;flex-shrink:0}
</style>
</head><body>
<div class="main">
  <div class="topbar">
    <div class="topbar-left">
      <h1>Dashboard</h1>
      <p>Welcome back, <?= htmlspecialchars($student_name) ?> 👋</p>
    </div>
    <a href="/capstone/pages/auth/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
  </div>
  <div class="content">
    <div class="dash-body">

      <!-- Left: metric cards -->
      <div class="left-col">
        <div class="stat-card">
          <div class="stat-icon" style="background:#dcfce7"><i class="fas fa-book-open" style="color:#1a5c2a"></i></div>
          <div><div class="stat-val"><?= $courseCount ?></div><div class="stat-label">Enrolled Courses</div></div>
        </div>

        <div class="stat-card">
          <div class="stat-icon" style="background:#ede9fe"><i class="fas fa-users" style="color:#7c3aed"></i></div>
          <div><div class="stat-val" style="font-size:1.1rem"><?= htmlspecialchars($student_sec ?: '—') ?></div><div class="stat-label">Section</div></div>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="background:#dbeafe"><i class="fas fa-id-card" style="color:#2563eb"></i></div>
          <div><div class="stat-val" style="font-size:1.1rem"><?= htmlspecialchars($student_num ?: '—') ?></div><div class="stat-label">Student Number</div></div>
        </div>
      </div>

      <!-- Right: profile -->
      <div class="profile-panel">
        <div class="profile-header"><i class="fas fa-user-circle"></i> My Profile</div>
        <div class="profile-avatar-block">
          <div class="big-avatar"><?= $initials ?></div>
          <div class="profile-name"><?= htmlspecialchars($student_name) ?></div>
          <div class="profile-sec"><?= htmlspecialchars($student_sec) ?></div>
        </div>
        <div class="profile-fields">
          <?php foreach([['Full Name',$student_name],['Section',$student_sec],['Student No.',$student_num]] as [$lbl,$val]): ?>
          <div class="pf-row">
            <span class="pf-label"><?= $lbl ?></span>
            <span class="pf-val"><?= htmlspecialchars($val ?: '—') ?></span>
          </div>
          <?php endforeach; ?>
        </div>
        <div class="profile-footer">© 2024 VB Explorer Student Portal</div>
      </div>

    </div>
  </div>
</div>
</body></html>
