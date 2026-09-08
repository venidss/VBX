<?php
session_start();
include __DIR__ . '/../config/db.php';

// Check teacher logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: " . BASE_URL . "pages/auth/login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$lecture_id = $_GET['id'] ?? null;

if (!$lecture_id) {
    header("Location: " . BASE_URL . "pages/teacher/dashboard.php");
    exit();
}

// Fetch lecture and verify ownership
$stmt = $conn->prepare("
    SELECT l.*, c.teacher_id, c.id as course_id, c.course_name 
    FROM lectures l 
    JOIN courses c ON l.course_id = c.id 
    WHERE l.id = ?
");
$stmt->bind_param("i", $lecture_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: " . BASE_URL . "pages/teacher/dashboard.php");
    exit();
}

$lecture = $result->fetch_assoc();

// Verify teacher owns the course
if ($lecture['teacher_id'] != $teacher_id) {
    header("Location: " . BASE_URL . "pages/teacher/dashboard.php");
    exit();
}

$course_id = $lecture['course_id'];
$message = "";

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['lecture_title'] ?? '');
    $content = $lecture['content']; // Keep existing content by default
    $old_file = $lecture['content'];

    // Check if new file is uploaded
    if (isset($_FILES['lecture_file']) && $_FILES['lecture_file']['error'] == 0) {
        $uploadDir = 'uploads/lectures/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        $filename = basename($_FILES['lecture_file']['name']);
        $targetFile = $uploadDir . time() . "_" . $filename;

        if (move_uploaded_file($_FILES['lecture_file']['tmp_name'], $targetFile)) {
            // Delete old file if exists
            if (!empty($old_file) && file_exists($old_file)) {
                unlink($old_file);
            }
            $content = $targetFile;
        } else {
            $message = "Failed to upload new file.";
        }
    } else {
        // Check if text content is provided
        $text_content = trim($_POST['lecture_content'] ?? '');
        if (!empty($text_content)) {
            // Delete old file if exists and switching to text content
            if (!empty($old_file) && file_exists($old_file)) {
                unlink($old_file);
            }
            $content = $text_content;
        }
    }

    if ($title && $content) {
        $update_stmt = $conn->prepare("UPDATE lectures SET title = ?, content = ? WHERE id = ?");
        $update_stmt->bind_param("ssi", $title, $content, $lecture_id);

        if ($update_stmt->execute()) {
            header("Location: " . BASE_URL . "pages/teacher/course.php?id=" . $course_id . "&message=Lecture updated successfully");
            exit();
        } else {
            $message = "Failed to update lecture: " . $update_stmt->error;
        }
    } else {
        $message = "Title and content are required.";
    }
}

// Check if current content is a file
$is_file = false;
$file_name = '';
if (!empty($lecture['content'])) {
    if (strpos($lecture['content'], 'uploads/') === 0 && file_exists($lecture['content'])) {
        $is_file = true;
        $file_name = basename($lecture['content']);
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Lecture - <?= htmlspecialchars($lecture['course_name']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
            padding-top: 60px;
        }

        .navbar {
            background: #ffffff !important;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.08);
            border-bottom: 3px solid #1a73e8;
        }

        .navbar .navbar-brand {
            color: #1a73e8 !important;
            font-weight: 600;
        }

        .navbar .btn {
            border: 1px solid #1a73e8;
            color: #1a73e8;
            background: #ffffff;
        }

        .navbar .btn:hover {
            background: #1a73e8;
            color: #ffffff;
        }

        .edit-card {
            background: white;
            border-radius: 8px;
            padding: 2rem;
            box-shadow: 0 2px 4px rgba(0, 0, 0, .1);
        }

        .current-file {
            background: #e7f3ff;
            padding: 1rem;
            border-radius: 4px;
            margin-bottom: 1rem;
        }
    </style>
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-white fixed-top shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="<?= BASE_URL ?>pages/teacher/dashboard.php">
                <i class="fas fa-chalkboard-teacher"></i> Teacher Portal
            </a>
            <div class="ms-auto">
                <a href="<?= BASE_URL ?>pages/teacher/course.php?id=<?= $course_id ?>" class="btn btn-light me-2">
                    <i class="fas fa-arrow-left"></i> Back to Course
                </a>
                <a href="<?= BASE_URL ?>pages/auth/logout.php" class="btn btn-light">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <div class="edit-card">
            <h2 class="mb-4"><i class="fas fa-edit"></i> Edit Lecture</h2>
            <p class="text-muted">Course: <?= htmlspecialchars($lecture['course_name']) ?></p>

            <?php if ($message): ?>
                <div class="alert alert-warning">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <form method="post" enctype="multipart/form-data">
                <div class="mb-3">
                    <label class="form-label">Lecture Title</label>
                    <input type="text" name="lecture_title" class="form-control"
                        value="<?= htmlspecialchars($lecture['title']) ?>" required>
                </div>

                <?php if ($is_file): ?>
                    <div class="current-file">
                        <label class="form-label fw-bold">Current File:</label>
                        <div class="d-flex align-items-center gap-2">
                            <i class="fas fa-file text-primary"></i>
                            <span><?= htmlspecialchars($file_name) ?></span>
                            <a href="<?= htmlspecialchars($lecture['content']) ?>" target="_blank"
                                class="btn btn-sm btn-outline-primary ms-auto">
                                <i class="fas fa-eye"></i> View
                            </a>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Upload New File (leave empty to keep current file)</label>
                        <input type="file" name="lecture_file" class="form-control"
                            accept=".pdf,.doc,.docx,.ppt,.pptx,.jpg,.jpeg,.png,.mp4,.avi">
                        <small class="text-muted">Uploading a new file will replace the current one.</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Or Replace with Text Content</label>
                        <textarea name="lecture_content" class="form-control" rows="6"
                            placeholder="Enter text content to replace the file..."></textarea>
                        <small class="text-muted">Adding text content will delete the current file.</small>
                    </div>
                <?php else: ?>
                    <div class="mb-3">
                        <label class="form-label">Lecture Content</label>
                        <textarea name="lecture_content" class="form-control"
                            rows="8"><?= htmlspecialchars($lecture['content']) ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Or Upload a File</label>
                        <input type="file" name="lecture_file" class="form-control"
                            accept=".pdf,.doc,.docx,.ppt,.pptx,.jpg,.jpeg,.png,.mp4,.avi">
                        <small class="text-muted">Uploading a file will replace the text content.</small>
                    </div>
                <?php endif; ?>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Lecture
                    </button>
                    <a href="<?= BASE_URL ?>pages/teacher/course.php?id=<?= $course_id ?>" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>