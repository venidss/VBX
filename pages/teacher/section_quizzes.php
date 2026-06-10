<?php
session_start();
include __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: /capstone/pages/auth/login.php");
    exit();
}

$section_id = (int) ($_GET['section_id'] ?? 0);
if (!$section_id) {
    header("Location: /capstone/pages/teacher/lesson_sections.php");
    exit();
}

// Fetch section info
$sec_stmt = $conn->prepare("SELECT * FROM lesson_sections WHERE id = ?");
$sec_stmt->bind_param("i", $section_id);
$sec_stmt->execute();
$section = $sec_stmt->get_result()->fetch_assoc();
$sec_stmt->close();

if (!$section)
    die("Section not found.");

$message = '';
$msg_type = 'success';

// ── Handle POST: create quiz ──────────────────────────────────────────────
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
            $message = "Error saving quiz: " . $ins->error;
            $msg_type = 'danger';
        }
    } else {
        $message = "Quiz title and at least one question are required.";
        $msg_type = 'warning';
    }
}

// ── Handle GET: delete quiz ───────────────────────────────────────────────
if (isset($_GET['delete_quiz'])) {
    $dq = (int) $_GET['delete_quiz'];
    $conn->query("DELETE FROM section_quizzes WHERE id = $dq");
    header("Location: /capstone/pages/teacher/section_quizzes.php?section_id=$section_id&msg=deleted");
    exit();
}
if (isset($_GET['msg']))
    $message = "Quiz deleted.";

// ── Fetch existing quizzes ────────────────────────────────────────────────
$quizzes_stmt = $conn->prepare("SELECT sq.*, 
    (SELECT COUNT(*) FROM section_quiz_questions WHERE section_quiz_id = sq.id) AS q_count,
    (SELECT COUNT(*) FROM section_quiz_attempts WHERE section_quiz_id = sq.id) AS attempts
    FROM section_quizzes sq WHERE sq.section_id = ? ORDER BY sq.id");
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
    <title>Section Quizzes —
        <?= htmlspecialchars($section['title']) ?>
    </title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #1a73e8
        }

        body {
            background: #f8f9fa;
            font-family: 'Segoe UI', sans-serif
        }

        .navbar {
            background: #fff;
            box-shadow: 0 2px 8px rgba(0, 0, 0, .08);
            padding: 14px 0
        }

        .navbar h5 {
            margin: 0;
            color: var(--primary);
            font-weight: 700
        }

        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, .07);
            margin-bottom: 20px
        }

        .card-header {
            background: var(--primary);
            color: #fff;
            border-radius: 10px 10px 0 0 !important;
            font-weight: 600;
            padding: 14px 20px
        }

        .quiz-item {
            background: #fff;
            border-radius: 8px;
            padding: 14px 18px;
            margin-bottom: 10px;
            border-left: 4px solid var(--primary);
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 1px 4px rgba(0, 0, 0, .06)
        }

        .quiz-block {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 16px;
            border: 1px solid #dee2e6
        }

        .choice-input {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 8px
        }

        .choice-input input[type=text] {
            flex: 1
        }

        .btn-primary {
            background: var(--primary);
            border: none
        }

        .btn-primary:hover {
            background: #1557b0
        }
    </style>
</head>

<body>
    <nav class="navbar">
        <div class="container d-flex align-items-center justify-content-between">
            <a href="/capstone/pages/teacher/lesson_sections.php" class="text-decoration-none text-primary me-3"><i
                    class="fas fa-arrow-left"></i> Back to Sections</a>
            <h5><i class="fas fa-question-circle me-2"></i>Section Quizzes</h5>
            <a href="/capstone/views/section_quiz_scores.php?section_id=<?= $section_id ?>"
                class="btn btn-sm btn-outline-primary">
                <i class="fas fa-chart-bar me-1"></i>View Scores
            </a>
        </div>
    </nav>

    <div class="container py-4">
        <div class="alert alert-info py-2 mb-4">
            <i class="fas fa-layer-group me-2"></i>
            Managing quizzes for: <strong>Lesson
                <?= $section['lesson_number'] ?> → Section
                <?= $section['section_number'] ?>:
                <?= htmlspecialchars($section['title']) ?>
            </strong>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?= $msg_type ?> alert-dismissible fade show">
                <?= htmlspecialchars($message) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Existing Quizzes -->
        <?php if (!empty($quizzes)): ?>
            <h5 class="fw-bold mb-3"><i class="fas fa-list me-2 text-primary"></i>Existing Quizzes (
                <?= count($quizzes) ?>)
            </h5>
            <?php foreach ($quizzes as $quiz): ?>
                <div class="quiz-item">
                    <div>
                        <div class="fw-semibold">
                            <?= htmlspecialchars($quiz['title']) ?>
                        </div>
                        <small class="text-muted"><i class="fas fa-question-circle me-1"></i>
                            <?= $quiz['q_count'] ?> questions &nbsp;|&nbsp; Pass:
                            <?= $quiz['pass_score'] ?>% &nbsp;|&nbsp; <i class="fas fa-users me-1"></i>
                            <?= $quiz['attempts'] ?> attempts
                        </small>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="/capstone/views/section_quiz_scores.php?quiz_id=<?= $quiz['id'] ?>"
                            class="btn btn-sm btn-info"><i class="fas fa-chart-bar"></i></a>
                        <a href="?section_id=<?= $section_id ?>&delete_quiz=<?= $quiz['id'] ?>" class="btn btn-sm btn-danger"
                            onclick="return confirm('Delete this quiz and all its questions?')"><i class="fas fa-trash"></i></a>
                    </div>
                </div>
            <?php endforeach; ?>
            <hr>
        <?php endif; ?>

        <!-- Add Quiz Form -->
        <div class="card">
            <div class="card-header"><i class="fas fa-plus me-2"></i>Create New Quiz for This Section</div>
            <div class="card-body">
                <form method="POST">
                    <div class="row g-3 mb-3">
                        <div class="col-md-8">
                            <label class="form-label fw-semibold">Quiz Title *</label>
                            <input type="text" name="quiz_title" class="form-control" required
                                placeholder="e.g. Section 1 Quiz: Installing Visual Studio">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Passing Score (%)</label>
                            <input type="number" name="pass_score" class="form-control" value="60" min="1" max="100">
                        </div>
                    </div>

                    <div id="questions-container"></div>
                    <button type="button" onclick="addQuestion()" class="btn btn-success mb-3">
                        <i class="fas fa-plus me-1"></i>Add Question
                    </button>
                    <br>
                    <button type="submit" name="save_quiz" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i>Save Quiz
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let qCount = 0;
        function addQuestion() {
            qCount++;
            const c = document.getElementById('questions-container');
            const d = document.createElement('div');
            d.className = 'quiz-block';
            d.id = 'q-' + qCount;
            d.innerHTML = `
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="mb-0 fw-bold">Question ${qCount}</h6>
        <button type="button" class="btn btn-sm btn-outline-danger" onclick="document.getElementById('q-${qCount}').remove()"><i class="fas fa-trash"></i></button>
      </div>
      <div class="row g-2 mb-3">
        <div class="col-md-3">
          <label class="form-label">Type</label>
          <select name="questions[${qCount}][type]" class="form-select" onchange="toggleType(${qCount})">
            <option value="multiple">Multiple Choice</option>
            <option value="identification">Identification</option>
          </select>
        </div>
        <div class="col-md-9">
          <label class="form-label">Question Text *</label>
          <input type="text" name="questions[${qCount}][text]" class="form-control" required placeholder="Enter question here">
        </div>
      </div>
      <div id="choices-${qCount}">
        <label class="form-label">Choices <small class="text-muted">(check the correct one)</small></label>
        ${[1, 2, 3, 4].map(i => `
        <div class="choice-input">
          <input type="checkbox" name="questions[${qCount}][correct][]" value="${i}">
          <input type="text" name="questions[${qCount}][choices][]" class="form-control" placeholder="Choice ${i}" required>
        </div>`).join('')}
      </div>
      <div id="answer-${qCount}" style="display:none">
        <label class="form-label">Correct Answer</label>
        <input type="text" name="questions[${qCount}][answer]" class="form-control" placeholder="Type the exact correct answer">
      </div>
    `;
            c.appendChild(d);
        }
        function toggleType(n) {
            const sel = document.querySelector(`select[name="questions[${n}][type]"]`);
            const cho = document.getElementById('choices-' + n);
            const ans = document.getElementById('answer-' + n);
            if (sel.value === 'identification') {
                cho.style.display = 'none';
                ans.style.display = 'block';
                cho.querySelectorAll('input').forEach(i => i.removeAttribute('required'));
                ans.querySelector('input')?.setAttribute('required', '');
            } else {
                cho.style.display = 'block';
                ans.style.display = 'none';
                cho.querySelectorAll('input[type=text]').forEach(i => i.setAttribute('required', ''));
                ans.querySelector('input')?.removeAttribute('required');
            }
        }
        window.addEventListener('DOMContentLoaded', addQuestion);
    </script>
</body>

</html>