<?php
session_start();
include __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: " . BASE_URL . "pages/auth/login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$uStmt = $conn->prepare("SELECT fullname FROM users WHERE id=?");
$uStmt->bind_param("i", $teacher_id);
$uStmt->execute();
$teacher_name = $uStmt->get_result()->fetch_assoc()['fullname'] ?? 'Teacher';

$course_id = $_GET['course_id'] ?? null;
if (!$course_id) {
    // Get first course taught by teacher or fallback to 1
    $cStmt = $conn->prepare("SELECT id, course_name FROM courses WHERE teacher_id = ? ORDER BY id ASC LIMIT 1");
    $cStmt->bind_param("i", $teacher_id);
    $cStmt->execute();
    $cRow = $cStmt->get_result()->fetch_assoc();
    $course_id = $cRow['id'] ?? 1;
    $course_name = $cRow['course_name'] ?? 'Visual Basic Programming';
} else {
    $cStmt = $conn->prepare("SELECT course_name FROM courses WHERE id = ?");
    $cStmt->bind_param("i", $course_id);
    $cStmt->execute();
    $cRow = $cStmt->get_result()->fetch_assoc();
    $course_name = $cRow['course_name'] ?? 'Visual Basic Programming';
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Chapters & Lessons – Teacher View</title>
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
            opacity: .85;
            margin: .2rem 0 0
        }

        .teacher-badge {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            background: rgba(255, 255, 255, .2);
            border: 1px solid rgba(255, 255, 255, .3);
            color: #fff;
            font-size: .78rem;
            font-weight: 700;
            padding: .35rem .85rem;
            border-radius: 20px
        }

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

        .unlocked-tag {
            background: #DCFCE7;
            color: #16a34a;
            font-size: .65rem;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 20px;
            margin-left: 6px;
            vertical-align: middle
        }
    </style>
</head>

<body>
    <div class="main">
        <div class="topbar">
            <div class="topbar-left">
                <h1>Chapters & Lessons (Teacher Mode)</h1>
                <p>
                    <?= htmlspecialchars($course_name) ?>
                </p>
            </div>
            <a href="<?= BASE_URL ?>pages/auth/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
        <div class="content">

            <div class="ch-banner">
                <div>
                    <h1><i class="fas fa-book-open" style="margin-right:.4rem"></i>Course Chapters (Teacher Access)</h1>
                    <p>
                        <?= htmlspecialchars($course_name) ?> &bull; All sections unlocked with quiz answers revealed
                        for reference
                    </p>
                </div>
                <div class="teacher-badge"><i class="fas fa-unlock-alt"></i> Teacher View (All Unlocked)</div>
            </div>

            <!-- Chapter 1 -->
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
                            <a href="<?= BASE_URL ?>pages/teacher/lesson.php?lesson=1&section=1&course_id=<?= $course_id ?>"
                                class="text-decoration-none">
                                <div class="topic-icon ti-lesson"><i class="fas fa-layer-group"></i></div>
                            </a>
                            <div>
                                <a href="<?= BASE_URL ?>pages/teacher/lesson.php?lesson=1&section=1&course_id=<?= $course_id ?>"
                                    class="text-decoration-none text-dark">
                                    <div class="topic-title">Lesson 1: How to install VB.NET using Visual Studio 2022
                                        <span class="unlocked-tag"><i class="fas fa-key"></i> UNLOCKED + KEYS
                                            REVEALED</span>
                                    </div>
                                </a>
                                <div class="topic-description">Step-by-step guide with section content &amp; quiz answer
                                    keys</div>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Chapter 2 -->
            <div class="chapter-section">
                <div class="chapter-header open" data-target="chapter2">
                    <div class="ch-left">
                        <div class="ch-num">2</div>
                        <div class="ch-title">Chapter 2: Visual Basic.Net as Programming Language</div>
                    </div>
                    <div style="display:flex;align-items:center;gap:.75rem">
                        <span class="ch-badge">2 Lessons</span>
                        <i class="fas fa-chevron-right ch-chevron"></i>
                    </div>
                </div>
                <div class="chapter-body" id="chapter2">
                    <ul class="topic-list">
                        <li class="topic-item">
                            <a href="<?= BASE_URL ?>pages/teacher/lesson.php?lesson=2&section=1&course_id=<?= $course_id ?>"
                                class="text-decoration-none">
                                <div class="topic-icon ti-lesson"><i class="fas fa-layer-group"></i></div>
                            </a>
                            <div>
                                <a href="<?= BASE_URL ?>pages/teacher/lesson.php?lesson=2&section=1&course_id=<?= $course_id ?>"
                                    class="text-decoration-none text-dark">
                                    <div class="topic-title">Lesson 2: Visual Basic its Environment and Functions <span
                                            class="unlocked-tag"><i class="fas fa-key"></i> UNLOCKED + KEYS
                                            REVEALED</span></div>
                                </a>
                                <div class="topic-description">Introduction to VB.NET, IDE layout, and creating new
                                    projects</div>
                            </div>
                        </li>
                        <li class="topic-item" style="margin-top:.3rem;border-top:1px dashed #e5e7eb;padding-top:.8rem">
                            <a href="<?= BASE_URL ?>pages/teacher/lesson.php?lesson=2&section=2&course_id=<?= $course_id ?>"
                                class="text-decoration-none">
                                <div class="topic-icon ti-lesson"><i class="fas fa-layer-group"></i></div>
                            </a>
                            <div>
                                <a href="<?= BASE_URL ?>pages/teacher/lesson.php?lesson=2&section=2&course_id=<?= $course_id ?>"
                                    class="text-decoration-none text-dark">
                                    <div class="topic-title">Lesson 3: Basic Controls and Their Properties <span
                                            class="unlocked-tag"><i class="fas fa-key"></i> UNLOCKED + KEYS
                                            REVEALED</span></div>
                                </a>
                                <div class="topic-description">Buttons, TextBoxes, Labels, CheckBoxes, RadioButtons,
                                    Timer &amp; section quiz</div>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Chapter 3 -->
            <div class="chapter-section">
                <div class="chapter-header open" data-target="chapter3">
                    <div class="ch-left">
                        <div class="ch-num">3</div>
                        <div class="ch-title">Chapter 3: Variables, Constants and Data Types</div>
                    </div>
                    <div style="display:flex;align-items:center;gap:.75rem">
                        <span class="ch-badge">3 Lessons</span>
                        <i class="fas fa-chevron-right ch-chevron"></i>
                    </div>
                </div>
                <div class="chapter-body" id="chapter3">
                    <ul class="topic-list">
                        <li class="topic-item">
                            <a href="<?= BASE_URL ?>pages/teacher/lesson.php?lesson=3&section=1&course_id=<?= $course_id ?>"
                                class="text-decoration-none">
                                <div class="topic-icon ti-lesson"><i class="fas fa-layer-group"></i></div>
                            </a>
                            <div>
                                <a href="<?= BASE_URL ?>pages/teacher/lesson.php?lesson=3&section=1&course_id=<?= $course_id ?>"
                                    class="text-decoration-none text-dark">
                                    <div class="topic-title">Lesson 4: Variable and Constant Declaration <span
                                            class="unlocked-tag"><i class="fas fa-key"></i> UNLOCKED + KEYS
                                            REVEALED</span></div>
                                </a>
                                <div class="topic-description">Data types, variable and constant declaration with quiz
                                    keys</div>
                            </div>
                        </li>
                        <li class="topic-item" style="margin-top:.3rem;border-top:1px dashed #e5e7eb;padding-top:.8rem">
                            <a href="<?= BASE_URL ?>pages/teacher/lesson.php?lesson=3&section=2&course_id=<?= $course_id ?>"
                                class="text-decoration-none">
                                <div class="topic-icon ti-lesson"><i class="fas fa-layer-group"></i></div>
                            </a>
                            <div>
                                <a href="<?= BASE_URL ?>pages/teacher/lesson.php?lesson=3&section=2&course_id=<?= $course_id ?>"
                                    class="text-decoration-none text-dark">
                                    <div class="topic-title">Lesson 5: Visual Basic Operators and Data Formats <span
                                            class="unlocked-tag"><i class="fas fa-key"></i> UNLOCKED + KEYS
                                            REVEALED</span></div>
                                </a>
                                <div class="topic-description">Arithmetic, assignment, relational, logical operators and
                                    formatting</div>
                            </div>
                        </li>
                        <li class="topic-item" style="margin-top:.3rem;border-top:1px dashed #e5e7eb;padding-top:.8rem">
                            <a href="<?= BASE_URL ?>pages/teacher/lesson.php?lesson=3&section=3&course_id=<?= $course_id ?>"
                                class="text-decoration-none">
                                <div class="topic-icon ti-lesson"><i class="fas fa-layer-group"></i></div>
                            </a>
                            <div>
                                <a href="<?= BASE_URL ?>pages/teacher/lesson.php?lesson=3&section=3&course_id=<?= $course_id ?>"
                                    class="text-decoration-none text-dark">
                                    <div class="topic-title">Lesson 6: Exception Handling <span class="unlocked-tag"><i
                                                class="fas fa-key"></i> UNLOCKED + KEYS REVEALED</span></div>
                                </a>
                                <div class="topic-description">Try/Catch blocks and error handling</div>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Chapter 4 -->
            <div class="chapter-section">
                <div class="chapter-header open" data-target="chapter4">
                    <div class="ch-left">
                        <div class="ch-num">4</div>
                        <div class="ch-title">Chapter 4: Decision Making / Selection Control Structure</div>
                    </div>
                    <div style="display:flex;align-items:center;gap:.75rem">
                        <span class="ch-badge">4 Lessons</span>
                        <i class="fas fa-chevron-right ch-chevron"></i>
                    </div>
                </div>
                <div class="chapter-body" id="chapter4">
                    <ul class="topic-list">
                        <li class="topic-item">
                            <a href="<?= BASE_URL ?>pages/teacher/lesson.php?lesson=4&section=1&course_id=<?= $course_id ?>"
                                class="text-decoration-none">
                                <div class="topic-icon ti-lesson"><i class="fas fa-layer-group"></i></div>
                            </a>
                            <div>
                                <a href="<?= BASE_URL ?>pages/teacher/lesson.php?lesson=4&section=1&course_id=<?= $course_id ?>"
                                    class="text-decoration-none text-dark">
                                    <div class="topic-title">Lesson 7: Introduction to If...Then...Else Statement <span
                                            class="unlocked-tag"><i class="fas fa-key"></i> UNLOCKED + KEYS
                                            REVEALED</span></div>
                                </a>
                                <div class="topic-description">Basic conditional branching logic</div>
                            </div>
                        </li>
                        <li class="topic-item" style="margin-top:.3rem;border-top:1px dashed #e5e7eb;padding-top:.8rem">
                            <a href="<?= BASE_URL ?>pages/teacher/lesson.php?lesson=4&section=2&course_id=<?= $course_id ?>"
                                class="text-decoration-none">
                                <div class="topic-icon ti-lesson"><i class="fas fa-layer-group"></i></div>
                            </a>
                            <div>
                                <a href="<?= BASE_URL ?>pages/teacher/lesson.php?lesson=4&section=2&course_id=<?= $course_id ?>"
                                    class="text-decoration-none text-dark">
                                    <div class="topic-title">Lesson 8: The If...ElseIf...Else Statement <span
                                            class="unlocked-tag"><i class="fas fa-key"></i> UNLOCKED + KEYS
                                            REVEALED</span></div>
                                </a>
                                <div class="topic-description">Multi-way conditional statements</div>
                            </div>
                        </li>
                        <li class="topic-item" style="margin-top:.3rem;border-top:1px dashed #e5e7eb;padding-top:.8rem">
                            <a href="<?= BASE_URL ?>pages/teacher/lesson.php?lesson=4&section=3&course_id=<?= $course_id ?>"
                                class="text-decoration-none">
                                <div class="topic-icon ti-lesson"><i class="fas fa-layer-group"></i></div>
                            </a>
                            <div>
                                <a href="<?= BASE_URL ?>pages/teacher/lesson.php?lesson=4&section=3&course_id=<?= $course_id ?>"
                                    class="text-decoration-none text-dark">
                                    <div class="topic-title">Lesson 9: The Select Case Statement <span
                                            class="unlocked-tag"><i class="fas fa-key"></i> UNLOCKED + KEYS
                                            REVEALED</span></div>
                                </a>
                                <div class="topic-description">Multiple branch selection control structure</div>
                            </div>
                        </li>
                        <li class="topic-item" style="margin-top:.3rem;border-top:1px dashed #e5e7eb;padding-top:.8rem">
                            <a href="<?= BASE_URL ?>pages/teacher/lesson.php?lesson=4&section=4&course_id=<?= $course_id ?>"
                                class="text-decoration-none">
                                <div class="topic-icon ti-lesson"><i class="fas fa-layer-group"></i></div>
                            </a>
                            <div>
                                <a href="<?= BASE_URL ?>pages/teacher/lesson.php?lesson=4&section=4&course_id=<?= $course_id ?>"
                                    class="text-decoration-none text-dark">
                                    <div class="topic-title">Lesson 10: Nested Control Structure <span
                                            class="unlocked-tag"><i class="fas fa-key"></i> UNLOCKED + KEYS
                                            REVEALED</span></div>
                                </a>
                                <div class="topic-description">Nested If and decision tree structures</div>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Chapter 5 -->
            <div class="chapter-section">
                <div class="chapter-header open" data-target="chapter5">
                    <div class="ch-left">
                        <div class="ch-num">5</div>
                        <div class="ch-title">Chapter 5: Arrays</div>
                    </div>
                    <div style="display:flex;align-items:center;gap:.75rem">
                        <span class="ch-badge">4 Lessons</span>
                        <i class="fas fa-chevron-right ch-chevron"></i>
                    </div>
                </div>
                <div class="chapter-body" id="chapter5">
                    <ul class="topic-list">
                        <li class="topic-item">
                            <a href="<?= BASE_URL ?>pages/teacher/lesson.php?lesson=5&section=1&course_id=<?= $course_id ?>"
                                class="text-decoration-none">
                                <div class="topic-icon ti-lesson"><i class="fas fa-layer-group"></i></div>
                            </a>
                            <div>
                                <a href="<?= BASE_URL ?>pages/teacher/lesson.php?lesson=5&section=1&course_id=<?= $course_id ?>"
                                    class="text-decoration-none text-dark">
                                    <div class="topic-title">Lesson 11: Introduction to Arrays <span
                                            class="unlocked-tag"><i class="fas fa-key"></i> UNLOCKED + KEYS
                                            REVEALED</span></div>
                                </a>
                                <div class="topic-description">Declaring and using arrays in VB.NET</div>
                            </div>
                        </li>
                        <li class="topic-item" style="margin-top:.3rem;border-top:1px dashed #e5e7eb;padding-top:.8rem">
                            <a href="<?= BASE_URL ?>pages/teacher/lesson.php?lesson=5&section=2&course_id=<?= $course_id ?>"
                                class="text-decoration-none">
                                <div class="topic-icon ti-lesson"><i class="fas fa-layer-group"></i></div>
                            </a>
                            <div>
                                <a href="<?= BASE_URL ?>pages/teacher/lesson.php?lesson=5&section=2&course_id=<?= $course_id ?>"
                                    class="text-decoration-none text-dark">
                                    <div class="topic-title">Lesson 12: 2D Arrays — Detailed Lesson <span
                                            class="unlocked-tag"><i class="fas fa-key"></i> UNLOCKED + KEYS
                                            REVEALED</span></div>
                                </a>
                                <div class="topic-description">Two-dimensional arrays, traversal, and examples</div>
                            </div>
                        </li>
                        <li class="topic-item" style="margin-top:.3rem;border-top:1px dashed #e5e7eb;padding-top:.8rem">
                            <a href="<?= BASE_URL ?>pages/teacher/lesson.php?lesson=5&section=3&course_id=<?= $course_id ?>"
                                class="text-decoration-none">
                                <div class="topic-icon ti-lesson"><i class="fas fa-layer-group"></i></div>
                            </a>
                            <div>
                                <a href="<?= BASE_URL ?>pages/teacher/lesson.php?lesson=5&section=3&course_id=<?= $course_id ?>"
                                    class="text-decoration-none text-dark">
                                    <div class="topic-title">Lesson 13: Static vs. Dynamic Arrays <span
                                            class="unlocked-tag"><i class="fas fa-key"></i> UNLOCKED + KEYS
                                            REVEALED</span></div>
                                </a>
                                <div class="topic-description">Comparing fixed-size and resizable arrays in VB.NET</div>
                            </div>
                        </li>
                        <li class="topic-item" style="margin-top:.3rem;border-top:1px dashed #e5e7eb;padding-top:.8rem">
                            <a href="<?= BASE_URL ?>pages/teacher/lesson.php?lesson=5&section=4&course_id=<?= $course_id ?>"
                                class="text-decoration-none">
                                <div class="topic-icon ti-lesson"><i class="fas fa-layer-group"></i></div>
                            </a>
                            <div>
                                <a href="<?= BASE_URL ?>pages/teacher/lesson.php?lesson=5&section=4&course_id=<?= $course_id ?>"
                                    class="text-decoration-none text-dark">
                                    <div class="topic-title">Lesson 14: ListBox with Arrays <span
                                            class="unlocked-tag"><i class="fas fa-key"></i> UNLOCKED + KEYS
                                            REVEALED</span></div>
                                </a>
                                <div class="topic-description">Using ListBox controls with arrays for dynamic data
                                    display</div>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>

        </div>
    </div>

    <script>
        document.querySelectorAll('.chapter-header').forEach(header => {
            header.addEventListener('click', () => {
                const targetId = header.getAttribute('data-target');
                const body = document.getElementById(targetId);
                header.classList.toggle('open');
                if (body.style.display === 'none') {
                    body.style.display = 'block';
                } else {
                    body.style.display = 'none';
                }
            });
        });
    </script>
</body>

</html>