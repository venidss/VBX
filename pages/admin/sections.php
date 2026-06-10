<?php
session_start();
include __DIR__ . '/../../config/db.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') { header("Location: /capstone/pages/auth/login.php"); exit(); }

$sections = $conn->query("SELECT grade_section, COUNT(*) cnt FROM users WHERE role='student' GROUP BY grade_section ORDER BY grade_section");
$total_students = intval($conn->query("SELECT COUNT(*) c FROM users WHERE role='student'")->fetch_assoc()['c']);
$secRows = [];
$maxCount = 1;
while ($s = $sections->fetch_assoc()) { $secRows[] = $s; $maxCount = max($maxCount, $s['cnt']); }

$icons  = ['fa-star','fa-bolt','fa-graduation-cap','fa-fire','fa-leaf','fa-gem','fa-trophy'];
$colors_bar = ['#1a5c2a','#2563eb','#7c3aed','#b45309','#be185d','#0891b2','#059669'];
?><!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Students by Section – VB Explorer Admin</title>
<?php include __DIR__.'/includes/admin_style.php'; ?>
<style>
.sec-cards-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:1rem;padding:1.25rem}
.sec-card{background:#fff;border:1.5px solid #f3f4f6;border-radius:13px;padding:1.2rem 1.3rem;position:relative;overflow:hidden;transition:box-shadow .2s,border-color .2s}
.sec-card:hover{box-shadow:0 6px 20px rgba(0,0,0,.1);border-color:#1a5c2a}
.sec-card .s-label{font-size:.65rem;text-transform:uppercase;letter-spacing:.1em;color:#9ca3af;font-weight:600}
.sec-card .s-name{font-size:1.05rem;font-weight:700;color:#1a1a2e;margin:.15rem 0 .6rem}
.sec-card .s-count{font-size:1.8rem;font-weight:700;color:#1a5c2a;line-height:1}
.sec-card .s-sub{font-size:.72rem;color:#9ca3af;margin-left:.3rem}
.sec-card .s-bar{height:4px;background:#e5e7eb;border-radius:4px;margin-top:.85rem}
.sec-card .s-bar-fill{height:100%;border-radius:4px}
.sec-card .s-icon{position:absolute;right:.9rem;top:.85rem;font-size:1.2rem;opacity:.15}
.sec-card .view-link{display:inline-flex;align-items:center;gap:.3rem;margin-top:.75rem;font-size:.78rem;font-weight:600;color:#1a5c2a;text-decoration:none}
.sec-card .view-link:hover{text-decoration:underline}
.quick-new{background:#1a5c2a;border-radius:13px;padding:1.2rem 1.3rem;color:#fff;display:flex;flex-direction:column;justify-content:space-between}
.quick-new .q-label{font-size:.65rem;text-transform:uppercase;letter-spacing:.1em;opacity:.7;font-weight:600}
.quick-new h4{font-size:1.1rem;font-weight:700;margin:.25rem 0 1rem}
.quick-new .btn-new{width:100%;padding:.6rem;background:#fff;color:#1a5c2a;border:none;border-radius:8px;font-size:.82rem;font-weight:700;font-family:'Inter',sans-serif;cursor:pointer;transition:opacity .2s}
.quick-new .btn-new:hover{opacity:.88}
/* Per-section student list */
.sec-detail{margin-bottom:1.25rem}
</style>
</head><body>
<?php include __DIR__.'/includes/sidebar.php'; ?>
<div class="main">
  <div class="topbar">
    <div style="font-size:.95rem;font-weight:700;color:#1a1a2e"><i class="fas fa-users" style="color:#1a5c2a;margin-right:.4rem"></i> Students by Section</div>
    <div class="topbar-right">
      <div class="admin-info"><strong>Admin User</strong><span>System Administrator</span></div>
      <div class="av">A</div>
      <a href="/capstone/pages/auth/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
  </div>
  <div class="content">
    <div class="page-head">
      <h1>Students Grouped by Section</h1>
      <p>Overview of all sections and their enrolled students. Total: <strong><?= $total_students ?></strong> students.</p>
    </div>

    <!-- Section summary cards -->
    <div class="panel" style="margin-bottom:1.25rem">
      <div class="panel-header"><h3><i class="fas fa-th-large"></i> Section Overview</h3></div>
      <div class="sec-cards-grid">
        <?php foreach ($secRows as $idx => $s):
          $pct   = round(($s['cnt']/$maxCount)*100);
          $icon  = $icons[$idx % count($icons)];
          $color = $colors_bar[$idx % count($colors_bar)]; ?>
        <div class="sec-card">
          <i class="fas <?= $icon ?> s-icon"></i>
          <div class="s-label">Section</div>
          <div class="s-name"><?= htmlspecialchars($s['grade_section']) ?></div>
          <div><span class="s-count"><?= $s['cnt'] ?></span><span class="s-sub">Active Students</span></div>
          <div class="s-bar"><div class="s-bar-fill" style="width:<?= $pct ?>%;background:<?= $color ?>"></div></div>
          <a href="/capstone/pages/admin/students.php?section=<?= urlencode($s['grade_section']) ?>" class="view-link"><i class="fas fa-eye"></i> View Students</a>
        </div>
        <?php endforeach; ?>
        <div class="quick-new">
          <div>
            <div class="q-label">Quick Action</div>
            <h4>New Section</h4>
          </div>
          <button class="btn-new"><i class="fas fa-plus"></i> Create Section</button>
        </div>
      </div>
    </div>

    <!-- Detailed list per section -->
    <?php foreach ($secRows as $s):
      $stmt = $conn->prepare("SELECT id, fullname, student_number FROM users WHERE role='student' AND grade_section=? ORDER BY fullname");
      $stmt->bind_param("s", $s['grade_section']); $stmt->execute();
      $studs = $stmt->get_result();
      $sec = strtolower($s['grade_section']);
      $secClass = in_array($sec,['luna','rizal','palma','mabini','bonifacio'])?"sec-$sec":"sec-default";
    ?>
    <div class="panel sec-detail">
      <div class="panel-header">
        <h3><i class="fas fa-users"></i> <?= htmlspecialchars($s['grade_section']) ?></h3>
        <span class="badge-pill badge-green"><?= $s['cnt'] ?> Students</span>
      </div>
      <div class="tbl-wrap">
        <table>
          <thead><tr><th>ID</th><th>Full Name</th><th>Student #</th><th>Section</th><th>Action</th></tr></thead>
          <tbody>
          <?php $colors=['#1a5c2a','#2563eb','#7c3aed','#b45309','#be185d']; $ci=0;
          while($r=$studs->fetch_assoc()):
            $init=strtoupper(substr($r['fullname'],0,1).(strpos($r['fullname'],' ')!==false?substr($r['fullname'],strpos($r['fullname'],' ')+1,1):''));
            $color=$colors[$ci++%count($colors)]; ?>
          <tr>
            <td><?=$r['id']?></td>
            <td style="display:flex;align-items:center"><span class="av-init" style="background:<?=$color?>"><?=$init?></span><?=htmlspecialchars($r['fullname'])?></td>
            <td><?=htmlspecialchars($r['student_number']??'')?></td>
            <td><span class="sec-badge <?=$secClass?>"><?=htmlspecialchars($s['grade_section'])?></span></td>
            <td><button onclick="openEditModal(<?=$r['id']?>)" class="link-green" style="background:none;border:none;cursor:pointer;font-family:'Inter',sans-serif;font-size:.8rem;font-weight:600;padding:0">Edit profile</button></td>
          </tr>
          <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php endforeach; ?>

    <p style="text-align:center;color:#9ca3af;font-size:.73rem;margin-top:.5rem">© 2024 VB Explorer Academic Excellence Portal.</p>
  </div>
</div>
<?php include __DIR__.'/includes/edit_modal.php'; ?>
</body></html>
