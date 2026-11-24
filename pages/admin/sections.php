<?php
session_start();
include __DIR__ . '/../../config/db.php';
// Add the grade field for databases created before grade-specific sections.
$gradeColumn = $conn->query("SHOW COLUMNS FROM sections LIKE 'grade_level'");
if ($gradeColumn && $gradeColumn->num_rows === 0) {
  $conn->query("ALTER TABLE sections ADD COLUMN grade_level VARCHAR(20) NOT NULL DEFAULT 'Grade 7' AFTER name");
}
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
  header("Location: " . BASE_URL . "pages/auth/login.php");
  exit();
}
$csrfToken = $_SESSION['admin_csrf_token'] ??= bin2hex(random_bytes(32));

// Automatically clean up deleted sections for students while preserving their grade level (e.g. "Grade 10 - Maasahan" becomes "Grade 10")
$conn->query("
  UPDATE users 
  SET grade_section = CASE 
      WHEN grade_section REGEXP '^Grade[[:space:]]+[0-9]+' THEN TRIM(SUBSTRING_INDEX(grade_section, ' - ', 1))
      ELSE NULL 
  END 
  WHERE role = 'student' 
    AND grade_section IS NOT NULL 
    AND grade_section != ''
    AND grade_section NOT REGEXP '^Grade[[:space:]]+[0-9]+$'
    AND TRIM(SUBSTRING_INDEX(grade_section, ' - ', -1)) NOT IN (SELECT name FROM sections)
    AND TRIM(grade_section) NOT IN (SELECT name FROM sections)
");

$sections = $conn->query("
  SELECT MIN(s.id) AS section_id, s.name AS grade_section, IFNULL(s.grade_level, '') AS grade_level, COUNT(u.id) AS cnt 
  FROM sections s 
  LEFT JOIN users u ON (u.grade_section = s.name OR u.grade_section LIKE CONCAT('% - ', s.name)) AND u.role = 'student'
  GROUP BY s.name, s.grade_level 
  ORDER BY s.grade_level, s.name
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

// Fetch all students grouped by grade_section upfront
$studentsBySection = [];
$allStudsRes = $conn->query("SELECT id, fullname, student_number, email, username, grade_section FROM users WHERE role='student' ORDER BY fullname");
if ($allStudsRes) {
  while ($st = $allStudsRes->fetch_assoc()) {
    $rawSec = trim($st['grade_section'] ?? '');
    if ($rawSec === '' || preg_match('/^Grade\s+\d+$/i', $rawSec)) {
      continue;
    }
    $sectionName = preg_replace('/^Grade\s+\d+\s*-\s*/i', '', $rawSec);
    $studentsBySection[$sectionName][] = $st;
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
  <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/app-alert.css?v=<?= filemtime(__DIR__ . '/../../assets/css/app-alert.css') ?>">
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
      right: 3rem;
      top: .85rem;
      font-size: 1.2rem;
      opacity: .15
    }
    .sec-card-delete { position:absolute;top:.55rem;right:.55rem;z-index:2;width:29px;height:29px;display:grid;place-items:center;border:1px solid #d8d0ff;border-radius:8px;background:#f3f0ff;color:#6A5AE0;cursor:pointer; }
    .sec-card-delete:hover { background:#6A5AE0;color:#fff;border-color:#6A5AE0; }
    .edit-section-btn { padding:0;border:0;background:transparent;color:#6A5AE0;font:600 .78rem 'Inter',sans-serif;cursor:pointer; }
    .edit-section-btn:hover { color:#4F46E5;text-decoration:underline; }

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

    /* ── Mobile student card list & Dropdown ── */
    .mobile-sec-select {
      display: none;
    }
    .student-card-list {
      display: none;
    }

    @media (max-width: 768px) {
      .sec-cards-grid .sec-card {
        display: none !important;
      }
      .mobile-sec-select {
        display: block;
        width: 100%;
        padding: 0.8rem;
        border: 1.5px solid #e5e7eb;
        border-radius: 9px;
        background: #fff;
        font-size: 0.95rem;
        font-family: 'Inter', sans-serif;
        color: #14172B;
        outline: none;
        margin-bottom: 1rem;
      }
      .mobile-sec-select:focus {
        border-color: #6A5AE0;
      }
      .tbl-wrap {
        display: none !important;
      }
      .student-card-list {
        display: block;
      }
      .sc-item {
        border-bottom: 1px solid #f0f0f0;
        padding: 0.65rem 1rem;
      }
      .sc-item:last-child {
        border-bottom: none;
      }
      .sc-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        cursor: pointer;
        gap: 0.75rem;
      }
      .sc-name-group {
        display: flex;
        align-items: center;
        gap: 0.6rem;
        flex: 1;
      }
      .sc-actions {
        display: flex;
        gap: 0.5rem;
        align-items: center;
        flex-shrink: 0;
      }
      .sc-chevron {
        font-size: 0.7rem;
        color: #9ca3af;
        margin-left: 0.25rem;
        transition: transform 0.2s;
      }
      .sc-item.open .sc-chevron {
        transform: rotate(180deg);
      }
      .sc-details {
        display: none;
        padding: 0.6rem 0.75rem 0.3rem;
        background: #f9f9ff;
        border-radius: 8px;
        margin-top: 0.5rem;
        font-size: 0.8rem;
        gap: 0.35rem;
        flex-direction: column;
      }
      .sc-item.open .sc-details {
        display: flex;
      }
      .sc-detail-row {
        display: flex;
        gap: 0.5rem;
        color: #374151;
      }
      .sc-detail-label {
        font-weight: 600;
        color: #5A5980;
        min-width: 90px;
      }
    }

    /* Per-section student list */
    .sec-detail {
      margin-bottom: 1.25rem
    }
    .section-detail-actions { display:flex;align-items:center;gap:.6rem; }
    .delete-section-btn { display:inline-flex;align-items:center;gap:.35rem;padding:.42rem .7rem;border:1px solid #d8d0ff;border-radius:8px;background:#f3f0ff;color:#6A5AE0;font-size:.75rem;font-weight:700;cursor:pointer; }
    .delete-section-btn:hover { background:#6A5AE0;color:#fff;border-color:#6A5AE0; }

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
          <select class="mobile-sec-select" onchange="selectSectionDropdown(this.value)">
            <?php foreach ($secRows as $s):
              $slug = preg_replace('/[^a-z0-9]+/', '-', strtolower($s['grade_section']));
            ?>
            <option value="<?= $slug ?>"><?= htmlspecialchars($s['grade_section']) ?></option>
            <?php endforeach; ?>
          </select>
          <?php foreach ($secRows as $idx => $s):
            $pct = round(($s['cnt'] / $maxCount) * 100);
            $icon = $icons[$idx % count($icons)];
            $color = $colors_bar[$idx % count($colors_bar)];
            $slug = preg_replace('/[^a-z0-9]+/', '-', strtolower($s['grade_section']));
            $activeClass = ($idx === 0) ? 'active' : '';
            ?>
            <div class="sec-card <?= $activeClass ?>" onclick="selectSection('<?= $slug ?>', this)">
              <button type="button" class="sec-card-delete" title="Remove <?= htmlspecialchars($s['grade_section'], ENT_QUOTES) ?>" aria-label="Remove <?= htmlspecialchars($s['grade_section'], ENT_QUOTES) ?>" onclick="event.stopPropagation(); removeSection(<?= (int)$s['section_id'] ?>, <?= htmlspecialchars(json_encode($s['grade_section'], JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES) ?>, <?= htmlspecialchars(json_encode($s['grade_level'] ?? '', JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES) ?>)"><i class="fas fa-trash"></i></button>
              <i class="fas <?= $icon ?> s-icon"></i>
              <div class="s-name"><?= htmlspecialchars($s['grade_section']) ?></div>
              <?php if (!empty($s['grade_level'])): ?>
              <div style="margin-bottom:.45rem;display:flex;align-items:center;justify-content:space-between;gap:.5rem;">
                <span style="display:inline-block;font-size:.68rem;font-weight:700;color:#6A5AE0;background:#F3F0FF;border-radius:5px;padding:.15rem .5rem;"><?= htmlspecialchars($s['grade_level']) ?></span>
                <button type="button" onclick="event.stopPropagation(); editSection(<?= (int)$s['section_id'] ?>, <?= htmlspecialchars(json_encode($s['grade_section']), ENT_QUOTES) ?>, <?= htmlspecialchars(json_encode($s['grade_level']), ENT_QUOTES) ?>)" class="edit-section-btn">Edit Section</button>
              </div>
              <?php else: ?>
              <div style="margin-bottom:.45rem;">
                <button type="button" onclick="event.stopPropagation(); editSection(<?= (int)$s['section_id'] ?>, <?= htmlspecialchars(json_encode($s['grade_section']), ENT_QUOTES) ?>, <?= htmlspecialchars(json_encode($s['grade_level']), ENT_QUOTES) ?>)" class="edit-section-btn">Edit Section</button>
              </div>
              <?php endif; ?>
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
      <?php foreach ($secRows as $idx => $s):
        $secName = $s['grade_section'];
        $gradeLevel = $s['grade_level'] ?? '';
        $sec = strtolower($secName);
        $slug = preg_replace('/[^a-z0-9]+/', '-', $sec);
        $secClass = in_array($sec, ['luna', 'rizal', 'palma', 'mabini', 'bonifacio']) ? "sec-$sec" : "sec-default";
        $studList = $studentsBySection[$secName] ?? [];
        $displayStyle = ($idx === 0) ? 'block' : 'none';
        ?>
        <div class="panel sec-detail" id="detail-<?= $slug ?>" style="display:<?= $displayStyle ?>;">
          <div class="panel-header">
            <h3><i class="fas fa-users"></i> <?= htmlspecialchars($secName) ?><?php if (!empty($gradeLevel)): ?> <span style="font-size:.72rem;font-weight:700;color:#6A5AE0;background:#F3F0FF;border-radius:5px;padding:.15rem .5rem;vertical-align:middle;margin-left:.4rem;"><?= htmlspecialchars($gradeLevel) ?></span><?php endif; ?></h3>
            <div class="section-detail-actions">
              <span class="badge-pill badge-green"><?= count($studList) ?> Students</span>
              <button type="button" class="delete-section-btn" onclick="removeSection(<?= (int)$s['section_id'] ?>, <?= htmlspecialchars(json_encode($secName, JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES) ?>, <?= htmlspecialchars(json_encode($gradeLevel, JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES) ?>)"><i class="fas fa-trash"></i> Remove Section</button>
            </div>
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
                <?php if (!empty($studList)):
                  $colors = ['#6A5AE0', '#2563eb', '#7c3aed', '#b45309', '#be185d'];
                  $ci = 0;
                  foreach ($studList as $r):
                    $fullname = $r['fullname'] ?? '';
                    $init = strtoupper(substr($fullname, 0, 1) . (strpos($fullname, ' ') !== false ? substr($fullname, strpos($fullname, ' ') + 1, 1) : ''));
                    $color = $colors[$ci++ % count($colors)]; ?>
                    <tr>
                      <td><?= $r['id'] ?></td>
                      <td style="display:flex;align-items:center"><span class="av-init"
                          style="background:<?= $color ?>"><?= $init ?></span><?= htmlspecialchars($fullname) ?></td>
                      <td><?= htmlspecialchars($r['student_number'] ?? '') ?></td>
                      <td><span class="sec-badge <?= $secClass ?>"><?= htmlspecialchars($secName) ?></span></td>
                      <td><button onclick="openEditModal(<?= $r['id'] ?>)" class="link-green"
                          style="background:none;border:none;cursor:pointer;font-family:'Inter',sans-serif;font-size:.8rem;font-weight:600;padding:0">Edit
                          profile</button></td>
                    </tr>
                  <?php endforeach;
                else: ?>
                  <tr>
                    <td colspan="5" style="text-align:center;color:#9ca3af;padding:2rem">No students enrolled in this
                      section.</td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
          
          <!-- Mobile Card List -->
          <div class="student-card-list">
            <?php if (!empty($studList)):
              $ci2 = 0;
              foreach ($studList as $r):
                $fullname = $r['fullname'] ?? '';
                $init = strtoupper(substr($fullname, 0, 1) . (strpos($fullname, ' ') !== false ? substr($fullname, strpos($fullname, ' ') + 1, 1) : ''));
                $color = $colors[$ci2++ % count($colors)];
            ?>
              <div class="sc-item" onclick="toggleCard(this)">
                <div class="sc-header">
                  <div class="sc-name-group">
                    <span class="av-init" style="background:<?= $color ?>;width:32px;height:32px;font-size:.75rem;flex-shrink:0"><?= $init ?></span>
                    <span style="font-size:.85rem;font-weight:600;color:#14172B"><?= htmlspecialchars($fullname) ?></span>
                  </div>
                  <div class="sc-actions" onclick="event.stopPropagation()">
                    <button onclick="openEditModal(<?= $r['id'] ?>)" class="link-green" style="background:none;border:none;cursor:pointer;font-family:'Inter',sans-serif;font-size:.8rem;font-weight:600;padding:0">Edit</button>
                    <i class="fas fa-chevron-down sc-chevron" onclick="this.parentElement.parentElement.click()"></i>
                  </div>
                </div>
                <div class="sc-details" onclick="event.stopPropagation()">
                  <div class="sc-detail-row">
                    <span class="sc-detail-label">ID</span>
                    <span><?= htmlspecialchars($r['id']) ?></span>
                  </div>
                  <div class="sc-detail-row">
                    <span class="sc-detail-label">Student #</span>
                    <span><?= htmlspecialchars($r['student_number'] ?? '') ?></span>
                  </div>
                  <div class="sc-detail-row">
                    <span class="sc-detail-label">Section</span>
                    <span><span class="sec-badge <?= $secClass ?>" style="padding:.2rem .4rem;font-size:.7rem"><?= htmlspecialchars($secName) ?></span></span>
                  </div>
                </div>
              </div>
            <?php endforeach; else: ?>
              <div class="sc-item" style="text-align:center;color:#9ca3af;padding:2rem;">
                No students enrolled in this section.
              </div>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>

      <p style="text-align:center;color:#9ca3af;font-size:.73rem;margin-top:.5rem">© <?= date('Y') ?> VB Explorer Academic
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
            <div class="cs-title" id="sectionModalTitle">New Section</div>
            <div class="cs-subtitle">Add a new student section</div>
          </div>
        </div>
        <button class="cs-close-btn" onclick="closeCreateModal()">✕</button>
      </div>
      <div class="cs-body">
        <label class="cs-label" for="newGradeLevel">Grade Level</label>
        <select class="cs-input" id="newGradeLevel" style="cursor:pointer;">
          <option value="">— Select Grade Level —</option>
          <option value="Grade 7">Grade 7</option>
          <option value="Grade 8">Grade 8</option>
          <option value="Grade 9">Grade 9</option>
          <option value="Grade 10">Grade 10</option>
        </select>
        <label class="cs-label" for="newSectionName" style="margin-top:.85rem;">Section Name</label>
        <input class="cs-input" id="newSectionName" type="text" placeholder="e.g. Aguinaldo" autocomplete="off">
        <div id="csFlash" class="cs-flash"></div>
      </div>
      <div class="cs-footer">
        <button class="cs-btn-cancel" onclick="closeCreateModal()">Cancel</button>
        <button class="cs-btn-create" id="csCreateBtn" onclick="submitNewSection()">
          <i class="fas fa-plus"></i> <span id="sectionSubmitLabel">Create Section</span>
        </button>
      </div>
    </div>
  </div>

  <script src="<?= BASE_URL ?>assets/js/app-alert.js?v=<?= filemtime(__DIR__ . '/../../assets/js/app-alert.js') ?>"></script>
  <script>
    window.BASE_URL = window.BASE_URL || '<?= BASE_URL ?>';
    let editingSectionId = null;
    let editingSectionName = '';

    function toggleCard(el) {
      el.classList.toggle('open');
    }

    function selectSectionDropdown(secName) {
      document.querySelectorAll('.sec-detail').forEach(p => p.style.display = 'none');
      const detailPanel = document.getElementById('detail-' + secName);
      if (detailPanel) {
        detailPanel.style.display = 'block';
      }
    }

    function selectSection(secName, cardElem) {
      document.querySelectorAll('.sec-card').forEach(c => c.classList.remove('active'));
      cardElem.classList.add('active');
      document.querySelectorAll('.sec-detail').forEach(p => p.style.display = 'none');
      const detailPanel = document.getElementById('detail-' + secName);
      if (detailPanel) {
        detailPanel.style.display = 'block';
        setTimeout(() => detailPanel.scrollIntoView({ behavior: 'smooth', block: 'start' }), 50);
      }
    }

    function createNewSection() {
      editingSectionId = null;
      editingSectionName = '';
      document.getElementById('sectionModalTitle').textContent = 'New Section';
      document.getElementById('sectionSubmitLabel').textContent = 'Create Section';
      document.getElementById('newSectionName').value = '';
      document.getElementById('newGradeLevel').value = '';
      document.getElementById('csFlash').style.display = 'none';
      document.getElementById('csCreateBtn').disabled = false;
      document.getElementById('csCreateBtn').innerHTML = '<i class="fas fa-plus"></i> Create Section';
      document.getElementById('createSectionModal').classList.add('open');
      document.getElementById('newGradeLevel').focus();
    }

    function editSection(id, name, grade) {
      editingSectionId = id;
      editingSectionName = name;
      document.getElementById('sectionModalTitle').textContent = 'Edit Section';
      document.getElementById('sectionSubmitLabel').textContent = 'Save Changes';
      document.getElementById('newSectionName').value = name;
      document.getElementById('newGradeLevel').value = grade;
      document.getElementById('csFlash').style.display = 'none';
      document.getElementById('createSectionModal').classList.add('open');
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
      const grade = document.getElementById('newGradeLevel').value.trim();
      if (!grade) { showCSFlash('Please select a grade level.', 'error'); return; }
      if (!val) { showCSFlash('Section name cannot be empty.', 'error'); return; }

      const btn = document.getElementById('csCreateBtn');
      btn.disabled = true;
      btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> ' + (editingSectionId ? 'Saving...' : 'Creating...');

      const formData = new FormData();
      formData.append('name', val);
      formData.append('grade_level', grade);
      const endpoint = editingSectionId ? 'edit_section.php' : 'create_section.php';
      if (editingSectionId) {
        formData.append('section_id', editingSectionId);
        formData.append('old_name', editingSectionName);
        formData.append('new_name', val);
      }

      fetch(BASE_URL + 'pages/admin/' + endpoint, { method: 'POST', body: formData })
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

    async function removeSection(sectionId, sectionName, gradeLevel) {
      const confirmed = await showAppConfirm(`Remove section "${sectionName}"? Students in this section will become unassigned, and courses using it will keep their content but become unassigned from a section.`, {
        title: 'Remove section?', type: 'warning', confirmText: 'Remove'
      });
      if (!confirmed) return;

      const payload = new FormData();
      payload.append('id', sectionId || '');
      payload.append('name', sectionName);
      payload.append('grade_level', gradeLevel || '');
      payload.append('csrf_token', <?= json_encode($csrfToken) ?>);
      try {
        const response = await fetch(BASE_URL + 'pages/admin/delete_section.php', { method: 'POST', body: payload });
        const result = await response.json();
        if (!result.success) {
          await showAppAlert(result.message || 'Could not remove section.', { title: 'Unable to remove section', type: 'error' });
          return;
        }
        await showAppAlert(result.message || 'Section removed.', { title: 'Section removed', type: 'success' });
        location.reload();
      } catch (error) {
        await showAppAlert('Could not remove section. Please try again.', { title: 'Connection error', type: 'error' });
      }
    }

    document.addEventListener('DOMContentLoaded', () => {
      const firstCard = document.querySelector('.sec-card');
      if (firstCard) firstCard.click();

      document.getElementById('newSectionName').addEventListener('keydown', e => {
        if (e.key === 'Enter') submitNewSection();
        if (e.key === 'Escape') closeCreateModal();
      });
      document.getElementById('newGradeLevel').addEventListener('keydown', e => {
        if (e.key === 'Escape') closeCreateModal();
      });
    });
  </script>
</body>

</html>
