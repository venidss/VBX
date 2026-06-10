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

// Create enrollments table if it doesn't exist
$conn->query("CREATE TABLE IF NOT EXISTS enrollments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    course_id INT NOT NULL,
    enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_enrollment (student_id, course_id),
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Verify teacher owns the course
$stmt = $conn->prepare("SELECT * FROM courses WHERE id = ? AND teacher_id = ?");
$stmt->bind_param("ii", $course_id, $teacher_id);
$stmt->execute();
$course = $stmt->get_result()->fetch_assoc();

if (!$course) {
    die("Course not found or access denied.");
}

$message = $_GET['message'] ?? "";
$error = $_GET['error'] ?? "";

// Ensure enrollments table exists
$conn->query("CREATE TABLE IF NOT EXISTS enrollments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    course_id INT NOT NULL,
    enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_enrollment (student_id, course_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Get enrolled students with INNER JOIN
$enrolled_students = [];
$sql = "SELECT u.id, u.fullname, u.username 
        FROM enrollments e 
        INNER JOIN users u ON u.id = e.student_id 
        WHERE e.course_id = " . intval($course_id) . " 
        ORDER BY u.fullname ASC";

$result = $conn->query($sql);

if ($result === false) {
    error_log("Enrollments query error for course $course_id: " . $conn->error);
    $error = "Database error: " . htmlspecialchars($conn->error);
} else {
    while ($row = $result->fetch_assoc()) {
        $enrolled_students[] = $row;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Enroll Students - <?php echo htmlspecialchars($course['title'] ?? 'Course'); ?></title>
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
        .form-control, .form-select {
            border-radius: 6px;
            border: 1px solid #dee2e6;
        }
        .form-control:focus, .form-select:focus {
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
        .student-item {
            background: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 12px;
            border-left: 4px solid var(--success);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .student-item:hover {
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }
        .student-info h5 {
            margin: 0 0 5px 0;
            color: #1f2937;
            font-weight: 600;
        }
        .student-info small {
            color: #6b7280;
        }
        .student-actions {
            display: flex;
            gap: 8px;
        }
        .table {
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }
        .table thead {
            background: var(--light-bg);
        }
        .table th {
            border: none;
            color: #1f2937;
            font-weight: 600;
            padding: 15px;
        }
        .table td {
            padding: 15px;
            border: none;
            border-bottom: 1px solid #e5e7eb;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar">
        <div class="container">
            <a href="/capstone/pages/teacher/course.php?id=<?php echo $course_id; ?>" class="back-btn">
                <i class="fas fa-arrow-left"></i> Back to Course
            </a>
            <h5 style="margin-top: 10px;"><i class="fas fa-user-plus"></i> Enrolled Students - <?php echo htmlspecialchars($course['title'] ?? 'Course'); ?></h5>
        </div>
    </nav>

    <div class="container">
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

        <!-- Enrolled Students List -->
        <div class="section-header">
            <h2><i class="fas fa-users"></i> Enrolled Students (<?php echo count($enrolled_students); ?>)</h2>
        </div>

        <?php if (empty($enrolled_students)): ?>
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i> No students enrolled yet.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Username</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($enrolled_students as $student): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($student['fullname'] ?? 'Unknown'); ?></strong>
                                </td>
                                <td><?php echo htmlspecialchars($student['username'] ?? 'N/A'); ?></td>
                                <td>
                                    <a href="/capstone/handlers/unenroll_student.php?student_id=<?php echo $student['id']; ?>&course_id=<?php echo $course_id; ?>" 
                                       class="btn btn-sm btn-danger" 
                                       onclick="return confirm('Unenroll this student?')">
                                        <i class="fas fa-trash"></i> Unenroll
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
