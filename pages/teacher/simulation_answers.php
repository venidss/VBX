<?php
session_start();
include __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['teacher', 'admin'])) {
    header("Location: " . BASE_URL . "pages/auth/login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'get_submissions') {
    header('Content-Type: application/json');
    $problem_id = isset($_POST['problem_id']) ? preg_replace('/[^a-z0-9_\-]/i', '', $_POST['problem_id']) : '';
    if ($problem_id === '') {
        echo json_encode(['success' => false, 'message' => 'Missing problem_id']);
        exit;
    }
    try {
        $q = $conn->prepare('
            SELECT u.fullname, u.grade_section, sim.code, sim.updated_at, sim.tab_switches
            FROM vbnet_simulations sim
            JOIN users u ON sim.student_id = u.id
            WHERE sim.problem_id = ?
              AND (? = \'admin\' OR EXISTS (
                  SELECT 1 FROM enrollments e
                  JOIN courses c ON c.id = e.course_id
                  WHERE e.student_id = sim.student_id AND c.teacher_id = ?
              ))
            ORDER BY sim.updated_at DESC
        ');
        if ($q) {
            $viewer_id = (int) $_SESSION['user_id'];
            $viewer_role = $_SESSION['role'];
            $q->bind_param('ssi', $problem_id, $viewer_role, $viewer_id);
            $q->execute();
            $res = $q->get_result();
            $submissions = [];
            while ($row = $res->fetch_assoc()) {
                $submissions[] = [
                    'fullname' => $row['fullname'],
                    'grade_section' => $row['grade_section'],
                    'code' => $row['code'],
                    'submitted_at' => date('M d, Y h:i A', strtotime($row['updated_at'])),
                    'tab_switches' => (int) $row['tab_switches']
                ];
            }
            $q->close();
            echo json_encode(['success' => true, 'submissions' => $submissions]);
            exit;
        }
        echo json_encode(['success' => false, 'message' => 'Query error']);
        exit;
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}

$teacher_id = $_SESSION['user_id'];
$uStmt = $conn->prepare("SELECT fullname FROM users WHERE id=?");
$uStmt->bind_param("i", $teacher_id);
$uStmt->execute();
$teacher_name = $uStmt->get_result()->fetch_assoc()['fullname'] ?? 'Teacher';

// Function to extract simulation topics & solution codes
function getSimulationTopics()
{
    static $topics = null;
    if ($topics !== null)
        return $topics;
    $filePath = __DIR__ . '/../../views/vbnet_simulation.php';
    if (!file_exists($filePath))
        return [];
    $content = file_get_contents($filePath);
    if (preg_match('/\$topics\s*=\s*(\[[\s\S]*?\];)\s*\/\/\s*Handle AJAX/i', $content, $m)) {
        try {
            eval ('$topics = ' . $m[1]);
            return $topics;
        } catch (Throwable $e) {
            return [];
        }
    }
    return [];
}

$topics = getSimulationTopics();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Simulation Answer Keys | VB EXPLORER</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/app-alert.css">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <style>
        :root {
            --primary-color: #6A5AE0;
            --secondary-color: #4F8CFF;
            --success-color: #10B981;
            --bg-color: #FAFAFF;
        }

        html,
        body {
            height: 100%;
            background: var(--bg-color);
        }

        .content {
            flex: 1;
            padding: 1.25rem 1.75rem;
            overflow-y: auto;
        }

        /* Hero Banner - Matching Student & Teacher Palette */
        .ans-banner {
            background: linear-gradient(135deg, #6A5AE0 0%, #7B61FF 50%, #4F8CFF 100%);
            border-radius: 16px;
            padding: 1.5rem 1.75rem;
            margin-bottom: 1.5rem;
            color: #fff;
            box-shadow: 0 8px 24px rgba(106, 90, 224, 0.2);
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .ans-banner::after {
            content: '';
            position: absolute;
            top: -40%;
            right: -5%;
            width: 250px;
            height: 250px;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.2) 0%, transparent 70%);
            pointer-events: none;
        }

        .ans-banner h1 {
            font-size: 1.4rem;
            font-weight: 700;
            margin: 0 0 0.3rem 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: #ffffff;
        }

        .ans-banner p {
            font-size: 0.88rem;
            color: rgba(255, 255, 255, 0.9);
            margin: 0;
        }

        /* Search & Filter Toolbar */
        .filter-toolbar {
            background: #fff;
            border-radius: 14px;
            padding: 0.85rem 1.25rem;
            margin-bottom: 1.5rem;
            border: 1.5px solid #E6E9FF;
            box-shadow: 0 4px 15px rgba(106, 90, 224, 0.04);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 0.85rem;
        }

        .search-box {
            position: relative;
            flex: 1;
            min-width: 240px;
        }

        .search-box i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #6A5AE0;
            font-size: 0.95rem;
        }

        .search-input {
            width: 100%;
            padding: 0.6rem 1rem 0.6rem 2.5rem;
            border-radius: 30px;
            border: 1.5px solid #E6E9FF;
            font-size: 0.88rem;
            font-family: inherit;
            outline: none;
            transition: all 0.2s;
            background: #FAFAFF;
        }

        .search-input:focus {
            border-color: var(--primary-color);
            background: #fff;
            box-shadow: 0 0 0 3px rgba(106, 90, 224, 0.12);
        }

        .topic-pills {
            display: flex;
            gap: 0.4rem;
            flex-wrap: wrap;
        }

        .topic-pill {
            background: #F3F0FF;
            color: #6A5AE0;
            border: 1px solid #E6E9FF;
            padding: 0.35rem 0.85rem;
            border-radius: 20px;
            font-size: 0.78rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
        }

        .topic-pill:hover,
        .topic-pill.active {
            background: linear-gradient(135deg, #6A5AE0, #4F8CFF);
            color: #fff;
            border-color: transparent;
            box-shadow: 0 4px 12px rgba(106, 90, 224, 0.25);
        }

        /* Topic Section */
        .topic-section {
            margin-bottom: 2rem;
        }

        .topic-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #E6E9FF;
        }

        .topic-header h2 {
            font-size: 1.15rem;
            font-weight: 700;
            color: #14172B;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .difficulty-badge {
            font-size: 0.72rem;
            font-weight: 700;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .diff-beginner {
            background: #DCFCE7;
            color: #15803D;
        }

        .diff-intermediate {
            background: #FEF9C3;
            color: #A16207;
        }

        .diff-advanced {
            background: #FEE2E2;
            color: #B91C1C;
        }

        /* Problem Card Grid */
        .problems-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(460px, 1fr));
            gap: 1.25rem;
        }

        @media (max-width: 768px) {
            .problems-grid {
                grid-template-columns: 1fr;
            }
        }

        .problem-card {
            background: #fff;
            border-radius: 14px;
            border: 1.5px solid #E6E9FF;
            box-shadow: 0 4px 18px rgba(106, 90, 224, 0.06);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            transition: all 0.25s ease;
        }

        .problem-card:hover {
            border-color: var(--primary-color);
            box-shadow: 0 8px 25px rgba(106, 90, 224, 0.14);
            transform: translateY(-2px);
        }

        .card-top {
            padding: 1.1rem 1.2rem 0.8rem;
            border-bottom: 1px solid #F3F0FF;
        }

        .card-title-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 0.35rem;
        }

        .card-title {
            font-size: 0.98rem;
            font-weight: 700;
            color: #14172B;
            margin: 0;
        }

        .prob-id {
            font-family: monospace;
            font-size: 0.72rem;
            background: #F3F0FF;
            color: #6A5AE0;
            padding: 0.2rem 0.5rem;
            border-radius: 6px;
            font-weight: 700;
        }

        .card-desc {
            font-size: 0.84rem;
            color: #5A5980;
            line-height: 1.45;
            margin: 0;
        }

        .expected-box {
            background: #FAFAFF;
            border: 1px solid #E6E9FF;
            border-radius: 8px;
            padding: 0.5rem 0.75rem;
            margin-top: 0.65rem;
            font-size: 0.78rem;
            color: #14172B;
        }

        .expected-box strong {
            color: #6A5AE0;
            font-weight: 700;
        }

        /* Solution Code Box */
        .solution-section {
            background: #14172b;
            padding: 0.9rem 1.1rem;
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .sol-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 0.5rem;
        }

        .sol-label {
            font-size: 0.76rem;
            font-weight: 700;
            color: #4ade80;
            display: flex;
            align-items: center;
            gap: 0.4rem;
            letter-spacing: 0.03em;
        }

        .copy-btn {
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.25);
            color: #fff;
            font-size: 0.75rem;
            font-weight: 600;
            padding: 0.3rem 0.65rem;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
        }

        .copy-btn:hover {
            background: #22c55e;
            color: #fff;
            border-color: #22c55e;
        }

        .code-block {
            background: #0d1117;
            color: #a5d6ff;
            font-family: 'Consolas', 'Fira Code', Monaco, monospace;
            font-size: 0.82rem;
            padding: 0.8rem;
            border-radius: 8px;
            margin: 0;
            overflow-x: auto;
            white-space: pre-wrap;
            border: 1px solid rgba(255, 255, 255, 0.1);
            line-height: 1.5;
        }

        .card-footer-action {
            padding: 0.6rem 1.2rem;
            background: #fff;
            border-top: 1px solid #E6E9FF;
            display: flex;
            align-items: center;
            justify-content: flex-end;
        }

        .sim-link {
            font-size: 0.8rem;
            font-weight: 700;
            color: var(--primary-color);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            transition: color 0.2s;
        }

        .sim-link:hover {
            color: #4F8CFF;
            text-decoration: underline;
        }
    </style>
</head>

<body>
    <div class="main">
        <div class="topbar">
            <div class="topbar-left">
                <h1>Simulation Answer Keys</h1>
                <p>Official Reference Solutions for All Interactive VB.NET Problems</p>
            </div>
            <a href="<?= BASE_URL ?>pages/auth/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>

        <div class="content">
            <!-- Hero Banner -->
            <div class="ans-banner">
                <h1><i class="fas fa-key"></i> VB.NET Simulation Answer Key Catalog</h1>
                <p>Complete right answer solutions for all 9 topics and 49 interactive practice problems in VB Explorer.
                </p>
            </div>

            <!-- Toolbar Search -->
            <div class="filter-toolbar">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" id="searchInput" class="search-input"
                        placeholder="Search by problem title, code, or description…" onkeyup="filterProblems()">
                </div>
                <div class="topic-pills">
                    <span class="topic-pill active" onclick="filterTopic('all', this)">All Topics</span>
                    <?php foreach ($topics as $tKey => $topic): ?>
                        <span class="topic-pill"
                            onclick="filterTopic('<?= $tKey ?>', this)"><?= htmlspecialchars($topic['title']) ?></span>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Topics Loop -->
            <?php foreach ($topics as $tKey => $topic):
                $diffClass = strtolower($topic['difficulty']);
                ?>
                <div class="topic-section" data-topic="<?= $tKey ?>">
                    <div class="topic-header">
                        <h2>
                            <i class="fas fa-folder-open" style="color:var(--primary-color);"></i>
                            <?= htmlspecialchars($topic['title']) ?>
                            <span
                                style="font-size:0.85rem; font-weight:500; color:#5A5980;">(<?= count($topic['problems']) ?>
                                problems)</span>
                        </h2>
                        <span
                            class="difficulty-badge diff-<?= $diffClass ?>"><?= htmlspecialchars($topic['difficulty']) ?></span>
                    </div>

                    <div class="problems-grid">
                        <?php foreach ($topic['problems'] as $problem): ?>
                            <div class="problem-card" data-title="<?= htmlspecialchars(strtolower($problem['title'])) ?>"
                                data-desc="<?= htmlspecialchars(strtolower($problem['description'])) ?>"
                                data-code="<?= htmlspecialchars(strtolower($problem['solution_code'] ?? '')) ?>">
                                <div class="card-top">
                                    <div class="card-title-row">
                                        <h3 class="card-title"><?= htmlspecialchars($problem['title']) ?></h3>
                                        <span class="prob-id"><?= htmlspecialchars($problem['id']) ?></span>
                                    </div>
                                    <p class="card-desc"><?= htmlspecialchars($problem['description']) ?></p>

                                    <?php if (!empty($problem['expected_output'])): ?>
                                        <div class="expected-box">
                                            <strong>Expected Output:</strong> <?= htmlspecialchars($problem['expected_output']) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div class="solution-section">
                                    <div class="sol-header">
                                        <span class="sol-label"><i class="fas fa-check-circle"></i> OFFICIAL RIGHT ANSWER</span>
                                        <button class="copy-btn"
                                            onclick="copySolution(this, `<?= htmlspecialchars($problem['solution_code'] ?? '', ENT_QUOTES) ?>`)">
                                            <i class="fas fa-copy"></i> Copy Code
                                        </button>
                                    </div>
                                    <pre
                                        class="code-block"><code><?= htmlspecialchars($problem['solution_code'] ?? '\' No solution code') ?></code></pre>
                                </div>

                                <div class="card-footer-action"
                                    style="display: flex; justify-content: space-between; align-items: center; width: 100%; gap: 10px;">
                                    <button class="btn-secondary btn-sm"
                                        onclick="viewSubmissions('<?= htmlspecialchars($problem['id']) ?>', '<?= htmlspecialchars($problem['title'], ENT_QUOTES) ?>')"
                                        style="padding: 0.35rem 0.75rem; font-size: 0.78rem; font-weight: 600; border-radius: 8px;">
                                        <i class="fas fa-users-cog"></i> View Student Submissions
                                    </button>
                                    <a href="<?= BASE_URL ?>views/vbnet_simulation.php?mode=teacher&amp;topic=<?= urlencode($tKey) ?>&amp;problem=<?= urlencode($problem['id']) ?>"
                                        class="sim-link">
                                        Open in Teacher Code Lab <i class="fas fa-external-link-alt"></i>
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <script src="<?= BASE_URL ?>assets/js/app-alert.js"></script>
    <script>
        function filterProblems() {
            const query = document.getElementById('searchInput').value.toLowerCase().trim();
            const cards = document.querySelectorAll('.problem-card');

            cards.forEach(card => {
                const title = card.getAttribute('data-title') || '';
                const desc = card.getAttribute('data-desc') || '';
                const code = card.getAttribute('data-code') || '';

                if (title.includes(query) || desc.includes(query) || code.includes(query)) {
                    card.style.display = 'flex';
                } else {
                    card.style.display = 'none';
                }
            });
        }

        function filterTopic(topicKey, btn) {
            document.querySelectorAll('.topic-pill').forEach(p => p.classList.remove('active'));
            btn.classList.add('active');

            const sections = document.querySelectorAll('.topic-section');
            sections.forEach(section => {
                if (topicKey === 'all' || section.getAttribute('data-topic') === topicKey) {
                    section.style.display = 'block';
                } else {
                    section.style.display = 'none';
                }
            });
        }

        function copySolution(btn, text) {
            navigator.clipboard.writeText(text).then(() => {
                const origText = btn.innerHTML;
                btn.innerHTML = '<i class="fas fa-check"></i> Copied!';
                btn.style.color = '#4ade80';
                setTimeout(() => {
                    btn.innerHTML = origText;
                    btn.style.color = '';
                }, 1800);
            }).catch(err => {
                console.error('Failed to copy', err);
            });
        }

        function viewSubmissions(problemId, problemTitle) {
            document.getElementById('modalProblemTitle').textContent = `Submissions: ${problemTitle}`;
            document.getElementById('submissionsModal').style.display = 'flex';
            document.getElementById('modalLoading').style.display = 'block';
            document.getElementById('modalTableContainer').style.display = 'none';

            fetch('', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=get_submissions&problem_id=${encodeURIComponent(problemId)}`
            })
                .then(r => r.json())
                .then(data => {
                    document.getElementById('modalLoading').style.display = 'none';
                    if (data.success) {
                        const tbody = document.getElementById('submissionsTableBody');
                        tbody.innerHTML = '';
                        if (data.submissions.length === 0) {
                            tbody.innerHTML = '<tr><td colspan="5" style="text-align: center; padding: 30px; color: #888;">No submissions yet.</td></tr>';
                        } else {
                            data.submissions.forEach(sub => {
                                let badgeColor = '#10B981'; // Green
                                if (sub.tab_switches > 2) {
                                    badgeColor = '#EF4444'; // Red
                                } else if (sub.tab_switches > 0) {
                                    badgeColor = '#F59E0B'; // Yellow
                                }

                                const tr = document.createElement('tr');
                                tr.style.borderBottom = '1px solid #E6E9FF';

                                const escapedName = escapeHtml(sub.fullname);
                                const escapedSection = escapeHtml(sub.grade_section || 'N/A');
                                const escapedTime = escapeHtml(sub.submitted_at);

                                tr.innerHTML = `
                                <td style="padding: 12px 10px; font-weight: 600; color: #14172B;">${escapedName}</td>
                                <td style="padding: 12px 10px; color: #5A5980;">${escapedSection}</td>
                                <td style="padding: 12px 10px; color: #5A5980;">${escapedTime}</td>
                                <td style="padding: 12px 10px; text-align: center;">
                                    <span style="background: ${badgeColor}; color: white; padding: 2px 8px; border-radius: 12px; font-size: 11px; font-weight: 700;">
                                        ${sub.tab_switches}
                                    </span>
                                </td>
                                <td style="padding: 12px 10px; text-align: right;">
                                    <button class="btn-primary btn-sm" onclick="showStudentCode('${escapedName.replace(/'/g, "\\'")}', \`${escapeHtml(sub.code).replace(/`/g, '\\`')}\`)" style="padding: 4px 10px; font-size: 11px; border-radius: 6px;">
                                        View Code
                                    </button>
                                </td>
                            `;
                                tbody.appendChild(tr);
                            });
                        }
                        document.getElementById('modalTableContainer').style.display = 'block';
                    } else {
                        showAppAlert('Error: ' + data.message);
                    }
                })
                .catch(err => {
                    document.getElementById('modalLoading').style.display = 'none';
                    showAppAlert('Request failed: ' + err.message);
                });
        }

        function closeModal() {
            document.getElementById('submissionsModal').style.display = 'none';
        }

        function showStudentCode(studentName, code) {
            document.getElementById('codeViewerTitle').textContent = `Submitted Code by ${studentName}`;
            document.getElementById('codeViewerContent').textContent = code;
            document.getElementById('codeViewerModal').style.display = 'flex';
        }

        function closeCodeViewer() {
            document.getElementById('codeViewerModal').style.display = 'none';
        }

        function escapeHtml(text) {
            if (!text) return '';
            const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
            return text.replace(/[&<>"']/g, m => map[m]);
        }
    </script>

    <!-- Submissions Modal -->
    <div id="submissionsModal"
        style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 99999; justify-content: center; align-items: center;">
        <div
            style="background: white; border-radius: 16px; width: 90%; max-width: 800px; max-height: 85vh; display: flex; flex-direction: column; box-shadow: 0 10px 30px rgba(0,0,0,0.15); border: 1px solid #E6E9FF; overflow: hidden;">
            <div
                style="padding: 1.25rem 1.75rem; border-bottom: 1px solid #E6E9FF; display: flex; justify-content: space-between; align-items: center; background: #FAFAFF;">
                <h3
                    style="margin: 0; color: #14172B; font-size: 1.15rem; font-weight: 700; display: flex; align-items: center; gap: 0.5rem;">
                    <i class="fas fa-user-shield" style="color: #6A5AE0;"></i>
                    <span id="modalProblemTitle">Problem Submissions</span>
                </h3>
                <button onclick="closeModal()"
                    style="background: none; border: none; font-size: 1.5rem; color: #888; cursor: pointer; line-height: 1;">✕</button>
            </div>

            <div style="flex: 1; overflow-y: auto; padding: 1.5rem;">
                <div id="modalLoading" style="text-align: center; padding: 30px; color: #888; display: none;">
                    <i class="fas fa-spinner fa-spin"
                        style="font-size: 24px; color: #6A5AE0; margin-bottom: 10px; display: block;"></i> Loading
                    student attempts...
                </div>

                <div id="modalTableContainer" style="display: none;">
                    <table
                        style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.88rem; color: #14172B;">
                        <thead>
                            <tr style="border-bottom: 2.5px solid #E6E9FF; background: #FAFAFF;">
                                <th style="padding: 10px; font-weight: 700; color: #6A5AE0;">Student Name</th>
                                <th style="padding: 10px; font-weight: 700; color: #6A5AE0;">Section</th>
                                <th style="padding: 10px; font-weight: 700; color: #6A5AE0;">Submitted At</th>
                                <th style="padding: 10px; font-weight: 700; color: #6A5AE0; text-align: center;">Tab
                                    Switches</th>
                                <th style="padding: 10px; font-weight: 700; color: #6A5AE0; text-align: right;">Action
                                </th>
                            </tr>
                        </thead>
                        <tbody id="submissionsTableBody">
                            <!-- Rows injected dynamically -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Student Code Viewer Modal -->
    <div id="codeViewerModal"
        style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 100000; justify-content: center; align-items: center;">
        <div
            style="background: #14172b; border-radius: 16px; width: 90%; max-width: 600px; max-height: 75vh; display: flex; flex-direction: column; box-shadow: 0 10px 30px rgba(0,0,0,0.25); border: 1px solid rgba(255,255,255,0.1); overflow: hidden;">
            <div
                style="padding: 1.1rem 1.5rem; border-bottom: 1px solid rgba(255,255,255,0.1); display: flex; justify-content: space-between; align-items: center; background: #0f1120;">
                <h4 style="margin: 0; color: #fff; font-size: 1rem; font-weight: 700;" id="codeViewerTitle">Student Code
                </h4>
                <button onclick="closeCodeViewer()"
                    style="background: none; border: none; font-size: 1.5rem; color: #aaa; cursor: pointer; line-height: 1;">✕</button>
            </div>
            <pre style="flex: 1; overflow-y: auto; background: #0d1117; color: #a5d6ff; padding: 1.25rem; font-family: 'Consolas', 'Fira Code', Monaco, monospace; font-size: 0.82rem; margin: 0; white-space: pre-wrap; word-break: break-all; border: none; line-height: 1.5;"
                id="codeViewerContent"></pre>
        </div>
    </div>
</body>

</html>
