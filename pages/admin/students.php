<?php
session_start();
include __DIR__ . '/../../config/db.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
  header("Location: " . BASE_URL . "pages/auth/login.php");
  exit();
}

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

$search = trim($_GET['q'] ?? '');
$section = trim($_GET['section'] ?? '');

$sqlParts = ["role='student'"];
$types = "";
$params = [];

if ($search !== '') {
  $sqlParts[] = "(fullname LIKE ? OR student_number LIKE ?)";
  $types .= "ss";
  $searchWildcard = "%" . $search . "%";
  $params[] = $searchWildcard;
  $params[] = $searchWildcard;
}

if ($section !== '') {
  $sqlParts[] = "(grade_section = ? OR grade_section LIKE CONCAT('% - ', ?))";
  $types .= "ss";
  $params[] = $section;
  $params[] = $section;
}

$whereClause = implode(" AND ", $sqlParts);

// 1. Get total count
$countSql = "SELECT COUNT(*) c FROM users WHERE $whereClause";
$countStmt = $conn->prepare($countSql);
if (!empty($params)) {
  $countStmt->bind_param($types, ...$params);
}
$countStmt->execute();
$total = intval($countStmt->get_result()->fetch_assoc()['c']);
$countStmt->close();

$perPage = 10;
$page = max(1, intval($_GET['p'] ?? 1));
$offset = ($page - 1) * $perPage;
$pages = max(1, ceil($total / $perPage));

// 2. Fetch rows
$rowsSql = "SELECT * FROM users WHERE $whereClause ORDER BY id LIMIT ? OFFSET ?";
$rowsStmt = $conn->prepare($rowsSql);

// Bind params + pagination offset and limit
$rowsTypes = $types . "ii";
$rowsParams = array_merge($params, [$perPage, $offset]);
$rowsStmt->bind_param($rowsTypes, ...$rowsParams);
$rowsStmt->execute();
$rows = $rowsStmt->get_result();

$sections_list = $conn->query("SELECT DISTINCT name AS grade_section FROM sections ORDER BY name");
?><!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>All Students – VB Explorer Admin</title>
  <?php include __DIR__ . '/includes/admin_style.php'; ?>
  <style>
    /* ── Mobile student card list ── */
    .student-card-list {
      display: none;
    }

    @media (max-width: 768px) {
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

      /* ── Topbar mobile override ── */
      .topbar {
        flex-direction: row !important;
        align-items: center !important;
        justify-content: flex-end !important;
        padding: 0.55rem 1rem !important;
        gap: 0.6rem !important;
      }

      .topbar-search-form {
        display: none !important;
      }

      .content-search-bar {
        display: flex !important;
      }

      .topbar-right {
        margin-left: auto;
      }

      .topbar .btn-logout {
        display: none !important;
      }
    }
  </style>
</head>

<body>
  <?php include __DIR__ . '/includes/sidebar.php'; ?>
  <div class="main">
    <div class="topbar">
      <form method="GET" class="topbar-search-form" style="display:flex;gap:.5rem;align-items:center">
        <div style="position:relative">
          <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Search students..."
            style="border:1.5px solid #e5e7eb;border-radius:8px;padding:.42rem .9rem .42rem 2.2rem;font-size:.82rem;font-family:'Inter',sans-serif;outline:none;width:210px;background:#f9fafb url(\"
            data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='13' height='13' viewBox='0 0 24 24'
            fill='none' stroke='%239ca3af' stroke-width='2' %3E%3Ccircle cx='11' cy='11' r='8' /%3E%3Cpath
            d='m21 21-4.35-4.35' /%3E%3C/svg%3E\") no-repeat .7rem center">
        </div>
        <select name="section" onchange="this.form.submit()"
          style="border:1.5px solid #e5e7eb;border-radius:8px;padding:.42rem .75rem;font-size:.82rem;font-family:'Inter',sans-serif;outline:none;background:#f9fafb">
          <option value="">All Sections</option>
          <?php $sections_list->data_seek(0);
          while ($s = $sections_list->fetch_assoc()):
            $sel = ($section === $s['grade_section']) ? 'selected' : ''; ?>
            <option value="<?= $s['grade_section'] ?>" <?= $sel ?>><?= $s['grade_section'] ?></option>
          <?php endwhile; ?>
        </select>
        <input type="hidden" name="p" value="1">
      </form>
      <div class="topbar-right">
        <div class="admin-info"><strong>Admin User</strong><span>System Administrator</span></div>
        <div class="av">A</div>
        <a href="<?= BASE_URL ?>pages/auth/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
      </div>
    </div>
    <div class="content">

      <!-- Mobile-only search/filter bar (shown below topbar in content) -->
      <form method="GET" class="content-search-bar"
        style="display:none;gap:.5rem;margin-bottom:0.75rem;align-items:center;width:100%">
        <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Search students..."
          style="flex:0 1 43%;border:1.5px solid #e5e7eb;border-radius:8px;padding:.45rem .9rem .45rem 2.1rem;font-size:.82rem;font-family:'Inter',sans-serif;outline:none;background:#f9fafb url(\"
          data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='13' height='13' viewBox='0 0 24 24'
          fill='none' stroke='%239ca3af' stroke-width='2' %3E%3Ccircle cx='11' cy='11' r='8' /%3E%3Cpath
          d='m21 21-4.35-4.35' /%3E%3C/svg%3E\") no-repeat .65rem center;min-width:0">
        <select name="section" onchange="this.form.submit()"
          style="flex:1;border:1.5px solid #e5e7eb;border-radius:8px;padding:.45rem .6rem;font-size:.82rem;font-family:'Inter',sans-serif;outline:none;background:#f9fafb;min-width:0">
          <option value="">All Sections</option>
          <?php $sections_list->data_seek(0);
          while ($s = $sections_list->fetch_assoc()):
            $sel = ($section === $s['grade_section']) ? 'selected' : ''; ?>
            <option value="<?= $s['grade_section'] ?>" <?= $sel ?>><?= $s['grade_section'] ?></option>
          <?php endwhile; ?>
        </select>
        <input type="hidden" name="p" value="1">
      </form>

      <div class="page-head" style="display:flex;align-items:center;justify-content:space-between">
        <div>
          <h1>All Registered Students</h1>
          <p>Global student enrollment database.</p>
        </div>
        <a href="<?= BASE_URL ?>pages/admin/export_students_pdf.php?q=<?= urlencode($search) ?>&section=<?= urlencode($section) ?>" target="_blank" class="btn-green" style="text-decoration:none"><i class="fas fa-file-pdf"></i> Export PDF</a>
      </div>
      <div class="panel">
        <div class="panel-header">
          <h3><i class="fas fa-user-graduate"></i> Students <?= $section ? "— $section" : '' ?></h3>
          <span class="badge-pill badge-green"><?= $total ?> Total</span>
        </div>
        <div class="tbl-wrap">
          <table>
            <thead>
              <tr>
                <th>Full Name</th>
                <th>Learner's Reference No.</th>
                <th>Grade &amp; Section</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php
              // Rewind result to allow double-iteration
              $rowsArr = $rows ? $rows->fetch_all(MYSQLI_ASSOC) : [];
              $colors = ['#6A5AE0', '#2563eb', '#7c3aed', '#b45309', '#be185d'];
              $ci = 0;
              foreach ($rowsArr as $r):
                $fullname = $r['fullname'] ?? '';
                $init = strtoupper(substr($fullname, 0, 1) . (strpos($fullname, ' ') !== false ? substr($fullname, strpos($fullname, ' ') + 1, 1) : ''));
                $color = $colors[$ci++ % count($colors)]; ?>
                <tr>
                  <td style="display:flex;align-items:center"><span class="av-init"
                      style="background:<?= $color ?>"><?= $init ?></span><?= htmlspecialchars($fullname) ?></td>
                  <td><?= htmlspecialchars($r['student_number'] ?? '') ?></td>
                  <td><?= !empty($r['grade_section']) ? htmlspecialchars($r['grade_section']) : '<span style="color:#9ca3af;font-style:italic">Unassigned</span>' ?></td>
                  <td style="display:flex;gap:.5rem;align-items:center">
                    <button onclick="openEditModal(<?= $r['id'] ?>)" class="link-green"
                      style="background:none;border:none;cursor:pointer;font-family:'Inter',sans-serif;font-size:.8rem;font-weight:600;padding:0">Edit</button>
                    <span style="color:#e5e7eb">|</span>
                    <button onclick="openDeleteModal(<?= $r['id'] ?>, '<?= htmlspecialchars(addslashes($fullname)) ?>')"
                      style="background:none;border:none;cursor:pointer;font-family:'Inter',sans-serif;font-size:.8rem;font-weight:600;padding:0;color:#DC2626">Delete</button>
                  </td>
                </tr>
              <?php endforeach;
              if (empty($rowsArr)): ?>
                <tr>
                  <td colspan="4" style="text-align:center;color:#9ca3af;padding:2rem">No students found.</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <!-- Mobile Card List -->
        <div class="student-card-list">
          <?php $ci2 = 0;
          foreach ($rowsArr as $r):
            $fullname = $r['fullname'] ?? '';
            $init = strtoupper(substr($fullname, 0, 1) . (strpos($fullname, ' ') !== false ? substr($fullname, strpos($fullname, ' ') + 1, 1) : ''));
            $color = $colors[$ci2++ % count($colors)];
            ?>
            <div class="sc-item" onclick="toggleCard(this)">
              <div class="sc-header">
                <div class="sc-name-group">
                  <span class="av-init"
                    style="background:<?= $color ?>;width:32px;height:32px;font-size:.75rem;flex-shrink:0"><?= $init ?></span>
                  <span style="font-size:.85rem;font-weight:600;color:#14172B"><?= htmlspecialchars($fullname) ?></span>
                </div>
                <div class="sc-actions" onclick="event.stopPropagation()">
                  <button onclick="openEditModal(<?= $r['id'] ?>)" class="link-green"
                    style="background:none;border:none;cursor:pointer;font-family:'Inter',sans-serif;font-size:.78rem;font-weight:600;padding:.25rem .5rem;background:#f3f0ff;border-radius:6px">Edit</button>
                  <button onclick="openDeleteModal(<?= $r['id'] ?>, '<?= htmlspecialchars(addslashes($fullname)) ?>')"
                    style="background:none;border:1px solid #fee2e2;cursor:pointer;font-family:'Inter',sans-serif;font-size:.78rem;font-weight:600;padding:.25rem .5rem;color:#DC2626;background:#fff5f5;border-radius:6px">Delete</button>
                </div>
                <i class="fas fa-chevron-down sc-chevron"></i>
              </div>
              <div class="sc-details">
                <div class="sc-detail-row">
                  <span class="sc-detail-label">Learner's Reference No.:</span>
                  <span><?= htmlspecialchars($r['student_number'] ?? '—') ?></span>
                </div>
                <div class="sc-detail-row">
                  <span class="sc-detail-label">Section:</span>
                  <span><?= !empty($r['grade_section']) ? htmlspecialchars($r['grade_section']) : '<span style="color:#9ca3af;font-style:italic">Unassigned</span>' ?></span>
                </div>
                <div class="sc-detail-row">
                  <span class="sc-detail-label">Email:</span>
                  <span><?= htmlspecialchars($r['email'] ?? '—') ?></span>
                </div>
                <div class="sc-detail-row">
                  <span class="sc-detail-label">Username:</span>
                  <span><?= htmlspecialchars($r['username'] ?? '—') ?></span>
                </div>
              </div>
            </div>
          <?php endforeach;
          if (empty($rowsArr)): ?>
            <p style="text-align:center;color:#9ca3af;padding:2rem;font-size:.85rem">No students found.</p>
          <?php endif; ?>
        </div>
        <div class="tbl-footer">
          <span>Showing <?= $rows ? min($perPage, $total - ($page - 1) * $perPage) : 0 ?> of <?= $total ?>
            students</span>
          <div class="pagination">
            <a href="?p=<?= $page - 1 ?>&q=<?= urlencode($search) ?>&section=<?= urlencode($section) ?>"
              class="pg-btn <?= $page <= 1 ? 'disabled' : '' ?>"><i class="fas fa-chevron-left"></i></a>
            <?php for ($i = 1; $i <= $pages; $i++): ?>
              <a href="?p=<?= $i ?>&q=<?= urlencode($search) ?>&section=<?= urlencode($section) ?>"
                class="pg-btn <?= $i == $page ? 'active' : '' ?>"><?= $i ?></a>
            <?php endfor; ?>
            <a href="?p=<?= $page + 1 ?>&q=<?= urlencode($search) ?>&section=<?= urlencode($section) ?>"
              class="pg-btn <?= $page >= $pages ? 'disabled' : '' ?>"><i class="fas fa-chevron-right"></i></a>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?php include __DIR__ . '/includes/edit_modal.php'; ?>

  <!-- Delete Confirm Modal -->
  <div id="deleteModal"
    style="display:none;position:fixed;inset:0;z-index:9999;align-items:center;justify-content:center">
    <div style="position:absolute;inset:0;background:rgba(0,0,0,.45);backdrop-filter:blur(2px)"
      onclick="closeDeleteModal()"></div>
    <div
      style="position:relative;background:#fff;border-radius:16px;width:100%;max-width:420px;box-shadow:0 20px 60px rgba(0,0,0,.18);margin:1rem;overflow:hidden;animation:slideUp .22s ease">
      <div
        style="display:flex;align-items:center;justify-content:space-between;padding:1.1rem 1.4rem;border-bottom:1px solid #f3f4f6">
        <div style="display:flex;align-items:center;gap:.6rem">
          <div
            style="width:34px;height:34px;background:#fee2e2;border-radius:9px;display:flex;align-items:center;justify-content:center;color:#dc2626;font-size:.9rem">
            <i class="fas fa-trash"></i>
          </div>
          <div>
            <div style="font-weight:700;font-size:.95rem;color:#1a1a2e">Delete Student</div>
            <div style="font-size:.72rem;color:#9ca3af" id="delStudentName"></div>
          </div>
        </div>
        <button onclick="closeDeleteModal()"
          style="width:30px;height:30px;border:none;background:#f3f4f6;border-radius:7px;cursor:pointer;font-size:.85rem;color:#6b7280;display:flex;align-items:center;justify-content:center">✕</button>
      </div>
      <div style="padding:1.4rem">
        <p style="font-size:.88rem;color:#374151;margin:0 0 .5rem">Are you sure you want to permanently delete this
          student? This will also remove their enrollments, submissions, and attempts.</p>
        <p style="font-size:.78rem;color:#DC2626;font-weight:600;margin:0"><i class="fas fa-exclamation-triangle"></i>
          This action cannot be undone.</p>
        <div id="delFlash"
          style="display:none;margin-top:.75rem;padding:.55rem .9rem;border-radius:8px;font-size:.82rem"></div>
      </div>
      <div style="display:flex;justify-content:flex-end;gap:.75rem;padding:1rem 1.4rem;border-top:1px solid #f3f4f6">
        <button onclick="closeDeleteModal()"
          style="padding:.6rem 1.25rem;border:1.5px solid #e5e7eb;border-radius:9px;background:#fff;font-size:.85rem;font-weight:600;font-family:'Inter',sans-serif;cursor:pointer;color:#374151">Cancel</button>
        <button id="delSubmitBtn" onclick="submitDelete()"
          style="padding:.6rem 1.4rem;border:none;border-radius:9px;background:linear-gradient(135deg,#ef4444,#dc2626);color:#fff;font-size:.85rem;font-weight:600;font-family:'Inter',sans-serif;cursor:pointer;display:flex;align-items:center;gap:.4rem">
          <i class="fas fa-trash"></i> Delete
        </button>
      </div>
    </div>
  </div>

  <script>
    function toggleCard(el) {
      el.classList.toggle('open');
    }
  </script>
  <script>
    let _deleteStudentId = null;
    function openDeleteModal(id, name) {
      _deleteStudentId = id;
      document.getElementById('delStudentName').textContent = name;
      document.getElementById('delFlash').style.display = 'none';
      const btn = document.getElementById('delSubmitBtn');
      btn.disabled = false;
      btn.innerHTML = '<i class="fas fa-trash"></i> Delete';
      document.getElementById('deleteModal').style.display = 'flex';
    }
    function closeDeleteModal() {
      document.getElementById('deleteModal').style.display = 'none';
    }
    function submitDelete() {
      const btn = document.getElementById('delSubmitBtn');
      btn.disabled = true;
      btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Deleting...';
      const fd = new FormData();
      fd.append('student_id', _deleteStudentId);
      fetch('<?= BASE_URL ?>handlers/delete_student.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
          const flash = document.getElementById('delFlash');
          flash.style.display = 'block';
          if (data.success) {
            flash.style.background = '#F0FDF4';
            flash.style.color = '#166534';
            flash.innerHTML = '<i class="fas fa-check-circle"></i> ' + data.message;
            setTimeout(() => { closeDeleteModal(); location.reload(); }, 1000);
          } else {
            flash.style.background = '#FEF2F2';
            flash.style.color = '#991B1B';
            flash.innerHTML = '<i class="fas fa-exclamation-circle"></i> ' + (data.message || 'Failed to delete.');
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-trash"></i> Delete';
          }
        })
        .catch(() => {
          const flash = document.getElementById('delFlash');
          flash.style.display = 'block';
          flash.style.background = '#FEF2F2';
          flash.style.color = '#991B1B';
          flash.innerHTML = '<i class="fas fa-exclamation-circle"></i> Network error.';
          btn.disabled = false;
          btn.innerHTML = '<i class="fas fa-trash"></i> Delete';
        });
    }
    document.addEventListener('keydown', e => { if (e.key === 'Escape') closeDeleteModal(); });
  </script>
</body>

</html>
