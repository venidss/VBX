<?php
session_start();
require_once __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: ' . BASE_URL . 'pages/auth/login.php');
    exit();
}
$teacher_id = (int) $_SESSION['user_id'];
$u = $conn->prepare('SELECT fullname FROM users WHERE id = ?');
$u->bind_param('i', $teacher_id);
$u->execute();
$teacher_name = $u->get_result()->fetch_assoc()['fullname'] ?? 'Teacher';
$u->close();

$tabs = ['section_quizzes' => 'Section Quizzes', 'quizzes' => 'Course Quizzes', 'activities' => 'Activities', 'code_lab' => 'Code Lab'];
$tab = $_GET['tab'] ?? 'section_quizzes';
if (!isset($tabs[$tab]) && $tab !== 'all') $tab = 'section_quizzes';

$rows = [];
$queries = [
    'section_quizzes' => 'SELECT u.fullname student, u.student_number lrn, u.grade_section section_name,
        CONCAT("Lesson ", ls.lesson_number, " / Section ", ls.section_number, ": ", sq.title) item,
        CONCAT(sqa.score, "/", sqa.total_questions) result,
        IF(sqa.passed = 1, "Passed", "Failed") status, sqa.attempted_at recorded_at,
        NULL code, NULL tab_switches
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
        NULL code, NULL tab_switches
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
        NULL code, NULL tab_switches
        FROM activity_submissions s
        JOIN activities a ON a.id = s.activity_id
        JOIN courses c ON c.id = a.course_id AND c.teacher_id = ?
        JOIN users u ON u.id = s.student_id
        WHERE EXISTS (SELECT 1 FROM enrollments e WHERE e.student_id = u.id AND e.course_id = c.id)
        ORDER BY s.submission_date DESC',
    'code_lab' => 'SELECT u.fullname student, u.student_number lrn, u.grade_section section_name,
        sim.problem_id item, "—" result, "Saved code" status, sim.updated_at recorded_at,
        sim.code code, sim.tab_switches tab_switches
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
    foreach ($items as &$item) $item['type'] = $tabs[$kind];
    unset($item);
    $rows[$kind] = $items;
    $stmt->close();
}
$visible = $tab === 'all' ? array_merge(...array_values($rows)) : ($rows[$tab] ?? []);
usort($visible, static fn($a, $b) => strcmp($b['recorded_at'] ?? '', $a['recorded_at'] ?? ''));

if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="teacher-scores-' . $tab . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Type', 'Student', 'LRN', 'Grade & Section', 'Assessment', 'Score / Result', 'Status', 'Date', 'Tab Switches']);
    foreach ($visible as $row) {
        $cells = array_map(static function ($value) {
            $value = (string) ($value ?? '');
            return preg_match('/^[=+@\-\t\r]/', $value) ? "'" . $value : $value;
        }, [$row['type'], $row['student'], $row['lrn'], $row['section_name'], $row['item'], $row['result'], $row['status'], $row['recorded_at'], $row['tab_switches']]);
        fputcsv($out, $cells);
    }
    fclose($out);
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>All Scores – VB Explorer</title>
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <style>
        .main { min-height:100vh; background:#FAFAFF; }
        .scores-content { padding:1.5rem; max-width:1500px; margin:auto; }
        .scores-head { display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem; margin-bottom:1.25rem; }
        .scores-head h1 { font-size:1.5rem; font-weight:800; margin:0; }
        .scores-head p { color:#6b7280; margin:.25rem 0 0; }
        .score-stats { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:.8rem; margin-bottom:1rem; }
        .score-stat { background:linear-gradient(135deg,#f3f0ff,#e8e5ff); border:1px solid #E6E9FF; border-radius:12px; padding:1rem; }
        .score-stat:nth-child(2) { background:linear-gradient(135deg,#eaf2ff,#dfe8ff); }
        .score-stat:nth-child(3) { background:linear-gradient(135deg,#eafbf0,#ddf8e7); }
        .score-stat:nth-child(4) { background:linear-gradient(135deg,#f3f0ff,#ebe3ff); }
        .score-stat strong { display:block; color:#6A5AE0; font-size:1.5rem; line-height:1.2; }
        .score-stat span { color:#5A5980; font-size:.76rem; font-weight:600; }
        @media(max-width:760px) { .score-stats { grid-template-columns:repeat(2,minmax(0,1fr)); } }
        .score-tabs { display:flex; flex-wrap:wrap; gap:.55rem; margin-bottom:1rem; }
        .score-tab { padding:.6rem .9rem; border-radius:9px; background:#fff; border:1px solid #E6E9FF; text-decoration:none; color:#374151; font-size:.82rem; font-weight:700; }
        .score-tab.active { background:linear-gradient(135deg,#6A5AE0,#4F8CFF); color:#fff; }
        .score-tab span { opacity:.75; margin-left:.25rem; }
        .score-table-wrap { background:#fff; border:1px solid #E6E9FF; border-radius:14px; overflow:auto; }
        .score-table { width:100%; border-collapse:collapse; min-width:850px; }
        .score-table th, .score-table td { padding:.85rem 1rem; border-bottom:1px solid #f0f0f7; text-align:left; font-size:.82rem; }
        .score-table th { color:#5A5980; background:#F8F8FE; font-size:.72rem; text-transform:uppercase; letter-spacing:.03em; }
        .score-table tr:last-child td { border-bottom:0; }
        .score-table .student { font-weight:700; color:#14172B; }
        .export-btn { display:inline-flex; align-items:center; gap:.45rem; padding:.65rem 1rem; border-radius:9px; background:#6A5AE0; color:#fff; text-decoration:none; font-size:.82rem; font-weight:700; }
        .export-btn:hover { color:#fff; background:#5949d1; }
        .empty { padding:2rem; text-align:center; color:#6b7280; }
        .view-code { border:0; border-radius:7px; background:#F3F0FF; color:#6A5AE0; padding:.4rem .7rem; font-size:.75rem; font-weight:700; cursor:pointer; }
        .code-overlay { display:none; position:fixed; inset:0; background:rgba(20,23,43,.65); z-index:2000; align-items:center; justify-content:center; padding:1rem; }
        .code-overlay.open { display:flex; }
        .code-dialog { background:#fff; border-radius:13px; width:min(760px,100%); max-height:85vh; display:flex; flex-direction:column; overflow:hidden; }
        .code-dialog header { padding:1rem 1.2rem; display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid #E6E9FF; }
        .code-dialog header h2 { font-size:1rem; margin:0; }
        .code-dialog pre { margin:0; padding:1.2rem; overflow:auto; background:#14172B; color:#e5e7eb; font-size:.82rem; }
        @media print { .sidebar,.score-tabs,.export-btn,.view-code,.code-overlay { display:none !important; } .main { margin:0 !important; } .score-table { min-width:0; } }
    </style>
</head>
<body>
    <div class="main">
        <div class="scores-content">
            <div class="scores-head">
                <div><h1><i class="fas fa-chart-bar" style="color:#6A5AE0"></i> All Scores</h1><p>Results from students enrolled in your courses</p></div>
                <div style="display:flex;gap:.5rem;flex-wrap:wrap"><button type="button" class="export-btn" style="border:0;cursor:pointer" onclick="window.print()"><i class="fas fa-file-pdf"></i> Export PDF</button><a class="export-btn" href="?tab=<?= urlencode($tab) ?>&export=csv"><i class="fas fa-download"></i> Export CSV</a></div>
            </div>
            <div class="score-stats">
                <?php foreach ($tabs as $key => $label): ?>
                    <div class="score-stat"><strong><?= count($rows[$key] ?? []) ?></strong><span><?= htmlspecialchars($label) ?></span></div>
                <?php endforeach; ?>
            </div>
            <nav class="score-tabs" aria-label="Score categories">
                <a class="score-tab <?= $tab === 'all' ? 'active' : '' ?>" href="?tab=all">All <span><?= array_sum(array_map('count', $rows)) ?></span></a>
                <?php foreach ($tabs as $key => $label): ?>
                    <a class="score-tab <?= $tab === $key ? 'active' : '' ?>" href="?tab=<?= urlencode($key) ?>"><?= htmlspecialchars($label) ?> <span><?= count($rows[$key] ?? []) ?></span></a>
                <?php endforeach; ?>
            </nav>
            <div class="score-table-wrap">
                <?php if (!$visible): ?>
                    <div class="empty">No results in this category yet.</div>
                <?php else: ?>
                    <table class="score-table">
                        <thead><tr><th>Type</th><th>Student</th><th>LRN</th><th>Grade & Section</th><th>Assessment</th><th>Score / Result</th><th>Status</th><th>Date</th><th>Details</th></tr></thead>
                        <tbody>
                            <?php foreach ($visible as $row): ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['type']) ?></td>
                                    <td class="student"><?= htmlspecialchars($row['student']) ?></td>
                                    <td><?= htmlspecialchars($row['lrn'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($row['section_name'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($row['item']) ?></td>
                                    <td><?= htmlspecialchars($row['result']) ?></td>
                                    <td><?= htmlspecialchars($row['status']) ?></td>
                                    <td><?= htmlspecialchars($row['recorded_at'] ?? '') ?></td>
                                    <td>
                                        <?php if ($row['type'] === 'Code Lab'): ?>
                                            <span><?= (int) ($row['tab_switches'] ?? 0) ?> tab switches</span><br>
                                            <button type="button" class="view-code" data-title="<?= htmlspecialchars($row['student'] . ' — ' . $row['item'], ENT_QUOTES) ?>" data-code="<?= htmlspecialchars($row['code'] ?? '', ENT_QUOTES) ?>">View Code</button>
                                        <?php else: ?>—<?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
            <div class="code-overlay" id="codeOverlay" role="dialog" aria-modal="true" aria-labelledby="codeTitle">
                <div class="code-dialog">
                    <header><h2 id="codeTitle">Student Code</h2><button type="button" class="view-code" id="closeCode">Close</button></header>
                    <pre id="codeContent"></pre>
                </div>
            </div>
        </div>
    </div>
    <script>
        const codeOverlay = document.getElementById('codeOverlay');
        document.querySelectorAll('.view-code[data-code]').forEach(button => button.addEventListener('click', () => {
            document.getElementById('codeTitle').textContent = button.dataset.title;
            document.getElementById('codeContent').textContent = button.dataset.code;
            codeOverlay.classList.add('open');
        }));
        document.getElementById('closeCode').addEventListener('click', () => codeOverlay.classList.remove('open'));
        codeOverlay.addEventListener('click', event => { if (event.target === codeOverlay) codeOverlay.classList.remove('open'); });
        document.addEventListener('keydown', event => { if (event.key === 'Escape') codeOverlay.classList.remove('open'); });
    </script>
</body>
</html>
