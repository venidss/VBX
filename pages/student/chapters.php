<?php
session_start();
include __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: " . BASE_URL . "pages/auth/login.php");
    exit();
}

$student_id = $_SESSION['user_id'];
$course_id = $_GET['course_id'] ?? null;

if (!$course_id) {
    header("Location: " . BASE_URL . "pages/student/dashboard.php");
    exit();
}

// Check enrollment
$stmt = $conn->prepare("SELECT * FROM enrollments WHERE student_id = ? AND course_id = ?");
$stmt->bind_param("ii", $student_id, $course_id);
$stmt->execute();
$enrollment = $stmt->get_result();

if ($enrollment->num_rows === 0) {
    header("Location: " . BASE_URL . "pages/student/dashboard.php");
    exit();
}

// Fetch course name
$course_stmt = $conn->prepare("SELECT course_name FROM courses WHERE id = ?");
$course_stmt->bind_param("i", $course_id);
$course_stmt->execute();
$course_result = $course_stmt->get_result();
$course = $course_result->fetch_assoc();

// ── Chapter locking logic ────────────────────────────────────────────────────
// A chapter is "complete" when the student has passed the quiz in EVERY section
// of that lesson. Chapter N unlocks as soon as Chapter N-1 is complete.
// Chapter 1 is always accessible.

// Fetch all lessons grouped by lesson_number (= chapter number in this app)
$all_lessons_stmt = $conn->prepare(
    "SELECT ls.lesson_number, ls.section_number, ls.id AS section_id, MIN(sq.id) AS quiz_id
     FROM lesson_sections ls
     LEFT JOIN section_quizzes sq ON sq.section_id = ls.id
     GROUP BY ls.id
     ORDER BY ls.lesson_number, ls.section_number"
);
$all_lessons_stmt->execute();
$all_lessons_rows = $all_lessons_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$all_lessons_stmt->close();

// Fetch all quiz attempts the student has passed
$passed_stmt = $conn->prepare(
    "SELECT sqa.section_quiz_id
     FROM section_quiz_attempts sqa
     WHERE sqa.student_id = ? AND sqa.passed = 1"
);
$passed_stmt->bind_param("i", $student_id);
$passed_stmt->execute();
$passed_rows = $passed_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$passed_stmt->close();
$passed_quiz_ids = array_column($passed_rows, 'section_quiz_id');

// Build per-chapter status: [ lesson_number => ['total_sections'=>N, 'passed_all'=>bool] ]
$chapter_status = [];
$completed_sections = [];
foreach ($all_lessons_rows as $r) {
    $ln = (int) $r['lesson_number'];
    if (!isset($chapter_status[$ln])) {
        $chapter_status[$ln] = ['total' => 0, 'passed' => 0];
    }
    // Only count sections that actually have a quiz
    if ($r['quiz_id']) {
        $chapter_status[$ln]['total']++;
        if (in_array((int) $r['quiz_id'], $passed_quiz_ids)) {
            $chapter_status[$ln]['passed']++;
            $completed_sections[$ln][(int) $r['section_number']] = true;
        }
    }
}

// Determine which chapters are unlocked (sequential gate)
// chapter_unlocked[N] = true means the student may view chapter N
$chapter_unlocked = [];
$max_chapter = empty($chapter_status) ? 1 : max(array_keys($chapter_status));
for ($ch = 1; $ch <= $max_chapter; $ch++) {
    if ($ch === 1) {
        $chapter_unlocked[$ch] = true; // Always open
    } else {
        $prev = $ch - 1;
        $prev_total = $chapter_status[$prev]['total'] ?? 0;
        $prev_passed = $chapter_status[$prev]['passed'] ?? 0;
        // Unlock if ALL quiz-bearing sections in all previous chapters are passed
        // (or if the previous chapter has NO quiz sections — treat as complete)
        $chapter_unlocked[$ch] = !empty($chapter_unlocked[$prev]) && ($prev_total === 0 || $prev_passed >= $prev_total);
    }
}
?>

<?php
// sidebar needs these vars
$u = $conn->prepare("SELECT fullname, grade_section FROM users WHERE id=?");
$u->bind_param("i", $student_id);
$u->execute();
$uRow = $u->get_result()->fetch_assoc();
$student_name = $uRow['fullname'] ?? 'Student';
$student_sec = $uRow['grade_section'] ?? '';
$nameParts = explode(' ', trim($student_name));
$initials = strtoupper(substr($nameParts[0], 0, 1) . (isset($nameParts[1]) ? substr($nameParts[1], 0, 1) : ''));
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Chapters – <?= htmlspecialchars($course['course_name']) ?></title>
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <style>
        /* Layout override for this page — scrollable content */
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

        /* Course breadcrumb banner */
        .ch-banner {
            background: linear-gradient(135deg, #6A5AE0, #4F8CFF);
            border-radius: 13px;
            padding: 1.25rem 1.5rem;
            margin-bottom: 1.25rem;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: .75rem
        }

        .ch-banner h1 {
            font-size: 1.15rem;
            font-weight: 700;
            margin: 0
        }

        .ch-banner p {
            font-size: .8rem;
            opacity: .8;
            margin: .2rem 0 0
        }

        .ch-back {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            background: rgba(255, 255, 255, .18);
            border: 1px solid rgba(255, 255, 255, .25);
            color: #fff;
            text-decoration: none;
            font-size: .8rem;
            font-weight: 600;
            padding: .4rem .9rem;
            border-radius: 8px;
            transition: background .2s
        }

        .ch-back:hover {
            background: rgba(255, 255, 255, .3);
            color: #fff
        }

        /* Chapter accordion */
        .chapter-section {
            background: #fff;
            border-radius: 13px;
            margin-bottom: 1rem;
            box-shadow: 0 2px 10px rgba(106, 90, 224, .08);
            overflow: hidden;
            border: 1.5px solid #E6E9FF
        }

        .chapter-header {
            padding: 1rem 1.25rem;
            background: #fff;
            cursor: pointer;
            transition: background .2s;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1.5px solid #E6E9FF;
            user-select: none
        }

        .chapter-header:hover {
            background: #FAFAFF
        }

        .chapter-header.open {
            background: #F3F0FF;
            border-bottom-color: #E6E9FF
        }

        .ch-left {
            display: flex;
            align-items: center;
            gap: .85rem
        }

        .ch-num {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: linear-gradient(135deg, #6A5AE0, #4F8CFF);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: .85rem;
            font-weight: 700;
            color: #fff;
            flex-shrink: 0
        }

        .ch-title {
            font-size: .92rem;
            font-weight: 700;
            color: #14172B
        }

        .ch-chevron {
            font-size: .75rem;
            color: #5A5980;
            transition: transform .3s
        }

        .chapter-header.open .ch-chevron {
            transform: rotate(90deg)
        }

        .ch-badge {
            font-size: .7rem;
            font-weight: 700;
            background: #F3F0FF;
            color: #6A5AE0;
            padding: .2rem .6rem;
            border-radius: 20px
        }

        /* Topic list */
        .topic-list {
            list-style: none;
            padding: 0;
            margin: 0
        }

        .topic-item {
            padding: .8rem 1.25rem;
            border-bottom: 1px solid #FAFAFF;
            display: flex;
            align-items: flex-start;
            gap: .75rem;
            transition: background .18s
        }

        .topic-item:last-child {
            border: none
        }

        .topic-item:hover {
            background: #FAFAFF
        }

        .topic-icon {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: .78rem;
            flex-shrink: 0;
            margin-top: .1rem
        }

        .ti-lesson {
            background: #F3F0FF;
            color: #6A5AE0
        }

        .ti-sub {
            background: #f3f4f6;
            color: #6b7280
        }

        .ti-code {
            background: #fef9c3;
            color: #b45309
        }

        .topic-title {
            font-size: .84rem;
            font-weight: 600;
            color: #14172B;
            line-height: 1.4
        }

        .topic-complete-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            margin-left: 6px;
            padding: 2px 7px;
            border-radius: 20px;
            background: #dcfce7;
            color: #166534;
            font-size: .62rem;
            font-weight: 700;
            vertical-align: middle
        }

        .topic-description {
            font-size: .75rem;
            color: #5A5980;
            margin-top: .15rem;
            line-height: 1.4
        }

        .topic-item a {
            text-decoration: none;
            color: inherit
        }

        .topic-item a:hover .topic-title {
            color: #7B61FF
        }

        /* PDF Modal */
        .pdf-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, .55);
            z-index: 1000;
            align-items: center;
            justify-content: center
        }

        .pdf-overlay.show {
            display: flex
        }

        .pdf-box {
            background: #fff;
            border-radius: 14px;
            overflow: hidden;
            width: 92vw;
            height: 88vh;
            display: flex;
            flex-direction: column;
            box-shadow: 0 20px 60px rgba(0, 0, 0, .3)
        }

        .pdf-header {
            padding: .85rem 1.25rem;
            background: linear-gradient(135deg, #6A5AE0, #4F8CFF);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-shrink: 0
        }

        .pdf-header h5 {
            font-size: .9rem;
            font-weight: 700;
            margin: 0;
            flex: 1;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            margin-right: 1rem
        }

        .pdf-close {
            background: rgba(255, 255, 255, .2);
            border: none;
            color: #fff;
            width: 30px;
            height: 30px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0
        }

        .pdf-close:hover {
            background: rgba(255, 255, 255, .35)
        }

        .pdf-body {
            flex: 1;
            position: relative;
            background: #e5e7eb
        }

        .pdf-body iframe {
            width: 100%;
            height: 100%;
            border: none
        }

        .pdf-loading {
            position: absolute;
            inset: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background: #f9fafb;
            gap: .75rem;
            font-size: .85rem;
            color: #9ca3af
        }

        .pdf-spinner {
            width: 36px;
            height: 36px;
            border: 3px solid #E6E9FF;
            border-top-color: #6A5AE0;
            border-radius: 50%;
            animation: spin .7s linear infinite
        }

        @keyframes spin {
            to {
                transform: rotate(360deg)
            }
        }

        .pdf-error {
            position: absolute;
            inset: 0;
            display: none;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background: #fef2f2;
            gap: .5rem;
            text-align: center;
            padding: 2rem
        }

        .pdf-error i {
            font-size: 2rem;
            color: #b91c1c
        }

        .pdf-error p {
            font-size: .83rem;
            color: #6b7280;
            margin: .25rem 0 0
        }

        /* ── Locked chapter styles ── */
        .chapter-header.locked-ch {
            cursor: not-allowed;
            opacity: .7;
            background: #f9fafb;
        }

        .chapter-header.locked-ch:hover {
            background: #f9fafb;
        }

        .ch-num.locked-num {
            background: linear-gradient(135deg, #9ca3af, #d1d5db);
        }

        .ch-lock-badge {
            display: inline-flex;
            align-items: center;
            gap: .35rem;
            font-size: .7rem;
            font-weight: 700;
            background: #FEF3C7;
            color: #92400E;
            padding: .2rem .65rem;
            border-radius: 20px;
        }

        .chapter-locked-body {
            padding: 1.5rem 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            background: #FAFAFF;
            border-top: 1px solid #E6E9FF;
        }

        .chapter-locked-body .lock-icon-big {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            background: #FEF3C7;
            color: #D97706;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            flex-shrink: 0;
        }

        .chapter-locked-body p {
            font-size: .83rem;
            color: #5A5980;
            margin: 0;
            line-height: 1.5;
        }

        .chapter-locked-body strong {
            color: #14172B;
            display: block;
            margin-bottom: .2rem;
        }

        /* ── MOBILE RESPONSIVE ── */
        @media (max-width: 768px) {
            .content {
                padding: 0.85rem;
                gap: 0.85rem;
            }

            .topbar {
                padding: 0.85rem 1rem;
            }

            .ch-banner {
                padding: 1.1rem 1.25rem;
                flex-direction: column;
                align-items: flex-start;
                gap: 0.85rem;
                border-radius: 14px;
            }

            .ch-banner h1 {
                font-size: 1.25rem;
            }

            .ch-banner p {
                font-size: 0.8rem;
            }

            .ch-back {
                width: 100%;
                justify-content: center;
                padding: 0.5rem 0.85rem;
                font-size: 0.8rem;
            }

            .chapter-header {
                padding: 0.85rem 1rem;
            }

            .ch-title {
                font-size: 0.95rem;
            }

            .ch-num {
                width: 34px;
                height: 34px;
                font-size: 0.85rem;
            }

            .sec-row {
                padding: 0.75rem 0.9rem;
                flex-direction: column;
                align-items: flex-start;
                gap: 0.65rem;
            }

            .sec-right {
                width: 100%;
                justify-content: space-between;
            }

            .btn-quiz,
            .btn-view-pdf {
                padding: 0.45rem 0.85rem;
                font-size: 0.78rem;
            }
        }
    </style>
</head>

<body>
    <div class="main">
        <div class="topbar">
            <div class="topbar-left">
                <h1>Course Chapters</h1>
                <p><?= htmlspecialchars($course['course_name']) ?></p>
            </div>
        </div>
        <div class="content">

            <!-- Banner -->
            <div class="ch-banner">
                <div>
                    <h1><i class="fas fa-book-open" style="margin-right:.4rem"></i>Course Chapters</h1>
                    <p><?= htmlspecialchars($course['course_name']) ?></p>
                </div>
                <a href="<?= BASE_URL ?>pages/student/course_view.php?id=<?= $course_id ?>" class="ch-back"><i
                        class="fas fa-arrow-left"></i> Back to Course</a>
            </div>

            <?php if (!empty($_SESSION['chapter_alert'])): ?>
                <div class="alert alert-warning alert-dismissible fade show mb-3" role="alert" style="border-radius:12px;font-weight:600;display:flex;align-items:center;gap:10px;">
                    <i class="fas fa-lock" style="font-size:1.1rem;color:#b45309"></i>
                    <div style="flex:1"><?= htmlspecialchars($_SESSION['chapter_alert']) ?></div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php unset($_SESSION['chapter_alert']); ?>
            <?php endif; ?>

            <div class="chapter-section">
                <div class="chapter-header open" data-target="chapter1">
                    <div class="ch-left">
                        <div class="ch-num">1</div>
                        <div class="ch-title">Chapter 1: Installing Visual Studio 2022</div>
                    </div>
                    <div style="display:flex;align-items:center;gap:.75rem">
                        <span class="ch-badge">1 Lesson</span>
                        <i class="fas fa-chevron-right ch-chevron"></i>
                    </div>
                </div>
                <div class="chapter-body" id="chapter1">
                    <ul class="topic-list">
                        <li class="topic-item">
                            <a href="<?= BASE_URL ?>pages/student/lesson.php?lesson=1&section=1&course_id=<?= $course_id ?>"
                                class="text-decoration-none">
                                <div class="topic-icon"
                                    style="background:#F3F0FF;width:30px;height:30px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:.75rem;color:#6A5AE0;flex-shrink:0">
                                    <i class="fas fa-layer-group"></i>
                                </div>
                            </a>
                            <div class="d-inline-block">
                                <a href="<?= BASE_URL ?>pages/student/lesson.php?lesson=1&section=1&course_id=<?= $course_id ?>"
                                    class="text-decoration-none text-dark">
                                    <div class="topic-title">Lesson 1: How to install VB.NET using Visual Studio 2022
                                        <span
                                            style="background:#6A5AE0;color:#fff;font-size:.62rem;font-weight:700;padding:2px 7px;border-radius:20px;margin-left:6px;vertical-align:middle">SECTIONS</span>
                                    </div>
                                </a>
                                <div class="topic-description">Step-by-step guide with section quizzes — you must pass
                                    each section to unlock the next</div>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="chapter-section">
                <?php if (empty($chapter_unlocked[2])): ?>
                    <div class="chapter-header locked-ch">
                        <div class="ch-left">
                            <div class="ch-num locked-num">2</div>
                            <div class="ch-title">Chapter 2: Visual Basic.Net as Programming Language</div>
                        </div>
                        <div style="display:flex;align-items:center;gap:.75rem">
                            <span class="ch-lock-badge"><i class="fas fa-lock"></i> Locked</span>
                        </div>
                    </div>
                    <div class="chapter-locked-body">
                        <div class="lock-icon-big"><i class="fas fa-lock"></i></div>
                        <p><strong>Chapter 2 is locked</strong>Complete all quizzes in Chapter 1 to unlock this chapter.</p>
                    </div>
                <?php else: ?>
                    <div class="chapter-header" data-target="chapter2">
                        <div class="ch-left">
                            <div class="ch-num">2</div>
                            <div class="ch-title">Chapter 2: Visual Basic.Net as Programming Language</div>
                        </div>
                        <div style="display:flex;align-items:center;gap:.75rem">
                            <span class="ch-badge">2 Lessons</span>
                            <i class="fas fa-chevron-right ch-chevron"></i>
                        </div>
                    </div>
                    <div class="chapter-body" id="chapter2" style="display:none">
                        <ul class="topic-list">
                            <!-- Lesson 2 — Sectioned -->
                            <li class="topic-item">
                                <a href="<?= BASE_URL ?>pages/student/lesson.php?lesson=2&section=1&course_id=<?= $course_id ?>"
                                    class="text-decoration-none">
                                    <div class="topic-icon"
                                        style="background:#F3F0FF;width:30px;height:30px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:.75rem;color:#6A5AE0;flex-shrink:0">
                                        <i class="fas fa-layer-group"></i>
                                    </div>
                                </a>
                                <div class="d-inline-block">
                                    <a href="<?= BASE_URL ?>pages/student/lesson.php?lesson=2&section=1&course_id=<?= $course_id ?>"
                                        class="text-decoration-none text-dark">
                                        <div class="topic-title">Lesson 2: Visual Basic its Environment and Functions
                                            <span
                                                style="background:#6A5AE0;color:#fff;font-size:.62rem;font-weight:700;padding:2px 7px;border-radius:20px;margin-left:6px;vertical-align:middle">SECTIONS</span>
                                        </div>
                                    </a>
                                    <div class="topic-description">Introduction to VB.NET, IDE layout, and creating new
                                        projects — with section quizzes</div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-book topic-icon ti-sub"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• Introduction to VB.NET</div>
                                    <div class="topic-description">Overview of Visual Basic programming language</div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-book topic-icon ti-sub"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• How to Create a New Project in Visual Studio 2022</div>
                                    <div class="topic-description">Step-by-step project creation process</div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-book topic-icon ti-sub"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• The Integrated Development Environment (IDE)</div>
                                    <div class="topic-description">Understanding Visual Studio's interface and tools</div>
                                </div>
                            </li>
                            <!-- Lesson 3 — Sectioned -->
                            <li class="topic-item" style="margin-top:.5rem;border-top:1px dashed #e5e7eb;padding-top:.8rem">
                                <a href="<?= BASE_URL ?>pages/student/lesson.php?lesson=2&section=2&course_id=<?= $course_id ?>"
                                    class="text-decoration-none">
                                    <div class="topic-icon"
                                        style="background:#F3F0FF;width:30px;height:30px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:.75rem;color:#6A5AE0;flex-shrink:0">
                                        <i class="fas fa-layer-group"></i>
                                    </div>
                                </a>
                                <div class="d-inline-block">
                                    <a href="<?= BASE_URL ?>pages/student/lesson.php?lesson=2&section=2&course_id=<?= $course_id ?>"
                                        class="text-decoration-none text-dark">
                                        <div class="topic-title">Lesson 3: Basic Controls and Their Properties
                                            <span
                                                style="background:#6A5AE0;color:#fff;font-size:.62rem;font-weight:700;padding:2px 7px;border-radius:20px;margin-left:6px;vertical-align:middle">SECTIONS</span>
                                        </div>
                                    </a>
                                    <div class="topic-description">Buttons, TextBoxes, Labels, CheckBoxes, RadioButtons,
                                        Timer &amp; more — with section quiz</div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-code topic-icon ti-code"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• Example 1: PressMe Message Application</div>
                                    <div class="topic-description">Display messages using Button and TextBox controls</div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-code topic-icon ti-code"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• Example 2: Form and Label Display Application</div>
                                    <div class="topic-description">Working with Form titles and Label controls</div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-code topic-icon ti-code"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• Example 3: Checkbox Message Application</div>
                                    <div class="topic-description">Using CheckBoxes with MessageBox and TextBox</div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-code topic-icon ti-code"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• Example 4: Radio Button Image Application</div>
                                    <div class="topic-description">Display images using RadioButton and PictureBox</div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-code topic-icon ti-code"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• Example 5: Product Display Application</div>
                                    <div class="topic-description">Complete product selection with images, prices, and
                                        discounts</div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-code topic-icon ti-code"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• Example 6: System Clock Application</div>
                                    <div class="topic-description">Using Timer Control to display system clock</div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-code topic-icon ti-code"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• Example 7: Date Picker Display Application</div>
                                    <div class="topic-description">Working with DateTimePicker control</div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-code topic-icon ti-code"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• Example 8: Product Info Transfer Application</div>
                                    <div class="topic-description">Transfer data between multiple forms</div>
                                </div>
                            </li>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>

            <div class="chapter-section">
                <?php if (empty($chapter_unlocked[3])): ?>
                    <div class="chapter-header locked-ch">
                        <div class="ch-left">
                            <div class="ch-num locked-num">3</div>
                            <div class="ch-title">Chapter 3: Variables, Constants and Data Types</div>
                        </div>
                        <div style="display:flex;align-items:center;gap:.75rem">
                            <span class="ch-lock-badge"><i class="fas fa-lock"></i> Locked</span>
                        </div>
                    </div>
                    <div class="chapter-locked-body">
                        <div class="lock-icon-big"><i class="fas fa-lock"></i></div>
                        <p><strong>Chapter 3 is locked</strong>Complete all quizzes in Chapter 2 to unlock this chapter.</p>
                    </div>
                <?php else: ?>
                    <div class="chapter-header" data-target="chapter3">
                        <div class="ch-left">
                            <div class="ch-num">3</div>
                            <div class="ch-title">Chapter 3: Variables, Constants and Data Types</div>
                        </div>
                        <div style="display:flex;align-items:center;gap:.75rem">
                            <span class="ch-badge">3 Lessons</span>
                            <i class="fas fa-chevron-right ch-chevron"></i>
                        </div>
                    </div>
                    <div class="chapter-body" id="chapter3" style="display:none">
                        <ul class="topic-list">
                            <!-- Lesson 4 — Sectioned -->
                            <li class="topic-item">
                                <a href="<?= BASE_URL ?>pages/student/lesson.php?lesson=3&section=1&course_id=<?= $course_id ?>"
                                    class="text-decoration-none">
                                    <div class="topic-icon"
                                        style="background:#F3F0FF;width:30px;height:30px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:.75rem;color:#6A5AE0;flex-shrink:0">
                                        <i class="fas fa-layer-group"></i>
                                    </div>
                                </a>
                                <div class="d-inline-block">
                                    <a href="<?= BASE_URL ?>pages/student/lesson.php?lesson=3&section=1&course_id=<?= $course_id ?>"
                                        class="text-decoration-none text-dark">
                                        <div class="topic-title">Lesson 4: Variable and Constant Declaration
                                            <span
                                                style="background:#6A5AE0;color:#fff;font-size:.62rem;font-weight:700;padding:2px 7px;border-radius:20px;margin-left:6px;vertical-align:middle">SECTIONS</span>
                                        </div>
                                    </a>
                                    <div class="topic-description">Introduction to data types, variable and constant
                                        declaration — with section quizzes</div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-book topic-icon ti-sub"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• Introduction to Variables and Constants</div>
                                    <div class="topic-description">Understanding the fundamentals</div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-book topic-icon ti-sub"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• Data Types in VB.NET</div>
                                    <div class="topic-description">Integer, String, Double, Boolean, and more</div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-book topic-icon ti-sub"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• Declaration Statement of Variable and Constant</div>
                                    <div class="topic-description">Syntax and general format for declarations</div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-code topic-icon ti-code"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• Example 1: Basic Arithmetic Calculator App</div>
                                    <div class="topic-description">Compute sum, difference, product, and quotient</div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-code topic-icon ti-code"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• Example 2: Employee Net Income Application</div>
                                    <div class="topic-description">Calculate and display employee net income</div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-code topic-icon ti-code"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• Example 3: Sales Discount Calculator Application</div>
                                    <div class="topic-description">Compute change, discount amount, and discounted price
                                    </div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-code topic-icon ti-code"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• Example 4: Sales Summary and Transaction Application
                                    </div>
                                    <div class="topic-description">Track and accumulate sales transactions</div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-code topic-icon ti-code"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• Example 5: Employee Income Summary Application</div>
                                    <div class="topic-description">Compute and display summary income of employees</div>
                                </div>
                            </li>

                            <!-- Lesson 5 (Maps to Section 2 of Lesson 3 internally) -->
                            <li class="topic-item" style="margin-top:.5rem;border-top:1px dashed #e5e7eb;padding-top:.8rem">
                                <a href="<?= BASE_URL ?>pages/student/lesson.php?lesson=3&section=2&course_id=<?= $course_id ?>"
                                    class="text-decoration-none">
                                    <div class="topic-icon"
                                        style="background:#F3F0FF;width:30px;height:30px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:.75rem;color:#6A5AE0;flex-shrink:0">
                                        <i class="fas fa-layer-group"></i>
                                    </div>
                                </a>
                                <div class="d-inline-block">
                                    <a href="<?= BASE_URL ?>pages/student/lesson.php?lesson=3&section=2&course_id=<?= $course_id ?>"
                                        class="text-decoration-none text-dark">
                                        <div class="topic-title">Lesson 5: Visual Basic Operators and Data Formats
                                            <span
                                                style="background:#6A5AE0;color:#fff;font-size:.62rem;font-weight:700;padding:2px 7px;border-radius:20px;margin-left:6px;vertical-align:middle">SECTIONS</span>
                                        </div>
                                    </a>
                                    <div class="topic-description">Arithmetic, assignment, relational, logical operators
                                        and
                                        data formatting</div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-book topic-icon ti-sub"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• Arithmetic Operators (+, -, *, /, Mod, ^)</div>
                                    <div class="topic-description">Mathematical operations in VB.NET</div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-book topic-icon ti-sub"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• Assignment Operators (=, +=, -=, etc.)</div>
                                    <div class="topic-description">Assigning values to variables</div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-book topic-icon ti-sub"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• Relational Operators (=, <>, <,>, <=,>=)</div>
                                    <div class="topic-description">Comparing values</div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-book topic-icon ti-sub"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• Logical Operators (And, Or, Not, AndAlso, OrElse)</div>
                                    <div class="topic-description">Logical operations and conditions</div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-book topic-icon ti-sub"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• Data Formatting for Display</div>
                                    <div class="topic-description">Currency, date, time, and number formats</div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-code topic-icon ti-code"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• Example 1: Date and Time Display Application</div>
                                    <div class="topic-description">Display formatted date and time</div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-code topic-icon ti-code"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• Example 2: User-Defined Date and Time Application</div>
                                    <div class="topic-description">Custom date and time formatting</div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-code topic-icon ti-code"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• Example 3: Clothing Line POS System Application</div>
                                    <div class="topic-description">Complete point of sale system with discounts and
                                        summaries</div>
                                </div>
                            </li>

                            <!-- Lesson 6 (Maps to Section 3 of Lesson 3 internally) -->
                            <li class="topic-item" style="margin-top:.5rem;border-top:1px dashed #e5e7eb;padding-top:.8rem">
                                <a href="<?= BASE_URL ?>pages/student/lesson.php?lesson=3&section=3&course_id=<?= $course_id ?>"
                                    class="text-decoration-none">
                                    <div class="topic-icon"
                                        style="background:#F3F0FF;width:30px;height:30px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:.75rem;color:#6A5AE0;flex-shrink:0">
                                        <i class="fas fa-layer-group"></i>
                                    </div>
                                </a>
                                <div class="d-inline-block">
                                    <a href="<?= BASE_URL ?>pages/student/lesson.php?lesson=3&section=3&course_id=<?= $course_id ?>"
                                        class="text-decoration-none text-dark">
                                        <div class="topic-title">Lesson 6: Exception Handling
                                            <span
                                                style="background:#6A5AE0;color:#fff;font-size:.62rem;font-weight:700;padding:2px 7px;border-radius:20px;margin-left:6px;vertical-align:middle">SECTIONS</span>
                                        </div>
                                    </a>
                                    <div class="topic-description">Try/Catch blocks and MessageBox for error handling
                                    </div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-book topic-icon ti-sub"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• Handling Exceptions</div>
                                    <div class="topic-description">Understanding error handling in VB.NET</div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-book topic-icon ti-sub"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• Try/Catch Block Structure</div>
                                    <div class="topic-description">General format and usage</div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-book topic-icon ti-sub"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• MessageBox Object</div>
                                    <div class="topic-description">Displaying error messages and alerts</div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-code topic-icon ti-code"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• Example 1: Basic Exception Handling Application</div>
                                    <div class="topic-description">Apply Try/Catch to Clothing Line POS</div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-code topic-icon ti-code"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• Example 2: Sales Discount Exception Handling</div>
                                    <div class="topic-description">Handle errors in sales calculator</div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-code topic-icon ti-code"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• Example 3: Employee Income Exception Handling</div>
                                    <div class="topic-description">Validate employee income calculations</div>
                                </div>
                            </li>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Chapter 4 -->
            <div class="chapter-section">
                <?php if (empty($chapter_unlocked[4])): ?>
                    <div class="chapter-header locked-ch">
                        <div class="ch-left">
                            <div class="ch-num locked-num">4</div>
                            <div class="ch-title">Chapter 4: Conditional Statement</div>
                        </div>
                        <div style="display:flex;align-items:center;gap:.75rem">
                            <span class="ch-lock-badge"><i class="fas fa-lock"></i> Locked</span>
                        </div>
                    </div>
                    <div class="chapter-locked-body">
                        <div class="lock-icon-big"><i class="fas fa-lock"></i></div>
                        <p><strong>Chapter 4 is locked</strong>Complete all quizzes in Chapter 3 to unlock this chapter.</p>
                    </div>
                <?php else: ?>
                    <div class="chapter-header" data-target="chapter4">
                        <div class="ch-left">
                            <div class="ch-num">4</div>
                            <div class="ch-title">Chapter 4: Conditional Statement</div>
                        </div>
                        <div style="display:flex;align-items:center;gap:.75rem">
                            <span class="ch-badge">2 Lessons</span>
                            <i class="fas fa-chevron-right ch-chevron"></i>
                        </div>
                    </div>
                    <div class="chapter-body" id="chapter4" style="display:none">
                        <ul class="topic-list">
                            <!-- Lesson 4, Section 1 -->
                            <li class="topic-item">
                                <a href="<?= BASE_URL ?>pages/student/lesson.php?lesson=4&section=1&course_id=<?= $course_id ?>"
                                    class="text-decoration-none">
                                    <div class="topic-icon"
                                        style="background:#F3F0FF;width:30px;height:30px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:.75rem;color:#6A5AE0;flex-shrink:0">
                                        <i class="fas fa-layer-group"></i>
                                    </div>
                                </a>
                                <div class="d-inline-block">
                                    <a href="<?= BASE_URL ?>pages/student/lesson.php?lesson=4&section=1&course_id=<?= $course_id ?>"
                                        class="text-decoration-none text-dark">
                                        <div class="topic-title">Lesson 7: Relational Operators and Logical Operators
                                            <span
                                                style="background:#6A5AE0;color:#fff;font-size:.62rem;font-weight:700;padding:2px 7px;border-radius:20px;margin-left:6px;vertical-align:middle">SECTIONS</span>
                                        </div>
                                    </a>
                                    <div class="topic-description">Understanding comparison and logical operations —
                                        mapped
                                        to Section 1</div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-book topic-icon ti-sub"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• Introduction to Conditional Statements</div>
                                    <div class="topic-description">Decision making in programming</div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-book topic-icon ti-sub"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• Relational Operators Review</div>
                                    <div class="topic-description">Comparison operators in depth</div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-book topic-icon ti-sub"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• Logical Operators Review</div>
                                    <div class="topic-description">Combining multiple conditions</div>
                                </div>
                            </li>

                            <!-- Lesson 4, Section 2 -->
                            <li class="topic-item" style="margin-top:.5rem;border-top:1px dashed #e5e7eb;padding-top:.8rem">
                                <a href="<?= BASE_URL ?>pages/student/lesson.php?lesson=4&section=2&course_id=<?= $course_id ?>"
                                    class="text-decoration-none">
                                    <div class="topic-icon"
                                        style="background:#F3F0FF;width:30px;height:30px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:.75rem;color:#6A5AE0;flex-shrink:0">
                                        <i class="fas fa-layer-group"></i>
                                    </div>
                                </a>
                                <div class="d-inline-block">
                                    <a href="<?= BASE_URL ?>pages/student/lesson.php?lesson=4&section=2&course_id=<?= $course_id ?>"
                                        class="text-decoration-none text-dark">
                                        <div class="topic-title">Lesson 8: The If Statement
                                            <span
                                                style="background:#6A5AE0;color:#fff;font-size:.62rem;font-weight:700;padding:2px 7px;border-radius:20px;margin-left:6px;vertical-align:middle">SECTIONS</span>
                                        </div>
                                    </a>
                                    <div class="topic-description">Single and double condition decision making
                                    </div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-code topic-icon ti-code"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• Example 1: Grade Checker Application</div>
                                    <div class="topic-description">Display "PASSED" if grade >= 70</div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-code topic-icon ti-code"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• Example 2: Senior Citizen Discount Calculator</div>
                                    <div class="topic-description">Calculate 12% discount if price > 2500</div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-book topic-icon ti-sub"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• If/Else Statement Structure</div>
                                    <div class="topic-description">Two-way decision making</div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-code topic-icon ti-code"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• Example 3: Image Guess Game</div>
                                    <div class="topic-description">Match input with image display</div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-code topic-icon ti-code"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• Example 4: House Floor Area Calculator</div>
                                    <div class="topic-description">Determine house size based on floor area</div>
                                </div>
                            </li>

                            <!-- Lesson 4, Section 3 -->
                            <li class="topic-item" style="margin-top:.5rem;border-top:1px dashed #e5e7eb;padding-top:.8rem">
                                <a href="<?= BASE_URL ?>pages/student/lesson.php?lesson=4&section=3&course_id=<?= $course_id ?>"
                                    class="text-decoration-none">
                                    <div class="topic-icon"
                                        style="background:#F3F0FF;width:30px;height:30px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:.75rem;color:#6A5AE0;flex-shrink:0">
                                        <i class="fas fa-layer-group"></i>
                                    </div>
                                </a>
                                <div class="d-inline-block">
                                    <a href="<?= BASE_URL ?>pages/student/lesson.php?lesson=4&section=3&course_id=<?= $course_id ?>"
                                        class="text-decoration-none text-dark">
                                        <div class="topic-title">If/ElseIf/Else Statement
                                            <span
                                                style="background:#6A5AE0;color:#fff;font-size:.62rem;font-weight:700;padding:2px 7px;border-radius:20px;margin-left:6px;vertical-align:middle">SECTIONS</span>
                                        </div>
                                    </a>
                                    <div class="topic-description">Multiple condition decision making</div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-code topic-icon ti-code"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• Example 5: Letter Image Selector (A-E)</div>
                                    <div class="topic-description">Display different images for letters A to E</div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-code topic-icon ti-code"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• Example 6: Student Prelim Grade Calculator</div>
                                    <div class="topic-description">Compute prelim grade with equivalent rate conversion
                                    </div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-code topic-icon ti-code"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• Example 7: Letter-Picture Matcher</div>
                                    <div class="topic-description">Display picture based on first character match</div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-code topic-icon ti-code"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• Example 8: Pizza Selection Application</div>
                                    <div class="topic-description">Choose pizza type with ingredients and prices</div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-code topic-icon ti-code"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• Example 9: Food Order Discount System</div>
                                    <div class="topic-description">Calculate discounts based on quantity thresholds
                                    </div>
                                </div>
                            </li>

                            <!-- Lesson 4, Section 4 -->
                            <li class="topic-item" style="margin-top:.5rem;border-top:1px dashed #e5e7eb;padding-top:.8rem">
                                <a href="<?= BASE_URL ?>pages/student/lesson.php?lesson=4&section=4&course_id=<?= $course_id ?>"
                                    class="text-decoration-none">
                                    <div class="topic-icon"
                                        style="background:#F3F0FF;width:30px;height:30px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:.75rem;color:#6A5AE0;flex-shrink:0">
                                        <i class="fas fa-layer-group"></i>
                                    </div>
                                </a>
                                <div class="d-inline-block">
                                    <a href="<?= BASE_URL ?>pages/student/lesson.php?lesson=4&section=4&course_id=<?= $course_id ?>"
                                        class="text-decoration-none text-dark">
                                        <div class="topic-title">Select Case Conditional Statement
                                            <span
                                                style="background:#6A5AE0;color:#fff;font-size:.62rem;font-weight:700;padding:2px 7px;border-radius:20px;margin-left:6px;vertical-align:middle">SECTIONS</span>
                                        </div>
                                    </a>
                                    <div class="topic-description">Multi-way branch statements</div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-code topic-icon"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• Example 10: CvSU Engineering Departments</div>
                                    <div class="topic-description">Display departments based on first character</div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-code topic-icon"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• Example 11: Fruit Name Display by Number</div>
                                    <div class="topic-description">Show fruit names based on fruit number</div>
                                </div>
                            </li>
                            <li class="topic-item">
                                <i class="fas fa-code topic-icon"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• Example 12: Earthquake Damage Assessor</div>
                                    <div class="topic-description">Determine damage using National Information Center
                                        criteria</div>
                                </div>

                            </li>
                            <li class="topic-item">
                                <i class="fas fa-code topic-icon"></i>
                                <div class="d-inline-block">
                                    <div class="topic-title">• Example 13: Employee Payroll System</div>
                                    <div class="topic-description">Compute Net Income, Gross Income, and deductions
                                        (SSS,
                                        Tax, Philhealth)</div>
                                </div>
                            </li>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Chapter 5 -->
        <div class="chapter-section">
            <?php if (empty($chapter_unlocked[5])): ?>
                <div class="chapter-header locked-ch">
                    <div class="ch-left">
                        <div class="ch-num locked-num">5</div>
                        <div class="ch-title">Chapter 5: Arrays</div>
                    </div>
                    <div style="display:flex;align-items:center;gap:.75rem">
                        <span class="ch-lock-badge"><i class="fas fa-lock"></i> Locked</span>
                    </div>
                </div>
                <div class="chapter-locked-body">
                    <div class="lock-icon-big"><i class="fas fa-lock"></i></div>
                    <p><strong>Chapter 5 is locked</strong>Complete all quizzes in Chapter 4 to unlock this chapter.</p>
                </div>
            <?php else: ?>
                <div class="chapter-header" data-target="chapter5">
                    <div class="ch-left">
                        <div class="ch-num">5</div>
                        <div class="ch-title">Chapter 5: Arrays</div>
                    </div>
                    <div style="display:flex;align-items:center;gap:.75rem">
                        <span class="ch-badge">4 Lessons</span>
                        <i class="fas fa-chevron-right ch-chevron"></i>
                    </div>
                </div>
                <div class="chapter-body" id="chapter5" style="display:none">
                    <ul class="topic-list">
                        <!-- Lesson 11 / Section 1 -->
                        <li class="topic-item">
                            <a href="<?= BASE_URL ?>pages/student/lesson.php?lesson=5&section=1&course_id=<?= $course_id ?>"
                                class="text-decoration-none">
                                <div class="topic-icon"
                                    style="background:#F3F0FF;width:30px;height:30px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:.75rem;color:#6A5AE0;flex-shrink:0">
                                    <i class="fas fa-layer-group"></i>
                                </div>
                            </a>
                            <div class="d-inline-block">
                                <a href="<?= BASE_URL ?>pages/student/lesson.php?lesson=5&section=1&course_id=<?= $course_id ?>"
                                    class="text-decoration-none text-dark">
                                    <div class="topic-title">Lesson 11: Introduction to Arrays
                                        <span
                                            style="background:#6A5AE0;color:#fff;font-size:.62rem;font-weight:700;padding:2px 7px;border-radius:20px;margin-left:6px;vertical-align:middle">SECTIONS</span>
                                    </div>
                                </a>
                                <div class="topic-description">Basic concepts of array declaration, indexing,
                                    and
                                    values.</div>
                            </div>
                        </li>

                        <!-- Lesson 12 / Section 2 -->
                        <li class="topic-item" style="margin-top:.5rem;border-top:1px dashed #e5e7eb;padding-top:.8rem">
                            <a href="<?= BASE_URL ?>pages/student/lesson.php?lesson=5&section=2&course_id=<?= $course_id ?>"
                                class="text-decoration-none">
                                <div class="topic-icon"
                                    style="background:#F3F0FF;width:30px;height:30px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:.75rem;color:#6A5AE0;flex-shrink:0">
                                    <i class="fas fa-layer-group"></i>
                                </div>
                            </a>
                            <div class="d-inline-block">
                                <a href="<?= BASE_URL ?>pages/student/lesson.php?lesson=5&section=2&course_id=<?= $course_id ?>"
                                    class="text-decoration-none text-dark">
                                    <div class="topic-title">Lesson 12: 2D Arrays — Detailed Lesson
                                        <span
                                            style="background:#6A5AE0;color:#fff;font-size:.62rem;font-weight:700;padding:2px 7px;border-radius:20px;margin-left:6px;vertical-align:middle">SECTIONS</span>
                                    </div>
                                </a>
                                <div class="topic-description">Understand rows, columns, matrix grids, and
                                    traversals.</div>
                            </div>
                        </li>

                        <!-- Lesson 13 / Section 3 -->
                        <li class="topic-item" style="margin-top:.5rem;border-top:1px dashed #e5e7eb;padding-top:.8rem">
                            <a href="<?= BASE_URL ?>pages/student/lesson.php?lesson=5&section=3&course_id=<?= $course_id ?>"
                                class="text-decoration-none">
                                <div class="topic-icon"
                                    style="background:#F3F0FF;width:30px;height:30px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:.75rem;color:#6A5AE0;flex-shrink:0">
                                    <i class="fas fa-layer-group"></i>
                                </div>
                            </a>
                            <div class="d-inline-block">
                                <a href="<?= BASE_URL ?>pages/student/lesson.php?lesson=5&section=3&course_id=<?= $course_id ?>"
                                    class="text-decoration-none text-dark">
                                    <div class="topic-title">Lesson 13: Static vs. Dynamic Arrays
                                        <span
                                            style="background:#6A5AE0;color:#fff;font-size:.62rem;font-weight:700;padding:2px 7px;border-radius:20px;margin-left:6px;vertical-align:middle">SECTIONS</span>
                                    </div>
                                </a>
                                <div class="topic-description">Learn to resize arrays programmatically at
                                    runtime.
                                </div>
                            </div>
                        </li>

                        <!-- Lesson 14 / Section 4 -->
                        <li class="topic-item" style="margin-top:.5rem;border-top:1px dashed #e5e7eb;padding-top:.8rem">
                            <a href="<?= BASE_URL ?>pages/student/lesson.php?lesson=5&section=4&course_id=<?= $course_id ?>"
                                class="text-decoration-none">
                                <div class="topic-icon"
                                    style="background:#F3F0FF;width:30px;height:30px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:.75rem;color:#6A5AE0;flex-shrink:0">
                                    <i class="fas fa-layer-group"></i>
                                </div>
                            </a>
                            <div class="d-inline-block">
                                <a href="<?= BASE_URL ?>pages/student/lesson.php?lesson=5&section=4&course_id=<?= $course_id ?>"
                                    class="text-decoration-none text-dark">
                                    <div class="topic-title">Lesson 14: ListBox with Arrays
                                        <span
                                            style="background:#6A5AE0;color:#fff;font-size:.62rem;font-weight:700;padding:2px 7px;border-radius:20px;margin-left:6px;vertical-align:middle">SECTIONS</span>
                                    </div>
                                </a>
                                <div class="topic-description">Add, select, and clear array elements in
                                    ListBoxes.
                                </div>
                            </div>
                        </li>
                    </ul>
                </div>
            <?php endif; ?>
        </div>

        <!-- PDF Viewer Overlay -->
        <div class="pdf-overlay" id="pdfOverlay">
            <div class="pdf-box">
                <div class="pdf-header">
                    <h5 id="pdfTitle">Lecture Viewer</h5>
                    <button class="pdf-close" id="pdfClose"><i class="fas fa-times"></i></button>
                </div>
                <div class="pdf-body">
                    <div class="pdf-loading" id="pdfLoading">
                        <div class="pdf-spinner"></div><span>Loading PDF...</span>
                    </div>
                    <iframe id="pdfFrame" src="" allowfullscreen style="display:none"></iframe>
                    <div class="pdf-error" id="pdfError" style="display:none">
                        <i class="fas fa-exclamation-triangle"></i>
                        <strong>Cannot preview this file</strong>
                        <p>This file type cannot be previewed in the browser on localhost.</p>
                        <a id="pdfDownload" href="#"
                            style="display:inline-flex;align-items:center;gap:.4rem;background:linear-gradient(135deg,#6A5AE0,#4F8CFF);color:#fff;text-decoration:none;padding:.5rem 1rem;border-radius:8px;font-size:.82rem;font-weight:600;margin-top:.5rem">
                            <i class="fas fa-download"></i> Download Instead
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const completedSections = <?= json_encode($completed_sections) ?>;
                document.querySelectorAll('.topic-item a.text-dark[href*="lesson.php?lesson="]').forEach(function (link) {
                    const params = new URL(link.href).searchParams;
                    const lesson = params.get('lesson');
                    const section = parseInt(params.get('section'), 10);
                    const title = link.querySelector('.topic-title');
                    if (!title) return;

                    if (completedSections[lesson]?.[section]) {
                        const badge = document.createElement('span');
                        badge.className = 'topic-complete-badge';
                        badge.innerHTML = '<i class="fas fa-check-circle" aria-hidden="true"></i> Completed';
                        title.appendChild(badge);
                    } else if (section > 1 && !completedSections[lesson]?.[section - 1]) {
                        const lockBadge = document.createElement('span');
                        lockBadge.style.cssText = 'background:#f3f4f6;color:#6b7280;font-size:.62rem;font-weight:700;padding:2px 7px;border-radius:20px;margin-left:6px;vertical-align:middle;display:inline-flex;align-items:center;gap:4px;';
                        lockBadge.innerHTML = '<i class="fas fa-lock" aria-hidden="true"></i> Locked (Pass Section ' + (section - 1) + ' Quiz)';
                        title.appendChild(lockBadge);
                    }
                });

                // ── Accordion toggle ──
                document.querySelectorAll('.chapter-header').forEach(function (hdr) {
                    hdr.addEventListener('click', function () {
                        var targetId = this.getAttribute('data-target');
                        var body = document.getElementById(targetId);
                        var isOpen = this.classList.contains('open');
                        if (isOpen) {
                            body.style.display = 'none';
                            this.classList.remove('open');
                        } else {
                            body.style.display = 'block';
                            this.classList.add('open');
                        }
                    });
                });

                // ── PDF Overlay ──
                var overlay = document.getElementById('pdfOverlay');
                var frame = document.getElementById('pdfFrame');
                var loading = document.getElementById('pdfLoading');
                var errBox = document.getElementById('pdfError');
                var dlLink = document.getElementById('pdfDownload');
                var titleEl = document.getElementById('pdfTitle');

                function openPdf(src, title) {
                    var absoluteSrc = '<?= BASE_URL ?>' + src.replace(/^\.?\//, '');
                    titleEl.textContent = title;
                    frame.src = '';
                    frame.style.display = 'none';
                    errBox.style.display = 'none';
                    loading.style.display = 'flex';
                    overlay.classList.add('show');

                    var ext = src.split('.').pop().toLowerCase();
                    setTimeout(function () {
                        if (ext === 'pdf') {
                            frame.src = absoluteSrc;
                            frame.onload = function () {
                                loading.style.display = 'none';
                                frame.style.display = 'block';
                            };
                        } else if (['pptx', 'ppt', 'doc', 'docx'].includes(ext)) {
                            if (window.location.hostname !== 'localhost' && window.location.hostname !== '127.0.0.1') {
                                frame.src = 'https://view.officeapps.live.com/op/embed.aspx?src=' + encodeURIComponent(window.location.origin + absoluteSrc);
                                loading.style.display = 'none';
                                frame.style.display = 'block';
                            } else {
                                loading.style.display = 'none';
                                errBox.style.display = 'flex';
                                dlLink.href = absoluteSrc;
                            }
                        } else {
                            frame.src = absoluteSrc;
                            loading.style.display = 'none';
                            frame.style.display = 'block';
                        }
                    }, 400);
                }

                function closePdf() {
                    overlay.classList.remove('show');
                    frame.src = '';
                    frame.style.display = 'none';
                    loading.style.display = 'flex';
                    errBox.style.display = 'none';
                }

                document.getElementById('pdfClose').addEventListener('click', closePdf);
                overlay.addEventListener('click', function (e) { if (e.target === overlay) closePdf(); });
                document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closePdf(); });

                document.querySelectorAll('.view-lecture').forEach(function (el) {
                    el.addEventListener('click', function (e) {
                        e.preventDefault();
                        openPdf(this.getAttribute('data-src'), this.getAttribute('data-title'));
                    });
                });
            });
        </script>
</body>

</html>
