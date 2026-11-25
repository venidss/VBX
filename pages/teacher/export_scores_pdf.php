<?php
session_start();
require_once __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: ' . BASE_URL . 'pages/auth/login.php');
    exit();
}
$teacher_id = (int) $_SESSION['user_id'];

$tabs = ['section_quizzes' => 'Section Quiz', 'quizzes' => 'Course Quiz', 'activities' => 'Activity', 'code_lab' => 'Code Lab'];
$categoryTabs = ['all' => 'All Scores', 'quizzes' => 'Quizzes', 'activities' => 'Activities', 'code_lab' => 'Code Lab'];
$tab = $_GET['tab'] ?? 'all';
if (!isset($categoryTabs[$tab])) $tab = 'all';

$rows = [];
$queries = [
    'section_quizzes' => 'SELECT u.fullname student, u.student_number lrn, u.grade_section section_name,
        CONCAT("Lesson ", ls.lesson_number, " / Section ", ls.section_number, ": ", sq.title) item,
        CONCAT(sqa.score, "/", sqa.total_questions) result,
        IF(sqa.passed = 1, "Passed", "Failed") status, sqa.attempted_at recorded_at,
        NULL code, NULL tab_switches, "Section Quiz" type
        FROM section_quiz_attempts sqa
        JOIN section_quizzes sq ON sq.id = sqa.section_quiz_id
        JOIN lesson_sections ls ON ls.id = sq.section_id
        JOIN users u ON u.id = sqa.student_id
        WHERE EXISTS (SELECT 1 FROM enrollments e JOIN courses c ON c.id = e.course_id
                      WHERE e.student_id = u.id AND c.teacher_id = ?)
        ORDER BY sqa.attempted_at DESC',
    'quizzes' => 'SELECT u.fullname student, u.student_number lrn, u.grade_section section_name,
        CONCAT(c.course_name, ": ", q.title) item,
        CONCAT(qa.score, "/", qa.total_questions) result,
        "Submitted" status, qa.submission_date recorded_at,
        NULL code, NULL tab_switches, "Course Quiz" type
        FROM quiz_attempts qa
        JOIN quizzes q ON q.id = qa.quiz_id
        JOIN courses c ON c.id = q.course_id AND c.teacher_id = ?
        JOIN users u ON u.id = qa.student_id
        WHERE EXISTS (SELECT 1 FROM enrollments e WHERE e.student_id = u.id AND e.course_id = c.id)
        ORDER BY qa.submission_date DESC',
    'activities' => 'SELECT u.fullname student, u.student_number lrn, u.grade_section section_name,
        CONCAT(c.course_name, ": ", a.title) item,
        COALESCE(CAST(s.grade AS CHAR), "Not graded") result,
        COALESCE(s.status, "Submitted") status, s.submission_date recorded_at,
        NULL code, NULL tab_switches, "Activity" type
        FROM activity_submissions s
        JOIN activities a ON a.id = s.activity_id
        JOIN courses c ON c.id = a.course_id AND c.teacher_id = ?
        JOIN users u ON u.id = s.student_id
        WHERE EXISTS (SELECT 1 FROM enrollments e WHERE e.student_id = u.id AND e.course_id = c.id)
        ORDER BY s.submission_date DESC',
    'code_lab' => 'SELECT u.fullname student, u.student_number lrn, u.grade_section section_name,
        sim.problem_id item, "—" result, "Saved code" status, sim.updated_at recorded_at,
        sim.code code, sim.tab_switches tab_switches, "Code Lab" type
        FROM vbnet_simulations sim
        JOIN users u ON u.id = sim.student_id
        WHERE EXISTS (SELECT 1 FROM enrollments e JOIN courses c ON c.id = e.course_id
                      WHERE e.student_id = u.id AND c.teacher_id = ?)
        ORDER BY sim.updated_at DESC'
];

foreach ($queries as $kind => $sql) {
    $stmt = $conn->prepare($sql);
    if (!$stmt) continue;
    $stmt->bind_param('i', $teacher_id);
    $stmt->execute();
    $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $rows[$kind] = $items;
    $stmt->close();
}

$allRows = $rows ? array_merge(...array_values($rows)) : [];
$visible = match ($tab) {
    'all'        => $allRows,
    'quizzes'    => array_merge($rows['section_quizzes'] ?? [], $rows['quizzes'] ?? []),
    default      => $rows[$tab] ?? [],
};
usort($visible, static fn($a, $b) => strcmp($b['recorded_at'] ?? '', $a['recorded_at'] ?? ''));

// Apply the same server-side filters as the main page
$fSearch  = trim($_GET['q'] ?? '');
$fType    = trim($_GET['type'] ?? '');
$fGrade   = trim($_GET['grade'] ?? '');
$fDays    = (int) ($_GET['days'] ?? 0);
$cutoffTs = $fDays > 0 ? (time() - $fDays * 86400) : 0;

$visible = array_values(array_filter($visible, static function ($row) use ($fSearch, $fType, $fGrade, $cutoffTs) {
    if ($fSearch !== '' && stripos($row['student'] . ' ' . $row['item'], $fSearch) === false) return false;
    if ($fType  !== '' && ($row['type'] ?? '') !== $fType) return false;
    if ($fGrade !== '' && ($row['section_name'] ?? '') !== $fGrade) return false;
    if ($cutoffTs > 0) {
        $ts = strtotime($row['recorded_at'] ?? '') ?: 0;
        if ($ts === 0 || $ts < $cutoffTs) return false;
    }
    return true;
}));

// Group by section
$grouped = [];
foreach ($visible as $row) {
    $grouped[$row['section_name'] ?: 'Unassigned'][] = $row;
}
ksort($grouped);

$tabLabel = $categoryTabs[$tab];
$totalCount = count($visible);

// Build a human-readable filter summary for the PDF header
$filterParts = [];
if ($fType !== '')   $filterParts[] = 'Type: ' . $fType;
if ($fGrade !== '')  $filterParts[] = 'Section: ' . $fGrade;
if ($fDays > 0)      $filterParts[] = 'Last ' . $fDays . ' days';
if ($fSearch !== '') $filterParts[] = 'Search: "' . $fSearch . '"';
$filterSummary = $filterParts ? implode(' · ', $filterParts) : '';
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>All Scores – VB Explorer</title>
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
    max-width: 900px; margin-left: auto; margin-right: auto;
  }

  h2 { font-size: 14px; font-weight: 700; color: #14172B; margin-bottom: 2px; }
  .sub { font-size: 9.5px; color: #6b7280; margin-bottom: 16px; }

  .section-label {
    background: #f3f0ff; border-left: 3px solid #6A5AE0;
    padding: 4px 10px; font-size: 10px; font-weight: 700;
    color: #6A5AE0; margin-bottom: 0; margin-top: 14px;
    page-break-after: avoid;
  }

  table { width: 100%; border-collapse: collapse; font-size: 10px; margin-bottom: 4px; }
  thead th {
    background: #6A5AE0; color: #fff;
    padding: 6px 8px; text-align: left;
    font-size: 9px; text-transform: uppercase; letter-spacing: .04em;
  }
  tbody tr:nth-child(even) { background: #f8f9fe; }
  tbody td { padding: 5px 8px; border-bottom: 1px solid #ebebf5; color: #374151; }
  .no { color: #aaa; text-align: center; width: 20px; }
  .pill {
    display: inline-block; padding: 2px 6px; border-radius: 10px;
    font-size: 8.5px; font-weight: 700;
  }
  .pill-sq  { background: #f0eaff; color: #5d35cf; }
  .pill-cq  { background: #e2f4ff; color: #176bd2; }
  .pill-act { background: #e8f9e8; color: #278038; }
  .pill-cl  { background: #f3e6ff; color: #772bea; }
  .status-pass   { color: #087c35; font-weight: 700; }
  .status-fail   { color: #b42318; font-weight: 700; }
  .status-other  { color: #514990; }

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
  <span>All Scores — <?= htmlspecialchars($tabLabel) ?></span>
  <button onclick="window.print()">🖨️ Print / Save PDF</button>
</div>

<div class="wrap">
  <h2>All Scores — <?= htmlspecialchars($tabLabel) ?></h2>
  <div class="sub">Generated <?= date('F j, Y g:i A') ?> &nbsp;·&nbsp; <?= $totalCount ?> record<?= $totalCount !== 1 ? 's' : '' ?><?= $filterSummary ? ' &nbsp;·&nbsp; <strong>' . htmlspecialchars($filterSummary) . '</strong>' : '' ?></div>

  <?php if (empty($visible)): ?>
    <p style="color:#9ca3af;text-align:center;padding:30px 0">No records found.</p>
  <?php else: ?>
    <?php foreach ($grouped as $secName => $secRows): ?>
      <div class="section-label"><?= htmlspecialchars($secName) ?> &nbsp;·&nbsp; <?= count($secRows) ?> record<?= count($secRows) !== 1 ? 's' : '' ?></div>
      <table>
        <thead>
          <tr>
            <th class="no">#</th>
            <th>Type</th>
            <th>Student</th>
            <th>LRN</th>
            <th>Assessment</th>
            <th>Score / Result</th>
            <th>Status</th>
            <th>Date</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($secRows as $i => $row):
            $typePill = match($row['type']) {
                'Section Quiz' => 'pill-sq',
                'Course Quiz'  => 'pill-cq',
                'Activity'     => 'pill-act',
                'Code Lab'     => 'pill-cl',
                default        => 'pill-sq',
            };
            $statusClass = strtolower($row['status'] ?? '') === 'passed' ? 'status-pass'
                         : (strtolower($row['status'] ?? '') === 'failed' ? 'status-fail' : 'status-other');
            $dateStr = !empty($row['recorded_at']) ? date('M j, Y', strtotime($row['recorded_at'])) : '—';
          ?>
          <tr>
            <td class="no"><?= $i + 1 ?></td>
            <td><span class="pill <?= $typePill ?>"><?= htmlspecialchars($row['type']) ?></span></td>
            <td><?= htmlspecialchars($row['student'] ?? '—') ?></td>
            <td><?= htmlspecialchars($row['lrn'] ?? '—') ?></td>
            <td><?= htmlspecialchars($row['item'] ?? '—') ?></td>
            <td><?= htmlspecialchars($row['result'] ?? '—') ?></td>
            <td class="<?= $statusClass ?>"><?= htmlspecialchars($row['status'] ?? '—') ?></td>
            <td><?= $dateStr ?></td>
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
