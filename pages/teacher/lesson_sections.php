<?php
session_start();
include __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: /capstone/pages/auth/login.php");
    exit();
}

$message = '';
$msg_type = 'success';

// ── Handle POST: Add Section ────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_section'])) {
    $ln = (int) ($_POST['lesson_number'] ?? 0);
    $sn = (int) ($_POST['section_number'] ?? 0);
    $ttl = trim($_POST['title'] ?? '');
    $ct = trim($_POST['content_text'] ?? '');
    $pdf = trim($_POST['pdf_path'] ?? '');
    $ord = (int) ($_POST['sort_order'] ?? 0);

    if ($ln && $sn && $ttl) {
        $stmt = $conn->prepare("INSERT INTO lesson_sections (lesson_number, section_number, title, content_text, pdf_path, sort_order) VALUES (?,?,?,?,?,?)");
        $stmt->bind_param("iisssi", $ln, $sn, $ttl, $ct, $pdf, $ord);
        if ($stmt->execute()) {
            $message = "Section added successfully!";
        } else {
            $message = "Error: " . $stmt->error;
            $msg_type = 'danger';
        }
        $stmt->close();
    } else {
        $message = "Lesson number, section number, and title are required.";
        $msg_type = 'warning';
    }
}

// ── Handle GET: Delete ──────────────────────────────────────────────────────
if (isset($_GET['delete_id'])) {
    $del_id = (int) $_GET['delete_id'];
    $conn->query("DELETE FROM lesson_sections WHERE id = $del_id");
    header("Location: /capstone/pages/teacher/lesson_sections.php?msg=deleted");
    exit();
}

if (isset($_GET['msg']))
    $message = "Section deleted.";

// ── Fetch all sections ──────────────────────────────────────────────────────
$sections = $conn->query("SELECT ls.*, 
    (SELECT COUNT(*) FROM section_quizzes sq WHERE sq.section_id = ls.id) AS quiz_count
    FROM lesson_sections ls ORDER BY ls.lesson_number, ls.section_number")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Manage Lesson Sections</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #1a73e8;
            --green: #1a5c2a
        }

        body {
            background: #f8f9fa;
            font-family: 'Segoe UI', sans-serif
        }

        .navbar {
            background: #fff;
            box-shadow: 0 2px 8px rgba(0, 0, 0, .08);
            padding: 14px 0
        }

        .navbar h5 {
            margin: 0;
            color: var(--primary);
            font-weight: 700
        }

        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, .07);
            margin-bottom: 20px
        }

        .card-header {
            background: var(--primary);
            color: #fff;
            border-radius: 10px 10px 0 0 !important;
            font-weight: 600;
            padding: 14px 20px
        }

        .section-row {
            background: #fff;
            border-radius: 8px;
            padding: 14px 18px;
            margin-bottom: 10px;
            border-left: 4px solid var(--primary);
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 1px 4px rgba(0, 0, 0, .06)
        }

        .section-row:hover {
            box-shadow: 0 3px 10px rgba(0, 0, 0, .1)
        }

        .btn-primary {
            background: var(--primary);
            border: none
        }

        .btn-primary:hover {
            background: #1557b0
        }

        textarea {
            resize: vertical;
            min-height: 150px
        }

        .lesson-badge {
            background: #dbeafe;
            color: #1e40af;
            font-size: .72rem;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 20px;
            margin-right: 6px
        }

        .sec-badge {
            background: #dcfce7;
            color: var(--green);
            font-size: .72rem;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 20px
        }
    </style>
</head>

<body>
    <nav class="navbar">
        <div class="container d-flex align-items-center justify-content-between">
            <a href="/capstone/pages/teacher/dashboard.php" class="text-decoration-none text-primary me-3"><i
                    class="fas fa-arrow-left"></i> Back</a>
            <h5><i class="fas fa-layer-group me-2"></i>Manage Lesson Sections</h5>
            <div class="d-flex gap-2">
                <a href="/capstone/views/section_quiz_scores.php" class="btn btn-sm btn-outline-primary"><i
                        class="fas fa-chart-bar me-1"></i>View Scores</a>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <?php if ($message): ?>
            <div class="alert alert-<?= $msg_type ?> alert-dismissible fade show">
                <?= htmlspecialchars($message) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Add Section Form -->
        <div class="card">
            <div class="card-header"><i class="fas fa-plus me-2"></i>Add New Lesson Section</div>
            <div class="card-body">
                <form method="POST">
                    <div class="row g-3">
                        <div class="col-md-2">
                            <label class="form-label fw-semibold">Lesson #</label>
                            <input type="number" name="lesson_number" class="form-control" min="1" required
                                placeholder="e.g. 1">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-semibold">Section #</label>
                            <input type="number" name="section_number" class="form-control" min="1" required
                                placeholder="e.g. 1">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Section Title</label>
                            <input type="text" name="title" class="form-control" required
                                placeholder="e.g. Section 1: Installing Visual Studio">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-semibold">Sort Order</label>
                            <input type="number" name="sort_order" class="form-control" value="0">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Content (HTML allowed)</label>
                            <textarea name="content_text" class="form-control"
                                placeholder="Lesson content goes here — HTML tags supported for formatting."></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">PDF Path (optional)</label>
                            <input type="text" name="pdf_path" class="form-control"
                                placeholder="e.g. Lectures/Chapter_1.pdf">
                            <small class="text-muted">Relative path from the capstone root. Leave blank if no
                                PDF.</small>
                        </div>
                        <div class="col-12">
                            <button type="submit" name="add_section" class="btn btn-primary"><i
                                    class="fas fa-save me-1"></i>Save Section</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Existing Sections -->
        <h5 class="fw-bold mb-3"><i class="fas fa-list me-2 text-primary"></i>All Sections (
            <?= count($sections) ?>)
        </h5>
        <?php if (empty($sections)): ?>
            <div class="alert alert-warning"><i class="fas fa-exclamation-triangle me-2"></i>No sections yet. Add one above
                or run <code>setup_sections_tables.php</code> to seed demo data.</div>
        <?php else: ?>
            <?php $cur_lesson = null;
            foreach ($sections as $s): ?>
                <?php if ($s['lesson_number'] !== $cur_lesson):
                    $cur_lesson = $s['lesson_number']; ?>
                    <h6 class="text-muted mt-3 mb-2" style="font-size:.8rem;letter-spacing:.05em;text-transform:uppercase">LESSON
                        <?= $s['lesson_number'] ?>
                    </h6>
                <?php endif; ?>
                <div class="section-row">
                    <div>
                        <span class="lesson-badge">L
                            <?= $s['lesson_number'] ?>
                        </span>
                        <span class="sec-badge">S
                            <?= $s['section_number'] ?>
                        </span>
                        <span class="fw-semibold ms-1">
                            <?= htmlspecialchars($s['title']) ?>
                        </span>
                        <?php if ($s['pdf_path']): ?>
                            <span class="badge bg-secondary ms-2" style="font-size:.65rem"><i
                                    class="fas fa-file-pdf me-1"></i>PDF</span>
                        <?php endif; ?>
                        <span class="badge bg-info text-dark ms-2" style="font-size:.65rem"><i class="fas fa-question me-1"></i>
                            <?= $s['quiz_count'] ?> quiz
                        </span>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="/capstone/pages/teacher/section_quizzes.php?section_id=<?= $s['id'] ?>"
                            class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-question-circle me-1"></i>Manage Quiz
                        </a>
                        <a href="?delete_id=<?= $s['id'] ?>" class="btn btn-sm btn-outline-danger"
                            onclick="return confirm('Delete this section and all its quizzes?')">
                            <i class="fas fa-trash"></i>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>