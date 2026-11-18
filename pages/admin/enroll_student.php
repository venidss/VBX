<?php
session_start();
include __DIR__ . '/../../config/db.php';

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
$sql = "SELECT u.id, u.fullname, u.username, u.student_number, u.grade_section, u.email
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

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="enrolled-students-course-' . (int) $course_id . '.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Full Name', 'Username', 'LRN', 'Grade & Section', 'Email']);
    foreach ($enrolled_students as $student) {
        $cells = array_map(static function ($value) {
            $value = (string) ($value ?? '');
            return preg_match('/^[=+@\-\t\r]/', $value) ? "'" . $value : $value;
        }, [$student['fullname'], $student['username'], $student['student_number'], $student['grade_section'], $student['email']]);
        fputcsv($output, $cells);
    }
    fclose($output);
    exit();
}

// Fetch other courses owned by this teacher for transfer options
$other_courses = [];
$stmt_courses = $conn->prepare("SELECT id, course_name, code FROM courses WHERE teacher_id = ? AND id != ? ORDER BY course_name ASC");
$stmt_courses->bind_param("ii", $teacher_id, $course_id);
if ($stmt_courses->execute()) {
    $res_courses = $stmt_courses->get_result();
    while ($c_row = $res_courses->fetch_assoc()) {
        $other_courses[] = $c_row;
    }
}
$stmt_courses->close();
?>
<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Enrolled Students - <?php echo htmlspecialchars($course['course_name'] ?? 'Course'); ?></title>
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
        .form-select {
            border-radius: 8px;
            border: 1.5px solid #E5E7EB;
        }

        .form-control:focus,
        .form-select:focus {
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
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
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
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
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
            <a href="<?= BASE_URL ?>pages/teacher/course.php?id=<?php echo $course_id; ?>" class="back-btn">
                <i class="fas fa-arrow-left"></i> Back to Course
            </a>
            <h5 style="margin-top: 10px;"><i class="fas fa-user-plus"></i> Enrolled Students -
                <?php echo htmlspecialchars($course['course_name'] ?? 'Course'); ?>
            </h5>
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
            <a class="btn btn-sm btn-outline-primary" href="?course_id=<?= (int) $course_id ?>&export=csv"><i class="fas fa-download"></i> Export CSV</a>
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
                                    <a href="#"
                                        onclick="openWorkModal(<?php echo $student['id']; ?>, '<?php echo htmlspecialchars(addslashes($student['fullname'])); ?>'); return false;"
                                        class="text-decoration-none fw-bold text-dark">
                                        <?php echo htmlspecialchars($student['fullname'] ?? 'Unknown'); ?>
                                    </a>
                                </td>
                                <td><?php echo htmlspecialchars($student['username'] ?? 'N/A'); ?></td>
                                <td>
                                    <button class="btn btn-sm btn-info text-white m-1"
                                        style="background-color: #6D5BFA; border: none;"
                                        onclick="openWorkModal(<?php echo $student['id']; ?>, '<?php echo htmlspecialchars(addslashes($student['fullname'])); ?>')">
                                        <i class="fas fa-eye"></i> View Work
                                    </button>
                                    <button class="btn btn-sm btn-primary m-1"
                                        onclick="openTransferModal(<?php echo $student['id']; ?>, '<?php echo htmlspecialchars(addslashes($student['fullname'])); ?>')"
                                        <?php echo empty($other_courses) ? 'disabled' : ''; ?>>
                                        <i class="fas fa-random"></i> Transfer
                                    </button>
                                    <a href="<?= BASE_URL ?>handlers/unenroll_student.php?student_id=<?php echo $student['id']; ?>&course_id=<?php echo $course_id; ?>"
                                        class="btn btn-sm btn-danger m-1" onclick="return confirm('Unenroll this student?')">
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

    <div class="modal fade" id="transferModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-random"></i> Transfer Student</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Transfer <strong id="transferStudentName"></strong> to another of your courses:</p>
                    <input type="hidden" id="transferStudentId">
                    <div class="mb-3">
                        <label for="targetCourseSelect" class="form-label">Select Course</label>
                        <select class="form-select" id="targetCourseSelect">
                            <option value="">-- Choose Course --</option>
                            <?php foreach ($other_courses as $oc): ?>
                                <option value="<?php echo $oc['id']; ?>">
                                    <?php echo htmlspecialchars($oc['course_name'] . ' (' . $oc['code'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div id="transferFlash" class="alert d-none"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="confirmTransferBtn" onclick="submitTransfer()">
                        <i class="fas fa-check"></i> Transfer Student
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Student Work Viewer Modal -->
    <div class="modal fade" id="workModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header" style="background: #F8F9FA;">
                    <div>
                        <h5 class="modal-title fw-bold" style="color: #6D5BFA;"><i class="fas fa-graduation-cap"></i>
                            Student Progress</h5>
                        <small class="text-muted" id="workStudentMeta"></small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0">
                    <ul class="nav nav-tabs px-3 pt-2" role="tablist" style="background: #F8F9FA;">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active fw-bold text-muted" id="activities-tab" data-bs-toggle="tab"
                                data-bs-target="#activities-pane" type="button" role="tab" style="outline: none;">
                                <i class="fas fa-tasks"></i> Activities
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link fw-bold text-muted" id="quizzes-tab" data-bs-toggle="tab"
                                data-bs-target="#quizzes-pane" type="button" role="tab">
                                <i class="fas fa-book-open"></i> Quizzes
                            </button>
                        </li>
                    </ul>
                    <div class="tab-content p-4" style="max-height: 60vh; overflow-y: auto;">
                        <div class="tab-pane fade show active" id="activities-pane" role="tabpanel">
                            <div class="text-center py-5" id="activities-loading">
                                <div class="spinner-border text-primary" role="status"></div>
                                <p class="mt-2 text-muted">Loading activities...</p>
                            </div>
                            <div id="activities-list" class="d-none"></div>
                        </div>
                        <div class="tab-pane fade" id="quizzes-pane" role="tabpanel">
                            <div id="quizzes-list"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const BASE_URL = '<?= BASE_URL ?>';
        let transferModalEl;
        let workModalEl;
        document.addEventListener('DOMContentLoaded', function () {
            transferModalEl = new bootstrap.Modal(document.getElementById('transferModal'));
            workModalEl = new bootstrap.Modal(document.getElementById('workModal'));
        });

        function openWorkModal(studentId, studentName) {
            document.getElementById('workStudentMeta').textContent = studentName + ' | Loading info...';

            // Set loading state
            document.getElementById('activities-loading').classList.remove('d-none');
            document.getElementById('activities-list').classList.add('d-none');
            document.getElementById('activities-list').innerHTML = '';
            document.getElementById('quizzes-list').innerHTML = '';

            // Switch to Activities tab first
            const actTab = new bootstrap.Tab(document.getElementById('activities-tab'));
            actTab.show();

            workModalEl.show();

            const course_id = '<?php echo $course_id; ?>';
            fetch(`${BASE_URL}handlers/get_student_work.php?student_id=${studentId}&course_id=${course_id}`)
                .then(r => r.json())
                .then(data => {
                    document.getElementById('activities-loading').classList.add('d-none');
                    document.getElementById('activities-list').classList.remove('d-none');

                    if (data.error) {
                        document.getElementById('workStudentMeta').textContent = 'Error: ' + data.error;
                        return;
                    }

                    // Render metadata
                    const s = data.student;
            document.getElementById('workStudentMeta').textContent = `${s.fullname} (LRN: ${s.student_number || 'N/A'} | Section: ${s.grade_section || 'N/A'})`;

                    // Render activities
                    const actContainer = document.getElementById('activities-list');
                    if (data.activities.length === 0) {
                        actContainer.innerHTML = '<div class="alert alert-info"><i class="fas fa-info-circle"></i> No activities added to this course yet.</div>';
                    } else {
                        let html = '';
                        data.activities.forEach(a => {
                            let badgeClass = 'bg-secondary';
                            let badgeText = 'Not Submitted';
                            if (a.status === 'submitted') {
                                badgeClass = 'bg-primary';
                                badgeText = 'Submitted';
                            } else if (a.status === 'graded') {
                                badgeClass = 'bg-success';
                                badgeText = 'Graded';
                            } else if (a.status === 'resubmit') {
                                badgeClass = 'bg-warning text-dark';
                                badgeText = 'Resubmit';
                            }

                            html += `
                            <div class="card p-3 mb-3 border">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <h6 class="fw-bold mb-0 text-dark">${escapeHtml(a.activity_title)}</h6>
                                    <span class="badge ${badgeClass}">${badgeText}</span>
                                </div>
                                <p class="text-muted small mb-2" style="white-space: pre-line;">${escapeHtml(a.activity_instructions)}</p>
                                
                                ${a.submission_id ? `
                                    <div class="bg-light p-2 rounded mb-2 border-start border-primary border-3 small">
                                        <strong>Submission:</strong><br>
                                        ${a.submission_text ? `<p class="mb-1 text-secondary">${escapeHtml(a.submission_text).replace(/\n/g, '<br>')}</p>` : ''}
                                        ${(() => {
                                            const subUrl = `${BASE_URL}pages/teacher/view_submissions.php?activity_id=${a.activity_id}&course_id=${course_id}#submission-${a.submission_id}`;
                                            const fileUrl = a.submission_file ? `${BASE_URL}${a.submission_file.replace(/^\/+/, '')}` : '';
                                            if (a.submission_file) {
                                                return `
                                                    <div class="mt-1 d-flex flex-wrap gap-1 align-items-center">
                                                        <a href="${subUrl}" target="_blank" class="btn btn-xs btn-outline-primary py-0 px-2 small" style="font-size: 11px;">
                                                            <i class="fas fa-paperclip"></i> View File Link
                                                        </a>
                                                        <a href="${fileUrl}" target="_blank" class="btn btn-xs btn-outline-secondary py-0 px-2 small" style="font-size: 11px;" title="Direct download/view">
                                                            <i class="fas fa-file-download"></i> Direct File
                                                        </a>
                                                    </div>
                                                `;
                                            } else {
                                                return `
                                                    <div class="mt-1">
                                                        <a href="${subUrl}" target="_blank" class="btn btn-xs btn-outline-primary py-0 px-2 small" style="font-size: 11px;">
                                                            <i class="fas fa-eye"></i> View Submission
                                                        </a>
                                                    </div>
                                                `;
                                            }
                                        })()}
                                        <div class="text-muted small mt-2">
                                            Submitted: ${new Date(a.submission_date).toLocaleString()}
                                        </div>
                                    </div>
                                ` : ''}

                                ${a.grade !== null ? `
                                    <div class="bg-light p-2 rounded border-start border-success border-3 small mt-1">
                                        <strong>Grade: <span class="text-success">${a.grade}%</span></strong>
                                        ${a.feedback ? `<br><small class="text-secondary">Feedback: ${escapeHtml(a.feedback)}</small>` : ''}
                                    </div>
                                ` : ''}
                                
                                ${a.submission_id ? `
                                    <div class="mt-2 text-end">
                                        <a href="${BASE_URL}pages/teacher/view_submissions.php?activity_id=${a.activity_id}&course_id=${course_id}#submission-${a.submission_id}" target="_blank" class="btn btn-sm btn-outline-secondary py-1 px-2 me-1" style="font-size: 11px;">
                                            <i class="fas fa-list-ul"></i> Submissions
                                        </a>
                                        <a href="${BASE_URL}pages/teacher/grade_activity.php?submission_id=${a.submission_id}&return_url=${encodeURIComponent(window.location.href)}" class="btn btn-sm btn-primary py-1 px-2" style="font-size: 11px;">
                                            <i class="fas fa-edit"></i> ${a.grade !== null ? 'Update Grade' : 'Grade Assignment'}
                                        </a>
                                    </div>
                                ` : ''}
                            </div>`;
                        });
                        actContainer.innerHTML = html;
                    }

                    // Render quizzes
                    const quizContainer = document.getElementById('quizzes-list');
                    if (data.quizzes.length === 0) {
                        quizContainer.innerHTML = '<div class="alert alert-info"><i class="fas fa-info-circle"></i> No quizzes added to this course yet.</div>';
                    } else {
                        let html = '';
                        // Group by quiz_id to show best attempt or all attempts cleanly
                        const quizzesMap = {};
                        data.quizzes.forEach(q => {
                            if (!quizzesMap[q.quiz_id]) {
                                quizzesMap[q.quiz_id] = {
                                    title: q.quiz_title,
                                    attempts: []
                                };
                            }
                            if (q.attempt_id) {
                                quizzesMap[q.quiz_id].attempts.push({
                                    score: q.quiz_score,
                                    total: q.quiz_total_questions,
                                    date: q.quiz_submission_date
                                });
                            }
                        });

                        Object.keys(quizzesMap).forEach(key => {
                            const q = quizzesMap[key];
                            html += `
                            <div class="card p-3 mb-3 border">
                                <h6 class="fw-bold mb-2 text-dark">${escapeHtml(q.title)}</h6>
                                
                                ${q.attempts.length === 0 ? `
                                    <span class="text-muted small"><i class="far fa-circle"></i> No attempts yet.</span>
                                ` : `
                                    <div class="small">
                                        <strong>Attempts (${q.attempts.length}):</strong>
                                        <ul class="list-unstyled mb-0 mt-1">
                                            ${q.attempts.map((att, index) => {
                                const pct = att.total > 0 ? Math.round((att.score / att.total) * 100) : 0;
                                return `
                                                    <li class="py-1 border-bottom d-flex justify-content-between align-items-center">
                                                        <span>Attempt #${q.attempts.length - index}: <span class="fw-bold text-primary">${att.score}/${att.total}</span> (${pct}%)</span>
                                                        <span class="text-muted small" style="font-size: 11px;">Completed: ${new Date(att.date).toLocaleString()}</span>
                                                    </li>
                                                `;
                            }).join('')}
                                        </ul>
                                    </div>
                                `}
                            </div>`;
                        });
                        quizContainer.innerHTML = html;
                    }
                })
                .catch(err => {
                    document.getElementById('activities-loading').classList.add('d-none');
                    document.getElementById('activities-list').classList.remove('d-none');
                    document.getElementById('activities-list').innerHTML = '<div class="alert alert-danger">Error loading student data.</div>';
                });
        }

        function escapeHtml(str) {
            if (!str) return '';
            return str
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;")
                .replace(/'/g, "&#039;");
        }

        function openTransferModal(studentId, studentName) {
            document.getElementById('transferStudentId').value = studentId;
            document.getElementById('transferStudentName').textContent = studentName;
            document.getElementById('targetCourseSelect').value = '';

            const flash = document.getElementById('transferFlash');
            flash.className = 'alert d-none';
            flash.textContent = '';

            const btn = document.getElementById('confirmTransferBtn');
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-check"></i> Transfer Student';

            transferModalEl.show();
        }

        function submitTransfer() {
            const studentId = document.getElementById('transferStudentId').value;
            const targetCourseId = document.getElementById('targetCourseSelect').value;
            const fromCourseId = '<?php echo $course_id; ?>';

            if (!targetCourseId) {
                const flash = document.getElementById('transferFlash');
                flash.className = 'alert alert-danger';
                flash.textContent = 'Please select a destination course.';
                return;
            }

            const btn = document.getElementById('confirmTransferBtn');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Transferring...';

            const fd = new FormData();
            fd.append('student_id', studentId);
            fd.append('from_course_id', fromCourseId);
            fd.append('to_course_id', targetCourseId);

            fetch(`${BASE_URL}handlers/transfer_student.php`, {
                method: 'POST',
                body: fd
            })
                .then(r => r.json())
                .then(data => {
                    const flash = document.getElementById('transferFlash');
                    if (data.success) {
                        flash.className = 'alert alert-success';
                        flash.textContent = data.message;
                        setTimeout(() => {
                            transferModalEl.hide();
                            location.reload();
                        }, 1200);
                    } else {
                        flash.className = 'alert alert-danger';
                        flash.textContent = data.message || 'Error occurred during transfer.';
                        btn.disabled = false;
                        btn.innerHTML = '<i class="fas fa-check"></i> Transfer Student';
                    }
                })
                .catch(() => {
                    const flash = document.getElementById('transferFlash');
                    flash.className = 'alert alert-danger';
                    flash.textContent = 'Network error. Please try again.';
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-check"></i> Transfer Student';
                });
        }
    </script>
</body>

</html>
