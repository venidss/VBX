<?php
session_start();
include __DIR__ . '/../../config/db.php';

// Check teacher logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: /capstone/pages/auth/login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$course_id = $_GET['course_id'] ?? null;

if (!$course_id) {
    header("Location: /capstone/pages/teacher/dashboard.php");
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

$message = $_GET['message'] ?? "";

// Handle adding a lecture
if (isset($_POST['add_lecture'])) {
    $title = trim($_POST['lecture_title'] ?? '');
    $content = '';

    if (isset($_FILES['lecture_file']) && $_FILES['lecture_file']['error'] == 0) {
        $uploadDir = 'uploads/lectures/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        $filename = basename($_FILES['lecture_file']['name']);
        $targetFile = $uploadDir . time() . "_" . preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);

        if (move_uploaded_file($_FILES['lecture_file']['tmp_name'], $targetFile)) {
            $content = $targetFile;
        } else {
            $message = "Failed to upload lecture file.";
        }
    } else {
        $content = trim($_POST['lecture_content'] ?? '');
    }

    if ($title && $content) {
        $stmt = $conn->prepare("INSERT INTO lectures (course_id, title, content) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $course_id, $title, $content);
        if ($stmt->execute()) {
            header("Location: /capstone/pages/teacher/lectures.php?course_id=$course_id&message=Lecture added successfully");
            exit();
        }
    } else {
        $message = "Lecture title and content or file required.";
    }
}

// Get all lectures for this course
$stmt = $conn->prepare("SELECT * FROM lectures WHERE course_id = ? ORDER BY id DESC");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$lectures = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Manage Lectures - <?php echo htmlspecialchars($course['title'] ?? 'Course'); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #1a73e8;
            --success: #34a853;
            --danger: #ea4335;
            --light-bg: #f8f9fa;
        }
        body {
            background: var(--light-bg);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .navbar {
            background: white;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            padding: 15px 0;
            margin-bottom: 30px;
        }
        .navbar h5 {
            margin: 0;
            color: var(--primary);
            font-weight: 600;
        }
        .back-btn {
            color: var(--primary);
            text-decoration: none;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .back-btn:hover {
            color: #1557b0;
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
            border: none;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            border-radius: 8px;
            margin-bottom: 20px;
            transition: all 0.3s;
        }
        .card:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.12);
        }
        .card-header {
            background: var(--light-bg);
            border-bottom: 1px solid #dee2e6;
            padding: 15px 20px;
            font-weight: 600;
            border-radius: 8px 8px 0 0 !important;
        }
        .form-control, .form-select, textarea {
            border-radius: 6px;
            border: 1px solid #dee2e6;
        }
        .form-control:focus, .form-select:focus, textarea:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 0.2rem rgba(26, 115, 232, 0.25);
        }
        .btn-primary {
            background: var(--primary);
            border: none;
            border-radius: 6px;
            padding: 10px 20px;
        }
        .btn-primary:hover {
            background: #1557b0;
        }
        .btn-sm {
            border-radius: 4px;
            padding: 6px 12px;
            font-size: 12px;
        }
        .lecture-item {
            background: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 12px;
            border-left: 4px solid var(--primary);
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.3s;
        }
        .lecture-item:hover {
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }
        .lecture-info h5 {
            margin: 0 0 5px 0;
            color: #1f2937;
            font-weight: 600;
        }
        .lecture-info small {
            color: #6b7280;
        }
        .lecture-actions {
            display: flex;
            gap: 8px;
        }
        .badge {
            border-radius: 20px;
            font-size: 11px;
            padding: 4px 10px;
        }
        .badge-file {
            background: rgba(59, 130, 246, 0.1);
            color: #3b82f6;
        }
        .badge-text {
            background: rgba(34, 197, 94, 0.1);
            color: #22c55e;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar">
        <div class="container">
            <a href="/capstone/pages/teacher/dashboard.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Back to Course
            </a>
            <h5 style="margin-top: 10px;"><i class="fas fa-book"></i> Manage Lectures - <?php echo htmlspecialchars($course['title'] ?? 'Course'); ?></h5>
        </div>
    </nav>

    <div class="container">
        <?php if ($message): ?>
            <div class="alert alert-info alert-dismissible fade show" role="alert">
                <i class="fas fa-info-circle"></i> <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Add New Lecture -->
        <div class="card">
            <div class="card-header">
                <i class="fas fa-plus"></i> Add New Lecture
            </div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Lecture Title</label>
                            <input type="text" name="lecture_title" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Upload File or Add Text</label>
                            <div class="input-group">
                                <input type="file" name="lecture_file" class="form-control" id="lectureFile">
                            </div>
                            <small class="text-muted">PDF, Word, PPT, Images, etc.</small>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Or Text Content</label>
                        <textarea name="lecture_content" class="form-control" rows="6" placeholder="Enter lecture content as text..."></textarea>
                        <small class="text-muted">Use either file upload OR text content</small>
                    </div>
                    <button type="submit" name="add_lecture" class="btn btn-primary">
                        <i class="fas fa-save"></i> Add Lecture
                    </button>
                </form>
            </div>
        </div>

        <!-- List Lectures -->
        <div class="section-header">
            <h2><i class="fas fa-list"></i> All Lectures (<?php echo count($lectures); ?>)</h2>
        </div>

        <?php if (empty($lectures)): ?>
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i> No lectures added yet.
            </div>
        <?php else: ?>
            <?php foreach ($lectures as $lecture): ?>
                <div class="lecture-item">
                    <div class="lecture-info">
                        <h5><?php echo htmlspecialchars($lecture['title']); ?></h5>
                        <small>Added: <?php echo date('M d, Y', strtotime($lecture['created_at'])); ?></small>
                        <br>
                        <?php
                        $isFile = strpos($lecture['content'], 'uploads/') === 0;
                        $badge = $isFile ? '<span class="badge badge-file"><i class="fas fa-file"></i> File</span>' : '<span class="badge badge-text"><i class="fas fa-file-alt"></i> Text</span>';
                        echo $badge;
                        ?>
                    </div>
                    <div class="lecture-actions">
                        <a href="/capstone/views/view_lecture.php?id=<?php echo $lecture['id']; ?>" class="btn btn-sm btn-info" target="_blank">
                            <i class="fas fa-eye"></i> View
                        </a>
                        <a href="/capstone/views/edit_lecture.php?id=<?php echo $lecture['id']; ?>" class="btn btn-sm btn-warning">
                            <i class="fas fa-edit"></i> Edit
                        </a>
                        <a href="/capstone/handlers/delete_lecture.php?id=<?php echo $lecture['id']; ?>&course_id=<?php echo $course_id; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this lecture?')">
                            <i class="fas fa-trash"></i> Delete
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
