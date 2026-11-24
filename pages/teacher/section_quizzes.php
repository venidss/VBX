<?php
session_start();
include __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: " . BASE_URL . "pages/auth/login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$uStmt = $conn->prepare("SELECT fullname FROM users WHERE id=?");
$uStmt->bind_param("i", $teacher_id);
$uStmt->execute();
$teacher_name = $uStmt->get_result()->fetch_assoc()['fullname'] ?? 'Teacher';

$section_id = (int) ($_GET['section_id'] ?? 0);
if (!$section_id) {
    header("Location: " . BASE_URL . "pages/teacher/lesson_sections.php");
    exit();
}

$sec_stmt = $conn->prepare("SELECT * FROM lesson_sections WHERE id = ?");
$sec_stmt->bind_param("i", $section_id);
$sec_stmt->execute();
$section = $sec_stmt->get_result()->fetch_assoc();
$sec_stmt->close();
if (!$section)
    die("Section not found.");

$col = $conn->query("SHOW COLUMNS FROM section_quiz_questions LIKE 'question_type'");
if ($col && ($row = $col->fetch_assoc()) && strpos($row['Type'], 'true_false') === false) {
    $conn->query("ALTER TABLE section_quiz_questions MODIFY question_type ENUM('multiple','identification','true_false') DEFAULT 'multiple'");
}

$message = '';
$msg_type = 'success';

// Handle POST: create quiz
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_quiz'])) {
    $quiz_title = trim($_POST['quiz_title'] ?? '');
    $pass_score = (int) ($_POST['pass_score'] ?? 60);
    $questions = $_POST['questions'] ?? [];

    if ($quiz_title && !empty($questions)) {
        $ins = $conn->prepare("INSERT INTO section_quizzes (section_id, title, pass_score) VALUES (?, ?, ?)");
        $ins->bind_param("isi", $section_id, $quiz_title, $pass_score);
        if ($ins->execute()) {
            $quiz_id = $ins->insert_id;
            $ins->close();
            foreach ($questions as $q) {
                $qtext = trim($q['text'] ?? '');
                $qtype = $q['type'] ?? 'multiple';
                if (!$qtext)
                    continue;
                $qins = $conn->prepare("INSERT INTO section_quiz_questions (section_quiz_id, question_text, question_type) VALUES (?, ?, ?)");
                $qins->bind_param("iss", $quiz_id, $qtext, $qtype);
                $qins->execute();
                $question_id = $qins->insert_id;
                $qins->close();
                if ($qtype === 'identification') {
                    $ans = trim($q['answer'] ?? '');
                    if ($ans) {
                        $cins = $conn->prepare("INSERT INTO section_quiz_choices (question_id, choice_text, is_correct) VALUES (?, ?, 1)");
                        $cins->bind_param("is", $question_id, $ans);
                        $cins->execute();
                        $cins->close();
                    }
                } elseif ($qtype === 'true_false') {
                    $tf_answer = strtolower(trim($q['tf_answer'] ?? 'true'));
                    $true_correct = ($tf_answer !== 'false') ? 1 : 0;
                    $false_correct = $true_correct ? 0 : 1;
                    $cins = $conn->prepare("INSERT INTO section_quiz_choices (question_id, choice_text, is_correct) VALUES (?, ?, ?)");
                    $true_text = 'True';
                    $false_text = 'False';
                    $cins->bind_param("isi", $question_id, $true_text, $true_correct);
                    $cins->execute();
                    $cins->bind_param("isi", $question_id, $false_text, $false_correct);
                    $cins->execute();
                    $cins->close();
                } else {
                    $choices = $q['choices'] ?? [];
                    $correct_indexes = $q['correct'] ?? [];
                    $cins = $conn->prepare("INSERT INTO section_quiz_choices (question_id, choice_text, is_correct) VALUES (?, ?, ?)");
                    foreach ($choices as $i => $ct) {
                        $ct = trim($ct);
                        if (!$ct)
                            continue;
                        $is_correct = in_array($i + 1, $correct_indexes) ? 1 : 0;
                        $cins->bind_param("isi", $question_id, $ct, $is_correct);
                        $cins->execute();
                    }
                    $cins->close();
                }
            }
            $message = "Quiz saved successfully!";
        } else {
            $message = "Error: " . $ins->error;
            $msg_type = 'error';
        }
    } else {
        $message = "Quiz title and at least one question are required.";
        $msg_type = 'error';
    }
}

if (isset($_GET['delete_quiz'])) {
    $dq = (int) $_GET['delete_quiz'];
    $conn->query("DELETE FROM section_quizzes WHERE id = $dq");
    header("Location: " . BASE_URL . "pages/teacher/section_quizzes.php?section_id=$section_id&msg=deleted");
    exit();
}
if (isset($_GET['msg']))
    $message = "Quiz deleted.";

$quizzes_stmt = $conn->prepare("SELECT sq.*, (SELECT COUNT(*) FROM section_quiz_questions WHERE section_quiz_id = sq.id) AS q_count, (SELECT COUNT(*) FROM section_quiz_attempts WHERE section_quiz_id = sq.id) AS attempts FROM section_quizzes sq WHERE sq.section_id = ? ORDER BY sq.id");
$quizzes_stmt->bind_param("i", $section_id);
$quizzes_stmt->execute();
$quizzes = $quizzes_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$quizzes_stmt->close();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Section Quizzes – <?= htmlspecialchars($section['title']) ?></title>
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <style>
        html,
        body {
            height: 100%
        }

        .main {
            height: 100vh;
            display: flex;
            flex-direction: column
        }

        .topbar {
            flex-shrink: 0
        }

        .content {
            flex: 1;
            padding: 1.25rem 1.75rem;
            overflow-y: auto
        }

        .sec-info {
            background: linear-gradient(135deg, #6A5AE0, #4F8CFF);
            border-radius: 13px;
            padding: 1rem 1.4rem;
            margin-bottom: 1.25rem;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: .75rem
        }

        .sec-info strong {
            display: block;
            font-size: .95rem;
            font-weight: 700
        }

        .sec-info span {
            font-size: .78rem;
            opacity: .8
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            background: rgba(255, 255, 255, .18);
            border: 1px solid rgba(255, 255, 255, .25);
            color: #fff;
            text-decoration: none;
            font-size: .8rem;
            font-weight: 600;
            padding: .4rem .9rem;
            border-radius: 8px;
            transition: background .2s
        }

        .back-link:hover {
            background: rgba(255, 255, 255, .3);
            color: #fff
        }

        .quiz-item {
            background: #fff;
            border-radius: 11px;
            border: 1.5px solid #E6E9FF;
            padding: 1rem 1.25rem;
            margin-bottom: .75rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            box-shadow: 0 1px 4px rgba(106, 90, 224, .04);
            transition: all .2s
        }

        .quiz-item:hover {
            border-color: #7B61FF;
            box-shadow: 0 4px 14px rgba(106, 90, 224, .1)
        }

        .quiz-info h5 {
            font-size: .9rem;
            font-weight: 700;
            color: #14172B;
            margin: 0 0 .2rem
        }

        .quiz-info small {
            font-size: .75rem;
            color: #9ca3af
        }

        .qz-actions {
            display: flex;
            gap: .5rem;
            flex-shrink: 0
        }

        .quiz-block {
            background: #FAFAFF;
            border-radius: 11px;
            border: 1.5px solid #E6E9FF;
            padding: 1rem 1.25rem;
            margin-bottom: 1rem
        }

        .choice-input {
            display: flex;
            align-items: center;
            gap: .5rem;
            margin-bottom: .5rem
        }

        .choice-input input[type=checkbox] {
            width: 18px;
            height: 18px;
            accent-color: #6A5AE0;
            flex-shrink: 0
        }

        .inline-row {
            display: grid;
            grid-template-columns: 1fr 160px;
            gap: .75rem
        }

        /* ── MOBILE RESPONSIVE ── */
        @media (max-width: 768px) {

            html,
            body,
            .main {
                height: auto !important;
                overflow: auto !important;
            }

            .content {
                padding: 0.85rem !important;
                overflow: visible !important;
            }

            .sec-info {
                flex-direction: column !important;
                align-items: flex-start !important;
            }

            .quiz-item {
                flex-direction: column !important;
                align-items: stretch !important;
                gap: 0.65rem !important;
            }

            .inline-row {
                grid-template-columns: 1fr !important;
            }

            .quiz-block div[style*="grid-template-columns"] {
                grid-template-columns: 1fr !important;
            }
        }
    </style>
</head>

<body>
    <div class="main">
        <div class="topbar">
            <div class="topbar-left">
                <h1>Section Quizzes</h1>
                <p>Chapter <?= $section['lesson_number'] ?> › Section <?= $section['section_number'] ?></p>
            </div>
            <a href="<?= BASE_URL ?>pages/auth/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i>
                Logout</a>
        </div>
        <div class="content">

            <div class="sec-info">
                <div>
                    <strong><i class="fas fa-layer-group"
                            style="margin-right:.4rem"></i>Ch<?= $section['lesson_number'] ?> ›
                        S<?= $section['section_number'] ?>: <?= htmlspecialchars($section['title']) ?></strong>
                    <span>Managing quizzes for this section</span>
                </div>
                <div style="display:flex;gap:.5rem;flex-wrap:wrap">
                    <a href="<?= BASE_URL ?>views/section_quiz_scores.php?section_id=<?= $section_id ?>"
                        class="back-link"><i class="fas fa-chart-bar"></i> View Scores</a>
                    <a href="<?= BASE_URL ?>pages/teacher/lesson_sections.php" class="back-link"><i
                            class="fas fa-arrow-left"></i> Back to Sections</a>
                </div>
            </div>

            <?php if ($message): ?>
                <div class="flash <?= $msg_type ?>"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>

            <!-- Existing quizzes -->
            <?php if (!empty($quizzes)): ?>
                <div class="panel" style="margin-bottom:1.25rem">
                    <div class="panel-header">
                        <h3><i class="fas fa-list"></i> Existing Quizzes (<?= count($quizzes) ?>)</h3>
                    </div>
                    <div class="panel-body">
                        <?php foreach ($quizzes as $quiz): ?>
                            <div class="quiz-item">
                                <div class="quiz-info">
                                    <h5><?= htmlspecialchars($quiz['title']) ?></h5>
                                    <small><i class="fas fa-question-circle"></i> <?= $quiz['q_count'] ?> questions
                                        &nbsp;|&nbsp; Pass: <?= $quiz['pass_score'] ?>% &nbsp;|&nbsp; <i
                                            class="fas fa-users"></i> <?= $quiz['attempts'] ?> attempts</small>
                                </div>
                                <div class="qz-actions">
                                    <a href="<?= BASE_URL ?>views/section_quiz_scores.php?quiz_id=<?= $quiz['id'] ?>"
                                        class="btn-secondary btn-sm"><i class="fas fa-chart-bar"></i></a>
                                    <a href="?section_id=<?= $section_id ?>&delete_quiz=<?= $quiz['id'] ?>"
                                        class="btn-danger btn-sm"
                                        onclick="return confirm('Delete this quiz and all its questions?')"><i
                                            class="fas fa-trash"></i></a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Create quiz -->
            <div class="panel">
                <div class="panel-header">
                    <h3><i class="fas fa-plus"></i> Create New Quiz for This Section</h3>
                </div>
                <div class="panel-body">
                    <form method="POST">
                        <div class="inline-row" style="margin-bottom:.75rem">
                            <div class="form-group" style="margin:0">
                                <label class="form-label">Quiz Title *</label>
                                <input type="text" name="quiz_title" class="form-control" required
                                    placeholder="e.g. Section 1 Quiz">
                            </div>
                            <div class="form-group" style="margin:0">
                                <label class="form-label">Passing Score (%)</label>
                                <input type="number" name="pass_score" class="form-control" value="60" min="1"
                                    max="100">
                            </div>
                        </div>
                        <div id="questions-container"></div>
                        <div style="display:flex;gap:.75rem;margin-bottom:1rem">
                            <button type="button" onclick="addQuestion()" class="btn-secondary"><i
                                    class="fas fa-plus"></i> Add Question</button>
                            <button type="submit" name="save_quiz" class="btn-primary"><i class="fas fa-save"></i> Save
                                Quiz</button>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
    <script>
        let qCount = 0;
        function addQuestion() {
            qCount++;
            const c = document.getElementById('questions-container');
            const d = document.createElement('div');
            d.className = 'quiz-block'; d.id = 'q-' + qCount;
            d.innerHTML = `
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.75rem">
            <strong style="font-size:.88rem;color:#14172B">Question ${qCount}</strong>
            <button type="button" class="btn-danger btn-sm" onclick="document.getElementById('q-${qCount}').remove()"><i class="fas fa-trash"></i></button>
        </div>
        <div style="display:grid;grid-template-columns:180px 1fr;gap:.75rem;margin-bottom:.75rem">
            <div class="form-group" style="margin:0"><label class="form-label">Type</label><select name="questions[${qCount}][type]" class="form-control" onchange="toggleType(${qCount})"><option value="multiple">Multiple Choice</option><option value="true_false">True or False</option><option value="identification">Identification</option></select></div>
            <div class="form-group" style="margin:0"><label class="form-label">Question Text *</label><input type="text" name="questions[${qCount}][text]" class="form-control" required placeholder="Enter question here"></div>
        </div>
        <div id="choices-${qCount}"><label class="form-label">Choices <span style="color:#9ca3af;font-weight:400;font-size:.75rem">(check the correct one)</span></label>${[1, 2, 3, 4].map(i => `<div class="choice-input"><input type="checkbox" name="questions[${qCount}][correct][]" value="${i}"><input type="text" name="questions[${qCount}][choices][]" class="form-control" placeholder="Choice ${i}" required></div>`).join('')}</div>
        <div id="tf-${qCount}" style="display:none"><label class="form-label">Correct Answer *</label><div style="display:flex;gap:.75rem"><label style="display:inline-flex;align-items:center;gap:.4rem;background:#fff;border:1.5px solid #E6E9FF;border-radius:9px;padding:.5rem 1rem;font-weight:600"><input type="radio" name="questions[${qCount}][tf_answer]" value="true"> True</label><label style="display:inline-flex;align-items:center;gap:.4rem;background:#fff;border:1.5px solid #E6E9FF;border-radius:9px;padding:.5rem 1rem;font-weight:600"><input type="radio" name="questions[${qCount}][tf_answer]" value="false"> False</label></div></div>
        <div id="answer-${qCount}" style="display:none"><label class="form-label">Correct Answer</label><input type="text" name="questions[${qCount}][answer]" class="form-control" placeholder="Type the exact correct answer"></div>`;
            c.appendChild(d);
        }
        function toggleType(n) {
            const sel = document.querySelector(`select[name="questions[${n}][type]"]`);
            const cho = document.getElementById('choices-' + n);
            const ans = document.getElementById('answer-' + n);
            const tf = document.getElementById('tf-' + n);
            const type = sel.value;
            cho.style.display = type === 'multiple' ? 'block' : 'none';
            ans.style.display = type === 'identification' ? 'block' : 'none';
            tf.style.display = type === 'true_false' ? 'block' : 'none';
            cho.querySelectorAll('input[type="text"]').forEach(inp => {
                if (type === 'multiple') inp.setAttribute('required', 'required');
                else inp.removeAttribute('required');
            });
            const answerInput = ans.querySelector('input[type="text"]');
            if (answerInput) {
                if (type === 'identification') answerInput.setAttribute('required', 'required');
                else answerInput.removeAttribute('required');
            }
            tf.querySelectorAll('input[type="radio"]').forEach(inp => {
                if (type === 'true_false') inp.setAttribute('required', 'required');
                else inp.removeAttribute('required');
            });
        }
        window.addEventListener('DOMContentLoaded', addQuestion);
    </script>
</body>

</html>