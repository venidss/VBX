<?php
session_start();
include __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: " . BASE_URL . "pages/auth/login.php");
    exit();
}

// Redirect to dashboard for now
header("Location: " . BASE_URL . "pages/teacher/dashboard.php");
exit();

$teacher_id = $_SESSION['user_id'];
// Fetch teacher name for sidebar
$uStmt = $conn->prepare("SELECT fullname FROM users WHERE id=?");
$uStmt->bind_param("i", $teacher_id);
$uStmt->execute();
$teacher_name = $uStmt->get_result()->fetch_assoc()['fullname'] ?? 'Teacher';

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
        }

        .pdf-badge {
            background: #fee2e2;
            color: #b91c1c;
            font-size: .7rem;
            font-weight: 700;
            padding: .2rem .6rem;
            border-radius: 20px;
        }

        .sec-badges-group {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            flex-wrap: wrap;
            margin-bottom: 0.25rem;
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

        /* ── MOBILE RESPONSIVE ── */
        @media (max-width: 768px) {

            html,
            body,
            .main {
                height: auto !important;
                overflow: auto !important;
            }

            .content {
                padding: 0.85rem !important;
                overflow: visible !important;
            }

            .section-row {
                flex-direction: column !important;
                align-items: stretch !important;
                gap: 0.75rem !important;
                padding: 0.85rem 1rem !important;
            }

            .section-row>div:first-child {
                display: flex !important;
                flex-direction: column !important;
                align-items: flex-start !important;
                gap: 0.35rem !important;
            }

            .section-row strong {
                margin-left: 0 !important;
                font-size: 0.92rem !important;
                line-height: 1.4 !important;
                word-break: break-word !important;
            }

            .row-actions {
                width: 100% !important;
            }

            .row-actions .btn-secondary {
                width: 100% !important;
                justify-content: center !important;
                padding: 0.55rem !important;
            }
        }
    </style>
</head>

<body>
    <div class="main">
        <div class="topbar">
            <div class="topbar-left">
                <h1>Lesson Sections</h1>
                <p>Interactive Curriculum & Assessment Quizzes</p>
            </div>
            <a href="<?= BASE_URL ?>pages/auth/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i>
                Logout</a>
        </div>
        <div class="content">

            <!-- Sections list -->
            <div class="panel">
                <div class="panel-header"
                    style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:0.5rem;">
                    <h3><i class="fas fa-list"></i> Built-in Curriculum Sections (<?= count($sections) ?>)</h3>
                    <a href="<?= BASE_URL ?>views/section_quiz_scores.php" class="btn-secondary btn-sm"><i
                            class="fas fa-chart-bar"></i> View Scores</a>
                </div>
                <div class="panel-body">
                    <?php if (empty($sections)): ?>
                        <div class="empty-state"><i class="fas fa-layer-group"></i>
                            <p>No sections found in curriculum database.</p>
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
                                <div style="flex:1;">
                                    <div class="sec-badges-group">
                                        <span class="lesson-badge">L<?= $s['lesson_number'] ?></span>
                                        <span class="sec-badge">S<?= $s['section_number'] ?></span>
                                        <?php if ($s['pdf_path']): ?><span class="pdf-badge"><i class="fas fa-file-pdf"></i>
                                                PDF</span><?php endif; ?>
                                        <span class="quiz-badge"><i class="fas fa-question"></i> <?= $s['quiz_count'] ?>
                                            quiz</span>
                                    </div>
                                    <div>
                                        <strong
                                            style="font-size:.9rem;color:#14172B"><?= htmlspecialchars($s['title']) ?></strong>
                                    </div>
                                </div>
                                <div class="row-actions">
                                    <a href="<?= BASE_URL ?>pages/teacher/section_quizzes.php?section_id=<?= $s['id'] ?>"
                                        class="btn-secondary btn-sm"><i class="fas fa-question-circle"></i> Manage Quiz</a>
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