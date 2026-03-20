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
        .lecture-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 8px rgba(0,0,0,.08);
            transition: all 0.3s ease;
            border: 1px solid #e5e7eb;
        }
        .lecture-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px rgba(0,0,0,.12);
            border-color: var(--primary);
        }
        .lecture-title {
            font-size: 1.2rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .lecture-title i {
            color: var(--primary);
            font-size: 1.3rem;
        }
        .lecture-content {
            color: #6b7280;
            margin-bottom: 0.75rem;
        }
        .lecture-preview {
            background: #f3f4f6;
            padding: 1rem;
            border-radius: 8px;
            margin: 0.75rem 0;
            max-height: 150px;
            overflow: hidden;
            border: 1px solid #e5e7eb;
            font-size: 0.9rem;
            color: #6b7280;
        }
        .btn-primary, .btn-outline-primary {
            border-radius: 8px;
            padding: 0.7rem 1.5rem;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
        }
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        .btn-primary:hover {
            background: #1557b0;
            color: white;
        }
        .btn-outline-primary {
            color: var(--primary);
            border: 2px solid var(--primary);
        }
        .btn-outline-primary:hover {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }
        .alert-info {
            background: rgba(66, 133, 244, 0.1);
            border: 1px solid #4285f4;
            color: #0d47a1;
            border-radius: 8px;
        }
        .pdf-viewer, .image-viewer {
            margin-top: 1.5rem;
            padding: 1.5rem;
            background: var(--light-bg);
            border-radius: 8px;
            border: 1px solid #e5e7eb;
        }
        .image-viewer img {
            max-width: 100%;
            height: auto;
            display: block;
            margin: 0 auto;
            border-radius: 6px;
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
            <h1><i class="fas fa-book"></i> Lectures</h1>
            <p><?= htmlspecialchars($course['course_name']) ?></p>
        </div>

        <?php if ($lectures->num_rows > 0): ?>
            <?php while ($lecture = $lectures->fetch_assoc()): ?>
                <div class="lecture-card">
                    <div class="lecture-title">
                        <i class="fas fa-book-reader"></i>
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
                            <div class="lecture-preview">
                                <?= nl2br(htmlspecialchars($lecture['content'])) ?>
                            </div>
                        </div>
                        <a href="view_lecture.php?id=<?= $lecture['id'] ?>" target="_blank" class="btn btn-primary mt-3">
                            <i class="fas fa-external-link-alt"></i> Open Full Lecture in New Tab
                        </a>
                    <?php endif; ?>
                    
                    <!-- Feedback Section -->
                    <div class="mt-3 pt-3" style="border-top: 1px solid #e5e7eb;">
                        <div style="font-weight: 600; margin-bottom: 0.75rem; color: #1f2937;">
                            <i class="fas fa-star"></i> Rate this Lecture
                        </div>
                        <div class="feedback-form" data-lecture-id="<?= $lecture['id'] ?>" data-course-id="<?= $course_id ?>">
                            <div style="display: flex; gap: 0.5rem; margin-bottom: 0.75rem;">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <button type="button" class="star-btn" data-rating="<?= $i ?>" style="background: none; border: none; cursor: pointer; font-size: 1.5rem; color: #d1d5db; transition: all 0.2s;">
                                        <i class="fas fa-star"></i>
                                    </button>
                                <?php endfor; ?>
                                <span class="rating-display" style="margin-left: 0.75rem; color: #6b7280; font-size: 0.9rem;"></span>
                            </div>
                            <textarea class="form-control feedback-comment" placeholder="Share your feedback (optional)" rows="2" style="border-radius: 8px; border: 1px solid #e5e7eb; font-size: 0.9rem;"></textarea>
                            <button type="button" class="btn btn-primary btn-sm mt-2 submit-feedback">
                                <i class="fas fa-paper-plane"></i> Submit Feedback
                            </button>
                            <div class="feedback-message" style="margin-top: 0.5rem; font-size: 0.9rem;"></div>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i> No lectures uploaded yet for this course.
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Feedback functionality
        document.querySelectorAll('.feedback-form').forEach(form => {
            const lectureId = form.getAttribute('data-lecture-id');
            const courseId = form.getAttribute('data-course-id');
            const starBtns = form.querySelectorAll('.star-btn');
            const ratingDisplay = form.querySelector('.rating-display');
            const commentInput = form.querySelector('.feedback-comment');
            const submitBtn = form.querySelector('.submit-feedback');
            const messageDiv = form.querySelector('.feedback-message');
            
            let currentRating = 0;
            
            // Star rating functionality
            starBtns.forEach((btn, index) => {
                btn.addEventListener('click', () => {
                    currentRating = index + 1;
                    updateStars(currentRating);
                });
                
                btn.addEventListener('mouseover', () => {
                    updateStars(index + 1);
                });
                
                btn.addEventListener('mouseout', () => {
                    updateStars(currentRating);
                });
            });
            
            function updateStars(rating) {
                starBtns.forEach((btn, index) => {
                    if (index < rating) {
                        btn.style.color = '#fbbc04';
                    } else {
                        btn.style.color = '#d1d5db';
                    }
                });
                ratingDisplay.textContent = rating > 0 ? rating + '/5' : '';
            }
            
            // Submit feedback
            submitBtn.addEventListener('click', async () => {
                if (currentRating === 0) {
                    showMessage('Please select a rating', 'error');
                    return;
                }
                
                const comment = commentInput.value.trim();
                
                const formData = new FormData();
                formData.append('lecture_id', lectureId);
                formData.append('course_id', courseId);
                formData.append('rating', currentRating);
                if (comment) {
                    formData.append('comment', comment);
                }
                
                try {
                    const response = await fetch('submit_feedback.php', {
                        method: 'POST',
                        body: formData
                    });
                    
                    const result = await response.json();
                    
                    if (result.success) {
                        showMessage('✓ Feedback submitted successfully', 'success');
                        commentInput.value = '';
                        currentRating = 0;
                        updateStars(0);
                        submitBtn.disabled = true;
                        setTimeout(() => {
                            submitBtn.disabled = false;
                        }, 2000);
                    } else {
                        showMessage('✗ ' + result.message, 'error');
                    }
                } catch (error) {
                    showMessage('✗ Error submitting feedback', 'error');
                    console.error(error);
                }
            });
            
            function showMessage(msg, type) {
                messageDiv.textContent = msg;
                messageDiv.style.color = type === 'success' ? '#0f5132' : '#c41c3b';
                messageDiv.style.display = 'block';
                if (type === 'success') {
                    setTimeout(() => {
                        messageDiv.textContent = '';
                        messageDiv.style.display = 'none';
                    }, 3000);
                }
            }
        });
    </script>
