<?php
session_start();
include __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['teacher', 'admin'])) {
    header("Location: /capstone/pages/auth/login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$uStmt = $conn->prepare("SELECT fullname FROM users WHERE id=?");
$uStmt->bind_param("i", $teacher_id);
$uStmt->execute();
$teacher_name = $uStmt->get_result()->fetch_assoc()['fullname'] ?? 'Teacher';

// Function to extract simulation topics & solution codes
function getSimulationTopics() {
    static $topics = null;
    if ($topics !== null) return $topics;
    $filePath = __DIR__ . '/../../views/vbnet_simulation.php';
    if (!file_exists($filePath)) return [];
    $content = file_get_contents($filePath);
    if (preg_match('/\$topics\s*=\s*(\[[\s\S]*?\];)\s*\/\/\s*Handle AJAX/i', $content, $m)) {
        try {
            eval('$topics = ' . $m[1]);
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
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <style>
        :root {
            --primary-color: #6A5AE0;
            --secondary-color: #4F8CFF;
            --success-color: #10B981;
            --bg-color: #FAFAFF;
        }

        html, body {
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
            top: -40%; right: -5%;
            width: 250px; height: 250px;
            background: radial-gradient(circle, rgba(255,255,255,0.2) 0%, transparent 70%);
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

        .diff-beginner { background: #DCFCE7; color: #15803D; }
        .diff-intermediate { background: #FEF9C3; color: #A16207; }
        .diff-advanced { background: #FEE2E2; color: #B91C1C; }

        /* Problem Card Grid */
        .problems-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(460px, 1fr));
            gap: 1.25rem;
        }

        @media (max-width: 768px) {
            .problems-grid { grid-template-columns: 1fr; }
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
            <a href="/capstone/pages/auth/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>

        <div class="content">
            <!-- Hero Banner -->
            <div class="ans-banner">
                <h1><i class="fas fa-key"></i> VB.NET Simulation Answer Key Catalog</h1>
                <p>Complete right answer solutions for all 9 topics and 49 interactive practice problems in VB Explorer.</p>
            </div>

            <!-- Toolbar Search -->
            <div class="filter-toolbar">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" id="searchInput" class="search-input" placeholder="Search by problem title, code, or description…" onkeyup="filterProblems()">
                </div>
                <div class="topic-pills">
                    <span class="topic-pill active" onclick="filterTopic('all', this)">All Topics</span>
                    <?php foreach ($topics as $tKey => $topic): ?>
                        <span class="topic-pill" onclick="filterTopic('<?= $tKey ?>', this)"><?= htmlspecialchars($topic['title']) ?></span>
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
                            <span style="font-size:0.85rem; font-weight:500; color:#5A5980;">(<?= count($topic['problems']) ?> problems)</span>
                        </h2>
                        <span class="difficulty-badge diff-<?= $diffClass ?>"><?= htmlspecialchars($topic['difficulty']) ?></span>
                    </div>

                    <div class="problems-grid">
                        <?php foreach ($topic['problems'] as $problem): ?>
                            <div class="problem-card" data-title="<?= htmlspecialchars(strtolower($problem['title'])) ?>" data-desc="<?= htmlspecialchars(strtolower($problem['description'])) ?>" data-code="<?= htmlspecialchars(strtolower($problem['solution_code'] ?? '')) ?>">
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
                                        <button class="copy-btn" onclick="copySolution(this, `<?= htmlspecialchars($problem['solution_code'] ?? '', ENT_QUOTES) ?>`)">
                                            <i class="fas fa-copy"></i> Copy Code
                                        </button>
                                    </div>
                                    <pre class="code-block"><code><?= htmlspecialchars($problem['solution_code'] ?? '\' No solution code') ?></code></pre>
                                </div>

                                <div class="card-footer-action">
                                    <a href="/capstone/views/vbnet_simulation.php?topic=<?= $tKey ?>&problem=<?= $problem['id'] ?>" target="_blank" class="sim-link">
                                        Open in Simulator <i class="fas fa-external-link-alt"></i>
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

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
    </script>
</body>

</html>
