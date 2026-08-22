<?php
session_start();
include 'db.php';

// Check teacher logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$course_id = $_GET['course_id'] ?? null;

if (!$course_id) {
    header("Location: teacher_dashboard.php");
    exit();
}

// Verify teacher owns the course
$stmt = $conn->prepare("SELECT * FROM courses WHERE id = ? AND teacher_id = ?");
$stmt->bind_param("ii", $course_id, $teacher_id);
$stmt->execute();
$course = $stmt->get_result()->fetch_assoc();

if (!$course) {
    die("Course not found or access denied.");
}

$message = $_GET['message'] ?? "";

// Handle adding a quiz
if (isset($_POST['add_quiz'])) {
    $title = trim($_POST['quiz_title'] ?? '');
    $questions = trim($_POST['quiz_questions'] ?? '');

    if ($title && $questions) {
        $stmt = $conn->prepare("INSERT INTO quizzes (course_id, title, questions) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $course_id, $title, $questions);
        if ($stmt->execute()) {
            header("Location: teacher_quizzes.php?course_id=$course_id&message=Quiz added successfully");
            exit();
        }
    } else {
        $message = "Quiz title and questions required.";
    }
}

// Handle deleting a quiz
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $stmt = $conn->prepare("DELETE FROM quizzes WHERE id = ? AND course_id = ?");
    $stmt->bind_param("ii", $delete_id, $course_id);
    $stmt->execute();
    header("Location: teacher_quizzes.php?course_id=$course_id&message=Quiz deleted");
    exit();
}

// Get all quizzes for this course
$stmt = $conn->prepare("SELECT * FROM quizzes WHERE course_id = ? ORDER BY id DESC");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$quizzes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Manage Quizzes - <?php echo htmlspecialchars($course['title'] ?? 'Quizzes'); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #1a73e8;
            --success: #34a853;
            --danger: #ea4335;
            --light-bg: #f8f9fa;
        }
        body {
            background: var(--light-bg);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .navbar {
            background: white;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            padding: 15px 0;
            margin-bottom: 30px;
        }
        .navbar h5 {
            margin: 0;
            color: var(--primary);
            font-weight: 600;
        }
        .back-btn {
            color: var(--primary);
            text-decoration: none;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .back-btn:hover {
            color: #1557b0;
        }
        .section-header {
            margin-bottom: 30px;
        }
        .section-header h2 {
            color: var(--primary);
            font-weight: 700;
            margin-bottom: 10px;
        }
        .alert {
            border-radius: 8px;
        }
        .card {
            border: none;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            border-radius: 8px;
            margin-bottom: 20px;
            transition: all 0.3s;
        }
        .card:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.12);
        }
        .card-header {
            background: var(--light-bg);
            border-bottom: 1px solid #dee2e6;
            padding: 15px 20px;
            font-weight: 600;
            border-radius: 8px 8px 0 0 !important;
        }
        .form-control, .form-select, textarea {
            border-radius: 6px;
            border: 1px solid #dee2e6;
        }
        .form-control:focus, .form-select:focus, textarea:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 0.2rem rgba(26, 115, 232, 0.25);
        }
        .btn-primary {
            background: var(--primary);
            border: none;
            border-radius: 6px;
            padding: 10px 20px;
        }
        .btn-primary:hover {
            background: #1557b0;
        }
        .btn-sm {
            border-radius: 4px;
            padding: 6px 12px;
            font-size: 12px;
        }
        .quiz-item {
            background: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 12px;
            border-left: 4px solid var(--primary);
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.3s;
        }
        .quiz-item:hover {
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }
        .quiz-info h5 {
            margin: 0 0 5px 0;
            color: #1f2937;
            font-weight: 600;
        }
        .quiz-info small {
            color: #6b7280;
        }
        .quiz-actions {
            display: flex;
            gap: 8px;
        }
        .quiz-block {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 1.25rem;
            margin-bottom: 1rem;
        }
        .choice-input {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 8px;
        }
        .choice-input input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
            flex-shrink: 0;
        }
        .choices-section label,
        .answer-section label {
            font-weight: 600;
            color: #374151;
            margin-bottom: 8px;
            display: block;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar">
        <div class="container">
            <a href="teacher_dashboard.php?id=<?php echo $course_id; ?>" class="back-btn">
                <i class="fas fa-arrow-left"></i> Back to Course
            </a>
            <h5 style="margin-top: 10px;"><i class="fas fa-question-circle"></i> Manage Quizzes - <?php echo htmlspecialchars($course['title'] ?? 'Quizzes'); ?></h5>
        </div>
    </nav>

    <div class="container">
        <?php if ($message): ?>
            <div class="alert alert-info alert-dismissible fade show" role="alert">
                <i class="fas fa-info-circle"></i> <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Add New Quiz -->
        <div class="card">
            <div class="card-header">
                <i class="fas fa-plus"></i> Create New Quiz
            </div>
            <div class="card-body">
                <form method="POST" action="save_quiz.php?course_id=<?php echo $course_id; ?>">
                    <div class="mb-3">
                        <label class="form-label">Quiz Title *</label>
                        <input type="text" name="quiz_title" class="form-control" placeholder="Enter quiz title" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Instructions / Description</label>
                        <textarea name="instructions" class="form-control" placeholder="Enter instructions for students (optional)" rows="3"></textarea>
                    </div>

                    <div id="questions-container" class="mb-3">
                        <!-- Questions will be added here dynamically -->
                    </div>

                    <button type="button" onclick="addQuestion()" class="btn btn-success mb-3">
                        <i class="fas fa-plus"></i> Add Question
                    </button>

                    <button type="submit" name="save_quiz" class="btn btn-primary">
                        <i class="fas fa-save"></i> Save Quiz
                    </button>
                </form>
            </div>
        </div>

        <!-- List Quizzes -->
        <div class="section-header">
            <h2><i class="fas fa-list"></i> All Quizzes (<?php echo count($quizzes); ?>)</h2>
        </div>

        <?php if (empty($quizzes)): ?>
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i> No quizzes added yet.
            </div>
        <?php else: ?>
            <?php foreach ($quizzes as $quiz): ?>
                <?php
                // Count attempts for this quiz
                $attempts_stmt = $conn->prepare("SELECT COUNT(*) as count FROM quiz_attempts WHERE quiz_id = ?");
                $attempts_stmt->bind_param("i", $quiz['id']);
                $attempts_stmt->execute();
                $attempts_count = $attempts_stmt->get_result()->fetch_assoc()['count'];
                $attempts_stmt->close();
                ?>
                <div class="quiz-item">
                    <div class="quiz-info">
                        <h5><?php echo htmlspecialchars($quiz['title']); ?></h5>
                        <?php if (!empty($quiz['instructions'])): ?>
                            <p style="font-size:0.8rem; color:#4b5563; margin:0.2rem 0 0.4rem; font-style:italic;">
                                <?php echo htmlspecialchars($quiz['instructions']); ?>
                            </p>
                        <?php endif; ?>
                        <small>Created: <?php echo !empty($quiz['created_at']) ? date('M d, Y', strtotime($quiz['created_at'])) : 'N/A'; ?> | 
                        <i class="fas fa-users"></i> <?php echo $attempts_count; ?> student(s) attempted</small>
                    </div>
                    <div class="quiz-actions">
                        <a href="view_quiz_results.php?quiz_id=<?php echo $quiz['id']; ?>&course_id=<?php echo $course_id; ?>" class="btn btn-sm btn-info">
                            <i class="fas fa-chart-bar"></i> View Results
                        </a>
                        <a href="?course_id=<?php echo $course_id; ?>&delete_id=<?php echo $quiz['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this quiz?')">
                            <i class="fas fa-trash"></i> Delete
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let questionCount = 0;

        function addQuestion() {
            questionCount++;
            const container = document.getElementById('questions-container');
            const questionDiv = document.createElement('div');
            questionDiv.className = 'quiz-block';
            questionDiv.id = 'question-' + questionCount;
            
            questionDiv.innerHTML = `
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0">Question ${questionCount}</h5>
                    <button type="button" class="btn btn-sm btn-danger" onclick="removeQuestion(${questionCount})">
                        <i class="fas fa-trash"></i> Remove
                    </button>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Question Type *</label>
                    <select name="questions[${questionCount}][type]" class="form-select" onchange="toggleChoices(${questionCount})" required>
                        <option value="multiple">Multiple Choice</option>
                        <option value="identification">Identification</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Question Text *</label>
                    <input type="text" name="questions[${questionCount}][text]" class="form-control" placeholder="Enter your question" required>
                </div>

                <div id="choices-container-${questionCount}" class="choices-section">
                    <label class="form-label">Choices (check the correct answer) *</label>
                    <div class="choice-input">
                        <input type="checkbox" name="questions[${questionCount}][correct][]" value="1">
                        <input type="text" name="questions[${questionCount}][choices][]" class="form-control" placeholder="Choice 1" required>
                    </div>
                    <div class="choice-input">
                        <input type="checkbox" name="questions[${questionCount}][correct][]" value="2">
                        <input type="text" name="questions[${questionCount}][choices][]" class="form-control" placeholder="Choice 2" required>
                    </div>
                    <div class="choice-input">
                        <input type="checkbox" name="questions[${questionCount}][correct][]" value="3">
                        <input type="text" name="questions[${questionCount}][choices][]" class="form-control" placeholder="Choice 3" required>
                    </div>
                    <div class="choice-input">
                        <input type="checkbox" name="questions[${questionCount}][correct][]" value="4">
                        <input type="text" name="questions[${questionCount}][choices][]" class="form-control" placeholder="Choice 4" required>
                    </div>
                </div>

                <div id="answer-container-${questionCount}" class="answer-section" style="display:none;">
                    <label class="form-label">Correct Answer *</label>
                    <input type="text" name="questions[${questionCount}][answer]" class="form-control" placeholder="Enter the correct answer">
                </div>
            `;
            
            container.appendChild(questionDiv);
        }

        function removeQuestion(num) {
            const questionDiv = document.getElementById('question-' + num);
            if (questionDiv) {
                questionDiv.remove();
            }
        }

        function toggleChoices(num) {
            const selectEl = document.querySelector(`select[name="questions[${num}][type]"]`);
            const choicesContainer = document.getElementById('choices-container-' + num);
            const answerContainer = document.getElementById('answer-container-' + num);
            const choiceInputs = choicesContainer.querySelectorAll('input[type="text"]');
            const answerInput = answerContainer.querySelector('input[type="text"]');
            
            if (selectEl.value === 'identification') {
                choicesContainer.style.display = 'none';
                answerContainer.style.display = 'block';
                // Remove required from hidden choice fields to prevent "not focusable" errors
                choiceInputs.forEach(inp => inp.removeAttribute('required'));
                if (answerInput) answerInput.setAttribute('required', 'required');
            } else {
                choicesContainer.style.display = 'block';
                answerContainer.style.display = 'none';
                // Restore required on visible choice fields
                choiceInputs.forEach(inp => inp.setAttribute('required', 'required'));
                if (answerInput) answerInput.removeAttribute('required');
            }
        }

        // Add first question on load
        window.addEventListener('DOMContentLoaded', function() {
            addQuestion();
        });
    </script>
</body>
</html>
