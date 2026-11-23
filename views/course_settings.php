<?php
session_start();
include __DIR__ . '/../config/db.php';

// Check teacher logged in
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

// Verify teacher owns the course
$stmt = $conn->prepare("SELECT * FROM courses WHERE id = ? AND teacher_id = ?");
$stmt->bind_param("ii", $course_id, $teacher_id);
$stmt->execute();
$course = $stmt->get_result()->fetch_assoc();

if (!$course) {
    die("Course not found or access denied.");
}

// Older installations do not yet have a course description field.
$description_check = $conn->query("SHOW COLUMNS FROM courses LIKE 'description'");
$legacy_description_check = $conn->query("SHOW COLUMNS FROM courses LIKE 'course_description'");
if ($description_check && $description_check->num_rows === 0
    && $legacy_description_check && $legacy_description_check->num_rows === 0) {
    $conn->query("ALTER TABLE courses ADD COLUMN description TEXT NULL");
}

$name_column = null;
foreach (["course_name", "title"] as $candidate_column) {
    $column_check = $conn->query("SHOW COLUMNS FROM courses LIKE '" . $candidate_column . "'");
    if ($column_check && $column_check->num_rows > 0) {
        $name_column = $candidate_column;
        break;
    }
}

if (!$name_column) {
    die("Course name column not found in courses table.");
}

$description_column = null;
foreach (["description", "course_description"] as $candidate_column) {
    $column_check = $conn->query("SHOW COLUMNS FROM courses LIKE '" . $candidate_column . "'");
    if ($column_check && $column_check->num_rows > 0) {
        $description_column = $candidate_column;
        break;
    }
}

$description_supported = $description_column !== null;
$course_name_value = $course[$name_column] ?? '';
$course_description_value = $description_supported ? ($course[$description_column] ?? '') : '';
$course_code_value = $course['code'] ?? '';

// Get section name for this course
$course_section_name = '';
if (isset($course['section_id']) && $course['section_id'] !== '') {
    $secStmt = $conn->prepare("SELECT name FROM sections WHERE id = ?");
    $secStmt->bind_param("i", $course['section_id']);
    $secStmt->execute();
    $secResult = $secStmt->get_result()->fetch_assoc();
    $course_section_name = $secResult['name'] ?? '';
}
$sections = $conn->query("SELECT id, name FROM sections ORDER BY name")->fetch_all(MYSQLI_ASSOC);

$message = $_GET['message'] ?? "";
$error = $_GET['error'] ?? "";

// Handle updating course settings
if (isset($_POST['update_settings'])) {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $code = trim($_POST['code'] ?? '');
    $section_id = filter_var($_POST['section_id'] ?? '', FILTER_VALIDATE_INT);
    $valid_section = $section_id !== false
        && in_array($section_id, array_map('intval', array_column($sections, 'id')), true);

    if (!$title || !$valid_section) {
        $error = "Course title and section are required.";
    } else {
        if ($description_supported) {
            $stmt = $conn->prepare("UPDATE courses SET $name_column = ?, $description_column = ?, code = ?, section_id = ? WHERE id = ? AND teacher_id = ?");
            if ($stmt) {
                $stmt->bind_param("sssiii", $title, $description, $code, $section_id, $course_id, $teacher_id);
            }
        } else {
            $stmt = $conn->prepare("UPDATE courses SET $name_column = ?, code = ?, section_id = ? WHERE id = ? AND teacher_id = ?");
            if ($stmt) {
                $stmt->bind_param("ssiii", $title, $code, $section_id, $course_id, $teacher_id);
            }
        }

        if (!$stmt) {
            $error = "Failed to prepare course update: " . $conn->error;
        } else {
            if ($stmt->execute()) {
                $stmt->close();
                header("Location: " . BASE_URL . "views/course_settings.php?course_id=$course_id&message=Course settings updated successfully");
                exit();
            }
            $error = "Failed to update course settings: " . $stmt->error;
            $stmt->close();
        }
    }

    $course_name_value = $title;
    if ($description_supported) {
        $course_description_value = $description;
    }
    $course_code_value = $code;
}
?>
<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Course Settings - <?php echo htmlspecialchars($course_name_value ?: 'Course'); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #6A5AE0;
            --success: #16a34a;
            --danger: #ea4335;
            --light-bg: #FAFAFF;
        }

        body {
            background: var(--light-bg);
            font-family: 'Inter', sans-serif;
            color: #14172B;
        }

        .navbar {
            background: white;
            box-shadow: 0 2px 10px rgba(106, 90, 224, 0.08);
            padding: 15px 0;
            margin-bottom: 30px;
            border-bottom: 1.5px solid #E6E9FF;
        }

        .navbar h5 {
            margin: 0;
            color: var(--primary);
            font-weight: 700;
        }

        .back-btn {
            color: var(--primary);
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .back-btn:hover {
            color: #5a4bd1;
        }

        .section-header {
            margin-bottom: 30px;
        }

        .section-header h2 {
            color: var(--primary);
            font-weight: 700;
            margin-bottom: 10px;
        }

        .alert {
            border-radius: 8px;
        }

        .card {
            border: 1px solid #E6E9FF;
            box-shadow: 0 2px 10px rgba(106, 90, 224, 0.06);
            border-radius: 12px;
            margin-bottom: 20px;
            transition: all 0.3s;
        }

        .card:hover {
            box-shadow: 0 4px 16px rgba(106, 90, 224, 0.12);
        }

        .card-header {
            background: #F8F7FF;
            border-bottom: 1px solid #E6E9FF;
            padding: 15px 20px;
            font-weight: 600;
            border-radius: 12px 12px 0 0 !important;
        }

        .form-control,
        .form-select,
        textarea {
            border-radius: 8px;
            border: 1.5px solid #E5E7EB;
        }

        .form-control:focus,
        .form-select:focus,
        textarea:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 0.2rem rgba(106, 90, 224, 0.15);
        }

        .btn-primary {
            background: linear-gradient(135deg, #6A5AE0, #4F8CFF);
            border: none;
            border-radius: 8px;
            padding: 10px 20px;
            font-weight: 600;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #5b4bd1, #3b7be8);
        }

        .form-label {
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 8px;
        }

        .info-box {
            background: rgba(106, 90, 224, 0.06);
            border-left: 4px solid var(--primary);
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }

        .info-box strong {
            color: var(--primary);
        }
    </style>
</head>

<body>
    <!-- Navbar -->
    <nav class="navbar">
        <div class="container">
            <a href="<?= BASE_URL ?>pages/teacher/course.php?id=<?php echo $course_id; ?>" class="back-btn">
                <i class="fas fa-arrow-left"></i> Back to Course
            </a>
            <h5 style="margin-top: 10px;"><i class="fas fa-cog"></i> Course Settings -
                <?php echo htmlspecialchars($course_name_value ?: 'Course'); ?>
            </h5>
        </div>
    </nav>

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <?php if ($message): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Course Information -->
                <div class="info-box">
                    <i class="fas fa-info-circle"></i> <strong>Course ID:</strong>
                    <?php echo htmlspecialchars($course['id']); ?>
                    <?php if ($course_section_name): ?>
                        &nbsp;|&nbsp; <strong>Section:</strong> <?php echo htmlspecialchars($course_section_name); ?>
                    <?php endif; ?>
                </div>

                <!-- Course Settings Form -->
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-edit"></i> Edit Course Information
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Course Title *</label>
                                <input type="text" name="title" class="form-control"
                                    value="<?php echo htmlspecialchars($course_name_value); ?>" required>
                                <small class="text-muted">The name of your course</small>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Course Code</label>
                                <input type="text" name="code" class="form-control"
                                    value="<?php echo htmlspecialchars($course_code_value); ?>"
                                    placeholder="e.g., CS101">
                                <small class="text-muted">Optional course code or identifier</small>
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="section_id">Section *</label>
                                <select name="section_id" id="section_id" class="form-select" required>
                                    <option value="">-- Select Section --</option>
                                    <?php foreach ($sections as $section): ?>
                                        <option value="<?= (int) $section['id'] ?>" <?= (int) ($course['section_id'] ?? 0) === (int) $section['id'] ? 'selected' : '' ?>><?= htmlspecialchars($section['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Description</label>
                                <textarea name="description" class="form-control" rows="5"
                                    placeholder="Enter course description..." <?php echo $description_supported ? '' : 'disabled'; ?>><?php echo htmlspecialchars($course_description_value); ?></textarea>
                                <?php if ($description_supported): ?>
                                    <small class="text-muted">Describe what students will learn in this course</small>
                                <?php else: ?>
                                    <small class="text-muted">Course description field is unavailable because the database
                                        has no description column.</small>
                                <?php endif; ?>
                            </div>

                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <button type="submit" name="update_settings" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Save Changes
                                </button>
                                <a href="<?= BASE_URL ?>pages/teacher/course.php?id=<?php echo $course_id; ?>"
                                    class="btn btn-secondary">
                                    <i class="fas fa-times"></i> Cancel
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Course Statistics -->
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-chart-bar"></i> Course Statistics
                    </div>
                    <div class="card-body">
                        <?php
                        // Get course statistics
                        $stmt = $conn->prepare("SELECT 
                            (SELECT COUNT(*) FROM lectures WHERE course_id = ?) as lecture_count,
                            (SELECT COUNT(*) FROM activities WHERE course_id = ?) as activity_count,
                            (SELECT COUNT(*) FROM quizzes WHERE course_id = ?) as quiz_count,
                            (SELECT COUNT(*) FROM enrollments WHERE course_id = ?) as student_count
                        ");
                        $stmt->bind_param("iiii", $course_id, $course_id, $course_id, $course_id);
                        $stmt->execute();
                        $stats = $stmt->get_result()->fetch_assoc();
                        ?>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <div
                                    style="background: rgba(26, 115, 232, 0.1); padding: 20px; border-radius: 8px; text-align: center;">
                                    <h3 style="color: var(--primary); margin: 0;">
                                        <?php echo $stats['lecture_count'] ?? 0; ?>
                                    </h3>
                                    <small style="color: #6b7280;">Lectures</small>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div
                                    style="background: rgba(52, 168, 83, 0.1); padding: 20px; border-radius: 8px; text-align: center;">
                                    <h3 style="color: var(--success); margin: 0;">
                                        <?php echo $stats['activity_count'] ?? 0; ?>
                                    </h3>
                                    <small style="color: #6b7280;">Activities</small>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div
                                    style="background: rgba(234, 67, 53, 0.1); padding: 20px; border-radius: 8px; text-align: center;">
                                    <h3 style="color: var(--danger); margin: 0;">
                                        <?php echo $stats['quiz_count'] ?? 0; ?>
                                    </h3>
                                    <small style="color: #6b7280;">Quizzes</small>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div
                                    style="background: rgba(156, 39, 176, 0.1); padding: 20px; border-radius: 8px; text-align: center;">
                                    <h3 style="color: #9c27b0; margin: 0;">
                                        <?php echo $stats['student_count'] ?? 0; ?>
                                    </h3>
                                    <small style="color: #6b7280;">Enrolled Students</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Danger Zone -->
                <div class="card" style="border-left: 4px solid var(--danger);">
                    <div class="card-header" style="background: rgba(234, 67, 53, 0.1);">
                        <i class="fas fa-exclamation-triangle"></i> Danger Zone
                    </div>
                    <div class="card-body">
                        <p style="color: #6b7280; margin-bottom: 15px;">
                            Deleting a course will permanently remove it and all associated content. This action cannot
                            be undone.
                        </p>
                        <a href="<?= BASE_URL ?>handlers/delete_course.php?course_id=<?php echo $course_id; ?>"
                            class="btn btn-danger"
                            onclick="return confirm('Are you sure? This will permanently delete the course and all its content.');">
                            <i class="fas fa-trash"></i> Delete Course
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
