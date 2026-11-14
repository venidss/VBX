<?php
session_start();
include __DIR__ . '/../../config/db.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: " . BASE_URL . "pages/auth/login.php");
    exit();
}

$search  = trim($_GET['q'] ?? '');

$sqlParts = ["role='teacher'"];
$types = $params = [];

if ($search !== '') {
    $sqlParts[] = "(fullname LIKE ? OR username LIKE ?)";
    $types[] = "ss"; $wild = "%$search%";
    $params[] = $wild; $params[] = $wild;
}

$typeStr = implode('', $types);
$stmt = $conn->prepare("SELECT fullname, username, email, department FROM users WHERE " . implode(" AND ", $sqlParts) . " ORDER BY fullname");
if (!empty($params)) $stmt->bind_param($typeStr, ...$params);
$stmt->execute();
$teachers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Teacher List – VB Explorer</title>
<style>
  @page { size: A4 portrait; margin: 0; }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: 'Segoe UI', Arial, sans-serif; font-size: 11px; color: #14172B; background: #f5f6fa; }

  .print-bar {
    position: fixed; top: 0; left: 0; right: 0;
    background: linear-gradient(135deg, #6A5AE0, #7B61FF);
    color: #fff; padding: 9px 20px;
    display: flex; align-items: center; justify-content: space-between;
    font-size: 12px; font-weight: 600;
    box-shadow: 0 2px 8px rgba(106,90,224,.25);
  }
  .print-bar button {
    background: #fff; color: #6A5AE0; border: none; border-radius: 7px;
    padding: 6px 16px; font-size: 11.5px; font-weight: 700; cursor: pointer;
    display: flex; align-items: center; gap: 5px;
    font-family: 'Segoe UI', Arial, sans-serif;
  }
  .print-bar button:hover { background: #f3f0ff; }

  .wrap {
    margin-top: 50px; padding: 24px;
    max-width: 780px; margin-left: auto; margin-right: auto;
  }

  h2 { font-size: 14px; font-weight: 700; color: #14172B; margin-bottom: 2px; }
  .sub { font-size: 9.5px; color: #6b7280; margin-bottom: 16px; }

  table { width: 100%; border-collapse: collapse; font-size: 10.5px; }
  thead th {
    background: #6A5AE0; color: #fff;
    padding: 6px 8px; text-align: left;
    font-size: 9px; text-transform: uppercase; letter-spacing: .04em;
  }
  tbody tr:nth-child(even) { background: #f8f9fe; }
  tbody td { padding: 5px 8px; border-bottom: 1px solid #ebebf5; color: #374151; }
  .no { color: #aaa; text-align: center; width: 24px; }

  .footer { margin-top: 16px; font-size: 9px; color: #9ca3af; text-align: right; }

  @media print {
    .print-bar { display: none !important; }
    .wrap { margin-top: 0 !important; padding: 14mm 16mm !important; }
    body { background: #fff; }
  }
</style>
</head>
<body>

<div class="print-bar">
  <span>Teacher List</span>
  <button onclick="window.print()">🖨️ Print / Save PDF</button>
</div>

<div class="wrap">
  <h2>Registered Teachers</h2>
  <div class="sub">Generated <?= date('F j, Y g:i A') ?> &nbsp;·&nbsp; <?= count($teachers) ?> teacher<?= count($teachers) !== 1 ? 's' : '' ?></div>

  <table>
    <thead>
      <tr>
        <th class="no">#</th>
        <th>Full Name</th>
        <th>Username</th>
        <th>Email</th>
        <th>Department</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($teachers)): ?>
        <tr><td colspan="5" style="text-align:center;color:#999;padding:20px">No teachers found.</td></tr>
      <?php else: ?>
        <?php foreach ($teachers as $i => $t): ?>
          <tr>
            <td class="no"><?= $i + 1 ?></td>
            <td><?= htmlspecialchars($t['fullname'] ?? '—') ?></td>
            <td>@<?= htmlspecialchars($t['username'] ?? '—') ?></td>
            <td style="color:#6b7280"><?= htmlspecialchars($t['email'] ?? '—') ?></td>
            <td style="color:#6b7280"><?= htmlspecialchars($t['department'] ?? '—') ?></td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>

  <div class="footer">VB Explorer &nbsp;·&nbsp; <?= date('F j, Y') ?></div>
</div>

</body>
</html>
