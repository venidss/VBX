<?php
session_start();
include __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: " . BASE_URL . "pages/auth/login.php");
    exit();
}

$teacher_id = (int) $_SESSION['user_id'];
$lesson_number = (int) ($_GET['lesson'] ?? 1);
$section_number = (int) ($_GET['section'] ?? 1);
$course_id = (int) ($_GET['course_id'] ?? 1);

// Teacher name
$u_stmt = $conn->prepare("SELECT fullname FROM users WHERE id = ?");
$u_stmt->bind_param("i", $teacher_id);
$u_stmt->execute();
$uRow = $u_stmt->get_result()->fetch_assoc();
$teacher_name = $uRow['fullname'] ?? 'Teacher';

// Fetch all sections for this lesson
$secs_stmt = $conn->prepare("SELECT * FROM lesson_sections WHERE lesson_number = ? ORDER BY section_number");
$secs_stmt->bind_param("i", $lesson_number);
$secs_stmt->execute();
$all_sections = $secs_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$secs_stmt->close();

if (empty($all_sections)) {
    die("Lesson not found.");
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

// TEACHER VIEW: ALL SECTIONS UNLOCKED BY DEFAULT!
$unlocked_ids = array_map(function ($sec) {
    return (int) $sec['id'];
}, $all_sections);

// Fetch quiz for current section
$quiz_stmt = $conn->prepare("SELECT * FROM section_quizzes WHERE section_id = ? LIMIT 1");
$quiz_stmt->bind_param("i", $current_section_id);
$quiz_stmt->execute();
$quiz = $quiz_stmt->get_result()->fetch_assoc();
$quiz_stmt->close();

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
        $choices = $ch_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $ch_stmt->close();
        $q['choices'] = $choices;
        // For identification questions, extract correct answer from choices
        $correct_choice = null;
        foreach ($choices as $ch) {
            if ($ch['is_correct']) {
                $correct_choice = $ch['choice_text'];
                break;
            }
        }
        $q['correct_answer'] = $correct_choice;
        $questions[] = $q;
    }
}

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
        <?= $lesson_number ?> &middot; Section
        <?= $section_number ?> (Teacher View)
    </title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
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
            --bg: #FAFAFF
        }

        body {
            margin: 0;
            font-family: 'Inter', sans-serif;
            background: var(--bg);
            color: #14172B
        }

        .layout {
            display: flex;
            height: 100vh;
            overflow: hidden
        }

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

        .sec-item:not(.active):hover {
            background: #f9fafb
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

        .si-open {
            background: #DCFCE7;
            color: #16a34a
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
            color: #16a34a;
            margin-top: 2px;
            font-weight: 600
        }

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
            justify-content: space-between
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
            cursor: pointer
        }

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
            padding: 20px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center
        }

        .quiz-card-header h3 {
            font-size: 1rem;
            font-weight: 700;
            margin: 0
        }

        .quiz-card-body {
            padding: 24px
        }

        .q-block {
            border: 1.5px solid #e5e7eb;
            border-radius: 10px;
            padding: 16px;
            margin-bottom: 16px;
            background: #fff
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
            margin-right: 8px
        }

        .choice-label {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 14px;
            border: 1.5px solid #e5e7eb;
            border-radius: 8px;
            margin-bottom: 8px;
            font-size: .85rem
        }

        .choice-label.correct-key {
            border-color: #22c55e !important;
            background: #f0fdf4 !important
        }

        .key-tag {
            display: inline-flex;
            align-items: center;
            gap: .3rem;
            background: #22c55e;
            color: #fff;
            font-size: .68rem;
            font-weight: 700;
            padding: .15rem .55rem;
            border-radius: 20px;
            margin-left: auto
        }

        .id-key-box {
            background: #f0fdf4;
            border: 1.5px solid #86efac;
            border-radius: 8px;
            padding: .6rem 1rem;
            font-size: .85rem;
            color: #166534;
            font-weight: 600;
            margin-top: .6rem
        }
    </style>
</head>

<body>
    <div class="layout">

        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h3><i class="fas fa-book-open me-2"></i>Chapter
                    <?= $lesson_number ?> (Teacher)
                </h3>
                <p>
                    <?= count($all_sections) ?> sections &bull; All Unlocked
                </p>
            </div>
            <div class="sidebar-body">
                <?php foreach ($all_sections as $s): ?>
                    <?php
                    $sid = (int) $s['id'];
                    $snum = (int) $s['section_number'];
                    $is_active = $snum === $section_number;
                    ?>
                    <a href="<?= BASE_URL ?>pages/teacher/lesson.php?lesson=<?= $lesson_number ?>&section=<?= $snum ?>&course_id=<?= $course_id ?>"
                        class="sec-item <?= $is_active ? 'active' : '' ?>">
                        <div class="sec-icon <?= $is_active ? 'si-active' : 'si-open' ?>">
                            <?= $snum ?>
                        </div>
                        <div class="sec-info">
                            <div class="stitle">
                                <?= htmlspecialchars($s['title']) ?>
                            </div>
                            <div class="slabel"><i class="fas fa-unlock"></i> Unlocked</div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Main -->
        <div class="main">
            <div class="topbar">
                <div style="display:flex;align-items:center;gap:12px">
                    <h1><i class="fas fa-graduation-cap me-2"></i>Chapter
                        <?= $lesson_number ?> &mdash; Section
                        <?= $section_number ?>
                    </h1>
                    <span class="badge bg-success" style="font-size:.72rem"><i class="fas fa-eye me-1"></i>Answer Keys
                        Revealed</span>
                </div>
                <div style="display:flex;gap:8px">
                    <a href="<?= BASE_URL ?>pages/teacher/chapters.php?course_id=<?= $course_id ?>"
                        class="btn btn-sm btn-outline-primary"><i class="fas fa-arrow-left me-1"></i> Chapters</a>
                    <a href="<?= BASE_URL ?>pages/auth/logout.php" class="btn btn-sm btn-outline-danger"><i
                            class="fas fa-sign-out-alt"></i> Logout</a>
                </div>
            </div>

            <div class="content-area">

                <!-- Section Content -->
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
                            <?= $current_section['content_text'] ?>
                        <?php else: ?>
                            <p class="text-muted">No content text for this section.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- PDF Viewer Button -->
                <?php if ($current_section['pdf_path']): ?>
                    <div class="section-card" style="padding:16px 24px">
                        <button class="pdf-btn"
                            onclick="openPdf('<?= htmlspecialchars($current_section['pdf_path']) ?>', '<?= htmlspecialchars(addslashes($current_section['title'])) ?>')">
                            <i class="fas fa-file-pdf"></i> Open Lecture PDF
                        </button>
                    </div>
                <?php endif; ?>

                <!-- Quiz Section with Revealed Answer Keys -->
                <?php if ($quiz && !empty($questions)): ?>
                    <div class="quiz-card">
                        <div class="quiz-card-header">
                            <div>
                                <h3><i class="fas fa-question-circle me-2"></i>
                                    <?= htmlspecialchars($quiz['title']) ?>
                                </h3>
                                <p style="font-size:.8rem;opacity:.85;margin:.2rem 0 0">
                                    <?= count($questions) ?> question
                                    <?= count($questions) > 1 ? 's' : '' ?> &nbsp;&bull;&nbsp; Passing score:
                                    <?= $quiz['pass_score'] ?>%
                                </p>
                            </div>
                            <span class="badge bg-warning text-dark"><i class="fas fa-key me-1"></i> ANSWER KEY VIEW</span>
                        </div>
                        <div class="quiz-card-body">
                            <?php foreach ($questions as $idx => $q): ?>
                                <div class="q-block">
                                    <div class="q-text">
                                        <span class="q-num">
                                            <?= $idx + 1 ?>
                                        </span>
                                        <?= htmlspecialchars($q['question_text']) ?>
                                    </div>

                                    <?php if ($q['question_type'] === 'true_false'): ?>
                                        <?php
                                        $tf_answer = strtolower(trim($q['correct_answer'] ?? ''));
                                        $tf_is_true = ($tf_answer === 'true' || $tf_answer === '1');
                                        ?>
                                        <div class="choice-label <?= $tf_is_true ? 'correct-key' : '' ?>">
                                            <span class="badge <?= $tf_is_true ? 'bg-success' : 'bg-secondary' ?>"
                                                style="width:26px;height:26px;display:inline-flex;align-items:center;justify-content:center">T</span>
                                            <span style="<?= $tf_is_true ? 'font-weight:700;color:#166534' : '' ?>">True</span>
                                            <?php if ($tf_is_true): ?>
                                                <span class="key-tag"><i class="fas fa-check"></i> CORRECT ANSWER</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="choice-label <?= !$tf_is_true ? 'correct-key' : '' ?>">
                                            <span class="badge <?= !$tf_is_true ? 'bg-success' : 'bg-secondary' ?>"
                                                style="width:26px;height:26px;display:inline-flex;align-items:center;justify-content:center">F</span>
                                            <span style="<?= !$tf_is_true ? 'font-weight:700;color:#166534' : '' ?>">False</span>
                                            <?php if (!$tf_is_true): ?>
                                                <span class="key-tag"><i class="fas fa-check"></i> CORRECT ANSWER</span>
                                            <?php endif; ?>
                                        </div>
                                    <?php elseif ($q['question_type'] === 'identification'): ?>
                                        <?php $id_answer = strtoupper($q['correct_answer'] ?? ''); ?>
                                        <div style="margin-bottom:8px">
                                            <label
                                                style="font-size:.75rem;font-weight:600;color:#5A5980;display:block;margin-bottom:4px">Fill
                                                in the blank: <span style="color:#6A5AE0;font-style:italic">(Answers are shown in
                                                    uppercase)</span></label>
                                            <input type="text" class="form-control" value="<?= htmlspecialchars($id_answer) ?>"
                                                readonly placeholder="<?= $id_answer ? '' : 'No answer recorded' ?>"
                                                style="background:#f0fdf4;border-color:#86efac;font-weight:700;color:#166534;font-size:.9rem;text-transform:uppercase;letter-spacing:.04em">
                                        </div>
                                        <div class="id-key-box">
                                            <i class="fas fa-key me-1"></i> Answer Key:
                                            <strong
                                                style="text-transform:uppercase;letter-spacing:.04em"><?= htmlspecialchars($id_answer ?: 'No answer recorded') ?></strong>
                                        </div>
                                    <?php else: ?>
                                        <?php $letters = ['A', 'B', 'C', 'D', 'E']; ?>
                                        <?php foreach ($q['choices'] as $ci => $ch): ?>
                                            <?php $is_correct = (bool) $ch['is_correct']; ?>
                                            <div class="choice-label <?= $is_correct ? 'correct-key' : '' ?>">
                                                <span class="badge <?= $is_correct ? 'bg-success' : 'bg-secondary' ?>"
                                                    style="width:26px;height:26px;display:inline-flex;align-items:center;justify-content:center">
                                                    <?= $letters[$ci] ?? $ci + 1 ?>
                                                </span>
                                                <span style="<?= $is_correct ? 'font-weight:700;color:#166534' : '' ?>">
                                                    <?= htmlspecialchars($ch['choice_text']) ?>
                                                </span>
                                                <?php if ($is_correct): ?>
                                                    <span class="key-tag"><i class="fas fa-check"></i> CORRECT ANSWER</span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>

                            <?php if ($next_section): ?>
                                <a href="<?= BASE_URL ?>pages/teacher/lesson.php?lesson=<?= $lesson_number ?>&section=<?= $next_section['section_number'] ?>&course_id=<?= $course_id ?>"
                                    style="display:inline-flex;align-items:center;gap:8px;margin-top:12px;background:linear-gradient(135deg,#6A5AE0,#4F8CFF);color:#fff;text-decoration:none;padding:11px 22px;border-radius:10px;font-size:.88rem;font-weight:700;transition:opacity .18s"
                                    onmouseover="this.style.opacity='.85'" onmouseout="this.style.opacity='1'">
                                    <i class="fas fa-arrow-right"></i> Next Section:
                                    <?= htmlspecialchars($next_section['title']) ?>
                                </a>
                            <?php else: ?>
                                <a href="<?= BASE_URL ?>pages/teacher/chapters.php?course_id=<?= $course_id ?>"
                                    style="display:inline-flex;align-items:center;gap:8px;margin-top:12px;background:linear-gradient(135deg,#6A5AE0,#4F8CFF);color:#fff;text-decoration:none;padding:11px 22px;border-radius:10px;font-size:.88rem;font-weight:700;transition:opacity .18s"
                                    onmouseover="this.style.opacity='.85'" onmouseout="this.style.opacity='1'">
                                    <i class="fas fa-book-open"></i> Back to Chapters
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </div>

    <!-- PDF Overlay -->
    <div class="pdf-overlay" id="pdfOverlay">
        <div class="pdf-box">
            <div class="pdf-hd">
                <h5 id="pdfTitle">Lecture Viewer</h5>
                <button class="pdf-close-btn" onclick="closePdf()"><i class="fas fa-times"></i></button>
            </div>
            <div style="flex:1;position:relative">
                <iframe id="pdfFrame" src="" style="width:100%;height:100%;border:none"></iframe>
            </div>
        </div>
    </div>

    <script>
        function openPdf(path, title) {
            document.getElementById('pdfTitle').innerText = title;
            document.getElementById('pdfFrame').src = '<?= BASE_URL ?>' + path.replace(/^\.?\//, '');
            document.getElementById('pdfOverlay').classList.add('show');
        }
        function closePdf() {
            document.getElementById('pdfOverlay').classList.remove('show');
            document.getElementById('pdfFrame').src = '';
        }
    </script>
</body>

</html>
