<?php
session_start();
include __DIR__ . '/../../config/db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
  header("Location: " . BASE_URL . "pages/auth/login.php");
  exit();
}

$student_id = $_SESSION['user_id'];


// User info
$student_name = 'Student';
$student_sec = '';
$student_num = '';
$u = $conn->prepare("SELECT fullname, grade_section, student_number FROM users WHERE id=?");
if ($u) {
  $u->bind_param("i", $student_id);
  $u->execute();
  $res = $u->get_result();
  if ($res && $uRow = $res->fetch_assoc()) {
    $student_name = $uRow['fullname'] ?? 'Student';
    $student_sec = $uRow['grade_section'] ?? '';
    $student_num = $uRow['student_number'] ?? '';
  }
}
$nameParts = explode(' ', trim($student_name));
$initials = strtoupper(substr($nameParts[0], 0, 1) . (isset($nameParts[1]) ? substr($nameParts[1], 0, 1) : ''));



// Counts
$courseCount = 0;
$cRes = $conn->query("SELECT COUNT(*) c FROM enrollments WHERE student_id=" . intval($student_id));
if ($cRes && $cRow = $cRes->fetch_assoc()) {
  $courseCount = intval($cRow['c'] ?? 0);
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Dashboard – VB Explorer</title>
  <?php include __DIR__ . '/includes/sidebar.php'; ?>
  <style>
    .main {
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }

    .content {
      flex: 1;
      padding: 1.5rem 1.75rem;
      display: flex;
      flex-direction: column;
      gap: 1.25rem;
    }

    .dash-body {
      display: grid;
      grid-template-columns: 1fr 340px;
      gap: 1.25rem;
      align-items: start;
    }

    .left-col {
      display: flex;
      flex-direction: column;
      gap: 1.25rem;
    }

    .stats-row {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 1rem;
    }

    .stat-card {
      background: #fff;
      border-radius: 14px;
      padding: 1.2rem 1.4rem;
      box-shadow: 0 2px 12px rgba(106, 90, 224, .06);
      border: 1.5px solid #E6E9FF;
      display: flex;
      align-items: center;
      gap: 1rem;
    }

    .stat-icon {
      width: 48px;
      height: 48px;
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.2rem;
      flex-shrink: 0;
    }

    .stat-val {
      font-size: 1.6rem;
      font-weight: 700;
      color: #14172B;
      line-height: 1.2;
    }

    .stat-label {
      font-size: .75rem;
      color: #5A5980;
      margin-top: .2rem;
      font-weight: 500;
    }



    .profile-panel {
      background: #fff;
      border-radius: 14px;
      box-shadow: 0 2px 12px rgba(106, 90, 224, .06);
      border: 1.5px solid #E6E9FF;
      display: flex;
      flex-direction: column;
      overflow: hidden;
      width: 100%;
      max-width: 100%;
      box-sizing: border-box;
    }

    .profile-header {
      padding: 1rem 1.25rem;
      border-bottom: 1px solid #E6E9FF;
      display: flex;
      align-items: center;
      gap: .5rem;
      font-size: .92rem;
      font-weight: 700;
      color: #14172B;
    }

    .profile-header i {
      color: #6A5AE0;
    }

    .profile-avatar-block {
      display: flex;
      flex-direction: column;
      align-items: center;
      padding: 1.5rem 1.25rem;
      border-bottom: 1px solid #f3f4f6;
      text-align: center;
    }

    .big-avatar {
      width: 72px;
      height: 72px;
      border-radius: 50%;
      background: linear-gradient(135deg, #F3F0FF, #E6E9FF);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.6rem;
      font-weight: 700;
      color: #6A5AE0;
      margin-bottom: .65rem;
    }

    .profile-name {
      font-size: 1rem;
      font-weight: 700;
      color: #14172B;
      word-break: break-word;
    }

    .profile-sec {
      font-size: .78rem;
      color: #5A5980;
      margin-top: .15rem;
      word-break: break-word;
    }

    .profile-fields {
      padding: 1rem 1.25rem;
      display: flex;
      flex-direction: column;
      gap: .75rem;
    }

    .pf-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 0.75rem;
      font-size: .84rem;
      padding-bottom: .75rem;
      border-bottom: 1px solid #f9f9f9;
    }

    .pf-row:last-child {
      border: none;
      padding-bottom: 0;
    }

    .pf-label {
      color: #5A5980;
      font-weight: 500;
      flex-shrink: 0;
    }

    .pf-val {
      font-weight: 600;
      color: #14172B;
      text-align: right;
      word-break: break-word;
      min-width: 0;
    }

    .profile-footer {
      padding: .85rem 1.25rem;
      border-top: 1px solid #f3f4f6;
      text-align: center;
      font-size: .72rem;
      color: #9ca3af;
    }

    /* ── MOBILE RESPONSIVE ── */
    @media (max-width: 768px) {
      .content {
        padding: 1rem;
      }

      .dash-body {
        grid-template-columns: 1fr;
      }

      .profile-panel {
        order: -1;
      }

      .stats-row {
        grid-template-columns: 1fr;
      }

    }
  </style>
</head>

<body>
  <div class="main">
    <div class="topbar">
      <div class="topbar-left">
        <h1>Dashboard</h1>
        <p>Welcome back, <?= htmlspecialchars($student_name) ?> 👋</p>
      </div>
    </div>
    <div class="content">
      <div class="dash-body">

        <!-- Metric cards & enroll box (Primary Column) -->
        <div class="left-col">
          <div class="stats-row">
            <div class="stat-card">
              <div class="stat-icon" style="background:#F3F0FF"><i class="fas fa-book-open" style="color:#6A5AE0"></i>
              </div>
              <div>
                <div class="stat-val"><?= $courseCount ?></div>
                <div class="stat-label">Enrolled Courses</div>
              </div>
            </div>

            <div class="stat-card">
              <div class="stat-icon" style="background:#ede9fe"><i class="fas fa-users" style="color:#7c3aed"></i></div>
              <div>
                <div class="stat-val" style="font-size:1.1rem"><?= htmlspecialchars($student_sec ?: '—') ?></div>
                <div class="stat-label">Section</div>
              </div>
            </div>
          </div>


        </div>

        <!-- Profile Panel (Side Column on Desktop, Top on Mobile) -->
        <div class="profile-panel">
          <div class="profile-header"><i class="fas fa-user-circle"></i> My Profile</div>
          <div class="profile-avatar-block">
            <div class="big-avatar"><?= $initials ?></div>
            <div class="profile-name"><?= htmlspecialchars($student_name) ?></div>
            <div class="profile-sec"><?= htmlspecialchars($student_sec) ?></div>
          </div>
          <div class="profile-fields">
            <?php foreach ([['Full Name', $student_name], ['Section', $student_sec]] as [$lbl, $val]): ?>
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
</body>

</html>