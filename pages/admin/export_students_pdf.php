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

$search  = trim($_GET['q'] ?? '');
$section = trim($_GET['section'] ?? '');

$sqlParts = ["role='student'"];
$types = $params = [];

if ($search !== '') {
    $sqlParts[] = "(fullname LIKE ? OR student_number LIKE ?)";
    $types[] = "ss"; $wild = "%$search%";
    $params[] = $wild; $params[] = $wild;
}
if ($section !== '') {
    $sqlParts[] = "(grade_section = ? OR grade_section LIKE CONCAT('% - ', ?))";
    $types[] = "ss"; $params[] = $section; $params[] = $section;
}

$typeStr = implode('', $types);
$stmt = $conn->prepare("SELECT fullname, student_number, grade_section FROM users WHERE " . implode(" AND ", $sqlParts) . " ORDER BY grade_section, fullname");
if (!empty($params)) $stmt->bind_param($typeStr, ...$params);
$stmt->execute();
$students = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Group by section
$grouped = [];
foreach ($students as $s) {
    $grouped[$s['grade_section'] ?: 'Unassigned'][] = $s;
}
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Student List – VB Explorer</title>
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

  .section-label {
    background: #f3f0ff; border-left: 3px solid #6A5AE0;
    padding: 4px 10px; font-size: 10px; font-weight: 700;
    color: #6A5AE0; margin-bottom: 0; margin-top: 14px;
    page-break-after: avoid;
  }

  table { width: 100%; border-collapse: collapse; font-size: 10.5px; margin-bottom: 4px; }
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
  <span>Student List<?= $section ? ' — ' . htmlspecialchars($section) : '' ?></span>
  <button onclick="window.print()">🖨️ Print / Save PDF</button>
</div>

<div class="wrap">
  <h2>Registered Students<?= $section ? ' — ' . htmlspecialchars($section) : '' ?></h2>
  <div class="sub">Generated <?= date('F j, Y g:i A') ?> &nbsp;·&nbsp; <?= count($students) ?> student<?= count($students) !== 1 ? 's' : '' ?></div>

  <?php if (empty($students)): ?>
    <p style="color:#9ca3af;text-align:center;padding:30px 0">No students found.</p>
  <?php else: ?>
    <?php foreach ($grouped as $secName => $secStudents): ?>
      <div class="section-label"><?= htmlspecialchars($secName) ?> &nbsp;·&nbsp; <?= count($secStudents) ?> student<?= count($secStudents) !== 1 ? 's' : '' ?></div>
      <table>
        <thead>
          <tr>
            <th class="no">#</th>
            <th>Full Name</th>
            <th>Learner's Reference No.</th>
            <th>Grade &amp; Section</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($secStudents as $i => $s): ?>
            <tr>
              <td class="no"><?= $i + 1 ?></td>
              <td><?= htmlspecialchars($s['fullname'] ?? '—') ?></td>
              <td><?= htmlspecialchars($s['student_number'] ?? '—') ?></td>
              <td><?= htmlspecialchars($s['grade_section'] ?? '—') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endforeach; ?>
  <?php endif; ?>

  <div class="footer">VB Explorer &nbsp;·&nbsp; <?= date('F j, Y') ?></div>
</div>

</body>
</html>
