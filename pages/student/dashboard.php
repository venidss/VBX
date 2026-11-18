<?php
session_start();
include __DIR__ . '/../../config/db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
  header("Location: " . BASE_URL . "pages/auth/login.php");
  exit();
}

$student_id = $_SESSION['user_id'];
$sectionError = '';
$sectionSuccess = '';
$courseError = '';
$courseSuccess = '';

// User info
$student_name = 'Student';
$student_sec = '';
$student_num = '';
$u = $conn->prepare("SELECT fullname, grade_section, student_number FROM users WHERE id=?");
if ($u) {
  $u->bind_param("i", $student_id);
  $u->execute();
  $res = $u->get_result();
  if ($res && $uRow = $res->fetch_assoc()) {
    $student_name = $uRow['fullname'] ?? 'Student';
    $student_sec = $uRow['grade_section'] ?? '';
    $student_num = $uRow['student_number'] ?? '';
  }
}
$student_section_name = preg_replace('/^Grade\s+(?:11|12)\s*-\s*/i', '', trim($student_sec));
$nameParts = explode(' ', trim($student_name));
$initials = strtoupper(substr($nameParts[0], 0, 1) . (isset($nameParts[1]) ? substr($nameParts[1], 0, 1) : ''));

// Handle section enrollment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['grade_section'])) {
  if (!empty($student_sec)) {
    $sectionError = "You are already enrolled in a section.";
  } else {
    $newSec = trim($_POST['grade_section']);
    $allowed = ['Luna', 'Rizal', 'Mabini', 'Palma', 'Bonifacio'];
    if (!in_array($newSec, $allowed)) {
      $sectionError = "Invalid section selected.";
    } else {
      $upd = $conn->prepare("UPDATE users SET grade_section=? WHERE id=?");
      $upd->bind_param("si", $newSec, $student_id);
      if ($upd->execute()) {
        $student_sec = $newSec;
        $student_section_name = $newSec;
        $sectionSuccess = "You have been enrolled in Section $newSec!";
      } else {
        $sectionError = "Failed to enroll. Please try again.";
      }
    }
  }
}

// Handle course enrollment by course code
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['course_code'])) {
  $cntStmt = $conn->prepare("SELECT COUNT(*) c FROM enrollments WHERE student_id = ?");
  $cntStmt->bind_param("i", $student_id);
  $cntStmt->execute();
  $cntRes = $cntStmt->get_result()->fetch_assoc();
  $currentCourseCount = intval($cntRes['c'] ?? 0);

  if ($currentCourseCount > 0) {
    $courseError = "You are already enrolled in a course. Multiple course enrollments are not allowed.";
  } else {
    $code = strtoupper(trim($_POST['course_code']));
    if (empty($code)) {
      $courseError = "Please enter a valid course code.";
    } else {
      $cStmt = $conn->prepare("
                SELECT c.id, c.course_name, c.section_id, s.name AS section_name 
                FROM courses c 
                LEFT JOIN sections s ON c.section_id = s.id 
                WHERE UPPER(c.code) = ?
            ");
      $cStmt->bind_param("s", $code);
      $cStmt->execute();
      $cRes = $cStmt->get_result();

      if ($cRes->num_rows === 0) {
        $courseError = "Course code '$code' not found. Please check with your teacher.";
      } else {
        $cRow = $cRes->fetch_assoc();
        $course_id = $cRow['id'];
        $courseSecId = $cRow['section_id'];
        $courseSecName = $cRow['section_name'];

        if ($courseSecId !== null && !empty($student_section_name) && strcasecmp($student_section_name, trim($courseSecName)) !== 0) {
          $courseError = "Enrollment failed. This course is restricted to section \"$courseSecName\". Your section is \"$student_section_name\".";
        } else {
          $ins = $conn->prepare("INSERT INTO enrollments (student_id, course_id) VALUES (?, ?)");
          $ins->bind_param("ii", $student_id, $course_id);
          if ($ins->execute()) {
            $courseSuccess = "Successfully enrolled in course: " . htmlspecialchars($cRow['course_name']);
          } else {
            $courseError = "Failed to enroll. Database error.";
          }
        }
      }
    }
  }
}

// Get all enrolled courses
$stmt = $conn->prepare("SELECT c.id, c.course_name, c.code, u.fullname AS instructor_name FROM courses c JOIN enrollments e ON c.id=e.course_id LEFT JOIN users u ON c.teacher_id = u.id WHERE e.student_id=? ORDER BY e.id DESC");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$coursesResult = $stmt->get_result();
$enrolledCourses = [];
while ($row = $coursesResult->fetch_assoc()) {
  $enrolledCourses[] = $row;
}
$courseCount = count($enrolledCourses);
$primaryCourseName = $courseCount > 0 ? $enrolledCourses[0]['course_name'] : 'Not Enrolled';

// Activities Completed
$activityCount = 0;
$actStmt = $conn->prepare("SELECT COUNT(DISTINCT activity_id) AS c FROM activity_submissions WHERE student_id=?");
if ($actStmt) {
  $actStmt->bind_param("i", $student_id);
  $actStmt->execute();
  $activityCount = $actStmt->get_result()->fetch_assoc()['c'] ?? 0;
  $actStmt->close();
}

// Sections Done
$sectionsDoneCount = 0;
$secStmt = $conn->prepare("SELECT COUNT(DISTINCT section_id) AS c FROM student_section_progress WHERE student_id=? AND unlocked=1");
if ($secStmt) {
  $secStmt->bind_param("i", $student_id);
  $secStmt->execute();
  $sectionsDoneCount = $secStmt->get_result()->fetch_assoc()['c'] ?? 0;
  $secStmt->close();
}

$grads = ['linear-gradient(135deg,#667eea,#764ba2)', 'linear-gradient(135deg,#f093fb,#f5576c)', 'linear-gradient(135deg,#4facfe,#00f2fe)', 'linear-gradient(135deg,#43e97b,#38f9d7)', 'linear-gradient(135deg,#fa709a,#fee140)'];
$icons_c = ['📘', '📗', '📙', '📕', '📓'];
$secColors = ['Luna' => '#dbeafe|#1d4ed8', 'Rizal' => '#fef9c3|#92400e', 'Palma' => '#fce7f3|#9d174d', 'Mabini' => '#ede9fe|#5b21b6', 'Bonifacio' => '#dcfce7|#166534'];

// Fetch pending leave requests for this student
$lrStmt = $conn->prepare("SELECT id, course_id FROM leave_requests WHERE student_id=? AND status='pending'");
$lrStmt->bind_param("i", $student_id);
$lrStmt->execute();
$lrResult = $lrStmt->get_result();
$pendingLeave = [];
while ($lr = $lrResult->fetch_assoc()) {
  $pendingLeave[$lr['course_id']] = $lr['id'];
}

// Achievements, XP & Gamification Stats
require_once __DIR__ . '/../../lib/achievements_lib.php';
$myAchievements = getUserAchievements($conn, $student_id);
$totalXP = array_reduce($myAchievements, function ($sum, $item) {
  return $sum + (int) ($item['points'] ?? 0);
}, 0);
$badgeCount = count($myAchievements);
$quizCount = getStudentQuizCompletionCount($conn, $student_id);

// Level Calculations (100 XP per Level)
$currentLevel = max(1, (int) floor($totalXP / 100) + 1);
$xpInCurrentLevel = $totalXP % 100;
$xpNextLevel = 100;
$levelProgressPct = min(100, max(6, ($xpInCurrentLevel / $xpNextLevel) * 100));

// Daily VB.NET Code Tip
$vbTips = [
  [
    'title' => 'Option Strict On',
    'desc' => 'Use `Option Strict On` at the top of your VB.NET files to disallow implicit conversions and ensure clean, type-safe code.',
    'icon' => 'fa-shield-halved'
  ],
  [
    'title' => 'String Interpolation',
    'desc' => 'In modern VB.NET, format strings easily using `$"Hello, {student_name}!"` instead of traditional `String.Format()`.',
    'icon' => 'fa-code'
  ],
  [
    'title' => 'Event Handlers',
    'desc' => 'The `Handles` keyword connects subroutines to control events, e.g. `Private Sub Button1_Click(...) Handles Button1.Click`.',
    'icon' => 'fa-bolt'
  ],
  [
    'title' => 'Select Case Statements',
    'desc' => 'Use `Select Case grade` instead of repetitive `If...ElseIf` blocks for cleaner, readable conditional logic.',
    'icon' => 'fa-diagram-project'
  ]
];
$todayTip = $vbTips[date('z') % count($vbTips)];
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Dashboard – VB Explorer</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/app-alert.css">
  <?php include __DIR__ . '/includes/sidebar.php'; ?>
  <style>
    .main {
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }

    .content {
      flex: 1;
      padding: 1.5rem 1.75rem;
      display: flex;
      flex-direction: column;
      gap: 1.25rem;
    }

    /* ── Hero Welcome Banner ── */
    .welcome-hero {
      background: linear-gradient(135deg, #6A5AE0 0%, #7B61FF 50%, #4F8CFF 100%);
      border-radius: 18px;
      padding: 1.75rem 2rem;
      color: #ffffff;
      display: flex;
      align-items: center;
      justify-content: space-between;
      box-shadow: 0 10px 25px rgba(106, 90, 224, 0.22);
      position: relative;
      overflow: hidden;
    }

    .welcome-hero::before {
      content: '';
      position: absolute;
      top: -40px;
      right: -40px;
      width: 200px;
      height: 200px;
      border-radius: 50%;
      background: rgba(255, 255, 255, 0.08);
      pointer-events: none;
    }

    .hero-content {
      position: relative;
      z-index: 2;
      max-width: 650px;
    }

    .hero-tag {
      display: inline-flex;
      align-items: center;
      gap: 0.4rem;
      background: rgba(255, 255, 255, 0.2);
      backdrop-filter: blur(4px);
      padding: 0.3rem 0.8rem;
      border-radius: 20px;
      font-size: 0.75rem;
      font-weight: 700;
      letter-spacing: 0.03em;
      margin-bottom: 0.75rem;
    }

    .hero-content h2 {
      font-size: 1.55rem;
      font-weight: 800;
      line-height: 1.25;
      margin-bottom: 0.4rem;
    }

    .hero-content p {
      font-size: 0.9rem;
      color: rgba(255, 255, 255, 0.88);
      margin-bottom: 1.25rem;
      line-height: 1.45;
    }

    .hero-actions {
      display: flex;
      align-items: center;
      gap: 0.75rem;
      flex-wrap: wrap;
    }

    .hero-btn {
      display: inline-flex;
      align-items: center;
      gap: 0.5rem;
      padding: 0.65rem 1.2rem;
      border-radius: 12px;
      font-size: 0.85rem;
      font-weight: 700;
      text-decoration: none;
      transition: all 0.2s ease;
      cursor: pointer;
    }

    .hero-btn.primary {
      background: #ffffff;
      color: #6A5AE0 !important;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
    }

    .hero-btn.primary:hover {
      background: #F3F0FF;
      transform: translateY(-1px);
    }

    .hero-btn.secondary {
      background: rgba(255, 255, 255, 0.2);
      color: #ffffff !important;
      backdrop-filter: blur(4px);
      border: 1px solid rgba(255, 255, 255, 0.3);
    }

    .hero-btn.secondary:hover {
      background: rgba(255, 255, 255, 0.3);
      transform: translateY(-1px);
    }

    .hero-icon-graphic {
      font-size: 4.5rem;
      opacity: 0.25;
      color: #ffffff;
      margin-right: 1rem;
      user-select: none;
    }

    /* ── Stats KPI Cards Grid ── */
    .stats-row {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 1.1rem;
    }

    .stat-card {
      background: #ffffff;
      border-radius: 16px;
      padding: 1.1rem 1.25rem;
      box-shadow: 0 4px 16px rgba(106, 90, 224, .05);
      border: 1.5px solid #E6E9FF;
      display: flex;
      align-items: center;
      gap: 1rem;
      transition: transform 0.2s ease, border-color 0.2s ease;
    }

    .stat-card:hover {
      transform: translateY(-2px);
      border-color: #7B61FF;
    }

    .stat-icon {
      width: 48px;
      height: 48px;
      border-radius: 14px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.25rem;
      flex-shrink: 0;
    }

    .stat-val {
      font-size: 1.35rem;
      font-weight: 800;
      color: #14172B;
      line-height: 1.1;
    }

    .stat-label {
      font-size: .75rem;
      color: #5A5980;
      margin-top: .2rem;
      font-weight: 600;
    }

    display: flex;
    flex-direction: column;
    }

    .content {
      flex: 1;
      padding: 1.5rem 1.75rem;
      display: flex;
      flex-direction: column;
      gap: 1.25rem;
    }

    .dash-body {
      display: grid;
      grid-template-columns: 1fr 340px;
      gap: 1.25rem;
      align-items: start;
    }

    .left-col {
      display: flex;
      flex-direction: column;
      gap: 1.25rem;
    }

    .stats-row {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 1rem;
    }

    .stat-card {
      background: #fff;
      border-radius: 14px;
      padding: 1.2rem 1.4rem;
      box-shadow: 0 2px 12px rgba(106, 90, 224, .06);
      border: 1.5px solid #E6E9FF;
      display: flex;
      align-items: center;
      gap: 1rem;
    }

    .stat-icon {
      width: 48px;
      height: 48px;
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.2rem;
      flex-shrink: 0;
    }

    .stat-val {
      font-size: 1.6rem;
      font-weight: 700;
      color: #14172B;
      line-height: 1.2;
    }

    .stat-label {
      font-size: .75rem;
      color: #5A5980;
      margin-top: .2rem;
      font-weight: 500;
    }

    /* Panels */
    .panel {
      background: #ffffff;
      border: 1.5px solid #E6E9FF;
      border-radius: 14px;
      box-shadow: 0 4px 16px rgba(106, 90, 224, 0.05);
      margin-bottom: 0;
      overflow: hidden;
    }

    .panel-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 1.1rem 1.35rem;
      border-bottom: 1px solid #F0F2FE;
      background: #FAFAFF;
    }

    .panel-header h3 {
      font-size: 0.98rem;
      font-weight: 700;
      color: #14172B;
      display: flex;
      align-items: center;
      gap: 0.55rem;
      margin: 0;
    }

    .panel-header h3 i {
      color: #6A5AE0;
    }

    .panel-body {
      padding: 1.25rem 1.35rem;
    }

    .section-enrolled-banner {
      display: flex;
      align-items: center;
      gap: 0.9rem;
      padding: 1.1rem 1.35rem;
      background: #F0FDF4;
      border-left: 4px solid #10B981;
      margin: 1rem 1.35rem;
      border-radius: 10px;
    }

    .sec-lock-icon {
      width: 42px;
      height: 42px;
      border-radius: 12px;
      background: #DCFCE7;
      display: flex;
      align-items: center;
      justify-content: center;
      color: #059669;
      font-size: 1.1rem;
      flex-shrink: 0;
    }

    .flash {
      padding: 0.85rem 1.1rem;
      border-radius: 10px;
      font-size: 0.85rem;
      font-weight: 600;
      display: flex;
      align-items: center;
      gap: 0.6rem;
      margin-bottom: 1rem;
    }

    .flash.error {
      background: #FEF2F2;
      border: 1px solid #FCA5A5;
      color: #991B1B;
    }

    .flash.success {
      background: #F0FDF4;
      border: 1px solid #86EFAC;
      color: #166534;
    }

    .btn-green {
      padding: 0.62rem 1.25rem;
      border: none;
      border-radius: 9px;
      background: linear-gradient(135deg, #10B981, #059669);
      color: #ffffff;
      font-size: 0.85rem;
      font-weight: 700;
      font-family: 'Inter', sans-serif;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      gap: 0.45rem;
      transition: all 0.2s;
      flex-shrink: 0;
    }

    .btn-green:hover {
      box-shadow: 0 4px 12px rgba(16, 185, 129, 0.25);
      transform: translateY(-1px);
    }

    .sec-select-row {
      display: flex;
      gap: .75rem;
      align-items: flex-end;
    }

    .sec-select-row .f-group {
      flex: 1;
    }

    .f-group label {
      display: block;
      font-size: .73rem;
      font-weight: 600;
      color: #374151;
      text-transform: uppercase;
      letter-spacing: .05em;
      margin-bottom: .35rem;
    }

    .f-group select {
      width: 100%;
      padding: .62rem .9rem;
      border: 1.5px solid #e5e7eb;
      border-radius: 9px;
      font-size: .88rem;
      font-family: 'Inter', sans-serif;
      outline: none;
      background: #fafafa;
      appearance: none;
      transition: border-color .2s;
      cursor: pointer;
    }

    .f-group select:focus {
      border-color: #6A5AE0;
      box-shadow: 0 0 0 3px rgba(106, 90, 224, .1);
    }

    .sec-pill {
      display: inline-flex;
      align-items: center;
      gap: 0.35rem;
      padding: .35rem 0.85rem;
      border-radius: 20px;
      font-size: .78rem;
      font-weight: 700;
    }

    .top-panels-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 1.25rem;
      align-items: stretch;
    }

    .top-panels-grid .panel {
      margin-bottom: 0;
      height: 100%;
    }

    @media (max-width: 900px) {
      .top-panels-grid {
        grid-template-columns: 1fr;
      }
    }

    /* Course Banner Cards */
    .courses-list-wrap {
      display: flex;
      flex-direction: column;
      gap: 1rem;
      padding: 1.25rem;
    }

    .course-banner-card {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 1.25rem 1.5rem;
      background: #ffffff;
      border: 1.5px solid #E6E9FF;
      border-radius: 14px;
      transition: all 0.25s ease;
      box-shadow: 0 2px 10px rgba(106, 90, 224, 0.04);
    }

    .course-banner-card:hover {
      border-color: #7B61FF;
      box-shadow: 0 8px 24px rgba(106, 90, 224, 0.12);
      transform: translateY(-2px);
    }

    .cbc-left {
      display: flex;
      align-items: center;
      gap: 1.25rem;
    }

    .cbc-icon {
      width: 54px;
      height: 54px;
      border-radius: 14px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.75rem;
      color: #ffffff;
      flex-shrink: 0;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    }

    .cbc-title {
      font-size: 1.1rem;
      font-weight: 700;
      color: #14172B;
      margin: 0 0 0.35rem 0;
    }

    .cbc-code-badge {
      display: inline-flex;
      align-items: center;
      gap: 0.3rem;
      background: #F3F0FF;
      color: #6A5AE0;
      font-size: 0.78rem;
      font-weight: 700;
      padding: 0.25rem 0.65rem;
      border-radius: 6px;
    }

    .cbc-section-badge {
      display: inline-flex;
      align-items: center;
      gap: 0.3rem;
      padding: 0.25rem 0.65rem;
      border-radius: 6px;
      background: #eef6ff;
      color: #2456a6;
      font-size: 0.73rem;
      font-weight: 600;
    }

    .cbc-right {
      display: flex;
      align-items: center;
      gap: 0.85rem;
    }

    .cbc-btn-enter {
      display: inline-flex;
      align-items: center;
      gap: 0.5rem;
      padding: 0.65rem 1.35rem;
      background: linear-gradient(135deg, #6A5AE0, #7B61FF);
      color: #ffffff !important;
      text-decoration: none;
      font-size: 0.85rem;
      font-weight: 700;
      border-radius: 10px;
      transition: all 0.2s;
      box-shadow: 0 4px 14px rgba(106, 90, 224, 0.25);
    }

    .cbc-btn-enter:hover {
      opacity: 0.95;
      transform: translateY(-1px);
    }

    .cbc-btn-leave {
      display: inline-flex;
      align-items: center;
      gap: 0.4rem;
      padding: 0.65rem 1rem;
      background: #FFF5F5;
      border: 1px solid #FCA5A5;
      color: #DC2626;
      font-size: 0.82rem;
      font-weight: 600;
      border-radius: 10px;
      cursor: pointer;
      transition: all 0.2s;
    }

    .cbc-btn-leave:hover {
      background: #FEE2E2;
    }

    .pending-badge {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: .35rem;
      padding: .4rem .8rem;
      border-radius: 8px;
      background: #fef9c3;
      color: #92400e;
      font-size: .78rem;
      font-weight: 600;
    }

    /* Profile Panel */
    .profile-panel {
      background: #fff;
      border-radius: 14px;
      box-shadow: 0 2px 12px rgba(106, 90, 224, .06);
      border: 1.5px solid #E6E9FF;
      display: flex;
      flex-direction: column;
      overflow: hidden;
      width: 100%;
      max-width: 100%;
      box-sizing: border-box;
    }

    .profile-header {
      padding: 1rem 1.25rem;
      border-bottom: 1px solid #E6E9FF;
      display: flex;
      align-items: center;
      gap: .5rem;
      font-size: .92rem;
      font-weight: 700;
      color: #14172B;
    }

    .profile-header i {
      color: #6A5AE0;
    }

    .profile-avatar-block {
      display: flex;
      flex-direction: column;
      align-items: center;
      padding: 1.5rem 1.25rem;
      border-bottom: 1px solid #f3f4f6;
      text-align: center;
    }

    .big-avatar {
      width: 72px;
      height: 72px;
      border-radius: 50%;
      background: linear-gradient(135deg, #F3F0FF, #E6E9FF);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.6rem;
      font-weight: 700;
      color: #6A5AE0;
      margin-bottom: .65rem;
    }

    .profile-name {
      font-size: 1rem;
      font-weight: 700;
      color: #14172B;
      word-break: break-word;
    }

    .profile-sec {
      font-size: .78rem;
      color: #5A5980;
      margin-top: .15rem;
      word-break: break-word;
    }

    .profile-fields {
      padding: 1rem 1.25rem;
      display: flex;
      flex-direction: column;
      gap: .75rem;
    }

    .pf-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 0.75rem;
      font-size: .84rem;
      padding-bottom: .75rem;
      border-bottom: 1px solid #f9f9f9;
    }

    .pf-row:last-child {
      border: none;
      padding-bottom: 0;
    }

    .pf-label {
      color: #5A5980;
      font-weight: 500;
      flex-shrink: 0;
    }

    .pf-val {
      font-weight: 600;
      color: #14172B;
      text-align: right;
      word-break: break-word;
      min-width: 0;
    }

    .profile-footer {
      padding: .85rem 1.25rem;
      border-top: 1px solid #f3f4f6;
      text-align: center;
      font-size: .72rem;
      color: #9ca3af;
    }

    /* Join Course */
    .join-row {
      display: flex;
      gap: .75rem;
      align-items: flex-end;
    }

    .join-row .f-group {
      flex: 1;
      margin-bottom: 0;
    }

    .join-row .f-group label {
      display: block;
      font-size: .78rem;
      font-weight: 700;
      color: #374151;
      margin-bottom: .35rem;
    }

    .join-row .f-group input {
      width: 100%;
      padding: .6rem .9rem;
      border: 2px solid #e5e7eb;
      border-radius: 9px;
      font-size: .88rem;
      font-family: 'Inter', sans-serif;
      outline: none;
      background: #fafafa;
      transition: border-color .2s;
      text-transform: uppercase;
      letter-spacing: .08em;
      box-sizing: border-box;
    }

    .join-row .f-group input:focus {
      border-color: #6A5AE0;
      background: #fff;
    }

    .btn-join {
      padding: .6rem 1.25rem;
      border: none;
      border-radius: 9px;
      background: linear-gradient(135deg, #6A5AE0, #7B61FF);
      color: #fff;
      font-size: .85rem;
      font-weight: 700;
      font-family: 'Inter', sans-serif;
      cursor: pointer;
      display: flex;
      align-items: center;
      gap: .4rem;
      flex-shrink: 0;
      transition: opacity .2s;
    }

    .btn-join:hover {
      opacity: .9;
    }

    .btn-join:disabled {
      opacity: .5;
      cursor: default;
    }

    .join-flash {
      display: none;
      margin-top: .65rem;
      padding: .5rem .9rem;
      border-radius: 8px;
      font-size: .82rem;
      align-items: center;
      gap: .4rem;
    }

    /* Leave Modal */
    #leaveModal {
      display: none;
      position: fixed;
      inset: 0;
      z-index: 9999;
      align-items: center;
      justify-content: center;
    }

    #leaveModal.open {
      display: flex;
    }

    .lm-backdrop {
      position: absolute;
      inset: 0;
      background: rgba(0, 0, 0, .45);
      backdrop-filter: blur(2px);
    }

    .lm-dialog {
      position: relative;
      background: #fff;
      border-radius: 16px;
      width: 100%;
      max-width: 440px;
      box-shadow: 0 20px 60px rgba(0, 0, 0, .18);
      animation: slideUp .22s ease;
      margin: 1rem;
      overflow: hidden;
    }

    .lm-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 1.1rem 1.4rem;
      border-bottom: 1px solid #f3f4f6;
    }

    .lm-icon {
      width: 34px;
      height: 34px;
      background: #fee2e2;
      border-radius: 9px;
      display: flex;
      align-items: center;
      justify-content: center;
      color: #dc2626;
      font-size: .9rem;
    }

    .lm-title {
      font-weight: 700;
      font-size: .95rem;
      color: #1a1a2e;
    }

    .lm-sub {
      font-size: .72rem;
      color: #9ca3af;
    }

    .lm-close {
      width: 30px;
      height: 30px;
      border: none;
      background: #f3f4f6;
      border-radius: 7px;
      cursor: pointer;
      font-size: .85rem;
      color: #6b7280;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .lm-body {
      padding: 1.4rem;
    }

    .lm-label {
      display: block;
      font-size: .73rem;
      font-weight: 700;
      color: #374151;
      text-transform: uppercase;
      letter-spacing: .05em;
      margin-bottom: .45rem;
    }

    .lm-textarea {
      width: 100%;
      padding: .75rem 1rem;
      border: 2px solid #e5e7eb;
      border-radius: 10px;
      font-size: .88rem;
      font-family: 'Inter', sans-serif;
      outline: none;
      background: #fafafa;
      transition: border-color .2s;
      resize: vertical;
      min-height: 90px;
      box-sizing: border-box;
    }

    .lm-textarea:focus {
      border-color: #dc2626;
      background: #fff;
    }

    .lm-flash {
      display: none;
      margin-top: .75rem;
      padding: .55rem .9rem;
      border-radius: 8px;
      font-size: .82rem;
      align-items: center;
      gap: .45rem;
    }

    .lm-footer {
      display: flex;
      justify-content: flex-end;
      gap: .75rem;
      padding: 1rem 1.4rem;
      border-top: 1px solid #f3f4f6;
    }

    .lm-btn-cancel {
      padding: .6rem 1.25rem;
      border: 1.5px solid #e5e7eb;
      border-radius: 9px;
      background: #fff;
      font-size: .85rem;
      font-weight: 600;
      font-family: 'Inter', sans-serif;
      cursor: pointer;
      color: #374151;
    }

    .lm-btn-submit {
      padding: .6rem 1.4rem;
      border: none;
      border-radius: 9px;
      background: linear-gradient(135deg, #ef4444, #dc2626);
      color: #fff;
      font-size: .85rem;
      font-weight: 600;
      font-family: 'Inter', sans-serif;
      cursor: pointer;
      display: flex;
      align-items: center;
      gap: .4rem;
    }

    .lm-btn-submit:disabled {
      opacity: .6;
      cursor: default;
    }

    @keyframes slideUp {
      from {
        opacity: 0;
        transform: translateY(16px);
      }

      to {
        opacity: 1;
        transform: translateY(0);
      }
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

      .topbar-left h1 {
        font-size: 1.2rem;
      }

      .welcome-hero {
        padding: 1rem 1.15rem;
        border-radius: 14px;
        margin-bottom: 0.85rem !important;
      }

      .welcome-hero h2 {
        font-size: 1.2rem;
      }

      .hero-tag {
        font-size: 0.7rem;
        padding: 0.2rem 0.6rem;
      }

      .hero-icon-graphic {
        display: none;
      }

      .stats-row {
        grid-template-columns: repeat(2, 1fr) !important;
        gap: 0.65rem;
        margin-bottom: 0.85rem !important;
      }

      .stat-card {
        padding: 0.65rem 0.75rem;
        border-radius: 12px;
        gap: 0.6rem;
      }

      .stat-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        font-size: 1rem;
      }

      .stat-val {
        font-size: 0.95rem !important;
      }

      .stat-label {
        font-size: 0.68rem;
      }

      .dash-body {
        grid-template-columns: 1fr;
        gap: 0.85rem;
      }

      .profile-panel {
        order: -1;
        border-radius: 12px;
      }

      .profile-avatar-block {
        padding: 1rem;
      }

      .big-avatar {
        width: 52px;
        height: 52px;
        font-size: 1.2rem;
      }

      .profile-name {
        font-size: 0.95rem;
      }

      .profile-sec-badge {
        font-size: 0.7rem;
      }

      .profile-details-list {
        padding: 0.6rem 0.85rem;
      }

      .pf-item {
        padding: 0.45rem 0;
        font-size: 0.78rem;
      }

      .panel {
        border-radius: 12px;
      }

      .panel-header {
        padding: 0.85rem 1rem;
      }

      .panel-header h3 {
        font-size: 0.88rem;
      }

      .courses-list-wrap {
        padding: 0.85rem;
        gap: 0.75rem;
      }

      .course-banner-card {
        padding: 0.85rem 1rem;
        flex-direction: column;
        align-items: flex-start;
        gap: 0.75rem;
      }

      .cbc-right {
        width: 100%;
        justify-content: flex-end;
      }

      .cbc-btn-enter {
        width: 100%;
        justify-content: center;
        padding: 0.55rem 1rem;
        font-size: 0.8rem;
      }
    }
  </style>
</head>

<body>
  <div class="main">
    <div class="topbar">
      <div class="topbar-left">
        <h1>Dashboard</h1>
        <p>Your learning overview</p>
      </div>
    </div>

    <div class="content">
      <!-- Hero Welcome Banner -->
      <div class="welcome-hero" style="margin-bottom: 1.25rem;">
        <div class="hero-content">
          <div class="hero-tag"><i class="fas fa-graduation-cap" aria-hidden="true"></i> VB Explorer Student Portal</div>
          <h2>Welcome back,
            <?= htmlspecialchars($student_name) ?>!
          </h2>
          <p style="margin-bottom: 0;">Ready to continue your Visual Basic programming journey today?</p>
        </div>
        <div class="hero-icon-graphic">
          <i class="fas fa-laptop-code"></i>
        </div>
      </div>

      <!-- Quick Stats KPI Row -->
      <div class="stats-row" style="margin-bottom: 1.25rem;">
        <div class="stat-card">
          <div class="stat-icon" style="background:#E0F2FE;color:#0284C7;">
            <i class="fas fa-book-open"></i>
          </div>
          <div class="stat-info" style="min-width: 0;">
            <div class="stat-val"
              style="font-size: 1.05rem; line-height: 1.25; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 180px;"
              title="<?= htmlspecialchars($primaryCourseName) ?>">
              <?= htmlspecialchars($primaryCourseName) ?>
            </div>
            <div class="stat-label">Enrolled Course</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="background:#DCFCE7;color:#166534;">
            <i class="fas fa-list-check"></i>
          </div>
          <div class="stat-info">
            <div class="stat-val">
              <?= $quizCount ?>
            </div>
            <div class="stat-label">Quizzes Passed</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="background:#F3F0FF;color:#6A5AE0;">
            <i class="fas fa-tasks"></i>
          </div>
          <div class="stat-info">
            <div class="stat-val">
              <?= $activityCount ?>
            </div>
            <div class="stat-label">Activities Completed</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="background:#FEF3C7;color:#D97706;">
            <i class="fas fa-book-reader"></i>
          </div>
          <div class="stat-info">
            <div class="stat-val">
              <?= $sectionsDoneCount ?>
            </div>
            <div class="stat-label">Sections Done</div>
          </div>
        </div>
      </div>

      <div class="dash-body">

        <!-- Main Column -->
        <div class="left-col">

          <!-- Section Enrollment Panel -->
          <div class="panel section-form-wrap">
            <div class="panel-header">
              <h3><i class="fas fa-users"></i> Section Enrollment</h3>
              <?php if (!empty($student_sec)):
                $parts = explode('|', $secColors[$student_section_name] ?? '#F3F0FF|#6A5AE0'); ?>
                <span class="sec-pill" style="background:<?= $parts[0] ?>;color:<?= $parts[1] ?>">
                  <?= htmlspecialchars($student_section_name) ?>
                </span>
              <?php endif; ?>
            </div>

            <?php if (!empty($student_sec)): ?>
              <!-- Already has a section — show locked state -->
              <div class="section-enrolled-banner">
                <div class="sec-lock-icon"><i class="fas fa-check-circle"></i></div>
                <div>
                  <div style="font-size:.88rem;font-weight:600;color:#1a1a2e">You are enrolled in Section
                    <strong>
                      <?= htmlspecialchars($student_section_name) ?>
                    </strong>
                  </div>
                  <div style="font-size:.75rem;color:#6b7280;margin-top:.2rem">Section enrollment is locked. Contact
                    your admin to change it.</div>
                </div>
              </div>

            <?php else: ?>
              <!-- No section yet — show enrollment form -->
              <div class="panel-body">
                <?php if ($sectionError): ?>
                  <div class="flash error" style="margin-bottom:.85rem"><i class="fas fa-exclamation-circle"></i>
                    <?= htmlspecialchars($sectionError) ?>
                  </div>
                <?php elseif ($sectionSuccess): ?>
                  <div class="flash success" style="margin-bottom:.85rem"><i class="fas fa-check-circle"></i>
                    <?= htmlspecialchars($sectionSuccess) ?>
                  </div>
                <?php endif; ?>

                <form method="POST" action="">
                  <div class="sec-select-row">
                    <div class="f-group">
                      <label>Select Your Section</label>
                      <select name="grade_section" required>
                        <option value="">— Choose a section —</option>
                        <option value="Luna">Luna</option>
                        <option value="Rizal">Rizal</option>
                        <option value="Mabini">Mabini</option>
                        <option value="Palma">Palma</option>
                        <option value="Bonifacio">Bonifacio</option>
                      </select>
                    </div>
                    <button type="submit" class="btn-green"><i class="fas fa-user-plus"></i> Enroll</button>
                  </div>
                  <p style="font-size:.75rem;color:#9ca3af;margin-top:.6rem"><i class="fas fa-info-circle"></i> You can
                    only enroll in one section. This cannot be changed later.</p>
                </form>
              </div>
            <?php endif; ?>
          </div>

          <!-- Section / Enrolled Courses Panel -->
          <div class="panel">
            <div class="panel-header">
              <h3><i class="fas fa-layer-group"></i> My Enrolled Courses</h3>
              <span
                style="background:#F3F0FF;color:#6A5AE0;font-size:.72rem;font-weight:700;padding:.2rem .7rem;border-radius:20px">
                <?= $courseCount ?> Courses
              </span>
            </div>
            <?php if ($courseCount > 0):
              $gi = 0; ?>
              <div class="courses-list-wrap">
                <?php foreach ($enrolledCourses as $c):
                  $g = $grads[$gi % count($grads)];
                  $ic = $icons_c[$gi++ % count($icons_c)]; ?>
                  <div class="course-banner-card">
                    <div class="cbc-left">
                      <div class="cbc-icon" style="background:<?= $g ?>">
                        <?= $ic ?>
                      </div>
                      <div class="cbc-info">
                        <h4 class="cbc-title">
                          <?= htmlspecialchars($c['course_name']) ?>
                        </h4>
                        <div style="display:flex;align-items:center;gap:.5rem;flex-wrap:wrap;margin-top:.2rem;">
                          <span class="cbc-code-badge"><i class="fas fa-hashtag"></i>
                            <?= htmlspecialchars($c['code']) ?>
                          </span>
                          <?php if (!empty($c['instructor_name'])): ?>
                            <span
                              style="font-size:.73rem;color:#6b7280;font-weight:500;display:inline-flex;align-items:center;gap:.3rem;"><i
                                class="fas fa-chalkboard-teacher" style="color:#6A5AE0"></i>
                              <?= htmlspecialchars($c['instructor_name']) ?>
                            </span>
                          <?php endif; ?>
                          <span class="cbc-section-badge"><i class="fas fa-users"></i>
                            Section: <?= htmlspecialchars($student_section_name !== '' ? $student_section_name : 'Not assigned') ?>
                          </span>
                        </div>
                      </div>
                    </div>
                    <div class="cbc-right">
                      <a href="<?= BASE_URL ?>pages/student/course_view.php?id=<?= $c['id'] ?>" class="cbc-btn-enter">
                        Enter Classroom <i class="fas fa-arrow-right"></i>
                      </a>
                      <?php if (isset($pendingLeave[$c['id']])): ?>
                        <div style="display:flex;align-items:center;gap:.5rem;flex-wrap:wrap;">
                          <div class="pending-badge"><i class="fas fa-clock"></i> Leave Pending Approval</div>
                          <button class="cbc-btn-leave" style="background:#fee2e2;color:#dc2626;border-color:#fecaca"
                            onclick="openCancelLeaveModal(<?= $pendingLeave[$c['id']] ?>, '<?= htmlspecialchars(addslashes($c['course_name'])) ?>')">
                            <i class="fas fa-times-circle"></i> Cancel Request
                          </button>
                        </div>
                      <?php else: ?>
                        <button class="cbc-btn-leave"
                          onclick="openLeaveModal(<?= $c['id'] ?>, '<?= htmlspecialchars(addslashes($c['course_name'])) ?>')">
                          <i class="fas fa-sign-out-alt"></i> Leave Classroom
                        </button>
                      <?php endif; ?>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php else: ?>
              <?php if (!empty($student_sec)): ?>
                <!-- Join a Course — only shown when no course enrolled -->
                <div style="padding:1.25rem 1.25rem 0">
                  <div class="join-row">
                    <div class="f-group">
                      <label>ENTER COURSE CODE</label>
                      <input type="text" id="joinCodeInput" placeholder="E.G. 08E095" maxlength="10">
                    </div>
                    <button class="btn-join" id="joinBtn" onclick="joinCourse()"><i class="fas fa-sign-in-alt"></i>
                      Join</button>
                  </div>
                  <div id="joinFlash" class="join-flash"></div>
                </div>
              <?php endif; ?>
              <div class="empty-state" style="padding:2rem 1rem 2.5rem;text-align:center;">
                <i class="fas fa-book-open"
                  style="font-size:2.2rem;color:#9ca3af;margin-bottom:0.6rem;display:block;"></i>
                <strong style="display:block;color:#374151;margin-bottom:.3rem;font-size:1rem;">No courses yet</strong>
                <p style="font-size:0.85rem;color:#6b7280;margin:0;">
                  <?= empty($student_sec) ? 'Enroll in a section first, then enter your course code.' : 'Enter your course code above to join a classroom.' ?>
                </p>
              </div>
            <?php endif; ?>
          </div>

          <!-- Daily VB.NET Code Tip Spotlight -->
          <div class="panel" style="background: linear-gradient(135deg, #FFFFFF, #FAFAFF);">
            <div class="panel-header">
              <h3><i class="fas <?= $todayTip['icon'] ?>"></i> Daily VB.NET Spotlight</h3>
              <span
                style="background:#F3F0FF;color:#6A5AE0;font-size:.72rem;font-weight:700;padding:.2rem .7rem;border-radius:20px;">
                Tip of the Day
              </span>
            </div>
            <div class="panel-body" style="display:flex;align-items:center;gap:1.2rem;">
              <div
                style="width:52px;height:52px;border-radius:14px;background:#F3F0FF;color:#6A5AE0;display:flex;align-items:center;justify-content:center;font-size:1.4rem;flex-shrink:0;">
                <i class="fas <?= $todayTip['icon'] ?>"></i>
              </div>
              <div>
                <h4 style="font-size:0.95rem;font-weight:700;color:#14172B;margin:0 0 0.25rem 0;">
                  <?= htmlspecialchars($todayTip['title']) ?>
                </h4>
                <p style="font-size:0.85rem;color:#475569;margin:0;line-height:1.45;">
                  <?= htmlspecialchars($todayTip['desc']) ?>
                </p>
              </div>
            </div>
          </div>

        </div><!-- /.left-col -->

        <!-- Profile Panel (Side Column on Desktop, Top on Mobile) -->
        <div class="profile-panel">
          <div class="profile-header"><i class="fas fa-user-circle"></i> My Profile & Level</div>
          <div class="profile-avatar-block">
            <div class="big-avatar">
              <?= $initials ?>
            </div>
            <div class="profile-name">
              <?= htmlspecialchars($student_name) ?>
            </div>
            <div class="profile-sec">
              <?= htmlspecialchars($student_sec ?: 'No Section Assigned') ?>
            </div>
          </div>

          <div class="profile-fields">
            <?php foreach ([['Full Name', $student_name], ['Section', $student_sec ?: 'Unassigned']] as [$lbl, $val]): ?>
              <div class="pf-row">
                <span class="pf-label">
                  <?= $lbl ?>
                </span>
                <span class="pf-val">
                  <?= htmlspecialchars($val) ?>
                </span>
              </div>
            <?php endforeach; ?>
          </div>

          <div class="profile-footer">© <?= date('Y') ?> VB Explorer Student Portal</div>
        </div>

      </div><!-- /.dash-body -->
    </div><!-- /.content -->
  </div><!-- /.main -->

  <!-- Leave Classroom Modal -->
  <div id="leaveModal">
    <div class="lm-backdrop" onclick="closeLM()"></div>
    <div class="lm-dialog">
      <div class="lm-header">
        <div style="display:flex;align-items:center;gap:.6rem">
          <div class="lm-icon"><i class="fas fa-sign-out-alt"></i></div>
          <div>
            <div class="lm-title">Leave Classroom</div>
            <div class="lm-sub" id="lmCourseName"></div>
          </div>
        </div>
        <button class="lm-close" onclick="closeLM()">✕</button>
      </div>
      <div class="lm-body">
        <label class="lm-label" for="lmReason">Reason for Leaving</label>
        <textarea class="lm-textarea" id="lmReason"
          placeholder="Please explain why you want to leave this classroom..."></textarea>
        <div id="lmFlash" class="lm-flash"></div>
      </div>
      <div class="lm-footer">
        <button class="lm-btn-cancel" onclick="closeLM()">Cancel</button>
        <button class="lm-btn-submit" id="lmSubmitBtn" onclick="submitLeaveRequest()">
          <i class="fas fa-paper-plane"></i> Submit Request
        </button>
      </div>
    </div>
  </div>

  <!-- Custom Cancel Leave Request Confirmation Modal Card -->
  <div id="cancelLeaveModal"
    style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(20,23,43,.45);backdrop-filter:blur(4px);align-items:center;justify-content:center;">
    <div
      style="background:#fff;border-radius:20px;box-shadow:0 24px 60px rgba(106,90,224,.18);padding:2rem 2rem 1.5rem;max-width:420px;width:90%;animation:modalIn .22s cubic-bezier(.4,0,.2,1);">
      <div
        style="width:56px;height:56px;border-radius:16px;background:#FEE2E2;color:#dc2626;display:flex;align-items:center;justify-content:center;font-size:1.4rem;margin:0 auto 1rem;">
        <i class="fas fa-undo"></i>
      </div>
      <h3 style="font-size:1.1rem;font-weight:700;color:#14172B;text-align:center;margin:0 0 .4rem;">Cancel Leave
        Request?</h3>
      <p style="font-size:.87rem;color:#5A5980;text-align:center;margin:0 0 1.5rem;line-height:1.6;">
        Are you sure you want to cancel your pending leave request for <strong id="cancelCourseName"
          style="color:#14172B;"></strong>?
      </p>
      <div style="display:flex;gap:.75rem;justify-content:center;">
        <button onclick="closeCancelLM()"
          style="flex:1;padding:.65rem 1rem;border-radius:10px;border:1.5px solid #E6E9FF;background:#fff;color:#5A5980;font-size:.88rem;font-weight:600;cursor:pointer;transition:all .2s;">Keep
          Request</button>
        <button id="confirmCancelBtn" onclick="confirmCancelLeaveRequest()"
          style="flex:1;padding:.65rem 1rem;border-radius:10px;border:none;font-size:.88rem;font-weight:700;cursor:pointer;transition:all .2s;color:#fff;background:linear-gradient(135deg,#f87171,#dc2626);">Yes,
          Cancel Request</button>
      </div>
    </div>
  </div>

  <script src="<?= BASE_URL ?>assets/js/app-alert.js"></script>
  <script>
    let _leaveCourseId = null;

    function openLeaveModal(courseId, courseName) {
      _leaveCourseId = courseId;
      document.getElementById('lmCourseName').textContent = courseName;
      document.getElementById('lmReason').value = '';
      document.getElementById('lmFlash').style.display = 'none';
      const btn = document.getElementById('lmSubmitBtn');
      btn.disabled = false;
      btn.innerHTML = '<i class="fas fa-paper-plane"></i> Submit Request';
      document.getElementById('leaveModal').classList.add('open');
      setTimeout(() => document.getElementById('lmReason').focus(), 100);
    }

    function closeLM() {
      document.getElementById('leaveModal').classList.remove('open');
    }

    function showLMFlash(msg, type) {
      const el = document.getElementById('lmFlash');
      el.style.display = 'flex';
      el.style.background = type === 'success' ? '#F3F0FF' : '#fef2f2';
      el.style.border = type === 'success' ? '1px solid #E6E9FF' : '1px solid #fecaca';
      el.style.color = type === 'success' ? '#6A5AE0' : '#b91c1c';
      el.innerHTML = '<i class="fas fa-' + (type === 'success' ? 'check-circle' : 'exclamation-circle') + '"></i> ' + msg;
    }

    function submitLeaveRequest() {
      const reason = document.getElementById('lmReason').value.trim();
      if (!reason) { showLMFlash('Please provide a reason for leaving.', 'error'); return; }

      const btn = document.getElementById('lmSubmitBtn');
      btn.disabled = true;
      btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Submitting...';

      const fd = new FormData();
      fd.append('course_id', _leaveCourseId);
      fd.append('reason', reason);

      fetch('<?= BASE_URL ?>handlers/submit_leave_request.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
          if (data.success) {
            showLMFlash(data.message, 'success');
            setTimeout(() => { closeLM(); location.reload(); }, 1200);
          } else {
            showLMFlash(data.message || 'Failed to submit.', 'error');
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-paper-plane"></i> Submit Request';
          }
        })
        .catch(() => {
          showLMFlash('Network error. Please try again.', 'error');
          btn.disabled = false;
          btn.innerHTML = '<i class="fas fa-paper-plane"></i> Submit Request';
        });
    }

    document.addEventListener('keydown', e => {
      if (e.key === 'Escape') { closeLM(); closeCancelLM(); }
    });

    // Cancel Leave Request Modal Logic
    let _cancelRequestId = null;

    function openCancelLeaveModal(requestId, courseName) {
      _cancelRequestId = requestId;
      document.getElementById('cancelCourseName').textContent = courseName;
      document.getElementById('cancelLeaveModal').style.display = 'flex';
    }

    function closeCancelLM() {
      document.getElementById('cancelLeaveModal').style.display = 'none';
      _cancelRequestId = null;
    }

    document.getElementById('cancelLeaveModal')?.addEventListener('click', function (e) {
      if (e.target === this) closeCancelLM();
    });

    function confirmCancelLeaveRequest() {
      if (!_cancelRequestId) return;
      const btn = document.getElementById('confirmCancelBtn');
      btn.disabled = true;
      btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Canceling...';

      const fd = new FormData();
      fd.append('request_id', _cancelRequestId);

      fetch('<?= BASE_URL ?>handlers/cancel_leave_request.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
          if (data.success) {
            btn.innerHTML = '<i class="fas fa-check"></i> Canceled!';
            setTimeout(() => location.reload(), 1000);
          } else {
            showAppAlert(data.message || 'Failed to cancel request.');
            btn.disabled = false;
            btn.innerHTML = 'Yes, Cancel Request';
          }
        })
        .catch(() => {
          showAppAlert('Network error. Please try again.');
          btn.disabled = false;
          btn.innerHTML = 'Yes, Cancel Request';
        });
    }

    // Join Course by Code
    function joinCourse() {
      const code = document.getElementById('joinCodeInput').value.trim();
      const flash = document.getElementById('joinFlash');
      const btn = document.getElementById('joinBtn');

      if (!code) {
        flash.style.display = 'flex';
        flash.style.background = '#fef2f2';
        flash.style.border = '1px solid #fecaca';
        flash.style.color = '#b91c1c';
        flash.innerHTML = '<i class="fas fa-exclamation-circle"></i> Please enter a course code.';
        return;
      }

      btn.disabled = true;
      btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Joining...';
      flash.style.display = 'none';

      const fd = new FormData();
      fd.append('course_code', code);

      fetch('<?= BASE_URL ?>handlers/enroll_course.php', {
        method: 'POST',
        body: fd,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
      })
        .then(r => r.json())
        .then(data => {
          flash.style.display = 'flex';
          if (data.success) {
            flash.style.background = '#F3F0FF';
            flash.style.border = '1px solid #E6E9FF';
            flash.style.color = '#6A5AE0';
            flash.innerHTML = '<i class="fas fa-check-circle"></i> ' + data.message;
            setTimeout(() => location.reload(), 1200);
          } else {
            flash.style.background = '#fef2f2';
            flash.style.border = '1px solid #fecaca';
            flash.style.color = '#b91c1c';
            flash.innerHTML = '<i class="fas fa-exclamation-circle"></i> ' + (data.message || 'Enrollment failed.');
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-sign-in-alt"></i> Join';
          }
        })
        .catch(() => {
          flash.style.display = 'flex';
          flash.style.background = '#fef2f2';
          flash.style.border = '1px solid #fecaca';
          flash.style.color = '#b91c1c';
          flash.innerHTML = '<i class="fas fa-exclamation-circle"></i> Network error. Please try again.';
          btn.disabled = false;
          btn.innerHTML = '<i class="fas fa-sign-in-alt"></i> Join';
        });
    }

    document.getElementById('joinCodeInput')?.addEventListener('keydown', e => {
      if (e.key === 'Enter') joinCourse();
    });
  </script>
</body>

</html>
