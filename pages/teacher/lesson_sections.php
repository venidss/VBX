<?php
session_start();
include __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: " . BASE_URL . "pages/auth/login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
// Fetch teacher name for sidebar
$uStmt = $conn->prepare("SELECT fullname FROM users WHERE id=?");
$uStmt->bind_param("i", $teacher_id);
$uStmt->execute();
$teacher_name = $uStmt->get_result()->fetch_assoc()['fullname'] ?? 'Teacher';

$message = '';
$msg_type = 'success';

// Handle POST: Add Section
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
            $msg_type = 'error';
        }
        $stmt->close();
    } else {
        $message = "Lesson number, section number, and title are required.";
        $msg_type = 'error';
    }
}

// Handle GET: Delete
if (isset($_GET['delete_id'])) {
    $del_id = (int) $_GET['delete_id'];
    $conn->query("DELETE FROM lesson_sections WHERE id = $del_id");
    header("Location: " . BASE_URL . "pages/teacher/lesson_sections.php?msg=deleted");
    exit();
}
if (isset($_GET['msg']))
    $message = "Section deleted.";

// Fetch all sections
$sections = $conn->query("SELECT ls.*, (SELECT COUNT(*) FROM section_quizzes sq WHERE sq.section_id = ls.id) AS quiz_count FROM lesson_sections ls ORDER BY ls.lesson_number, ls.section_number")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Lesson Sections – VB Explorer</title>
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <style>
        html,
        body {
            height: 100%
        }

        .main {
            height: 100vh;
            display: flex;
            flex-direction: column
        }

        .topbar {
            flex-shrink: 0
        }

        .content {
            flex: 1;
            padding: 1.25rem 1.75rem;
            overflow-y: auto
        }

        .section-row {
            background: #fff;
            border-radius: 11px;
            border: 1.5px solid #E6E9FF;
            padding: 1rem 1.25rem;
            margin-bottom: .75rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            box-shadow: 0 1px 4px rgba(106, 90, 224, .04);
            transition: all .2s
        }

        .section-row:hover {
            border-color: #7B61FF;
            box-shadow: 0 4px 14px rgba(106, 90, 224, .1)
        }

        .lesson-badge {
            background: #EDE9FE;
            color: #6A5AE0;
            font-size: .72rem;
            font-weight: 700;
            padding: .2rem .6rem;
            border-radius: 20px;
            margin-right: 5px
        }

        .sec-badge {
            background: #DCFCE7;
            color: #16a34a;
            font-size: .72rem;
            font-weight: 700;
            padding: .2rem .6rem;
            border-radius: 20px
        }

        .quiz-badge {
            background: #F3F0FF;
            color: #6A5AE0;
            font-size: .7rem;
            font-weight: 700;
            padding: .2rem .6rem;
            border-radius: 20px;
            margin-left: 6px
        }

        .pdf-badge {
            background: #fee2e2;
            color: #b91c1c;
            font-size: .7rem;
            font-weight: 700;
            padding: .2rem .6rem;
            border-radius: 20px;
            margin-left: 6px
        }

        .row3 {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: .75rem
        }

        .row2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: .75rem
        }

        .row-actions {
            display: flex;
            gap: .5rem;
            flex-shrink: 0
        }

        .lesson-group-label {
            font-size: .75rem;
            font-weight: 700;
            color: #9ca3af;
            text-transform: uppercase;
            letter-spacing: .06em;
            margin: 1rem 0 .5rem;
            padding-bottom: .3rem;
            border-bottom: 1px solid #E6E9FF
        }
    </style>
</head>

<body>
    <div class="main">
        <div class="topbar">
            <div class="topbar-left">
                <h1>Lesson Sections</h1>
                <p>Manage all lesson sections and quizzes</p>
            </div>
            <a href="<?= BASE_URL ?>pages/auth/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i>
                Logout</a>
        </div>
        <div class="content">

            <?php if ($message): ?>
                <div class="flash <?= $msg_type ?>"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>

            <!-- Add form -->
            <div class="panel" style="margin-bottom:1.25rem">
                <div class="panel-header">
                    <h3><i class="fas fa-plus"></i> Add New Lesson Section</h3>
                    <a href="<?= BASE_URL ?>views/section_quiz_scores.php" class="btn-secondary btn-sm"><i
                            class="fas fa-chart-bar"></i> View Scores</a>
                </div>
                <div class="panel-body">
                    <form method="POST">
                        <div class="row3" style="margin-bottom:.75rem">
                            <div class="form-group" style="margin:0">
                                <label class="form-label">Lesson #</label>
                                <input type="number" name="lesson_number" class="form-control" min="1" required
                                    placeholder="e.g. 1">
                            </div>
                            <div class="form-group" style="margin:0">
                                <label class="form-label">Section #</label>
                                <input type="number" name="section_number" class="form-control" min="1" required
                                    placeholder="e.g. 1">
                            </div>
                            <div class="form-group" style="margin:0">
                                <label class="form-label">Sort Order</label>
                                <input type="number" name="sort_order" class="form-control" value="0">
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Section Title</label>
                            <input type="text" name="title" class="form-control" required
                                placeholder="e.g. Section 1: Installing Visual Studio">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Content <span style="color:#9ca3af;font-weight:400">(HTML
                                    allowed)</span></label>
                            <textarea name="content_text" class="form-control" rows="5"
                                placeholder="Lesson content here — HTML tags supported for formatting."></textarea>
                        </div>
                        <div class="form-group">
                            <label class="form-label">PDF Path <span
                                    style="color:#9ca3af;font-weight:400">(optional)</span></label>
                            <input type="text" name="pdf_path" class="form-control"
                                placeholder="e.g. Lectures/Chapter_1.pdf">
                            <small style="color:#9ca3af;font-size:.75rem">Relative path from the capstone root. Leave
                                blank if no PDF.</small>
                        </div>
                        <button type="submit" name="add_section" class="btn-primary"><i class="fas fa-save"></i> Save
                            Section</button>
                    </form>
                </div>
            </div>

            <!-- Sections list -->
            <div class="panel">
                <div class="panel-header">
                    <h3><i class="fas fa-list"></i> All Sections (<?= count($sections) ?>)</h3>
                </div>
                <div class="panel-body">
                    <?php if (empty($sections)): ?>
                        <div class="empty-state"><i class="fas fa-layer-group"></i>
                            <p>No sections yet. Add one above.</p>
                        </div>
                    <?php else:
                        $cur_lesson = null;
                        foreach ($sections as $s):
                            if ($s['lesson_number'] !== $cur_lesson) {
                                $cur_lesson = $s['lesson_number'];
                                echo '<div class="lesson-group-label">Lesson ' . $s['lesson_number'] . '</div>';
                            }
                            ?>
                            <div class="section-row">
                                <div>
                                    <span class="lesson-badge">L<?= $s['lesson_number'] ?></span>
                                    <span class="sec-badge">S<?= $s['section_number'] ?></span>
                                    <strong
                                        style="margin-left:6px;font-size:.88rem;color:#14172B"><?= htmlspecialchars($s['title']) ?></strong>
                                    <?php if ($s['pdf_path']): ?><span class="pdf-badge"><i class="fas fa-file-pdf"></i>
                                            PDF</span><?php endif; ?>
                                    <span class="quiz-badge"><i class="fas fa-question"></i> <?= $s['quiz_count'] ?> quiz</span>
                                </div>
                                <div class="row-actions">
                                    <a href="<?= BASE_URL ?>pages/teacher/section_quizzes.php?section_id=<?= $s['id'] ?>"
                                        class="btn-secondary btn-sm"><i class="fas fa-question-circle"></i> Manage Quiz</a>
                                    <a href="?delete_id=<?= $s['id'] ?>" class="btn-danger btn-sm"
                                        onclick="return confirm('Delete this section and all its quizzes?')"><i
                                            class="fas fa-trash"></i></a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</body>

</html>