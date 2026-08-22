<?php
session_start();
include __DIR__ . '/../../config/db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: /capstone/pages/auth/login.php"); exit();
}

$student_id  = $_SESSION['user_id'];
$sectionError   = '';
$sectionSuccess = '';
$courseError    = '';
$courseSuccess  = '';

// Fetch user info first (to know if they already have a section)
$u = $conn->prepare("SELECT fullname, grade_section, student_number FROM users WHERE id=?");
$u->bind_param("i", $student_id); $u->execute();
$uRow        = $u->get_result()->fetch_assoc();
$student_name = $uRow['fullname']       ?? 'Student';
$student_sec  = $uRow['grade_section']  ?? '';
$student_num  = $uRow['student_number'] ?? '';
$nameParts    = explode(' ', trim($student_name));
$initials     = strtoupper(substr($nameParts[0],0,1).(isset($nameParts[1])?substr($nameParts[1],0,1):''));

// Handle section enrollment — only allowed if they don't have a section yet
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['grade_section'])) {
    if (!empty($student_sec)) {
        $sectionError = "You are already enrolled in a section.";
    } else {
        $newSec = trim($_POST['grade_section']);
        $allowed = ['Luna','Rizal','Mabini','Palma','Bonifacio'];
        if (!in_array($newSec, $allowed)) {
            $sectionError = "Invalid section selected.";
        } else {
            $upd = $conn->prepare("UPDATE users SET grade_section=? WHERE id=?");
            $upd->bind_param("si", $newSec, $student_id);
            if ($upd->execute()) {
                $student_sec    = $newSec; // update local var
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
            $cStmt = $conn->prepare("SELECT id, course_name FROM courses WHERE UPPER(code) = ?");
            $cStmt->bind_param("s", $code);
            $cStmt->execute();
            $cRes = $cStmt->get_result();

            if ($cRes->num_rows === 0) {
                $courseError = "Course code '$code' not found. Please check with your teacher.";
            } else {
                $cRow = $cRes->fetch_assoc();
                $course_id = $cRow['id'];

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

// Get all enrolled courses
$stmt = $conn->prepare("SELECT c.id, c.course_name, c.code FROM courses c JOIN enrollments e ON c.id=e.course_id WHERE e.student_id=? ORDER BY e.id DESC");
$stmt->bind_param("i", $student_id); $stmt->execute();
$coursesResult = $stmt->get_result();
$courseCount   = $coursesResult->num_rows;

$grads   = ['linear-gradient(135deg,#667eea,#764ba2)','linear-gradient(135deg,#f093fb,#f5576c)','linear-gradient(135deg,#4facfe,#00f2fe)','linear-gradient(135deg,#43e97b,#38f9d7)','linear-gradient(135deg,#fa709a,#fee140)'];
$icons_c = ['📘','📗','📙','📕','📓'];

// Section badge colors
$secColors = ['Luna'=>'#dbeafe|#1d4ed8','Rizal'=>'#fef9c3|#92400e','Palma'=>'#fce7f3|#9d174d','Mabini'=>'#ede9fe|#5b21b6','Bonifacio'=>'#dcfce7|#166534'];
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>My Section – VB Explorer</title>
<?php include __DIR__.'/includes/sidebar.php'; ?>
<style>
/* Section enroll form */
.section-form-wrap{max-width:480px}
.sec-select-row{display:flex;gap:.75rem;align-items:flex-end}
.sec-select-row .f-group{flex:1}
.f-group label{display:block;font-size:.73rem;font-weight:600;color:#374151;text-transform:uppercase;letter-spacing:.05em;margin-bottom:.35rem}
.f-group select{width:100%;padding:.62rem .9rem;border:1.5px solid #e5e7eb;border-radius:9px;font-size:.88rem;font-family:'Inter',sans-serif;outline:none;background:#fafafa;appearance:none;transition:border-color .2s;cursor:pointer}
.f-group select:focus{border-color:#6A5AE0;box-shadow:0 0 0 3px rgba(106,90,224,.1)}

/* Already enrolled badge */
.section-enrolled-banner{display:flex;align-items:center;gap:.85rem;padding:1rem 1.25rem}
.sec-pill{display:inline-block;padding:.35rem 1rem;border-radius:20px;font-size:.85rem;font-weight:700}
.sec-lock-icon{width:40px;height:40px;border-radius:50%;background:#F3F0FF;display:flex;align-items:center;justify-content:center;color:#6A5AE0;font-size:1rem;flex-shrink:0}

/* Courses grid */
.courses-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:1rem;padding:1.25rem}
.course-card{border:1.5px solid #E6E9FF;border-radius:13px;overflow:hidden;transition:all .25s;background:#fff}
.course-card:hover{border-color:#7B61FF;box-shadow:0 8px 24px rgba(106,90,224,.15);transform:translateY(-3px)}
.cc-top{height:85px;display:flex;align-items:center;justify-content:center;font-size:2rem}
.cc-body{padding:1rem}
.cc-name{font-size:.9rem;font-weight:700;color:#14172B;margin-bottom:.3rem;line-height:1.3}
.cc-code{font-size:.72rem;color:#9ca3af;margin-bottom:.85rem}
.cc-code span{background:#f3f4f6;border-radius:6px;padding:.15rem .5rem}
.btn-enter{width:100%;padding:.55rem;border:none;border-radius:8px;background:#F3F0FF;color:#6A5AE0;font-size:.82rem;font-weight:700;font-family:'Inter',sans-serif;cursor:pointer;transition:all .2s;text-decoration:none;display:block;text-align:center}
.btn-enter:hover{background:#6A5AE0;color:#fff}
</style>
</head><body>
<div class="main">
  <div class="topbar">
    <div class="topbar-left">
      <h1>My Section</h1>
      <p>Your section and enrolled courses.</p>
    </div>
    <a href="/capstone/pages/auth/logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
  </div>
  <div class="content">

    <!-- Course Enrollment Panel (Course Code) -->
    <div class="panel">
      <div class="panel-header">
        <h3><i class="fas fa-key"></i> Course Enrollment (Class Code)</h3>
        <?php if ($courseCount > 0): ?>
        <span class="sec-pill" style="background:#fef2f2;color:#991b1b;"><i class="fas fa-lock me-1"></i> Locked (1/1 Course)</span>
        <?php else: ?>
        <span style="background:#F3F0FF;color:#6A5AE0;font-size:.72rem;font-weight:700;padding:.2rem .7rem;border-radius:20px">Enter Code</span>
        <?php endif; ?>
      </div>

      <?php if ($courseCount > 0): ?>
        <!-- Already enrolled in a course — show locked state -->
        <div class="section-enrolled-banner">
          <div class="sec-lock-icon" style="background:#fee2e2;color:#991b1b"><i class="fas fa-ban"></i></div>
          <div>
            <div style="font-size:.88rem;font-weight:600;color:#1a1a2e">Course Enrollment Limit Reached</div>
            <div style="font-size:.75rem;color:#9ca3af;margin-top:.2rem">You are already enrolled in a course. Multiple course enrollments are not allowed.</div>
          </div>
        </div>
      <?php else: ?>
        <!-- Not enrolled in any course yet — show course enrollment form -->
        <div class="panel-body">
          <?php if ($courseError): ?>
          <div class="flash error" style="margin-bottom:.85rem"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($courseError) ?></div>
          <?php elseif ($courseSuccess): ?>
          <div class="flash success" style="margin-bottom:.85rem"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($courseSuccess) ?></div>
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
            <p style="font-size:.75rem;color:#9ca3af;margin-top:.6rem"><i class="fas fa-info-circle"></i> Enter the course code provided by your teacher. Once enrolled, you cannot add another course.</p>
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
        <span class="sec-pill" style="background:<?= $parts[0] ?>;color:<?= $parts[1] ?>"><?= htmlspecialchars($student_sec) ?></span>
        <?php endif; ?>
      </div>

      <?php if (!empty($student_sec)): ?>
        <!-- Already has a section — show locked state -->
        <div class="section-enrolled-banner">
          <div class="sec-lock-icon"><i class="fas fa-check-circle"></i></div>
          <div>
            <div style="font-size:.88rem;font-weight:600;color:#1a1a2e">You are enrolled in Section <strong><?= htmlspecialchars($student_sec) ?></strong></div>
            <div style="font-size:.75rem;color:#9ca3af;margin-top:.2rem">Section enrollment is locked. Contact your admin to change it.</div>
          </div>
        </div>

      <?php else: ?>
        <!-- No section yet — show enrollment form -->
        <div class="panel-body">
          <?php if ($sectionError): ?>
          <div class="flash error" style="margin-bottom:.85rem"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($sectionError) ?></div>
          <?php elseif ($sectionSuccess): ?>
          <div class="flash success" style="margin-bottom:.85rem"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($sectionSuccess) ?></div>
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
            <p style="font-size:.75rem;color:#9ca3af;margin-top:.6rem"><i class="fas fa-info-circle"></i> You can only enroll in one section. This cannot be changed later.</p>
          </form>
        </div>
      <?php endif; ?>
    </div>

    <!-- Enrolled Courses -->
    <div class="panel">
      <div class="panel-header">
        <h3><i class="fas fa-layer-group"></i> Section</h3>
        <span style="background:#F3F0FF;color:#6A5AE0;font-size:.72rem;font-weight:700;padding:.2rem .7rem;border-radius:20px"><?= $courseCount ?> Courses</span>
      </div>
      <?php if ($courseCount > 0): $gi = 0; ?>
      <div class="courses-grid">
        <?php while ($c = $coursesResult->fetch_assoc()):
          $g  = $grads[$gi % count($grads)];
          $ic = $icons_c[$gi++ % count($icons_c)]; ?>
        <div class="course-card">
          <div class="cc-top" style="background:<?= $g ?>"><?= $ic ?></div>
          <div class="cc-body">
            <div class="cc-name"><?= htmlspecialchars($c['course_name']) ?></div>
            <div class="cc-code"><span>#<?= htmlspecialchars($c['code']) ?></span></div>
            <a href="/capstone/pages/student/course_view.php?id=<?= $c['id'] ?>" class="btn-enter">
              Enter Classroom <i class="fas fa-arrow-right" style="font-size:.75rem;margin-left:.3rem"></i>
            </a>
          </div>
        </div>
        <?php endwhile; ?>
      </div>
      <?php else: ?>
      <div class="empty-state">
        <i class="fas fa-book-open"></i>
        <strong style="display:block;color:#374151;margin-bottom:.3rem">No courses yet</strong>
        <p><?= empty($student_sec) ? 'Enroll in a section first, then your teacher will assign courses.' : 'Your teacher will assign courses to your section.' ?></p>
      </div>
      <?php endif; ?>
    </div>

  </div>
</div>
</body></html>
