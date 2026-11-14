<?php
session_start();
include __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: " . BASE_URL . "pages/auth/login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$course_id = $_GET['course_id'] ?? null;

if (!$course_id) {
    header("Location: " . BASE_URL . "pages/teacher/dashboard.php");
    exit();
}

// Fetch teacher name for sidebar
$uStmt = $conn->prepare("SELECT fullname FROM users WHERE id=?");
$uStmt->bind_param("i", $teacher_id);
$uStmt->execute();
$teacher_name = $uStmt->get_result()->fetch_assoc()['fullname'] ?? 'Teacher';

// Verify teacher owns the course
$stmt = $conn->prepare("SELECT * FROM courses WHERE id = ? AND teacher_id = ?");
$stmt->bind_param("ii", $course_id, $teacher_id);
$stmt->execute();
$course = $stmt->get_result()->fetch_assoc();
if (!$course)
    die("Course not found or access denied.");

$message = $_GET['message'] ?? "";

// Handle deleting a quiz
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $stmt = $conn->prepare("DELETE FROM quizzes WHERE id = ? AND course_id = ?");
    $stmt->bind_param("ii", $delete_id, $course_id);
    $stmt->execute();
    header("Location: " . BASE_URL . "pages/teacher/quizzes.php?course_id=$course_id&message=Quiz deleted");
    exit();
}

// Get all quizzes
$stmt = $conn->prepare("SELECT * FROM quizzes WHERE course_id = ? ORDER BY id DESC");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$quizzes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Quizzes – <?= htmlspecialchars($course['course_name'] ?? 'Course') ?></title>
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

        .q-banner {
            background: linear-gradient(135deg, #6A5AE0, #4F8CFF);
            border-radius: 13px;
            padding: 1.25rem 1.5rem;
            margin-bottom: 1.25rem;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: .75rem
        }

        .q-banner h1 {
            font-size: 1.1rem;
            font-weight: 700;
            margin: 0
        }

        .q-banner p {
            font-size: .78rem;
            opacity: .8;
            margin: .2rem 0 0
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
            box-shadow: 0 1px 4px rgba(106, 90, 224, .05);
            transition: all .2s
        }

        .quiz-item:hover {
            border-color: #7B61FF;
            box-shadow: 0 4px 14px rgba(106, 90, 224, .12)
        }

        .quiz-info h5 {
            font-size: .9rem;
            font-weight: 700;
            color: #14172B;
            margin: 0 0 .25rem
        }

        .quiz-info small {
            font-size: .75rem;
            color: #9ca3af
        }

        .quiz-actions {
            display: flex;
            gap: .5rem;
            flex-shrink: 0
        }

        .attempt-badge {
            display: inline-flex;
            align-items: center;
            gap: .3rem;
            background: #F3F0FF;
            color: #6A5AE0;
            font-size: .75rem;
            font-weight: 700;
            padding: .25rem .65rem;
            border-radius: 20px
        }

        /* Question builder */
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

        .tf-options {
            display: flex;
            gap: .75rem;
            flex-wrap: wrap
        }

        .tf-options label {
            display: inline-flex;
            align-items: center;
            gap: .45rem;
            background: #fff;
            border: 1.5px solid #E6E9FF;
            border-radius: 9px;
            padding: .55rem 1rem;
            font-size: .85rem;
            font-weight: 600;
            color: #14172B;
            cursor: pointer
        }

        .tf-options input {
            accent-color: #6A5AE0
        }
    </style>
</head>

<body>
    <div class="main">
        <div class="topbar">
            <div class="topbar-left">
                <h1>Quizzes</h1>
                <p><?= htmlspecialchars($course['course_name'] ?? 'Course') ?></p>
            </div>
            <a href="<?= BASE_URL ?>pages/auth/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i>
                Logout</a>
        </div>
        <div class="content">

            <div class="q-banner">
                <div>
                    <h1><i class="fas fa-question-circle" style="margin-right:.4rem"></i>Quizzes</h1>
                    <p><?= htmlspecialchars($course['course_name'] ?? '') ?></p>
                </div>
                <a href="<?= BASE_URL ?>pages/teacher/course.php?id=<?= $course_id ?>" class="back-link"><i
                        class="fas fa-arrow-left"></i> Back to Course</a>
            </div>

            <?php if ($message): ?>
                <div
                    class="flash <?= str_contains($message, 'Error') || str_contains($message, 'Failed') ? 'error' : 'success' ?>">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <!-- Create Quiz -->
            <div id="add-quiz" class="panel" style="margin-bottom:1.25rem">
                <div class="panel-header">
                    <h3><i class="fas fa-plus"></i> Create New Quiz</h3>
                </div>
                <div class="panel-body">
                    <form method="POST" action="<?= BASE_URL ?>handlers/save_quiz.php?course_id=<?= $course_id ?>">
                        <div class="form-group">
                            <label class="form-label">Quiz Title *</label>
                            <input type="text" name="quiz_title" class="form-control" placeholder="Enter quiz title"
                                required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Instructions / Description</label>
                            <textarea name="instructions" class="form-control"
                                placeholder="Enter instructions for students (optional)" rows="3"></textarea>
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

            <!-- Quiz list -->
            <div class="panel">
                <div class="panel-header">
                    <h3><i class="fas fa-list"></i> All Quizzes (<?= count($quizzes) ?>)</h3>
                </div>
                <div class="panel-body">
                    <?php if (empty($quizzes)): ?>
                        <div class="empty-state"><i class="fas fa-question-circle"></i>
                            <p>No quizzes yet.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($quizzes as $quiz):
                            $att = $conn->prepare("SELECT COUNT(*) c FROM quiz_attempts WHERE quiz_id=?");
                            $att->bind_param("i", $quiz['id']);
                            $att->execute();
                            $attCount = $att->get_result()->fetch_assoc()['c'];
                            ?>
                            <div class="quiz-item">
                                <div class="quiz-info">
                                    <h5><?= htmlspecialchars($quiz['title']) ?></h5>
                                    <?php if (!empty($quiz['instructions'])): ?>
                                        <p style="font-size:0.8rem; color:#4b5563; margin:0.2rem 0 0.4rem; font-style:italic;">
                                            <?= htmlspecialchars($quiz['instructions']) ?>
                                        </p>
                                    <?php endif; ?>
                                    <small>Created: <?= date('M d, Y', strtotime($quiz['created_at'])) ?></small>
                                    <br><span class="attempt-badge" style="margin-top:.3rem"><i class="fas fa-users"></i>
                                        <?= $attCount ?> attempted</span>
                                </div>
                                <div class="quiz-actions">
                                    <a href="<?= BASE_URL ?>views/view_quiz_results.php?quiz_id=<?= $quiz['id'] ?>&course_id=<?= $course_id ?>"
                                        class="btn-secondary btn-sm"><i class="fas fa-chart-bar"></i> Results</a>
                                    <a href="?course_id=<?= $course_id ?>&delete_id=<?= $quiz['id'] ?>"
                                        class="btn-danger btn-sm" onclick="return confirm('Delete this quiz?')"><i
                                            class="fas fa-trash"></i> Delete</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
    <script>
        let questionCount = 0;
        function addQuestion() {
            questionCount++;
            const container = document.getElementById('questions-container');
            const div = document.createElement('div');
            div.className = 'quiz-block';
            div.id = 'question-' + questionCount;
            div.innerHTML = `
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.75rem">
            <strong style="font-size:.88rem;color:#14172B">Question ${questionCount}</strong>
            <button type="button" class="btn-danger btn-sm" onclick="document.getElementById('question-${questionCount}').remove()"><i class="fas fa-trash"></i> Remove</button>
        </div>
        <div class="form-group">
            <label class="form-label">Question Type</label>
            <select name="questions[${questionCount}][type]" class="form-control" onchange="toggleChoices(${questionCount})" required>
                <option value="multiple">Multiple Choice</option>
                <option value="true_false">True or False</option>
                <option value="identification">Identification</option>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Question Text *</label>
            <input type="text" name="questions[${questionCount}][text]" class="form-control" placeholder="Enter your question" required>
        </div>
        <div id="choices-container-${questionCount}">
            <label class="form-label">Choices (check the correct answer)</label>
            ${[1, 2, 3, 4].map(n => `<div class="choice-input"><input type="checkbox" name="questions[${questionCount}][correct][]" value="${n}"><input type="text" name="questions[${questionCount}][choices][]" class="form-control" placeholder="Choice ${n}" required></div>`).join('')}
        </div>
        <div id="tf-container-${questionCount}" style="display:none">
            <label class="form-label">Correct Answer *</label>
            <div class="tf-options">
                <label><input type="radio" name="questions[${questionCount}][tf_answer]" value="true"> True</label>
                <label><input type="radio" name="questions[${questionCount}][tf_answer]" value="false"> False</label>
            </div>
        </div>
        <div id="answer-container-${questionCount}" style="display:none">
            <label class="form-label">Correct Answer *</label>
            <input type="text" name="questions[${questionCount}][answer]" class="form-control" placeholder="Enter the correct answer">
        </div>`;
            container.appendChild(div);
        }
        function toggleChoices(num) {
            const sel = document.querySelector(`select[name="questions[${num}][type]"]`);
            const cc = document.getElementById('choices-container-' + num);
            const ac = document.getElementById('answer-container-' + num);
            const tf = document.getElementById('tf-container-' + num);
            const choiceInputs = cc.querySelectorAll('input[type="text"]');
            const answerInput = ac.querySelector('input[type="text"]');
            const tfInputs = tf.querySelectorAll('input[type="radio"]');
            const type = sel.value;

            cc.style.display = type === 'multiple' ? 'block' : 'none';
            ac.style.display = type === 'identification' ? 'block' : 'none';
            tf.style.display = type === 'true_false' ? 'block' : 'none';

            choiceInputs.forEach(inp => {
                if (type === 'multiple') inp.setAttribute('required', 'required');
                else inp.removeAttribute('required');
            });
            if (answerInput) {
                if (type === 'identification') answerInput.setAttribute('required', 'required');
                else answerInput.removeAttribute('required');
            }
            tfInputs.forEach(inp => {
                if (type === 'true_false') inp.setAttribute('required', 'required');
                else inp.removeAttribute('required');
            });
        }
        window.addEventListener('DOMContentLoaded', addQuestion);
    </script>
</body>

</html>