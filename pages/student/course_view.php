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
    html, body { height: 100%; }

    .main {
      height: 100vh;
      display: flex;
      flex-direction: column;
      background: #FAFAFF;
    }

    .topbar { flex-shrink: 0; }

    .content-scroll {
      flex: 1;
      overflow-y: auto;
      padding-bottom: 3rem;
    }

    /* Course Banner */
    .course-banner {
      background: linear-gradient(135deg, #6A5AE0 0%, #7B61FF 50%, #4F8CFF 100%);
      border-radius: 20px;
      padding: 2.25rem;
      margin-bottom: 1.75rem;
      color: #fff;
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 1.25rem;
      box-shadow: 0 10px 30px rgba(106, 90, 224, 0.15);
      position: relative;
      overflow: hidden;
    }

    .course-banner::before {
      content: '';
      position: absolute;
      top: 0; left: 0; right: 0; bottom: 0;
      background: url('data:image/svg+xml,<svg width="20" height="20" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><circle cx="2" cy="2" r="2" fill="rgba(255,255,255,0.12)"/></svg>') repeat;
      opacity: 0.4;
      pointer-events: none;
      z-index: 0;
    }

    .course-banner h1 {
      font-size: 1.75rem;
      font-weight: 700;
      margin: 0 0 0.5rem 0;
      letter-spacing: -0.5px;
      position: relative;
      z-index: 1;
    }

    .course-banner p {
      font-size: 0.95rem;
      opacity: 0.9;
      margin: 0;
      position: relative;
      z-index: 1;
    }

    .banner-code {
      display: inline-block;
      background: rgba(255, 255, 255, 0.25);
      backdrop-filter: blur(5px);
      border-radius: 30px;
      padding: 0.35rem 0.9rem;
      font-family: monospace;
      font-size: 0.9rem;
      font-weight: 700;
      letter-spacing: 0.05em;
    }

    .back-link {
      display: inline-flex;
      align-items: center;
      gap: 0.5rem;
      background: rgba(255, 255, 255, 0.2);
      border: 1px solid rgba(255, 255, 255, 0.3);
      color: #fff;
      text-decoration: none;
      font-size: 0.88rem;
      font-weight: 600;
      padding: 0.6rem 1.25rem;
      border-radius: 50px;
      transition: all 0.2s;
      position: relative;
      z-index: 1;
    }

    .back-link:hover {
      background: rgba(255, 255, 255, 0.35);
      color: #fff;
      transform: translateX(-3px);
    }

    /* Stats Grid */
    .stats-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
      gap: 1.25rem;
      margin-bottom: 1.75rem;
    }

    .stat-card {
      background: #fff;
      border-radius: 18px;
      border: 1.5px solid #E6E9FF;
      box-shadow: 0 8px 25px rgba(106, 90, 224, 0.06);
      padding: 1.5rem;
      text-align: center;
      text-decoration: none;
      color: inherit;
      transition: all 0.3s ease;
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 0.6rem;
    }

    .stat-card:hover {
      border-color: #6A5AE0;
      box-shadow: 0 12px 30px rgba(106, 90, 224, 0.15);
      transform: translateY(-4px);
      text-decoration: none;
      color: inherit;
    }

    .stat-icon {
      width: 58px;
      height: 58px;
      border-radius: 16px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.5rem;
    }

    .stat-val {
      font-size: 2.2rem;
      font-weight: 700;
      color: #14172B;
      line-height: 1;
    }

    .stat-label {
      font-size: 0.8rem;
      color: #5A5980;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.05em;
    }

    .stat-action {
      font-size: 0.8rem;
      font-weight: 700;
      color: #6A5AE0;
      margin-top: 0.25rem;
    }

    .container-padding {
      max-width: 1200px;
      margin: 0 auto;
      padding: 1.75rem;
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
      margin-bottom: 1rem;
    }

    /* ── SUMMARY BAR ── */
    .summary-bar {
      display: flex;
      gap: 1rem;
      margin-bottom: 1.75rem;
      flex-wrap: wrap;
    }

    .summary-card {
      background: #fff;
      border-radius: 16px;
      border: 1.5px solid #E6E9FF;
      box-shadow: 0 4px 16px rgba(106, 90, 224, 0.07);
      padding: 1rem 1.5rem;
      display: flex;
      align-items: center;
      gap: 0.85rem;
      flex: 1;
      min-width: 130px;
      transition: all 0.25s ease;
    }

    .summary-card.active-card {
      border-color: #6A5AE0;
      box-shadow: 0 6px 20px rgba(106, 90, 224, 0.15);
    }

    .summary-card-icon {
      width: 40px;
      height: 40px;
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1rem;
      flex-shrink: 0;
    }

    .summary-card-text .sc-num {
      font-size: 1.5rem;
      font-weight: 800;
      color: #14172B;
      line-height: 1;
    }

    .summary-card-text .sc-label {
      font-size: 0.75rem;
      color: #7B7DA8;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.04em;
    }

    /* ── MOBILE RESPONSIVE ── */
    @media (max-width: 768px) {
      html, body, .main { height: auto !important; overflow: auto !important; }
      .content-scroll { overflow: visible !important; }
      .container-padding { padding: 0.85rem !important; }
      .course-banner { padding: 1.25rem !important; flex-direction: column !important; align-items: flex-start !important; }
      .course-banner h1 { font-size: 1.25rem !important; }
      .stats-grid { grid-template-columns: repeat(2, 1fr) !important; }
      .summary-bar { gap: 0.6rem !important; }
      .summary-card { padding: 0.75rem 1rem !important; min-width: 110px !important; }
    }
  </style>
</head>

<body>
  <div class="main">
    <div class="topbar">
      <div class="topbar-left">
        <h1><?= htmlspecialchars($course['course_name']) ?></h1>
        <p>Course Overview</p>
      </div>
    </div>

    <div class="content-scroll">
      <div class="container-padding">

        <?php if ($message): ?>
          <div class="flash-msg"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <!-- Course Banner -->
        <div class="course-banner">
          <div>
            <h1><i class="fas fa-book-open" style="margin-right:0.5rem"></i><?= htmlspecialchars($course['course_name']) ?></h1>
            <p>Student Enrollment Code: <span class="banner-code"><?= htmlspecialchars($course['code']) ?></span></p>
            <?php if (!empty($course['instructor_name'])): ?>
              <p style="margin-top:.35rem">Instructor: <strong><?= htmlspecialchars($course['instructor_name']) ?></strong></p>
            <?php endif; ?>
          </div>
          <a href="<?= BASE_URL ?>pages/student/dashboard.php" class="back-link">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
          </a>
        </div>

        <!-- Summary Bar -->
        <div class="summary-bar">

          <div class="summary-card active-card">
            <div class="summary-card-icon" style="background:#F3F0FF; color:#6A5AE0;">
              <i class="fas fa-book-open"></i>
            </div>
            <div class="summary-card-text">
              <div class="sc-num"><?= $lectureCount ?></div>
              <div class="sc-label">Lectures</div>
            </div>
          </div>

          <div class="summary-card">
            <div class="summary-card-icon" style="background:#DCFCE7; color:#16a34a;">
              <i class="fas fa-tasks"></i>
            </div>
            <div class="summary-card-text">
              <div class="sc-num"><?= $activityCount ?></div>
              <div class="sc-label">Activities</div>
            </div>
          </div>

          <div class="summary-card">
            <div class="summary-card-icon" style="background:#EDE9FE; color:#7C3AED;">
              <i class="fas fa-question-circle"></i>
            </div>
            <div class="summary-card-text">
              <div class="sc-num"><?= $quizCount ?></div>
              <div class="sc-label">Quizzes</div>
            </div>
          </div>

          <div class="summary-card">
            <div class="summary-card-icon" style="background:#EDE9FE; color:#6A5AE0;">
              <i class="fas fa-check-circle"></i>
            </div>
            <div class="summary-card-text">
              <div class="sc-num"><?= $gradedCount ?></div>
              <div class="sc-label">Graded</div>
            </div>
          </div>

        </div>

        <!-- Stats Grid -->
        <div class="stats-grid">

          <a href="<?= BASE_URL ?>pages/student/chapters.php?course_id=<?= $course_id ?>" class="stat-card">
            <div class="stat-icon" style="background:#F3F0FF; color:#6A5AE0;">
              <i class="fas fa-book-open"></i>
            </div>
            <div class="stat-val"><?= $lectureCount ?></div>
            <div class="stat-label">Lectures</div>
            <div class="stat-action">View →</div>
          </a>

          <a href="<?= BASE_URL ?>pages/student/activities.php?course_id=<?= $course_id ?>" class="stat-card">
            <div class="stat-icon" style="background:#DCFCE7; color:#16a34a;">
              <i class="fas fa-tasks"></i>
            </div>
            <div class="stat-val"><?= $activityCount ?></div>
            <div class="stat-label">Activities</div>
            <div class="stat-action">View →</div>
          </a>

          <a href="<?= BASE_URL ?>pages/student/quizzes.php?course_id=<?= $course_id ?>" class="stat-card">
            <div class="stat-icon" style="background:#FEF9C3; color:#CA8A04;">
              <i class="fas fa-question-circle"></i>
            </div>
            <div class="stat-val"><?= $quizCount ?></div>
            <div class="stat-label">Quizzes</div>
            <div class="stat-action">View →</div>
          </a>

          <a href="<?= BASE_URL ?>pages/student/lectures.php?course_id=<?= $course_id ?>" class="stat-card">
            <div class="stat-icon" style="background:#DBEAFE; color:#2563EB;">
              <i class="fas fa-file-pdf"></i>
            </div>
            <div class="stat-val"><?= $lectureCount ?></div>
            <div class="stat-label">Lecture Files</div>
            <div class="stat-action">View →</div>
          </a>

          <a href="<?= BASE_URL ?>views/vbnet_simulation.php?course_id=<?= $course_id ?>" class="stat-card">
            <div class="stat-icon" style="background:#FEE2E2; color:#DC2626;">
              <i class="fas fa-code"></i>
            </div>
            <div class="stat-val"><i class="fas fa-play" style="font-size:1.6rem;color:#dc2626"></i></div>
            <div class="stat-label">VB.NET Simulator</div>
            <div class="stat-action">Open →</div>
          </a>

        </div>

      </div>
    </div>
  </div>
</body>

</html>