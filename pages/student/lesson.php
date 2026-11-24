<?php
session_start();
include __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: " . BASE_URL . "pages/auth/login.php");
    exit();
}

$student_id = (int) $_SESSION['user_id'];
$lesson_number = (int) ($_GET['lesson'] ?? 1);
$section_number = (int) ($_GET['section'] ?? 1);
$course_id = filter_input(INPUT_GET, 'course_id', FILTER_VALIDATE_INT);
if (!$course_id) {
    // Older lesson links omitted the course ID. Recover the student's current enrollment.
    $course_stmt = $conn->prepare("SELECT course_id FROM enrollments WHERE student_id = ? ORDER BY id DESC LIMIT 1");
    $course_stmt->bind_param("i", $student_id);
    $course_stmt->execute();
    $course_id = (int) ($course_stmt->get_result()->fetch_assoc()['course_id'] ?? 0);
    $course_stmt->close();
}
if (!$course_id) {
    header("Location: " . BASE_URL . "pages/student/dashboard.php");
    exit();
}

// Chapter lock gate: A student cannot access Chapter N unless all quizzes in previous chapters (1 .. N-1) are passed
if ($lesson_number > 1) {
    $gate_stmt = $conn->prepare("
        SELECT ls.lesson_number,
               COUNT(DISTINCT sq.id) AS total_quizzes,
               COUNT(DISTINCT CASE WHEN sqa.passed = 1 THEN sq.id END) AS passed_quizzes
        FROM lesson_sections ls
        JOIN section_quizzes sq ON sq.section_id = ls.id
        LEFT JOIN section_quiz_attempts sqa ON sqa.section_quiz_id = sq.id AND sqa.student_id = ?
        WHERE ls.lesson_number < ?
        GROUP BY ls.lesson_number
        ORDER BY ls.lesson_number ASC
    ");
    $gate_stmt->bind_param("ii", $student_id, $lesson_number);
    $gate_stmt->execute();
    $gate_rows = $gate_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $gate_stmt->close();

    $can_access = true;
    $first_incomplete = 1;
    for ($ch = 1; $ch < $lesson_number; $ch++) {
        $ch_total = 0;
        $ch_passed = 0;
        foreach ($gate_rows as $gr) {
            if ((int) $gr['lesson_number'] === $ch) {
                $ch_total = (int) $gr['total_quizzes'];
                $ch_passed = (int) $gr['passed_quizzes'];
                break;
            }
        }
        if ($ch_total > 0 && $ch_passed < $ch_total) {
            $can_access = false;
            $first_incomplete = $ch;
            break;
        }
    }

    if (!$can_access) {
        $_SESSION['chapter_alert'] = "Chapter $lesson_number is locked. You must complete and pass all quizzes in Chapter $first_incomplete first.";
        header("Location: " . BASE_URL . "pages/student/chapters.php?course_id=" . $course_id . "&locked=1");
        exit();
    }
}

// Fetch all sections for this lesson
$secs_stmt = $conn->prepare("SELECT * FROM lesson_sections WHERE lesson_number = ? ORDER BY section_number");
$secs_stmt->bind_param("i", $lesson_number);
$secs_stmt->execute();
$all_sections = $secs_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$secs_stmt->close();

if (empty($all_sections)) {
    die("Lesson not found. Please run setup_sections_tables.php first.");
}

// Find current section
$current_section = null;
foreach ($all_sections as $s) {
    if ((int) $s['section_number'] === $section_number) {
        $current_section = $s;
        break;
    }
}
if (!$current_section) {
    $current_section = $all_sections[0];
    $section_number = (int) $current_section['section_number'];
}

$current_section_id = (int) $current_section['id'];

// Determine which sections the student has unlocked
// Section 1 of any lesson is always unlocked
$unlocked_ids = [];
$prog_stmt = $conn->prepare("SELECT section_id FROM student_section_progress WHERE student_id = ? AND unlocked = 1");
$prog_stmt->bind_param("i", $student_id);
$prog_stmt->execute();
$prog_rows = $prog_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$prog_stmt->close();
foreach ($prog_rows as $pr) {
    $unlocked_ids[] = (int) $pr['section_id'];
}
// First section is always accessible
if (!empty($all_sections)) {
    $unlocked_ids[] = (int) $all_sections[0]['id'];
}
$unlocked_ids = array_unique($unlocked_ids);

// Guard: if student tries to access a locked section, redirect to first
if (!in_array($current_section_id, $unlocked_ids)) {
    header("Location: " . BASE_URL . "pages/student/lesson.php?lesson=$lesson_number&section=" . $all_sections[0]['section_number'] . "&course_id=$course_id");
    exit();
}

// Fetch quiz for current section (one quiz per section)
$quiz_stmt = $conn->prepare("SELECT * FROM section_quizzes WHERE section_id = ? ORDER BY id ASC LIMIT 1");
$quiz_stmt->bind_param("i", $current_section_id);
$quiz_stmt->execute();
$quiz = $quiz_stmt->get_result()->fetch_assoc();
$quiz_stmt->close();

// Check if student already attempted this quiz
$prev_attempt = null;
if ($quiz) {
    $quiz_id_val = (int) $quiz['id'];
    $pa_stmt = $conn->prepare("SELECT * FROM section_quiz_attempts WHERE student_id = ? AND section_quiz_id = ?");
    $pa_stmt->bind_param("ii", $student_id, $quiz_id_val);
    $pa_stmt->execute();
    $prev_attempt = $pa_stmt->get_result()->fetch_assoc();
    $pa_stmt->close();
}

// Fetch questions + choices for the quiz
$questions = [];
if ($quiz) {
    $quiz_id_val = (int) $quiz['id'];
    $qq_stmt = $conn->prepare("SELECT * FROM section_quiz_questions WHERE section_quiz_id = ? ORDER BY id");
    $qq_stmt->bind_param("i", $quiz_id_val);
    $qq_stmt->execute();
    $qs = $qq_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $qq_stmt->close();
    foreach ($qs as $q) {
        $question_id_val = (int) $q['id'];
        $ch_stmt = $conn->prepare("SELECT * FROM section_quiz_choices WHERE question_id = ? ORDER BY id");
        $ch_stmt->bind_param("i", $question_id_val);
        $ch_stmt->execute();
        $q['choices'] = $ch_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $ch_stmt->close();
        $questions[] = $q;
    }
}

// Student name
$u_stmt = $conn->prepare("SELECT fullname, grade_section FROM users WHERE id = ?");
$u_stmt->bind_param("i", $student_id);
$u_stmt->execute();
$uRow = $u_stmt->get_result()->fetch_assoc();
$u_stmt->close();
$student_name = $uRow['fullname'] ?? 'Student';
$initials = strtoupper(substr($student_name, 0, 1));

// Next section
$next_section = null;
foreach ($all_sections as $s) {
    if ((int) $s['section_number'] > $section_number) {
        $next_section = $s;
        break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Chapter
        <?= $lesson_number ?> · Section
        <?= $section_number ?> — VB Explorer
    </title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/app-alert.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box
        }

        :root {
            --pri: #6A5AE0;
            --pri-light: #F3F0FF;
            --pri-dark: #5448c8;
            --accent: #7B61FF;
            --warn: #f59e0b;
            --danger: #ef4444;
            --bg: #FAFAFF
        }

        body {
            margin: 0;
            font-family: 'Inter', sans-serif;
            background: var(--bg);
            color: #14172B
        }

        /* ── Layout ─────────────────────────────────────────────────────────── */
        .layout {
            display: flex;
            height: 100vh;
            overflow: hidden
        }

        /* ── Sidebar ─────────────────────────────────────────────────────────── */
        .sidebar {
            width: 280px;
            flex-shrink: 0;
            background: #fff;
            border-right: 1.5px solid #e5e7eb;
            display: flex;
            flex-direction: column;
            overflow: hidden
        }

        .sidebar-header {
            padding: 18px 20px;
            background: linear-gradient(135deg, var(--pri), #4F8CFF);
            color: #fff;
            flex-shrink: 0
        }

        .sidebar-header h3 {
            font-size: .95rem;
            font-weight: 700;
            margin: 0
        }

        .sidebar-header p {
            font-size: .75rem;
            opacity: .85;
            margin: .3rem 0 0
        }

        .sidebar-body {
            flex: 1;
            overflow-y: auto;
            padding: 12px
        }

        .sec-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 12px;
            border-radius: 8px;
            margin-bottom: 6px;
            cursor: pointer;
            text-decoration: none;
            transition: background .18s
        }

        .sec-item.active {
            background: var(--pri-light);
            border: 1.5px solid #E6E9FF
        }

        .sec-item.unlocked:not(.active):hover {
            background: #f9fafb
        }

        .sec-item.locked {
            opacity: .55;
            cursor: not-allowed;
            pointer-events: none
        }

        .sec-icon {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: .78rem;
            flex-shrink: 0;
            font-weight: 700
        }

        .si-active {
            background: var(--pri);
            color: #fff
        }

        .si-done {
            background: #E6E9FF;
            color: var(--pri-dark)
        }

        .si-locked {
            background: #e5e7eb;
            color: #9ca3af
        }

        .si-open {
            background: #dbeafe;
            color: #2563eb
        }

        .sec-info {
            flex: 1;
            min-width: 0
        }

        .sec-info .stitle {
            font-size: .8rem;
            font-weight: 600;
            color: #1a1a2e;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis
        }

        .sec-info .slabel {
            font-size: .7rem;
            color: #9ca3af;
            margin-top: 2px
        }

        .lock-icon {
            color: #d1d5db;
            font-size: .75rem
        }

        /* ── Main content ────────────────────────────────────────────────────── */
        .main {
            flex: 1;
            display: flex;
            flex-direction: column;
            overflow: hidden
        }

        .topbar {
            background: #fff;
            border-bottom: 1.5px solid #e5e7eb;
            padding: 12px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-shrink: 0
        }

        .topbar h1 {
            font-size: 1rem;
            font-weight: 700;
            color: var(--pri);
            margin: 0
        }

        .content-area {
            flex: 1;
            overflow-y: auto;
            padding: 24px
        }

        /* ── Section Content ─────────────────────────────────────────────────── */
        .section-card {
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, .07);
            overflow: hidden;
            margin-bottom: 24px
        }

        .section-card-header {
            background: linear-gradient(135deg, var(--pri), #4F8CFF);
            color: #fff;
            padding: 20px 24px
        }

        .section-card-header h2 {
            font-size: 1.1rem;
            font-weight: 700;
            margin: 0
        }

        .section-card-header p {
            font-size: .8rem;
            opacity: .85;
            margin: .4rem 0 0
        }

        .section-card-body {
            padding: 24px;
            line-height: 1.8;
            font-size: .9rem
        }

        .section-card-body h3 {
            color: var(--pri);
            font-weight: 700;
            margin-top: 1.5rem
        }

        .section-card-body h4 {
            color: #374151;
            font-weight: 600;
            margin-top: 1rem
        }

        .section-card-body pre {
            background: #f4f4f4;
            border-left: 3px solid var(--accent);
            padding: 12px;
            border-radius: 4px;
            font-size: .82rem
        }

        .section-card-body ul,
        .section-card-body ol {
            padding-left: 1.5rem
        }

        /* ── PDF Viewer ──────────────────────────────────────────────────────── */
        .pdf-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #fff;
            border: 1.5px solid var(--pri);
            color: var(--pri);
            padding: 8px 18px;
            border-radius: 8px;
            font-size: .82rem;
            font-weight: 600;
            cursor: pointer;
            transition: all .2s;
            text-decoration: none;
            margin-bottom: 20px
        }

        .pdf-btn:hover {
            background: var(--pri);
            color: #fff
        }

        .pdf-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, .55);
            z-index: 2000;
            align-items: center;
            justify-content: center
        }

        .pdf-overlay.show {
            display: flex
        }

        .pdf-box {
            background: #fff;
            border-radius: 0;
            overflow: hidden;
            width: 100vw;
            height: 100vh;
            display: flex;
            flex-direction: column
        }

        .pdf-hd {
            background: var(--pri);
            color: #fff;
            padding: 12px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-shrink: 0
        }

        .pdf-hd h5 {
            font-size: .88rem;
            font-weight: 700;
            margin: 0
        }

        .pdf-close-btn {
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
            justify-content: center
        }

        .pdf-close-btn:hover {
            background: rgba(255, 255, 255, .35)
        }

        .pdf-bd {
            flex: 1;
            position: relative
        }

        .pdf-bd iframe {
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
            gap: 10px;
            font-size: .85rem;
            color: #9ca3af
        }

        .pdf-spinner {
            width: 36px;
            height: 36px;
            border: 3px solid #e5e7eb;
            border-top-color: var(--pri);
            border-radius: 50%;
            animation: spin .7s linear infinite
        }

        @keyframes spin {
            to {
                transform: rotate(360deg)
            }
        }

        /* ── Quiz ────────────────────────────────────────────────────────────── */
        .quiz-card {
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, .07);
            overflow: hidden;
            margin-bottom: 24px
        }

        .quiz-card-header {
            background: linear-gradient(135deg, #1e40af, #3b82f6);
            color: #fff;
            padding: 20px 24px
        }

        .quiz-card-header h3 {
            font-size: 1rem;
            font-weight: 700;
            margin: 0
        }

        .quiz-card-header p {
            font-size: .8rem;
            opacity: .85;
            margin: .35rem 0 0
        }

        .quiz-card-body {
            padding: 24px
        }

        .q-block {
            border: 1.5px solid #e5e7eb;
            border-radius: 10px;
            padding: 16px;
            margin-bottom: 16px
        }

        .q-block .q-text {
            font-size: .88rem;
            font-weight: 600;
            color: #1a1a2e;
            margin-bottom: 12px
        }

        .q-num {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 24px;
            height: 24px;
            background: #1e40af;
            color: #fff;
            border-radius: 6px;
            font-size: .72rem;
            font-weight: 700;
            margin-right: 8px;
            flex-shrink: 0
        }

        .choice-label {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 14px;
            border: 1.5px solid #e5e7eb;
            border-radius: 8px;
            margin-bottom: 8px;
            cursor: pointer;
            transition: all .18s;
            font-size: .85rem
        }

        .choice-label:hover {
            border-color: #3b82f6;
            background: #eff6ff
        }

        .choice-label input[type=radio] {
            display: none
        }

        .choice-label.selected {
            border-color: #3b82f6;
            background: #eff6ff
        }

        .choice-label.correct-ans {
            border-color: #22c55e !important;
            background: #f0fdf4 !important
        }

        .choice-label.wrong-ans {
            border-color: #ef4444 !important;
            background: #fef2f2 !important
        }

        .choice-ltr {
            width: 26px;
            height: 26px;
            border-radius: 6px;
            background: #e5e7eb;
            color: #374151;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: .75rem;
            flex-shrink: 0
        }

        .choice-label.selected .choice-ltr {
            background: #3b82f6;
            color: #fff
        }

        .id-input {
            width: 100%;
            border: 1.5px solid #e5e7eb;
            border-radius: 8px;
            padding: 10px 14px;
            font-size: .88rem;
            font-family: inherit;
            transition: border .2s
        }

        .id-input:focus {
            outline: none;
            border-color: #3b82f6
        }

        .btn-submit-quiz {
            background: linear-gradient(135deg, #1e40af, #3b82f6);
            color: #fff;
            border: none;
            padding: 12px 32px;
            border-radius: 10px;
            font-size: .88rem;
            font-weight: 700;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: opacity .2s;
            width: 100%;
            justify-content: center;
            margin-top: 16px
        }

        .btn-submit-quiz:hover {
            opacity: .9
        }

        .btn-submit-quiz:disabled {
            opacity: .6;
            cursor: not-allowed
        }

        /* ── Result Banner ───────────────────────────────────────────────────── */
        .result-banner {
            border-radius: 12px;
            padding: 20px 24px;
            margin-bottom: 16px;
            display: none
        }

        .result-banner.pass {
            background: #f0fdf4;
            border: 2px solid #86efac
        }

        .result-banner.fail {
            background: #fef2f2;
            border: 2px solid #fca5a5
        }

        .result-banner .score-big {
            font-size: 2rem;
            font-weight: 800
        }

        .result-banner .score-big.pass-clr {
            color: #166534
        }

        .result-banner .score-big.fail-clr {
            color: #991b1b
        }

        /* ── Next section button ─────────────────────────────────────────────── */
        .btn-next-sec {
            display: none;
            background: linear-gradient(135deg, var(--pri), #4F8CFF);
            color: #fff;
            border: none;
            padding: 14px 32px;
            border-radius: 10px;
            font-size: .9rem;
            font-weight: 700;
            cursor: pointer;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            margin-top: 8px;
            transition: opacity .2s
        }

        .btn-next-sec:hover {
            opacity: .9;
            color: #fff
        }

        /* ── Already passed badge ────────────────────────────────────────────── */
        .passed-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #F3F0FF;
            color: #6A5AE0;
            border-radius: 8px;
            padding: 8px 16px;
            font-size: .82rem;
            font-weight: 700;
            margin-bottom: 16px
        }

        /* ── Completed state ─────────────────────────────────────────────────── */
        .lesson-complete {
            text-align: center;
            padding: 48px 24px
        }

        .lesson-complete > i {
            font-size: 3rem;
            color: var(--accent);
            margin-bottom: 16px
        }

        .lesson-complete h3 {
            font-weight: 800;
            color: var(--pri)
        }

        @media(max-width:768px) {
            .sidebar {
                position: fixed;
                left: -280px;
                top: 0;
                height: 100%;
                z-index: 500;
                transition: left .3s
            }

            .sidebar.open {
                left: 0
            }

            .layout {
                display: block
            }

            .main {
                height: 100vh
            }

            .mob-toggle {
                display: flex !important
            }
        }

        .mob-toggle {
            display: none;
            background: var(--pri);
            color: #fff;
            border: none;
            padding: 8px 12px;
            border-radius: 6px;
            cursor: pointer;
            align-items: center;
            gap: 6px;
            font-size: .82rem;
            font-weight: 600
        }
    </style>
</head>

<body>
    <div class="layout">

        <!-- ── Sidebar ──────────────────────────────────────────────────────── -->
        <div class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <h3><i class="fas fa-book-open me-2"></i>Chapter
                    <?= $lesson_number ?>
                </h3>
                <p>
                    <?= count($all_sections) ?> sections ·
                    <?= count($unlocked_ids) ?> unlocked
                </p>
            </div>
            <div class="sidebar-body">
                <?php foreach ($all_sections as $s): ?>
                    <?php
                    $sid = (int) $s['id'];
                    $snum = (int) $s['section_number'];
                    $is_active = $snum === $section_number;
                    $is_unlocked = in_array($sid, $unlocked_ids);

                    // Check if quiz passed for this section
                    $qdone = false;
                    $sq2_stmt = $conn->prepare("SELECT id FROM section_quizzes WHERE section_id = ? LIMIT 1");
                    $sq2_stmt->bind_param("i", $sid);
                    $sq2_stmt->execute();
                    $sqrow = $sq2_stmt->get_result()->fetch_assoc();
                    $sq2_stmt->close();
                    if ($sqrow) {
                        $sq_id_val = (int) $sqrow['id'];
                        $att2_stmt = $conn->prepare("SELECT passed FROM section_quiz_attempts WHERE student_id = ? AND section_quiz_id = ?");
                        $att2_stmt->bind_param("ii", $student_id, $sq_id_val);
                        $att2_stmt->execute();
                        $att2 = $att2_stmt->get_result()->fetch_assoc();
                        $att2_stmt->close();
                        $qdone = $att2 && $att2['passed'];
                    }
                    ?>
                    <?php if ($is_unlocked): ?>
                        <a href="<?= BASE_URL ?>pages/student/lesson.php?lesson=<?= $lesson_number ?>&section=<?= $snum ?>&course_id=<?= $course_id ?>"
                            class="sec-item <?= $is_active ? 'active' : 'unlocked' ?>">
                            <div class="sec-icon <?= $is_active ? 'si-active' : ($qdone ? 'si-done' : 'si-open') ?>">
                                <?php if ($qdone && !$is_active): ?>
                                    <i class="fas fa-check"></i>
                                <?php else: ?>
                                    <?= $snum ?>
                                <?php endif; ?>
                            </div>
                            <div class="sec-info">
                                <div class="stitle">
                                    <?= htmlspecialchars($s['title']) ?>
                                </div>
                                <div class="slabel">Section
                                    <?= $snum ?>
                                    <?= $qdone ? '· Completed' : '' ?>
                                </div>
                            </div>
                        </a>
                    <?php else: ?>
                        <div class="sec-item locked">
                            <div class="sec-icon si-locked"><i class="fas fa-lock" style="font-size:.65rem"></i></div>
                            <div class="sec-info">
                                <div class="stitle">
                                    <?= htmlspecialchars($s['title']) ?>
                                </div>
                                <div class="slabel">Section
                                    <?= $snum ?> · Locked
                                </div>
                            </div>
                            <i class="fas fa-lock lock-icon"></i>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- ── Main ─────────────────────────────────────────────────────────── -->
        <div class="main">
            <div class="topbar">
                <div style="display:flex;align-items:center;gap:12px">
                    <button class="mob-toggle" id="mobToggle"><i class="fas fa-bars"></i> Sections</button>
                    <h1><i class="fas fa-graduation-cap me-2"></i>Chapter
                        <?= $lesson_number ?> — Section
                        <?= $section_number ?>
                    </h1>
                </div>
                <div style="display:flex;gap:8px">
                    <a href="<?= BASE_URL ?>pages/student/chapters.php?course_id=<?= $course_id ?>"
                        class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-arrow-left me-1"></i>Chapters
                    </a>
                </div>
            </div>

            <div class="content-area" id="contentArea">

                <!-- ── Section Content Card ────────────────────────────────────── -->
                <div class="section-card">
                    <div class="section-card-header">
                        <h2>
                            <?= htmlspecialchars($current_section['title']) ?>
                        </h2>
                        <p>Chapter
                            <?= $lesson_number ?> &rsaquo; Section
                            <?= $section_number ?>
                        </p>
                    </div>
                    <div class="section-card-body">
                        <?php if ($current_section['content_text']): ?>
                            <?= $current_section['content_text'] /* HTML intentionally rendered — teacher-controlled content */ ?>
                        <?php else: ?>
                            <p class="text-muted">No content has been added for this section yet.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- ── PDF Viewer Button ──────────────────────────────────────── -->
                <?php if ($current_section['pdf_path']): ?>
                    <div class="section-card" style="padding:16px 24px">
                        <button class="pdf-btn"
                            onclick="openPdf('<?= htmlspecialchars($current_section['pdf_path']) ?>', '<?= htmlspecialchars(addslashes($current_section['title'])) ?>')">
                            <i class="fas fa-file-pdf"></i> Open Lecture PDF
                        </button>
                    </div>
                <?php endif; ?>

                <!-- ── Quiz Section ───────────────────────────────────────────── -->
                <?php if ($quiz && !empty($questions)): ?>
                    <div class="quiz-card" id="quizCard">
                        <div class="quiz-card-header">
                            <h3><i class="fas fa-question-circle me-2"></i>
                                <?= htmlspecialchars($quiz['title']) ?>
                            </h3>
                            <p>
                                <?= count($questions) ?> question
                                <?= count($questions) > 1 ? 's' : '' ?> &nbsp;·&nbsp; Passing score:
                                <?= $quiz['pass_score'] ?>%
                            </p>
                        </div>
                        <div class="quiz-card-body">

                            <!-- Already passed banner -->
                            <?php if ($prev_attempt && $prev_attempt['passed']): ?>
                                <div class="passed-badge">
                                    <i class="fas fa-check-circle"></i>
                                    You already passed this quiz!
                                    <?= $prev_attempt['score'] ?>/
                                    <?= $prev_attempt['total_questions'] ?> (
                                    <?= round($prev_attempt['score'] / $prev_attempt['total_questions'] * 100) ?>%)
                                </div>
                                <?php if ($next_section): ?>
                                    <a href="<?= BASE_URL ?>pages/student/lesson.php?lesson=<?= $lesson_number ?>&section=<?= $next_section['section_number'] ?>&course_id=<?= $course_id ?>"
                                        class="btn-next-sec" style="display:inline-flex">
                                        <i class="fas fa-arrow-right"></i> Continue to
                                        <?= htmlspecialchars($next_section['title']) ?>
                                    </a>
                                <?php else: ?>
                                    <?php
                                    $next_lesson_num = $lesson_number + 1;
                                    $has_next_stmt = $conn->prepare("SELECT id FROM lesson_sections WHERE lesson_number = ? LIMIT 1");
                                    $has_next_stmt->bind_param("i", $next_lesson_num);
                                    $has_next_stmt->execute();
                                    $has_next_chapter = $has_next_stmt->get_result()->fetch_assoc();
                                    $has_next_stmt->close();
                                    ?>
                                    <div class="lesson-complete">
                                        <i class="fas fa-trophy"></i>
                                        <h3>Chapter <?= $lesson_number ?> Complete!</h3>
                                        <p class="text-muted">You have completed all sections and passed all quizzes for Chapter <?= $lesson_number ?>.</p>
                                        <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;margin-top:16px;">
                                            <?php if ($has_next_chapter): ?>
                                                <a href="<?= BASE_URL ?>pages/student/lesson.php?lesson=<?= $next_lesson_num ?>&section=1&course_id=<?= $course_id ?>"
                                                    class="btn-next-sec" style="display:inline-flex">
                                                    <i class="fas fa-arrow-right"></i> Proceed to Chapter <?= $next_lesson_num ?>
                                                </a>
                                            <?php endif; ?>
                                            <a href="<?= BASE_URL ?>pages/student/chapters.php?course_id=<?= $course_id ?>"
                                                class="btn-next-sec" style="display:inline-flex;background:#6b7280;">
                                                <i class="fas fa-book-open"></i> Back to Chapters
                                            </a>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            <?php else: ?>

                                <!-- Result banner (shown after quiz submit) -->
                                <div class="result-banner" id="resultBanner">
                                    <div style="display:flex;align-items:center;gap:16px;flex-wrap:wrap">
                                        <div>
                                            <div class="score-big" id="scoreText"></div>
                                            <div id="scoreLabel" style="font-size:.85rem;font-weight:600;margin-top:2px"></div>
                                        </div>
                                        <div id="scoreMsg" style="font-size:.85rem;flex:1"></div>
                                    </div>
                                </div>

                                <!-- Quiz form -->
                                <div id="quizForm">
                                    <?php foreach ($questions as $idx => $q): ?>
                                        <div class="q-block" id="qblock-<?= $q['id'] ?>">
                                            <div class="q-text">
                                                <span class="q-num">
                                                    <?= $idx + 1 ?>
                                                </span>
                                                <?= htmlspecialchars($q['question_text']) ?>
                                            </div>
                                            <?php if ($q['question_type'] === 'identification'): ?>
                                                <input type="text" class="id-input" id="ans-<?= $q['id'] ?>"
                                                    placeholder="Type your answer here…">
                                            <?php elseif ($q['question_type'] === 'true_false'): ?>
                                                <label class="choice-label" onclick="selectChoice(this, <?= $q['id'] ?>, 0)">
                                                    <input type="radio" name="q<?= $q['id'] ?>" value="True">
                                                    <span class="choice-ltr">T</span>
                                                    <span>True</span>
                                                </label>
                                                <label class="choice-label" onclick="selectChoice(this, <?= $q['id'] ?>, 0)">
                                                    <input type="radio" name="q<?= $q['id'] ?>" value="False">
                                                    <span class="choice-ltr">F</span>
                                                    <span>False</span>
                                                </label>
                                            <?php else: ?>
                                                <?php $letters = ['A', 'B', 'C', 'D', 'E']; ?>
                                                <?php foreach ($q['choices'] as $ci => $ch): ?>
                                                    <label class="choice-label"
                                                        onclick="selectChoice(this, <?= $q['id'] ?>, <?= $ch['id'] ?>)">
                                                        <input type="radio" name="q<?= $q['id'] ?>" value="<?= $ch['id'] ?>">
                                                        <span class="choice-ltr">
                                                            <?= $letters[$ci] ?? $ci + 1 ?>
                                                        </span>
                                                        <span>
                                                            <?= htmlspecialchars($ch['choice_text']) ?>
                                                        </span>
                                                    </label>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>

                                    <button class="btn-submit-quiz" id="submitBtn" onclick="submitQuiz()">
                                        <i class="fas fa-paper-plane"></i> Submit Quiz
                                    </button>
                                </div>

                                <!-- Next section button (shown on pass) -->
                                <?php if ($next_section): ?>
                                    <a href="<?= BASE_URL ?>pages/student/lesson.php?lesson=<?= $lesson_number ?>&section=<?= $next_section['section_number'] ?>&course_id=<?= $course_id ?>"
                                        class="btn-next-sec" id="nextBtn">
                                        <i class="fas fa-arrow-right"></i> Continue to
                                        <?= htmlspecialchars($next_section['title']) ?>
                                    </a>
                                <?php else: ?>
                                    <?php
                                    $next_lesson_num = $lesson_number + 1;
                                    $has_next_stmt = $conn->prepare("SELECT id FROM lesson_sections WHERE lesson_number = ? LIMIT 1");
                                    $has_next_stmt->bind_param("i", $next_lesson_num);
                                    $has_next_stmt->execute();
                                    $has_next_chapter = $has_next_stmt->get_result()->fetch_assoc();
                                    $has_next_stmt->close();
                                    ?>
                                    <?php if ($has_next_chapter): ?>
                                        <a href="<?= BASE_URL ?>pages/student/lesson.php?lesson=<?= $next_lesson_num ?>&section=1&course_id=<?= $course_id ?>"
                                            class="btn-next-sec" id="nextBtn">
                                            <i class="fas fa-arrow-right"></i> Chapter <?= $lesson_number ?> Complete — Proceed to Chapter <?= $next_lesson_num ?>
                                        </a>
                                    <?php else: ?>
                                        <a href="<?= BASE_URL ?>pages/student/chapters.php?course_id=<?= $course_id ?>"
                                            class="btn-next-sec" id="nextBtn">
                                            <i class="fas fa-trophy"></i> All Chapters Complete — Back to Chapters
                                        </a>
                                    <?php endif; ?>
                                <?php endif; ?>

                            <?php endif; /* end not-yet-passed */ ?>
                        </div>
                    </div>
                <?php elseif ($quiz && empty($questions)): ?>
                    <div class="quiz-card">
                        <div class="quiz-card-body">
                            <div class="alert alert-warning mb-0">This section has a quiz but no questions have been added
                                yet.</div>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- No quiz: show "continue" if there's a next section -->
                    <?php if ($next_section && in_array((int) $next_section['id'], $unlocked_ids)): ?>
                        <div class="section-card" style="padding:20px 24px">
                            <p class="text-muted mb-3" style="font-size:.85rem">No quiz for this section.</p>
                            <a href="<?= BASE_URL ?>pages/student/lesson.php?lesson=<?= $lesson_number ?>&section=<?= $next_section['section_number'] ?>&course_id=<?= $course_id ?>"
                                class="btn-next-sec" style="display:inline-flex">
                                <i class="fas fa-arrow-right"></i> Next:
                                <?= htmlspecialchars($next_section['title']) ?>
                            </a>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

            </div><!-- /content-area -->
        </div><!-- /main -->
    </div><!-- /layout -->

    <!-- ── PDF Overlay ──────────────────────────────────────────────────── -->
    <div class="pdf-overlay" id="pdfOverlay">
        <div class="pdf-box">
            <div class="pdf-hd">
                <h5 id="pdfTitle">Lecture Viewer</h5>
                <button class="pdf-close-btn" onclick="closePdf()"><i class="fas fa-times"></i></button>
            </div>
            <div class="pdf-bd">
                <div class="pdf-loading" id="pdfLoading">
                    <div class="pdf-spinner"></div><span>Loading PDF…</span>
                </div>
                <iframe id="pdfFrame" src="" style="display:none;width:100%;height:100%;border:none"></iframe>
            </div>
        </div>
    </div>

    <script src="<?= BASE_URL ?>assets/js/app-alert.js"></script>
    <script>
        // ── Choice selection ──────────────────────────────────────────────────────
        function selectChoice(el, qid, choiceId) {
            el.closest('.q-block').querySelectorAll('.choice-label').forEach(l => l.classList.remove('selected'));
            el.classList.add('selected');
            el.querySelector('input[type=radio]').checked = true;
        }

        // ── Quiz submission ───────────────────────────────────────────────────────
        const quizId = <?= $quiz ? (int) $quiz['id'] : 'null' ?>;
        const passScore = <?= $quiz ? (int) $quiz['pass_score'] : 60 ?>;

        function submitQuiz() {
            const btn = document.getElementById('submitBtn');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Grading…';

            const fd = new FormData();
            fd.append('section_quiz_id', quizId);

            <?php foreach ($questions as $q): ?>
                <?php if ($q['question_type'] === 'identification'): ?>
                    fd.append('q<?= $q['id'] ?>', (document.getElementById('ans-<?= $q['id'] ?>') || {}).value || '');
                <?php else: ?>
                    {
                        const sel = document.querySelector('#qblock-<?= $q['id'] ?> input[type=radio]:checked');
                        fd.append('q<?= $q['id'] ?>', sel ? sel.value : '');
                    }
                <?php endif; ?>
            <?php endforeach; ?>

            fetch('<?= BASE_URL ?>handlers/submit_section_quiz.php', { method: 'POST', body: fd })
                .then(r => r.json())
                .then(data => {
                    if (data.error) { showAppAlert(data.error); btn.disabled = false; btn.innerHTML = '<i class="fas fa-paper-plane"></i> Submit Quiz'; return; }
                    showResult(data);
                })
                .catch(e => { showAppAlert('Network error. Please try again.'); btn.disabled = false; btn.innerHTML = '<i class="fas fa-paper-plane"></i> Submit Quiz'; });
        }

        function showResult(data) {
            const banner = document.getElementById('resultBanner');
            const scoreText = document.getElementById('scoreText');
            const scoreLabel = document.getElementById('scoreLabel');
            const scoreMsg = document.getElementById('scoreMsg');
            const nextBtn = document.getElementById('nextBtn');
            const submitBtn = document.getElementById('submitBtn');

            const pct = data.already_passed ? null : data.percent;
            const passed = data.passed;

            banner.className = 'result-banner ' + (passed ? 'pass' : 'fail');
            if (data.already_passed) {
                scoreText.textContent = '✓ Already Passed';
                scoreText.className = 'score-big pass-clr';
                scoreLabel.textContent = '';
                scoreMsg.textContent = 'You already passed this quiz.';
            } else {
                scoreText.textContent = data.score + ' / ' + data.total + ' (' + data.percent + '%)';
                scoreText.className = 'score-big ' + (passed ? 'pass-clr' : 'fail-clr');
                if (passed) {
                    scoreLabel.textContent = '🎉 Passed!';
                    scoreMsg.innerHTML = `<strong>Great job!</strong> You scored ${data.percent}%, which meets the ${passScore}% passing requirement.${data.next_section_id ? ' The next section is now unlocked!' : (data.next_lesson_number ? ' You have completed Chapter ' + data.lesson_number + '! Chapter ' + data.next_lesson_number + ' is now unlocked.' : ' You have completed all course chapters!')}`;
                } else {
                    scoreLabel.textContent = '✗ Not passed';
                    scoreMsg.innerHTML = `<strong>Keep trying!</strong> You need ${passScore}% to pass. You scored ${data.percent}%. Review the content and try again.`;
                }
            }
            banner.style.display = 'block';
            banner.scrollIntoView({ behavior: 'smooth', block: 'nearest' });

            if (passed) {
                if (nextBtn) nextBtn.style.display = 'inline-flex';
                if (submitBtn) submitBtn.style.display = 'none';
                // Reload sidebar to show unlock (nice-to-have: refresh section state)
                setTimeout(() => { location.reload(); }, 2800);
            } else {
                // Allow resubmit
                if (submitBtn) { submitBtn.disabled = false; submitBtn.innerHTML = '<i class="fas fa-redo"></i> Try Again'; }
            }
        }

        // ── PDF Overlay ───────────────────────────────────────────────────────────
        function openPdf(src, title) {
            const absPath = '<?= BASE_URL ?>' + src.replace(/^\.?\//, '');
            document.getElementById('pdfTitle').textContent = title;
            const frame = document.getElementById('pdfFrame');
            frame.style.display = 'none';
            document.getElementById('pdfLoading').style.display = 'flex';
            document.getElementById('pdfOverlay').classList.add('show');
            setTimeout(() => {
                frame.src = absPath;
                frame.onload = () => { document.getElementById('pdfLoading').style.display = 'none'; frame.style.display = 'block'; };
            }, 300);
        }
        function closePdf() {
            document.getElementById('pdfOverlay').classList.remove('show');
            document.getElementById('pdfFrame').src = '';
        }
        document.getElementById('pdfOverlay').addEventListener('click', e => { if (e.target.id === 'pdfOverlay') closePdf(); });
        document.addEventListener('keydown', e => { if (e.key === 'Escape') closePdf(); });

        // ── Mobile sidebar toggle ─────────────────────────────────────────────────
        const mobBtn = document.getElementById('mobToggle');
        const sidebar = document.getElementById('sidebar');
        if (mobBtn) mobBtn.addEventListener('click', () => sidebar.classList.toggle('open'));
    </script>
</body>

</html>
