<?php
session_start();
include __DIR__ . '/../../config/db.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
  header("Location: " . BASE_URL . "pages/auth/login.php");
  exit();
}
$csrfToken = $_SESSION['admin_csrf_token'] ??= bin2hex(random_bytes(32));

$search = trim($_GET['q'] ?? '');

$sqlParts = ["role='teacher'"];
$types = "";
$params = [];

if ($search !== '') {
  $sqlParts[] = "(username LIKE ? OR fullname LIKE ?)";
  $types .= "ss";
  $searchWildcard = "%" . $search . "%";
  $params[] = $searchWildcard;
  $params[] = $searchWildcard;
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
$rowsSql = "SELECT * FROM users WHERE $whereClause ORDER BY id DESC LIMIT ? OFFSET ?";
$rowsStmt = $conn->prepare($rowsSql);

// Bind params + pagination offset and limit
$rowsTypes = $types . "ii";
$rowsParams = array_merge($params, [$perPage, $offset]);
$rowsStmt->bind_param($rowsTypes, ...$rowsParams);
$rowsStmt->execute();
$rows = $rowsStmt->get_result();
?><!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Registered Teachers – VB Explorer Admin</title>
  <?php include __DIR__ . '/includes/admin_style.php'; ?>
  <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/app-alert.css?v=<?= filemtime(__DIR__ . '/../../assets/css/app-alert.css') ?>">
  <style>
    .teacher-actions { display:flex;align-items:center;gap:.45rem; }
    .delete-teacher-btn { width:30px;height:30px;display:inline-grid;place-items:center;border:1px solid #fecaca;border-radius:8px;background:#fff5f5;color:#dc2626;cursor:pointer; }
    .delete-teacher-btn:hover { background:#fee2e2; }
  </style>
</head>

<body>
  <?php include __DIR__ . '/includes/sidebar.php'; ?>
  <div class="main">
    <div class="topbar">
      <form method="GET" style="position:relative">
        <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Search teachers..."
          style="border:1.5px solid #e5e7eb;border-radius:8px;padding:.42rem .9rem .42rem 2.2rem;font-size:.82rem;font-family:'Inter',sans-serif;outline:none;width:230px;background:#f9fafb url(\"
          data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='13' height='13' viewBox='0 0 24 24'
          fill='none' stroke='%239ca3af' stroke-width='2' %3E%3Ccircle cx='11' cy='11' r='8' /%3E%3Cpath
          d='m21 21-4.35-4.35' /%3E%3C/svg%3E\") no-repeat .7rem center">
      </form>
      <div class="topbar-right">
        <div class="admin-info"><strong>Admin User</strong><span>System Administrator</span></div>
        <div class="av">A</div>
        <a href="<?= BASE_URL ?>pages/auth/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
      </div>
    </div>
    <div class="content">
      <div class="page-head" style="display:flex;align-items:center;justify-content:space-between">
        <div>
          <h1>Registered Teachers</h1>
          <p>Manage all teacher accounts in the system.</p>
        </div>
        <div style="display:flex;gap:.6rem">
          <a href="<?= BASE_URL ?>pages/admin/export_teachers_pdf.php?q=<?= urlencode($search) ?>" target="_blank" class="btn-green" style="text-decoration:none"><i class="fas fa-file-pdf"></i> Export PDF</a>
          <a href="<?= BASE_URL ?>pages/admin/create_teacher.php" class="btn-green" style="text-decoration:none"><i class="fas fa-user-plus"></i> Add Teacher</a>
        </div>
      </div>
      <div class="panel">
        <div class="panel-header">
          <h3><i class="fas fa-chalkboard-teacher"></i> All Teachers</h3>
          <span class="badge-pill badge-green"><?= $total ?> Total</span>
        </div>
        <div class="tbl-wrap">
          <table>
            <thead>
              <tr>
                <th>Full Name</th>
                <th>Username</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($rows && $rows->num_rows > 0):
                $colors = ['#6A5AE0', '#2563eb', '#7c3aed', '#b45309', '#be185d'];
                $ci = 0;
                while ($r = $rows->fetch_assoc()):
                  $init = strtoupper(substr($r['fullname'], 0, 1) . (strpos($r['fullname'], ' ') !== false ? substr($r['fullname'], strpos($r['fullname'], ' ') + 1, 1) : ''));
                  $color = $colors[$ci++ % count($colors)]; ?>
                  <tr>
                    <td style="display:flex;align-items:center">
                      <?php if (!empty($r['profile_pic']) && file_exists(__DIR__ . '/../../' . $r['profile_pic'])): ?>
                        <img src="<?= BASE_URL . htmlspecialchars($r['profile_pic']) ?>?v=<?= filemtime(__DIR__ . '/../../' . $r['profile_pic']) ?>"
                             alt="<?= htmlspecialchars($r['fullname']) ?>"
                             style="width:30px;height:30px;border-radius:50%;object-fit:cover;margin-right:.5rem;flex-shrink:0;border:1.5px solid #e5e7eb;">
                      <?php else: ?>
                        <span class="av-init" style="background:<?= $color ?>"><?= $init ?></span>
                      <?php endif; ?>
                      <?= htmlspecialchars($r['fullname']) ?>
                    </td>
                    <td><?= htmlspecialchars($r['username']) ?></td>
                    <td>
                      <div class="teacher-actions">
                      <button onclick="openEditModal(<?= $r['id'] ?>)" class="edit-btn" title="Edit"><i
                          class="fas fa-pen"></i></button>
                      <button type="button" class="delete-teacher-btn" title="Remove teacher" aria-label="Remove <?= htmlspecialchars($r['fullname'], ENT_QUOTES) ?>"
                        onclick="removeTeacher(<?= (int) $r['id'] ?>, <?= htmlspecialchars(json_encode($r['fullname'], JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES) ?>)"><i class="fas fa-trash"></i></button>
                      </div>
                    </td>
                  </tr>
                <?php endwhile; else: ?>
                <tr>
                  <td colspan="3" style="text-align:center;color:#9ca3af;padding:2rem">No teachers found.</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
        <div class="tbl-footer">
          <span>Showing <?= min($perPage, $total - ($page - 1) * $perPage) ?> of <?= $total ?> teachers</span>
          <div class="pagination">
            <a href="?p=<?= $page - 1 ?>&q=<?= urlencode($search) ?>"
              class="pg-btn <?= $page <= 1 ? 'disabled' : '' ?>"><i class="fas fa-chevron-left"></i></a>
            <?php for ($i = 1; $i <= $pages; $i++): ?>
              <a href="?p=<?= $i ?>&q=<?= urlencode($search) ?>"
                class="pg-btn <?= $i == $page ? 'active' : '' ?>"><?= $i ?></a>
            <?php endfor; ?>
            <a href="?p=<?= $page + 1 ?>&q=<?= urlencode($search) ?>"
              class="pg-btn <?= $page >= $pages ? 'disabled' : '' ?>"><i class="fas fa-chevron-right"></i></a>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?php include __DIR__ . '/includes/edit_modal.php'; ?>
  <script src="<?= BASE_URL ?>assets/js/app-alert.js?v=<?= filemtime(__DIR__ . '/../../assets/js/app-alert.js') ?>"></script>
  <script>
    async function removeTeacher(teacherId, teacherName) {
      const confirmed = await showAppConfirm(`Remove ${teacherName}? This also deletes the teacher's courses, course materials, and student enrollments.`, {
        title: 'Remove teacher?', type: 'warning', confirmText: 'Remove'
      });
      if (!confirmed) return;

      const payload = new FormData();
      payload.append('teacher_id', teacherId);
      payload.append('csrf_token', <?= json_encode($csrfToken) ?>);
      try {
        const response = await fetch('<?= BASE_URL ?>handlers/delete_teacher.php', { method: 'POST', body: payload });
        const result = await response.json();
        if (!result.success) {
          await showAppAlert(result.message || 'Could not remove teacher.', { title: 'Unable to remove teacher', type: 'error' });
          return;
        }
        await showAppAlert(result.message || 'Teacher removed.', { title: 'Teacher removed', type: 'success' });
        location.reload();
      } catch (error) {
        await showAppAlert('Could not remove teacher. Please try again.', { title: 'Connection error', type: 'error' });
      }
    }
  </script>
</body>

</html>
