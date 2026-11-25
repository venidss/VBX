<?php
session_start();
include __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
  header("Location: " . BASE_URL . "pages/auth/login.php");
  exit();
}

$student_id = $_SESSION['user_id'];
$course_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if (!$course_id) {
  header("Location: " . BASE_URL . "pages/student/dashboard.php");
  exit();
}

// Verify enrollment
$stmt = $conn->prepare("SELECT id FROM enrollments WHERE student_id=? AND course_id=?");
$stmt->bind_param("ii", $student_id, $course_id);
$stmt->execute();
if ($stmt->get_result()->num_rows === 0) {
  header("Location: " . BASE_URL . "pages/student/dashboard.php");
  exit();
}

// Course info
$cs = $conn->prepare("SELECT c.id, c.course_name, c.code, u.fullname AS instructor_name, u.email AS instructor_email FROM courses c LEFT JOIN users u ON c.teacher_id = u.id WHERE c.id=?");
$cs->bind_param("i", $course_id);
$cs->execute();
$course = $cs->get_result()->fetch_assoc();
if (!$course) {
  header("Location: " . BASE_URL . "pages/student/dashboard.php");
  exit();
}

// Counts for each section (secured using prepared statements)
$lecStmt = $conn->prepare("SELECT COUNT(*) c FROM lectures WHERE course_id=?");
$lecStmt->bind_param("i", $course_id);
$lecStmt->execute();
$lectureCount = intval($lecStmt->get_result()->fetch_assoc()['c']);
$lecStmt->close();

$actStmt = $conn->prepare("SELECT COUNT(*) c FROM activities WHERE course_id=?");
$actStmt->bind_param("i", $course_id);
$actStmt->execute();
$activityCount = intval($actStmt->get_result()->fetch_assoc()['c']);
$actStmt->close();

$qzStmt = $conn->prepare("SELECT COUNT(*) c FROM quizzes WHERE course_id=?");
$qzStmt->bind_param("i", $course_id);
$qzStmt->execute();
$quizCount = intval($qzStmt->get_result()->fetch_assoc()['c']);
$qzStmt->close();

// Submission status
$subStmt = $conn->prepare("SELECT COUNT(*) c FROM activity_submissions WHERE student_id=? AND activity_id IN (SELECT id FROM activities WHERE course_id=?) AND status='graded'");
$subStmt->bind_param("ii", $student_id, $course_id);
$subStmt->execute();
$gradedCount = intval($subStmt->get_result()->fetch_assoc()['c']);

// User info for sidebar
$u = $conn->prepare("SELECT fullname, grade_section, student_number FROM users WHERE id=?");
$u->bind_param("i", $student_id);
$u->execute();
$uRow = $u->get_result()->fetch_assoc();
$student_name = $uRow['fullname'] ?? 'Student';
$student_sec = $uRow['grade_section'] ?? '';
$student_grade_section = trim($student_sec) !== '' ? trim($student_sec) : 'Not assigned';
$student_num = $uRow['student_number'] ?? '';
$nameParts = explode(' ', trim($student_name));
$initials = strtoupper(substr($nameParts[0], 0, 1) . (isset($nameParts[1]) ? substr($nameParts[1], 0, 1) : ''));

$message = $_GET['message'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= htmlspecialchars($course['course_name']) ?> – VB Explorer</title>
  <?php include __DIR__ . '/includes/sidebar.php'; ?>
  <style>
    /* Course header banner */
    .course-banner {
      background: linear-gradient(135deg, #6A5AE0 0%, #7B61FF 60%, #4F8CFF 100%);
      border-radius: 14px;
      padding: 2rem 2rem 1.75rem;
      margin-bottom: 1.4rem;
      position: relative;
      overflow: hidden;
      color: #fff
    }

    .course-banner::before {
      content: '';
      position: absolute;
      top: -30px;
      right: -30px;
      width: 160px;
      height: 160px;
      background: rgba(255, 255, 255, .06);
      border-radius: 50%
    }

    .course-banner::after {
      content: '';
      position: absolute;
      bottom: -40px;
      right: 80px;
      width: 100px;
      height: 100px;
      background: rgba(255, 255, 255, .04);
      border-radius: 50%
    }

    .course-banner h1 {
      font-size: 1.4rem;
      font-weight: 700;
      margin-bottom: .35rem;
      position: relative
    }

    .course-banner p {
      font-size: .83rem;
      opacity: .8;
      margin: 0;
      position: relative
    }

    .course-code-pill {
      display: inline-block;
      background: rgba(255, 255, 255, .18);
      border: 1px solid rgba(255, 255, 255, .25);
      color: #fff;
      font-size: .72rem;
      font-weight: 700;
      padding: .25rem .75rem;
      border-radius: 20px;
      margin-bottom: .75rem;
      letter-spacing: .05em
    }

    /* Nav cards grid */
    .nav-cards {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
      gap: 1rem
    }

    .nav-card {
      background: #fff;
      border: 1.5px solid #E6E9FF;
      border-radius: 14px;
      padding: 1.5rem 1.25rem;
      text-decoration: none;
      display: flex;
      flex-direction: column;
      align-items: flex-start;
      gap: .5rem;
      transition: all .25s;
      position: relative;
      overflow: hidden
    }

    .nav-card::before {
      content: '';
      position: absolute;
      bottom: 0;
      left: 0;
      right: 0;
      height: 3px;
      opacity: 0;
      transition: opacity .25s
    }

    .nav-card:hover {
      transform: none;
      box-shadow: 0 10px 30px rgba(0, 0, 0, .1);
      border-color: transparent;
      text-decoration: none
    }

    .nav-card:hover::before {
      opacity: 1
    }

    .nc-icon {
      width: 48px;
      height: 48px;
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.15rem;
      margin-bottom: .4rem;
      flex-shrink: 0
    }

    .nc-title {
      font-size: .95rem;
      font-weight: 700;
      color: #14172B
    }

    .nc-desc {
      font-size: .77rem;
      color: #9ca3af;
      line-height: 1.4
    }

    .nc-count {
      margin-top: auto;
      font-size: .72rem;
      font-weight: 700;
      padding: .2rem .65rem;
      border-radius: 20px
    }

    .nc-arrow {
      position: absolute;
      right: 1rem;
      top: 1rem;
      font-size: .75rem;
      color: #d1d5db;
      transition: color .2s
    }

    .nav-card:hover .nc-arrow {
      color: #7B61FF
    }

    /* Chapters */
    .nc-chapters::before {
      background: linear-gradient(90deg, #6A5AE0, #4F8CFF)
    }

    .nc-chapters:hover {
      border-color: #E6E9FF
    }

    .nc-chapters .nc-icon {
      background: #F3F0FF;
      color: #6A5AE0
    }

    .nc-chapters .nc-count {
      background: #F3F0FF;
      color: #6A5AE0
    }

    /* Lectures */
    .nc-lectures::before {
      background: linear-gradient(90deg, #2563eb, #60a5fa)
    }

    .nc-lectures:hover {
      border-color: #dbeafe
    }

    .nc-lectures .nc-icon {
      background: #dbeafe;
      color: #2563eb
    }

    .nc-lectures .nc-count {
      background: #dbeafe;
      color: #2563eb
    }

    /* Activities */
    .nc-activities::before {
      background: linear-gradient(90deg, #d97706, #fbbf24)
    }

    .nc-activities:hover {
      border-color: #fef9c3
    }

    .nc-activities .nc-icon {
      background: #fef9c3;
      color: #d97706
    }

    .nc-activities .nc-count {
      background: #fef9c3;
      color: #d97706
    }

    /* Quizzes */
    .nc-quizzes::before {
      background: linear-gradient(90deg, #7c3aed, #a78bfa)
    }

    .nc-quizzes:hover {
      border-color: #ede9fe
    }

    .nc-quizzes .nc-icon {
      background: #ede9fe;
      color: #7c3aed
    }

    .nc-quizzes .nc-count {
      background: #ede9fe;
      color: #7c3aed
    }

    /* Simulator */
    .nc-sim::before {
      background: linear-gradient(90deg, #e53e3e, #fc8181)
    }

    .nc-sim:hover {
      border-color: #fee2e2
    }

    .nc-sim .nc-icon {
      background: #fee2e2;
      color: #e53e3e
    }

    .nc-sim .nc-count {
      background: #fee2e2;
      color: #e53e3e
    }

    /* Stats row */
    .stats-mini {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: .75rem;
      margin-bottom: 1.25rem
    }

    .sm-card {
      background: #fff;
      border-radius: 11px;
      padding: .9rem 1rem;
      box-shadow: 0 2px 8px rgba(0, 0, 0, .05);
      text-align: center
    }

    .sm-icon {
      width: 1.25rem;
      height: 1.25rem;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: .95rem;
      line-height: 1;
      margin: 0 auto .45rem
    }

    .sm-card:nth-child(1) .sm-icon { color: #2563eb }
    .sm-card:nth-child(2) .sm-icon { color: #d97706 }
    .sm-card:nth-child(3) .sm-icon { color: #6A5AE0 }
    .sm-card:nth-child(4) .sm-icon { color: #10b981 }

    .sm-val {
      font-size: 1.4rem;
      font-weight: 700;
      color: #14172B;
      line-height: 1
    }

    .sm-label {
      font-size: .7rem;
      color: #9ca3af;
      margin-top: .25rem
    }

    .flash-msg {
      background: #F3F0FF;
      border: 1px solid #E6E9FF;
      color: #6A5AE0;
      border-radius: 10px;
      padding: .7rem 1rem;
      font-size: .83rem;
      display: flex;
      align-items: center;
      gap: .5rem;
      margin-bottom: 1rem
    }

    /* ── MOBILE RESPONSIVE ── */
    @media (max-width: 768px) {
      .stats-mini {
        grid-template-columns: repeat(2, 1fr)
      }

      .nav-cards {
        grid-template-columns: 1fr
      }

      .course-banner {
        padding: 1.25rem;
        border-radius: 10px
      }

      .course-banner h1 {
        font-size: 1.1rem
      }
    }
  </style>
</head>

<body>
  <div class="main">
    <div class="topbar">
      <div class="topbar-left">
        <h1><?= htmlspecialchars($course['course_name']) ?></h1>
        <p><a href="<?= BASE_URL ?>pages/student/dashboard.php"
            style="color:#7B61FF;text-decoration:none;font-size:.78rem"><i class="fas fa-arrow-left"
              style="font-size:.7rem"></i> Back to Dashboard</a></p>
      </div>
    </div>
    <div class="content">

      <?php if ($message): ?>
        <div class="flash-msg"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($message) ?></div>
      <?php endif; ?>

      <!-- Course Banner -->
      <div class="course-banner">
        <div
          style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.5rem;margin-bottom:.5rem;">
          <div class="course-code-pill" style="margin-bottom:0;"><i class="fas fa-hashtag"
              style="margin-right:.3rem"></i><?= htmlspecialchars($course['code']) ?></div>
          <div style="display:flex;align-items:center;justify-content:flex-end;flex-wrap:wrap;gap:.5rem;">
            <div class="instructor-pill"
              style="display:inline-flex;align-items:center;gap:.45rem;background:rgba(255,255,255,.2);border:1px solid rgba(255,255,255,.35);color:#fff;font-size:.78rem;font-weight:600;padding:.25rem .85rem;border-radius:20px;backdrop-filter:blur(4px);">
              <i class="fas fa-user-graduate"></i>
              <span>Grade &amp; Section: <strong><?= htmlspecialchars($student_grade_section) ?></strong></span>
            </div>
            <?php if (!empty($course['instructor_name'])): ?>
              <div class="instructor-pill"
                style="display:inline-flex;align-items:center;gap:.45rem;background:rgba(255,255,255,.2);border:1px solid rgba(255,255,255,.35);color:#fff;font-size:.78rem;font-weight:600;padding:.25rem .85rem;border-radius:20px;backdrop-filter:blur(4px);">
                <i class="fas fa-chalkboard-teacher"></i>
                <span>Instructor: <strong><?= htmlspecialchars($course['instructor_name']) ?></strong></span>
              </div>
            <?php endif; ?>
          </div>
        </div>
        <h1><?= htmlspecialchars($course['course_name']) ?></h1>
        <p>Welcome! Select a section below to get started with your coursework.</p>
      </div>

      <!-- Quick stats -->
      <div class="stats-mini">
        <div class="sm-card">
          <i class="sm-icon fas fa-book-open" aria-hidden="true"></i>
          <div class="sm-val"><?= $lectureCount ?></div>
          <div class="sm-label">Lectures</div>
        </div>
        <div class="sm-card">
          <i class="sm-icon fas fa-list-check" aria-hidden="true"></i>
          <div class="sm-val"><?= $activityCount ?></div>
          <div class="sm-label">Activities</div>
        </div>
        <div class="sm-card">
          <i class="sm-icon fas fa-clipboard-check" aria-hidden="true"></i>
          <div class="sm-val"><?= $quizCount ?></div>
          <div class="sm-label">Quizzes</div>
        </div>
        <div class="sm-card">
          <i class="sm-icon fas fa-circle-check" aria-hidden="true"></i>
          <div class="sm-val"><?= $gradedCount ?></div>
          <div class="sm-label">Graded</div>
        </div>
      </div>

      <!-- Navigation cards -->
      <div class="nav-cards">

        <a href="<?= BASE_URL ?>pages/student/chapters.php?course_id=<?= $course_id ?>" class="nav-card nc-chapters">
          <i class="fas fa-chevron-right nc-arrow"></i>
          <div class="nc-icon"><i class="fas fa-book-open"></i></div>
          <div class="nc-title">Chapters</div>
          <div class="nc-desc">Browse course chapters and lesson topics</div>
          <span class="nc-count">View Chapters</span>
        </a>

        <a href="<?= BASE_URL ?>pages/student/lectures.php?course_id=<?= $course_id ?>" class="nav-card nc-lectures">
          <i class="fas fa-chevron-right nc-arrow"></i>
          <div class="nc-icon"><i class="fas fa-file-pdf"></i></div>
          <div class="nc-title">Lectures</div>
          <div class="nc-desc">View and download lecture materials &amp; PDFs</div>
          <span class="nc-count"><?= $lectureCount ?> Files</span>
        </a>

        <a href="<?= BASE_URL ?>pages/student/activities.php?course_id=<?= $course_id ?>"
          class="nav-card nc-activities">
          <i class="fas fa-chevron-right nc-arrow"></i>
          <div class="nc-icon"><i class="fas fa-tasks"></i></div>
          <div class="nc-title">Activities</div>
          <div class="nc-desc">Submit assignments and track your progress</div>
          <span class="nc-count"><?= $activityCount ?> Tasks</span>
        </a>

        <a href="<?= BASE_URL ?>pages/student/quizzes.php?course_id=<?= $course_id ?>" class="nav-card nc-quizzes">
          <i class="fas fa-chevron-right nc-arrow"></i>
          <div class="nc-icon"><i class="fas fa-question-circle"></i></div>
          <div class="nc-title">Quizzes</div>
          <div class="nc-desc">Take quizzes and review your scores</div>
          <span class="nc-count"><?= $quizCount ?> Quizzes</span>
        </a>

        <a href="<?= BASE_URL ?>views/vbnet_simulation.php?course_id=<?= $course_id ?>" class="nav-card nc-sim">
          <i class="fas fa-chevron-right nc-arrow"></i>
          <div class="nc-icon"><i class="fas fa-code"></i></div>
          <div class="nc-title">VB.NET Simulator</div>
          <div class="nc-desc">Practice coding in the live simulator</div>
          <span class="nc-count">Open Simulator</span>
        </a>

      </div>
    </div>
  </div>
</body>

</html>
