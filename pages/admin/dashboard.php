<?php
session_start();
include __DIR__ . '/../../config/db.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
  header("Location: /capstone/pages/auth/login.php");
  exit();
}

$tc = $conn->query("SELECT COUNT(*) c FROM users WHERE role='teacher'")->fetch_assoc()['c'];
$sc = $conn->query("SELECT COUNT(*) c FROM users WHERE role='student'")->fetch_assoc()['c'];
$sec_count = $conn->query("SELECT COUNT(DISTINCT grade_section) c FROM users WHERE role='student'")->fetch_assoc()['c'];

// New Teachers (last 10)
$new_teachers = $conn->query("SELECT id,username,fullname FROM users WHERE role='teacher' ORDER BY id DESC LIMIT 10");

// Students per section – up to 5 bars
$bar_data = [];
$br = $conn->query(
  "SELECT grade_section lbl, COUNT(*) cnt FROM users
   WHERE role='student' AND grade_section IS NOT NULL AND grade_section != ''
   GROUP BY grade_section ORDER BY cnt DESC LIMIT 5"
);
if ($br && $br->num_rows > 0) {
  while ($row = $br->fetch_assoc())
    $bar_data[] = $row;
} else {
  $bar_data[] = ['lbl' => 'All', 'cnt' => (int) $sc];
}
$bar_max = max(array_column($bar_data, 'cnt') ?: [1]);
?><!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Admin Dashboard – VB Explorer</title>
  <?php include __DIR__ . '/includes/admin_style.php'; ?>
  <style>
    /* ── Top row grid: stat cards left + bar graph right ── */
    .dash-top {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 1.25rem;
      margin-bottom: 1.25rem;
      align-items: start
    }

    .dash-stat-group {
      display: flex;
      flex-direction: column;
      gap: .75rem
    }

    /* Stat cards stacked vertically on left or use grid */
    .stat-cards-col {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: .75rem
    }

    /* Bar graph panel */
    .bar-panel {
      background: #fff;
      border-radius: 14px;
      border: 1.5px solid #E6E9FF;
      box-shadow: 0 2px 12px rgba(106, 90, 224, .08);
      padding: 1.1rem 1.25rem;
      height: 100%
    }

    .bar-panel-title {
      font-size: .82rem;
      font-weight: 700;
      color: #14172B;
      margin-bottom: .85rem;
      display: flex;
      align-items: center;
      gap: .4rem
    }

    .bar-panel-title i {
      color: #6A5AE0
    }

    .bar-grid {
      display: flex;
      align-items: flex-end;
      gap: .6rem;
      height: 110px
    }

    .bar-col {
      display: flex;
      flex-direction: column;
      align-items: center;
      flex: 1;
      height: 100%
    }

    .bar-track {
      flex: 1;
      display: flex;
      align-items: flex-end;
      width: 100%
    }

    .bar-fill {
      width: 100%;
      border-radius: 6px 6px 0 0;
      background: linear-gradient(180deg, #6A5AE0, #4F8CFF);
      min-height: 4px;
      position: relative;
      transition: height .4s ease
    }

    .bar-val {
      position: absolute;
      top: -18px;
      left: 50%;
      transform: translateX(-50%);
      font-size: .62rem;
      font-weight: 700;
      color: #6A5AE0;
      white-space: nowrap
    }

    .bar-lbl {
      font-size: .62rem;
      color: #5A5980;
      margin-top: .35rem;
      font-weight: 600;
      text-align: center
    }

    /* ── Bottom row: quick links left, new teachers right ── */
    .dash-bottom {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 1.25rem;
      margin-bottom: 1.25rem
    }

    /* Quick links slim */
    .ql-list {
      display: flex;
      flex-direction: column;
      gap: .5rem
    }

    .ql-link {
      display: flex;
      align-items: center;
      gap: .55rem;
      padding: .38rem .85rem;
      background: #F3F0FF;
      color: #6A5AE0;
      border-radius: 8px;
      font-size: .8rem;
      font-weight: 600;
      text-decoration: none;
      transition: background .2s
    }

    .ql-link:hover {
      background: #E6E9FF
    }

    .ql-link i {
      font-size: .78rem;
      width: 14px;
      text-align: center
    }

    /* New teacher cards – scrollable, max 3 visible */
    .nt-cards {
      display: flex;
      flex-direction: column;
      gap: .55rem;
      max-height: 180px;
      overflow-y: auto;
      padding-right: .25rem
    }

    .nt-cards::-webkit-scrollbar {
      width: 4px
    }

    .nt-cards::-webkit-scrollbar-thumb {
      background: #E6E9FF;
      border-radius: 4px
    }

    .nt-card {
      display: flex;
      align-items: center;
      gap: .65rem;
      padding: .5rem .65rem;
      border-radius: 9px;
      background: #FAFAFF;
      border: 1px solid #E6E9FF
    }

    .nt-avatar {
      width: 32px;
      height: 32px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      color: #fff;
      font-weight: 700;
      font-size: .78rem;
      flex-shrink: 0
    }

    .nt-name {
      font-size: .78rem;
      font-weight: 700;
      color: #14172B
    }

    .nt-user {
      font-size: .68rem;
      color: #5A5980
    }
  </style>
</head>

<body>
  <?php include __DIR__ . '/includes/sidebar.php'; ?>
  <div class="main">
    <div class="topbar">
      <div style="font-size:.95rem;font-weight:700;color:#14172B">Admin Dashboard</div>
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

      <!-- ── ROW 1: Stat cards (left) + Bar graph (right) ── -->
      <div class="dash-top">

        <!-- Left: 3 stat cards in a 3-col mini-grid -->
        <div class="stat-cards-col">
          <div class="stat-card"><i class="fas fa-chalkboard-teacher"></i>
            <div class="value"><?= $tc ?></div>
            <div class="label">Teachers</div>
            <div class="sub">Registered</div>
          </div>
          <div class="stat-card"><i class="fas fa-user-graduate"></i>
            <div class="value"><?= $sc ?></div>
            <div class="label">Students</div>
            <div class="sub">Total enrolled</div>
          </div>
          <div class="stat-card"><i class="fas fa-users"></i>
            <div class="value"><?= $sec_count ?></div>
            <div class="label">Sections</div>
            <div class="sub">Active</div>
          </div>
        </div>

        <!-- Right: Bar graph panel -->
        <div class="bar-panel">
          <div class="bar-panel-title"><i class="fas fa-chart-bar"></i> Students per Section</div>
          <div class="bar-grid">
            <?php foreach ($bar_data as $bd):
              $pct = $bar_max > 0 ? round(($bd['cnt'] / $bar_max) * 100) : 0;
              $h = max(4, round(($pct / 100) * 90)); ?>
              <div class="bar-col">
                <div class="bar-track">
                  <div class="bar-fill" style="height:<?= $h ?>px">
                    <span class="bar-val"><?= $bd['cnt'] ?></span>
                  </div>
                </div>
                <div class="bar-lbl"><?= htmlspecialchars($bd['lbl']) ?></div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

      </div><!-- /dash-top -->

      <!-- ── ROW 2: Quick Links (left) + New Teachers (right) ── -->
      <div class="dash-bottom">

        <!-- Quick Links -->
        <div class="panel">
          <div class="panel-header">
            <h3><i class="fas fa-bolt"></i> Quick Links</h3>
          </div>
          <div class="panel-body ql-list">
            <a href="/capstone/pages/admin/create_teacher.php" class="ql-link"><i class="fas fa-user-plus"></i> Create
              Teacher Account</a>
            <a href="/capstone/pages/admin/teachers.php" class="ql-link"><i class="fas fa-chalkboard-teacher"></i> View
              Registered Teachers</a>
            <a href="/capstone/pages/admin/students.php" class="ql-link"><i class="fas fa-user-graduate"></i> View All
              Students</a>
            <a href="/capstone/pages/admin/sections.php" class="ql-link"><i class="fas fa-users"></i> Students by
              Section</a>
          </div>
        </div>

        <!-- New Teachers -->
        <div class="panel">
          <div class="panel-header">
            <h3><i class="fas fa-user-plus"></i> New Teachers</h3>
            <a href="/capstone/pages/admin/teachers.php"
              style="font-size:.75rem;font-weight:600;color:#6A5AE0;text-decoration:none">View all →</a>
          </div>
          <div class="panel-body" style="padding-bottom:1.15rem">
            <div class="nt-cards">
              <?php
              $nt_colors = ['#6A5AE0', '#4F8CFF', '#7B61FF', '#2563eb', '#be185d'];
              $i = 0;
              if ($new_teachers && $new_teachers->num_rows > 0):
                while ($nt = $new_teachers->fetch_assoc()):
                  $init = strtoupper(substr($nt['fullname'], 0, 1));
                  $col = $nt_colors[$i++ % count($nt_colors)]; ?>
                  <div class="nt-card">
                    <div class="nt-avatar" style="background:<?= $col ?>"><?= $init ?></div>
                    <div>
                      <div class="nt-name"><?= htmlspecialchars($nt['fullname']) ?></div>
                      <div class="nt-user">@<?= htmlspecialchars($nt['username']) ?></div>
                    </div>
                  </div>
                <?php endwhile; else: ?>
                <p style="color:#9ca3af;font-size:.82rem">No teachers yet.</p>
              <?php endif; ?>
            </div>
          </div>
        </div>

      </div><!-- /dash-bottom -->

      <p style="text-align:center;color:#9ca3af;font-size:.73rem;margin-top:.5rem">© 2024 VB Explorer Academic
        Excellence Portal.</p>
    </div>
  </div>
</body>

</html>