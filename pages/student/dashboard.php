<?php
session_start();
include __DIR__ . '/../../config/db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') { header("Location: /capstone/pages/auth/login.php"); exit(); }

$student_id = $_SESSION['user_id'];
$courseError   = '';
$courseSuccess = '';

// User info
$u = $conn->prepare("SELECT fullname, grade_section, student_number FROM users WHERE id=?");
$u->bind_param("i", $student_id); $u->execute();
$uRow = $u->get_result()->fetch_assoc();
$student_name = $uRow['fullname']       ?? 'Student';
$student_sec  = $uRow['grade_section']  ?? '';
$student_num  = $uRow['student_number'] ?? '';
$nameParts    = explode(' ', trim($student_name));
$initials     = strtoupper(substr($nameParts[0],0,1).(isset($nameParts[1])?substr($nameParts[1],0,1):''));

// Handle course code enrollment — strictly allowed only if student has NO enrolled course
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['course_code'])) {
    $cntStmt = $conn->prepare("SELECT COUNT(*) c FROM enrollments WHERE student_id = ?");
    $cntStmt->bind_param("i", $student_id);
    $cntStmt->execute();
    $cntRes = $cntStmt->get_result()->fetch_assoc();
    $currentCourseCount = intval($cntRes['c'] ?? 0);

    if ($currentCourseCount > 0) {
        $courseError = "You are already enrolled in a course. Multiple course enrollments are not allowed.";
    } else {
        $code = strtoupper(trim($_POST['course_code']));
        if (empty($code)) {
            $courseError = "Please enter a valid course code.";
        } else {
            $cStmt = $conn->prepare("SELECT id, course_name FROM courses WHERE UPPER(code) = ?");
            $cStmt->bind_param("s", $code);
            $cStmt->execute();
            $cRes = $cStmt->get_result();

            if ($cRes->num_rows === 0) {
                $courseError = "Course code '$code' not found. Please check with your teacher.";
            } else {
                $cRow = $cRes->fetch_assoc();
                $course_id = $cRow['id'];

                $ins = $conn->prepare("INSERT INTO enrollments (student_id, course_id) VALUES (?, ?)");
                $ins->bind_param("ii", $student_id, $course_id);
                if ($ins->execute()) {
                    $courseSuccess = "Successfully enrolled in course: " . htmlspecialchars($cRow['course_name']);
                } else {
                    $courseError = "Failed to enroll. Database error.";
                }
            }
        }
    }
}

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
.content{flex:1;padding:1.25rem 1.75rem;display:flex;flex-direction:column;gap:1rem;overflow:y-auto}

/* Two-column layout fills remaining space */
.dash-body{display:grid;grid-template-columns:1fr 320px;gap:1rem;flex:1;min-height:0}

/* Left: stat cards stack */
.left-col{display:flex;flex-direction:column;gap:1rem}
.stat-card{background:#fff;border-radius:13px;padding:1.2rem 1.4rem;box-shadow:0 2px 10px rgba(0,0,0,.05);display:flex;align-items:center;gap:1rem}
.stat-icon{width:48px;height:48px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:1.2rem;flex-shrink:0}
.stat-val{font-size:1.8rem;font-weight:700;color:#14172B;line-height:1}
.stat-label{font-size:.73rem;color:#9ca3af;margin-top:.25rem;font-weight:500}

.enroll-card{background:#fff;border-radius:13px;padding:1.2rem 1.4rem;box-shadow:0 2px 10px rgba(0,0,0,.05);border:1.5px solid #E6E9FF}
.enroll-card h4{font-size:.92rem;font-weight:700;color:#14172B;margin-bottom:.5rem;display:flex;align-items:center;gap:.5rem}
.enroll-card h4 i{color:#6A5AE0}
.enroll-input-row{display:flex;gap:.5rem;margin-top:.75rem}
.enroll-input-row input{flex:1;padding:.55rem .85rem;border:1.5px solid #e5e7eb;border-radius:8px;font-size:.85rem;outline:none}
.enroll-input-row input:focus{border-color:#6A5AE0}

/* Right: profile fills height */
.profile-panel{background:#fff;border-radius:14px;box-shadow:0 2px 12px rgba(0,0,0,.06);display:flex;flex-direction:column;overflow:hidden}
.profile-header{padding:.9rem 1.25rem;border-bottom:1px solid #E6E9FF;display:flex;align-items:center;gap:.5rem;font-size:.92rem;font-weight:700;color:#14172B;flex-shrink:0}
.profile-header i{color:#6A5AE0}
.profile-avatar-block{display:flex;flex-direction:column;align-items:center;padding:1.5rem 1.25rem;border-bottom:1px solid #f3f4f6;flex-shrink:0}
.big-avatar{width:70px;height:70px;border-radius:50%;background:linear-gradient(135deg,#F3F0FF,#E6E9FF);display:flex;align-items:center;justify-content:center;font-size:1.6rem;font-weight:700;color:#6A5AE0;margin-bottom:.65rem}
.profile-name{font-size:1rem;font-weight:700;color:#1a1a2e}
.profile-sec{font-size:.78rem;color:#9ca3af;margin-top:.15rem}
.profile-fields{padding:.5rem 1.25rem;display:flex;flex-direction:column;flex:1;justify-content:center;gap:.1rem}
.pf-row{display:flex;justify-content:space-between;font-size:.84rem;padding:.75rem 0;border-bottom:1px solid #f9f9f9}
.pf-row:last-child{border:none}
.pf-label{color:#9ca3af;font-weight:500}
.pf-val{font-weight:600;color:#1a1a2e}
.profile-footer{padding:.85rem 1.25rem;border-top:1px solid #f3f4f6;text-align:center;font-size:.72rem;color:#9ca3af;flex-shrink:0}
/* ── MOBILE RESPONSIVE ── */
@media (max-width: 768px) {
    html,body{overflow:auto;height:auto}
    .main{height:auto;overflow:auto}
    .content{overflow:auto;padding:1rem}
    .dash-body{grid-template-columns:1fr}
    .left-col{overflow:visible}
    .enroll-input-row{flex-direction:column}
    .enroll-input-row input{width:100%}
    .profile-panel{margin-top:0}
    .stat-val{font-size:1.4rem}
}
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

      <!-- Left: metric cards & enroll box -->
      <div class="left-col">
        <div class="stat-card">
          <div class="stat-icon" style="background:#F3F0FF"><i class="fas fa-book-open" style="color:#6A5AE0"></i></div>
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

        <!-- Course Enrollment Card -->
        <div class="enroll-card">
          <h4><i class="fas fa-key"></i> Course Enrollment</h4>
          <?php if ($courseError): ?>
            <div class="flash error" style="margin-top:.5rem;"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($courseError) ?></div>
          <?php elseif ($courseSuccess): ?>
            <div class="flash success" style="margin-top:.5rem;"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($courseSuccess) ?></div>
          <?php endif; ?>

          <?php if ($courseCount > 0): ?>
            <div style="font-size:.82rem;color:#6b7280;margin-top:.4rem;display:flex;align-items:center;gap:.4rem;">
              <i class="fas fa-lock text-danger"></i> <span>You are already enrolled in a course. Multiple course enrollments are not allowed.</span>
            </div>
          <?php else: ?>
            <form method="POST" action="">
              <div class="enroll-input-row">
                <input type="text" name="course_code" placeholder="Enter course code to enroll..." required>
                <button type="submit" class="btn-green"><i class="fas fa-plus-circle"></i> Enroll</button>
              </div>
              <p style="font-size:.73rem;color:#9ca3af;margin-top:.5rem;"><i class="fas fa-info-circle"></i> Ask your teacher for your class code. Limit 1 course per student.</p>
            </form>
          <?php endif; ?>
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
