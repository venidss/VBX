<?php
session_start();
include __DIR__ . '/../../config/db.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
  header("Location: /capstone/pages/auth/login.php");
  exit();
}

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
    $sqlParts[] = "grade_section = ?";
    $types .= "s";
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

$sections_list = $conn->query("SELECT DISTINCT grade_section FROM users WHERE role='student' ORDER BY grade_section");
?><!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>All Students – VB Explorer Admin</title>
  <?php include __DIR__ . '/includes/admin_style.php'; ?>
</head>

<body>
  <?php include __DIR__ . '/includes/sidebar.php'; ?>
  <div class="main">
    <div class="topbar">
      <form method="GET" style="display:flex;gap:.5rem;align-items:center">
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
        <a href="/capstone/pages/auth/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
      </div>
    </div>
    <div class="content">
      <div class="page-head" style="display:flex;align-items:center;justify-content:space-between">
        <div>
          <h1>All Registered Students</h1>
          <p>Global student enrollment database.</p>
        </div>
        <a href="#" onclick="window.print()" class="btn-green"><i class="fas fa-download"></i> Export List</a>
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
                <th>Student #</th>
                <th>Grade &amp; Section</th>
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
                    <td style="display:flex;align-items:center"><span class="av-init"
                        style="background:<?= $color ?>"><?= $init ?></span><?= htmlspecialchars($r['fullname']) ?></td>
                    <td><?= htmlspecialchars($r['student_number'] ?? '') ?></td>
                    <td><?= htmlspecialchars($r['grade_section'] ?? '') ?></td>
                    <td><button onclick="openEditModal(<?= $r['id'] ?>)" class="link-green"
                        style="background:none;border:none;cursor:pointer;font-family:'Inter',sans-serif;font-size:.8rem;font-weight:600;padding:0">Edit
                        profile</button></td>
                  </tr>
                <?php endwhile; else: ?>
                <tr>
                  <td colspan="4" style="text-align:center;color:#9ca3af;padding:2rem">No students found.</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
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
</body>

</html>