<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['user_id'];
$course_id = $_GET['id'] ?? null;

if (!$course_id) {
    echo "No course specified.";
    exit();
}

// Check enrollment
$stmt = $conn->prepare("SELECT * FROM enrollments WHERE student_id = ? AND course_id = ?");
$stmt->bind_param("ii", $student_id, $course_id);
$stmt->execute();
$enrollment = $stmt->get_result();

if ($enrollment->num_rows === 0) {
    echo "You are not enrolled in this course.";
    exit();
}

// Fetch course name
$course_stmt = $conn->prepare("SELECT course_name FROM courses WHERE id = ?");
$course_stmt->bind_param("i", $course_id);
$course_stmt->execute();
$course_result = $course_stmt->get_result();
$course = $course_result->fetch_assoc();

// Fetch content safely using prepared statements
$lectures_stmt = $conn->prepare("SELECT * FROM lectures WHERE course_id = ?");
$lectures_stmt->bind_param("i", $course_id);
$lectures_stmt->execute();
$lectures = $lectures_stmt->get_result();

$activities_stmt = $conn->prepare("
    SELECT a.*, COALESCE(s.status, 'not_submitted') as submission_status, s.grade 
    FROM activities a 
    LEFT JOIN activity_submissions s ON a.id = s.activity_id AND s.student_id = ? 
    WHERE a.course_id = ?
");
$activities_stmt->bind_param("ii", $student_id, $course_id);
$activities_stmt->execute();
$activities = $activities_stmt->get_result();

$quizzes_stmt = $conn->prepare("SELECT * FROM quizzes WHERE course_id = ?");
$quizzes_stmt->bind_param("i", $course_id);
$quizzes_stmt->execute();
$quizzes = $quizzes_stmt->get_result();

// Get any success message
$message = $_GET['message'] ?? '';
?>

<!DOCTYPE html>
<html>
<head>    <title>VISBAEXP - <?= htmlspecialchars($course['course_name']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
            padding-top: 60px;
        }
        .navbar {
            box-shadow: 0 2px 4px rgba(0,0,0,.1);
        }
        .course-header {
            background: white;
            padding: 2rem;
            margin-bottom: 2rem;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,.1);
        }
        .activity-item {
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
        }
        .activity-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,.1);
        }
        .activity-status {
            font-size: 0.9rem;
            padding: 0.25rem 0.75rem;
            border-radius: 1rem;
        }
        .status-not-submitted {
            background-color: #f8d7da;
            color: #842029;
        }
        .status-submitted {
            background-color: #cff4fc;
            color: #055160;
        }
        .status-graded {
            background-color: #d1e7dd;
            color: #0f5132;
        }
        .section {
            background: white;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 4px rgba(0,0,0,.1);
        }
        .section-header {
            padding: 1rem;
            border-bottom: 1px solid #dee2e6;
            background: #f8f9fa;
        }
        .section-content {
            padding: 1.5rem;
        }
        .quiz-item {
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            transition: transform 0.2s;
        }
        .quiz-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,.1);
        }
        /* Remove nav-tabs related CSS */
        .btn-quiz {
            background: #007bff;
            color: white;
            padding: 0.5rem 1.5rem;
            border-radius: 4px;
            border: none;
            transition: background 0.2s;
        }
        .btn-quiz:hover {
            background: #0056b3;
        }
        .quiz-score {
            background: #e9ecef;
            padding: 1rem;
            border-radius: 4px;
            margin-top: 1rem;
        }
        .question-card {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary fixed-top">
        <div class="container">            <a class="navbar-brand" href="student_dashboard.php">
                <i class="fas fa-graduation-cap"></i> VISBAEXP Student Portal
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="student_dashboard.php">
                            <i class="fas fa-home"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <?php if (!empty($message)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="course-header">
            <h1><?= htmlspecialchars($course['course_name']) ?></h1>
        </div>

        <!-- Activities Section -->
        <div class="section mb-4">
            <div class="section-header">
                <h3><i class="fas fa-tasks"></i> Activities</h3>
            </div>
            <div class="section-content">
                <?php if ($activities->num_rows > 0): ?>
                    <?php while ($activity = $activities->fetch_assoc()): ?>
                        <div class="activity-item">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>                                    <h4><?php echo htmlspecialchars($activity['title']); ?></h4>
                                    <p class="text-muted mb-2"><?php echo htmlspecialchars($activity['instructions'] ?? ''); ?></p>
                                    
                                    <?php
                                    $statusClass = '';
                                    $statusText = '';
                                    switch($activity['submission_status']) {
                                        case 'graded':
                                            $statusClass = 'status-graded';
                                            $statusText = "Graded: " . $activity['grade'] . "%";
                                            break;
                                        case 'submitted':
                                            $statusClass = 'status-submitted';
                                            $statusText = "Submitted - Pending Grade";
                                            break;
                                        default:
                                            $statusClass = 'status-not-submitted';
                                            $statusText = "Not Submitted";
                                    }
                                    ?>
                                    <span class="activity-status <?php echo $statusClass; ?>"><?php echo $statusText; ?></span>
                                </div>
                                <div>
                                    <a href="submit_activity.php?activity_id=<?php echo $activity['id']; ?>" class="btn btn-primary">
                                        <?php echo $activity['submission_status'] === 'not_submitted' ? 'Submit Activity' : 'View/Update Submission'; ?>
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="text-muted">No activities available for this course yet.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Other sections -->
        <div class="content">
        <a href="student_dashboard.php" class="back-link">← Back to Dashboard</a>

        <div class="section">
                <div class="section-header">
                    <div class="section-icon">📚</div>
                    <h3>Lectures</h3>
                </div>
                <div class="section-content">
                <?php if ($lectures->num_rows > 0): ?>
                    <?php while ($lecture = $lectures->fetch_assoc()): ?>
                        <div class="quiz-item">
                            <div class="quiz-title"><?= htmlspecialchars($lecture['title']) ?></div>
                            <?php if (file_exists($lecture['content'])): ?>
                                <a href="<?= htmlspecialchars($lecture['content']) ?>" target="_blank" class="back-link">View Lecture File</a>
                            <?php else: ?>
                                <p><?= nl2br(htmlspecialchars($lecture['content'])) ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endwhile; ?>
            <?php else: ?>
                <p>No lectures uploaded yet.</p>
            <?php endif; ?>
        </div>        <div class="section">
                <div class="section-header">
                    <div class="section-icon">📝</div>
                    <h3>Activities</h3>
                </div>
                <div class="section-content">
                    <?php if ($activities->num_rows > 0): ?>
                        <?php while ($activity = $activities->fetch_assoc()): ?>
                            <div class="activity-item">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h4 class="quiz-title"><?= htmlspecialchars($activity['title']) ?></h4>
                                        <p class="text-muted mb-3"><?= nl2br(htmlspecialchars($activity['instructions'])) ?></p>
                                        <?php
                                        $statusClass = '';
                                        $statusText = '';
                                        switch($activity['submission_status']) {
                                            case 'graded':
                                                $statusClass = 'status-graded';
                                                $statusText = "Graded: " . $activity['grade'] . "%";
                                                break;
                                            case 'submitted':
                                                $statusClass = 'status-submitted';
                                                $statusText = "Submitted - Pending Grade";
                                                break;
                                            default:
                                                $statusClass = 'status-not-submitted';
                                                $statusText = "Not Submitted";
                                        }
                                        ?>
                                        <span class="activity-status <?php echo $statusClass; ?>"><?php echo $statusText; ?></span>
                                    </div>
                                    <div>
                                        <a href="submit_activity.php?activity_id=<?php echo $activity['id']; ?>" class="btn btn-primary">
                                            <?php echo $activity['submission_status'] === 'not_submitted' ? 'Submit Activity' : 'View/Update Submission'; ?>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="text-muted">No activities available for this course yet.</p>
                    <?php endif; ?>
                </div>
            </div>

        <div class="section">
                <div class="section-header">
                    <div class="section-icon">📊</div>
                    <h3>Quizzes</h3>
                </div>
                <div class="section-content">
                    <?php if ($quizzes->num_rows > 0): ?>
                        <?php while ($quiz = $quizzes->fetch_assoc()): ?>
                            <?php
                            // Check if student has already attempted this quiz
                            $attempt_stmt = $conn->prepare("SELECT score, total_questions FROM quiz_attempts WHERE student_id = ? AND quiz_id = ?");
                            $attempt_stmt->bind_param("ii", $student_id, $quiz['id']);
                            $attempt_stmt->execute();
                            $attempt = $attempt_stmt->get_result()->fetch_assoc();
                
                if ($attempt): ?>
                    <div style="margin-bottom: 20px;">
                        <strong><?= htmlspecialchars($quiz['title']) ?></strong>
                        <p>Score: <?= $attempt['score'] ?>/<?= $attempt['total_questions'] ?></p>
                    </div>
                <?php else: ?>
                    <form method="POST" action="submit_quiz.php">
                        <input type="hidden" name="quiz_id" value="<?= $quiz['id'] ?>">
                        <strong><?= htmlspecialchars($quiz['title']) ?></strong><br>
                        <?php            // Fetch questions for this quiz
                $questions_stmt = $conn->prepare("SELECT * FROM quiz_questions WHERE quiz_id = ?");
                if ($questions_stmt) {
                    $questions_stmt->bind_param("i", $quiz['id']);
                    $questions_stmt->execute();
                    $questions_result = $questions_stmt->get_result();

                    if ($questions_result && $questions_result->num_rows > 0) {
                        $question_number = 1;
                        while ($question = $questions_result->fetch_assoc()) {
                            echo "<div class='question-card'>";
                            echo "<strong>Question " . $question_number . ":</strong> " . htmlspecialchars($question['question_text']) . "<br>";

                            // Fetch choices for this question
                            $choices_stmt = $conn->prepare("SELECT choice_text FROM quiz_choices WHERE question_id = ? ORDER BY id");
                            if ($choices_stmt) {
                                $choices_stmt->bind_param("i", $question['id']);
                                $choices_stmt->execute();
                                $choices_result = $choices_stmt->get_result();

                                if ($choices_result && $choices_result->num_rows > 0) {
                                    echo "<ul class='list-unstyled mt-2'>";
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
                        echo '<button type="submit" class="btn btn-primary mt-3">Submit Quiz</button>';
                    } else {
                        echo "<p>No questions available for this quiz.</p>";
                    }
                    $questions_stmt->close();
                } else {
                    echo "<p>Error loading quiz questions.</p>";
                }
                ?>
                </form>
                <hr>
            <?php endif; ?>
            <?php endwhile; ?>        <?php else: ?>            <p>No quizzes uploaded yet.</p>        <?php endif; ?>    </div>
</div>

        <!-- VB.NET Simulation Section -->
        <div class="section">
            <div class="section-header">
                <div class="section-icon">💻</div>
                <h3>VB.NET Simulation</h3>
            </div>
            <div class="section-content">
                <p>Practice VB.NET programming in our interactive simulation environment.</p>
                <a href="vbnet_simulation.php?course_id=<?php echo htmlspecialchars($course_id); ?>" class="btn btn-primary">
                    <i class="fas fa-code"></i> Open VB.NET Simulator
                </a>
            </div>
        </div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
