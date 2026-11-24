<?php
/**
 * Standalone Testing Tool: Unlock All Lessons, Chapters & Simulations
 * 
 * You can access this via browser:
 *   http://localhost/capstone/unlock_for_testing.php
 * Or via command line (CLI):
 *   php unlock_for_testing.php
 * 
 * When done testing, simply delete this file!
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$isCli = (php_sapi_name() === 'cli');

// Database connection
$configFile = __DIR__ . '/config/db.php';
if (!file_exists($configFile)) {
    die("Database configuration not found at {$configFile}\n");
}
require_once $configFile;

// Fetch all students
$studentsResult = $conn->query("SELECT id, username, fullname, email, grade_section FROM users WHERE role = 'student' ORDER BY id ASC");
$students = [];
if ($studentsResult) {
    while ($row = $studentsResult->fetch_assoc()) {
        $students[] = $row;
    }
}

// Fetch all courses
$coursesResult = $conn->query("SELECT id, course_name FROM courses ORDER BY id ASC");
$courses = [];
if ($coursesResult) {
    while ($row = $coursesResult->fetch_assoc()) {
        $courses[] = $row;
    }
}

// Fetch all lesson sections
$sectionsResult = $conn->query("SELECT ls.id, ls.lesson_number, ls.section_number, ls.title, sq.id AS quiz_id 
                               FROM lesson_sections ls 
                               LEFT JOIN section_quizzes sq ON sq.section_id = ls.id 
                               ORDER BY ls.lesson_number ASC, ls.section_number ASC");
$sections = [];
if ($sectionsResult) {
    while ($row = $sectionsResult->fetch_assoc()) {
        $sections[] = $row;
    }
}

// Simulation problems list
$simulationProblems = [
    'var1', 'var2', 'var3', 'var4', 'var5',
    'if1', 'if2', 'if3', 'if4', 'if5',
    'loop1', 'loop2', 'loop3', 'loop4', 'loop5',
    'str1', 'str2', 'str3', 'str4', 'str5',
    'gui1', 'gui2', 'gui3', 'gui4', 'gui5', 'gui6', 'gui7', 'gui8', 'gui9', 'gui10',
    'arr1', 'arr2', 'arr3', 'arr4', 'arr5',
    '1d_arr1', '1d_arr2', '1d_arr3', '1d_arr4', '1d_arr5',
    '2d_arr1', '2d_arr2', '2d_arr3', '2d_arr4', '2d_arr5',
    'dyn_arr1', 'dyn_arr2', 'dyn_arr3', 'dyn_arr4'
];

// Helper: Target student IDs
function getTargetStudentIds($conn, $selection, $students) {
    if ($selection === 'all') {
        return array_column($students, 'id');
    }
    $targetId = (int)$selection;
    if ($targetId > 0) {
        return [$targetId];
    }
    // Fallback: check session or first student
    if (!empty($_SESSION['user_id'])) {
        return [(int)$_SESSION['user_id']];
    }
    return !empty($students) ? [(int)$students[0]['id']] : [];
}

// Helper: Unlock Lessons & Chapters
function unlockLessonsAndChapters($conn, array $studentIds, array $sections, array $courses) {
    $unlockedSections = 0;
    $passedQuizzes = 0;
    $enrolledCount = 0;

    foreach ($studentIds as $sid) {
        // 1. Enroll in all courses so student can access them
        foreach ($courses as $c) {
            $cid = (int)$c['id'];
            $stmt = $conn->prepare("INSERT IGNORE INTO enrollments (course_id, student_id) VALUES (?, ?)");
            if ($stmt) {
                $stmt->bind_param("ii", $cid, $sid);
                if ($stmt->execute() && $stmt->affected_rows > 0) {
                    $enrolledCount++;
                }
                $stmt->close();
            }
        }

        // 2. Unlock all sections in student_section_progress
        foreach ($sections as $s) {
            $secId = (int)$s['id'];
            $stmt = $conn->prepare("INSERT INTO student_section_progress (student_id, section_id, unlocked, unlocked_at) 
                                    VALUES (?, ?, 1, NOW()) 
                                    ON DUPLICATE KEY UPDATE unlocked = 1, unlocked_at = NOW()");
            $stmt->bind_param("ii", $sid, $secId);
            $stmt->execute();
            $unlockedSections++;
            $stmt->close();

            // 3. Mark all section quizzes as passed in section_quiz_attempts
            if (!empty($s['quiz_id'])) {
                $quizId = (int)$s['quiz_id'];
                $stmt = $conn->prepare("INSERT INTO section_quiz_attempts (student_id, section_quiz_id, score, total_questions, passed, attempted_at) 
                                        VALUES (?, ?, 100, 100, 1, NOW()) 
                                        ON DUPLICATE KEY UPDATE passed = 1, score = 100, total_questions = 100, attempted_at = NOW()");
                $stmt->bind_param("ii", $sid, $quizId);
                $stmt->execute();
                $passedQuizzes++;
                $stmt->close();
            }
        }
    }

    return [
        'students_count' => count($studentIds),
        'sections_unlocked' => $unlockedSections,
        'quizzes_passed' => $passedQuizzes
    ];
}

// Helper: Unlock Simulations
function unlockSimulations($conn, array $studentIds, array $problems) {
    $count = 0;
    foreach ($studentIds as $sid) {
        $sidStr = (string)$sid;
        foreach ($problems as $pid) {
            $code = "' Completed for testing\nConsole.WriteLine(\"Done\")";
            $stmt = $conn->prepare("INSERT INTO vbnet_simulations (student_id, problem_id, code, tab_switches, time_taken) 
                                    VALUES (?, ?, ?, 0, '00:00') 
                                    ON DUPLICATE KEY UPDATE code = VALUES(code)");
            $stmt->bind_param("sss", $sidStr, $pid, $code);
            $stmt->execute();
            $count++;
            $stmt->close();
        }
    }
    return ['problems_unlocked' => $count];
}

// Helper: Reset / Re-lock Progress
function relockLessonsAndChapters($conn, array $studentIds) {
    $delProgress = 0;
    $delAttempts = 0;
    foreach ($studentIds as $sid) {
        $stmt = $conn->prepare("DELETE FROM student_section_progress WHERE student_id = ?");
        $stmt->bind_param("i", $sid);
        $stmt->execute();
        $delProgress += $stmt->affected_rows;
        $stmt->close();

        $stmt2 = $conn->prepare("DELETE FROM section_quiz_attempts WHERE student_id = ?");
        $stmt2->bind_param("i", $sid);
        $stmt2->execute();
        $delAttempts += $stmt2->affected_rows;
        $stmt2->close();
    }
    return ['progress_cleared' => $delProgress, 'quizzes_cleared' => $delAttempts];
}

// Helper: Reset Simulations
function relockSimulations($conn, array $studentIds) {
    $count = 0;
    foreach ($studentIds as $sid) {
        $sidStr = (string)$sid;
        $stmt = $conn->prepare("DELETE FROM vbnet_simulations WHERE student_id = ?");
        $stmt->bind_param("s", $sidStr);
        $stmt->execute();
        $count += $stmt->affected_rows;
        $stmt->close();
    }
    return ['simulations_cleared' => $count];
}

// ── Handle CLI Execution ─────────────────────────────────────────────────────
if ($isCli) {
    echo "========================================================\n";
    echo "  TEST TOOL: UNLOCK ALL LESSONS & CHAPTERS\n";
    echo "========================================================\n";
    $allIds = array_column($students, 'id');
    if (empty($allIds)) {
        echo "No students found in database.\n";
        exit(1);
    }
    $res = unlockLessonsAndChapters($conn, $allIds, $sections, $courses);
    echo "✓ Unlocked all lessons and chapters for {$res['students_count']} student(s)!\n";
    echo "  - Total sections unlocked: {$res['sections_unlocked']}\n";
    echo "  - Total quizzes passed: {$res['quizzes_passed']}\n";
    
    $simRes = unlockSimulations($conn, $allIds, $simulationProblems);
    echo "  - Total simulation problems unlocked: {$simRes['problems_unlocked']}\n";
    echo "\nDone! All chapters and lessons are now accessible for testing.\n";
    exit(0);
}

// ── Handle Web POST Actions ──────────────────────────────────────────────────
$message = null;
$messageType = 'success';
$selectedStudent = $_POST['student_id'] ?? ($_SESSION['user_id'] ?? ($students[0]['id'] ?? 'all'));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $targetStudents = getTargetStudentIds($conn, $selectedStudent, $students);

    if (empty($targetStudents)) {
        $message = "No student selected or found.";
        $messageType = "danger";
    } else {
        if ($action === 'unlock_lessons') {
            $res = unlockLessonsAndChapters($conn, $targetStudents, $sections, $courses);
            $message = "🎉 Successfully unlocked all " . count($sections) . " sections & passed all chapter quizzes for " . count($targetStudents) . " student(s)! All chapters and lessons are now fully accessible.";
            $messageType = "success";
        } elseif ($action === 'unlock_simulations') {
            $res = unlockSimulations($conn, $targetStudents, $simulationProblems);
            $message = "🚀 Successfully unlocked all " . count($simulationProblems) . " VB.NET simulation problems for " . count($targetStudents) . " student(s)!";
            $messageType = "success";
        } elseif ($action === 'unlock_all') {
            $res1 = unlockLessonsAndChapters($conn, $targetStudents, $sections, $courses);
            $res2 = unlockSimulations($conn, $targetStudents, $simulationProblems);
            $message = "⚡ ALL IN ONE: Unlocked all chapters, lessons, quizzes, and simulation problems for " . count($targetStudents) . " student(s)!";
            $messageType = "success";
        } elseif ($action === 'relock_lessons') {
            $res = relockLessonsAndChapters($conn, $targetStudents);
            $message = "🔒 Lessons and Chapters locked back to initial state for " . count($targetStudents) . " student(s).";
            $messageType = "warning";
        } elseif ($action === 'relock_simulations') {
            $res = relockSimulations($conn, $targetStudents);
            $message = "🔒 Simulations reset back to locked state for " . count($targetStudents) . " student(s).";
            $messageType = "warning";
        }
    }
}

// Compute statistics for the currently selected student
$stats = [
    'sections_unlocked' => 0,
    'total_sections' => count($sections),
    'quizzes_passed' => 0,
    'total_quizzes' => count(array_filter($sections, fn($s) => !empty($s['quiz_id']))),
    'simulations_unlocked' => 0,
    'total_simulations' => count($simulationProblems)
];

$inspectId = ($selectedStudent === 'all') ? ($students[0]['id'] ?? 0) : (int)$selectedStudent;
if ($inspectId > 0) {
    $secCountQ = $conn->query("SELECT COUNT(*) AS c FROM student_section_progress WHERE student_id = {$inspectId} AND unlocked = 1");
    if ($secCountQ) $stats['sections_unlocked'] = (int)$secCountQ->fetch_assoc()['c'];

    $quizCountQ = $conn->query("SELECT COUNT(*) AS c FROM section_quiz_attempts WHERE student_id = {$inspectId} AND passed = 1");
    if ($quizCountQ) $stats['quizzes_passed'] = (int)$quizCountQ->fetch_assoc()['c'];

    $simCountQ = $conn->query("SELECT COUNT(*) AS c FROM vbnet_simulations WHERE student_id = '{$inspectId}'");
    if ($simCountQ) $stats['simulations_unlocked'] = (int)$simCountQ->fetch_assoc()['c'];
}

$firstCourseId = !empty($courses) ? (int)$courses[0]['id'] : 1;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Testing Tool — Unlock All Lessons & Chapters</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Fira+Code:wght@500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #6A5AE0;
            --primary-dark: #5846db;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --bg: #0f172a;
            --card-bg: #1e293b;
            --card-border: #334155;
            --text-light: #f8fafc;
            --text-muted: #94a3b8;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg);
            color: var(--text-light);
            min-height: 100vh;
            padding: 30px 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .container {
            width: 100%;
            max-width: 820px;
        }

        .header-card {
            background: linear-gradient(135deg, rgba(106, 90, 224, 0.25), rgba(79, 140, 255, 0.15));
            border: 1px solid rgba(106, 90, 224, 0.4);
            border-radius: 16px;
            padding: 26px 30px;
            margin-bottom: 24px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.35);
        }

        .badge-dev {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(245, 158, 11, 0.2);
            color: #fbbf24;
            border: 1px solid rgba(245, 158, 11, 0.4);
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 12px;
        }

        .title {
            font-size: 26px;
            font-weight: 800;
            margin-bottom: 8px;
            color: #fff;
        }

        .desc {
            color: var(--text-muted);
            font-size: 14px;
            line-height: 1.6;
        }

        .alert-box {
            padding: 14px 18px;
            border-radius: 10px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 14px;
            font-weight: 500;
        }

        .alert-success {
            background: rgba(16, 185, 129, 0.15);
            border: 1px solid rgba(16, 185, 129, 0.4);
            color: #34d399;
        }

        .alert-warning {
            background: rgba(245, 158, 11, 0.15);
            border: 1px solid rgba(245, 158, 11, 0.4);
            color: #fbbf24;
        }

        .alert-danger {
            background: rgba(239, 68, 68, 0.15);
            border: 1px solid rgba(239, 68, 68, 0.4);
            color: #f87171;
        }

        .main-card {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 16px;
            padding: 26px 30px;
            margin-bottom: 24px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.25);
        }

        .field-label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--text-muted);
            margin-bottom: 8px;
        }

        .select-input {
            width: 100%;
            background: #0f172a;
            border: 1px solid var(--card-border);
            color: #fff;
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 15px;
            margin-bottom: 20px;
            outline: none;
            transition: border-color 0.2s;
        }

        .select-input:focus {
            border-color: var(--primary);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 14px;
            margin-bottom: 26px;
        }

        .stat-box {
            background: rgba(15, 23, 42, 0.6);
            border: 1px solid var(--card-border);
            border-radius: 12px;
            padding: 16px 18px;
        }

        .stat-num {
            font-size: 22px;
            font-weight: 800;
            color: #fff;
            margin-bottom: 4px;
        }

        .stat-label {
            font-size: 12px;
            color: var(--text-muted);
        }

        .button-group {
            display: flex;
            flex-direction: column;
            gap: 12px;
            margin-bottom: 20px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            border: none;
            border-radius: 10px;
            padding: 14px 22px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
        }

        .btn-super {
            background: linear-gradient(135deg, #8B5CF6, #3B82F6);
            color: #fff;
            box-shadow: 0 4px 15px rgba(139, 92, 246, 0.4);
            font-size: 16px;
            padding: 16px 24px;
        }

        .btn-super:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(139, 92, 246, 0.5);
        }

        .btn-primary {
            background: #6A5AE0;
            color: #fff;
        }

        .btn-primary:hover {
            background: #5846db;
        }

        .btn-secondary {
            background: #334155;
            color: #f1f5f9;
        }

        .btn-secondary:hover {
            background: #475569;
        }

        .btn-danger-outline {
            background: transparent;
            border: 1px solid rgba(239, 68, 68, 0.5);
            color: #f87171;
        }

        .btn-danger-outline:hover {
            background: rgba(239, 68, 68, 0.15);
            border-color: var(--danger);
        }

        .quick-links {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 14px;
        }

        .btn-link {
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid var(--card-border);
            color: #93c5fd;
            padding: 10px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s;
        }

        .btn-link:hover {
            background: rgba(255, 255, 255, 0.12);
            color: #fff;
            transform: translateY(-1px);
        }

        .delete-tip {
            font-size: 12px;
            color: #64748b;
            text-align: center;
            margin-top: 24px;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header-card">
            <span class="badge-dev"><i class="fas fa-flask"></i> Testing Tool</span>
            <h1 class="title">Unlock All Lessons in Chapter</h1>
            <p class="desc">
                Use this separate utility to instantly unlock all lessons, chapters, section quizzes, and simulation problems for rapid testing. When you are done, simply delete this file (<code>unlock_for_testing.php</code>).
            </p>
        </div>

        <!-- Alert Notification -->
        <?php if ($message): ?>
            <div class="alert-box alert-<?= $messageType ?>">
                <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle' ?>"></i>
                <div><?= htmlspecialchars($message) ?></div>
            </div>
        <?php endif; ?>

        <!-- Control Form -->
        <div class="main-card">
            <form method="POST" id="unlockForm">
                <label class="field-label" for="student_id">Select Student Account:</label>
                <select name="student_id" id="student_id" class="select-input" onchange="document.getElementById('unlockForm').submit();">
                    <option value="all" <?= $selectedStudent === 'all' ? 'selected' : '' ?>>★ ALL Students (Bulk Unlock)</option>
                    <?php foreach ($students as $stu): ?>
                        <option value="<?= $stu['id'] ?>" <?= (string)$selectedStudent === (string)$stu['id'] ? 'selected' : '' ?>>
                            #<?= $stu['id'] ?> - <?= htmlspecialchars($stu['fullname'] ?: $stu['username']) ?> 
                            (<?= htmlspecialchars($stu['username']) ?><?= $stu['grade_section'] ? ' | ' . htmlspecialchars($stu['grade_section']) : '' ?>)
                            <?= !empty($_SESSION['user_id']) && (int)$_SESSION['user_id'] === (int)$stu['id'] ? ' [Currently Logged In]' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <!-- Current Status -->
                <div class="stats-grid">
                    <div class="stat-box">
                        <div class="stat-num"><?= $stats['sections_unlocked'] ?> / <?= $stats['total_sections'] ?></div>
                        <div class="stat-label">Lesson Sections Unlocked</div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-num"><?= $stats['quizzes_passed'] ?> / <?= $stats['total_quizzes'] ?></div>
                        <div class="stat-label">Section Quizzes Passed</div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-num"><?= $stats['simulations_unlocked'] ?> / <?= $stats['total_simulations'] ?></div>
                        <div class="stat-label">Simulation Problems Unlocked</div>
                    </div>
                </div>

                <!-- Actions -->
                <div class="button-group">
                    <button type="submit" name="action" value="unlock_all" class="btn btn-super">
                        <i class="fas fa-bolt"></i> ⚡ UNLOCK EVERYTHING (Lessons, Chapters & Simulation)
                    </button>
                    <button type="submit" name="action" value="unlock_lessons" class="btn btn-primary">
                        <i class="fas fa-lock-open"></i> Unlock All Lessons & Chapters Only
                    </button>
                    <button type="submit" name="action" value="unlock_simulations" class="btn btn-secondary">
                        <i class="fas fa-code"></i> Unlock All Simulation Lab Problems Only
                    </button>
                    <div style="display: flex; gap: 10px; margin-top: 10px;">
                        <button type="submit" name="action" value="relock_lessons" class="btn btn-danger-outline" style="flex: 1;" onclick="return confirm('Lock lessons and quizzes back to start?');">
                            <i class="fas fa-lock"></i> Re-lock Lessons
                        </button>
                        <button type="submit" name="action" value="relock_simulations" class="btn btn-danger-outline" style="flex: 1;" onclick="return confirm('Reset simulation progress?');">
                            <i class="fas fa-undo"></i> Re-lock Simulations
                        </button>
                    </div>
                </div>
            </form>

            <!-- Quick Navigation Links -->
            <div style="margin-top: 24px; padding-top: 18px; border-top: 1px solid var(--card-border);">
                <span class="field-label">Quick Jump to Test:</span>
                <div class="quick-links">
                    <a href="pages/student/chapters.php?course_id=<?= $firstCourseId ?>" class="btn-link" target="_blank">
                        <i class="fas fa-book-open"></i> Chapters View <i class="fas fa-external-link-alt" style="font-size:10px;"></i>
                    </a>
                    <a href="pages/student/lesson.php?lesson=1&section=1&course_id=<?= $firstCourseId ?>" class="btn-link" target="_blank">
                        <i class="fas fa-graduation-cap"></i> Lesson 1 <i class="fas fa-external-link-alt" style="font-size:10px;"></i>
                    </a>
                    <a href="pages/student/lesson.php?lesson=2&section=1&course_id=<?= $firstCourseId ?>" class="btn-link" target="_blank">
                        <i class="fas fa-graduation-cap"></i> Lesson 2 <i class="fas fa-external-link-alt" style="font-size:10px;"></i>
                    </a>
                    <a href="pages/student/lesson.php?lesson=5&section=1&course_id=<?= $firstCourseId ?>" class="btn-link" target="_blank">
                        <i class="fas fa-graduation-cap"></i> Lesson 5 (Final Chapter) <i class="fas fa-external-link-alt" style="font-size:10px;"></i>
                    </a>
                    <a href="views/vbnet_simulation.php?course_id=<?= $firstCourseId ?>" class="btn-link" target="_blank">
                        <i class="fas fa-laptop-code"></i> Code Lab Simulation <i class="fas fa-external-link-alt" style="font-size:10px;"></i>
                    </a>
                    <a href="pages/student/dashboard.php" class="btn-link" target="_blank">
                        <i class="fas fa-home"></i> Student Dashboard <i class="fas fa-external-link-alt" style="font-size:10px;"></i>
                    </a>
                </div>
            </div>
        </div>

        <p class="delete-tip">
            <i class="fas fa-info-circle"></i> This script is completely standalone and isolated. When finished testing, delete <code>unlock_for_testing.php</code> from your project root.
        </p>
    </div>
</body>
</html>
