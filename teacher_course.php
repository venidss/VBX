<?php
session_start();
include 'db.php';

// Check teacher logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$course_id = $_GET['id'] ?? null;
if (!$course_id) {
    echo "No course specified.";
    exit();
}

// Verify teacher owns the course
$stmt = $conn->prepare("SELECT * FROM courses WHERE id = ? AND teacher_id = ?");
if (!$stmt) {
    die("Prepare failed (verify course): (" . $conn->errno . ") " . $conn->error);
}
$stmt->bind_param("ii", $course_id, $teacher_id);
$stmt->execute();
$course = $stmt->get_result()->fetch_assoc();
if (!$course) {
    echo "Course not found or you do not have access.";
    exit();
}

// Get message from URL parameter
$message = $_GET['message'] ?? "";

// Handle adding a lecture
if (isset($_POST['add_lecture'])) {
    $title = trim($_POST['lecture_title'] ?? '');
    $content = '';

    // Handle file upload if exists
    if (isset($_FILES['lecture_file']) && $_FILES['lecture_file']['error'] == 0) {
        $uploadDir = 'uploads/lectures/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        $filename = basename($_FILES['lecture_file']['name']);
        $targetFile = $uploadDir . time() . "_" . $filename;

        if (move_uploaded_file($_FILES['lecture_file']['tmp_name'], $targetFile)) {
            $content = $targetFile; // store path to file
        } else {
            $message = "Failed to upload lecture file.";
        }
    } else {
        // If no file, accept text content
        $content = trim($_POST['lecture_content'] ?? '');
    }

    if ($title && $content) {
        $stmt = $conn->prepare("INSERT INTO lectures (course_id, title, content) VALUES (?, ?, ?)");
        if (!$stmt) {
            die("Prepare failed (insert lecture): (" . $conn->errno . ") " . $conn->error);
        }
        $stmt->bind_param("iss", $course_id, $title, $content);
        if ($stmt->execute()) {
            $message = "Lecture added successfully.";
        } else {
            $message = "Failed to add lecture: " . $stmt->error;
        }
    } else {
        $message = "Lecture title and content or file required.";
    }
}

// Handle adding an activity
if (isset($_POST['add_activity'])) {
    $title = trim($_POST['activity_title'] ?? '');
    $instructions = trim($_POST['activity_instructions'] ?? '');

    if ($title && $instructions) {
        $stmt = $conn->prepare("INSERT INTO activities (course_id, title, instructions) VALUES (?, ?, ?)");
        if (!$stmt) {
            die("Prepare failed (insert activity): (" . $conn->errno . ") " . $conn->error);
        }
        $stmt->bind_param("iss", $course_id, $title, $instructions);
        if ($stmt->execute()) {
            $message = "Activity added successfully.";
        } else {
            $message = "Failed to add activity: " . $stmt->error;
        }
    } else {
        $message = "Activity title and instructions required.";
    }
}

// Handle adding a quiz
if (isset($_POST['add_quiz'])) {
    $title = trim($_POST['quiz_title'] ?? '');
    $questions = trim($_POST['quiz_questions'] ?? '');

    if ($title && $questions) {
        $stmt = $conn->prepare("INSERT INTO quizzes (course_id, title, questions) VALUES (?, ?, ?)");
        if (!$stmt) {
            die("Prepare failed (insert quiz): (" . $conn->errno . ") " . $conn->error);
        }
        $stmt->bind_param("iss", $course_id, $title, $questions);
        if ($stmt->execute()) {
            $message = "Quiz added successfully.";
        } else {
            $message = "Failed to add quiz: " . $stmt->error;
        }
    } else {
        $message = "Quiz title and questions required.";
    }
}

// Fetch existing content
$lectures_stmt = $conn->prepare("SELECT * FROM lectures WHERE course_id = ?");
if (!$lectures_stmt) {
    die("Prepare failed (fetch lectures): (" . $conn->errno . ") " . $conn->error);
}
$lectures_stmt->bind_param("i", $course_id);
$lectures_stmt->execute();
$lectures = $lectures_stmt->get_result();

// Fetch activities with submission counts
$activities_stmt = $conn->prepare("
    SELECT a.*, 
           COUNT(DISTINCT s.student_id) as submission_count,
           COUNT(DISTINCT e.student_id) as total_students
    FROM activities a
    LEFT JOIN activity_submissions s ON a.id = s.activity_id
    LEFT JOIN enrollments e ON e.course_id = a.course_id
    WHERE a.course_id = ?
    GROUP BY a.id
");
if (!$activities_stmt) {
    die("Prepare failed (fetch activities): (" . $conn->errno . ") " . $conn->error);
}
$activities_stmt->bind_param("i", $course_id);
$activities_stmt->execute();
$activities = $activities_stmt->get_result();

$quizzes_stmt = $conn->prepare("SELECT * FROM quizzes WHERE course_id = ?");
if (!$quizzes_stmt) {
    die("Prepare failed (fetch quizzes): (" . $conn->errno . ") " . $conn->error);
}
$quizzes_stmt->bind_param("i", $course_id);
$quizzes_stmt->execute();
$quizzes = $quizzes_stmt->get_result();    // Fetch enrolled students
$enrolled_students_stmt = $conn->prepare("
    SELECT u.id, u.fullname, u.student_number 
    FROM users u 
    INNER JOIN enrollments e ON u.id = e.student_id 
    WHERE e.course_id = ? 
    ORDER BY u.fullname
");
if (!$enrolled_students_stmt) {
    die("Prepare failed (fetch enrolled students): (" . $conn->errno . ") " . $conn->error);
}
$enrolled_students_stmt->bind_param("i", $course_id);
$enrolled_students_stmt->execute();
$enrolled_students = $enrolled_students_stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Course: <?= htmlspecialchars($course['course_name']) ?></title>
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
        .section-card {
            background: white;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 4px rgba(0,0,0,.1);
        }
        .content-item {
            background: white;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
            border-left: 4px solid #0d6efd;
            transition: transform 0.2s;
        }
        .content-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,.1);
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
        .table-responsive {
            background: white;
            border-radius: 8px;
            padding: 1rem;
            box-shadow: 0 2px 4px rgba(0,0,0,.1);
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary fixed-top">
        <div class="container">
            <a class="navbar-brand" href="teacher_dashboard.php">
                <i class="fas fa-chalkboard-teacher"></i> Teacher Portal
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="teacher_dashboard.php">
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
    <div class="section-card">
            <h2 class="mb-4"><?= htmlspecialchars($course['course_name']) ?></h2>
            <?php if ($message): ?>                <div class="alert alert-success alert-dismissible fade show" role="alert" 
                     style="animation: fadeInOut 0.5s ease-in-out;">
                    <i class="fas fa-check-circle me-2"></i>
                    <?= htmlspecialchars($message) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <script>
                    // Auto-dismiss the alert after 5 seconds with a fade out animation
                    const alert = document.querySelector('.alert');
                    setTimeout(() => {
                        if (alert) {
                            alert.style.transition = 'opacity 0.5s ease-in-out';
                            alert.style.opacity = '0';
                            setTimeout(() => {
                                const bsAlert = new bootstrap.Alert(alert);
                                bsAlert.close();
                            }, 500);
                        }
                    }, 5000);

                    // CSS animation for initial fade in and slide down
                    document.head.insertAdjacentHTML('beforeend', `
                        <style>
                            @keyframes fadeInOut {
                                0% {
                                    opacity: 0;
                                    transform: translateY(-10px);
                                }
                                100% {
                                    opacity: 1;
                                    transform: translateY(0);
                                }
                            }
                        </style>
                    `);
                </script>
            <?php endif; ?>
        </div>

        <!-- Lectures Section -->
        <div class="section-card">
            <h3 class="mb-4"><i class="fas fa-book"></i> Lectures</h3>
            <?php if ($lectures->num_rows > 0): ?>
                <?php while ($lec = $lectures->fetch_assoc()): ?>
                    <div class="content-item">
                        <div class="d-flex justify-content-between align-items-start">
                            <div class="flex-grow-1">
                                <h5><?= htmlspecialchars($lec['title']) ?></h5>
                                <?php 
                                $is_file = false;
                                if (!empty($lec['content']) && file_exists($lec['content'])) {
                                    $is_file = true;
                                }
                                
                                if ($is_file): ?>
                                    <a href="<?= htmlspecialchars($lec['content']) ?>" class="btn btn-sm btn-primary" target="_blank">
                                        <i class="fas fa-file-alt"></i> View Lecture File
                                    </a>
                                <?php else: ?>
                                    <p class="mb-0 text-muted"><?= nl2br(htmlspecialchars(substr($lec['content'], 0, 150))) ?><?= strlen($lec['content']) > 150 ? '...' : '' ?></p>
                                <?php endif; ?>
                            </div>
                            <div class="d-flex gap-2 ms-3">
                                <a href="view_lecture.php?id=<?= $lec['id'] ?>" class="btn btn-sm btn-info" target="_blank">
                                    <i class="fas fa-eye"></i> View
                                </a>
                                <a href="edit_lecture.php?id=<?= $lec['id'] ?>" class="btn btn-sm btn-warning">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <a href="delete_lecture.php?id=<?= $lec['id'] ?>" 
                                   class="btn btn-sm btn-danger"
                                   onclick="return confirm('Are you sure you want to delete this lecture? This action cannot be undone.')">
                                    <i class="fas fa-trash"></i> Delete
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p class="text-muted">No lectures added yet.</p>
            <?php endif; ?>

            <form method="post" enctype="multipart/form-data" class="mt-4">
                <h5>Add New Lecture</h5>
                <div class="mb-3">
                    <label class="form-label">Title</label>
                    <input type="text" name="lecture_title" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Upload Lecture File (optional)</label>
                    <input type="file" name="lecture_file" class="form-control" accept=".pdf,.doc,.docx,.ppt,.pptx,.mp4,.avi">
                </div>
                <div class="mb-3">
                    <label class="form-label">Or Write Lecture Content</label>
                    <textarea name="lecture_content" class="form-control" rows="4"></textarea>
                </div>
                <button type="submit" name="add_lecture" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Add Lecture
                </button>
            </form>
        </div>

        <!-- Activities Section -->
        <div class="section-card">
            <h3 class="mb-4"><i class="fas fa-clipboard-list"></i> Activities</h3>            <?php if ($activities->num_rows > 0): ?>
                <?php while ($act = $activities->fetch_assoc()): ?>
                    <div class="content-item">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <h5><?= htmlspecialchars($act['title']) ?></h5>
                                <p><?= nl2br(htmlspecialchars($act['instructions'])) ?></p>
                                <div class="badge bg-info">
                                    Submissions: <?= $act['submission_count'] ?>/<?= $act['total_students'] ?>
                                </div>
                            </div>
                            <button class="btn btn-primary" type="button" 
                                    data-bs-toggle="collapse" 
                                    data-bs-target="#submissions-<?= $act['id'] ?>" 
                                    aria-expanded="false">
                                View Submissions
                            </button>
                        </div>
                        
                        <div class="collapse mt-3" id="submissions-<?= $act['id'] ?>">
                            <div class="card card-body">
                                <h6>Student Submissions</h6>
                                <?php
                                // Fetch submissions for this activity
                                $submissions_stmt = $conn->prepare("
                                    SELECT s.*, u.fullname, u.student_number 
                                    FROM activity_submissions s
                                    JOIN users u ON s.student_id = u.id
                                    WHERE s.activity_id = ?
                                    ORDER BY s.submission_date DESC
                                ");
                                $submissions_stmt->bind_param("i", $act['id']);
                                $submissions_stmt->execute();
                                $submissions = $submissions_stmt->get_result();
                                ?>
                                
                                <?php if ($submissions->num_rows > 0): ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Student</th>
                                                    <th>Submission Date</th>
                                                    <th>Status</th>
                                                    <th>Action</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php while ($sub = $submissions->fetch_assoc()): ?>
                                                    <tr>
                                                        <td>
                                                            <?= htmlspecialchars($sub['fullname']) ?>
                                                            <br>
                                                            <small class="text-muted"><?= htmlspecialchars($sub['student_number']) ?></small>
                                                        </td>
                                                        <td><?= date('M j, Y g:i A', strtotime($sub['submission_date'])) ?></td>
                                                        <td>
                                                            <?php if ($sub['grade']): ?>
                                                                <span class="badge bg-success">Graded: <?= $sub['grade'] ?>%</span>
                                                            <?php else: ?>
                                                                <span class="badge bg-warning text-dark">Pending</span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <a href="grade_activity.php?submission_id=<?= $sub['id'] ?>" 
                                                               class="btn btn-sm btn-primary">
                                                                <?= $sub['grade'] ? 'Update Grade' : 'Grade' ?>
                                                            </a>
                                                        </td>
                                                    </tr>
                                                <?php endwhile; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <p class="text-muted">No submissions yet.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p class="text-muted">No activities added yet.</p>
            <?php endif; ?>

            <form method="post" class="mt-4">
                <h5>Add New Activity</h5>
                <div class="mb-3">
                    <label class="form-label">Title</label>
                    <input type="text" name="activity_title" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Instructions</label>
                    <textarea name="activity_instructions" class="form-control" rows="4" required></textarea>
                </div>
                <button type="submit" name="add_activity" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Add Activity
                </button>
            </form>
        </div>

        <!-- Quizzes Section -->
        <div class="section-card">
            <h3 class="mb-4"><i class="fas fa-question-circle"></i> Quizzes</h3>
            <?php if ($quizzes->num_rows > 0): ?>
                <?php while ($quiz = $quizzes->fetch_assoc()): ?>
                    <div class="content-item">
                        <h5><?= htmlspecialchars($quiz['title']) ?></h5>
                        <a href="view_quiz.php?id=<?= $quiz['id'] ?>" class="btn btn-sm btn-primary" target="_blank">
                            <i class="fas fa-edit"></i> Edit Quiz
                        </a>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p class="text-muted">No quizzes added yet.</p>
            <?php endif; ?>            <form method="post" action="save_quiz.php?course_id=<?= $course_id ?>" id="quizForm" class="mt-4">
                <h5>Add New Quiz</h5>
                <div class="mb-3">
                    <label class="form-label">Quiz Title</label>
                    <input type="text" name="quiz_title" class="form-control" required>
                </div>
                
                <div id="questions-container">
                    <div class="quiz-block">
                        <div class="mb-3">
                            <label class="form-label">Question 1</label>
                            <input type="text" name="questions[0][text]" class="form-control" required>
                        </div>
                        
                        <div class="choices">
                            <label class="form-label">Choices (check the correct answer):</label>
                            <div class="choice-input">
                                <input type="checkbox" name="questions[0][correct][]" value="1">
                                <input type="text" name="questions[0][choices][]" placeholder="Choice 1" class="form-control" required>
                            </div>
                            <div class="choice-input">
                                <input type="checkbox" name="questions[0][correct][]" value="2">
                                <input type="text" name="questions[0][choices][]" placeholder="Choice 2" class="form-control" required>
                            </div>
                            <div class="choice-input">
                                <input type="checkbox" name="questions[0][correct][]" value="3">
                                <input type="text" name="questions[0][choices][]" placeholder="Choice 3" class="form-control" required>
                            </div>
                            <div class="choice-input">
                                <input type="checkbox" name="questions[0][correct][]" value="4">
                                <input type="text" name="questions[0][choices][]" placeholder="Choice 4" class="form-control" required>
                            </div>
                        </div>
                    </div>
                </div>
                
                <button type="button" onclick="addQuestion()" class="btn btn-success" style="margin-top: 10px;">
                    <i class="fas fa-plus"></i> Add Another Question
                </button>
                <button type="submit" name="add_quiz" class="btn btn-primary" style="margin-top: 10px;">
                    <i class="fas fa-save"></i> Save Quiz
                </button>
            </form>
            
            <script>
                let questionCount = 1;
                
                function addQuestion() {
                    questionCount++;
                    const container = document.getElementById('questions-container');
                    
                    const quizBlock = document.createElement('div');
                    quizBlock.className = 'quiz-block';
                    
                    quizBlock.innerHTML = `
                        <div class="mb-3">
                            <label class="form-label">Question ${questionCount}</label>
                            <input type="text" name="questions[${questionCount-1}][text]" class="form-control" required>
                        </div>
                        
                        <div class="choices">
                            <label class="form-label">Choices (check the correct answer):</label>
                            <div class="choice-input">
                                <input type="checkbox" name="questions[${questionCount-1}][correct][]" value="1">
                                <input type="text" name="questions[${questionCount-1}][choices][]" placeholder="Choice 1" class="form-control" required>
                            </div>
                            <div class="choice-input">
                                <input type="checkbox" name="questions[${questionCount-1}][correct][]" value="2">
                                <input type="text" name="questions[${questionCount-1}][choices][]" placeholder="Choice 2" class="form-control" required>
                            </div>
                            <div class="choice-input">
                                <input type="checkbox" name="questions[${questionCount-1}][correct][]" value="3">
                                <input type="text" name="questions[${questionCount-1}][choices][]" placeholder="Choice 3" class="form-control" required>
                            </div>
                            <div class="choice-input">
                                <input type="checkbox" name="questions[${questionCount-1}][correct][]" value="4">
                                <input type="text" name="questions[${questionCount-1}][choices][]" placeholder="Choice 4" class="form-control" required>
                            </div>
                        </div>
                    `;
                    
                    container.appendChild(quizBlock);
                }
            </script>
        </div>

        <!-- Quiz Submissions Section -->
        <div class="section-card">
            <h3 class="mb-4"><i class="fas fa-chart-bar"></i> Quiz Submissions</h3>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>Quiz Title</th>
                            <th>Student Name</th>
                            <th class="text-center">Score</th>
                            <th class="text-center">Submission Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Check for submissions
                        $submissions_query = $conn->prepare("
                            SELECT 
                                q.title as quiz_title,
                                u.fullname as student_name,
                                qa.score,
                                qa.total_questions,
                                qa.submission_date
                            FROM quiz_attempts qa
                            INNER JOIN quizzes q ON qa.quiz_id = q.id
                            INNER JOIN users u ON qa.student_id = u.id
                            WHERE q.course_id = ?
                            ORDER BY q.title, qa.submission_date DESC
                        ");
                        
                        if (!$submissions_query) {
                            echo "<p style='color: red;'>Error preparing query: " . $conn->error . "</p>";
                        } else {
                            $submissions_query->bind_param("i", $course_id);
                            $submissions_query->execute();
                            $submissions = $submissions_query->get_result();
                            
                            if ($submissions && $submissions->num_rows > 0):
                                while ($row = $submissions->fetch_assoc()): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($row['quiz_title']) ?></td>
                                        <td><?= htmlspecialchars($row['student_name']) ?></td>
                                        <td class="text-center">
                                            <?= $row['score'] ?>/<?= $row['total_questions'] ?>
                                            (<?= round(($row['score'] / $row['total_questions']) * 100) ?>%)
                                        </td>
                                        <td class="text-center">
                                            <?= date('M d, Y h:i A', strtotime($row['submission_date'])) ?>
                                        </td>
                                    </tr>
                                <?php endwhile;
                            else: ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted">No quiz submissions yet.</td>
                                </tr>
                            <?php endif;
                            
                            $submissions_query->close();
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Enrolled Students Section -->
        <div class="section-card">
            <h3 class="mb-4"><i class="fas fa-users"></i> Enrolled Students</h3>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>Student Name</th>
                            <th>Student Number</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($enrolled_students && $enrolled_students->num_rows > 0): ?>
                            <?php while ($student = $enrolled_students->fetch_assoc()): ?>
                                <tr>
                                    <td><?= htmlspecialchars($student['fullname']) ?></td>
                                    <td><?= htmlspecialchars($student['student_number']) ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="2" class="text-center text-muted">No students enrolled in this course yet.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
