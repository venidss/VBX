<?php
session_start();
include __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/allowed_upload.php';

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
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    $message = 'Error: The upload exceeded the server limit. Maximum file size is 50 MB.';
}

// Handle adding a lecture
if (isset($_POST['add_lecture'])) {
    $title = trim($_POST['lecture_title'] ?? '');
    $content = '';
    $uploadError = '';
    $uploadedFilePath = null;

    if (isset($_FILES['lecture_file']) && $_FILES['lecture_file']['error'] !== UPLOAD_ERR_NO_FILE) {
        $uploadError = validateActivityUpload($_FILES['lecture_file']) ?? '';
        if ($uploadError === '') {
            $uploadDir = __DIR__ . '/../../uploads/lectures/';
            if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
                $uploadError = 'The upload folder is unavailable. Please try again later.';
            } else {
                $origName  = pathinfo($_FILES['lecture_file']['name'], PATHINFO_FILENAME);
                $extension = strtolower(pathinfo($_FILES['lecture_file']['name'], PATHINFO_EXTENSION));
                // Sanitize: keep alphanumeric, spaces, hyphens, underscores, dots
                $safeName  = preg_replace('/[^\w\s\-.]/', '', $origName);
                $safeName  = trim(preg_replace('/\s+/', '_', $safeName)) ?: 'lecture';
                // Avoid duplicate filenames
                $candidate = $uploadDir . $safeName . '.' . $extension;
                $counter   = 1;
                while (file_exists($candidate)) {
                    $candidate = $uploadDir . $safeName . '(' . $counter . ').' . $extension;
                    $counter++;
                }
                $targetFile = $candidate;
                if (move_uploaded_file($_FILES['lecture_file']['tmp_name'], $targetFile)) {
                    $content = 'uploads/lectures/' . basename($targetFile);
                    $uploadedFilePath = $targetFile;
                } else {
                    $uploadError = 'Failed to save the uploaded file. Please try again.';
                }
            }
        }
    } else {
        $content = trim($_POST['lecture_content'] ?? '');
    }

    if ($uploadError !== '') {
        $message = 'Error: ' . $uploadError;
    } elseif ($title && $content) {
        $stmt = $conn->prepare("INSERT INTO lectures (course_id, title, content) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $course_id, $title, $content);
        if ($stmt->execute()) {
            header("Location: " . BASE_URL . "pages/teacher/lectures.php?course_id=$course_id&message=Lecture added successfully");
            exit();
        } else {
            if ($uploadedFilePath !== null) {
                @unlink($uploadedFilePath);
            }
            $message = 'Error: Failed to save the lecture.';
        }
    } else {
        $message = "Error: Lecture title and content or file required.";
    }
}

// Get all lectures
$stmt = $conn->prepare("SELECT * FROM lectures WHERE course_id = ? ORDER BY id DESC");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$lectures = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Lectures – <?= htmlspecialchars($course['course_name'] ?? 'Course') ?></title>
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

        .lec-banner {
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

        .lec-banner h1 {
            font-size: 1.1rem;
            font-weight: 700;
            margin: 0
        }

        .lec-banner p {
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

        /* Lecture item */
        .lecture-item {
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

        .lecture-item:hover {
            border-color: #7B61FF;
            box-shadow: 0 4px 14px rgba(106, 90, 224, .12)
        }

        .lec-info h5 {
            font-size: .9rem;
            font-weight: 700;
            color: #14172B;
            margin: 0 0 .2rem
        }

        .lec-info small {
            font-size: .75rem;
            color: #9ca3af
        }

        .type-badge {
            display: inline-flex;
            align-items: center;
            gap: .3rem;
            font-size: .72rem;
            font-weight: 700;
            padding: .2rem .6rem;
            border-radius: 20px;
            margin-top: .3rem
        }

        .type-file {
            background: #EDE9FE;
            color: #6A5AE0
        }

        .type-text {
            background: #DCFCE7;
            color: #16a34a
        }

        .lec-actions {
            display: flex;
            gap: .5rem;
            flex-shrink: 0
        }
    </style>
</head>

<body>
    <div class="main">
        <div class="topbar">
            <div class="topbar-left">
                <h1>Lectures</h1>
                <p><?= htmlspecialchars($course['course_name'] ?? 'Course') ?></p>
            </div>
            <a href="<?= BASE_URL ?>pages/auth/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i>
                Logout</a>
        </div>
        <div class="content">

            <div class="lec-banner">
                <div>
                    <h1><i class="fas fa-book" style="margin-right:.4rem"></i>Lectures</h1>
                    <p><?= htmlspecialchars($course['course_name'] ?? '') ?></p>
                </div>
                <a href="<?= BASE_URL ?>pages/teacher/course.php?id=<?= $course_id ?>" class="back-link"><i
                        class="fas fa-arrow-left"></i> Back to Course</a>
            </div>

            <!-- Simulation Answer Keys Link for Teacher -->
            <div class="panel"
                style="margin-bottom: 1.25rem; background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 100%); color: white; border: 2px solid #6A5AE0; border-radius:14px; box-shadow:0 8px 24px rgba(106,90,224,0.15);">
                <div class="panel-body"
                    style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:1rem; padding:1.25rem 1.5rem;">
                    <div>
                        <h4
                            style="font-size:1.05rem; font-weight:700; margin:0 0 0.3rem; color:#a5b4fc; display:flex; align-items:center; gap:0.5rem;">
                            <i class="fas fa-key" style="color:#22c55e"></i> Simulation Solution & Answer Keys
                        </h4>
                        <p style="font-size:0.85rem; opacity:0.85; margin:0;">Access all VB.NET interactive simulation
                            problems with the right answer keys and working solution code.</p>
                    </div>
                    <a href="<?= BASE_URL ?>pages/teacher/simulation_answers.php" class="btn-primary"
                        style="background:#22c55e; color:white; border:none; text-decoration:none; padding:0.6rem 1.25rem; border-radius:8px; font-weight:700; display:inline-flex; align-items:center; gap:0.5rem; transition:transform 0.2s;">
                        <i class="fas fa-key"></i> View Simulation Answer Keys ➔
                    </a>
                </div>
            </div>

            <!-- Add lecture form -->
            <div id="add-lecture" class="panel" style="margin-bottom:1.25rem">
                <div class="panel-header">
                    <h3><i class="fas fa-plus"></i> Add New Lecture</h3>
                </div>
                <div class="panel-body">
                    <form method="POST" enctype="multipart/form-data">
                        <div class="form-group">
                            <label class="form-label">Lecture Title</label>
                            <input type="text" name="lecture_title" class="form-control"
                                placeholder="e.g. Introduction to VB.NET" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="lecture_file">Upload File <span style="color:#9ca3af;font-weight:400">(PDF,
                                    Word, PowerPoint, images; max 50 MB)</span></label>
                            <input type="file" id="lecture_file" name="lecture_file" class="form-control" data-upload-rules
                                accept=".pdf,.doc,.docx,.ppt,.pptx,.jpg,.jpeg,.png,.gif,.webp,.bmp">
                            <div id="lecture_file-error" class="flash error" role="alert" style="display:none"></div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Or Text Content</label>
                            <textarea name="lecture_content" class="form-control" rows="5"
                                placeholder="Enter lecture content as text…"></textarea>
                        </div>
                        <button type="submit" name="add_lecture" class="btn-primary"><i class="fas fa-save"></i> Add
                            Lecture</button>
                    </form>
                </div>
            </div>

            <!-- List -->
            <div class="panel">
                <div class="panel-header">
                    <h3><i class="fas fa-list"></i> All Lectures (<?= count($lectures) ?>)</h3>
                </div>
                <div class="panel-body">
                    <?php if (empty($lectures)): ?>
                        <div class="empty-state">
                            <i class="fas fa-book"></i>
                            <p>No lectures added yet. Use the form above to add one.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($lectures as $lecture):
                            $isFile = strpos($lecture['content'], 'uploads/') === 0;
                            ?>
                            <div class="lecture-item">
                                <div class="lec-info">
                                    <h5><?= htmlspecialchars($lecture['title']) ?></h5>
                                    <small>Added: <?= date('M d, Y', strtotime($lecture['created_at'])) ?></small><br>
                                    <?php if ($isFile): ?>
                                        <span class="type-badge type-file"><i class="fas fa-file"></i> File</span>
                                    <?php else: ?>
                                        <span class="type-badge type-text"><i class="fas fa-file-alt"></i> Text</span>
                                    <?php endif; ?>
                                </div>
                                <div class="lec-actions">
                                    <a href="<?= BASE_URL ?>views/view_lecture.php?id=<?= $lecture['id'] ?>"
                                        class="btn-secondary btn-sm" target="_blank"><i class="fas fa-eye"></i> View</a>
                                    <a href="<?= BASE_URL ?>views/edit_lecture.php?id=<?= $lecture['id'] ?>"
                                        class="btn-primary btn-sm"><i class="fas fa-edit"></i> Edit</a>
                                    <a href="<?= BASE_URL ?>handlers/delete_lecture.php?id=<?= $lecture['id'] ?>&course_id=<?= $course_id ?>"
                                        class="btn-danger btn-sm" onclick="return confirm('Delete this lecture?')"><i
                                            class="fas fa-trash"></i> Delete</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
    <script src="<?= BASE_URL ?>assets/js/file-upload-rules.js"></script>
</body>

</html>
