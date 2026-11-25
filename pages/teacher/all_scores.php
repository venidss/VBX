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

$tabs = ['section_quizzes' => 'Section Quiz', 'quizzes' => 'Course Quiz', 'activities' => 'Activity', 'code_lab' => 'Code Lab'];
$categoryTabs = ['all' => 'All Scores', 'quizzes' => 'Quizzes', 'activities' => 'Activities', 'code_lab' => 'Code Lab'];
$tab = $_GET['tab'] ?? 'quizzes';
if (!isset($categoryTabs[$tab])) $tab = 'quizzes';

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
$rowGroups = array_values($rows);
$allRows = $rowGroups ? array_merge(...$rowGroups) : [];
$visible = match ($tab) {
    'all' => $allRows,
    'quizzes' => array_merge($rows['section_quizzes'] ?? [], $rows['quizzes'] ?? []),
    default => $rows[$tab] ?? [],
};
usort($visible, static fn($a, $b) => strcmp($b['recorded_at'] ?? '', $a['recorded_at'] ?? ''));

// Server-side filter params (used by both page display and exports)
$fSearch = trim($_GET['q'] ?? '');
$fType   = trim($_GET['type'] ?? '');
$fGrade  = trim($_GET['grade'] ?? '');
$fDays   = (int) ($_GET['days'] ?? 0);
$cutoffTs = $fDays > 0 ? (time() - $fDays * 86400) : 0;

$visible = array_filter($visible, static function ($row) use ($fSearch, $fType, $fGrade, $cutoffTs) {
    if ($fSearch !== '' && stripos($row['student'] . ' ' . $row['item'], $fSearch) === false) return false;
    if ($fType  !== '' && ($row['type'] ?? '') !== $fType) return false;
    if ($fGrade !== '' && ($row['section_name'] ?? '') !== $fGrade) return false;
    if ($cutoffTs > 0) {
        $ts = strtotime($row['recorded_at'] ?? '') ?: 0;
        if ($ts === 0 || $ts < $cutoffTs) return false;
    }
    return true;
});
$visible = array_values($visible);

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
        .main { min-height:100vh; width:auto; background:#f7f6ff; }
        .scores-content { box-sizing:border-box; width:100%; min-height:100vh; padding:clamp(.75rem,1.4vw,1.35rem); max-width:none; margin:0; display:flex; flex-direction:column; }
        .scores-head { display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem; padding:1.05rem 1.25rem; margin-bottom:.55rem; background:linear-gradient(115deg,#fff 0%,#f4f1ff 55%,#e9e5ff 100%); }
        .scores-head h1 { font-size:1.55rem; font-weight:800; letter-spacing:-.04em; color:#17143e; margin:0; }
        .scores-head p { color:#66648d; margin:.2rem 0 0; font-size:.85rem; }
        .score-stats { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:.55rem; margin-bottom:.55rem; }
        .score-stat { display:flex; align-items:center; gap:.75rem; background:linear-gradient(120deg,#eee8ff,#ded6ff); border:1px solid #e3dcff; border-radius:12px; padding:.65rem .8rem; min-height:67px; }
        .score-stat:nth-child(2) { background:linear-gradient(120deg,#e5efff,#d7e5ff); border-color:#d9e5ff; }
        .score-stat:nth-child(3) { background:linear-gradient(120deg,#e0f9ec,#d0f3e1); border-color:#d5f0e0; }
        .score-stat:nth-child(4) { background:linear-gradient(120deg,#f0e5ff,#e3d2ff); border-color:#e7dbff; }
        .stat-icon { width:43px;height:43px; flex:none;border-radius:50%;display:grid;place-items:center;background:#d2c5ff;color:#6041e9;font-size:1.12rem; }
        .score-stat:nth-child(2) .stat-icon { background:#c5dbff;color:#1760e8; }
        .score-stat:nth-child(3) .stat-icon { background:#b8f1d0;color:#0a9f5b; }
        .score-stat:nth-child(4) .stat-icon { background:#d9bfff;color:#772bea; }
        .score-stat strong { display:block; color:#15143e; font-size:1.45rem; line-height:1.05; }
        .score-stat span { color:#413d75; font-size:.68rem; font-weight:700; }
        .score-tabs { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:.35rem; padding:.4rem; margin-bottom:.55rem; border-left:5px solid #6544ed; background:linear-gradient(90deg,#f2eeff,#fff); box-shadow:0 2px 8px #4432a414; }
        .score-tab { display:flex; justify-content:center; align-items:center; gap:.45rem; padding:.63rem .6rem; border-radius:10px; background:rgba(255,255,255,.78); border:1px solid #eee9ff; text-decoration:none; color:#6c58c3; font-size:.8rem; font-weight:700; box-shadow:0 2px 6px #5843c012; }
        .score-tab.active { background:linear-gradient(120deg,#7857ef,#5a43e9); color:#fff; }
        .score-tab span { opacity:.8; }
        .score-table-wrap { flex:1; min-height:340px; display:flex; flex-direction:column; background:#fff; border:1px solid #e2dcff; border-radius:14px; overflow:hidden; box-shadow:0 2px 7px #4b3fc21a; }
        .score-table-scroll { flex:1; min-height:0; overflow:auto; }
        .score-filters { display:flex; align-items:center; gap:.4rem; padding:.42rem; margin:.4rem .45rem .55rem; border:1px solid #e5dfff; border-radius:14px; box-shadow:0 2px 8px #4b3fc210; min-width:800px; }
        .filter-search { display:flex;align-items:center;gap:.5rem;flex:1;min-width:180px;padding:.52rem .75rem;color:#765de2;border:1px solid #e8e3ff;border-radius:10px; }
        .filter-search input { border:0;outline:0;width:100%;font:inherit;font-size:.75rem;color:#34315e;background:transparent; }
        .score-filters select { min-width:118px;padding:.55rem .65rem;border:1px solid #e8e3ff;border-radius:10px;background:#fff;color:#514b7c;font-size:.72rem;font-weight:600;font-family:inherit; }
        .reset-filter { margin-left:auto;border:1px solid #8b76ff;border-radius:20px;padding:.48rem .85rem;background:#fff;color:#6f55ee;font-size:.72rem;font-weight:700;cursor:pointer;white-space:nowrap; }
        .score-table { width:100%; border-collapse:collapse; min-width:900px; }
        .score-table th, .score-table td { padding:.65rem .55rem; border-bottom:1px solid #efedfa; text-align:left; font-size:.72rem; }
        .score-table th { color:#514990; background:#f2efff; font-size:.61rem; text-transform:uppercase; letter-spacing:.02em; }
        .score-table tr:last-child td { border-bottom:0; }
        .score-table .student { font-weight:700; color:#171638; }
        .type-pill { display:inline-flex;align-items:center;gap:.35rem;max-width:94px;padding:.3rem .48rem;border-radius:16px;background:#f0eaff;color:#5d35cf;font-size:.62rem;font-weight:700;line-height:1.15; }
        .type-pill.activity { background:#e8f9e8;color:#278038; }.type-pill.course { background:#e2f4ff;color:#176bd2; }.type-pill.code { background:#f3e6ff;color:#772bea; }
        .score-value { min-width:66px;font-weight:700;color:#28244b; }.score-track { width:68px;height:4px;margin-top:3px;border-radius:6px;background:#ddd9f1;overflow:hidden; }.score-fill {height:100%;background:#6950e9;border-radius:6px;}.score-fill.good {background:#139b4b;}
        .status-pill { display:inline-flex;align-items:center;gap:.28rem;padding:.27rem .5rem;border-radius:14px;background:#d6f8e2;color:#087c35;font-size:.62rem;font-weight:700;white-space:nowrap; }.status-pill.failed { background:#ffe0e0;color:#b42318; }.status-pill.neutral { background:#f0edff;color:#6553b5; }
        .date-cell { white-space:nowrap;color:#3d395e;font-size:.63rem!important; }.details-btn { width:30px;height:30px;display:inline-grid;place-items:center;border:1px solid #e3ddff;border-radius:9px;background:#fff;color:#7052f3;cursor:pointer; }
        .export-btn { display:inline-flex; align-items:center; gap:.45rem; padding:.58rem .8rem; border-radius:10px; background:linear-gradient(120deg,#7957ee,#5b45e7); color:#fff; text-decoration:none; font-size:.76rem; font-weight:700; box-shadow:0 3px 8px #6048d52c; }
        .export-btn:hover { color:#fff; background:#5949d1; }
        .empty { flex:1; display:grid; place-items:center; min-height:240px; padding:2rem; text-align:center; color:#6b7280; }
        .view-code { border:0; border-radius:7px; background:#F3F0FF; color:#6A5AE0; padding:.4rem .7rem; font-size:.75rem; font-weight:700; cursor:pointer; }
        .detail-overlay { display:none;position:fixed;inset:0;z-index:2100;align-items:center;justify-content:center;padding:1rem;background:#17143e88; }.detail-overlay.open{display:flex}.detail-card{width:min(460px,100%);padding:1.25rem;border-radius:16px;background:#fff;box-shadow:0 20px 60px #1113}.detail-card h2{margin:0 0 .9rem;color:#201b55}.detail-grid{display:grid;grid-template-columns:130px 1fr;gap:.55rem;font-size:.85rem}.detail-grid strong{color:#6a5ae0}.detail-close{float:right;border:0;background:#f1edff;color:#6145dc;border-radius:8px;padding:.4rem .65rem;cursor:pointer}
        .code-preview{max-height:260px;overflow:auto;white-space:pre-wrap;background:#17143e;color:#eee;padding:.85rem;border-radius:9px;font-size:.78rem}
        @media(max-width:760px) { .scores-content{padding:.65rem;min-height:100vh}.score-table-wrap{min-height:50vh}.score-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.score-tabs{grid-template-columns:repeat(2,minmax(0,1fr))}.scores-head{padding:.8rem}.score-filters{margin:.35rem;}.score-stat{padding:.55rem}.stat-icon{width:36px;height:36px} }
        .code-overlay { display:none; position:fixed; inset:0; background:rgba(20,23,43,.65); z-index:2000; align-items:center; justify-content:center; padding:1rem; }
        .code-overlay.open { display:flex; }
        .code-dialog { background:#fff; border-radius:13px; width:min(760px,100%); max-height:85vh; display:flex; flex-direction:column; overflow:hidden; }
        .code-dialog header { padding:1rem 1.2rem; display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid #E6E9FF; }
        .code-dialog header h2 { font-size:1rem; margin:0; }
        .code-dialog pre { margin:0; padding:1.2rem; overflow:auto; background:#14172B; color:#e5e7eb; font-size:.82rem; }
        @media print { .sidebar,.score-tabs,.score-filters,.export-btn,.view-code,.details-btn,.code-overlay,.detail-overlay { display:none !important; } .main { margin:0 !important; } .score-table { min-width:0; } }
    </style>
</head>
<body>
    <div class="main">
        <div class="scores-content">
            <div class="scores-head">
                <div><h1><i class="fas fa-chart-bar" style="color:#7255ed"></i> All Scores</h1><p>Results from students enrolled in your courses</p></div>
                <div style="display:flex;gap:.45rem;flex-wrap:wrap"><a class="export-btn" id="exportPdfBtn" href="export_scores_pdf.php?tab=<?= urlencode($tab) ?><?= $fType ? '&type=' . urlencode($fType) : '' ?><?= $fGrade ? '&grade=' . urlencode($fGrade) : '' ?><?= $fDays ? '&days=' . $fDays : '' ?><?= $fSearch ? '&q=' . urlencode($fSearch) : '' ?>" target="_blank"><i class="fas fa-file-pdf"></i> Export PDF</a><a class="export-btn" id="exportCsvBtn" href="?tab=<?= urlencode($tab) ?>&export=csv<?= $fType ? '&type=' . urlencode($fType) : '' ?><?= $fGrade ? '&grade=' . urlencode($fGrade) : '' ?><?= $fDays ? '&days=' . $fDays : '' ?><?= $fSearch ? '&q=' . urlencode($fSearch) : '' ?>"><i class="fas fa-download"></i> Export CSV</a></div>
            </div>
            <div class="score-stats">
                <div class="score-stat"><div class="stat-icon"><i class="fas fa-clipboard-list"></i></div><div><strong><?= count($rows['section_quizzes'] ?? []) ?></strong><span>Section Quizzes</span></div></div>
                <div class="score-stat"><div class="stat-icon"><i class="fas fa-graduation-cap"></i></div><div><strong><?= count($rows['quizzes'] ?? []) ?></strong><span>Course Quizzes</span></div></div>
                <div class="score-stat"><div class="stat-icon"><i class="fas fa-puzzle-piece"></i></div><div><strong><?= count($rows['activities'] ?? []) ?></strong><span>Activities</span></div></div>
                <div class="score-stat"><div class="stat-icon"><i class="fas fa-code"></i></div><div><strong><?= count($rows['code_lab'] ?? []) ?></strong><span>Code Lab</span></div></div>
            </div>
            <nav class="score-tabs" aria-label="Score categories">
                <a class="score-tab <?= $tab === 'all' ? 'active' : '' ?>" href="?tab=all"><i class="fas fa-star"></i> All Scores</a>
                <a class="score-tab <?= $tab === 'quizzes' ? 'active' : '' ?>" href="?tab=quizzes"><i class="fas fa-clipboard-check"></i> Quizzes</a>
                <a class="score-tab <?= $tab === 'activities' ? 'active' : '' ?>" href="?tab=activities"><i class="fas fa-tasks"></i> Activities</a>
                <a class="score-tab <?= $tab === 'code_lab' ? 'active' : '' ?>" href="?tab=code_lab"><i class="fas fa-code"></i> Code Lab</a>
            </nav>
            <div class="score-table-wrap">
                <?php $gradeOptions = array_values(array_unique(array_filter(array_column($allRows, 'section_name')))); sort($gradeOptions); ?>
                <div class="score-filters">
                    <label class="filter-search"><i class="fas fa-search"></i><input type="search" id="scoreSearch" placeholder="Search student or assessment..."></label>
                    <select id="typeFilter" aria-label="Filter by type"><option value="">▱ &nbsp; Type</option><option>Section Quiz</option><option>Course Quiz</option><option>Activity</option><option>Code Lab</option></select>
                    <select id="gradeFilter" aria-label="Filter by grade and section"><option value="">♟ &nbsp; Grade &amp; Section</option><?php foreach ($gradeOptions as $gradeOption): ?><option value="<?= htmlspecialchars($gradeOption, ENT_QUOTES) ?>"><?= htmlspecialchars($gradeOption) ?></option><?php endforeach; ?></select>
                    <select id="dateFilter" aria-label="Filter by date"><option value="">▦ &nbsp; Date</option><option value="7">Last 7 days</option><option value="30">Last 30 days</option><option value="365">Last year</option></select>
                    <button class="reset-filter" type="button" id="resetFilters"><i class="fas fa-sync-alt"></i> Reset</button>
                </div>
                <?php if (!$visible): ?>
                    <div class="empty">No results in this category yet.</div>
                <?php else: ?>
                    <div class="score-table-scroll"><table class="score-table">
                        <thead><tr><th>Type</th><th>Student</th><th>LRN</th><th>Grade & Section</th><th>Assessment</th><th>Score / Result</th><th>Status</th><th>Date</th><th>Details</th></tr></thead>
                        <tbody>
                            <?php foreach ($visible as $row): ?>
                                <?php
                                    $typeClass = $row['type'] === 'Activity' ? 'activity' : ($row['type'] === 'Course Quiz' ? 'course' : ($row['type'] === 'Code Lab' ? 'code' : ''));
                                    $typeIcon = $row['type'] === 'Activity' ? 'fa-puzzle-piece' : ($row['type'] === 'Course Quiz' ? 'fa-graduation-cap' : ($row['type'] === 'Code Lab' ? 'fa-code' : 'fa-clipboard-list'));
                                    $scorePercent = null;
                                    if (preg_match('/^(\d+(?:\.\d+)?)\s*\/\s*(\d+(?:\.\d+)?)$/', (string) $row['result'], $scoreMatch) && (float) $scoreMatch[2] > 0) $scorePercent = min(100, max(0, (float) $scoreMatch[1] / (float) $scoreMatch[2] * 100));
                                    $recordTs = strtotime($row['recorded_at'] ?? '') ?: 0;
                                    $detailData = htmlspecialchars(json_encode(['student' => $row['student'], 'type' => $row['type'], 'lrn' => $row['lrn'] ?? '', 'section' => $row['section_name'] ?? '', 'item' => $row['item'], 'result' => $row['result'], 'status' => $row['status'], 'date' => $row['recorded_at'] ?? '', 'switches' => (int) ($row['tab_switches'] ?? 0), 'code' => $row['code'] ?? ''], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP), ENT_QUOTES);
                                ?>
                                <tr class="score-row" data-type="<?= htmlspecialchars($row['type'], ENT_QUOTES) ?>" data-student="<?= htmlspecialchars($row['student'], ENT_QUOTES) ?>" data-item="<?= htmlspecialchars($row['item'], ENT_QUOTES) ?>" data-grade="<?= htmlspecialchars($row['section_name'] ?? '', ENT_QUOTES) ?>" data-date="<?= $recordTs ?>">
                                    <td><span class="type-pill <?= $typeClass ?>"><i class="fas <?= $typeIcon ?>"></i><?= htmlspecialchars($row['type']) ?></span></td>
                                    <td class="student"><?= htmlspecialchars($row['student']) ?></td>
                                    <td><?= htmlspecialchars($row['lrn'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($row['section_name'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($row['item']) ?></td>
                                    <td><div class="score-value"><?= htmlspecialchars($row['result']) ?></div><?php if ($scorePercent !== null): ?><div class="score-track"><div class="score-fill <?= $scorePercent >= 70 ? 'good' : '' ?>" style="width:<?= $scorePercent ?>%"></div></div><?php endif; ?></td>
                                    <td><span class="status-pill <?= strtolower($row['status']) === 'failed' ? 'failed' : (strtolower($row['status']) === 'passed' ? '' : 'neutral') ?>"><i class="fas <?= strtolower($row['status']) === 'failed' ? 'fa-times-circle' : (strtolower($row['status']) === 'passed' ? 'fa-check-circle' : 'fa-circle') ?>"></i><?= htmlspecialchars($row['status']) ?></span></td>
                                    <td class="date-cell"><?= $recordTs ? date('M j, Y', $recordTs) . '<br>' . date('h:i:s', $recordTs) : '—' ?></td>
                                    <td>
                                        <button type="button" class="details-btn" aria-label="View score details" data-record="<?= $detailData ?>"><i class="fas fa-eye"></i></button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table></div>
                <?php endif; ?>
            </div>
            <div class="detail-overlay" id="detailOverlay" role="dialog" aria-modal="true" aria-labelledby="detailTitle"><div class="detail-card"><button class="detail-close" id="closeDetail" type="button">Close</button><h2 id="detailTitle">Score Details</h2><div class="detail-grid" id="detailGrid"></div><div id="detailCode" style="display:none;margin-top:1rem"><strong>Student Code</strong><pre class="code-preview"></pre></div></div></div>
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

        const rows = [...document.querySelectorAll('.score-row')];
        const searchInput = document.getElementById('scoreSearch');
        const typeFilter = document.getElementById('typeFilter');
        const gradeFilter = document.getElementById('gradeFilter');
        const dateFilter = document.getElementById('dateFilter');

        // Pre-populate filters from server-side params (so they persist on page reload)
        searchInput.value = <?= json_encode($fSearch) ?>;
        typeFilter.value  = <?= json_encode($fType) ?>;
        gradeFilter.value = <?= json_encode($fGrade) ?>;
        dateFilter.value  = <?= json_encode($fDays ? (string)$fDays : '') ?>;

        const tab = <?= json_encode($tab) ?>;

        function buildExportParams() {
            const q     = searchInput.value.trim();
            const type  = typeFilter.value;
            const grade = gradeFilter.value;
            const days  = dateFilter.value;
            const base  = new URLSearchParams({ tab });
            if (type)  base.set('type', type);
            if (grade) base.set('grade', grade);
            if (days)  base.set('days', days);
            if (q)     base.set('q', q);
            return base.toString();
        }

        function updateExportLinks() {
            const qs = buildExportParams();
            document.getElementById('exportPdfBtn').href = 'export_scores_pdf.php?' + qs;
            document.getElementById('exportCsvBtn').href = '?' + qs + '&export=csv';
        }

        const applyFilters = () => {
            const search = searchInput.value.trim().toLowerCase();
            const type = typeFilter.value;
            const grade = gradeFilter.value;
            const days = Number(dateFilter.value || 0);
            const cutoff = days ? Math.floor(Date.now() / 1000) - days * 86400 : 0;
            rows.forEach(row => {
                const matchesSearch = !search || `${row.dataset.student} ${row.dataset.item}`.toLowerCase().includes(search);
                const matchesType = !type || row.dataset.type === type;
                const matchesGrade = !grade || row.dataset.grade === grade;
                const matchesDate = !cutoff || (Number(row.dataset.date) >= cutoff && Number(row.dataset.date) > 0);
                row.hidden = !(matchesSearch && matchesType && matchesGrade && matchesDate);
            });
            updateExportLinks();
        };
        [searchInput, typeFilter, gradeFilter, dateFilter].forEach(control => control.addEventListener('input', applyFilters));
        document.getElementById('resetFilters').addEventListener('click', () => {
            searchInput.value = typeFilter.value = gradeFilter.value = dateFilter.value = '';
            applyFilters();
        });

        // Apply client-side filters on load (in case server pre-populated them)
        applyFilters();

        const detailOverlay = document.getElementById('detailOverlay');
        const detailGrid = document.getElementById('detailGrid');
        const detailCode = document.getElementById('detailCode');
        document.querySelectorAll('.details-btn').forEach(button => button.addEventListener('click', () => {
            const data = JSON.parse(button.dataset.record);
            document.getElementById('detailTitle').textContent = data.student + ' — Score Details';
            detailGrid.replaceChildren();
            [['Type', data.type], ['LRN', data.lrn || '—'], ['Grade & Section', data.section || '—'], ['Assessment', data.item], ['Score / Result', data.result], ['Status', data.status], ['Date', data.date || '—']].forEach(([label, value]) => {
                const heading = document.createElement('strong'); heading.textContent = label;
                const content = document.createElement('span'); content.textContent = value;
                detailGrid.append(heading, content);
            });
            detailCode.style.display = data.type === 'Code Lab' ? 'block' : 'none';
            detailCode.querySelector('pre').textContent = data.type === 'Code Lab' ? `${data.switches} tab switches\n\n${data.code || ''}` : '';
            detailOverlay.classList.add('open');
        }));
        document.getElementById('closeDetail').addEventListener('click', () => detailOverlay.classList.remove('open'));
        detailOverlay.addEventListener('click', event => { if (event.target === detailOverlay) detailOverlay.classList.remove('open'); });
        document.addEventListener('keydown', event => { if (event.key === 'Escape') detailOverlay.classList.remove('open'); });
    </script>
</body>
</html>
