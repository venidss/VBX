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

// Fetch lectures
$lectures_stmt = $conn->prepare("SELECT * FROM lectures WHERE course_id = ? ORDER BY id ASC");
$lectures_stmt->bind_param("i", $course_id);
$lectures_stmt->execute();
$lectures = $lectures_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lectures - <?= htmlspecialchars($course['course_name']) ?></title>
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
        .page-header {
            background: white;
            padding: 2rem;
            margin-bottom: 2rem;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,.1);
        }
        .lecture-card {
            background: white;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 4px rgba(0,0,0,.1);
            transition: transform 0.2s;
        }
        .lecture-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,.15);
        }
        .lecture-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 1rem;
        }
        .lecture-content {
            color: #6c757d;
            margin-bottom: 1rem;
        }
        .file-badge {
            background: #e7f3ff;
            color: #0066cc;
            padding: 0.5rem 1rem;
            border-radius: 4px;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        .pdf-viewer, .image-viewer {
            margin-top: 1rem;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 8px;
        }
        .image-viewer img {
            max-width: 100%;
            height: auto;
            display: block;
            margin: 0 auto;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary fixed-top">
        <div class="container">
            <a class="navbar-brand" href="student_dashboard.php">
                <i class="fas fa-graduation-cap"></i> VISBAEXP Student Portal
            </a>
            <div class="ms-auto">
                <a href="student_course_view.php?id=<?= $course_id ?>" class="btn btn-light me-2">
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
            <h1><i class="fas fa-file-alt"></i> Lectures</h1>
            <p class="text-muted mb-0"><?= htmlspecialchars($course['course_name']) ?></p>
        </div>

        <?php if ($lectures->num_rows > 0): ?>
            <?php while ($lecture = $lectures->fetch_assoc()): ?>
                <div class="lecture-card">
                    <div class="lecture-title">
                        <i class="fas fa-book-reader text-primary"></i>
                        <?= htmlspecialchars($lecture['title']) ?>
                    </div>
                    
                    <?php 
                    // Check if content is a file path
                    $is_file = false;
                    $file_path = '';
                    
                    if (!empty($lecture['content'])) {
                        // Check if it's a file path (starts with uploads/)
                        if (strpos($lecture['content'], 'uploads/') === 0 || strpos($lecture['content'], './uploads/') === 0) {
                            $file_path = $lecture['content'];
                            if (file_exists($file_path)) {
                                $is_file = true;
                            }
                        }
                    }
                    
                    if ($is_file): 
                        $file_extension = strtolower(pathinfo($file_path, PATHINFO_EXTENSION));
                        $file_name = basename($file_path);
                        
                        // Determine file icon and type
                        $file_icon = 'fa-file';
                        $file_type = 'File';
                        $badge_color = '#e7f3ff';
                        $text_color = '#0066cc';
                        
                        if (in_array($file_extension, ['pdf'])) {
                            $file_icon = 'fa-file-pdf';
                            $file_type = 'PDF Document';
                            $badge_color = '#ffe7e7';
                            $text_color = '#cc0000';
                        } elseif (in_array($file_extension, ['doc', 'docx'])) {
                            $file_icon = 'fa-file-word';
                            $file_type = 'Word Document';
                            $badge_color = '#e7f0ff';
                            $text_color = '#2b579a';
                        } elseif (in_array($file_extension, ['ppt', 'pptx'])) {
                            $file_icon = 'fa-file-powerpoint';
                            $file_type = 'PowerPoint';
                            $badge_color = '#fff3e7';
                            $text_color = '#d24726';
                        } elseif (in_array($file_extension, ['jpg', 'jpeg', 'png', 'gif'])) {
                            $file_icon = 'fa-file-image';
                            $file_type = 'Image';
                            $badge_color = '#f0e7ff';
                            $text_color = '#7c3aed';
                        } elseif (in_array($file_extension, ['zip', 'rar'])) {
                            $file_icon = 'fa-file-zipper';
                            $file_type = 'Archive';
                            $badge_color = '#fff9e7';
                            $text_color = '#d97706';
                        }
                    ?>
                        <div class="lecture-content mb-3">
                            <div class="file-badge" style="background: <?= $badge_color ?>; color: <?= $text_color ?>;">
                                <i class="fas <?= $file_icon ?>"></i>
                                <span><?= $file_type ?></span>
                            </div>
                            <div class="mt-2 text-muted small">
                                <i class="fas fa-paperclip"></i> <?= htmlspecialchars($file_name) ?>
                            </div>
                        </div>
                        <a href="<?= htmlspecialchars($file_path) ?>" target="_blank" class="btn btn-primary">
                            <i class="fas fa-external-link-alt"></i> Open Lecture in New Tab
                        </a>
                        <a href="<?= htmlspecialchars($file_path) ?>" download class="btn btn-outline-primary ms-2">
                            <i class="fas fa-download"></i> Download
                        </a>
                    <?php else: ?>
                        <div class="lecture-content">
                            <div class="p-4 bg-light rounded border">
                                <div style="white-space: pre-wrap; font-size: 1rem; line-height: 1.6; color: #212529;">
                                    <?= nl2br(htmlspecialchars($lecture['content'])) ?>
                                </div>
                            </div>
                        </div>
                        <a href="view_lecture.php?id=<?= $lecture['id'] ?>" target="_blank" class="btn btn-primary mt-3">
                            <i class="fas fa-external-link-alt"></i> Open Full Lecture in New Tab
                        </a>
                    <?php endif; ?>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i> No lectures uploaded yet for this course.
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
