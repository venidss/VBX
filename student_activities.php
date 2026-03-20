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

// Fetch activities with submission status
$activities_stmt = $conn->prepare("
    SELECT a.*, COALESCE(s.status, 'not_submitted') as submission_status, s.grade 
    FROM activities a 
    LEFT JOIN activity_submissions s ON a.id = s.activity_id AND s.student_id = ? 
    WHERE a.course_id = ?
    ORDER BY a.id ASC
");
$activities_stmt->bind_param("ii", $student_id, $course_id);
$activities_stmt->execute();
$activities = $activities_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activities - <?= htmlspecialchars($course['course_name']) ?></title>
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
        .activity-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 8px rgba(0,0,0,.08);
            transition: all 0.3s ease;
            border: 1px solid #e5e7eb;
        }
        .activity-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px rgba(0,0,0,.12);
            border-color: var(--primary);
        }
        .activity-title {
            font-size: 1.2rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 0.75rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .activity-title i {
            color: var(--primary);
            font-size: 1.3rem;
        }
        .activity-instructions {
            color: #6b7280;
            margin-bottom: 1rem;
            font-size: 0.95rem;
            line-height: 1.5;
        }
        .activity-status {
            font-size: 0.9rem;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 600;
        }
        .status-not-submitted {
            background-color: rgba(234, 67, 53, 0.1);
            color: #c41c3b;
        }
        .status-submitted {
            background-color: rgba(251, 188, 4, 0.1);
            color: #664d03;
        }
        .status-graded {
            background-color: rgba(52, 168, 83, 0.1);
            color: #0f5132;
        }
        .btn-warning {
            background: var(--warning);
            color: #664d03;
            border-radius: 8px;
            padding: 0.7rem 1.5rem;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
        }
        .btn-warning:hover {
            background: #f5a600;
            color: #664d03;
        }
        .alert-info {
            background: rgba(66, 133, 244, 0.1);
            border: 1px solid #4285f4;
            color: #0d47a1;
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
            <h1><i class="fas fa-tasks"></i> Activities</h1>
            <p class="text-muted mb-0"><?= htmlspecialchars($course['course_name']) ?></p>
        </div>

        <?php if ($activities->num_rows > 0): ?>
            <?php while ($activity = $activities->fetch_assoc()): ?>
                <div class="activity-card">
                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                        <div class="flex-grow-1">
                            <div class="activity-title">
                                <i class="fas fa-clipboard-list text-warning"></i>
                                <?= htmlspecialchars($activity['title']) ?>
                            </div>
                            <div class="activity-instructions">
                                <?= nl2br(htmlspecialchars($activity['instructions'] ?? 'No instructions provided')) ?>
                            </div>
                            
                            <?php
                            $statusClass = '';
                            $statusText = '';
                            $statusIcon = '';
                            switch($activity['submission_status']) {
                                case 'graded':
                                    $statusClass = 'status-graded';
                                    $statusText = "Graded: " . $activity['grade'] . "%";
                                    $statusIcon = 'fa-check-circle';
                                    break;
                                case 'submitted':
                                    $statusClass = 'status-submitted';
                                    $statusText = "Submitted - Pending Grade";
                                    $statusIcon = 'fa-clock';
                                    break;
                                default:
                                    $statusClass = 'status-not-submitted';
                                    $statusText = "Not Submitted";
                                    $statusIcon = 'fa-exclamation-circle';
                            }
                            ?>
                            <span class="activity-status <?= $statusClass ?>">
                                <i class="fas <?= $statusIcon ?>"></i> <?= $statusText ?>
                            </span>
                        </div>
                        <div>
                            <a href="submit_activity.php?activity_id=<?= $activity['id'] ?>" class="btn btn-warning">
                                <i class="fas <?= $activity['submission_status'] === 'not_submitted' ? 'fa-upload' : 'fa-eye' ?>"></i>
                                <?= $activity['submission_status'] === 'not_submitted' ? 'Submit Activity' : 'View/Update' ?>
                            </a>
                        </div>
                    </div>
                    
                    <!-- Feedback Section -->
                    <div class="mt-3 pt-3" style="border-top: 1px solid #e5e7eb;">
                        <div style="font-weight: 600; margin-bottom: 0.75rem; color: #1f2937;">
                            <i class="fas fa-star"></i> Rate this Activity
                        </div>
                        <div class="feedback-form" data-activity-id="<?= $activity['id'] ?>" data-course-id="<?= $course_id ?>">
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
                <i class="fas fa-info-circle"></i> No activities available for this course yet.
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Feedback functionality
        document.querySelectorAll('.feedback-form').forEach(form => {
            const activityId = form.getAttribute('data-activity-id');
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
                formData.append('activity_id', activityId);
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
