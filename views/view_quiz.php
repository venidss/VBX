<?php
session_start();
include __DIR__ . '/../config/db.php';

// Check if user is logged in and is a teacher
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: " . BASE_URL . "pages/auth/login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$quiz_id = $_GET['id'] ?? null;

if (!$quiz_id) {
    echo "No quiz specified.";
    exit();
}

// Verify teacher owns this quiz through the course
$stmt = $conn->prepare("
    SELECT q.*, c.course_name, c.id as course_id 
    FROM quizzes q 
    JOIN courses c ON q.course_id = c.id 
    WHERE q.id = ? AND c.teacher_id = ?
");
$stmt->bind_param("ii", $quiz_id, $teacher_id);
$stmt->execute();
$quiz = $stmt->get_result()->fetch_assoc();

if (!$quiz) {
    echo "Quiz not found or you do not have access.";
    exit();
}

// Fetch quiz questions and choices
$questions_stmt = $conn->prepare("
    SELECT q.*, GROUP_CONCAT(c.choice_text ORDER BY c.id) as choices,
           GROUP_CONCAT(c.is_correct ORDER BY c.id) as correct_answers
    FROM quiz_questions q
    LEFT JOIN quiz_choices c ON q.id = c.question_id
    WHERE q.quiz_id = ?
    GROUP BY q.id
    ORDER BY q.id
");
$questions_stmt->bind_param("i", $quiz_id);
$questions_stmt->execute();
$questions = $questions_stmt->get_result();

$message = $_GET['message'] ?? '';
?>

<!DOCTYPE html>
<html>

<head>
    <title>Edit Quiz - <?= htmlspecialchars($quiz['title']) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #FAFAFF;
            color: #14172B;
            padding-top: 60px;
        }

        .navbar {
            background: #ffffff !important;
            box-shadow: 0 2px 10px rgba(106, 90, 224, 0.08);
            border-bottom: 3px solid #6A5AE0;
        }

        .navbar .navbar-brand {
            color: #6A5AE0 !important;
            font-weight: 700;
        }

        .navbar .nav-link {
            color: #1f2937 !important;
            font-weight: 500;
        }

        .navbar .nav-link:hover {
            color: #6A5AE0 !important;
        }

        .section-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 10px rgba(106, 90, 224, .06);
            border: 1px solid #E6E9FF;
        }

        .btn-primary {
            background: linear-gradient(135deg, #6A5AE0, #4F8CFF);
            border: none;
            border-radius: 8px;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #5b4bd1, #3b7be8);
        }
        }

        .quiz-block {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1rem;
        }

        .choice-input {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 8px 0;
        }
    </style>
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-white fixed-top shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="<?= BASE_URL ?>pages/teacher/dashboard.php">
                <i class="fas fa-chalkboard-teacher"></i> Teacher Portal
            </a>
            <div class="collapse navbar-collapse">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="<?= BASE_URL ?>pages/teacher/course.php?id=<?= $quiz['course_id'] ?>">
                            <i class="fas fa-arrow-left"></i> Back to Course
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <div class="section-card">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-question-circle"></i> Edit Quiz</h2>
                <h5 class="text-muted">Course: <?= htmlspecialchars($quiz['course_name']) ?></h5>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i>
                    <?= htmlspecialchars($message) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <form method="post" action="update_quiz.php">
                <input type="hidden" name="quiz_id" value="<?= $quiz_id ?>">

                <div class="mb-4">
                    <label class="form-label">Quiz Title</label>
                    <input type="text" name="quiz_title" class="form-control"
                        value="<?= htmlspecialchars($quiz['title']) ?>" required>
                </div>

                <div id="questions-container">
                    <?php
                    $questionNum = 1;
                    while ($question = $questions->fetch_assoc()):
                        $choices = explode(',', $question['choices']);
                        $correct = explode(',', $question['correct_answers']);
                        ?>
                        <div class="quiz-block">
                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <label class="form-label">Question <?= $questionNum ?></label>
                                    <?php if ($questionNum > 1): ?>
                                        <button type="button" class="btn btn-danger btn-sm" onclick="removeQuestion(this)">
                                            <i class="fas fa-trash"></i> Remove Question
                                        </button>
                                    <?php endif; ?>
                                </div>
                                <input type="hidden" name="questions[<?= $questionNum - 1 ?>][id]"
                                    value="<?= $question['id'] ?>">
                                <input type="text" name="questions[<?= $questionNum - 1 ?>][text]" class="form-control"
                                    value="<?= htmlspecialchars($question['question_text']) ?>" required>
                            </div>

                            <div class="choices">
                                <label class="form-label">Choices (check the correct answer):</label>
                                <?php for ($i = 0; $i < 4; $i++): ?>
                                    <div class="choice-input">
                                        <input type="checkbox" name="questions[<?= $questionNum - 1 ?>][correct][]"
                                            value="<?= $i + 1 ?>" <?= ($correct[$i] ?? 0) == 1 ? 'checked' : '' ?>>
                                        <input type="text" name="questions[<?= $questionNum - 1 ?>][choices][]"
                                            placeholder="Choice <?= $i + 1 ?>" class="form-control"
                                            value="<?= htmlspecialchars($choices[$i] ?? '') ?>" required>
                                    </div>
                                <?php endfor; ?>
                            </div>
                        </div>
                        <?php
                        $questionNum++;
                    endwhile;
                    ?>
                </div>

                <div class="mt-4">
                    <button type="button" onclick="addQuestion()" class="btn btn-success">
                        <i class="fas fa-plus"></i> Add Another Question
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let questionCount = <?= $questionNum - 1 ?>;

        function addQuestion() {
            questionCount++;
            const container = document.getElementById('questions-container');

            const quizBlock = document.createElement('div');
            quizBlock.className = 'quiz-block';

            quizBlock.innerHTML = `
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <label class="form-label">Question ${questionCount}</label>
                        <button type="button" class="btn btn-danger btn-sm" onclick="removeQuestion(this)">
                            <i class="fas fa-trash"></i> Remove Question
                        </button>
                    </div>
                    <input type="text" name="questions[${questionCount - 1}][text]" class="form-control" required>
                </div>
                
                <div class="choices">
                    <label class="form-label">Choices (check the correct answer):</label>
                    <div class="choice-input">
                        <input type="checkbox" name="questions[${questionCount - 1}][correct][]" value="1">
                        <input type="text" name="questions[${questionCount - 1}][choices][]" placeholder="Choice 1" class="form-control" required>
                    </div>
                    <div class="choice-input">
                        <input type="checkbox" name="questions[${questionCount - 1}][correct][]" value="2">
                        <input type="text" name="questions[${questionCount - 1}][choices][]" placeholder="Choice 2" class="form-control" required>
                    </div>
                    <div class="choice-input">
                        <input type="checkbox" name="questions[${questionCount - 1}][correct][]" value="3">
                        <input type="text" name="questions[${questionCount - 1}][choices][]" placeholder="Choice 3" class="form-control" required>
                    </div>
                    <div class="choice-input">
                        <input type="checkbox" name="questions[${questionCount - 1}][correct][]" value="4">
                        <input type="text" name="questions[${questionCount - 1}][choices][]" placeholder="Choice 4" class="form-control" required>
                    </div>
                </div>
            `;

            container.appendChild(quizBlock);
        }

        function removeQuestion(btn) {
            btn.closest('.quiz-block').remove();
        }
    </script>
</body>

</html>