<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['user_id'];
$course_id = $_GET['course_id'] ?? null;

if (!$course_id) {
    header("Location: student_dashboard.php");
    exit();
}

// Check enrollment
$stmt = $conn->prepare("SELECT * FROM enrollments WHERE student_id = ? AND course_id = ?");
$stmt->bind_param("ii", $student_id, $course_id);
$stmt->execute();
$enrollment = $stmt->get_result();

if ($enrollment->num_rows === 0) {
    header("Location: student_dashboard.php");
    exit();
}

// Fetch course name
$course_stmt = $conn->prepare("SELECT course_name FROM courses WHERE id = ?");
$course_stmt->bind_param("i", $course_id);
$course_stmt->execute();
$course_result = $course_stmt->get_result();
$course = $course_result->fetch_assoc();

// Fetch quizzes
$quizzes_stmt = $conn->prepare("SELECT * FROM quizzes WHERE course_id = ? ORDER BY id ASC");
$quizzes_stmt->bind_param("i", $course_id);
$quizzes_stmt->execute();
$quizzes = $quizzes_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quizzes - <?= htmlspecialchars($course['course_name']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #1a73e8;
            --success: #34a853;
            --danger: #ea4335;
            --warning: #fbbc04;
            --light-bg: #f8f9fa;
        }
        body {
            background-color: var(--light-bg);
            padding-top: 60px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .navbar {
            box-shadow: 0 2px 4px rgba(0,0,0,.1);
            background: white;
            border-bottom: 3px solid var(--primary);
        }
        .navbar-brand {
            color: var(--primary) !important;
            font-weight: 700;
            font-size: 1.3rem;
        }
        .btn-light {
            background: transparent;
            color: #6b7280;
            border: none;
            padding: 0.65rem 1rem;
            border-radius: 6px;
            transition: all 0.3s ease;
            font-weight: 600;
        }
        .btn-light:hover {
            color: var(--primary);
        }
        .page-header {
            background: white;
            padding: 1.5rem 2rem;
            margin-bottom: 2rem;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,.08);
            border-left: 5px solid var(--primary);
        }
        .page-header h1 {
            color: #1f2937;
            font-weight: 700;
            margin-bottom: 0.25rem;
            font-size: 1.8rem;
        }
        .page-header p {
            color: #6b7280;
            margin-bottom: 0;
            font-size: 0.95rem;
        }
        .quiz-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 8px rgba(0,0,0,.08);
            transition: all 0.3s ease;
            border: 1px solid #e5e7eb;
        }
        .quiz-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px rgba(0,0,0,.12);
            border-color: var(--primary);
        }
        .quiz-title {
            font-size: 1.2rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .quiz-title i {
            color: var(--primary);
            font-size: 1.3rem;
        }
        .question-card {
            background: #f3f4f6;
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            border-left: 4px solid var(--primary);
            border: 1px solid #e5e7eb;
            border-left: 4px solid var(--primary);
        }
        .score-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1.5rem;
            border-radius: 12px;
            text-align: center;
            margin-bottom: 1rem;
        }
        .score-value {
            font-size: 2.5rem;
            font-weight: 700;
        }
        .form-check-label {
            cursor: pointer;
            color: #374151;
        }
        .btn-primary, .btn-outline-primary, .btn-info {
            border-radius: 8px;
            padding: 0.7rem 1.5rem;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
        }
        .btn-primary, .btn-info {
            background: var(--primary);
            color: white;
        }
        .btn-primary:hover, .btn-info:hover {
            background: #1557b0;
            color: white;
        }
        .alert-info {
            background: rgba(66, 133, 244, 0.1);
            border: 1px solid #4285f4;
            color: #0d47a1;
            border-radius: 8px;
        }
        .alert-success {
            background: rgba(52, 168, 83, 0.1);
            border: 1px solid #34a853;
            color: #0f5132;
            border-radius: 8px;
        }
        .alert-warning {
            background: rgba(251, 188, 4, 0.1);
            border: 1px solid #fbbc04;
            color: #664d03;
            border-radius: 8px;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg fixed-top">
        <div class="container">
            <a class="navbar-brand" href="student_dashboard.php">
                <i class="fas fa-graduation-cap"></i> VB EXPLORER Student Portal
            </a>
            <div class="ms-auto d-flex gap-2">
                <a href="student_course_view.php?id=<?= $course_id ?>" class="btn btn-light">
                    <i class="fas fa-arrow-left"></i> Back to Course
                </a>
                <a href="logout.php" class="btn btn-light">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <div class="page-header">
            <h1><i class="fas fa-question-circle"></i> Quizzes</h1>
            <p class="text-muted mb-0"><?= htmlspecialchars($course['course_name']) ?></p>
        </div>

        <?php if (isset($_GET['quiz_done'])): ?>
            <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
                <i class="fas fa-check-circle me-2"></i> <strong>Great job!</strong> You have successfully completed the quiz.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>

            <?php
            // Check for Quiz Achievements
            require_once 'achievements_lib.php';
            $quizCount = getStudentQuizCompletionCount($conn, $student_id);
            $newQuizBadges = checkAndAwardAchievement($conn, $student_id, 'quiz_completed_count', $quizCount);
            
            if (!empty($newQuizBadges)) {
                echo '<div class="alert alert-warning border-0 shadow-sm rounded-3 mb-4 d-flex align-items-center" role="alert">
                        <div class="fs-1 me-3">🏆</div>
                        <div>
                            <h5 class="alert-heading fw-bold mb-1">Badge Unlocked!</h5>
                            <p class="mb-0">You earned ' . count($newQuizBadges) . ' new badge(s) for your quiz progress!</p>
                        </div>
                        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
                      </div>';
            }
            ?>
        <?php endif; ?>

        <?php if ($quizzes->num_rows > 0): ?>
            <?php while ($quiz = $quizzes->fetch_assoc()): ?>
                <?php
                // Check if student has already attempted this quiz
                $attempt_stmt = $conn->prepare("SELECT score, total_questions FROM quiz_attempts WHERE student_id = ? AND quiz_id = ?");
                $attempt_stmt->bind_param("ii", $student_id, $quiz['id']);
                $attempt_stmt->execute();
                $attempt = $attempt_stmt->get_result()->fetch_assoc();
                ?>
                
                <div class="quiz-card">
                    <?php if ($attempt): ?>
                        <div class="quiz-title">
                            <i class="fas fa-check-circle text-success"></i>
                            <?= htmlspecialchars($quiz['title']) ?>
                        </div>
                        <div class="score-card">
                            <div class="mb-2">
                                <i class="fas fa-trophy fa-2x"></i>
                            </div>
                            <div class="score-value"><?= $attempt['score'] ?>/<?= $attempt['total_questions'] ?></div>
                            <div class="mt-2">Your Score</div>
                            <div class="mt-3">
                                <small><?= number_format(($attempt['score'] / $attempt['total_questions']) * 100, 1) ?>%</small>
                            </div>
                        </div>
                        <div class="alert alert-success">
                            <i class="fas fa-info-circle"></i> You have completed this quiz.
                        </div>
                    <?php else: ?>
                        <div class="quiz-title">
                            <i class="fas fa-clipboard-question text-info"></i>
                            <?= htmlspecialchars($quiz['title']) ?>
                        </div>
                        
                        <form method="POST" action="submit_quiz.php">
                            <input type="hidden" name="quiz_id" value="<?= $quiz['id'] ?>">
                            
                            <?php
                            // Fetch questions for this quiz
                            $questions_stmt = $conn->prepare("SELECT * FROM quiz_questions WHERE quiz_id = ?");
                            $questions_stmt->bind_param("i", $quiz['id']);
                            $questions_stmt->execute();
                            $questions_result = $questions_stmt->get_result();

                            if ($questions_result->num_rows > 0) {
                                $question_number = 1;
                                while ($question = $questions_result->fetch_assoc()) {
                                    $question_type = $question['question_type'] ?? 'multiple';
                                    echo "<div class='question-card'>";
                                    echo "<strong>Question " . $question_number . ":</strong> " . htmlspecialchars($question['question_text']);

                                    if ($question_type === 'identification') {
                                        // Show text input for identification questions
                                        echo "<div class='mt-3'>";
                                        echo "<input type='text' class='form-control' name='q" . $question['id'] . "' placeholder='Type your answer here' required>";
                                        echo "</div>";
                                    } else {
                                        // Fetch choices for multiple choice questions
                                        $choices_stmt = $conn->prepare("SELECT choice_text FROM quiz_choices WHERE question_id = ? ORDER BY id");
                                        $choices_stmt->bind_param("i", $question['id']);
                                        $choices_stmt->execute();
                                        $choices_result = $choices_stmt->get_result();

                                        if ($choices_result->num_rows > 0) {
                                            echo "<ul class='list-unstyled mt-3'>";
                                            $choice_letter = 'A';
                                            while ($choice = $choices_result->fetch_assoc()) {
                                                echo "<li class='mb-2'>";
                                                echo "<label class='form-check'>";
                                                echo "<input type='radio' class='form-check-input' name='q" . $question['id'] . "' value='" . $choice_letter . "' required> ";
                                                echo "<span class='form-check-label'>" . $choice_letter . ". " . htmlspecialchars($choice['choice_text']) . "</span>";
                                                echo "</label>";
                                                echo "</li>";
                                                $choice_letter++;
                                            }
                                            echo "</ul>";
                                        }
                                        $choices_stmt->close();
                                    }
                                    echo "</div>";
                                    $question_number++;
                                }
                                echo '<button type="submit" class="btn btn-info btn-lg mt-3"><i class="fas fa-paper-plane"></i> Submit Quiz</button>';
                            } else {
                                echo "<div class='alert alert-warning'><i class='fas fa-exclamation-triangle'></i> No questions available for this quiz.</div>";
                            }
                            $questions_stmt->close();
                            ?>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i> No quizzes available for this course yet.
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
