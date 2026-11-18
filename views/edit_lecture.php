<?php
session_start();
include __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../lib/allowed_upload.php';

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
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    $message = 'The upload exceeded the server limit. Maximum file size is 50 MB.';
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST)) {
    $title = trim($_POST['lecture_title'] ?? '');
    $content = $lecture['content']; // Keep existing content by default
    $old_file = $lecture['content'];
    $new_file_path = null;
    $upload_error = '';

    // Check if new file is uploaded
    if (isset($_FILES['lecture_file']) && $_FILES['lecture_file']['error'] !== UPLOAD_ERR_NO_FILE) {
        $upload_error = validateActivityUpload($_FILES['lecture_file']) ?? '';
    }
    if ($upload_error === '' && isset($_FILES['lecture_file']) && $_FILES['lecture_file']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../uploads/lectures/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $extension = strtolower(pathinfo($_FILES['lecture_file']['name'], PATHINFO_EXTENSION));
        $targetFile = $uploadDir . bin2hex(random_bytes(16)) . '.' . $extension;

        if (move_uploaded_file($_FILES['lecture_file']['tmp_name'], $targetFile)) {
            $new_file_path = $targetFile;
            $content = 'uploads/lectures/' . basename($targetFile);
        } else {
            $upload_error = "Failed to upload new file.";
        }
    } elseif ($upload_error === '') {
        // Check if text content is provided
        $text_content = trim($_POST['lecture_content'] ?? '');
        if (!empty($text_content)) {
            $content = $text_content;
        }
    }

    if ($upload_error !== '') {
        $message = $upload_error;
    } elseif ($title && $content) {
        $update_stmt = $conn->prepare("UPDATE lectures SET title = ?, content = ? WHERE id = ?");
        $update_stmt->bind_param("ssi", $title, $content, $lecture_id);

        if ($update_stmt->execute()) {
            if ($content !== $old_file && str_starts_with($old_file, 'uploads/lectures/')) {
                @unlink(__DIR__ . '/../' . $old_file);
            }
            header("Location: " . BASE_URL . "pages/teacher/course.php?id=" . $course_id . "&message=Lecture updated successfully");
            exit();
        } else {
            if ($new_file_path !== null) @unlink($new_file_path);
            $message = "Failed to update lecture: " . $update_stmt->error;
        }
    } else {
        if ($new_file_path !== null) @unlink($new_file_path);
        $message = "Title and content are required.";
    }
}

// Check if current content is a file
$is_file = false;
$file_name = '';
if (!empty($lecture['content'])) {
    if (preg_match('~^(?:uploads|Lectures)/~i', $lecture['content'])) {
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
    <title>Edit Lecture – <?= htmlspecialchars($lecture['course_name']) ?></title>
    <?php include __DIR__ . '/../pages/teacher/includes/sidebar.php'; ?>
    <style>
        .topbar-left h1 { font-size: 1.15rem; font-weight: 700; color: #14172B; margin: 0; }
        .topbar-left p  { font-size: 0.8rem; color: #6B7280; margin: 0.15rem 0 0; }
        .topbar { display: flex; align-items: center; justify-content: space-between; }

        .edit-wrap { max-width: 720px; }

        .current-file-box {
            display: flex; align-items: center; gap: 0.85rem;
            background: #F3F0FF; border: 1.5px solid #DDD6FE;
            border-radius: 10px; padding: 0.75rem 1rem;
            margin-bottom: 0.75rem;
        }
        .current-file-box i { color: #6A5AE0; font-size: 1.1rem; }
        .current-file-box span { font-size: 0.85rem; font-weight: 600; color: #14172B; flex: 1; word-break: break-all; }

        .hint { font-size: 0.75rem; color: #9CA3AF; margin-top: 0.3rem; }

        .btn-row { display: flex; gap: 0.65rem; margin-top: 1.25rem; flex-wrap: wrap; }
    </style>
</head>
<body>
<div class="main">
    <div class="topbar">
        <div class="topbar-left">
            <h1><i class="fas fa-edit" style="color:#6A5AE0"></i> Edit Lecture</h1>
            <p><?= htmlspecialchars($lecture['course_name']) ?></p>
        </div>
        <a href="<?= BASE_URL ?>pages/teacher/course.php?id=<?= $course_id ?>" class="btn-secondary btn-sm">
            <i class="fas fa-arrow-left"></i> Back to Course
        </a>
    </div>

    <div class="content">
        <?php if ($message): ?>
            <div class="flash error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <div class="panel edit-wrap">
            <div class="panel-header">
                <h3><i class="fas fa-file-alt"></i> Lecture Details</h3>
            </div>
            <div class="panel-body">
                <form method="POST" enctype="multipart/form-data">

                    <div class="form-group">
                        <label class="form-label">Lecture Title *</label>
                        <input type="text" name="lecture_title" class="form-control"
                            value="<?= htmlspecialchars($lecture['title']) ?>" required placeholder="Enter lecture title">
                    </div>

                    <?php if ($is_file): ?>
                        <div class="form-group">
                            <label class="form-label">Current File</label>
                            <div class="current-file-box">
                                <i class="fas fa-file-alt"></i>
                                <span><?= htmlspecialchars($file_name) ?></span>
                                <a href="<?= BASE_URL ?>views/view_lecture.php?id=<?= (int) $lecture_id ?>" target="_blank" class="btn-secondary btn-sm">
                                    <i class="fas fa-eye"></i> View
                                </a>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Replace File</label>
                            <input type="file" name="lecture_file" id="lecture_file" class="form-control" data-upload-rules
                                accept=".pdf,.doc,.docx,.ppt,.pptx,.jpg,.jpeg,.png,.gif,.webp,.bmp">
                            <small id="lecture_file-error" style="display:none;color:#b91c1c"></small>
                            <p class="hint">Leave empty to keep the current file. PDF, Word, PowerPoint, or image, up to 50 MB.</p>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Or Replace with Text Content</label>
                            <textarea name="lecture_content" class="form-control" rows="6"
                                placeholder="Type text content here to replace the file..."></textarea>
                            <p class="hint">Saving with text content will delete the current file.</p>
                        </div>

                    <?php else: ?>
                        <div class="form-group">
                            <label class="form-label">Text Content</label>
                            <textarea name="lecture_content" class="form-control" rows="8"
                                placeholder="Enter lecture content..."><?= htmlspecialchars($lecture['content']) ?></textarea>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Or Upload a File</label>
                            <input type="file" name="lecture_file" id="lecture_file" class="form-control" data-upload-rules
                                accept=".pdf,.doc,.docx,.ppt,.pptx,.jpg,.jpeg,.png,.gif,.webp,.bmp">
                            <small id="lecture_file-error" style="display:none;color:#b91c1c"></small>
                            <p class="hint">Uploading a PDF, Word, PowerPoint, or image (up to 50 MB) will replace the text above.</p>
                        </div>
                    <?php endif; ?>

                    <div class="btn-row">
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-save"></i> Update Lecture
                        </button>
                        <a href="<?= BASE_URL ?>pages/teacher/course.php?id=<?= $course_id ?>" class="btn-secondary">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                    </div>

                </form>
            </div>
        </div>
    </div>
</div>
    <script src="<?= BASE_URL ?>assets/js/file-upload-rules.js"></script>
</body>
</html>
