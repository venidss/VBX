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

// Fetch user info first (to know if they already have a section)
$u = $conn->prepare("SELECT fullname, grade_section, student_number FROM users WHERE id=?");
$u->bind_param("i", $student_id);
$u->execute();
$uRow = $u->get_result()->fetch_assoc();
$student_name = $uRow['fullname'] ?? 'Student';
$student_sec = $uRow['grade_section'] ?? '';
$student_num = $uRow['student_number'] ?? '';
$nameParts = explode(' ', trim($student_name));
$initials = strtoupper(substr($nameParts[0], 0, 1) . (isset($nameParts[1]) ? substr($nameParts[1], 0, 1) : ''));

// Handle section enrollment — only allowed if they don't have a section yet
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
        $student_sec = $newSec; // update local var
        $sectionSuccess = "You have been enrolled in Section $newSec!";
      } else {
        $sectionError = "Failed to enroll. Please try again.";
      }
    }
  }
}

// Handle course enrollment by course code — strictly only allowed if student has NO enrolled course yet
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

        if ($courseSecId !== null && strcasecmp(trim($student_sec), trim($courseSecName)) !== 0) {
          $courseError = "Enrollment failed. This course is restricted to section \"$courseSecName\". Your section is " . (empty($student_sec) ? "not set yet" : "\"$student_sec\"") . ".";
        } else {
          $ins = $conn->prepare("INSERT INTO enrollments (student_id, course_id) VALUES (?, ?)");
          $ins->bind_param("ii", $student_id, $course_id);
          if ($ins->execute()) {
            $courseSuccess = "Successfully enrolled in course: " . htmlspecialchars($cRow['course_name']);
            $courseCount = 1; // update local var for display state
          } else {
            $courseError = "Failed to enroll. Database error.";
          }
        }
      }
    }
  }
}

// Get all enrolled courses
$stmt = $conn->prepare("SELECT c.id, c.course_name, c.code FROM courses c JOIN enrollments e ON c.id=e.course_id WHERE e.student_id=? ORDER BY e.id DESC");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$coursesResult = $stmt->get_result();
$courseCount = $coursesResult->num_rows;

$grads = ['linear-gradient(135deg,#667eea,#764ba2)', 'linear-gradient(135deg,#f093fb,#f5576c)', 'linear-gradient(135deg,#4facfe,#00f2fe)', 'linear-gradient(135deg,#43e97b,#38f9d7)', 'linear-gradient(135deg,#fa709a,#fee140)'];
$icons_c = ['📘', '📗', '📙', '📕', '📓'];

// Section badge colors
$secColors = ['Luna' => '#dbeafe|#1d4ed8', 'Rizal' => '#fef9c3|#92400e', 'Palma' => '#fce7f3|#9d174d', 'Mabini' => '#ede9fe|#5b21b6', 'Bonifacio' => '#dcfce7|#166534'];

// Fetch pending leave requests for this student
$lrStmt = $conn->prepare("SELECT course_id FROM leave_requests WHERE student_id=? AND status='pending'");
$lrStmt->bind_param("i", $student_id);
$lrStmt->execute();
$lrResult = $lrStmt->get_result();
$pendingLeave = [];
while ($lr = $lrResult->fetch_assoc())
  $pendingLeave[] = $lr['course_id'];
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>My Section – VB Explorer</title>
  <?php include __DIR__ . '/includes/sidebar.php'; ?>
  <style>
    /* Panel Containers */
    .panel {
      background: #ffffff;
      border: 1px solid #E6E9FF;
      border-radius: 14px;
      box-shadow: 0 4px 16px rgba(106, 90, 224, 0.05);
      margin-bottom: 1.5rem;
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

    /* Section & Course Enrolled Banner (Locked State) */
    .section-enrolled-banner {
      display: flex;
      align-items: center;
      gap: 0.9rem;
      padding: 1.1rem 1.35rem;
      background: #FFF5F5;
      border-left: 4px solid #EF4444;
      margin: 1rem 1.35rem;
      border-radius: 10px;
    }
    .sec-lock-icon {
      width: 42px;
      height: 42px;
      border-radius: 12px;
      background: #FEE2E2;
      display: flex;
      align-items: center;
      justify-content: center;
      color: #DC2626;
      font-size: 1.1rem;
      flex-shrink: 0;
    }

    /* Flash Notices */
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

    /* Section enroll form */
    .section-form-wrap {
      max-width: 100%;
    }

    .sec-select-row {
      display: flex;
      gap: .75rem;
      align-items: flex-end
    }

    .sec-select-row .f-group {
      flex: 1
    }

    .f-group label {
      display: block;
      font-size: .73rem;
      font-weight: 600;
      color: #374151;
      text-transform: uppercase;
      letter-spacing: .05em;
      margin-bottom: .35rem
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
      cursor: pointer
    }

    .f-group select:focus {
      border-color: #6A5AE0;
      box-shadow: 0 0 0 3px rgba(106, 90, 224, .1)
    }

    .sec-pill {
      display: inline-flex;
      align-items: center;
      gap: 0.35rem;
      padding: .35rem 0.85rem;
      border-radius: 20px;
      font-size: .78rem;
      font-weight: 700
    }

    /* Top Panels Grid (2 equal columns) */
    .top-panels-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 1.25rem;
      margin-bottom: 1.5rem;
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

    /* Course Banner Card (Full Width - Zero Wasted Space) */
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
      box-shadow: 0 4px 12px rgba(0,0,0,0.1);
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

    @media (max-width: 768px) {
      .course-banner-card {
        flex-direction: column;
        align-items: flex-start;
        gap: 1rem;
      }
      .cbc-right {
        width: 100%;
        flex-direction: column;
      }
      .cbc-btn-enter, .cbc-btn-leave {
        width: 100%;
        justify-content: center;
      }
    }

    .course-card {
      border: 1.5px solid #E6E9FF;
      border-radius: 13px;
      overflow: hidden;
      transition: all .25s;
      background: #fff
    }

    .course-card:hover {
      border-color: #7B61FF;
      box-shadow: 0 8px 24px rgba(106, 90, 224, .15);
      transform: translateY(-3px)
    }

    .cc-top {
      height: 85px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 2rem
    }

    .cc-body {
      padding: 1rem
    }

    .cc-name {
      font-size: .9rem;
      font-weight: 700;
      color: #14172B;
      margin-bottom: .3rem;
      line-height: 1.3
    }

    .cc-code {
      font-size: .72rem;
      color: #9ca3af;
      margin-bottom: .85rem
    }

    .cc-code span {
      background: #f3f4f6;
      border-radius: 6px;
      padding: .15rem .5rem
    }

    .btn-enter {
      width: 100%;
      padding: .55rem;
      border: none;
      border-radius: 8px;
      background: #F3F0FF;
      color: #6A5AE0;
      font-size: .82rem;
      font-weight: 700;
      font-family: 'Inter', sans-serif;
      cursor: pointer;
      transition: all .2s;
      text-decoration: none;
      display: block;
      text-align: center
    }

    .btn-enter:hover {
      background: #6A5AE0;
      color: #fff
    }

    .btn-leave {
      width: 100%;
      padding: .45rem;
      border: 1.5px solid #fee2e2;
      border-radius: 8px;
      background: #fff;
      color: #dc2626;
      font-size: .78rem;
      font-weight: 600;
      font-family: 'Inter', sans-serif;
      cursor: pointer;
      transition: all .2s;
      margin-top: .45rem;
      display: block;
      text-align: center
    }

    .btn-leave:hover {
      background: #fef2f2;
      border-color: #dc2626
    }

    .pending-badge {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: .35rem;
      padding: .4rem;
      border-radius: 8px;
      background: #fef9c3;
      color: #92400e;
      font-size: .74rem;
      font-weight: 600;
      margin-top: .45rem
    }

    /* Leave Modal */
    #leaveModal {
      display: none;
      position: fixed;
      inset: 0;
      z-index: 9999;
      align-items: center;
      justify-content: center
    }

    #leaveModal.open {
      display: flex
    }

    .lm-backdrop {
      position: absolute;
      inset: 0;
      background: rgba(0, 0, 0, .45);
      backdrop-filter: blur(2px)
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
      overflow: hidden
    }

    .lm-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 1.1rem 1.4rem;
      border-bottom: 1px solid #f3f4f6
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
      font-size: .9rem
    }

    .lm-title {
      font-weight: 700;
      font-size: .95rem;
      color: #1a1a2e
    }

    .lm-sub {
      font-size: .72rem;
      color: #9ca3af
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
      justify-content: center
    }

    .lm-body {
      padding: 1.4rem
    }

    .lm-label {
      display: block;
      font-size: .73rem;
      font-weight: 700;
      color: #374151;
      text-transform: uppercase;
      letter-spacing: .05em;
      margin-bottom: .45rem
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
      box-sizing: border-box
    }

    .lm-textarea:focus {
      border-color: #dc2626;
      background: #fff
    }

    .lm-flash {
      display: none;
      margin-top: .75rem;
      padding: .55rem .9rem;
      border-radius: 8px;
      font-size: .82rem;
      align-items: center;
      gap: .45rem
    }

    .lm-footer {
      display: flex;
      justify-content: flex-end;
      gap: .75rem;
      padding: 1rem 1.4rem;
      border-top: 1px solid #f3f4f6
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
      color: #374151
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
      gap: .4rem
    }

    .lm-btn-submit:disabled {
      opacity: .6;
      cursor: default
    }

    @keyframes slideUp {
      from {
        opacity: 0;
        transform: translateY(16px)
      }

      to {
        opacity: 1;
        transform: translateY(0)
      }
    }

    /* Join Course */
    .join-row {
      display: flex;
      gap: .75rem;
      align-items: flex-end
    }

    .join-row .f-group {
      flex: 1;
      margin-bottom: 0
    }

    .join-row .f-group label {
      display: block;
      font-size: .78rem;
      font-weight: 700;
      color: #374151;
      margin-bottom: .35rem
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
      box-sizing: border-box
    }

    .join-row .f-group input:focus {
      border-color: #6A5AE0;
      background: #fff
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
      transition: opacity .2s
    }

    .btn-join:hover {
      opacity: .9
    }

    .btn-join:disabled {
      opacity: .5;
      cursor: default
    }

    .join-flash {
      display: none;
      margin-top: .65rem;
      padding: .5rem .9rem;
      border-radius: 8px;
      font-size: .82rem;
      align-items: center;
      gap: .4rem
    }
  </style>
</head>

<body>
  <div class="main">
    <div class="topbar">
      <div class="topbar-left">
        <h1>My Section</h1>
        <p>Your section and enrolled courses.</p>
      </div>
      <a href="<?= BASE_URL ?>pages/auth/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
    <div class="content">
      <!-- Top Row: Course Enrollment & Section Enrollment (2 Columns) -->
      <div class="top-panels-grid">

      <!-- Course Enrollment Panel (Course Code) -->
        <div class="panel">
          <div class="panel-header">
            <h3><i class="fas fa-key"></i> Course Enrollment (Class Code)</h3>
            <?php if ($courseCount > 0): ?>
              <span class="sec-pill" style="background:#fef2f2;color:#991b1b;"><i class="fas fa-lock me-1"></i> Locked
                (1/1 Course)</span>
            <?php else: ?>
              <span
                style="background:#F3F0FF;color:#6A5AE0;font-size:.72rem;font-weight:700;padding:.2rem .7rem;border-radius:20px">Enter
                Code</span>
            <?php endif; ?>
          </div>

          <?php if ($courseCount > 0): ?>
            <!-- Already enrolled in a course — show locked state -->
            <div class="section-enrolled-banner">
              <div class="sec-lock-icon" style="background:#fee2e2;color:#991b1b"><i class="fas fa-ban"></i></div>
              <div>
                <div style="font-size:.88rem;font-weight:600;color:#1a1a2e">Course Enrollment Locked</div>
                <div style="font-size:.75rem;color:#6b7280;margin-top:.2rem">You are already enrolled in a course. Enrolling in multiple courses is not allowed.</div>
              </div>
            </div>
          <?php else: ?>
            <!-- Not enrolled in any course yet — show course enrollment form -->
            <div class="panel-body">
              <?php if ($courseError): ?>
                <div class="flash error" style="margin-bottom:.85rem"><i class="fas fa-exclamation-circle"></i>
                  <?= htmlspecialchars($courseError) ?>
                </div>
              <?php elseif ($courseSuccess): ?>
                <div class="flash success" style="margin-bottom:.85rem"><i class="fas fa-check-circle"></i>
                  <?= htmlspecialchars($courseSuccess) ?>
                </div>
              <?php endif; ?>

              <form method="POST" action="">
                <div class="sec-select-row" style="max-width:550px;">
                  <div class="f-group" style="flex:1;">
                    <label>Course / Class Code</label>
                    <input type="text" name="course_code" placeholder="Enter course code (e.g. CS101)" required
                      style="width:100%;padding:.62rem .9rem;border:1.5px solid #e5e7eb;border-radius:9px;font-size:.88rem;font-family:'Inter',sans-serif;outline:none;background:#fafafa;transition:border-color .2s;">
                  </div>
                  <button type="submit" class="btn-green"><i class="fas fa-plus-circle"></i> Enroll Course</button>
                </div>
                <p style="font-size:.75rem;color:#9ca3af;margin-top:.6rem"><i class="fas fa-info-circle"></i> Enter the
                  course code provided by your teacher. Once enrolled, you cannot add another course.</p>
              </form>
            </div>
          <?php endif; ?>
        </div>

        <!-- Section Enrollment Panel -->
        <div class="panel section-form-wrap">
          <div class="panel-header">
            <h3><i class="fas fa-users"></i> Section Enrollment</h3>
            <?php if (!empty($student_sec)):
              $parts = explode('|', $secColors[$student_sec] ?? '#f3f4f6|#374151'); ?>
              <span class="sec-pill" style="background:<?= $parts[0] ?>;color:<?= $parts[1] ?>">
                <?= htmlspecialchars($student_sec) ?>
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
                    <?= htmlspecialchars($student_sec) ?>
                  </strong>
                </div>
                <div style="font-size:.75rem;color:#9ca3af;margin-top:.2rem">Section enrollment is locked. Contact your
                  admin to change it.</div>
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
                <p style="font-size:.75rem;color:#9ca3af;margin-top:.6rem"><i class="fas fa-info-circle"></i> You can only
                  enroll in one section. This cannot be changed later.</p>
              </form>
            </div>
          <?php endif; ?>
        </div>
      </div><!-- /.top-panels-grid -->

        <!-- Join Course by Code -->
        <?php if (!empty($student_sec) && $courseCount === 0): ?>
          <div class="panel" style="margin-bottom:0">
            <div class="panel-header">
              <h3><i class="fas fa-plus-circle"></i> Join a Course</h3>
            </div>
            <div class="panel-body" style="padding:1rem 1.25rem">
              <div class="join-row">
                <div class="f-group">
                  <label>Enter Course Code</label>
                  <input type="text" id="joinCodeInput" placeholder="e.g. 08E095" maxlength="10">
                </div>
                <button class="btn-join" id="joinBtn" onclick="joinCourse()"><i class="fas fa-sign-in-alt"></i>
                  Join</button>
              </div>
              <div id="joinFlash" class="join-flash"></div>
            </div>
          </div>
        <?php endif; ?>

        <!-- Enrolled Courses -->
        <div class="panel">
          <div class="panel-header">
            <h3><i class="fas fa-layer-group"></i> Section</h3>
            <span
              style="background:#F3F0FF;color:#6A5AE0;font-size:.72rem;font-weight:700;padding:.2rem .7rem;border-radius:20px">
              <?= $courseCount ?>
              Courses
            </span>
          </div>
          <?php if ($courseCount > 0):
            $gi = 0; ?>
            <div class="courses-list-wrap">
              <?php while ($c = $coursesResult->fetch_assoc()):
                $g = $grads[$gi % count($grads)];
                $ic = $icons_c[$gi++ % count($icons_c)]; ?>
                <div class="course-banner-card">
                  <div class="cbc-left">
                    <div class="cbc-icon" style="background:<?= $g ?>">
                      <?= $ic ?>
                    </div>
                    <div class="cbc-info">
                      <h4 class="cbc-title"><?= htmlspecialchars($c['course_name']) ?></h4>
                      <span class="cbc-code-badge"><i class="fas fa-hashtag"></i> <?= htmlspecialchars($c['code']) ?></span>
                    </div>
                  </div>
                  <div class="cbc-right">
                    <a href="<?= BASE_URL ?>pages/student/course_view.php?id=<?= $c['id'] ?>" class="cbc-btn-enter">
                      Enter Classroom <i class="fas fa-arrow-right"></i>
                    </a>
                    <?php if (in_array($c['id'], $pendingLeave)): ?>
                      <div class="pending-badge"><i class="fas fa-clock"></i> Leave Pending Approval</div>
                    <?php else: ?>
                      <button class="cbc-btn-leave"
                        onclick="openLeaveModal(<?= $c['id'] ?>, '<?= htmlspecialchars(addslashes($c['course_name'])) ?>')">
                        <i class="fas fa-sign-out-alt"></i> Leave Classroom
                      </button>
                    <?php endif; ?>
                  </div>
                </div>
              <?php endwhile; ?>
            </div>
          <?php else: ?>
            <div class="empty-state" style="padding:2.5rem 1rem;text-align:center;">
              <i class="fas fa-book-open" style="font-size:2.2rem;color:#9ca3af;margin-bottom:0.6rem;display:block;"></i>
              <strong style="display:block;color:#374151;margin-bottom:.3rem;font-size:1rem;">No courses yet</strong>
              <p style="font-size:0.85rem;color:#6b7280;margin:0;">
                <?= empty($student_sec) ? 'Enroll in a section first, then your teacher will assign courses.' : 'Your teacher will assign courses to your section.' ?>
              </p>
            </div>
          <?php endif; ?>
        </div>

    </div>

    </div>
  </div>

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

    document.addEventListener('keydown', e => { if (e.key === 'Escape') closeLM(); });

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

    // Allow Enter key to submit join
    document.getElementById('joinCodeInput')?.addEventListener('keydown', e => {
      if (e.key === 'Enter') joinCourse();
    });
  </script>
</body>

</html>