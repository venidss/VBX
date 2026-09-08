<?php
session_start();
include __DIR__ . '/../../config/db.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
  header("Location: " . BASE_URL . "pages/auth/login.php");
  exit();
}

$sections = $conn->query("
  SELECT s.name AS grade_section, COUNT(u.id) AS cnt 
  FROM sections s 
  LEFT JOIN users u ON u.grade_section = s.name AND u.role = 'student' 
  GROUP BY s.name 
  ORDER BY s.name
");
$total_students = intval($conn->query("SELECT COUNT(*) c FROM users WHERE role='student'")->fetch_assoc()['c']);
$secRows = [];
$maxCount = 1;
if ($sections) {
  while ($s = $sections->fetch_assoc()) {
    $secRows[] = $s;
    $maxCount = max($maxCount, $s['cnt']);
  }
}

$icons = ['fa-star', 'fa-bolt', 'fa-graduation-cap', 'fa-fire', 'fa-leaf', 'fa-gem', 'fa-trophy'];
$colors_bar = ['#6A5AE0', '#2563eb', '#7c3aed', '#b45309', '#be185d', '#0891b2', '#059669'];
?><!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Students by Section – VB Explorer Admin</title>
  <?php include __DIR__ . '/includes/admin_style.php'; ?>
  <style>
    .sec-cards-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
      gap: 1rem;
      padding: 1.25rem
    }

    .sec-card {
      background: #fff;
      border: 1.5px solid #f3f4f6;
      border-radius: 13px;
      padding: 1.2rem 1.3rem;
      position: relative;
      overflow: hidden;
      transition: box-shadow .2s, border-color .2s;
      cursor: pointer;
    }

    .sec-card:hover,
    .sec-card.active {
      box-shadow: 0 6px 20px rgba(106, 90, 224, .1);
      border-color: #6A5AE0
    }

    .sec-card.active {
      background: #F8F7FF;
      border-width: 2px;
    }

    .sec-card .s-label {
      font-size: .65rem;
      text-transform: uppercase;
      letter-spacing: .1em;
      color: #9ca3af;
      font-weight: 600
    }

    .sec-card .s-name {
      font-size: 1.05rem;
      font-weight: 700;
      color: #14172B;
      margin: .15rem 0 .6rem
    }

    .sec-card .s-count {
      font-size: 1.8rem;
      font-weight: 700;
      color: #6A5AE0;
      line-height: 1
    }

    .sec-card .s-sub {
      font-size: .72rem;
      color: #9ca3af;
      margin-left: .3rem
    }

    .sec-card .s-bar {
      height: 4px;
      background: #e5e7eb;
      border-radius: 4px;
      margin-top: .85rem
    }

    .sec-card .s-bar-fill {
      height: 100%;
      border-radius: 4px
    }

    .sec-card .s-icon {
      position: absolute;
      right: .9rem;
      top: .85rem;
      font-size: 1.2rem;
      opacity: .15
    }

    .sec-card .view-link {
      display: inline-flex;
      align-items: center;
      gap: .3rem;
      margin-top: .75rem;
      font-size: .78rem;
      font-weight: 600;
      color: #6A5AE0;
      text-decoration: none
    }

    .sec-card .view-link:hover {
      text-decoration: underline
    }

    .quick-new {
      background: linear-gradient(135deg, #6A5AE0, #4F8CFF);
      border-radius: 13px;
      padding: 1.2rem 1.3rem;
      color: #fff;
      display: flex;
      flex-direction: column;
      justify-content: space-between
    }

    .quick-new .q-label {
      font-size: .65rem;
      text-transform: uppercase;
      letter-spacing: .1em;
      opacity: .7;
      font-weight: 600
    }

    .quick-new h4 {
      font-size: 1.1rem;
      font-weight: 700;
      margin: .25rem 0 1rem
    }

    .quick-new .btn-new {
      width: 100%;
      padding: .6rem;
      background: #fff;
      color: #6A5AE0;
      border: none;
      border-radius: 8px;
      font-size: .82rem;
      font-weight: 700;
      font-family: 'Inter', sans-serif;
      cursor: pointer;
      transition: opacity .2s
    }

    .quick-new .btn-new:hover {
      opacity: .88
    }

    /* Per-section student list */
    .sec-detail {
      margin-bottom: 1.25rem
    }

    /* Create Section Modal */
    #createSectionModal {
      display: none;
      position: fixed;
      inset: 0;
      z-index: 9999;
      align-items: center;
      justify-content: center;
    }

    #createSectionModal.open {
      display: flex;
    }

    .cs-backdrop {
      position: absolute;
      inset: 0;
      background: rgba(0, 0, 0, .45);
      backdrop-filter: blur(2px);
    }

    .cs-dialog {
      position: relative;
      background: #fff;
      border-radius: 16px;
      width: 100%;
      max-width: 420px;
      box-shadow: 0 20px 60px rgba(0, 0, 0, .18);
      animation: slideUp .22s ease;
      margin: 1rem;
      overflow: hidden;
    }

    .cs-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 1.1rem 1.4rem;
      border-bottom: 1px solid #f3f4f6;
    }

    .cs-header-left {
      display: flex;
      align-items: center;
      gap: .6rem;
    }

    .cs-icon {
      width: 34px;
      height: 34px;
      background: #F3F0FF;
      border-radius: 9px;
      display: flex;
      align-items: center;
      justify-content: center;
      color: #6A5AE0;
      font-size: .9rem;
    }

    .cs-title {
      font-weight: 700;
      font-size: .95rem;
      color: #1a1a2e;
    }

    .cs-subtitle {
      font-size: .72rem;
      color: #9ca3af;
    }

    .cs-close-btn {
      width: 30px;
      height: 30px;
      border: none;
      background: #f3f4f6;
      border-radius: 7px;
      cursor: pointer;
      font-size: .85rem;
      color: #6b7280;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .cs-body {
      padding: 1.4rem;
    }

    .cs-label {
      display: block;
      font-size: .73rem;
      font-weight: 700;
      color: #374151;
      text-transform: uppercase;
      letter-spacing: .05em;
      margin-bottom: .45rem;
    }

    .cs-input {
      width: 100%;
      padding: .75rem 1rem;
      border: 2px solid #e5e7eb;
      border-radius: 10px;
      font-size: .9rem;
      font-family: 'Inter', sans-serif;
      outline: none;
      background: #fafafa;
      transition: border-color .2s;
      box-sizing: border-box;
    }

    .cs-input:focus {
      border-color: #6A5AE0;
      background: #fff;
    }

    .cs-flash {
      display: none;
      margin-top: .75rem;
      padding: .55rem .9rem;
      border-radius: 8px;
      font-size: .82rem;
      align-items: center;
      gap: .45rem;
    }

    .cs-footer {
      display: flex;
      justify-content: flex-end;
      gap: .75rem;
      padding: 1rem 1.4rem;
      border-top: 1px solid #f3f4f6;
    }

    .cs-btn-cancel {
      padding: .6rem 1.25rem;
      border: 1.5px solid #e5e7eb;
      border-radius: 9px;
      background: #fff;
      font-size: .85rem;
      font-weight: 600;
      font-family: 'Inter', sans-serif;
      cursor: pointer;
      color: #374151;
    }

    .cs-btn-create {
      padding: .6rem 1.4rem;
      border: none;
      border-radius: 9px;
      background: linear-gradient(135deg, #6A5AE0, #4F8CFF);
      color: #fff;
      font-size: .85rem;
      font-weight: 600;
      font-family: 'Inter', sans-serif;
      cursor: pointer;
      display: flex;
      align-items: center;
      gap: .4rem;
    }

    .cs-btn-create:disabled {
      opacity: .6;
      cursor: default;
    }
  </style>
</head>

<body>
  <?php include __DIR__ . '/includes/sidebar.php'; ?>
  <div class="main">
    <div class="topbar">
      <div style="font-size:.95rem;font-weight:700;color:#14172B"><i class="fas fa-users"
          style="color:#6A5AE0;margin-right:.4rem"></i> Students by Section</div>
      <div class="topbar-right">
        <div class="admin-info"><strong>Admin User</strong><span>System Administrator</span></div>
        <div class="av">A</div>
        <a href="<?= BASE_URL ?>pages/auth/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
      </div>
    </div>
    <div class="content">
      <div class="page-head">
        <h1>Students Grouped by Section</h1>
        <p>Overview of all sections and their enrolled students. Total: <strong><?= $total_students ?></strong>
          students.</p>
      </div>

      <!-- Section summary cards -->
      <div class="panel" style="margin-bottom:1.25rem">
        <div class="panel-header">
          <h3><i class="fas fa-th-large"></i> Section Overview</h3>
        </div>
        <div class="sec-cards-grid">
          <?php foreach ($secRows as $idx => $s):
            $pct = round(($s['cnt'] / $maxCount) * 100);
            $icon = $icons[$idx % count($icons)];
            $color = $colors_bar[$idx % count($colors_bar)]; ?>
            <div class="sec-card"
              onclick="selectSection('<?= htmlspecialchars(strtolower($s['grade_section'])) ?>', this)">
              <i class="fas <?= $icon ?> s-icon"></i>
              <div class="s-label">Section</div>
              <div class="s-name"><?= htmlspecialchars($s['grade_section']) ?></div>
              <div><span class="s-count"><?= $s['cnt'] ?></span><span class="s-sub">Active Students</span></div>
              <div class="s-bar">
                <div class="s-bar-fill" style="width:<?= $pct ?>%;background:<?= $color ?>"></div>
              </div>
            </div>
          <?php endforeach; ?>
          <div class="quick-new">
            <div>
              <div class="q-label">Quick Action</div>
              <h4>New Section</h4>
            </div>
            <button class="btn-new" onclick="createNewSection()"><i class="fas fa-plus"></i> Create Section</button>
          </div>
        </div>
      </div>

      <!-- Detailed list per section -->
      <?php foreach ($secRows as $s):
        $stmt = $conn->prepare("SELECT id, fullname, student_number FROM users WHERE role='student' AND grade_section=? ORDER BY fullname");
        $stmt->bind_param("s", $s['grade_section']);
        $stmt->execute();
        $studs = $stmt->get_result();
        $sec = strtolower($s['grade_section']);
        $secClass = in_array($sec, ['luna', 'rizal', 'palma', 'mabini', 'bonifacio']) ? "sec-$sec" : "sec-default";
        ?>
        <div class="panel sec-detail" id="detail-<?= htmlspecialchars(strtolower($s['grade_section'])) ?>"
          style="display: none;">
          <div class="panel-header">
            <h3><i class="fas fa-users"></i> <?= htmlspecialchars($s['grade_section']) ?></h3>
            <span class="badge-pill badge-green"><?= $s['cnt'] ?> Students</span>
          </div>
          <div class="tbl-wrap">
            <table>
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Full Name</th>
                  <th>Student #</th>
                  <th>Section</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                <?php if ($studs && $studs->num_rows > 0):
                  $colors = ['#6A5AE0', '#2563eb', '#7c3aed', '#b45309', '#be185d'];
                  $ci = 0;
                  while ($r = $studs->fetch_assoc()):
                    $init = strtoupper(substr($r['fullname'], 0, 1) . (strpos($r['fullname'], ' ') !== false ? substr($r['fullname'], strpos($r['fullname'], ' ') + 1, 1) : ''));
                    $color = $colors[$ci++ % count($colors)]; ?>
                    <tr>
                      <td><?= $r['id'] ?></td>
                      <td style="display:flex;align-items:center"><span class="av-init"
                          style="background:<?= $color ?>"><?= $init ?></span><?= htmlspecialchars($r['fullname']) ?></td>
                      <td><?= htmlspecialchars($r['student_number'] ?? '') ?></td>
                      <td><span class="sec-badge <?= $secClass ?>"><?= htmlspecialchars($s['grade_section']) ?></span></td>
                      <td><button onclick="openEditModal(<?= $r['id'] ?>)" class="link-green"
                          style="background:none;border:none;cursor:pointer;font-family:'Inter',sans-serif;font-size:.8rem;font-weight:600;padding:0">Edit
                          profile</button></td>
                    </tr>
                  <?php endwhile;
                else: ?>
                  <tr>
                    <td colspan="5" style="text-align:center;color:#9ca3af;padding:2rem">No students enrolled in this
                      section.</td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      <?php endforeach; ?>

      <p style="text-align:center;color:#9ca3af;font-size:.73rem;margin-top:.5rem">© 2024 VB Explorer Academic
        Excellence Portal.</p>
    </div>
  </div>
  <?php include __DIR__ . '/includes/edit_modal.php'; ?>

  <!-- Create Section Modal -->
  <div id="createSectionModal">
    <div class="cs-backdrop" onclick="closeCreateModal()"></div>
    <div class="cs-dialog">
      <div class="cs-header">
        <div class="cs-header-left">
          <div class="cs-icon"><i class="fas fa-layer-group"></i></div>
          <div>
            <div class="cs-title">New Section</div>
            <div class="cs-subtitle">Add a new student section</div>
          </div>
        </div>
        <button class="cs-close-btn" onclick="closeCreateModal()">✕</button>
      </div>
      <div class="cs-body">
        <label class="cs-label" for="newSectionName">Section Name</label>
        <input class="cs-input" id="newSectionName" type="text" placeholder="e.g. Aguinaldo" autocomplete="off">
        <div id="csFlash" class="cs-flash"></div>
      </div>
      <div class="cs-footer">
        <button class="cs-btn-cancel" onclick="closeCreateModal()">Cancel</button>
        <button class="cs-btn-create" id="csCreateBtn" onclick="submitNewSection()">
          <i class="fas fa-plus"></i> Create Section
        </button>
      </div>
    </div>
  </div>

  <script>
    const BASE_URL = '<?= BASE_URL ?>';

    function selectSection(secName, cardElem) {
      document.querySelectorAll('.sec-card').forEach(c => c.classList.remove('active'));
      cardElem.classList.add('active');
      document.querySelectorAll('.sec-detail').forEach(p => p.style.display = 'none');
      const detailPanel = document.getElementById('detail-' + secName);
      if (detailPanel) detailPanel.style.display = 'block';
    }

    function createNewSection() {
      document.getElementById('newSectionName').value = '';
      document.getElementById('csFlash').style.display = 'none';
      document.getElementById('csCreateBtn').disabled = false;
      document.getElementById('csCreateBtn').innerHTML = '<i class="fas fa-plus"></i> Create Section';
      document.getElementById('createSectionModal').classList.add('open');
      document.getElementById('newSectionName').focus();
    }

    function closeCreateModal() {
      document.getElementById('createSectionModal').classList.remove('open');
    }

    function showCSFlash(msg, type) {
      const el = document.getElementById('csFlash');
      el.style.display = 'flex';
      el.style.background = type === 'success' ? '#F3F0FF' : '#fef2f2';
      el.style.border = type === 'success' ? '1px solid #E6E9FF' : '1px solid #fecaca';
      el.style.color = type === 'success' ? '#6A5AE0' : '#b91c1c';
      el.innerHTML = '<i class="fas fa-' + (type === 'success' ? 'check-circle' : 'exclamation-circle') + '"></i> ' + msg;
    }

    function submitNewSection() {
      const val = document.getElementById('newSectionName').value.trim();
      if (!val) { showCSFlash('Section name cannot be empty.', 'error'); return; }

      const btn = document.getElementById('csCreateBtn');
      btn.disabled = true;
      btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Creating...';

      const formData = new FormData();
      formData.append('name', val);

      fetch(BASE_URL + 'pages/admin/create_section.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
          if (data.success) {
            showCSFlash(data.message, 'success');
            setTimeout(() => { closeCreateModal(); location.reload(); }, 900);
          } else {
            showCSFlash(data.message || 'Failed to create section.', 'error');
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-plus"></i> Create Section';
          }
        })
        .catch(() => {
          showCSFlash('Network error, please try again.', 'error');
          btn.disabled = false;
          btn.innerHTML = '<i class="fas fa-plus"></i> Create Section';
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
      const firstCard = document.querySelector('.sec-card');
      if (firstCard) firstCard.click();

      document.getElementById('newSectionName').addEventListener('keydown', e => {
        if (e.key === 'Enter') submitNewSection();
        if (e.key === 'Escape') closeCreateModal();
      });
    });
  </script>
</body>

</html>