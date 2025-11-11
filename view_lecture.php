<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['student', 'teacher'])) {
    header("Location: login.php");
    exit();
}

$lecture_id = $_GET['id'] ?? null;

if (!$lecture_id) {
    $redirect = $_SESSION['role'] === 'teacher' ? 'teacher_dashboard.php' : 'student_dashboard.php';
    header("Location: $redirect");
    exit();
}

// Fetch lecture
$stmt = $conn->prepare("SELECT l.*, c.course_name, c.teacher_id FROM lectures l JOIN courses c ON l.course_id = c.id WHERE l.id = ?");
$stmt->bind_param("i", $lecture_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $redirect = $_SESSION['role'] === 'teacher' ? 'teacher_dashboard.php' : 'student_dashboard.php';
    header("Location: $redirect");
    exit();
}

$lecture = $result->fetch_assoc();
$user_id = $_SESSION['user_id'];
$course_id = $lecture['course_id'];

// Check if content is a file
$is_file = false;
$file_extension = '';
if (!empty($lecture['content'])) {
    if (strpos($lecture['content'], 'uploads/') === 0 && file_exists($lecture['content'])) {
        $is_file = true;
        $file_extension = strtolower(pathinfo($lecture['content'], PATHINFO_EXTENSION));
    }
}

// Verify access: student must be enrolled OR user must be the teacher
if ($_SESSION['role'] === 'student') {
    $enrollment_stmt = $conn->prepare("SELECT * FROM enrollments WHERE student_id = ? AND course_id = ?");
    $enrollment_stmt->bind_param("ii", $user_id, $course_id);
    $enrollment_stmt->execute();
    $enrollment = $enrollment_stmt->get_result();

    if ($enrollment->num_rows === 0) {
        header("Location: student_dashboard.php");
        exit();
    }
} elseif ($_SESSION['role'] === 'teacher') {
    // Verify teacher owns the course
    if ($lecture['teacher_id'] != $user_id) {
        header("Location: teacher_dashboard.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($lecture['title']) ?> - Lecture</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 2rem 0;
        }
        .lecture-container {
            background: white;
            border-radius: 12px;
            padding: 2.5rem;
            box-shadow: 0 10px 30px rgba(0,0,0,.2);
            max-width: 1200px;
            margin: 0 auto;
        }
        .lecture-header {
            border-bottom: 3px solid #667eea;
            padding-bottom: 1.5rem;
            margin-bottom: 2.5rem;
        }
        .lecture-title {
            font-size: 2.5rem;
            font-weight: 700;
            color: #202124;
            margin-bottom: 0.75rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        .lecture-title i {
            color: #667eea;
        }
        .lecture-meta {
            color: #5f6368;
            font-size: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .lecture-meta i {
            color: #667eea;
        }
        .lecture-content {
            font-size: 1.1rem;
            line-height: 1.8;
            color: #202124;
        }
        .back-button {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
        }
        .back-button .btn {
            background: white;
            color: #667eea;
            border: 2px solid #667eea;
            font-weight: 600;
            padding: 0.5rem 1.5rem;
            border-radius: 25px;
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
            transition: all 0.3s ease;
        }
        .back-button .btn:hover {
            background: #667eea;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
        }
        .pdf-container, .video-container, .image-container {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 12px;
            margin-top: 1.5rem;
        }
        .pdf-container iframe {
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,.1);
        }
        .image-container img {
            border-radius: 8px;
            box-shadow: 0 4px 20px rgba(0,0,0,.15);
        }
        .download-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
            padding: 0.75rem 1.5rem;
            font-weight: 600;
            border-radius: 8px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        }
        .download-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
            color: white;
        }
        .file-info {
            background: linear-gradient(135deg, #e0e7ff 0%, #f3e8ff 100%);
            border-left: 4px solid #667eea;
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }
        .file-info i {
            color: #667eea;
            font-size: 1.5rem;
        }
        video {
            border-radius: 8px;
            box-shadow: 0 4px 20px rgba(0,0,0,.15);
        }
        @media print {
            .back-button {
                display: none;
            }
            body {
                background: white;
            }
        }
        @media (max-width: 768px) {
            .lecture-container {
                padding: 1.5rem;
            }
            .lecture-title {
                font-size: 1.75rem;
            }
            .back-button {
                top: 10px;
                right: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="back-button">
        <button onclick="window.close()" class="btn">
            <i class="fas fa-times"></i> Close
        </button>
    </div>

    <div class="container">
        <div class="lecture-container">
            <div class="lecture-header">
                <div class="lecture-title">
                    <i class="fas fa-book-open"></i>
                    <?= htmlspecialchars($lecture['title']) ?>
                </div>
                <div class="lecture-meta">
                    <i class="fas fa-graduation-cap"></i> 
                    <span><?= htmlspecialchars($lecture['course_name']) ?></span>
                </div>
            </div>
            
            <div class="lecture-content">
                <?php if ($is_file): ?>
                    <?php if (in_array($file_extension, ['pdf'])): ?>
                        <!-- PDF Viewer -->
                        <div class="mb-4">
                            <a href="<?= htmlspecialchars($lecture['content']) ?>" download class="btn download-btn">
                                <i class="fas fa-download"></i> Download PDF
                            </a>
                        </div>
                        <div class="pdf-container">
                            <iframe src="<?= htmlspecialchars($lecture['content']) ?>" 
                                    width="100%" 
                                    height="800px">
                            </iframe>
                        </div>
                    <?php elseif (in_array($file_extension, ['jpg', 'jpeg', 'png', 'gif'])): ?>
                        <!-- Image Viewer -->
                        <div class="mb-4">
                            <a href="<?= htmlspecialchars($lecture['content']) ?>" download class="btn download-btn">
                                <i class="fas fa-download"></i> Download Image
                            </a>
                        </div>
                        <div class="image-container text-center">
                            <img src="<?= htmlspecialchars($lecture['content']) ?>" 
                                 class="img-fluid" 
                                 alt="<?= htmlspecialchars($lecture['title']) ?>">
                        </div>
                    <?php elseif (in_array($file_extension, ['mp4', 'avi', 'mov'])): ?>
                        <!-- Video Viewer -->
                        <div class="mb-4">
                            <a href="<?= htmlspecialchars($lecture['content']) ?>" download class="btn download-btn">
                                <i class="fas fa-download"></i> Download Video
                            </a>
                        </div>
                        <div class="video-container">
                            <video controls width="100%">
                                <source src="<?= htmlspecialchars($lecture['content']) ?>" type="video/<?= $file_extension ?>">
                                Your browser does not support the video tag.
                            </video>
                        </div>
                    <?php else: ?>
                        <!-- Other file types -->
                        <div class="file-info d-flex align-items-center gap-3">
                            <i class="fas fa-file-alt"></i>
                            <div class="flex-grow-1">
                                <h5 class="mb-1">File Attachment</h5>
                                <p class="mb-0 text-muted"><?= basename($lecture['content']) ?></p>
                            </div>
                        </div>
                        <a href="<?= htmlspecialchars($lecture['content']) ?>" download class="btn download-btn mt-3">
                            <i class="fas fa-download"></i> Download File
                        </a>
                    <?php endif; ?>
                <?php else: ?>
                    <div style="white-space: pre-wrap;">
                        <?= nl2br(htmlspecialchars($lecture['content'])) ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
